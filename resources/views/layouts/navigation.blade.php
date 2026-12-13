<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <x-application-logo class="block h-8 w-8 text-marca-600" />
                        <span class="font-semibold text-gray-800 truncate max-w-[10rem] sm:max-w-none">{{ \App\Models\Negocio::actual()->nombre }}</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @if (Auth::user()->isCliente())
                        <x-nav-link :href="route('reservar')" :active="request()->routeIs('reservar')">
                            Reservar turno
                        </x-nav-link>
                        <x-nav-link :href="route('mis-turnos')" :active="request()->routeIs('mis-turnos')">
                            Mis turnos
                        </x-nav-link>
                    @endif
                    @if (Auth::user()->isAdmin() || Auth::user()->isProfesional())
                        <x-nav-link :href="route('agenda')" :active="request()->routeIs('agenda')">
                            Agenda
                        </x-nav-link>
                        <x-nav-link :href="route('ausencias')" :active="request()->routeIs('ausencias')">
                            Ausencias
                        </x-nav-link>
                    @endif
                    @if (Auth::user()->isAdmin())
                        <x-nav-link :href="route('admin.negocio')" :active="request()->routeIs('admin.negocio')">
                            Mi negocio
                        </x-nav-link>
                        <x-nav-link :href="route('admin.servicios')" :active="request()->routeIs('admin.servicios')">
                            Servicios
                        </x-nav-link>
                        <x-nav-link :href="route('admin.profesionales')" :active="request()->routeIs('admin.profesionales')">
                            Profesionales
                        </x-nav-link>
                        <x-nav-link :href="route('admin.feriados')" :active="request()->routeIs('admin.feriados')">
                            Feriados y cierres
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>
                        @if (Auth::user()->isAdmin())
                            <x-dropdown-link :href="route('admin.compartir')">
                                Compartir mi negocio
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.senas')">
                                Cobro de señas
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.estado')">
                                Estado del sistema
                            </x-dropdown-link>
                        @endif

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="flex items-center gap-2">
                    <x-icono nombre="home" /> {{ __('Dashboard') }}
                </x-responsive-nav-link>
            @if (Auth::user()->isCliente())
                <x-responsive-nav-link :href="route('reservar')" :active="request()->routeIs('reservar')" class="flex items-center gap-2">
                    <x-icono nombre="plus-circle" /> Reservar turno
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('mis-turnos')" :active="request()->routeIs('mis-turnos')" class="flex items-center gap-2">
                    <x-icono nombre="clipboard-document-list" /> Mis turnos
                </x-responsive-nav-link>
            @endif
            @if (Auth::user()->isAdmin() || Auth::user()->isProfesional())
                <x-responsive-nav-link :href="route('agenda')" :active="request()->routeIs('agenda')" class="flex items-center gap-2">
                    <x-icono nombre="calendar-days" /> Agenda
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('ausencias')" :active="request()->routeIs('ausencias')" class="flex items-center gap-2">
                    <x-icono nombre="user-minus" /> Ausencias
                </x-responsive-nav-link>
            @endif
            @if (Auth::user()->isAdmin())
                <x-responsive-nav-link :href="route('admin.negocio')" :active="request()->routeIs('admin.negocio')" class="flex items-center gap-2">
                    <x-icono nombre="building-storefront" /> Mi negocio
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.servicios')" :active="request()->routeIs('admin.servicios')" class="flex items-center gap-2">
                    <x-icono nombre="tag" /> Servicios
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.profesionales')" :active="request()->routeIs('admin.profesionales')" class="flex items-center gap-2">
                    <x-icono nombre="user-group" /> Profesionales
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.feriados')" :active="request()->routeIs('admin.feriados')" class="flex items-center gap-2">
                    <x-icono nombre="flag" /> Feriados y cierres
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.compartir')" :active="request()->routeIs('admin.compartir')" class="flex items-center gap-2">
                    <x-icono nombre="share" /> Compartir mi negocio
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.senas')" :active="request()->routeIs('admin.senas')" class="flex items-center gap-2">
                    <x-icono nombre="currency-dollar" /> Cobro de señas
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" class="flex items-center gap-2">
                    <x-icono nombre="user-circle" /> {{ __('Profile') }}
                </x-responsive-nav-link>
                @if (Auth::user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.estado')" :active="request()->routeIs('admin.estado')" class="flex items-center gap-2">
                    <x-icono nombre="cog-6-tooth" /> Estado del sistema
                </x-responsive-nav-link>
                @endif

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
