<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\ClinicalAct;
use App\Models\DentalAct;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalNotesPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dentist_can_view_all_clinical_data_in_patient_show(): void
    {
        $cabinet = Cabinet::factory()->create(['plan' => 'pro']);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        $patient = Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Amine',
            'last_name' => 'Tazi',
            'allergies' => 'Pénicilline',
            'medical_history' => 'Hypertension sous traitement',
        ]);

        $dentalAct = DentalAct::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'tooth_number' => '16',
            'act_type' => 'composite',
            'description' => 'Composite 3 faces',
            'clinical_notes' => 'Carie profonde proche de la pulpe',
            'price' => 600,
            'status' => 'completed',
            'performed_at' => now(),
        ]);

        $clinicalAct = ClinicalAct::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'description' => 'Détartrage sus et sous-gingival',
            'amount' => 400,
            'status' => 'validated',
            'notes' => 'Saignement gingival modéré',
            'performed_at' => now(),
        ]);

        $prescription = Prescription::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'items' => [['name' => 'Amoxicilline 1g', 'dosage' => '1 cp matin et soir']],
            'notes' => 'Prendre au milieu des repas pendant 6 jours',
            'prescribed_at' => now(),
        ]);

        $response = $this->actingAs($dentist)->get(route('patients.show', $patient->id));
        $response->assertOk();

        $patientProp = $response->viewData('page')['props']['patient'];

        // Dentist has full access
        $this->assertEquals('Pénicilline', $patientProp['allergies']);
        $this->assertEquals('Hypertension sous traitement', $patientProp['medical_history']);
        $this->assertNotEmpty($patientProp['dental_acts']);
        $this->assertNotEmpty($patientProp['prescriptions']);
        $this->assertEquals('Saignement gingival modéré', $patientProp['clinical_acts'][0]['notes']);
        $this->assertEquals('Carie profonde proche de la pulpe', $patientProp['teeth_status_map']['16']['clinical_notes']);
    }

    public function test_assistant_without_view_clinical_notes_cannot_see_clinical_notes_or_prescriptions(): void
    {
        $cabinet = Cabinet::factory()->create(['plan' => 'pro']);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);
        $assistant = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'assistant',
            'permissions' => [
                'view_clinical_notes' => false,
                'manage_patients' => true,
            ],
        ]);

        $patient = Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Fatima',
            'last_name' => 'Zahra',
            'allergies' => 'Latex',
            'medical_history' => 'Diabète type 2',
        ]);

        DentalAct::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'tooth_number' => '21',
            'act_type' => 'endo',
            'description' => 'Traitement canalaire',
            'clinical_notes' => 'Canal étroit nécrosé',
            'price' => 800,
            'status' => 'completed',
            'performed_at' => now(),
        ]);

        ClinicalAct::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'description' => 'Consultation initiale',
            'amount' => 200,
            'status' => 'validated',
            'notes' => 'Patient anxieux',
            'performed_at' => now(),
        ]);

        Prescription::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $dentist->id,
            'items' => [['name' => 'Paracétamol 1g', 'dosage' => '1 cp en cas de douleur']],
            'notes' => 'Max 3g par jour',
            'prescribed_at' => now(),
        ]);

        $response = $this->actingAs($assistant)->get(route('patients.show', $patient->id));
        $response->assertOk();

        $patientProp = $response->viewData('page')['props']['patient'];

        // Allergies must remain visible for patient safety
        $this->assertEquals('Latex', $patientProp['allergies']);

        // Clinical notes, medical history, dental acts, prescriptions must NOT be sent
        $this->assertTrue(empty($patientProp['medical_history']));
        $this->assertTrue(empty($patientProp['dental_acts']));
        $this->assertTrue(empty($patientProp['prescriptions']));

        // Clinical act notes must be hidden/null
        if (!empty($patientProp['clinical_acts'])) {
            $this->assertArrayNotHasKey('notes', $patientProp['clinical_acts'][0]);
        }

        // Teeth status map must NOT expose clinical_notes
        if (isset($patientProp['teeth_status_map']['21'])) {
            $this->assertArrayNotHasKey('clinical_notes', $patientProp['teeth_status_map']['21']);
        }
    }
}
