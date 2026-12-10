<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class TeamMemberController extends Controller
{
    /**
     * Vérifie que l'utilisateur connecté est bien le dentiste titulaire.
     */
    protected function authorizeDentist(Request $request): void
    {
        abort_if(! $request->user() || ! $request->user()->isDentist(), 403, 'Accès réservé au praticien titulaire du cabinet dentaire.');
    }

    /**
     * Liste les membres du cabinet et le statut du quota selon le plan.
     */
    public function index(Request $request): Response
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        $members = User::where('tenant_id', $cabinet->id)
            ->orderByRaw("CASE WHEN role = 'dentist' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'phone' => $u->phone,
                    'role' => $u->role,
                    'is_active' => (bool) $u->is_active,
                    'is_dentist' => $u->isDentist(),
                    'is_assistant' => $u->isAssistant(),
                    'permissions' => $u->permissions ?? User::defaultAssistantPermissions(),
                    'created_at' => $u->created_at?->format('d/m/Y'),
                ];
            });

        $activeCount = $cabinet->activeUsersCount();
        $maxUsers = $cabinet->maxUsers();
        $canAdd = $cabinet->canAddTeamMember();

        return Inertia::render('Settings/Team', [
            'members' => $members,
            'quota' => [
                'plan' => $cabinet->plan,
                'is_free' => $cabinet->isFree(),
                'is_pro' => $cabinet->isPro(),
                'is_clinic' => $cabinet->isClinic(),
                'active_users_count' => $activeCount,
                'total_users_count' => $members->count(),
                'max_users' => $maxUsers,
                'can_add_member' => $canAdd,
                'default_permissions' => User::defaultAssistantPermissions(),
            ],
        ]);
    }

    /**
     * Crée un compte assistante rattaché automatiquement au cabinet_id du dentiste.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        // Règle 1 : Plan Free -> 1 seul utilisateur (le dentiste uniquement, 0 assistante)
        if ($cabinet->isFree()) {
            return back()->with([
                'error' => 'Le forfait DentiCare Gratuit est limité à 1 utilisateur (le praticien). Passez au forfait Pro pour collaborer avec une assistante.',
                'upgrade_required' => [
                    'title' => 'Passez au Forfait Pro pour débloquer votre assistante',
                    'message' => 'Le forfait DentiCare Gratuit ne permet pas d\'ajouter d\'assistante. La formule Pro inclut 2 comptes (1 dentiste + 1 assistante).',
                    'target_plan' => 'pro',
                ],
            ]);
        }

        // Règle 2 : Plan Pro -> 2 utilisateurs actifs maximum
        if (! $cabinet->canAddTeamMember()) {
            return back()->with([
                'error' => 'La limite de 2 utilisateurs actifs de votre forfait Pro est atteinte. Passez à la formule Clinic pour des comptes illimités.',
                'upgrade_required' => [
                    'title' => 'Passez au Forfait Clinic pour une équipe illimitée',
                    'message' => 'Vous avez atteint la limite de 2 utilisateurs du forfait Pro. La formule Clinic vous permet d\'ajouter autant de dentistes et d\'assistantes que nécessaire.',
                    'target_plan' => 'clinic',
                ],
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:50'],
            'permissions' => ['nullable', 'array'],
        ]);

        $defaultPerms = User::defaultAssistantPermissions();
        $permissions = array_merge($defaultPerms, $validated['permissions'] ?? []);

        // Strictement forcer le rôle 'assistant'
        User::create([
            'cabinet_id' => $cabinet->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'assistant',
            'is_active' => true,
            'permissions' => $permissions,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('team.index')->with('success', 'Compte assistante créé avec succès.');
    }

    /**
     * Met à jour les permissions granulaires ou le statut is_active de l'assistante.
     */
    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        // Sécurité multi-tenant : vérifier que l'utilisateur appartient au même cabinet
        abort_if((int) $user->tenant_id !== (int) $cabinet->id, 403, 'Action non autorisée sur cet utilisateur.');

        // Seuls les comptes assistants peuvent avoir leurs permissions ou statut modifiés ici
        abort_if($user->isDentist(), 403, 'Le compte du dentiste titulaire ne peut pas être modifié depuis cette interface.');

        $validated = $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
        ]);

        // Si on réactive un compte suspendu, vérifier le quota d'utilisateurs actifs du plan
        if (isset($validated['is_active']) && $validated['is_active'] && ! $user->is_active) {
            $maxUsers = $cabinet->maxUsers();
            if ($maxUsers !== null && $cabinet->activeUsersCount() >= $maxUsers) {
                return back()->with('error', "Impossible d'activer ce compte : le quota maximal de {$maxUsers} utilisateurs actifs pour votre plan est déjà atteint.");
            }
        }

        if (isset($validated['is_active'])) {
            $user->is_active = (bool) $validated['is_active'];
        }

        if (isset($validated['permissions'])) {
            $defaultPerms = User::defaultAssistantPermissions();
            $user->permissions = array_merge($defaultPerms, $validated['permissions']);
        }

        $user->save();

        return redirect()->route('team.index')->with('success', 'Les accès et permissions du compte ont été mis à jour.');
    }

    /**
     * Supprime le compte d'une assistante.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeDentist($request);

        $cabinet = $request->user()->cabinet;

        // Sécurité multi-tenant : vérifier l'appartenance au cabinet
        abort_if((int) $user->tenant_id !== (int) $cabinet->id, 403, 'Action non autorisée sur cet utilisateur.');

        // Interdiction de supprimer le dentiste titulaire
        abort_if($user->isDentist(), 403, 'Le praticien titulaire ne peut pas être supprimé.');

        $name = $user->name;
        $user->delete();

        return redirect()->route('team.index')->with('success', "Le compte de {$name} a été supprimé.");
    }
}
