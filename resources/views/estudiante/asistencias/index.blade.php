@extends('layouts.mantis')

@section('title', 'Asistencias | Estudiante')
@section('page-title', 'Asistencias')
@section('body-class', 'role-estudiante')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <link rel="stylesheet" href="{{ url('css/estudiante-modules.css') }}">
@endpush

@section('sidebar')
    @include('estudiante.partials.sidebar')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('modalJustificar');
    if (!el || !window.bootstrap) return;
    var modal = new bootstrap.Modal(el);
    var base = @json(url('estudiante/asistencias'));
    document.querySelectorAll('.btn-justificar').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('formJustificar').action = base + '/' + b.dataset.id + '/justificar';
            document.getElementById('justTitulo').textContent = b.dataset.estado.toLowerCase();
            document.getElementById('justSub').textContent = 'Fecha: ' + b.dataset.fecha;
            document.getElementById('justMotivo').value = '';
            modal.show();
        });
    });
});
</script>
@endpush

@section('content')
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    {{-- Botón volver --}}
    <a class="est-back-link" href="{{ route('estudiante.dashboard') }}">
        <i data-feather="arrow-left"></i> Volver al panel
    </a>

    {{-- Hero --}}
    <div class="est-module-hero">
        <div class="est-module-hero__left">
            <div class="est-module-hero__icon">
                <i data-feather="calendar"></i>
            </div>
            <div>
                <h1 class="est-module-hero__title">Mis asistencias</h1>
                <p class="est-module-hero__sub">Consulta tu historial por mes y revisa el detalle por día.</p>
            </div>
        </div>
        <div class="est-module-hero__right">
            <form method="GET" class="est-filter-form">
                <div>
                    <div class="form-label">Año y mes</div>
                    <div>
                        <select name="anio" class="form-select">
                            @foreach ($aniosDisponibles as $anio)
                                <option value="{{ $anio }}" @selected((int) $anioSeleccionado === (int) $anio)>
                                    {{ $anio }}
                                </option>
                            @endforeach
                        </select>
                        <select name="mes" class="form-select">
                            @foreach ($mesesDisponibles as $mes)
                                <option value="{{ $mes['value'] }}" @selected($mesSeleccionado === $mes['value'])>
                                    {{ ucfirst($mes['label']) }}
                                </option>
                            @endforeach
                        </select>
                        <button class="est-btn-filter" type="submit">
                            <i data-feather="search" style="width:14px;height:14px;display:inline;"></i>
                            Ver
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Métricas --}}
    <div class="est-metrics">
        <div class="est-metric" style="--met-color: linear-gradient(90deg,#172167,#213095); --met-num: #213095;">
            <div class="est-metric__num">{{ $resumen['total'] }}</div>
            <div class="est-metric__label">Total del mes</div>
        </div>
        <div class="est-metric" style="--met-color: linear-gradient(90deg,#166534,#16a34a); --met-num: #16a34a;">
            <div class="est-metric__num">{{ $resumen['presente'] }}</div>
            <div class="est-metric__label">Presentes</div>
        </div>
        <div class="est-metric" style="--met-color: linear-gradient(90deg,#1f2e8e,#23339e); --met-num: #1f2e8e;">
            <div class="est-metric__num">{{ $resumen['tarde'] }}</div>
            <div class="est-metric__label">Tardanzas</div>
        </div>
        <div class="est-metric" style="--met-color: linear-gradient(90deg,#1c2a81,#23339e); --met-num: #1c2a81;">
            <div class="est-metric__num">{{ $resumen['ausente'] }}</div>
            <div class="est-metric__label">Faltas</div>
        </div>
        <div class="est-metric" style="--met-color: linear-gradient(90deg,#1f2e8d,#25359c); --met-num: #1f2e8d;">
            <div class="est-metric__num">{{ $resumen['justificado'] }}</div>
            <div class="est-metric__label">Justificadas</div>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="est-section-card">
        <div class="est-section-card__header">
            <div>
                <div class="est-section-card__title">Registro del mes</div>
                <div class="est-section-card__sub">Detalle día a día de tu asistencia</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="est-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Día</th>
                        <th>Sección</th>
                        <th>Estado</th>
                        <th>Justificación</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($asistencias as $asistencia)
                        @php
                            $fecha = \Carbon\Carbon::parse($asistencia->fecha)->locale('es');
                            $estado = strtolower($asistencia->estado ?? '');
                            $estadoNormalizado = match ($estado) {
                                'tardanza' => 'tarde',
                                'falta'    => 'ausente',
                                default    => $estado,
                            };
                            $pill = match ($estadoNormalizado) {
                                'presente'    => 'jp-attendance-pill--presente',
                                'tarde'       => 'jp-attendance-pill--tarde',
                                'ausente'     => 'jp-attendance-pill--ausente',
                                'justificado' => 'jp-attendance-pill--justificado',
                                default       => 'jp-attendance-pill--neutral',
                            };
                            $seccionLabel = $asistencia->seccion
                                ? trim(($asistencia->seccion?->grado?->nombre ?? '') . ' ' . ($asistencia->seccion?->nombre ?? ''))
                                : '-';
                        @endphp
                        <tr>
                            <td style="font-weight:600;">{{ $fecha->translatedFormat('d M Y') }}</td>
                            <td style="color:#6b7280;">{{ ucfirst($fecha->translatedFormat('l')) }}</td>
                            <td>{{ $seccionLabel ?: '-' }}</td>
                            <td>
                                <span class="jp-attendance-pill {{ $pill }}">
                                    {{ $asistencia->etiquetaDetallada() }}
                                </span>
                            </td>
                            <td>
                                @if ($asistencia->justificacion_estado === 'pendiente')
                                    <span class="jp-attendance-pill jp-attendance-pill--neutral">Solicitud en revisión</span>
                                @elseif ($asistencia->justificacion_estado === 'rechazada')
                                    <span class="jp-attendance-pill jp-attendance-pill--ausente" title="{{ $asistencia->justificacion_respuesta }}">Rechazada</span>
                                    @if ($asistencia->puedeJustificar())
                                        <button type="button" class="btn btn-sm btn-link btn-justificar" data-id="{{ $asistencia->id }}" data-fecha="{{ $fecha->translatedFormat('d M Y') }}" data-estado="{{ $asistencia->etiquetaDetallada() }}">Volver a enviar</button>
                                    @endif
                                    @if ($asistencia->justificacion_respuesta)<div class="small text-muted">{{ $asistencia->justificacion_respuesta }}</div>@endif
                                @elseif ($asistencia->justificada || $estadoNormalizado === 'justificado')
                                    <span class="jp-attendance-pill jp-attendance-pill--justificado">Aprobada</span>
                                @elseif ($asistencia->puedeJustificar())
                                    <button type="button" class="btn btn-sm btn-justificar" style="background:#0f1742;color:#fff;border-radius:8px;font-weight:700;"
                                        data-id="{{ $asistencia->id }}" data-fecha="{{ $fecha->translatedFormat('d M Y') }}" data-estado="{{ $asistencia->etiquetaDetallada() }}">Justificar</button>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr class="est-empty"><td colspan="5">No hay asistencias registradas en este mes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal de justificación --}}
    <div class="modal fade" id="modalJustificar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formJustificar" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Justificar <span id="justTitulo"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" id="justSub"></p>
                    <label class="form-label fw-semibold" for="justMotivo">Motivo</label>
                    <textarea id="justMotivo" name="justificacion_motivo" rows="4" class="form-control" minlength="10" maxlength="1000" required
                        placeholder="Explica por qué no asististe o llegaste tarde (mínimo 10 caracteres)."></textarea>
                    <label class="form-label fw-semibold mt-3" for="justDestino">Dirigir a</label>
                    <select id="justDestino" name="justificacion_destinatario_id" class="form-select">
                        <option value="">Cualquiera del personal (auxiliar, secretaría o dirección)</option>
                        @foreach ($destinatarios as $rol => $lista)
                            <optgroup label="{{ $rol === 'Docente' ? 'Docentes' : ($rol === 'Auxiliar' ? 'Auxiliares' : ($rol === 'Secretaria' ? 'Secretaría' : 'Dirección')) }}">
                                @foreach ($lista as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <label class="form-label fw-semibold mt-3" for="justArchivo">Documento de sustento <small class="text-muted">(opcional: certificado médico, constancia…)</small></label>
                    <input id="justArchivo" type="file" name="justificacion_archivo" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn" style="background:#e83222;color:#fff;font-weight:700;">Enviar justificación</button>
                </div>
            </form>
        </div>
    </div>
@endsection
