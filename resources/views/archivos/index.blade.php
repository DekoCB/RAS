@extends('layouts.mantis')

@php
    $categorias = \App\Models\ArchivoGestion::CATEGORIAS;
    $titulo = $modulo === 'siagie' ? 'SIAGIE' : 'Gestión de archivos';
@endphp
@section('title', $titulo . ' | R.A.S')
@section('page-title', $titulo)
@section('body-class', 'role-' . $cssRol)

@push('styles')
    <link rel="stylesheet" href="{{ url('css/' . $cssRol . '-dashboard.css') }}?v={{ filemtime(public_path('css/' . $cssRol . '-dashboard.css')) }}">
    <style>
        .ga-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 22px 26px; margin-bottom: 18px; }
        .ga-card h5 { font-weight: 800; color: #0f1742; margin: 0 0 4px; }
        .ga-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .ga-tabs a { padding: 10px 20px; border-radius: 12px; background: #eef1fb; color: #1d2a7a; font-weight: 800; text-decoration: none; }
        .ga-tabs a.on { background: #0f1742; color: #fff; box-shadow: 0 4px 12px rgba(15, 23, 66, .25); }
        .ga-form { display: grid; grid-template-columns: 1.2fr 1.6fr 1.4fr auto; gap: 12px; align-items: end; }
        .ga-form label { display: block; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #5b6182; margin-bottom: 4px; }
        .ga-form input, .ga-form textarea { width: 100%; border: 1.5px solid #d4d9ee; border-radius: 10px; padding: 8px 10px; background: #fff; color: #0f1742; }
        .ga-btn { height: 42px; padding: 0 20px; border: 0; border-radius: 10px; background: linear-gradient(135deg, #ff2b2b, #d40000); color: #fff; font-weight: 800; cursor: pointer; }
        table.ga { width: 100%; border-collapse: collapse; }
        table.ga th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #5b6182; padding: 8px 10px; border-bottom: 2px solid #e3e7f5; }
        table.ga td { padding: 10px; border-bottom: 1px solid #eef1fb; vertical-align: middle; }
        .ga-tipo { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .72rem; font-weight: 800; background: #eef1fb; color: #1d2a7a; }
        .ga-tipo.entrega { background: #fff1d6; color: #a86a00; }
        .ga-ico { display: inline-grid; place-items: center; width: 36px; height: 36px; border-radius: 10px; background: #fde4e4; color: #d40000; font-weight: 900; font-size: .7rem; text-transform: uppercase; }
        .ga-acc a, .ga-acc button { border: 0; background: #eef1fb; color: #1d2a7a; border-radius: 8px; padding: 6px 12px; font-weight: 700; font-size: .82rem; text-decoration: none; cursor: pointer; }
        .ga-acc button.del { background: #fde4e4; color: #d40000; }
        @media (max-width: 900px) { .ga-form { grid-template-columns: 1fr; } }
        html[data-bs-theme="dark"] .ga-card { background: #141b4a; border-color: #2a3380; } html[data-bs-theme="dark"] .ga-card h5 { color: #fff; }
        html[data-bs-theme="dark"] .ga-tabs a { background: #1d2670; color: #cfd6ff; } html[data-bs-theme="dark"] .ga-tabs a.on { background: #fc0000; color: #fff; }
        html[data-bs-theme="dark"] table.ga td { border-color: #2a3380; color: #e8ecff; } html[data-bs-theme="dark"] table.ga th { color: #b9c2ee; border-color: #2a3380; }
        html[data-bs-theme="dark"] .ga-form input, html[data-bs-theme="dark"] .ga-form textarea { background: #0f1642; color: #fff; border-color: #3a46a0; }
        html[data-bs-theme="dark"] .ga-acc a { background: #1d2670; color: #fff; }
    </style>
@endpush

@section('sidebar')
    @include($sidebar)
@endsection

@section('content')
@if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@if ($modulo === 'archivos')
    <div class="ga-tabs">
        @foreach ($tabs as $t)
            <a href="{{ route('archivos.index', ['tab' => $t]) }}" class="{{ $tab === $t ? 'on' : '' }}">{{ $categorias[$t] }}</a>
        @endforeach
    </div>
@else
    <div class="ga-card">
        <h5>Recursos SIAGIE</h5>
        <p class="mb-0 text-muted">La dirección sube aquí formatos y recursos para que los docentes los descarguen y llenen. Los docentes devuelven lo completado en “Mis entregas”.</p>
    </div>
@endif

@if ($puedeSubirRecurso)
    <div class="ga-card">
        <h5>Subir {{ $modulo === 'siagie' ? 'recurso' : 'archivo' }} a “{{ $categorias[$tab] }}”</h5>
        <form method="POST" action="{{ route('archivos.subir') }}" enctype="multipart/form-data" class="ga-form mt-3">
            @csrf
            <input type="hidden" name="categoria" value="{{ $tab }}">
            <input type="hidden" name="tipo" value="recurso">
            <div><label>Título</label><input name="titulo" required maxlength="160" placeholder="Ej. Nómina de matrícula 2026"></div>
            <div><label>Descripción (opcional)</label><input name="descripcion" maxlength="600"></div>
            <div><label>Archivo (máx. 20 MB)</label><input type="file" name="archivo" required></div>
            <button class="ga-btn" type="submit">Subir</button>
        </form>
    </div>
@endif

@if ($puedeSubirEntrega && ! $esGestor)
    <div class="ga-card">
        <h5>Mis entregas</h5>
        <p class="text-muted">Sube el formato SIAGIE ya llenado. Solo tú y la dirección lo ven.</p>
        <form method="POST" action="{{ route('archivos.subir') }}" enctype="multipart/form-data" class="ga-form mt-2">
            @csrf
            <input type="hidden" name="categoria" value="siagie">
            <input type="hidden" name="tipo" value="entrega">
            <div><label>Título</label><input name="titulo" required maxlength="160" placeholder="Ej. Registro 3.º A — Bimestre I"></div>
            <div><label>Comentario (opcional)</label><input name="descripcion" maxlength="600"></div>
            <div><label>Archivo (máx. 20 MB)</label><input type="file" name="archivo" required></div>
            <button class="ga-btn" type="submit">Entregar</button>
        </form>
    </div>
@endif

<div class="ga-card">
    <h5>{{ $categorias[$tab] }}</h5>
    @if ($lista->isEmpty())
        <p class="text-muted mb-0 mt-2">Aún no hay archivos en esta sección.</p>
    @else
        <div class="table-responsive mt-2">
            <table class="ga">
                <thead><tr><th></th><th>Título</th><th>Subido por</th><th>Fecha</th><th>Tamaño</th><th></th></tr></thead>
                <tbody>
                    @foreach ($lista as $a)
                        <tr>
                            <td><span class="ga-ico">{{ strtoupper(pathinfo($a->nombre_original, PATHINFO_EXTENSION)) }}</span></td>
                            <td>
                                <b>{{ $a->titulo }}</b>
                                @if ($tab === 'siagie')<span class="ga-tipo {{ $a->tipo }}">{{ $a->tipo === 'entrega' ? 'Entrega' : 'Recurso' }}</span>@endif
                                @if ($a->descripcion)<br><small class="text-muted">{{ $a->descripcion }}</small>@endif
                            </td>
                            <td>{{ $a->subidoPor?->name ?? '—' }}</td>
                            <td>{{ $a->created_at->format('d/m/Y') }}</td>
                            <td>{{ $a->tamanoLegible() }}</td>
                            <td class="ga-acc text-end">
                                <a href="{{ route('archivos.descargar', $a) }}">Descargar</a>
                                @if ($esGestor || ($a->tipo === 'entrega' && $a->subido_por === auth()->id()))
                                    <form method="POST" action="{{ route('archivos.eliminar', $a) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este archivo?')">
                                        @csrf @method('DELETE')
                                        <button class="del" type="submit">Eliminar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
