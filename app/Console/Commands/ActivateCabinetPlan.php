<?php

namespace App\Console\Commands;

use App\Models\Cabinet;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ActivateCabinetPlan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cabinet:activate-plan {cabinet : ID ou nom du cabinet} {plan : Plan cible (pro ou clinic)} {months=1 : Durée en mois}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Active un plan payant (Pro ou Clinic) pour un cabinet après confirmation de paiement';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionService $subscriptionService): int
    {
        $cabinetIdentifier = $this->argument('cabinet');
        $plan = strtolower($this->argument('plan'));
        $months = max(1, (int) $this->argument('months'));

        if (! in_array($plan, ['pro', 'clinic'])) {
            $this->error("Plan invalide '{$plan}'. Les plans payants valides sont 'pro' ou 'clinic'.");
            return self::FAILURE;
        }

        $cabinet = is_numeric($cabinetIdentifier)
            ? Cabinet::find($cabinetIdentifier)
            : Cabinet::where('name', $cabinetIdentifier)->first();

        if (! $cabinet) {
            $this->error("Cabinet introuvable pour l'identifiant : {$cabinetIdentifier}");
            return self::FAILURE;
        }

        $subscriptionService->activatePlan($cabinet, $plan, $months);

        $this->info("✓ Le plan '{$plan}' a été activé avec succès pour le cabinet ID #{$cabinet->id} ({$cabinet->name}).");
        $this->line("  Abonnement valide jusqu'au : {$cabinet->subscription_ends_at->format('d/m/Y H:i')}");

        return self::SUCCESS;
    }
}
