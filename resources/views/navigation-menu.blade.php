<nav x-data="{ open: false, userMenuOpen: false }" class="bg-white border-b border-gray-200 shadow-sm">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-20">
            <div class="flex">
                <!-- Logo -->
                <div class="flex items-center">
                    <a href="{{ route('quiniela.edit') }}">
                        <x-application-logo class="block h-14 w-auto" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-4 xl:space-x-6 lg:-my-px lg:ms-8 lg:flex items-right text-sm xl:text-base font-semibold whitespace-nowrap">
                    <x-nav-link href="{{ route('admin-tickets') }}" :active="request()->routeIs('admin-tickets')">
                        Quinielas de usuarios
                    </x-nav-link>
                    <x-nav-link href="{{ route('admin-match-results') }}" :active="request()->routeIs('admin-match-results')">
                        Resultados de partidos
                    </x-nav-link>
                    <x-nav-link href="{{ route('quiniela.edit') }}" :active="request()->routeIs('quiniela.edit')">
                        Edición de quiniela
                    </x-nav-link>

                    <x-nav-link href="{{ route('admin-teams') }}" :active="request()->routeIs('admin-teams')">
                        Equipos
                    </x-nav-link>

                    <x-nav-link href="{{ route('admin.historial.index') }}" :active="request()->routeIs('admin.historial.*')">
                        Historial
                    </x-nav-link>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:ms-6">
                <livewire:notifications.notification-dropdown />

                <div class="hidden lg:flex lg:items-center">

                <!-- Settings Dropdown -->
                <div class="ms-3 relative">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                                <span class="inline-flex rounded-md">
                                    <button type="button" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none focus:bg-gray-50 active:bg-gray-50 transition ease-in-out duration-150">
                                        {{ Auth::user()->name }}

                                        <svg class="ms-2 -me-0.5 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                </span>
                        </x-slot>

                        <x-slot name="content">
                            <!-- Account Management -->
                            <!-- <div class="block px-4 py-2 text-xs text-gray-400">
                                {{ __('') }}
                            </div> -->

                            <x-dropdown-link href="{{ route('profile.show') }}">
                                {{ __('Perfil') }}
                            </x-dropdown-link>

                            @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                                <x-dropdown-link href="{{ route('api-tokens.index') }}">
                                    {{ __('API Tokens') }}
                                </x-dropdown-link>
                            @endif

                            <div class="border-t border-gray-200"></div>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}" x-data>
                                @csrf

                                <x-dropdown-link href="{{ route('logout') }}"
                                         @click.prevent="$root.submit();">
                                    {{ __('Cerrar Sesión') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
                </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" type="button" class="inline-flex items-center justify-center min-h-12 min-w-12 p-3 rounded-md text-primarycolor hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out">
                    <svg class="size-7" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="pt-2 pb-3 space-y-1 text-lg">
            <x-responsive-nav-link class="!py-3" href="{{ route('admin-tickets') }}" :active="request()->routeIs('admin-tickets')">
                {{ __('Quinielas de usuarios') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link class="!py-3" href="{{ route('admin-match-results') }}" :active="request()->routeIs('admin-match-results')">
                {{ __('Resultados de partidos') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link class="!py-3" href="{{ route('quiniela.edit') }}" :active="request()->routeIs('quiniela.edit')">
                {{ __('Edición de Quiniela') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link class="!py-3" href="{{ route('admin-teams') }}" :active="request()->routeIs('admin-teams')">
                {{ __('Equipos') }}

            </x-responsive-nav-link>

            <x-responsive-nav-link class="!py-3" href="{{ route('admin.historial.index') }}" :active="request()->routeIs('admin.historial.*')">
                {{ __('Historial') }}
            </x-responsive-nav-link>

        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <button type="button" @click="userMenuOpen = ! userMenuOpen" class="flex items-center w-full px-4 py-2 justify-between">
                <div class="flex items-center">
                    @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
                        <div class="shrink-0 me-3">
                            <img class="size-10 rounded-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                        </div>
                    @endif

                    <div class="text-left">
                        <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                        <!-- <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div> -->
                    </div>
                </div>

                <svg class="size-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <!-- Flecha hacia abajo (cerrado) -->
                    <path :class="{'hidden': userMenuOpen, 'inline-flex': ! userMenuOpen }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    <!-- Flecha hacia arriba (abierto) -->
                    <path :class="{'hidden': ! userMenuOpen, 'inline-flex': userMenuOpen }" class="hidden" stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                </svg>
            </button>

            <div class="mt-3 space-y-1" x-show="userMenuOpen">
                <!-- Account Management -->
                <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">{{ __('Perfil') }}</x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}" x-data>
                    @csrf
                    <x-responsive-nav-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                        {{ __('Cerrar sesión') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
