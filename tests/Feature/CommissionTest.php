<?php

namespace Tests\Feature;

use App\Models\QuinielaEvent;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_prize_and_earnings_add_up_to_the_total(): void
    {
        foreach ([[0, 1000, 1000], [20, 1000, 800], [100, 1000, 0], [12.5, 150, 131]] as [$percentage, $total, $prize]) {
            $event = new QuinielaEvent(['commission_percentage' => $percentage]);

            $this->assertEquals($prize, $event->prizePool($total));
            $this->assertEquals($total - $prize, $event->organizerEarnings($total));
        }
    }

    public function test_public_list_shows_the_discounted_prize(): void
    {
        $event = QuinielaEvent::create(['title' => 'Jornada', 'price' => 500, 'commission_percentage' => 20, 'status' => 'open']);

        Ticket::create([
            'quiniela_event_id' => $event->id,
            'folio' => 'Q1-TEST',
            'player_name' => 'Jugador',
            'amount_paid' => 1000,
            'payment_status' => Ticket::PAYMENT_PAID,
            'active' => true,
        ]);

        $this->get(route('admin.lista-final'))
            ->assertOk()
            ->assertSeeText('Bolsa a repartir')
            ->assertSeeText('$ 800')
            ->assertDontSeeText('$ 1,000');
    }
}
