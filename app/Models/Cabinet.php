<?php

namespace App\Models;

use App\Services\PlanLimits;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cabinet extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'city',
        'logo_path',
        'plan',
        'subscription_ends_at',
    ];

    protected $casts = [
        'subscription_ends_at' => 'datetime',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function clinicalActs(): HasMany
    {
        return $this->hasMany(ClinicalAct::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function chatConversations(): HasMany
    {
        return $this->hasMany(ChatConversation::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function isFree(): bool
    {
        return $this->plan === 'free';
    }

    public function isPro(): bool
    {
        return $this->plan === 'pro';
    }

    public function isClinic(): bool
    {
        return $this->plan === 'clinic';
    }

    /**
     * Nombre maximum de patients selon le plan (null = illimité).
     */
    public function maxPatients(): ?int
    {
        return PlanLimits::maxPatients($this->plan);
    }

    /**
     * Nombre maximum d'utilisateurs autorisés selon le plan (null = illimité).
     */
    public function maxUsers(): ?int
    {
        return PlanLimits::maxUsers($this->plan);
    }

    /**
     * Autorise ou bloque l'export PDF des feuilles de soins CNSS / CNOPS.
     */
    public function canExportMutualForms(): bool
    {
        return PlanLimits::canExportMutualForms($this->plan);
    }

    /**
     * Autorise ou bloque la consultation des statistiques financières globales.
     */
    public function canViewGlobalStats(): bool
    {
        return PlanLimits::canViewGlobalStats($this->plan);
    }

    /**
     * Autorise ou bloque la gestion des travaux de prothèse / laboratoire.
     */
    public function canManageLabOrders(): bool
    {
        return PlanLimits::canManageLabOrders($this->plan);
    }

    /**
     * Autorise ou bloque l'accès au Chatbot IA DentiCare Assistant.
     */
    public function canUseAiAssistant(): bool
    {
        return PlanLimits::canUseAiAssistant($this->plan);
    }

    /**
     * Nombre maximum de messages IA autorisés par mois (null = illimité).
     */
    public function maxMonthlyAiMessages(): ?int
    {
        return PlanLimits::maxMonthlyAiMessages($this->plan);
    }

    /**
     * Nombre de messages IA envoyés ce mois-ci par le cabinet.
     */
    public function monthlyAiMessagesCount(): int
    {
        return $this->chatMessages()
            ->where('role', 'user')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
    }

    /**
     * Vérifie si le cabinet a atteint son quota mensuel de messages IA.
     */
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

    /**
     * Nombre d'utilisateurs actifs dans le cabinet.
     */
    public function activeUsersCount(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    /**
     * Vérifie si le cabinet peut ajouter un nouveau membre d'équipe (assistante).
     */
    public function canAddTeamMember(): bool
    {
        // Sur le plan free : 1 seul utilisateur (le dentiste uniquement, 0 assistante)
        if ($this->isFree()) {
            return false;
        }

        $max = $this->maxUsers();
        if ($max === null) {
            return true;
        }

        return $this->activeUsersCount() < $max;
    }

    /**
     * Vérifie si le quota d'utilisateurs est atteint.
     */
    public function hasReachedUserLimit(): bool
    {
        return ! $this->canAddTeamMember();
    }

    /**
     * Vérifie si le cabinet a atteint sa limite de patients (50 sur le plan gratuit).
     */
    public function hasReachedPatientLimit(): bool
    {
        $max = $this->maxPatients();
        if ($max === null) {
            return false;
        }

        return $this->patients()->count() >= $max;
    }

    /**
     * Vérifie si le cabinet a atteint la limite du plan freemium (50 patients).
     * Alias pour compatibilité.
     */
    public function hasReachedFreemiumLimit(): bool
    {
        return $this->hasReachedPatientLimit();
    }
}

