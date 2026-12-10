<?php

namespace App\Models;

use Database\Factories\CabinetFactory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Alias rétro-compatible du modèle Tenant (représentant un cabinet dentaire).
 */
class Cabinet extends Tenant
{
    protected $table = 'tenants';

    protected static function newFactory(): Factory
    {
        return CabinetFactory::new();
    }
}
