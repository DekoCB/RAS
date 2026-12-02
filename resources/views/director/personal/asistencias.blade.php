@extends('layouts.mantis')

@section('title', 'Asistencias del personal | R.A.S')
@section('page-title', 'Asistencias del personal')
@section('body-class', 'role-director')

@php
    $meses = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $colores = [
        'asistio' => ['#1e9e5a', 'Asistió'], 'tarde' => ['#e8a317', 'Tardanza'], 'falta' => ['#d6342a', 'Falta'],
        'pendiente' => ['#6c8cd5', 'Pendiente'], 'feriado' => ['#8b5cf6', 'Feriado'], 'sin_clases' => ['#c9ced6', 'Sin clases'], 'fin_semana' => ['#e6e9ee', 'Fin de semana'],
    ];
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ url('css/director-dashboard.css') }}">
<style>
    .cal { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; }
    .cal-h { text-align: center; font-weight: 700; font-size: .8rem; color: #667; text-transform: uppercase; }
    .cal-d { border: 0; border-radius: 12px; padding: 10px 6px; min-height: 64px; color: #fff; font-weight: 700; text-align: left; cursor: pointer; transition: transform .15s; }
    .cal-d:hover { transform: translateY(-2px); }
    .cal-d small { display: block; font-weight: 500; opacity: .9; font-size: .7rem; }
    .cal-d.is-sel { outline: 3px solid #213095; outline-offset: 2px; }
    .cal-d.muted { color: #556; }
    @media (max-width: 600px) { .cal { gap: 4px; } .cal-d { min-height: 52px; padding: 6px 4px; } }
</style>
@endpush

@section('sidebar')
    @include('director.partials.sidebar')
@endsection

@section('content')
    @include('director.personal._tabs', ['user' => $user, 'activa' => 'asistencias'])

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-sm-4 col-md-3">
                    <label class="form-label">Mes</label>
                    <select name="mes" class="form-select">
                        @foreach ($meses as $n => $nombre)<option value="{{ $n }}" @selected($n == $mes)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-md-3">
                    <label class="form-label">Año</label>
                    <select name="anio" class="form-select">
                        @foreach (range(now()->year - 2, now()->year + 1) as $a)<option @selected($a == $anio)>{{ $a }}</option>@endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-primary">Consultar</button></div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Días asistidos</small><h4 class="mb-0">{{ $resumen['asistidos'] }}</h4></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Tardanzas</small><h4 class="mb-0 text-warning">{{ $resumen['tardanzas'] }} <small class="fs-6">({{ $resumen['minutos_tarde'] }} min)</small></h4></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Faltas</small><h4 class="mb-0 text-danger">{{ $resumen['faltas'] }}</h4></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Descuento por asistencia</small><h4 class="mb-0">S/ {{ number_format($resumen['descuento_falta'] + $resumen['descuento_tardanza'], 2) }}</h4></div></div></div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="cal mb-2">
                @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $h)<div class="cal-h">{{ $h }}</div>@endforeach
            </div>
            <div class="cal">
                @for ($i = 1; $i < $primerDia; $i++)<div></div>@endfor
                @foreach ($resumen['dias'] as $d)
                    @php [$color, $etq] = $colores[$d['estado']]; @endphp
                    <button type="button" class="cal-d {{ in_array($d['estado'], ['sin_clases', 'fin_semana']) ? 'muted' : '' }}" style="background: {{ $color }}"
                            data-dia="{{ $d['dia'] }}">
                        {{ $d['dia'] }}<small>{{ $etq }}@if (!empty($d['entrada'])) · {{ $d['entrada'] }}@endif</small>
                    </button>
                @endforeach
            </div>
            <div class="d-flex flex-wrap gap-3 mt-3 small">
                @foreach ($colores as [$color, $etq])<span><i class="d-inline-block rounded" style="width:12px;height:12px;background:{{ $color }}"></i> {{ $etq }}</span>@endforeach
            </div>
            <hr>
            <div id="detalle" class="py-2">
                <h6 class="mb-1 text-muted">Toca un día para ver el detalle.</h6>
            </div>
            <p class="small text-muted mb-0">Se compara la primera marca de entrada del día con la primera clase de su horario, más {{ \App\Services\PersonalPlanilla::config()->tolerancia_min }} minutos de tolerancia.</p>
        </div>
    </div>

    <script>
        (function () {
            var dias = @json($resumen['dias']);
            var meses = @json($meses);
            document.querySelectorAll('.cal-d').forEach(function (b) {
                b.addEventListener('click', function () {
                    document.querySelectorAll('.cal-d').forEach(function (x) { x.classList.remove('is-sel'); });
                    b.classList.add('is-sel');
                    var d = dias[parseInt(b.dataset.dia, 10) - 1];
                    document.getElementById('detalle').innerHTML =
                        '<h6 class="mb-1">Día ' + d.dia + ' de ' + meses[{{ $mes }}] + ' {{ $anio }}</h6>' +
                        '<p class="mb-0"></p>';
                    document.querySelector('#detalle p').textContent = d.detalle;
                });
            });
        })();
    </script>
@endsection
