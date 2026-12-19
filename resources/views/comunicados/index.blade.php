@extends('layouts.mantis')

@section('title', 'Comunicados | R.A.S')
@section('page-title', 'Comunicados')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .cm-head { border-radius: 16px; padding: 22px 26px; color: #fff; display: flex; flex-wrap: wrap; gap: 14px; align-items: center; justify-content: space-between;
            background: linear-gradient(135deg, #0f1742, #1d2a7a); box-shadow: 0 12px 28px rgba(15, 23, 66, .2); }
        .cm-head h4 { margin: 0; color: #fff; font-weight: 700; }
        .cm-head p { margin: 4px 0 0; color: #cfd5f5; font-size: .9rem; }
        .cm-btn { background: #e83222; color: #fff; border: 0; border-radius: 10px; padding: 10px 20px; font-weight: 700; }
        .cm-btn:hover { background: #c42415; color: #fff; }
        .cm-card { background: #fff; border: 1px solid #e3e6f3; border-radius: 16px; box-shadow: 0 8px 24px rgba(15, 23, 66, .06); }
        .cm-tag { display: inline-block; padding: 2px 10px; border-radius: 999px; color: #fff; font-size: .72rem; font-weight: 700; letter-spacing: .03em; }
        .cm-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #6b7194; border-bottom: 2px solid #0f1742; }
        .cm-table td { vertical-align: middle; }
        .cm-off { opacity: .5; }
    </style>
@endpush

@section('sidebar')
    @include($perfil['sidebar'])
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="cm-head mb-4">
        <div>
            <h4>Comunicados y agenda institucional</h4>
            <p>Publica avisos, feriados y festividades. Los estudiantes los ven en su panel, su agenda y como alerta al ingresar.</p>
        </div>
        <button type="button" class="cm-btn" id="btnNuevoCom"><i data-feather="plus" style="width:16px;height:16px;"></i> Nuevo comunicado</button>
    </div>

    <div class="cm-card p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Buscar</label>
                <input type="text" name="q" value="{{ $buscar }}" class="form-control form-control-sm" placeholder="Título del comunicado">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Tipo</label>
                <select name="tipo" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach ($tipos as $k => $v)
                        <option value="{{ $k }}" @selected($filtroTipo === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-sm btn-primary">Filtrar</button></div>
        </form>
    </div>

    <div class="cm-card">
        <div class="table-responsive">
            <table class="table cm-table mb-0">
                <thead>
                    <tr><th>Tipo</th><th>Título</th><th>Fecha del evento</th><th>Dirigido a</th><th>Estado</th><th class="text-end">Acciones</th></tr>
                </thead>
                <tbody>
                    @forelse ($comunicados as $c)
                        <tr class="{{ $c->activo ? '' : 'cm-off' }}">
                            <td><span class="cm-tag" style="background: {{ $c->colorTipo() }}">{{ $c->etiquetaTipo() }}</span></td>
                            <td>
                                <a href="{{ route('avisos.show', $c->id) }}" title="Abrir comunicado"><strong>{{ $c->titulo }}</strong></a>
                                @if ($c->importante)<i data-feather="star" style="width:13px;height:13px;color:#f59e0b;" title="Importante"></i>@endif
                                @if ($c->contenido)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($c->contenido, 90) }}</div>@endif
                                @if (! empty($c->imagenes))<div class="small text-muted"><i data-feather="image" style="width:12px;height:12px;"></i> {{ count($c->imagenes) }} imagen(es)</div>@endif
                            </td>
                            <td>
                                @if ($c->fecha_evento)
                                    {{ $c->fecha_evento->format('d/m/Y') }}@if ($c->fecha_fin && !$c->fecha_fin->isSameDay($c->fecha_evento)) – {{ $c->fecha_fin->format('d/m/Y') }}@endif
                                @else <span class="text-muted">—</span> @endif
                                @if ($c->horario())<div class="small text-muted">{{ $c->horario() }}</div>@endif
                            </td>
                            <td>{{ \App\Models\Comunicado::DESTINATARIOS[$c->destinatarios] ?? $c->destinatarios }}</td>
                            @if (auth()->user()->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria']) || (int) $c->creado_por === (int) auth()->id())
                            <td>
                                <form method="POST" action="{{ route('comunicados.toggle', $c) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $c->activo ? 'btn-outline-success' : 'btn-outline-secondary' }}">{{ $c->activo ? 'Visible' : 'Oculto' }}</button>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-edit-com"
                                    data-url="{{ route('comunicados.update', $c) }}"
                                    data-json="{{ json_encode([
                                        'titulo' => $c->titulo, 'contenido' => $c->contenido, 'tipo' => $c->tipo,
                                        'fecha_evento' => $c->fecha_evento?->format('Y-m-d'), 'fecha_fin' => $c->fecha_fin?->format('Y-m-d'),
                                        'publicar_desde' => $c->publicar_desde?->format('Y-m-d'), 'publicar_hasta' => $c->publicar_hasta?->format('Y-m-d'),
                                        'destinatarios' => $c->destinatarios, 'importante' => $c->importante, 'emergente' => (bool) $c->emergente,
                                        'hora_inicio' => substr((string) $c->hora_inicio, 0, 5), 'hora_fin' => substr((string) $c->hora_fin, 0, 5), 'activo' => $c->activo,
                                        'imagenes' => collect($c->imagenes ?? [])->map(fn ($r) => ['ruta' => $r, 'url' => url('storage/' . $r)])->all(),
                                    ], JSON_UNESCAPED_UNICODE) }}">Editar</button>
                                <form method="POST" action="{{ route('comunicados.destroy', $c) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este comunicado?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                            @else
                            <td>{{ $c->activo ? 'Visible' : 'Oculto' }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('avisos.show', $c->id) }}">Abrir</a></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Aún no hay comunicados. Pulsa “Nuevo comunicado” para publicar el primero.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $comunicados->links() }}</div>
    </div>

    {{-- Modal crear/editar --}}
    <div class="modal fade" id="modalCom" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" id="formCom" class="modal-content" enctype="multipart/form-data">
                @csrf
                <span id="metodoCom"></span>
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloModalCom">Nuevo comunicado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Título</label>
                            <input type="text" name="titulo" id="cmTitulo" class="form-control" maxlength="160" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tipo</label>
                            <select name="tipo" id="cmTipo" class="form-select" required>
                                @foreach ($tipos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Dirigido a</label>
                            <select name="destinatarios" id="cmDest" class="form-select" required>
                                @foreach ($destinos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Mensaje</label>
                            <textarea name="contenido" id="cmContenido" rows="4" class="form-control" maxlength="5000"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Fecha del evento <small class="text-muted">(aparece en la agenda)</small></label>
                            <input type="date" name="fecha_evento" id="cmFecha" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hasta <small class="text-muted">(si dura varios días)</small></label>
                            <input type="date" name="fecha_fin" id="cmFin" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hora de inicio <small class="text-muted">(opcional)</small></label>
                            <input type="time" name="hora_inicio" id="cmHoraIni" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hora de finalización <small class="text-muted">(opcional)</small></label>
                            <input type="time" name="hora_fin" id="cmHoraFin" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mostrar desde</label>
                            <input type="date" name="publicar_desde" id="cmDesde" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Mostrar hasta</label>
                            <input type="date" name="publicar_hasta" id="cmHasta" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Imágenes <small class="text-muted">(opcional · JPG, PNG o WEBP · hasta 6 de 4 MB)</small></label>
                            <input type="file" name="imagenes[]" id="cmImagenes" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
                            <div id="cmImagenesActuales" class="d-flex flex-wrap gap-2 mt-2"></div>
                            <div id="cmImagenesNuevas" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>
                        @if (auth()->user()->hasAnyRole(['SuperAdmin', 'Director', 'Secretaria']))
                            <div class="col-12 form-check ms-2">
                                <input class="form-check-input" type="checkbox" name="emergente" id="cmEmergente" value="1">
                                <label class="form-check-label" for="cmEmergente">Mostrar en la ventana de noticias al ingresar</label>
                            </div>
                        @endif
                        <div class="col-md-6 form-check ms-2">
                            <input class="form-check-input" type="checkbox" name="importante" id="cmImp" value="1">
                            <label class="form-check-label" for="cmImp">Marcar como importante (se destaca en las alertas)</label>
                        </div>
                        <div class="col-md-5 form-check ms-2">
                            <input class="form-check-input" type="checkbox" name="activo" id="cmActivo" value="1" checked>
                            <label class="form-check-label" for="cmActivo">Visible</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="cm-btn">Guardar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = new bootstrap.Modal(document.getElementById('modalCom'));
    var form = document.getElementById('formCom');
    function llenar(d) {
        d = d || {};
        document.getElementById('cmTitulo').value = d.titulo || '';
        document.getElementById('cmContenido').value = d.contenido || '';
        document.getElementById('cmTipo').value = d.tipo || 'comunicado';
        document.getElementById('cmDest').value = d.destinatarios || document.getElementById('cmDest').options[0].value;
        document.getElementById('cmFecha').value = d.fecha_evento || '';
        document.getElementById('cmFin').value = d.fecha_fin || '';
        document.getElementById('cmDesde').value = d.publicar_desde || '';
        document.getElementById('cmHasta').value = d.publicar_hasta || '';
        document.getElementById('cmImp').checked = !!d.importante;
        document.getElementById('cmHoraIni').value = d.hora_inicio || '';
        document.getElementById('cmHoraFin').value = d.hora_fin || '';
        var emergente = document.getElementById('cmEmergente');
        if (emergente) emergente.checked = !!d.emergente;
        document.getElementById('cmActivo').checked = d.activo !== false;
        document.getElementById('cmImagenes').value = '';
        document.getElementById('cmImagenesNuevas').innerHTML = '';
        var cont = document.getElementById('cmImagenesActuales');
        cont.innerHTML = '';
        (d.imagenes || []).forEach(function (im) {
            var l = document.createElement('label');
            l.style.cssText = 'position:relative;display:block;width:96px;font-size:.7rem;text-align:center;';
            var img = document.createElement('img');
            img.src = im.url; img.style.cssText = 'width:96px;height:72px;object-fit:cover;border-radius:8px;border:1px solid #ddd;';
            var c = document.createElement('input');
            c.type = 'checkbox'; c.name = 'quitar[]'; c.value = im.ruta;
            l.appendChild(img); l.appendChild(document.createElement('br')); l.appendChild(c); l.appendChild(document.createTextNode(' Quitar'));
            cont.appendChild(l);
        });
    }
    document.getElementById('cmImagenes').addEventListener('change', function () {
        var cont = document.getElementById('cmImagenesNuevas');
        cont.innerHTML = '';
        Array.prototype.forEach.call(this.files, function (f) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.style.cssText = 'width:96px;height:72px;object-fit:cover;border-radius:8px;border:1px solid #1d2a7a;';
            cont.appendChild(img);
        });
    });
    document.getElementById('btnNuevoCom').addEventListener('click', function () {
        form.action = @json(route('comunicados.store'));
        document.getElementById('metodoCom').innerHTML = '';
        document.getElementById('tituloModalCom').textContent = 'Nuevo comunicado';
        llenar();
        modal.show();
    });
    document.querySelectorAll('.btn-edit-com').forEach(function (b) {
        b.addEventListener('click', function () {
            form.action = b.dataset.url;
            document.getElementById('metodoCom').innerHTML = '<input type="hidden" name="_method" value="PUT">';
            document.getElementById('tituloModalCom').textContent = 'Editar comunicado';
            llenar(JSON.parse(b.dataset.json));
            modal.show();
        });
    });
    if (window.feather) feather.replace();
});
</script>
@endpush
