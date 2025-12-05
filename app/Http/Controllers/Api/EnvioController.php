<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Envio;
use App\Models\Encuesta;
use App\Models\Pregunta;
use App\Models\Respuesta;
use App\Models\OpcionPregunta;
use Illuminate\Support\Facades\DB;

class EnvioController extends Controller
{
    /**
     * GET /api/envios
     * Filtros: encuesta_id, desde, hasta
     */
    public function index(Request $request)
    {
        $encuestaId = $request->get('encuesta_id');
        $desde      = $request->get('desde');
        $hasta      = $request->get('hasta');
        $aplicadorId = $request->get('aplicador_id');
        $perPage    = (int) $request->get('per_page', 15);

        $data = Envio::query()
            ->when($encuestaId, fn($q) => $q->where('encuesta_id', $encuestaId))
            ->when($desde, fn($q) => $q->whereDate('created_at', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('created_at', '<=', $hasta))
            ->when($aplicadorId, fn($q) => $q->where('aplicador_id', $aplicadorId))
            ->with([
                'encuesta.secciones.preguntas.opciones',
                'respuestas.opciones',
                'aplicador',
            ])
            ->latest('id')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json($data);
    }

    /**
     * POST /api/envios
     * Crea un nuevo envío.
     */
    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'encuesta_id'  => ['required', 'exists:encuestas,id'],
    //         'aplicador_id' => ['nullable', 'exists:usuarios,id'], // <-- importante: tabla usuarios
    //         'lat'          => ['nullable', 'numeric'],
    //         'lng'          => ['nullable', 'numeric'],
    //     ]);

    //     $encuesta = Encuesta::findOrFail($validated['encuesta_id']);
    //     if (!$encuesta->activa) {
    //         return response()->json(['message' => 'La encuesta no está activa.'], 422);
    //     }

    //     $envio = Envio::create($validated);

    //     $envio->load([
    //         'encuesta.secciones.preguntas.opciones',
    //         'respuestas.opciones',
    //     ]);

    //     return response()->json([
    //         'message' => 'Envío iniciado',
    //         'data'    => $envio,
    //     ], 201);
    // }


    // app/Http/Controllers/Api/EnvioController.php

    public function store(Request $request)
    {
        // 1) Validación del envío + respuestas (opcional)
        $data = $request->validate([
            'encuesta_id'               => ['required', 'exists:encuestas,id'],
            'aplicador_id'              => ['nullable', 'exists:usuarios,id'],
            'lat'                       => ['nullable', 'numeric'],
            'lng'                       => ['nullable', 'numeric'],

            // Si vienen respuestas en el mismo POST:
            'respuestas'                        => ['nullable', 'array', 'min:1'],
            'respuestas.*.pregunta_id'          => ['required_with:respuestas', 'exists:preguntas,id'],
            'respuestas.*.valor_texto'          => ['nullable', 'string'],
            'respuestas.*.valor_num'            => ['nullable', 'numeric'],
            'respuestas.*.valor_escala'         => ['nullable', 'integer'],
            'respuestas.*.opciones_ids'         => ['nullable', 'array'],
            'respuestas.*.opciones_ids.*'       => ['integer', 'exists:opcion_preguntas,id'],
        ]);

        // 2) Encuesta activa
        $encuesta = Encuesta::findOrFail($data['encuesta_id']);
        if (!$encuesta->activa) {
            return response()->json(['message' => 'La encuesta no está activa.'], 422);
        }

        // 3) Transacción: crear envio y guardar respuestas (si hay)
        $envio = DB::transaction(function () use ($data) {
            // 3.1) Crear envio
            /** @var \App\Models\Envio $envio */
            $envio = Envio::create([
                'encuesta_id'  => $data['encuesta_id'],
                'aplicador_id' => $data['aplicador_id'] ?? null,
                'lat'          => $data['lat'] ?? null,
                'lng'          => $data['lng'] ?? null,
            ]);

            // 3.2) Si no mandaron respuestas, devolver solo el envio creado
            if (empty($data['respuestas'])) {
                return $envio;
            }

            // 3.3) Validar pertenencia de preguntas a la encuesta (vía seccion->encuesta)
            $idsPreg = collect($data['respuestas'])->pluck('pregunta_id')->unique()->values();
            $preguntas = Pregunta::whereIn('id', $idsPreg)
                ->with('seccion.encuesta:id')
                ->get(['id', 'seccion_id', 'tipo', 'min', 'max']);

            // Mapa por id
            $byId = $preguntas->keyBy('id');

            // Rechazar si alguna pregunta no pertenece a la encuesta del envío
            foreach ($idsPreg as $pid) {
                $p = $byId->get($pid);
                if (!$p || (int)$p->seccion->encuesta->id !== (int)$envio->encuesta_id) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'respuestas' => ["La pregunta {$pid} no pertenece a la encuesta del envío."],
                    ]);
                }
            }

            // 3.4) Guardar respuestas + opciones
            foreach ($data['respuestas'] as $r) {
                $p = $byId[$r['pregunta_id']];

                // Si es escala, valida rango
                if ($p->tipo === 'scale' && array_key_exists('valor_escala', $r)) {
                    if ($p->min !== null && $r['valor_escala'] < $p->min) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'respuestas' => ['Valor fuera de rango (min)'],
                        ]);
                    }
                    if ($p->max !== null && $r['valor_escala'] > $p->max) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'respuestas' => ['Valor fuera de rango (max)'],
                        ]);
                    }
                }

                // upsert (una respuesta por pregunta/envío)
                $respuesta = Respuesta::updateOrCreate(
                    ['envio_id' => $envio->id, 'pregunta_id' => $p->id],
                    [
                        'valor_texto'  => $r['valor_texto']  ?? null,
                        'valor_num'    => $r['valor_num']    ?? null,
                        'valor_escala' => $r['valor_escala'] ?? null,
                    ]
                );

                // opciones seleccionadas
                if (isset($r['opciones_ids'])) {
                    $validIds = OpcionPregunta::where('pregunta_id', $p->id)
                        ->whereIn('id', $r['opciones_ids'])
                        ->pluck('id')
                        ->all();

                    $respuesta->opciones()->sync($validIds);
                }
            }

            return $envio;
        });

        // 4) Respuesta completa
        $envio->load(['encuesta.secciones.preguntas.opciones', 'respuestas.opciones', 'aplicador']);

        return response()->json([
            'message' => 'Envío creado' . (empty($data['respuestas']) ? '' : ' y respuestas registradas'),
            'data'    => $envio,
        ], 201);
    }

    /**
     * GET /api/envios/{envio}
     */
    public function show(Envio $envio)
    {
        $envio->load([
            'encuesta.secciones.preguntas.opciones',
            'respuestas.opciones',
            'aplicador',
        ]);

        return response()->json($envio);
    }

    /**
     * POST /api/envios/{envio}/respuestas
     * Guarda/actualiza un lote de respuestas.
     */
    public function saveRespuestas(Request $request, Envio $envio)
    {
        $data = $request->validate([
            'respuestas'                  => ['required', 'array', 'min:1'],
            'respuestas.*.pregunta_id'    => ['required', 'exists:preguntas,id'],
            'respuestas.*.valor_texto'    => ['nullable', 'string'],
            'respuestas.*.valor_num'      => ['nullable', 'numeric'],
            'respuestas.*.valor_escala'   => ['nullable', 'integer'],
            'respuestas.*.opciones_ids'   => ['nullable', 'array'],
            'respuestas.*.opciones_ids.*' => ['integer', 'exists:opcion_preguntas,id'],
        ]);

        // Asegurar pertenencia de preguntas a la encuesta del envío (vía seccion->encuesta)
        $preguntas = Pregunta::whereIn('id', collect($data['respuestas'])->pluck('pregunta_id'))
            ->with('seccion.encuesta:id')
            ->get(['id', 'seccion_id', 'tipo', 'min', 'max']);

        foreach ($preguntas as $p) {
            if ((int) $p->seccion->encuesta->id !== (int) $envio->encuesta_id) {
                return response()->json([
                    'message' => "La pregunta {$p->id} no pertenece a la encuesta del envío."
                ], 422);
            }
        }

        DB::transaction(function () use ($envio, $data, $preguntas) {
            $byId = $preguntas->keyBy('id');

            foreach ($data['respuestas'] as $r) {
                $p = $byId[$r['pregunta_id']];

                // Validación de escala (si aplica)
                if ($p->tipo === 'scale' && isset($r['valor_escala'])) {
                    if ($p->min !== null && $r['valor_escala'] < $p->min) {
                        throw new \Illuminate\Validation\ValidationException(
                            validator([], []),
                            response()->json(['message' => 'Valor fuera de rango (min)'], 422)
                        );
                    }
                    if ($p->max !== null && $r['valor_escala'] > $p->max) {
                        throw new \Illuminate\Validation\ValidationException(
                            validator([], []),
                            response()->json(['message' => 'Valor fuera de rango (max)'], 422)
                        );
                    }
                }

                // Upsert de la respuesta (una por pregunta/envío)
                $respuesta = Respuesta::updateOrCreate(
                    ['envio_id' => $envio->id, 'pregunta_id' => $p->id],
                    [
                        'valor_texto'  => $r['valor_texto'] ?? null,
                        'valor_num'    => $r['valor_num'] ?? null,
                        'valor_escala' => $r['valor_escala'] ?? null,
                    ]
                );

                // Opciones seleccionadas (single/multi)
                if (isset($r['opciones_ids'])) {
                    $validIds = OpcionPregunta::where('pregunta_id', $p->id)
                        ->whereIn('id', $r['opciones_ids'])
                        ->pluck('id')
                        ->all();

                    $respuesta->opciones()->sync($validIds);
                }
            }
        });

        $envio->load(['encuesta.secciones.preguntas.opciones', 'respuestas.opciones', 'aplicador']);

        return response()->json([
            'message' => 'Respuestas registradas',
            'data'    => $envio,
        ]);
    }

    /**
     * POST /api/envios/{envio}/finalizar
     * Verifica obligatorias. (No marca campo, porque no existe finalizado_en)
     */
    public function finalizar(Envio $envio)
    {
        // Preguntas obligatorias de la encuesta (vía seccion)
        $obligatorias = Pregunta::whereHas('seccion', function ($q) use ($envio) {
            $q->where('encuesta_id', $envio->encuesta_id);
        })
            ->where('obligatoria', true)
            ->pluck('id');

        $respondidas = Respuesta::where('envio_id', $envio->id)
            ->whereIn('pregunta_id', $obligatorias)
            ->pluck('pregunta_id')
            ->unique();

        $faltantes = $obligatorias->diff($respondidas);

        if ($faltantes->count() > 0) {
            return response()->json([
                'message'   => 'Faltan preguntas obligatorias por responder.',
                'faltantes' => $faltantes->values(),
            ], 422);
        }

        // No hay campo para marcar finalización; solo confirmamos OK.
        // Si quieres marcar estado, agrega una columna 'estado' o 'finalizado_en'.
        $envio->touch(); // actualiza updated_at para dejar rastro

        $envio->load(['encuesta.secciones.preguntas.opciones', 'respuestas.opciones', 'aplicador']);

        return response()->json([
            'message' => 'Envío validado como completo.',
            'data'    => $envio,
        ]);
    }

    /**
     * DELETE /api/envios/{envio}
     * Borrado lógico.
     */
    public function destroy(Envio $envio)
    {
        $envio->delete();

        return response()->json(['message' => 'Envío eliminado correctamente.']);
    }
    /**
     * Obtener detalles completos de envíos para exportación.
     * GET /api/envios/detalles
     */
    public function detalles(Request $request)
    {
        $encuestaId = $request->get('encuesta_id');
        $aplicadorId = $request->get('aplicador_id');
        $enviosIds = $request->get('envios_ids') ? explode(',', $request->get('envios_ids')) : null;

        if (!$encuestaId && !$enviosIds) {
            return response()->json(['message' => 'Debe especificar una encuesta o IDs de envíos'], 400);
        }

        $query = Envio::query();

        // Filtrar por encuesta
        if ($encuestaId) {
            $query->where('encuesta_id', $encuestaId);
        }

        // Filtrar por IDs específicos
        if ($enviosIds) {
            $query->whereIn('id', $enviosIds);
        }

        // Filtrar por aplicador
        if ($aplicadorId) {
            $query->where('aplicador_id', $aplicadorId);
        }

        // Cargar relaciones necesarias para la exportación
        $query->with([
            'encuesta:id,titulo',
            'aplicador:id,nombres,apellidos,usuario',
            'respuestas.pregunta:id,enunciado,tipo', // Usar 'enunciado' en lugar de 'texto'
            'respuestas.opciones:id,texto'
        ]);

        $envios = $query->get();

        return response()->json([
            'data' => $envios
        ]);
    }
}
