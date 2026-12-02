<div class="navbar-wrapper">
    <div class="m-header">
        <a href="{{ route('admin-sistema.finanzas.ingresos') }}" class="b-brand text-white">
            <x-brand-logo class="b-logo" />
            <span class="b-title">R.A.S<small>Sistema de gestión</small></span>
        </a>
    </div>

    <div class="navbar-content">
        <div class="sa-sb-profile">
            <div class="sa-sb-avatar-placeholder">{{ strtoupper(substr(auth()->user()->name ?? 'C', 0, 1)) }}</div>
            <div style="flex:1;min-width:0;">
                <p class="sa-sb-name">{{ auth()->user()->name }}</p>
                <span class="sa-sb-role"><i data-feather="briefcase"></i> Contador</span>
            </div>
        </div>

        <div class="sa-sb-divider"></div>

        <ul class="pc-navbar">
            <li class="pc-item pc-caption"><label>Tesorería</label></li>
            @foreach ([
                ['admin-sistema.finanzas.ingresos', 'admin-sistema.finanzas.ingresos*', 'Ingresos', 'trending-up'],
                ['admin-sistema.finanzas.egresos', 'admin-sistema.finanzas.egresos*', 'Egresos', 'trending-down'],
                ['admin-sistema.proveedores.index', 'admin-sistema.proveedores.*', 'Proveedores', 'truck'],
                ['admin-sistema.finanzas.flujo-caja', 'admin-sistema.finanzas.flujo-caja', 'Flujo de caja', 'activity'],
            ] as [$ruta, $patron, $texto, $icono])
                <li class="pc-item {{ request()->routeIs($patron) ? 'active' : '' }}">
                    <a href="{{ route($ruta) }}" class="pc-link">
                        <span class="pc-micon"><i data-feather="{{ $icono }}"></i></span>
                        <span class="pc-mtext">{{ $texto }}</span>
                    </a>
                </li>
            @endforeach

            <li class="pc-item pc-caption"><label>Patrimonio</label></li>
            <li class="pc-item {{ request()->routeIs('patrimonio.*') ? 'active' : '' }}">
                <a href="{{ route('patrimonio.activos') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="home"></i></span>
                    <span class="pc-mtext">Inmobiliario</span>
                </a>
            </li>
        </ul>

        <div class="sa-sb-divider"></div>

        <div class="sa-sb-logout">
            <ul class="pc-navbar" style="padding:0;margin:0;">
                <li class="pc-item">
                    <a href="{{ route('logout') }}" class="pc-link"
                        onclick="event.preventDefault(); document.getElementById('logout-form-contador').submit();">
                        <span class="pc-micon"><i data-feather="log-out"></i></span>
                        <span class="pc-mtext">Cerrar sesión</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" id="logout-form-contador" class="d-none">@csrf</form>
                </li>
            </ul>
        </div>
    </div>
</div>
