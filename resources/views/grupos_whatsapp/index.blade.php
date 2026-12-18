@extends('layouts.mantis')

@php $tipos = \App\Models\GrupoWhatsapp::TIPOS; @endphp
@section('title', 'Grupos de WhatsApp | R.A.S')
@section('page-title', 'Grupos de WhatsApp')
@section('body-class', 'role-' . $cssRol)

@push('styles')
    @php $hoja = $cssRol === 'estudiante' ? 'secretaria' : $cssRol; @endphp
    <link rel="stylesheet" href="{{ url('css/' . $hoja . '-dashboard.css') }}?v={{ filemtime(public_path('css/' . $hoja . '-dashboard.css')) }}">
    <style>
        .gw-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 22px 26px; margin-bottom: 18px; }
        .gw-card h5 { font-weight: 800; color: #0f1742; margin: 0 0 4px; }
        .gw-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .gw-tabs a { padding: 9px 18px; border-radius: 12px; background: #eef1fb; color: #1d2a7a; font-weight: 800; text-decoration: none; }
        .gw-tabs a.on { background: #0f1742; color: #fff; }
        .gw-form { display: grid; grid-template-columns: 1.6fr 1fr 1fr 1.2fr 2fr auto; gap: 12px; align-items: end; }
        .gw-form label { display: block; font-size: .72rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; color: #5b6182; margin-bottom: 4px; }
        .gw-form input, .gw-form select { width: 100%; border: 1.5px solid #d4d9ee; border-radius: 10px; padding: 8px 10px; background: #fff; color: #0f1742; }
        .gw-btn { height: 42px; padding: 0 20px; border: 0; border-radius: 10px; background: linear-gradient(135deg, #ff2b2b, #d40000); color: #fff; font-weight: 800; cursor: pointer; }
        .gw-btn.claro { background: #eef1fb; color: #1d2a7a; }
        .gw-wa { display: inline-flex; align-items: center; gap: 10px; padding: 10px 18px; border-radius: 999px; background: #4caf50; color: #fff !important; font-weight: 700; text-decoration: none; box-shadow: 0 6px 16px rgba(76, 175, 80, .35); transition: transform .15s, box-shadow .15s; }
        .gw-wa:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(76, 175, 80, .45); }
        .gw-wa svg { width: 26px; height: 26px; }
        .gw-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
        .gw-item { background: #fff; border: 1px solid #e3e7f5; border-radius: 16px; padding: 18px 20px; display: flex; flex-direction: column; gap: 10px; box-shadow: 0 6px 20px rgba(17, 26, 82, .07); }
        .gw-item b { color: #0f1742; font-size: 1.02rem; }
        .gw-tag { align-self: flex-start; padding: 2px 10px; border-radius: 999px; font-size: .72rem; font-weight: 800; background: #eef1fb; color: #1d2a7a; }
        table.gw { width: 100%; border-collapse: collapse; }
        table.gw th { text-align: left; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #5b6182; padding: 8px 10px; border-bottom: 2px solid #e3e7f5; }
        table.gw td { padding: 8px 10px; border-bottom: 1px solid #eef1fb; vertical-align: middle; }
        table.gw input, table.gw select { border: 1.5px solid #d4d9ee; border-radius: 8px; padding: 5px 8px; width: 100%; background: #fff; color: #0f1742; }
        .gw-off { opacity: .55; }
        @media (max-width: 1000px) { .gw-form { grid-template-columns: 1fr; } }
        html[data-bs-theme="dark"] .gw-card, html[data-bs-theme="dark"] .gw-item { background: #141b4a; border-color: #2a3380; } html[data-bs-theme="dark"] .gw-card h5, html[data-bs-theme="dark"] .gw-item b { color: #fff; }
        html[data-bs-theme="dark"] .gw-tabs a { background: #1d2670; color: #cfd6ff; } html[data-bs-theme="dark"] .gw-tabs a.on { background: #fc0000; color: #fff; }
        html[data-bs-theme="dark"] table.gw td { border-color: #2a3380; color: #e8ecff; } html[data-bs-theme="dark"] table.gw th { color: #b9c2ee; border-color: #2a3380; }
        html[data-bs-theme="dark"] .gw-form input, html[data-bs-theme="dark"] .gw-form select, html[data-bs-theme="dark"] table.gw input, html[data-bs-theme="dark"] table.gw select { background: #0f1642; color: #fff; border-color: #3a46a0; }
    </style>
@endpush

@section('sidebar')
    @include($sidebar)
@endsection

@section('content')
@if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

@php
    $wa = '<svg viewBox="0 0 24 24" fill="#fff"><path d="M12.04 2a9.9 9.9 0 0 0-8.4 15.1L2 22l5.04-1.6A9.9 9.9 0 1 0 12.04 2zm0 1.8a8.1 8.1 0 0 1 0 16.2 8 8 0 0 1-4.2-1.2l-.3-.2-3 .9.9-2.9-.2-.3A8.1 8.1 0 0 1 12.04 3.8zm-3.1 4c-.2 0-.5.1-.7.3-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.2 2.4.9 2.9.7 3.4.7.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.7-.4l-1.7-.8c-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-.8-.4-1.7-.8-2.5-1.8-.4-.4-.7-1-1-1.5-.1-.2 0-.3.1-.5l.4-.5c.1-.1.2-.3.2-.5s0-.3-.1-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4z"/></svg>';
@endphp

@if ($esAdmin)
    <div class="gw-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5>Grupos de WhatsApp del colegio</h5>
                <p class="mb-0 text-muted">Crea el grupo en WhatsApp, copia su enlace de invitación y pégalo aquí. Alumnos y docentes verán el botón para unirse a su grupo.</p>
            </div>
            <form method="POST" action="{{ route('grupos-whatsapp.generar') }}" onsubmit="return confirm('Crear los grupos que faltan: alumnos y padres por grado, docentes y coordinadores por nivel?')">
                @csrf
                <button class="gw-btn" type="submit">Generar grupos por grado y nivel</button>
            </form>
        </div>
    </div>

    <div class="gw-card">
        <h5>Nuevo grupo</h5>
        <form method="POST" action="{{ route('grupos-whatsapp.store') }}" class="gw-form mt-3">
            @csrf
            <div><label>Nombre</label><input name="nombre" required maxlength="150" placeholder="Ej. Padres de familia · 3ro de Primaria"></div>
            <div><label>Tipo</label><select name="tipo" required>@foreach ($tipos as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label>Nivel</label><select name="nivel"><option value="">—</option>@foreach (\App\Models\GrupoWhatsapp::NIVELES as $n)<option>{{ $n }}</option>@endforeach</select></div>
            <div><label>Grado</label><select name="grado_id"><option value="">Todo el nivel</option>@foreach ($grados as $g)<option value="{{ $g->id }}">{{ $g->nombre }}</option>@endforeach</select></div>
            <div><label>Enlace de invitación</label><input name="enlace" type="url" maxlength="300" placeholder="https://chat.whatsapp.com/..."></div>
            <div><label>Curso (opcional)</label><select name="curso_id"><option value="">—</option>@foreach ($cursos as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
            <div><label>Docente del curso (opcional)</label><select name="docente_id"><option value="">—</option>@foreach ($personas as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <div style="grid-column:1/-1"><label>Solo para estas personas (opcional; con Ctrl se eligen varias)</label><select name="miembros[]" multiple size="6" style="height:auto">@foreach ($personas as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
            <button class="gw-btn" type="submit">Agregar</button>
        </form>
    </div>
@endif

<div class="gw-tabs">
    <a href="{{ route('grupos-whatsapp.index') }}" class="{{ $tipo ? '' : 'on' }}">Todos</a>
    @foreach ($tipos as $k => $v)
        <a href="{{ route('grupos-whatsapp.index', ['tipo' => $k]) }}" class="{{ $tipo === $k ? 'on' : '' }}">{{ $v }}</a>
    @endforeach
</div>

@if ($esAdmin)
    <div class="gw-card" style="overflow-x:auto">
        <table class="gw">
            <thead><tr><th>Nombre</th><th>Tipo</th><th>Nivel</th><th>Grado</th><th>Curso / docente / personas</th><th>Enlace</th><th>Activo</th><th></th></tr></thead>
            <tbody>
            @forelse ($grupos as $g)
                <tr class="{{ $g->activo ? '' : 'gw-off' }}">
                    <td><input form="gw-{{ $g->id }}" name="nombre" value="{{ $g->nombre }}" required></td>
                    <td><select form="gw-{{ $g->id }}" name="tipo">@foreach ($tipos as $k => $v)<option value="{{ $k }}" @selected($g->tipo === $k)>{{ $v }}</option>@endforeach</select></td>
                    <td><select form="gw-{{ $g->id }}" name="nivel"><option value="">—</option>@foreach (\App\Models\GrupoWhatsapp::NIVELES as $n)<option @selected($g->nivel === $n)>{{ $n }}</option>@endforeach</select></td>
                    <td><select form="gw-{{ $g->id }}" name="grado_id"><option value="">Todo el nivel</option>@foreach ($grados as $gr)<option value="{{ $gr->id }}" @selected($g->grado_id === $gr->id)>{{ $gr->nombre }}</option>@endforeach</select></td>
                    <td style="min-width:200px">
                        <select form="gw-{{ $g->id }}" name="curso_id"><option value="">Sin curso</option>@foreach ($cursos as $c)<option value="{{ $c->id }}" @selected((int) $g->curso_id === $c->id)>{{ $c->nombre }}</option>@endforeach</select>
                        <select form="gw-{{ $g->id }}" name="docente_id" class="mt-1"><option value="">Sin docente</option>@foreach ($personas as $p)<option value="{{ $p->id }}" @selected((int) $g->docente_id === $p->id)>{{ $p->name }}</option>@endforeach</select>
                        <details class="mt-1"><summary>{{ $g->miembros->count() ? $g->miembros->count() . ' persona(s) elegidas' : 'Elegir personas' }}</summary>
                            <select form="gw-{{ $g->id }}" name="miembros[]" multiple size="6" style="height:auto">@foreach ($personas as $p)<option value="{{ $p->id }}" @selected($g->miembros->contains('id', $p->id))>{{ $p->name }}</option>@endforeach</select></details>
                    </td>
                    <td style="min-width:220px"><input form="gw-{{ $g->id }}" name="enlace" type="url" value="{{ $g->enlace }}" placeholder="Falta el enlace"></td>
                    <td class="text-center"><input form="gw-{{ $g->id }}" type="checkbox" name="activo" value="1" @checked($g->activo) style="width:auto"></td>
                    <td style="white-space:nowrap">
                        <button form="gw-{{ $g->id }}" class="gw-btn claro" style="height:34px;padding:0 14px" type="submit">Guardar</button>
                        @if ($g->enlace && $g->activo)<a class="gw-wa" style="padding:5px 12px;font-size:.8rem" href="{{ $g->enlace }}" target="_blank" rel="noopener">Abrir</a>@endif
                        <form method="POST" action="{{ route('grupos-whatsapp.destroy', $g) }}" class="d-inline" onsubmit="return confirm('Eliminar este grupo?')">@csrf @method('DELETE')<button class="gw-btn claro" style="height:34px;padding:0 12px;color:#d40000" type="submit">Eliminar</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Aún no hay grupos. Usa “Generar grupos por grado y nivel” o agrega uno.</td></tr>
            @endforelse
            </tbody>
        </table>
        @foreach ($grupos as $g)
            <form method="POST" action="{{ route('grupos-whatsapp.update', $g) }}" id="gw-{{ $g->id }}" hidden>@csrf @method('PUT')</form>
        @endforeach
    </div>
@else
    @if ($grupos->isEmpty())
        <div class="gw-card text-center text-muted">Todavía no hay grupos de WhatsApp disponibles para ti.</div>
    @else
        <div class="gw-grid">
            @foreach ($grupos as $g)
                <div class="gw-item">
                    <span class="gw-tag">{{ $tipos[$g->tipo] ?? $g->tipo }}</span>
                    <b>{{ $g->nombre }}</b>@if ($g->curso || $g->docente)<div class="small text-muted">{{ $g->curso?->nombre }}{{ $g->curso && $g->docente ? ' · ' : '' }}{{ $g->docente?->name }}</div>@endif
                    <a class="gw-wa" href="{{ $g->enlace }}" target="_blank" rel="noopener">Ingresa al grupo de WhatsApp {!! $wa !!}</a>
                </div>
            @endforeach
        </div>
    @endif
@endif
@endsection
