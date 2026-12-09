@php
    $nombre = $institucion->nombre ?: 'R.A.S';
    $sigla = $institucion->sigla ?: 'R.A.S';

    $telefonos = array_values(array_filter([
        $institucion->telefono_central,
        $institucion->telefono_secundaria,
        $institucion->telefono_adicional,
    ]));

    // Texto de apoyo por nivel para las tarjetas.
    $descripcionNivel = [
        'Inicial' => 'Primeros pasos en un entorno seguro y afectuoso, donde el juego, la exploración y la formación en valores despiertan el gusto por aprender.',
        'Primaria' => 'Bases sólidas en comunicación, matemática, ciencia y fe, con acompañamiento personalizado y proyectos que despiertan la curiosidad.',
        'Secundaria' => 'Formación preuniversitaria con liderazgo, investigación y tecnología, preparando estudiantes íntegros para la vida y el servicio.',
    ];

    $ordenNiveles = ['Inicial', 'Primaria', 'Secundaria'];

    $wa = preg_replace('/\D+/', '', $institucion->whatsapp ?: ($telefonos[0] ?? ''));
    $waUrl = $wa ? 'https://wa.me/51' . $wa . '?text=' . rawurlencode('Hola, quisiera información sobre las matrículas 2027 de ' . ($institucion->nombre ?: 'Real American School')) : null;
    $redes = array_filter([
        'Instagram' => $institucion->instagram_url,
        'TikTok' => $institucion->tiktok_url,
        'Facebook' => $institucion->facebook_url,
        'Messenger' => $institucion->messenger_url,
    ]);
    $iconoRed = [
        'Instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/>',
        'TikTok' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.3 2.6 2 4.4 5 4.7"/>',
        'Facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8.5A.5.5 0 0 1 14 8z"/>',
        'Messenger' => '<path d="M12 3C6.8 3 3 6.9 3 11.6c0 2.6 1.2 4.9 3.1 6.4V21l3-1.7c.9.3 1.9.4 2.9.4 5.2 0 9-3.9 9-8.6S17.2 3 12 3z"/><path d="m7.5 13.5 3-3.2 2 2 3.5-3"/>',
    ];
@endphp


    {{-- ══════════ Barra de contacto ══════════ --}}
    <div class="sw-topbar">
        <div class="sw-shell">
            <div class="sw-topbar__list">
                @foreach ($telefonos as $telefono)
                    <a class="sw-topbar__item" href="tel:{{ preg_replace('/\s+/', '', $telefono) }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round">
                            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2 4.2 2 2 0 0 1 4 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.1a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>
                        </svg>
                        {{ $telefono }}
                    </a>
                @endforeach

                @if ($institucion->email)
                    <a class="sw-topbar__item" href="mailto:{{ $institucion->email }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"/>
                            <path d="m22 7-10 6L2 7"/>
                        </svg>
                        {{ $institucion->email }}
                    </a>
                @endif

                @if ($institucion->ciudad)
                    <span class="sw-topbar__item">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        {{ $institucion->ciudad }}, Perú
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- ══════════ Cabecera ══════════ --}}
    <header class="sw-header" id="swHeader">
        <div class="sw-shell">
            <a class="sw-brand" href="#inicio">
                <img class="sw-brand__full" src="{{ url('images/logo-ras-horizontal.png') }}" alt="{{ $nombre }}">
            </a>

            <nav class="sw-nav" id="swNav">
                <a class="sw-nav__link" href="#nosotros">Nosotros</a>
                @if (($noticias ?? collect())->isNotEmpty())
                    <a class="sw-nav__link" href="#noticias">Noticias</a>
                @endif
                <a class="sw-nav__link" href="#niveles">Niveles</a>
                <a class="sw-nav__link" href="#valores">Valores</a>
                <a class="sw-nav__link" href="#conocenos">Conócenos</a>
                <a class="sw-nav__link" href="#sedes">Sedes</a>
                <a class="sw-nav__link" href="#horarios">Horarios</a>
                <a class="sw-nav__link" href="#admision">Admisión</a>
                <a class="sw-nav__link" href="{{ route('sitio.requisitos') }}">Requisitos</a>
                <a class="sw-nav__link" href="#contacto">Contacto</a>
                <a class="sw-btn sw-btn--navy sw-solo-web" href="{{ route('login') }}">Intranet</a>
            </nav>

            <button class="sw-burger" id="swBurger" type="button" aria-label="Abrir menú" aria-expanded="false"
                aria-controls="swNav">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round">
                    <path d="M3 6h18M3 12h18M3 18h18"/>
                </svg>
            </button>
        </div>
    </header>

    {{-- ══════════ Portada ══════════ --}}
    <section class="sw-hero" id="inicio">
        <div class="sw-shell">
            <div>
                <span class="sw-eyebrow sw-eyebrow--light">
                    {{ $institucion->ciudad ? $institucion->ciudad . ' - Perú' : 'Perú' }}
                </span>

                <h1 class="sw-hero__title">
                    Formamos una generación de <span>líderes íntegros</span>
                </h1>

                @if ($institucion->lema)
                    <p class="sw-hero__lema">{{ $institucion->lema }}</p>
                @endif

                <div class="sw-hero__actions">
                    <a class="sw-btn sw-btn--gold"
                        href="{{ $campanaAdmision ? route('preinscripcion.formulario') : '#admision' }}">
                        {{ $campanaAdmision ? 'Inscríbete ' . $campanaAdmision->nombre : 'Proceso de admisión' }}
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor"
                            stroke-width="2.4" stroke-linecap="round">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </a>
                    <a class="sw-btn sw-btn--ghost" href="#nosotros">Conoce el colegio</a>
                </div>

                <div class="sw-hero__tags">
                    @foreach ($ordenNiveles as $nivel)
                        <span class="sw-tag">{{ $nivel }}</span>
                    @endforeach
                    <span class="sw-tag">Formación en valores</span>
                    <span class="sw-tag">Preuniversitario</span>
                </div>
            </div>

            @unless ($enPortada ?? false)
            <div class="sw-hero__crest">
                <div class="sw-crest">
                    <span class="sw-crest__ring"></span>
                    <x-brand-logo :alt="'Escudo de ' . $nombre" class="" />
                </div>
                <div class="sw-hero__foto" aria-hidden="true">
                    <div class="sw-wm">{{ $sigla }}</div>
                    <img src="{{ url('images/estudiante.webp') }}" alt="" width="520" height="520" loading="eager">
                    <div class="sw-script">Real <em>American</em> School</div>
                </div>
            </div>
            @endunless
        </div>
    </section>

    {{-- ══════════ Cifras ══════════ --}}
    <div class="sw-stats">
        <div class="sw-shell">
            <div class="sw-stats__grid">
                <div class="sw-stat">
                    <span class="sw-stat__num">3</span>
                    <span class="sw-stat__label">Niveles educativos</span>
                </div>
                <div class="sw-stat">
                    <span class="sw-stat__num">{{ $sedes->count() ?: 2 }}</span>
                    <span class="sw-stat__label">Locales</span>
                </div>
                <div class="sw-stat">
                    <span class="sw-stat__num">{{ $valores->count() }}</span>
                    <span class="sw-stat__label">Valores institucionales</span>
                </div>
                <div class="sw-stat">
                    <span class="sw-stat__num">100<small>%</small></span>
                    <span class="sw-stat__label">Formación en valores</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════ Noticias y avisos ══════════ --}}
    @if (($noticias ?? collect())->isNotEmpty())
        <section class="sw-section sw-noticias3d" id="noticias">
            <div class="sw-shell">
                <div class="sw-section__head sw-reveal">
                    <span class="sw-eyebrow">Noticias y avisos</span>
                    <h2>Lo último en {{ $sigla }}</h2>
                    <p>Admisión 2027, logros de nuestros estudiantes y actividades del colegio.</p>
                </div>

                <div class="sw-deck" id="swDeck" aria-label="Noticias del colegio">
                    <div class="sw-deck__scene">
                        <div class="sw-deck__stage">
                            @foreach ($noticias as $n)
                                <button type="button" class="sw-deck__card" data-noticia="{{ $n->id }}" aria-label="Ver {{ $n->titulo }}">
                                    @if ($n->imagen_url)
                                        <img src="{{ $n->imagen_url }}" alt="" loading="lazy" draggable="false">
                                    @endif
                                    <span class="sw-deck__info">
                                        <span class="sw-news__cat">{{ $n->categoria }}</span>
                                        @if ($n->fecha)<time datetime="{{ $n->fecha->toDateString() }}">{{ $n->fecha->locale('es')->isoFormat('D [de] MMMM, YYYY') }}</time>@endif
                                        <strong>{{ $n->titulo }}</strong>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="sw-deck__ctrl">
                        <button type="button" class="sw-deck__btn" data-deck="-1" aria-label="Noticia anterior">&larr;</button>
                        <span class="sw-deck__hint">Pasa el mouse sobre una noticia para verla de frente</span>
                        <button type="button" class="sw-deck__btn" data-deck="1" aria-label="Siguiente noticia">&rarr;</button>
                    </div>
                </div>
            </div>
        </section>

        <div class="sw-lightbox" id="swNoticia" role="dialog" aria-modal="true" hidden>
            <div class="sw-lightbox__panel">
                <button type="button" class="sw-lightbox__cerrar" id="swNoticiaCerrar" aria-label="Cerrar">&times;</button>
                <div class="sw-lightbox__img"><img id="swNoticiaImg" src="" alt=""></div>
                <div class="sw-lightbox__txt">
                    <span class="sw-news__cat sw-news__cat--inline" id="swNoticiaCat"></span>
                    <time id="swNoticiaFecha"></time>
                    <h3 id="swNoticiaTitulo"></h3>
                    <div id="swNoticiaTexto"></div>
                    @if ($waUrl)
                        <a class="sw-btn sw-btn--gold" href="{{ $waUrl }}" target="_blank" rel="noopener">Consultar por WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
        <script>
            /* Mazo 3D de noticias: tarjetas apiladas en profundidad que avanzan solas; al pasar el mouse la tarjeta se endereza y se adelanta */
            (function () {
                var deck = document.getElementById('swDeck'); if (!deck) return;
                var cards = [].slice.call(deck.querySelectorAll('.sw-deck__card')), n = cards.length; if (n < 2) { deck.classList.add('is-plano'); return; }
                var stage = deck.querySelector('.sw-deck__stage'), scene = deck.querySelector('.sw-deck__scene');
                var TILT = 7, YAW = -26, GAP = 170, VIS = Math.min(n, 5.4), SPEED = .14;
                var rm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                var off = 0, pend = 0, hov = -1, hovE = 0, flat = cards.map(function () { return 0; }), visible = true, last = 0, parar = false;
                stage.style.transform = 'rotateX(' + TILT + 'deg) rotateY(' + YAW + 'deg)';

                function pintar() {
                    cards.forEach(function (c, i) {
                        var t = (((i - off) % n) + n) % n;
                        var vis = Math.max(0, Math.min(1, t / .3)) * Math.max(0, Math.min(1, (VIS - t) / 1.6));
                        var f = flat[i], th = hov >= 0 ? (((hov - off) % n) + n) % n : 0;
                        var push = hov >= 0 && i !== hov ? (t < th ? -150 : 70) * hovE * Math.max(0, 1 - Math.abs(t - th) / 4) : 0;
                        c.style.transform = 'translate3d(' + (t * 86 + push) + 'px,' + (-t * 16) + 'px,' + (-t * GAP + f * (t * GAP + 130)) + 'px) rotateY(' + (-YAW * f) + 'deg) rotateX(' + (-TILT * f) + 'deg) scale(' + (1 + .06 * f) + ')';
                        c.style.opacity = (i === hov ? Math.max(vis, f) : vis).toFixed(3);
                        c.style.filter = i === hov || hovE < .02 ? '' : 'brightness(' + (1 - .5 * hovE).toFixed(2) + ')';
                        c.style.zIndex = f > .02 ? 999 : Math.round((n - t) * 10);
                        c.style.pointerEvents = vis < .15 ? 'none' : 'auto';
                        c.tabIndex = vis < .15 ? -1 : 0;
                    });
                }
                function tick(now) {
                    var dt = Math.min(.05, (now - last) / 1000 || .016); last = now;
                    if (visible && !document.hidden) {
                        if (!rm && hov < 0 && !parar) off += SPEED * dt;
                        if (Math.abs(pend) > .001) { var d = pend * Math.min(1, dt * 7); off += d; pend -= d; }
                        var k = 1 - Math.pow(.001, dt);
                        hovE += ((hov >= 0 ? 1 : 0) - hovE) * k;
                        cards.forEach(function (c, i) { flat[i] += ((i === hov ? 1 : 0) - flat[i]) * k * .9; });
                        pintar();
                    }
                    requestAnimationFrame(tick);
                }
                cards.forEach(function (c, i) {
                    c.addEventListener('pointerenter', function () { hov = i; });
                    c.addEventListener('pointerleave', function () { if (hov === i) hov = -1; });
                    c.addEventListener('focus', function () { hov = i; });
                    c.addEventListener('blur', function () { if (hov === i) hov = -1; });
                });
                deck.querySelectorAll('[data-deck]').forEach(function (b) { b.addEventListener('click', function () { pend += +b.dataset.deck; }); });
                if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(scene);
                off = 0.001; pintar(); requestAnimationFrame(tick);
            })();
        </script>
        <script>
            (function () {
                var datos = {!! json_encode($noticias->mapWithKeys(fn ($n) => [$n->id => [
                    'titulo' => $n->titulo, 'categoria' => $n->categoria, 'imagen' => $n->imagen_url,
                    'texto' => $n->contenido ?: $n->resumen,
                    'fecha' => $n->fecha?->locale('es')->isoFormat('D [de] MMMM, YYYY'),
                ]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!};
                var caja = document.getElementById('swNoticia');
                function abrir(id, desde) {
                    var d = datos[id]; if (!d) return;
                    document.getElementById('swNoticiaImg').src = d.imagen || '';
                    document.getElementById('swNoticiaImg').alt = d.titulo;
                    document.getElementById('swNoticiaCat').textContent = d.categoria;
                    document.getElementById('swNoticiaFecha').textContent = d.fecha || '';
                    document.getElementById('swNoticiaTitulo').textContent = d.titulo;
                    var t = document.getElementById('swNoticiaTexto'); t.innerHTML = '';
                    (d.texto || '').split('\n').forEach(function (l) { if (l.trim()) { var p = document.createElement('p'); p.textContent = l; t.appendChild(p); } });
                    caja.hidden = false; document.body.style.overflow = 'hidden';
                    var im = document.getElementById('swNoticiaImg'), panel = caja.querySelector('.sw-lightbox__panel');
                    if (!desde || !caja.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    var de = desde.getBoundingClientRect();
                    caja.animate([{ backgroundColor: 'rgba(8,13,43,0)' }, { backgroundColor: 'rgba(8,13,43,.78)' }], { duration: 500, easing: 'ease-out' });
                    panel.animate([{ opacity: 0, transform: 'translateY(16px) scale(.97)' }, { opacity: 1, transform: 'none' }], { duration: 520, delay: 260, easing: 'cubic-bezier(.22,.9,.2,1)', fill: 'backwards' });
                    im.style.visibility = 'hidden';
                    (im.decode ? im.decode() : Promise.resolve()).catch(function () {}).then(function () {
                        var a = im.getBoundingClientRect();
                        var vuelo = document.createElement('div');
                        vuelo.style.cssText = 'position:fixed;z-index:3100;pointer-events:none;overflow:hidden;background:#0f1742 center/cover no-repeat;box-shadow:0 30px 70px rgba(0,0,0,.55);background-image:url("' + im.src + '")';
                        document.body.appendChild(vuelo);
                        var fin = function () { vuelo.remove(); im.style.visibility = ''; };
                        var anim = vuelo.animate([
                            { left: de.left + 'px', top: de.top + 'px', width: de.width + 'px', height: de.height + 'px', borderRadius: '18px' },
                            { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px', borderRadius: '0px' }
                        ], { duration: 760, easing: 'cubic-bezier(.22,.9,.2,1)', fill: 'forwards' });
                        anim.onfinish = fin; anim.oncancel = fin;
                    });
                }
                function cerrar() { caja.hidden = true; document.body.style.overflow = ''; }
                document.querySelectorAll('[data-noticia]').forEach(function (b) { b.addEventListener('click', function () { abrir(b.dataset.noticia, b.classList.contains('sw-deck__card') ? b : null); }); });
                document.getElementById('swNoticiaCerrar').addEventListener('click', cerrar);
                caja.addEventListener('click', function (e) { if (e.target === caja) cerrar(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !caja.hidden) cerrar(); });
            })();
        </script>
    @endif

    {{-- ══════════ Mision y vision ══════════ --}}
    <section class="sw-section" id="nosotros">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">Nuestra identidad</span>
                <h2>Una educación que forma la mente y el corazón</h2>
                <p>
                    En {{ $nombre }} acompañamos a cada estudiante con exigencia académica y
                    formación en valores, para que crezca como una persona íntegra, capaz de servir
                    a su familia y a su comunidad.
                </p>
            </div>

            <div class="sw-mv">
                @if ($institucion->mision)
                    <article class="sw-mv__card sw-reveal">
                        <div class="sw-mv__icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <circle cx="12" cy="12" r="6"/>
                                <circle cx="12" cy="12" r="2"/>
                            </svg>
                        </div>
                        <h3>Misión</h3>
                        <p>{{ $institucion->mision }}</p>
                    </article>
                @endif

                @if ($institucion->vision)
                    <article class="sw-mv__card sw-reveal">
                        <div class="sw-mv__icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </div>
                        <h3>Visión</h3>
                        <p>{{ $institucion->vision }}</p>
                    </article>
                @endif
            </div>
        </div>
    </section>

    {{-- ══════════ Niveles ══════════ --}}
    <section class="sw-section sw-escena" id="niveles" style="background-image:url('{{ asset('images/niveles/colegio-fondo.webp') }}');">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">Niveles educativos</span>
                <h2>Un camino completo, de los primeros años a la universidad</h2>
                <p>Acompañamos al estudiante durante toda su etapa escolar con una propuesta continua y coherente.</p>
            </div>

            @php
                $infoNivel = [
                    'Inicial' => ['rango' => '3 a 5 años', 'color' => '#fc0000', 'foto' => 'inicial', 'grados' => ['3 años', '4 años', '5 años'],
                        'areas' => ['Personal social', 'Comunicación', 'Razonamiento', 'Inglés', 'Computación', 'Educación física', 'Grafomotricidad'],
                        'icono' => '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/><path d="M9 3.5 12 1l3 2.5"/>'],
                    'Primaria' => ['rango' => '1.º a 6.º grado', 'color' => '#0b1644', 'claro' => true, 'foto' => 'primaria', 'grados' => ['1.º', '2.º', '3.º', '4.º', '5.º', '6.º'],
                        'areas' => ['Comunicación', 'Matemática', 'Ciencia y Tecnología', 'Inglés', 'Computación', 'Arte', 'Educación física', 'Religión'],
                        'icono' => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>'],
                    'Secundaria' => ['rango' => '1.º a 5.º año', 'color' => '#0b1644', 'foto' => 'secundaria', 'grados' => ['1.º', '2.º', '3.º', '4.º', '5.º'],
                        'areas' => ['Álgebra', 'Geometría', 'Trigonometría', 'Física', 'Química', 'Inglés', 'Computación', 'Psicología'],
                        'icono' => '<path d="m22 10-10-5L2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>'],
                ];
            @endphp
            <div class="sw-niveles">
                @foreach (['Secundaria', 'Inicial', 'Primaria'] as $nivel)
                    @php $i = array_search($nivel, $ordenNiveles); @endphp
                    @php
                        $horario = $horariosNivel[$nivel] ?? null;
                        $info = $infoNivel[$nivel];
                        $consulta = $wa ? 'https://wa.me/51' . $wa . '?text=' . rawurlencode('Hola, quisiera información sobre ' . $nivel . ' 2027 en ' . $nombre) : null;
                    @endphp
                    <article class="sw-niv sw-reveal {{ ($info['claro'] ?? false) ? 'sw-niv--claro' : '' }}" style="--niv: {{ $info['color'] }}" data-n="{{ sprintf('%02d', $i + 1) }}">
                        <figure class="sw-niv__foto">
                            <img src="{{ asset('images/niveles/' . $info['foto'] . '.webp') }}?v={{ filemtime(public_path('images/niveles/' . $info['foto'] . '.webp')) }}" alt="Estudiante de {{ $nivel }}" loading="lazy">
                        </figure>
                        <div class="sw-niv__card">
                        <header class="sw-niv__head">
                            <span class="sw-niv__icono">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $info['icono'] !!}</svg>
                            </span>
                            <div>
                                <h3>{{ $nivel }}</h3>
                                <span>{{ $info['rango'] }}</span>
                            </div>
                        </header>
                        <div class="sw-niv__body">
                            <p>{{ $descripcionNivel[$nivel] ?? '' }}</p>

                            <div class="sw-niv__sub">Grados</div>
                            <div class="sw-niv__grados">
                                @foreach ($info['grados'] as $g)<span>{{ $g }}</span>@endforeach
                            </div>

                            <div class="sw-niv__sub">Áreas que trabajamos</div>
                            <div class="sw-niv__areas">
                                @foreach ($info['areas'] as $area)<span>{{ $area }}</span>@endforeach
                            </div>

                            <dl class="sw-niv__datos">
                                @if ($horario?->hora_ingreso)
                                    <div><dt>Ingreso</dt><dd>{{ substr($horario->hora_ingreso, 0, 5) }}</dd></div>
                                @endif
                                @if ($horario?->hora_salida)
                                    <div><dt>Salida</dt><dd>{{ substr($horario->hora_salida, 0, 5) }}</dd></div>
                                @endif
                            </dl>
                        </div>
                        @if ($consulta)
                            <footer class="sw-niv__pie">
                                <a href="{{ $consulta }}" target="_blank" rel="noopener">Quiero información de {{ $nivel }} <span aria-hidden="true">→</span></a>
                            </footer>
                        @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ══════════ Valores ══════════ --}}
    <div class="sw-valores-wrap">
        <section class="sw-section" id="valores">
            <div class="sw-shell">
                <div class="sw-section__head sw-reveal">
                    <span class="sw-eyebrow sw-eyebrow--light">Nuestros valores</span>
                    <h2>Lo que sostiene a la familia R.A.S</h2>
                    <p>Principios que se viven a diario en el aula, en casa y en la comunidad.</p>
                </div>

                @php
                    $iconosValor = [
                        '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
                        '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
                        '<path d="M12 2l3.1 6.3 6.9 1-5 4.8 1.2 6.9L12 17.8 5.8 21 7 14.1 2 9.3l6.9-1z"/>',
                        '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2zM22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
                        '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
                        '<circle cx="12" cy="8" r="6"/><path d="M15.5 13.9 17 22l-5-3-5 3 1.5-8.1"/>',
                    ];
                @endphp
                <div class="sw-valores">
                    @foreach ($valores as $i => $valor)
                        <article class="sw-valor sw-reveal" data-n="{{ sprintf('%02d', $i + 1) }}">
                            <span class="sw-valor__icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $iconosValor[$i % count($iconosValor)] !!}</svg>
                            </span>
                            <h3>{{ $valor->nombre }}</h3>
                            @if ($valor->descripcion)
                                <p>{{ $valor->descripcion }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- ══════════ Conocenos: fotos, videos e himno ══════════ --}}
    <section class="sw-section" id="conocenos" style="background:#fff;border-block:1px solid var(--sw-line);">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">Conócenos</span>
                <h2>Vive la experiencia R.A.S</h2>
                <p>Fotos y videos que nos representan como familia {{ $sigla }}.</p>
            </div>

            @php
                $videos = collect(range(1, 4))->filter(fn ($n) => file_exists(public_path("videos/ras-{$n}.mp4")))->values();
                $tiktok = $institucion->tiktok_url ?: 'https://www.tiktok.com/@realamericanschool';
            @endphp
            <div class="sw-tabs sw-reveal" role="tablist">
                <button class="sw-tab is-active" type="button" data-tab="fotos" role="tab" aria-selected="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-4.5-4.5a2 2 0 0 0-2.8 0L5 20"/></svg>
                    Fotos
                </button>
                <button class="sw-tab" type="button" data-tab="videos" role="tab" aria-selected="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="15" height="14" rx="2"/><path d="m17 10 5-3v10l-5-3"/></svg>
                    Videos
                </button>
            </div>

            {{-- Fotos --}}
            <div class="sw-tabpanel is-active" id="tab-fotos" role="tabpanel">
                @if (! empty($fotos) && count($fotos))
                    <div class="sw-cf" data-cf data-aw="640" data-ah="420" data-rw="150" data-rh="340" data-gap="26">
                        <div class="sw-cf__stage">
                            @foreach ($fotos as $foto)
                                @php $dim = @getimagesize(public_path($foto)); $alta = $dim && $dim[1] > $dim[0]; @endphp
                                <figure class="sw-cf__item {{ $alta ? 'sw-cf__item--alta' : '' }}">
                                    <img src="{{ asset($foto) }}" alt="Foto de {{ $nombre }}" loading="lazy" draggable="false">
                                    <button type="button" class="sw-cf__pick" aria-label="Ver esta foto"></button>
                                </figure>
                            @endforeach
                        </div>
                        <button type="button" class="sw-cf__nav sw-cf__nav--prev" data-cf-dir="-1" aria-label="Anterior">&larr;</button>
                        <button type="button" class="sw-cf__nav sw-cf__nav--next" data-cf-dir="1" aria-label="Siguiente">&rarr;</button>
                    </div>
                @else
                    <div class="sw-empty"><span>Fotos próximamente</span></div>
                @endif
            </div>

            {{-- Videos --}}
            <div class="sw-tabpanel" id="tab-videos" role="tabpanel">
                <div class="sw-cf sw-cf--video" data-cf data-aw="300" data-ah="530" data-rw="120" data-rh="430" data-gap="22">
                    <div class="sw-cf__stage">
                        @foreach ($videos as $n)
                            <figure class="sw-cf__item">
                                <video preload="none" playsinline poster="{{ asset('videos/ras-' . $n . '.jpg') }}">
                                    <source src="{{ asset('videos/ras-' . $n . '.mp4') }}" type="video/mp4">
                                </video>
                                <button type="button" class="sw-cf__pick" aria-label="Ver este video"></button>
                            </figure>
                        @endforeach
                    </div>
                    <button type="button" class="sw-cf__nav sw-cf__nav--prev" data-cf-dir="-1" aria-label="Anterior">&larr;</button>
                    <button type="button" class="sw-cf__nav sw-cf__nav--next" data-cf-dir="1" aria-label="Siguiente">&rarr;</button>
                </div>
                <div class="sw-videos__mas">
                    <a class="sw-btn sw-btn--navy" href="{{ $tiktok }}" target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;margin-right:6px"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.3 2.6 2 4.4 5 4.7"/></svg>
                        Síguenos en TikTok @realamericanschool
                    </a>
                </div>
            </div>

            <script>
                /* Orbita de valores: las tarjetas giran despacio alrededor de un anillo; al acercar el mouse a una, el giro se detiene y la tarjeta pasa al frente */
                (function () {
                    var grid = document.querySelector('.sw-valores'); if (!grid) return;
                    var cards = [].slice.call(grid.querySelectorAll('.sw-valor')), n = cards.length; if (n < 3) return;
                    var RM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    var orbit = document.createElement('div'); orbit.className = 'sw-orbit'; orbit.setAttribute('aria-label', 'Nuestros valores');
                    var centro = document.createElement('div'); centro.className = 'sw-orbit__centro'; centro.innerHTML = '<img src="{{ url('images/logo-ras.png') }}" alt="" draggable="false"><span>Nuestros valores</span>';
                    orbit.appendChild(centro);
                    var items = cards.map(function (c) { var d = document.createElement('div'); d.className = 'sw-orbit__item'; d.appendChild(c.cloneNode(true)); orbit.appendChild(d); return d; });
                    grid.parentNode.insertBefore(orbit, grid); grid.classList.add('sw-valores--grid');
                    var rot = 0, mult = 1, hov = -1, last = 0, visible = true, BASE = (Math.PI * 2) / 110; /* una vuelta cada ~110 s */
                    items.forEach(function (it, i) {
                        it.addEventListener('pointerenter', function () { hov = i; });
                        it.addEventListener('pointerleave', function () { if (hov === i) hov = -1; });
                    });
                    if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(orbit);
                    function pintar() {
                        var W = orbit.clientWidth, rx = Math.min(W * .38, 500), ry = 185, h = Math.round(2 * ry + 270);
                        orbit.style.height = h + 'px';
                        items.forEach(function (it, i) {
                            var a = rot + i * Math.PI * 2 / n, x = Math.cos(a) * rx, y = Math.sin(a) * ry;
                            var depth = (Math.sin(a) + 1) / 2, esc = .74 + .3 * depth, op = 1, z = Math.round(depth * 100);
                            if (i === hov) { esc = 1.12; op = 1; z = 300; }
                            it.style.transform = 'translate(-50%, -50%) translate(' + x.toFixed(1) + 'px,' + (y + 20).toFixed(1) + 'px) scale(' + esc.toFixed(3) + ')';
                            it.style.opacity = op; it.style.zIndex = z;
                            it.style.filter = i === hov ? '' : 'brightness(' + (.9 + .1 * depth).toFixed(2) + ') saturate(' + (.85 + .15 * depth).toFixed(2) + ')';
                            it.classList.toggle('is-hov', i === hov);
                        });
                    }
                    function tick(now) {
                        var dt = Math.min(.05, (now - last) / 1000 || .016); last = now;
                        if (orbit.offsetParent !== null && visible) {
                            mult += ((hov >= 0 ? 0 : 1) - mult) * (1 - Math.pow(.002, dt));
                            if (!RM) rot += BASE * mult * dt;
                            pintar();
                        }
                        requestAnimationFrame(tick);
                    }
                    pintar(); requestAnimationFrame(tick);
                })();
            </script>
            <script>
                /* Coverflow: una tarjeta grande al centro y laminas finas a los lados; se avanza con flechas, clic, teclado o deslizando */
                (function () {
                    var RM = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    document.querySelectorAll('[data-cf]').forEach(function (cf) {
                        var items = [].slice.call(cf.querySelectorAll('.sw-cf__item')), n = items.length; if (!n) return;
                        var stage = cf.querySelector('.sw-cf__stage');
                        var AW = +cf.dataset.aw, AH = +cf.dataset.ah, RW = +cf.dataset.rw, RH = +cf.dataset.rh, GAP = +cf.dataset.gap;
                        var target = 0, pos = 0, last = 0, activo = -1, enVista = true;
                        if ('IntersectionObserver' in window) new IntersectionObserver(function (e) { enVista = e[0].isIntersecting; if (!enVista) detener(); }, { threshold: .35 }).observe(cf);
                        function detener() { activo = -1; items.forEach(function (it) { var v = it.querySelector('video'); if (v && !v.paused) v.pause(); }); }
                        cf.querySelectorAll('[data-cf-dir]').forEach(function (b) { b.addEventListener('click', function () { target += +b.dataset.cfDir; }); });
                        items.forEach(function (it, i) {
                            it.querySelector('.sw-cf__pick').addEventListener('click', function () {
                                var rel = (((i - target) % n) + n) % n; if (rel > n / 2) rel -= n; target += rel;
                            });
                        });
                        cf.tabIndex = 0;
                        cf.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') target++; else if (e.key === 'ArrowLeft') target--; else return; e.preventDefault(); });
                        var x0 = null;
                        cf.addEventListener('pointerdown', function (e) { if (e.target.closest('video[controls], .sw-cf__nav')) return; x0 = e.clientX; });
                        window.addEventListener('pointerup', function (e) { if (x0 === null) return; var d = e.clientX - x0; x0 = null; if (Math.abs(d) > 50) target += d < 0 ? 1 : -1; });

                        function layout() {
                            var W = cf.clientWidth, k = Math.min(1, W / (AW + 2 * (RW + GAP) * 1.15));
                            var aw = AW * k, ah = AH * k, rw = RW * k, rh = RH * k, gap = GAP * k;
                            var c1 = aw / 2 + gap + rw / 2, pitch = rw + gap, vis = Math.max(1, Math.floor((W / 2 - c1) / pitch) + 1);
                            stage.style.height = (ah + 30) + 'px';
                            var elegido = -1;
                            items.forEach(function (it, i) {
                                var rel = (((i - pos) % n) + n) % n; if (rel > n / 2) rel -= n;
                                var ar = Math.abs(rel), sg = rel < 0 ? -1 : 1, a = Math.min(ar, 1);
                                var x = ar < 1 ? sg * c1 * ar : sg * (c1 + (ar - 1) * pitch);
                                var w = aw + (rw - aw) * a, h = ah + (rh - ah) * a;
                                var op = ar <= vis ? 1 : Math.max(0, 1 - (ar - vis) * 1.2);
                                it.style.width = w + 'px'; it.style.height = h + 'px';
                                it.style.transform = 'translate(' + (x - w / 2) + 'px, ' + (-h / 2) + 'px)';
                                it.style.opacity = op.toFixed(3);
                                it.style.zIndex = Math.round(100 - ar * 10);
                                it.style.pointerEvents = op < .1 ? 'none' : 'auto';
                                it.classList.toggle('is-centro', ar < .5);
                                if (ar < .5) elegido = i;
                            });
                            if (!enVista) return;
                            if (elegido !== activo) {
                                activo = elegido;
                                items.forEach(function (it, i) {
                                    var v = it.querySelector('video'); if (!v) return;
                                    if (i === activo) { v.controls = true; v.muted = true; var p = v.play(); if (p && p.catch) p.catch(function () {}); } else { v.controls = false; if (!v.paused) v.pause(); }
                                });
                            }
                        }
                        function tick(now) {
                            var dt = Math.min(.05, (now - last) / 1000 || .016); last = now;
                            if (cf.offsetParent === null) { if (activo !== -1) detener(); }
                            else {
                                var d = target - pos;
                                pos += Math.abs(d) < .001 ? d : d * (RM ? 1 : (1 - Math.pow(.0005, dt)));
                                layout();
                            }
                            requestAnimationFrame(tick);
                        }
                        requestAnimationFrame(tick);
                    });
                })();
            </script>
        </div>
    </section>

    {{-- ══════════ Frases institucionales ══════════ --}}
    @if ($frases->isNotEmpty())
        <div class="sw-frases" aria-label="Frases institucionales">
            <div class="sw-frases__track">
                @foreach ($frases->concat($frases) as $frase)
                    <span class="sw-frase">
                        {{ $frase->frase }}
                        @if ($frase->area)
                            <small>{{ $frase->area }}</small>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ══════════ Sedes ══════════ --}}
    <section class="sw-section" id="sedes">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">{{ $sedes->count() === 1 ? 'Nuestra sede' : 'Nuestros locales' }}</span>
                <h2>Dónde encontrarnos</h2>
                <p>{{ $sedes->count() === 1 ? 'Visítanos en Juliaca: te recibimos para resolver tus dudas y conocer nuestra propuesta educativa.' : 'Contamos con locales diferenciados para acompañar mejor a cada etapa escolar.' }}</p>
            </div>

            <div class="sw-sedes {{ $sedes->count() === 1 ? 'sw-sedes--una' : '' }}">
                @foreach ($sedes as $sede)
                    @php
                        $mapaLink = $sede->mapa_url ?: 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim($sede->direccion . ' ' . $institucion->ciudad));
                        $telSede = preg_replace('/\D+/', '', (string) $sede->telefono);
                    @endphp
                    <article class="sw-sede2 sw-reveal">
                        <div class="sw-sede2__info">
                            <div class="sw-sede2__kicker">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                {{ $sede->referencia ?: 'Sede' }}
                            </div>
                            <h3>{{ $sede->nombre }}</h3>

                            @if ($sede->direccion)
                                <p class="sw-sede2__dir">{{ $sede->direccion }}@if ($institucion->ciudad), {{ $institucion->ciudad }}@endif</p>
                            @endif
                            @if ($institucion->referencia_direccion && $sedes->count() === 1)
                                <p class="sw-sede2__ref">{{ $institucion->referencia_direccion }}</p>
                            @endif

                            @if (!empty($sede->niveles))
                                <div class="sw-sede2__niveles">
                                    @foreach ($sede->niveles as $nivel)<span>{{ $nivel }}</span>@endforeach
                                </div>
                            @endif

                            @if ($institucion->horario_atencion)
                                <p class="sw-sede2__hora">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    {{ $institucion->horario_atencion }}
                                </p>
                            @endif

                            <div class="sw-sede2__acciones">
                                <a class="sw-btn sw-btn--navy" href="{{ $mapaLink }}" target="_blank" rel="noopener">Cómo llegar</a>
                                @if ($telSede)
                                    <a class="sw-btn sw-btn--ghost-dark" href="https://wa.me/51{{ $telSede }}" target="_blank" rel="noopener">WhatsApp {{ $sede->telefono }}</a>
                                @endif
                            </div>
                        </div>
                        @if ($institucion->mapa_imagen && $sedes->count() === 1)
                            <a class="sw-sede2__mapa" href="{{ $mapaLink }}" target="_blank" rel="noopener" aria-label="Abrir en Google Maps">
                                <img src="{{ url($institucion->mapa_imagen) }}" alt="Mapa de ubicación de {{ $sede->nombre }}" loading="lazy">
                                <span>Abrir en Google Maps</span>
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ══════════ Horarios ══════════ --}}
    <section class="sw-section" id="horarios" style="background:#fff;border-block:1px solid var(--sw-line);">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">Jornada escolar</span>
                <h2>Horarios de ingreso y salida</h2>
                <p>La salida de Primaria es escalonada, grado por grado, para una entrega ordenada y segura.</p>
            </div>

            <div class="sw-horarios">
                <div class="sw-panel sw-reveal">
                    <div class="sw-panel__head">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>
                        <h3>Ingreso y almuerzo</h3>
                    </div>
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Nivel</th>
                                <th>Ingreso</th>
                                <th>Almuerzo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($horariosNivel as $nivel => $horario)
                                <tr>
                                    <td>{{ $nivel }}</td>
                                    <td>{{ $horario->hora_ingreso ? substr($horario->hora_ingreso, 0, 5) : '-' }}</td>
                                    <td>
                                        @if ($horario->almuerzo_inicio)
                                            {{ substr($horario->almuerzo_inicio, 0, 5) }} -
                                            {{ substr($horario->almuerzo_fin ?? '', 0, 5) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3">Horarios por publicar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="sw-panel sw-reveal">
                    <div class="sw-panel__head">
                        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path d="m16 17 5-5-5-5M21 12H9"/>
                        </svg>
                        <h3>Salida escalonada</h3>
                    </div>
                    <table class="sw-table">
                        <thead>
                            <tr>
                                <th>Grado</th>
                                <th>Salida</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($salidas as $horario)
                                <tr>
                                    <td>{{ $horario->grado?->nombre ?? $horario->nivel }}</td>
                                    <td>{{ substr($horario->hora_salida, 0, 5) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2">Horarios por publicar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    @if ($salidas->isNotEmpty())
                        <p class="sw-nota">
                            De 6to de Primaria a 5to de Secundaria la salida es a las 3:30 p.m.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════ Admision ══════════ --}}
    <section class="sw-section" id="admision">
        <div class="sw-shell">
            <div class="sw-cta sw-reveal">
                <span class="sw-eyebrow sw-eyebrow--light" style="justify-content:center;">
                    Admisión {{ $campanaAdmision->nombre ?? '' }}
                </span>
                @if ($campanaAdmision)
                    <h2>Reserva la vacante de tu hijo para el {{ $campanaAdmision->nombre }}</h2>
                    <p>
                        Deja los datos en el formulario y tu solicitud queda registrada en nuestro sistema de
                        admisión. No es una matrícula: secretaría te contactará para continuar el proceso y
                        firmar la matrícula en el colegio.
                        @if ($campanaAdmision->admision_cierre)
                            Recibimos solicitudes hasta el
                            {{ $campanaAdmision->admision_cierre->format('d/m/Y') }}.
                        @endif
                    </p>
                @else
                    <h2>Postula a {{ $sigla }}</h2>
                    <p>
                        Comunícate con nosotros para conocer las vacantes disponibles, los requisitos de
                        matrícula y agendar una visita a nuestros locales.
                    </p>
                @endif
                <div class="sw-cta__actions">
                    <a class="sw-btn sw-btn--ghost" href="{{ route('sitio.requisitos') }}">Ver requisitos de matrícula</a>
                    @if ($campanaAdmision)
                        <a class="sw-btn sw-btn--gold" href="{{ route('preinscripcion.formulario') }}">
                            Inscribirme en línea
                        </a>
                        <a class="sw-btn sw-btn--ghost" href="{{ route('preinscripcion.consulta') }}">
                            Consultar mi inscripción
                        </a>
                    @endif
                    @if (!empty($telefonos[0]))
                        <a class="sw-btn sw-btn--gold"
                            href="https://wa.me/51{{ preg_replace('/\D+/', '', $telefonos[0]) }}" target="_blank"
                            rel="noopener">
                            Escríbenos por WhatsApp
                        </a>
                        <a class="sw-btn sw-btn--ghost"
                            href="tel:{{ preg_replace('/\s+/', '', $telefonos[0]) }}">
                            Llamar {{ $telefonos[0] }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════ Pie ══════════ --}}
    {{-- ══════════ Contacto ══════════ --}}
    <section class="sw-section" id="contacto" style="background:#fff;border-block:1px solid var(--sw-line);">
        <div class="sw-shell">
            <div class="sw-section__head sw-reveal">
                <span class="sw-eyebrow">Contacto</span>
                <h2>Visítanos o escríbenos</h2>
                <p>Atención para informes y matrículas 2027.</p>
            </div>
            <div class="sw-contacto">
                <div class="sw-contacto__datos sw-reveal">
                    @if ($institucion->direccion)
                        <div class="sw-contacto__item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <div><strong>Dirección</strong><span>{{ $institucion->direccion }}</span>@if ($institucion->referencia_direccion)<small>{{ $institucion->referencia_direccion }}</small>@endif</div>
                        </div>
                    @endif
                    @if ($wa)
                        <div class="sw-contacto__item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.1A8.4 8.4 0 0 1 3.5 11.5 8.5 8.5 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z"/></svg>
                            <div><strong>WhatsApp</strong><a href="{{ $waUrl }}" target="_blank" rel="noopener">{{ $institucion->whatsapp ?: $telefonos[0] }}</a></div>
                        </div>
                    @endif
                    @foreach ($telefonos as $telefono)
                        @continue(preg_replace('/\D+/', '', $telefono) === $wa)
                        <div class="sw-contacto__item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                            <div><strong>Teléfono</strong><a href="tel:{{ preg_replace('/\s+/', '', $telefono) }}">{{ $telefono }}</a></div>
                        </div>
                    @endforeach
                    @if ($institucion->email)
                        <div class="sw-contacto__item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <div><strong>Correo</strong><a href="mailto:{{ $institucion->email }}">{{ $institucion->email }}</a></div>
                        </div>
                    @endif
                    @if ($institucion->horario_atencion)
                        <div class="sw-contacto__item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <div><strong>Horario de atención</strong><span>{{ $institucion->horario_atencion }}</span></div>
                        </div>
                    @endif
                    @if ($redes)
                        <div class="sw-contacto__redes">
                            @foreach ($redes as $nombreRed => $urlRed)
                                <a href="{{ $urlRed }}" target="_blank" rel="noopener" aria-label="{{ $nombreRed }}" title="{{ $nombreRed }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $iconoRed[$nombreRed] !!}</svg>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if ($waUrl)
                        <a class="sw-btn sw-btn--navy" href="{{ $waUrl }}" target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
                    @endif
                </div>
                @if ($institucion->mapa_imagen)
                    <figure class="sw-contacto__mapa sw-reveal">
                        <img src="{{ url($institucion->mapa_imagen) }}" alt="Mapa de ubicación de {{ $nombre }}" loading="lazy">
                    </figure>
                @endif
            </div>
        </div>
    </section>

    <footer class="sw-footer">
        <div class="sw-shell">
            <div class="sw-footer__grid">
                <div>
                    <a class="sw-brand" href="#inicio">
                        <img class="sw-brand__full" src="{{ url('images/logo-ras-horizontal.png') }}" alt="{{ $nombre }}">
                    </a>
                    <p>{{ $nombre }}@if ($institucion->ciudad) - {{ $institucion->ciudad }}, Perú @endif</p>
                </div>


                <div>
                    <h4>Contacto</h4>
                    <ul>
                        @foreach ($telefonos as $telefono)
                            <li><a href="tel:{{ preg_replace('/\s+/', '', $telefono) }}">{{ $telefono }}</a></li>
                        @endforeach
                        @if ($institucion->email)
                            <li><a href="mailto:{{ $institucion->email }}">{{ $institucion->email }}</a></li>
                        @endif
                        @if ($institucion->direccion)
                            <li>{{ $institucion->direccion }}</li>
                        @endif
                        <li class="sw-solo-web"><a href="{{ route('login') }}">Intranet</a></li>
                    </ul>
                    @if ($redes)
                        <div class="sw-footer__redes">
                            @foreach ($redes as $nombreRed => $urlRed)
                                <a href="{{ $urlRed }}" target="_blank" rel="noopener" aria-label="{{ $nombreRed }}" title="{{ $nombreRed }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $iconoRed[$nombreRed] !!}</svg>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="sw-footer__bottom">
                <span>&copy; {{ date('Y') }} {{ $nombre }}. Todos los derechos reservados.</span>
                <span>{{ $institucion->lema }}</span>
            </div>
        </div>
    </footer>

    {{-- ══════════ Aviso de admision al entrar ══════════ --}}
    @if ($campanaAdmision)
        <div class="sw-modal" id="swAviso" role="dialog" aria-modal="true" aria-labelledby="swAvisoTitulo" hidden>
            <div class="sw-modal__card">
                <button type="button" class="sw-modal__cerrar" id="swAvisoCerrar" aria-label="Cerrar aviso">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                        stroke-width="2.2" stroke-linecap="round">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>

                @if ($bannerAdmision)
                    <div class="sw-modal__banner">
                        <img src="{{ url($bannerAdmision) }}" alt="Admisión {{ $campanaAdmision->nombre }}">
                    </div>
                @else
                    <div class="sw-modal__banner sw-modal__banner--dibujado">
                        <img class="sw-modal__escudo" src="{{ url('images/logo-ras.png') }}" alt="{{ $nombre }}">
                        <h2 class="sw-modal__anio serif">Admisión {{ $campanaAdmision->nombre }}</h2>
                        <p class="sw-modal__lema">{{ $institucion->lema ?: 'Formando líderes íntegros' }}</p>
                    </div>
                @endif

                <div class="sw-modal__body">
                    <h3 class="sw-modal__titulo serif" id="swAvisoTitulo">
                        Vacantes abiertas para el {{ $campanaAdmision->nombre }}
                    </h3>
                    <p class="sw-modal__texto">
                        Inscribe a tu hijo en línea y reserva su vacante en pocos minutos.
                        La matrícula se firma después, aquí en el colegio.
                    </p>

                    @if ($campanaAdmision->admision_cierre)
                        <span class="sw-modal__cierre">
                            Hasta el {{ $campanaAdmision->admision_cierre->format('d/m/Y') }}
                        </span>
                    @endif

                    <div class="sw-modal__acciones">
                        <a class="sw-btn sw-btn--gold" href="{{ route('preinscripcion.formulario') }}">
                            Inscribirme ahora
                        </a>
                        <button type="button" class="sw-modal__luego" id="swAvisoLuego">Ahora no, gracias</button>
                    </div>
                </div>
            </div>
        </div>
    @endif


    <script>
        // Menu movil
        var burger = document.getElementById('swBurger');
        var nav = document.getElementById('swNav');

        burger.addEventListener('click', function () {
            var abierto = nav.classList.toggle('is-open');
            burger.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        });

        nav.addEventListener('click', function (e) {
            if (e.target.closest('a')) {
                nav.classList.remove('is-open');
                burger.setAttribute('aria-expanded', 'false');
            }
        });

        // Pestanas de Conocenos (fotos / videos / himno)
        var tabs = document.querySelectorAll('.sw-tab');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var destino = tab.getAttribute('data-tab');

                tabs.forEach(function (t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                tab.classList.add('is-active');
                tab.setAttribute('aria-selected', 'true');

                document.querySelectorAll('.sw-tabpanel').forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.id === 'tab-' + destino);
                });
            });
        });

        // Sombra de la cabecera al hacer scroll
        var header = document.getElementById('swHeader');
        var alScroll = function () {
            header.classList.toggle('is-stuck', window.scrollY > 12);
        };
        alScroll();
        window.addEventListener('scroll', alScroll, { passive: true });

        // Aparicion progresiva de las secciones
        var reveals = document.querySelectorAll('.sw-reveal');

        if ('IntersectionObserver' in window) {
            var observador = new IntersectionObserver(function (entradas) {
                entradas.forEach(function (entrada) {
                    if (entrada.isIntersecting) {
                        entrada.target.classList.add('is-in');
                        observador.unobserve(entrada.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -60px' });

            reveals.forEach(function (el) { observador.observe(el); });
        } else {
            reveals.forEach(function (el) { el.classList.add('is-in'); });
        }

        // Aviso de admision: se abre solo al entrar a la portada.
        (function () {
            var aviso = document.getElementById('swAviso');
            if (!aviso) return;
            // Dentro de la laptop de la portada el aviso sobra: la pestaña Admisión ya está a un toque.
            if (window.top !== window.self) { aviso.hidden = true; return; }

            var campana = @json($campanaAdmision?->nombre);
            var ultimoFoco = null;

            // Se borra la marca de versiones anteriores, que dejaba el aviso
            // callado un dia entero.
            try { localStorage.removeItem('swAviso:' + campana); } catch (e) {}

            function abrir() {
                ultimoFoco = document.activeElement;
                aviso.hidden = false;
                document.body.style.overflow = 'hidden';

                // Un cuadro que reserva su espacio antes de animar. El foco
                // espera a que sea visible, o el navegador lo ignora.
                requestAnimationFrame(function () {
                    aviso.classList.add('is-open');
                    // El foco espera un frame mas: recien ahi es visible.
                    requestAnimationFrame(function () {
                        aviso.querySelector('.sw-btn').focus();
                    });
                });
            }

            function cerrar() {
                aviso.classList.remove('is-open');
                document.body.style.overflow = '';
                setTimeout(function () { aviso.hidden = true; }, 300);
                if (ultimoFoco) ultimoFoco.focus();
            }

            document.getElementById('swAvisoCerrar').addEventListener('click', cerrar);
            document.getElementById('swAvisoLuego').addEventListener('click', cerrar);

            // Clic en el fondo, fuera de la tarjeta.
            aviso.addEventListener('click', function (e) {
                if (e.target === aviso) cerrar();
            });

            document.addEventListener('keydown', function (e) {
                if (!aviso.classList.contains('is-open')) return;

                if (e.key === 'Escape') {
                    cerrar();
                    return;
                }

                // El tabulador no se escapa del cuadro mientras esta abierto.
                if (e.key !== 'Tab') return;

                var focos = aviso.querySelectorAll('a[href], button');
                var primero = focos[0];
                var ultimo = focos[focos.length - 1];

                if (e.shiftKey && document.activeElement === primero) {
                    e.preventDefault();
                    ultimo.focus();
                } else if (!e.shiftKey && document.activeElement === ultimo) {
                    e.preventDefault();
                    primero.focus();
                }
            });

            // La campana se anuncia en cada visita a la portada, sin recordar
            // cierres anteriores: el colegio quiere que siempre se vea.
            if (window.RAS_PORTADA) {
                // En la portada el aviso aparece cuando el visitante baja al sitio.
                window.addEventListener('scroll', function alBajar() {
                    if (window.scrollY < window.innerHeight * .6) return;
                    window.removeEventListener('scroll', alBajar);
                    abrir();
                }, { passive: true });
            } else {
                setTimeout(abrir, 900);
            }
        })();
    </script>

