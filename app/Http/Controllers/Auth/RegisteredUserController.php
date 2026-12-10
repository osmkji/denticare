<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseManager;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     * Crée le tenant central, provisionne sa base dédiée + migrations métier + médicaments marocains.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, TenantDatabaseManager $tenantManager): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'nullable|in:dentist,assistant',
            'cabinet_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
        ]);

        $cabinetName = $request->filled('cabinet_name') ? $request->cabinet_name : 'Cabinet ' . $request->name;
        $locale = in_array($request->session()->get('locale'), ['fr', 'ar', 'en'], true)
            ? $request->session()->get('locale')
            : 'fr';

        // Création du tenant central : déclenche automatiquement la création de sa base isolée,
        // l'exécution des migrations métier et le seeding des médicaments marocains.
        $tenant = Tenant::create([
            'name' => $cabinetName,
            'city' => $request->city ?? 'Casablanca',
            'phone' => $request->phone,
            'plan' => 'free',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role ?? 'dentist',
            'phone' => $request->phone,
            'locale' => $locale,
            'password' => Hash::make($request->password),
        ]);

        $tenantManager->switchToTenant($tenant);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
