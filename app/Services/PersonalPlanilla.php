<?php

namespace App\Services;

use App\Models\AnioEscolar;
use App\Models\AsistenciaDocente;
use App\Models\Comunicado;
use App\Models\Docente;
use App\Models\Horario;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Asistencia del mes de un docente contra su horario de clases, y los
 * descuentos que se aplican al sueldo mensual por tardanza y falta.
 *
 *  - Falta: un dia con clases sin ninguna marca de entrada. Descuenta sueldo / dias del mes.
 *  - Tardanza: la entrada llega despues de la primera clase del dia mas la tolerancia.
 *    Descuenta los minutos de atraso (desde la hora de la clase) a razon de
 *    sueldo / dias del mes / (horas por dia * 60) por minuto.
 */
class PersonalPlanilla
{
    private const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miercoles', 4 => 'Jueves', 5 => 'Viernes'];

    public static function config(): object
    {
        return DB::table('personal_config')->first();
    }

    /** @return array{dias: array<int, array>, tardanzas: int, minutos_tarde: int, faltas: int, asistidos: int, descuento_tardanza: float, descuento_falta: float, sueldo: float} */
    public static function resumenMes(User $user, int $anio, int $mes): array
    {
        $cfg = self::config();
        $docente = Docente::where('user_id', $user->id)->first();
        $sueldo = (float) ($docente?->sueldo ?? 0);
        $inicioMes = Carbon::create($anio, $mes, 1)->startOfDay();
        $finMes = $inicioMes->copy()->endOfMonth();
        $hoy = Carbon::now();

        $anioEscolar = AnioEscolar::where('activo', true)->first() ?? AnioEscolar::orderByDesc('fecha_inicio')->first();
        $horarios = Horario::where('docente_id', $user->id)
            ->when($anioEscolar, fn ($q) => $q->where('anio_escolar_id', $anioEscolar->id))
            ->get()
            ->groupBy('dia_semana');

        $marcas = $docente
            ? AsistenciaDocente::where('docente_id', $docente->id)
                ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])
                ->orderBy('created_at')->get()->groupBy(fn ($a) => $a->fecha->toDateString())
            : collect();

        $feriados = Comunicado::where('tipo', 'feriado')->whereNotNull('fecha_evento')->get();

        $dias = [];
        $res = ['tardanzas' => 0, 'minutos_tarde' => 0, 'faltas' => 0, 'asistidos' => 0];

        for ($d = $inicioMes->copy(); $d <= $finMes; $d->addDay()) {
            $fecha = $d->toDateString();
            $item = ['dia' => $d->day, 'fecha' => $fecha, 'estado' => 'sin_clases', 'detalle' => 'Sin clases este dia.'];
            $nombreDia = self::DIAS[$d->dayOfWeekIso] ?? null;
            $feriado = $feriados->first(fn ($c) => $d->between(
                Carbon::parse($c->fecha_evento)->startOfDay(), Carbon::parse($c->fecha_fin ?? $c->fecha_evento)->endOfDay()));
            $clases = $nombreDia ? ($horarios[$nombreDia] ?? collect()) : collect();

            if (!$nombreDia) {
                $item['estado'] = 'fin_semana';
                $item['detalle'] = 'Fin de semana.';
            } elseif ($feriado) {
                $item['estado'] = 'feriado';
                $item['detalle'] = $feriado->titulo;
            } elseif ($clases->isNotEmpty()) {
                $primera = $clases->min('hora_inicio');
                $ultima = $clases->max('hora_fin');
                $limite = Carbon::parse("$fecha $primera");
                $entrada = ($marcas[$fecha] ?? collect())->firstWhere('tipo', 'ENTRADA');
                $salida = ($marcas[$fecha] ?? collect())->where('tipo', 'SALIDA')->last();
                $item['clases'] = $clases->count();
                $item['primera'] = substr($primera, 0, 5);

                if ($entrada) {
                    $hora = Carbon::parse($fecha . ' ' . $entrada->created_at->format('H:i:s'));
                    $atraso = (int) max(0, $limite->diffInMinutes($hora, false));
                    $item['entrada'] = $hora->format('H:i');
                    $item['salida'] = $salida ? $salida->created_at->format('H:i') : null;
                    if ($atraso > (int) $cfg->tolerancia_min) {
                        $item['estado'] = 'tarde';
                        $item['minutos'] = $atraso;
                        $item['detalle'] = "Entro {$item['entrada']}, {$atraso} min despues de su primera clase ({$item['primera']}).";
                        $res['tardanzas']++;
                        $res['minutos_tarde'] += $atraso;
                    } else {
                        $item['estado'] = 'asistio';
                        $item['detalle'] = "Entrada {$item['entrada']}" . ($salida ? ", salida {$item['salida']}." : '.');
                    }
                    $res['asistidos']++;
                } elseif ($d->isFuture() || ($d->isToday() && $hoy->lt(Carbon::parse("$fecha $ultima")))) {
                    $item['estado'] = 'pendiente';
                    $item['detalle'] = 'Tiene clases, aun sin marcar.';
                } else {
                    $item['estado'] = 'falta';
                    $item['detalle'] = "Tenia {$clases->count()} bloques de clase y no marco entrada.";
                    $res['faltas']++;
                }
            }
            $dias[] = $item;
        }

        $valorDia = $cfg->dias_mes > 0 ? $sueldo / $cfg->dias_mes : 0;
        $valorMinuto = $cfg->horas_dia > 0 ? $valorDia / ($cfg->horas_dia * 60) : 0;

        return $res + [
            'dias' => $dias,
            'sueldo' => $sueldo,
            'descuento_falta' => $cfg->descontar_falta ? round($res['faltas'] * $valorDia, 2) : 0.0,
            'descuento_tardanza' => $cfg->descontar_tardanza ? round($res['minutos_tarde'] * $valorMinuto, 2) : 0.0,
        ];
    }
}
