@extends('layouts.mantis')

@section('title', 'Permisos | R.A.S')
@section('page-title', 'Permisos')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .rx-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; margin-top: 14px; box-shadow: 0 8px 22px rgba(17, 26, 82, .06); }
        .rx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 14px; margin-top: 14px; }
        .rx-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 14px; overflow: hidden; }
        .rx-item img { width: 100%; height: 150px; object-fit: cover; display: block; background: #eef1fb; }
        .rx-item .rx-txt { padding: 10px 12px; }
        .rx-vacio { height: 150px; display: flex; align-items: center; justify-content: center; background: #eef1fb; color: #6b7194; }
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

    @if ($puedePedir)
        <div class="rx-card">
            <h5 class="mb-2">Pedir permiso</h5>
            <form method="POST" action="{{ route('solicitudes.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <div class="col-md-3"><label class="small fw-semibold">Desde</label><input type="date" name="desde" class="form-control" value="{{ old('desde', now()->toDateString()) }}" required></div>
                <div class="col-md-3"><label class="small fw-semibold">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ old('hasta', now()->toDateString()) }}" required></div>
                <div class="col-md-6"><label class="small fw-semibold">Motivo</label><input name="motivo" class="form-control" maxlength="150" value="{{ old('motivo') }}" placeholder="Ej. Cita médica" required></div>
                <div class="col-md-8"><label class="small fw-semibold">Detalle (opcional)</label><textarea name="detalle" rows="2" class="form-control" maxlength="2000">{{ old('detalle') }}</textarea></div>
                <div class="col-md-4"><label class="small fw-semibold">Sustento, imagen o PDF (opcional)</label><input type="file" name="adjunto" class="form-control" accept="image/*,application/pdf"></div>
                <div class="col-12"><button class="btn btn-primary">Enviar solicitud</button></div>
            </form>
        </div>
    @endif
    <div class="rx-card">
        <h5 class="mb-2">{{ $resuelve ? 'Solicitudes del personal' : 'Mis solicitudes' }}</h5>
        @forelse ($solicitudes as $s)
            <div class="border-bottom py-2">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <strong>{{ $resuelve ? $s->solicitante?->name . ' · ' : '' }}{{ $s->motivo }}</strong>
                    <span class="badge {{ ['pendiente' => 'bg-warning text-dark', 'aprobado' => 'bg-success', 'rechazado' => 'bg-danger'][$s->estado] ?? 'bg-secondary' }}">{{ \App\Models\SolicitudPermiso::ESTADOS[$s->estado] ?? $s->estado }}</span>
                </div>
                <div class="small text-muted">Del {{ $s->desde->format('d/m/Y') }} al {{ $s->hasta->format('d/m/Y') }} · pedido el {{ $s->created_at->format('d/m/Y H:i') }}
                    @if ($s->adjunto) · <a href="{{ route('solicitudes.adjunto', $s) }}" target="_blank">ver sustento</a>@endif</div>
                @if ($s->detalle)<div>{{ $s->detalle }}</div>@endif
                @if ($s->resuelto_at)<div class="small">{{ \App\Models\SolicitudPermiso::ESTADOS[$s->estado] }} por {{ $s->resueltoPor?->name }} el {{ $s->resuelto_at->format('d/m/Y H:i') }}{{ $s->respuesta ? ': ' . $s->respuesta : '' }}</div>@endif
                @if ($resuelve && $s->estado === 'pendiente')
                    <form method="POST" action="{{ route('solicitudes.resolver', $s) }}" class="d-flex flex-wrap gap-2 mt-1">
                        @csrf @method('PATCH')
                        <input name="respuesta" class="form-control form-control-sm" style="max-width:360px" maxlength="500" placeholder="Respuesta (opcional)">
                        <button class="btn btn-sm btn-success" name="estado" value="aprobado">Aprobar</button>
                        <button class="btn btn-sm btn-outline-danger" name="estado" value="rechazado">Rechazar</button>
                    </form>
                @elseif (! $resuelve && $s->estado === 'pendiente')
                    <form method="POST" action="{{ route('solicitudes.destroy', $s) }}" onsubmit="return confirm('¿Anular esta solicitud?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0">Anular</button></form>
                @endif
            </div>
        @empty
            <div class="text-muted">No hay solicitudes.</div>
        @endforelse
        <div class="mt-2">{{ $solicitudes->links() }}</div>
    </div>
@endsection
