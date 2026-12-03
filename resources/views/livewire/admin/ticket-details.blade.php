<div>
    <div class="text-sm font-semibold text-gray-700 mb-2">
        Jugadas de la quiniela (edición de administrador)
    </div>

    @if($ticket->ticketMatches->isEmpty())
        <div class="text-sm text-gray-500">
            Este ticket no tiene jugadas registradas.
        </div>
    @else
        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white">
            @foreach($ticket->ticketMatches as $ticketMatch)
                @php($match = $ticketMatch->matchGame)
                <div class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between" wire:key="pick-{{ $ticketMatch->id }}">
                    @if($match)
                        <p class="min-w-0 text-base text-center sm:text-left">
                            <span class="font-medium">{{ $match->homeTeam?->name }}</span>
                            <span class="text-gray-500">vs</span>
                            <span class="font-medium">{{ $match->awayTeam?->name }}</span>
                        </p>
                    @else
                        <p class="text-gray-500">Partido no disponible</p>
                    @endif

                    <div class="grid grid-cols-3 gap-2 shrink-0 sm:w-56">
                        @foreach(['H' => 'Local', 'D' => 'Empate', 'A' => 'Visita'] as $key => $label)
                            <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg py-1 hover:bg-gray-50">
                                <input type="checkbox" class="checksquiniela" wire:model.live="picks.{{ $ticketMatch->id }}.{{ $key }}" />
                                <span class="text-xs font-semibold text-gray-600">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-sm">
            <div class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 flex-1">
                <p class="text-amber-700 font-semibold">Configuración de jugadas del ticket</p>
                <p class="text-gray-600">Marca 1 opción por partido para simple, 2 para doble y 3 para triple.</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <span class="text-gray-600">Jugadas (combinaciones):
                        <span class="font-bold text-amber-700">{{ $totalCombinations }}</span>
                    </span>
                    <span class="text-gray-600">Total a pagar:
                        <span class="font-bold text-emerald-700">
                            {{ $totalCombinations > 0 && ($ticket->quinielaEvent->price ?? 0) > 0 ? '$ ' . number_format($totalPrice, 2) : '$ 0.00' }}
                        </span>
                    </span>
                </div>
            </div>

            <div class="flex sm:justify-end">
                <x-button-primary
                    type="button"
                    class="w-full sm:w-auto justify-center"
                    wire:click="savePredictions"
                >
                    Guardar cambios
                </x-button-primary>
            </div>
        </div>
    @endif
</div>
