@php
    $inst = \App\Models\Institucion::first();
    $nombre = strtoupper($inst?->nombre ?: 'Real American School');
    $fecha = $venta->fecha_venta;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de venta {{ $venta->voucher_codigo }}</title>
    <style>
        /* Rollo de 80 mm (EPSON TM-T20II): ancho util 72 mm. No se fuerza el alto de pagina: se usa el papel elegido en la impresora. */
        @page { margin: 0; }
        * { box-sizing: border-box; }
        html, body { background: #fff; margin: 0; }
        body { width: 72mm; margin: 0 auto; padding: 3mm 0; font-family: 'Courier New', Courier, monospace; font-size: 12px; line-height: 1.3; color: #000; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        .logo { width: 16mm; height: 16mm; object-fit: contain; display: block; margin: 0 auto 1mm; }
        .sep { border-top: 1px dashed #000; margin: 6px 0; }
        .fila { display: flex; justify-content: space-between; gap: 6px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding-bottom: 2px; }
        th:last-child, td:last-child { text-align: right; white-space: nowrap; }
        td { padding: 2px 0; vertical-align: top; }
        .barra { font-family: Arial, sans-serif; text-align: center; margin: 8px 0 4px; }
        .barra a, .barra button { display: inline-block; margin: 2px; padding: 6px 12px; background: #1e293b; color: #fff; border: 0; border-radius: 6px; text-decoration: none; font-weight: 700; font-size: 12px; cursor: pointer; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <div class="no-print barra">
        <button type="button" onclick="window.print()">Imprimir</button>
        <a href="{{ route('secretaria.productos.index') }}" style="background:#64748b;">← Volver</a>
    </div>

    <div class="c">
        <img class="logo" src="{{ url('images/logo-ras.png') }}" alt="">
        <div class="b">{{ $nombre }}</div>
        @if ($inst?->direccion)<div>{{ $inst->direccion }}</div>@endif
        <div class="b" style="margin-top:6px;">TICKET DE VENTA</div>
        <div class="b">{{ $venta->voucher_codigo }}</div>
    </div>
    <div class="sep"></div>
    <div>Fecha: {{ $fecha->format('d/m/Y h:i A') }}</div>
    <div>Cliente: {{ $venta->comprador_nombre ?? 'No registrado' }}</div>
    @if ($venta->comprador_documento)<div>Doc.: {{ $venta->comprador_documento }}</div>@endif
    @if ($venta->tipo_comprador === 'alumno' && $venta->estudiante)<div>Alumno: {{ $venta->estudiante->apellidos }}, {{ $venta->estudiante->nombres }}</div>@endif
    <div class="sep"></div>
    <table>
        <thead><tr><th>Cant. Descripción</th><th>Importe</th></tr></thead>
        <tbody>
            @foreach ($venta->detalles as $d)
                <tr><td>{{ $d->cantidad }} x {{ $d->producto->nombre ?? '-' }}<br>&nbsp;&nbsp;&nbsp;S/ {{ number_format((float) $d->precio_unitario, 2) }}</td><td>{{ number_format((float) $d->subtotal, 2) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <div class="sep"></div>
    <div class="fila b" style="font-size:1.1em;"><span>TOTAL S/</span><span>{{ number_format((float) $venta->total, 2) }}</span></div>
    <div>Pago: {{ $venta->metodo_pago }} · {{ strtoupper($venta->estado) }}</div>
    <div>Atendió: {{ $venta->usuario->name ?? '-' }}</div>
    <div class="sep"></div>
    <div class="c">¡Gracias por su compra!</div>
    <div class="c">* NO SE ACEPTAN DEVOLUCIONES *</div>
    <div style="height:8mm"></div>

    <script>
        /* Espera a que cargue el logo antes de abrir el cuadro de impresion */
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
    </script>
</body>
</html>
