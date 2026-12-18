@extends('layouts.mantis')

@section('title', 'Citaciones | Docente')
@section('page-title', 'Citaciones')
@section('body-class', 'role-docente')

@push('styles')
    <link rel="stylesheet" href="{{ url('css/docente-dashboard.css') }}">
    <style>
        .ct-head { border-radius: 16px; padding: 20px 24px; color: #fff; background: linear-gradient(135deg, #0f1742, #1d2a7a); margin-bottom: 18px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center; }
        .ct-head h4 { margin: 0; color: #fff; font-weight: 700; }
        .ct-head p { margin: 4px 0 0; color: #cfd5f5; font-size: .9rem; }
        .ct-btn { background: #e83222; color: #fff; border: 0; border-radius: 10px; padding: 10px 20px; font-weight: 700; }
        .ct-btn:hover { background: #c42415; color: #fff; }
        .ct-card { background: #fff; border: 1px solid #e3e6f3; border-radius: 16px; box-shadow: 0 6px 18px rgba(15,23,66,.06); }
        .ct-pill { padding: 2px 10px; border-radius: 999px; color: #fff; font-size: .72rem; font-weight: 800; background: var(--c); }
        .ct-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #6b7194; border-bottom: 2px solid #0f1742; }
        .ct-table td { vertical-align: middle; }
    </style>
@endpush

@section('sidebar')
    @include('docente.partials.sidebar')
@endsection

@section('content')
    @php $colores = ['pendiente' => '#f59e0b', 'confirmada' => '#1d2a7a', 'realizada' => '#16a34a', 'no_asistio' => '#e83222', 'cancelada' => '#6b7194']; @endphp

    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="ct-head">
        <div>
            <h4>Citaciones a estudiantes y apoderados</h4>
            <p>Agenda reuniones con los estudiantes de tus secciones. Ellos las verán en su panel y recibirán una alerta.</p>
        </div>
        <button class="ct-btn" data-bs-toggle="modal" data-bs-target="#modalCita" @disabled($secciones->isEmpty())>
            <i data-feather="plus" style="width:16px;height:16px;"></i> Nueva citación
        </button>
    </div>

    @if ($secciones->isEmpty())
        <div class="alert alert-warning">Aún no tienes secciones asignadas, por eso no puedes agendar citaciones. Consulta con el Director.</div>
    @endif

    <form method="GET" class="mb-3 d-flex gap-2 flex-wrap">
        <select name="estado" class="form-select form-select-sm" style="max-width:220px" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach ($estados as $k => $v)<option value="{{ $k }}" @selected($estado === $k)>{{ $v }}</option>@endforeach
        </select>
    </form>

    <div class="ct-card">
        <div class="table-responsive">
            <table class="table ct-table mb-0">
                <thead><tr><th>Fecha</th><th>Estudiante</th><th>Sección</th><th>Motivo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($citaciones as $c)
                        <tr>
                            <td class="text-nowrap">{{ $c->fecha->format('d/m/Y') }}<br><small class="text-muted">{{ substr((string) $c->hora, 0, 5) }}</small></td>
                            <td>{{ trim(($c->estudiante->apellidos ?? '') . ' ' . ($c->estudiante->nombres ?? '')) }}</td>
                            <td>{{ $c->seccion?->grado?->nombre }} {{ $c->seccion?->nombre }}</td>
                            <td>{{ $c->motivo }}@if ($c->detalle)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($c->detalle, 80) }}</div>@endif
                                @if ($c->imagen)<div class="small"><a href="{{ route('citaciones.imagen', $c) }}" target="_blank">Ver imagen adjunta</a></div>@endif
                                @if ($c->resultado)<div class="small"><strong>Resultado:</strong> {{ $c->resultado }}</div>@endif</td>
                            <td><span class="ct-pill" style="--c: {{ $colores[$c->estado] ?? '#6b7194' }}">{{ $c->etiquetaEstado() }}</span></td>
                            <td class="text-end text-nowrap">
                                @if (!in_array($c->estado, ['cancelada']))
                                    <button class="btn btn-sm btn-outline-primary btn-resultado" data-id="{{ $c->id }}" data-estado="{{ $c->estado }}" data-resultado="{{ $c->resultado }}">Registrar resultado</button>
                                    <form method="POST" action="{{ route('docente.citaciones.destroy', $c) }}" class="d-inline" onsubmit="return confirm('¿Cancelar esta citación?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Cancelar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No has agendado citaciones.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $citaciones->links() }}</div>
    </div>

    {{-- Nueva citación --}}
    <div class="modal fade" id="modalCita" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" action="{{ route('docente.citaciones.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Nueva citación</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="ctSeccion">Sección</label>
                            <select id="ctSeccion" name="seccion_id" class="form-select" required>
                                <option value="">— Elegir —</option>
                                @foreach ($secciones as $s)<option value="{{ $s->id }}" @selected(old('seccion_id') == $s->id)>{{ $s->grado?->nombre }} {{ $s->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="ctEstudiante">Estudiante</label>
                            <select id="ctEstudiante" name="estudiante_id" class="form-select" required disabled><option value="">Primero elige la sección</option></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="ctFecha">Fecha</label>
                            <input id="ctFecha" type="date" name="fecha" class="form-control" min="{{ now()->toDateString() }}" value="{{ old('fecha') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="ctHora">Hora</label>
                            <input id="ctHora" type="time" name="hora" class="form-control" value="{{ old('hora', '08:00') }}" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-semibold" for="ctMotivo">Motivo</label>
                            <input id="ctMotivo" type="text" name="motivo" class="form-control" maxlength="200" value="{{ old('motivo') }}" placeholder="Ej. Rendimiento académico, conducta, reunión de padres" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="ctDetalle">Detalle <small class="text-muted">(opcional)</small></label>
                            <textarea id="ctDetalle" name="detalle" rows="3" class="form-control" maxlength="2000">{{ old('detalle') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="ctImagen">Imagen <small class="text-muted">(opcional, hasta 8 MB)</small></label>
                            <input id="ctImagen" type="file" name="imagen" class="form-control" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="ct-btn">Agendar citación</button></div>
            </form>
        </div>
    </div>

    {{-- Resultado --}}
    <div class="modal fade" id="modalResultado" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="formResultado" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header"><h5 class="modal-title">Registrar resultado</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <label class="form-label fw-semibold" for="rsEstado">Estado</label>
                    <select id="rsEstado" name="estado" class="form-select mb-3">
                        @foreach ($estados as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <label class="form-label fw-semibold" for="rsResultado">Resultado / acuerdos</label>
                    <textarea id="rsResultado" name="resultado" rows="4" class="form-control" maxlength="2000"></textarea>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button><button class="ct-btn">Guardar</button></div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var porSeccion = @json($estudiantesPorSeccion);
    var selSec = document.getElementById('ctSeccion'), selEst = document.getElementById('ctEstudiante');
    function poblar() {
        var lista = porSeccion[selSec.value] || [];
        selEst.innerHTML = '<option value="">' + (selSec.value ? '— Elegir estudiante —' : 'Primero elige la sección') + '</option>' +
            lista.map(function (e) { return '<option value="' + e.id + '">' + e.nombre.replace(/</g, '&lt;') + '</option>'; }).join('');
        selEst.disabled = !selSec.value;
    }
    selSec.addEventListener('change', poblar);
    poblar();

    var modal = new bootstrap.Modal(document.getElementById('modalResultado'));
    var base = @json(url('docente/citaciones'));
    document.querySelectorAll('.btn-resultado').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('formResultado').action = base + '/' + b.dataset.id;
            document.getElementById('rsEstado').value = b.dataset.estado;
            document.getElementById('rsResultado').value = b.dataset.resultado || '';
            modal.show();
        });
    });
    @if ($errors->any()) new bootstrap.Modal(document.getElementById('modalCita')).show(); @endif
});
</script>
@endpush
