<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Services\PdfBrandingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PdfController extends Controller
{
    public function __construct(
        protected PdfBrandingService $brandingService
    ) {}

    /**
     * Résout le chirurgien-dentiste référent du cabinet pour les en-têtes officiels.
     */
    protected function resolveLeadDentist(Request $request)
    {
        $user = $request->user();
        if ($user->isDentist()) {
            return $user;
        }

        return $user->cabinet?->users()->where('role', 'dentist')->first() ?? $user;
    }

    /**
     * Génère l'Ordonnance Médicale personnalisée en format A5.
     */
    public function prescriptionPdf(Request $request, Prescription $prescription): Response
    {
        abort_if($prescription->cabinet_id !== $request->user()->cabinet_id, 403);

        $patient = $prescription->patient;
        $dentist = $prescription->dentist ?? $this->resolveLeadDentist($request);
        $cabinet = $request->user()->cabinet;
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);

        $pdf = Pdf::loadView('pdf.prescription', [
            'prescription' => $prescription,
            'items' => $prescription->items ?? [],
            'patient' => $patient,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
            'branding' => $branding,
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("ordonnance-{$patient->last_name}-{$prescription->id}.pdf");
    }

    /**
     * Génère le Devis Détaillé personnalisé en format A4 à partir des actes planifiés ('planned').
     */
    public function quotePdf(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $cabinet = $request->user()->cabinet;
        $dentist = $this->resolveLeadDentist($request);
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);
        $canViewNotes = $request->user()->canViewClinicalNotes();

        $plannedActs = $patient->dentalActs()
            ->where('status', 'planned')
            ->orderBy('tooth_number')
            ->get();

        $totalAmount = (float) $plannedActs->sum('price');

        $pdf = Pdf::loadView('pdf.quote', [
            'patient' => $patient,
            'plannedActs' => $plannedActs,
            'totalAmount' => $totalAmount,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
            'branding' => $branding,
            'canViewNotes' => $canViewNotes,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("devis-dentaire-{$patient->last_name}-{$patient->id}.pdf");
    }

    /**
     * Génère la Facture / Note d'Honoraires personnalisée en format A4.
     * Inclut le détail des actes facturés, le total encaissé et le reliquat.
     */
    public function invoicePdf(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $cabinet = $request->user()->cabinet;
        $dentist = $this->resolveLeadDentist($request);
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);
        $canViewNotes = $request->user()->canViewClinicalNotes();

        $completedDentalActs = $patient->dentalActs()
            ->where('status', 'completed')
            ->get()
            ->map(function ($act) use ($canViewNotes) {
                return [
                    'date' => $act->performed_at ?? $act->created_at,
                    'reference' => $act->tooth_number ? 'Dent #' . $act->tooth_number : 'Arcade',
                    'description' => $act->description,
                    'notes' => $canViewNotes ? $act->clinical_notes : null,
                    'amount' => (float) $act->price,
                ];
            });

        $clinicalActs = $patient->clinicalActs()
            ->get()
            ->map(function ($act) use ($canViewNotes) {
                return [
                    'date' => $act->performed_at ?? $act->created_at,
                    'reference' => $act->tooth_number ? 'Dent #' . $act->tooth_number : ($act->code ?: 'Soin'),
                    'description' => $act->description,
                    'notes' => $canViewNotes ? $act->notes : null,
                    'amount' => (float) $act->amount,
                ];
            });

        $invoiceItems = $completedDentalActs
            ->concat($clinicalActs)
            ->sortByDesc(fn ($item) => $item['date']?->timestamp ?? 0)
            ->values();

        $totalBilled = (float) $patient->total_billed;
        $totalPaid = (float) $patient->total_paid;
        $unpaidBalance = (float) $patient->unpaid_balance;
        $payments = $patient->payments()->orderBy('paid_at', 'desc')->take(5)->get();

        $pdf = Pdf::loadView('pdf.invoice', [
            'patient' => $patient,
            'invoiceItems' => $invoiceItems,
            'payments' => $payments,
            'totalBilled' => $totalBilled,
            'totalPaid' => $totalPaid,
            'unpaidBalance' => $unpaidBalance,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
            'branding' => $branding,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("facture-{$patient->last_name}-{$patient->id}.pdf");
    }

    /**
     * Génère la Feuille de Soins Mutuelle (CNSS / CNOPS) en format A4 à partir des actes réalisés ('completed').
     * Réservé aux forfaits DentiCare Pro et Clinic (canExportMutualForms).
     */
    public function insurancePdf(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $cabinet = $request->user()->cabinet;

        if (! $cabinet || ! $cabinet->canExportMutualForms()) {
            abort(403, 'L\'impression des feuilles de soins CNSS / CNOPS est réservée aux forfaits DentiCare Pro et Clinic. Veuillez mettre à niveau votre abonnement.');
        }

        $dentist = $this->resolveLeadDentist($request);
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);

        $completedActs = $patient->dentalActs()
            ->where('status', 'completed')
            ->orderBy('performed_at', 'desc')
            ->get();

        $totalAmount = (float) $completedActs->sum('price');

        $pdf = Pdf::loadView('pdf.insurance', [
            'patient' => $patient,
            'completedActs' => $completedActs,
            'totalAmount' => $totalAmount,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
            'branding' => $branding,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("feuille-soins-{$patient->insurance_type}-{$patient->last_name}.pdf");
    }

    /**
     * Génère le Reçu d'Encaissement de Paiement en format A5.
     */
    public function receiptPdf(Request $request, Payment $payment): Response
    {
        abort_if($payment->cabinet_id !== $request->user()->cabinet_id, 403);

        $patient = $payment->patient;
        $cabinet = $request->user()->cabinet;
        $dentist = $this->resolveLeadDentist($request);
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment->load('recordedBy'),
            'patient' => $patient,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
            'branding' => $branding,
        ])->setPaper('a5', 'landscape');

        return $pdf->stream("recu-paiement-{$payment->id}.pdf");
    }

    /**
     * Génère la Carte de Visite du Cabinet en format standard 85x55mm (Recto/Verso) prêt à imprimer.
     * Accès réservé au chirurgien-dentiste titulaire.
     */
    public function businessCardPdf(Request $request): Response
    {
        abort_if(
            ! $request->user() || ! $request->user()->isDentist(),
            403,
            'Accès réservé au chirurgien-dentiste titulaire du cabinet.'
        );

        $dentist = $request->user();
        $cabinet = $dentist->cabinet;
        $branding = $this->brandingService->forCabinet($cabinet, $dentist);

        // 85mm x 55mm en points PDF (1mm = 2.83464567 pt)
        $pdf = Pdf::loadView('pdf.business-card', [
            'cabinet' => $cabinet,
            'dentist' => $dentist,
            'branding' => $branding,
        ])->setPaper([0, 0, 240.945, 155.906], 'portrait');

        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower($cabinet->name ?: 'cabinet'));

        return $pdf->stream("carte-visite-{$slug}.pdf");
    }
}
