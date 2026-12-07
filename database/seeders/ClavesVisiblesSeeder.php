<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Recupera la clave inicial de los usuarios que ya existian: prueba las claves que el sistema
 * asigna por defecto (Prueba2026, el DNI/usuario, la clave temporal o el codigo del alumno) y, si
 * alguna coincide con el hash, guarda su copia cifrada. Las que no coinciden las cambio el usuario.
 */
class ClavesVisiblesSeeder extends Seeder
{
    public function run(): void
    {
        $estudiantes = DB::table('estudiantes')->get(['user_id', 'dni', 'codigo', 'password_temporal'])->keyBy('user_id');

        User::whereNull('clave_visible')->orderBy('id')->chunkById(100, function ($usuarios) use ($estudiantes) {
            foreach ($usuarios as $u) {
                $e = $estudiantes->get($u->id);
                $candidatas = array_values(array_unique(array_filter([
                    'Prueba2026', $u->dni, $e?->password_temporal, $e?->codigo, $e?->dni,
                ], fn ($c) => is_string($c) && $c !== '')));

                foreach ($candidatas as $clave) {
                    if (Hash::check($clave, $u->password)) {
                        DB::table('users')->where('id', $u->id)->update(['clave_visible' => Crypt::encryptString($clave)]);
                        break;
                    }
                }
            }
        });
    }
}
