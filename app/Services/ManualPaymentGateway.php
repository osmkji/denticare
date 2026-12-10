<?php

namespace App\Services;

use App\Models\Cabinet;

class ManualPaymentGateway implements PaymentGateway
{
    /**
     * Enregistre la demande d'upgrade en attente de validation ou de paiement.
     *
     * @return array{status: string, message: string}
     */
    public function initiateSubscriptionPayment(Cabinet $cabinet, string $targetPlan): array
    {
        $cabinet->update([
            'pending_plan' => $targetPlan,
            'pending_plan_requested_at' => now(),
        ]);

        $planName = PlanLimits::PLANS[$targetPlan]['name'] ?? $targetPlan;

        return [
            'status' => 'pending',
            'message' => "Votre demande d'abonnement au forfait {$planName} a été enregistrée. Elle sera activée dès validation du paiement.",
        ];
    }
}
