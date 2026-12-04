<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EstudianteApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthApiController::class, 'logout']);
        Route::get('me', [AuthApiController::class, 'me']);
        Route::get('web-link', [\App\Http\Controllers\Api\WebLinkController::class, 'link']);

        // Lector QR nativo de la app: reutiliza la misma logica de registro de la web.
        Route::post('qr/personal/scan', [\App\Http\Controllers\Secretaria\AsistenciaDocenteController::class, 'scan'])
            ->middleware('role:Secretaria|SuperAdmin|Director');
        Route::post('qr/alumnos/scan', [\App\Http\Controllers\Docente\AsistenciaController::class, 'scan'])
            ->middleware('role:Docente');

        Route::prefix('admin')->middleware('role:SuperAdmin|Director|Administracion')->group(function () {
            Route::get('resumen', [AdminApiController::class, 'resumen']);
            Route::get('filtros', [AdminApiController::class, 'filtros']);
            Route::get('usuarios', [AdminApiController::class, 'usuarios']);
            Route::get('anios', [AdminApiController::class, 'anios']);
            Route::get('cursos', [AdminApiController::class, 'cursos']);
            Route::get('secciones', [AdminApiController::class, 'secciones']);
            Route::get('matriculas', [AdminApiController::class, 'matriculas']);
            Route::get('finanzas', [AdminApiController::class, 'finanzas']);
        });

        Route::prefix('estudiante')->group(function () {
            Route::get('resumen', [EstudianteApiController::class, 'resumen']);
            Route::get('notas', [EstudianteApiController::class, 'notas']);
            Route::get('deudas', [EstudianteApiController::class, 'deudas']);
            Route::get('asistencias', [EstudianteApiController::class, 'asistencias']);
        });
    });
});
