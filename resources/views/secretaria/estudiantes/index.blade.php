@extends('layouts.mantis')

@section('title', 'Estudiantes | Secretaria')
@section('page-title', 'Alumnos/Padres')
@section('body-class', auth()->user()->hasRole('SuperAdmin') ? 'role-superadmin' : 'role-secretaria')

@push('styles')
    @if(auth()->user()->hasRole('SuperAdmin'))
        <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}">
    @endif
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
@endpush

@section('sidebar')
    @if(auth()->user()->hasRole('SuperAdmin'))
        @include('admin.partials.sidebar')
    @else
        @include('secretaria.partials.sidebar')
    @endif
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success jp-incidencia-alert mt-3">
            {{ session('status') }}
        </div>
    @endif

    <div class="card jp-search-card mt-3">
        <div class="card-body">
            <form method="GET" action="{{ route('secretaria.estudiantes.index') }}" id="estudiantesFilterForm">
                <input type="hidden" name="nivel" value="{{ $nivel }}">
                <div class="row g-2 align-items-end">
                    {{-- Búsqueda DNI / nombre --}}
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">
                            <i data-feather="search" style="width:12px;height:12px;"></i>
                            Buscar alumno (DNI o nombre)
                        </label>
                        <div class="input-group jp-search-input">
                            <span class="input-group-text"><i data-feather="search"></i></span>
                            <input type="text" name="q" class="form-control"
                                placeholder="Buscar por DNI o nombre" value="{{ request('q') }}">
                        </div>
                    </div>
                    {{-- Grado --}}
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">
                            <i data-feather="book" style="width:12px;height:12px;"></i>
                            Nivel / Grado
                        </label>
                        <select name="grado_id" class="form-select" style="border-radius:10px;min-height:44px;"
                                onchange="document.getElementById('estudiantesFilterForm').submit()">
                            <option value="">— Todos los grados —</option>
                            @if($nivel !== '')
                                @foreach($grados as $grado)
                                    <option value="{{ $grado->id }}" @selected(($gradoId ?? null) == $grado->id)>
                                        {{ $grado->nombre }}
                                    </option>
                                @endforeach
                            @else
                                @foreach($grados->groupBy('nivel') as $nivelGrupo => $gradosGrupo)
                                    <optgroup label="{{ $nivelGrupo }}">
                                        @foreach($gradosGrupo as $grado)
                                            <option value="{{ $grado->id }}" @selected(($gradoId ?? null) == $grado->id)>
                                                {{ $grado->nombre }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    {{-- Sección --}}
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">
                            <i data-feather="grid" style="width:12px;height:12px;"></i>
                            Sección
                        </label>
                        <select name="seccion_id" class="form-select" style="border-radius:10px;min-height:44px;"
                                onchange="document.getElementById('estudiantesFilterForm').submit()">
                            <option value="">— Todas las secciones —</option>
                            @foreach($secciones as $seccion)
                                <option value="{{ $seccion->id }}" @selected(($seccionId ?? null) == $seccion->id)>
                                    {{ $seccion->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Botones --}}
                    <div class="col-md-4 d-flex flex-wrap gap-2 justify-content-end align-items-center">
                        <button type="submit" class="btn jp-btn-search">
                            <i data-feather="search" style="width:15px;height:15px;"></i>
                            Buscar
                        </button>
                        @php
                            $uCarn = auth()->user()->hasRole('Secretaria') ? 'secretaria.imprimir-qr.estudiantes' : (auth()->user()->hasRole('Director') ? 'director.imprimir-qr.estudiantes' : 'admin-sistema.imprimir-qr.estudiantes');
                            $alcCarn = collect([$nivel ?: null, ($gradoId ?? null) ? 'grado' : null, ($seccionId ?? null) ? 'sección' : null, request('q') ? 'búsqueda' : null])->filter()->implode(' · ');
                        @endphp
                        <a href="{{ route($uCarn, array_filter(['nivel' => $nivel ?: null, 'grado_id' => $gradoId ?? null, 'seccion_id' => $seccionId ?? null, 'q' => request('q') ?: null])) }}"
                           target="_blank" rel="noopener" class="btn btn-light rounded-pill px-3 d-flex align-items-center gap-1 small fw-bold text-nowrap flex-shrink-0"
                           style="min-height:44px;" title="Imprime los carnets de los estudiantes que ves con los filtros actuales{{ $alcCarn ? ' (' . $alcCarn . ')' : '' }}">
                            <i data-feather="printer" style="width:14px;height:14px;"></i>
                            Imprimir carnets
                        </a>
                        <a href="{{ route('secretaria.estudiantes.importar') }}" class="btn btn-light rounded-pill px-3 d-flex align-items-center gap-1 small fw-bold text-nowrap flex-shrink-0" style="min-height:44px;" title="Cargar alumnos matriculados desde un Excel">
                            <i data-feather="upload" style="width:14px;height:14px;"></i>
                            Importar alumnos
                        </a>
                        <a href="{{ route('secretaria.estudiantes.index', array_filter(['nivel' => $nivel ?: null, 'estado' => ($verInhabilitados ?? false) ? null : 'inhabilitados'])) }}"
                           class="btn {{ ($verInhabilitados ?? false) ? 'btn-dark' : 'btn-light' }} rounded-pill px-3 d-flex align-items-center gap-1 small fw-bold text-nowrap flex-shrink-0" style="min-height:44px;">
                            <i data-feather="user-x" style="width:14px;height:14px;"></i>
                            {{ ($verInhabilitados ?? false) ? 'Ver habilitados' : 'Inhabilitados' }}
                        </a>
                        @if(request()->hasAny(['q', 'grado_id', 'seccion_id']))
                            <a href="{{ route('secretaria.estudiantes.index', array_filter(['nivel' => $nivel ?: null])) }}"
                               class="btn btn-light rounded-pill px-3 d-flex align-items-center gap-1 small fw-bold">
                                <i data-feather="x" style="width:14px;height:14px;"></i>
                                Limpiar
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabs de nivel --}}
    <div class="jp-nivel-tabs mt-3">
        @php
            $tabs = [
                ''           => ['label' => 'Todos',       'icon' => 'users'],
                'Inicial'    => ['label' => 'Inicial',     'icon' => 'star'],
                'Primaria'   => ['label' => 'Primaria',    'icon' => 'book'],
                'Secundaria' => ['label' => 'Secundaria',  'icon' => 'award'],
            ];
        @endphp
        @foreach ($tabs as $tabNivel => $tab)
            @php
                $isActive = $nivel === $tabNivel;
                $tabParams = array_filter(['nivel' => $tabNivel ?: null, 'q' => request('q') ?: null]);
                $url = route('secretaria.estudiantes.index', $tabParams);
                $count = $tabNivel === '' ? array_sum($conteosPorNivel) : ($conteosPorNivel[$tabNivel] ?? 0);
            @endphp
            <a href="{{ $url }}" class="jp-nivel-tab {{ $isActive ? 'is-active' : '' }}">
                <i data-feather="{{ $tab['icon'] }}"></i>
                {{ $tab['label'] }}
                <span class="jp-nivel-tab-badge">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card jp-soft-card mt-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table jp-table jp-students-table mb-0">
                    <thead>
                        <tr>
                            <th style="width:34px;"><input type="checkbox" id="chkTodos" title="Seleccionar todos"></th>
                            <th>Acciones</th>
                            <th>Alumno</th>
                            <th>Documento</th>
                            <th>Grado y secci&oacute;n</th>
                            <th>Estado</th>
                            <th>F. nacimiento</th>
                            <th>Usuario</th>
                            <th>Apoderado principal</th>
                            <th class="text-end">Mensualidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($estudiantes as $estudiante)
                            @php
                                $principal = $estudiante->apoderados?->firstWhere('pivot.principal', true)
                                    ?? $estudiante->apoderados?->first();
                                $codigoEstudiante = trim((string) ($estudiante->codigo ?? ''));
                                if ($codigoEstudiante === '' || $codigoEstudiante === '-') {
                                    $codigoEstudiante = $estudiante->carnet_codigo
                                        ? trim((string) $estudiante->carnet_codigo)
                                        : 'ALU-' . str_pad((string) $estudiante->id, 5, '0', STR_PAD_LEFT);
                                }
                            @endphp
                            @php
                                $mat = $ultimas->get($estudiante->id);
                                $estMat = strtolower((string) ($estudiante->ultima_matricula_estado ?? ''));
                                [$estTxt, $estCls] = match (true) {
                                    $estMat === 'retirada' => ['RETIRADO', 'is-retirado'],
                                    $estMat === 'registrada' => ['REGISTRADO', 'is-registrada'],
                                    strtolower((string) $estudiante->estado) === 'inactivo' => ['INACTIVO', 'is-retirado'],
                                    default => ['ESTUDIANDO', 'is-activo'],
                                };
                                $nInc = $incidencias[$estudiante->id] ?? 0;
                            @endphp
                            <tr class="{{ $estCls === 'is-retirado' ? 'jp-row-alerta' : '' }}">
                                <td><input type="checkbox" class="chk-alu" value="{{ $estudiante->id }}"></td>
                                <td>
                                    <div class="jp-action-group">
                                        <button type="button" class="jp-action-icon btn-cambiar-seccion" data-id="{{ $estudiante->id }}" title="Cambiar de sección" aria-label="Cambiar de sección">
                                            <i data-feather="shuffle"></i>
                                        </button>
                                        <a href="{{ route('secretaria.estudiantes.edit', $estudiante) }}"
                                            class="jp-action-icon is-edit" title="Editar ficha" aria-label="Editar ficha">
                                            <i data-feather="edit-2"></i>
                                        </a>
                                        <button type="button" class="jp-action-icon is-view jp-estudiante-info"
                                            data-bs-toggle="modal" data-bs-target="#estudianteInfoModal"
                                            data-url="{{ route('secretaria.estudiantes.info', $estudiante) }}"
                                            title="Escolaridad y datos" aria-label="Escolaridad y datos">
                                            <i data-feather="book-open"></i>
                                        </button>
                                        <button type="button" class="jp-action-icon is-print jp-estudiante-pagos"
                                            data-bs-toggle="modal" data-bs-target="#estudiantePagosModal"
                                            data-url="{{ route('secretaria.estudiantes.pagos', $estudiante) }}"
                                            title="Pagos y boletas" aria-label="Pagos y boletas">
                                            <i data-feather="dollar-sign"></i>
                                        </button>
                                        <button type="button" class="jp-action-icon is-view jp-estudiante-carnet"
                                            data-bs-toggle="modal" data-bs-target="#estudianteCarnetModal"
                                            data-url="{{ route('secretaria.estudiantes.carnet', $estudiante) }}"
                                            title="Ver carnet" aria-label="Ver carnet">
                                            <i data-feather="credit-card"></i>
                                        </button>
                                        <button type="button" class="jp-action-icon is-incidencia jp-estudiante-incidencias"
                                            data-bs-toggle="modal" data-bs-target="#estudianteIncidenciasModal"
                                            data-url="{{ route('secretaria.estudiantes.incidencias', $estudiante) }}"
                                            title="Incidencias{{ $nInc ? ' (' . $nInc . ')' : '' }}" aria-label="Incidencias">
                                            <i data-feather="alert-triangle"></i>@if ($nInc)<span class="jp-inc-count">{{ $nInc }}</span>@endif
                                        </button>
                                        <form method="POST" action="{{ route('secretaria.estudiantes.estado', $estudiante) }}" class="d-inline"
                                              onsubmit="return confirm('{{ ($verInhabilitados ?? false) ? '¿Habilitar nuevamente a este alumno?' : '¿Inhabilitar a este alumno? Dejará de aparecer en deudas, notas y reportes.' }}')">
                                            @csrf
                                            <button type="submit" class="jp-action-icon" title="{{ ($verInhabilitados ?? false) ? 'Habilitar alumno' : 'Inhabilitar alumno' }}" aria-label="Cambiar estado">
                                                <i data-feather="{{ ($verInhabilitados ?? false) ? 'user-check' : 'user-x' }}"></i>
                                            </button>
                                        </form>
                                        <button type="button"
                                            class="jp-action-icon is-delete btn-eliminar-estudiante"
                                            title="Eliminar" aria-label="Eliminar"
                                            data-url="{{ route('secretaria.estudiantes.destroy', $estudiante) }}"
                                            data-nombre="{{ $estudiante->apellidos }}, {{ $estudiante->nombres }}">
                                            <i data-feather="trash-2"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="fw-bold">{{ $estudiante->apellidos }} {{ $estudiante->nombres }}</td>
                                <td>{{ $estudiante->dni ?? '-' }}</td>
                                <td>{{ $mat ? ($mat->grado?->nombre . ' ' . $mat->seccion?->nombre) : '-' }}</td>
                                <td><span class="jp-status-pill {{ $estCls }}">{{ $estTxt }}</span></td>
                                <td>{{ $estudiante->fecha_nacimiento ? \Carbon\Carbon::parse($estudiante->fecha_nacimiento)->format('d/m/Y') : '-' }}</td>
                                <td>{{ $usuarios[$estudiante->user_id] ?? '-' }}</td>
                                <td>{{ ($principal = $estudiante->apoderados?->firstWhere('pivot.principal', true) ?? $estudiante->apoderados?->first()) ? $principal->apellidos . ' ' . $principal->nombres : '-' }}</td>
                                <td class="text-end">{{ $mat && isset($mensualidades[$mat->id]) ? 'S/ ' . number_format($mensualidades[$mat->id], 2) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">No hay estudiantes registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            {{ $estudiantes->links() }}
        </div>
    </div>

    <style>
        .jp-row-alerta > td { background: #fff7e6 !important; }
        .jp-status-pill.is-retirado { background: #fdecec; color: #8a1c1c; border-color: rgba(214, 52, 42, .25); }
        .jp-status-pill.is-retirado::before { content: "!"; background: #d6342a; }
        .jp-action-icon.is-incidencia { position: relative; background: #fff1e0; color: #b45309; }
        .jp-inc-count { position: absolute; top: -6px; right: -6px; background: #d6342a; color: #fff; border-radius: 999px; font-size: .62rem; font-weight: 800; min-width: 17px; height: 17px; display: grid; place-items: center; padding: 0 4px; }
    </style>
    <div class="modal fade jp-info-modal" id="estudianteIncidenciasModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-white">Incidencias del alumno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-3"></div>
            </div>
        </div>
    </div>

    <div class="modal fade jp-info-modal" id="estudianteInfoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2">
                        <i data-feather="user"></i>
                        Detalle del estudiante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="jp-info-loading">Cargando detalle...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Barra de seleccion masiva --}}
    <div id="barraMasiva" style="display:none;position:fixed;left:50%;bottom:22px;transform:translateX(-50%);z-index:60;background:#0f1742;color:#fff;padding:12px 18px;border-radius:14px;box-shadow:0 12px 32px rgba(0,0,0,.35);align-items:center;gap:14px;">
        <span><b id="nSel">0</b> seleccionados</span>
        <button type="button" class="btn btn-sm btn-light fw-bold btn-cambiar-seccion" data-masivo="1"><i data-feather="shuffle" style="width:14px;height:14px;"></i> Cambiar de sección</button>
    </div>

    <div class="modal fade" id="modalSeccion" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('secretaria.estudiantes.cambiar-seccion') }}" class="modal-content" id="formSeccion">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Cambiar de sección</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <p class="text-muted" id="txtSeccion"></p>
                    <label class="form-label fw-bold">Pasan a</label>
                    <select name="seccion_id" class="form-select" required>
                        <option value="">Elige grado y sección…</option>
                        @foreach ($seccionesDestino->groupBy(fn ($s) => $s->grado->nivel) as $niv => $lista)
                            <optgroup label="{{ $niv }}">@foreach ($lista as $s)<option value="{{ $s->id }}">{{ $s->grado->nombre }} "{{ $s->nombre }}"</option>@endforeach</optgroup>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-2">Se cambia la matrícula del año activo. El grado se ajusta según la sección elegida.</small>
                    <div id="idsSeccion"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Cambiar</button></div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var todos = document.getElementById('chkTodos'), barra = document.getElementById('barraMasiva'), nSel = document.getElementById('nSel');
            function marcados() { return Array.prototype.slice.call(document.querySelectorAll('.chk-alu:checked')).map(function (c) { return c.value; }); }
            function refrescar() { var n = marcados().length; nSel.textContent = n; barra.style.display = n ? 'flex' : 'none'; }
            if (todos) todos.addEventListener('change', function () { document.querySelectorAll('.chk-alu').forEach(function (c) { c.checked = todos.checked; }); refrescar(); });
            document.addEventListener('change', function (e) { if (e.target.classList && e.target.classList.contains('chk-alu')) refrescar(); });
            document.addEventListener('click', function (e) {
                var b = e.target.closest && e.target.closest('.btn-cambiar-seccion'); if (!b) return;
                var ids = b.dataset.masivo ? marcados() : [b.dataset.id];
                if (!ids.length) return;
                document.getElementById('idsSeccion').innerHTML = ids.map(function (i) { return '<input type="hidden" name="ids[]" value="' + i + '">'; }).join('');
                document.getElementById('txtSeccion').textContent = ids.length === 1 ? 'Un alumno cambiará de sección.' : ids.length + ' alumnos cambiarán de sección.';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSeccion')).show();
            });
        })();
    </script>

    <div class="modal fade jp-info-modal" id="estudianteCarnetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2">
                        <i data-feather="credit-card"></i>
                        Carnet del estudiante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="jp-info-loading">Cargando carnet...</div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade jp-info-modal" id="estudiantePagosModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title d-flex align-items-center gap-2">
                        <i data-feather="dollar-sign"></i>
                        Pagos del estudiante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="jp-info-loading">Cargando pagos...</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="{{ url('assets/js/plugins/sweetalert2.all.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const infoModal = document.getElementById('estudianteInfoModal');
        if (infoModal) {
            infoModal.addEventListener('show.bs.modal', async (event) => {
                const button = event.relatedTarget;
                const url = button?.getAttribute('data-url');
                const body = infoModal.querySelector('.modal-body');
                if (!url || !body) return;

                body.innerHTML = '<div class="jp-info-loading">Cargando detalle...</div>';

                try {
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error();
                    body.innerHTML = await response.text();
                    if (window.feather) {
                        window.feather.replace();
                    }
                } catch (error) {
                    body.innerHTML = '<div class="text-danger">No se pudo cargar el detalle.</div>';
                }
            });
        }

        const incModal = document.getElementById('estudianteIncidenciasModal');
        if (incModal) {
            incModal.addEventListener('show.bs.modal', async (event) => {
                const url = event.relatedTarget?.getAttribute('data-url');
                const body = incModal.querySelector('.modal-body');
                if (!url || !body) return;
                body.innerHTML = '<div class="jp-info-loading">Cargando incidencias...</div>';
                try {
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error();
                    body.innerHTML = await response.text();
                } catch (error) {
                    body.innerHTML = '<div class="text-danger">No se pudieron cargar las incidencias.</div>';
                }
            });
        }

        const carnetModal = document.getElementById('estudianteCarnetModal');
        if (carnetModal) {
            carnetModal.addEventListener('show.bs.modal', async (event) => {
                const button = event.relatedTarget;
                const url = button?.getAttribute('data-url');
                const body = carnetModal.querySelector('.modal-body');
                if (!url || !body) return;

                body.innerHTML = '<div class="jp-info-loading">Cargando carnet...</div>';

                try {
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error();
                    body.innerHTML = await response.text();
                    if (window.feather) {
                        window.feather.replace();
                    }
                } catch (error) {
                    body.innerHTML = '<div class="text-danger">No se pudo cargar el carnet.</div>';
                }
            });
        }

        const pagosModal = document.getElementById('estudiantePagosModal');
        if (pagosModal) {
            pagosModal.addEventListener('show.bs.modal', async (event) => {
                const button = event.relatedTarget;
                const url = button?.getAttribute('data-url');
                const body = pagosModal.querySelector('.modal-body');
                if (!url || !body) return;

                body.innerHTML = '<div class="jp-info-loading">Cargando pagos...</div>';

                try {
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error();
                    body.innerHTML = await response.text();
                    if (window.feather) {
                        window.feather.replace();
                    }
                } catch (error) {
                    body.innerHTML = '<div class="text-danger">No se pudo cargar los pagos.</div>';
                }
            });
        }
    });

    /* ── Eliminar estudiante con SweetAlert ── */
    document.addEventListener('click', async function (e) {
        const btn = e.target.closest('.btn-eliminar-estudiante');
        if (!btn) return;

        const url    = btn.dataset.url;
        const nombre = btn.dataset.nombre;

        const result = await Swal.fire({
            title: '¿Eliminar estudiante?',
            html: `Se eliminará a <strong>${nombre}</strong>.<br><small class="text-muted">Esta acción no se puede deshacer.</small>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#1c297e',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
        });

        if (!result.isConfirmed) return;

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            const res   = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (res.status === 403) {
                Swal.fire({
                    title: 'Sin permiso',
                    text: 'No tienes permiso para eliminar estudiantes.',
                    icon: 'error',
                    confirmButtonColor: '#1c297e',
                });
                return;
            }

            if (res.ok || res.redirected) {
                await Swal.fire({
                    title: '¡Eliminado!',
                    text: 'El estudiante fue eliminado correctamente.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false,
                });
                window.location.reload();
                return;
            }

            throw new Error();
        } catch {
            Swal.fire({
                title: 'Error',
                text: 'Ocurrió un error al intentar eliminar.',
                icon: 'error',
                confirmButtonColor: '#1c297e',
            });
        }
    });
</script>
@endpush
