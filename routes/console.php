<?php

use App\Models\Cabinet;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::call(function () {
    // Vérification quotidienne des abonnements expirés (au-delà des 3 jours de grâce)
    $expiredCabinets = Cabinet::where('plan', '!=', 'free')
        ->whereNotNull('subscription_ends_at')
        ->where('subscription_ends_at', '<', now()->subDays(3))
        ->get();

    foreach ($expiredCabinets as $cabinet) {
        Log::info("Cabinet ID #{$cabinet->id} ({$cabinet->name}) : abonnement {$cabinet->plan} expiré au {$cabinet->subscription_ends_at->format('d/m/Y')}. Plan effectif basculé en 'free'.");

        // TODO(décision): Définir la politique de lecture seule si les quotas free sont dépassés
        // (ex: > 50 patients ou > 1 utilisateur). Aucune donnée n'est supprimée ; les quotas
        // bloquent déjà les créations/ajouts supplémentaires au niveau du modèle et des middlewares.
    }
})->daily()->name('cabinets:check-expired');
