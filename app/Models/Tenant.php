<?php

namespace App\Models;

use App\Services\PlanLimits;
use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $connection = 'central';

    protected $table = 'tenants';

    /**
     * Permet de désactiver temporairement l'auto-provisionnement lors d'imports manuels.
     */
    public static bool $autoProvision = true;

    /**
     * Profondeur d'exécution imbriquée de Tenant::runAs() pour prioriser le contexte explicite sur Auth.
     */
    public static int $runAsDepth = 0;

    protected $fillable = [
        'name',
        'slug',
        'database_name',
        'name_ar',
        'address',
        'address_ar',
        'phone',
        'city',
        'city_ar',
        'logo_path',
        'brand_color',
        'secondary_color',
        'stamp_signature_path',
        'inpe_number',
        'ice_number',
        'website',
        'email',
        'specialty',
        'specialty_ar',
        'document_footer',
        'template_style',
        'plan',
        'pending_plan',
        'pending_plan_requested_at',
        'subscription_ends_at',
    ];

    protected $attributes = [
        'brand_color' => '#0f4c5c',
        'secondary_color' => '#2a9d8f',
        'template_style' => 'modern',
        'plan' => 'free',
    ];

    protected $casts = [
        'subscription_ends_at' => 'datetime',
        'pending_plan_requested_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $tenant) {
            TenantDatabaseManager::ensureTestingCentralPdoSynced();

            if (empty($tenant->slug)) {
                $baseSlug = Str::slug($tenant->name ?: 'cabinet') ?: 'cabinet';
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . (++$counter);
                }
                $tenant->slug = $slug;
            }
        });

        static::created(function (self $tenant) {
            if (! static::$autoProvision) {
                return;
            }

            app(TenantDatabaseManager::class)->provisionTenant($tenant, seedMedications: true);
        });
    }

    /**
     * Exécute un callback dans le contexte isolé (base dédiée) d'un cabinet donné.
     */
    public static function runAs(self|int $cabinet, callable $callback): mixed
    {
        $manager = app(TenantDatabaseManager::class);
        $previousTenant = app()->bound('current_tenant') ? app('current_tenant') : null;

        TenantDatabaseManager::ensureTestingCentralPdoSynced();
        $tenantModel = $cabinet instanceof self ? $cabinet : static::findOrFail($cabinet);
        $manager->switchToTenant($tenantModel);
        static::$runAsDepth++;

        try {
            return $callback();
        } finally {
            static::$runAsDepth = max(0, static::$runAsDepth - 1);

            if ($previousTenant instanceof self) {
                $manager->switchToTenant($previousTenant);
            } else {
                $manager->disconnectTenant();
            }
        }
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'cabinet_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'cabinet_id');
    }

    public function clinicalActs(): HasMany
    {
        return $this->hasMany(ClinicalAct::class, 'cabinet_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cabinet_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'cabinet_id');
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class, 'cabinet_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'cabinet_id');
    }

    public function chatConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class, 'cabinet_id');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'cabinet_id');
    }

    /**
     * Retourne le plan effectif du cabinet en appliquant réellement subscription_ends_at
     * avec une période de grâce de 3 jours pour les plans payants.
     */
    public function effectivePlan(): string
    {
        if ($this->plan === 'free') {
            return 'free';
        }

        if ($this->subscription_ends_at && now()->gt($this->subscription_ends_at->copy()->addDays(3))) {
            return 'free';
        }

        return $this->plan;
    }

    public function isFree(): bool
    {
        return $this->effectivePlan() === 'free';
    }

    public function isPro(): bool
    {
        return $this->effectivePlan() === 'pro';
    }

    public function isClinic(): bool
    {
        return $this->effectivePlan() === 'clinic';
    }

    public function maxPatients(): ?int
    {
        return PlanLimits::maxPatients($this->effectivePlan());
    }

    public function maxUsers(): ?int
    {
        return PlanLimits::maxUsers($this->effectivePlan());
    }

    public function canExportMutualForms(): bool
    {
        return PlanLimits::canExportMutualForms($this->effectivePlan());
    }

    public function canViewGlobalStats(): bool
    {
        return PlanLimits::canViewGlobalStats($this->effectivePlan());
    }

    public function canViewAccounting(): bool
    {
        return PlanLimits::canViewAccounting($this->effectivePlan());
    }

    public function canManageStock(): bool
    {
        return PlanLimits::canManageStock($this->effectivePlan());
    }

    public function canManageLabOrders(): bool
    {
        return PlanLimits::canManageLabOrders($this->effectivePlan());
    }

    public function canUseAiAssistant(): bool
    {
        return PlanLimits::canUseAiAssistant($this->effectivePlan());
    }

    public function maxMonthlyAiMessages(): ?int
    {
        return PlanLimits::maxMonthlyAiMessages($this->effectivePlan());
    }

    /**
     * Nombre de messages IA envoyés ce mois-ci dans la base dédiée du cabinet.
     */
    public function monthlyAiMessagesCount(): int
    {
        return static::runAs($this, function () {
            return ChatMessage::withoutGlobalScopes()
                ->where('role', 'user')
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)
                ->count();
        });
    }

    public function hasReachedAiQuota(): bool
    {
        if (! $this->canUseAiAssistant()) {
            return true;
        }

        $max = $this->maxMonthlyAiMessages();
        if ($max === null) {
            return false;
        }

        return $this->monthlyAiMessagesCount() >= $max;
    }

    public function activeUsersCount(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    public function canAddTeamMember(): bool
    {
        if ($this->isFree()) {
            return false;
        }

        $max = $this->maxUsers();
        if ($max === null) {
            return true;
        }

        return $this->activeUsersCount() < $max;
    }

    public function hasReachedUserLimit(): bool
    {
        return ! $this->canAddTeamMember();
    }

    /**
     * Vérifie si le cabinet a atteint sa limite de patients dans sa base dédiée.
     */
    public function hasReachedPatientLimit(): bool
    {
        $max = $this->maxPatients();
        if ($max === null) {
            return false;
        }

        return static::runAs($this, function () use ($max) {
            return Patient::withoutGlobalScopes()->count() >= $max;
        });
    }

    public function hasReachedFreemiumLimit(): bool
    {
        return $this->hasReachedPatientLimit();
    }
}
