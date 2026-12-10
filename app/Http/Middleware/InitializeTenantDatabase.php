<?php

namespace App\Http\Middleware;

use App\Services\TenantDatabaseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenantDatabase
{
    public function __construct(
        protected TenantDatabaseManager $tenantManager
    ) {}

    /**
     * Détecte le tenant_id de l'utilisateur connecté, bascule la connexion 'tenant'
     * sur la base dédiée du cabinet et purge/reconnecte proprement.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            $this->tenantManager->disconnectTenant();
            return $next($request);
        }

        $user->unsetRelation('tenant');
        $user->unsetRelation('cabinet');

        if (! $user->tenant_id || ! $user->tenant) {
            abort(403, "Aucun cabinet dentaire n'est associé à ce compte utilisateur.");
        }

        $tenant = $user->tenant;
        $this->tenantManager->switchToTenant($tenant);

        // Vérification défensive multi-tenant sur les paramètres liés
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if (is_object($parameter) && isset($parameter->cabinet_id) && $parameter->cabinet_id !== null) {
                if ((int) $parameter->cabinet_id !== (int) $user->tenant_id) {
                    abort(403, "Accès refusé : cette ressource n'appartient pas à votre cabinet.");
                }
            }
        }

        return $next($request);
    }
}
