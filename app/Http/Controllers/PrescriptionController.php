<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PrescriptionController extends Controller
{
    /**
     * Liste des médicaments disponibles pour le cabinet (y compris catalogue national).
     */
    public function medications(Request $request): JsonResponse
    {
        $meds = Medication::where('cabinet_id', $request->user()->cabinet_id)
            ->orWhereNull('cabinet_id')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return response()->json($meds);
    }

    /**
     * Enregistre une nouvelle ordonnance médicale pour un patient.
     */
    public function store(Request $request, Patient $patient): RedirectResponse|JsonResponse
    {
        abort_if(! $request->user()->isDentist(), 403, 'Seul le chirurgien-dentiste est autorisé à rédiger une ordonnance médicale.');

        $validated = $request->validate([
            'prescribed_at' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:255',
            'items.*.posology' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $prescription = Prescription::create([
            'cabinet_id' => $request->user()->cabinet_id,
            'patient_id' => $patient->id,
            'dentist_id' => $request->user()->id,
            'prescribed_at' => $validated['prescribed_at'],
            'items' => $validated['items'],
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'prescription' => $prescription,
                'pdf_url' => route('pdf.prescription', $prescription->id),
            ], 201);
        }

        return back()->with('success', 'Ordonnance médicale générée avec succès.');
    }
}

