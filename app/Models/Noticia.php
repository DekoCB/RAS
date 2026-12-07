<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Noticia extends Model
{
    protected $table = 'noticias';

    protected $guarded = [];

    protected $casts = [
        'fecha' => 'date',
        'destacada' => 'boolean',
        'activo' => 'boolean',
    ];

    public const CATEGORIAS = ['Admisión', 'Convocatoria', 'Logros', 'Eventos', 'Programas', 'Aviso'];

    public function scopePublicadas($query)
    {
        return $query->where('activo', true)->orderByDesc('destacada')->orderBy('orden')->orderByDesc('fecha');
    }

    /** Ruta publica de la imagen (archivos de public/ o subidos a storage). */
    public function getImagenUrlAttribute(): ?string
    {
        if (!$this->imagen) {
            return null;
        }

        return str_starts_with($this->imagen, 'images/') ? url($this->imagen) : url('storage/' . ltrim($this->imagen, '/'));
    }
}
