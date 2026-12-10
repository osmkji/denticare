<?php

namespace App\Models;

use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $connection = 'central';

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'cabinet_id',
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'permissions',
        'phone',
        'locale',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'is_active' => true,
        'locale' => 'fr',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(function () {
            TenantDatabaseManager::ensureTestingCentralPdoSynced();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    /**
     * Tenant (cabinet dentaire) auquel l'utilisateur est rattaché.
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    /**
     * Alias rétro-compatible vers le cabinet du praticien.
     */
    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class, 'tenant_id');
    }

    /**
     * Compatibilité ascendante : lecture de cabinet_id mappée vers tenant_id.
     */
    public function getCabinetIdAttribute(): ?int
    {
        return $this->tenant_id !== null ? (int) $this->tenant_id : null;
    }

    /**
     * Compatibilité ascendante : écriture de cabinet_id redirigée vers tenant_id.
     */
    public function setCabinetIdAttribute(mixed $value): void
    {
        $this->attributes['tenant_id'] = $value;
    }

    /**
     * Rendez-vous assignés à ce praticien.
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'dentist_id');
    }

    /**
     * Actes cliniques réalisés par ce praticien.
     */
    public function clinicalActs(): HasMany
    {
        return $this->hasMany(ClinicalAct::class, 'dentist_id');
    }

    /**
     * Encaissements saisis par cet utilisateur.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by_id');
    }

    /**
     * Vérifie si l'utilisateur est dentiste / praticien.
     */
    public function isDentist(): bool
    {
        return $this->role === 'dentist';
    }

    /**
     * Vérifie si l'utilisateur est assistante dentaire.
     */
    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }

    /**
     * Permissions par défaut d'une assistante nouvellement créée.
     */
    public static function defaultAssistantPermissions(): array
    {
        return [
            'manage_appointments' => true,
            'manage_patients' => true,
            'manage_waiting_room' => true,
            'record_payments' => true,
            'view_daily_cash' => true,
            'view_global_revenue' => false,
            'view_clinical_notes' => false,
            'can_view_accounting' => false,
            'can_manage_stock' => false,
        ];
    }

    /**
     * Vérifie si l'utilisateur dispose d'une permission granulaire donnée.
     * Le chirurgien-dentiste titulaire dispose toujours de tous les droits.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->isDentist()) {
            return true;
        }

        if (! $this->is_active) {
            return false;
        }

        $permissions = $this->permissions ?? self::defaultAssistantPermissions();

        return (bool) ($permissions[$permission] ?? false);
    }

    public function canDeletePatient(): bool
    {
        return $this->isDentist();
    }

    public function canModifyValidatedAct(): bool
    {
        return $this->isDentist();
    }

    public function canViewGlobalRevenue(): bool
    {
        return $this->hasPermission('view_global_revenue');
    }

    public function canViewDailyCash(): bool
    {
        return $this->hasPermission('view_daily_cash');
    }

    public function canManageAppointments(): bool
    {
        return $this->hasPermission('manage_appointments');
    }

    public function canManagePatients(): bool
    {
        return $this->hasPermission('manage_patients');
    }

    public function canManageWaitingRoom(): bool
    {
        return $this->hasPermission('manage_waiting_room');
    }

    public function canRecordPayments(): bool
    {
        return $this->hasPermission('record_payments');
    }

    public function canViewClinicalNotes(): bool
    {
        return $this->hasPermission('view_clinical_notes');
    }

    public function canViewAllConversations(): bool
    {
        return $this->isDentist() || $this->hasPermission('view_all_conversations');
    }

    public function canViewAccounting(): bool
    {
        return $this->hasPermission('can_view_accounting');
    }

    public function canManageStock(): bool
    {
        return $this->hasPermission('can_manage_stock');
    }
}
