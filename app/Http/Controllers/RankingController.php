<?php

namespace App\Http\Controllers;

use App\Models\Jugador;
use App\Models\Partida;
use Illuminate\Http\JsonResponse;

class RankingController extends Controller
{
    public function index(): JsonResponse
    {
        $jugadores = Jugador::withCount(Jugador::estadisticas())
            ->whereHas('partidas', fn ($q) => $q->where('estado', Partida::FINALIZADA))
            ->orderByDesc('partidas_ganadas')
            ->orderBy('partidas_jugadas')
            ->orderBy('nombre')
            ->limit(10)
            ->get();

        return response()->json(
            $jugadores->values()->map(fn (Jugador $j, int $i) => [
                'posicion' => $i + 1,
                'nombre' => $j->nombre,
                'partidas_jugadas' => (int) $j->partidas_jugadas,
                'partidas_ganadas' => (int) $j->partidas_ganadas,
            ])
        );
    }
}
