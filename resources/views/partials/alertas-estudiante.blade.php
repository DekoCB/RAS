{{-- Alertas flotantes: al alumno cada vez que entra a su panel (eventos, citaciones, deudas); al personal, sus comunicados sin abrir. --}}
@auth
    @php
        $recienIngresado = session()->pull('mostrar_alertas');
        $enPanel = request()->routeIs('*dashboard');
        $alertasFlotantes = [];
        if ($recienIngresado || $enPanel) {
            $alertasFlotantes = auth()->user()->hasRole('Estudiante')
                ? \App\Services\AlertasEstudiante::para(auth()->user())
                : \App\Services\AlertasEstudiante::paraPersonal(auth()->user());
        }
    @endphp
    @if (count($alertasFlotantes))
            <style>
                .alf-stack { position: fixed; right: 20px; bottom: 20px; z-index: 2000; display: flex; flex-direction: column-reverse; gap: 12px; width: min(380px, calc(100vw - 32px)); pointer-events: none; }
                .alf-card {
                    pointer-events: auto; background: #fff; border-radius: 16px; padding: 14px 16px 14px 14px; display: flex; gap: 12px; align-items: flex-start; position: relative; overflow: hidden;
                    border: 1px solid #e3e6f3; border-left: 6px solid var(--c); box-shadow: 0 18px 40px rgba(15, 23, 66, .28);
                    transform: translateX(120%) scale(.96); opacity: 0;
                    animation: alf-in .65s cubic-bezier(.2, 1.1, .3, 1) forwards, alf-pulse 2.6s ease-in-out 1.2s 2;
                    animation-delay: var(--d, 0s), calc(var(--d, 0s) + 1.2s);
                }
                .alf-card.is-out { animation: alf-out .35s ease forwards !important; }
                .alf-ico { flex: 0 0 40px; height: 40px; border-radius: 12px; background: var(--c); color: #fff; display: grid; place-items: center; animation: alf-wiggle 1.6s ease-in-out calc(var(--d, 0s) + .7s) 2; }
                .alf-ico i, .alf-ico svg { width: 20px; height: 20px; }
                .alf-body { flex: 1; min-width: 0; }
                .alf-title { font-weight: 800; color: #0f1742; font-size: .92rem; line-height: 1.25; }
                .alf-text { color: #5b6182; font-size: .8rem; margin-top: 2px; }
                .alf-link { display: inline-block; margin-top: 6px; font-size: .78rem; font-weight: 800; color: var(--c); text-decoration: none; }
                .alf-link:hover { text-decoration: underline; }
                .alf-x { position: absolute; top: 6px; right: 8px; border: 0; background: transparent; color: #9aa0c0; font-size: 1.1rem; line-height: 1; cursor: pointer; }
                .alf-x:hover { color: #e83222; }
                .alf-bar { position: absolute; left: 0; bottom: 0; height: 3px; background: var(--c); width: 100%; transform-origin: left; animation: alf-timer 12s linear forwards; animation-delay: var(--d, 0s); opacity: .55; }
                @keyframes alf-in { 0% { transform: translateX(120%) scale(.96); opacity: 0; } 60% { transform: translateX(-6px) scale(1.01); opacity: 1; } 100% { transform: translateX(0) scale(1); opacity: 1; } }
                @keyframes alf-out { to { transform: translateX(120%); opacity: 0; } }
                @keyframes alf-pulse { 0%, 100% { box-shadow: 0 18px 40px rgba(15, 23, 66, .28); } 50% { box-shadow: 0 18px 44px rgba(15, 23, 66, .28), 0 0 0 6px color-mix(in srgb, var(--c) 22%, transparent); } }
                @keyframes alf-wiggle { 0%, 100% { transform: rotate(0); } 20% { transform: rotate(-12deg); } 40% { transform: rotate(10deg); } 60% { transform: rotate(-6deg); } 80% { transform: rotate(4deg); } }
                @keyframes alf-timer { to { transform: scaleX(0); } }
                @media (prefers-reduced-motion: reduce) { .alf-card, .alf-ico { animation: none !important; transform: none; opacity: 1; } .alf-bar { display: none; } }
            </style>
            <div class="alf-stack" id="alfStack" role="region" aria-label="Avisos importantes">
                @foreach ($alertasFlotantes as $i => $a)
                    <div class="alf-card" role="alert" style="--c: {{ $a['color'] }}; --d: {{ $i * 0.28 }}s" data-alf>
                        <div class="alf-ico"><i data-feather="{{ $a['icono'] }}"></i></div>
                        <div class="alf-body">
                            <div class="alf-title">{{ $a['titulo'] }}</div>
                            <div class="alf-text">{{ $a['texto'] }}</div>
                            <a class="alf-link" href="{{ $a['url'] }}">{{ $a['accion'] }} →</a>
                        </div>
                        <button type="button" class="alf-x" aria-label="Cerrar aviso" data-alf-close>&times;</button>
                        <span class="alf-bar"></span>
                    </div>
                @endforeach
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    if (window.feather) feather.replace();
                    document.querySelectorAll('[data-alf]').forEach(function (card, i) {
                        var cerrar = function () {
                            card.classList.add('is-out');
                            setTimeout(function () { card.remove(); }, 380);
                        };
                        card.querySelector('[data-alf-close]').addEventListener('click', cerrar);
                        setTimeout(cerrar, 12500 + i * 1200);
                    });
                });
            </script>
    @endif
@endauth
