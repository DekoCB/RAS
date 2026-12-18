@extends('layouts.mantis')

@section('title', 'Justificaciones | R.A.S')
@section('page-title', 'Justificaciones')
@section('body-class', $perfil['body'])

@push('styles')
    <link rel="stylesheet" href="{{ url($perfil['css']) }}">
    <style>
        .jf-head { border-radius: 16px; padding: 20px 24px; color: #fff; background: linear-gradient(135deg, #0f1742, #1d2a7a); margin-bottom: 18px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: center; }
        .jf-head h4 { margin: 0; color: #fff; font-weight: 700; }
        .jf-head p { margin: 4px 0 0; color: #cfd5f5; font-size: .9rem; }
        .jf-badge { background: #e83222; color: #fff; padding: 6px 16px; border-radius: 999px; font-weight: 800; }
        .jf-tabs { display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
        .jf-tabs a { padding: 6px 16px; border-radius: 999px; background: #eef0fa; color: #1d2a7a; font-weight: 700; font-size: .85rem; text-decoration: none; }
        .jf-tabs a.on { background: #0f1742; color: #fff; }
        .jf-card { background: #fff; border: 1px solid #e3e6f3; border-radius: 16px; padding: 16px 20px; margin-bottom: 12px; box-shadow: 0 6px 18px rgba(15,23,66,.06); }
        .jf-top { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 6px; }
        .jf-pill { padding: 2px 10px; border-radius: 999px; color: #fff; font-size: .72rem; font-weight: 800; background: var(--c); }
        .jf-motivo { background: #f6f7fc; border-radius: 10px; padding: 8px 12px; margin: 8px 0; color: #161a33; white-space: pre-line; }
    </style>
@endpush

@section('sidebar')
    @include($perfil['sidebar'])
@endsection

@section('content')
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <div class="jf-head">
        <div>
            <h4>Justificaciones de asistencia</h4>
            <p>Las envía el alumno (o su familia) desde su portal. Las aprueba o rechaza el Director, Secretaría, el Auxiliar o el Administrador; el docente, solo las de sus secciones o las dirigidas a él.</p>
        </div>
        <span class="jf-badge">{{ $pendientes }} pendiente{{ $pendientes === 1 ? '' : 's' }}</span>
    </div>

    <div class="jf-tabs">
        @foreach (['pendiente' => 'Pendientes', 'aprobada' => 'Aprobadas', 'rechazada' => 'Rechazadas', 'todas' => 'Todas'] as $k => $v)
            <a href="{{ route('justificaciones.index', ['estado' => $k]) }}" class="{{ $estado === $k ? 'on' : '' }}">{{ $v }}</a>
        @endforeach
    </div>

    @forelse ($justificaciones as $j)
        @php
            $color = ['pendiente' => '#f59e0b', 'aprobada' => '#16a34a', 'rechazada' => '#e83222'][$j->justificacion_estado] ?? '#6b7194';
            $e = $j->estudiante;
        @endphp
        <div class="jf-card">
            <div class="jf-top">
                <strong>{{ trim(($e->apellidos ?? '') . ' ' . ($e->nombres ?? '')) }}</strong>
                <span class="text-muted small">{{ $j->seccion?->grado?->nombre }} {{ $j->seccion?->nombre }} · {{ \Illuminate\Support\Carbon::parse($j->fecha)->translatedFormat('l d \d\e F') }}</span>
                <span class="jf-pill" style="--c:#1d2a7a">{{ $j->estadoNormalizado() === 'tarde' ? 'Tardanza' : 'Inasistencia' }}</span>
                <span class="jf-pill" style="--c: {{ $color }}">{{ ucfirst($j->justificacion_estado) }}</span>
            </div>
            <div class="small text-muted mb-1">Dirigida a: <strong>{{ $j->justificacion_destinatario_id ? (\App\Models\User::find($j->justificacion_destinatario_id)?->name ?? '—') : 'Cualquiera del personal' }}</strong></div>
            <div class="small text-muted mb-1">
                Enviada por el alumno @if ($j->justificacion_solicitada_at) el {{ \Illuminate\Support\Carbon::parse($j->justificacion_solicitada_at)->format('d/m/Y H:i') }} @endif
                @if ($j->justificacion_estado !== 'pendiente')
                    @php $resolutor = $j->justificacion_resuelta_por ? \App\Models\User::with('roles')->find($j->justificacion_resuelta_por) : null; @endphp
                    · {{ ucfirst($j->justificacion_estado) }} por <strong>{{ $resolutor ? $resolutor->name . ' (' . ($resolutor->roles->first()?->name ?? 'personal') . ')' : 'no registrado' }}</strong>
                    @if ($j->justificacion_resuelta_at) el {{ \Illuminate\Support\Carbon::parse($j->justificacion_resuelta_at)->format('d/m/Y H:i') }} @endif
                @endif
            </div>
            <div class="jf-motivo">{{ $j->justificacion_motivo }}</div>
            @if ($j->justificacion_archivo)
                <a href="{{ route('justificaciones.archivo', $j) }}" target="_blank" class="small">Ver documento adjunto</a>
            @endif
            @if ($j->justificacion_respuesta)<div class="small text-muted mt-1"><strong>Respuesta:</strong> {{ $j->justificacion_respuesta }}</div>@endif

            @if ($j->justificacion_estado === 'pendiente')
                <form method="POST" action="{{ route('justificaciones.resolver', $j) }}" class="row g-2 mt-2 align-items-end">
                    @csrf
                    <div class="col-md-6">
                        <input type="text" name="respuesta" class="form-control form-control-sm" maxlength="500" placeholder="Comentario (obligatorio si rechazas)">
                    </div>
                    <div class="col-auto"><button name="decision" value="aprobada" class="btn btn-sm btn-success">Aprobar</button></div>
                    <div class="col-auto"><button name="decision" value="rechazada" class="btn btn-sm btn-outline-danger">Rechazar</button></div>
                </form>
            @endif
        </div>
    @empty
        <div class="jf-card text-center text-muted">No hay justificaciones en esta vista.</div>
    @endforelse

    {{ $justificaciones->links() }}
@endsection
