<?php

namespace App\Models;

use App\Models\Scopes\CabinetScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Medication extends Model
{
    use HasFactory;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'name',
        'dosage',
        'form',
        'default_posology',
        'duration',
        'instructions',
        'category',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_fail_closed', function (Builder $builder) {
            if (CabinetScope::currentCabinetId() === null) {
                $builder->whereRaw('1 = 0');
            }
        });
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }
}

