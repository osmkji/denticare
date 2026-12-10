<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\StockItem;
use App\Models\StockMovement;
use Database\Seeders\MoroccanStockSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StockController extends Controller
{
    /**
     * Liste des produits dentaires, KPIs, alertes stock/péremption et historique des mouvements.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canManageStock(), 403, 'Accès non autorisé à la gestion de stock.');

        $search = trim((string) $request->input('search', ''));
        $categoryFilter = (string) $request->input('category', 'all');
        $alertFilter = (string) $request->input('alert', 'all');

        if (! $cabinet || ! $cabinet->canManageStock()) {
            return Inertia::render('Stock/Index', [
                'planLocked' => true,
                'kpis' => null,
                'items' => [],
                'movements' => [],
                'categories' => StockItem::CATEGORIES,
                'units' => StockItem::UNITS,
                'movementTypes' => StockMovement::TYPES,
                'expensePaymentMethods' => [],
                'canLinkExpense' => false,
                'filters' => [
                    'search' => $search,
                    'category' => 'all',
                    'alert' => 'all',
                ],
            ]);
        }

        $allItems = StockItem::orderBy('name')->get();

        $kpis = [
            'total_items' => $allItems->count(),
            'low_stock_count' => $allItems->filter(fn (StockItem $i) => $i->is_low_stock)->count(),
            'expiring_alert_count' => $allItems->filter(fn (StockItem $i) => $i->is_expired || $i->is_expiring_soon)->count(),
            'expired_count' => $allItems->filter(fn (StockItem $i) => $i->is_expired)->count(),
            'expiring_soon_count' => $allItems->filter(fn (StockItem $i) => $i->is_expiring_soon)->count(),
            'total_value' => round((float) $allItems->sum(fn (StockItem $i) => $i->total_value), 2),
        ];

        $filteredItems = $allItems->filter(function (StockItem $item) use ($search, $categoryFilter, $alertFilter) {
            if ($search !== '') {
                $q = mb_strtolower($search);
                $matchesSearch = str_contains(mb_strtolower($item->name), $q)
                    || str_contains(mb_strtolower((string) $item->sku), $q)
                    || str_contains(mb_strtolower((string) $item->supplier_name), $q);

                if (! $matchesSearch) {
                    return false;
                }
            }

            if ($categoryFilter !== 'all' && $item->category !== $categoryFilter) {
                return false;
            }

            return match ($alertFilter) {
                'low_stock' => $item->is_low_stock,
                'expired' => $item->is_expired,
                'expiring_soon' => $item->is_expiring_soon,
                'expiry_alert' => $item->is_expired || $item->is_expiring_soon,
                default => true,
            };
        })->values();

        $movements = StockMovement::with([
            'stockItem:id,name,unit',
            'user:id,name',
            'expense:id,title,amount,payment_method,expense_date',
        ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $canLinkExpense = $cabinet->canViewAccounting();
        $expenseMethods = Expense::PAYMENT_METHODS;

        return Inertia::render('Stock/Index', [
            'planLocked' => false,
            'kpis' => $kpis,
            'items' => $filteredItems,
            'movements' => $movements,
            'categories' => StockItem::CATEGORIES,
            'units' => StockItem::UNITS,
            'movementTypes' => StockMovement::TYPES,
            'expensePaymentMethods' => $expenseMethods,
            'canLinkExpense' => $canLinkExpense,
            'filters' => [
                'search' => $search,
                'category' => $categoryFilter,
                'alert' => $alertFilter,
            ],
        ]);
    }

    /**
     * Ajoute un nouveau produit dentaire au stock du cabinet.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canManageStock(), 403, 'Permission insuffisante pour gérer le stock.');
        if (! $cabinet || ! $cabinet->canManageStock()) {
            return $this->denyUpgradeResponse($request);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in(array_keys(StockItem::CATEGORIES))],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'unit' => ['required', 'string', Rule::in(array_keys(StockItem::UNITS))],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'expiry_date' => ['nullable', 'date'],
            'supplier_name' => ['nullable', 'string', 'max:255'],
        ]);

        $item = DB::connection('tenant')->transaction(function () use ($validated, $cabinet, $user) {
            $stockItem = StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?? null,
                'category' => $validated['category'],
                'quantity' => (int) $validated['quantity'],
                'min_threshold' => (int) $validated['min_threshold'],
                'unit' => $validated['unit'],
                'unit_price' => $validated['unit_price'] ?? null,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'supplier_name' => $validated['supplier_name'] ?? null,
            ]);

            if ((int) $validated['quantity'] > 0) {
                $initialCost = ! empty($validated['unit_price'])
                    ? round((int) $validated['quantity'] * (float) $validated['unit_price'], 2)
                    : null;

                StockMovement::create([
                    'cabinet_id' => $cabinet->id,
                    'stock_item_id' => $stockItem->id,
                    'user_id' => $user->id,
                    'type' => 'in',
                    'quantity' => (int) $validated['quantity'],
                    'total_cost' => $initialCost,
                    'reason' => 'Stock initial',
                ]);
            }

            return $stockItem;
        });

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'item' => $item,
            ], 201);
        }

        return back()->with('success', "Produit « {$item->name} » ajouté à l'inventaire.");
    }

    /**
     * Enregistre une entrée (+), sortie (-) ou perte périmée sur un produit,
     * avec création optionnelle d'une dépense comptable lors d'un réapprovisionnement.
     */
    public function storeMovement(Request $request, StockItem $stockItem): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canManageStock(), 403, 'Permission insuffisante pour modifier le stock.');
        if (! $cabinet || ! $cabinet->canManageStock()) {
            return $this->denyUpgradeResponse($request);
        }
        abort_if((int) $stockItem->cabinet_id !== (int) $cabinet->id, 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['in', 'out', 'expired'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['nullable', 'string', 'max:255'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'total_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'add_to_expenses' => ['nullable', 'boolean'],
            'expense_payment_method' => ['nullable', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'expense_date' => ['nullable', 'date'],
        ]);

        $qty = (int) $validated['quantity'];
        $type = $validated['type'];
        $expenseCreated = null;

        $movement = DB::connection('tenant')->transaction(function () use (
            $stockItem,
            $validated,
            $qty,
            $type,
            $request,
            $cabinet,
            $user,
            &$expenseCreated
        ) {
            $stockItem->refresh();
            $computedTotalCost = null;

            if ($type === 'in') {
                $stockItem->quantity = (int) $stockItem->quantity + $qty;
                if ($request->filled('unit_price')) {
                    $stockItem->unit_price = $validated['unit_price'];
                }
                $stockItem->save();

                $unitPrice = $request->filled('unit_price')
                    ? (float) $validated['unit_price']
                    : (float) ($stockItem->unit_price ?? 0);

                $computedTotalCost = $request->filled('total_cost')
                    ? round((float) $validated['total_cost'], 2)
                    : round($unitPrice * $qty, 2);

                if ($request->boolean('add_to_expenses')) {
                    if (! $cabinet->canViewAccounting()) {
                        abort(403, 'Liaison comptable réservée aux formules DentiCare Pro et Clinic.');
                    }

                    if ($computedTotalCost <= 0) {
                        throw ValidationException::withMessages([
                            'total_cost' => "Veuillez saisir un coût total ou prix unitaire supérieur à 0 DH pour l'enregistrer en dépense.",
                        ]);
                    }

                    $paymentMethod = $validated['expense_payment_method'] ?? 'especes';

                    $expenseCreated = Expense::create([
                        'cabinet_id' => $cabinet->id,
                        'title' => "Achat Stock : {$stockItem->name} (x{$qty})",
                        'category' => 'fournitures',
                        'amount' => $computedTotalCost,
                        'expense_date' => $validated['expense_date'] ?? now()->toDateString(),
                        'payment_method' => $paymentMethod,
                        'supplier_name' => $stockItem->supplier_name,
                        'reference' => $stockItem->sku,
                        'notes' => $validated['reason'] ?? 'Réapprovisionnement stock',
                        'created_by' => $user->id,
                    ]);
                }
            } else {
                if ((int) $stockItem->quantity < $qty) {
                    throw ValidationException::withMessages([
                        'quantity' => "Stock insuffisant pour « {$stockItem->name} » (disponible : {$stockItem->quantity}).",
                    ]);
                }

                $stockItem->quantity = (int) $stockItem->quantity - $qty;
                $stockItem->save();
            }

            $mov = StockMovement::create([
                'cabinet_id' => $cabinet->id,
                'stock_item_id' => $stockItem->id,
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $qty,
                'total_cost' => ($type === 'in' && ($computedTotalCost ?? 0) > 0) ? $computedTotalCost : null,
                'expense_id' => $expenseCreated?->id,
                'reason' => $validated['reason'] ?? match ($type) {
                    'in' => 'Réapprovisionnement',
                    'expired' => 'Produit périmé / perte',
                    default => 'Utilisation clinique',
                },
            ]);

            return $mov;
        });

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'item' => $stockItem->fresh(),
                'movement' => $movement,
                'expense' => $expenseCreated,
            ], 201);
        }

        $msg = $type === 'in'
            ? "Entrée de +{$qty} sur « {$stockItem->name} » enregistrée."
            : "Sortie de -{$qty} sur « {$stockItem->name} » enregistrée.";

        if ($expenseCreated) {
            $msg .= ' Dépense de ' . number_format((float) $expenseCreated->amount, 2, ',', ' ') . ' DH ajoutée en comptabilité.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Importe le kit initial réaliste de consommables dentaires marocains.
     */
    public function seedDefaults(Request $request): RedirectResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canManageStock(), 403);
        if (! $cabinet || ! $cabinet->canManageStock()) {
            return $this->denyUpgradeResponse($request);
        }

        $added = MoroccanStockSeeder::seedForCabinet($cabinet->id);

        return back()->with(
            'success',
            $added > 0
                ? "{$added} produits dentaires marocains ajoutés à votre inventaire."
                : 'Le catalogue initial est déjà présent dans votre stock.'
        );
    }

    /**
     * Supprime un produit de l'inventaire.
     */
    public function destroy(Request $request, StockItem $stockItem): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canManageStock(), 403, 'Permission insuffisante pour supprimer un produit.');
        if (! $cabinet || ! $cabinet->canManageStock()) {
            return $this->denyUpgradeResponse($request);
        }
        abort_if((int) $stockItem->cabinet_id !== (int) $cabinet->id, 403);

        $name = $stockItem->name;
        $stockItem->delete();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', "Produit « {$name} » supprimé de l'inventaire.");
    }

    protected function denyUpgradeResponse(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'La Gestion de Stock Dentaire est réservée aux formules DentiCare Pro (199 DH) et Clinic (499 DH).';
        $payload = [
            'upgrade_required' => true,
            'title' => 'Passer à DentiCare Pro',
            'message' => $message,
            'recommended_plan' => 'pro',
        ];

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'error' => 'plan_upgrade_required',
                'upgrade_required' => true,
                'message' => $message,
                'payload' => $payload,
            ], 403);
        }

        abort(403, $message);
    }
}
