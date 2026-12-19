{{-- Al entrar: ventana con lo que designa administracion y, abajo, las tarjetas con el resto de avisos. --}}
@auth
    @php
        $recienIngresado = (bool) session()->pull('mostrar_alertas');
        $mostrar = $recienIngresado || request()->routeIs('*dashboard');
        $diapositivas = $mostrar ? \App\Services\AlertasEstudiante::emergentes(auth()->user()) : [];
        $alertasFlotantes = $mostrar ? \App\Services\AlertasEstudiante::tarjetas(auth()->user(), $recienIngresado, $diapositivas) : [];
    @endphp
    @if (count($diapositivas))
        <style>
            .nt-fondo { position: fixed; inset: 0; z-index: 3000; background: rgba(8, 12, 38, .65); display: flex; align-items: center; justify-content: center; padding: 14px; }
            .nt-caja { width: min(440px, 100%); background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 30px 70px rgba(0, 0, 0, .45); }
            .nt-cab { display: flex; justify-content: space-between; align-items: center; background: #0b1644; color: #fff; padding: 10px 16px; font-weight: 700; }
            .nt-cab button { background: none; border: 0; color: #fff; font-size: 1.6rem; line-height: 1; cursor: pointer; }
            .nt-marco { position: relative; height: min(62vh, 460px); }
            .nt-hoja { position: absolute; inset: 0; display: none; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 26px 44px; background: var(--c) center / cover no-repeat; color: #fff; }
            .nt-hoja.on { display: flex; animation: nt-ver .45s ease; }
            .nt-hoja.foto { padding: 0; background-color: #0b1644; background-size: contain; justify-content: flex-end; }
            .nt-hoja h4 { color: #fff; font-weight: 800; margin: 14px 0 6px; text-shadow: 0 2px 10px rgba(0, 0, 0, .55); }
            .nt-hoja p { margin: 0; text-shadow: 0 2px 10px rgba(0, 0, 0, .55); }
            .nt-hoja.confondo::before { content: ""; position: absolute; inset: 0; background: rgba(8, 12, 38, .45); }
            .nt-hoja > * { position: relative; }
            .nt-hoja svg { width: 54px; height: 54px; }
            .nt-ir { margin-top: 18px; background: #fff; color: #0b1644; border-radius: 999px; padding: 8px 22px; font-weight: 800; text-decoration: none; }
            .nt-hoja.foto .nt-ir { margin: 0 0 14px; }
            .nt-flecha { position: absolute; top: 50%; transform: translateY(-50%); z-index: 2; width: 34px; height: 34px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .85); color: #0b1644; font-size: 1.3rem; line-height: 1; cursor: pointer; }
            .nt-puntos { display: flex; gap: 6px; justify-content: center; padding: 10px; flex-wrap: wrap; }
            .nt-puntos button { width: 9px; height: 9px; border-radius: 50%; border: 0; padding: 0; background: #c9cfee; cursor: pointer; }
            .nt-puntos button.on { background: #fc0000; }
            @keyframes nt-ver { from { opacity: 0; transform: translateX(24px); } to { opacity: 1; transform: none; } }
            @media (prefers-reduced-motion: reduce) { .nt-hoja.on { animation: none; } }
        </style>
        <div class="nt-fondo" id="ntNoticias" data-ingreso="{{ $recienIngresado ? 1 : 0 }}" role="dialog" aria-modal="true" aria-label="Noticias y avisos">
            <div class="nt-caja">
                <div class="nt-cab"><span>Noticias R.A.S</span><button type="button" data-nt-cerrar aria-label="Cerrar">&times;</button></div>
                <div class="nt-marco">
                    @foreach ($diapositivas as $d)
                        <div data-clave="{{ $d['clave'] ?? '' }}" class="nt-hoja {{ $d['tipo'] === 'imagen' ? 'foto' : (! empty($d['imagen']) ? 'confondo' : '') }} {{ $loop->first ? 'on' : '' }}"
                            style="--c: {{ $d['color'] }};@if (! empty($d['imagen'])) background-image: url('{{ $d['imagen'] }}');@endif">
                            @if ($d['tipo'] === 'imagen')
                                <span class="visually-hidden">{{ $d['titulo'] }}</span>
                            @else
                                <i data-feather="{{ $d['icono'] }}"></i>
                                <h4>{{ $d['titulo'] }}</h4>
                                <p>{{ $d['texto'] }}</p>
                            @endif
                            @if (! empty($d['url']))<a class="nt-ir" href="{{ $d['url'] }}">{{ $d['accion'] }} →</a>@endif
                        </div>
                    @endforeach
                    @if (count($diapositivas) > 1)
                        <button type="button" class="nt-flecha" style="left:8px" data-nt-paso="-1" aria-label="Anterior">‹</button>
                        <button type="button" class="nt-flecha" style="right:8px" data-nt-paso="1" aria-label="Siguiente">›</button>
                    @endif
                </div>
                <div class="nt-puntos">
                    @if (count($diapositivas) > 1)
                        @foreach ($diapositivas as $d)<button type="button" class="{{ $loop->first ? 'on' : '' }}" data-nt-ir="{{ $loop->index }}" aria-label="Aviso {{ $loop->iteration }}"></button>@endforeach
                    @endif
                </div>
            </div>
        </div>
        <script>
            (function () {
                var caja = document.getElementById('ntNoticias');
                // Si la pantalla solo se recargo (no es un ingreso ni una visita nueva) no se repite.
                var nav = performance.getEntriesByType('navigation')[0];
                if (caja.dataset.ingreso !== '1' && nav && nav.type === 'reload') { caja.remove(); return; }
                var hojas = caja.querySelectorAll('.nt-hoja'), puntos = caja.querySelectorAll('[data-nt-ir]'), actual = 0, reloj;
                function ver(n) {
                    actual = (n + hojas.length) % hojas.length;
                    hojas.forEach(function (h, i) { h.classList.toggle('on', i === actual); });
                    setTimeout(function () { if (window.rasVisto) window.rasVisto([hojas[actual].dataset.clave]); }, 0);
                    puntos.forEach(function (p, i) { p.classList.toggle('on', i === actual); });
                    clearInterval(reloj);
                    if (hojas.length > 1) reloj = setInterval(function () { ver(actual + 1); }, 6000);
                }
                function cerrar() { clearInterval(reloj); caja.remove(); }
                caja.querySelectorAll('[data-nt-paso]').forEach(function (b) { b.addEventListener('click', function () { ver(actual + Number(b.dataset.ntPaso)); }); });
                puntos.forEach(function (p) { p.addEventListener('click', function () { ver(Number(p.dataset.ntIr)); }); });
                caja.querySelector('[data-nt-cerrar]').addEventListener('click', cerrar);
                caja.addEventListener('click', function (e) { if (e.target === caja) cerrar(); });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrar(); });
                document.addEventListener('DOMContentLoaded', function () { if (window.feather) feather.replace(); });
                ver(0);
            })();
        </script>
    @endif
    @if (count($alertasFlotantes))
        @include('partials.tarjetas-avisos')
    @endif
    @if (count($diapositivas) || count($alertasFlotantes))
        <script>
            // Anota como vistos los avisos mostrados, para que no vuelvan a salir.
            window.rasVisto = function (claves) {
                claves = claves.filter(Boolean);
                if (!claves.length) return;
                fetch(@json(route('avisos-vistos')), { method: 'POST', keepalive: true, credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                    body: JSON.stringify({ claves: claves }) });
            };
            document.addEventListener('DOMContentLoaded', function () {
                window.rasVisto(Array.from(document.querySelectorAll('[data-alf][data-clave]')).map(function (c) { return c.dataset.clave; }));
            });
        </script>
    @endif
@endauth
