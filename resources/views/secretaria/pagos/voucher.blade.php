@php
    $rp = auth()->check() && auth()->user()->hasRole('SuperAdmin') ? 'admin-sistema.' : 'secretaria.';
    $afterPrintUrl = session('voucher_after_print_url') ?? route($rp . 'pagos.create');
    $desdeWizard = session()->has('voucher_after_print_url');

    // Formato de impresion: 80 mm (impresora termica EPSON TM-T20II) o A4/Carta
    $formato = request('formato') === 'a4' ? 'a4' : '80';
    $inst = \App\Models\Institucion::first();
    $razon = $inst?->razon_social ?: 'ASOC. EDUCATIVA REAL AMERICAN SCHOOL';
    $resoluciones = array_filter(explode('|', (string) ($inst?->resoluciones ?? '')));
    $direccionRecibo = 'Av. Normal N° 545 - Plaza Las Mercedes';

    $deudasVoucher = $pago->deudas
        ->sortBy(function ($d) {
            $fecha = $d->fecha_vencimiento ? (string) $d->fecha_vencimiento : '0000-00-00';
            return sprintf('%d-%s-%010d', $d->fecha_vencimiento ? 1 : 0, $fecha, (int) $d->id);
        })->values();
    $total = (float) $deudasVoucher->sum(fn ($d) => (float) ($d->pivot->monto_aplicado ?? 0));
    $total = $total > 0 ? $total : (float) $pago->monto;

    $matricula = $deudasVoucher->first()?->matricula;
    $estudiante = $matricula?->estudiante;
    $nivel = strtoupper($matricula?->grado?->nivel ?? '');
    preg_match('/\d+/', (string) ($matricula?->grado?->nombre ?? ''), $g);
    $gradoNumero = $g[0] ?? '-';
    $seccion = $matricula?->seccion?->nombre ?? '-';

    $fecha = $pago->fecha_pago ?? now();
    $hora = $pago->created_at ?? now();
    $horaTxt = $hora->format('h:i') . ' ' . ($hora->format('a') === 'am' ? 'a. m.' : 'p. m.');
    $numero = '0001 ' . str_pad((string) $pago->id, 7, '0', STR_PAD_LEFT);

    $metodoLabels = ['Efectivo' => 'Efectivo', 'Yape' => 'Yape', 'Plin' => 'Plin', 'Transferencia' => 'Transferencia', 'Tarjeta' => 'Tarjeta', 'BancoNacion' => 'Banco de la Nación', 'Otro' => 'Otro'];
    $metodos = $pago->metodos_decoded;
    $pagoCon = collect($metodos)->map(fn ($m) => $metodoLabels[$m['metodo']] ?? $m['metodo'])->implode(' + ') ?: $pago->metodo_display;
    $cajero = $pago->registradoPor->name ?? 'Sistema';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo de ingreso {{ $numero }}</title>
    <style>
        @if ($formato === '80')
            /* Rollo de 80 mm (EPSON TM-T20II): ancho util 72 mm; el alto lo da el papel elegido en la impresora */
            @page { margin: 0; }
            body { width: 72mm; margin: 0 auto; padding: 3mm 0; font-size: 11.5px; }
        @else
            @page { size: A4; margin: 12mm; }
            body { width: 120mm; margin: 0 auto; padding: 8mm 0; font-size: 13px; }
        @endif
        * { box-sizing: border-box; }
        body { font-family: 'Courier New', Courier, monospace; color: #000; line-height: 1.3; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; } .u { text-transform: uppercase; }
        .logo { width: 17mm; height: 17mm; object-fit: contain; display: block; margin: 0 auto 1mm; }
        .sep { border-top: 1px dashed #000; margin: 6px 0; }
        .fila { display: flex; justify-content: space-between; gap: 6px; }
        .titulo { font-size: 1.15em; font-weight: bold; letter-spacing: .5px; margin: 6px 0 2px; }
        .num { font-size: 1.25em; font-weight: bold; margin: 2px 0 4px; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: .95em; padding-bottom: 2px; }
        th:last-child, td:last-child { text-align: right; white-space: nowrap; }
        td { padding: 2px 0; vertical-align: top; }
        .barra { font-family: Arial, sans-serif; text-align: center; margin: 8px 0 4px; }
        .barra a, .barra button { display: inline-block; margin: 2px; padding: 6px 12px; background: #1e293b; color: #fff; border: 0; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 12px; cursor: pointer; }
        .barra a.activo { background: #e83222; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <script>
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
        window.onafterprint = function () { window.location.href = '{{ $afterPrintUrl }}'; };
    </script>

    <div class="no-print barra">
        <a href="{{ request()->fullUrlWithQuery(['formato' => '80']) }}" class="{{ $formato === '80' ? 'activo' : '' }}">Imprimir 80 mm</a>
        <a href="{{ request()->fullUrlWithQuery(['formato' => 'a4']) }}" class="{{ $formato === 'a4' ? 'activo' : '' }}">Imprimir A4</a>
        <a href="{{ $afterPrintUrl }}" style="background:#64748b;">{{ $desdeWizard ? '← Ir a Matrículas' : '← Volver' }}</a>
        <div style="font-size:10px;color:#555;margin-top:2px;">Impresora: EPSON TM-T20II (papel de 80 mm)</div>
    </div>

    <div class="c">
        <x-brand-logo class="logo" alt="R.A.S" />
        <div class="b u">{{ $razon }}</div>
        @foreach ($resoluciones as $rd)<div>{{ $rd }}</div>@endforeach
        <div>{{ $direccionRecibo }}</div>
    </div>

    <div class="sep"></div>
    <div class="c titulo">RECIBO DE INGRESO</div>
    <div class="c num">{{ $numero }}</div>
    <div class="fila" style="margin-top:4px;"><span><b>FECHA:</b> {{ $fecha->format('d/m/Y') }}</span><span><b>HORA:</b> {{ $horaTxt }}</span></div>
    <div class="sep"></div>

    @if ($estudiante)
        <div class="c b">ESTUDIANTE</div>
        <div class="c u">{{ $estudiante->apellidos }}, {{ $estudiante->nombres }}</div>
        <div class="fila" style="margin-top:3px;"><span><b>Nivel:</b> {{ $nivel }}</span><span><b>Grado:</b> {{ $gradoNumero }}</span><span><b>Sección:</b> {{ $seccion }}</span></div>
        <div class="sep"></div>
    @endif

    <table>
        <thead><tr><th>DETALLE</th><th>IMPORTE</th></tr></thead>
        <tbody>
            @foreach ($deudasVoucher as $d)
                @php
                    $detalle = trim((string) ($d->periodo ?? '')) ?: ($d->concepto->nombre ?? 'Pago');
                @endphp
                <tr>
                    <td class="u">{{ $detalle }}</td>
                    <td>{{ number_format((float) ($d->pivot->monto_aplicado ?? 0), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="sep"></div>
    <div class="fila b" style="font-size:1.1em;"><span>Importe Total S/</span><span>{{ number_format($total, 2) }}</span></div>
    <div class="sep"></div>
    <div class="u">SON: {{ \App\Support\NumeroALetras::soles($total) }}</div>
    <div class="sep"></div>
    <div class="u"><b>PAGÓ:</b> {{ $pagoCon }}</div>
    @foreach ($metodos as $met)
        @if (count($metodos) > 1 || !empty($met['op']))
            <div style="font-size:.9em;">&nbsp;&nbsp;{{ $metodoLabels[$met['metodo']] ?? $met['metodo'] }}: S/ {{ number_format($met['monto'], 2) }}{{ !empty($met['op']) ? ' · Op. ' . $met['op'] : '' }}</div>
        @endif
    @endforeach
    <div class="u"><b>LO ATENDIÓ:</b> {{ $cajero }}</div>
    <div class="sep"></div>
    <div class="c" style="font-size:.85em;">* NO SE ACEPTAN DEVOLUCIONES *</div>
</body>
</html>
