<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Proyecto;

class ProyectoController extends Controller
{
    /**
     * Listar todos los proyectos con filtros opcionales.
     * GET /api/proyectos
     */
    public function index(Request $request)
    {
        $q      = $request->get('q');
        $respId = $request->get('responsable_id');
        $fi     = $request->get('desde');
        $ff     = $request->get('hasta');
        $perPage = (int) $request->get('per_page', 15);

        $data = Proyecto::query()
            ->when($q, fn($qq) =>
                $qq->where('titulo', 'like', "%{$q}%")
                   ->orWhere('descripcion', 'like', "%{$q}%")
            )
            ->when($respId, fn($qq) => $qq->where('responsable_id', $respId))
            ->when($fi, fn($qq) => $qq->whereDate('fecha_inicio', '>=', $fi))
            ->when($ff, fn($qq) => $qq->whereDate('fecha_fin', '<=', $ff))
            ->with(['responsable:id'])
            ->latest('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($data);
    }

    /**
     * Crear un nuevo proyecto.
     * POST /api/proyectos
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo'         => 'required|string|max:255',
            'descripcion'    => 'nullable|string',
            'fecha_inicio'   => 'nullable|date',
            'fecha_fin'      => 'nullable|date|after_or_equal:fecha_inicio',
            'responsable_id' => 'nullable|exists:usuarios,id',  // Cambiado de users a usuarios
        ]);

        $proyecto = Proyecto::create($validated);

        return response()->json([
            'message' => 'Proyecto creado correctamente',
            'data'    => $proyecto->load('responsable:id'),
        ], 201);
    }

    /**
     * Mostrar detalle de un proyecto.
     * GET /api/proyectos/{id}
     */
    public function show(Proyecto $proyecto)
    {
        $proyecto->load(['responsable:id']);
        return response()->json($proyecto);
    }

    /**
     * Actualizar un proyecto existente.
     * PUT /api/proyectos/{id}
     */
    public function update(Request $request, Proyecto $proyecto)
    {
        $validated = $request->validate([
            'titulo'         => 'sometimes|required|string|max:255',
            'descripcion'    => 'sometimes|nullable|string',
            'fecha_inicio'   => 'sometimes|nullable|date',
            'fecha_fin'      => 'sometimes|nullable|date|after_or_equal:fecha_inicio',
            'responsable_id' => 'sometimes|nullable|exists:usuarios,id',  // Cambiado de users a usuarios
        ]);

        $proyecto->update($validated);

        return response()->json([
            'message' => 'Proyecto actualizado correctamente',
            'data'    => $proyecto->fresh()->load('responsable:id'),
        ]);
    }

    /**
     * Eliminar (borrado lógico) un proyecto.
     * DELETE /api/proyectos/{id}
     */
    public function destroy(Proyecto $proyecto)
    {
        $proyecto->delete();

        return response()->json([
            'message' => 'Proyecto eliminado correctamente',
        ]);
    }
}
