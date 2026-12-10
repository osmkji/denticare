<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PatientDocumentController extends Controller
{
    /**
     * Télécharge ou affiche en streaming un document protégé avec vérification des droits.
     */
    public function download(PatientDocument $document)
    {
        Gate::authorize('view', $document);

        $disk = 'private';
        if (!Storage::disk('private')->exists($document->file_path)) {
            if (Storage::disk('public')->exists($document->file_path)) {
                $disk = 'public';
            } else {
                abort(404, 'Document introuvable.');
            }
        }

        return Storage::disk($disk)->response($document->file_path);
    }

    /**
     * Enregistre un document clinique (radio, photo, compte-rendu) pour le patient.
     */
    public function store(Request $request, Patient $patient): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', PatientDocument::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:xray,photo,other',
            'file' => 'required|file|max:20480|mimes:jpg,jpeg,png,webp,pdf',
        ]);

        $file = $request->file('file');
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!in_array($file->getMimeType(), $allowedMimes, true)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Type de fichier non autorisé. Types acceptés : JPG, PNG, WEBP, PDF.',
                    'errors' => ['file' => ['Type de fichier non autorisé. Types acceptés : JPG, PNG, WEBP, PDF.']]
                ], 422);
            }
            return back()->withErrors(['file' => 'Type de fichier non autorisé. Types acceptés : JPG, PNG, WEBP, PDF.']);
        }

        $path = $file->store("patients/{$patient->id}/documents", 'private');

        $document = PatientDocument::create([
            'cabinet_id' => $request->user()->cabinet_id,
            'patient_id' => $patient->id,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'file_path' => $path,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'document' => $document,
                'message' => 'Document téléversé avec succès.',
            ], 201);
        }

        return back()->with('success', "Document « {$document->title} » ajouté au dossier du patient.");
    }

    /**
     * Supprime un document du dossier patient et efface le fichier physique.
     */
    public function destroy(PatientDocument $document): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $document);

        if ($document->file_path) {
            if (Storage::disk('private')->exists($document->file_path)) {
                Storage::disk('private')->delete($document->file_path);
            } elseif (Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
        }

        $title = $document->title;
        $document->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', "Document « {$title} » supprimé.");
    }
}

