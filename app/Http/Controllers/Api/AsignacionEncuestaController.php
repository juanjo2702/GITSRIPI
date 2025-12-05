<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AsignacionEncuesta;
use App\Models\Encuesta;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsignacionEncuestaController extends Controller
{
    /**
     * GET /api/asignaciones
     * Filtros: encuesta_id, usuario_id, vigentes=1 (entre fechas)
     */
    public function index(Request $request)
    {
        $encuestaId = $request->get('encuesta_id');
        $userId     = $request->get('usuario_id');
        $vigentes   = (int) $request->get('vigentes', 0);
        $perPage    = (int) $request->get('per_page', 15);

        $data = AsignacionEncuesta::query()
            ->when($encuestaId, fn($q) => $q->where('encuesta_id', $encuestaId))
            ->when($userId, fn($q) => $q->where('usuario_id', $userId))
            ->when($vigentes === 1, function ($q) {
                $today = now()->toDateString();
                $q->where(function ($w) use ($today) {
                    // Lógica para filtrar por vigentes si se necesita
                });
            })
            ->with([
                'encuesta:id,titulo,proyecto_id',
                'usuario:id,nombres,apellidos,usuario',
            ])
            ->latest('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($data);
    }

    /**
     * POST /api/asignaciones
     * Crea una asignación (encuesta_id + usuario_id) con objetivo (cantidad de encuestas a completar).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'encuesta_id' => ['required','exists:encuestas,id'],
            'usuario_id'  => ['required','exists:usuarios,id'],
            'objetivo'    => ['nullable','integer','min:1'],
            'estado'      => ['nullable','boolean'],
        ]);

        // Asignar valores predeterminados
        if (!isset($validated['objetivo'])) {
            $validated['objetivo'] = 1; // Por defecto 1 encuesta
        }

        if (!isset($validated['estado'])) {
            $validated['estado'] = true; // Por defecto activa
        }

        // Verificar que no exista duplicado
        $exists = AsignacionEncuesta::where('encuesta_id', $validated['encuesta_id'])
            ->where('usuario_id', $validated['usuario_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'La encuesta ya está asignada a este usuario.',
            ], 422);
        }

        // Validar que la encuesta esté activa
        $encuesta = Encuesta::find($validated['encuesta_id']);
        if (!$encuesta->activa) {
            return response()->json([
                'message' => 'La encuesta no está publicada/activa.',
            ], 422);
        }

        $asignacion = AsignacionEncuesta::create($validated);

        return response()->json([
            'message' => 'Asignación creada correctamente',
            'data'    => $asignacion->load(['encuesta:id,titulo', 'usuario:id,nombres,apellidos,usuario']),
        ], 201);
    }

    /**
     * PUT /api/asignaciones/{asignacion}
     * Actualizar una asignación (principalmente para modificar el objetivo).
     */
    public function update(Request $request, AsignacionEncuesta $asignacion)
    {
        $validated = $request->validate([
            'objetivo' => ['required','integer','min:1'],
            'estado'   => ['sometimes','boolean'],
        ]);

        $asignacion->update($validated);

        return response()->json([
            'message' => 'Asignación actualizada correctamente',
            'data'    => $asignacion->fresh()->load(['encuesta:id,titulo', 'usuario:id,nombres,apellidos,usuario']),
        ]);
    }

    /**
     * DELETE /api/asignaciones/{asignacion}
     * Elimina la asignación (desasignar).
     */
    public function destroy(AsignacionEncuesta $asignacion)
    {
        $asignacion->delete();

        return response()->json([
            'message' => 'Asignación eliminada correctamente',
        ]);
    }
}
