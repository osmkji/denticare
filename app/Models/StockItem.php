<?php

namespace App\Models;

use App\Traits\BelongsToCabinet;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockItem extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'name',
        'sku',
        'category',
        'quantity',
        'min_threshold',
        'unit',
        'unit_price',
        'expiry_date',
        'supplier_name',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'min_threshold' => 'integer',
        'unit_price' => 'decimal:2',
        'expiry_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'is_low_stock',
        'is_expired',
        'is_expiring_soon',
        'total_value',
    ];

    public const CATEGORIES = [
        'anesthesie' => [
            'label' => 'Anesthésie',
            'icon' => '💉',
            'color' => '#0f4c5c',
        ],
        'hygiene_sterilisation' => [
            'label' => 'Hygiène & Stérilisation',
            'icon' => '🧼',
            'color' => '#2a9d8f',
        ],
        'restaurateur_composite' => [
            'label' => 'Restauration & Composites',
            'icon' => '🦷',
            'color' => '#3b82f6',
        ],
        'endodontie' => [
            'label' => 'Endodontie',
            'icon' => '🔬',
            'color' => '#8b5cf6',
        ],
        'chirurgie_implant' => [
            'label' => 'Chirurgie & Implantologie',
            'icon' => '🩺',
            'color' => '#ef4444',
        ],
        'orthodontie' => [
            'label' => 'Orthodontie',
            'icon' => '😁',
            'color' => '#f59e0b',
        ],
        'autre' => [
            'label' => 'Autres Consommables',
            'icon' => '📦',
            'color' => '#64748b',
        ],
    ];

    public const UNITS = [
        'boite' => ['label' => 'Boîte'],
        'flacon' => ['label' => 'Flacon'],
        'seringue' => ['label' => 'Seringue'],
        'paquet' => ['label' => 'Paquet'],
        'unite' => ['label' => 'Unité'],
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function getIsLowStockAttribute(): bool
    {
        return (int) $this->quantity <= (int) $this->min_threshold;
    }

    public function getIsExpiredAttribute(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        return Carbon::parse($this->expiry_date)->lt(Carbon::today());
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (! $this->expiry_date) {
            return false;
        }

        $expiry = Carbon::parse($this->expiry_date);
        $today = Carbon::today();

        return $expiry->gte($today) && $expiry->lte($today->copy()->addDays(30));
    }

    public function getTotalValueAttribute(): float
    {
        return round((int) $this->quantity * (float) ($this->unit_price ?? 0), 2);
    }
}
