<?php

namespace Database\Seeders;

use App\Models\Comunicado;
use Illuminate\Database\Seeder;

/** Feriados y festividades del calendario escolar peruano 2026 (agenda del estudiante). */
class ComunicadosSeeder extends Seeder
{
    /** [fecha, titulo, tipo, descripcion] */
    private const EVENTOS = [
        ['2026-01-01', 'Año Nuevo', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-04-02', 'Jueves Santo', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-04-03', 'Viernes Santo', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-05-01', 'Día del Trabajo', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-05-10', 'Día de la Madre', 'festividad', 'Celebración institucional por el Día de la Madre.'],
        ['2026-06-07', 'Día de la Bandera y Batalla de Arica', 'festividad', 'Ceremonia cívica.'],
        ['2026-06-21', 'Día del Padre', 'festividad', 'Celebración institucional por el Día del Padre.'],
        ['2026-06-29', 'San Pedro y San Pablo', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-07-06', 'Día del Maestro', 'festividad', 'Homenaje a los docentes. Clases hasta el mediodía.'],
        ['2026-07-23', 'Día de la Fuerza Aérea del Perú', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-07-28', 'Fiestas Patrias', 'feriado', 'Feriado nacional por la Independencia del Perú.'],
        ['2026-07-29', 'Fiestas Patrias', 'feriado', 'Feriado nacional por la Independencia del Perú.'],
        ['2026-08-06', 'Batalla de Junín', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-08-15', 'Aniversario de Arequipa', 'festividad', 'Aniversario de la fundación española de Arequipa.'],
        ['2026-08-30', 'Santa Rosa de Lima', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-10-08', 'Combate de Angamos', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-11-01', 'Todos los Santos', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-12-08', 'Inmaculada Concepción', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-12-09', 'Batalla de Ayacucho', 'feriado', 'Feriado nacional. No hay clases.'],
        ['2026-12-25', 'Navidad', 'feriado', 'Feriado nacional. No hay clases.'],
    ];

    public function run(): void
    {
        foreach (self::EVENTOS as [$fecha, $titulo, $tipo, $detalle]) {
            Comunicado::updateOrCreate(
                ['titulo' => $titulo, 'fecha_evento' => $fecha],
                [
                    'contenido'    => $detalle,
                    'tipo'         => $tipo,
                    'destinatarios' => 'todos',
                    'importante'   => $tipo === 'feriado',
                    'activo'       => true,
                ]
            );
        }
    }
}
