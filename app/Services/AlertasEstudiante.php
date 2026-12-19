<?php

namespace App\Services;

use App\Models\Citacion;
use App\Models\Comunicado;
use App\Models\Deuda;
use App\Models\Anuncio;
use App\Models\Estudiante;
use App\Models\Informe;
use App\Models\InformeSolicitud;
use App\Models\MemorandoDestinatario;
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

    /** Ventana al ingresar: solo lo que administracion designa (imagenes y comunicados marcados), y solo si no se vio. */
    public static function emergentes(User $user): array
    {
        $alumno = $user->hasRole('Estudiante');
        $vistos = self::vistos($user);

        $slides = Anuncio::vigentes($alumno ? 'estudiantes' : 'personal')->where('tipo', 'anuncio')->latest('id')->take(8)->get()->map(fn ($a) => [
            'clave' => 'anuncio:' . $a->id, 'tipo' => 'imagen', 'titulo' => $a->titulo, 'texto' => '', 'color' => '#0b1644', 'icono' => 'image',
            'imagen' => route('anuncios.imagen', $a), 'url' => $a->enlace, 'accion' => 'Ver más',
        ]);

        $comunicados = self::designados($user)->latest()->take(8)->get()->map(fn ($c) => [
            'clave' => 'comunicado:' . $c->id, 'tipo' => 'comunicado', 'titulo' => $c->titulo, 'icono' => 'bell', 'color' => $c->colorTipo(),
            'texto' => trim(\Illuminate\Support\Str::limit((string) $c->contenido, 160) . ($c->horario() ? ' · ' . $c->horario() : '')),
            'imagen' => empty($c->imagenes) ? null : url('storage/' . $c->imagenes[0]),
            'url' => $alumno ? route('estudiante.comunicados') : route('avisos.show', $c->id), 'accion' => 'Abrir comunicado',
        ]);

        $slides = $slides->concat($comunicados)->reject(fn ($d) => $vistos->has($d['clave']))->values()->all();

        // La deuda sale aqui solo si administracion puso una imagen para ese aviso.
        $deuda = $alumno ? collect(self::para($user))->firstWhere('tipo', 'deuda') : null;
        if ($deuda && ($fondo = Anuncio::vigentes('estudiantes')->where('tipo', 'deuda')->latest('id')->first())) {
            $slides[] = $deuda + ['imagen' => route('anuncios.imagen', $fondo)];
        }

        return $slides;
    }

    /** Tarjetas de abajo: el resto de avisos. Deudas y citaciones se repiten; los comunicados, solo hasta verlos. */
    public static function tarjetas(User $user, bool $recienIngresado, array $enVentana = []): array
    {
        $alertas = $user->hasRole('Estudiante') ? self::para($user) : self::paraPersonal($user);
        $vistos = self::vistos($user);
        $designados = self::designados($user)->pluck('id')->map(fn ($id) => 'comunicado:' . $id)->flip();
        $deudaEnVentana = collect($enVentana)->contains('tipo', 'deuda');

        return array_values(array_filter($alertas, fn ($a) => ! (isset($a['clave']) && ($vistos->has($a['clave']) || $designados->has($a['clave'])))
            && ! ($deudaEnVentana && $a['tipo'] === 'deuda')
            && ($recienIngresado || $a['titulo'] !== 'Completa tu cumpleaños')));
    }

    private static function vistos(User $user)
    {
        return \DB::table('avisos_vistos')->where('user_id', $user->id)->pluck('clave')->flip();
    }

    /** Comunicados marcados para la ventana y dirigidos a quien mira. */
    private static function designados(User $user)
    {
        if ($user->hasRole('Estudiante')) {
            return Comunicado::visiblesPara('estudiantes')->where('emergente', true);
        }
        $hoy = Carbon::today()->toDateString();
        $para = $user->hasRole('Docente') ? ['todos', 'docentes', 'personal'] : ['todos', 'personal'];

        return Comunicado::where('emergente', true)->where('activo', true)->whereIn('destinatarios', $para)
            ->where(fn ($q) => $q->whereNull('publicar_desde')->orWhereDate('publicar_desde', '<=', $hoy))
            ->where(fn ($q) => $q->whereNull('publicar_hasta')->orWhereDate('publicar_hasta', '>=', $hoy));
    }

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
            if ($n = MemorandoDestinatario::where('user_id', $user->id)->whereNull('leido_at')->count()) {
                $extra[] = $tarjeta('clipboard', '#7c2d92', "{$n} memorando(s) sin leer", 'Revísalos y confirma la lectura.', route('memorandos.index'), 'Ver memorandos');
            }
            if ($user->hasRole('Docente') && ($pedido = InformeSolicitud::whereDate('fecha_limite', '>=', now('America/Lima')->toDateString())
                ->whereDoesntHave('informes', fn ($q) => $q->where('user_id', $user->id))->orderBy('fecha_limite')->first())) {
                $extra[] = $tarjeta('upload', '#0e7490', 'Falta entregar: ' . $pedido->titulo, 'Fecha límite ' . $pedido->fecha_limite->format('d/m/Y') . '.', route('informes.index'), 'Subir documento');
            }
            if ($user->hasAnyRole(['SuperAdmin', 'Director', 'Promotora']) && ($n = Informe::where('estado', 'enviado')->count())) {
                $extra[] = $tarjeta('inbox', '#0e7490', "{$n} documento(s) por revisar", 'Enviados por los docentes.', route('informes.index'), 'Revisar');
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
            'clave'  => 'comunicado:' . $c->id,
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
                'clave'  => 'comunicado:' . $e->id,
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
                'clave'  => 'comunicado:' . $a->id,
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
