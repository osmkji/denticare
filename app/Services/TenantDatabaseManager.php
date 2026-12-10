<?php

namespace App\Services;

use App\Models\Tenant;
use Database\Seeders\MoroccanMedicationSeeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TenantDatabaseManager
{
    /**
     * Identifiant unique par exécution de test pour isoler les fichiers SQLite des tenants.
     */
    private static string $testingRunId = '';

    /**
     * Liste des fichiers SQLite temporaires créés pendant les tests.
     *
     * @var array<int, string>
     */
    private static array $testingTenantFiles = [];

    /**
     * Cache du template SQLite déjà migré et seedé pour accélérer PHPUnit.
     */
    private static ?string $testingTemplatePath = null;

    /**
     * Cache du template SQLite migré mais totalement vide (état fail-closed).
     */
    private static ?string $testingBlankPath = null;

    /**
     * Cache des bases tenants déjà vérifiées à jour dans ce processus PHP.
     *
     * @var array<string, bool>
     */
    private static array $verifiedTargets = [];

    /**
     * Cache des noms de migrations métier attendues dans chaque base tenant.
     *
     * @var array<int, string>|null
     */
    private static ?array $expectedMigrationNames = null;

    /**
     * Empêche toute récursion pendant l'auto-migration d'un tenant.
     */
    private static bool $isAutoMigrating = false;

    /**
     * Réinitialise l'ID de session de test et nettoie les fichiers SQLite temporaires.
     */
    public static function resetTestingEnvironment(): void
    {
        Tenant::$runAsDepth = 0;
        self::$verifiedTargets = [];
        self::cleanupTestingDatabases();
        self::$testingRunId = uniqid('run_', true);
    }

    public static function clearVerifiedTargetsCache(): void
    {
        self::$verifiedTargets = [];
    }

    /**
     * Supprime les fichiers SQLite temporaires créés pendant les tests.
     */
    public static function cleanupTestingDatabases(): void
    {
        self::$verifiedTargets = [];
        DB::purge('tenant');

        foreach (self::$testingTenantFiles as $file) {
            if (is_string($file) && file_exists($file)) {
                @unlink($file);
            }
        }
        self::$testingTenantFiles = [];
    }

    /**
     * Synchronise le PDO de la connexion 'central' avec ':memory:' en mode test PHPUnit.
     */
    public static function ensureTestingCentralPdoSynced(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        $centralDb = config('database.connections.central.database');
        if ($centralDb === ':memory:') {
            $defaultConn = DB::connection(config('database.default'));
            $centralConn = DB::connection('central');
            if ($centralConn->getPdo() !== $defaultConn->getPdo()) {
                $centralConn->setPdo($defaultConn->getPdo());
                $centralConn->setReadPdo($defaultConn->getReadPdo());
            }
        }
    }

    /**
     * Retourne le driver de base de données configuré ('sqlite', 'mysql', 'mariadb').
     */
    public function getDriver(): string
    {
        return (string) config('database.connections.tenant.driver', config('database.default', 'sqlite'));
    }

    /**
     * Génère le nom logique de la base de données pour un cabinet donné.
     */
    public function buildDatabaseName(Tenant $tenant): string
    {
        return $this->getDriver() === 'sqlite'
            ? "cabinet_{$tenant->id}.sqlite"
            : "denticare_cabinet_{$tenant->id}";
    }

    /**
     * Résout le chemin SQLite absolu ou le nom de base MySQL d'un tenant.
     */
    public function resolveTarget(Tenant $tenant): string
    {
        $dbName = $tenant->database_name ?: $this->buildDatabaseName($tenant);

        if ($this->getDriver() === 'sqlite') {
            $filename = basename($dbName);

            if (app()->environment('testing')) {
                if (self::$testingRunId === '') {
                    self::$testingRunId = uniqid('run_', true);
                }

                $dir = storage_path('framework/testing/tenants');
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                $path = $dir . DIRECTORY_SEPARATOR . self::$testingRunId . '_' . $filename;
                if (! in_array($path, self::$testingTenantFiles, true)) {
                    self::$testingTenantFiles[] = $path;
                }

                return $path;
            }

            $dir = database_path('tenants');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            return $dir . DIRECTORY_SEPARATOR . $filename;
        }

        if (! preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new InvalidArgumentException("Nom de base tenant invalide : {$dbName}");
        }

        return $dbName;
    }

    /**
     * Vérifie si la base du tenant existe déjà physiquement.
     */
    public function databaseExists(Tenant $tenant): bool
    {
        if ($this->getDriver() === 'sqlite') {
            return file_exists($this->resolveTarget($tenant));
        }

        $dbName = $this->resolveTarget($tenant);
        $result = DB::connection('central')->select(
            'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?',
            [$dbName]
        );

        return ! empty($result);
    }

    /**
     * Crée la base de données dédiée du cabinet, exécute les migrations métier
     * et seed les médicaments marocains uniquement dans cette base.
     */
    public function provisionTenant(Tenant $tenant, bool $seedMedications = true, bool $useTestTemplate = true): void
    {
        $previousTenant = app()->bound('current_tenant') ? app('current_tenant') : null;

        if (empty($tenant->database_name)) {
            $tenant->database_name = $this->buildDatabaseName($tenant);
            $tenant->saveQuietly();
        }

        $driver = $this->getDriver();
        $target = $this->resolveTarget($tenant);

        try {
            if ($driver === 'sqlite') {
                $dir = dirname($target);
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                if (app()->environment('testing') && $useTestTemplate && $seedMedications) {
                    $templatePath = $this->ensureTestingTemplate();
                    copy($templatePath, $target);
                    $this->switchToTenant($tenant);
                } else {
                    if (! file_exists($target)) {
                        touch($target);
                    }
                    $this->switchToTenant($tenant);
                    $this->runTenantMigrations();
                    if ($seedMedications) {
                        $this->seedMoroccanMedications();
                    }
                }
            } else {
                DB::connection('central')->statement(
                    "CREATE DATABASE IF NOT EXISTS `{$target}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );
                $this->switchToTenant($tenant);
                $this->runTenantMigrations();
                if ($seedMedications) {
                    $this->seedMoroccanMedications();
                }
            }
        } finally {
            // Restaurer le contexte précédent s'il y avait déjà un tenant actif
            if ($previousTenant instanceof Tenant && $previousTenant->id !== $tenant->id) {
                $this->switchToTenant($previousTenant);
            } elseif ($previousTenant === null) {
                // Conserver la connexion prête si nécessaire mais sans fuite de contexte global
                app()->forgetInstance('current_tenant');
                app()->forgetInstance('current_cabinet');
            }
        }
    }

    /**
     * Bascule dynamiquement la connexion 'tenant' sur la base dédiée du cabinet,
     * purge l'ancienne connexion et reconnecte proprement.
     */
    public function switchToTenant(Tenant|int $tenant): void
    {
        if (is_int($tenant)) {
            self::ensureTestingCentralPdoSynced();
            $tenant = Tenant::findOrFail($tenant);
        }

        $target = $this->resolveTarget($tenant);

        if ($this->getDriver() === 'sqlite' && ! file_exists($target)) {
            // Auto-provisionne proprement si la base SQLite manquait encore
            $this->provisionTenant($tenant);
            return;
        }

        config([
            'database.connections.tenant.database' => $target,
        ]);

        DB::purge('tenant');
        DB::reconnect('tenant');

        app()->instance('current_tenant', $tenant);
        app()->instance('current_cabinet', $tenant);

        $this->ensureTenantSchemaUpToDate($target);
    }

    /**
     * Vérifie que la base tenant possède bien toutes les migrations métier récentes
     * (évite l'erreur "no such table" lorsqu'une migration est ajoutée après création du cabinet).
     */
    protected function ensureTenantSchemaUpToDate(string $target): void
    {
        if (self::$isAutoMigrating || isset(self::$verifiedTargets[$target])) {
            return;
        }

        if (self::$expectedMigrationNames === null) {
            $files = glob(database_path('migrations/tenant/*.php')) ?: [];
            self::$expectedMigrationNames = array_map(
                fn (string $path) => pathinfo($path, PATHINFO_FILENAME),
                $files
            );
        }

        $expected = self::$expectedMigrationNames;
        if (empty($expected)) {
            self::$verifiedTargets[$target] = true;
            return;
        }

        try {
            $applied = DB::connection('tenant')
                ->table('migrations')
                ->whereIn('migration', $expected)
                ->count();

            if ($applied < count($expected)) {
                self::$isAutoMigrating = true;
                try {
                    $this->runTenantMigrations();
                } finally {
                    self::$isAutoMigrating = false;
                }
            }

            self::$verifiedTargets[$target] = true;
        } catch (\Throwable) {
            self::$isAutoMigrating = true;
            try {
                $this->runTenantMigrations();
                self::$verifiedTargets[$target] = true;
            } finally {
                self::$isAutoMigrating = false;
            }
        }
    }

    /**
     * Déconnecte la base tenant courante (retour à l'état neutre fail-closed).
     */
    public function disconnectTenant(): void
    {
        if (app()->environment('testing')) {
            $blankPath = $this->ensureBlankTestingTemplate();
            config(['database.connections.tenant.database' => $blankPath]);
            DB::purge('tenant');
            DB::reconnect('tenant');
        } else {
            config([
                'database.connections.tenant.database' => database_path('tenants/uninitialized.sqlite'),
            ]);
            DB::purge('tenant');
        }

        app()->forgetInstance('current_tenant');
        app()->forgetInstance('current_cabinet');
    }

    /**
     * Exécute les migrations métier sur la connexion 'tenant' uniquement.
     */
    public function runTenantMigrations(): array
    {
        $migrator = app('migrator');

        return $migrator->usingConnection('tenant', function () use ($migrator) {
            if (! $migrator->repositoryExists()) {
                $migrator->getRepository()->createRepository();
            }

            return $migrator->run([database_path('migrations/tenant')]);
        });
    }

    /**
     * Seed le catalogue de médicaments marocains dans la base tenant courante.
     */
    public function seedMoroccanMedications(): void
    {
        (new MoroccanMedicationSeeder())->run();
    }

    protected function ensureBlankTestingTemplate(): string
    {
        if (self::$testingBlankPath !== null && file_exists(self::$testingBlankPath)) {
            return self::$testingBlankPath;
        }

        $dir = storage_path('framework/testing/tenants');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $blankPath = $dir . DIRECTORY_SEPARATOR . '_template_blank_' . getmypid() . '.sqlite';
        if (file_exists($blankPath)) {
            @unlink($blankPath);
        }
        touch($blankPath);

        config(['database.connections.tenant.database' => $blankPath]);
        DB::purge('tenant');
        DB::reconnect('tenant');

        $this->runTenantMigrations();

        DB::purge('tenant');

        self::$testingBlankPath = $blankPath;

        return $blankPath;
    }

    /**
     * Prépare un fichier SQLite gabarit déjà migré et seedé pour accélérer les tests PHPUnit.
     */
    protected function ensureTestingTemplate(): string
    {
        if (self::$testingTemplatePath !== null && file_exists(self::$testingTemplatePath)) {
            return self::$testingTemplatePath;
        }

        $blankPath = $this->ensureBlankTestingTemplate();

        $dir = storage_path('framework/testing/tenants');
        $templatePath = $dir . DIRECTORY_SEPARATOR . '_template_tenant_' . getmypid() . '.sqlite';
        if (file_exists($templatePath)) {
            @unlink($templatePath);
        }
        copy($blankPath, $templatePath);

        config(['database.connections.tenant.database' => $templatePath]);
        DB::purge('tenant');
        DB::reconnect('tenant');

        $this->seedMoroccanMedications();

        DB::purge('tenant');

        self::$testingTemplatePath = $templatePath;

        return $templatePath;
    }
}
