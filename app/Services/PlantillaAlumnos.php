<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Plantilla de Excel para la carga masiva de alumnos matriculados.
 * Hoja "Alumnos": una fila por alumno (fila 6 en adelante). Hoja "Instrucciones": guia de llenado.
 */
class PlantillaAlumnos
{
    public const FILA_ENCABEZADO = 4;
    public const FILA_EJEMPLO = 5;
    public const FILA_INICIO = 6;
    public const FILA_FIN = 505;

    private const AZUL = '0B1644';
    private const ROJO = 'FC0000';
    private const MEDIO = '2A3A8C';

    /** clave, titulo, ancho, grupo (0 alumno, 1 matricula, 2 apoderado), obligatorio, ejemplo */
    public const COLUMNAS = [
        ['apellidos', 'Apellidos', 26, 0, true, 'QUISPE MAMANI'],
        ['nombres', 'Nombres', 24, 0, true, 'ANA LUCIA'],
        ['dni', 'DNI', 13, 0, false, '78945612'],
        ['fecha_nacimiento', 'Fecha de nacimiento', 16, 0, false, '15/03/2016'],
        ['sexo', 'Sexo', 8, 0, false, 'F'],
        ['direccion', 'Dirección', 30, 0, false, 'Jr. Lima 123'],
        ['ciudad', 'Ciudad', 14, 0, false, 'Juliaca'],
        ['nivel', 'Nivel', 13, 1, true, 'Primaria'],
        ['grado', 'Grado', 8, 1, true, '3'],
        ['seccion', 'Sección', 9, 1, true, 'A'],
        ['situacion', 'Situación', 15, 1, false, 'Nuevo ingreso'],
        ['procedencia', 'Colegio de procedencia', 28, 1, false, 'I.E. San Carlos'],
        ['repitente', 'Repitente', 11, 1, false, 'NO'],
        ['parentesco', 'Parentesco', 14, 2, false, 'Madre'],
        ['apo_apellidos', 'Apellidos del apoderado', 26, 2, false, 'MAMANI CCALLA'],
        ['apo_nombres', 'Nombres del apoderado', 24, 2, false, 'ROSA'],
        ['apo_dni', 'DNI del apoderado', 14, 2, false, '41236587'],
        ['apo_telefono', 'Teléfono', 13, 2, false, '951234567'],
        ['apo_email', 'Correo', 26, 2, false, 'rosa@correo.com'],
    ];

    private const GRUPOS = [
        ['DATOS DEL ALUMNO', self::AZUL, 'DCE3F8'],
        ['MATRÍCULA', self::ROJO, 'FFD9D9'],
        ['APODERADO', self::MEDIO, 'E4E8FB'],
    ];

    public static function generar(): Spreadsheet
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet()->setTitle('Alumnos');
        self::hojaAlumnos($hoja);

        $ins = $libro->createSheet()->setTitle('Instrucciones');
        self::hojaInstrucciones($ins);

        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    private static function col(int $i): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
    }

    private static function hojaAlumnos(Worksheet $h): void
    {
        $n = count(self::COLUMNAS);
        $ultima = self::col($n - 1);
        $h->setShowGridlines(false);
        $h->getTabColor()->setRGB(self::ROJO);

        // Banner
        $h->mergeCells("A1:{$ultima}1");
        $h->setCellValue('A1', 'R.A.S  ·  Carga masiva de alumnos matriculados');
        $h->getStyle("A1:{$ultima}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 17, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::AZUL]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $h->getRowDimension(1)->setRowHeight(38);

        // Linea roja de acento + nota
        $h->mergeCells("A2:{$ultima}2");
        $h->setCellValue('A2', 'Una fila por alumno, desde la fila 6. Los campos con * son obligatorios. La fila 5 es un ejemplo: no se importa. Revisa la hoja "Instrucciones".');
        $h->getStyle("A2:{$ultima}2")->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '3B4270']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F5FD']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::ROJO]]],
        ]);
        $h->getRowDimension(2)->setRowHeight(24);

        // Bandas de grupo (fila 3) y encabezados (fila 4)
        $inicioGrupo = [];
        foreach (self::COLUMNAS as $i => [$clave, $titulo, $ancho, $grupo, $obl]) {
            $c = self::col($i);
            $inicioGrupo[$grupo][] = $c;
            $h->getColumnDimension($c)->setWidth($ancho);
            $h->setCellValue($c . self::FILA_ENCABEZADO, $titulo . ($obl ? ' *' : ''));
            $h->getStyle($c . self::FILA_ENCABEZADO)->applyFromArray([
                'font' => ['bold' => true, 'size' => 10.5, 'color' => ['rgb' => self::GRUPOS[$grupo][1]]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GRUPOS[$grupo][2]]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::GRUPOS[$grupo][1]]], 'left' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'FFFFFF']]],
            ]);
        }
        foreach ($inicioGrupo as $g => $cols) {
            $a = $cols[0];
            $b = end($cols);
            $h->mergeCells("{$a}3:{$b}3");
            $h->setCellValue("{$a}3", self::GRUPOS[$g][0]);
            $h->getStyle("{$a}3:{$b}3")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri'],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GRUPOS[$g][1]]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['left' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FFFFFF']]],
            ]);
        }
        $h->getRowDimension(3)->setRowHeight(22);
        $h->getRowDimension(self::FILA_ENCABEZADO)->setRowHeight(36);

        // Fila de ejemplo
        foreach (self::COLUMNAS as $i => [$clave, , , , , $ej]) {
            $h->setCellValueExplicit(self::col($i) . self::FILA_EJEMPLO, $ej, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }
        $h->getStyle("A" . self::FILA_EJEMPLO . ":{$ultima}" . self::FILA_EJEMPLO)->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '8A90B5']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF6D6']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E6D9A0']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $h->getRowDimension(self::FILA_EJEMPLO)->setRowHeight(22);

        // Cuerpo: filas con zebra suave y bordes finos
        $ini = self::FILA_INICIO;
        $fin = self::FILA_FIN;
        $h->getStyle("A{$ini}:{$ultima}{$fin}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE2F3']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'font' => ['size' => 11, 'color' => ['rgb' => '0F1742']],
        ]);
        for ($r = $ini; $r <= $fin; $r += 2) {
            $h->getStyle("A{$r}:{$ultima}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F7F8FD');
        }
        // Textos para DNI, telefono y fecha (evita que Excel quite ceros o cambie el formato)
        foreach (['dni', 'apo_dni', 'apo_telefono'] as $clave) {
            $c = self::col(self::indice($clave));
            $h->getStyle("{$c}{$ini}:{$c}{$fin}")->getNumberFormat()->setFormatCode('@');
            $h->getStyle("{$c}{$ini}:{$c}{$fin}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $f = self::col(self::indice('fecha_nacimiento'));
        $h->getStyle("{$f}{$ini}:{$f}{$fin}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $h->getStyle("{$f}{$ini}:{$f}{$fin}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (['sexo', 'nivel', 'grado', 'seccion', 'repitente', 'parentesco', 'situacion'] as $clave) {
            $c = self::col(self::indice($clave));
            $h->getStyle("{$c}{$ini}:{$c}{$fin}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Listas desplegables
        self::lista($h, 'sexo', 'M,F');
        self::lista($h, 'nivel', 'Inicial,Primaria,Secundaria');
        self::lista($h, 'grado', '1,2,3,4,5,6');
        self::lista($h, 'seccion', 'A,B,C,D,E');
        self::lista($h, 'situacion', 'Nuevo ingreso,Traslado,Continuador,Reingreso');
        self::lista($h, 'repitente', 'SI,NO');
        self::lista($h, 'parentesco', 'Padre,Madre,Apoderado');

        $h->freezePane('C' . self::FILA_INICIO);
        $h->setAutoFilter("A" . self::FILA_ENCABEZADO . ":{$ultima}" . self::FILA_ENCABEZADO);
        $h->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $h->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
        $h->getSheetView()->setZoomScale(100);
    }

    private static function indice(string $clave): int
    {
        foreach (self::COLUMNAS as $i => $c) {
            if ($c[0] === $clave) {
                return $i;
            }
        }
        throw new \InvalidArgumentException($clave);
    }

    private static function lista(Worksheet $h, string $clave, string $opciones): void
    {
        $c = self::col(self::indice($clave));
        $v = $h->getCell($c . self::FILA_INICIO)->getDataValidation();
        $v->setType(DataValidation::TYPE_LIST)->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)->setShowDropDown(false)->setShowErrorMessage(true)
            ->setErrorTitle('Valor no válido')->setError('Elige una opción de la lista.')
            ->setFormula1('"' . $opciones . '"');
        for ($r = self::FILA_INICIO + 1; $r <= self::FILA_FIN; $r++) {
            $h->getCell($c . $r)->setDataValidation(clone $v);
        }
    }

    private static function hojaInstrucciones(Worksheet $h): void
    {
        $h->setShowGridlines(false);
        $h->getTabColor()->setRGB(self::AZUL);
        $h->getColumnDimension('A')->setWidth(26);
        $h->getColumnDimension('B')->setWidth(14);
        $h->getColumnDimension('C')->setWidth(78);

        $h->mergeCells('A1:C1');
        $h->setCellValue('A1', 'Cómo llenar la plantilla');
        $h->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 17, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::AZUL]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $h->getRowDimension(1)->setRowHeight(38);

        $pasos = [
            '1. Llena la hoja "Alumnos": una fila por alumno, desde la fila 6 (la 5 es solo un ejemplo).',
            '2. Guarda el archivo como Excel (.xlsx) y súbelo en Secretaría → Estudiantes → Importar alumnos.',
            '3. El sistema muestra una vista previa con los errores. Corrige el Excel y vuelve a subirlo si hace falta.',
            '4. Al confirmar se crean los alumnos, sus usuarios, sus matrículas y sus apoderados.',
        ];
        $r = 3;
        foreach ($pasos as $p) {
            $h->mergeCells("A{$r}:C{$r}");
            $h->setCellValue("A{$r}", $p);
            $h->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['size' => 11, 'color' => ['rgb' => '0F1742']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F5FD']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1, 'wrapText' => true],
                'borders' => ['left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::ROJO]]],
            ]);
            $h->getRowDimension($r)->setRowHeight(24);
            $r++;
        }

        $r++;
        foreach (['Columna', 'Obligatoria', 'Qué escribir'] as $i => $t) {
            $h->setCellValue(self::col($i) . $r, $t);
        }
        $h->getStyle("A{$r}:C{$r}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ROJO]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $h->getRowDimension($r)->setRowHeight(24);

        $ayuda = [
            'apellidos' => 'Apellido paterno y materno, como figura en el DNI.',
            'nombres' => 'Nombres completos del alumno.',
            'dni' => '8 dígitos. Si lo dejas vacío, el sistema le asigna un código provisional (RAS26…) que sirve de usuario y clave.',
            'fecha_nacimiento' => 'Formato día/mes/año, por ejemplo 15/03/2016.',
            'sexo' => 'M o F (lista desplegable).',
            'direccion' => 'Dirección de casa (opcional).',
            'ciudad' => 'Ciudad o distrito (opcional).',
            'nivel' => 'Inicial, Primaria o Secundaria (lista desplegable).',
            'grado' => 'Número del grado: Inicial 2, 3, 4 o 5 años; Primaria 1 a 6; Secundaria 1 a 5.',
            'seccion' => 'Letra de la sección (A, B…). Debe existir en el año escolar activo.',
            'situacion' => 'Nuevo ingreso, Traslado, Continuador o Reingreso. Si lo dejas vacío se usa "Nuevo ingreso".',
            'procedencia' => 'Colegio del que viene (alumnos nuevos o de traslado).',
            'repitente' => 'SI o NO. Vacío equivale a NO.',
            'parentesco' => 'Padre, Madre o Apoderado.',
            'apo_apellidos' => 'Apellidos del apoderado. Si llenas algún dato del apoderado, apellidos y nombres son necesarios.',
            'apo_nombres' => 'Nombres del apoderado.',
            'apo_dni' => 'DNI del apoderado. Si ya existe en el sistema, se reutiliza (hermanos con el mismo apoderado).',
            'apo_telefono' => 'Celular de contacto.',
            'apo_email' => 'Correo del apoderado (opcional).',
        ];
        $r++;
        foreach (self::COLUMNAS as $i => [$clave, $titulo, , $grupo, $obl]) {
            $h->setCellValue("A{$r}", $titulo);
            $h->setCellValue("B{$r}", $obl ? 'Sí' : 'No');
            $h->setCellValue("C{$r}", $ayuda[$clave] ?? '');
            $h->getStyle("A{$r}:C{$r}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $i % 2 ? 'FFFFFF' : 'F7F8FD']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDE2F3']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
            ]);
            $h->getStyle("A{$r}")->getFont()->setBold(true)->getColor()->setRGB(self::GRUPOS[$grupo][1]);
            $h->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($obl) {
                $h->getStyle("B{$r}")->getFont()->setBold(true)->getColor()->setRGB(self::ROJO);
            }
            $h->getRowDimension($r)->setRowHeight(30);
            $r++;
        }

        $r++;
        $h->mergeCells("A{$r}:C{$r}");
        $h->setCellValue("A{$r}", 'Usuario y clave de cada alumno nuevo: su DNI (o el código provisional). Podrán cambiarla al ingresar. Un alumno cuyo DNI ya existe no se duplica: solo se actualiza su matrícula del año.');
        $h->getStyle("A{$r}:C{$r}")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '3B4270']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF6D6']],
        ]);
        $h->getRowDimension($r)->setRowHeight(40);
    }
}
