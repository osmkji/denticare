<?php

namespace App\Models;

use App\Traits\BelongsToCabinet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'first_name',
        'last_name',
        'birth_date',
        'phone',
        'cin',
        'address',
        'insurance_type',
        'insurance_number',
        'allergies',
        'medical_history',
        'email',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    protected $appends = [
        'full_name',
        'age',
        'unpaid_balance',
        'has_medical_alerts',
        'teeth_status_map',
        'dental_total_planned',
        'dental_total_completed',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderBy('scheduled_at', 'desc');
    }

    public function clinicalActs(): HasMany
    {
        return $this->hasMany(ClinicalAct::class)->orderBy('performed_at', 'desc');
    }

    public function dentalActs(): HasMany
    {
        return $this->hasMany(DentalAct::class)->orderBy('created_at', 'desc');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class)->orderBy('created_at', 'desc');
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class)->orderBy('prescribed_at', 'desc');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_at', 'desc');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? Carbon::parse($this->birth_date)->age : null;
    }

    /**
     * Calcule le total des soins réalisés (somme des dental_acts completed + clinical_acts).
     */
    public function getTotalBilledAttribute(): float
    {
        $clinical = (float) ($this->relationLoaded('clinicalActs')
            ? $this->clinicalActs->sum('amount')
            : $this->clinicalActs()->sum('amount'));

        $dental = (float) ($this->relationLoaded('dentalActs')
            ? $this->dentalActs->where('status', 'completed')->sum('price')
            : $this->dentalActs()->where('status', 'completed')->sum('price'));

        return round($clinical + $dental, 2);
    }

    /**
     * Total des soins réalisés (spécifiquement dental_acts completed).
     */
    public function getTotalSoinsRealisesAttribute(): float
    {
        return $this->total_billed;
    }

    /**
     * Calcule le total des règlements perçus.
     */
    public function getTotalPaidAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /**
     * Reliquat impayé = Total facturé - Total réglé (en DH).
     */
    public function getUnpaidBalanceAttribute(): float
    {
        $balance = $this->total_billed - $this->total_paid;
        return max(0, round($balance, 2));
    }

    /**
     * Indique si le patient a des alertes médicales (allergies ou antécédents).
     */
    public function getHasMedicalAlertsAttribute(): bool
    {
        return ! empty(trim($this->allergies ?? '')) || ! empty(trim($this->medical_history ?? ''));
    }

    /**
     * Carte des statuts actuels des dents du patient pour l'odontogramme.
     */
    public function getTeethStatusMapAttribute(): array
    {
        $map = [];
        $user = auth()->user();
        $canViewNotes = $user ? ($user->canViewClinicalNotes() && \Illuminate\Support\Facades\Gate::allows('viewAny', DentalAct::class)) : true;

        $acts = $this->relationLoaded('dentalActs') && $this->dentalActs->isNotEmpty()
            ? $this->dentalActs
            : ($canViewNotes ? $this->dentalActs()->get() : collect([]));

        foreach ($acts as $act) {
            if ($act->tooth_number && !isset($map[$act->tooth_number])) {
                $item = [
                    'id' => $act->id,
                    'act_type' => $act->act_type,
                    'status' => $act->status,
                    'description' => $act->description,
                    'price' => (float) $act->price,
                    'performed_at' => $act->performed_at?->format('Y-m-d'),
                ];

                if ($canViewNotes) {
                    $item['clinical_notes'] = $act->clinical_notes;
                }

                $map[$act->tooth_number] = $item;
            }
        }

        return $map;
    }

    /**
     * Sérialisation sécurisée : masque les données cliniques sensibles si non autorisé.
     */
    public function toArray(): array
    {
        $array = parent::toArray();
        $user = auth()->user();

        if ($user && (! $user->canViewClinicalNotes() || \Illuminate\Support\Facades\Gate::denies('viewAny', DentalAct::class))) {
            unset($array['medical_history']);
            unset($array['dental_acts']);
            unset($array['prescriptions']);

            if (isset($array['teeth_status_map']) && is_array($array['teeth_status_map'])) {
                foreach ($array['teeth_status_map'] as $tooth => $info) {
                    unset($array['teeth_status_map'][$tooth]['clinical_notes']);
                }
            }
        }

        return $array;
    }

    /**
     * Total du devis en cours (actes planifiés "À faire").
     */
    public function getDentalTotalPlannedAttribute(): float
    {
        if ($this->relationLoaded('dentalActs')) {
            return (float) $this->dentalActs->where('status', 'planned')->sum('price');
        }

        return (float) $this->dentalActs()->where('status', 'planned')->sum('price');
    }

    /**
     * Total des actes dentaires réalisés.
     */
    public function getDentalTotalCompletedAttribute(): float
    {
        if ($this->relationLoaded('dentalActs')) {
            return (float) $this->dentalActs->where('status', 'completed')->sum('price');
        }

        return (float) $this->dentalActs()->where('status', 'completed')->sum('price');
    }

    /**
     * Scope de recherche instantanée par nom, prénom, téléphone et CIN.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
              ->orWhere('last_name', 'like', "%{$term}%")
              ->orWhere('phone', 'like', "%{$term}%")
              ->orWhere('cin', 'like', "%{$term}%");
        });
    }

    /**
     * Scope pour filtrer les patients ayant un reliquat impayé (total actes > total paiements).
     */
    public function scopeWithUnpaidBalance(Builder $query): Builder
    {
        return $query->whereRaw("(
            COALESCE((SELECT SUM(amount) FROM clinical_acts WHERE clinical_acts.patient_id = patients.id), 0) +
            COALESCE((SELECT SUM(price) FROM dental_acts WHERE dental_acts.patient_id = patients.id AND dental_acts.status = 'completed'), 0) -
            COALESCE((SELECT SUM(amount) FROM payments WHERE payments.patient_id = patients.id), 0)
        ) > 0.01");
    }
}
