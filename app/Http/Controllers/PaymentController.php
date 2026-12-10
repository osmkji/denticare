<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    /**
     * Journal de Caisse du Jour & Suivi des Règlements.
     * Ventile les encaissements par mode de paiement (Espèces, Chèque, TPE, Virement)
     * pour la clôture de caisse de l'assistante et le suivi du praticien.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_if(! $user->canViewDailyCash() && ! $user->canViewGlobalRevenue(), 403, 'Permission insuffisante pour consulter le journal de caisse.');

        $date = $request->input('date', Carbon::today()->toDateString());
        $targetDate = Carbon::parse($date);

        // Encaissements de la journée sélectionnée
        $dayPayments = Payment::with(['patient', 'recordedBy'])
            ->whereDate('paid_at', $targetDate)
            ->orderBy('paid_at', 'desc')
            ->get();

        $dayTotal = (float) $dayPayments->sum('amount');

        // Ventilation par mode de règlement
        $breakdown = [
            'cash' => [
                'label' => 'Espèces au comptoir',
                'amount' => (float) $dayPayments->where('payment_method', 'cash')->sum('amount'),
                'count' => $dayPayments->where('payment_method', 'cash')->count(),
            ],
            'card' => [
                'label' => 'TPE / Carte Bancaire',
                'amount' => (float) $dayPayments->where('payment_method', 'card')->sum('amount'),
                'count' => $dayPayments->where('payment_method', 'card')->count(),
            ],
            'check' => [
                'label' => 'Chèques bancaires',
                'amount' => (float) $dayPayments->where('payment_method', 'check')->sum('amount'),
                'count' => $dayPayments->where('payment_method', 'check')->count(),
            ],
            'transfer' => [
                'label' => 'Virements bancaires',
                'amount' => (float) $dayPayments->where('payment_method', 'transfer')->sum('amount'),
                'count' => $dayPayments->where('payment_method', 'transfer')->count(),
            ],
        ];

        // RBAC : Chiffre d'affaires global et historique mensuel (Dentiste uniquement)
        $allPayments = null;
        $monthlyRevenue = null;
        $canViewGlobal = $user->canViewGlobalRevenue();

        if ($canViewGlobal) {
            $allPayments = Payment::with(['patient', 'recordedBy'])
                ->orderBy('paid_at', 'desc')
                ->paginate(15)
                ->withQueryString();

            $monthlyRevenue = (float) Payment::where('paid_at', '>=', Carbon::now()->startOfMonth())->sum('amount');
        }

        $patients = Patient::select('id', 'first_name', 'last_name', 'cin')
            ->orderBy('last_name')
            ->get();

        return Inertia::render('Payments/Index', [
            'dayPayments' => $dayPayments,
            'dayTotal' => $dayTotal,
            'breakdown' => $breakdown,
            'currentDate' => $date,
            'allPayments' => $allPayments,
            'monthlyRevenue' => $canViewGlobal ? $monthlyRevenue : null,
            'canViewGlobal' => $canViewGlobal,
            'patients' => $patients,
        ]);
    }

    /**
     * Enregistrement rapide d'un encaissement (Dentiste et Assistante).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        abort_if(! $request->user()->canRecordPayments(), 403, 'Permission insuffisante pour enregistrer un règlement.');

        $validated = $request->validate([
            'patient_id' => [
                'required',
                Rule::exists(Patient::class, 'id')->where('cabinet_id', $request->user()->tenant_id),
            ],
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:card,cash,check,transfer',
            'paid_at' => 'required|date',
            'reference' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $validated['cabinet_id'] = $request->user()->cabinet_id;
        $validated['recorded_by_id'] = $request->user()->id;

        $payment = Payment::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'payment' => $payment->load(['patient', 'recordedBy']),
                'receipt_url' => route('pdf.receipt', $payment->id),
                'message' => 'Règlement de ' . number_format($payment->amount, 2, ',', ' ') . ' DH enregistré.',
            ], 201);
        }

        return back()->with('success', 'Règlement de ' . number_format($payment->amount, 2, ',', ' ') . ' DH enregistré avec succès.')
            ->with('last_payment_id', $payment->id);
    }
}
