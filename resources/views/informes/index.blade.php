@extends('layouts.mantis')

@section('title', 'Informes y documentos | R.A.S')
@section('page-title', 'Informes y documentos')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .rx-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; margin-top: 14px; box-shadow: 0 8px 22px rgba(17, 26, 82, .06); }
        .rx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; margin-top: 14px; }
        .rx-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 14px; overflow: hidden; }
        html[data-bs-theme="dark"] .rx-card, html[data-bs-theme="dark"] .rx-item { background: #141b4a; border-color: #2a3380; }
    </style>
@endpush

@if ($perfil['sidebar'])
    @section('sidebar')
        @include($perfil['sidebar'])
    @endsection
@endif

@section('content')
    @if (session('status'))<div class="alert alert-success mt-2">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger mt-2">{{ $errors->first() }}</div>@endif

    @if ($revisa)
        <div class="rx-card">
            <h5>Solicitar un documento a los docentes</h5>
            <form method="POST" action="{{ route('informes.solicitar') }}" class="row g-2">
                @csrf
                <div class="col-md-7"><input name="titulo" class="form-control" maxlength="150" placeholder="Ej. Informe mensual de diciembre" required></div>
                <div class="col-md-3"><input type="date" name="fecha_limite" class="form-control" required></div>
                <div class="col-md-2 d-grid"><button class="btn btn-primary">Solicitar</button></div>
            </form>
        </div>
    @endif
    @if ($solicitudes->isNotEmpty())
        <div class="rx-card">
            <h5>Documentos solicitados</h5>
            @foreach ($solicitudes as $s)
                <div class="border-bottom py-2">
                    <strong>{{ $s->titulo }}</strong> <span class="small text-muted">· hasta el {{ $s->fecha_limite->format('d/m/Y') }}</span>
                    @if ($revisa)
                        @php $faltan = $docentes->whereNotIn('id', $s->informes->pluck('user_id')); @endphp
                        <details class="small"><summary>Entregaron {{ $docentes->count() - $faltan->count() }} de {{ $docentes->count() }}</summary>Faltan: {{ $faltan->pluck('name')->implode(', ') ?: 'nadie' }}</details>
                    @else
                        <span class="badge {{ $s->informes->contains('user_id', auth()->id()) ? 'bg-success' : 'bg-warning text-dark' }}">{{ $s->informes->contains('user_id', auth()->id()) ? 'Entregado' : 'Pendiente' }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    @if ($sube)
        <div class="rx-card">
            <h5>Subir documento</h5>
            <form method="POST" action="{{ route('informes.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <div class="col-md-4"><label class="small fw-semibold">Responde a</label><select name="solicitud_id" class="form-select"><option value="">Documento libre</option>@foreach ($solicitudes as $s)<option value="{{ $s->id }}">{{ $s->titulo }}</option>@endforeach</select></div>
                <div class="col-md-5"><label class="small fw-semibold">Título</label><input name="titulo" class="form-control" maxlength="150" required></div>
                <div class="col-md-3"><label class="small fw-semibold">Mes</label><input type="month" name="mes" class="form-control" value="{{ now('America/Lima')->format('Y-m') }}" required></div>
                <div class="col-md-9"><label class="small fw-semibold">Archivo (PDF, Word, Excel, PowerPoint o imagen, hasta 15 MB)</label><input type="file" name="archivo" class="form-control" required></div>
                <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100">Enviar a dirección</button></div>
            </form>
        </div>
    @endif
    <div class="rx-card">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <h5 class="mb-0">{{ $revisa ? 'Documentos recibidos' : 'Mis documentos' }}</h5>
            <form method="GET" action="{{ route('informes.index') }}" class="d-flex gap-2"><input type="month" name="mes" class="form-control form-control-sm" value="{{ $mes }}"><button class="btn btn-sm btn-outline-primary">Filtrar</button></form>
        </div>
        @forelse ($informes as $i)
            <div class="border-bottom py-2">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div><strong>{{ $revisa ? $i->autor?->name . ' · ' : '' }}{{ $i->titulo }}</strong>
                        <div class="small text-muted">{{ $i->mes }} · {{ $i->created_at->format('d/m/Y H:i') }} · <a href="{{ route('informes.descargar', $i) }}">{{ $i->nombre_original }}</a></div></div>
                    <span class="badge align-self-start {{ ['enviado' => 'bg-secondary', 'recibido' => 'bg-success', 'observado' => 'bg-warning text-dark'][$i->estado] ?? 'bg-secondary' }}">{{ \App\Models\Informe::ESTADOS[$i->estado] ?? $i->estado }}</span>
                </div>
                @if ($i->observacion)<div class="small"><strong>Observación:</strong> {{ $i->observacion }}</div>@endif
                @if ($revisa)
                    <form method="POST" action="{{ route('informes.revisar', $i) }}" class="d-flex flex-wrap gap-2 mt-1">
                        @csrf @method('PATCH')
                        <input name="observacion" class="form-control form-control-sm" style="max-width:340px" maxlength="500" placeholder="Observación (opcional)">
                        <button class="btn btn-sm btn-success" name="estado" value="recibido">Recibido</button>
                        <button class="btn btn-sm btn-outline-warning" name="estado" value="observado">Observar</button>
                    </form>
                @elseif ($i->estado !== 'recibido')
                    <form method="POST" action="{{ route('informes.destroy', $i) }}" onsubmit="return confirm('¿Eliminar este documento?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Eliminar</button></form>
                @endif
            </div>
        @empty
            <div class="text-muted">No hay documentos.</div>
        @endforelse
        <div class="mt-2">{{ $informes->links() }}</div>
    </div>
@endsection
