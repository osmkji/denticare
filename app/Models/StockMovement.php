<?php

namespace App\Models;

use App\Traits\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'stock_item_id',
        'user_id',
        'type',
        'quantity',
        'total_cost',
        'expense_id',
        'reason',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'total_cost' => 'decimal:2',
    ];

    public const TYPES = [
        'in' => ['label' => 'Entrée / Réappro', 'icon' => '📥'],
        'out' => ['label' => 'Sortie / Utilisation', 'icon' => '📤'],
        'expired' => ['label' => 'Perte / Périmé', 'icon' => '⚠️'],
    ];

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class, 'expense_id');
    }
}
