<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RondaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'jugador' => $this->movimiento_jugador,
            'maquina' => $this->movimiento_maquina,
            'resultado' => $this->resultado,
        ];
    }
}
