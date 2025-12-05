<?php

use App\Http\Controllers\Api\AsignacionEncuestaController;
use App\Http\Controllers\Api\EncuestaController;
use App\Http\Controllers\Api\EnvioController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProyectoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UsuarioController;
use App\Http\Controllers\Api\RespuestaController;

// Rutas públicas (no requieren autenticación)
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('public-documents/{filename}', [UsuarioController::class, 'showPublicDocument']);
// NUEVA RUTA PÚBLICA PARA DOCUMENTOS SUS
Route::get('doc-firmado/{filename}/{hash}', [UsuarioController::class, 'verDocumentoFirmado']);
Route::get('ver-sus/{filename}', [UsuarioController::class, 'verSusDocumentoPublico']);
// Rutas protegidas (requieren autenticación)
Route::middleware('auth:sanctum')->group(function () {
    // Autenticación
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'me']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // Usuarios
    Route::apiResource('usuarios', UsuarioController::class);
    Route::post('usuarios/{usuario}/toggle-status', [UsuarioController::class, 'toggleStatus']);
    // Documentos - Nuevas rutas estandarizadas
    Route::get('documentos-sus/{filename}', [UsuarioController::class, 'showSusDocument']);
    Route::get('descargar-sus/{filename}', [UsuarioController::class, 'downloadSusDocument']);

    // Proyectos
    Route::apiResource('proyectos', ProyectoController::class);

        Route::get('encuestas/disponibles-analisis', [EncuestaController::class, 'disponiblesAnalisis']);
    // Encuestas
    Route::apiResource('encuestas', EncuestaController::class);
    Route::post('encuestas/{encuesta}/publicar', [EncuestaController::class, 'publicar']);
    Route::post('encuestas/{encuesta}/duplicar', [EncuestaController::class, 'duplicar']);

    // Asignaciones
    Route::get('asignaciones', [AsignacionEncuestaController::class, 'index']);
    Route::post('asignaciones', [AsignacionEncuestaController::class, 'store']);
    Route::put('asignaciones/{asignacion}', [AsignacionEncuestaController::class, 'update']);
    Route::delete('asignaciones/{asignacion}', [AsignacionEncuestaController::class, 'destroy']);

    // Envíos
    Route::get('envios', [EnvioController::class, 'index']);
    Route::post('envios', [EnvioController::class, 'store']);
    Route::get('envios/{envio}', [EnvioController::class, 'show']);
    Route::delete('envios/{envio}', [EnvioController::class, 'destroy']);
    // Rutas para estadísticas
    Route::get('respuestas', [RespuestaController::class, 'index']);
    Route::get('aplicadores-por-encuesta', [UsuarioController::class, 'aplicadoresPorEncuesta']);
    Route::get('envios/detalles', [EnvioController::class, 'detalles']);

    // Rutas exclusivas para Superadmin
    Route::get('superadmin/users', [UsuarioController::class, 'getAllUsers']);
    Route::post('superadmin/users/admin', [UsuarioController::class, 'createAdminUser']);
    Route::post('superadmin/users/{usuario}/reset-password', [UsuarioController::class, 'resetPassword']);
});
