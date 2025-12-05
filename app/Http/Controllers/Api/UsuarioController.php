<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class UsuarioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Usuario::query()->with('rol');

        // Filtros
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('usuario', 'like', "%$search%")
                    ->orWhere('nombres', 'like', "%$search%")
                    ->orWhere('apellidos', 'like', "%$search%");
            });
        }

        // Excluir administradores
        if ($request->has('exclude_admin') && $request->exclude_admin) {
            $query->where('rol_id', '!=', 1);
        }

        if ($request->has('role')) {
            $query->where('rol_id', $request->role);
        }

        if ($request->has('status')) {
            $query->where('estado', $request->status);
        }

        // Ordenamiento
        $sortBy = $request->sortBy ?? 'created_at';
        $sortDesc = $request->sortDesc ? 'desc' : 'asc';
        $query->orderBy($sortBy, $sortDesc);

        // Paginación
        $perPage = $request->perPage ?? 10;

        return $query->paginate($perPage);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validación
        $validatedData = $request->validate([
            'rol_id' => 'required|exists:rols,id',
            'nombres' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'apellidos' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'usuario' => 'required|string|max:255|unique:usuarios',
            'password' => 'required|string|min:6',
            'estado' => 'boolean',
            'sus_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        // Convertir a mayúsculas
        $validatedData['nombres'] = strtoupper($validatedData['nombres']);
        $validatedData['apellidos'] = strtoupper($validatedData['apellidos']);

        // Encriptar contraseña
        $validatedData['password'] = Hash::make($validatedData['password']);

        // Manejar el archivo SUS si existe
        if ($request->hasFile('sus_file')) {
            $file = $request->file('sus_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            // Guardar en el directorio correcto usando el disco 'public'
            $file->storeAs('sus', $filename, 'public');
            $validatedData['sus'] = $filename;
        }

        // Crear usuario
        $usuario = Usuario::create($validatedData);

        // Cargar relación
        $usuario->load('rol');

        return response()->json([
            'message' => 'Usuario creado correctamente',
            'data' => $usuario
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Usuario $usuario)
    {
        $usuario->load('rol');
        return $usuario;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Usuario $usuario)
    {
        // Validación
        $validatedData = $request->validate([
            'rol_id' => 'required|exists:rols,id',
            'nombres' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'apellidos' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'usuario' => [
                'required',
                'string',
                'max:255',
                Rule::unique('usuarios')->ignore($usuario->id)
            ],
            'estado' => 'boolean',
            'sus_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120'
        ]);

        // Convertir a mayúsculas
        $validatedData['nombres'] = strtoupper($validatedData['nombres']);
        $validatedData['apellidos'] = strtoupper($validatedData['apellidos']);

        // Manejar el archivo SUS si existe
        if ($request->hasFile('sus_file')) {
            // Eliminar archivo anterior si existe
            if ($usuario->sus) {
                Storage::disk('public')->delete('sus/' . $usuario->sus);
            }

            $file = $request->file('sus_file');
            $filename = time() . '_' . $file->getClientOriginalName();
            // Usar la misma ubicación estandarizada
            $file->storeAs('sus', $filename, 'public');
            $validatedData['sus'] = $filename;
        }

        // Actualizar usuario
        $usuario->update($validatedData);

        // Cargar relación
        $usuario->load('rol');

        return response()->json([
            'message' => 'Usuario actualizado correctamente',
            'data' => $usuario
        ]);
    }

    /**
     * Toggle user status.
     */
    public function toggleStatus(Usuario $usuario)
    {
        // Cambiar el estado del usuario (de activo a inactivo o viceversa)
        $usuario->estado = !$usuario->estado;
        $usuario->save();

        $statusText = $usuario->estado ? 'activado' : 'desactivado';

        return response()->json([
            'message' => "Usuario $statusText correctamente",
            'data' => $usuario
        ]);
    }

    /**
     * Download the SUS document.
     */
    public function downloadSusDocument($filename)
    {
        $path = Storage::disk('public')->path('sus/' . $filename);

        if (!file_exists($path)) {
            return response()->json([
                'message' => 'Archivo no encontrado'
            ], 404);
        }

        return response()->download($path);
    }

    /**
     * Display a public document.
     */
    public function showPublicDocument($filename)
    {
        $path = Storage::disk('public')->path('sus/' . $filename);

        if (!file_exists($path)) {
            return response()->json([
                'message' => 'Archivo no encontrado'
            ], 404);
        }

        $mimeType = mime_content_type($path);

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    }

    public function verDocumentoFirmado($filename, $hash)
    {
        // Verificar firma simple (hash del nombre + fecha)
        $hashEsperado = md5($filename . date('Y-m-d') . config('app.key'));

        if ($hash !== $hashEsperado) {
            return response()->json(['message' => 'URL inválida'], 403);
        }

        $path = Storage::disk('public')->path('sus/' . $filename);

        if (!file_exists($path)) {
            return response()->json(['message' => 'Archivo no encontrado'], 404);
        }

        $mimeType = mime_content_type($path);

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    }

    public function verSusDocumentoPublico($filename)
    {
        // Ruta directa al archivo
        $path = Storage::disk('public')->path('sus/' . $filename);

        if (!file_exists($path)) {
            return response()->json([
                'message' => 'Archivo no encontrado'
            ], 404);
        }

        // Determinar el tipo MIME
        $mimeType = mime_content_type($path);

        // Devolver el archivo
        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $filename . '"'
        ]);
    }
    /**
     * Obtener aplicadores asignados a una encuesta.
     * GET /api/aplicadores-por-encuesta
     */
    public function aplicadoresPorEncuesta(Request $request)
    {
        $encuestaId = $request->get('encuesta_id');
        $responsableId = $request->get('responsable_id');

        if (!$encuestaId) {
            return response()->json(['message' => 'Debe especificar una encuesta'], 400);
        }

        $query = Usuario::query()
            ->whereHas('asignaciones', function ($q) use ($encuestaId) {
                $q->where('encuesta_id', $encuestaId);
            })
            ->with(['asignaciones' => function ($q) use ($encuestaId) {
                $q->where('encuesta_id', $encuestaId);
            }]);

        // Si se especifica un responsable, filtrar por proyectos que supervisa
        if ($responsableId) {
            $query->whereHas('asignaciones.encuesta.proyecto', function ($q) use ($responsableId) {
                $q->where('responsable_id', $responsableId);
            });
        }

        $aplicadores = $query->get()->map(function ($usuario) {
            $asignacion = $usuario->asignaciones->first();
            return [
                'id' => $usuario->id,
                'nombres' => $usuario->nombres,
                'apellidos' => $usuario->apellidos,
                'usuario' => $usuario->usuario,
                'objetivo' => $asignacion ? $asignacion->objetivo : 0
            ];
        });

        return response()->json([
            'data' => $aplicadores
        ]);
    }

    /**
     * Get all users in the system (Superadmin only).
     * GET /api/superadmin/users
     */
    public function getAllUsers(Request $request)
    {
        // Verificar que el usuario sea Superadmin (rol_id = 5)
        if (!$request->user() || $request->user()->rol_id !== 5) {
            return response()->json([
                'message' => 'No autorizado. Solo Superadmin puede acceder.'
            ], 403);
        }

        $query = Usuario::query()->with('rol');

        // Filtros opcionales
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('usuario', 'like', "%$search%")
                    ->orWhere('nombres', 'like', "%$search%")
                    ->orWhere('apellidos', 'like', "%$search%");
            });
        }

        if ($request->has('rol_id')) {
            $query->where('rol_id', $request->rol_id);
        }

        // Ordenamiento
        $sortBy = $request->sortBy ?? 'created_at';
        $sortDesc = $request->sortDesc ? 'desc' : 'asc';
        $query->orderBy($sortBy, $sortDesc);

        // Paginación
        $perPage = $request->perPage ?? 15;

        return $query->paginate($perPage);
    }

    /**
     * Create a new Admin user (Superadmin only).
     * POST /api/superadmin/users/admin
     */
    public function createAdminUser(Request $request)
    {
        // Verificar que el usuario sea Superadmin (rol_id = 5)
        if (!$request->user() || $request->user()->rol_id !== 5) {
            return response()->json([
                'message' => 'No autorizado. Solo Superadmin puede crear usuarios Admin.'
            ], 403);
        }

        // Validación
        $validatedData = $request->validate([
            'nombres' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'apellidos' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-záéíóúÁÉÍÓÚñÑ\s]+$/'
            ],
            'usuario' => 'required|string|max:255|unique:usuarios',
        ]);

        // Convertir a mayúsculas
        $validatedData['nombres'] = strtoupper($validatedData['nombres']);
        $validatedData['apellidos'] = strtoupper($validatedData['apellidos']);

        // Establecer rol como Admin
        $validatedData['rol_id'] = 1;

        // La contraseña es la cédula (campo usuario)
        $validatedData['password'] = Hash::make($validatedData['usuario']);

        // Estado activo por defecto
        $validatedData['estado'] = true;

        // password_changed_at se deja null para forzar cambio de contraseña
        $validatedData['password_changed_at'] = null;

        // Crear usuario
        $usuario = Usuario::create($validatedData);

        // Cargar relación
        $usuario->load('rol');

        return response()->json([
            'message' => 'Usuario Admin creado correctamente. La contraseña es su cédula.',
            'data' => $usuario
        ], 201);
    }

    /**
     * Reset user password to their cedula (Superadmin only).
     * POST /api/superadmin/users/{usuario}/reset-password
     */
    public function resetPassword(Request $request, Usuario $usuario)
    {
        // Verificar que el usuario sea Superadmin (rol_id = 5)
        if (!$request->user() || $request->user()->rol_id !== 5) {
            return response()->json([
                'message' => 'No autorizado. Solo Superadmin puede restablecer contraseñas.'
            ], 403);
        }

        // Restablecer la contraseña al valor del campo 'usuario' (cédula)
        $usuario->password = Hash::make($usuario->usuario);

        // Establecer password_changed_at a null para forzar cambio de contraseña
        $usuario->password_changed_at = null;

        $usuario->save();

        return response()->json([
            'message' => 'Contraseña restablecida correctamente. La nueva contraseña es la cédula del usuario.',
            'data' => $usuario
        ]);
    }
}
