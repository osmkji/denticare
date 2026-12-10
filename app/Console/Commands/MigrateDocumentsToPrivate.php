<?php

namespace App\Console\Commands;

use App\Models\PatientDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateDocumentsToPrivate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documents:migrate-private {--dry-run : Simuler le déplacement sans modifier les disques}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Déplace les documents et radiographies patients du disque public vers le disque privé sécurisé.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('--- MODE SIMULATION (DRY-RUN) : Aucun fichier ne sera déplacé ---');
        }

        $documents = PatientDocument::withoutGlobalScopes()->get();
        $total = $documents->count();

        $this->info("Analyse de {$total} document(s) patient en base de données...");

        $moved = 0;
        $alreadyPrivate = 0;
        $missing = 0;

        foreach ($documents as $doc) {
            $path = $doc->file_path;

            if (empty($path)) {
                $missing++;
                $this->line("⚠️  Document ID {$doc->id} : file_path vide.");
                continue;
            }

            $inPublic = Storage::disk('public')->exists($path);
            $inPrivate = Storage::disk('private')->exists($path);

            if ($inPublic) {
                if (!$isDryRun) {
                    // Copie vers le disque privé si pas déjà présent
                    if (!$inPrivate) {
                        $content = Storage::disk('public')->get($path);
                        Storage::disk('private')->put($path, $content);
                    }
                    // Suppression de l'accès public non sécurisé
                    Storage::disk('public')->delete($path);
                }
                $moved++;
                $this->line("✅ Migré : {$path}");
            } elseif ($inPrivate) {
                $alreadyPrivate++;
                $this->line("ℹ️  Déjà sécurisé sur le disque privé : {$path}");
            } else {
                $missing++;
                $this->warn("❌ Fichier introuvable sur les deux disques : {$path}");
            }
        }

        $this->newLine();
        $this->info("Résumé de la migration :");
        $this->table(
            ['Statut', 'Nombre'],
            [
                ['Fichiers déplacés vers le disque privé', $moved],
                ['Fichiers déjà sur le disque privé', $alreadyPrivate],
                ['Fichiers introuvables / manquants', $missing],
                ['Total vérifié', $total],
            ]
        );

        if ($isDryRun) {
            $this->info('Fin de la simulation. Pour appliquer réellement la migration, relancez sans l\'option --dry-run.');
        } else {
            $this->info('Migration terminée avec succès. Tous les documents sont désormais sur le disque privé.');
        }

        return self::SUCCESS;
    }
}
