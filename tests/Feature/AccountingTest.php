<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\DentalAct;
use App\Models\Expense;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountingTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_plan_locks_accounting_page_with_upgrade_prop_and_blocks_endpoints(): void
    {
        $cabinet = Cabinet::factory()->create(['plan' => 'free']);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        $this->actingAs($dentist)
            ->get(route('accounting.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Index')
                ->where('planLocked', true)
                ->where('summary', null)
            );

        $this->actingAs($dentist)
            ->post(route('accounting.expenses.store'), [
                'title' => 'Loyer',
                'category' => 'loyer',
                'amount' => 3000,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'especes',
            ])
            ->assertForbidden();

        $this->actingAs($dentist)
            ->get(route('accounting.cash-register'))
            ->assertForbidden();

        $this->actingAs($dentist)
            ->get(route('accounting.export-csv'))
            ->assertForbidden();

        $this->actingAs($dentist)
            ->get(route('accounting.export-pdf'))
            ->assertForbidden();
    }

    public function test_assistant_without_permission_is_forbidden_and_with_permission_is_cash_only(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);

        $assistantNoAccess = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'assistant',
            'permissions' => array_merge(User::defaultAssistantPermissions(), ['can_view_accounting' => false]),
        ]);

        $assistantCashOnly = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'assistant',
            'permissions' => array_merge(User::defaultAssistantPermissions(), ['can_view_accounting' => true]),
        ]);

        // Assistante sans permission -> 403 partout
        $this->actingAs($assistantNoAccess)
            ->get(route('accounting.index'))
            ->assertForbidden();

        $this->actingAs($assistantNoAccess)
            ->post(route('accounting.expenses.store'), [
                'title' => 'Achat café',
                'category' => 'autre',
                'amount' => 50,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'especes',
            ])
            ->assertForbidden();

        // Assistante avec can_view_accounting -> accès strictement caisse (espèces)
        $this->actingAs($assistantCashOnly)
            ->get(route('accounting.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Index')
                ->where('planLocked', false)
                ->where('isCashOnlyMode', true)
                ->where('summary', null)
                ->has('unpaidPatients', 0)
            );

        // Interdit pour l'assistante de saisir un virement/chèque ou exporter les bilans globaux
        $this->actingAs($assistantCashOnly)
            ->post(route('accounting.expenses.store'), [
                'title' => 'Virement Loyer',
                'category' => 'loyer',
                'amount' => 4500,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'virement',
            ])
            ->assertForbidden();

        $this->actingAs($assistantCashOnly)
            ->post(route('accounting.expenses.store'), [
                'title' => 'Sortie petite caisse',
                'category' => 'fournitures',
                'amount' => 120,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'especes',
            ])
            ->assertRedirect();

        $expense = Cabinet::runAs($cabinet, fn () => Expense::firstOrFail());

        $this->actingAs($assistantCashOnly)
            ->get(route('accounting.export-csv'))
            ->assertForbidden();

        $this->actingAs($assistantCashOnly)
            ->get(route('accounting.export-pdf'))
            ->assertForbidden();

        $this->actingAs($assistantCashOnly)
            ->delete(route('accounting.expenses.destroy', $expense->id))
            ->assertForbidden();
    }

    public function test_accounting_kpis_receivables_breakdowns_and_period_filters(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 15, 11, 0, 0));

        try {
            $cabinet = Cabinet::factory()->create([
                'plan' => 'pro',
                'subscription_ends_at' => now()->addMonth(),
            ]);
            $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

            Cabinet::runAs($cabinet, function () use ($cabinet, $dentist) {
                $patientWithBalance = Patient::create([
                    'cabinet_id' => $cabinet->id,
                    'first_name' => 'Khadija',
                    'last_name' => 'Tazi',
                    'phone' => '0612345678',
                ]);
                DentalAct::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patientWithBalance->id,
                    'dentist_id' => $dentist->id,
                    'tooth_number' => '16',
                    'act_type' => 'crown',
                    'description' => 'Couronne céramo-céramique',
                    'price' => 1200,
                    'status' => 'completed',
                    'performed_at' => now()->toDateString(),
                ]);
                Payment::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patientWithBalance->id,
                    'recorded_by_id' => $dentist->id,
                    'amount' => 700,
                    'payment_method' => 'card',
                    'paid_at' => now()->subDays(2),
                ]);

                $patientLastMonth = Patient::create([
                    'cabinet_id' => $cabinet->id,
                    'first_name' => 'Omar',
                    'last_name' => 'Bennani',
                ]);
                DentalAct::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patientLastMonth->id,
                    'dentist_id' => $dentist->id,
                    'tooth_number' => '11',
                    'act_type' => 'caries',
                    'description' => 'Composite antérieur',
                    'price' => 400,
                    'status' => 'completed',
                    'performed_at' => now()->subMonth()->toDateString(),
                ]);
                Payment::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patientLastMonth->id,
                    'recorded_by_id' => $dentist->id,
                    'amount' => 400,
                    'payment_method' => 'cash',
                    'paid_at' => now()->subMonth(),
                ]);

                // Dépenses ce mois et mois dernier
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Facture Labo Prothèse',
                    'category' => 'prothesiste',
                    'amount' => 350,
                    'expense_date' => now()->toDateString(),
                    'payment_method' => 'especes',
                    'supplier_name' => 'Labo Atlas',
                    'created_by' => $dentist->id,
                ]);
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Loyer Cabinet Mai',
                    'category' => 'loyer',
                    'amount' => 3000,
                    'expense_date' => now()->startOfMonth()->toDateString(),
                    'payment_method' => 'virement',
                    'created_by' => $dentist->id,
                ]);
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Gants & Compresses',
                    'category' => 'fournitures',
                    'amount' => 200,
                    'expense_date' => now()->subMonth()->toDateString(),
                    'payment_method' => 'carte',
                    'created_by' => $dentist->id,
                ]);
            });

            // Filtre "this_month" (par défaut)
            $this->actingAs($dentist)
                ->get(route('accounting.index', ['period' => 'this_month']))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Accounting/Index')
                    ->where('planLocked', false)
                    ->where('summary.total_revenue', 700)
                    ->where('summary.total_expenses', 3350)
                    ->where('summary.net_profit', -2650)
                    ->where('summary.total_unpaid', 500)
                    ->where('summary.unpaid_patients_count', 1)
                    ->has('unpaidPatients', 1)
                    ->where('unpaidPatients.0.full_name', 'Khadija Tazi')
                    ->where('unpaidPatients.0.unpaid_balance', 500)
                    ->has('monthlyChart', 6)
                );

            // Filtre "last_month"
            $this->actingAs($dentist)
                ->get(route('accounting.index', ['period' => 'last_month']))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('summary.total_revenue', 400)
                    ->where('summary.total_expenses', 200)
                    ->where('summary.net_profit', 200)
                );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_cash_register_calculates_opening_inflows_outflows_and_closing_balance(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 15, 14, 0, 0));

        try {
            $cabinet = Cabinet::factory()->create([
                'plan' => 'clinic',
                'subscription_ends_at' => now()->addMonth(),
            ]);
            $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

            Cabinet::runAs($cabinet, function () use ($cabinet, $dentist) {
                $patient = Patient::create([
                    'cabinet_id' => $cabinet->id,
                    'first_name' => 'Salma',
                    'last_name' => 'Idrissi',
                ]);

                // Veille : +1000 espèces, -250 espèces => ouverture du jour = 750 DH
                Payment::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patient->id,
                    'recorded_by_id' => $dentist->id,
                    'amount' => 1000,
                    'payment_method' => 'cash',
                    'paid_at' => now()->subDay(),
                ]);
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Coursier veille',
                    'category' => 'autre',
                    'amount' => 250,
                    'expense_date' => now()->subDay()->toDateString(),
                    'payment_method' => 'especes',
                    'created_by' => $dentist->id,
                ]);

                // Aujourd'hui : +500 espèces (et +900 carte ignoré en caisse), -150 espèces (et -400 virement ignoré en caisse)
                Payment::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patient->id,
                    'recorded_by_id' => $dentist->id,
                    'amount' => 500,
                    'payment_method' => 'cash',
                    'paid_at' => now(),
                ]);
                Payment::create([
                    'cabinet_id' => $cabinet->id,
                    'patient_id' => $patient->id,
                    'recorded_by_id' => $dentist->id,
                    'amount' => 900,
                    'payment_method' => 'card',
                    'paid_at' => now(),
                ]);
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Fournitures urgentes',
                    'category' => 'fournitures',
                    'amount' => 150,
                    'expense_date' => now()->toDateString(),
                    'payment_method' => 'especes',
                    'created_by' => $dentist->id,
                ]);
                Expense::create([
                    'cabinet_id' => $cabinet->id,
                    'title' => 'Virement labo',
                    'category' => 'prothesiste',
                    'amount' => 400,
                    'expense_date' => now()->toDateString(),
                    'payment_method' => 'virement',
                    'created_by' => $dentist->id,
                ]);
            });

            $this->actingAs($dentist)
                ->getJson(route('accounting.cash-register', ['date' => now()->toDateString()]))
                ->assertOk()
                ->assertJsonPath('opening_balance', 750)
                ->assertJsonPath('cash_in_total', 500)
                ->assertJsonPath('cash_out_total', 150)
                ->assertJsonPath('net_day', 350)
                ->assertJsonPath('closing_balance', 1100)
                ->assertJsonPath('in_count', 1)
                ->assertJsonPath('out_count', 1);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_dentist_can_upload_private_receipt_and_multi_tenant_isolation_blocks_other_cabinet(): void
    {
        Storage::fake('private');

        $cabinetA = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $cabinetB = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);

        $dentistA = User::factory()->create(['cabinet_id' => $cabinetA->id, 'role' => 'dentist']);
        $dentistB = User::factory()->create(['cabinet_id' => $cabinetB->id, 'role' => 'dentist']);

        $file = UploadedFile::fake()->image('facture-labo.png', 300, 300);

        $this->actingAs($dentistA)
            ->post(route('accounting.expenses.store'), [
                'title' => 'Couronne Zircone Labo',
                'category' => 'prothesiste',
                'amount' => 850,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'cheque',
                'supplier_name' => 'Labo ProDentaire',
                'reference' => 'CHQ-102030',
                'receipt' => $file,
            ])
            ->assertRedirect();

        $expense = Cabinet::runAs($cabinetA, fn () => Expense::firstOrFail());
        $this->assertNotNull($expense->receipt_path);
        Storage::disk('private')->assertExists($expense->receipt_path);

        // Le dentiste A peut télécharger son justificatif
        $this->actingAs($dentistA)
            ->get(route('accounting.expenses.receipt', $expense->id))
            ->assertOk();

        // Le dentiste B (autre base isolée) reçoit 404/403 et ne peut rien voir ni supprimer
        $this->flushSession();
        $this->actingAs($dentistB)
            ->get(route('accounting.expenses.receipt', $expense->id))
            ->assertNotFound();

        $this->actingAs($dentistB)
            ->delete(route('accounting.expenses.destroy', $expense->id))
            ->assertNotFound();

        // Le dentiste A supprime la dépense => fichier privé supprimé aussi
        $this->flushSession();
        $this->actingAs($dentistA)
            ->delete(route('accounting.expenses.destroy', $expense->id))
            ->assertRedirect();

        Storage::disk('private')->assertMissing($expense->receipt_path);
        Cabinet::runAs($cabinetA, fn () => $this->assertSame(0, Expense::count()));
    }

    public function test_csv_and_pdf_exports_return_valid_utf8_bom_and_pdf_binary(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'name' => 'Cabinet Dentaire Prestige',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        Cabinet::runAs($cabinet, function () use ($cabinet, $dentist) {
            $patient = Patient::create([
                'cabinet_id' => $cabinet->id,
                'first_name' => 'Yassine',
                'last_name' => 'Alami',
            ]);
            Payment::create([
                'cabinet_id' => $cabinet->id,
                'patient_id' => $patient->id,
                'recorded_by_id' => $dentist->id,
                'amount' => 600,
                'payment_method' => 'cash',
                'paid_at' => now(),
            ]);
            Expense::create([
                'cabinet_id' => $cabinet->id,
                'title' => 'Achat Anesthésique',
                'category' => 'fournitures',
                'amount' => 250,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'carte',
                'created_by' => $dentist->id,
            ]);
        });

        // CSV UTF-8 BOM
        $csvResponse = $this->actingAs($dentist)
            ->get(route('accounting.export-csv', ['period' => 'this_month']));

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Achat Anesthésique', $csvContent);
        $this->assertStringContainsString('Yassine Alami', $csvContent);

        // PDF Bilan Financier
        $pdfResponse = $this->actingAs($dentist)
            ->get(route('accounting.export-pdf', ['period' => 'this_month']));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
