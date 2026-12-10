<?php

namespace App\Traits;

use App\Models\Cabinet;
use App\Models\Scopes\CabinetScope;
use App\Models\Tenant;
use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use LogicException;

trait BelongsToCabinet
{
    /**
     * Contexte tenant à restaurer après la création hors contexte authentifié.
     *
     * @var array<int, Tenant|false|null>
     */
    private static array $pendingTenantRestores = [];

    /**
     * Force tous les modèles métier à utiliser la connexion dédiée 'tenant'.
     */
    public function initializeBelongsToCabinet(): void
    {
        $this->setConnection('tenant');
    }

    /**
     * Boot the trait to attach fail-closed global scope and route inserts to the right tenant DB.
     */
    protected static function bootBelongsToCabinet(): void
    {
        static::addGlobalScope(new CabinetScope);

        static::creating(function ($model) {
            $activeTenantId = CabinetScope::currentCabinetId();

            if (empty($model->cabinet_id) && $activeTenantId !== null) {
                $model->cabinet_id = $activeTenantId;
            }

            if (empty($model->cabinet_id)) {
                throw new LogicException(sprintf(
                    'Fail-closed : Impossible de créer [%s] sans cabinet_id / tenant actif.',
                    get_class($model)
                ));
            }

            // En mode CLI / tests non authentifiés avec cabinet_id explicite :
            // basculer temporairement la connexion 'tenant' vers la base cible sans exposer le scope global.
            if (! Auth::check()) {
                $currentBound = app()->bound('current_tenant') ? app('current_tenant') : null;
                $boundId = $currentBound instanceof Tenant ? (int) $currentBound->id : null;

                if ($boundId !== (int) $model->cabinet_id) {
                    self::$pendingTenantRestores[spl_object_id($model)] = $currentBound instanceof Tenant ? $currentBound : false;
                    app(TenantDatabaseManager::class)->switchToTenant((int) $model->cabinet_id);
                }
            }
        });

        static::created(function ($model) {
            $objectId = spl_object_id($model);
            if (array_key_exists($objectId, self::$pendingTenantRestores)) {
                $previous = self::$pendingTenantRestores[$objectId];
                unset(self::$pendingTenantRestores[$objectId]);

                if ($previous instanceof Tenant) {
                    app(TenantDatabaseManager::class)->switchToTenant($previous);
                } elseif ($previous === false) {
                    // Garde la connexion PDO pour withoutGlobalScopes() tout en retirant le contexte actif fail-closed
                    app()->forgetInstance('current_tenant');
                    app()->forgetInstance('current_cabinet');
                }
            }
        });
    }

    /**
     * Relation vers le tenant central (base central).
     */
    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'cabinet_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'cabinet_id');
    }

    /**
     * Empêche Eloquent de confondre deux enregistrements portant le même ID
     * dans des bases tenants distinctes lors d'appels à Model::is() / Collection::contains().
     */
    public function is($model): bool
    {
        return parent::is($model)
            && (int) $this->getAttribute('cabinet_id') === (int) $model?->getAttribute('cabinet_id');
    }
}
