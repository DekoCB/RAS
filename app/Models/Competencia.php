<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Competencia de un curso (por nivel); agrupa las capacidades que se califican en el registro auxiliar. */
class Competencia extends Model
{
    protected $table = 'competencias';

    protected $guarded = [];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function capacidades(): HasMany
    {
        return $this->hasMany(Capacidad::class)->orderBy('orden');
    }
}
