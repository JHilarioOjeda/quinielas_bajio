<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Livewire\WithPagination;
use Jantinnerezo\LivewireAlert\Facades\LivewireAlert;
use Auth;
use DB;
use Log;
use Http;
use Throwable;
use App\Models\QuinielaEvent;
use App\Models\Team;
use App\Models\EventMatch;
use App\Models\MatchGame;
use App\Models\Ticket;
use App\Models\TicketMatch;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;


class QuinielaEdit extends Component
{

    use WithFileUploads;

    public $quinielaEvent;
    public $title, $price, $play_start, $play_end, $sales_start, $sales_end, $status = 'open';
    public $commission_percentage = 0;

    public $substitudematch_hometeam, $substitudematch_awayteam, $substitudematch_datetime;
    public $substitudematch_hometeam_image = '';
    public $substitudematch_awayteam_image = '';

    public $matches = [
        [
            'home_team' => '',
            'home_team_image' => '',
            'away_team' => '',
            'away_team_image' => '',
            'match_datetime' => '',
        ],
    ];

    protected $rules = [];
    protected $validationAttributes  = [
        'title' => 'título',
        'price' => 'precio',
        'commission_percentage' => 'porcentaje de ganancia',
        'play_start' => 'inicio de juego',
        'play_end' => 'fin de juego',
        'sales_start' => 'inicio de ventas',
        'sales_end' => 'fin de ventas',
        'status' => 'estado',
    ];

    protected $listeners = [
        'finishQuiniela' => 'finalizeQuiniela',
        'confirmSaveMatches' => 'saveMatchesConfirmed',
    ];

    public function mount(){
        $this->quinielaEvent = QuinielaEvent::current()->first();
        if ($this->quinielaEvent) {
            $this->title = $this->quinielaEvent->title;
            $this->price = $this->quinielaEvent->price;
            $this->commission_percentage = (float) $this->quinielaEvent->commission_percentage;
            $this->play_start = $this->quinielaEvent->play_start;
            $this->play_end = $this->quinielaEvent->play_end;
            $this->sales_start = $this->quinielaEvent->sales_start;
            $this->sales_end = $this->quinielaEvent->sales_end;
            $this->status = $this->quinielaEvent->status;

            // Cargar partidos existentes del evento (si los hay)
            $this->matches = [];

            $eventMatches = $this->quinielaEvent->eventMatches()
                ->with('matchGame')
                ->orderBy('id')
                ->get();

            foreach ($eventMatches as $eventMatch) {
                if (! $eventMatch->matchGame) {
                    continue;
                }

                if ($eventMatch->is_substitute) {
                    $this->substitudematch_hometeam = $eventMatch->matchGame->home_team_id;
                    $this->substitudematch_awayteam = $eventMatch->matchGame->away_team_id;
                    $this->substitudematch_datetime = $eventMatch->matchGame->match_date
                        ? Carbon::parse($eventMatch->matchGame->match_date)->format('Y-m-d\TH:i')
                        : null;

                    if ($eventMatch->matchGame->homeTeam) {
                        $this->substitudematch_hometeam_image = $eventMatch->matchGame->homeTeam->logo;
                    }

                    if ($eventMatch->matchGame->awayTeam) {
                        $this->substitudematch_awayteam_image = $eventMatch->matchGame->awayTeam->logo;
                    }
                } else {
                    $this->matches[] = [
                        'home_team' => $eventMatch->matchGame->homeTeam->id,
                        'home_team_image' => $eventMatch->matchGame->homeTeam->logo,
                        'away_team' => $eventMatch->matchGame->awayTeam->id,
                        'away_team_image' => $eventMatch->matchGame->awayTeam->logo,
                        'match_datetime' => $eventMatch->matchGame->match_date
                            ? Carbon::parse($eventMatch->matchGame->match_date)->format('Y-m-d\TH:i')
                            : null,
                    ];

                }
            }

            if (empty($this->matches)) {
                $this->matches = [
                    [
                        'home_team' => '',
                        'home_team_image' => '',
                        'away_team' => '',
                        'away_team_image' => '',
                        'match_datetime' => '',
                    ],
                ];
            }
        }
    }

    public function render(){
        $teams = Team::orderBy('name')->get();

        return view('livewire.admin.quiniela-edit', compact('teams') + ['earnings' => $this->earningsPreview()]);
    }

    /**
     * Cuánto se lleva el organizador con el porcentaje que está escrito,
     * aunque todavía no se haya guardado.
     *
     * @return array{collected: float, earnings: float, prize: float}|null
     */
    protected function earningsPreview(): ?array
    {
        if (! $this->quinielaEvent) {
            return null;
        }

        $collected = (float) $this->quinielaEvent->tickets()
            ->where('payment_status', Ticket::PAYMENT_PAID)
            ->where('active', true)
            ->sum('amount_paid');

        $percentage = is_numeric($this->commission_percentage) ? (float) $this->commission_percentage : 0;
        $preview = new QuinielaEvent(['commission_percentage' => max(0, min(100, $percentage))]);

        return [
            'collected' => $collected,
            'earnings' => $preview->organizerEarnings($collected),
            'prize' => $preview->prizePool($collected),
        ];
    }

    public function removeMatch($index)
    {
        if (! is_array($this->matches)) {
            return;
        }

        unset($this->matches[$index]);

        // Reindexar para que los índices coincidan con $loop->index en la vista
        $this->matches = array_values($this->matches);
    }


    public function addMatch()
    {
        $this->matches[] = [
            'home_team' => '',
            'home_team_image' => '',
            'away_team' => '',
            'away_team_image' => '',
            'match_datetime' => '',
        ];

        $this->dispatch('match-added', index: array_key_last($this->matches));
    }


    public function getImageTeam($index, $idTeam, $type){
        $teamSelected = Team::find($idTeam);
        if($teamSelected != null){
            $this->matches[$index][$type] = $teamSelected->logo;
        } else {
            $this->matches[$index][$type] = '';
        }
    }

    public function getImageSubstituteTeam($idTeam, $type){
        $teamSelected = Team::find($idTeam);
        if($teamSelected != null){
            $this->$type = $teamSelected->logo;
        } else {
            $this->$type = '';
        }
    }

    public function saveGeneralDataQuiniela()
    {
        $this->validateAndReveal('data', fn () => $this->validate($this->generalDataRules(), [
            'play_start.after_or_equal' => 'La fecha de inicio de los partidos no puede ser anterior al día de hoy.',
            'play_end.after_or_equal' => 'La fecha de fin de los partidos debe ser igual o posterior a la fecha de inicio.',
            'sales_start.before' => 'La fecha de inicio de ventas debe ser anterior a la fecha de inicio de los partidos.',
            'sales_end.after' => 'La fecha de fin de ventas debe ser posterior a la fecha de inicio de ventas.',
            'sales_end.before' => 'La fecha de fin de ventas debe ser anterior a la fecha de inicio de los partidos.',
        ]));

        try{

            $quinielaAux = ($this->quinielaEvent == null) ? new QuinielaEvent() : QuinielaEvent::find($this->quinielaEvent->id);

            $quinielaAux->title = $this->title;
            $quinielaAux->price = $this->price;
            $quinielaAux->commission_percentage = $this->commission_percentage;
            $quinielaAux->play_start = $this->play_start;
            $quinielaAux->play_end = $this->play_end;
            $quinielaAux->sales_start = $this->sales_start;
            $quinielaAux->sales_end = $this->sales_end;
            $quinielaAux->status = $this->status;
            $quinielaAux->save();

            $this->quinielaEvent = $quinielaAux;
            $this->dispatch('saved-data');

            LivewireAlert::title('Éxito')
                    ->text('Información general de la quiniela guardada correctamente.')
                    ->success()
                    ->show();

        }catch(Throwable $e){
            Log::error('Error al crar/actualizar la quiniela: ' . $e->getMessage());
            LivewireAlert::title('Error')
                    ->text('Ocurrió un error al guardar la información general de la quiniela. Por favor, inténtelo de nuevo.')
                    ->error()
                    ->show();
        }
    }

    protected function generalDataRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'commission_percentage' => 'required|numeric|min:0|max:100',
            'play_start' => 'required|date|after_or_equal:today',
            'play_end' => 'required|date|after_or_equal:play_start',
            'sales_start' => 'bail|required|date|before:play_start',
            'sales_end' => 'bail|required|date|after:sales_start|before:play_start',
            'status' => 'required',
        ];
    }

    public function finalizeQuiniela()
    {
        if (! $this->quinielaEvent) {
            LivewireAlert::title('Error')
                ->text('No hay una quiniela activa para finalizar.')
                ->error()
                ->show();
            return;
        }

        try {
            DB::transaction(function () {
                $this->quinielaEvent->status = 'finished';
                $this->quinielaEvent->save();

                $this->quinielaEvent->tickets()->update(['active' => false]);
            });

            $this->status = 'finished';
            $this->quinielaEvent = null;
            $this->dispatch('saved-data');
            $this->dispatch('saved-matches');
            $this->title = $this->price = $this->play_start = $this->play_end = $this->sales_start = $this->sales_end = null;
            $this->status = 'open';
            $this->commission_percentage = 0;
            $this->substitudematch_hometeam = $this->substitudematch_awayteam = $this->substitudematch_datetime = null;
            $this->substitudematch_hometeam_image = '';
            $this->substitudematch_awayteam_image = '';
            $this->matches = [
                [
                    'home_team' => '',
                    'home_team_image' => '',
                    'away_team' => '',
                    'away_team_image' => '',
                    'match_datetime' => '',
                ],
            ];

            LivewireAlert::title('Éxito')
                ->text('La quiniela se finalizó y quedó archivada con sus resultados y tickets intactos. Puedes capturar la siguiente jornada.')
                ->success()
                ->show();
        } catch (Throwable $e) {
            Log::error('Error al finalizar la quiniela: ' . $e->getMessage());

            LivewireAlert::title('Error')
                ->text('Ocurrió un error al finalizar la quiniela. Por favor, inténtalo de nuevo.')
                ->error()
                ->show();
        }
    }

    public function saveMatchesConfirmed(): void
    {
        $this->saveMatchesQuiniela(true);
    }

    public function saveMatchesQuiniela(bool $confirmed = false)
    {
        $this->validateAndReveal('matches', fn () => $this->validate([
            'matches' => 'required|array|min:1',
            'matches.*.home_team' => 'required|integer|exists:teams,id',
            'matches.*.away_team' => 'required|integer|exists:teams,id',
            'matches.*.match_datetime' => 'required|date',
            'substitudematch_hometeam' => 'nullable|integer|exists:teams,id',
            'substitudematch_awayteam' => 'nullable|integer|exists:teams,id',
            'substitudematch_datetime' => 'nullable|date',
        ], [], [
            'matches.*.home_team' => 'equipo local',
            'matches.*.away_team' => 'equipo visitante',
            'matches.*.match_datetime' => 'fecha y hora del partido',
            'substitudematch_hometeam' => 'equipo local suplente',
            'substitudematch_awayteam' => 'equipo visitante suplente',
            'substitudematch_datetime' => 'fecha y hora del partido suplente',
        ]));

        foreach ($this->matches as $index => $match) {
            if (isset($match['home_team'], $match['away_team']) && $match['home_team'] === $match['away_team']) {
                $this->addError("matches.$index.home_team", 'El equipo local y visitante deben ser distintos.');
                $this->addError("matches.$index.away_team", 'El equipo local y visitante deben ser distintos.');
                $this->revealErrors('matches');
                return;
            }
        }

        if ($this->substitudematch_hometeam || $this->substitudematch_awayteam || $this->substitudematch_datetime) {
            if (! $this->substitudematch_hometeam || ! $this->substitudematch_awayteam || ! $this->substitudematch_datetime) {
                $this->addError('substitudematch_hometeam', 'Debes completar todos los datos del partido suplente.');
                $this->addError('substitudematch_awayteam', 'Debes completar todos los datos del partido suplente.');
                $this->addError('substitudematch_datetime', 'Debes completar todos los datos del partido suplente.');
                $this->revealErrors('matches');
                return;
            }

            if ($this->substitudematch_hometeam === $this->substitudematch_awayteam) {
                $this->addError('substitudematch_hometeam', 'El equipo local y visitante suplente deben ser distintos.');
                $this->addError('substitudematch_awayteam', 'El equipo local y visitante suplente deben ser distintos.');
                $this->revealErrors('matches');
                return;
            }
        }

        $quinielaEvent = $this->quinielaEvent ?? QuinielaEvent::current()->first();

        if (! $quinielaEvent) {
            LivewireAlert::title('Error')
                ->text('Primero debes guardar la información general de la quiniela.')
                ->error()
                ->show();

            return;
        }

        if (! $confirmed && $this->askBeforeDeletingPicks($quinielaEvent)) {
            return;
        }

        try{
            DB::beginTransaction();

            $this->syncMatches($quinielaEvent);

            DB::commit();

            $this->quinielaEvent = $quinielaEvent->fresh('eventMatches');
            $this->dispatch('saved-matches');

            LivewireAlert::title('Éxito')
                    ->text('Partidos de la quiniela guardados correctamente.')
                    ->success()
                    ->show();

        }catch(Throwable $e){
            DB::rollBack();

            Log::error('Error al guardar los partidos de la quiniela: ' . $e->getMessage());
            LivewireAlert::title('Error')
                    ->text('Ocurrió un error al guardar los partidos de la quiniela. Por favor, inténtelo de nuevo.')
                    ->error()
                    ->show();
        }
    }

    /** Si la validación falla, la vista móvil abre la sección donde está el error. */
    protected function validateAndReveal(string $tab, callable $validate): void
    {
        try {
            $validate();
        } catch (ValidationException $e) {
            $this->revealErrors($tab, array_keys($e->errors()));

            throw $e;
        }
    }

    protected function revealErrors(string $tab, ?array $keys = null): void
    {
        $key = ($keys ?? $this->getErrorBag()->keys())[0] ?? '';
        $row = null;

        if (preg_match('/^matches\.(\d+)\./', $key, $found)) {
            $row = (int) $found[1];
        } elseif (str_starts_with($key, 'substitudematch')) {
            $row = 'sub';
        }

        $this->dispatch('show-errors', tab: $tab, row: $row);
    }

    /**
     * Pide confirmación si al guardar se borrarían jugadas: eso pasa al quitar
     * un partido o cambiar sus equipos cuando ya hay boletos.
     */
    protected function askBeforeDeletingPicks(QuinielaEvent $quinielaEvent): bool
    {
        [, , $removed] = $this->planMatches($quinielaEvent);

        $picks = TicketMatch::whereIn('match_id', $removed->pluck('match_id'))->get(['ticket_id', 'match_id']);

        if ($picks->isEmpty()) {
            return false;
        }

        $names = $removed->whereIn('match_id', $picks->pluck('match_id'))
            ->map(fn ($em) => ($em->matchGame?->homeTeam?->name ?? 'Local').' vs '.($em->matchGame?->awayTeam?->name ?? 'Visitante'))
            ->values()
            ->all();

        $this->dispatch('confirm-match-removal', matches: $names, tickets: $picks->unique('ticket_id')->count());

        return true;
    }

    /**
     * Compara el formulario con lo guardado. Un partido se conserva solo si
     * mantiene local, visitante y tipo (regular o suplente).
     *
     * @return array{0: array, 1: array, 2: \Illuminate\Support\Collection}
     *     [conservados, nuevos, partidos guardados que ya no están]
     */
    protected function planMatches(QuinielaEvent $quinielaEvent): array
    {
        $wanted = collect($this->matches)->map(fn ($match) => [
            'home' => (int) $match['home_team'],
            'away' => (int) $match['away_team'],
            'date' => $match['match_datetime'],
            'substitute' => false,
        ])->values();

        if ($this->substitudematch_hometeam && $this->substitudematch_awayteam && $this->substitudematch_datetime) {
            $wanted->push([
                'home' => (int) $this->substitudematch_hometeam,
                'away' => (int) $this->substitudematch_awayteam,
                'date' => $this->substitudematch_datetime,
                'substitute' => true,
            ]);
        }

        $unused = $quinielaEvent->eventMatches()
            ->with(['matchGame.homeTeam', 'matchGame.awayTeam'])
            ->orderBy('id')
            ->get()
            ->keyBy('id');
        $kept = [];
        $pending = [];

        foreach ($wanted as $data) {
            $same = $unused->first(fn ($em) => (bool) $em->is_substitute === $data['substitute']
                && (int) $em->matchGame?->home_team_id === $data['home']
                && (int) $em->matchGame?->away_team_id === $data['away']);

            if (! $same) {
                $pending[] = $data;
                continue;
            }

            $kept[] = [$same, $data];
            $unused->forget($same->id);
        }

        return [$kept, $pending, $unused];
    }

    /**
     * Guarda los partidos del formulario sin recrear los que no cambiaron:
     * borrar un partido elimina en cascada las jugadas de los boletos.
     */
    protected function syncMatches(QuinielaEvent $quinielaEvent): void
    {
        [$kept, $pending, $unused] = $this->planMatches($quinielaEvent);

        // 1. Mismos equipos: solo se actualiza la fecha; se conservan jugadas y marcador.
        foreach ($kept as [$eventMatch, $data]) {
            $eventMatch->matchGame->update(['match_date' => Carbon::parse($data['date'])]);
        }

        // 2. Partidos nuevos o con otros equipos; si sustituyen a uno, ocupan su lugar.
        foreach ($pending as $data) {
            $match = MatchGame::create([
                'home_team_id' => $data['home'],
                'away_team_id' => $data['away'],
                'match_date' => Carbon::parse($data['date']),
                'status' => 'pending',
            ]);

            $replaced = $unused->first(fn ($em) => (bool) $em->is_substitute === $data['substitute']);

            if ($replaced) {
                $oldMatch = $replaced->matchGame;
                $replaced->update(['match_id' => $match->id]);
                $oldMatch?->delete();
                $unused->forget($replaced->id);
            } else {
                EventMatch::create([
                    'quiniela_event_id' => $quinielaEvent->id,
                    'match_id' => $match->id,
                    'is_substitute' => $data['substitute'],
                ]);
            }
        }

        // 3. Partidos que se quitaron del formulario.
        foreach ($unused as $eventMatch) {
            $eventMatch->matchGame?->delete();
            $eventMatch->delete();
        }
    }
}
