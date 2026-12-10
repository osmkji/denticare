<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\DentalAct;
use App\Models\Patient;
use App\Models\User;
use App\Services\PlanLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPlanTest extends TestCase
{
    use RefreshDatabase;

    protected Cabinet $cabinet;
    protected User $dentist;
    protected User $assistant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cabinet = Cabinet::create([
            'name' => 'Cabinet Dentaire Dr. Alami',
            'city' => 'Casablanca',
            'phone' => '05 22 11 22 33',
            'plan' => 'free',
        ]);

        $this->dentist = User::create([
            'cabinet_id' => $this->cabinet->id,
            'name' => 'Dr. Karim Alami',
            'email' => 'dr.alami@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->assistant = User::create([
            'cabinet_id' => $this->cabinet->id,
            'name' => 'Fatima Zahra',
            'email' => 'fatima@denticare.ma',
            'role' => 'assistant',
            'password' => bcrypt('password123'),
            'is_active' => true,
            'permissions' => User::defaultAssistantPermissions(),
        ]);
    }

    /**
     * Test 1 : Vérification des limites et helpers du service PlanLimits et du modèle Cabinet.
     */
    public function test_plan_limits_helpers_on_cabinet_model(): void
    {
        // 1. Plan Free
        $this->cabinet->update(['plan' => 'free']);
        $this->assertEquals(50, $this->cabinet->maxPatients());
        $this->assertEquals(1, $this->cabinet->maxUsers());
        $this->assertFalse($this->cabinet->canExportMutualForms());
        $this->assertFalse($this->cabinet->canViewGlobalStats());
        $this->assertFalse($this->cabinet->canManageLabOrders());

        // 2. Plan Pro
        $this->cabinet->update(['plan' => 'pro']);
        $this->assertNull($this->cabinet->maxPatients());
        $this->assertEquals(2, $this->cabinet->maxUsers());
        $this->assertTrue($this->cabinet->canExportMutualForms());
        $this->assertTrue($this->cabinet->canViewGlobalStats());
        $this->assertFalse($this->cabinet->canManageLabOrders());

        // 3. Plan Clinic
        $this->cabinet->update(['plan' => 'clinic']);
        $this->assertNull($this->cabinet->maxPatients());
        $this->assertNull($this->cabinet->maxUsers());
        $this->assertTrue($this->cabinet->canExportMutualForms());
        $this->assertTrue($this->cabinet->canViewGlobalStats());
        $this->assertTrue($this->cabinet->canManageLabOrders());
    }

    /**
     * Test 2 : Le dentiste peut afficher la page des paramètres et abonnements du cabinet.
     */
    public function test_dentist_can_view_cabinet_and_subscription_settings(): void
    {
        $response = $this->actingAs($this->dentist)->get(route('cabinet.settings'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Cabinet/Settings')
            ->has('plans')
            ->where('plans.free.price_formatted', '0 DH')
            ->where('plans.pro.price_formatted', '199 DH')
            ->where('plans.clinic.price_formatted', '499 DH')
            ->where('cabinet.plan', 'free')
        );
    }

    /**
     * Test 3 : L'upgrade vers un plan payant ne s'applique plus directement : il crée une demande en attente.
     */
    public function test_dentist_can_upgrade_from_free_to_pro(): void
    {
        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'pro',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('info');

        $this->cabinet->refresh();
        $this->assertEquals('free', $this->cabinet->plan);
        $this->assertEquals('pro', $this->cabinet->pending_plan);
        $this->assertNotNull($this->cabinet->pending_plan_requested_at);
        $this->assertNull($this->cabinet->subscription_ends_at);
    }

    /**
     * Test 4 : Demande de passage vers Clinic crée aussi une demande en attente.
     */
    public function test_dentist_can_upgrade_to_clinic_plan(): void
    {
        $this->cabinet->update([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);

        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'clinic',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('info');

        $this->cabinet->refresh();
        $this->assertEquals('pro', $this->cabinet->plan);
        $this->assertEquals('clinic', $this->cabinet->pending_plan);
    }

    /**
     * Test 5 : L'assistante n'a pas le droit de modifier l'abonnement du cabinet (403 Forbidden).
     */
    public function test_assistant_forbidden_from_changing_subscription(): void
    {
        $response = $this->actingAs($this->assistant)->post(route('subscription.change'), [
            'plan' => 'pro',
        ]);

        $response->assertStatus(403);
        $this->cabinet->refresh();
        $this->assertEquals('free', $this->cabinet->plan);
    }

    /**
     * Test 6 : Sécurité Downgrade - Bloqué si le cabinet possède plus de 50 patients.
     */
    public function test_downgrade_to_free_blocked_if_more_than_50_patients(): void
    {
        $this->cabinet->update(['plan' => 'pro']);

        // Création de 51 patients
        for ($i = 1; $i <= 51; $i++) {
            Patient::create([
                'cabinet_id' => $this->cabinet->id,
                'first_name' => "Patient{$i}",
                'last_name' => 'Test',
                'phone' => "06112233{$i}",
            ]);
        }

        // Seul le dentiste actif pour isoler la condition du nombre de patients
        $this->assistant->update(['is_active' => false]);

        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'free',
        ]);

        $response->assertSessionHasErrors(['plan']);
        $this->cabinet->refresh();
        $this->assertEquals('pro', $this->cabinet->plan);
    }

    /**
     * Test 7 : Sécurité Downgrade - Bloqué si le cabinet possède plus d'1 utilisateur actif.
     */
    public function test_downgrade_to_free_blocked_if_more_than_one_active_user(): void
    {
        $this->cabinet->update(['plan' => 'pro']);

        // Cabinet a 2 utilisateurs actifs ($this->dentist et $this->assistant)
        $this->assertEquals(2, $this->cabinet->activeUsersCount());

        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'free',
        ]);

        $response->assertSessionHasErrors(['plan']);
        $this->cabinet->refresh();
        $this->assertEquals('pro', $this->cabinet->plan);
    }

    /**
     * Test 8 : Sécurité Downgrade - Bloqué de Clinic vers Pro si plus de 2 utilisateurs actifs.
     */
    public function test_downgrade_from_clinic_to_pro_blocked_if_more_than_two_active_users(): void
    {
        $this->cabinet->update(['plan' => 'clinic']);

        // Créer un 3ème utilisateur actif (ex: 2ème dentiste ou 2ème assistante)
        User::create([
            'cabinet_id' => $this->cabinet->id,
            'name' => 'Dr. Youssef Amrani',
            'email' => 'dr.amrani@denticare.ma',
            'role' => 'dentist',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        $this->assertEquals(3, $this->cabinet->activeUsersCount());

        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'pro',
        ]);

        $response->assertSessionHasErrors(['plan']);
        $this->cabinet->refresh();
        $this->assertEquals('clinic', $this->cabinet->plan);
    }

    /**
     * Test 9 : Rétrogradation vers Gratuit réussie si conditions respectées (<= 50 patients, 1 seul utilisateur actif).
     */
    public function test_downgrade_to_free_succeeds_when_within_limits(): void
    {
        $this->cabinet->update([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);

        // Désactiver l'assistante pour n'avoir qu'1 seul utilisateur actif
        $this->assistant->update(['is_active' => false]);
        $this->assertEquals(1, $this->cabinet->activeUsersCount());

        $response = $this->actingAs($this->dentist)->post(route('subscription.change'), [
            'plan' => 'free',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->cabinet->refresh();
        $this->assertEquals('free', $this->cabinet->plan);
        $this->assertNull($this->cabinet->subscription_ends_at);
    }

    /**
     * Test 10 : Exportation de la feuille de soins CNSS / CNOPS bloquée sur Plan Gratuit, autorisée sur Pro.
     */
    public function test_mutual_insurance_pdf_blocked_on_free_and_allowed_on_pro(): void
    {
        $patient = Patient::create([
            'cabinet_id' => $this->cabinet->id,
            'first_name' => 'Amina',
            'last_name' => 'El Fassi',
            'insurance_type' => 'cnss',
            'insurance_number' => '123456789',
        ]);

        DentalAct::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentist->id,
            'tooth_number' => '21',
            'act_type' => 'composite',
            'description' => 'Composite esthétique',
            'price' => 500,
            'status' => 'completed',
            'performed_at' => now()->toDateString(),
        ]);

        // 1. Sur plan free -> 403 Forbidden
        $this->cabinet->update(['plan' => 'free']);
        $responseFree = $this->actingAs($this->dentist)->get(route('pdf.insurance', $patient->id));
        $responseFree->assertStatus(403);

        // 2. Sur plan pro -> 200 OK avec PDF
        $this->cabinet->update(['plan' => 'pro']);
        $this->dentist->refresh();
        $this->dentist->unsetRelation('cabinet');
        $responsePro = $this->actingAs($this->dentist)->get(route('pdf.insurance', $patient->id));
        $responsePro->assertOk();
        $this->assertEquals('application/pdf', $responsePro->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $responsePro->getContent());
    }

    /**
     * Test 11 : Route de rétro-compatibilité cabinet.plan.update crée aussi une demande en attente.
     */
    public function test_legacy_upgrade_plan_route_still_works(): void
    {
        $response = $this->actingAs($this->dentist)->post(route('cabinet.plan.update'), [
            'plan' => 'pro',
        ]);

        $response->assertRedirect();
        $this->cabinet->refresh();
        $this->assertEquals('free', $this->cabinet->plan);
        $this->assertEquals('pro', $this->cabinet->pending_plan);
    }

    /**
     * Test 12 : La commande artisan cabinet:activate-plan active réellement un plan payant.
     */
    public function test_artisan_command_activates_cabinet_plan(): void
    {
        $this->cabinet->update([
            'pending_plan' => 'pro',
            'pending_plan_requested_at' => now(),
        ]);

        $this->artisan('cabinet:activate-plan', [
            'cabinet' => $this->cabinet->id,
            'plan' => 'pro',
            'months' => 2,
        ])->assertSuccessful();

        $this->cabinet->refresh();
        $this->assertEquals('pro', $this->cabinet->plan);
        $this->assertNull($this->cabinet->pending_plan);
        $this->assertNull($this->cabinet->pending_plan_requested_at);
        $this->assertNotNull($this->cabinet->subscription_ends_at);
        $this->assertTrue($this->cabinet->subscription_ends_at->isFuture());
    }

    /**
     * Test 13 : effectivePlan bascule en free si la date d'abonnement est dépassée au-delà de 3 jours de grâce.
     */
    public function test_effective_plan_applies_3_days_grace_period(): void
    {
        // 1. Abonnement actif dans le futur
        $this->cabinet->update([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addDays(10),
        ]);
        $this->assertEquals('pro', $this->cabinet->effectivePlan());
        $this->assertTrue($this->cabinet->isPro());

        // 2. Abonnement expiré depuis 2 jours (dans la période de grâce de 3 jours)
        $this->cabinet->update([
            'subscription_ends_at' => now()->subDays(2),
        ]);
        $this->assertEquals('pro', $this->cabinet->effectivePlan());
        $this->assertTrue($this->cabinet->isPro());

        // 3. Abonnement expiré depuis 4 jours (hors période de grâce) -> retombe en free
        $this->cabinet->update([
            'subscription_ends_at' => now()->subDays(4),
        ]);
        $this->assertEquals('free', $this->cabinet->effectivePlan());
        $this->assertTrue($this->cabinet->isFree());
        $this->assertFalse($this->cabinet->isPro());
    }

    /**
     * Test 14 : La route de simulation demo-limit renvoie 404 hors environnement local.
     */
    public function test_demo_limit_route_aborts_404_in_non_local_environment(): void
    {
        // En environnement non-local (testing/production), la route n'est pas enregistrée et renvoie 404
        $response = $this->actingAs($this->dentist)->post('/cabinet/demo-limit');
        $response->assertStatus(404);
    }
}
