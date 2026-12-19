{{-- Menu de los roles de modulo (comedor, biblioteca, psicologia...): solo lo que les corresponde. --}}
<div class="navbar-wrapper">
    <div class="m-header">
        <a href="{{ route('dashboard') }}" class="b-brand text-white">
            <x-brand-logo class="b-logo" />
            <span class="b-title">R.A.S<small>Sistema de gestión</small></span>
        </a>
    </div>

    <div class="navbar-content">

        {{-- Perfil del usuario --}}
        <div class="sa-sb-profile">
            @if (auth()->user()->avatar ?? false)
                <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="Avatar" class="sa-sb-avatar">
            @else
                <div class="sa-sb-avatar-placeholder">
                    {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                </div>
            @endif
            <div style="flex:1;min-width:0;">
                <p class="sa-sb-name">{{ auth()->user()->name ?? 'Gerente' }}</p>
                <span class="sa-sb-role">
                    <i data-feather="briefcase"></i>
                    {{ auth()->user()->getRoleNames()->first() ?? 'SuperAdmin' }}
                </span>
            </div>
        </div>

        <div class="sa-sb-divider"></div>

        @php
            $mServicios = request()->routeIs('biblioteca.*', 'comedor.*', 'psicologia.*', 'pastoral.*', 'academia.*');
            $mInstitucion = request()->routeIs('institucion.*', 'sedes.*', 'reuniones.*');
            $mDocumentos = request()->routeIs('documentos.*');
            $mPatrimonio = request()->routeIs('patrimonio.*');
        @endphp

        <ul class="pc-navbar">
            @can('admision.ver')
            <li class="pc-item {{ request()->routeIs('admision.*') ? 'active' : '' }}">
                <a href="{{ route('admision.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="user-plus"></i></span>
                    <span class="pc-mtext">Admisión</span>
                </a>
            </li>
            @endcan

            @can('academico.ver')
            <li class="pc-item jp-has-sub {{ request()->routeIs('academico.*') ? 'jp-sub-open' : '' }}">
                <a href="#!" class="pc-link jp-sub-toggle">
                    <span class="pc-micon"><i data-feather="check-square"></i></span>
                    <span class="pc-mtext">Académico</span>
                </a>
                <ul class="jp-submenu">
                        <li class="{{ request()->routeIs('academico.evaluaciones') || request()->routeIs('academico.ranking') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('academico.evaluaciones') }}">
                                <span class="jp-sub-dot"></span>
                                Exámenes y ranking
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('academico.rubricas') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('academico.rubricas') }}">
                                <span class="jp-sub-dot"></span>
                                Rúbricas
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('academico.informes') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('academico.informes') }}">
                                <span class="jp-sub-dot"></span>
                                Informes de Inicial
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('academico.recuperaciones') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('academico.recuperaciones') }}">
                                <span class="jp-sub-dot"></span>
                                Recuperaciones
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('academico.proyectos') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('academico.proyectos') }}">
                                <span class="jp-sub-dot"></span>
                                Proyectos pedagógicos
                            </a>
                        </li>
                </ul>
            </li>
            @endcan

            @canany(['biblioteca.ver', 'comedor.ver', 'psicologia.ver', 'pastoral.ver', 'academia.ver'])
                <li class="pc-item pc-caption">
                    <label>Servicios</label>
                </li>

                {{-- Bienestar y Servicios --}}
                <li class="pc-item jp-has-sub {{ $mServicios ? 'jp-sub-open' : '' }}">
                    <a href="#!" class="pc-link jp-sub-toggle">
                        <span class="pc-micon"><i data-feather="heart"></i></span>
                        <span class="pc-mtext">Bienestar y Servicios</span>
                        <span class="jp-sub-arrow">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </span>
                    </a>
                    <ul class="jp-submenu">
                        @can('biblioteca.ver')
                            <li class="{{ request()->routeIs('biblioteca.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('biblioteca.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Biblioteca
                                </a>
                            </li>
                        @endcan
                        @can('comedor.ver')
                            <li class="{{ request()->routeIs('comedor.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('comedor.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Comedor R.A.S
                                </a>
                            </li>
                        @endcan
                        @can('psicologia.ver')
                            <li class="{{ request()->routeIs('psicologia.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('psicologia.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Psicología
                                </a>
                            </li>
                        @endcan
                        @can('pastoral.ver')
                            <li class="{{ request()->routeIs('pastoral.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('pastoral.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Pastoral
                                </a>
                            </li>
                        @endcan
                        @can('academia.ver')
                            <li class="{{ request()->routeIs('academia.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('academia.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Academia R.A.S
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            {{-- ═══════════════ INSTITUCIÓN ═══════════════ --}}
            @canany(['institucion.gestionar', 'sede.ver', 'reunion.ver', 'documento.ver', 'patrimonio.ver'])
                <li class="pc-item pc-caption">
                    <label>Institución</label>
                </li>
            @endcanany

            @canany(['institucion.gestionar', 'sede.ver', 'reunion.ver'])
                {{-- Datos de la IE --}}
                <li class="pc-item jp-has-sub {{ $mInstitucion ? 'jp-sub-open' : '' }}">
                    <a href="#!" class="pc-link jp-sub-toggle">
                        <span class="pc-micon"><i data-feather="book-open"></i></span>
                        <span class="pc-mtext">Datos de la IE</span>
                        <span class="jp-sub-arrow">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </span>
                    </a>
                    <ul class="jp-submenu">
                        @can('institucion.gestionar')
                            <li class="{{ request()->routeIs('institucion.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('institucion.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Datos institucionales
                                </a>
                            </li>
                        @endcan
                        @can('sede.ver')
                            <li class="{{ request()->routeIs('sedes.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('sedes.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Sedes y documentos
                                </a>
                            </li>
                        @endcan
                        @can('reunion.ver')
                            <li class="{{ request()->routeIs('reuniones.*') ? 'jp-sub-active' : '' }}">
                                <a href="{{ route('reuniones.index') }}">
                                    <span class="jp-sub-dot"></span>
                                    Reuniones y actas
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany

            @can('documento.ver')
                {{-- Documentos y RR.HH. --}}
                <li class="pc-item jp-has-sub {{ $mDocumentos ? 'jp-sub-open' : '' }}">
                    <a href="#!" class="pc-link jp-sub-toggle">
                        <span class="pc-micon"><i data-feather="folder"></i></span>
                        <span class="pc-mtext">Documentos y RR.HH.</span>
                        <span class="jp-sub-arrow">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </span>
                    </a>
                    <ul class="jp-submenu">
                        <li class="{{ request()->routeIs('documentos.index') && request()->route('modulo') === 'coordinacion' ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('documentos.index', 'coordinacion') }}">
                                <span class="jp-sub-dot"></span>
                                Coordinación
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('documentos.index') && request()->route('modulo') === 'rrhh' ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('documentos.index', 'rrhh') }}">
                                <span class="jp-sub-dot"></span>
                                Recursos Humanos
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('documentos.cumpleanos') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('documentos.cumpleanos') }}">
                                <span class="jp-sub-dot"></span>
                                Cumpleaños docentes
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('documentos.index') && request()->route('modulo') === 'legal' ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('documentos.index', 'legal') }}">
                                <span class="jp-sub-dot"></span>
                                Documentos legales
                            </a>
                        </li>
                    </ul>
                </li>
            @endcan

            @can('patrimonio.ver')
                {{-- Patrimonio --}}
                <li class="pc-item jp-has-sub {{ $mPatrimonio ? 'jp-sub-open' : '' }}">
                    <a href="#!" class="pc-link jp-sub-toggle">
                        <span class="pc-micon"><i data-feather="home"></i></span>
                        <span class="pc-mtext">Patrimonio</span>
                        <span class="jp-sub-arrow">
                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                        </span>
                    </a>
                    <ul class="jp-submenu">
                        <li class="{{ request()->routeIs('patrimonio.activos') || request()->routeIs('patrimonio.mantenimientos') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('patrimonio.activos') }}">
                                <span class="jp-sub-dot"></span>
                                Inmobiliario
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('patrimonio.defensa-civil') ? 'jp-sub-active' : '' }}">
                            <a href="{{ route('patrimonio.defensa-civil') }}">
                                <span class="jp-sub-dot"></span>
                                Defensa Civil
                            </a>
                        </li>
                    </ul>
                </li>
            @endcan

            <li class="pc-item pc-caption">
                <label>General</label>
            </li>
            <li class="pc-item {{ request()->routeIs('avisos.*') ? 'active' : '' }}">
                <a href="{{ route('avisos.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="bell"></i></span>
                    <span class="pc-mtext">Comunicados</span>
                </a>
            </li>
            <li class="pc-item {{ request()->routeIs('memorandos.*') ? 'active' : '' }}">
                <a href="{{ route('memorandos.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="file-text"></i></span>
                    <span class="pc-mtext">Memorandos</span>
                </a>
            </li>
            <li class="pc-item {{ request()->routeIs('informes.*') ? 'active' : '' }}">
                <a href="{{ route('informes.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="upload-cloud"></i></span>
                    <span class="pc-mtext">Informes</span>
                </a>
            </li>
            <li class="pc-item {{ request()->routeIs('solicitudes.*') ? 'active' : '' }}">
                <a href="{{ route('solicitudes.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="calendar"></i></span>
                    <span class="pc-mtext">Permisos</span>
                </a>
            </li>
            <li class="pc-item {{ request()->routeIs('directorio.*') ? 'active' : '' }}">
                <a href="{{ route('directorio.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="users"></i></span>
                    <span class="pc-mtext">Directorio</span>
                </a>
            </li>
            <li class="pc-item {{ request()->routeIs('galeria.*') ? 'active' : '' }}">
                <a href="{{ route('galeria.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="image"></i></span>
                    <span class="pc-mtext">Galería</span>
                </a>
            </li>
            @hasanyrole('CoordinadorGeneral|CoordinadorNivel|CoordinadorAcademico')
            <li class="pc-item {{ request()->routeIs('grupos-whatsapp.*') ? 'active' : '' }}">
                <a href="{{ route('grupos-whatsapp.index') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="message-circle"></i></span>
                    <span class="pc-mtext">Grupos de WhatsApp</span>
                </a>
            </li>
            @endhasanyrole
            <li class="pc-item {{ request()->routeIs('perfil.*') ? 'active' : '' }}">
                <a href="{{ route('perfil.mio') }}" class="pc-link">
                    <span class="pc-micon"><i data-feather="user"></i></span>
                    <span class="pc-mtext">Mi perfil</span>
                </a>
            </li>
        </ul>

        <div class="sa-sb-divider"></div>

        {{-- Cerrar sesión --}}
        <div class="sa-sb-logout">
            <ul class="pc-navbar" style="padding:0;margin:0;">
                <li class="pc-item">
                    <a href="{{ route('logout') }}" class="pc-link"
                        onclick="event.preventDefault(); document.getElementById('logout-form-modulo').submit();">
                        <span class="pc-micon"><i data-feather="log-out"></i></span>
                        <span class="pc-mtext">Cerrar sesión</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" id="logout-form-modulo" class="d-none">
                        @csrf
                    </form>
                </li>
            </ul>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.jp-sub-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            var parent = this.closest('.jp-has-sub');
            var abrir  = !parent.classList.contains('jp-sub-open');

            // Acordeón: al abrir un módulo, cierra los demás del mismo menú
            parent.parentElement.querySelectorAll(':scope > .jp-has-sub.jp-sub-open')
                .forEach(function (otro) {
                    if (otro !== parent) otro.classList.remove('jp-sub-open');
                });

            parent.classList.toggle('jp-sub-open', abrir);
        });
    });
});
</script>
