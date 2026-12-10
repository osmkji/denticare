<?php

namespace App\Http\Controllers;

use App\Models\Cabinet;
use App\Services\CabinetTranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CabinetBrandingController extends Controller
{
    private const ALLOWED_MIME_TYPES = [
        'image/png',
        'image/jpeg',
    ];

    /**
     * Vérifie strictement que l'utilisateur connecté est le chirurgien-dentiste titulaire.
     */
    protected function authorizeDentist(Request $request): void
    {
        abort_if(
            ! $request->user() || ! $request->user()->isDentist(),
            403,
            'Accès réservé au chirurgien-dentiste titulaire du cabinet.'
        );
    }

    /**
     * Affiche la page Paramètres > Documents & Carte de Visite avec aperçu en direct.
     */
    public function edit(Request $request): Response
    {
        $this->authorizeDentist($request);

        $user = $request->user();
        $cabinet = $user->cabinet;

        return Inertia::render('Settings/Branding', [
            'cabinet' => [
                'id' => $cabinet->id,
                'name' => $cabinet->name,
                'name_ar' => $cabinet->name_ar,
                'address' => $cabinet->address,
                'address_ar' => $cabinet->address_ar,
                'phone' => $cabinet->phone,
                'city' => $cabinet->city,
                'city_ar' => $cabinet->city_ar,
                'email' => $cabinet->email,
                'website' => $cabinet->website,
                'specialty' => $cabinet->specialty,
                'specialty_ar' => $cabinet->specialty_ar,
                'inpe_number' => $cabinet->inpe_number,
                'ice_number' => $cabinet->ice_number,
                'brand_color' => $cabinet->brand_color ?: '#0f4c5c',
                'secondary_color' => $cabinet->secondary_color ?: '#2a9d8f',
                'document_footer' => $cabinet->document_footer,
                'template_style' => $cabinet->template_style ?: 'modern',
                'has_logo' => ! empty($cabinet->logo_path) && Storage::disk('public')->exists($cabinet->logo_path),
                'has_stamp_signature' => ! empty($cabinet->stamp_signature_path) && Storage::disk('public')->exists($cabinet->stamp_signature_path),
                'logo_url' => (! empty($cabinet->logo_path) && Storage::disk('public')->exists($cabinet->logo_path))
                    ? route('settings.branding.asset', ['type' => 'logo', 'v' => substr(md5($cabinet->logo_path), 0, 8)])
                    : null,
                'stamp_signature_url' => (! empty($cabinet->stamp_signature_path) && Storage::disk('public')->exists($cabinet->stamp_signature_path))
                    ? route('settings.branding.asset', ['type' => 'stamp', 'v' => substr(md5($cabinet->stamp_signature_path), 0, 8)])
                    : null,
            ],
            'dentistName' => $user->name,
        ]);
    }

    /**
     * Enregistre les paramètres d'identité visuelle, identifiants légaux, fichiers
     * et génère automatiquement la traduction arabe via Gemini si nécessaire.
     */
    public function update(Request $request, CabinetTranslationService $translator): RedirectResponse
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'specialty' => 'nullable|string|max:255',
            'specialty_ar' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'address_ar' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'city_ar' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'inpe_number' => 'nullable|string|max:50',
            'ice_number' => 'nullable|string|max:50',
            'brand_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'document_footer' => 'nullable|string|max:1000',
            'template_style' => 'required|in:classic,modern,minimal',
            'logo' => [
                'nullable',
                'file',
                'mimes:png,jpg,jpeg',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value instanceof UploadedFile && ! $this->isValidUploadedImage($value)) {
                        $fail('Type de fichier non autorisé. Seules les images PNG ou JPG valides sont acceptées.');
                    }
                },
            ],
            'stamp_signature' => [
                'nullable',
                'file',
                'mimes:png,jpg,jpeg',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value instanceof UploadedFile && ! $this->isValidUploadedImage($value)) {
                        $fail('Type de fichier non autorisé. Seules les images PNG ou JPG valides sont acceptées.');
                    }
                },
            ],
            'remove_logo' => 'nullable|boolean',
            'remove_stamp_signature' => 'nullable|boolean',
        ], [
            'brand_color.regex' => 'La couleur principale doit être un code hexadécimal valide (ex: #0f4c5c).',
            'secondary_color.regex' => 'La couleur secondaire doit être un code hexadécimal valide (ex: #2a9d8f).',
            'logo.mimes' => 'Le logo doit être une image PNG ou JPG.',
            'stamp_signature.mimes' => 'Le cachet / signature doit être une image PNG ou JPG.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'specialty' => $validated['specialty'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'email' => $validated['email'] ?? null,
            'website' => $validated['website'] ?? null,
            'inpe_number' => $validated['inpe_number'] ?? null,
            'ice_number' => $validated['ice_number'] ?? null,
            'brand_color' => strtolower($validated['brand_color']),
            'secondary_color' => strtolower($validated['secondary_color']),
            'document_footer' => $validated['document_footer'] ?? null,
            'template_style' => $validated['template_style'],
        ];

        $directory = "cabinets/{$cabinet->id}";

        if ($request->boolean('remove_logo')) {
            $this->deleteCabinetAsset($cabinet, $cabinet->logo_path);
            $payload['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            $this->deleteCabinetAsset($cabinet, $cabinet->logo_path);
            $payload['logo_path'] = $request->file('logo')->store($directory, 'public');
        }

        if ($request->boolean('remove_stamp_signature')) {
            $this->deleteCabinetAsset($cabinet, $cabinet->stamp_signature_path);
            $payload['stamp_signature_path'] = null;
        }

        if ($request->hasFile('stamp_signature')) {
            $this->deleteCabinetAsset($cabinet, $cabinet->stamp_signature_path);
            $payload['stamp_signature_path'] = $request->file('stamp_signature')->store($directory, 'public');
        }

        // Détecter quels champs doivent être traduits automatiquement en arabe
        $fieldMap = [
            'name' => 'name_ar',
            'specialty' => 'specialty_ar',
            'address' => 'address_ar',
            'city' => 'city_ar',
        ];

        $needsTranslation = false;
        foreach ($fieldMap as $frField => $arField) {
            $newFr = trim((string) ($payload[$frField] ?? ''));
            $oldFr = trim((string) ($cabinet->{$frField} ?? ''));
            $submittedAr = trim((string) ($validated[$arField] ?? ($cabinet->{$arField} ?? '')));

            if ($newFr === '') {
                $payload[$arField] = null;
            } else {
                // Conserver les éventuels ajustements manuels s'ils n'ont pas besoin d'être régénérés
                $payload[$arField] = $submittedAr !== '' ? $submittedAr : null;
                if ($newFr !== $oldFr || $submittedAr === '') {
                    $needsTranslation = true;
                }
            }
        }

        $arabicTranslated = false;
        if ($needsTranslation) {
            $translationResult = $translator->translateToArabic([
                'name' => $payload['name'],
                'specialty' => $payload['specialty'],
                'address' => $payload['address'],
                'city' => $payload['city'],
            ]);

            if ($translationResult['translated']) {
                $translations = $translationResult['translations'];
                foreach ($fieldMap as $frField => $arField) {
                    $newFr = trim((string) ($payload[$frField] ?? ''));
                    $oldFr = trim((string) ($cabinet->{$frField} ?? ''));
                    $submittedAr = trim((string) ($validated[$arField] ?? ''));

                    if ($newFr !== '' && ($newFr !== $oldFr || $submittedAr === '')) {
                        $translatedVal = trim((string) ($translations[$arField] ?? ''));
                        if ($translatedVal !== '') {
                            $payload[$arField] = $translatedVal;
                        }
                    }
                }
                $arabicTranslated = true;
            }
        }

        $cabinet->update($payload);

        $redirect = back()->with('success', 'Identité visuelle et modèles PDF du cabinet enregistrés avec succès.');
        if ($arabicTranslated) {
            $redirect->with('arabic_translated', true);
        }

        return $redirect;
    }

    /**
     * Endpoint dédié : traduit automatiquement les champs français du cabinet vers l'arabe via Gemini
     * et persiste les traductions en base de données.
     */
    public function translateToArabic(Request $request, CabinetTranslationService $translator): JsonResponse|RedirectResponse
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'specialty' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
        ]);

        $source = [
            'name' => array_key_exists('name', $validated) ? ($validated['name'] ?? '') : ($cabinet->name ?? ''),
            'specialty' => array_key_exists('specialty', $validated) ? ($validated['specialty'] ?? '') : ($cabinet->specialty ?? ''),
            'address' => array_key_exists('address', $validated) ? ($validated['address'] ?? '') : ($cabinet->address ?? ''),
            'city' => array_key_exists('city', $validated) ? ($validated['city'] ?? '') : ($cabinet->city ?? ''),
        ];

        $result = $translator->translateToArabic($source);

        if (! $result['success']) {
            $errorMsg = $result['reason'] === 'missing_api_key'
                ? 'Clé API IA (AI_API_KEY) non configurée dans l\'environnement.'
                : 'Service de traduction IA temporairement indisponible. Vous pouvez saisir la traduction manuellement.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $result['reason'] ?? 'translation_failed',
                    'message' => $errorMsg,
                ], $result['reason'] === 'missing_api_key' ? 422 : 503);
            }

            return back()->with('error', $errorMsg);
        }

        $translations = [
            'name_ar' => trim((string) ($result['translations']['name_ar'] ?? '')) ?: null,
            'specialty_ar' => trim((string) ($result['translations']['specialty_ar'] ?? '')) ?: null,
            'address_ar' => trim((string) ($result['translations']['address_ar'] ?? '')) ?: null,
            'city_ar' => trim((string) ($result['translations']['city_ar'] ?? '')) ?: null,
        ];

        $cabinet->update($translations);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'translated' => true,
                'model' => $result['model'],
                'translations' => $translations,
                'message' => 'Traduction arabe générée automatiquement.',
            ]);
        }

        return back()
            ->with('success', 'Traduction arabe générée automatiquement.')
            ->with('arabic_translated', true);
    }

    /**
     * Supprime le logo ou le cachet/signature du cabinet.
     */
    public function destroyAsset(Request $request, string $type): RedirectResponse
    {
        $this->authorizeDentist($request);

        abort_unless(in_array($type, ['logo', 'stamp'], true), 404);

        $cabinet = $request->user()->cabinet;

        if ($type === 'logo') {
            $this->deleteCabinetAsset($cabinet, $cabinet->logo_path);
            $cabinet->update(['logo_path' => null]);
        } else {
            $this->deleteCabinetAsset($cabinet, $cabinet->stamp_signature_path);
            $cabinet->update(['stamp_signature_path' => null]);
        }

        return back()->with('success', $type === 'logo' ? 'Logo supprimé.' : 'Cachet et signature supprimés.');
    }

    /**
     * Sert en streaming sécurisé le logo ou cachet du cabinet courant.
     */
    public function asset(Request $request, string $type): StreamedResponse
    {
        $this->authorizeDentist($request);

        abort_unless(in_array($type, ['logo', 'stamp'], true), 404);

        $cabinet = $request->user()->cabinet;
        $path = $type === 'logo' ? $cabinet->logo_path : $cabinet->stamp_signature_path;

        if (empty($path) || ! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    /**
     * Vérifie le type MIME réel et la signature binaire d'une image PNG ou JPG.
     */
    protected function isValidUploadedImage(UploadedFile $file): bool
    {
        if (! in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES, true)) {
            return false;
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath) || filesize($realPath) === 0) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? finfo_file($finfo, $realPath) : null;
        if ($finfo) {
            finfo_close($finfo);
        }

        if (! in_array($realMime, self::ALLOWED_MIME_TYPES, true)) {
            return false;
        }

        $imageInfo = @getimagesize($realPath);

        return $imageInfo !== false && in_array($imageInfo[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true);
    }

    /**
     * Supprime un ancien fichier d'identité s'il appartient bien au dossier du cabinet.
     */
    protected function deleteCabinetAsset(Cabinet $cabinet, ?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $expectedPrefix = "cabinets/{$cabinet->id}/";
        if (str_starts_with($path, $expectedPrefix) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
