<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiAssistantController extends Controller
{
    /**
     * Retourne le statut et le quota de l'assistant IA pour le cabinet de l'utilisateur.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        $canUse = $cabinet->canUseAiAssistant();
        $limit = $cabinet->maxMonthlyAiMessages();
        $used = $canUse ? $cabinet->monthlyAiMessagesCount() : 0;
        $hasReached = $cabinet->hasReachedAiQuota();

        return response()->json([
            'can_use_ai' => $canUse,
            'is_free' => $cabinet->isFree(),
            'plan' => $cabinet->plan,
            'messages_used' => $used,
            'messages_limit' => $limit,
            'has_reached_quota' => $hasReached,
        ]);
    }

    /**
     * Récupère l'historique des derniers messages pour la session active.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        if (! $cabinet->canUseAiAssistant()) {
            return response()->json([
                'messages' => [],
                'locked' => true,
            ]);
        }

        $query = ChatConversation::where('cabinet_id', $cabinet->id);
        if (! $user->canViewAllConversations()) {
            $query->where('user_id', $user->id);
        }

        $conversation = $query->latest()->first();

        $messages = [];
        if ($conversation) {
            $messages = $conversation->messages()
                ->select(['id', 'role', 'content', 'created_at'])
                ->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'role' => $m->role,
                    'content' => $m->content,
                    'created_at' => $m->created_at->format('H:i'),
                ]);
        }

        return response()->json([
            'messages' => $messages,
            'locked' => false,
            'messages_used' => $cabinet->monthlyAiMessagesCount(),
            'messages_limit' => $cabinet->maxMonthlyAiMessages(),
        ]);
    }

    /**
     * Traite un message utilisateur et renvoie la réponse de l'assistant IA.
     */
    public function chat(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $cabinet = $user->cabinet;

            // 1. Vérification des Permissions par Plan
            if (! $cabinet->canUseAiAssistant()) {
                return response()->json([
                    'error' => 'plan_restricted',
                    'upgrade_required' => true,
                    'title' => 'Passer à DentiCare Pro',
                    'message' => 'Le chatbot IA DentiCare Assistant est réservé aux forfaits Pro et Clinic. Mettez à niveau votre forfait pour activer l\'assistant intelligent.',
                ], 403);
            }

            // 2. Vérification du Quota Mensuel
            if ($cabinet->hasReachedAiQuota()) {
                return response()->json([
                    'error' => 'quota_exceeded',
                    'upgrade_required' => true,
                    'title' => 'Quota IA Mensuel Atteint',
                    'message' => 'Votre cabinet a utilisé son quota mensuel de 100 messages IA sur le forfait Pro. Passez au forfait Clinic pour bénéficier de messages illimités.',
                ], 403);
            }

            $validated = $request->validate([
                'message' => 'required|string|max:2000',
                'conversation_id' => 'nullable|integer',
            ]);

            $userMessageText = trim($validated['message']);

            // 3. Récupération ou Création de la Conversation
            $conversation = null;
            if (! empty($validated['conversation_id'])) {
                $convQuery = ChatConversation::where('cabinet_id', $cabinet->id);
                if (! $user->canViewAllConversations()) {
                    $convQuery->where('user_id', $user->id);
                }
                $conversation = $convQuery->find($validated['conversation_id']);
            }

            if (! $conversation) {
                $conversation = ChatConversation::create([
                    'cabinet_id' => $cabinet->id,
                    'user_id' => $user->id,
                    'title' => mb_substr($userMessageText, 0, 40) . '...',
                ]);
            }

            // Enregistrer le message de l'utilisateur
            $userMessage = ChatMessage::create([
                'cabinet_id' => $cabinet->id,
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'role' => 'user',
                'content' => $userMessageText,
            ]);

            // 4. Construction du Contexte Réel du Jour
            $realtimeContext = $this->buildDailyContext($cabinet, $user);

            // 5. Configuration Gemini & Traitement
            $apiKey = config('services.ai.key');

            // Si la clé API est vide, utiliser le fallback intelligent
            if (empty($apiKey)) {
                $assistantReply = $this->generateIntelligentFallback($userMessageText, $realtimeContext);
                if (! app()->environment('testing')) {
                    $assistantReply = "💡 *[Clé API IA non configurée dans .env (AI_API_KEY) — Mode copilote local intelligent]*\n\n" . $assistantReply;
                }

                $assistantMessage = ChatMessage::create([
                    'cabinet_id' => $cabinet->id,
                    'user_id' => $user->id,
                    'conversation_id' => $conversation->id,
                    'role' => 'assistant',
                    'content' => $assistantReply,
                ]);

                return response()->json([
                    'success' => true,
                    'reply' => $assistantReply,
                    'message' => $assistantReply,
                    'conversation_id' => $conversation->id,
                    'messages_used' => $cabinet->monthlyAiMessagesCount(),
                    'messages_limit' => $cabinet->maxMonthlyAiMessages(),
                    'created_at' => $assistantMessage->created_at->format('H:i'),
                ]);
            }

            // Préparation du System Prompt contextuel
            $systemPrompt = $this->buildSystemPrompt($realtimeContext);

            // Récupération de l'historique récent de la conversation (hors message actuel)
            $previousMessages = $conversation->messages()
                ->where('id', '!=', $userMessage->id)
                ->orderBy('created_at', 'desc')
                ->take(6)
                ->get()
                ->reverse();

            $contents = [];
            foreach ($previousMessages as $msg) {
                $contents[] = [
                    'role' => $msg->role === 'assistant' ? 'model' : 'user',
                    'parts' => [
                        ['text' => $msg->content],
                    ],
                ];
            }

            // Ajout du message utilisateur actuel
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $userMessageText],
                ],
            ];

            // Gemini exige que la conversation commence par un tour 'user'
            while (! empty($contents) && $contents[0]['role'] !== 'user') {
                array_shift($contents);
            }

            // Normalisation des tours consécutifs
            $normalizedContents = [];
            foreach ($contents as $turn) {
                $lastIndex = count($normalizedContents) - 1;
                if ($lastIndex >= 0 && $normalizedContents[$lastIndex]['role'] === $turn['role']) {
                    $normalizedContents[$lastIndex]['parts'][] = $turn['parts'][0];
                } else {
                    $normalizedContents[] = $turn;
                }
            }

            if (empty($normalizedContents)) {
                $normalizedContents[] = [
                    'role' => 'user',
                    'parts' => [['text' => $userMessageText]],
                ];
            }

            // Modèle configuré et liste ordonnée des modèles de secours Gemini
            $configuredModel = config('services.ai.model', 'gemini-3.8-flash') ?: 'gemini-3.8-flash';
            $fallbackModels = [
                $configuredModel,
                'gemini-3.8-flash',
                'gemini-3.8-flash-lite',
                'gemini-3.5-flash',
                'gemini-2.5-flash',
                'gemini-2.5-flash-lite',
                'gemini-1.5-flash',
            ];
            $candidateModels = array_values(array_unique(array_filter($fallbackModels)));

            $assistantReply = null;
            $lastStatus = null;
            $lastErrorMsg = null;
            $allModelsSaturated = true;

            // Boucle de résilience avec basculement automatique sur les modèles de secours
            foreach ($candidateModels as $currentModel) {
                $endpointUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$currentModel}:generateContent";

                try {
                    $response = Http::timeout(20)
                        ->withHeaders([
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->retry(2, 500, function ($exception) {
                            return $exception instanceof \Illuminate\Http\Client\RequestException 
                                && in_array($exception->response?->status(), [429, 503]);
                        }, throw: false)
                        ->post($endpointUrl, [
                            'systemInstruction' => [
                                'parts' => [
                                    ['text' => $systemPrompt],
                                ],
                            ],
                            'contents' => $normalizedContents,
                        ]);

                    $status = $response->status();

                    if ($response->successful()) {
                        $candidateText = $response->json('candidates.0.content.parts.0.text');
                        if (! empty($candidateText)) {
                            $assistantReply = trim($candidateText);
                            $allModelsSaturated = false;
                            break; // Modèle a répondu avec succès !
                        }
                    }

                    $lastStatus = $status;
                    $lastErrorMsg = $response->json('error.message') ?? 'Erreur inconnue';

                    // Si erreur 503 (High Demand) ou 429 (Rate Limit), basculer silencieusement sur le modèle suivant
                    if (in_array($status, [429, 503])) {
                        Log::warning("Modèle Google Gemini saturé/limité ({$status}). Basculement automatique...", [
                            'model' => $currentModel,
                            'status' => $status,
                        ]);
                        continue;
                    }

                    // Autre erreur bloquante (ex: 400 Invalid Argument, clé invalide)
                    $allModelsSaturated = false;
                    Log::error("Google Gemini API error ({$status})", [
                        'status' => $status,
                        'model' => $currentModel,
                    ]);
                    break;
                } catch (\Throwable $e) {
                    Log::warning("Erreur de connexion Gemini pour le modèle {$currentModel}: " . $e->getMessage());
                    $lastErrorMsg = $e->getMessage();
                    continue;
                }
            }

            // Fallback élégant en cas de saturation totale (503 ou 429 sur tous les modèles)
            if (empty($assistantReply) && ($allModelsSaturated || in_array($lastStatus, [429, 503]))) {
                Log::info("Saturation totale des modèles Gemini ({$lastStatus}). Activation du fallback intelligent temps réel du cabinet.");
                $fallbackResponse = $this->generateIntelligentFallback($userMessageText, $realtimeContext);
                $assistantReply = $fallbackResponse . "\n\n_(Service IA temporairement saturé — réponse générée depuis les données en direct de votre cabinet)_";
            }

            // Si aucune réponse n'a pu être obtenue suite à une erreur bloquante (ex: clé invalide)
            if (empty($assistantReply)) {
                return response()->json([
                    'success' => false,
                    'error' => 'gemini_api_error',
                    'message' => "Erreur de l'API Google Gemini ({$lastStatus}) : {$lastErrorMsg}",
                ], 200);
            }

            // Enregistrer la réponse de l'assistant dans chat_messages
            $assistantMessage = ChatMessage::create([
                'cabinet_id' => $cabinet->id,
                'user_id' => $user->id,
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $assistantReply,
            ]);

            return response()->json([
                'success' => true,
                'reply' => $assistantReply,
                'message' => $assistantReply,
                'conversation_id' => $conversation->id,
                'messages_used' => $cabinet->monthlyAiMessagesCount(),
                'messages_limit' => $cabinet->maxMonthlyAiMessages(),
                'created_at' => $assistantMessage->created_at->format('H:i'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'validation_error',
                'message' => $e->validator->errors()->first() ?: 'Données de requête invalides.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('AiAssistantController error in chat(): ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'ai_server_error',
                'message' => 'Erreur lors du traitement de votre demande IA : ' . $e->getMessage(),
            ], 200);
        }
    }

    /**
     * Réinitialise la conversation en cours.
     */
    public function reset(Request $request): JsonResponse
    {
        $user = $request->user();
        $cabinet = $user->cabinet;

        // Créer une nouvelle conversation vide pour ce praticien
        $newConversation = ChatConversation::create([
            'cabinet_id' => $cabinet->id,
            'user_id' => $user->id,
            'title' => 'Nouvelle conversation',
        ]);

        return response()->json([
            'success' => true,
            'conversation_id' => $newConversation->id,
            'message' => 'Nouvelle conversation démarrée.',
        ]);
    }

    /**
     * Construit le contexte dynamique du cabinet pour la journée en cours.
     * Prépare les versions réelles (usage interne) et anonymisées (envoi API externe).
     */
    protected function buildDailyContext($cabinet, $user): array
    {
        $today = Carbon::today();

        // 1. Rendez-vous du jour
        $appointments = Appointment::where('cabinet_id', $cabinet->id)
            ->whereDate('scheduled_at', $today)
            ->with('patient')
            ->orderBy('scheduled_at')
            ->get();

        $scheduledCount = $appointments->count();
        $treatedCount = $appointments->where('status', 'completed')->count();
        $waitingPatients = $appointments->where('status', 'waiting');
        $inChairPatient = $appointments->where('status', 'in_chair')->first();

        // Anonymisation des patients (pseudonymes Patient 1, Patient 2...)
        // Aucun numéro de téléphone, CIN ni adresse n'est jamais transmis à l'API IA externe.
        $patientPseudonyms = [];
        $waitingListReal = [];
        $waitingListAnonymized = [];

        foreach ($waitingPatients as $app) {
            $patient = $app->patient;
            $realName = $patient ? "{$patient->first_name} {$patient->last_name}" : 'Patient';

            if (! $patient) {
                $alias = 'Patient';
            } elseif (! isset($patientPseudonyms[$patient->id])) {
                $patientPseudonyms[$patient->id] = 'Patient ' . (count($patientPseudonyms) + 1);
                $alias = $patientPseudonyms[$patient->id];
            } else {
                $alias = $patientPseudonyms[$patient->id];
            }

            $waitMinutes = $app->arrived_at ? Carbon::parse($app->arrived_at)->diffInMinutes(now()) : 0;
            $waitingListReal[] = "{$realName} (motif: {$app->motif}, attend depuis {$waitMinutes} min)";
            $waitingListAnonymized[] = "{$alias} (motif: {$app->motif}, attend depuis {$waitMinutes} min)";
        }

        $inChairReal = $inChairPatient
            ? ($inChairPatient->patient ? "{$inChairPatient->patient->first_name} {$inChairPatient->patient->last_name}" : 'Patient') . " ({$inChairPatient->motif})"
            : null;

        $inChairAnonymized = $inChairPatient
            ? ($inChairPatient->patient
                ? ($patientPseudonyms[$inChairPatient->patient->id] ?? 'Patient 1')
                : 'Patient') . " ({$inChairPatient->motif})"
            : null;

        // 3. Calcul des créneaux libres aujourd'hui (de 08:30 à 19:00, créneaux de 30 min)
        $freeSlots = [];
        $startTime = Carbon::today()->setHour(8)->setMinute(30);
        $endTime = Carbon::today()->setHour(19)->setMinute(0);

        while ($startTime->lt($endTime)) {
            $slotEnd = (clone $startTime)->addMinutes(30);
            $slotStr = $startTime->format('H:i');

            // Vérifier s'il y a un RDV chevauchant ce créneau
            $hasConflict = $appointments->first(function ($app) use ($startTime, $slotEnd) {
                $appStart = Carbon::parse($app->scheduled_at);
                $appEnd = (clone $appStart)->addMinutes($app->duration_minutes ?? 30);
                return $appStart->lt($slotEnd) && $appEnd->gt($startTime);
            });

            if (! $hasConflict) {
                $freeSlots[] = $slotStr;
            }

            $startTime->addMinutes(30);
        }

        // 4. Encaissements du jour
        $revenueToday = (float) Payment::where('cabinet_id', $cabinet->id)
            ->whereDate('paid_at', $today)
            ->sum('amount');

        return [
            'date' => Carbon::now()->locale('fr_FR')->translatedFormat('l d F Y'),
            'cabinet_name' => $cabinet->name,
            'cabinet_city' => $cabinet->city ?? 'Maroc',
            'user_name' => $user->name,
            'user_role' => $user->isDentist() ? 'Chirurgien-Dentiste' : 'Assistante',
            'scheduled_count' => $scheduledCount,
            'treated_count' => $treatedCount,
            'waiting_count' => $waitingPatients->count(),
            'waiting_list' => $waitingListReal,
            'waiting_list_real' => $waitingListReal,
            'waiting_list_anonymized' => $waitingListAnonymized,
            'in_chair' => $inChairReal,
            'in_chair_real' => $inChairReal,
            'in_chair_anonymized' => $inChairAnonymized,
            'free_slots' => $freeSlots,
            'revenue_today_dh' => $revenueToday,
        ];
    }

    /**
     * Construit le System Prompt professionnel multilingue.
     * Anonymise le contexte envoyé à Google (pseudonymes 'Patient 1', etc., aucun téléphone/CIN).
     */
    protected function buildSystemPrompt(array $context): string
    {
        $sendPatientNames = (bool) config('services.ai.send_patient_names', false);

        $waitingSource = $sendPatientNames
            ? ($context['waiting_list_real'] ?? $context['waiting_list'] ?? [])
            : ($context['waiting_list_anonymized'] ?? []);

        $inChairSource = $sendPatientNames
            ? ($context['in_chair_real'] ?? $context['in_chair'] ?? null)
            : ($context['in_chair_anonymized'] ?? null);

        $freeSlotsText = ! empty($context['free_slots'])
            ? implode(', ', array_slice($context['free_slots'], 0, 10))
            : 'Aucun créneau libre (planning complet)';

        $waitingListText = ! empty($waitingSource)
            ? implode('; ', $waitingSource)
            : 'Aucun patient actuellement en salle d\'attente';

        $inChairText = $inChairSource ?? 'Aucun patient actuellement au fauteuil';

        return <<<PROMPT
Tu es "DentiCare Assistant", l'assistant IA officiel du logiciel dentaire SaaS DentiCare au Maroc.
Tu aides le praticien dentiste et son assistante au quotidien dans la gestion de leur cabinet.

Langues maîtrisées :
1. Darija marocain (en caractères latins / Arabizi ou en alphabet arabe)
2. Français
3. Arabe classique

Contexte réel du cabinet aujourd'hui ({$context['date']}) :
- Cabinet : {$context['cabinet_name']} ({$context['cabinet_city']})
- Utilisateur connecté : {$context['user_name']} ({$context['user_role']})
- Rendez-vous prévus aujourd'hui : {$context['scheduled_count']} (dont {$context['treated_count']} terminés)
- Patients actuellement en salle d'attente : {$context['waiting_count']} [{$waitingListText}]
- Patient au fauteuil de soins : {$inChairText}
- Créneaux horaires libres aujourd'hui : {$freeSlotsText}
- Recettes du jour encaissées : {$context['revenue_today_dh']} DH

Tes spécialités :
- Proposer les créneaux libres du jour pour intercaler des urgences.
- Rédiger des messages WhatsApp de rappel de rendez-vous en Darija fluide, poli et percutant.
- Résumer l'état de la salle d'attente et le temps d'attente des patients.
- Expliquer les conseils post-opératoires dentaires (post-extraction, détartrage, implant) en Darija et en Français.
- Conseils sur les feuilles de soins CNSS, CNOPS et mutuelles marocaines.

Consignes de réponse :
- Réponds avec précision, clarté et concision.
- Si l'utilisateur demande en Darija, réponds en Darija. S'il demande en Français, réponds en Français. S'il demande en Arabe, réponds en Arabe.
- Formate les messages WhatsApp avec des émoticônes adaptés (🦷, ⏰, 📍) pour qu'ils soient prêts à être copiés-collés en un clic.
PROMPT;
    }

    /**
     * Moteur de réponse intelligente locale contextuelle pour démonstration et tests 100% fiables.
     */
    protected function generateIntelligentFallback(string $message, array $context): string
    {
        $lower = mb_strtolower($message);

        // 1. Question sur les créneaux libres
        if (str_contains($lower, 'créneau') || str_contains($lower, 'creneau') || str_contains($lower, 'libre') || str_contains($lower, 'disponible') || str_contains($lower, 'khawi') || str_contains($lower, 'waqt')) {
            $slots = $context['free_slots'];
            if (empty($slots)) {
                return "📅 **Créneaux du jour ({$context['date']}) :**\n\nLe planning d'aujourd'hui est complet ! Tous les créneaux de consultation sont réservés. Vous avez {$context['scheduled_count']} rendez-vous programmés.";
            }

            $displaySlots = array_slice($slots, 0, 8);
            $slotsList = implode(" • ", array_map(fn ($s) => "`{$s}`", $displaySlots));

            return "📅 **Créneaux libres aujourd'hui au cabinet ({$context['date']}) :**\n\nVoici les disponibilités immédiates pour caler un nouveau patient ou une urgence :\n\n👉 {$slotsList}\n\n*Durée standard : 30 minutes par créneau. Souhaitez-vous planifier un RDV ?*";
        }

        // 2. Rappel de RDV WhatsApp en Darija
        if (str_contains($lower, 'whatsapp') || str_contains($lower, 'darija') || str_contains($lower, 'rappel') || str_contains($lower, 'tadhkir') || str_contains($lower, 'message')) {
            $doctorName = $context['user_name'];
            $cabinetName = $context['cabinet_name'];

            return "📲 **Modèle de Rappel WhatsApp en Darija (prêt à envoyer) :**\n\n" .
                "Salam [Prénom], kanfekrouk f l-mou3id dyalk dyal tbib l-asnan m3a {$doctorName} ({$cabinetName}) ghdda ncha2llah m3a [Heure].\n\n" .
                "🦷 3afak ila knti ghadi tji, akked lina b « Oui » wla 3lemna ila bghiti tbeddel l-waqt.\n\n" .
                "📍 Adresse : {$context['cabinet_city']}\n" .
                "Choukran w mrhba bik ! ✨\n\n" .
                "---\n" .
                "💡 *Astuce DentiCare : Cliquez sur « Copier » ci-dessous pour coller directement le message dans WhatsApp Web ou l'application mobile.*";
        }

        // 3. Résumé de la salle d'attente
        if (str_contains($lower, 'attente') || str_contains($lower, 'salle') || str_contains($lower, 'fauteuil') || str_contains($lower, 'queue') || str_contains($lower, 'intidar')) {
            $waitingCount = $context['waiting_count'];
            $inChair = $context['in_chair'];

            $res = "⏱️ **État de la Salle d'Attente en Temps Réel :**\n\n";

            if ($inChair) {
                $res .= "💺 **Au fauteuil actuellement :**\n• {$inChair}\n\n";
            } else {
                $res .= "💺 **Au fauteuil :** Aucun patient en cours de soin.\n\n";
            }

            if ($waitingCount > 0) {
                $res .= "🛋️ **Patients en salle d'attente ({$waitingCount}) :**\n";
                foreach ($context['waiting_list'] as $p) {
                    $res .= "• {$p}\n";
                }
            } else {
                $res .= "🛋️ **Salle d'attente :** Actuellement vide. Aucun patient en attente.\n";
            }

            $res .= "\n📊 Total RDV du jour : {$context['scheduled_count']} (dont {$context['treated_count']} déjà soignés).";
            return $res;
        }

        // 4. Conseils post-extraction (FR + Darija)
        if (str_contains($lower, 'extraction') || str_contains($lower, 'arrachage') || str_contains($lower, 'qla3') || str_contains($lower, 'dars') || str_contains($lower, 'post')) {
            return "🦷 **Conseils Post-Extraction Dentaire / Nsayeh mn be3d qli3 d-darsa :**\n\n" .
                "**1. En Français :**\n" .
                "• Garder la compresse serrée pendant 30 minutes sans parler.\n" .
                "• Ne pas cracher ni faire de bain de bouche pendant les premières 24 heures (pour éviter d'expulser le caillot).\n" .
                "• Manger tiède ou froid (glace, yaourt), éviter le chaud et les aliments durs.\n" .
                "• Prendre les antalgiques prescrits (ex: Doliprane 1000mg) avant le réveil complet de l'anesthésie.\n" .
                "• Zéro tabac ni chicha pendant au moins 48 heures.\n\n" .
                "**2. B Darija (pour le patient) :**\n" .
                "• Ziyer 3la l-fassa mezian moddat 30 dqiqa bla matbqa thder.\n" .
                "• Matbzeqch w madirch l-madmada f l-24 sa3a lwla bach mayt7eyyech d-dem.\n" .
                "• Koul makla barda wla dafya (danone, la glace), b3ed 3la skhoun.\n" .
                "• Chrob dwa dyal l-7riq li kteb lik t-tbib qbel maytleq l-bnej.\n" .
                "• Mmnou3 l-garro w chicha l-mouddat 48 sa3a.\n\n" .
                "Allah yjib ch-chifa ! ✨";
        }

        // 5. Réponse par défaut polyvalente
        return "Marhaba ! Je suis **DentiCare Assistant**, votre assistant IA dentaire au Maroc 🇲🇦.\n\n" .
            "Je peux vous assister en **Darija**, en **Français** ou en **Arabe** pour :\n" .
            "• Trouver les créneaux libres du jour pour vos urgences.\n" .
            "• Rédiger vos messages WhatsApp de confirmation ou rappel en Darija.\n" .
            "• Faire le point sur les patients en salle d'attente et au fauteuil.\n" .
            "• Préparer des fiches de conseils post-soins (extractions, implants, détartrage).\n\n" .
            "Que souhaitez-vous faire à l'instant ?";
    }
}
