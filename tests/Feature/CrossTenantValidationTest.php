<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossTenantValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_create_payment_for_patient_of_another_cabinet(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $patientB = Patient::create([
            'cabinet_id' => $cabinetB->id,
            'first_name' => 'Patient',
            'last_name' => 'Cabinet B',
        ]);

        $response = $this->actingAs($userA)->post(route('payments.store'), [
            'patient_id' => $patientB->id,
            'amount' => 500,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('patient_id');
        $this->assertDatabaseMissing('payments', [
            'patient_id' => $patientB->id,
        ], 'tenant');
    }

    public function test_user_cannot_create_appointment_for_patient_of_another_cabinet(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $patientB = Patient::create([
            'cabinet_id' => $cabinetB->id,
            'first_name' => 'Patient',
            'last_name' => 'Cabinet B',
        ]);

        $response = $this->actingAs($userA)->post(route('appointments.store'), [
            'patient_id' => $patientB->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'duration_minutes' => 30,
            'motif' => 'Consultation',
        ]);

        $response->assertSessionHasErrors('patient_id');
        $this->assertDatabaseMissing('appointments', [
            'patient_id' => $patientB->id,
        ], 'tenant');
    }

    public function test_user_cannot_create_appointment_with_dentist_of_another_cabinet(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $patientA = Patient::create([
            'cabinet_id' => $cabinetA->id,
            'first_name' => 'Patient',
            'last_name' => 'Cabinet A',
        ]);
        $dentistB = User::factory()->create(['cabinet_id' => $cabinetB->id, 'role' => 'dentist']);

        $response = $this->actingAs($userA)->post(route('appointments.store'), [
            'patient_id' => $patientA->id,
            'dentist_id' => $dentistB->id,
            'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'duration_minutes' => 30,
            'motif' => 'Consultation',
        ]);

        $response->assertSessionHasErrors('dentist_id');
        $this->assertDatabaseMissing('appointments', [
            'dentist_id' => $dentistB->id,
        ], 'tenant');
    }

    public function test_user_cannot_create_clinical_act_for_patient_of_another_cabinet(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $patientB = Patient::create([
            'cabinet_id' => $cabinetB->id,
            'first_name' => 'Patient',
            'last_name' => 'Cabinet B',
        ]);

        $response = $this->actingAs($userA)->post(route('clinical-acts.store'), [
            'patient_id' => $patientB->id,
            'description' => 'Détartrage',
            'amount' => 300,
            'status' => 'validated',
            'performed_at' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('patient_id');
        $this->assertDatabaseMissing('clinical_acts', [
            'patient_id' => $patientB->id,
        ], 'tenant');
    }

    public function test_user_cannot_create_clinical_act_with_dentist_of_another_cabinet(): void
    {
        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $patientA = Patient::create([
            'cabinet_id' => $cabinetA->id,
            'first_name' => 'Patient',
            'last_name' => 'Cabinet A',
        ]);
        $dentistB = User::factory()->create(['cabinet_id' => $cabinetB->id, 'role' => 'dentist']);

        $response = $this->actingAs($userA)->post(route('clinical-acts.store'), [
            'patient_id' => $patientA->id,
            'dentist_id' => $dentistB->id,
            'description' => 'Extraction',
            'amount' => 450,
            'status' => 'validated',
            'performed_at' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('dentist_id');
        $this->assertDatabaseMissing('clinical_acts', [
            'dentist_id' => $dentistB->id,
        ], 'tenant');
    }
}
