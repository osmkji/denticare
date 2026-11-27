<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PdfController extends Controller
{
    /**
     * Génère l'Ordonnance Médicale en format A5.
     */
    public function prescriptionPdf(Request $request, Prescription $prescription): Response
    {
        $patient = $prescription->patient;
        $dentist = $prescription->dentist;
        $cabinet = $request->user()->cabinet;

        $pdf = Pdf::loadView('pdf.prescription', [
            'prescription' => $prescription,
            'items' => $prescription->items ?? [],
            'patient' => $patient,
            'dentist' => $dentist,
            'cabinet' => $cabinet,
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("ordonnance-{$patient->last_name}-{$prescription->id}.pdf");
    }

    /**
     * Génère le Devis Détaillé en format A4 à partir des actes planifiés ('planned').
     */
    public function quotePdf(Request $request, Patient $patient): Response
    {
        $cabinet = $request->user()->cabinet;
        $dentist = $request->user();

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
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("devis-dentaire-{$patient->last_name}-{$patient->id}.pdf");
    }

    /**
     * Génère la Feuille de Soins Mutuelle (CNSS / CNOPS) en format A4 à partir des actes réalisés ('completed').
     * Réservé aux forfaits DentiCare Pro et Clinic (canExportMutualForms).
     */
    public function insurancePdf(Request $request, Patient $patient): Response
    {
        $cabinet = $request->user()->cabinet;

        if (! $cabinet || ! $cabinet->canExportMutualForms()) {
            abort(403, 'L\'impression des feuilles de soins CNSS / CNOPS est réservée aux forfaits DentiCare Pro et Clinic. Veuillez mettre à niveau votre abonnement.');
        }

        $dentist = $request->user();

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
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("feuille-soins-{$patient->insurance_type}-{$patient->last_name}.pdf");
    }

    /**
     * Génère le Reçu d'Encaissement de Paiement en format A5.
     */
    public function receiptPdf(Request $request, Payment $payment): Response
    {
        $patient = $payment->patient;
        $cabinet = $request->user()->cabinet;

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment->load('recordedBy'),
            'patient' => $patient,
            'cabinet' => $cabinet,
        ])->setPaper('a5', 'landscape');

        return $pdf->stream("recu-paiement-{$payment->id}.pdf");
    }
}

