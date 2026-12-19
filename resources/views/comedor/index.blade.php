@extends('layouts.mantis')

@section('title', 'Comedor R.A.S | R.A.S')
@section('page-title', 'Comedor R.A.S')
@section('body-class', 'role-superadmin tema-comedor')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}?v={{ filemtime(public_path('css/superadmin-dashboard.css')) }}">
    <link rel="stylesheet" href="{{ url('css/modulos.css') }}?v={{ filemtime(public_path('css/modulos.css')) }}">
    <link rel="stylesheet" href="{{ url('css/tema-comedor.css') }}?v={{ filemtime(public_path('css/tema-comedor.css')) }}">
@endpush

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
    @include('partials.mod-modal-script')
    <div class="mod-barra">
        <span class="mod-barra__acciones">
            <a href="{{ route('comedor.evidencias') }}" class="mod-btn-ghost">Evidencias</a>
        </span>
    </div>
    @if (session('status'))
        <div class="alert alert-info">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mod-stats">
        <div class="mod-stat">
            <div class="mod-stat__num">{{ $resumen['comedor'] }}</div>
            <div class="mod-stat__label">Usan el comedor</div>
        </div>
        <div class="mod-stat s2">
            <div class="mod-stat__num">{{ $resumen['propio'] }}</div>
            <div class="mod-stat__label">Traen su almuerzo</div>
        </div>
        <div class="mod-stat s3">
            <div class="mod-stat__num">S/ {{ number_format($resumen['cobrado'], 2) }}</div>
            <div class="mod-stat__label">Cobrado</div>
        </div>
        <div class="mod-stat s4">
            <div class="mod-stat__num">S/ {{ number_format($resumen['por_cobrar'], 2) }}</div>
            <div class="mod-stat__label">Por cobrar</div>
        </div>
    </div>

    @if ($horarios->isNotEmpty())
        <div class="mod-card">
            <div class="mod-card__head">
                <div>
                    <h5>Horario de recepcion de almuerzo</h5>
                    <small>Definido por nivel en los datos institucionales (RF-30).</small>
                </div>
            </div>
            <div class="mod-card__body d-flex gap-3 flex-wrap">
                @foreach ($horarios as $h)
                    <span class="mod-chip">
                        {{ $h->nivel }}:
                        {{ \Illuminate\Support\Carbon::parse($h->almuerzo_inicio)->format('g:i a') }}
                        &ndash;
                        {{ \Illuminate\Support\Carbon::parse($h->almuerzo_fin)->format('g:i a') }}
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @can('comedor.registrar')
        <x-mod-modal id="registrar-recepcion-de-almuerzo" titulo="Registrar recepcion de almuerzo"
                     subtitulo="Comedor: S/ {{ number_format($tarifas['estudiante'], 2) }} estudiante &middot; S/ {{ number_format($tarifas['docente'], 2) }} docente. Quien trae su propio almuerzo no genera cobro."
                     boton="Registrar recepcion de almuerzo">
            <form method="POST" action="{{ route('comedor.registrar') }}" class="mod-form row g-3">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha }}">

                <div class="col-md-2">
                    <label for="tipo_persona">Tipo</label>
                    <select id="tipo_persona" name="tipo_persona" class="form-select" required>
                        <option value="estudiante">Estudiante</option>
                        <option value="docente">Docente</option>
                    </select>
                </div>

                @php
                    $ubicacion = fn ($e) => $e->matriculas->first()?->seccion;
                    $grados = $estudiantes->map(fn ($e) => $ubicacion($e)?->grado)->filter()->unique('id')->sortBy('id');
                @endphp
                <div class="col-12 row g-2 m-0 p-0" id="filtro-estudiante">
                    <div class="col-md-3">
                        <label for="f_nivel">Nivel</label>
                        <select id="f_nivel" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($grados->pluck('nivel')->unique() as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="f_grado">Grado</label>
                        <select id="f_grado" class="form-select">
                            <option value="">Todos</option>
                            @foreach ($grados as $g)<option value="{{ $g->id }}" data-nivel="{{ $g->nivel }}">{{ $g->nombre }} · {{ $g->nivel }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="f_nombre">Buscar por nombre o apellido</label>
                        <input id="f_nombre" type="search" class="form-control" placeholder="Escribe para buscar" autocomplete="off">
                    </div>
                </div>

                <div class="col-md-4" id="campo-estudiante">
                    <label for="estudiante_id">Estudiante <small class="text-muted" id="f_total"></small></label>
                    <select id="estudiante_id" name="estudiante_id" class="form-select">
                        <option value="">Selecciona</option>
                        @foreach ($estudiantes as $e)
                            <option value="{{ $e->id }}" data-nivel="{{ $ubicacion($e)?->grado?->nivel }}" data-grado="{{ $ubicacion($e)?->grado_id }}">{{ $e->apellidos }}, {{ $e->nombres }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 d-none" id="campo-docente">
                    <label for="docente_id">Docente</label>
                    <select id="docente_id" name="docente_id" class="form-select">
                        <option value="">Selecciona</option>
                        @foreach ($docentes as $d)
                            <option value="{{ $d->id }}">{{ $d->apellidos }}, {{ $d->nombres }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="origen">Origen</label>
                    <select id="origen" name="origen" class="form-select" required>
                        <option value="comedor">Comedor</option>
                        <option value="propio">Trae el suyo</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="hora_recepcion">Hora</label>
                    <input id="hora_recepcion" type="time" name="hora_recepcion" class="form-control"
                           value="{{ now()->format('H:i') }}">
                </div>

                <div class="col-md-8">
                    <label for="observacion">Observación</label>
                    <input id="observacion" type="text" name="observacion" class="form-control" maxlength="255">
                </div>

                <div class="col-12 mod-form__pie">
                    <button type="button" class="mod-btn-cancelar" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="mod-btn">Registrar recepcion</button>
                </div>
            </form>
        </x-mod-modal>
    @endcan

    <div class="mod-card">
        <div class="mod-card__head">
            <div>
                <h5>Registros del día</h5>
                <small>{{ \Illuminate\Support\Carbon::parse($fecha)->translatedFormat('l d \d\e F \d\e Y') }}</small>
            </div>
            <form method="GET" action="{{ route('comedor.index') }}" class="mod-form d-flex gap-2">
                <input type="date" name="fecha" class="form-control" value="{{ $fecha }}">
                <button type="submit" class="mod-btn mod-btn-sm">Ver</button>
            </form>
        </div>

        <div class="mod-table-wrap">
            <table class="mod-table">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Persona</th>
                        <th>Tipo</th>
                        <th>Origen</th>
                        <th>Monto</th>
                        <th>Cobro</th>
                        <th>Observación</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registros as $r)
                        <tr>
                            <td>{{ $r->hora_recepcion ? \Illuminate\Support\Carbon::parse($r->hora_recepcion)->format('g:i a') : '--' }}</td>
                            <td>{{ $r->nombrePersona() }}</td>
                            <td>{{ $r->estudiante_id ? 'Estudiante' : 'Docente' }}</td>
                            <td>
                                <span class="mod-chip {{ $r->origen === 'comedor' ? '' : 'mod-chip--neutral' }}">
                                    {{ $r->origen === 'comedor' ? 'Comedor' : 'Trae el suyo' }}
                                </span>
                            </td>
                            <td>{{ $r->monto > 0 ? 'S/ ' . number_format($r->monto, 2) : '--' }}</td>
                            <td>
                                @if ($r->origen !== 'comedor')
                                    <span class="mod-chip mod-chip--neutral">Sin cobro</span>
                                @elseif ($r->pagado)
                                    <span class="mod-chip mod-chip--ok">Cobrado</span>
                                @else
                                    <span class="mod-chip mod-chip--pend">Pendiente</span>
                                @endif
                            </td>
                            <td>{{ $r->observacion ?: '--' }}</td>
                            <td class="text-end">
                                @can('comedor.cobrar')
                                    @if ($r->origen === 'comedor' && !$r->pagado)
                                        <form method="POST" action="{{ route('comedor.cobrar', $r) }}" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-success">Cobrar</button>
                                        </form>
                                    @endif
                                @endcan
                                @can('comedor.registrar')
                                    <form method="POST" action="{{ route('comedor.eliminar', $r) }}" class="d-inline"
                                          onsubmit="return confirm('Eliminar este registro?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="mod-empty">No hay registros de almuerzo en esta fecha.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // El formulario alterna entre el selector de estudiantes y el de docentes.
        (function () {
            var tipo = document.getElementById('tipo_persona');
            var campoEstudiante = document.getElementById('campo-estudiante');
            var campoDocente = document.getElementById('campo-docente');

            if (!tipo) return;

            tipo.addEventListener('change', function () {
                var esEstudiante = this.value === 'estudiante';
                campoEstudiante.classList.toggle('d-none', !esEstudiante);
                campoDocente.classList.toggle('d-none', esEstudiante);
                document.getElementById(esEstudiante ? 'docente_id' : 'estudiante_id').value = '';
            });
        })();
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var lista = document.getElementById('estudiante_id');
            if (!lista) return;
            var nivel = document.getElementById('f_nivel'), grado = document.getElementById('f_grado'), nombre = document.getElementById('f_nombre');
            var todos = Array.from(lista.options).slice(1), vacio = lista.options[0];
            var tipo = document.getElementById('tipo_persona'), filtro = document.getElementById('filtro-estudiante');
            function limpio(t) { return t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
            function filtrar() {
                var palabras = limpio(nombre.value).split(/\s+/).filter(Boolean), elegido = lista.value;
                var quedan = todos.filter(function (o) {
                    var t = limpio(o.textContent);
                    return (!nivel.value || o.dataset.nivel === nivel.value) && (!grado.value || o.dataset.grado === grado.value)
                        && palabras.every(function (p) { return t.indexOf(p) !== -1; });
                });
                lista.replaceChildren.apply(lista, [vacio].concat(quedan));
                lista.value = quedan.some(function (o) { return o.value === elegido; }) ? elegido : (palabras.length && quedan.length === 1 ? quedan[0].value : '');
                document.getElementById('f_total').textContent = '(' + quedan.length + ')';
            }
            nivel.addEventListener('change', function () {
                Array.from(grado.options).slice(1).forEach(function (o) { o.hidden = o.disabled = !!nivel.value && o.dataset.nivel !== nivel.value; });
                grado.value = '';
                filtrar();
            });
            grado.addEventListener('change', filtrar);
            nombre.addEventListener('input', filtrar);
            nombre.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
            tipo.addEventListener('change', function () { filtro.classList.toggle('d-none', tipo.value !== 'estudiante'); });
        });
    </script>
@endsection
