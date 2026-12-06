<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\JugadorController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\PartidaController;
use App\Http\Controllers\RankingController;
use Illuminate\Support\Facades\Route;

Route::post('/registro', [AuthController::class, 'registro']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/movimientos', [MovimientoController::class, 'index']);
Route::get('/ranking', [RankingController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/perfil', [AuthController::class, 'perfil']);

    Route::get('/jugadores', [JugadorController::class, 'index']);
    Route::get('/jugadores/{jugador}', [JugadorController::class, 'show']);
    Route::put('/jugadores/{jugador}', [JugadorController::class, 'update']);
    Route::delete('/jugadores/{jugador}', [JugadorController::class, 'destroy']);

    Route::get('/partidas', [PartidaController::class, 'index']);
    Route::post('/partidas', [PartidaController::class, 'store']);
    Route::get('/partidas/{partida}', [PartidaController::class, 'show']);
    Route::post('/partidas/{partida}/movimientos', [PartidaController::class, 'jugar']);
    Route::get('/partidas/{partida}/ganador', [PartidaController::class, 'ganador']);
});
