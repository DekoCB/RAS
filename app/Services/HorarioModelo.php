<?php

namespace App\Services;

use App\Models\HorarioEscolar;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Arma los horarios con el formato de los cuadros del colegio (hora a la izquierda, lunes a viernes,
 * cabecera azul marino) para imprimirlos y descargarlos en Excel.
 *
 * Una "hoja" es: ['titulo', 'subtitulo', 'detalle', 'tema' => 'colegio'|'docente', 'filas' => [...]]
 * y cada fila: ['hora' => '07:45am – 08:30am', 'recreo' => bool, 'celdas' => [dia => ['texto', 'sub']]].
 */
class HorarioModelo
{
    public const DIAS = ['Lunes', 'Martes', 'Miercoles', 'Jueves', 'Viernes'];

    public const DIAS_LABEL = ['Lunes' => 'LUNES', 'Martes' => 'MARTES', 'Miercoles' => 'MIÉRCOLES', 'Jueves' => 'JUEVES', 'Viernes' => 'VIERNES'];

    /** "07:45:00" / "07:45" -> "07:45" */
    private static function hm(?string $t): string
    {
        return substr((string) $t, 0, 5);
    }

    /** "13:10" -> "01:10pm" */
    public static function reloj(string $hm): string
    {
        [$h, $m] = array_pad(explode(':', $hm), 2, '00');
        $h = (int) $h;

        return sprintf('%02d:%02d%s', $h % 12 === 0 ? 12 : $h % 12, (int) $m, $h < 12 ? 'am' : 'pm');
    }

    public static function rango(string $inicio, string $fin): string
    {
        return self::reloj($inicio) . ' – ' . self::reloj($fin);
    }

    /**
     * Filas de la grilla. Los bloques de la jornada del nivel (clases y recreos) fijan las horas;
     * si hay clases en una hora que el nivel no tiene, se agrega esa fila.
     *
     * @param  Collection  $items  Horarios sin fusionar (un bloque por registro)
     * @param  callable  $celda  fn(Horario): array{texto: string, sub?: string}
     */
    public static function filas(Collection $items, ?HorarioEscolar $nivel, callable $celda): array
    {
        $filas = [];
        foreach ($nivel ? $nivel->slots() : [] as $s) {
            $ini = self::hm($s['inicio']);
            $filas[$ini] = ['ini' => $ini, 'fin' => self::hm($s['fin']), 'recreo' => $s['tipo'] === 'Recreo', 'celdas' => []];
        }
        foreach ($items as $h) {
            $ini = self::hm($h->hora_inicio);
            $filas[$ini] ??= ['ini' => $ini, 'fin' => self::hm($h->hora_fin), 'recreo' => false, 'celdas' => []];
            if (! $filas[$ini]['recreo']) {
                $filas[$ini]['celdas'][$h->dia_semana][] = $celda($h);
            }
        }
        ksort($filas);

        return array_values(array_map(fn ($f) => [
            'hora' => self::rango($f['ini'], $f['fin']),
            'recreo' => $f['recreo'],
            'celdas' => $f['celdas'],
        ], $filas));
    }

    public static function nombreNivel(?string $nivel): string
    {
        return mb_strtoupper($nivel ?: 'Colegio');
    }

    /** Descarga un libro de Excel con una hoja por cuadro de horario. */
    public static function excel(array $hojas, string $archivo)
    {
        $libro = new Spreadsheet();
        $libro->removeSheetByIndex(0);
        $usados = [];

        foreach ($hojas ?: [['titulo' => 'HORARIO', 'subtitulo' => 'Sin horarios para los filtros elegidos', 'detalle' => '', 'tema' => 'colegio', 'filas' => []]] as $i => $h) {
            $docente = ($h['tema'] ?? 'colegio') === 'docente';
            $nombre = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', mb_substr(trim($h['hoja'] ?? ($h['subtitulo'] ?: $h['titulo'])), 0, 30));
            $nombre = trim($nombre) ?: 'Horario';
            while (in_array(mb_strtolower($nombre), $usados, true)) {
                $nombre = mb_substr($nombre, 0, 25) . ' ' . ($i + 1);
            }
            $usados[] = mb_strtolower($nombre);

            $hoja = $libro->createSheet();
            $hoja->setTitle($nombre);
            $hoja->setShowGridlines(false);
            $hoja->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(1);
            $hoja->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_LETTER);
            $hoja->getPageSetup()->setHorizontalCentered(true);
            $hoja->getPageMargins()->setTop(0.4)->setBottom(0.4)->setLeft(0.4)->setRight(0.4);
            $hoja->getPageSetup()->setFitToPage(true);

            $hoja->getColumnDimension('A')->setWidth(22);
            foreach (range('B', 'F') as $c) {
                $hoja->getColumnDimension($c)->setWidth(26);
            }

            $fila = 1;
            foreach (array_filter([$h['titulo'], $h['subtitulo'], $h['detalle'] ?? ''], fn ($t) => $t !== '' && $t !== null) as $k => $texto) {
                $hoja->setCellValue("A{$fila}", $texto);
                $hoja->mergeCells("A{$fila}:F{$fila}");
                $hoja->getStyle("A{$fila}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => $k === 0 ? 18 : 13, 'color' => ['rgb' => $k === 0 ? '002060' : '1F2937']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $hoja->getRowDimension($fila)->setRowHeight($k === 0 ? 30 : 22);
                $fila++;
            }
            $fila++;

            $cab = $fila;
            $hoja->fromArray(['HORA', ...array_values(self::DIAS_LABEL)], null, "A{$cab}");
            $hoja->getStyle("A{$cab}:F{$cab}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $docente ? '1F2937' : 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $docente ? 'DBE5F1' : '002060']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $hoja->getRowDimension($cab)->setRowHeight(24);

            $fila = $cab + 1;
            foreach ($h['filas'] as $f) {
                $hoja->setCellValue("A{$fila}", $f['hora']);
                $hoja->getStyle("A{$fila}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $docente ? '1F2937' : 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $docente ? 'DBE5F1' : '002060']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);
                if ($f['recreo']) {
                    $hoja->setCellValue("B{$fila}", 'RECREO');
                    $hoja->mergeCells("B{$fila}:F{$fila}");
                    $hoja->getStyle("B{$fila}:F{$fila}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => '1F2937']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $docente ? '66FFFF' : 'F2F2F2']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $hoja->getRowDimension($fila)->setRowHeight(20);
                } else {
                    $max = 1;
                    foreach (self::DIAS as $i => $dia) {
                        $col = Coordinate::stringFromColumnIndex($i + 2);
                        $lineas = [];
                        foreach ($f['celdas'][$dia] ?? [] as $c) {
                            $lineas[] = $c['texto'] . (! empty($c['sub']) ? "\n" . $c['sub'] : '');
                        }
                        $hoja->setCellValue("{$col}{$fila}", implode("\n", $lineas));
                        $max = max($max, substr_count(implode("\n", $lineas), "\n") + 1);
                    }
                    $hoja->getStyle("B{$fila}:F{$fila}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 10],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    ]);
                    $hoja->getRowDimension($fila)->setRowHeight(max(30, 15 * $max + 6));
                }
                $fila++;
            }

            $hoja->getStyle("A{$cab}:F" . ($fila - 1))->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('7F7F7F');
        }

        $libro->setActiveSheetIndex(0);
        $writer = new Xlsx($libro);

        return response()->streamDownload(fn () => $writer->save('php://output'), $archivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
