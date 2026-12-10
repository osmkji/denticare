<?php

namespace App\Services;

use App\Models\Cabinet;
use App\Models\Patient;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        protected PaymentGateway $gateway
    ) {}

    /**
     * Traite une demande de changement d'abonnement pour un cabinet.
     *
     * @throws ValidationException
     * @return array{status: string, message: string}
     */
    public function requestPlanChange(Cabinet $cabinet, string $targetPlan): array
    {
        $currentPlan = $cabinet->plan;

        if ($targetPlan === $currentPlan) {
            $planName = PlanLimits::PLANS[$targetPlan]['name'] ?? $targetPlan;
            return [
                'status' => 'unchanged',
                'message' => "Votre cabinet est déjà sur la formule {$planName}.",
            ];
        }

        $patientCount = Cabinet::runAs($cabinet, fn () => Patient::where('cabinet_id', $cabinet->id)->count());
        $activeUsersCount = $cabinet->activeUsersCount();

        // 1. Sécurité Downgrade vers "free" (Gratuit)
        if ($targetPlan === 'free') {
            if ($patientCount > PlanLimits::FREE_PATIENTS_LIMIT) {
                throw ValidationException::withMessages([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Gratuit : votre cabinet compte actuellement {$patientCount} dossiers patients (la limite du plan Gratuit est de 50 patients maximum).",
                ]);
            }

            if ($activeUsersCount > 1) {
                throw ValidationException::withMessages([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Gratuit : votre cabinet compte actuellement {$activeUsersCount} utilisateurs actifs (la limite du plan Gratuit est de 1 praticien uniquement). Veuillez désactiver les comptes assistantes avant de rétrograder.",
                ]);
            }

            $cabinet->update([
                'plan' => 'free',
                'pending_plan' => null,
                'pending_plan_requested_at' => null,
                'subscription_ends_at' => null,
            ]);

            return [
                'status' => 'downgraded',
                'message' => 'Votre cabinet a été basculé sur la formule DentiCare Gratuit (0 DH / mois).',
            ];
        }

        // 2. Sécurité Downgrade de "clinic" vers "pro"
        if ($targetPlan === 'pro' && $currentPlan === 'clinic') {
            if ($activeUsersCount > 2) {
                throw ValidationException::withMessages([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Pro : votre cabinet compte actuellement {$activeUsersCount} utilisateurs actifs (la limite du plan Pro est de 2 utilisateurs maximum : 1 praticien + 1 assistante). Veuillez désactiver des comptes avant de rétrograder.",
                ]);
            }
        }

        // 3. Passage vers un plan payant (pro ou clinic) : passe obligatoirement par la passerelle
        return $this->gateway->initiateSubscriptionPayment($cabinet, $targetPlan);
    }

    /**
     * Active définitivement un plan après confirmation serveur / webhook / commande artisan.
     */
    public function activatePlan(Cabinet $cabinet, string $plan, int $months = 1): Cabinet
    {
        $months = max(1, $months);

        $endsAt = ($cabinet->subscription_ends_at && $cabinet->subscription_ends_at->isFuture())
            ? $cabinet->subscription_ends_at->copy()->addMonths($months)
            : now()->addMonths($months);

        $cabinet->update([
            'plan' => $plan,
            'pending_plan' => null,
            'pending_plan_requested_at' => null,
            'subscription_ends_at' => $endsAt,
        ]);

        return $cabinet;
    }
}
