<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CabinetTranslationService
{
    /**
     * Traduit les coordonnées du cabinet dentaire (nom, spécialité, adresse, ville)
     * du français vers l'arabe médical professionnel via Google Gemini (avec fallback anti-503).
     *
     * @param  array{name?: ?string, specialty?: ?string, address?: ?string, city?: ?string}  $fields
     * @return array{
     *   success: bool,
     *   translated: bool,
     *   model: ?string,
     *   reason: ?string,
     *   translations: array{name_ar?: string, specialty_ar?: string, address_ar?: string, city_ar?: string}
     * }
     */
    public function translateToArabic(array $fields): array
    {
        $source = [
            'name' => trim((string) ($fields['name'] ?? '')),
            'specialty' => trim((string) ($fields['specialty'] ?? '')),
            'address' => trim((string) ($fields['address'] ?? '')),
            'city' => trim((string) ($fields['city'] ?? '')),
        ];

        $hasContent = array_filter($source, fn ($val) => $val !== '');
        if (empty($hasContent)) {
            return [
                'success' => true,
                'translated' => false,
                'model' => null,
                'reason' => 'empty_source',
                'translations' => [
                    'name_ar' => '',
                    'specialty_ar' => '',
                    'address_ar' => '',
                    'city_ar' => '',
                ],
            ];
        }

        $apiKey = config('services.ai.key');
        if (empty($apiKey)) {
            return [
                'success' => false,
                'translated' => false,
                'model' => null,
                'reason' => 'missing_api_key',
                'translations' => [],
            ];
        }

        $configuredModel = config('services.ai.model', 'gemini-3.8-flash') ?: 'gemini-3.8-flash';
        $candidateModels = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-3.8-flash',
            'gemini-3.8-flash-lite',
            'gemini-3.5-flash',
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-1.5-flash',
        ])));

        $systemInstruction = <<<'PROMPT'
Tu es un traducteur médical expert spécialisé en médecine dentaire au Maroc (français -> arabe moderne standard).
Traduis les champs d'identité d'un cabinet dentaire fournis en JSON vers un arabe médical professionnel, clair et élégant adapté à une ordonnance médicale officielle.

Exemples attendus :
- "cabinet dentaire abdelmoumen" -> "عيادة طب الأسنان عبد المومن"
- "Chirurgien-Dentiste • Soins & Implantologie" -> "طبيب وجراح الأسنان • علاج وزراعة الأسنان"
- "casablanca" -> "الدار البيضاء"

Règles strictes :
1. Réponds UNIQUEMENT avec un objet JSON valide sans aucun texte autour ni balise markdown.
2. Les clés exactes doivent être : "name_ar", "specialty_ar", "address_ar", "city_ar".
3. Si un champ d'entrée est vide (""), retourne "" pour sa clé arabe.
4. Conserve les numéros (numéro de rue, étage, appartement) en chiffres standard (0-9).
PROMPT;

        $userPrompt = "Traduis ce cabinet dentaire en arabe médical professionnel :\n" . json_encode($source, JSON_UNESCAPED_UNICODE);

        $lastStatus = null;

        foreach ($candidateModels as $currentModel) {
            $endpointUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent";

            try {
                $response = Http::timeout(15)
                    ->withHeaders([
                        'x-goog-api-key' => $apiKey,
                    ])
                    ->retry(2, 400, function ($exception) {
                        return $exception instanceof RequestException
                            && in_array($exception->response?->status(), [429, 503], true);
                    }, throw: false)
                    ->post($endpointUrl, [
                        'systemInstruction' => [
                            'parts' => [
                                ['text' => $systemInstruction],
                            ],
                        ],
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [
                                    ['text' => $userPrompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                $status = $response->status();

                if ($response->successful()) {
                    $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
                    $parsed = $this->parseJsonTranslations($rawText);

                    if ($parsed !== null) {
                        return [
                            'success' => true,
                            'translated' => true,
                            'model' => $currentModel,
                            'reason' => null,
                            'translations' => [
                                'name_ar' => $source['name'] === '' ? '' : ($parsed['name_ar'] ?? ''),
                                'specialty_ar' => $source['specialty'] === '' ? '' : ($parsed['specialty_ar'] ?? ''),
                                'address_ar' => $source['address'] === '' ? '' : ($parsed['address_ar'] ?? ''),
                                'city_ar' => $source['city'] === '' ? '' : ($parsed['city_ar'] ?? ''),
                            ],
                        ];
                    }
                }

                $lastStatus = $status;

                if (in_array($status, [404, 429, 503], true)) {
                    Log::warning('Gemini translation fallback triggered', [
                        'model' => $currentModel,
                        'status' => $status,
                    ]);
                    continue;
                }

                Log::error('Gemini translation error', [
                    'model' => $currentModel,
                    'status' => $status,
                ]);
                break;
            } catch (\Throwable $e) {
                Log::warning('Gemini translation connection error', [
                    'model' => $currentModel,
                ]);
                continue;
            }
        }

        return [
            'success' => false,
            'translated' => false,
            'model' => null,
            'reason' => $lastStatus ? "http_{$lastStatus}" : 'translation_unavailable',
            'translations' => [],
        ];
    }

    /**
     * Extrait et nettoie le JSON retourné par Gemini.
     *
     * @return array<string, string>|null
     */
    protected function parseJsonTranslations(string $rawText): ?array
    {
        $clean = trim($rawText);
        if ($clean === '') {
            return null;
        }

        // Retirer d'éventuelles balises markdown ```json ... ```
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/im', '', $clean) ?? $clean;
        $clean = trim($clean);

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            if (preg_match('/\{.*\}/s', $clean, $match)) {
                $decoded = json_decode($match[0], true);
            }
        }

        if (! is_array($decoded)) {
            return null;
        }

        $result = [];
        foreach (['name_ar', 'specialty_ar', 'address_ar', 'city_ar'] as $key) {
            if (isset($decoded[$key]) && is_string($decoded[$key])) {
                $result[$key] = trim($decoded[$key]);
            }
        }

        return empty($result) ? null : $result;
    }
}
