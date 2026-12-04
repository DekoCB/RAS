<?php

namespace Database\Seeders;

use App\Models\Docente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Personal de la "Lista docente 2026" que no figura en los cuadros de horario:
 * tutores de Inicial y Primaria, docentes nuevos y personal de apoyo.
 *
 * Docentes y auxiliares reciben usuario (nombre.apellido, clave Prueba2026).
 * El personal de apoyo (limpieza, cafetin, auxiliar de 5 anos) solo se registra
 * como personal de la institucion, sin usuario.
 *
 * Los datos estan en database/data/personal_ras_2026.json. Quien dicta cada curso
 * lo decide HorariosRasSeeder (tutores y Ingles de Inicial/1ro/2do); aqui no se
 * cambia ningun horario. Se puede repetir sin duplicar.
 */
class PersonalListaDocenteSeeder extends Seeder
{
    public function run(): void
    {
        $personal = json_decode(file_get_contents(database_path('data/personal_ras_2026.json')), true);

        foreach ($personal as $p) {
            $partes = explode(' ', $p['nombre']);
            $apellidos = count($partes) > 2 ? implode(' ', array_slice($partes, -2)) : (count($partes) === 2 ? $partes[1] : '');
            $nombres = count($partes) > 2 ? implode(' ', array_slice($partes, 0, -2)) : $partes[0];

            if ($p['tipo'] === 'apoyo') {
                $docente = Docente::whereNull('user_id')->where('nombres', $nombres)->where('apellidos', $apellidos)->first()
                    ?? Docente::create(['nombres' => $nombres, 'apellidos' => $apellidos, 'estado' => 'activo']);
                $docente->update(['especialidad' => 'Apoyo - ' . $p['cargo']]);
                if (empty($docente->codigo)) {
                    $docente->update(['codigo' => 'APO-' . str_pad((string) $docente->id, 5, '0', STR_PAD_LEFT)]);
                }
                continue;
            }

            $email = Str::slug($p['nombre'], '.') . '@ras.edu.pe';
            $user = User::firstOrCreate(['email' => $email], ['name' => $p['nombre'], 'password' => Hash::make('Prueba2026')]);
            $roles = $p['tipo'] === 'directivo' ? $p['roles'] : [$p['tipo'] === 'auxiliar' ? 'Auxiliar' : 'Docente'];
            foreach ($roles as $rol) {
                if (!$user->hasRole($rol)) {
                    $user->assignRole($rol);
                }
            }
            $rol = $roles[0];
            if (empty($user->dni)) {
                $user->update(['dni' => Str::lower($partes[0]) . '.' . Str::lower($partes[count($partes) - 2] ?? $partes[0])]);
            }
            // Los directivos que no dictan clases solo necesitan usuario; Yoel ya tiene ficha docente.
            if ($p['tipo'] !== 'directivo') {
                $docente = Docente::firstOrCreate(['user_id' => $user->id], [
                    'nombres' => $nombres, 'apellidos' => $apellidos, 'estado' => 'activo',
                ]);
                $docente->update(['especialidad' => $p['cargo']]);
                if (empty($docente->codigo)) {
                    $docente->update(['codigo' => ($rol === 'Auxiliar' ? 'AUX-' : 'DOC-') . str_pad((string) $docente->id, 5, '0', STR_PAD_LEFT)]);
                }
            }

            if (!empty($p['cotutora_de'])) {
                $anio = \App\Models\AnioEscolar::where('activo', true)->first();
                $seccion = $anio ? \App\Models\Seccion::where('anio_escolar_id', $anio->id)->where('nombre', 'A')
                    ->whereHas('grado', fn ($g) => $g->where('nombre', $p['cotutora_de']))->first() : null;
                if ($seccion) {
                    \Illuminate\Support\Facades\DB::table('seccion_cotutores')->updateOrInsert(
                        ['seccion_id' => $seccion->id, 'user_id' => $user->id],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }
        }
    }
}
