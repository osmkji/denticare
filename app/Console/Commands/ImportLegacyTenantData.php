<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportLegacyTenantData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:import-legacy {--tenant= : ID spécifique du cabinet à importer}';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Copie les anciennes données métier encore présentes dans la base centrale vers la base dédiée de chaque cabinet.';

    /**
     * Tables métier ordonnées selon les dépendances internes.
     *
     * @var array<int, string>
     */
    protected array $tables = [
        'patients',
        'appointments',
        'clinical_acts',
        'payments',
        'dental_acts',
        'patient_documents',
        'medications',
        'prescriptions',
        'chat_conversations',
        'chat_messages',
        'expenses',
        'stock_items',
        'stock_movements',
    ];

    public function handle(TenantDatabaseManager $manager): int
    {
        $tenantId = $this->option('tenant');

        $query = Tenant::query();
        if ($tenantId) {
            $query->where('id', $tenantId);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('Aucun cabinet trouvé.');
            return self::SUCCESS;
        }

        $centralSchema = Schema::connection('central');
        $centralDb = DB::connection('central');

        foreach ($tenants as $tenant) {
            $manager->provisionTenant($tenant, seedMedications: false, useTestTemplate: false);
            $manager->switchToTenant($tenant);

            $tenantDb = DB::connection('tenant');
            $tenantSchema = Schema::connection('tenant');
            $totalCopied = 0;

            foreach ($this->tables as $table) {
                if (! $centralSchema->hasTable($table) || ! $tenantSchema->hasTable($table)) {
                    continue;
                }

                $rows = $centralDb->table($table)
                    ->where('cabinet_id', $tenant->id)
                    ->get();

                if ($rows->isEmpty()) {
                    continue;
                }

                $tenantColumns = $tenantSchema->getColumnListing($table);

                foreach ($rows as $row) {
                    $data = [];
                    foreach ($tenantColumns as $col) {
                        if (property_exists($row, $col)) {
                            $data[$col] = $row->{$col};
                        }
                    }

                    if (! isset($data['id'])) {
                        continue;
                    }

                    $exists = $tenantDb->table($table)->where('id', $data['id'])->exists();
                    if (! $exists) {
                        $tenantDb->table($table)->insert($data);
                        $totalCopied++;
                    }
                }
            }

            $this->line("✅ Cabinet #{$tenant->id} ({$tenant->name}) : {$totalCopied} enregistrement(s) importé(s).");
        }

        $manager->disconnectTenant();

        return self::SUCCESS;
    }
}
