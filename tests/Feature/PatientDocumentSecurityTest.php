<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PatientDocumentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_download_document_from_their_own_cabinet(): void
    {
        Storage::fake('private');

        $cabinet = Cabinet::factory()->create();
        $user = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);
        $patient = Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Sara',
            'last_name' => 'El Idrissi',
        ]);

        $filePath = "patients/{$patient->id}/documents/test.pdf";
        Storage::disk('private')->put($filePath, 'fake-pdf-content');

        $document = PatientDocument::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'title' => 'Compte-rendu médical',
            'type' => 'other',
            'file_path' => $filePath,
        ]);

        $response = $this->actingAs($user)
            ->get(route('patient-documents.download', $document->id));

        $response->assertOk();
    }

    public function test_user_from_another_cabinet_cannot_download_document(): void
    {
        Storage::fake('private');

        $cabinetA = Cabinet::factory()->create();
        $cabinetB = Cabinet::factory()->create();

        $userB = User::factory()->create(['cabinet_id' => $cabinetB->id, 'role' => 'dentist']);
        $patientA = Patient::create([
            'cabinet_id' => $cabinetA->id,
            'first_name' => 'Karim',
            'last_name' => 'Bennani',
        ]);

        $filePath = "patients/{$patientA->id}/documents/radio.jpg";
        Storage::disk('private')->put($filePath, 'fake-image-content');

        $documentA = PatientDocument::create([
            'cabinet_id' => $cabinetA->id,
            'patient_id' => $patientA->id,
            'title' => 'Radio Panoramique',
            'type' => 'xray',
            'file_path' => $filePath,
        ]);

        $response = $this->actingAs($userB)
            ->get(route('patient-documents.download', $documentA->id));

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_unauthenticated_user_cannot_download_document(): void
    {
        $cabinet = Cabinet::factory()->create();
        $patient = Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Nadia',
            'last_name' => 'Chraibi',
        ]);

        $document = PatientDocument::create([
            'cabinet_id' => $cabinet->id,
            'patient_id' => $patient->id,
            'title' => 'Radio',
            'type' => 'xray',
            'file_path' => 'patients/1/documents/test.jpg',
        ]);

        $response = $this->get(route('patient-documents.download', $document->id));
        $response->assertRedirect(route('login'));
    }

    public function test_storing_document_saves_to_private_disk_and_validates_mime_type(): void
    {
        Storage::fake('private');

        $cabinet = Cabinet::factory()->create();
        $user = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);
        $patient = Patient::create([
            'cabinet_id' => $cabinet->id,
            'first_name' => 'Omar',
            'last_name' => 'Alaoui',
        ]);

        $file = UploadedFile::fake()->create('radio.jpg', 500, 'image/jpeg');

        $response = $this->actingAs($user)
            ->post(route('patient-documents.store', $patient->id), [
                'title' => 'Radio Panoramique 2026',
                'type' => 'xray',
                'file' => $file,
            ]);

        $response->assertSessionHasNoErrors();
        $document = PatientDocument::where('patient_id', $patient->id)->first();
        $this->assertNotNull($document);

        // Verify saved on private disk
        Storage::disk('private')->assertExists($document->file_path);

        // Verify download route accessor
        $this->assertEquals(route('patient-documents.download', $document->id), $document->file_url);
        $this->assertEquals(route('patient-documents.download', $document->id), $document->url);
    }
}
