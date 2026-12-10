<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Patient;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected Cabinet $freeCabinet;
    protected Cabinet $proCabinet;
    protected Cabinet $clinicCabinet;
    protected User $dentistFree;
    protected User $dentistPro;
    protected User $assistantPro;

    protected function setUp(): void
    {
        parent::setUp();

        // Cabinet Gratuit
        $this->freeCabinet = Cabinet::create([
            'name' => 'Cabinet Dentaire Gratuit Test',
            'city' => 'Rabat',
            'plan' => 'free',
        ]);
        $this->dentistFree = User::create([
            'cabinet_id' => $this->freeCabinet->id,
            'name' => 'Dr. Free',
            'email' => 'free@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Cabinet Pro
        $this->proCabinet = Cabinet::create([
            'name' => 'Cabinet Dentaire Dr. Alami',
            'city' => 'Casablanca',
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $this->dentistPro = User::create([
            'cabinet_id' => $this->proCabinet->id,
            'name' => 'Dr. Karim Alami',
            'email' => 'pro@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $this->assistantPro = User::create([
            'cabinet_id' => $this->proCabinet->id,
            'name' => 'Sara Assistante',
            'email' => 'sara@denticare.ma',
            'role' => 'assistant',
            'password' => bcrypt('password'),
            'is_active' => true,
            'permissions' => User::defaultAssistantPermissions(),
        ]);

        // Cabinet Clinic
        $this->clinicCabinet = Cabinet::create([
            'name' => 'Clinique Dentaire Oasis',
            'city' => 'Marrakech',
            'plan' => 'clinic',
            'subscription_ends_at' => now()->addMonth(),
        ]);
    }

    /**
     * Test 1 : Le plan Free bloque l'accès au Chatbot IA (403 et invite d'upgrade).
     */
    public function test_free_plan_blocks_ai_assistant_with_upgrade_prompt(): void
    {
        $response = $this->actingAs($this->dentistFree)->postJson(route('ai.chat'), [
            'message' => 'Bonjour, quels sont les créneaux libres aujourd\'hui ?',
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'error' => 'plan_restricted',
            'upgrade_required' => true,
        ]);

        $this->assertDatabaseCount('chat_messages', 0, 'tenant');
    }

    /**
     * Test 2 : Le plan Pro autorise l'échange IA et enregistre la conversation dans la base.
     */
    public function test_pro_plan_allows_ai_chat_and_persists_messages(): void
    {
        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Quels sont les créneaux libres aujourd\'hui ?',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'reply',
            'conversation_id',
            'messages_used',
            'messages_limit',
        ]);

        $response->assertJson([
            'success' => true,
            'messages_used' => 1,
            'messages_limit' => 100,
        ]);

        // Vérification de la persistance en base : 1 message utilisateur + 1 réponse assistant
        $this->assertDatabaseHas('chat_messages', [
            'cabinet_id' => $this->proCabinet->id,
            'user_id' => $this->dentistPro->id,
            'role' => 'user',
            'content' => 'Quels sont les créneaux libres aujourd\'hui ?',
        ], 'tenant');

        $this->assertDatabaseHas('chat_messages', [
            'cabinet_id' => $this->proCabinet->id,
            'role' => 'assistant',
        ], 'tenant');

        $this->assertEquals(2, ChatMessage::where('cabinet_id', $this->proCabinet->id)->count());
    }

    /**
     * Test 3 : L'IA injecte le contexte temps réel (salle d'attente et patient au fauteuil).
     */
    public function test_ai_assistant_injects_realtime_waiting_room_context(): void
    {
        $patient = Patient::create([
            'cabinet_id' => $this->proCabinet->id,
            'first_name' => 'Yassine',
            'last_name' => 'Berrada',
            'phone' => '0611223344',
        ]);

        // Patient en salle d'attente
        Appointment::create([
            'cabinet_id' => $this->proCabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentistPro->id,
            'scheduled_at' => now()->format('Y-m-d 10:00:00'),
            'duration_minutes' => 30,
            'motif' => 'Détartrage',
            'status' => 'waiting',
            'arrived_at' => now()->subMinutes(15),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Fais-moi un résumé de la salle d\'attente',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('Yassine Berrada', $reply);
        $this->assertStringContainsString('Détartrage', $reply);
    }

    /**
     * Test 4 : Demande de rappel WhatsApp en Darija retourne un modèle percutant.
     */
    public function test_ai_assistant_generates_whatsapp_reminder_in_darija(): void
    {
        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Rédige un rappel WhatsApp en Darija pour un rendez-vous demain',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('Salam', $reply);
        $this->assertStringContainsString('Dr. Karim Alami', $reply);
        $this->assertStringContainsString('Cabinet Dentaire Dr. Alami', $reply);
    }

    /**
     * Test 5 : Conseils post-extraction dentaire en Français et en Darija.
     */
    public function test_ai_assistant_generates_post_extraction_advice(): void
    {
        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Donne-moi les conseils post-extraction pour un patient',
        ]);

        $response->assertOk();
        $reply = $response->json('reply');
        $this->assertStringContainsString('Français', $reply);
        $this->assertStringContainsString('compresse', $reply);
        $this->assertStringContainsString('Darija', $reply);
    }

    /**
     * Test 6 : Quota mensuel de 100 messages sur le plan Pro bloque au 101ème message.
     */
    public function test_pro_plan_enforces_100_messages_monthly_quota(): void
    {
        // Simuler 100 messages déjà envoyés ce mois-ci par le cabinet Pro
        for ($i = 1; $i <= 100; $i++) {
            ChatMessage::create([
                'cabinet_id' => $this->proCabinet->id,
                'user_id' => $this->dentistPro->id,
                'role' => 'user',
                'content' => "Message test {$i}",
                'created_at' => now(),
            ]);
        }

        $this->assertEquals(100, $this->proCabinet->monthlyAiMessagesCount());
        $this->assertTrue($this->proCabinet->hasReachedAiQuota());

        // La 101ème tentative doit être bloquée avec 403 et quota_exceeded
        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Encore une question...',
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'error' => 'quota_exceeded',
            'upgrade_required' => true,
        ]);
    }

    /**
     * Test 7 : Le plan Clinic permet des messages IA illimités sans restriction de quota.
     */
    public function test_clinic_plan_has_unlimited_ai_messages(): void
    {
        $dentistClinic = User::create([
            'cabinet_id' => $this->clinicCabinet->id,
            'name' => 'Dr. Clinic',
            'email' => 'clinic@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->assertTrue($this->clinicCabinet->canUseAiAssistant());
        $this->assertNull($this->clinicCabinet->maxMonthlyAiMessages());
        $this->assertFalse($this->clinicCabinet->hasReachedAiQuota());

        $response = $this->actingAs($dentistClinic)->postJson(route('ai.chat'), [
            'message' => 'Disponibilités pour la clinique ?',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'messages_limit' => null,
        ]);
    }

    /**
     * Test 8 : Isolation stricte Multi-Tenant par cabinet_id.
     */
    public function test_multi_tenant_isolation_of_chat_history(): void
    {
        // Message enregistré dans le cabinet Pro
        ChatMessage::create([
            'cabinet_id' => $this->proCabinet->id,
            'user_id' => $this->dentistPro->id,
            'role' => 'user',
            'content' => 'Message secret Cabinet Pro',
        ]);

        // Autre dentiste dans un autre cabinet
        $otherCabinet = Cabinet::create([
            'name' => 'Autre Cabinet',
            'plan' => 'pro',
        ]);
        $otherDentist = User::create([
            'cabinet_id' => $otherCabinet->id,
            'name' => 'Dr. Autre',
            'email' => 'autre@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($otherDentist)->getJson(route('ai.history'));
        $response->assertOk();
        $this->assertEmpty($response->json('messages'));
    }

    /**
     * Test 9 : Endpoint status retourne les quotas corrects.
     */
    public function test_ai_status_endpoint_returns_correct_quota_data(): void
    {
        $response = $this->actingAs($this->dentistPro)->getJson(route('ai.status'));

        $response->assertOk();
        $response->assertJson([
            'can_use_ai' => true,
            'plan' => 'pro',
            'messages_limit' => 100,
            'has_reached_quota' => false,
        ]);
    }

    /**
     * Test 10 : Endpoint reset crée une nouvelle conversation.
     */
    public function test_ai_reset_endpoint_starts_fresh_conversation(): void
    {
        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.reset'));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertNotNull($response->json('conversation_id'));
    }

    /**
     * Test 11 : La balise meta csrf-token est bien présente dans le HTML pour ChatWidget.
     */
    public function test_csrf_token_meta_tag_present_in_layout(): void
    {
        $response = $this->actingAs($this->dentistPro)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('<meta name="csrf-token"', false);
    }

    /**
     * Test 12 : L'appel à l'API Google Gemini extrait la réponse candidates.0.content.parts.0.text et l'enregistre.
     */
    public function test_google_gemini_api_call_extracts_response_and_persists(): void
    {
        config(['services.ai.key' => 'fake-gemini-key']);
        config(['services.ai.model' => 'gemini-2.5-flash']);

        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Salam Dr. Alami ! Voici la réponse générée par Google Gemini 2.5 Flash.'],
                            ],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Propose un rappel WhatsApp en Darija',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'reply' => 'Salam Dr. Alami ! Voici la réponse générée par Google Gemini 2.5 Flash.',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'cabinet_id' => $this->proCabinet->id,
            'role' => 'assistant',
            'content' => 'Salam Dr. Alami ! Voici la réponse générée par Google Gemini 2.5 Flash.',
        ], 'tenant');

        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            return str_contains($request->url(), 'generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent')
                && ! str_contains($request->url(), 'key=')
                && $request->hasHeader('x-goog-api-key', 'fake-gemini-key')
                && isset($request['systemInstruction']['parts'][0]['text'])
                && isset($request['contents'][0]['parts'][0]['text']);
        });
    }

    /**
     * Test 13 : En cas d'erreur de l'API Google Gemini, une réponse JSON claire est retournée sans crash 500.
     */
    public function test_google_gemini_api_handles_errors_gracefully(): void
    {
        config(['services.ai.key' => 'invalid-gemini-key']);
        config(['services.ai.model' => 'gemini-2.5-flash']);

        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'error' => [
                    'code' => 400,
                    'message' => 'API key not valid. Please pass a valid API key.',
                    'status' => 'INVALID_ARGUMENT',
                ],
            ], 400),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Test avec clé invalide',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => false,
            'error' => 'gemini_api_error',
        ]);
        $this->assertStringContainsString('API key not valid', $response->json('message'));
    }

    /**
     * Test 14 : Basculement automatique et silencieux vers le modèle de secours suivant en cas d'erreur 503/429.
     */
    public function test_gemini_api_switches_to_fallback_model_on_503_error(): void
    {
        config(['services.ai.key' => 'fake-gemini-key']);
        config(['services.ai.model' => 'gemini-3.8-flash']);

        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:*' => \Illuminate\Support\Facades\Http::response([
                'error' => ['code' => 503, 'message' => 'The model is overloaded. Please try again later.'],
            ], 503),
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash-lite:*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Réponse générée avec succès par le modèle de secours gemini-3.8-flash-lite.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Bonjour, pouvez-vous m\'aider ?',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'reply' => 'Réponse générée avec succès par le modèle de secours gemini-3.8-flash-lite.',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'cabinet_id' => $this->proCabinet->id,
            'role' => 'assistant',
            'content' => 'Réponse générée avec succès par le modèle de secours gemini-3.8-flash-lite.',
        ], 'tenant');
    }

    /**
     * Test 15 : En cas de saturation totale (tous les modèles en 503), renvoi gracieux des données réelles du cabinet.
     */
    public function test_gemini_api_uses_graceful_cabinet_fallback_on_total_saturation_503(): void
    {
        config(['services.ai.key' => 'fake-gemini-key']);
        config(['services.ai.model' => 'gemini-3.8-flash']);

        // Tous les modèles renvoient 503 Service Unavailable
        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'error' => ['code' => 503, 'message' => 'The model is overloaded. Please try again later.'],
            ], 503),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Quels sont les créneaux libres aujourd\'hui ?',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $reply = $response->json('reply');

        // Ne doit jamais afficher l'erreur brute 503
        $this->assertStringNotContainsString('Erreur de l\'API Google Gemini (503)', $reply);

        // Doit inclure la réponse locale basée sur les créneaux et la mention discrète
        $this->assertStringContainsString('Créneaux libres', $reply);
        $this->assertStringContainsString('(Service IA temporairement saturé — réponse générée depuis les données en direct de votre cabinet)', $reply);

        // Doit être persisté en base dans chat_messages
        $this->assertDatabaseHas('chat_messages', [
            'cabinet_id' => $this->proCabinet->id,
            'role' => 'assistant',
            'content' => $reply,
        ], 'tenant');
    }

    /**
     * Test 16 : Anonymisation stricte des patients envoyés à Google (aucun nom réel, téléphone ni CIN).
     */
    public function test_patient_context_is_anonymized_before_sending_to_google(): void
    {
        config(['services.ai.key' => 'fake-key']);
        config(['services.ai.send_patient_names' => false]);

        $patient = Patient::create([
            'cabinet_id' => $this->proCabinet->id,
            'first_name' => 'Mohamed',
            'last_name' => 'El Alami Secret',
            'phone' => '0612345678',
            'cin' => 'AB998877',
        ]);

        Appointment::create([
            'cabinet_id' => $this->proCabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentistPro->id,
            'motif' => 'Détartrage',
            'scheduled_at' => now()->startOfDay()->addHours(10),
            'arrived_at' => now()->startOfDay()->addHours(9)->addMinutes(50),
            'duration_minutes' => 30,
            'status' => 'waiting',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Réponse IA avec contexte anonymisé'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->dentistPro)->postJson(route('ai.chat'), [
            'message' => 'Qui attend en salle d\'attente ?',
        ]);

        $response->assertOk();

        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            $systemInstruction = $request['systemInstruction']['parts'][0]['text'] ?? '';
            // Le nom réel, téléphone et CIN ne doivent JAMAIS apparaître
            return ! str_contains($systemInstruction, 'Mohamed El Alami Secret')
                && ! str_contains($systemInstruction, '0612345678')
                && ! str_contains($systemInstruction, 'AB998877')
                && str_contains($systemInstruction, 'Patient 1');
        });
    }

    /**
     * Test 17 : Isolation des conversations par utilisateur (l'assistante ne voit pas les conversations du dentiste).
     */
    public function test_assistant_cannot_see_dentist_conversations_in_history(): void
    {
        $assistant = User::create([
            'cabinet_id' => $this->proCabinet->id,
            'name' => 'Assistante Pro',
            'email' => 'assistante.pro@denticare.ma',
            'role' => 'assistant',
            'password' => bcrypt('password'),
            'is_active' => true,
            'permissions' => [
                'view_all_conversations' => false,
            ],
        ]);

        // Conversation créée par le dentiste
        $dentistConv = ChatConversation::create([
            'cabinet_id' => $this->proCabinet->id,
            'user_id' => $this->dentistPro->id,
            'title' => 'Discussion dentiste confidentielle',
        ]);

        ChatMessage::create([
            'cabinet_id' => $this->proCabinet->id,
            'user_id' => $this->dentistPro->id,
            'conversation_id' => $dentistConv->id,
            'role' => 'user',
            'content' => 'Question confidentielle du praticien',
        ]);

        // L'assistante consulte l'historique : elle ne doit pas voir les messages du dentiste
        $response = $this->actingAs($assistant)->getJson(route('ai.history'));
        $response->assertOk();
        $this->assertEmpty($response->json('messages'));

        // Le dentiste consulte l'historique : il voit sa conversation
        $dentistResponse = $this->actingAs($this->dentistPro)->getJson(route('ai.history'));
        $dentistResponse->assertOk();
        $this->assertNotEmpty($dentistResponse->json('messages'));
    }
}
