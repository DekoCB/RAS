@extends('layouts.mantis')

@section('title', 'Pagos del personal | R.A.S')
@section('page-title', 'Pagos y adelantos')
@section('body-class', 'role-director')

@php
    $meses = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $colorTipo = ['adelanto' => 'primary', 'pago' => 'success', 'prestamo' => 'warning text-dark', 'descuento' => 'secondary'];
    $soles = fn ($n) => 'S/ ' . number_format($n, 2);
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ url('css/director-dashboard.css') }}">
@endpush

@section('sidebar')
    @include('director.partials.sidebar')
@endsection

@section('content')
    @include('director.personal._tabs', ['user' => $user, 'activa' => 'pagos'])

    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Sueldo mensual</small><h4 class="mb-0">{{ $soles($resumen['sueldo']) }}</h4></div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3">
            <small class="text-muted">Descuentos</small><h4 class="mb-0 text-danger">- {{ $soles($descuentoAuto + $descuentosManuales) }}</h4>
            <small class="text-muted">Faltas {{ $soles($resumen['descuento_falta']) }} · Tardanzas {{ $soles($resumen['descuento_tardanza']) }}@if ($descuentosManuales) · Otros {{ $soles($descuentosManuales) }}@endif</small>
        </div></div></div>
        <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><small class="text-muted">Abonos (adelantos, pagos, préstamos)</small><h4 class="mb-0">{{ $soles($abonos) }}</h4></div></div></div>
        <div class="col-6 col-lg-3"><div class="card {{ $saldo < 0 ? 'border-danger' : 'border-success' }}"><div class="card-body py-3">
            <small class="text-muted">{{ $saldo < 0 ? 'Pagado de más (a descontar)' : 'Saldo por pagar' }}</small>
            <h4 class="mb-0 {{ $saldo < 0 ? 'text-danger' : 'text-success' }}">{{ $soles(abs($saldo)) }}</h4>
        </div></div></div>
    </div>
    <p class="small text-muted">Mes de {{ $meses[$mes] }} {{ $anio }}: {{ $resumen['faltas'] }} falta(s) y {{ $resumen['tardanzas'] }} tardanza(s) ({{ $resumen['minutos_tarde'] }} min) según su asistencia contra su horario.
        <a href="{{ route('director.personal.asistencias', [$user, 'mes' => $mes, 'anio' => $anio]) }}">Ver calendario</a></p>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">Registrar movimiento</h6></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('director.personal.pagos.guardar', $user) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-6 col-md-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ now()->toDateString() }}" required></div>
                        <div class="col-6 col-md-3"><label class="form-label">Tipo</label>
                            <select name="tipo" class="form-select">@foreach ($tipos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div class="col-6 col-md-3"><label class="form-label">Monto (S/)</label><input type="number" step="0.01" min="0.01" name="monto" class="form-control" required></div>
                        <div class="col-6 col-md-3"><label class="form-label">Caja / método</label>
                            <select name="metodo_pago" class="form-select">@foreach ($metodos as $m)<option>{{ $m }}</option>@endforeach</select></div>
                        <div class="col-md-9"><label class="form-label">Detalle</label><input name="detalle" class="form-control" maxlength="255"></div>
                        <div class="col-md-3"><button class="btn btn-primary w-100">Agregar</button></div>
                    </form>
                    <small class="text-muted d-block mt-2">Adelantos, pagos y préstamos también se registran como egreso de salarios en Finanzas. Los descuentos solo restan del sueldo.</small>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <form method="GET" class="row g-2 align-items-end">
                        <div class="col-6 col-md-4"><label class="form-label mb-0 small">Desde</label><input type="date" name="fecha1" class="form-control form-control-sm" value="{{ $inicio->toDateString() }}"></div>
                        <div class="col-6 col-md-4"><label class="form-label mb-0 small">Hasta</label><input type="date" name="fecha2" class="form-control form-control-sm" value="{{ $fin->toDateString() }}"></div>
                        <div class="col-auto"><button class="btn btn-sm btn-primary">Filtrar</button></div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th></th><th>Fecha</th><th>Tipo</th><th>Detalle</th><th>Caja</th><th class="text-end">Monto</th></tr></thead>
                        <tbody>
                        @forelse ($movimientos as $m)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ route('director.personal.pagos.eliminar', [$user, $m->id]) }}" onsubmit="return confirm('¿Eliminar este movimiento?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Eliminar">×</button>
                                    </form>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($m->fecha)->format('d/m/Y') }}</td>
                                <td><span class="badge bg-{{ $colorTipo[$m->tipo] }}">{{ $tipos[$m->tipo] }}</span></td>
                                <td>{{ $m->detalle }}</td>
                                <td>{{ $m->tipo === 'descuento' ? '—' : $m->metodo_pago }}</td>
                                <td class="text-end fw-bold">{{ $soles($m->monto) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No hay movimientos en estas fechas.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h6 class="mb-0">Reglas de descuento</h6></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('director.personal.config') }}" class="vstack gap-2">
                        @csrf
                        <div><label class="form-label mb-0">Tolerancia de ingreso (min)</label><input type="number" name="tolerancia_min" class="form-control" value="{{ $config->tolerancia_min }}" min="0" max="120"></div>
                        <div><label class="form-label mb-0">Días del mes para el cálculo</label><input type="number" name="dias_mes" class="form-control" value="{{ $config->dias_mes }}" min="20" max="31"></div>
                        <div><label class="form-label mb-0">Horas de trabajo por día</label><input type="number" step="0.5" name="horas_dia" class="form-control" value="{{ $config->horas_dia }}" min="1" max="12"></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="descontar_falta" value="1" id="df" @checked($config->descontar_falta)><label class="form-check-label" for="df">Descontar faltas</label></div>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="descontar_tardanza" value="1" id="dt" @checked($config->descontar_tardanza)><label class="form-check-label" for="dt">Descontar tardanzas</label></div>
                        <button class="btn btn-outline-primary">Guardar reglas</button>
                    </form>
                    <hr>
                    <p class="small text-muted mb-0">
                        <strong>Falta</strong>: sueldo ÷ {{ $config->dias_mes }} días.<br>
                        <strong>Tardanza</strong>: minutos de atraso (desde su primera clase) × sueldo ÷ {{ $config->dias_mes }} ÷ {{ $config->horas_dia }} h ÷ 60. Solo si pasa los {{ $config->tolerancia_min }} min de tolerancia.<br>
                        Estas reglas valen para todo el personal.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
