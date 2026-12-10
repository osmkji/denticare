<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiDatabaseTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_provisions_isolated_database_with_migrations_and_medications(): void
    {
        $response = $this->post('/register', [
            'name' => 'Dr. Amine Mansouri',
            'email' => 'amine@mansouri-dental.ma',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'cabinet_name' => 'Clinique Mansouri',
            'city' => 'Rabat',
            'phone' => '0611223344',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'amine@mansouri-dental.ma')->firstOrFail();
        $tenant = Tenant::findOrFail($user->tenant_id);

        $this->assertNotEmpty($tenant->slug);
        $this->assertNotEmpty($tenant->database_name);

        $manager = app(TenantDatabaseManager::class);
        $this->assertTrue($manager->databaseExists($tenant));
        $this->assertFileExists($manager->resolveTarget($tenant));

        Cabinet::runAs($tenant, function () {
            $expectedTables = [
                'patients',
                'appointments',
                'dental_acts',
                'payments',
                'medications',
                'prescriptions',
                'patient_documents',
                'chat_conversations',
                'chat_messages',
            ];

            foreach ($expectedTables as $table) {
                $this->assertTrue(
                    Schema::connection('tenant')->hasTable($table),
                    "La table tenant '{$table}' est manquante dans la base isolée."
                );
            }

            $this->assertGreaterThanOrEqual(6, Medication::count());
        });
    }

    public function test_tenants_use_separate_physical_databases_and_enforce_complete_isolation(): void
    {
        $cabinetA = Cabinet::factory()->create(['name' => 'Cabinet Alpha']);
        $cabinetB = Cabinet::factory()->create(['name' => 'Cabinet Beta']);

        $manager = app(TenantDatabaseManager::class);
        $this->assertNotSame($cabinetA->database_name, $cabinetB->database_name);
        $this->assertNotSame($manager->resolveTarget($cabinetA), $manager->resolveTarget($cabinetB));

        $dentistA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $dentistB = User::factory()->create(['cabinet_id' => $cabinetB->id, 'role' => 'dentist']);

        // Création d'un patient via requête HTTP authentifiée sur le Cabinet A
        $this->actingAs($dentistA)
            ->post(route('patients.store'), [
                'first_name' => 'Salma',
                'last_name' => 'Berrada',
                'phone' => '0600112233',
                'gender' => 'F',
            ])
            ->assertRedirect();

        $patientIdInA = Cabinet::runAs($cabinetA, function () {
            $this->assertSame(1, Patient::count());
            return Patient::firstOrFail()->id;
        });

        // Vérifie physiquement que la base du Cabinet B ne contient aucune donnée du Cabinet A
        Cabinet::runAs($cabinetB, function () {
            $this->assertSame(0, Patient::count());
        });

        // Le dentiste du Cabinet B (nouvelle session navigateur) ne voit aucun patient et obtient 404 sur le même ID
        $this->flushSession();

        $this->actingAs($dentistB)
            ->get(route('patients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('patients.data', 0)
                ->where('quota.count', 0)
            )
            ->assertDontSee('Berrada');

        $this->actingAs($dentistB)
            ->get(route('patients.show', $patientIdInA))
            ->assertNotFound();
    }

    public function test_fail_closed_disconnect_leaves_empty_schema_without_leaking_previous_tenant(): void
    {
        $cabinetA = Cabinet::factory()->create(['name' => 'Cabinet Secu']);
        Patient::create([
            'cabinet_id' => $cabinetA->id,
            'first_name' => 'Confidential',
            'last_name' => 'Patient',
        ]);

        app(TenantDatabaseManager::class)->disconnectTenant();

        $this->assertFalse(app()->bound('current_tenant'));
        $this->assertCount(0, Patient::all());
    }

    public function test_artisan_tenants_migrate_command_succeeds_for_specific_tenant(): void
    {
        $cabinet = Cabinet::factory()->create();

        $this->artisan("tenants:migrate --tenant={$cabinet->id} --seed")
            ->assertExitCode(0);
    }

    public function test_artisan_tenants_import_legacy_copies_central_business_rows_to_tenant_database(): void
    {
        $cabinet = Cabinet::factory()->create(['name' => 'Legacy Cabinet']);

        // Simule l'existence d'une ancienne table métier `patients` résidant dans `central`
        Schema::connection('central')->create('patients', function ($table) {
            $table->id();
            $table->unsignedBigInteger('cabinet_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        DB::connection('central')->table('patients')->insert([
            'id' => 42,
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Karim',
            'last_name' => 'Legacy',
            'phone' => '0611112222',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->artisan("tenants:import-legacy --tenant={$cabinet->id}")
                ->assertExitCode(0);

            Cabinet::runAs($cabinet, function () {
                $this->assertSame(1, Patient::count());
                $patient = Patient::findOrFail(42);
                $this->assertSame('Karim Legacy', $patient->full_name);
            });
        } finally {
            Schema::connection('central')->dropIfExists('patients');
        }
    }
}
