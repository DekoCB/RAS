<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Memorando extends Model
{
    protected $table = 'memorandos';

    protected $guarded = [];

    public function destinatarios()
    {
        return $this->hasMany(MemorandoDestinatario::class);
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
