@php
    $nombre = $institucion->nombre ?: 'Real American School';
    $sigla = $institucion->sigla ?: 'R.A.S';
    $abrir = ($forzarCase ?? false) || $errors->any() || old('dni');
    $usuario = auth()->user();
    $anio = now()->year;
    $tabs = [
        'intranet' => [
            'title' => 'INTRANET R.A.S', 'rows' => [$nombre, 'ESTUDIANTES / DOCENTES / FAMILIAS', (string) $anio],
            'key' => '// intranet r.a.s', 'text' => '— un solo acceso para consultar notas, asistencias, pagos y comunicados.',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="es" class="js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $sigla }} — {{ $nombre }}</title>
    <meta name="description" content="{{ $nombre }}: colegio científico humanista con fuerte énfasis en la exigencia académica y en la formación en valores.">
    <link rel="icon" type="image/png" href="{{ url('images/favicon-ras.png') }}">
    <link rel="apple-touch-icon" href="{{ url('images/logo-ras.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="image" href="{{ url('images/estudiante.webp') }}?v={{ filemtime(public_path('images/estudiante.webp')) }}" type="image/webp">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@100..900&family=Caveat+Brush&family=Anton&display=swap">
    <link rel="stylesheet" href="{{ url('css/sitio.css') }}?v={{ filemtime(public_path('css/sitio.css')) }}">
    <link rel="stylesheet" href="{{ url('css/sitio-v2.css') }}?v={{ filemtime(public_path('css/sitio-v2.css')) }}">
    <link rel="stylesheet" href="{{ url('css/sitio-claro.css') }}?v={{ filemtime(public_path('css/sitio-claro.css')) }}">
    <style>
        :root {
            --navy-950: #070b24; --navy-900: #0b1236; --navy-800: #111a52; --navy-700: #1d2a7a;
            --red: #fc0000; --red-d: #d40000; --maroon: #60282b; --ink: #0d0f1a;
            --glide: 1.6s;
        }
        * { box-sizing: border-box; }
        html { margin: 0; overflow-x: hidden; overscroll-behavior-y: none; }
        body { margin: 0; overflow-x: clip; }
        body { font-family: 'Inter Tight', system-ui, sans-serif; -webkit-font-smoothing: antialiased; background: var(--navy-900); color: #fff; }
        .stage { position: fixed; inset: 0; overflow: hidden; z-index: 0; background: linear-gradient(180deg, #080d2b 0%, #101a55 45%, #3a2250 78%, #60282b 100%); }
        .stage::before { content: ''; position: absolute; inset: 0; opacity: .5; pointer-events: none; z-index: -1;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px); background-size: 56px 56px; }
        .stage::after { content: ''; position: absolute; inset: 0; opacity: 0; transition: opacity var(--glide) ease; pointer-events: none; z-index: -1;
            background: radial-gradient(120% 90% at 50% 40%, #1d2a7a 0%, #0b1236 70%); }
        .stage.m-case::after { opacity: 1; }

        /* ===== Escena 1440x810 ===== */
        .frame { position: absolute; left: 0; top: 0; width: 1440px; height: 810px; transform-origin: 0 0; }
        .frame.glide { transition: transform var(--glide) cubic-bezier(.65, 0, .35, 1); will-change: transform; }
        .frame > * { position: absolute; }

        .wm { left: 0; top: 30px; width: 1440px; height: 330px; overflow: visible; z-index: 3; transition: transform .38s cubic-bezier(.5,0,.75,0), opacity .38s; }
        .wm text { font: 900 300px 'Inter Tight', sans-serif; letter-spacing: -6px; }
        .script { z-index: 6; left: 36px; top: 262px; font: 400 66px/1 'Caveat Brush', cursive; color: #fff; white-space: nowrap;
            transform: rotate(-8deg); transform-origin: 0 50%; text-shadow: 0 2px 14px rgba(0,0,0,.3); transition: opacity .38s; }
        .script em { font-style: normal; color: #ff7b6b; }
        .student { left: 0; top: 0; width: 1440px; height: 810px; z-index: 4; transition: opacity .6s ease, transform 1.2s cubic-bezier(.65,0,.35,1); will-change: transform, opacity; }
        .student img { position: absolute; left: 347px; top: 30px; width: 780px; height: 780px; display: block; filter: drop-shadow(0 24px 40px rgba(0,0,0,.5)); }
        .stage.m-case .student { opacity: 0; transform: translateY(60px) scale(.97); }

        /* ===== Laptop 3D (CSS 3D: gira y se abre) ===== */
        .lap3d { left: 0; top: 0; width: 1440px; height: 810px; z-index: 5; pointer-events: none; perspective: 3400px; perspective-origin: 720px 400px;
            opacity: 0; transition: opacity .3s .55s; }
        .frame.m-case .lap3d { opacity: 1; transition: opacity .25s 0s; }
        /* sombra estatica bajo la laptop (barata) en lugar de un filtro sobre el modelo 3D */
        .lap-shadow { left: 150px; top: 742px; width: 1140px; height: 110px; z-index: 4; pointer-events: none; opacity: 0;
            background: radial-gradient(ellipse at 50% 40%, rgba(0,0,0,.55) 0%, rgba(0,0,0,.28) 40%, transparent 70%); transition: opacity .3s; }
        .frame.m-case .lap-shadow { opacity: 1; transition: opacity .6s 1.2s; }
        .lap-root { position: absolute; left: 720px; top: 742px; width: 0; height: 0; transform-style: preserve-3d; will-change: transform;
            /* tamano pequeno = alejado en Z (perspectiva 3400 => 0.2 a -13600px); asi no se re-rasteriza al crecer */
            transform: translate3d(655px, 478px, -13600px) rotateZ(-8deg) rotateX(-90deg) rotateY(0deg) scale(1.07);
            transition: transform var(--glide) cubic-bezier(.65,0,.35,1); }
        .frame.m-case .lap-root { transform: translate3d(0, 0, 0) rotateZ(0deg) rotateX(-7deg) rotateY(360deg) scale(1.07); pointer-events: auto; }
        .lap-drag { position: absolute; left: 0; top: 0; width: 0; height: 0; transform-style: preserve-3d; transform: rotateY(var(--dy, 0deg)) rotateX(var(--dx, 0deg)); }
        .lap-base, .lid { position: absolute; left: 0; top: 0; width: 0; height: 0; transform-style: preserve-3d; }
        .lid { transform: translate3d(0, 0, -210px) rotateX(-90deg); transition: transform .5s ease-in; }
        .frame.m-case .lid { transform: translate3d(0, 0, -210px) rotateX(7deg); transition: transform 1.15s cubic-bezier(.3,1.35,.5,1) .5s; }
        .f { position: absolute; backface-visibility: hidden; -webkit-backface-visibility: hidden; }

        /* base */
        .b-top { width: 946px; height: 420px; left: -473px; top: -210px; transform: rotateX(90deg); border-radius: 18px 18px 26px 26px;
            background: linear-gradient(180deg, #8da3c8 0%, #a9bbd8 40%, #9fb2d1 100%); box-shadow: inset 0 0 0 2px rgba(255,255,255,.28), inset 0 -14px 28px rgba(20,40,90,.28); }
        .b-top .hinge { position: absolute; left: 24px; right: 24px; top: 0; height: 26px; border-radius: 0 0 10px 10px; background: linear-gradient(180deg, #1a2540, #3a4a72); }
        .b-top .grill { position: absolute; top: 44px; width: 120px; height: 120px; opacity: .75;
            background: radial-gradient(circle, rgba(12,22,50,.7) 1.6px, transparent 2px) 0 0 / 9px 9px; }
        .b-top .grill.l { left: 30px; } .b-top .grill.r { right: 30px; }
        .b-top .kb { position: absolute; left: 175px; top: 40px; width: 596px; height: 232px; border-radius: 8px; background: #0f1422; padding: 6px; }
        .b-top .kb i { display: block; width: 100%; height: 100%; border-radius: 4px;
            background:
              linear-gradient(180deg, rgba(255,255,255,.1), transparent 30%) 0 0 / 100% 100%,
              repeating-linear-gradient(90deg, #232938 0 36px, #0f1422 36px 40px),
              #232938;
            background-blend-mode: normal;
            -webkit-mask: repeating-linear-gradient(180deg, #000 0 40px, transparent 40px 44px);
            mask: repeating-linear-gradient(180deg, #000 0 40px, transparent 40px 44px); }
        .b-top .tp { position: absolute; left: 50%; margin-left: -150px; top: 292px; width: 280px; height: 100px; margin-left: -140px; border-radius: 12px;
            background: linear-gradient(180deg, #b4c5e0, #a0b3d2); box-shadow: inset 0 0 0 2px rgba(20,40,90,.28), inset 0 2px 6px rgba(255,255,255,.4); }
        .b-top .mark { position: absolute; left: 0; right: 0; bottom: 10px; text-align: center; font: 700 11px 'Inter Tight'; letter-spacing: .5em; color: rgba(20,40,90,.55); }
        .b-front { width: 946px; height: 18px; left: -473px; top: 0; transform: translateZ(210px); background: linear-gradient(180deg, #6e86b0, #4b6592); border-radius: 0 0 24px 24px; }
        .b-front::after { content: ''; position: absolute; left: 50%; top: 0; width: 150px; height: 7px; margin-left: -75px; border-radius: 0 0 8px 8px; background: #3b5280; }
        .b-back { width: 946px; height: 18px; left: -473px; top: 0; transform: translateZ(-210px) rotateY(180deg); background: #4b6592; }
        .b-left { width: 420px; height: 18px; left: -210px; top: 0; transform: translateX(-473px) rotateY(-90deg); background: linear-gradient(180deg, #7a92bd, #4b6592); }
        .b-right { width: 420px; height: 18px; left: -210px; top: 0; transform: translateX(473px) rotateY(90deg); background: linear-gradient(180deg, #7a92bd, #4b6592); }
        .b-bottom { width: 946px; height: 420px; left: -473px; top: -210px; transform: translateY(18px) rotateX(-90deg); background: #34476e; }

        /* tapa */
        .l-front { width: 930px; height: 654px; left: -465px; top: -654px; transform: translateZ(7px); border-radius: 22px; background: #07080e; box-shadow: inset 0 0 0 2px #2a3550; }
        .l-front .cam { position: absolute; left: 50%; top: 8px; width: 7px; height: 7px; margin-left: -3px; border-radius: 50%; background: #1b2338; box-shadow: 0 0 0 2px #0c1020; }
        .l-back { width: 930px; height: 654px; left: -465px; top: -654px; transform: translateZ(-7px) rotateY(180deg); border-radius: 22px;
            background: linear-gradient(155deg, #6384b8 0%, #4a6aa0 45%, #5878ac 100%); box-shadow: inset 0 0 0 2px rgba(255,255,255,.22), inset 0 0 90px rgba(10,20,60,.35); }
        .l-back::after { content: ''; position: absolute; inset: 0; border-radius: 22px; background: linear-gradient(115deg, rgba(255,255,255,.28) 0%, rgba(255,255,255,0) 35%, rgba(255,255,255,0) 65%, rgba(255,255,255,.1) 100%); }
        .l-back img { position: absolute; left: 50%; top: 50%; width: 150px; margin: -118px 0 0 -75px; filter: grayscale(1) brightness(2.2) contrast(.8); opacity: .55; }
        .l-top { width: 930px; height: 14px; left: -465px; top: -7px; transform: translateY(-654px) rotateX(90deg); background: linear-gradient(90deg, #4b6592, #7a92bd, #4b6592); }
        .l-left { width: 14px; height: 654px; left: -7px; top: -654px; transform: translateX(-465px) rotateY(-90deg); background: #4b6592; }
        .l-right { width: 14px; height: 654px; left: -7px; top: -654px; transform: translateX(465px) rotateY(90deg); background: #4b6592; }

        /* pantalla (HTML real) */
        .screen { position: absolute; left: 17.8px; top: 22.4px; width: 894.4px; height: 604.7px; border-radius: 6px; overflow: hidden; background: linear-gradient(135deg, #0b1236 0%, #14206b 60%, #3a2250 130%); }
        .screen::after { content: ''; position: absolute; inset: 0; pointer-events: none; z-index: 5; background: linear-gradient(115deg, rgba(255,255,255,.06) 0%, rgba(255,255,255,0) 38%); }
        .screen .flash { position: absolute; inset: 0; background: #fff; opacity: 0; z-index: 4; pointer-events: none; }
        .panes { position: absolute; inset: 0; }
        .pane { position: absolute; inset: 0; opacity: 0; visibility: hidden; transition: opacity .45s, visibility 0s .45s; }
        .pane.on { opacity: 1; visibility: visible; transition: opacity .45s; }
        .pane iframe { width: 100%; height: 100%; border: 0; display: block; background: #fff; }
        .pane.loading::after { content: ''; position: absolute; left: 50%; top: 50%; width: 44px; height: 44px; margin: -22px 0 0 -22px; border-radius: 50%; border: 4px solid rgba(255,255,255,.2); border-top-color: #ff7b6b; animation: spin .8s linear infinite; }
        .pane.loading iframe { opacity: 0; } .pane iframe { transition: opacity .35s; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .hit-hero { left: 742px; top: 468px; width: 220px; height: 200px; z-index: 9; cursor: pointer; display: none; transform: rotate(-8deg); }
        .frame:not(.m-case) .hit-hero { display: block; }

        /* login dentro de la pantalla */
        .lg { position: absolute; inset: 0; display: flex; z-index: 2; color: #fff; overflow: hidden;
            background: linear-gradient(115deg, rgba(8,13,43,.78) 0%, rgba(14,24,84,.46) 55%, rgba(40,24,64,.36) 100%), url('{{ url('images/aula-fondo.webp') }}') center / cover no-repeat, #0b1236; }
        .lg::before { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .5;
            background-image: linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px); background-size: 44px 44px; }
        .lg-brand { position: relative; flex: 0 0 330px; padding: 40px 34px; display: flex; flex-direction: column; justify-content: center; gap: 20px;
            background: rgba(8,13,43,.42); border-right: 1px solid rgba(255,255,255,.14); }
        .lg-logo { background: #fff; border-radius: 22px; padding: 18px 24px 14px; box-shadow: 0 6px 0 rgba(0,0,0,.2), 0 20px 36px rgba(0,0,0,.35); text-align: center; align-self: center; }
        .lg-logo img { width: 116px; display: block; margin: 0 auto; }
        .lg-lead { margin: 0; font-size: 16px; line-height: 1.4; color: #cfd5f5; text-align: center; } .lg-lead b { color: #fff; font: 400 26px/1 'Anton', sans-serif; letter-spacing: .01em; text-transform: uppercase; }
        .lg-list { list-style: none; margin: 4px 0 0; padding: 0; display: grid; gap: 10px; }
        .lg-list li { display: flex; align-items: center; gap: 12px; font: 650 15px 'Inter Tight'; color: #fff; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.12); border-radius: 14px; padding: 11px 14px; }
        .lg-list svg { width: 20px; height: 20px; flex: 0 0 20px; fill: none; stroke: #ff9a8d; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .lg-form { position: relative; flex: 1; padding: 44px 54px 34px; display: flex; flex-direction: column; justify-content: center; background: rgba(8,13,43,.34); }
        .lg-kick { align-self: flex-start; font: 800 11px 'Inter Tight'; letter-spacing: .22em; text-transform: uppercase; color: #ff9a8d; background: rgba(252,0,0,.16); border: 1px solid rgba(255,123,107,.4); padding: 5px 12px; border-radius: 999px; margin-bottom: 14px; }
        .lg-form h3 { margin: 0; font: 400 46px/1 'Anton', sans-serif; letter-spacing: 0; text-transform: uppercase; }
        .lg-form h3 em { font: 400 54px/1 'Caveat Brush', cursive; text-transform: none; color: #ff7b6b; font-style: normal; display: block; margin-top: 2px; }
        .lg-form .sub { margin: 10px 0 20px; color: #aab3e6; font-size: 16px; }
        .lg-form label { display: block; font-weight: 800; font-size: 12px; letter-spacing: .1em; text-transform: uppercase; color: #aab3e6; margin: 0 0 7px; }
        .lg-in { position: relative; margin-bottom: 16px; }
        .lg-in > svg { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; fill: none; stroke: #8e98d6; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; pointer-events: none; }
        .lg-in input { width: 100%; height: 54px; border-radius: 16px; border: 1.5px solid rgba(255,255,255,.18); background: rgba(8,13,43,.55); color: #fff; font: 500 17px 'Inter Tight', sans-serif; padding: 0 48px; outline: none; transition: border-color .2s, box-shadow .2s, background .2s; }
        .lg-in input::placeholder { color: rgba(255,255,255,.38); }
        .lg-in input:focus { border-color: #ff7b6b; background: rgba(8,13,43,.8); box-shadow: 0 0 0 4px rgba(252,0,0,.2); }
        .lg-in:focus-within > svg { stroke: #ff9a8d; }
        .lg-eye { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 38px; height: 38px; border: 0; border-radius: 10px; background: transparent; cursor: pointer; display: grid; place-items: center; }
        .lg-eye:hover { background: rgba(255,255,255,.1); }
        .lg-eye svg { width: 20px; height: 20px; fill: none; stroke: #aab3e6; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .lg-btn { height: 56px; border: 0; border-radius: 16px; background: linear-gradient(135deg, #ff2b2b, #d40000); color: #fff; font: 800 18px 'Inter Tight'; cursor: pointer; gap: 10px;
            box-shadow: 0 5px 0 #9a0000, 0 16px 30px rgba(252,0,0,.4); text-decoration: none; display: flex; align-items: center; justify-content: center; margin-top: 8px; width: 100%; transition: transform .25s cubic-bezier(.2,.8,.2,1), box-shadow .25s; }
        .lg-btn svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
        .lg-btn:hover { transform: translateY(-2px); box-shadow: 0 7px 0 #9a0000, 0 20px 34px rgba(252,0,0,.45); }
        .lg-btn:active { transform: translateY(3px); box-shadow: 0 2px 0 #9a0000; }
        .lg-err { background: rgba(252,0,0,.2); border: 1px solid rgba(255,123,107,.6); color: #ffd1cb; border-radius: 14px; padding: 11px 15px; font: 600 15px 'Inter Tight'; margin-bottom: 16px; }
        .lg-foot { margin-top: 18px; font-size: 14px; color: #8e98d6; display: grid; gap: 4px; }
        .lg-foot a { color: #ff9a8d; font-weight: 750; text-decoration: none; } .lg-foot a:hover { text-decoration: underline; }

        /* credencial */
        .badge { left: 1006px; top: -150px; width: 330px; height: 560px; z-index: 5; transform-origin: 165px 0; pointer-events: none; transition: transform .38s cubic-bezier(.5,0,.75,0), opacity .38s; }
        .badge-in { position: absolute; inset: 0; transform-origin: 165px 0; }
        .strap { position: absolute; left: 148px; top: 0; width: 34px; height: 250px; background: linear-gradient(90deg, #f1f3fa, #ffffff 50%, #dfe3f0); box-shadow: 0 0 0 1px rgba(0,0,0,.08); }
        .strap::after { content: 'R.A.S · R.A.S · R.A.S · R.A.S'; position: absolute; inset: 0; writing-mode: vertical-rl; font: 800 11px 'Inter Tight'; letter-spacing: .2em; color: #0f1742; display: grid; place-items: center; opacity: .55; }
        .clip { position: absolute; left: 140px; top: 246px; width: 50px; height: 40px; border-radius: 6px 6px 14px 14px; background: linear-gradient(180deg, #f3f4f8, #8f96a6); box-shadow: 0 4px 8px rgba(0,0,0,.3); }
        .sleeve { position: absolute; left: 41px; top: 282px; width: 248px; height: 392px; border-radius: 18px; background: rgba(255,255,255,.35); border: 2px solid rgba(255,255,255,.8); box-shadow: 0 18px 30px rgba(11,22,68,.30); }
        .card { position: absolute; left: 12px; top: 12px; right: 12px; bottom: 12px; border-radius: 10px; background: #fff; color: #161a33; overflow: hidden; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 0 0 1px #cfd4ea; }
        .card .ctop { width: 100%; box-sizing: border-box; display: flex; align-items: center; gap: 7px; padding: 9px 10px 26px; color: #fff; text-align: left; background: linear-gradient(160deg, #0b1644, #1d2a7a); }
        .card .ctop img { width: 30px; height: 30px; background: #fff; border-radius: 50%; padding: 2px; object-fit: contain; flex: none; }
        .card .ctop strong { display: block; font: 800 9px/1.1 'Inter Tight'; letter-spacing: .02em; } .card .ctop small { display: block; font: 600 6.5px 'Inter Tight'; color: #cfd5f5; margin-top: 2px; }
        .card .cfoto { width: 86px; height: 104px; margin-top: -18px; border-radius: 7px; border: 3px solid #fff; background: #eef0fa; box-shadow: 0 0 0 1px #fc0000, 0 6px 12px rgba(11,22,68,.25); overflow: hidden; position: relative; }
        .card .cfoto img { width: 100%; height: 100%; object-fit: cover; object-position: 50% 15%; display: block; }
        .card .ctipo { margin-top: 7px; background: #fc0000; color: #fff; font: 800 8px 'Inter Tight'; letter-spacing: .14em; padding: 2px 10px; border-radius: 99px; }
        .card .cnom { margin-top: 5px; line-height: 1.15; } .card .cnom b { display: block; font: 800 11px 'Inter Tight'; color: #0b1644; } .card .cnom span { font: 500 10px 'Inter Tight'; }
        .card .cdat { margin: 6px 0 0; width: 100%; box-sizing: border-box; padding: 0 14px; display: grid; gap: 2px; }
        .card .cdat div { display: flex; justify-content: space-between; gap: 6px; font: 700 7.5px 'Inter Tight'; border-bottom: 1px dotted #cfd4ea; padding-bottom: 2px; } .card .cdat dt { color: #5b6182; margin: 0; } .card .cdat dd { margin: 0; color: #0b1644; }
        .card .cqr { margin: auto 0 5px; } .card .cqr img { width: 62px; height: 62px; display: block; }
        .card .cpie { width: 100%; padding: 4px 0; font: 700 7px 'Inter Tight'; color: #fff; background: linear-gradient(90deg, #0b1644, #fc0000); letter-spacing: .1em; }

        /* ===== UI fija ===== */
        .ui { position: fixed; inset: 0; z-index: 20; pointer-events: none; --n: min(calc(100vw / 1440), calc(100vh / 900)); }
        .ui > * { position: absolute; pointer-events: auto; }
        .brandpill { left: calc(30 * var(--n)); top: calc(7 * var(--n)); background: #fff; border-radius: calc(12 * var(--n)); padding: calc(5 * var(--n)) calc(14 * var(--n)); display: block;
            box-shadow: 0 calc(3 * var(--n)) 0 rgba(0,0,0,.18), 0 calc(6 * var(--n)) calc(14 * var(--n)) rgba(0,0,0,.18); }
        .brandpill img { height: calc(46 * var(--n)); display: block; }
        .jelly-wrap { left: 50%; top: calc(4 * var(--n)); transform: translateX(-50%); }

        /* JellyRadio (adaptado de React Bits) */
        .jelly-radio { --jr-chip: #1b2570; --jr-active: #ffffff; --jr-text: #ffffff; --jr-active-text: #0b1236; --jr-gap: 8px; --jr-radius: 18px; --jr-h: 40px; --jr-font: 15px; --jr-px: 20px;
            --jr-pad-x: 16px; --jr-pad-y: 6px; --jr-ease-out: cubic-bezier(.23,1,.32,1);
            display: inline-flex; align-items: center; gap: var(--jr-gap); padding: var(--jr-pad-y) var(--jr-pad-x); user-select: none; -webkit-user-select: none; }
        .jelly-radio__chip { position: relative; margin: 0; padding: 0; border: 0; background: none; color: inherit; font: inherit; cursor: pointer; outline: none; transform-origin: 50% 50%; touch-action: manipulation; -webkit-tap-highlight-color: transparent; }
        .jelly-radio__chip[data-on='true'] { cursor: default; }
        .jelly-radio__chip:focus-visible .jelly-radio__skin { box-shadow: 0 0 0 3px #ff7b6b; }
        .jelly-radio__skin { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .4em; height: var(--jr-h); padding: 0 var(--jr-px); border-radius: var(--jr-radius);
            overflow: hidden; background: var(--jr-chip); color: var(--jr-text); font: 650 var(--jr-font)/1 'Inter Tight', sans-serif; letter-spacing: -.01em; white-space: nowrap;
            box-shadow: 0 6px 14px rgba(0,0,0,.28); transition: transform 160ms var(--jr-ease-out), background-color 200ms ease, color 200ms ease; }
        .jelly-radio__skin::before { content: ''; position: absolute; inset: 0; background: var(--jr-text); opacity: 0; pointer-events: none; transition: opacity 160ms ease; }
        @media (hover: hover) and (pointer: fine) { .jelly-radio__chip[data-on='false']:hover .jelly-radio__skin::before { opacity: .11; } }
        .jelly-radio__chip:active .jelly-radio__skin { transform: scale(.97); }
        .jelly-radio__chip[data-on='true'] .jelly-radio__skin { background: var(--jr-active); color: var(--jr-active-text); }

        .hint { left: 50%; bottom: calc(22 * var(--n)); transform: translateX(-50%); font: 600 calc(12 * var(--n)) 'Inter Tight'; letter-spacing: .18em; text-transform: uppercase; opacity: .85;
            display: flex; align-items: center; gap: 12px; pointer-events: none; transition: opacity .3s; background: rgba(7,11,36,.6); padding: 8px 18px; border-radius: 999px; backdrop-filter: blur(4px); }
        .hint i { position: relative; display: block; width: 1.5px; height: 22px; background: rgba(255,255,255,.35); overflow: hidden; }
        .hint i::after { content: ''; position: absolute; left: 0; top: -40%; width: 100%; height: 40%; background: #fff; animation: drip 1.6s cubic-bezier(.6,0,.4,1) infinite; }
        @keyframes drip { to { top: 100%; } }
        body.is-case .hint, body.busy .hint { visibility: hidden; }
        .enter { left: 50%; bottom: calc(26 * var(--n)); transform: translateX(-50%); display: inline-flex; align-items: center; gap: 10px; cursor: pointer; border: 0;
            padding: calc(13 * var(--n)) calc(26 * var(--n)); border-radius: 999px; font: 800 calc(14 * var(--n)) 'Inter Tight', sans-serif; color: #fff; letter-spacing: .02em;
            background: linear-gradient(135deg, #ff2b2b, #d40000); box-shadow: 0 calc(5 * var(--n)) 0 #9a0000, 0 calc(14 * var(--n)) calc(28 * var(--n)) rgba(252, 0, 0, .45); transition: transform .25s, box-shadow .25s; z-index: 6; }
        .enter:hover { transform: translateX(-50%) translateY(-2px); }
        .enter:active { transform: translateX(-50%) translateY(3px); box-shadow: 0 2px 0 #9a0000; }
        body.is-case .enter, body.busy .enter { visibility: hidden; }

        .ticket { right: calc(22 * var(--n)); top: calc(86 * var(--n)); width: calc(262 * var(--n)); height: calc(172 * var(--n)); background: #fff; color: var(--ink); border-radius: calc(3 * var(--n));
            box-shadow: 0 calc(18 * var(--n)) calc(40 * var(--n)) rgba(0,0,0,.35); padding: calc(24 * var(--n)) calc(30 * var(--n)) 0 calc(34 * var(--n)); transform-origin: 50% 0;
            opacity: 0; transform: translateY(-60px) rotate(-6deg); transition: opacity .5s, transform .8s cubic-bezier(.3,1.4,.5,1); pointer-events: none; z-index: 2; }
        body.is-case .ticket { opacity: 1; transform: none; transition-delay: .15s; }
        .ticket.swap { opacity: 0 !important; transform: translateY(-40px) rotate(4deg) !important; transition-duration: .3s; transition-delay: 0s; }
        .ticket .hole { position: absolute; width: calc(21 * var(--n)); height: calc(21 * var(--n)); border-radius: 50%; background: var(--navy-800); box-shadow: inset 0 calc(2 * var(--n)) calc(3 * var(--n)) rgba(0,0,0,.35); }
        .ticket h2 { margin: 0; font: 400 calc(34 * var(--n))/1 'Anton', sans-serif; letter-spacing: -.01em; white-space: nowrap; }
        .ticket .rows { margin-top: calc(8 * var(--n)); text-align: right; }
        .ticket .rows div { font: 700 calc(10 * var(--n)) 'Inter Tight'; letter-spacing: .02em; padding: calc(4 * var(--n)) 0 calc(3 * var(--n)); border-bottom: 1.5px dotted #2a2a2a; }
        .desc { left: calc(28 * var(--n)); top: calc(326 * var(--n)); width: calc(190 * var(--n)); opacity: 0; transform: translateY(14px); transition: opacity .6s, transform .6s; pointer-events: none; }
        body.is-case .desc { opacity: 1; transform: none; transition-delay: .3s; }
        .desc.swap { opacity: 0 !important; transform: translateY(-10px) !important; transition-duration: .25s; transition-delay: 0s; }
        .desc .k { font: 700 calc(17 * var(--n)) 'Inter Tight'; letter-spacing: -.02em; }
        .desc p { margin: calc(14 * var(--n)) 0 0; font: 500 calc(15 * var(--n))/1.36 'Inter Tight'; color: rgba(255,255,255,.92); }
        .desc .num { margin-top: calc(22 * var(--n)); font: 700 calc(12 * var(--n)) 'Inter Tight'; letter-spacing: .16em; color: rgba(255,255,255,.7); }
        .nav-case { display: flex; flex-direction: column; align-items: center; gap: calc(9 * var(--n)); bottom: calc(150 * var(--n)); background: none; border: 0; color: #fff; cursor: pointer; text-decoration: none; font: 600 calc(15 * var(--n))/1.05 'Inter Tight'; text-align: center; opacity: 0; pointer-events: none; transition: opacity .4s .5s; }
        body.is-case .nav-case { opacity: 1; pointer-events: auto; }
        .nav-case .c { width: calc(50 * var(--n)); height: calc(50 * var(--n)); border-radius: 50%; border: 1.6px solid rgba(255,255,255,.9); display: grid; place-items: center; transition: transform .25s; }
        .nav-case:hover .c { transform: scale(1.08); }
        .nav-case svg { width: calc(24 * var(--n)); height: calc(24 * var(--n)); }
        .nav-case.prev { left: calc(95 * var(--n)); } .nav-case.next { right: calc(95 * var(--n)); }
        .nav-case.next .c { background: #fff; color: var(--navy-800); } .nav-case.next:hover .c { background: #ffd9d4; }

        /* ===== Entrada ===== */
        .js:not(.in) .pre { opacity: 0; }
        .in .brandpill { animation: tagIn .7s .12s cubic-bezier(.3,1.5,.5,1) backwards; }
        .in .jelly-wrap { animation: tagIn .8s .2s cubic-bezier(.3,1.5,.5,1) backwards; }
        @keyframes tagIn { from { opacity: 0; transform: translateY(-40px) rotate(-4deg); } }
        .in .jelly-wrap { animation-name: jIn; } @keyframes jIn { from { opacity: 0; transform: translate(-50%, -40px) scale(.9); } }
        .in .wm { animation: wmIn 1.1s .26s cubic-bezier(.2,.8,.2,1) backwards; }
        @keyframes wmIn { from { opacity: 0; transform: translateY(60px); clip-path: inset(100% 0 0 0); } to { clip-path: inset(0); } }
        .in .script { animation: scriptIn .9s 1.05s cubic-bezier(.5,0,.3,1) backwards; }
        @keyframes scriptIn { from { opacity: 0; clip-path: inset(0 100% 0 0); } to { clip-path: inset(0); } }
        .in .student { animation: studentIn 1.2s .1s cubic-bezier(.2,.8,.2,1) backwards; }
        @keyframes studentIn { from { opacity: 0; transform: translateY(90px); } }
        .in .badge-in { animation: badgeDrop 1.5s .7s backwards, sway 3.2s 2.3s ease-in-out infinite alternate; }
        @keyframes badgeDrop { 0% { opacity: 0; transform: translateY(-120%) rotate(8deg); } 60% { opacity: 1; transform: translateY(0) rotate(-3deg); } 80% { transform: rotate(1.6deg); } 100% { transform: rotate(0); } }
        @keyframes sway { from { transform: rotate(-1.1deg); } to { transform: rotate(1.1deg); } }
        .in .hint { animation: hintIn .6s 1.8s backwards; } @keyframes hintIn { from { opacity: 0; } }
        .leaving .wm { transform: translateY(-40px); opacity: 0; } .leaving .script { opacity: 0; }
        .leaving .badge { transform: translateY(-110%) rotate(-6deg); opacity: 0; }
        .no-anim *, .no-anim *::before, .no-anim *::after { transition: none !important; animation: none !important; }

        /* ===== Móvil ===== */
        .m-only { display: none; } .m-screen { display: none; }
        @media (max-width: 820px) {
            :root { --n: calc(100vw / 430); } .ui { --n: calc(100vw / 430); }
            .wm, .script, .badge, .lap3d, .hit-hero { display: none; }
            .m-only { display: block; }
            .brandpill { display: none; }
            .jelly-wrap { top: 8px; max-width: 100vw; }
            .m-wm { position: fixed; left: 3vw; width: 94vw; top: calc(12px + 70 * var(--n)); height: auto; pointer-events: none; z-index: 1; }
            .m-script { position: fixed; z-index: 1; right: 6vw; top: calc(12px + 70 * var(--n) + 14vw); font: 400 13vw/1 'Caveat Brush'; color: #fff; transform: rotate(-7deg); text-shadow: 0 2px 10px rgba(0,0,0,.3); pointer-events: none; }
            .ticket, .desc, .nav-case { display: none; }
            .hint { bottom: 18px; font-size: 11px; }
            .m-screen { position: fixed; left: 0; right: 0; top: 64px; bottom: 0; z-index: 15; display: none; background: #0b1236; }
            body.is-case .m-screen { display: block; }
            .m-screen .panes { position: absolute; inset: 0; }
            .m-screen .lg { position: relative; display: block; min-height: 100%; background: linear-gradient(160deg, rgba(17,26,82,.9), rgba(11,18,54,.94)), url('{{ url('images/aula-fondo.webp') }}') center / cover no-repeat, #0b1236; overflow-y: auto; }
            .m-screen .lg-brand { flex: none; padding: 18px 22px 4px; border: 0; background: none; flex-direction: row; align-items: center; gap: 14px; }
            .m-screen .lg-logo { padding: 8px 12px; border-radius: 14px; flex: 0 0 auto; } .m-screen .lg-logo img { width: 56px; }
            .m-screen .lg-list { display: none; } .m-screen .lg-lead { text-align: left; font-size: 13px; } .m-screen .lg-lead b { font-size: 20px; }
            .m-screen .lg-form h3 { font-size: 34px; } .m-screen .lg-form h3 em { font-size: 40px; } .m-screen .lg-in input { height: 50px; font-size: 16px; }
            .m-screen .lg-brand p { font-size: 13px; }
            .m-screen .lg-form { padding: 14px 22px 22px; } .m-screen .lg-form h3 { font-size: 24px; } .m-screen .lg-form .sub { font-size: 14px; margin-bottom: 16px; }
            .m-screen .lg-form input[type=text], .m-screen .lg-form input[type=password] { height: 48px; font-size: 16px; }
        }


        /* ===== El sitio del colegio, debajo de la portada: se llega desplazando ===== */
        .hero-space { height: 100vh; height: 100svh; pointer-events: none; }
        .sitio-wrap { position: relative; z-index: 60; background: #fff; color: #0b1644; font-family: 'Inter Tight', 'Segoe UI', system-ui, sans-serif; letter-spacing: -.005em; box-shadow: 0 -24px 50px rgba(11,22,68,.18); }
        .sitio-wrap .sw-hero .sw-shell { grid-template-columns: 1fr; padding: 64px 0 96px; }
        .scrolldown { left: calc(30 * var(--n)); bottom: calc(26 * var(--n)); display: inline-flex; align-items: center; gap: 10px; cursor: pointer; border: 1px solid #dfe5f5; background: #fff; color: #0b1644;
            padding: calc(11 * var(--n)) calc(20 * var(--n)); border-radius: 999px; font: 700 calc(14 * var(--n)) 'Inter Tight', sans-serif; box-shadow: 0 calc(4 * var(--n)) 0 rgba(11,22,68,.12), 0 calc(10 * var(--n)) calc(22 * var(--n)) rgba(11,22,68,.14); z-index: 6; }
        .scrolldown svg { width: calc(18 * var(--n)); height: calc(18 * var(--n)); animation: bob 1.4s ease-in-out infinite; }
        @keyframes bob { 50% { transform: translateY(4px); } }
        body.is-case .scrolldown, body.busy .scrolldown { visibility: hidden; }

        /* ===== Rotador de la portada: ella, el, y el celular de la app ===== */
        .student .slide { position: absolute; inset: 0; opacity: 0; visibility: hidden; transition: opacity .9s ease, visibility 0s .9s, transform 1s cubic-bezier(.2,.8,.2,1); transform: translateY(26px); }
        .student .slide.on { opacity: 1; visibility: visible; transform: none; transition: opacity .9s ease, transform 1s cubic-bezier(.2,.8,.2,1); }
        .appstage { left: 0; top: 0; width: 1440px; height: 810px; z-index: 5; pointer-events: none; opacity: 0; visibility: hidden; transition: opacity .5s, visibility 0s .5s; }
        .phone3d { position: absolute; left: 720px; top: 120px; width: 0; height: 0; perspective: 2600px; perspective-origin: 0 290px; filter: drop-shadow(0 30px 34px rgba(11,22,68,.32)); }
        .phone { position: absolute; left: -135px; top: 0; width: 266px; height: 566px; transform-style: preserve-3d; transform: rotateY(-450deg) scale(.5) translateY(120px); }
        body.is-app .appstage { opacity: 1; visibility: visible; transition: opacity .4s .25s; }
        body.is-app .phone { animation: phoneIn 2.8s cubic-bezier(.45,.05,.25,1) .25s forwards; }
        @keyframes phoneIn { 0% { transform: rotateY(-450deg) scale(.5) translateY(120px); } 70% { transform: rotateY(8deg) scale(1.04) translateY(0); } 100% { transform: rotateY(0deg) scale(1) translateY(0); } }
        .ph-face { position: absolute; inset: 0; border-radius: 40px; backface-visibility: hidden; -webkit-backface-visibility: hidden; background: #0c0d10; box-shadow: inset 0 0 0 2px #3a3d46; }
        .ph-front { transform: translateZ(8px); }
        .ph-screen { position: absolute; inset: 9px; border-radius: 32px; background: #fff; }
        .ph-notch { position: absolute; left: 50%; top: 20px; width: 14px; height: 14px; margin-left: -7px; border-radius: 50%; background: #0c0d10; box-shadow: 0 0 0 2px #1a1c22; z-index: 2; }
        .ph-back { transform: rotateY(180deg) translateZ(8px); background: linear-gradient(155deg, #3a3c44 0%, #24262c 45%, #17181d 100%); box-shadow: inset 0 0 0 2px #50535d, inset 0 0 0 5px #1b1c21; }
        .ph-back::after { content: ''; position: absolute; inset: 0; border-radius: 40px; background: linear-gradient(115deg, rgba(255,255,255,.14) 0%, rgba(255,255,255,0) 40%); }
        .ph-lens { position: absolute; left: 26px; width: 54px; height: 54px; border-radius: 50%; background: radial-gradient(circle at 38% 36%, #3b3f8a 0%, #0a0b18 38%, #000 70%); box-shadow: 0 0 0 6px #14151a, 0 0 0 8px #3f424b, 0 3px 8px rgba(0,0,0,.6); }
        .ph-lens.l1 { top: 26px; } .ph-lens.l2 { top: 98px; } .ph-lens.l3 { top: 170px; }
        .ph-flash { position: absolute; left: 100px; top: 112px; width: 15px; height: 15px; border-radius: 50%; background: radial-gradient(circle at 40% 40%, #fff6d0, #d9c37a 60%, #6d5f2c); box-shadow: 0 0 0 3px #17181d; }
        .ph-edge { position: absolute; inset: 0; border-radius: 40px; background: #2a2c33; box-shadow: inset 0 0 0 2px #4a4d57; }
        .ph-edge.e1 { transform: translateZ(-8px); } .ph-edge.e2 { transform: translateZ(-5px); } .ph-edge.e3 { transform: translateZ(-2px); } .ph-edge.e4 { transform: translateZ(1px); } .ph-edge.e5 { transform: translateZ(4px); } .ph-edge.e6 { transform: translateZ(7px); }
        /* salida del celular: gira, se aleja y se desvanece mientras vuelve la portada */
        body.app-out .appstage { visibility: visible; opacity: 1; transition: opacity .4s; }
        body.app-out:not(.is-app) .appstage { opacity: 0; transition: opacity .6s .1s; }
        body.app-out .phone { animation: phoneOut 1.3s cubic-bezier(.55,0,.3,1) forwards; }
        @keyframes phoneOut { 0% { transform: rotateY(0deg) scale(1) translateY(0); } 100% { transform: rotateY(210deg) scale(.5) translateY(120px); } }
        body.app-out .appback { display: none; }
        body.app-out .apptxt { opacity: 0; transform: translateY(-10px); transition: opacity .3s, transform .3s; transition-delay: 0s; }
        .appbtn, .appback { display: none; align-items: center; gap: 10px; cursor: pointer; border: 0; font: 800 calc(14 * var(--n)) 'Inter Tight', sans-serif; border-radius: 999px; padding: calc(12 * var(--n)) calc(22 * var(--n)); z-index: 6; }
        .appbtn { right: calc(30 * var(--n)); bottom: calc(26 * var(--n)); background: #0b1644; color: #fff; box-shadow: 0 calc(5 * var(--n)) 0 #050a22, 0 calc(14 * var(--n)) calc(28 * var(--n)) rgba(11,22,68,.35); animation: appPop .6s cubic-bezier(.3,1.5,.5,1); }
        @keyframes appPop { from { opacity: 0; transform: translateY(20px) scale(.9); } }
        .appbtn svg, .appback svg { width: calc(20 * var(--n)); height: calc(20 * var(--n)); }
        body[data-slide="1"]:not(.is-case):not(.is-app):not(.busy) .appbtn { display: inline-flex; }
        .appback { left: calc(30 * var(--n)); bottom: calc(26 * var(--n)); background: #fff; color: #0b1644; border: 1px solid #dfe5f5; box-shadow: 0 calc(4 * var(--n)) 0 rgba(11,22,68,.12), 0 calc(10 * var(--n)) calc(22 * var(--n)) rgba(11,22,68,.14); }
        body.is-app .appback { display: inline-flex; }
        .apptxt { left: calc(28 * var(--n)); top: calc(326 * var(--n)); width: calc(210 * var(--n)); opacity: 0; transform: translateY(14px); transition: opacity .6s, transform .6s; pointer-events: none; }
        body.is-app .apptxt { opacity: 1; transform: none; transition-delay: .6s; }
        .apptxt .k { font: 700 calc(17 * var(--n)) 'Inter Tight'; letter-spacing: -.02em; color: #fc0000; }
        .apptxt p { margin: calc(14 * var(--n)) 0 0; font: 500 calc(15 * var(--n))/1.36 'Inter Tight'; color: #1d2a7a; }
        body.is-app .student, body.is-app .wm, body.is-app .script, body.is-app .badge { opacity: 0; pointer-events: none; }
        body.is-app .student { transform: translateY(60px) scale(.97); }
        body.is-app .scrolldown, body.is-app .rot-dots, body.is-app .enter { visibility: hidden; }
        .rot-dots { left: 50%; bottom: calc(86 * var(--n)); transform: translateX(-50%); display: flex; gap: 10px; z-index: 6; }
        .rot-dots button { width: 10px; height: 10px; padding: 0; border-radius: 99px; border: 0; background: #b9c4ea; cursor: pointer; transition: width .3s, background .3s; }
        .rot-dots button.on { width: 28px; background: #fc0000; }
        body.is-case .rot-dots, body.busy .rot-dots { visibility: hidden; }
        @media (max-width: 820px) { .phone3d { left: 50%; top: 14vh; transform: scale(.55); transform-origin: 0 0; } }
        /* ===== Tema claro: blanco, azul y rojo del escudo ===== */
        body { background: #fff; color: var(--navy-900); }
        .stage { background: linear-gradient(180deg, #ffffff 0%, #f4f7ff 62%, #e6ecfb 100%); }
        .stage::before { opacity: 1; background-image: linear-gradient(rgba(11,22,68,.05) 1px, transparent 1px), linear-gradient(90deg, rgba(11,22,68,.05) 1px, transparent 1px); }
        .stage::after { background: radial-gradient(120% 90% at 50% 40%, #ffffff 0%, #e9eefc 75%); }
        .script { color: var(--navy-900); text-shadow: none; }
        .script em { color: #fc0000; }
        .student img { filter: drop-shadow(0 24px 36px rgba(11,22,68,.30)); }
        .brandpill { box-shadow: 0 calc(3 * var(--n)) 0 rgba(11,22,68,.12), 0 calc(6 * var(--n)) calc(14 * var(--n)) rgba(11,22,68,.14); border: 1px solid #dfe5f5; }
        .jelly-radio { --jr-chip: #ffffff; --jr-text: #0b1644; --jr-active: #0b1644; --jr-active-text: #ffffff; }
        .jelly-radio__skin { box-shadow: 0 6px 14px rgba(11,22,68,.16); border: 1px solid #dfe5f5; }
        .jelly-radio__chip:focus-visible .jelly-radio__skin { box-shadow: 0 0 0 3px #fc0000; }
        .ticket { box-shadow: 0 calc(18 * var(--n)) calc(40 * var(--n)) rgba(11,22,68,.25); border: 1px solid #dfe5f5; }
        .ticket .hole { background: #e9eefc; box-shadow: inset 0 calc(2 * var(--n)) calc(3 * var(--n)) rgba(11,22,68,.25); }
        .desc .k { color: #fc0000; }
        .desc p { color: #1d2a7a; }
        .desc .num { color: #3d4a85; }
        @media (max-width: 820px) {
            .m-script { color: #0b1644; text-shadow: none; }
            .m-screen { background: #fff; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
    </style>
</head>
<body class="{{ $abrir ? 'is-case' : '' }}">
<main class="stage {{ $abrir ? 'm-case' : '' }}" id="stage">
    <div class="frame {{ $abrir ? 'm-case' : '' }}" id="frame">
        <svg class="wm pre" viewBox="0 0 1440 330" preserveAspectRatio="none" aria-hidden="true">
            <defs><linearGradient id="wmg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1d2a7a"/><stop offset=".55" stop-color="#4a5bb5" stop-opacity=".85"/><stop offset="1" stop-color="#c9d3f5" stop-opacity=".5"/></linearGradient></defs>
            <text x="14" y="285" textLength="1412" lengthAdjust="spacingAndGlyphs" fill="url(#wmg)">R.A.S</text>
        </svg>

        <div class="student pre" id="rotator">
            <div class="slide on" data-i="0"><img src="{{ url('images/estudiante.webp') }}?v={{ filemtime(public_path('images/estudiante.webp')) }}" alt="Estudiante del colegio {{ $sigla }}" width="780" height="780" decoding="async"></div>
            <div class="slide" data-i="1"><img src="{{ url('images/estudiante-2.webp') }}?v={{ filemtime(public_path('images/estudiante-2.webp')) }}" alt="Estudiante del colegio {{ $sigla }}" width="780" height="780" decoding="async" loading="lazy"></div>
        </div>
        <div class="script pre">Real <em>American</em> School</div>

        <div class="badge pre" aria-hidden="true">
            <div class="badge-in">
                <div class="strap"></div><div class="clip"></div>
                <div class="sleeve"><div class="card">
                    <div class="ctop"><img src="{{ url('images/logo-ras.png') }}" alt=""><div><strong>REAL AMERICAN SCHOOL</strong><small>Disciplina, Honor y Lealtad</small></div></div>
                    <div class="cfoto"><img src="{{ url('images/estudiante-rostro.webp') }}?v={{ filemtime(public_path('images/estudiante-rostro.webp')) }}" alt=""></div>
                    <span class="ctipo">ESTUDIANTE</span>
                    <div class="cnom"><b>APELLIDOS</b><span>Nombres del estudiante</span></div>
                    <dl class="cdat"><div><dt>Nivel</dt><dd>Inicial · Primaria · Sec.</dd></div><div><dt>Acceso</dt><dd>Intranet {{ $anio }}</dd></div></dl>
                    <div class="cqr">{!! '<img src="data:image/svg+xml;base64,' . base64_encode(\SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(120)->margin(0)->generate(url('/'))) . '" alt="">' !!}</div>
                    <div class="cpie">Año escolar {{ $anio }}</div>
                </div></div>
            </div>
        </div>

        {{-- Laptop 3D --}}
        {{-- Celular de la app movil (se abre desde "Mira nuestra App Movil") --}}
        <div class="appstage" id="appStage" aria-hidden="true">
                <div class="phone3d"><div class="phone">
                    <i class="ph-edge e1"></i><i class="ph-edge e2"></i><i class="ph-edge e3"></i><i class="ph-edge e4"></i><i class="ph-edge e5"></i><i class="ph-edge e6"></i>
                    <div class="ph-face ph-front"><span class="ph-notch"></span><div class="ph-screen"></div></div>
                    <div class="ph-face ph-back"><span class="ph-lens l1"></span><span class="ph-lens l2"></span><span class="ph-lens l3"></span><span class="ph-flash"></span></div>
                </div></div>
        </div>

        <div class="lap3d" id="lap3d">
            <div class="lap-root" id="lapRoot">
                <div class="lap-drag" id="lapDrag">
                    <div class="lap-base">
                        <div class="f b-top"><div class="hinge"></div><span class="grill l"></span><span class="grill r"></span><div class="kb"><i></i></div><div class="tp"></div><div class="mark">R.A.S</div></div>
                        <div class="f b-front"></div><div class="f b-back"></div><div class="f b-left"></div><div class="f b-right"></div><div class="f b-bottom"></div>
                    </div>
                    <div class="lid">
                        <div class="f l-back"><img src="{{ url('images/logo-ras.png') }}" alt=""></div>
                        <div class="f l-top"></div><div class="f l-left"></div><div class="f l-right"></div>
                        <div class="f l-front">
                            <span class="cam"></span>
                            <div class="screen" id="screen">
                                <div class="panes" id="panes">
                                    <section class="pane" data-tab="intranet">
                                        <div class="lg" id="lgDesk">
                                            <aside class="lg-brand">
                                                <div class="lg-logo"><img src="{{ url('images/logo-ras-completo.png') }}" alt="{{ $nombre }}"></div>
                                                <p class="lg-lead"><b>Intranet {{ $sigla }}</b><br>Todo tu colegio en un solo lugar.</p>
                                                <ul class="lg-list">
                                                    <li><svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>Notas y asistencias</li>
                                                    <li><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>Pagos y deudas</li>
                                                    <li><svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>Comunicados y agenda</li>
                                                </ul>
                                            </aside>
                                            <div class="lg-form">
                                                @if ($usuario)
                                                    <h3>Hola, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}</h3>
                                                    <p class="sub">Ya iniciaste sesión en la intranet.</p>
                                                    <a class="lg-btn" href="{{ route('dashboard') }}">Ir a mi panel</a>
                                                    <form method="POST" action="{{ route('logout') }}" style="margin:0">@csrf
                                                        <button class="lg-foot" style="background:none;border:0;color:#8e98d6;cursor:pointer;margin-top:14px;padding:0">Cerrar sesión</button>
                                                    </form>
                                                @else
                                                    <span class="lg-kick">Acceso seguro</span>
                                                    <h3>Bienvenido <em>de vuelta</em></h3>
                                                    <p class="sub">Ingresa con tu DNI o usuario.</p>
                                                    @if ($errors->any())<div class="lg-err" role="alert">{{ $errors->first() }}</div>@endif
                                                    <form method="POST" action="{{ route('login') }}" autocomplete="on">
                                                        @csrf
                                                        <label for="dni">DNI o usuario</label>
                                                        <div class="lg-in">
                                                            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                                            <input id="dni" type="text" name="dni" value="{{ old('dni') }}" required autocomplete="username" placeholder="Ingresa tu DNI o usuario">
                                                        </div>
                                                        <label for="password">Contraseña</label>
                                                        <div class="lg-in">
                                                            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                                                            <button type="button" class="lg-eye" aria-label="Mostrar contraseña" data-eye><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
                                                        </div>
                                                        <button type="submit" class="lg-btn">Ingresar <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
                                                    </form>
                                                    <div class="lg-foot">
                                                        <span>¿Primera vez? <a href="#admision" data-go="admision">Pre-inscríbete aquí</a></span>
                                                        <span>¿Olvidaste tu clave? Pídela en Secretaría.</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </section>
                                </div>
                                <div class="flash" id="flash"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="lap-shadow" aria-hidden="true"></div>
        <div class="hit-hero" id="hitHero" title="Abrir la laptop"></div>
    </div>
</main>

<svg class="m-only m-wm" viewBox="0 0 1440 240" preserveAspectRatio="none" aria-hidden="true">
    <defs><linearGradient id="wmg2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1d2a7a"/><stop offset=".55" stop-color="#4a5bb5" stop-opacity=".85"/><stop offset="1" stop-color="#c9d3f5" stop-opacity=".5"/></linearGradient></defs>
    <text x="10" y="210" textLength="1420" lengthAdjust="spacingAndGlyphs" fill="url(#wmg2)" style="font:900 220px 'Inter Tight';letter-spacing:-4px">R.A.S</text>
</svg>
<div class="m-only m-script" aria-hidden="true">Real American School</div>
<div class="m-screen" id="mScreen"></div>

<div class="ui" id="ui">
    <a class="brandpill pre" href="{{ route('sitio.portada') }}" aria-label="{{ $nombre }}"><img src="{{ url('images/logo-ras-horizontal.png') }}" alt="{{ $nombre }}"></a>
    <div class="jelly-wrap pre" id="jelly"></div>

    <button type="button" class="enter pre" id="heroEnter">Entrar a la intranet <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>

    <div class="rot-dots pre" id="rotDots" role="tablist" aria-label="Cambiar imagen"><button type="button" data-i="0" class="on" aria-label="Estudiante"></button><button type="button" data-i="1" aria-label="Estudiante"></button></div>
    <button type="button" class="appbtn" id="appBtn"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/></svg>Mira nuestra App Móvil</button>
    <button type="button" class="appback" id="appBack"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>Volver</button>
    <div class="apptxt" id="appTxt"><div class="k">// app móvil</div><p>Cómo instalar la app R.A.S en tu celular.</p></div>
    <button type="button" class="scrolldown pre" id="scrollDown">Conoce el colegio <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></svg></button>

    <div class="ticket" id="ticket" aria-hidden="true">
        <span class="hole" style="left:calc(12*var(--n));top:calc(12*var(--n))"></span><span class="hole" style="right:calc(12*var(--n));top:calc(12*var(--n))"></span>
        <span class="hole" style="left:calc(12*var(--n));bottom:calc(12*var(--n))"></span><span class="hole" style="right:calc(12*var(--n));bottom:calc(12*var(--n))"></span>
        <h2 id="tkTitle"></h2>
        <div class="rows" id="tkRows"></div>
    </div>
    <div class="desc" id="desc">
        <div class="k" id="dsKey"></div>
        <p id="dsText"></p>
        <div class="num" id="dsNum"></div>
    </div>
</div>

<div class="hero-space" aria-hidden="true"></div>
<div class="sw sitio-wrap" id="colegio">
    @include('sitio._colegio', ['enPortada' => true])
</div>

<script>window.RAS_PORTADA = true;</script>
<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
    var TABS = @json($tabs);
    var ORDER = ['inicio', 'colegio', 'admision', 'intranet'];
    var PAGINAS = { admision: {!! json_encode(route('preinscripcion.formulario')) !!} };
    var LABELS = { inicio: 'Inicio', colegio: 'El colegio', admision: 'Admisión', intranet: 'Intranet' };
    var frame = $('#frame'), stage = $('#stage'), root = document.documentElement, body = document.body;
    var RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var mode = 'hero', tab = 'inicio', busy = false, W, H, mobile;

    /* ---------- JellyRadio (resortes propios, sin librerías) ---------- */
    var springs = [], ticking = false, last = 0;
    function Spring(v) { this.v = v; this.t = v; this.vel = 0; this.k = 500; this.c = 30; this.m = 1; this.on = false; }
    function tick(now) {
        var dt = Math.min(.032, (now - last) / 1000 || .016); last = now; var any = false;
        springs.forEach(function (s) {
            if (!s.on) return;
            var h = dt / 4;
            for (var i = 0; i < 4; i++) { var a = (-s.k * (s.v - s.t) - s.c * s.vel) / s.m; s.vel += a * h; s.v += s.vel * h; }
            if (Math.abs(s.vel) < .02 && Math.abs(s.v - s.t) < .0008) { s.v = s.t; s.vel = 0; s.on = false; } else any = true;
        });
        render();
        if (any) requestAnimationFrame(tick); else ticking = false;
    }
    function kick() { if (!ticking) { ticking = true; last = performance.now(); requestAnimationFrame(tick); } }
    var chips = [], mvs = [], widths = [];
    function render() { chips.forEach(function (el, i) { var m = mvs[i]; el.style.transform = 'translateX(' + m.x.v + 'px) scale(' + m.sx.v + ',' + m.sy.v + ')'; }); }
    function to(s, target, k, mass, bounce, delay) {
        var go = function () { s.t = target; s.k = k; s.m = mass; s.c = 2 * Math.sqrt(k * mass) * (1 - bounce); s.on = true; springs.indexOf(s) < 0 && springs.push(s); kick(); };
        delay > 0 ? setTimeout(go, delay * 1000) : go();
    }
    var JR = { swell: .2, barge: 6, shrink: .05, jelly: 1, bounce: .25, stagger: 22, stiffness: 580 };
    var sel = 0;
    function applyJelly(selIdx, instant) {
        var push = (widths[selIdx] || 0) * JR.swell / 2 + JR.barge;
        chips.forEach(function (el, i) {
            var m = mvs[i], on = i === selIdx, far = Math.abs(i - selIdx), x = Math.sign(i - selIdx) * push, s = on ? 1 + JR.swell : 1 - JR.shrink;
            if (instant || RM) { [m.x, m.sx, m.sy].forEach(function (q, j) { q.v = [x, s, s][j]; q.t = q.v; q.vel = 0; q.on = false; }); return; }
            var k = JR.stiffness * (1 - .12 * Math.min(far, 3)), fl = m.x.on || m.sx.on || m.sy.on, d = fl ? 0 : far * JR.stagger / 1000, j = JR.jelly;
            to(m.x, x, k, .9, JR.bounce, d);
            to(m.sx, s, k * (1 + .24 * j), .9 - .1 * j, Math.min(.85, JR.bounce + .3 * j), d);
            to(m.sy, s, k * (1 - .14 * j), .9 + .05 * j, JR.bounce, d + .05 * j);
        });
        render();
    }
    function buildJelly() {
        var wrap = $('#jelly'), g = document.createElement('div');
        g.className = 'jelly-radio'; g.setAttribute('role', 'radiogroup'); g.setAttribute('aria-label', 'Secciones del sitio');
        ORDER.forEach(function (key, i) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'jelly-radio__chip'; b.setAttribute('role', 'radio'); b.dataset.key = key;
            b.innerHTML = '<span class="jelly-radio__skin"><span class="jelly-radio__label">' + LABELS[key] + '</span></span>';
            b.addEventListener('click', function () { go(key); });
            b.addEventListener('keydown', function (e) {
                var n = null;
                if (e.key === 'ArrowRight' || e.key === 'ArrowDown') n = (i + 1) % ORDER.length; else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') n = (i + ORDER.length - 1) % ORDER.length;
                if (n !== null) { e.preventDefault(); go(ORDER[n]); chips[n].focus(); }
            });
            g.appendChild(b); chips.push(b); mvs.push({ x: new Spring(0), sx: new Spring(1), sy: new Spring(1) });
        });
        wrap.appendChild(g);
        if (window.matchMedia('(max-width: 820px)').matches) { g.style.setProperty('--jr-h', '30px'); g.style.setProperty('--jr-font', '12.5px'); g.style.setProperty('--jr-px', '11px'); g.style.setProperty('--jr-gap', '6px'); g.style.setProperty('--jr-radius', '14px'); }
        var settle = function () {
            widths = chips.map(function (c) { return c.offsetWidth; });
            var h = chips[0].offsetHeight, mx = Math.max.apply(null, widths);
            g.style.setProperty('--jr-pad-x', (Math.ceil(mx * JR.swell * 1.3 / 2 + JR.barge) + 2) + 'px');
            g.style.setProperty('--jr-pad-y', (Math.ceil(h * JR.swell / 2) + 2) + 'px');
            applyJelly(sel, true);
        };
        settle(); document.fonts && document.fonts.ready.then(settle); addEventListener('resize', settle);
        return g;
    }
    function setJelly(key, instant) {
        var i = ORDER.indexOf(key); if (i < 0) return; sel = i;
        chips.forEach(function (c, j) { c.dataset.on = j === i ? 'true' : 'false'; c.setAttribute('aria-checked', j === i); c.tabIndex = j === i ? 0 : -1; });
        applyJelly(i, !!instant);
    }
    buildJelly();

    /* ---------- Escena ---------- */
    function pose(m) {
        W = innerWidth; H = innerHeight; mobile = W <= 820;
        var cover = Math.max(W / 1440, H / 810), u = Math.min(W / 1440, H / 900), s, x, y;
        if (mobile) {
            if (m === 'hero') { s = Math.min(W / 650, .66 * H / 810); x = W / 2 - 720 * s; y = H - 810 * s; } else { s = 1; x = 0; y = 0; }
        } else if (m === 'hero') { s = cover; x = (W - 1440 * s) / 2; y = 0; }
        else {
            // laptop 3D: pantalla ~ y 70..720 del cuadro; deja espacio al jelly de arriba
            var top = 62 * u, fit = (H - top - 20 * u) / (800 - 40);
            if (fit >= cover) { s = cover; y = Math.min(0, Math.max(H - 810 * s, top - 40 * s)); } else { s = fit; y = top - 40 * fit; }
            x = (W - 1440 * s) / 2;
        }
        return { x: x, y: y, s: s };
    }
    function place(m) {
        var p = pose(m);
        frame.style.transform = 'translate(' + p.x + 'px,' + p.y + 'px) scale(' + p.s + ')';
        frame.classList.toggle('m-case', m === 'case'); stage.classList.toggle('m-case', m === 'case');
        var panes = $('#panes'), ms = $('#mScreen'), scr = $('#screen');
        if (mobile && panes.parentNode !== ms) ms.appendChild(panes);
        if (!mobile && panes.parentNode === ms) scr.insertBefore(panes, $('#flash'));
    }
    function delay(ms) { return new Promise(function (r) { setTimeout(r, RM ? 0 : ms); }); }
    function flash(a) { var f = $('#flash'); if (!RM && f && f.animate) f.animate([{ opacity: 0 }, { opacity: a || .45 }, { opacity: 0 }], { duration: 500, easing: 'ease-out' }); }

    function loadPane(key) {
        var f = document.querySelector('.pane[data-tab="' + key + '"] iframe');
        if (f && !f.getAttribute('src')) {
            var pane = f.parentNode; pane.classList.add('loading');
            f.addEventListener('load', function () { pane.classList.remove('loading'); }, { once: true });
            f.setAttribute('src', f.dataset.src);
        }
    }
    function showPane(key) {
        loadPane(key);
        document.querySelectorAll('.pane').forEach(function (p) { p.classList.toggle('on', p.dataset.tab === key); });
        if (key === 'intranet' && !mobile) setTimeout(function () { var i = $('#dni'); if (i && mode === 'case') i.focus({ preventScroll: true }); }, 700);
    }
    function fillInfo(key, animate) {
        var t = TABS[key]; if (!t) return;
        var run = function () {
            $('#tkTitle').textContent = t.title;
            $('#tkRows').innerHTML = t.rows.map(function (r) { return '<div>' + r.replace(/</g, '&lt;') + '</div>'; }).join('');
            $('#dsKey').textContent = t.key; $('#dsText').textContent = t.text;
            $('#dsNum').textContent = '';
        };
        if (!animate || RM) { run(); return; }
        var a = [$('#ticket'), $('#desc')]; a.forEach(function (e) { e.classList.add('swap'); });
        setTimeout(function () { run(); a.forEach(function (e) { e.classList.remove('swap'); }); }, 320);
    }
    function setHash(key) { try { history.replaceState(null, '', key === 'inicio' ? location.pathname : '#' + key); } catch (e) {} }

    function toCase(key) {
        if (busy) return; busy = true; body.classList.add('busy'); tab = key; setJelly(key); setHash(key);
        fillInfo(key, false); frame.classList.add('leaving');
        delay(340).then(function () {
            frame.classList.add('glide'); root.style.setProperty('--glide', RM ? '0s' : '1.7s');
            place('case'); mode = 'case'; return delay(RM ? 0 : 1700);
        }).then(function () {
            body.classList.add('is-case'); body.classList.remove('busy'); showPane(key); flash(.5); return delay(500);
        }).then(function () { busy = false; frame.classList.remove('glide'); });
    }
    function toHero() {
        if (busy) return; busy = true; tab = 'inicio'; setJelly('inicio'); setHash('inicio');
        body.classList.remove('is-case');
        frame.classList.add('glide'); root.style.setProperty('--glide', RM ? '0s' : '1s');
        place('hero'); mode = 'hero';
        delay(250).then(function () { frame.classList.remove('leaving'); return delay(850); }).then(function () { busy = false; frame.classList.remove('glide'); });
    }
    function switchTab(key) {
        if (busy || key === tab) return; busy = true; tab = key; setJelly(key); setHash(key);
        flash(.4); fillInfo(key, true); showPane(key); setTimeout(function () { busy = false; }, 520);
    }
    function go(key) {
        if (body.classList.contains('is-app')) { closeApp(function () { go(key); }); return; }
        /* "El colegio" y "Admision" son paginas normales; la laptop solo muestra el acceso a la intranet */
        if (key === 'colegio') { var c = document.getElementById('colegio'); if (c) c.scrollIntoView({ behavior: RM ? 'auto' : 'smooth' }); return; }
        if (PAGINAS[key]) { location.href = PAGINAS[key]; return; }
        if (key === 'inicio') { mode === 'case' ? toHero() : setJelly('inicio'); return; }
        if (mode === 'hero') toCase(key); else switchTab(key);
    }
    function step(d) {
        var i = ORDER.indexOf(tab) + d;
        if (i < 1 && d < 0) { go('inicio'); return; }
        if (i >= ORDER.length) i = 1;
        go(ORDER[i]);
    }

    /* ---------- inicio ---------- */
    var hash = (location.hash || '').replace('#', ''), start = {!! $abrir ? "'intranet'" : "(location.hash === '#intranet' ? 'intranet' : null)" !!};
    if (PAGINAS[hash]) { location.replace(PAGINAS[hash]); }
    place('hero'); setJelly('inicio', true);
    function openNow(key) {
        body.classList.add('no-anim', 'is-case'); root.classList.add('in'); frame.classList.add('leaving');
        place('case'); mode = 'case'; tab = key; setJelly(key, true); fillInfo(key, false); showPane(key);
        requestAnimationFrame(function () { requestAnimationFrame(function () { body.classList.remove('no-anim'); }); });
    }
    if (start) openNow(start);
    else {
        var fontsOk = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
        var go1 = function () { root.classList.add('in'); };
        Promise.race([fontsOk, new Promise(function (r) { setTimeout(r, 2500); })]).then(function () { requestAnimationFrame(go1); });
        setTimeout(go1, 4000);
    }
    addEventListener('resize', function () { var g = frame.classList.contains('glide'); frame.classList.remove('glide'); place(mode); if (g) frame.classList.add('glide'); });


    /* ---------- rotador de la portada ---------- */
    var showSlide;
    (function () {
        var slides = document.querySelectorAll('#rotator .slide'), dots = document.querySelectorAll('#rotDots button'), cur = 0, timer = null;
        function show(i) {
            cur = i; body.dataset.slide = i;
            slides.forEach(function (s, j) { s.classList.toggle('on', j === i); });
            dots.forEach(function (d, j) { d.classList.toggle('on', j === i); });
        }
        function play() { clearInterval(timer); if (RM) return; timer = setInterval(function () { if (mode === 'hero' && !body.classList.contains('is-app') && !document.hidden) show((cur + 1) % slides.length); }, 6500); }
        dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.dataset.i); play(); }); });
        showSlide = show; show(0); play();
    })();

    /* ---------- app movil: el celular entra girando, como la laptop ---------- */
    function openApp() { if (busy || mode !== 'hero') return; body.classList.add('is-app'); frame.classList.add('leaving'); setJelly('inicio'); }
    var cerrandoApp = false;
    function closeApp(after) {
        if (!body.classList.contains('is-app') || cerrandoApp) { if (!cerrandoApp) after && after(); return; }
        cerrandoApp = true; body.classList.add('app-out');
        setTimeout(function () { body.classList.remove('is-app'); frame.classList.remove('leaving'); }, RM ? 0 : 650);
        setTimeout(function () { body.classList.remove('app-out'); cerrandoApp = false; after && after(); }, RM ? 0 : 1350);
    }
    $('#appBtn').addEventListener('click', openApp);
    $('#appBack').addEventListener('click', function () { closeApp(); });

    /* ---------- controles ---------- */
    $('#hitHero').addEventListener('click', function () { go('intranet'); });
    $('#heroEnter').addEventListener('click', function () { go('intranet'); });
    $('#scrollDown').addEventListener('click', function () { go('colegio'); });
    /* en el sitio: la marca vuelve arriba y "Intranet" abre la laptop */
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('#colegio a');
        if (!a) return;
        var h = a.getAttribute('href') || '';
        var intra = a.classList.contains('sw-solo-web') || (a.parentNode && a.parentNode.classList && a.parentNode.classList.contains('sw-solo-web'));
        if (intra || h === '#inicio' || h === '{{ route('sitio.portada') }}') {
            e.preventDefault(); scrollTo({ top: 0, behavior: RM ? 'auto' : 'smooth' });
            if (intra) setTimeout(function () { go('intranet'); }, RM ? 0 : 450); else if (mode === 'case') go('inicio');
        }
    });
    function inForm(t) { return t && t.closest && (t.closest('.m-screen') || t.closest('input, textarea, iframe')); }
    /* La portada ya no cambia de pantalla con la rueda, el deslizado ni las flechas:
       solo con la laptop, el boton "Entrar a la intranet" y los botones de arriba. */
    addEventListener('keydown', function (e) {
        var t = e.target && e.target.tagName; if (t === 'INPUT' || t === 'TEXTAREA' || t === 'BUTTON' || t === 'A' || t === 'IFRAME') { if (e.key !== 'Escape') return; }
        if (e.key === 'Escape') { e.preventDefault(); if (body.classList.contains('is-app')) closeApp(); else go('inicio'); }
    });

    document.addEventListener('click', function (e) {
        var eye = e.target.closest && e.target.closest('[data-eye]');
        if (eye) { var i = eye.parentNode.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; return; }
        var g = e.target.closest && e.target.closest('[data-go]');
        if (g) { e.preventDefault(); go(g.dataset.go); }
    });

    /* mensajes de las paginas incrustadas en la laptop */
    addEventListener('message', function (e) {
        if (e.origin !== location.origin || !e.data || !e.data.ras) return;
        if (ORDER.indexOf(e.data.tab) > 0) go(e.data.tab); else if (e.data.tab === 'inicio') go('inicio');
    });

    /* gira la laptop arrastrando (cuando esta abierta) */
    var drag = $('#lapDrag'), dragging = null, dy = 0, dx = 0, back = null;
    $('#lapRoot').addEventListener('pointerdown', function (e) {
        if (mode !== 'case' || mobile || e.target.closest('.screen')) return;
        dragging = { x: e.clientX, y: e.clientY, dy: dy, dx: dx }; this.setPointerCapture(e.pointerId); cancelAnimationFrame(back);
    });
    $('#lapRoot').addEventListener('pointermove', function (e) {
        if (!dragging) return;
        dy = Math.max(-70, Math.min(70, dragging.dy + (e.clientX - dragging.x) * .25)); dx = Math.max(-18, Math.min(18, dragging.dx - (e.clientY - dragging.y) * .12));
        drag.style.setProperty('--dy', dy + 'deg'); drag.style.setProperty('--dx', dx + 'deg');
    });
    function release() {
        if (!dragging) return; dragging = null;
        (function spring() { dy *= .88; dx *= .88; drag.style.setProperty('--dy', dy + 'deg'); drag.style.setProperty('--dx', dx + 'deg'); if (Math.abs(dy) + Math.abs(dx) > .05) back = requestAnimationFrame(spring); else { drag.style.setProperty('--dy', '0deg'); drag.style.setProperty('--dx', '0deg'); } })();
    }
    $('#lapRoot').addEventListener('pointerup', release); $('#lapRoot').addEventListener('pointercancel', release);
})();
</script>
</body>
</html>
