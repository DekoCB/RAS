@php
    $nombre = $institucion->nombre ?: 'Real American School';
    $sigla = $institucion->sigla ?: 'R.A.S';
    $abrir = ($forzarCase ?? false) || $errors->any() || old('dni');
    $usuario = auth()->user();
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
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@100..900&family=Caveat+Brush&family=Anton&display=swap">
    <style>
        :root {
            --navy-950: #070b24; --navy-900: #0b1236; --navy-800: #111a52; --navy-700: #1d2a7a;
            --red: #e83222; --red-d: #b5271a; --maroon: #60282b; --ink: #0d0f1a;
            --glide: 1.6s;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; overflow: hidden; overscroll-behavior: none; }
        body {
            font-family: 'Inter Tight', system-ui, sans-serif; -webkit-font-smoothing: antialiased;
            background: var(--navy-900); color: #fff;
        }
        .stage {
            position: fixed; inset: 0; overflow: hidden; z-index: 0;
            background: linear-gradient(180deg, #080d2b 0%, #101a55 45%, #3a2250 78%, #60282b 100%);
        }
        .stage::before { /* rejilla sutil */
            content: ''; position: absolute; inset: 0; opacity: .5; pointer-events: none; z-index: -1;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 56px 56px;
        }
        .stage::after { /* fondo de la intranet: se aclara al entrar a la laptop */
            content: ''; position: absolute; inset: 0; opacity: 0; transition: opacity var(--glide) ease; pointer-events: none; z-index: -1;
            background: radial-gradient(120% 90% at 50% 40%, #1d2a7a 0%, #0b1236 70%);
        }
        .stage.m-case::after { opacity: 1; }

        /* ===== Escena 1440x810 ===== */
        .frame { position: absolute; left: 0; top: 0; width: 1440px; height: 810px; transform-origin: 0 0; }
        .frame.glide { transition: transform var(--glide) cubic-bezier(.65, 0, .35, 1); }
        .frame > * { position: absolute; }

        .wm { left: 0; top: 30px; width: 1440px; height: 330px; overflow: visible; z-index: 3; transition: transform .38s cubic-bezier(.5,0,.75,0), opacity .38s; }
        .wm text { font: 900 300px 'Inter Tight', sans-serif; letter-spacing: -6px; }
        .script {
            z-index: 6; left: 36px; top: 262px; font: 400 66px/1 'Caveat Brush', cursive; color: #fff; white-space: nowrap;
            transform: rotate(-8deg); transform-origin: 0 50%; text-shadow: 0 2px 14px rgba(0,0,0,.3);
            transition: opacity .38s;
        }
        .script em { font-style: normal; color: #ff7b6b; }
        .student { left: 0; top: 0; width: 1440px; height: 810px; z-index: 4; transition: opacity .6s ease, transform 1.2s cubic-bezier(.65,0,.35,1), filter .6s; }
        .student img { position: absolute; left: 347px; top: 30px; width: 780px; height: 780px; display: block; filter: drop-shadow(0 24px 40px rgba(0,0,0,.5)); }
        .stage.m-case .student { opacity: 0; transform: translateY(60px) scale(.97); filter: blur(6px); }

        /* Laptop */
        .laptop {
            left: 0; top: 0; width: 1440px; height: 810px; z-index: 5; pointer-events: none;
            transform-origin: 720px 422px; transform: translate(131px, 142px) rotate(-8deg) scale(.22); opacity: 0;
            transition: transform var(--glide) cubic-bezier(.65,0,.35,1), opacity .35s .6s;
            filter: drop-shadow(0 30px 40px rgba(0,0,0,.35));
        }
        .frame.m-case .laptop { transform: none; opacity: 1; pointer-events: auto; transition: transform var(--glide) cubic-bezier(.65,0,.35,1), opacity .25s 0s; }
        .laptop .lid { position: absolute; left: 255px; top: 79px; width: 930px; height: 654px; border-radius: 22px;
            background: linear-gradient(160deg, #e3e7ee, #b6bdc9 55%, #cdd2dc); }
        .laptop .bez { position: absolute; left: 266px; top: 91px; width: 908px; height: 630px; border-radius: 12px; background: #06070d; }
        .laptop .base { position: absolute; left: 205px; top: 733px; width: 1030px; height: 24px; border-radius: 6px 6px 22px 22px;
            background: linear-gradient(180deg, #e6e9f0, #a7aebb); }
        .laptop .base::after { content: ''; position: absolute; left: 50%; top: 0; width: 170px; height: 10px; margin-left: -85px; border-radius: 0 0 10px 10px; background: #9aa1ae; }
        .screen {
            position: absolute; left: 272.8px; top: 102.7px; width: 894.4px; height: 604.7px; border-radius: 4px; overflow: hidden;
            background: linear-gradient(135deg, #0b1236 0%, #14206b 60%, #3a2250 130%);
        }
                .screen::after { content: ''; position: absolute; inset: 0; pointer-events: none; background: linear-gradient(115deg, rgba(255,255,255,.07) 0%, rgba(255,255,255,0) 38%); }
        .screen .flash { position: absolute; inset: 0; background: #fff; opacity: 0; z-index: 4; pointer-events: none; }
        .screen-hit { z-index: 9; left: 272.8px; top: 102.7px; width: 894.4px; height: 604.7px; cursor: pointer; display: none; }
        .frame:not(.m-case) .hit-hero { display: block; }
        .hit-hero { left: 742px; top: 468px; width: 220px; height: 200px; z-index: 9; cursor: pointer; display: none; transform: rotate(-8deg); }

        /* Login dentro de la pantalla */
        .lg { position: absolute; inset: 0; display: flex; z-index: 2; color: #fff; }
        .lg-brand { flex: 0 0 340px; padding: 44px 36px; display: flex; flex-direction: column; justify-content: center; gap: 24px;
            background: linear-gradient(160deg, rgba(255,255,255,.06), rgba(255,255,255,0)); border-right: 1px solid rgba(255,255,255,.1); }
        .lg-logo { background: #fff; border-radius: 22px; padding: 22px 26px 18px; box-shadow: 0 16px 36px rgba(0,0,0,.35); text-align: center; }
        .lg-logo img { width: 124px; display: block; margin: 0 auto; }
        .lg-brand p { margin: 0; font-size: 17px; line-height: 1.45; color: #cfd5f5; }
        .lg-brand p b { color: #fff; }
        .lg-form { flex: 1; padding: 52px 56px 40px; display: flex; flex-direction: column; justify-content: center; }
        .lg-form h3 { margin: 0; font: 800 34px/1.1 'Inter Tight'; letter-spacing: -.02em; }
        .lg-form .sub { margin: 8px 0 24px; color: #aab3e6; font-size: 16px; }
        .lg-form label { display: block; font-weight: 700; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; color: #aab3e6; margin: 0 0 7px; }
        .lg-form input[type=text], .lg-form input[type=password] {
            width: 100%; height: 52px; border-radius: 14px; border: 1.5px solid rgba(255,255,255,.2); background: rgba(255,255,255,.08);
            color: #fff; font: 500 18px 'Inter Tight', sans-serif; padding: 0 18px; outline: none; margin-bottom: 18px;
        }
        .lg-form input::placeholder { color: rgba(255,255,255,.4); }
        .lg-form input:focus { border-color: #ff7b6b; background: rgba(255,255,255,.12); }
        .lg-btn { height: 54px; border: 0; border-radius: 14px; background: linear-gradient(135deg, #ff5a46, #c42415); color: #fff;
            font: 800 18px 'Inter Tight'; letter-spacing: .01em; cursor: pointer; box-shadow: 0 12px 26px rgba(232,50,34,.4); text-decoration: none;
            display: flex; align-items: center; justify-content: center; margin-top: 6px; width: 100%; }
        .lg-btn:hover { filter: brightness(1.08); }
        .lg-err { background: rgba(232,50,34,.18); border: 1px solid rgba(255,123,107,.6); color: #ffd1cb; border-radius: 12px; padding: 10px 14px; font-size: 15px; margin-bottom: 16px; }
        .lg-foot { margin-top: 16px; font-size: 14px; color: #8e98d6; display: flex; justify-content: space-between; }

        /* Credencial (lanyard) */
        .badge { left: 1006px; top: -150px; width: 330px; height: 560px; z-index: 5; transform-origin: 165px 0; pointer-events: none; transition: transform .38s cubic-bezier(.5,0,.75,0), opacity .38s; }
        .badge-in { position: absolute; inset: 0; transform-origin: 165px 0; }
        .strap { position: absolute; left: 148px; top: 0; width: 34px; height: 250px; background: linear-gradient(90deg, #f1f3fa, #ffffff 50%, #dfe3f0); box-shadow: 0 0 0 1px rgba(0,0,0,.08); }
        .strap::after { content: 'R.A.S · R.A.S · R.A.S · R.A.S'; position: absolute; inset: 0; writing-mode: vertical-rl; font: 800 11px 'Inter Tight'; letter-spacing: .2em; color: #0f1742; display: grid; place-items: center; opacity: .55; }
        .clip { position: absolute; left: 140px; top: 246px; width: 50px; height: 40px; border-radius: 6px 6px 14px 14px; background: linear-gradient(180deg, #f3f4f8, #8f96a6); box-shadow: 0 4px 8px rgba(0,0,0,.3); }
        .sleeve { position: absolute; left: 41px; top: 282px; width: 248px; height: 268px; border-radius: 18px; background: rgba(255,255,255,.12); border: 2px solid rgba(255,255,255,.55); box-shadow: 0 18px 30px rgba(0,0,0,.35); }
        .card { position: absolute; left: 12px; top: 12px; right: 12px; bottom: 12px; border-radius: 10px; background: #fff; color: #141615; padding: 12px 14px 0; overflow: hidden; }
        .card .top { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px; height: 90px; }
        .card .top .blogo { width: 50px; height: auto; }
        .card .top .ph { width: 74px; height: 86px; object-fit: cover; object-position: 50% 12%; border-radius: 8px; background: #dfe4e1; box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); }
        .card h4 { margin: 0; text-align: center; font: 800 14px/1 'Inter Tight'; letter-spacing: .04em; color: #0f1742; }
        .card .band { height: 3px; margin: 7px 0; background: linear-gradient(90deg, #0f1742, #e83222); border-radius: 2px; }
        .card .row { display: flex; justify-content: space-between; align-items: flex-end; font: 700 9px 'Inter Tight'; padding: 5px 0 2px; border-bottom: 1.5px dotted #333; }
        .card .row b { font-weight: 600; }

        /* ===== UI fija ===== */
        .ui { position: fixed; inset: 0; z-index: 20; pointer-events: none; --n: min(calc(100vw / 1440), calc(100vh / 900)); }
        .ui > * { position: absolute; pointer-events: auto; }
        .tag {
            font: 650 calc(16.5 * var(--n)) 'Inter Tight', sans-serif; letter-spacing: -.02em; color: var(--ink); text-decoration: none; cursor: pointer;
            background: #fff; border: 0; height: calc(37 * var(--n)); padding: 0 calc(18 * var(--n)); white-space: nowrap; display: inline-flex; align-items: center;
            box-shadow: 0 calc(3 * var(--n)) 0 rgba(0,0,0,.18), 0 calc(6 * var(--n)) calc(14 * var(--n)) rgba(0,0,0,.18);
            transition: transform .25s cubic-bezier(.2,.8,.2,1), box-shadow .25s cubic-bezier(.2,.8,.2,1);
        }
        .tag:hover { transform: translateY(calc(-2 * var(--n))) rotate(-1.5deg); box-shadow: 0 calc(5 * var(--n)) 0 rgba(0,0,0,.22), 0 calc(10 * var(--n)) calc(18 * var(--n)) rgba(0,0,0,.2); }
        .tag:active { transform: translateY(calc(1 * var(--n))); box-shadow: 0 calc(1 * var(--n)) 0 rgba(0,0,0,.2); }
        .tag.hot { background: var(--red); color: #fff; }
        .t1 { left: calc(30 * var(--n)); top: calc(7 * var(--n)); }
        .t2 { left: calc(233 * var(--n)); top: calc(7 * var(--n)); }
        .t3 { right: calc(244 * var(--n)); top: calc(7 * var(--n)); }
        .t4 { right: calc(32 * var(--n)); top: calc(7 * var(--n)); }
        .center-logo {
            left: 50%; top: calc(8 * var(--n)); transform: translateX(-50%); background: none; border: 0; cursor: pointer; padding: 0; opacity: 0; pointer-events: none; transition: opacity .4s;
        }
        .center-logo img { height: calc(62 * var(--n)); display: block; background: #fff; border-radius: calc(10 * var(--n)); padding: calc(4 * var(--n)) calc(10 * var(--n)); }
        body.is-case .center-logo { opacity: 1; pointer-events: auto; }
        .hint {
            left: 50%; bottom: calc(22 * var(--n)); transform: translateX(-50%); font: 600 calc(12 * var(--n)) 'Inter Tight'; letter-spacing: .18em; text-transform: uppercase; opacity: .85;
            display: flex; align-items: center; gap: 12px; pointer-events: none; transition: opacity .3s; background: rgba(7,11,36,.6); padding: 8px 18px; border-radius: 999px; backdrop-filter: blur(4px);
        }
        .hint i { position: relative; display: block; width: 1.5px; height: 22px; background: rgba(255,255,255,.35); overflow: hidden; }
        .hint i::after { content: ''; position: absolute; left: 0; top: -40%; width: 100%; height: 40%; background: #fff; animation: drip 1.6s cubic-bezier(.6,0,.4,1) infinite; }
        @keyframes drip { to { top: 100%; } }
        body.is-case .hint, body.busy .hint { visibility: hidden; }

        /* ticket y descripción (modo intranet) */
        .ticket {
            right: calc(32 * var(--n)); top: calc(98 * var(--n)); width: calc(348 * var(--n)); height: calc(182 * var(--n)); background: #fff; color: var(--ink); border-radius: calc(3 * var(--n));
            box-shadow: 0 calc(18 * var(--n)) calc(40 * var(--n)) rgba(0,0,0,.35); padding: calc(26 * var(--n)) calc(34 * var(--n)) 0 calc(44 * var(--n)); transform-origin: 50% 0;
            opacity: 0; transform: translateY(-60px) rotate(-6deg); transition: opacity .5s, transform .8s cubic-bezier(.3,1.4,.5,1); pointer-events: none;
        }
        body.is-case .ticket { opacity: 1; transform: none; transition-delay: .15s; }
        .ticket .hole { position: absolute; width: calc(21 * var(--n)); height: calc(21 * var(--n)); border-radius: 50%; background: var(--navy-800); box-shadow: inset 0 calc(2 * var(--n)) calc(3 * var(--n)) rgba(0,0,0,.35); }
        .ticket h2 { margin: 0; font: 400 calc(46 * var(--n))/1 'Anton', sans-serif; letter-spacing: -.01em; white-space: nowrap; }
        .ticket .rows { margin-top: calc(8 * var(--n)); text-align: right; }
        .ticket .rows div { font: 700 calc(12 * var(--n)) 'Inter Tight'; letter-spacing: .02em; padding: calc(4 * var(--n)) 0 calc(3 * var(--n)); border-bottom: 1.5px dotted #2a2a2a; }
        .desc { left: calc(28 * var(--n)); top: calc(326 * var(--n)); width: calc(190 * var(--n)); opacity: 0; transform: translateY(14px); transition: opacity .6s, transform .6s; pointer-events: none; }
        body.is-case .desc { opacity: 1; transform: none; transition-delay: .3s; }
        .desc .k { font: 700 calc(17 * var(--n)) 'Inter Tight'; letter-spacing: -.02em; }
        .desc p { margin: calc(14 * var(--n)) 0 0; font: 500 calc(15 * var(--n))/1.36 'Inter Tight'; color: rgba(255,255,255,.92); }
        .nav-case { display: flex; flex-direction: column; align-items: center; gap: calc(9 * var(--n)); bottom: calc(150 * var(--n)); background: none; border: 0; color: #fff; cursor: pointer; text-decoration: none; font: 600 calc(15 * var(--n))/1.05 'Inter Tight'; text-align: center; opacity: 0; pointer-events: none; transition: opacity .4s .5s; }
        body.is-case .nav-case { opacity: 1; pointer-events: auto; }
        .nav-case .c { width: calc(50 * var(--n)); height: calc(50 * var(--n)); border-radius: 50%; border: 1.6px solid rgba(255,255,255,.9); display: grid; place-items: center; transition: transform .25s; }
        .nav-case:hover .c { transform: scale(1.08); }
        .nav-case svg { width: calc(24 * var(--n)); height: calc(24 * var(--n)); }
        .nav-case.prev { left: calc(95 * var(--n)); }
        .nav-case.next { right: calc(95 * var(--n)); }
        .nav-case.next .c { background: #fff; color: var(--navy-800); }
        .nav-case.next:hover .c { background: #ffd9d4; }

        /* ===== Entrada (una vez) ===== */
        .js:not(.in) .pre { opacity: 0; }
        .in .tag { animation: tagIn .7s cubic-bezier(.3,1.5,.5,1) backwards; }
        .in .t1 { animation-delay: .12s; } .in .t2 { animation-delay: .2s; } .in .t3 { animation-delay: .28s; } .in .t4 { animation-delay: .36s; }
        @keyframes tagIn { from { opacity: 0; transform: translateY(-40px) rotate(-4deg); } }
        .in .wm { animation: wmIn 1.1s .26s cubic-bezier(.2,.8,.2,1) backwards; }
        @keyframes wmIn { from { opacity: 0; transform: translateY(60px); clip-path: inset(100% 0 0 0); } to { clip-path: inset(0); } }
        .in .script { animation: scriptIn .9s 1.05s cubic-bezier(.5,0,.3,1) backwards; }
        @keyframes scriptIn { from { opacity: 0; clip-path: inset(0 100% 0 0); } to { clip-path: inset(0); } }
        .in .student { animation: studentIn 1.2s .1s cubic-bezier(.2,.8,.2,1) backwards; }
        @keyframes studentIn { from { opacity: 0; transform: translateY(90px); } }
        .in .badge-in { animation: badgeDrop 1.5s .7s backwards, sway 3.2s 2.3s ease-in-out infinite alternate; }
        @keyframes badgeDrop { 0% { opacity: 0; transform: translateY(-120%) rotate(8deg); } 60% { opacity: 1; transform: translateY(0) rotate(-3deg); } 80% { transform: rotate(1.6deg); } 100% { transform: rotate(0); } }
        @keyframes sway { from { transform: rotate(-1.1deg); } to { transform: rotate(1.1deg); } }
        .in .hint { animation: hintIn .6s 1.8s backwards; }
        @keyframes hintIn { from { opacity: 0; } }
        .in .laptop { /* aparece con el estudiante */ }
        .leaving .wm { transform: translateY(-40px); opacity: 0; }
        .leaving .script { opacity: 0; }
        .leaving .badge { transform: translateY(-110%) rotate(-6deg); opacity: 0; }
        .no-anim *, .no-anim *::before, .no-anim *::after { transition: none !important; animation: none !important; }

        /* ===== Móvil ===== */
        .m-only { display: none; }
        .m-login { display: none; }
        @media (max-width: 820px) {
            :root { --n: calc(100vw / 430); }
            .ui { --n: calc(100vw / 430); }
            .wm, .script, .badge { display: none; }
            .m-only { display: block; }
            .tag { font-size: 13px; height: 30px; padding: 0 12px; }
            .t1 { left: 12px; top: 12px; } .t2 { left: auto; right: 12px; top: 12px; }
            .t3 { right: auto; left: 12px; top: calc(12px + 44 * var(--n)); }
            .t4 { right: 12px; top: calc(12px + 44 * var(--n)); }
            .center-logo, .ticket, .desc, .nav-case { display: none; }
            .m-wm { left: 3vw; width: 94vw; top: calc(12px + 96 * var(--n)); height: auto; pointer-events: none; z-index: 1; }
            .m-wm text { font: 900 220px 'Inter Tight'; letter-spacing: -4px; }
            .m-script { position: fixed; z-index: 1; right: 6vw; top: calc(12px + 96 * var(--n) + 14vw); font: 400 13vw/1 'Caveat Brush'; color: #fff; transform: rotate(-7deg); text-shadow: 0 2px 10px rgba(0,0,0,.3); pointer-events: none; }
            .hint { bottom: 18px; font-size: 11px; }
            .m-login { position: fixed; inset: 0; z-index: 25; display: none; align-items: center; justify-content: center; padding: 16px; background: rgba(7,11,36,.55); backdrop-filter: blur(6px); overflow-y: auto; }
            body.is-case .m-login { display: flex; }
            .m-login .lg { position: relative; inset: auto; display: block; width: min(100%, 420px); background: linear-gradient(160deg, #111a52, #0b1236); border: 1px solid rgba(255,255,255,.14); border-radius: 22px; box-shadow: 0 30px 60px rgba(0,0,0,.5); overflow: hidden; }
            .m-login .lg-brand { flex: none; padding: 20px 22px 8px; border: 0; background: none; flex-direction: row; align-items: center; gap: 14px; }
            .m-login .lg-logo { padding: 8px 12px; border-radius: 14px; flex: 0 0 auto; } .m-login .lg-logo img { width: 64px; }
            .m-login .lg-brand p { font-size: 13px; }
            .m-login .lg-form { padding: 14px 22px 22px; }
            .m-login .lg-form h3 { font-size: 24px; } .m-login .lg-form .sub { font-size: 14px; margin-bottom: 16px; }
            .m-login .lg-form input[type=text], .m-login .lg-form input[type=password] { height: 48px; font-size: 16px; }
            .m-login .back { display: block; text-align: center; margin-top: 12px; color: #aab3e6; font: 600 14px 'Inter Tight'; background: none; border: 0; width: 100%; }
        }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; } }
        noscript .lg-btn { display: none; }
    </style>
</head>
<body class="{{ $abrir ? 'is-case' : '' }}">
<main class="stage {{ $abrir ? 'm-case' : '' }}" id="stage">
    <div class="frame {{ $abrir ? 'm-case' : '' }}" id="frame">
        {{-- Palabra gigante detrás del estudiante --}}
        <svg class="wm pre" viewBox="0 0 1440 330" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="wmg" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fff"/><stop offset=".5" stop-color="#f1f5f3" stop-opacity=".92"/><stop offset="1" stop-color="#d7e0ff" stop-opacity=".22"/>
                </linearGradient>
            </defs>
            <text x="14" y="285" textLength="1412" lengthAdjust="spacingAndGlyphs" fill="url(#wmg)">R.A.S</text>
        </svg>

        <div class="student pre"><img src="{{ url('images/estudiante.webp') }}" alt="Estudiante del colegio {{ $sigla }}" width="780" height="780" decoding="async"></div>

        <div class="script pre">Real <em>American</em> School</div>

        {{-- Credencial colgante --}}
        <div class="badge pre" aria-hidden="true">
            <div class="badge-in">
                <div class="strap"></div><div class="clip"></div>
                <div class="sleeve">
                    <div class="card">
                        <div class="top"><img class="blogo" src="{{ url('images/logo-ras-completo.png') }}" alt=""><img class="ph" src="{{ url('images/estudiante-rostro.webp') }}" alt=""></div>
                        <h4>CARNET ESTUDIANTIL</h4>
                        <div class="band"></div>
                        <div class="row"><span>NOMBRE</span><b>ESTUDIANTE R.A.S</b></div>
                        <div class="row"><span>NIVEL</span><b>INICIAL · PRIMARIA · SEC.</b></div>
                        <div class="row"><span>AÑO</span><b>{{ now()->year }}</b></div>
                        <div class="row"><span>ACCESO</span><b>INTRANET</b></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Laptop --}}
        <div class="laptop pre" id="laptop">
            <div class="lid"></div><div class="bez"></div><div class="base"></div>
            <div class="screen" id="screen">
                <div class="lg" id="lgDesk">
                    <aside class="lg-brand">
                        <div class="lg-logo"><img src="{{ url('images/logo-ras-completo.png') }}" alt="{{ $nombre }}"></div>
                        <p><b>Intranet {{ $sigla }}.</b> Notas, asistencias, pagos y comunicados en un solo lugar para estudiantes, docentes y familias.</p>
                    </aside>
                    <div class="lg-form" id="lgForm">
                        @if ($usuario)
                            <h3>Hola, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}</h3>
                            <p class="sub">Ya iniciaste sesión en la intranet.</p>
                            <a class="lg-btn" href="{{ route('dashboard') }}">Ir a mi panel</a>
                            <form method="POST" action="{{ route('logout') }}" style="margin:0">@csrf
                                <button class="lg-foot" style="background:none;border:0;color:#8e98d6;cursor:pointer;margin-top:14px;padding:0">Cerrar sesión</button>
                            </form>
                        @else
                            <h3>Ingresar a la intranet</h3>
                            <p class="sub">Usa tu DNI o usuario para continuar.</p>
                            @if ($errors->any())<div class="lg-err">{{ $errors->first() }}</div>@endif
                            <form method="POST" action="{{ route('login') }}" autocomplete="on">
                                @csrf
                                <label for="dni">DNI o usuario</label>
                                <input id="dni" type="text" name="dni" value="{{ old('dni') }}" required autocomplete="username" placeholder="Ingresa tu DNI o usuario">
                                <label for="password">Contraseña</label>
                                <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                                <button type="submit" class="lg-btn">Ingresar</button>
                            </form>
                            <div class="lg-foot"><span>¿Olvidaste tu contraseña? Pídela en Secretaría.</span></div>
                        @endif
                    </div>
                </div>
                <div class="flash" id="flash"></div>
            </div>
        </div>
        <div class="hit-hero" id="hitHero" title="Entrar a la intranet"></div>
    </div>
</main>

{{-- Elementos de móvil --}}
<svg class="m-only m-wm ui-m" style="position:fixed" viewBox="0 0 1440 240" preserveAspectRatio="none" aria-hidden="true">
    <defs><linearGradient id="wmg2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset=".55" stop-color="#f1f5f3" stop-opacity=".9"/><stop offset="1" stop-color="#d7e0ff" stop-opacity=".25"/></linearGradient></defs>
    <text x="10" y="210" textLength="1420" lengthAdjust="spacingAndGlyphs" fill="url(#wmg2)">R.A.S</text>
</svg>
<div class="m-only m-script" aria-hidden="true">Real American School</div>
<div class="m-login" id="mLogin"><button class="back" id="mBack" type="button" style="position:absolute;top:14px;right:16px;width:auto;margin:0;color:#fff">✕ cerrar</button></div>

<div class="ui" id="ui">
    <button class="tag t1 pre" id="tInicio" type="button">inicio</button>
    <button class="tag t2 pre" id="tIntranet" type="button">intranet</button>
    <a class="tag t3 pre" href="{{ route('sitio.inicio') }}">el colegio</a>
    <a class="tag t4 pre hot" href="{{ route('preinscripcion.formulario') }}">admisión</a>

    <button class="center-logo" id="cLogo" type="button" aria-label="Volver al inicio"><img src="{{ url('images/logo-ras-horizontal.png') }}" alt="{{ $nombre }}"></button>

    <div class="hint pre"><i></i>desliza para entrar a la intranet</div>

    <div class="ticket" aria-hidden="true">
        <span class="hole" style="left:calc(12*var(--n));top:calc(12*var(--n))"></span><span class="hole" style="right:calc(12*var(--n));top:calc(12*var(--n))"></span>
        <span class="hole" style="left:calc(12*var(--n));bottom:calc(12*var(--n))"></span><span class="hole" style="right:calc(12*var(--n));bottom:calc(12*var(--n))"></span>
        <h2>INTRANET R.A.S</h2>
        <div class="rows"><div>REAL AMERICAN SCHOOL</div><div>ESTUDIANTES / DOCENTES / FAMILIAS</div><div>{{ now()->year }}</div></div>
    </div>
    <div class="desc">
        <div class="k">// intranet r.a.s</div>
        <p>— un solo acceso para consultar notas, asistencias, pagos y comunicados del colegio.</p>
    </div>
    <button class="nav-case prev" id="bVolver" type="button"><span class="c"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></span>volver al <br>inicio</button>
    <a class="nav-case next" href="{{ route('preinscripcion.formulario') }}"><span class="c"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>pre-inscripción <br>en línea</a>
</div>

<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
    var frame = $('#frame'), stage = $('#stage'), root = document.documentElement, body = document.body;
    var mode = {!! $abrir ? "'case'" : "'hero'" !!}, busy = false;
    var RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var W, H, mobile;

    function pose(m) {
        W = innerWidth; H = innerHeight; mobile = W <= 820;
        var cover = Math.max(W / 1440, H / 810), u = Math.min(W / 1440, H / 900), s, x, y;
        if (mobile) {
            if (m === 'hero') { s = Math.min(W / 650, .66 * H / 810); x = W / 2 - 720 * s; y = H - 810 * s; }
            else { s = (W - 24) / 1030; x = W / 2 - 720 * s; y = H * .5 - 422 * s; }
        } else if (m === 'hero') {
            s = cover; x = (W - 1440 * s) / 2; y = 0;
        } else {
            var top = 66 * u, fit = (H - top - 28 * u) / (762 - 79);
            if (fit >= cover) { s = cover; y = Math.min(0, Math.max(H - 810 * s, top - 79 * s)); }
            else { s = fit; y = top - 79 * fit; }
            x = (W - 1440 * s) / 2;
        }
        return { x: x, y: y, s: s };
    }
    function place(m) {
        var p = pose(m);
        frame.style.transform = 'translate(' + p.x + 'px,' + p.y + 'px) scale(' + p.s + ')';
        frame.classList.toggle('m-case', m === 'case');
        stage.classList.toggle('m-case', m === 'case');
        // en escritorio el formulario vive en la laptop; en móvil, en un panel propio
        var lg = $('#lgDesk'), ml = $('#mLogin');
        if (mobile && lg.parentNode !== ml) ml.appendChild(lg);
        if (!mobile && lg.parentNode === ml) $('#screen').insertBefore(lg, $('#flash'));
    }
    function delay(ms) { return new Promise(function (r) { setTimeout(r, RM ? 0 : ms); }); }

    function toCase() {
        if (busy || mode === 'case') return; busy = true; body.classList.add('busy');
        frame.classList.add('leaving');
        delay(340).then(function () {
            frame.classList.add('glide'); root.style.setProperty('--glide', RM ? '0s' : '1.6s');
            place('case'); mode = 'case';
            return delay(1500);
        }).then(function () {
            body.classList.add('is-case'); body.classList.remove('busy');
            var f = $('#flash');
            if (!RM && f.animate) f.animate([{ opacity: 0 }, { opacity: .5 }, { opacity: 0 }], { duration: 600, easing: 'ease-out' });
            return delay(500);
        }).then(function () {
            busy = false; frame.classList.remove('glide');
            var i = $('#dni'); if (i && !mobile) i.focus({ preventScroll: true });
        });
    }
    function toHero() {
        if (busy || mode === 'hero') return; busy = true;
        body.classList.remove('is-case');
        frame.classList.add('glide'); root.style.setProperty('--glide', RM ? '0s' : '.9s');
        place('hero'); mode = 'hero';
        delay(250).then(function () { frame.classList.remove('leaving'); return delay(750); })
            .then(function () { busy = false; frame.classList.remove('glide'); });
    }

    // Entrada inicial
    function start() {
        if (root.classList.contains('in')) return;
        root.classList.add('in');
    }
    place(mode);
    if (mode === 'case') {
        body.classList.add('no-anim', 'is-case'); root.classList.add('in');
        frame.classList.add('leaving');
        requestAnimationFrame(function () { requestAnimationFrame(function () { body.classList.remove('no-anim'); }); });
    } else {
        var fontsOk = (document.fonts && document.fonts.ready) ? document.fonts.ready : Promise.resolve();
        Promise.race([fontsOk, new Promise(function (r) { setTimeout(r, 2500); })]).then(function () { requestAnimationFrame(start); });
        setTimeout(start, 4000);
    }
    addEventListener('resize', function () { var g = frame.classList.contains('glide'); frame.classList.remove('glide'); place(mode); if (g) frame.classList.add('glide'); });

    // Controles
    $('#tIntranet').addEventListener('click', toCase);
    $('#tInicio').addEventListener('click', toHero);
    $('#cLogo').addEventListener('click', toHero);
    $('#bVolver').addEventListener('click', toHero);
    $('#mBack').addEventListener('click', toHero);
    $('#hitHero').addEventListener('click', toCase);

    var lock = 0;
    function inForm(t) { return t && t.closest && (t.closest('.m-login') || t.closest('input, textarea')); }
    addEventListener('wheel', function (e) {
        if (inForm(e.target)) return;
        e.preventDefault();
        var now = Date.now(); if (now < lock || Math.abs(e.deltaY) < 18) return;
        lock = now + 900;
        if (e.deltaY > 0) toCase(); else toHero();
    }, { passive: false });
    var ty = null;
    addEventListener('touchstart', function (e) { ty = inForm(e.target) ? null : e.touches[0].clientY; }, { passive: true });
    addEventListener('touchend', function (e) {
        if (ty === null) return; var d = ty - e.changedTouches[0].clientY; ty = null;
        if (d > 40) toCase(); else if (d < -40) toHero();
    }, { passive: true });
    addEventListener('keydown', function (e) {
        var t = e.target && e.target.tagName; if (t === 'INPUT' || t === 'TEXTAREA' || t === 'BUTTON' || t === 'A') { if (e.key !== 'Escape') return; }
        if (e.key === 'ArrowDown' || e.key === 'PageDown' || e.key === ' ') { e.preventDefault(); toCase(); }
        else if (e.key === 'ArrowUp' || e.key === 'PageUp' || e.key === 'Escape') { e.preventDefault(); toHero(); }
    });
})();
</script>
</body>
</html>
