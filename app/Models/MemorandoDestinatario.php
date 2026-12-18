<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemorandoDestinatario extends Model
{
    protected $table = 'memorando_destinatarios';

    protected $guarded = [];

    public $timestamps = false;
}
