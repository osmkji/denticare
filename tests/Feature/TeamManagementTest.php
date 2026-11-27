<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Cabinet;
use App\Models\DentalAct;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamManagementTest extends TestCase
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

        // Cabinet Plan Free
        $this->freeCabinet = Cabinet::create([
            'name' => 'Cabinet Solo Free',
            'city' => 'Casablanca',
            'plan' => 'free',
        ]);

        $this->dentistFree = User::create([
            'cabinet_id' => $this->freeCabinet->id,
            'name' => 'Dr. Karim Solo',
            'email' => 'solo@cabinet.ma',
            'password' => bcrypt('password'),
            'role' => 'dentist',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Cabinet Plan Pro
        $this->proCabinet = Cabinet::create([
            'name' => 'Cabinet Duo Pro',
            'city' => 'Rabat',
            'plan' => 'pro',
        ]);

        $this->dentistPro = User::create([
            'cabinet_id' => $this->proCabinet->id,
            'name' => 'Dr. Sophie Pro',
            'email' => 'sophie@cabinet.ma',
            'password' => bcrypt('password'),
            'role' => 'dentist',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->assistantPro = User::create([
            'cabinet_id' => $this->proCabinet->id,
            'name' => 'Claire Assistante Pro',
            'email' => 'claire@cabinet.ma',
            'password' => bcrypt('password'),
            'role' => 'assistant',
            'is_active' => true,
            'permissions' => User::defaultAssistantPermissions(),
            'email_verified_at' => now(),
        ]);

        // Cabinet Plan Clinic
        $this->clinicCabinet = Cabinet::create([
            'name' => 'Clinique Dentaire Étoile',
            'city' => 'Tanger',
            'plan' => 'clinic',
        ]);
    }

    /**
     * Test 1 : Le dentiste peut accéder à la page de gestion de l'équipe.
     */
    public function test_dentist_can_access_team_management_page(): void
    {
        $response = $this->actingAs($this->dentistPro)->get(route('team.index'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Settings/Team')
            ->has('members')
            ->has('quota')
            ->where('quota.plan', 'pro')
            ->where('quota.active_users_count', 2)
            ->where('quota.max_users', 2)
        );
    }

    /**
     * Test 2 : L'assistante est formellement interdite d'accéder à la gestion de l'équipe (403).
     */
    public function test_assistant_forbidden_from_team_management_page(): void
    {
        $response = $this->actingAs($this->assistantPro)->get(route('team.index'));

        $response->assertStatus(403);
    }

    /**
     * Test 3 : Plan Free bloque l'ajout d'une assistante (1 seul utilisateur : le dentiste uniquement).
     */
    public function test_free_plan_blocks_creating_assistant(): void
    {
        $response = $this->actingAs($this->dentistFree)->post(route('team.store'), [
            'name' => 'Nouvelle Assistante',
            'email' => 'assistante.free@test.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionHas('upgrade_required');

        // Vérifier qu'aucun compte n'a été créé
        $this->assertDatabaseMissing('users', [
            'email' => 'assistante.free@test.com',
        ]);
    }

    /**
     * Test 4 : Plan Pro autorise jusqu'à 2 utilisateurs actifs maximum.
     */
    public function test_pro_plan_allows_creating_assistant_when_slot_available(): void
    {
        // Créer un cabinet Pro avec 1 seul dentiste (1 place disponible)
        $cabinet = Cabinet::create([
            'name' => 'Cabinet Pro 1 Slot',
            'plan' => 'pro',
        ]);

        $dentist = User::create([
            'cabinet_id' => $cabinet->id,
            'name' => 'Dr. Uniquement',
            'email' => 'uniquement@pro.ma',
            'password' => bcrypt('password'),
            'role' => 'dentist',
            'is_active' => true,
        ]);

        $response = $this->actingAs($dentist)->post(route('team.store'), [
            'name' => 'Kenza Assistante',
            'email' => 'kenza@pro.ma',
            'password' => 'Password123!',
            'phone' => '06 12 34 56 78',
            'permissions' => [
                'manage_appointments' => true,
                'manage_patients' => true,
                'manage_waiting_room' => true,
                'record_payments' => true,
                'view_daily_cash' => true,
                'view_global_revenue' => false,
                'view_clinical_notes' => false,
            ],
        ]);

        $response->assertRedirect(route('team.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'cabinet_id' => $cabinet->id,
            'email' => 'kenza@pro.ma',
            'role' => 'assistant',
            'is_active' => true,
        ]);
    }

    /**
     * Test 5 : Plan Pro bloque la création d'un 3ème utilisateur actif.
     */
    public function test_pro_plan_blocks_creating_third_active_user(): void
    {
        // $this->proCabinet a déjà 2 utilisateurs ($this->dentistPro et $this->assistantPro)
        $response = $this->actingAs($this->dentistPro)->post(route('team.store'), [
            'name' => 'Deuxième Assistante',
            'email' => 'deuxieme@pro.ma',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $response->assertSessionHas('upgrade_required');

        $this->assertDatabaseMissing('users', [
            'email' => 'deuxieme@pro.ma',
        ]);
    }

    /**
     * Test 6 : Plan Clinic autorise des utilisateurs illimités.
     */
    public function test_clinic_plan_allows_unlimited_users(): void
    {
        $dentistClinic = User::create([
            'cabinet_id' => $this->clinicCabinet->id,
            'name' => 'Dr. Clinic Head',
            'email' => 'head@clinic.ma',
            'password' => bcrypt('password'),
            'role' => 'dentist',
            'is_active' => true,
        ]);

        // Ajouter 3 assistantes sur le même cabinet Clinic
        for ($i = 1; $i <= 3; $i++) {
            $response = $this->actingAs($dentistClinic)->post(route('team.store'), [
                'name' => "Assistante Clinic {$i}",
                'email' => "assistante{$i}@clinic.ma",
                'password' => 'Password123!',
            ]);
            $response->assertRedirect(route('team.index'));
        }

        $this->assertEquals(4, User::where('cabinet_id', $this->clinicCabinet->id)->count());
    }

    /**
     * Test 7 : Le dentiste peut modifier les permissions granulaires d'une assistante.
     */
    public function test_dentist_can_update_assistant_granular_permissions(): void
    {
        $response = $this->actingAs($this->dentistPro)->patch(
            route('team.permissions', $this->assistantPro->id),
            [
                'permissions' => [
                    'manage_appointments' => false,
                    'manage_patients' => true,
                    'manage_waiting_room' => true,
                    'record_payments' => false,
                    'view_daily_cash' => false,
                    'view_global_revenue' => false,
                    'view_clinical_notes' => true, // Activer la vue en lecture seule
                ],
            ]
        );

        $response->assertRedirect(route('team.index'));
        $response->assertSessionHas('success');

        $this->assistantPro->refresh();
        $this->assertFalse($this->assistantPro->hasPermission('manage_appointments'));
        $this->assertTrue($this->assistantPro->hasPermission('manage_patients'));
        $this->assertFalse($this->assistantPro->hasPermission('record_payments'));
        $this->assertTrue($this->assistantPro->hasPermission('view_clinical_notes'));
    }

    /**
     * Test 8 : Le dentiste peut désactiver (suspendre) et réactiver le compte d'une assistante.
     */
    public function test_dentist_can_deactivate_and_reactivate_assistant(): void
    {
        // Désactivation
        $response = $this->actingAs($this->dentistPro)->patch(
            route('team.permissions', $this->assistantPro->id),
            [
                'is_active' => false,
            ]
        );

        $response->assertRedirect(route('team.index'));
        $this->assistantPro->refresh();
        $this->assertFalse($this->assistantPro->is_active);

        // Réactivation
        $response = $this->actingAs($this->dentistPro)->patch(
            route('team.permissions', $this->assistantPro->id),
            [
                'is_active' => true,
            ]
        );

        $response->assertRedirect(route('team.index'));
        $this->assistantPro->refresh();
        $this->assertTrue($this->assistantPro->is_active);
    }

    /**
     * Test 9 : Middleware EnsureUserIsActive déconnecte immédiatement un utilisateur dont le compte est suspendu.
     */
    public function test_inactive_user_is_disconnected_by_middleware(): void
    {
        // Suspendre l'assistante
        $this->assistantPro->update(['is_active' => false]);

        // Tenter d'accéder au tableau de bord
        $response = $this->actingAs($this->assistantPro)->get(route('dashboard'));

        // Doit être déconnectée et redirigée vers login avec message d'erreur
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email' => 'Votre accès a été désactivé par le praticien.']);
        $this->assertGuest();
    }

    /**
     * Test 10 : Le dentiste peut supprimer le compte d'une assistante.
     */
    public function test_dentist_can_delete_assistant_account(): void
    {
        $response = $this->actingAs($this->dentistPro)->delete(
            route('team.destroy', $this->assistantPro->id)
        );

        $response->assertRedirect(route('team.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('users', [
            'id' => $this->assistantPro->id,
        ]);
    }

    /**
     * Test 11 : Le dentiste ne peut pas supprimer un compte praticien titulaire (403).
     */
    public function test_dentist_cannot_delete_dentist_account(): void
    {
        $response = $this->actingAs($this->dentistPro)->delete(
            route('team.destroy', $this->dentistPro->id)
        );

        $response->assertStatus(403);
        $this->assertDatabaseHas('users', ['id' => $this->dentistPro->id]);
    }

    /**
     * Test 12 : L'assistante sans permission record_payments est bloquée lors d'un encaissement (403).
     */
    public function test_assistant_without_record_payments_permission_is_blocked(): void
    {
        $this->assistantPro->update([
            'permissions' => [
                'record_payments' => false,
                'view_daily_cash' => false,
            ],
        ]);

        $patient = Patient::create([
            'cabinet_id' => $this->proCabinet->id,
            'first_name' => 'Nawal',
            'last_name' => 'Tahiri',
        ]);

        $response = $this->actingAs($this->assistantPro)->post(route('payments.store'), [
            'patient_id' => $patient->id,
            'amount' => 300,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateString(),
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test 13 : L'assistante ne peut jamais créer d'acte dentaire ou d'ordonnance médicale.
     */
    public function test_assistant_strictly_forbidden_from_clinical_acts_and_prescriptions(): void
    {
        $patient = Patient::create([
            'cabinet_id' => $this->proCabinet->id,
            'first_name' => 'Yassine',
            'last_name' => 'Berrada',
        ]);

        // Tentative de création d'acte clinique dentaire
        $responseAct = $this->actingAs($this->assistantPro)->post(
            route('dental-acts.store', $patient->id),
            [
                'tooth_number' => '16',
                'act_type' => 'composite',
                'description' => 'Obturation composite 3 faces',
                'price' => 450,
                'status' => 'planned',
            ]
        );
        $responseAct->assertStatus(403);

        // Tentative de création d'ordonnance médicale
        $responsePrescription = $this->actingAs($this->assistantPro)->post(
            route('prescriptions.store', $patient->id),
            [
                'prescribed_at' => now()->toDateString(),
                'items' => [
                    ['name' => 'Amoxicilline 1g', 'posology' => '1 cp matin et soir'],
                ],
            ]
        );
        $responsePrescription->assertStatus(403);
    }
}
