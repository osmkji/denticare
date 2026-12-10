<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Services\PdfBrandingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingController extends Controller
{
    public function __construct(
        protected PdfBrandingService $brandingService
    ) {}

    /**
     * Tableau de bord Comptabilité & Gestion Financière.
     * - Plan Free : affiche l'écran verrouillé avec modale d'upgrade (zéro fuite de données).
     * - Dentiste (Pro/Clinic) : vue complète 4 onglets (KPIs, Graphiques, Dépenses, Caisse, Reliquats).
     * - Assistante avec `can_view_accounting` : mode Caisse Journalier uniquement.
     */
    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canViewAccounting(), 403, 'Accès non autorisé au module de comptabilité.');

        $periodData = $this->resolvePeriod($request);
        $cashDate = $this->parseSafeDate($request->input('cash_date', $request->input('date')));
        $isDentist = $user->isDentist();
        $isCashOnlyMode = ! $isDentist;

        if (! $cabinet || ! $cabinet->canViewAccounting()) {
            return Inertia::render('Accounting/Index', [
                'planLocked' => true,
                'isCashOnlyMode' => $isCashOnlyMode,
                'initialTab' => $isCashOnlyMode ? 'cash' : 'overview',
                'filters' => [
                    'period' => $periodData['period'],
                    'start_date' => $periodData['start_date'],
                    'end_date' => $periodData['end_date'],
                    'period_label' => $periodData['label'],
                    'category' => 'all',
                    'payment_method' => 'all',
                    'cash_date' => $cashDate->toDateString(),
                ],
                'categories' => Expense::CATEGORIES,
                'paymentMethods' => Expense::PAYMENT_METHODS,
                'summary' => null,
                'paymentBreakdown' => [],
                'categoryBreakdown' => [],
                'monthlyChart' => [],
                'expenses' => [],
                'cashRegister' => null,
                'unpaidPatients' => [],
            ]);
        }

        $categoryFilter = (string) $request->input('category', 'all');
        $methodFilter = (string) $request->input('payment_method', 'all');
        $cashRegister = $this->buildCashRegisterData($cashDate);

        // Mode Assistante : strictement limité au Journal de Caisse & saisie d'espèces
        if ($isCashOnlyMode) {
            $cashExpenses = Expense::with('creator:id,name')
                ->withCount('stockMovements')
                ->where('payment_method', 'especes')
                ->whereDate('expense_date', $cashDate)
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get();

            return Inertia::render('Accounting/Index', [
                'planLocked' => false,
                'isCashOnlyMode' => true,
                'initialTab' => 'cash',
                'filters' => [
                    'period' => $periodData['period'],
                    'start_date' => $periodData['start_date'],
                    'end_date' => $periodData['end_date'],
                    'period_label' => $periodData['label'],
                    'category' => 'all',
                    'payment_method' => 'especes',
                    'cash_date' => $cashDate->toDateString(),
                ],
                'categories' => Expense::CATEGORIES,
                'paymentMethods' => ['especes' => Expense::PAYMENT_METHODS['especes']],
                'summary' => null,
                'paymentBreakdown' => [],
                'categoryBreakdown' => [],
                'monthlyChart' => [],
                'expenses' => $cashExpenses,
                'cashRegister' => $cashRegister,
                'unpaidPatients' => [],
            ]);
        }

        $start = $periodData['start'];
        $end = $periodData['end'];

        $totalRevenue = (float) Payment::whereBetween('paid_at', [$start, $end])->sum('amount');
        $totalExpenses = (float) Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->sum('amount');
        $netProfit = round($totalRevenue - $totalExpenses, 2);

        $receivables = $this->buildUnpaidReceivablesData();

        $expensesQuery = Expense::with('creator:id,name')
            ->withCount('stockMovements')
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()]);

        if ($categoryFilter !== 'all' && array_key_exists($categoryFilter, Expense::CATEGORIES)) {
            $expensesQuery->where('category', $categoryFilter);
        }

        if ($methodFilter !== 'all' && array_key_exists($methodFilter, Expense::PAYMENT_METHODS)) {
            $expensesQuery->where('payment_method', $methodFilter);
        }

        $expenses = $expensesQuery
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $requestedTab = $request->input('tab', 'overview');
        $allowedTabs = ['overview', 'expenses', 'cash', 'receivables'];

        return Inertia::render('Accounting/Index', [
            'planLocked' => false,
            'isCashOnlyMode' => false,
            'initialTab' => in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'overview',
            'filters' => [
                'period' => $periodData['period'],
                'start_date' => $periodData['start_date'],
                'end_date' => $periodData['end_date'],
                'period_label' => $periodData['label'],
                'category' => $categoryFilter,
                'payment_method' => $methodFilter,
                'cash_date' => $cashDate->toDateString(),
            ],
            'categories' => Expense::CATEGORIES,
            'paymentMethods' => Expense::PAYMENT_METHODS,
            'summary' => [
                'total_revenue' => round($totalRevenue, 2),
                'total_expenses' => round($totalExpenses, 2),
                'net_profit' => $netProfit,
                'total_unpaid' => $receivables['total_unpaid'],
                'unpaid_patients_count' => $receivables['count'],
                'payments_count' => Payment::whereBetween('paid_at', [$start, $end])->count(),
                'expenses_count' => Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->count(),
            ],
            'paymentBreakdown' => $this->buildPaymentBreakdown($start, $end),
            'categoryBreakdown' => $this->buildCategoryBreakdown($start, $end),
            'monthlyChart' => $this->buildSixMonthsChart(),
            'expenses' => $expenses,
            'cashRegister' => $cashRegister,
            'unpaidPatients' => $receivables['patients'],
        ]);
    }

    /**
     * Journal de Caisse Journalier (espèces uniquement : entrées patients + sorties caisse).
     */
    public function cashRegister(Request $request): InertiaResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canViewAccounting(), 403, 'Accès non autorisé au journal de caisse.');
        if (! $cabinet || ! $cabinet->canViewAccounting()) {
            return $this->denyUpgradeResponse($request);
        }

        $date = $this->parseSafeDate($request->input('date', $request->input('cash_date')));
        $cashRegister = $this->buildCashRegisterData($date);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json($cashRegister);
        }

        $request->merge([
            'cash_date' => $date->toDateString(),
            'tab' => 'cash',
        ]);

        return $this->index($request);
    }

    /**
     * Enregistre une nouvelle dépense (avec scan/photo justificatif stocké sur disque privé).
     */
    public function storeExpense(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canViewAccounting(), 403, 'Accès non autorisé pour enregistrer une dépense.');
        if (! $cabinet || ! $cabinet->canViewAccounting()) {
            return $this->denyUpgradeResponse($request);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(Expense::PAYMENT_METHODS))],
            'supplier_name' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'receipt' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        if (! $user->isDentist() && $validated['payment_method'] !== 'especes') {
            abort(403, 'La saisie assistante est limitée aux sorties de caisse en espèces.');
        }

        $receiptPath = null;
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            if (! in_array($file->getMimeType(), $allowedMimes, true)) {
                return back()->withErrors([
                    'receipt' => 'Type de fichier non autorisé. Formats acceptés : JPG, PNG, WEBP, PDF.',
                ]);
            }

            $receiptPath = $file->store("cabinets/{$cabinet->id}/expenses", 'private');
        }

        $expense = Expense::create([
            'cabinet_id' => $cabinet->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'payment_method' => $validated['payment_method'],
            'supplier_name' => $validated['supplier_name'] ?? null,
            'reference' => $validated['reference'] ?? null,
            'receipt_path' => $receiptPath,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $user->id,
        ]);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'expense' => $expense->load('creator:id,name'),
                'message' => 'Dépense enregistrée avec succès.',
            ], 201);
        }

        return back()->with('success', "Dépense « {$expense->title} » (" . number_format((float) $expense->amount, 2, ',', ' ') . ' DH) enregistrée.');
    }

    /**
     * Supprime une dépense et son justificatif éventuel (Dentiste uniquement).
     */
    public function destroyExpense(Request $request, Expense $expense): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->isDentist(), 403, 'Seul le chirurgien-dentiste peut supprimer une dépense.');
        if (! $cabinet || ! $cabinet->canViewAccounting()) {
            return $this->denyUpgradeResponse($request);
        }
        abort_if((int) $expense->cabinet_id !== (int) $cabinet->id, 403);

        if ($expense->receipt_path && Storage::disk('private')->exists($expense->receipt_path)) {
            Storage::disk('private')->delete($expense->receipt_path);
        }

        $title = $expense->title;

        StockMovement::where('expense_id', $expense->id)->update(['expense_id' => null]);
        $expense->delete();

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', "Dépense « {$title} » supprimée du registre.");
    }

    /**
     * Télécharge ou affiche en streaming le justificatif privé d'une dépense.
     */
    public function downloadReceipt(Request $request, Expense $expense)
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->canViewAccounting(), 403);
        abort_if(! $cabinet || ! $cabinet->canViewAccounting(), 403);
        abort_if((int) $expense->cabinet_id !== (int) $cabinet->id, 403);
        if (! $user->isDentist() && $expense->payment_method !== 'especes') {
            abort(403);
        }

        if (empty($expense->receipt_path) || ! Storage::disk('private')->exists($expense->receipt_path)) {
            abort(404, 'Justificatif introuvable.');
        }

        return Storage::disk('private')->response($expense->receipt_path);
    }

    /**
     * Exportation comptable CSV (UTF-8 avec BOM pour Excel) de toutes les recettes et dépenses.
     */
    public function exportCsv(Request $request): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->isDentist(), 403, 'Exportation réservée au chirurgien-dentiste.');
        if (! $cabinet || ! $cabinet->canViewAccounting()) {
            abort(403, 'Fonctionnalité réservée aux formules DentiCare Pro et Clinic.');
        }

        $periodData = $this->resolvePeriod($request);
        $start = $periodData['start'];
        $end = $periodData['end'];

        $payments = Payment::with(['patient', 'recordedBy'])
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->get();

        $expenses = Expense::with('creator')
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expense_date')
            ->get();

        $rows = [];
        $methodLabelsFr = [
            'cash' => 'Espèces',
            'card' => 'Carte / TPE',
            'check' => 'Chèque',
            'transfer' => 'Virement',
            'especes' => 'Espèces',
            'carte' => 'Carte / TPE',
            'cheque' => 'Chèque',
            'virement' => 'Virement',
        ];

        foreach ($payments as $payment) {
            $rows[] = [
                'sort_date' => $payment->paid_at->format('Y-m-d H:i:s'),
                'date' => $payment->paid_at->format('d/m/Y'),
                'type' => 'Recette',
                'category_or_mode' => $methodLabelsFr[$payment->payment_method] ?? $payment->payment_method,
                'label' => 'Encaissement patient',
                'third_party' => $payment->patient?->full_name ?? 'Patient',
                'reference' => $payment->reference ?? '',
                'receipt' => number_format((float) $payment->amount, 2, '.', ''),
                'expense' => '0.00',
                'notes' => $payment->notes ?? '',
            ];
        }

        foreach ($expenses as $expense) {
            $catLabel = Expense::CATEGORIES[$expense->category]['label'] ?? $expense->category;
            $rows[] = [
                'sort_date' => $expense->expense_date->format('Y-m-d') . ' 23:59:59',
                'date' => $expense->expense_date->format('d/m/Y'),
                'type' => 'Dépense',
                'category_or_mode' => $catLabel . ' (' . ($methodLabelsFr[$expense->payment_method] ?? $expense->payment_method) . ')',
                'label' => $expense->title,
                'third_party' => $expense->supplier_name ?? '',
                'reference' => $expense->reference ?? '',
                'receipt' => '0.00',
                'expense' => number_format((float) $expense->amount, 2, '.', ''),
                'notes' => $expense->notes ?? '',
            ];
        }

        usort($rows, fn ($a, $b) => strcmp($a['sort_date'], $b['sort_date']));

        $totalReceipts = (float) $payments->sum('amount');
        $totalExpenses = (float) $expenses->sum('amount');
        $net = round($totalReceipts - $totalExpenses, 2);

        $filename = sprintf(
            'comptabilite-%s-%s-%s.csv',
            $cabinet->slug ?: 'cabinet',
            $start->format('Ymd'),
            $end->format('Ymd')
        );

        return response()->streamDownload(function () use ($rows, $totalReceipts, $totalExpenses, $net, $periodData) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 pour ouverture directe dans Excel (accents et caractères spéciaux préservés)
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Date',
                'Type',
                'Catégorie / Mode',
                'Libellé',
                'Tiers (Patient / Fournisseur)',
                'Référence',
                'Recette (DH)',
                'Dépense (DH)',
                'Notes',
            ], ';');

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['date'],
                    $row['type'],
                    $this->sanitizeCsvCell($row['category_or_mode']),
                    $this->sanitizeCsvCell($row['label']),
                    $this->sanitizeCsvCell($row['third_party']),
                    $this->sanitizeCsvCell($row['reference']),
                    $row['receipt'],
                    $row['expense'],
                    $this->sanitizeCsvCell($row['notes']),
                ], ';');
            }

            fputcsv($handle, ['', '', '', '', '', '', '', '', ''], ';');
            fputcsv($handle, [
                'TOTAUX (' . $periodData['label'] . ')',
                '',
                '',
                '',
                '',
                '',
                number_format($totalReceipts, 2, '.', ''),
                number_format($totalExpenses, 2, '.', ''),
                'Bénéfice Net : ' . number_format($net, 2, '.', '') . ' DH',
            ], ';');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Génère le Bilan Financier Mensuel / Annuel PDF personnalisé aux couleurs du cabinet.
     */
    public function exportPdf(Request $request): Response
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        abort_if(! $user->isDentist(), 403, 'Bilan PDF réservé au chirurgien-dentiste.');
        abort_if(! $cabinet || ! $cabinet->canViewAccounting(), 403, 'Fonctionnalité réservée aux formules DentiCare Pro et Clinic.');

        $periodData = $this->resolvePeriod($request);
        $start = $periodData['start'];
        $end = $periodData['end'];

        $totalRevenue = (float) Payment::whereBetween('paid_at', [$start, $end])->sum('amount');
        $totalExpenses = (float) Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])->sum('amount');
        $netProfit = round($totalRevenue - $totalExpenses, 2);

        $receivables = $this->buildUnpaidReceivablesData();
        $paymentBreakdown = $this->buildPaymentBreakdown($start, $end);
        $categoryBreakdown = $this->buildCategoryBreakdown($start, $end);

        $expenses = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('expense_date')
            ->limit(40)
            ->get();

        $payments = Payment::with('patient:id,first_name,last_name')
            ->whereBetween('paid_at', [$start, $end])
            ->orderByDesc('paid_at')
            ->limit(40)
            ->get();

        $branding = $this->brandingService->forCabinet($cabinet, $user);

        $pdf = Pdf::loadView('pdf.accounting-report', [
            'cabinet' => $cabinet,
            'dentist' => $user,
            'branding' => $branding,
            'periodLabel' => $periodData['label'],
            'startDate' => $start->format('d/m/Y'),
            'endDate' => $end->format('d/m/Y'),
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_expenses' => $totalExpenses,
                'net_profit' => $netProfit,
                'total_unpaid' => $receivables['total_unpaid'],
                'unpaid_patients_count' => $receivables['count'],
            ],
            'paymentBreakdown' => $paymentBreakdown,
            'categoryBreakdown' => $categoryBreakdown,
            'expenses' => $expenses,
            'payments' => $payments,
        ])->setPaper('a4', 'portrait');

        $filename = sprintf('bilan-financier-%s-%s.pdf', $cabinet->slug ?: 'cabinet', $start->format('Ymd'));

        return $pdf->stream($filename);
    }

    /**
     * Construit les données du Journal de Caisse Journalier (mouvements espèces uniquement).
     */
    protected function buildCashRegisterData(Carbon $date): array
    {
        $dateString = $date->toDateString();
        $dayStart = $date->copy()->startOfDay();
        $dayEnd = $date->copy()->endOfDay();

        // Solde d'ouverture = cumul des entrées espèces avant le jour J - cumul des sorties espèces avant le jour J
        $openingIn = (float) Payment::where('payment_method', 'cash')
            ->where('paid_at', '<', $dayStart)
            ->sum('amount');

        $openingOut = (float) Expense::where('payment_method', 'especes')
            ->where('expense_date', '<', $dateString)
            ->sum('amount');

        $openingBalance = round($openingIn - $openingOut, 2);

        $dayCashPayments = Payment::with(['patient:id,first_name,last_name', 'recordedBy:id,name'])
            ->where('payment_method', 'cash')
            ->whereBetween('paid_at', [$dayStart, $dayEnd])
            ->orderBy('paid_at')
            ->get();

        $dayCashExpenses = Expense::with('creator:id,name')
            ->withCount('stockMovements')
            ->where('payment_method', 'especes')
            ->whereDate('expense_date', $dateString)
            ->orderBy('created_at')
            ->get();

        $movements = [];

        foreach ($dayCashPayments as $payment) {
            $movements[] = [
                'id' => 'in-' . $payment->id,
                'model_id' => $payment->id,
                'type' => 'in',
                'timestamp' => $payment->paid_at->timestamp,
                'time' => $payment->paid_at->format('H:i'),
                'label' => 'Encaissement patient',
                'third_party' => $payment->patient?->full_name ?? 'Patient',
                'category' => 'encaissement',
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'amount' => round((float) $payment->amount, 2),
                'recorded_by' => $payment->recordedBy?->name ?? '—',
                'receipt_url' => null,
                'receipt_is_pdf' => false,
                'is_stock_expense' => false,
            ];
        }

        foreach ($dayCashExpenses as $expense) {
            $movements[] = [
                'id' => 'out-' . $expense->id,
                'model_id' => $expense->id,
                'type' => 'out',
                'timestamp' => $expense->created_at?->timestamp ?? $dayEnd->timestamp,
                'time' => $expense->created_at?->format('H:i') ?? '—',
                'label' => $expense->title,
                'third_party' => $expense->supplier_name ?? '—',
                'category' => $expense->category,
                'reference' => $expense->reference,
                'notes' => $expense->notes,
                'amount' => round((float) $expense->amount, 2),
                'recorded_by' => $expense->creator?->name ?? '—',
                'receipt_url' => $expense->receipt_url,
                'receipt_is_pdf' => $expense->receipt_is_pdf,
                'is_stock_expense' => $expense->is_stock_expense,
            ];
        }

        usort($movements, fn ($a, $b) => $a['timestamp'] <=> $b['timestamp']);

        $cashInTotal = round((float) $dayCashPayments->sum('amount'), 2);
        $cashOutTotal = round((float) $dayCashExpenses->sum('amount'), 2);
        $netDay = round($cashInTotal - $cashOutTotal, 2);
        $closingBalance = round($openingBalance + $netDay, 2);

        return [
            'date' => $dateString,
            'opening_balance' => $openingBalance,
            'cash_in_total' => $cashInTotal,
            'cash_out_total' => $cashOutTotal,
            'net_day' => $netDay,
            'closing_balance' => $closingBalance,
            'in_count' => $dayCashPayments->count(),
            'out_count' => $dayCashExpenses->count(),
            'movements' => $movements,
        ];
    }

    /**
     * Calcule la liste des patients ayant un reliquat impayé sur les actes validés / réalisés.
     */
    protected function buildUnpaidReceivablesData(): array
    {
        $patients = Patient::query()
            ->select(['id', 'cabinet_id', 'first_name', 'last_name', 'phone'])
            ->withSum('clinicalActs as clinical_billed_sum', 'amount')
            ->withSum(['dentalActs as dental_billed_sum' => fn ($q) => $q->where('status', 'completed')], 'price')
            ->withSum('payments as payments_total_sum', 'amount')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Patient $patient) {
                $totalBilled = round((float) ($patient->clinical_billed_sum ?? 0) + (float) ($patient->dental_billed_sum ?? 0), 2);
                $totalPaid = round((float) ($patient->payments_total_sum ?? 0), 2);
                $unpaid = max(0.0, round($totalBilled - $totalPaid, 2));

                return [
                    'id' => $patient->id,
                    'first_name' => $patient->first_name,
                    'last_name' => $patient->last_name,
                    'full_name' => "{$patient->first_name} {$patient->last_name}",
                    'phone' => $patient->phone,
                    'total_billed' => $totalBilled,
                    'total_paid' => $totalPaid,
                    'unpaid_balance' => $unpaid,
                ];
            })
            ->filter(fn ($row) => $row['unpaid_balance'] > 0.01)
            ->sortByDesc('unpaid_balance')
            ->values();

        return [
            'total_unpaid' => round((float) $patients->sum('unpaid_balance'), 2),
            'count' => $patients->count(),
            'patients' => $patients,
        ];
    }

    /**
     * Répartition des recettes et dépenses par mode de paiement.
     */
    protected function buildPaymentBreakdown(Carbon $start, Carbon $end): array
    {
        $payments = Payment::whereBetween('paid_at', [$start, $end])
            ->get(['payment_method', 'amount']);

        $expenses = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get(['payment_method', 'amount']);

        $mapping = [
            'cash' => ['label' => 'Espèces', 'icon' => '💵', 'expense_key' => 'especes'],
            'card' => ['label' => 'Carte / TPE', 'icon' => '💳', 'expense_key' => 'carte'],
            'check' => ['label' => 'Chèque', 'icon' => '🏦', 'expense_key' => 'cheque'],
            'transfer' => ['label' => 'Virement', 'icon' => '🌐', 'expense_key' => 'virement'],
        ];

        $result = [];
        foreach ($mapping as $paymentKey => $meta) {
            $inItems = $payments->where('payment_method', $paymentKey);
            $outItems = $expenses->where('payment_method', $meta['expense_key']);

            $inAmount = round((float) $inItems->sum('amount'), 2);
            $outAmount = round((float) $outItems->sum('amount'), 2);

            $result[] = [
                'method' => $paymentKey,
                'expense_method' => $meta['expense_key'],
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'receipts_amount' => $inAmount,
                'receipts_count' => $inItems->count(),
                'expenses_amount' => $outAmount,
                'expenses_count' => $outItems->count(),
                'net_amount' => round($inAmount - $outAmount, 2),
            ];
        }

        return $result;
    }

    /**
     * Répartition des dépenses par catégorie (pour tableau & graphique camembert).
     */
    protected function buildCategoryBreakdown(Carbon $start, Carbon $end): array
    {
        $expenses = Expense::whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get(['category', 'amount']);

        $total = (float) $expenses->sum('amount');
        $result = [];

        foreach (Expense::CATEGORIES as $key => $meta) {
            $items = $expenses->where('category', $key);
            $amount = round((float) $items->sum('amount'), 2);
            $percentage = $total > 0 ? round(($amount / $total) * 100, 1) : 0.0;

            $result[] = [
                'category' => $key,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'color' => $meta['color'],
                'amount' => $amount,
                'count' => $items->count(),
                'percentage' => $percentage,
            ];
        }

        usort($result, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        return $result;
    }

    /**
     * Série mensuelle Recettes vs Dépenses sur les 6 derniers mois (100% compatible SQLite + MySQL).
     */
    protected function buildSixMonthsChart(): array
    {
        $startMonth = Carbon::now()->subMonths(5)->startOfMonth();
        $endMonth = Carbon::now()->endOfMonth();

        $payments = Payment::whereBetween('paid_at', [$startMonth, $endMonth])
            ->get(['paid_at', 'amount']);

        $expenses = Expense::whereBetween('expense_date', [$startMonth->toDateString(), $endMonth->toDateString()])
            ->get(['expense_date', 'amount']);

        $paymentsByMonth = $payments->groupBy(fn ($p) => Carbon::parse($p->paid_at)->format('Y-m'));
        $expensesByMonth = $expenses->groupBy(fn ($e) => Carbon::parse($e->expense_date)->format('Y-m'));

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = Carbon::now()->subMonths($i)->startOfMonth();
            $key = $cursor->format('Y-m');

            $rev = round((float) ($paymentsByMonth->get($key)?->sum('amount') ?? 0), 2);
            $exp = round((float) ($expensesByMonth->get($key)?->sum('amount') ?? 0), 2);

            $months[] = [
                'month' => $key,
                'label' => $cursor->format('m/Y'),
                'revenue' => $rev,
                'expenses' => $exp,
                'net' => round($rev - $exp, 2),
            ];
        }

        return $months;
    }

    /**
     * Résout la période comptable demandée (today, this_month, last_month, this_year, custom).
     */
    protected function resolvePeriod(Request $request): array
    {
        $period = (string) $request->input('period', 'this_month');
        $allowed = ['today', 'this_month', 'last_month', 'this_year', 'custom'];
        if (! in_array($period, $allowed, true)) {
            $period = 'this_month';
        }

        $now = Carbon::now();

        switch ($period) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                $label = "Aujourd'hui";
                break;

            case 'last_month':
                $lastMonth = $now->copy()->subMonthNoOverflow();
                $start = $lastMonth->copy()->startOfMonth();
                $end = $lastMonth->copy()->endOfMonth();
                $label = 'Mois dernier';
                break;

            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                $label = 'Cette année';
                break;

            case 'custom':
                $start = $this->parseSafeDate($request->input('start_date'), $now->copy()->startOfMonth())->startOfDay();
                $end = $this->parseSafeDate($request->input('end_date'), $now->copy()->endOfMonth())->endOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                $label = 'Période personnalisée';
                break;

            case 'this_month':
            default:
                $period = 'this_month';
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $label = 'Ce mois';
                break;
        }

        return [
            'period' => $period,
            'start' => $start,
            'end' => $end,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'label' => $label,
        ];
    }

    protected function parseSafeDate(mixed $input, ?Carbon $fallback = null): Carbon
    {
        $default = $fallback ?? Carbon::today();
        if (empty($input) || ! is_string($input)) {
            return $default;
        }

        try {
            return Carbon::parse($input);
        } catch (\Throwable) {
            return $default;
        }
    }

    protected function denyUpgradeResponse(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'La Comptabilité & Gestion Financière est réservée aux formules DentiCare Pro (199 DH) et Clinic (499 DH).';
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

    /**
     * Protège l'export CSV contre l'injection de formules Excel (=, +, -, @).
     */
    protected function sanitizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value);
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
