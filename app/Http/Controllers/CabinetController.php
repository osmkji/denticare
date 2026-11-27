<?php

namespace App\Http\Controllers;

use App\Models\Cabinet;
use App\Models\Patient;
use App\Services\PlanLimits;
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
    public function changeSubscription(Request $request): RedirectResponse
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

        $targetPlan = $validated['plan'];
        $currentPlan = $cabinet->plan;

        // Si le cabinet est déjà sur cette formule
        if ($targetPlan === $currentPlan) {
            $planName = PlanLimits::PLANS[$targetPlan]['name'] ?? $targetPlan;
            return back()->with('info', "Votre cabinet est déjà sur la formule {$planName}.");
        }

        $patientCount = Patient::where('cabinet_id', $cabinet->id)->count();
        $activeUsersCount = $cabinet->activeUsersCount();

        // 2. Sécurité Downgrade vers "free" (Gratuit)
        if ($targetPlan === 'free' && ($currentPlan === 'pro' || $currentPlan === 'clinic')) {
            if ($patientCount > PlanLimits::FREE_PATIENTS_LIMIT) {
                return back()->withErrors([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Gratuit : votre cabinet compte actuellement {$patientCount} dossiers patients (la limite du plan Gratuit est de 50 patients maximum).",
                ])->with('error', "Impossible de rétrograder vers le forfait Gratuit : votre cabinet compte {$patientCount} dossiers patients (la limite est de 50).");
            }

            if ($activeUsersCount > 1) {
                return back()->withErrors([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Gratuit : votre cabinet compte actuellement {$activeUsersCount} utilisateurs actifs (la limite du plan Gratuit est de 1 praticien uniquement). Veuillez désactiver les comptes assistantes avant de rétrograder.",
                ])->with('error', "Impossible de rétrograder vers le forfait Gratuit : {$activeUsersCount} utilisateurs actifs présents (limite: 1).");
            }
        }

        // 3. Sécurité Downgrade de "clinic" vers "pro"
        if ($targetPlan === 'pro' && $currentPlan === 'clinic') {
            if ($activeUsersCount > 2) {
                return back()->withErrors([
                    'plan' => "Impossible de rétrograder vers le forfait DentiCare Pro : votre cabinet compte actuellement {$activeUsersCount} utilisateurs actifs (la limite du plan Pro est de 2 utilisateurs maximum : 1 praticien + 1 assistante). Veuillez désactiver des comptes avant de rétrograder.",
                ])->with('error', "Impossible de rétrograder vers le forfait Pro : {$activeUsersCount} utilisateurs actifs présents (limite: 2).");
            }
        }

        // 4. Application du changement de formule
        $cabinet->plan = $targetPlan;
        // Si plan payant (pro ou clinic), abonnement mensuel renouvelable
        $cabinet->subscription_ends_at = ($targetPlan === 'free') ? null : now()->addMonth();
        $cabinet->save();

        // Messages de confirmation adaptés au marché marocain
        $messages = [
            'free' => "Votre cabinet a été basculé sur la formule DentiCare Gratuit (0 DH / mois).",
            'pro' => "Félicitations ! Votre cabinet est désormais abonné à DentiCare Pro (199 DH / mois). Vous bénéficiez désormais de dossiers patients illimités, du suivi des reliquats et des feuilles de soins CNSS / CNOPS.",
            'clinic' => "Félicitations ! Votre cabinet est désormais abonné à DentiCare Clinic (499 DH / mois). Vous bénéficiez d'un nombre illimité de praticiens, de l'agenda multi-fauteuils, de la gestion prothésiste et du support prioritaire WhatsApp 7j/7.",
        ];

        return back()->with('success', $messages[$targetPlan]);
    }

    /**
     * Alias de changeSubscription pour compatibilité ascendante.
     */
    public function updatePlan(Request $request): RedirectResponse
    {
        return $this->changeSubscription($request);
    }

    /**
     * Outil de démonstration : Génère des patients factices pour atteindre immédiatement la limite de 50 patients.
     * Permet à l'utilisateur d'expérimenter instantanément le blocage Freemium et la modale d'upgrade.
     */
    public function reachFreemiumLimit(Request $request): RedirectResponse
    {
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
