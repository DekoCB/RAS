<?php

namespace App\Services;

use App\Models\Citacion;
use App\Models\Comunicado;
use App\Models\Deuda;
use App\Models\Estudiante;
use App\Models\SolicitudPermiso;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Alertas que se muestran al estudiante al ingresar: festividades o eventos
 * cercanos, comunicados importantes, citaciones proximas y deudas pendientes.
 */
class AlertasEstudiante
{
    /** Dias hacia adelante en los que un evento se considera "cercano". */
    private const VENTANA_DIAS = 7;

    /** Aviso al personal: comunicados dirigidos a el que aun no abre. */
    public static function paraPersonal(User $user): array
    {
        $extra = [];
        $tarjeta = fn (string $icono, string $color, string $titulo, string $texto, string $url, string $accion) => compact('icono', 'color', 'titulo', 'texto', 'url', 'accion') + ['tipo' => 'comunicado'];
        if ($user->esPersonal()) {
            foreach (Cumpleanos::deHoy()->take(3) as $p) {
                $mio = (int) $p->user_id === (int) $user->id;
                $extra[] = $tarjeta('gift', '#c0157a', $mio ? '¡Feliz cumpleaños!' : 'Hoy es cumpleaños de ' . $p->nombre,
                    $mio ? 'Que tengas un gran día.' : 'No olvides saludar.', route('avisos.index'), 'Ver avisos');
            }
            if ($user->hasAnyRole(['SuperAdmin', 'Director']) && ($n = SolicitudPermiso::where('estado', 'pendiente')->count())) {
                $extra[] = $tarjeta('file-text', '#b45309', "{$n} permiso(s) por responder", 'Solicitudes de docentes pendientes.', route('solicitudes.index'), 'Revisar');
            }
            if ($resuelto = SolicitudPermiso::where('user_id', $user->id)->where('resuelto_at', '>=', now()->subDays(3))->latest('resuelto_at')->first()) {
                $extra[] = $tarjeta('file-text', $resuelto->estado === 'aprobado' ? '#15803d' : '#b91c1c', 'Tu permiso fue ' . $resuelto->estado, $resuelto->motivo, route('solicitudes.index'), 'Ver');
            }
        }

        $comunicados = Comunicado::sinLeer($user)->latest()->limit(4)->get()->map(fn ($c) => [
            'tipo'   => 'comunicado',
            'icono'  => 'bell',
            'color'  => $c->colorTipo(),
            'titulo' => $c->titulo,
            'texto'  => \Illuminate\Support\Str::limit((string) $c->contenido, 90) ?: $c->etiquetaTipo(),
            'url'    => route('avisos.show', $c->id),
            'accion' => 'Abrir comunicado',
        ])->all();

        $alertas = array_merge($extra, $comunicados);
        if ($user->esPersonal() && ! $user->fecha_nacimiento && ! \DB::table('docentes')->where('user_id', $user->id)->whereNotNull('fecha_nacimiento')->exists()) {
            $alertas[] = $tarjeta('gift', '#1d2a7a', 'Completa tu cumpleaños', 'Llena tu fecha de nacimiento en tu perfil.', route('perfil.mio'), 'Ir a mi perfil');
        }

        return array_slice($alertas, 0, 4);
    }

    public static function para(User $user): array
    {
        $estudiante = Estudiante::where('user_id', $user->id)->first();
        $alertas = [];
        $hoy = Carbon::today();

        // Eventos de agenda cercanos (feriados, festividades, actividades)
        $eventos = Comunicado::visiblesPara('estudiantes')
            ->whereNotNull('fecha_evento')
            ->whereDate('fecha_evento', '>=', $hoy)
            ->whereDate('fecha_evento', '<=', $hoy->copy()->addDays(self::VENTANA_DIAS))
            ->orderBy('fecha_evento')
            ->limit(4)
            ->get();

        foreach ($eventos as $e) {
            $dias = (int) $hoy->diffInDays($e->fecha_evento, false);
            $cuando = $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Mañana' : "En {$dias} días");
            $alertas[] = [
                'tipo'   => $e->tipo === 'feriado' ? 'feriado' : 'evento',
                'icono'  => $e->tipo === 'feriado' ? 'sun' : 'calendar',
                'color'  => $e->colorTipo(),
                'titulo' => $e->titulo,
                'texto'  => $cuando . ' · ' . $e->fecha_evento->translatedFormat('l j \d\e F') . ($e->tipo === 'feriado' ? ' · No hay clases' : ''),
                'url'    => route('estudiante.agenda'),
                'accion' => 'Ver agenda',
            ];
        }

        // Comunicados importantes o urgentes recientes (sin fecha de evento)
        $avisos = Comunicado::visiblesPara('estudiantes')
            ->whereNull('fecha_evento')
            ->where(fn ($q) => $q->where('importante', true)->orWhere('tipo', 'urgente'))
            ->where('created_at', '>=', $hoy->copy()->subDays(14))
            ->latest()
            ->limit(2)
            ->get();

        foreach ($avisos as $a) {
            $alertas[] = [
                'tipo'   => 'comunicado',
                'icono'  => 'bell',
                'color'  => $a->colorTipo(),
                'titulo' => $a->titulo,
                'texto'  => \Illuminate\Support\Str::limit((string) $a->contenido, 90),
                'url'    => route('estudiante.comunicados'),
                'accion' => 'Leer comunicado',
            ];
        }

        if ($estudiante) {
            // Citaciones proximas
            $citas = Citacion::with('docente')
                ->where('estudiante_id', $estudiante->id)
                ->whereIn('estado', ['pendiente', 'confirmada'])
                ->whereDate('fecha', '>=', $hoy)
                ->whereDate('fecha', '<=', $hoy->copy()->addDays(self::VENTANA_DIAS))
                ->orderBy('fecha')->orderBy('hora')
                ->limit(2)
                ->get();

            foreach ($citas as $c) {
                $alertas[] = [
                    'tipo'   => 'citacion',
                    'icono'  => 'user-check',
                    'color'  => '#1d2a7a',
                    'titulo' => 'Citación: ' . $c->motivo,
                    'texto'  => $c->fecha->translatedFormat('l j \d\e F') . ' a las ' . substr((string) $c->hora, 0, 5)
                        . ($c->docente ? ' · ' . $c->docente->name : ''),
                    'url'    => route('estudiante.citaciones'),
                    'accion' => 'Ver citación',
                ];
            }

            // Deudas pendientes
            $deudas = Deuda::whereHas('matricula', fn ($q) => $q->where('estudiante_id', $estudiante->id))
                ->whereIn('estado', ['pendiente', 'parcial'])
                ->get();

            if ($deudas->isNotEmpty()) {
                $vencidas = $deudas->filter(fn ($d) => $d->fecha_vencimiento && Carbon::parse($d->fecha_vencimiento)->lt($hoy));
                $saldo = $deudas->sum('saldo');
                $alertas[] = [
                    'tipo'   => 'deuda',
                    'icono'  => 'alert-circle',
                    'color'  => '#e83222',
                    'titulo' => $vencidas->isNotEmpty()
                        ? 'Tienes ' . $vencidas->count() . ' deuda(s) vencida(s)'
                        : 'Tienes ' . $deudas->count() . ' deuda(s) pendiente(s)',
                    'texto'  => 'Saldo total por pagar: S/ ' . number_format($saldo, 2),
                    'url'    => route('estudiante.deudas.index'),
                    'accion' => 'Ver deudas',
                ];
            }
        }

        // Prioridad: deuda y citacion primero, luego eventos; maximo 4 tarjetas para no tapar la pantalla
        usort($alertas, fn ($a, $b) => ['deuda' => 0, 'citacion' => 1, 'comunicado' => 2, 'feriado' => 3, 'evento' => 3][$a['tipo']] <=> ['deuda' => 0, 'citacion' => 1, 'comunicado' => 2, 'feriado' => 3, 'evento' => 3][$b['tipo']]);

        return array_slice($alertas, 0, 4);
    }
}
