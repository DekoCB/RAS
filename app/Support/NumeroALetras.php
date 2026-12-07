<?php

namespace App\Support;

/** Importe en letras para recibos: 300.00 => "TRESCIENTOS CON 00/100 SOLES". */
class NumeroALetras
{
    private const UNIDADES = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE',
        'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIUNO', 'VEINTIDOS', 'VEINTITRES', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISEIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
    private const DECENAS = [3 => 'TREINTA', 4 => 'CUARENTA', 5 => 'CINCUENTA', 6 => 'SESENTA', 7 => 'SETENTA', 8 => 'OCHENTA', 9 => 'NOVENTA'];
    private const CENTENAS = [1 => 'CIENTO', 2 => 'DOSCIENTOS', 3 => 'TRESCIENTOS', 4 => 'CUATROCIENTOS', 5 => 'QUINIENTOS', 6 => 'SEISCIENTOS', 7 => 'SETECIENTOS', 8 => 'OCHOCIENTOS', 9 => 'NOVECIENTOS'];

    public static function soles(float $monto): string
    {
        $monto = round($monto, 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);

        return trim(self::entero($entero)) . ' CON ' . str_pad((string) $centavos, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    }

    private static function entero(int $n): string
    {
        if ($n === 0) {
            return 'CERO';
        }
        if ($n >= 1000000) {
            $millones = intdiv($n, 1000000);
            $resto = $n % 1000000;

            return ($millones === 1 ? 'UN MILLON' : self::entero($millones) . ' MILLONES') . ($resto ? ' ' . self::entero($resto) : '');
        }
        if ($n >= 1000) {
            $miles = intdiv($n, 1000);
            $resto = $n % 1000;

            return ($miles === 1 ? 'MIL' : self::centenas($miles) . ' MIL') . ($resto ? ' ' . self::centenas($resto) : '');
        }

        return self::centenas($n);
    }

    private static function centenas(int $n): string
    {
        if ($n === 100) {
            return 'CIEN';
        }
        $partes = [];
        if ($n >= 100) {
            $partes[] = self::CENTENAS[intdiv($n, 100)];
            $n %= 100;
        }
        if ($n >= 30) {
            $d = intdiv($n, 10);
            $u = $n % 10;
            $partes[] = self::DECENAS[$d] . ($u ? ' Y ' . self::UNIDADES[$u] : '');
        } elseif ($n > 0) {
            $partes[] = self::UNIDADES[$n];
        }

        return implode(' ', $partes);
    }
}
