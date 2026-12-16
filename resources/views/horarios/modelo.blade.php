<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Horario | R.A.S</title>
    <style>
        @page { size: letter landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; background: #eef0f6; }
        .barra { position: sticky; top: 0; background: #002060; color: #fff; padding: 10px 18px; display: flex; gap: 12px; align-items: center; }
        .barra button { background: #fc0000; color: #fff; border: 0; border-radius: 8px; padding: 8px 18px; font-weight: 700; cursor: pointer; }
        .hoja { background: #fff; width: 100%; max-width: 1100px; margin: 16px auto; padding: 18px 22px; page-break-after: always; break-after: page; }
        .hoja:last-child { page-break-after: auto; break-after: auto; }
        .cab { text-align: center; margin-bottom: 8px; }
        .cab img { height: 54px; }
        .cab h1 { margin: 4px 0 0; font-size: 22px; letter-spacing: .04em; color: #002060; }
        .cab h2 { margin: 2px 0 0; font-size: 15px; }
        .cab p { margin: 2px 0 0; font-size: 12px; color: #444; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #7f7f7f; padding: 5px 6px; text-align: center; vertical-align: middle; font-size: 11px; font-weight: 700; }
        th { background: #002060; color: #fff; font-size: 12px; }
        td.hora { background: #002060; color: #fff; width: 13%; font-size: 10.5px; }
        td.recreo { background: #f2f2f2; letter-spacing: .12em; }
        td small { display: block; font-weight: 400; font-size: 9.5px; color: #333; margin-top: 2px; }
        .docente th, .docente td.hora { background: #dbe5f1; color: #111; }
        .docente td.recreo { background: #66ffff; }
        .vacio { text-align: center; padding: 40px; color: #666; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @media print { body { background: #fff; } .barra { display: none; } .hoja { margin: 0; padding: 0; max-width: none; } }
    </style>
</head>
<body>
    <div class="barra"><strong>Vista de impresión</strong><button type="button" onclick="window.print()">Imprimir</button><span style="font-size:12px;opacity:.8">Tamaño carta, horizontal. Cada cuadro sale en su propia hoja.</span></div>
    @forelse ($hojas as $h)
        <section class="hoja {{ $h['tema'] === 'docente' ? 'docente' : '' }}">
            <div class="cab">
                <img src="{{ url('images/logo-ras.png') }}" alt="R.A.S">
                <h1>{{ $h['titulo'] }}</h1>
                @if ($h['subtitulo'])<h2>{{ $h['subtitulo'] }}</h2>@endif
                @if (! empty($h['detalle']))<p>{{ $h['detalle'] }}</p>@endif
            </div>
            <table>
                <thead><tr><th>HORA</th>@foreach ($dias as $d)<th>{{ $d }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach ($h['filas'] as $f)
                    <tr>
                        <td class="hora">{{ $f['hora'] }}</td>
                        @if ($f['recreo'])
                            <td class="recreo" colspan="5">RECREO</td>
                        @else
                            @foreach (array_keys($dias) as $dia)
                                <td>
                                    @foreach ($f['celdas'][$dia] ?? [] as $c)
                                        {{ $c['texto'] }}@if (! empty($c['sub']))<small>{{ $c['sub'] }}</small>@endif
                                        @if (! $loop->last)<br>@endif
                                    @endforeach
                                </td>
                            @endforeach
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <div class="hoja vacio">No hay horarios registrados para los filtros elegidos.</div>
    @endforelse
    @if (request()->boolean('auto') && count($hojas))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>@endif
</body>
</html>
