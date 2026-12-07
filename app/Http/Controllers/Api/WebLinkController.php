<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/**
 * Permite abrir pantallas de la web dentro de la app movil (WebView)
 * con la sesion del usuario, usando un enlace firmado de vida corta.
 * Solo se pueden abrir las pantallas listadas aqui para cada rol.
 */
class WebLinkController extends Controller
{
    /** Pantallas web permitidas por rol (nombres de ruta sin parametros). */
    private const PERMITIDAS = [
        'Secretaria' => [
            'secretaria.dashboard', 'secretaria.asistencias-docentes.index', 'secretaria.usuarios.index',
            'gestionar-secciones.index', 'secretaria.matriculas.index', 'secretaria.matriculas.paso1',
            'secretaria.matriculas.pre-matriculas', 'secretaria.estudiantes.index', 'secretaria.retiros.index',
            'secretaria.asistencias.index', 'secretaria.productos.index', 'secretaria.pagos.index',
            'secretaria.caja.index', 'secretaria.reportes.pagos-dia', 'secretaria.incidencias.index',
            'secretaria.mi-carnet', 'secretaria.mis-asistencias', 'comunicados.index',
            'justificaciones.index', 'secretaria.perfil',
        ],
        'Docente' => [
            'docente.dashboard', 'docente.asistencias.index', 'docente.asistencias.create',
            'docente.asistencias.historial', 'docente.asistencias.qr', 'docente.notas.create',
            'docente.incidencias.create', 'docente.horarios.index', 'docente.carnet.show',
            'docente.asistencia-docente.index', 'docente.citaciones.index', 'justificaciones.index',
            'docente.perfil',
        ],
        'Estudiante' => [
            'estudiante.pagos.create', 'estudiante.agenda', 'estudiante.comunicados',
            'estudiante.incidencias', 'estudiante.citaciones', 'estudiante.reglamento',
            'estudiante.perfil',
        ],
        'SuperAdmin' => [
            'admin-sistema.matriculas.paso1', 'admin-sistema.matriculas.index',
            'admin-sistema.matriculas.pre-matriculas', 'admin-sistema.credenciales.index',
            'noticias.index',
        ],
        'Director' => [
            'noticias.index',
        ],
    ];

    /** Alias antiguos usados por el boton "Nueva matricula". */
    private function resolver(User $user, string $to): ?string
    {
        if ($to === 'matricula-nueva') {
            $to = $user->hasRole('SuperAdmin') ? 'admin-sistema.matriculas.paso1' : 'secretaria.matriculas.paso1';
        }

        $permitidas = collect(self::PERMITIDAS)
            ->filter(fn ($lista, $rol) => $user->hasRole($rol))
            ->flatten();

        return $permitidas->contains($to) && Route::has($to) ? $to : null;
    }

    /** API autenticada con token: devuelve la URL firmada. */
    public function link(Request $request): JsonResponse
    {
        $ruta = $this->resolver($request->user(), (string) $request->input('to', 'matricula-nueva'));
        abort_unless($ruta, 404, 'Destino no disponible.');

        $url = URL::temporarySignedRoute('mobile.login', now()->addMinutes(2), [
            'user' => $request->user()->id,
            'to' => $ruta,
        ]);

        return response()->json(['url' => $url]);
    }

    /** Ruta web firmada: inicia la sesion y redirige al destino permitido. */
    public function login(Request $request, User $user)
    {
        $ruta = $this->resolver($user, (string) $request->query('to'));
        abort_unless($ruta, 404);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('embedded_app', true); // la web se muestra sin marco dentro de la app

        return redirect()->route($ruta);
    }
}
