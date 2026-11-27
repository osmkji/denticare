<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cabinet_id',
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'permissions',
        'phone',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array
     */
    protected $attributes = [
        'is_active' => true,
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
     * Cabinet auquel l'utilisateur est rattaché.
     */
    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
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
     * Droits par défaut attribués à une assistante dentaire.
     *
     * @return array<string, bool>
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
        ];
    }

    /**
     * Vérifie si l'utilisateur possède une permission granulaire.
     */
    public function hasPermission(string $permission): bool
    {
        // Le praticien / dentiste titulaire a tous les droits
        if ($this->isDentist()) {
            return true;
        }

        if (! $this->is_active) {
            return false;
        }

        $perms = $this->permissions ?? self::defaultAssistantPermissions();

        return (bool) ($perms[$permission] ?? false);
    }

    /**
     * RBAC : Seul le dentiste peut supprimer un patient.
     */
    public function canDeletePatient(): bool
    {
        return $this->isDentist();
    }

    /**
     * RBAC : Seul le dentiste peut modifier un acte clinique déjà validé.
     */
    public function canModifyValidatedAct(): bool
    {
        return $this->isDentist();
    }

    /**
     * RBAC : Seul le dentiste ou une assistante avec permission dédiée peut voir le CA global.
     */
    public function canViewGlobalRevenue(): bool
    {
        return $this->hasPermission('view_global_revenue');
    }

    /**
     * RBAC : Consultation du journal de caisse du jour.
     */
    public function canViewDailyCash(): bool
    {
        return $this->hasPermission('view_daily_cash');
    }

    /**
     * RBAC : Prise et modification de rendez-vous.
     */
    public function canManageAppointments(): bool
    {
        return $this->hasPermission('manage_appointments');
    }

    /**
     * RBAC : Gestion administrative des patients.
     */
    public function canManagePatients(): bool
    {
        return $this->hasPermission('manage_patients');
    }

    /**
     * RBAC : Gestion du flux de la salle d'attente.
     */
    public function canManageWaitingRoom(): bool
    {
        return $this->hasPermission('manage_waiting_room');
    }

    /**
     * RBAC : Enregistrement des règlements et encaissements.
     */
    public function canRecordPayments(): bool
    {
        return $this->hasPermission('record_payments');
    }

    /**
     * RBAC : Consultation en lecture seule de l'odontogramme / notes cliniques.
     */
    public function canViewClinicalNotes(): bool
    {
        return $this->hasPermission('view_clinical_notes');
    }
}
