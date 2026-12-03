@php
$dashboardUrl = match(true) {
    auth()->user()?->hasRole('SuperAdmin') => route('admin-sistema.dashboard'),
    auth()->user()?->hasRole('Director')   => route('director.dashboard'),
    auth()->user()?->hasRole('Secretaria') => route('secretaria.dashboard'),
    auth()->user()?->hasRole('Docente')    => route('docente.dashboard'),
    auth()->user()?->hasRole('Auxiliar')   => route('auxiliar.dashboard'),
    auth()->user()?->hasRole('Estudiante') => route('estudiante.dashboard'),
    default => url('/'),
};
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ url('images/favicon-ras.png') }}">
    <link rel="apple-touch-icon" href="{{ url('images/logo-ras.png') }}">

    <title>@yield('title', 'Sistema de Raul')</title>

    <script>
        /* Aplica el tema guardado antes de pintar, para que no parpadee */
        try { var t = localStorage.getItem('ras-tema'); if (t === 'dark' || t === 'light') document.documentElement.setAttribute('data-bs-theme', t); } catch (e) {}
    </script>
    <link rel="stylesheet" href="{{ url('assets/css/plugins/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ url('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ url('assets/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ url('css/mantis-custom.css') }}">
    <link rel="stylesheet" href="{{ url('css/marca.css') }}">

    @stack('styles')
    <link rel="stylesheet" href="{{ url('css/tema-oscuro.css') }}?v={{ filemtime(public_path('css/tema-oscuro.css')) }}">
    <link rel="stylesheet" href="{{ url('css/tema-oscuro-base.css') }}?v={{ filemtime(public_path('css/tema-oscuro-base.css')) }}">
</head>

<body class="@yield('body-class')" data-pc-layout="vertical" data-pc-theme="light" data-pc-theme_contrast="false"
    data-pc-sidebar-caption="true">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    <nav class="pc-sidebar">
        @hasSection('sidebar')
            @yield('sidebar')
        @else
            <div class="navbar-wrapper">
                <div class="m-header">
                    <a href="{{ route('dashboard') }}" class="b-brand">
                        <x-brand-logo class="b-logo" />
            <span class="b-title">R.A.S<small>Sistema de gestión</small></span>
                    </a>
                </div>
                <div class="navbar-content">
                    <ul class="pc-navbar">
                        <li class="pc-item pc-caption">
                            <label>Menu</label>
                        </li>
                        <li class="pc-item">
                            <a href="{{ $dashboardUrl }}" class="pc-link">
                                <span class="pc-micon"><i data-feather="home"></i></span>
                                <span class="pc-mtext">Dashboard</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        @endif
    </nav>

    @php
        $roleLabelRaw = 'Invitado';
        if (auth()->check()) {
            $roles = auth()->user()->getRoleNames();
            $roleLabelRaw = $roles->first() ?? 'Usuario';

            $priorityRoles = ['SuperAdmin', 'Super Admin', 'Administrador', 'Admin', 'Director', 'Secretaria', 'Docente'];
            foreach ($priorityRoles as $priorityRole) {
                if ($roles->contains($priorityRole)) {
                    $roleLabelRaw = $priorityRole;
                    break;
                }
            }
        }
        $roleLabel = \Illuminate\Support\Str::headline($roleLabelRaw);
        $avatarPath = auth()->user()?->avatar_path;
        $avatarUrl = $avatarPath
            ? url('storage/' . ltrim($avatarPath, '/'))
            : url('assets/images/user/avatar-default.svg');
        $profileRoute = route('profile.edit');
        if (auth()->check()) {
            if (auth()->user()->hasRole('SuperAdmin') && \Illuminate\Support\Facades\Route::has('admin-sistema.perfil')) {
                $profileRoute = route('admin-sistema.perfil');
            } elseif (auth()->user()->hasRole('Secretaria') && \Illuminate\Support\Facades\Route::has('secretaria.perfil')) {
                $profileRoute = route('secretaria.perfil');
            } elseif (auth()->user()->hasRole('Docente') && \Illuminate\Support\Facades\Route::has('docente.perfil')) {
                $profileRoute = route('docente.perfil');
            }
        }
    @endphp

    <header class="pc-header">
        <div class="header-wrapper">
            {{-- [Mobile Media Block] start --}}
            <div class="me-auto pc-mob-drp">
                <ul class="list-unstyled">
                    {{-- ======= Menu collapse Icon for DESKTOP ===== --}}
                    <a href="#" class="pc-head-link ms-0" id="sidebar-hide">
                        <i data-feather="menu"></i>
                    </a>
                    </li>
                    {{-- ======= Menu collapse Icon for MOBILE ===== --}}
                    <li class="pc-h-item pc-sidebar-popup">
                        <a href="#" class="pc-head-link ms-0" id="mobile-collapse">
                            <i data-feather="menu"></i>
                        </a>
                    </li>
                    <li class="pc-h-item d-none d-md-inline-flex">
                        <div class="header-search">
                            <i data-feather="search" class="icon-search"></i>
                            <input type="search" class="form-control" placeholder="Buscar...">
                        </div>
                    </li>
                </ul>
            </div>
            {{-- [Mobile Media Block end] --}}
            <div class="ms-auto">
                <ul class="list-unstyled mb-0">
                    <li class="pc-h-item">
                        <button type="button" class="ras-tema-btn pc-head-link" id="ras-tema-toggle" aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro">
                            <svg class="i-luna" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                            <svg class="i-sol" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                        </button>
                    </li>
                    
                    <li class="dropdown pc-h-item header-user-profile">
                        <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#"
                            role="button" aria-haspopup="false" data-bs-auto-close="outside" aria-expanded="false">
                            <img src="{{ $avatarUrl }}" alt="user-image" class="user-avtar">
                            <span>
                                <span class="d-flex align-items-center gap-1">
                                    <span class="h6 mb-0">{{ auth()->user()->name ?? 'Usuario' }}</span>
                                </span>
                                <span class="text-muted d-block text-xs">{{ $roleLabel }}</span>
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                            <div class="dropdown-header">
                                <div class="d-flex mb-1">
                                    <div class="flex-shrink-0">
                                        <img src="{{ $avatarUrl }}" alt="user-image"
                                            class="user-avtar wid-35">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1">{{ auth()->user()->name ?? 'Usuario' }}</h6>
                                        <span>{{ $roleLabel }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a href="{{ $profileRoute }}" class="dropdown-item">
                                <i class="ti ti-user"></i>
                                <span>Mi Perfil</span>
                            </a>
                            <div class="dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="ti ti-power"></i>
                                    <span>Cerrar Sesión</span>
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="pc-container">
        <div class="pc-content">
            <div class="page-header">
                <div class="page-block">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="page-header-title">
                                <h5 class="mb-0">@yield('page-title', 'Dashboard')</h5>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <ul class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Inicio</a></li>
                                <li class="breadcrumb-item">@yield('page-title', 'Dashboard')</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            @yield('content')
        </div>
    </div>

    <footer class="pc-footer">
        <div class="footer-wrapper">
            <span>© {{ date('Y') }} Plataforma Educativa – R.A.S</span>
        </div>
    </footer>

    <script src="{{ url('assets/js/plugins/popper.min.js') }}"></script>
    <script src="{{ url('assets/js/plugins/bootstrap.min.js') }}"></script>
    <script src="{{ url('assets/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ url('assets/js/plugins/feather.min.js') }}"></script>
    <script src="{{ url('assets/js/pcoded.js') }}"></script>

    @vite(['resources/js/app.js'])

    @stack('scripts')

    @include('partials.alertas-estudiante')

    <script>
        (function () {
            var sidebar = document.querySelector('.navbar-content');
            if (!sidebar) return;

            // Restaurar posición al cargar
            var saved = sessionStorage.getItem('sidebarScroll');
            if (saved) sidebar.scrollTop = parseInt(saved, 10);

            // Guardar posición antes de navegar
            document.querySelectorAll('.pc-sidebar a[href]').forEach(function (link) {
                link.addEventListener('click', function () {
                    sessionStorage.setItem('sidebarScroll', sidebar.scrollTop);
                });
            });
        })();
    </script>

    {{-- ── Session expiry: redirige al login si la sesión expira ── --}}
    <script>
    (function () {
        // Tiempo de sesión en ms (SESSION_LIFETIME en minutos × 60 × 1000)
        // Se redirige 1 minuto antes para evitar el 500
        var sessionMinutes = {{ (int) config('session.lifetime', 120) }};
        var redirectMs = (sessionMinutes - 1) * 60 * 1000;
        var loginUrl   = "{{ route('login') }}";
        var warningMs  = redirectMs - 60000; // aviso 1 min antes de redirigir

        var warnTimer, redirectTimer;

        function resetTimers() {
            clearTimeout(warnTimer);
            clearTimeout(redirectTimer);

            warnTimer = setTimeout(function () {
                // Toast de aviso (si Bootstrap está disponible)
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'warning',
                        title: 'Tu sesión expirará en 1 minuto.',
                        timer: 8000,
                        showConfirmButton: false,
                        timerProgressBar: true
                    });
                }
            }, warningMs > 0 ? warningMs : 0);

            redirectTimer = setTimeout(function () {
                window.location.href = loginUrl;
            }, redirectMs);
        }

        // Reiniciar el contador cuando el usuario interactúa
        ['click', 'keydown', 'mousemove', 'touchstart'].forEach(function (evt) {
            document.addEventListener(evt, resetTimers, { passive: true });
        });

        resetTimers();
    })();
    </script>

    <script>
        (function () {
            var btn = document.getElementById('ras-tema-toggle');
            if (!btn) return;
            var root = document.documentElement;
            function aplicar(t) {
                root.setAttribute('data-bs-theme', t);
                try { localStorage.setItem('ras-tema', t); } catch (e) {}
            }
            btn.addEventListener('click', function () {
                var nuevo = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                var reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (!document.startViewTransition || reducir) { aplicar(nuevo); return; }
                var r = btn.getBoundingClientRect();
                var x = r.left + r.width / 2, y = r.top + r.height / 2;
                var radio = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
                var t = document.startViewTransition(function () { aplicar(nuevo); });
                t.ready.then(function () {
                    root.animate(
                        { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + radio + 'px at ' + x + 'px ' + y + 'px)'] },
                        { duration: 650, easing: 'cubic-bezier(.4, 0, .2, 1)', pseudoElement: '::view-transition-new(root)' }
                    );
                });
            });
        })();
    </script>
</body>

</html>
