@extends('layouts.sitio')

@section('title', 'Requisitos de matrícula ' . $anio)
@section('meta', 'Pasos y documentos para matricular a tu hijo en ' . ($institucion->nombre ?: 'R.A.S') . ' según el tipo de matrícula.')

@section('content')
@php
    $wa = preg_replace('/\D+/', '', $institucion->whatsapp ?: ($institucion->telefono_central ?? ''));
    $waUrl = $wa ? 'https://wa.me/51' . $wa . '?text=' . rawurlencode('Hola, quisiera información sobre los requisitos de matrícula ' . $anio) : null;

    $pasosNuevo = [
                ['titulo' => 'Solicitud de admisión', 'icono' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>', 'items' => [
                    'Solicitud de admisión (Secretaría).',
                    'Boleta de calificaciones.',
                    'Copia del DNI del estudiante.',
                    'Partida o acta de nacimiento.',
                    'Constancia de buena conducta.',
                    'Cuota de ingreso (Caja).',
                ]],
                ['titulo' => 'Entrevistas', 'icono' => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>', 'items' => [
                    'Entrevista psicológica (postulante y padres).',
                    'Entrevista de evaluación de perfil académico.',
                ]],
                ['titulo' => 'Verificación y matrícula', 'icono' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>', 'items' => [
                    'Verificación de requisitos:',
                    ['sub' => [
                        'Boleta de calificaciones.',
                        'Ficha única de matrícula (SIAGIE).',
                        'Certificados de estudios.',
                        'Copia de DNI legalizada del estudiante y copia simple de los padres.',
                        'Partida de nacimiento original del estudiante.',
                        'Fotografía tamaño carnet a color.',
                        'Constancia de no adeudar.',
                        'Certificado de buena conducta.',
                    ]],
                    'Pago de matrícula (Caja).',
                    'Matrícula y firma de documentos.',
                ]],
            ];

    // Cada tipo de matrícula: lista de pasos (titulo + items). Un tipo sin pasos muestra el aviso de "por confirmar".
    $tipos = [
        'nuevo' => [
            'titulo' => 'Alumno nuevo',
            'icono' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
            'resumen' => 'Para estudiantes que ingresan por primera vez al colegio.',
            'pasos' => $pasosNuevo,
        ],
        'traslado' => [
            'titulo' => 'Alumno traslado',
            'icono' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'resumen' => 'Para estudiantes que vienen de otro colegio durante el año.',
            'pasos' => [
                ['titulo' => 'Informes y solicitud', 'icono' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>', 'items' => [
                    'Informes y solicitud de vacante (Secretaría).',
                    'Verificación de vacante disponible según grado y sección.',
                ]],
                ['titulo' => 'Entrevista', 'icono' => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/>', 'items' => [
                    'Entrevista con los padres y el estudiante.',
                    'Evaluación de nivelación académica, si corresponde.',
                ]],
                ['titulo' => 'Documentos y matrícula', 'icono' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>', 'items' => [
                    'Presenta los documentos:',
                    ['sub' => [
                        'Resolución o constancia de traslado del colegio de origen.',
                        'Ficha única de matrícula (SIAGIE) con la autorización de traslado.',
                        'Certificados de estudios de los años cursados.',
                        'Boleta de calificaciones del año en curso.',
                        'Constancia de no adeudar del colegio de origen.',
                        'Copia de DNI del estudiante y copia simple de los padres.',
                        'Partida de nacimiento original del estudiante.',
                        'Constancia de buena conducta.',
                        'Fotografía tamaño carnet a color.',
                    ]],
                    'Pago de matrícula (Caja).',
                    'Matrícula y firma de documentos.',
                ]],
            ],
        ],
        'regular' => [
            'titulo' => 'Alumno regular',
            'icono' => '<path d="M4 4v6h6"/><path d="M20 20v-6h-6"/><path d="M5.5 15A8 8 0 0 0 20 14M18.5 9A8 8 0 0 0 4 10"/>',
            'resumen' => 'Para estudiantes del colegio que continúan al siguiente año.',
            'pasos' => [
                ['titulo' => 'Informes y requisitos', 'icono' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>', 'items' => [
                    'Informes (Secretaría).',
                    'Presenta los requisitos:',
                    ['sub' => [
                        'Boleta de calificaciones.',
                        'Pago por derecho de matrícula (ratificación).',
                        'Llenar la ficha de actualización de datos.',
                    ]],
                ]],
                ['titulo' => 'Matrícula', 'icono' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>', 'items' => [
                    'Matrícula y firma de documentos.',
                ]],
            ],
        ],
    ];
@endphp

<section class="sw-page sw-req">
    <div class="sw-shell">
        <div class="sw-page__head">
            <span class="sw-eyebrow" style="justify-content:center;">Admisión</span>
            <h1>Requisitos de matrícula {{ $anio }}</h1>
            <p>Elige el tipo de matrícula y revisa los pasos y documentos que necesitas.</p>
        </div>

        <div class="sw-req__grid">
            <div class="sw-req__tabs" role="tablist" aria-label="Tipo de matrícula">
                @foreach ($tipos as $clave => $t)
                    <button type="button" role="tab" class="sw-req__tab {{ $loop->first ? 'is-active' : '' }}" data-tipo="{{ $clave }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $t['icono'] !!}</svg>
                        <span><b>{{ $t['titulo'] }}</b><small>{{ $t['resumen'] }}</small></span>
                    </button>
                @endforeach
            </div>

            <div class="sw-req__panels">
                @foreach ($tipos as $clave => $t)
                    <section class="sw-req__panel {{ $loop->first ? 'is-active' : '' }}" id="req-{{ $clave }}" role="tabpanel">
                        <h2>{{ $t['titulo'] }}</h2>

                        @if ($t['pasos'])
                            <div class="sw-req__pasos">
                                @foreach ($t['pasos'] as $p)
                                    <article class="sw-req__paso {{ $loop->last ? 'sw-req__paso--ancho' : '' }}">
                                        <header>
                                            <span class="sw-req__n">{{ $loop->iteration }}</span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $p['icono'] !!}</svg>
                                            <h3>Paso {{ $loop->iteration }} · {{ $p['titulo'] }}</h3>
                                        </header>
                                        <ul>
                                            @foreach ($p['items'] as $it)
                                                @if (is_array($it))
                                                    <li class="sw-req__sub"><ul>@foreach ($it['sub'] as $s)<li>{{ $s }}</li>@endforeach</ul></li>
                                                @else
                                                    <li>{{ $it }}</li>
                                                @endif
                                            @endforeach
                                        </ul>
                                    </article>
                                @endforeach
                            </div>
                        @else
                            <div class="sw-req__pendiente">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
                                <div>
                                    <strong>Estamos preparando esta información.</strong>
                                    <p>Mientras tanto, consulta los requisitos de {{ mb_strtolower($t['titulo']) }} en Secretaría o escríbenos por WhatsApp.</p>
                                </div>
                            </div>
                        @endif

                        <div class="sw-req__acciones">
                            <a class="sw-btn sw-btn--gold" href="{{ route('preinscripcion.formulario') }}">Admisión {{ $anio }}</a>
                            @if ($waUrl)
                                <a class="sw-btn sw-btn--ghost" href="{{ $waUrl }}" target="_blank" rel="noopener">Consultar por WhatsApp</a>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        var tabs = document.querySelectorAll('.sw-req__tab'), paneles = document.querySelectorAll('.sw-req__panel');
        function ir(tipo) {
            tabs.forEach(function (t) { var on = t.dataset.tipo === tipo; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on); });
            paneles.forEach(function (p) { p.classList.toggle('is-active', p.id === 'req-' + tipo); });
            try { history.replaceState(null, '', '#' + tipo); } catch (e) {}
        }
        tabs.forEach(function (t) { t.addEventListener('click', function () { ir(t.dataset.tipo); }); });
        var h = location.hash.replace('#', ''); if (h && document.getElementById('req-' + h)) ir(h);
    })();
</script>
@endsection
