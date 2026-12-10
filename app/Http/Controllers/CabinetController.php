<?php

namespace App\Http\Controllers;

use App\Models\Cabinet;
use App\Models\Patient;
use App\Services\PlanLimits;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CabinetController extends Controller
{
    /**
     * Page de gestion du cabinet et de l'abonnement SaaS.
     */
    public function show(Request $request): Response
    {
        $cabinet = $request->user()->cabinet;
        $patientCount = Patient::where('cabinet_id', $cabinet->id)->count();
        $activeUsersCount = $cabinet->activeUsersCount();

        return Inertia::render('Cabinet/Settings', [
            'cabinet' => $cabinet,
            'patientCount' => $patientCount,
            'activeUsersCount' => $activeUsersCount,
            'plans' => PlanLimits::PLANS,
            'subscriptionEndsAtFormatted' => $cabinet->subscription_ends_at?->format('d/m/Y'),
            'isLocalEnv' => app()->environment('local'),
        ]);
    }

    /**
     * Mise à jour des informations du cabinet.
     */
    public function update(Request $request): RedirectResponse
    {
        $cabinet = $request->user()->cabinet;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
        ]);

        $cabinet->update($validated);

        return back()->with('success', 'Coordonnées du cabinet mises à jour.');
    }

    /**
     * Modification de l'abonnement du cabinet (Changement de Plan / Upgrade / Downgrade).
     * Accessible uniquement par le chirurgien-dentiste titulaire.
     */
    public function changeSubscription(Request $request, SubscriptionService $subscriptionService): RedirectResponse
    {
        $user = $request->user();

        // 1. Contrôle RBAC : Seul le praticien propriétaire peut modifier l'abonnement
        if (! $user->isDentist()) {
            abort(403, 'Interdiction : Seul le chirurgien-dentiste titulaire est habilité à modifier l\'abonnement du cabinet.');
        }

        $cabinet = $user->cabinet;

        $validated = $request->validate([
            'plan' => 'required|in:free,pro,clinic',
        ]);

        $result = $subscriptionService->requestPlanChange($cabinet, $validated['plan']);

        if ($result['status'] === 'unchanged') {
            return back()->with('info', $result['message']);
        }

        if ($result['status'] === 'pending') {
            return back()->with('info', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Alias de changeSubscription pour compatibilité ascendante.
     */
    public function updatePlan(Request $request, SubscriptionService $subscriptionService): RedirectResponse
    {
        return $this->changeSubscription($request, $subscriptionService);
    }

    /**
     * Outil de démonstration : Génère des patients factices pour atteindre immédiatement la limite de 50 patients.
     * Permet à l'utilisateur d'expérimenter instantanément le blocage Freemium et la modale d'upgrade.
     * Accessible UNIQUEMENT en environnement local (404 en production).
     */
    public function reachFreemiumLimit(Request $request): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);

        $cabinet = $request->user()->cabinet;
        $currentCount = Patient::where('cabinet_id', $cabinet->id)->count();
        $target = PlanLimits::FREE_PATIENTS_LIMIT;

        if ($currentCount < $target) {
            $needed = $target - $currentCount;
            for ($i = 1; $i <= $needed; $i++) {
                Patient::create([
                    'cabinet_id' => $cabinet->id,
                    'first_name' => "PatientDémo{$i}",
                    'last_name' => "TestFreemium",
                    'email' => "patient.demo{$i}@denticare.local",
                    'phone' => "06 00 00 " . sprintf('%02d', $i) . " 00",
                    'notes' => 'Patient généré automatiquement pour tester le seuil des 50 patients freemium.',
                ]);
            }
        }

        // S'assure que le cabinet est sur le plan free pour tester
        $cabinet->update(['plan' => 'free', 'subscription_ends_at' => null]);

        return back()->with('success', "50 patients atteints ! Le cabinet est sur le forfait Gratuit (0 DH / mois). Tentez maintenant d'ajouter un patient pour tester la modale d'upgrade vers DentiCare Pro.");
    }
}
