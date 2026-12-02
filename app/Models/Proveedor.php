<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $guarded = [];

    public function cuentas(): HasMany
    {
        return $this->hasMany(ProveedorCuenta::class);
    }

    public function egresos(): HasMany
    {
        return $this->hasMany(IngresoEgreso::class);
    }
}
