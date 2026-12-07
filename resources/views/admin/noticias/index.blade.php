@extends('layouts.mantis')

@section('title', 'Noticias | R.A.S')
@section('page-title', 'Noticias de la web')
@section('body-class', auth()->user()->hasRole('SuperAdmin') ? 'role-superadmin' : 'role-director')

@push('styles')
    <link rel="stylesheet" href="{{ url(auth()->user()->hasRole('SuperAdmin') ? 'css/superadmin-dashboard.css' : 'css/director-dashboard.css') }}">
    <style>
        .nt-thumb { width: 64px; height: 80px; object-fit: cover; border-radius: 8px; background: #eef1fb; }
        .nt-cat { font-size: .72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    </style>
@endpush

@section('sidebar')
    @include(auth()->user()->hasRole('SuperAdmin') ? 'admin.partials.sidebar' : 'director.partials.sidebar')
@endsection

@section('content')
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <small class="text-uppercase text-muted fw-bold">Página web</small>
            <h4 class="mb-0">Noticias y avisos</h4>
            <small class="text-muted">Lo que publiques aquí aparece en la sección “Noticias” del sitio público.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('sitio.portada') }}#noticias" target="_blank" class="btn btn-light">Ver en la web</a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNoticia" data-nuevo="1">+ Nueva noticia</button>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Afiche</th><th>Título</th><th>Categoría</th><th>Fecha</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @forelse ($noticias as $n)
                    <tr>
                        <td>@if ($n->imagen_url)<img class="nt-thumb" src="{{ $n->imagen_url }}" alt="" loading="lazy">@endif</td>
                        <td>
                            <strong>{{ $n->titulo }}</strong>
                            @if ($n->destacada)<span class="badge bg-warning text-dark ms-1">Destacada</span>@endif
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($n->resumen, 90) }}</div>
                        </td>
                        <td><span class="nt-cat">{{ $n->categoria }}</span></td>
                        <td class="text-nowrap">{{ $n->fecha?->format('d/m/Y') }}</td>
                        <td>{!! $n->activo ? '<span class="badge bg-success">Publicada</span>' : '<span class="badge bg-secondary">Oculta</span>' !!}</td>
                        <td class="text-nowrap text-end">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNoticia"
                                    data-url="{{ route('noticias.update', $n) }}"
                                    data-noticia="{{ json_encode(['titulo' => $n->titulo, 'categoria' => $n->categoria, 'resumen' => $n->resumen, 'contenido' => $n->contenido, 'fecha' => $n->fecha?->toDateString(), 'destacada' => $n->destacada, 'activo' => $n->activo]) }}">Editar</button>
                            <form method="POST" action="{{ route('noticias.destroy', $n) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta noticia?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-danger">×</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Aún no hay noticias.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalNoticia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" id="formNoticia" action="{{ route('noticias.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="_method" value="POST" id="metodoNoticia">
                <div class="modal-header"><h5 class="modal-title">Noticia</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label">Título</label><input name="titulo" class="form-control" maxlength="180" required></div>
                        <div class="col-md-4"><label class="form-label">Categoría</label>
                            <select name="categoria" class="form-select">@foreach ($categorias as $c)<option>{{ $c }}</option>@endforeach</select></div>
                        <div class="col-12"><label class="form-label">Resumen (se ve en la tarjeta)</label><input name="resumen" class="form-control" maxlength="300"></div>
                        <div class="col-12"><label class="form-label">Texto completo (se ve al abrir)</label><textarea name="contenido" rows="5" class="form-control" maxlength="5000"></textarea></div>
                        <div class="col-md-4"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control"></div>
                        <div class="col-md-8"><label class="form-label">Afiche o foto <small class="text-muted">(JPG, PNG o WEBP, máx. 4 MB; si no eliges una se conserva la actual)</small></label><input type="file" name="imagen" accept="image/png,image/jpeg,image/webp" class="form-control"></div>
                        <div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="activo" value="1" id="ntActivo" checked><label class="form-check-label" for="ntActivo">Publicada en la web</label></div></div>
                        <div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="destacada" value="1" id="ntDestacada"><label class="form-check-label" for="ntDestacada">Destacada (aparece primero y más grande)</label></div></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('modalNoticia'), form = document.getElementById('formNoticia');
            var urlNueva = form.action;
            modal.addEventListener('show.bs.modal', function (ev) {
                var b = ev.relatedTarget;
                form.reset();
                form.elements.activo.checked = true; form.elements.destacada.checked = false;
                if (b && b.dataset.noticia) {
                    var d = JSON.parse(b.dataset.noticia);
                    form.action = b.dataset.url;
                    document.getElementById('metodoNoticia').value = 'PUT';
                    ['titulo', 'categoria', 'resumen', 'contenido', 'fecha'].forEach(function (k) { if (form.elements[k]) form.elements[k].value = d[k] || ''; });
                    form.elements.activo.checked = !!d.activo; form.elements.destacada.checked = !!d.destacada;
                } else {
                    form.action = urlNueva;
                    document.getElementById('metodoNoticia').value = 'POST';
                }
            });
        })();
    </script>
@endsection
