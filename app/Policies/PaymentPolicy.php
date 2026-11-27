<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PaymentPolicy
{
    /**
     * Détermine si l'utilisateur peut voir la liste des encaissements.
     */
    public function viewAny(User $user): bool
    {
        return $user->canViewDailyCash() || $user->canViewGlobalRevenue();
    }

    /**
     * Détermine si l'utilisateur peut encaisser un règlement.
     */
    public function create(User $user): bool
    {
        return $user->canRecordPayments();
    }

    /**
     * Détermine si l'utilisateur peut consulter l'encaissement du jour.
     */
    public function viewDailyCash(User $user): bool
    {
        return $user->canViewDailyCash();
    }

    /**
     * Détermine si l'utilisateur peut consulter le CA global mensuel et annuel.
     */
    public function viewGlobalRevenue(User $user): Response
    {
        if (! $user->canViewGlobalRevenue()) {
            return Response::deny("Accès interdit : La consultation du chiffre d'affaires global mensuel et des statistiques financières est réservée au praticien titulaire ou aux comptes autorisés.");
        }

        return Response::allow();
    }
}

