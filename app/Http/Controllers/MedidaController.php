<?php

namespace App\Http\Controllers;

use App\Models\AnioEscolar;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\User;
use App\Support\RolLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Talla y peso de los alumnos: los registra Educacion Fisica (o direccion) y cada alumno puede llenar los suyos. */
class MedidaController extends Controller
{
    private const REGLAS = [
        'talla' => ['nullable', 'integer', 'min:50', 'max:230'],
        'peso' => ['nullable', 'numeric', 'min:8', 'max:200'],
    ];

    private const MENSAJES = [
        'talla.integer' => 'La talla va en centímetros, sin decimales (por ejemplo 135).',
        'talla.min' => 'La talla va en centímetros (por ejemplo 135, no 1.35).',
        'talla.max' => 'Revisa la talla: el máximo es 230 cm.',
        'peso.min' => 'Revisa el peso: el mínimo es 8 kg.',
        'peso.max' => 'Revisa el peso: el máximo es 200 kg.',
    ];

    /** Secciones que puede ver: todas para direccion; para el docente, donde dicta Educacion Fisica. */
    public static function secciones(User $user)
    {
        $anio = AnioEscolar::where('activo', true)->first();
        $consulta = Seccion::with('grado')->when($anio, fn ($q) => $q->where('anio_escolar_id', $anio->id));

        if (! $user->hasAnyRole(['SuperAdmin', 'Director'])) {
            $ids = collect(['seccion_curso', 'horarios'])->flatMap(fn ($tabla) => DB::table($tabla)
                ->join('cursos', 'cursos.id', '=', "{$tabla}.curso_id")
                ->where("{$tabla}.docente_id", $user->id)
                ->where('cursos.nombre', 'like', 'Edu%sica%')
                ->pluck("{$tabla}.seccion_id"))->unique();
            $consulta->whereIn('id', $ids);
        }

        return $consulta->get()->sortBy(fn ($s) => [['Inicial' => 1, 'Primaria' => 2, 'Secundaria' => 3][$s->grado?->nivel] ?? 9, $s->grado?->orden, $s->nombre])->values();
    }

    public function index(Request $request)
    {
        $secciones = self::secciones($request->user());
        $seccion = $secciones->firstWhere('id', (int) $request->input('seccion_id')) ?? $secciones->first();

        return view('medidas.index', [
            'secciones' => $secciones,
            'seccion' => $seccion,
            'alumnos' => $seccion ? $this->alumnos($seccion) : collect(),
            'perfil' => RolLayout::para($request->user()),
        ]);
    }

    public function guardar(Request $request)
    {
        $seccion = self::secciones($request->user())->firstWhere('id', (int) $request->input('seccion_id'));
        abort_unless($seccion, 403);

        $data = $request->validate([
            'medidas' => ['array'],
            'medidas.*.talla' => self::REGLAS['talla'],
            'medidas.*.peso' => self::REGLAS['peso'],
        ], ['medidas.*.talla.*' => 'Revisa las tallas: van en centímetros (50 a 230).', 'medidas.*.peso.*' => 'Revisa los pesos: van en kilos (8 a 200).']);

        $guardados = 0;
        foreach ($this->alumnos($seccion) as $alumno) {
            $m = $data['medidas'][$alumno->id] ?? null;
            if ($m === null) {
                continue;
            }
            $nuevo = ['talla_cm' => $m['talla'] ?? null, 'peso_kg' => $m['peso'] ?? null];
            $igual = (int) $alumno->talla_cm === (int) $nuevo['talla_cm'] && (float) $alumno->peso_kg === (float) $nuevo['peso_kg'];
            if (! $igual) {
                $alumno->update($nuevo + ['medidas_fecha' => now()->toDateString()]);
                $guardados++;
            }
        }

        return redirect()->route('medidas.index', ['seccion_id' => $seccion->id])->with('status', "Talla y peso guardados: {$guardados} alumno(s) actualizados.");
    }

    /** El alumno llena sus propios datos desde su panel. */
    public function propias(Request $request)
    {
        $alumno = Estudiante::where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate(self::REGLAS, self::MENSAJES);
        $alumno->update(['talla_cm' => $data['talla'] ?? null, 'peso_kg' => $data['peso'] ?? null, 'medidas_fecha' => now()->toDateString()]);

        return redirect()->route('estudiante.dashboard')->with('status', 'Tu talla y peso se guardaron.');
    }

    private function alumnos(Seccion $seccion)
    {
        return Estudiante::habilitados()
            ->whereHas('matriculas', fn ($q) => $q->where('seccion_id', $seccion->id)->where('estado', Matricula::ESTADO_ACTIVA))
            ->get();
    }
}
