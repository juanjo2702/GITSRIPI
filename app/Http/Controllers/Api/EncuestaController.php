<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Encuesta;
use App\Models\Proyecto;
use Illuminate\Support\Facades\DB;


class EncuestaController extends Controller
{
    /**
     * Listar encuestas.
     * GET /api/encuestas
     */
    public function index(Request $request)
    {
        $q          = $request->get('q');
        $proyectoId = $request->get('proyecto_id');
        $perPage    = (int) $request->get('per_page', 15);

        $encuestas = Encuesta::query()
            ->when(
                $q,
                fn($qq) =>
                $qq->where(function ($w) use ($q) {
                    $w->where('titulo', 'like', "%{$q}%")
                        ->orWhere('descripcion', 'like', "%{$q}%");
                })
            )
            ->when($proyectoId, fn($qq) => $qq->where('proyecto_id', $proyectoId))
            ->with([
                'proyecto:id,titulo',
                'creador:id',
                'secciones' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
                'secciones.preguntas' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
                'secciones.preguntas.opciones' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
            ])
            ->latest('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($encuestas);
    }

    /**
     * Crear una encuesta nueva.
     * POST /api/encuestas
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'proyecto_id' => 'nullable|exists:proyectos,id',
            'creador_id'  => 'required|exists:usuarios,id',
            'titulo'      => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'fechaInicio' => 'date',
            'fechaFinal' => 'date',
            'activa'      => 'boolean',
            'secciones'   => 'nullable|array',
            'secciones.*.titulo' => 'required|string|max:255',
            'secciones.*.preguntas' => 'nullable|array',
            'secciones.*.preguntas.*.enunciado' => 'required|string|max:500',
            'secciones.*.preguntas.*.tipo' => 'required|in:text,number,single,multi,scale,date,matrix',
            'secciones.*.preguntas.*.obligatoria' => 'boolean',
            'secciones.*.preguntas.*.orden' => 'integer',
            'secciones.*.preguntas.*.min' => 'nullable|integer',
            'secciones.*.preguntas.*.max' => 'nullable|integer',
            'secciones.*.preguntas.*.configuracion' => 'nullable|array', // Para filas de matriz
            'secciones.*.preguntas.*.opciones' => 'nullable|array',
            'secciones.*.preguntas.*.opciones.*.texto' => 'required|string|max:255',
            'secciones.*.preguntas.*.opciones.*.valor' => 'nullable|integer',
        ]);

        // Transacción para consistencia
        return DB::transaction(function () use ($validated) {
            // 1️⃣ Crear encuesta
            $encuesta = Encuesta::create([
                'proyecto_id' => $validated['proyecto_id'] ?? null,
                'creador_id'  => $validated['creador_id'],
                'titulo'      => $validated['titulo'],
                'fechaInicio' => $validated['fechaInicio'],
                'fechaFinal'  => $validated['fechaFinal'],
                'descripcion' => $validated['descripcion'] ?? null,
                'activa'      => $validated['activa'] ?? true,
            ]);

            // 2️⃣ Crear secciones, preguntas y opciones
            if (!empty($validated['secciones'])) {
                foreach ($validated['secciones'] as $secIndex => $secData) {
                    $seccion = $encuesta->secciones()->create([
                        'titulo' => $secData['titulo'],
                        'orden'  => $secIndex + 1, // Asignar orden secuencial para secciones
                    ]);

                    if (!empty($secData['preguntas'])) {
                        foreach ($secData['preguntas'] as $pregIndex => $pregData) {
                            // Debug: log configuracion for matrix questions
                            if ($pregData['tipo'] === 'matrix') {
                                \Log::info('Matrix question data:', [
                                    'configuracion' => $pregData['configuracion'] ?? null,
                                    'opciones' => $pregData['opciones'] ?? null
                                ]);
                            }

                            $pregunta = $seccion->preguntas()->create([
                                'enunciado'   => $pregData['enunciado'],
                                'tipo'        => $pregData['tipo'],
                                'obligatoria' => $pregData['obligatoria'] ?? false,
                                'orden'       => $pregIndex + 1, // Asignar orden secuencial para preguntas dentro de cada sección
                                'estado'      => true,
                                'min'         => $pregData['tipo'] === 'scale' ? ($pregData['min'] ?? 0) : null,
                                'max'         => $pregData['tipo'] === 'scale' ? ($pregData['max'] ?? 10) : null,
                                'configuracion' => $pregData['tipo'] === 'matrix' ? json_encode($pregData['configuracion'] ?? []) : null,
                            ]);

                            if (!empty($pregData['opciones'])) {
                                foreach ($pregData['opciones'] as $opcIndex => $opcData) {
                                    $pregunta->opciones()->create([
                                        'texto' => $opcData['texto'],
                                        'valor' => $opcData['valor'] ?? null,
                                        'orden' => $opcIndex + 1, // Asignar orden secuencial para opciones
                                    ]);
                                }
                            }
                        }
                    }
                }
            }

            return response()->json([
                'message' => 'Encuesta creada correctamente',
                'data' => $encuesta->load([
                    'proyecto:id,titulo',
                    'creador:id,nombres,apellidos,usuario',
                    'secciones' => function ($query) {
                        $query->orderBy('orden', 'asc');
                    },
                    'secciones.preguntas' => function ($query) {
                        $query->orderBy('orden', 'asc');
                    },
                    'secciones.preguntas.opciones' => function ($query) {
                        $query->orderBy('orden', 'asc');
                    },
                ]),
            ], 201);
        });
    }

    /**
     * Mostrar una encuesta específica.
     * GET /api/encuestas/{id}
     */
    public function show(Encuesta $encuesta)
    {
        $encuesta->load([
            'proyecto:id,titulo',
            'creador:id,nombres,apellidos,usuario',
            'secciones' => function ($query) {
                $query->orderBy('orden', 'asc');
            },
            'secciones.preguntas' => function ($query) {
                $query->orderBy('orden', 'asc');
            },
            'secciones.preguntas.opciones' => function ($query) {
                $query->orderBy('orden', 'asc');
            },
        ]);
        return response()->json($encuesta);
    }

    /**
     * Actualizar encuesta.
     * PUT /api/encuestas/{id}
     */
    public function update(Request $request, Encuesta $encuesta)
    {
        $validated = $request->validate([
            'titulo'      => 'sometimes|required|string|max:255',
            'descripcion' => 'sometimes|nullable|string',
            'fechaInicio' => 'date',
            'fechaFinal'  => 'date',
            'activa'      => 'sometimes|boolean',
        ]);

        $encuesta->update($validated);

        return response()->json([
            'message' => 'Encuesta actualizada correctamente',
            'data'    => $encuesta->fresh()->load(['proyecto:id,titulo', 'creador:id,name,email']),
        ]);
    }

    /**
     * Eliminar (borrado lógico) una encuesta.
     * DELETE /api/encuestas/{id}
     */
    public function destroy(Encuesta $encuesta)
    {
        $encuesta->delete();
        return response()->json(['message' => 'Encuesta eliminada correctamente']);
    }

    /**
     * Publicar encuesta (activar).
     * POST /api/encuestas/{encuesta}/publicar
     */
    public function publicar(Encuesta $encuesta)
    {
        $encuesta->update(['activa' => true]);
        return response()->json(['message' => 'Encuesta publicada', 'data' => $encuesta]);
    }

    /**
     * Duplicar encuesta (clonar).
     * POST /api/encuestas/{encuesta}/duplicar
     */
    public function duplicar(Encuesta $encuesta)
    {
        $nueva = $encuesta->replicate();
        $nueva->titulo = $encuesta->titulo . ' (Copia)';
        $nueva->save();

        // Copiar secciones y preguntas manteniendo el orden
        foreach ($encuesta->secciones()->orderBy('orden', 'asc')->get() as $secIndex => $sec) {
            $nuevaSec = $sec->replicate();
            $nuevaSec->encuesta_id = $nueva->id;
            $nuevaSec->orden = $secIndex + 1; // Mantener orden de secciones
            $nuevaSec->save();

            foreach ($sec->preguntas()->orderBy('orden', 'asc')->get() as $pregIndex => $preg) {
                $nuevaPreg = $preg->replicate();
                $nuevaPreg->seccion_id = $nuevaSec->id;
                $nuevaPreg->orden = $pregIndex + 1; // Mantener orden de preguntas
                $nuevaPreg->save();

                foreach ($preg->opciones()->orderBy('orden', 'asc')->get() as $optIndex => $opt) {
                    $nuevaOpt = $opt->replicate();
                    $nuevaOpt->pregunta_id = $nuevaPreg->id;
                    $nuevaOpt->orden = $optIndex + 1; // Mantener orden de opciones
                    $nuevaOpt->save();
                }
            }
        }

        return response()->json([
            'message' => 'Encuesta duplicada correctamente',
            'data'    => $nueva->load([
                'secciones' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
                'secciones.preguntas' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
                'secciones.preguntas.opciones' => function ($query) {
                    $query->orderBy('orden', 'asc');
                },
            ]),
        ], 201);
    }
    /**
     * Obtener encuestas disponibles para análisis según el rol.
     * GET /api/encuestas/disponibles-analisis
     */
    public function disponiblesAnalisis(Request $request)
    {
        $aplicadorId = $request->get('aplicador_id');
        $responsableId = $request->get('responsable_id');

        $query = Encuesta::query();

        // Filtrar por aplicador (para encuestadores y académicos)
        if ($aplicadorId) {
            $query->whereHas('asignaciones', function ($q) use ($aplicadorId) {
                $q->where('usuario_id', $aplicadorId);
            });
        }

        // Filtrar por responsable (para supervisores)
        if ($responsableId) {
            $query->whereHas('proyecto', function ($q) use ($responsableId) {
                $q->where('responsable_id', $responsableId);
            });
        }

        $encuestas = $query->with('proyecto:id,titulo,responsable_id')->get();

        return response()->json([
            'data' => $encuestas
        ]);
    }
}
