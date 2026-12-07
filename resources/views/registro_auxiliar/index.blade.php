@extends('layouts.mantis')

@section('title', 'Registro auxiliar | R.A.S')
@section('page-title', 'Registro auxiliar')
@section('body-class', auth()->user()->hasRole('SuperAdmin') ? 'role-superadmin' : (auth()->user()->hasRole('Director') ? 'role-director' : 'role-docente'))

@push('styles')
@php $cssRol = auth()->user()->hasRole('SuperAdmin') ? 'superadmin' : (auth()->user()->hasRole('Director') ? 'director' : 'docente'); @endphp
<link rel="stylesheet" href="{{ url('css/' . $cssRol . '-dashboard.css') }}?v={{ filemtime(public_path('css/' . $cssRol . '-dashboard.css')) }}">
<style>
    .ra-wrap { display: grid; gap: 18px; }
    .ra-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); }
    .ra-head { padding: 22px 26px; display: flex; flex-wrap: wrap; gap: 14px 26px; align-items: center; justify-content: space-between; }
    .ra-head h4 { margin: 0; font-weight: 800; color: #0f1742; display: flex; align-items: center; gap: 10px; }
    .ra-head p { margin: 4px 0 0; color: #5b6182; font-size: .92rem; }
    .ra-bim { display: inline-flex; gap: 6px; background: #eef1fb; padding: 5px; border-radius: 14px; }
    .ra-bim a { padding: 8px 18px; border-radius: 10px; font-weight: 800; color: #3b4470; text-decoration: none; font-size: .92rem; }
    .ra-bim a.on { background: #0f1742; color: #fff; box-shadow: 0 4px 10px rgba(15, 23, 66, .25); }
    .ra-filtros { padding: 0 26px 22px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
    .ra-filtros label { display: block; font-size: .72rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #5b6182; margin-bottom: 5px; }
    .ra-filtros select { height: 42px; min-width: 230px; border-radius: 12px; border: 1.5px solid #d4d9ee; padding: 0 12px; background: #fff; color: #0f1742; font-weight: 600; }
    .ra-btn { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 18px; border-radius: 12px; border: 0; font-weight: 800; font-size: .9rem; cursor: pointer; text-decoration: none; color: #fff; background: linear-gradient(135deg, #1d2a7a, #0f1742); }
    .ra-btn.rojo { background: linear-gradient(135deg, #ff2b2b, #d40000); }
    .ra-btn.claro { background: #eef1fb; color: #0f1742; }
    .ra-info { display: flex; flex-wrap: wrap; gap: 8px 28px; padding: 0 26px 18px; font-size: .92rem; color: #3b4470; }
    .ra-info b { color: #0f1742; }
    .ra-scroll { overflow: auto; max-height: 72vh; border-top: 1px solid #e3e7f5; }
    table.ra { border-collapse: separate; border-spacing: 0; width: max-content; min-width: 100%; font-size: .86rem; }
    table.ra th, table.ra td { border-right: 1px solid #e3e7f5; border-bottom: 1px solid #e3e7f5; padding: 0; background: #fff; }
    table.ra thead th { position: sticky; z-index: 3; background: #e8ecfb; color: #0f1742; font-weight: 800; text-align: center; padding: 8px 6px; }
    table.ra thead tr.r1 th { top: 0; }
    table.ra thead tr.r2 th { top: 40px; }
    table.ra .cap { width: 54px; min-width: 54px; height: 190px; vertical-align: bottom; padding: 8px 2px; background: #f2f4fd; }
    table.ra .cap span { writing-mode: vertical-rl; transform: rotate(180deg); display: inline-block; max-height: 170px; overflow: hidden; font-size: .74rem; font-weight: 700; line-height: 1.15; }
    table.ra .logro-h { background: #fde4e4 !important; color: #a80000; width: 64px; min-width: 64px; vertical-align: bottom; }
    table.ra .logro-h span { writing-mode: vertical-rl; transform: rotate(180deg); display: inline-block; font-size: .74rem; }
    table.ra .comp { background: #1d2a7a !important; color: #fff; font-size: .74rem; line-height: 1.2; padding: 8px 10px; text-transform: uppercase; }
    table.ra .n, table.ra .nom { position: sticky; background: #fff; z-index: 2; }
    table.ra .n { left: 0; width: 42px; min-width: 42px; text-align: center; font-weight: 700; color: #5b6182; }
    table.ra .nom { left: 42px; min-width: 250px; max-width: 250px; padding: 6px 10px; font-weight: 700; color: #0f1742; box-shadow: 4px 0 8px rgba(15, 23, 66, .06); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    table.ra thead th.n, table.ra thead th.nom { z-index: 5; }
    table.ra td.v { width: 54px; text-align: center; }
    table.ra td.v input { width: 100%; height: 34px; border: 0; background: transparent; text-align: center; font-weight: 700; color: #0f1742; outline: none; -moz-appearance: textfield; }
    table.ra td.v input::-webkit-outer-spin-button, table.ra td.v input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    table.ra td.v input:focus { background: #fff7d6; box-shadow: inset 0 0 0 2px #fc0000; }
    table.ra td.v.bajo input { color: #d40000; }
    table.ra td.v.ok input { background: #e6f7ec; }
    table.ra td.lg { text-align: center; font-weight: 800; background: #fff1f1; color: #a80000; min-width: 64px; }
    table.ra td.pr { text-align: center; font-weight: 800; min-width: 86px; background: #eef1fb; color: #0f1742; }
    table.ra td.nv { text-align: center; font-weight: 800; min-width: 130px; font-size: .74rem; letter-spacing: .03em; }
    .nv-sat { color: #0a7a3d; } .nv-pro { color: #a86a00; } .nv-ini { color: #d40000; }
    .ra-pie { padding: 22px 26px; display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; }
    .ra-pie h6 { margin: 0 0 10px; font-weight: 800; color: #0f1742; text-transform: uppercase; font-size: .78rem; letter-spacing: .08em; }
    .ra-kv { display: grid; grid-template-columns: 1fr auto auto; gap: 4px 14px; font-size: .92rem; color: #3b4470; }
    .ra-kv b { color: #0f1742; text-align: right; }
    .ra-kv i { font-style: normal; color: #8089ad; text-align: right; }
    .ra-estado { position: fixed; right: 22px; bottom: 22px; z-index: 50; background: #0f1742; color: #fff; padding: 10px 16px; border-radius: 12px; font-weight: 700; font-size: .85rem; opacity: 0; transform: translateY(10px); transition: .25s; pointer-events: none; }
    .ra-estado.on { opacity: 1; transform: none; }
    .ra-estado.err { background: #d40000; }
    .ra-vacio { padding: 44px 26px; text-align: center; color: #5b6182; }
    .ra-vacio svg { width: 44px; height: 44px; stroke: #c3cae8; margin-bottom: 10px; }
    .ra-det { padding: 0 26px 22px; }
    .ra-det summary { cursor: pointer; font-weight: 800; color: #1d2a7a; }
    .ra-det textarea { width: 100%; min-height: 220px; border-radius: 12px; border: 1.5px solid #d4d9ee; padding: 12px; font: 600 .85rem/1.5 ui-monospace, Consolas, monospace; margin-top: 10px; }
    .ra-det small { color: #5b6182; display: block; margin-top: 6px; }
    .ra-solo-print { display: none; }
    html[data-bs-theme="dark"] .ra-card { background: #141b4a; border-color: #2a3380; }
    html[data-bs-theme="dark"] .ra-head h4, html[data-bs-theme="dark"] .ra-info b, html[data-bs-theme="dark"] .ra-pie h6, html[data-bs-theme="dark"] .ra-kv b { color: #fff; }
    html[data-bs-theme="dark"] .ra-head p, html[data-bs-theme="dark"] .ra-info, html[data-bs-theme="dark"] .ra-kv, html[data-bs-theme="dark"] .ra-vacio { color: #b9c2ee; }
    html[data-bs-theme="dark"] .ra-bim { background: #1d2670; } html[data-bs-theme="dark"] .ra-bim a { color: #cfd6ff; } html[data-bs-theme="dark"] .ra-bim a.on { background: #fc0000; color: #fff; }
    html[data-bs-theme="dark"] .ra-filtros select, html[data-bs-theme="dark"] .ra-det textarea { background: #0f1642; color: #fff; border-color: #3a46a0; }
    html[data-bs-theme="dark"] .ra-filtros label { color: #b9c2ee; } html[data-bs-theme="dark"] .ra-btn.claro { background: #232d7c; color: #fff; }
    html[data-bs-theme="dark"] table.ra th, html[data-bs-theme="dark"] table.ra td { background: #141b4a; border-color: #2a3380; color: #e8ecff; }
    html[data-bs-theme="dark"] table.ra thead th { background: #1d2670; color: #fff; } html[data-bs-theme="dark"] table.ra .cap { background: #19226b; }
    html[data-bs-theme="dark"] table.ra .comp { background: #0b1144 !important; } html[data-bs-theme="dark"] table.ra .logro-h { background: #5a1420 !important; color: #ffd0d0; }
    html[data-bs-theme="dark"] table.ra td.v input, html[data-bs-theme="dark"] table.ra .nom { color: #fff; } html[data-bs-theme="dark"] table.ra td.v input:focus { background: #3a3500; }
    html[data-bs-theme="dark"] table.ra td.lg { background: #3a1822; color: #ffb4b4; } html[data-bs-theme="dark"] table.ra td.pr { background: #1d2670; color: #fff; }
    html[data-bs-theme="dark"] table.ra td.v.ok input { background: #123d2b; } html[data-bs-theme="dark"] table.ra .n, html[data-bs-theme="dark"] table.ra .nom { background: #141b4a; }
    @media print {
        .ra-noprint, .pc-sidebar, .pc-header, .ra-estado, footer { display: none !important; }
        .pc-container { margin: 0 !important; padding: 0 !important; }
        .ra-solo-print { display: block; text-align: center; margin-bottom: 8px; }
        .ra-scroll { overflow: visible; max-height: none; }
        table.ra { font-size: 8px; } table.ra .nom { max-width: 150px; min-width: 150px; position: static; } table.ra .n { position: static; }
        table.ra thead th { position: static; } table.ra td.v input { height: 18px; font-size: 8px; }
        @page { size: A4 landscape; margin: 8mm; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
@endpush

@section('sidebar')
    @include($sidebar)
@endsection

@section('content')
@php
    $romano = \App\Services\RegistroAuxiliar::BIMESTRES;
    $r = $registro;
    $q = fn (array $extra = []) => array_merge(['bimestre' => $bimestre, 'seccion_id' => $seccionId ?: null, 'curso_id' => $cursoId ?: null], $extra);
@endphp

<div class="ra-wrap">
    @if (session('status'))
        <div class="alert alert-success ra-noprint" style="border-radius:12px;margin:0;">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger ra-noprint" style="border-radius:12px;margin:0;">{{ $errors->first() }}</div>
    @endif

    <div class="ra-card ra-noprint">
        <div class="ra-head">
            <div>
                <h4><i data-feather="clipboard"></i> Registro auxiliar {{ $anio?->nombre }}</h4>
                <p>Notas por capacidad de cada curso, por bimestre, grado y sección. Cada competencia se promedia y de ahí sale el promedio del bimestre.</p>
            </div>
            <div class="ra-bim">
                @foreach ($romano as $n => $rom)
                    <a href="{{ route('registros.index', $q(['bimestre' => $n])) }}" class="{{ $bimestre === $n ? 'on' : '' }}">Bimestre {{ $rom }}</a>
                @endforeach
            </div>
        </div>

        <form class="ra-filtros" method="GET" action="{{ route('registros.index') }}" id="raForm">
            <input type="hidden" name="bimestre" value="{{ $bimestre }}">
            <div>
                <label for="raSeccion">Grado y sección</label>
                <select name="seccion_id" id="raSeccion" required>
                    <option value="">Elige…</option>
                    @foreach ($secciones->groupBy('nivel') as $nivel => $lista)
                        <optgroup label="{{ $nivel }}">
                            @foreach ($lista as $s)
                                <option value="{{ $s['id'] }}" @selected($seccionId === $s['id'])>{{ $s['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="raCurso">Curso</label>
                <select name="curso_id" id="raCurso" required></select>
            </div>
            <button class="ra-btn" type="submit"><i data-feather="search"></i> Ver registro</button>
            @if ($r)
                <a class="ra-btn claro" href="{{ route('registros.exportar', $q()) }}"><i data-feather="download"></i> Excel</a>
                <button type="button" class="ra-btn claro" onclick="window.print()"><i data-feather="printer"></i> Imprimir</button>
            @endif
        </form>
    </div>

    @if (! $r)
        <div class="ra-card ra-vacio">
            <i data-feather="clipboard" style="width:44px;height:44px;stroke:#c3cae8;"></i>
            <h5>Elige un grado, sección y curso</h5>
            <p>{{ auth()->user()->hasRole('Docente') ? 'Aquí aparecen solo los cursos que tienes asignados.' : 'Verás el registro del bimestre como lo lleva el docente.' }}</p>
        </div>
    @else
        @php
            $est = $r['estructura'];
            $sum = $r['resumen'];
        @endphp
        <div class="ra-card">
            <div class="ra-solo-print">
                <strong>INSTITUCIÓN EDUCATIVA PRIVADA "REAL AMERICAN SCHOOL"</strong><br>
                REGISTRO AUXILIAR DE {{ strtoupper($r['curso']->nombre) }} - {{ $anio->nombre }}
            </div>
            <div class="ra-head" style="padding-bottom:10px;">
                <div>
                    <h4 style="font-size:1.15rem;">{{ $r['curso']->nombre }} · {{ $r['seccion']->grado->nombre }} "{{ $r['seccion']->nombre }}" · Bimestre {{ $romano[$bimestre] }}</h4>
                </div>
                <span class="ra-noprint" style="font-weight:700;color:{{ $r['editable'] ? '#0a7a3d' : '#8089ad' }};font-size:.88rem;">
                    {{ $r['editable'] ? 'Puedes registrar notas (se guardan solas)' : 'Solo lectura' }}
                </span>
            </div>
            <div class="ra-info">
                <span>Nivel: <b>{{ $r['seccion']->grado->nivel }}</b></span>
                <span>Docente: <b>{{ $r['docente'] ?: 'Sin asignar' }}</b></span>
                <span>Estudiantes: <b>{{ count($r['filas']) }}</b></span>
                <span>Escala: <b>0 a 20</b> · Satisfactorio 17-20 · En proceso 11-16 · En inicio 0-10</span>
            </div>

            @if ($est->isEmpty())
                <div class="ra-vacio">
                    <p>Este curso aún no tiene competencias y capacidades para {{ $r['seccion']->grado->nivel }}.</p>
                    @if ($r['editable'])<p>Créalas abajo, o carga el Excel del registro auxiliar y se arman solas.</p>@endif
                </div>
            @else
                <div class="ra-scroll">
                    <table class="ra" id="raTabla" data-url="{{ route('registros.guardar') }}" data-editable="{{ $r['editable'] ? 1 : 0 }}"
                           data-seccion="{{ $r['seccion']->id }}" data-curso="{{ $r['curso']->id }}" data-bimestre="{{ $bimestre }}">
                        <thead>
                            <tr class="r1">
                                <th class="n" rowspan="2" style="left:0;">N.º</th>
                                <th class="nom" rowspan="2" style="left:42px;">Apellidos y nombres</th>
                                @foreach ($est as $comp)
                                    <th class="comp" colspan="{{ $comp->capacidades->count() + 1 }}">{{ $loop->iteration }}.ª competencia · {{ $comp->nombre }}</th>
                                @endforeach
                                <th rowspan="2" class="logro-h" style="width:90px;"><span style="writing-mode:horizontal-tb;transform:none;">Promedio<br>Bim. {{ $romano[$bimestre] }}</span></th>
                                <th rowspan="2" class="logro-h" style="width:130px;"><span style="writing-mode:horizontal-tb;transform:none;">Nivel de logro</span></th>
                            </tr>
                            <tr class="r2">
                                @foreach ($est as $comp)
                                    @foreach ($comp->capacidades as $cap)
                                        <th class="cap" title="{{ $cap->nombre }}"><span>{{ $cap->nombre }}</span></th>
                                    @endforeach
                                    <th class="logro-h"><span>Logro de la competencia</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($r['filas'] as $f)
                                <tr data-est="{{ $f['id'] }}">
                                    <td class="n">{{ $loop->iteration }}</td>
                                    <td class="nom" title="{{ $f['nombre'] }}">{{ $f['nombre'] }}</td>
                                    @foreach ($est as $comp)
                                        @foreach ($comp->capacidades as $cap)
                                            @php $val = $f['valores'][$cap->id] ?? null; @endphp
                                            <td class="v {{ $val !== null && $val < 11 ? 'bajo' : '' }}" data-comp="{{ $comp->id }}">
                                                <input type="number" min="0" max="20" step="1" inputmode="numeric" value="{{ $val }}" data-cap="{{ $cap->id }}" @disabled(! $r['editable'])>
                                            </td>
                                        @endforeach
                                        <td class="lg" data-logro="{{ $comp->id }}">{{ $f['calculo']['logros'][$comp->id] }}</td>
                                    @endforeach
                                    <td class="pr" data-prom>{{ $f['calculo']['promedio'] }}</td>
                                    <td class="nv {{ ['SATISFACTORIO' => 'nv-sat', 'EN PROCESO' => 'nv-pro', 'EN INICIO' => 'nv-ini'][$f['calculo']['nivel']] ?? '' }}" data-nivel>{{ $f['calculo']['nivel'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="ra-pie" id="raPie">
                    <div>
                        <h6>Resumen de la sección</h6>
                        <div class="ra-kv">
                            <span>Puntaje</span><b data-s="puntaje">{{ $sum['puntaje'] }}</b><i></i>
                            <span>Promedio mayor</span><b data-s="mayor">{{ $sum['mayor'] }}</b><i></i>
                            <span>Promedio de la sección</span><b data-s="promedio">{{ $sum['promedio'] }}</b><i></i>
                            <span>Promedio menor</span><b data-s="menor">{{ $sum['menor'] }}</b><i></i>
                        </div>
                    </div>
                    <div>
                        <h6>Matrícula y aprobación</h6>
                        <div class="ra-kv">
                            <span>Matriculados</span><b data-s="matriculados">{{ $sum['matriculados'] }}</b><i></i>
                            <span>Evaluados</span><b data-s="evaluados">{{ $sum['evaluados'] }}</b><i data-s="pct_evaluados">{{ $sum['pct_evaluados'] }}%</i>
                            <span>No evaluados</span><b data-s="no_evaluados">{{ $sum['no_evaluados'] }}</b><i data-s="pct_no_evaluados">{{ $sum['pct_no_evaluados'] }}%</i>
                            <span>Aprobados (11 o más)</span><b data-s="aprobados">{{ $sum['aprobados'] }}</b><i data-s="pct_aprobados">{{ $sum['pct_aprobados'] }}%</i>
                            <span>Desaprobados</span><b data-s="desaprobados">{{ $sum['desaprobados'] }}</b><i data-s="pct_desaprobados">{{ $sum['pct_desaprobados'] }}%</i>
                        </div>
                    </div>
                    <div>
                        <h6>Niveles de logro</h6>
                        <div class="ra-kv">
                            @foreach ($sum['bandas'] as $rango => $b)
                                <span>{{ $rango }}</span><b data-banda="{{ $rango }}">{{ $b['f'] }}</b><i data-bpct="{{ $rango }}">{{ $b['pct'] }}%</i>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($r['editable'])
                <div class="ra-det ra-noprint">
                    <details {{ $est->isEmpty() ? 'open' : '' }}>
                        <summary>Competencias, capacidades y carga desde Excel</summary>
                        <div class="row g-3 mt-1">
                            <div class="col-lg-7">
                                <form method="POST" action="{{ route('registros.estructura') }}">
                                    @csrf
                                    <input type="hidden" name="seccion_id" value="{{ $r['seccion']->id }}">
                                    <input type="hidden" name="curso_id" value="{{ $r['curso']->id }}">
                                    <input type="hidden" name="bimestre" value="{{ $bimestre }}">
                                    <textarea name="estructura" placeholder="Resuelve problemas de cantidad&#10;- Traduce cantidades a expresiones numéricas&#10;- Comunica su comprensión...">{{ $r['estructuraTexto'] }}</textarea>
                                    <small>Una línea por competencia y, debajo, una línea por capacidad que empieza con “-”. Aplica a todos los grados de {{ $r['seccion']->grado->nivel }} para este curso y a todos los bimestres.</small>
                                    <button class="ra-btn mt-2" type="submit">Guardar competencias</button>
                                </form>
                            </div>
                            <div class="col-lg-5">
                                <form method="POST" action="{{ route('registros.importar') }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="seccion_id" value="{{ $r['seccion']->id }}">
                                    <input type="hidden" name="curso_id" value="{{ $r['curso']->id }}">
                                    <input type="hidden" name="bimestre" value="{{ $bimestre }}">
                                    <label class="form-label fw-bold">Cargar el Excel del registro auxiliar</label>
                                    <input type="file" name="archivo" accept=".xlsx,.xls" class="form-control" required>
                                    <small>Usa el mismo formato del colegio. Se buscan los estudiantes por nombre y se llenan las notas del Bimestre {{ $romano[$bimestre] }}.</small>
                                    <button class="ra-btn rojo mt-2" type="submit"><i data-feather="upload"></i> Cargar notas</button>
                                </form>
                            </div>
                        </div>
                    </details>
                </div>
            @endif
        </div>
    @endif
</div>

<div class="ra-estado" id="raEstado"></div>

<script>
(function () {
    // Cursos de la seccion elegida
    var secciones = @json($secciones);
    var selS = document.getElementById('raSeccion'), selC = document.getElementById('raCurso'), cursoActual = {{ $cursoId ?: 0 }};
    function llenarCursos() {
        var s = secciones.find(function (x) { return String(x.id) === selS.value; });
        selC.innerHTML = '<option value="">' + (s ? 'Elige…' : 'Primero el grado') + '</option>';
        (s ? s.cursos : []).forEach(function (c) { var o = document.createElement('option'); o.value = c.id; o.textContent = c.nombre; if (c.id === cursoActual) o.selected = true; selC.appendChild(o); });
    }
    selS.addEventListener('change', function () { cursoActual = 0; llenarCursos(); });
    llenarCursos();

    var tabla = document.getElementById('raTabla');
    if (!tabla) return;
    var estado = document.getElementById('raEstado'), tm;
    function aviso(txt, err) { estado.textContent = txt; estado.classList.toggle('err', !!err); estado.classList.add('on'); clearTimeout(tm); tm = setTimeout(function () { estado.classList.remove('on'); }, 1600); }
    function redondear(v) { return Math.floor(v + 0.5); }
    function nivel(p) { return p === null || p <= 0 ? '' : (p >= 17 ? 'SATISFACTORIO' : (p >= 10.5 ? 'EN PROCESO' : 'EN INICIO')); }
    var clase = { 'SATISFACTORIO': 'nv-sat', 'EN PROCESO': 'nv-pro', 'EN INICIO': 'nv-ini' };

    function recalcFila(tr) {
        var porComp = {};
        tr.querySelectorAll('td.v').forEach(function (td) {
            var inp = td.querySelector('input'), v = inp.value === '' ? null : parseFloat(inp.value);
            td.classList.toggle('bajo', v !== null && v < 11);
            (porComp[td.dataset.comp] = porComp[td.dataset.comp] || []).push(v);
        });
        var logros = [];
        tr.querySelectorAll('td.lg').forEach(function (td) {
            var n = (porComp[td.dataset.logro] || []).filter(function (v) { return v !== null; });
            var l = n.length ? redondear(n.reduce(function (a, b) { return a + b; }, 0) / n.length) : null;
            td.textContent = l === null ? '' : l; if (l !== null) logros.push(l);
        });
        var p = logros.length ? redondear(logros.reduce(function (a, b) { return a + b; }, 0) / logros.length) : null;
        tr.querySelector('[data-prom]').textContent = p === null ? '' : p;
        var nv = tr.querySelector('[data-nivel]'); nv.textContent = nivel(p); nv.className = 'nv ' + (clase[nivel(p)] || '');
        return p;
    }
    function recalcPie() {
        var proms = [];
        tabla.querySelectorAll('tbody tr').forEach(function (tr) { var t = tr.querySelector('[data-prom]').textContent; if (t !== '') proms.push(parseInt(t, 10)); });
        var ev = proms.filter(function (p) { return p > 0; }), n = ev.length, mat = tabla.querySelectorAll('tbody tr').length;
        var pct = function (x, b) { return b ? (Math.round(x / b * 1000) / 10) + '%' : '0%'; };
        var ap = ev.filter(function (p) { return p >= 11; }).length, suma = ev.reduce(function (a, b) { return a + b; }, 0);
        var set = function (k, v) { var e = document.querySelector('[data-s="' + k + '"]'); if (e) e.textContent = v === null ? '' : v; };
        set('puntaje', suma); set('mayor', n ? Math.max.apply(null, ev) : null); set('menor', n ? Math.min.apply(null, ev) : null); set('promedio', n ? Math.round(suma / n * 100) / 100 : null);
        set('evaluados', n); set('no_evaluados', mat - n); set('aprobados', ap); set('desaprobados', n - ap);
        set('pct_evaluados', pct(n, mat)); set('pct_no_evaluados', pct(mat - n, mat)); set('pct_aprobados', pct(ap, n)); set('pct_desaprobados', pct(n - ap, n));
        var bandas = { '18 - 20': 0, '14 - 17': 0, '11 - 13': 0, '0 - 10': 0 };
        ev.forEach(function (p) { bandas[p >= 18 ? '18 - 20' : (p >= 14 ? '14 - 17' : (p >= 11 ? '11 - 13' : '0 - 10'))]++; });
        Object.keys(bandas).forEach(function (k) { document.querySelector('[data-banda="' + k + '"]').textContent = bandas[k]; document.querySelector('[data-bpct="' + k + '"]').textContent = pct(bandas[k], n); });
    }

    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    tabla.addEventListener('input', function (e) {
        var inp = e.target; if (inp.tagName !== 'INPUT') return;
        if (inp.value !== '') { var n = Math.max(0, Math.min(20, Math.round(parseFloat(inp.value)))); if (!isNaN(n) && String(n) !== inp.value) inp.value = n; }
        recalcFila(inp.closest('tr')); recalcPie();
    });
    tabla.addEventListener('change', function (e) {
        var inp = e.target; if (inp.tagName !== 'INPUT' || tabla.dataset.editable !== '1') return;
        var tr = inp.closest('tr');
        fetch(tabla.dataset.url, {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ seccion_id: +tabla.dataset.seccion, curso_id: +tabla.dataset.curso, bimestre: +tabla.dataset.bimestre, estudiante_id: +tr.dataset.est, capacidad_id: +inp.dataset.cap, valor: inp.value === '' ? null : +inp.value })
        }).then(function (r) { if (!r.ok) throw 0; aviso('Guardado'); }).catch(function () { aviso('No se pudo guardar', true); });
    });
    // Enter baja a la celda de abajo, como en la hoja de calculo
    tabla.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return; e.preventDefault();
        var td = e.target.closest('td'), tr = td.parentNode.nextElementSibling; if (!tr) return;
        var n = tr.children[Array.prototype.indexOf.call(td.parentNode.children, td)]; var i = n && n.querySelector('input'); if (i) { i.focus(); i.select(); }
    });
})();
</script>
@endsection
