<?php

namespace App\Models\Scopes;

use App\Models\Tenant;
use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class CabinetScope implements Scope
{
    /**
     * Récupère l'identifiant du tenant actif (via current_tenant, Auth ou current_cabinet).
     * Bascule automatiquement la connexion 'tenant' si un utilisateur authentifié est détecté.
     */
    public static function currentCabinetId(): ?int
    {
        if (Tenant::$runAsDepth > 0 && app()->bound('current_tenant')) {
            $tenant = app('current_tenant');
            if ($tenant instanceof Tenant) {
                return (int) $tenant->id;
            }
            if (is_numeric($tenant)) {
                return (int) $tenant;
            }
        }

        if (Auth::check() && Auth::user()?->tenant_id) {
            $tenantId = (int) Auth::user()->tenant_id;
            $activeTenant = app()->bound('current_tenant') ? app('current_tenant') : null;

            if (! $activeTenant instanceof Tenant || (int) $activeTenant->id !== $tenantId) {
                TenantDatabaseManager::ensureTestingCentralPdoSynced();
                app(TenantDatabaseManager::class)->switchToTenant($tenantId);
            }

            return $tenantId;
        }

        if (app()->bound('current_tenant')) {
            $tenant = app('current_tenant');
            if ($tenant instanceof Tenant) {
                return (int) $tenant->id;
            }
            if (is_numeric($tenant)) {
                return (int) $tenant;
            }
        }

        if (app()->bound('current_cabinet')) {
            $cabinet = app('current_cabinet');
            if ($cabinet instanceof Tenant) {
                return (int) $cabinet->id;
            }
            if (is_numeric($cabinet)) {
                return (int) $cabinet;
            }
        }

        return null;
    }

    /**
     * En architecture Multi-Database + Fail-closed :
     * si aucun tenant n'est déterminable, aucune ligne n'est retournée (1 = 0).
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = self::currentCabinetId();

        if ($tenantId === null) {
            $builder->whereRaw('1 = 0');
        }
    }
}
