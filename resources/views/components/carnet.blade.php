@props([
    'tipo' => 'ESTUDIANTE',
    'apellidos' => '',
    'nombres' => '',
    'foto' => null,
    'lineas' => [],
    'codigo' => null,
    'qr' => null,
    'anio' => null,
    'color' => '#e83222',
])
@php
    $anio ??= now()->year;
    $inicial = strtoupper(mb_substr(trim($nombres ?: $apellidos ?: 'R'), 0, 1));
    if (!$qr && $codigo) {
        try {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(0)->generate($codigo);
            $qr = 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (\Throwable $e) {
            $qr = null;
        }
    }
@endphp

{{-- Carnet vertical tamano tarjeta CR80 (54 x 86 mm) --}}
<div {{ $attributes->class(['ras-carnet']) }} style="--ras-acento: {{ $color }}">
    <div class="ras-carnet__top">
        <img src="{{ url('images/logo-ras.png') }}" alt="R.A.S">
        <div>
            <strong>REAL AMERICAN SCHOOL</strong>
            <small>Disciplina, Honor y Lealtad</small>
        </div>
    </div>

    <div class="ras-carnet__foto">
        @if ($foto)
            <img src="{{ $foto }}" alt="{{ trim($nombres . ' ' . $apellidos) }}">
        @else
            <span>{{ $inicial }}</span>
        @endif
    </div>

    <span class="ras-carnet__tipo">{{ strtoupper($tipo) }}</span>

    <div class="ras-carnet__nombre">
        <b>{{ $apellidos }}</b>
        <span>{{ $nombres }}</span>
    </div>

    <dl class="ras-carnet__datos">
        @foreach ($lineas as [$etiqueta, $valor])
            @if ($valor !== null && $valor !== '')
                <div><dt>{{ $etiqueta }}</dt><dd>{{ $valor }}</dd></div>
            @endif
        @endforeach
    </dl>

    <div class="ras-carnet__qr">
        @if ($qr)
            <img src="{{ $qr }}" alt="QR {{ $codigo }}">
        @else
            <span>Sin QR</span>
        @endif
        @if ($codigo)<code>{{ $codigo }}</code>@endif
    </div>

    <div class="ras-carnet__pie">Año escolar {{ $anio }}</div>
</div>

@once
    <style>
        .ras-carnet {
            --ras-azul: #0f1742;
            width: 54mm; height: 86mm; box-sizing: border-box; position: relative; overflow: hidden;
            display: flex; flex-direction: column; align-items: center; text-align: center;
            background: #fff; border: .2mm solid #cfd4ea; border-radius: 3.5mm;
            box-shadow: 0 8px 24px rgba(15, 23, 66, .22);
            font-family: 'Segoe UI', Arial, sans-serif; color: #161a33;
            -webkit-print-color-adjust: exact; print-color-adjust: exact; break-inside: avoid; page-break-inside: avoid;
        }
        .ras-carnet__top {
            width: 100%; box-sizing: border-box; padding: 2.4mm 3mm 6mm; display: flex; align-items: center; gap: 1.8mm; color: #fff; text-align: left;
            background: linear-gradient(160deg, #0f1742 0%, #1d2a7a 100%);
        }
        .ras-carnet__top img { width: 9mm; height: 9mm; background: #fff; border-radius: 50%; padding: .6mm; object-fit: contain; flex: 0 0 9mm; }
        .ras-carnet__top strong { display: block; font-size: 2.55mm; letter-spacing: .15mm; line-height: 1.1; }
        .ras-carnet__top small { display: block; font-size: 1.7mm; color: #cfd5f5; margin-top: .4mm; }
        .ras-carnet__foto {
            width: 23mm; height: 28mm; margin-top: -4mm; border-radius: 2mm; background: #eef0fa; border: .8mm solid #fff;
            box-shadow: 0 0 0 .3mm var(--ras-acento), 0 2mm 4mm rgba(15, 23, 66, .2); overflow: hidden; display: grid; place-items: center; position: relative; z-index: 1;
            color: #1d2a7a; font-size: 11mm; font-weight: 800;
        }
        .ras-carnet__foto img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ras-carnet__tipo { margin-top: 1.8mm; background: var(--ras-acento); color: #fff; font-size: 2.1mm; font-weight: 800; letter-spacing: .4mm; padding: .5mm 2.8mm; border-radius: 10mm; }
        .ras-carnet__nombre { margin-top: 1.4mm; padding: 0 2.5mm; line-height: 1.15; }
        .ras-carnet__nombre b { display: block; font-size: 3mm; text-transform: uppercase; color: var(--ras-azul); }
        .ras-carnet__nombre span { display: block; font-size: 2.7mm; margin-top: .3mm; }
        .ras-carnet__datos { margin: 1.4mm 0 0; width: 100%; box-sizing: border-box; padding: 0 4mm; display: grid; gap: .5mm; }
        .ras-carnet__datos div { display: flex; justify-content: space-between; gap: 2mm; font-size: 2.1mm; border-bottom: .15mm dotted #cfd4ea; padding-bottom: .3mm; }
        .ras-carnet__datos dt { font-weight: 700; color: #5b6182; margin: 0; }
        .ras-carnet__datos dd { margin: 0; font-weight: 700; color: var(--ras-azul); text-align: right; }
        .ras-carnet__qr { margin-top: auto; margin-bottom: 1mm; display: grid; justify-items: center; gap: .6mm; }
        .ras-carnet__qr img { width: 17mm; height: 17mm; display: block; }
        .ras-carnet__qr code { font-size: 1.9mm; font-weight: 700; color: var(--ras-azul); letter-spacing: .1mm; }
        .ras-carnet__qr span { font-size: 2mm; color: #9ca3af; }
        .ras-carnet__pie { width: 100%; padding: .9mm 0; font-size: 1.8mm; font-weight: 700; color: #fff; background: linear-gradient(90deg, #0f1742, var(--ras-acento)); letter-spacing: .2mm; }
        /* En pantalla el carnet individual se ve grande; al imprimir vuelve a su tamano real */
        @media screen { .carnet-zoom { zoom: 1.9; } }
        @media print { .ras-carnet { box-shadow: none; } .carnet-zoom { zoom: 1; } }
    </style>
@endonce
