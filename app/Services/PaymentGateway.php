<?php

namespace App\Services;

use App\Models\Cabinet;

interface PaymentGateway
{
    /**
     * Initialise une demande de paiement / souscription pour un changement de plan payant.
     *
     * @return array{status: string, message: string}
     */
    public function initiateSubscriptionPayment(Cabinet $cabinet, string $targetPlan): array;
}
