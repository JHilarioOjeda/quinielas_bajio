<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuinielaEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'price',
        'commission_percentage',
        'sales_start',
        'sales_end',
        'play_start',
        'play_end',
        'status',
        'created_by',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function eventMatches()
    {
        return $this->hasMany(EventMatch::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /** Mientras la venta de boletos sigue abierta, la lista es preliminar. */
    public function listName(): string
    {
        return $this->status === 'open' ? 'Prelista' : 'Lista Final';
    }

    /** Premio a repartir, en pesos enteros, ya descontada la ganancia. */
    public function prizePool(float $total): float
    {
        $percentage = (float) $this->commission_percentage;

        return floor(round($total * (100 - $percentage) / 100, 2));
    }

    /** Lo que se queda quien organiza; sumado al premio da el total. */
    public function organizerEarnings(float $total): float
    {
        return round($total - $this->prizePool($total), 2);
    }

    /**
     * La jornada que se esta configurando o jugando actualmente. Una vez
     * finalizada (status=finished) deja de ser "la actual": sus resultados
     * y tickets se conservan como historial y la siguiente jornada vive en
     * un registro nuevo.
     */
    public function scopeCurrent($query)
    {
        return $query->where('status', '!=', 'finished')->latest('id');
    }
}
