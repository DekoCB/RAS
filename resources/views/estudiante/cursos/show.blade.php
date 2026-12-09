@extends('layouts.mantis')

@section('title', $curso->nombre . ' | Mis cursos')
@section('page-title', $curso->nombre)
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
    <link rel="stylesheet" href="{{ url('css/registro-auxiliar.css') }}?v={{ filemtime(public_path('css/registro-auxiliar.css')) }}">
    <style>
        table.ra tr.yo td { background: #fff7d6 !important; }
        table.ra tr.yo td.nom { box-shadow: inset 4px 0 0 #fc0000, 4px 0 8px rgba(15, 23, 66, .06); }
        .mc-mio { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; padding: 0 26px 18px; }
        .mc-mio div { background: #eef1fb; border-radius: 14px; padding: 12px 16px; }
        .mc-mio small { display: block; color: #5b6182; font-weight: 700; font-size: .72rem; letter-spacing: .05em; text-transform: uppercase; }
        .mc-mio b { font-size: 1.5rem; color: #0f1742; }
        html[data-bs-theme="dark"] .mc-mio div { background: #1d2670; } html[data-bs-theme="dark"] .mc-mio b { color: #fff; } html[data-bs-theme="dark"] .mc-mio small { color: #b9c2ee; }
        html[data-bs-theme="dark"] table.ra tr.yo td { background: #3a3500 !important; }
    </style>
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@section('content')
@php
    $romano = \App\Services\RegistroAuxiliar::BIMESTRES;
    $est = $r['estructura'];
    $sum = $r['resumen'];
    $letra = fn ($n) => \App\Services\RegistroAuxiliar::letra($n);
    $q = fn (array $x = []) => array_merge(['bimestre' => $bimestre, 'mes' => $mes ?: null], $x);
@endphp

<div class="ra-wrap">
    <div class="ra-card">
        <div class="ra-head">
            <div>
                <h4><i data-feather="book-open"></i> {{ $curso->nombre }} · {{ $seccion->grado->nombre }} "{{ $seccion->nombre }}"</h4>
                <p>Docente: <b>{{ $r['docente'] ?: 'Por asignar' }}</b> · Tu fila aparece resaltada entre las de tus compañeros.</p>
            </div>
            <a href="{{ route('estudiante.cursos.index') }}" class="ra-btn claro">← Mis cursos</a>
        </div>
        <form class="ra-filtros" method="GET" action="{{ route('estudiante.cursos.show', $curso) }}">
            <div>
                <label for="bim">Bimestre</label>
                <select name="bimestre" id="bim" onchange="this.form.submit()">
                    @foreach ($romano as $n => $rom)<option value="{{ $n }}" @selected($bimestre === $n)>Bimestre {{ $rom }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="mes">Mes</label>
                <select name="mes" id="mes" onchange="this.form.submit()">
                    <option value="">Todos (marzo a diciembre)</option>
                    @foreach (\App\Services\RegistroAuxiliar::MESES as $n => $nom)<option value="{{ $n }}" @selected($mes === $n)>{{ $nom }}</option>@endforeach
                </select>
            </div>
        </form>

        @if ($mio)
            <div class="mc-mio">
                <div><small>Mi promedio</small><b>{{ $mio['calculo']['promedio'] ?? '—' }}</b></div>
                <div><small>Calificación</small><b>{{ $letra($mio['calculo']['promedio']) ?: '—' }}</b></div>
                <div><small>Nivel de logro</small><b style="font-size:1rem;">{{ $mio['calculo']['nivel'] ?: '—' }}</b></div>
                <div><small>Promedio de la sección</small><b>{{ $sum['promedio'] ?? '—' }}</b></div>
            </div>
        @endif

        @if ($est->isEmpty())
            <div class="ra-vacio"><p>Este curso aún no tiene competencias registradas.</p></div>
        @else
            <div class="ra-scroll">
                <table class="ra">
                    <thead>
                        <tr class="r1">
                            <th class="n" rowspan="2" style="left:0;">N.º</th>
                            <th class="nom" rowspan="2" style="left:42px;">Apellidos y nombres</th>
                            @foreach ($est as $comp)
                                <th class="comp" colspan="{{ $comp->capacidades->count() + 1 }}">{{ $loop->iteration }}.ª competencia · {{ $comp->nombre }}</th>
                            @endforeach
                            <th rowspan="2" class="logro-h" style="width:90px;"><span style="writing-mode:horizontal-tb;transform:none;">Promedio<br>Bim. {{ $romano[$bimestre] }}</span></th>
                            <th rowspan="2" class="logro-h" style="width:130px;"><span style="writing-mode:horizontal-tb;transform:none;">Nivel de logro</span></th>
                            <th rowspan="2" class="logro-h" style="width:80px;"><span style="writing-mode:horizontal-tb;transform:none;">Calif.</span></th>
                        </tr>
                        <tr class="r2">
                            @foreach ($est as $comp)
                                @foreach ($comp->capacidades as $cap)<th class="cap" title="{{ $cap->nombre }}"><span>{{ $cap->nombre }}</span></th>@endforeach
                                <th class="logro-h"><span>Logro de la competencia</span></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($r['filas'] as $f)
                            <tr class="{{ $f['id'] === $estudiante->id ? 'yo' : '' }}">
                                <td class="n">{{ $loop->iteration }}</td>
                                <td class="nom" title="{{ $f['nombre'] }}">{{ $f['nombre'] }}{{ $f['id'] === $estudiante->id ? ' (tú)' : '' }}</td>
                                @foreach ($est as $comp)
                                    @foreach ($comp->capacidades as $cap)
                                        @php $val = $f['valores'][$cap->id] ?? null; @endphp
                                        <td class="v {{ $val !== null && $val < 11 ? 'bajo' : '' }}"><input type="text" value="{{ $val }}" disabled></td>
                                    @endforeach
                                    <td class="lg">{{ $f['calculo']['logros'][$comp->id] }}<sup>{{ $letra($f['calculo']['logros'][$comp->id]) }}</sup></td>
                                @endforeach
                                <td class="pr">{{ $f['calculo']['promedio'] }}</td>
                                <td class="nv {{ ['SATISFACTORIO' => 'nv-sat', 'EN PROCESO' => 'nv-pro', 'EN INICIO' => 'nv-ini'][$f['calculo']['nivel']] ?? '' }}">{{ $f['calculo']['nivel'] }}</td>
                                <td class="cl cl-{{ $letra($f['calculo']['promedio']) }}">{{ $letra($f['calculo']['promedio']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
