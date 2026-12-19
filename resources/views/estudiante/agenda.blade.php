@extends('layouts.mantis')

@section('title', 'Agenda | Estudiante')
@section('page-title', 'Agenda')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <style>
        .ag-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
        @media (max-width: 991px) { .ag-layout { grid-template-columns: minmax(0, 1fr); } }
        .ag-card { background: #fff; border: 1.5px solid rgba(0,0,0,.07); border-radius: 18px; box-shadow: 0 6px 20px rgba(0,0,0,.06); }
        .ag-nav { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; border-bottom: 1px solid #eceef8; }
        .ag-nav h3 { margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f1742; text-transform: capitalize; }
        .ag-nav a { display: inline-flex; align-items: center; gap: 4px; text-decoration: none; font-weight: 700; font-size: .85rem; color: #1d2a7a; padding: 6px 12px; border-radius: 10px; background: #eef0fa; }
        .ag-nav a:hover { background: #0f1742; color: #fff; }
        .ag-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); }
        .ag-dow { text-align: center; padding: 8px 0; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #6b7194; background: #f6f7fc; }
        .ag-day { min-height: 98px; border-top: 1px solid #eceef8; border-right: 1px solid #eceef8; padding: 6px; position: relative; }
        .ag-day:nth-child(7n) { border-right: 0; }
        .ag-day.is-out { background: #fafbfe; }
        .ag-day.is-out .ag-num { color: #c3c7de; }
        .ag-day.is-weekend .ag-num { color: #e83222; }
        .ag-num { font-size: .8rem; font-weight: 800; color: #161a33; }
        .ag-day.is-today .ag-num { background: #0f1742; color: #fff; border-radius: 999px; padding: 1px 8px; }
        .ag-ev { display: block; margin-top: 3px; padding: 2px 6px; border-radius: 6px; color: #fff; font-size: .68rem; font-weight: 700; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: help; }
        .ag-side h4 { font-size: .95rem; font-weight: 800; color: #0f1742; margin: 0; padding: 14px 18px 8px; }
        .ag-item { display: flex; gap: 12px; padding: 10px 18px; border-top: 1px solid #eceef8; align-items: flex-start; }
        .ag-date { flex: 0 0 48px; text-align: center; border-radius: 10px; color: #fff; padding: 4px 0; line-height: 1.1; }
        .ag-date b { display: block; font-size: 1.15rem; }
        .ag-date small { font-size: .62rem; text-transform: uppercase; letter-spacing: .05em; font-weight: 700; }
        .ag-item strong { display: block; font-size: .88rem; color: #161a33; }
        .ag-item span { font-size: .76rem; color: #6b7194; }
        .ag-legend { display: flex; flex-wrap: wrap; gap: 10px; padding: 12px 18px; border-top: 1px solid #eceef8; font-size: .74rem; color: #6b7194; }
        .ag-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 4px; vertical-align: -1px; }
        @media (max-width: 575px) { .ag-day { min-height: 70px; padding: 3px; } .ag-ev { font-size: .6rem; padding: 1px 3px; } }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
    @php
        $prev = $mes->copy()->subMonth()->format('Y-m');
        $next = $mes->copy()->addMonth()->format('Y-m');
        $hoy = \Illuminate\Support\Carbon::today();
        $primerDia = $inicio->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
        $ultimoDia = $fin->copy()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
        $dias = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    @endphp

    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}"><i data-feather="arrow-left"></i> Volver al panel</a>

    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon"><i data-feather="calendar"></i></div>
            <div>
                <h1 class="est-module-hero__title">Agenda escolar</h1>
                <p class="est-module-hero__sub">Feriados, festividades, actividades, citaciones y vencimientos de pago.</p>
            </div>
        </div>
    </div>

    <div class="ag-layout">
        <div class="ag-card">
            <div class="ag-nav">
                <a href="{{ route('estudiante.agenda', ['mes' => $prev]) }}"><i data-feather="chevron-left" style="width:14px;height:14px;"></i> Anterior</a>
                <h3>{{ $mes->translatedFormat('F Y') }}</h3>
                <a href="{{ route('estudiante.agenda', ['mes' => $next]) }}">Siguiente <i data-feather="chevron-right" style="width:14px;height:14px;"></i></a>
            </div>
            <div class="ag-grid">
                @foreach ($dias as $d)<div class="ag-dow">{{ $d }}</div>@endforeach
                @for ($dia = $primerDia->copy(); $dia->lte($ultimoDia); $dia->addDay())
                    @php
                        $clave = $dia->toDateString();
                        $fuera = $dia->month !== $mes->month;
                    @endphp
                    <div class="ag-day {{ $fuera ? 'is-out' : '' }} {{ $dia->isWeekend() ? 'is-weekend' : '' }} {{ $dia->isSameDay($hoy) ? 'is-today' : '' }}">
                        <span class="ag-num">{{ $dia->day }}</span>
                        @foreach (($eventos[$clave] ?? []) as $e)
                            <span class="ag-ev" style="background: {{ $e['color'] }}" title="{{ $e['tipo'] }}: {{ $e['titulo'] }}@if ($e['detalle']) — {{ $e['detalle'] }}@endif">{{ $e['titulo'] }}</span>
                        @endforeach
                    </div>
                @endfor
            </div>
            <div class="ag-legend">
                <span><i style="background:#e83222"></i>Feriado / pago</span>
                <span><i style="background:#f59e0b"></i>Festividad</span>
                <span><i style="background:#1d2a7a"></i>Actividad / citación</span>
                <span><i style="background:#0f766e"></i>Comunicado</span>
            </div>
        </div>

        <div class="ag-card ag-side">
            <h4>Próximos eventos</h4>
            @forelse ($proximos as $p)
                <div class="ag-item">
                    <div class="ag-date" style="background: {{ $p->colorTipo() }}">
                        <b>{{ $p->fecha_evento->format('d') }}</b><small>{{ $p->fecha_evento->translatedFormat('M') }}</small>
                    </div>
                    <div>
                        <strong>{{ $p->titulo }}</strong>
                        <span>{{ $p->etiquetaTipo() }} · {{ $p->fecha_evento->translatedFormat('l') }}@if ($p->horario()) · {{ $p->horario() }}@endif</span>
                    </div>
                </div>
            @empty
                <div class="ag-item"><span>No hay eventos próximos.</span></div>
            @endforelse
        </div>
    </div>
@endsection
