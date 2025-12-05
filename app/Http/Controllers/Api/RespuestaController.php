<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Respuesta;
use Illuminate\Http\Request;

class RespuestaController extends Controller
{
    /**
     * Obtener respuestas de una encuesta.
     * GET /api/respuestas
     */

    public function index(Request $request)
    {
        $encuestaId = $request->get('encuesta_id');
        $aplicadorId = $request->get('aplicador_id');

        if (!$encuestaId) {
            return response()->json(['message' => 'Debe especificar una encuesta'], 400);
        }

        $query = Respuesta::query()
            ->whereHas('pregunta.seccion', function ($q) use ($encuestaId) {
                $q->where('encuesta_id', $encuestaId);
            })
            ->with([
                'pregunta:id,enunciado,tipo,seccion_id', // Usar 'enunciado' en lugar de 'texto'
                'opciones:id,texto,pregunta_id',
                'envio:id,aplicador_id,created_at,encuesta_id'
            ]);

        // Filtrar por aplicador si se especifica
        if ($aplicadorId) {
            $query->whereHas('envio', function ($q) use ($aplicadorId) {
                $q->where('aplicador_id', $aplicadorId);
            });
        }

        $respuestas = $query->get();

        return response()->json([
            'data' => $respuestas
        ]);
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Respuesta $respuesta)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Respuesta $respuesta)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Respuesta $respuesta)
    {
        //
    }
}
