@extends('layouts.mantis')

@section('title', 'Registro auxiliar | R.A.S')
@section('page-title', 'Registro auxiliar')
@section('body-class', auth()->user()->hasRole('SuperAdmin') ? 'role-superadmin' : (auth()->user()->hasRole('Director') ? 'role-director' : 'role-docente'))

@push('styles')
@php $cssRol = auth()->user()->hasRole('SuperAdmin') ? 'superadmin' : (auth()->user()->hasRole('Director') ? 'director' : 'docente'); @endphp
<link rel="stylesheet" href="{{ url('css/' . $cssRol . '-dashboard.css') }}?v={{ filemtime(public_path('css/' . $cssRol . '-dashboard.css')) }}">
<link rel="stylesheet" href="{{ url('css/registro-auxiliar.css') }}?v={{ filemtime(public_path('css/registro-auxiliar.css')) }}">
@endpush

@section('sidebar')
    @include($sidebar)
@endsection

@section('content')
@php
    $romano = \App\Services\RegistroAuxiliar::BIMESTRES;
    $r = $registro;
    $q = fn (array $extra = []) => array_merge(['bimestre' => $bimestre, 'seccion_id' => $seccionId ?: null, 'curso_id' => $cursoId ?: null, 'mes' => $mes ?: null], $extra);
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
            <div>
                <label for="raMes">Mes</label>
                <select name="mes" id="raMes" style="min-width:150px;">
                    <option value="">Todos (marzo a diciembre)</option>
                    @foreach (\App\Services\RegistroAuxiliar::MESES as $n => $nom)
                        <option value="{{ $n }}" @selected(($mes ?? null) === $n)>{{ $nom }}</option>
                    @endforeach
                </select>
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
                <img src="{{ url('images/logo-ras.png') }}" alt="R.A.S" style="height:46px;display:block;margin:0 auto 4px;">
                <strong>INSTITUCIÓN EDUCATIVA PRIVADA "REAL AMERICAN SCHOOL"</strong><br>
                REGISTRO AUXILIAR DE {{ strtoupper($r['curso']->nombre) }} - {{ $anio->nombre }}
            </div>
            <div class="ra-head" style="padding-bottom:10px;">
                <div>
                    <h4 style="font-size:1.15rem;">{{ $r['curso']->nombre }} · {{ $r['seccion']->grado->nombre }} "{{ $r['seccion']->nombre }}" · Bimestre {{ $romano[$bimestre] }}</h4>
                </div>
                <span class="ra-noprint" style="font-weight:700;color:{{ $r['editable'] ? '#0a7a3d' : '#8089ad' }};font-size:.88rem;">
                    {{ $r['editable'] ? 'Puedes registrar notas (se guardan solas)' : 'Solo lectura' }}{{ ($mes ?? null) ? ' · Mes de ' . \App\Services\RegistroAuxiliar::MESES[$mes] : '' }}
                </span>
            </div>
            <div class="ra-info">
                <span>Nivel: <b>{{ $r['seccion']->grado->nivel }}</b></span>
                <span>Docente: <b>{{ $r['docente'] ?: 'Sin asignar' }}</b></span>
                <span>Estudiantes: <b>{{ count($r['filas']) }}</b></span>
                <span>Escala: <b>0 a 20</b> · AD 18-20 · A 14-17 · B 11-13 · C 0-10</span>
            </div>

            @if ($est->isEmpty())
                <div class="ra-vacio">
                    <p>Este curso aún no tiene competencias y capacidades para {{ $r['seccion']->grado->nivel }}.</p>
                    @if ($r['editable'])<p>Créalas abajo, o carga el Excel del registro auxiliar y se arman solas.</p>@endif
                </div>
            @else
                <div class="ra-scroll">
                    <table class="ra" id="raTabla" data-url="{{ route('registros.guardar') }}" data-editable="{{ $r['editable'] ? 1 : 0 }}"
                           data-seccion="{{ $r['seccion']->id }}" data-curso="{{ $r['curso']->id }}" data-bimestre="{{ $bimestre }}" data-mes="{{ $mes ?? '' }}">
                        <thead>
                            <tr class="r1">
                                <th class="n" rowspan="2" style="left:0;">N.º</th>
                                <th class="nom" rowspan="2" style="left:42px;">Apellidos y nombres</th>
                                @foreach ($est as $comp)
                                    <th class="comp" colspan="{{ $comp->capacidades->count() + 1 }}">{{ $loop->iteration }}.ª competencia · {{ $comp->nombre }}</th>
                                @endforeach
                                <th rowspan="2" class="logro-h" style="width:90px;"><span style="writing-mode:horizontal-tb;transform:none;">Promedio<br>Bim. {{ $romano[$bimestre] }}</span></th>
                                <th rowspan="2" class="logro-h" style="width:130px;"><span style="writing-mode:horizontal-tb;transform:none;">Nivel de logro</span></th>
                                <th rowspan="2" class="logro-h" style="width:80px;"><span style="writing-mode:horizontal-tb;transform:none;">Calif.<br>AD · A · B · C</span></th>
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
                                        <td class="lg" data-logro="{{ $comp->id }}">{{ $f['calculo']['logros'][$comp->id] }}<sup>{{ \App\Services\RegistroAuxiliar::letra($f['calculo']['logros'][$comp->id]) }}</sup></td>
                                    @endforeach
                                    <td class="pr" data-prom>{{ $f['calculo']['promedio'] }}</td>
                                    <td class="nv {{ ['SATISFACTORIO' => 'nv-sat', 'EN PROCESO' => 'nv-pro', 'EN INICIO' => 'nv-ini'][$f['calculo']['nivel']] ?? '' }}" data-nivel>{{ $f['calculo']['nivel'] }}</td>
                                    <td class="cl cl-{{ \App\Services\RegistroAuxiliar::letra($f['calculo']['promedio']) }}" data-cual>{{ \App\Services\RegistroAuxiliar::letra($f['calculo']['promedio']) }}</td>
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
                                <span>{{ ['18 - 20' => 'AD (18 - 20)', '14 - 17' => 'A (14 - 17)', '11 - 13' => 'B (11 - 13)', '0 - 10' => 'C (0 - 10)'][$rango] ?? $rango }}</span><b data-banda="{{ $rango }}">{{ $b['f'] }}</b><i data-bpct="{{ $rango }}">{{ $b['pct'] }}%</i>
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
    function letra(n) { return n === null ? '' : (n >= 18 ? 'AD' : (n >= 14 ? 'A' : (n >= 11 ? 'B' : 'C'))); }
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
            td.innerHTML = l === null ? '' : l + '<sup>' + letra(l) + '</sup>'; if (l !== null) logros.push(l);
        });
        var p = logros.length ? redondear(logros.reduce(function (a, b) { return a + b; }, 0) / logros.length) : null;
        tr.querySelector('[data-prom]').textContent = p === null ? '' : p;
        var nv = tr.querySelector('[data-nivel]'); nv.textContent = nivel(p); nv.className = 'nv ' + (clase[nivel(p)] || '');
        var cl = tr.querySelector('[data-cual]'); cl.textContent = letra(p); cl.className = 'cl cl-' + letra(p);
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
            body: JSON.stringify({ seccion_id: +tabla.dataset.seccion, curso_id: +tabla.dataset.curso, bimestre: +tabla.dataset.bimestre, estudiante_id: +tr.dataset.est, capacidad_id: +inp.dataset.cap, valor: inp.value === '' ? null : +inp.value, mes: tabla.dataset.mes ? +tabla.dataset.mes : null })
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
