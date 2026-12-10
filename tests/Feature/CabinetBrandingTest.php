<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\ClinicalAct;
use App\Models\DentalAct;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\User;
use App\Services\ArabicPdfShaper;
use App\Services\PdfBrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CabinetBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected Cabinet $cabinet;
    protected User $dentist;
    protected User $assistant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cabinet = Cabinet::factory()->create([
            'name' => 'Clinique Dentaire Atlas',
            'address' => '24 Boulevard d\'Anfa',
            'city' => 'Casablanca',
            'phone' => '05 22 99 88 77',
            'plan' => 'pro',
        ]);

        $this->dentist = User::factory()->create([
            'cabinet_id' => $this->cabinet->id,
            'name' => 'Youssef Benali',
            'email' => 'dr.benali@atlas.ma',
            'role' => 'dentist',
        ]);

        $this->assistant = User::factory()->create([
            'cabinet_id' => $this->cabinet->id,
            'name' => 'Salma Kabbaj',
            'email' => 'salma@atlas.ma',
            'role' => 'assistant',
            'permissions' => User::defaultAssistantPermissions(),
        ]);
    }

    public function test_dentist_can_view_branding_settings_page(): void
    {
        $response = $this->actingAs($this->dentist)->get(route('settings.branding'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Branding')
            ->where('dentistName', 'Youssef Benali')
            ->where('cabinet.id', $this->cabinet->id)
            ->where('cabinet.brand_color', '#0f4c5c')
            ->where('cabinet.secondary_color', '#2a9d8f')
            ->where('cabinet.template_style', 'modern')
        );
    }

    public function test_assistant_is_forbidden_from_branding_configuration_and_business_card(): void
    {
        $this->actingAs($this->assistant)
            ->get(route('settings.branding'))
            ->assertStatus(403);

        $this->actingAs($this->assistant)
            ->post(route('settings.branding.update'), [
                'name' => 'Hacked Cabinet',
                'brand_color' => '#000000',
                'secondary_color' => '#111111',
                'template_style' => 'classic',
            ])
            ->assertStatus(403);

        $this->actingAs($this->assistant)
            ->get(route('settings.branding.asset', 'logo'))
            ->assertStatus(403);

        $this->actingAs($this->assistant)
            ->delete(route('settings.branding.asset.destroy', 'logo'))
            ->assertStatus(403);

        $this->actingAs($this->assistant)
            ->get(route('pdf.business-card'))
            ->assertStatus(403);
    }

    public function test_dentist_can_save_branding_settings_and_upload_logo_and_stamp(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('cabinet-logo.png', 240, 120);
        $stamp = UploadedFile::fake()->image('cachet-dr.png', 200, 100);

        $response = $this->actingAs($this->dentist)->post(route('settings.branding.update'), [
            'name' => 'Clinique Dentaire Atlas Prestige',
            'specialty' => 'Implantologie & Orthodontie',
            'phone' => '05 22 44 55 66',
            'address' => '45 Boulevard Zerktouni',
            'city' => 'Casablanca',
            'email' => 'contact@atlas-dentaire.ma',
            'website' => 'www.atlas-dentaire.ma',
            'inpe_number' => '041298765',
            'ice_number' => '001928374000051',
            'brand_color' => '#1E3A8A',
            'secondary_color' => '#0284C7',
            'document_footer' => 'Ouvert du Lundi au Samedi de 09h00 à 19h00 — Parking assuré',
            'template_style' => 'classic',
            'logo' => $logo,
            'stamp_signature' => $stamp,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->cabinet->refresh();

        $this->assertEquals('Clinique Dentaire Atlas Prestige', $this->cabinet->name);
        $this->assertEquals('Implantologie & Orthodontie', $this->cabinet->specialty);
        $this->assertEquals('#1e3a8a', $this->cabinet->brand_color);
        $this->assertEquals('#0284c7', $this->cabinet->secondary_color);
        $this->assertEquals('041298765', $this->cabinet->inpe_number);
        $this->assertEquals('001928374000051', $this->cabinet->ice_number);
        $this->assertEquals('www.atlas-dentaire.ma', $this->cabinet->website);
        $this->assertEquals('contact@atlas-dentaire.ma', $this->cabinet->email);
        $this->assertEquals('classic', $this->cabinet->template_style);
        $this->assertStringContainsString('Ouvert du Lundi au Samedi', $this->cabinet->document_footer);

        // Vérifie que les fichiers sont stockés dans cabinets/{cabinet_id}
        $this->assertStringStartsWith("cabinets/{$this->cabinet->id}/", $this->cabinet->logo_path);
        $this->assertStringStartsWith("cabinets/{$this->cabinet->id}/", $this->cabinet->stamp_signature_path);
        Storage::disk('public')->assertExists($this->cabinet->logo_path);
        Storage::disk('public')->assertExists($this->cabinet->stamp_signature_path);

        // Le endpoint asset sert les images du cabinet authentifié
        $this->actingAs($this->dentist)
            ->get(route('settings.branding.asset', 'logo'))
            ->assertOk();

        $this->actingAs($this->dentist)
            ->get(route('settings.branding.asset', 'stamp'))
            ->assertOk();
    }

    public function test_branding_validation_rejects_invalid_colors_style_and_forged_file(): void
    {
        Storage::fake('public');

        $fakeScript = UploadedFile::fake()->createWithContent('shell.png', '<?php echo "hack"; ?>');

        $response = $this->actingAs($this->dentist)->post(route('settings.branding.update'), [
            'name' => 'Clinique Atlas',
            'brand_color' => 'not-a-hex',
            'secondary_color' => '#123',
            'template_style' => 'unknown_style',
        ]);

        $response->assertSessionHasErrors(['brand_color', 'secondary_color', 'template_style']);

        $forgedResponse = $this->actingAs($this->dentist)->post(route('settings.branding.update'), [
            'name' => 'Clinique Atlas',
            'brand_color' => '#0f4c5c',
            'secondary_color' => '#2a9d8f',
            'template_style' => 'modern',
            'logo' => $fakeScript,
        ]);

        $forgedResponse->assertSessionHasErrors(['logo']);
    }

    public function test_personalized_pdfs_generate_with_branding_across_all_template_styles(): void
    {
        Storage::fake('public');

        $logoPath = UploadedFile::fake()->image('logo.png', 150, 80)->store("cabinets/{$this->cabinet->id}", 'public');
        $stampPath = UploadedFile::fake()->image('stamp.png', 160, 80)->store("cabinets/{$this->cabinet->id}", 'public');

        $this->cabinet->update([
            'logo_path' => $logoPath,
            'stamp_signature_path' => $stampPath,
            'brand_color' => '#065f46',
            'secondary_color' => '#10b981',
            'inpe_number' => '99887766',
            'ice_number' => 'ICE-123456789',
            'specialty' => 'Endodontie & Prothèse',
            'website' => 'www.atlas-smile.ma',
            'email' => 'hello@atlas-smile.ma',
            'document_footer' => 'Mentions légales personnalisées Atlas 2026',
            'template_style' => 'modern',
        ]);

        $this->actingAs($this->dentist);

        $patient = Patient::create([
            'cabinet_id' => $this->cabinet->id,
            'first_name' => 'Nabil',
            'last_name' => 'Tazi',
            'cin' => 'BK556677',
            'phone' => '06 11 22 33 44',
        ]);

        DentalAct::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentist->id,
            'tooth_number' => '16',
            'act_type' => 'crown',
            'description' => 'Couronne Zircone',
            'price' => 2500.00,
            'status' => 'completed',
            'performed_at' => now(),
        ]);

        ClinicalAct::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentist->id,
            'description' => 'Détartrage complet',
            'amount' => 400.00,
            'status' => 'validated',
            'performed_at' => now(),
        ]);

        Payment::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'recorded_by_id' => $this->dentist->id,
            'amount' => 1500.00,
            'payment_method' => 'card',
            'paid_at' => now(),
        ]);

        $prescription = Prescription::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentist->id,
            'prescribed_at' => now()->toDateString(),
            'items' => [
                ['name' => 'Augmentin 1g', 'posology' => '1 sachet matin et soir'],
            ],
            'notes' => 'Bain de bouche après chaque repas.',
        ]);

        $branding = app(PdfBrandingService::class)->forCabinet($this->cabinet, $this->dentist);
        $this->assertNotNull($branding['logoDataUri']);
        $this->assertNotNull($branding['stampDataUri']);

        // Vérifier rendu HTML injecté avant conversion DomPDF
        $prescriptionHtml = view('pdf.prescription', [
            'prescription' => $prescription,
            'items' => $prescription->items,
            'patient' => $patient,
            'dentist' => $this->dentist,
            'cabinet' => $this->cabinet,
            'branding' => $branding,
        ])->render();

        $this->assertStringContainsString('#065f46', $prescriptionHtml);
        $this->assertStringContainsString('99887766', $prescriptionHtml);
        $this->assertStringContainsString('Mentions légales personnalisées Atlas 2026', $prescriptionHtml);
        $this->assertStringContainsString('data:image/png;base64,', $prescriptionHtml);

        foreach (['classic', 'modern', 'minimal'] as $style) {
            $this->cabinet->update(['template_style' => $style]);
            $this->dentist->unsetRelation('cabinet');

            // 1. Ordonnance A5
            $resPresc = $this->get(route('pdf.prescription', $prescription->id));
            $resPresc->assertOk();
            $this->assertEquals('application/pdf', $resPresc->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $resPresc->getContent());

            // 2. Facture A4
            $resInvoice = $this->get(route('pdf.invoice', $patient->id));
            $resInvoice->assertOk();
            $this->assertEquals('application/pdf', $resInvoice->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $resInvoice->getContent());

            // 3. Carte de Visite 85x55mm (Recto / Verso = 2 pages exactes)
            $resCard = $this->get(route('pdf.business-card'));
            $resCard->assertOk();
            $this->assertEquals('application/pdf', $resCard->headers->get('Content-Type'));
            $pdfBytes = $resCard->getContent();
            $this->assertStringStartsWith('%PDF', $pdfBytes);
            // Vérifie que la carte fait bien 2 pages (Recto + Verso) au format ~85x55mm
            $this->assertStringContainsString('/Count 2', $pdfBytes);
            $this->assertStringContainsString('240.9', $pdfBytes);
            $this->assertStringContainsString('155.9', $pdfBytes);
        }
    }

    public function test_invoice_pdf_blocks_cross_tenant_patient_access(): void
    {
        $otherCabinet = Cabinet::factory()->create();
        $otherPatient = Patient::create([
            'cabinet_id' => $otherCabinet->id,
            'first_name' => 'Patient',
            'last_name' => 'Externe',
        ]);

        $response = $this->actingAs($this->dentist)
            ->get(route('pdf.invoice', $otherPatient->id));

        $this->assertTrue(in_array($response->status(), [403, 404]));
    }

    public function test_assistant_forbidden_from_arabic_translation_endpoint(): void
    {
        $this->actingAs($this->assistant)
            ->postJson(route('settings.branding.translate'), [
                'name' => 'Cabinet Dentaire Abdelmoumen',
            ])
            ->assertStatus(403);
    }

    public function test_dedicated_translate_endpoint_uses_gemini_with_503_fallback_and_persists(): void
    {
        config(['services.ai.key' => 'fake-gemini-key']);
        config(['services.ai.model' => 'gemini-3.8-flash']);

        $expectedTranslations = [
            'name_ar' => 'عيادة طب الأسنان عبد المومن',
            'specialty_ar' => 'طبيب وجراح الأسنان • علاج وزراعة الأسنان',
            'address_ar' => '24 شارع عبد المومن',
            'city_ar' => 'الدار البيضاء',
        ];

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:*' => Http::response([
                'error' => ['code' => 503, 'message' => 'High demand'],
            ], 503),
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash-lite:*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode($expectedTranslations, JSON_UNESCAPED_UNICODE)],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->dentist)
            ->postJson(route('settings.branding.translate'), [
                'name' => 'Cabinet dentaire abdelmoumen',
                'specialty' => 'Chirurgien-Dentiste • Soins & Implantologie',
                'address' => '24 Boulevard Abdelmoumen',
                'city' => 'Casablanca',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'translated' => true,
            'model' => 'gemini-3.8-flash-lite',
            'translations' => $expectedTranslations,
        ]);

        $this->cabinet->refresh();
        $this->assertEquals('عيادة طب الأسنان عبد المومن', $this->cabinet->name_ar);
        $this->assertEquals('طبيب وجراح الأسنان • علاج وزراعة الأسنان', $this->cabinet->specialty_ar);
        $this->assertEquals('24 شارع عبد المومن', $this->cabinet->address_ar);
        $this->assertEquals('الدار البيضاء', $this->cabinet->city_ar);

        // Vérifie que la clé passe uniquement par x-goog-api-key (jamais dans l'URL)
        Http::assertSent(function ($request) {
            return ! str_contains($request->url(), 'key=')
                && $request->hasHeader('x-goog-api-key', 'fake-gemini-key');
        });
    }

    public function test_saving_branding_automatically_translates_to_arabic_and_cleans_doctor_prefix(): void
    {
        config(['services.ai.key' => 'fake-gemini-key']);
        config(['services.ai.model' => 'gemini-3.8-flash']);

        $this->dentist->update(['name' => 'Dr. dr Youssef Benali']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'name_ar' => 'عيادة طب الأسنان عبد المومن',
                                        'specialty_ar' => 'جراحة وتقويم الأسنان',
                                        'address_ar' => '10 شارع أنفا',
                                        'city_ar' => 'الدار البيضاء',
                                    ], JSON_UNESCAPED_UNICODE),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->dentist)->post(route('settings.branding.update'), [
            'name' => 'Cabinet Dentaire Abdelmoumen',
            'specialty' => 'Chirurgien-Dentiste • Orthodontie',
            'phone' => '05 22 11 22 33',
            'address' => '10 Boulevard d\'Anfa',
            'city' => 'Casablanca',
            'brand_color' => '#0f4c5c',
            'secondary_color' => '#2a9d8f',
            'template_style' => 'classic',
        ]);

        $response->assertSessionHas('arabic_translated', true);

        $this->cabinet->refresh();
        $this->assertEquals('عيادة طب الأسنان عبد المومن', $this->cabinet->name_ar);
        $this->assertEquals('الدار البيضاء', $this->cabinet->city_ar);

        // Vérifie le nettoyage de "Dr. dr" et la mise en forme arabe pour DomPDF
        $branding = app(PdfBrandingService::class)->forCabinet($this->cabinet, $this->dentist->fresh());
        $this->assertEquals('Dr. Youssef Benali', $branding['doctorDisplayName']);
        $this->assertTrue($branding['hasArabicBranding']);
        $this->assertNotEmpty($branding['nameArPdf']);
        $this->assertNotEquals('عيادة طب الأسنان عبد المومن', ArabicPdfShaper::shape('عيادة طب الأسنان عبد المومن'));

        // Vérifie la génération du PDF Ordonnance bilingue sous style classic (DejaVu Sans sur arabe)
        $patient = Patient::create([
            'cabinet_id' => $this->cabinet->id,
            'first_name' => 'Kenza',
            'last_name' => 'Fassi',
        ]);

        $prescription = Prescription::create([
            'cabinet_id' => $this->cabinet->id,
            'patient_id' => $patient->id,
            'dentist_id' => $this->dentist->id,
            'prescribed_at' => now()->toDateString(),
            'items' => [['name' => 'Doliprane 1000mg', 'posology' => '1 cp / 6h']],
        ]);

        $html = view('pdf.prescription', [
            'prescription' => $prescription,
            'items' => $prescription->items,
            'patient' => $patient,
            'dentist' => $this->dentist,
            'cabinet' => $this->cabinet,
            'branding' => $branding,
        ])->render();

        $this->assertStringContainsString('Dr. Youssef Benali', $html);
        $this->assertStringNotContainsString('Dr. Dr.', $html);
        $this->assertStringNotContainsString('Dr. dr', $html);
        $this->assertStringContainsString('arabic-pdf', $html);

        $pdfRes = $this->actingAs($this->dentist)->get(route('pdf.prescription', $prescription->id));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }
}
