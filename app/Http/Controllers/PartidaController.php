<?php

namespace App\Http\Controllers;

use App\Enums\Movimiento;
use App\Enums\Resultado;
use App\Http\Resources\PartidaResource;
use App\Http\Resources\RondaResource;
use App\Models\Partida;
use App\Services\Maquina;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PartidaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $partidas = $request->user()->partidas()->latest('id')->get();

        return PartidaResource::collection($partidas);
    }

    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'mejor_de' => ['sometimes', 'integer', Rule::in(Partida::OPCIONES_MEJOR_DE)],
        ]);

        $partida = $request->user()->partidas()->create([
            'mejor_de' => $datos['mejor_de'] ?? 3,
            'estado' => Partida::EN_CURSO,
        ]);

        return (new PartidaResource($partida->load('rondas')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Partida $partida): PartidaResource
    {
        $this->permitirAPropietarioOAdmin($request, $partida);

        return new PartidaResource($partida->load('rondas'));
    }

    public function jugar(Request $request, Partida $partida, Maquina $maquina): JsonResponse
    {
        $this->permitirAPropietario($request, $partida);

        $datos = $request->validate([
            'movimiento' => ['required', 'string', Rule::in(Movimiento::valores())],
        ]);

        return DB::transaction(function () use ($partida, $datos, $maquina) {
            $partida = Partida::whereKey($partida->id)->lockForUpdate()->firstOrFail();

            if ($partida->estaFinalizada()) {
                return response()->json(['mensaje' => 'La partida ya ha terminado.'], 409);
            }

            $jugada = Movimiento::from($datos['movimiento']);
            $respuesta = $maquina->elegir();
            $resultado = $jugada->enfrentar($respuesta);

            $ronda = $partida->rondas()->create([
                'movimiento_jugador' => $jugada->value,
                'movimiento_maquina' => $respuesta->value,
                'resultado' => $resultado->value,
            ]);

            $this->cerrarSiHayGanador($partida);

            return response()->json([
                'ronda' => new RondaResource($ronda),
                'partida' => new PartidaResource($partida->fresh()->load('rondas')),
            ]);
        });
    }

    public function ganador(Request $request, Partida $partida): JsonResponse
    {
        $this->permitirAPropietarioOAdmin($request, $partida);

        if (! $partida->estaFinalizada()) {
            return response()->json([
                'finalizada' => false,
                'ganador' => null,
                'mensaje' => 'La partida aún no tiene ganador.',
            ]);
        }

        return response()->json([
            'finalizada' => true,
            'ganador' => $partida->ganador,
            'mensaje' => $partida->ganador === Resultado::Jugador->value
                ? 'Has ganado la partida.'
                : 'Ha ganado la máquina.',
        ]);
    }

    private function cerrarSiHayGanador(Partida $partida): void
    {
        $necesarias = $partida->victoriasNecesarias();

        foreach ([Resultado::Jugador, Resultado::Maquina] as $quien) {
            if ($partida->victoriasDe($quien) >= $necesarias) {
                $partida->update([
                    'estado' => Partida::FINALIZADA,
                    'ganador' => $quien->value,
                ]);

                return;
            }
        }
    }

    private function permitirAPropietario(Request $request, Partida $partida): void
    {
        abort_unless($partida->jugador_id === $request->user()->id, 403, 'Esta partida no es tuya.');
    }

    private function permitirAPropietarioOAdmin(Request $request, Partida $partida): void
    {
        abort_unless(
            $request->user()->esAdmin() || $partida->jugador_id === $request->user()->id,
            403,
            'Esta partida no es tuya.'
        );
    }
}
