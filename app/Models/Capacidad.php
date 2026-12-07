<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Capacidad extends Model
{
    protected $table = 'capacidades';

    protected $guarded = [];

    public function competencia(): BelongsTo
    {
        return $this->belongsTo(Competencia::class);
    }
}
