<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectorioDocente extends Model
{
    protected $table = 'directorio_docentes';

    protected $guarded = [];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
