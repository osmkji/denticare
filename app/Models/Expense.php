<?php

namespace App\Models;

use App\Traits\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'title',
        'category',
        'amount',
        'expense_date',
        'payment_method',
        'supplier_name',
        'reference',
        'receipt_path',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date:Y-m-d',
    ];

    protected $appends = [
        'receipt_url',
        'receipt_is_pdf',
        'is_stock_expense',
    ];

    public const CATEGORIES = [
        'loyer' => [
            'label' => 'Loyer Cabinet',
            'icon' => '🏢',
            'color' => '#0f4c5c',
        ],
        'prothesiste' => [
            'label' => 'Labo Prothésiste',
            'icon' => '🦷',
            'color' => '#2a9d8f',
        ],
        'fournitures' => [
            'label' => 'Fournitures & Consommables',
            'icon' => '🧴',
            'color' => '#3b82f6',
        ],
        'salaires' => [
            'label' => 'Salaires & Équipe',
            'icon' => '👥',
            'color' => '#8b5cf6',
        ],
        'charges_fixes' => [
            'label' => 'Charges Fixes (Eau, Élec, Tel)',
            'icon' => '⚡',
            'color' => '#f59e0b',
        ],
        'materiel' => [
            'label' => 'Matériel & Équipement',
            'icon' => '⚙️',
            'color' => '#06b6d4',
        ],
        'impots' => [
            'label' => 'Impôts & Taxes (CNSS, TP)',
            'icon' => '🏛️',
            'color' => '#ef4444',
        ],
        'autre' => [
            'label' => 'Autres Dépenses',
            'icon' => '🧾',
            'color' => '#64748b',
        ],
    ];

    public const PAYMENT_METHODS = [
        'especes' => [
            'label' => 'Espèces (Caisse)',
            'icon' => '💵',
            'unified' => 'cash',
        ],
        'carte' => [
            'label' => 'Carte Bancaire / TPE',
            'icon' => '💳',
            'unified' => 'card',
        ],
        'cheque' => [
            'label' => 'Chèque',
            'icon' => '🏦',
            'unified' => 'check',
        ],
        'virement' => [
            'label' => 'Virement Bancaire',
            'icon' => '🌐',
            'unified' => 'transfer',
        ],
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'expense_id');
    }

    public function getIsStockExpenseAttribute(): bool
    {
        if ($this->relationLoaded('stockMovements')) {
            return $this->stockMovements->isNotEmpty();
        }

        if (isset($this->attributes['stock_movements_count'])) {
            return (int) $this->attributes['stock_movements_count'] > 0;
        }

        return str_starts_with((string) $this->title, 'Achat Stock :');
    }

    public function getReceiptUrlAttribute(): ?string
    {
        if (empty($this->receipt_path)) {
            return null;
        }

        return route('accounting.expenses.receipt', $this->id);
    }

    public function getReceiptIsPdfAttribute(): bool
    {
        if (empty($this->receipt_path)) {
            return false;
        }

        return str_ends_with(strtolower($this->receipt_path), '.pdf');
    }
}
