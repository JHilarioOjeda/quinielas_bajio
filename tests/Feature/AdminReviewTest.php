<?php

namespace Tests\Feature;

use App\Livewire\Admin\Matchresults;
use App\Livewire\Admin\QuinielaEdit;
use App\Livewire\Admin\Tickets;
use App\Models\EventMatch;
use App\Models\MatchGame;
use App\Models\QuinielaEvent;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReviewTest extends TestCase
{
    use RefreshDatabase;

    private function jornada(): array
    {
        $a = Team::create(['name' => 'A', 'short_name' => 'A']);
        $b = Team::create(['name' => 'B', 'short_name' => 'B']);
        $event = QuinielaEvent::create(['title' => 'J', 'price' => 20, 'status' => 'open']);
        $match = MatchGame::create(['home_team_id' => $a->id, 'away_team_id' => $b->id, 'match_date' => now(), 'status' => 'pending']);
        EventMatch::create(['quiniela_event_id' => $event->id, 'match_id' => $match->id, 'is_substitute' => false]);

        return [$event, $match];
    }

    public function test_a_cleared_score_cannot_finish_a_match(): void
    {
        [, $match] = $this->jornada();

        Livewire::test(Matchresults::class)
            ->set("results.{$match->id}.status", 'finished')
            ->set("results.{$match->id}.home_score", '')
            ->set("results.{$match->id}.away_score", '1')
            ->call('saveMatch', $match->id)
            ->assertHasErrors("results.{$match->id}.home_score");

        $this->assertSame('pending', $match->fresh()->status);
    }

    public function test_saving_matches_again_keeps_ticket_picks_and_scores(): void
    {
        [$event, $match] = $this->jornada();
        $ticket = Ticket::create(['quiniela_event_id' => $event->id, 'folio' => 'F', 'player_name' => 'P', 'amount_paid' => 20, 'payment_status' => 'pagado', 'active' => true]);
        TicketMatch::create(['ticket_id' => $ticket->id, 'match_id' => $match->id])->predictions()->create(['selection' => '1']);
        $match->update(['status' => 'finished', 'home_score' => 2, 'away_score' => 0]);
        $c = Team::create(['name' => 'C', 'short_name' => 'C']);

        // Guardar sin cambios y despues agregando un partido.
        $component = Livewire::test(QuinielaEdit::class)->call('saveMatchesQuiniela')->assertHasNoErrors();
        $component->call('addMatch')
            ->set('matches.1.home_team', $c->id)
            ->set('matches.1.away_team', $match->home_team_id)
            ->set('matches.1.match_datetime', now()->format('Y-m-d\TH:i'))
            ->call('saveMatchesQuiniela')->assertHasNoErrors();

        $this->assertSame(1, TicketMatch::where('match_id', $match->id)->count());
        $this->assertSame('finished', $match->fresh()->status);
        $this->assertSame(2, $event->eventMatches()->count());

        // Cambiar los equipos del primer partido lo reemplaza sin moverlo de lugar.
        $firstId = $event->eventMatches()->orderBy('id')->value('id');
        $component->set('matches.0.away_team', $c->id)->call('saveMatchesQuiniela')
            ->assertDispatched('confirm-match-removal', tickets: 1);

        // Sin confirmar no se borra nada.
        $this->assertSame(1, TicketMatch::where('match_id', $match->id)->count());

        $component->dispatch('confirmSaveMatches')->assertDispatched('saved-matches');

        $first = $event->eventMatches()->orderBy('id')->first();
        $this->assertSame($firstId, $first->id);
        $this->assertSame($c->id, (int) $first->matchGame->away_team_id);
        $this->assertNull(MatchGame::find($match->id));
        $this->assertSame(2, MatchGame::count());
    }

    public function test_saving_without_picks_at_risk_does_not_ask(): void
    {
        [, $match] = $this->jornada();
        $c = Team::create(['name' => 'C', 'short_name' => 'C']);

        Livewire::test(QuinielaEdit::class)
            ->set('matches.0.away_team', $c->id)
            ->call('saveMatchesQuiniela')
            ->assertNotDispatched('confirm-match-removal')
            ->assertDispatched('saved-matches');

        $this->assertNull(MatchGame::find($match->id));
    }

    public function test_errors_point_to_the_section_to_open(): void
    {
        $this->jornada();

        Livewire::test(QuinielaEdit::class)
            ->set('matches.0.match_datetime', '')
            ->call('saveMatchesQuiniela')
            ->assertHasErrors('matches.0.match_datetime')
            ->assertDispatched('show-errors', tab: 'matches', row: 0);
    }

    public function test_earnings_preview_counts_only_paid_active_tickets(): void
    {
        [$event] = $this->jornada();

        foreach ([['pagado', true, 100], ['pendiente', true, 40], ['pagado', false, 60]] as $i => [$status, $active, $amount]) {
            Ticket::create(['quiniela_event_id' => $event->id, 'folio' => "F$i", 'player_name' => 'P', 'amount_paid' => $amount, 'payment_status' => $status, 'active' => $active]);
        }

        Livewire::test(QuinielaEdit::class)
            ->set('commission_percentage', 25)
            ->assertViewHas('earnings', ['collected' => 100.0, 'earnings' => 25.0, 'prize' => 75.0]);
    }

    public function test_payment_changes_only_when_confirmed_and_repeating_is_harmless(): void
    {
        [$event] = $this->jornada();
        $ticket = Ticket::create(['quiniela_event_id' => $event->id, 'folio' => 'F', 'player_name' => "O'Brien <b>", 'amount_paid' => 20, 'payment_status' => 'pendiente', 'active' => true]);

        // El botón solo pide confirmación: no llama al componente directamente.
        $component = Livewire::test(Tickets::class)
            ->assertSeeHtml('onclick="confirmPaymentChange(this)"')
            ->assertDontSeeHtml('wire:click="togglePaymentStatus')
            ->assertSeeHtml('data-player="O&#039;Brien &lt;b&gt;"');

        $this->assertSame('pendiente', $ticket->fresh()->payment_status);

        // Lo que se envía al aceptar.
        $component->dispatch('set-payment', ticketId: $ticket->id, status: 'pagado')
            ->dispatch('set-payment', ticketId: $ticket->id, status: 'pagado');

        $this->assertSame('pagado', $ticket->fresh()->payment_status);

        $component->dispatch('set-payment', ticketId: $ticket->id, status: 'otro');

        $this->assertSame('pagado', $ticket->fresh()->payment_status);
    }
}
