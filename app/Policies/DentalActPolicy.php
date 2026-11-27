<?php

namespace App\Policies;

use App\Models\DentalAct;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DentalActPolicy
{
    /**
     * Détermine si l'utilisateur peut voir les actes dentaires.
     */
    public function viewAny(User $user): bool
    {
        return $user->canViewClinicalNotes();
    }

    /**
     * Détermine si l'utilisateur peut voir un acte dentaire spécifique.
     */
    public function view(User $user, DentalAct $dentalAct): bool
    {
        return $user->cabinet_id === $dentalAct->cabinet_id && $user->canViewClinicalNotes();
    }

    /**
     * Détermine si l'utilisateur peut créer un acte dentaire.
     * STRICTEMENT RÉSERVÉ AU DENTISTE.
     */
    public function create(User $user): bool
    {
        return $user->isDentist();
    }

    /**
     * Détermine si l'utilisateur peut modifier un acte dentaire.
     * STRICTEMENT RÉSERVÉ AU DENTISTE.
     */
    public function update(User $user, DentalAct $dentalAct): Response
    {
        if ($user->cabinet_id !== $dentalAct->cabinet_id) {
            return Response::deny("Cet acte n'appartient pas à votre cabinet.");
        }

        if (! $user->isDentist()) {
            return Response::deny("Interdiction : Seul le chirurgien-dentiste est autorisé à modifier ou valider un acte clinique.");
        }

        return Response::allow();
    }

    /**
     * Détermine si l'utilisateur peut supprimer un acte dentaire.
     * STRICTEMENT RÉSERVÉ AU DENTISTE.
     */
    public function delete(User $user, DentalAct $dentalAct): Response
    {
        if ($user->cabinet_id !== $dentalAct->cabinet_id) {
            return Response::deny("Cet acte n'appartient pas à votre cabinet.");
        }

        if (! $user->isDentist()) {
            return Response::deny("Interdiction : Seul le chirurgien-dentiste est autorisé à supprimer un acte clinique.");
        }

        return Response::allow();
    }
}

