<?php

namespace App\Http\Controllers;

use App\Enums\Movimiento;
use Illuminate\Http\JsonResponse;

class MovimientoController extends Controller
{
    public function index(): JsonResponse
    {
        $movimientos = array_map(
            fn (Movimiento $m) => ['nombre' => $m->value, 'vence_a' => $m->vencea()->value],
            Movimiento::cases()
        );

        return response()->json($movimientos);
    }
}
