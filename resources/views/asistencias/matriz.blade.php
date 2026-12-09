@extends('layouts.mantis')

@section('title', $titulo . ' | R.A.S')
@section('page-title', $titulo)
@section('body-class', 'role-' . $cssRol)

@push('styles')
    <link rel="stylesheet" href="{{ url('css/' . $cssRol . '-dashboard.css') }}?v={{ filemtime(public_path('css/' . $cssRol . '-dashboard.css')) }}">
    <style>
        .mz-card { background: #fff; border: 1px solid #dfe6f2; border-radius: 12px; padding: 16px 20px; margin-bottom: 14px; }
        .mz-filtros { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
        .mz-filtros label { display: block; font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #3b5170; margin-bottom: 4px; }
        .mz-filtros input, .mz-filtros select { height: 38px; border: 1px solid #c9d6e6; border-radius: 8px; padding: 0 10px; background: #fff; color: #10223a; min-width: 150px; }
        .mz-btn { height: 38px; padding: 0 16px; border: 0; border-radius: 8px; background: #0d6e9c; color: #fff; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .mz-btn.claro { background: #fff; color: #10223a; border: 1px solid #c9d6e6; }
        .mz-leyenda { display: flex; flex-wrap: wrap; gap: 14px; font-size: .82rem; color: #3b5170; margin-top: 10px; align-items: center; }
        .mz-scroll { overflow: auto; max-height: 70vh; border: 1px solid #dfe6f2; border-radius: 12px; background: #fff; }
        table.mz { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; font-size: .78rem; }
        table.mz th { position: sticky; top: 0; z-index: 3; background: #e6f1f8; color: #0a3550; font-weight: 800; text-transform: uppercase; padding: 6px 8px; white-space: nowrap; border-right: 1px solid #d3e3ef; border-bottom: 1px solid #d3e3ef; }
        table.mz th.nom, table.mz td.nom { position: sticky; left: 0; z-index: 4; background: #e6f1f8; min-width: 230px; text-align: left; }
        table.mz td.nom { background: #fff; z-index: 2; font-weight: 700; color: #10223a; padding: 5px 10px; white-space: nowrap; box-shadow: 3px 0 6px rgba(15, 35, 70, .06); }
        table.mz td { text-align: center; padding: 3px 6px; border-right: 1px solid #edf2f8; border-bottom: 1px solid #edf2f8; min-width: 62px; }
        table.mz tbody tr:nth-child(even) td { background: #f7fafd; } table.mz tbody tr:nth-child(even) td.nom { background: #f7fafd; }
        table.mz td.fin { background: #f1f3f6 !important; }
        table.mz td.tot { font-weight: 800; min-width: 38px; }
        .ic { display: inline-grid; place-items: center; width: 18px; height: 18px; border-radius: 50%; font-size: 11px; font-weight: 900; color: #fff; line-height: 1; }
        .ic-P { background: #1f9d55; } .ic-T { background: #e69a00; } .ic-F { background: #e5383b; } .ic-J { background: #3b82f6; }
        .ic-W, .ic-H { color: #98a2b3; background: transparent; font-weight: 700; } .ic--no { color: #c3cbd6; background: transparent; }
        td.dim .ic { opacity: .18; }
        .mz-vacio { padding: 36px; text-align: center; color: #5b6b82; }
        html[data-bs-theme="dark"] .mz-card, html[data-bs-theme="dark"] .mz-scroll { background: #141b4a; border-color: #2a3380; }
        html[data-bs-theme="dark"] .mz-filtros label, html[data-bs-theme="dark"] .mz-leyenda { color: #b9c2ee; }
        html[data-bs-theme="dark"] .mz-filtros input, html[data-bs-theme="dark"] .mz-filtros select { background: #0f1642; color: #fff; border-color: #3a46a0; }
        html[data-bs-theme="dark"] table.mz th, html[data-bs-theme="dark"] table.mz th.nom { background: #1d2670; color: #fff; border-color: #2a3380; }
        html[data-bs-theme="dark"] table.mz td, html[data-bs-theme="dark"] table.mz td.nom { background: #141b4a; border-color: #2a3380; color: #e8ecff; }
        html[data-bs-theme="dark"] table.mz tbody tr:nth-child(even) td, html[data-bs-theme="dark"] table.mz tbody tr:nth-child(even) td.nom { background: #19225f; }
        html[data-bs-theme="dark"] table.mz td.fin { background: #10163f !important; }
    </style>
@endpush

@section('sidebar')
    @include($sidebar)
@endsection

@section('content')
@php
    $mes = ['', 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'OCT', 'NOV', 'DIC'];
    $icono = ['P' => '✓', 'T' => '◷', 'F' => '✕', 'J' => 'J', 'W' => '·', 'H' => '★', '-' => '·'];
    $nombres = ['P' => 'Puntual', 'T' => 'Tardanza', 'F' => 'Falta', 'J' => 'Justificada', 'W' => 'Fin de semana', 'H' => 'Feriado', '-' => 'Sin registro'];
    $ruta = $tipo === 'docentes' ? route('matriz.docentes') : route('matriz.alumnos');
@endphp

<div class="mz-card">
    <form method="GET" action="{{ $ruta }}" class="mz-filtros">
        @if ($tipo === 'alumnos')
            <div>
                <label>Grado y sección</label>
                <select name="seccion_id" onchange="this.form.submit()">
                    @foreach ($secciones->groupBy(fn ($s) => $s->grado->nivel) as $niv => $lista)
                        <optgroup label="{{ $niv }}">@foreach ($lista as $s)<option value="{{ $s->id }}" @selected($seccionId === $s->id)>{{ $s->grado->nombre }} "{{ $s->nombre }}"</option>@endforeach</optgroup>
                    @endforeach
                </select>
            </div>
        @endif
        <div><label>Fecha 1</label><input type="date" name="fecha1" value="{{ $desde->toDateString() }}"></div>
        <div><label>Fecha 2</label><input type="date" name="fecha2" value="{{ $hasta->toDateString() }}"></div>
        <div>
            <label>Mostrar</label>
            <select name="estado">
                <option value="">Todos</option>
                <option value="P" @selected($estado === 'P')>Puntuales</option>
                <option value="T" @selected($estado === 'T')>Con tardanza</option>
                <option value="F" @selected($estado === 'F')>Con falta</option>
            </select>
        </div>
        <div><label>Buscar</label><input type="text" name="q" value="{{ $q }}" placeholder="{{ $columna }}…"></div>
        <button class="mz-btn" type="submit">Buscar</button>
        <a class="mz-btn claro" href="{{ $ruta }}">Restablecer</a>
        @if (! empty($viejo))<a class="mz-btn claro" href="{{ $viejo }}" title="Vista anterior con horas y exportación a Excel">Vista detallada</a>@endif
    </form>
    <div class="mz-leyenda">
        <span><span class="ic ic-P">✓</span> Puntual</span><span><span class="ic ic-T">◷</span> Tardanza</span><span><span class="ic ic-F">✕</span> Falta</span>
        <span><span class="ic ic-J">J</span> Justificada</span><span>· Sin registro o fin de semana</span>
        <span>Máximo 62 días por consulta.</span>
    </div>
</div>

<div class="mz-scroll">
    @if (! $filas)
        <div class="mz-vacio">No hay {{ $tipo === 'docentes' ? 'personal' : 'alumnos' }} que coincida con el filtro.</div>
    @else
        <table class="mz">
            <thead>
                <tr>
                    <th class="nom">{{ $columna }}</th>
                    @foreach ($dias as $d)<th>{{ $d->day }} - {{ $mes[$d->month] }} - {{ $d->year }}</th>@endforeach
                    <th title="Puntuales">P</th><th title="Tardanzas">T</th><th title="Faltas">F</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $f)
                    <tr>
                        <td class="nom" title="{{ $f['nombre'] }}">{{ $f['nombre'] }}</td>
                        @foreach ($dias as $d)
                            @php $x = $f['dias'][$d->toDateString()] ?? '-'; @endphp
                            <td class="{{ in_array($x, ['W', 'H']) ? 'fin' : '' }} {{ $estado !== '' && $x !== $estado ? 'dim' : '' }}">
                                <span class="ic ic-{{ $x === '-' ? 'W ic--no' : $x }}" title="{{ $nombres[$x] }}">{{ $icono[$x] }}</span>
                            </td>
                        @endforeach
                        <td class="tot">{{ $f['p'] }}</td><td class="tot">{{ $f['t'] }}</td><td class="tot">{{ $f['f'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
