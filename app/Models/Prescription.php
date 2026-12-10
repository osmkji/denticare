<?php

namespace App\Models;

use App\Traits\BelongsToCabinet;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    use HasFactory, BelongsToCabinet;

    protected $connection = 'tenant';

    protected $fillable = [
        'cabinet_id',
        'patient_id',
        'dentist_id',
        'prescribed_at',
        'items',
        'notes',
    ];

    protected $casts = [
        'prescribed_at' => 'date',
        'items' => 'array',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }
}

