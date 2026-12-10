<?php

namespace Tests\Feature;

use App\Models\Cabinet;
use App\Models\Expense;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StockTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_plan_locks_stock_page_with_upgrade_prop_and_blocks_mutations(): void
    {
        $cabinet = Cabinet::factory()->create(['plan' => 'free']);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        $this->actingAs($dentist)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('planLocked', true)
                ->where('kpis', null)
                ->has('items', 0)
            );

        $this->actingAs($dentist)
            ->post(route('stock.store'), [
                'name' => 'Gants Nitrile',
                'category' => 'hygiene_sterilisation',
                'quantity' => 10,
                'min_threshold' => 5,
                'unit' => 'boite',
            ])
            ->assertForbidden();

        $this->actingAs($dentist)
            ->post(route('stock.seed-defaults'))
            ->assertForbidden();
    }

    public function test_assistant_requires_can_manage_stock_permission(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);

        $assistantDenied = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'assistant',
            'permissions' => array_merge(User::defaultAssistantPermissions(), ['can_manage_stock' => false]),
        ]);

        $assistantAllowed = User::factory()->create([
            'cabinet_id' => $cabinet->id,
            'role' => 'assistant',
            'permissions' => array_merge(User::defaultAssistantPermissions(), ['can_manage_stock' => true]),
        ]);

        $this->actingAs($assistantDenied)
            ->get(route('stock.index'))
            ->assertForbidden();

        $this->actingAs($assistantDenied)
            ->post(route('stock.store'), [
                'name' => 'Masques',
                'category' => 'hygiene_sterilisation',
                'quantity' => 5,
                'min_threshold' => 2,
                'unit' => 'boite',
            ])
            ->assertForbidden();

        $this->actingAs($assistantAllowed)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('planLocked', false)
            );

        $this->actingAs($assistantAllowed)
            ->post(route('stock.store'), [
                'name' => 'Gants Nitrile M',
                'category' => 'hygiene_sterilisation',
                'quantity' => 6,
                'min_threshold' => 3,
                'unit' => 'boite',
                'unit_price' => 65,
            ])
            ->assertRedirect();

        $item = Cabinet::runAs($cabinet, fn () => StockItem::firstOrFail());

        $this->actingAs($assistantAllowed)
            ->post(route('stock.movement', $item->id), [
                'type' => 'out',
                'quantity' => 1,
                'reason' => 'Utilisation salle 1',
            ])
            ->assertRedirect();

        Cabinet::runAs($cabinet, function () use ($assistantAllowed) {
            $item = StockItem::firstOrFail();
            $this->assertSame(5, $item->quantity);
            $lastMove = StockMovement::orderByDesc('id')->firstOrFail();
            $this->assertSame('out', $lastMove->type);
            $this->assertSame((int) $assistantAllowed->id, (int) $lastMove->user_id);
        });
    }

    public function test_stock_kpis_low_stock_expiry_alerts_and_filters(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        Cabinet::runAs($cabinet, function () use ($cabinet) {
            StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => 'Septanest 4%',
                'category' => 'anesthesie',
                'quantity' => 10,
                'min_threshold' => 4,
                'unit' => 'boite',
                'unit_price' => 100,
                'expiry_date' => now()->addDays(90)->toDateString(),
            ]);

            StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => 'Composite A2',
                'category' => 'restaurateur_composite',
                'quantity' => 3,
                'min_threshold' => 5,
                'unit' => 'seringue',
                'unit_price' => 200,
                'expiry_date' => now()->addDays(60)->toDateString(),
            ]);

            StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => 'Hypochlorite 2.5%',
                'category' => 'endodontie',
                'quantity' => 5,
                'min_threshold' => 2,
                'unit' => 'flacon',
                'unit_price' => 50,
                'expiry_date' => now()->addDays(15)->toDateString(),
            ]);

            StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => 'Produit Périmé Test',
                'category' => 'autre',
                'quantity' => 2,
                'min_threshold' => 1,
                'unit' => 'unite',
                'unit_price' => 75,
                'expiry_date' => now()->subDays(5)->toDateString(),
            ]);
        });

        $this->actingAs($dentist)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpis.total_items', 4)
                ->where('kpis.low_stock_count', 1)
                ->where('kpis.expiring_alert_count', 2)
                ->where('kpis.expired_count', 1)
                ->where('kpis.expiring_soon_count', 1)
                ->where('kpis.total_value', 2000)
                ->has('items', 4)
            );

        $this->actingAs($dentist)
            ->get(route('stock.index', ['alert' => 'low_stock']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 1)
                ->where('items.0.name', 'Composite A2')
            );

        $this->actingAs($dentist)
            ->get(route('stock.index', ['alert' => 'expiry_alert']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('items', 2)
            );
    }

    public function test_quick_out_movement_insufficient_stock_guard_and_accounting_expense_link(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'clinic',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        $this->actingAs($dentist)
            ->post(route('stock.store'), [
                'name' => 'Septanest 4%',
                'sku' => 'SEP-004',
                'category' => 'anesthesie',
                'quantity' => 5,
                'min_threshold' => 3,
                'unit' => 'boite',
                'unit_price' => 280,
                'supplier_name' => 'Dental Maroc',
            ])
            ->assertRedirect();

        $item = Cabinet::runAs($cabinet, function () {
            $this->assertSame(1, StockMovement::count());
            return StockItem::firstOrFail();
        });

        // Sortie rapide -1
        $this->actingAs($dentist)
            ->post(route('stock.movement', $item->id), [
                'type' => 'out',
                'quantity' => 1,
            ])
            ->assertRedirect();

        // Tentative de sortie supérieure au stock disponible
        $this->actingAs($dentist)
            ->post(route('stock.movement', $item->id), [
                'type' => 'out',
                'quantity' => 10,
            ])
            ->assertSessionHasErrors('quantity');

        // Réapprovisionnement +3 avec création automatique de dépense en comptabilité
        $this->actingAs($dentist)
            ->post(route('stock.movement', $item->id), [
                'type' => 'in',
                'quantity' => 3,
                'unit_price' => 290,
                'reason' => 'Commande Dental Maroc',
                'add_to_expenses' => true,
                'expense_payment_method' => 'cheque',
            ])
            ->assertRedirect();

        Cabinet::runAs($cabinet, function () use ($item) {
            $fresh = StockItem::findOrFail($item->id);
            $this->assertSame(7, $fresh->quantity);
            $this->assertSame('290.00', (string) $fresh->unit_price);

            $expense = Expense::firstOrFail();
            $this->assertSame('Achat Stock : Septanest 4% (x3)', $expense->title);
            $this->assertSame('fournitures', $expense->category);
            $this->assertSame('870.00', (string) $expense->amount);
            $this->assertSame('cheque', $expense->payment_method);
            $this->assertSame('Dental Maroc', $expense->supplier_name);
            $this->assertTrue($expense->is_stock_expense);

            $lastMove = StockMovement::orderByDesc('id')->firstOrFail();
            $this->assertSame('870.00', (string) $lastMove->total_cost);
            $this->assertSame((int) $expense->id, (int) $lastMove->expense_id);
        });

        // Suppression du produit => cascade des mouvements
        $this->actingAs($dentist)
            ->delete(route('stock.destroy', $item->id))
            ->assertRedirect();

        Cabinet::runAs($cabinet, function () {
            $this->assertSame(0, StockItem::count());
            $this->assertSame(0, StockMovement::count());
        });
    }

    public function test_moroccan_stock_seeder_and_multi_tenant_isolation(): void
    {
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

        $this->actingAs($dentistA)
            ->post(route('stock.seed-defaults'))
            ->assertRedirect();

        // Idempotence : rappeler le seeder ne duplique pas
        $this->actingAs($dentistA)
            ->post(route('stock.seed-defaults'))
            ->assertRedirect();

        $itemA = Cabinet::runAs($cabinetA, function () {
            $this->assertSame(10, StockItem::count());
            return StockItem::firstOrFail();
        });

        // Cabinet B reste totalement isolé (0 article et 404 sur les ressources de A)
        $this->flushSession();
        $this->actingAs($dentistB)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('items', 0));

        $this->actingAs($dentistB)
            ->post(route('stock.movement', $itemA->id), [
                'type' => 'out',
                'quantity' => 1,
            ])
            ->assertNotFound();

        $this->actingAs($dentistB)
            ->delete(route('stock.destroy', $itemA->id))
            ->assertNotFound();
    }

    public function test_outdated_tenant_database_is_automatically_migrated_when_accessing_stock(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        // Simule une base tenant créée avant l'ajout des migrations stock
        Cabinet::runAs($cabinet, function () {
            Schema::connection('tenant')->dropIfExists('stock_movements');
            Schema::connection('tenant')->dropIfExists('stock_items');
            DB::connection('tenant')
                ->table('migrations')
                ->whereIn('migration', [
                    '2026_12_10_200000_create_stock_tables',
                    '2026_12_10_300000_add_accounting_link_to_stock_movements_table',
                ])
                ->delete();
        });

        TenantDatabaseManager::clearVerifiedTargetsCache();

        $this->actingAs($dentist)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('kpis.total_items', 0)
            );

        Cabinet::runAs($cabinet, function () {
            $this->assertTrue(Schema::connection('tenant')->hasTable('stock_items'));
            $this->assertTrue(Schema::connection('tenant')->hasTable('stock_movements'));
            $this->assertTrue(Schema::connection('tenant')->hasColumns('stock_movements', ['total_cost', 'expense_id']));
        });
    }

    public function test_stock_replenishment_manual_total_cost_accounting_integration_and_expense_deletion_keeps_history(): void
    {
        $cabinet = Cabinet::factory()->create([
            'plan' => 'pro',
            'subscription_ends_at' => now()->addMonth(),
        ]);
        $dentist = User::factory()->create(['cabinet_id' => $cabinet->id, 'role' => 'dentist']);

        $item = Cabinet::runAs($cabinet, function () use ($cabinet) {
            return StockItem::create([
                'cabinet_id' => $cabinet->id,
                'name' => 'Composite A2',
                'category' => 'restaurateur_composite',
                'quantity' => 2,
                'min_threshold' => 4,
                'unit' => 'seringue',
                'unit_price' => 100,
                'supplier_name' => 'Sopro Dental',
            ]);
        });

        // Réapprovisionnement avec coût total personnalisé (remise fournisseur 360 au lieu de 400) en espèces
        $this->actingAs($dentist)
            ->post(route('stock.movement', $item->id), [
                'type' => 'in',
                'quantity' => 4,
                'unit_price' => 100,
                'total_cost' => 360,
                'reason' => 'Remise salon dentaire',
                'add_to_expenses' => true,
                'expense_payment_method' => 'especes',
                'expense_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $expenseId = Cabinet::runAs($cabinet, function () use ($item) {
            $fresh = StockItem::findOrFail($item->id);
            $this->assertSame(6, $fresh->quantity);

            $expense = Expense::firstOrFail();
            $this->assertSame('Achat Stock : Composite A2 (x4)', $expense->title);
            $this->assertSame('fournitures', $expense->category);
            $this->assertSame('360.00', (string) $expense->amount);
            $this->assertSame('especes', $expense->payment_method);
            $this->assertSame('Sopro Dental', $expense->supplier_name);

            $move = StockMovement::orderByDesc('id')->firstOrFail();
            $this->assertSame('360.00', (string) $move->total_cost);
            $this->assertSame((int) $expense->id, (int) $move->expense_id);

            return $expense->id;
        });

        // Comptabilité : la dépense apparaît dans le registre + le journal de caisse avec le badge Stock
        $this->actingAs($dentist)
            ->get(route('accounting.index', ['cash_date' => now()->toDateString()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Accounting/Index')
                ->where('summary.total_expenses', 360)
                ->where('summary.net_profit', -360)
                ->where('expenses.0.id', $expenseId)
                ->where('expenses.0.is_stock_expense', true)
                ->where('cashRegister.cash_out_total', 360)
                ->where('cashRegister.movements.0.is_stock_expense', true)
                ->where('cashRegister.movements.0.label', 'Achat Stock : Composite A2 (x4)')
            );

        // Supprimer la dépense liée en Comptabilité conserve l'historique Stock avec expense_id = null
        $this->actingAs($dentist)
            ->delete(route('accounting.expenses.destroy', $expenseId))
            ->assertRedirect();

        Cabinet::runAs($cabinet, function () {
            $this->assertSame(0, Expense::count());
            $move = StockMovement::orderByDesc('id')->firstOrFail();
            $this->assertSame('360.00', (string) $move->total_cost);
            $this->assertNull($move->expense_id);
        });

        // La page Stock reste 100% cohérente et accessible
        $this->actingAs($dentist)
            ->get(route('stock.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Stock/Index')
                ->where('movements.0.total_cost', '360.00')
                ->where('movements.0.expense', null)
            );
    }
}
