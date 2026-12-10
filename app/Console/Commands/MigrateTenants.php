<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantDatabaseManager;
use Database\Seeders\MoroccanStockSeeder;
use Illuminate\Console\Command;

class MigrateTenants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:migrate {--tenant= : ID spécifique du cabinet à migrer} {--seed : Seed les médicaments marocains après migration} {--seed-stock : Seed le catalogue initial de stock dentaire marocain}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Provisionne et exécute les migrations métier sur chaque base de données dédiée des cabinets (tenants).';

    /**
     * Execute the console command.
     */
    public function handle(TenantDatabaseManager $manager): int
    {
        $tenantId = $this->option('tenant');
        $shouldSeed = (bool) $this->option('seed');
        $shouldSeedStock = (bool) $this->option('seed-stock');

        $query = Tenant::query();
        if ($tenantId) {
            $query->where('id', $tenantId);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('Aucun cabinet (tenant) trouvé.');
            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            $this->info("Migration de la base du cabinet #{$tenant->id} ({$tenant->name})...");
            $manager->provisionTenant($tenant, seedMedications: $shouldSeed, useTestTemplate: false);
            if ($shouldSeedStock) {
                Tenant::runAs($tenant, fn () => MoroccanStockSeeder::seedForCabinet($tenant->id));
            }
            $this->line("✅ Base [{$tenant->database_name}] à jour.");
        }

        $this->newLine();
        $this->info("Terminé : {$tenants->count()} base(s) tenant migrée(s) avec succès.");

        return self::SUCCESS;
    }
}
