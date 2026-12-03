<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-white leading-tight">
            Inicio
        </h2>
    </x-slot>

    <div class="py-8 sm:py-12">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
            @if(auth()->user()->isAdmin())
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach([
                        'admin-tickets' => 'Quinielas de usuarios',
                        'admin-match-results' => 'Resultados de partidos',
                        'quiniela.edit' => 'Edición de quiniela',
                        'admin-teams' => 'Equipos',
                        'admin.historial.index' => 'Historial',
                    ] as $route => $label)
                        <a href="{{ route($route) }}" class="flex min-h-16 items-center justify-between rounded-xl border border-gray-200 bg-white px-5 py-4 text-lg font-semibold text-primarycolor shadow-sm hover:bg-gray-50">
                            {{ $label }}
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-gray-200 bg-white p-6 text-base text-gray-700 shadow-sm">
                    Tu cuenta no tiene acceso al panel de administración.
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
