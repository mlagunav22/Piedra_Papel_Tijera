<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ronda extends Model
{
    protected $table = 'rondas';

    protected $fillable = ['partida_id', 'movimiento_jugador', 'movimiento_maquina', 'resultado'];

    public function partida(): BelongsTo
    {
        return $this->belongsTo(Partida::class);
    }
}
