@extends('layouts.mantis')

@section('title', 'Importar alumnos | R.A.S')
@section('page-title', 'Importar alumnos matriculados')
@section('body-class', auth()->user()->hasRole('SuperAdmin') ? 'role-superadmin' : 'role-secretaria')

@push('styles')
    @if (auth()->user()->hasRole('SuperAdmin'))
        <link rel="stylesheet" href="{{ url('css/superadmin-dashboard.css') }}">
    @endif
    <link rel="stylesheet" href="{{ url('css/secretaria-dashboard.css') }}">
    <style>
        .im-card { background: #fff; border: 1px solid #e3e7f5; border-radius: 18px; box-shadow: 0 8px 26px rgba(17, 26, 82, .07); padding: 24px 28px; margin-top: 18px; }
        .im-card h5 { font-weight: 800; color: #0f1742; margin: 0 0 4px; }
        .im-hero { background: linear-gradient(135deg, #0b1644, #223299); color: #fff; border-radius: 18px; padding: 26px 30px; margin-top: 18px; position: relative; overflow: hidden; }
        .im-hero::after { content: ''; position: absolute; right: -30px; top: -30px; width: 180px; height: 180px; border-radius: 50%; background: rgba(252, 0, 0, .35); }
        .im-hero h4 { margin: 0 0 6px; font-weight: 800; color: #fff; }
        .im-hero p { margin: 0; color: #cfd6ff; max-width: 640px; }
        .im-pasos { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-top: 16px; }
        .im-paso { display: flex; gap: 12px; align-items: flex-start; background: #f3f5fd; border-radius: 14px; padding: 14px 16px; }
        .im-paso b { display: grid; place-items: center; flex: 0 0 30px; height: 30px; border-radius: 50%; background: #fc0000; color: #fff; font-weight: 800; }
        .im-paso span { color: #1d2a7a; font-weight: 600; font-size: .92rem; }
        .im-btn { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 22px; border: 0; border-radius: 12px; font-weight: 800; text-decoration: none; cursor: pointer; background: linear-gradient(135deg, #ff2b2b, #d40000); color: #fff !important; }
        .im-btn.azul { background: linear-gradient(135deg, #223299, #0b1644); }
        .im-btn.claro { background: #eef1fb; color: #1d2a7a !important; }
        .im-file { border: 2px dashed #b9c2ee; border-radius: 14px; padding: 22px; background: #fafbff; }
        .im-chips { display: flex; flex-wrap: wrap; gap: 10px; margin: 14px 0; }
        .im-chip { padding: 8px 16px; border-radius: 999px; font-weight: 800; font-size: .9rem; }
        .im-chip.nuevo { background: #e3f6ea; color: #137a3c; } .im-chip.existente { background: #e4e8fb; color: #1d2a7a; } .im-chip.error { background: #fde4e4; color: #c40000; }
        table.im { width: 100%; border-collapse: collapse; font-size: .88rem; }
        table.im th { background: #0b1644; color: #fff; text-align: left; padding: 9px 10px; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; position: sticky; top: 0; }
        table.im td { padding: 8px 10px; border-bottom: 1px solid #eef1fb; vertical-align: top; }
        table.im tr.error td { background: #fff3f3; } table.im tr.existente td { background: #f6f7ff; }
        .im-tag { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .72rem; font-weight: 800; }
        .im-tag.nuevo { background: #e3f6ea; color: #137a3c; } .im-tag.existente { background: #e4e8fb; color: #1d2a7a; } .im-tag.error { background: #fde4e4; color: #c40000; }
        .im-err { color: #c40000; font-weight: 600; }
        .im-alerta { background: #fff1f1; border: 1.5px solid #fc0000; border-left-width: 6px; border-radius: 12px; padding: 14px 18px; margin: 0 0 14px; color: #8a0000; }
        .im-alerta b { display: block; font-size: 1rem; color: #c40000; margin-bottom: 4px; } .im-alerta ul { margin: 4px 0 8px 18px; padding: 0; } .im-alerta--suave { background: #fff8e6; border-color: #e0a100; color: #6b4a00; }
        html[data-bs-theme="dark"] .im-alerta { background: #3a1822; color: #ffd0d0; } html[data-bs-theme="dark"] .im-alerta--suave { background: #3a3000; color: #ffe9a8; }
        .im-scroll { max-height: 520px; overflow: auto; border: 1px solid #e3e7f5; border-radius: 12px; }
        html[data-bs-theme="dark"] .im-card { background: #141b4a; border-color: #2a3380; } html[data-bs-theme="dark"] .im-card h5 { color: #fff; }
        html[data-bs-theme="dark"] .im-paso { background: #1d2670; } html[data-bs-theme="dark"] .im-paso span { color: #e8ecff; }
        html[data-bs-theme="dark"] .im-file { background: #0f1642; border-color: #3a46a0; } html[data-bs-theme="dark"] table.im td { border-color: #2a3380; color: #e8ecff; }
        html[data-bs-theme="dark"] table.im tr.error td { background: #3a1822; } html[data-bs-theme="dark"] table.im tr.existente td { background: #1a2260; }
    </style>
@endpush

@section('sidebar')
    @if (auth()->user()->hasRole('SuperAdmin'))
        @include('admin.partials.sidebar')
    @else
        @include('secretaria.partials.sidebar')
    @endif
@endsection

@section('content')
    @if ($errors->any())<div class="alert alert-danger mt-3">{{ $errors->first() }}</div>@endif

    <div class="im-hero">
        <h4>Carga masiva de alumnos matriculados</h4>
        <p>Sube un Excel con tus alumnos y el sistema crea de una vez el alumno, su usuario, su matrícula del año {{ $anio?->nombre }} y su apoderado.</p>
        <div class="mt-3 d-flex flex-wrap gap-2">
            <a class="im-btn" href="{{ route('secretaria.estudiantes.importar.plantilla') }}">⬇ Descargar plantilla Excel</a>
            <a class="im-btn claro" href="{{ route('secretaria.estudiantes.index') }}">← Volver a alumnos</a>
        </div>
    </div>

    @if ($resultado)
        <div class="im-card">
            <h5>Importación terminada</h5>
            <div class="im-chips">
                <span class="im-chip nuevo">{{ count($resultado['creados']) }} alumnos nuevos creados</span>
                <span class="im-chip existente">{{ $resultado['actualizados'] }} matrículas actualizadas</span>
                @if ($resultado['fallos'])<span class="im-chip error">{{ count($resultado['fallos']) }} con error al guardar</span>@endif
            </div>
            @foreach ($resultado['fallos'] as $m)<div class="im-err">{{ $m }}</div>@endforeach
            <p class="text-muted mb-3">Cada alumno nuevo entra con su DNI (o código provisional) como usuario y clave.</p>
            <div class="d-flex flex-wrap gap-2">
                @if ($resultado['creados'])<a class="im-btn azul" href="{{ route('secretaria.estudiantes.importar.credenciales') }}">⬇ Descargar usuarios y claves</a>@endif
                <form method="POST" action="{{ route('secretaria.estudiantes.importar.limpiar') }}">@csrf<button class="im-btn claro" type="submit">Importar otro archivo</button></form>
            </div>
        </div>
    @elseif ($vista)
        @php $res = $vista['resumen']; $aptos = $res['nuevos'] + $res['existentes']; @endphp
        <div class="im-card">
            <h5>Vista previa · {{ count($vista['filas']) }} filas leídas</h5>
            <div class="im-chips">
                <span class="im-chip nuevo">{{ $res['nuevos'] }} alumnos nuevos</span>
                <span class="im-chip existente">{{ $res['existentes'] }} ya existen (se actualiza su matrícula)</span>
                <span class="im-chip error">{{ $res['errores'] }} con errores (no se importan)</span>
            </div>
            @if (! empty($vista['faltantes']))
                <div class="im-alerta" role="alert">
                    <b>⚠ Hay secciones que no existen en el año {{ $vista['anio'] }}</b>
                    <ul>
                        @foreach ($vista['faltantes'] as $sec => $filas)
                            <li><strong>{{ $sec }}</strong> · filas {{ implode(', ', $filas) }}</li>
                        @endforeach
                    </ul>
                    <span>Esos alumnos no se importarán. Crea la sección en Director → Secciones (o corrige la letra en el Excel) y vuelve a subir el archivo.</span>
                </div>
            @endif
            @if ($res['errores'])
                <div class="im-alerta im-alerta--suave">
                    {{ $res['errores'] }} fila(s) con errores no se importarán; las demás sí. Mira la columna <b>Observaciones</b> en rojo para ver qué corregir.
                </div>
            @endif
            <div class="im-scroll">
                <table class="im">
                    <thead><tr><th>Fila</th><th>Estado</th><th>Alumno</th><th>DNI</th><th>Grado y sección</th><th>Apoderado</th><th>Observaciones</th></tr></thead>
                    <tbody>
                    @foreach ($vista['filas'] as $f)
                        <tr class="{{ $f['estado'] }}">
                            <td>{{ $f['fila'] }}</td>
                            <td><span class="im-tag {{ $f['estado'] }}">{{ ['nuevo' => 'Nuevo', 'existente' => 'Existente', 'error' => 'Error'][$f['estado']] }}</span></td>
                            <td><b>{{ $f['apellidos'] }}</b>, {{ $f['nombres'] }}</td>
                            <td>{{ $f['dni'] ?: '—' }}</td>
                            <td>{{ $f['destino'] }}</td>
                            <td>{{ $f['apo_nombres'] ? $f['apo_apellidos'] . ', ' . $f['apo_nombres'] : '—' }}</td>
                            <td class="im-err">{{ implode(' · ', $f['errores']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                @if ($aptos)
                    <form method="POST" action="{{ route('secretaria.estudiantes.importar.confirmar') }}" onsubmit="return confirm('Importar {{ $aptos }} alumnos?')">@csrf
                        <button class="im-btn" type="submit">Confirmar e importar {{ $aptos }} alumnos</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('secretaria.estudiantes.importar.limpiar') }}">@csrf<button class="im-btn claro" type="submit">Cancelar y subir otro archivo</button></form>
            </div>
        </div>
    @else
        <div class="im-card">
            <h5>Cómo funciona</h5>
            <div class="im-pasos">
                <div class="im-paso"><b>1</b><span>Descarga la plantilla y llénala: una fila por alumno.</span></div>
                <div class="im-paso"><b>2</b><span>Súbela aquí y revisa la vista previa con los errores.</span></div>
                <div class="im-paso"><b>3</b><span>Confirma: se crean alumnos, usuarios, matrículas y apoderados.</span></div>
            </div>
        </div>
        <div class="im-card">
            <h5>Subir Excel</h5>
            <form method="POST" action="{{ route('secretaria.estudiantes.importar.previsualizar') }}" enctype="multipart/form-data">
                @csrf
                <div class="im-file mb-3"><input type="file" name="archivo" accept=".xlsx,.xls" required class="form-control"></div>
                <button class="im-btn" type="submit">Revisar archivo</button>
            </form>
        </div>
    @endif
@endsection
