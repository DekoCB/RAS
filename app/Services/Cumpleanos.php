<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Cumpleanos del personal: ficha de docentes/personal y lo que cada usuario llena en su perfil. */
class Cumpleanos
{
    public static function todos(): Collection
    {
        $fichas = DB::table('docentes')->whereNotNull('fecha_nacimiento')->where('estado', 'activo')
            ->get(['user_id', 'nombres', 'apellidos', 'fecha_nacimiento', 'especialidad'])
            ->map(fn ($d) => (object) [
                'user_id' => $d->user_id, 'nombre' => trim($d->apellidos . ', ' . $d->nombres, ', '),
                'fecha_nacimiento' => $d->fecha_nacimiento, 'cargo' => $d->especialidad ?: 'Docente',
            ]);

        $conFicha = DB::table('docentes')->whereNotNull('user_id')->whereNotNull('fecha_nacimiento')->pluck('user_id');
        $usuarios = DB::table('users')->whereNotNull('fecha_nacimiento')->whereNotIn('id', $conFicha)
            ->get(['id', 'name', 'fecha_nacimiento'])
            ->map(fn ($u) => (object) ['user_id' => $u->id, 'nombre' => $u->name, 'fecha_nacimiento' => $u->fecha_nacimiento, 'cargo' => 'Personal']);

        return $fichas->concat($usuarios)->sortBy(fn ($p) => Carbon::parse($p->fecha_nacimiento)->format('md') . $p->nombre)->values();
    }

    public static function deHoy(): Collection
    {
        $hoy = Carbon::now('America/Lima')->format('md');

        return self::todos()->filter(fn ($p) => Carbon::parse($p->fecha_nacimiento)->format('md') === $hoy)->values();
    }
}
