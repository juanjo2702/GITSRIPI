<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Proyecto;
use App\Models\Encuesta;
use App\Models\Seccion;
use App\Models\Pregunta;
use App\Models\OpcionPregunta;
use App\Models\Envio;
use App\Models\Respuesta;
use App\Models\Rol;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Crear usuario administrador si no existe
        Rol::create(
            [
                'nombre' => 'Administrador',
                'descripcion' => 'Acceso total.',
            ]
        );
        Rol::create(
            [
                'nombre' => 'Responsable',
                'descripcion' => 'Gestión de sus proyectos asignados.',
            ]
        );
        Rol::create(
            [
                'nombre' => 'Investigador',
                'descripcion' => 'Aplicación de encuestas en sus proyectos asignados.',
            ]
        );
        Rol::create(
            [
                'nombre' => 'Academico',
                'descripcion' => 'Estudiante con permisos para crear, gestionar y aplicar encuestas.',
            ]
        );
        Rol::create(
            [
                'nombre' => 'Superadmin',
                'descripcion' => 'Gestiona nuevos usuarios admin y funcionalidades exclusivas.',
            ]
        );
        $admin = Usuario::firstOrCreate(
            ['usuario' => 'admin'],
            [
                'rol_id' => 1, // ajusta según exista
                'nombres' => 'Admin',
                'apellidos' => 'General',
                'password' => bcrypt('password'),
                'estado' => true,
            ]
        );

        // Crear 3 proyectos con 1 encuesta cada uno
        for ($i = 1; $i <= 3; $i++) {
            $proyecto = Proyecto::create([
                'titulo' => "Proyecto de Investigación $i",
                'descripcion' => "Descripción del proyecto $i",
                'fecha_inicio' => now()->subMonths(2),
                'fecha_fin' => now()->addMonths(3),
                'responsable_id' => $admin->id,
            ]);

            // Crear encuesta para el proyecto
            $encuesta = Encuesta::create([
                'proyecto_id' => $proyecto->id,
                'creador_id' => $admin->id,
                'titulo' => "Encuesta base del proyecto $i",
                'descripcion' => "Encuesta asociada al proyecto $i",
                // 'version' => '1.0',
                'fechaInicio' => '2025-09-10',
                'fechaFinal' => '2025-10-11',
                'activa' => true,
            ]);

            // Crear sección
            $seccion = Seccion::create([
                'encuesta_id' => $encuesta->id,
                'titulo' => 'Sección general',
                'orden' => 1,
            ]);

            // Crear preguntas
            $p1 = Pregunta::create([
                // 'encuesta_id' => $encuesta->id,
                'seccion_id' => $seccion->id,
                'enunciado' => '¿Cuál es su edad?',
                'tipo' => 'number',
                'obligatoria' => true,
                'orden' => 1,
            ]);

            $p2 = Pregunta::create([
                // 'encuesta_id' => $encuesta->id,
                'seccion_id' => $seccion->id,
                'enunciado' => '¿Cuál es su género?',
                'tipo' => 'single',
                'obligatoria' => true,
                'orden' => 2,
            ]);

            $p3 = Pregunta::create([
                // 'encuesta_id' => $encuesta->id,
                'seccion_id' => $seccion->id,
                'enunciado' => 'Seleccione las áreas en las que trabaja',
                'tipo' => 'multi',
                'obligatoria' => false,
                'orden' => 3,
            ]);

            // Opciones para las preguntas 2 y 3
            foreach (['Masculino', 'Femenino', 'Otro'] as $k => $texto) {
                OpcionPregunta::create([
                    'pregunta_id' => $p2->id,
                    'texto' => $texto,
                    'valor' => $k + 1,
                    'orden' => $k + 1,
                ]);
            }

            foreach (['Educación', 'Salud', 'Tecnología', 'Investigación'] as $k => $texto) {
                OpcionPregunta::create([
                    'pregunta_id' => $p3->id,
                    'texto' => $texto,
                    'valor' => $k + 1,
                    'orden' => $k + 1,
                ]);
            }

            // Crear 3 envíos con respuestas simuladas
            for ($j = 1; $j <= 3; $j++) {
                $envio = Envio::create([
                    'encuesta_id' => $encuesta->id,
                    'aplicador_id' => $admin->id,
                    // 'respondente_codigo' => Str::random(6),
                    // 'respondente_nombre' => "Participante $j del Proyecto $i",
                    // 'respondente_edad' => rand(18, 60),
                    'lat' => -17.39 + (rand(-100, 100) / 1000),
                    'lng' => -66.15 + (rand(-100, 100) / 1000),
                    // 'iniciado_en' => now()->subMinutes(rand(5, 20)),
                    // 'finalizado_en' => now(),
                    // 'estado' => 'completo',
                    // 'metadata'     => ['ip' => '127.0.0.1', 'dispositivo' => 'desktop'],
                ]);

                // Respuestas
                Respuesta::create([
                    'envio_id' => $envio->id,
                    'pregunta_id' => $p1->id,
                    'valor_num' => rand(18, 60),
                ]);

                $opcionesP2 = $p2->opciones()->inRandomOrder()->take(1)->get();
                foreach ($opcionesP2 as $opt) {
                    $r = Respuesta::create([
                        'envio_id' => $envio->id,
                        'pregunta_id' => $p2->id,
                    ]);
                    $r->opciones()->attach($opt->id);
                }

                $opcionesP3 = $p3->opciones()->inRandomOrder()->take(rand(1, 3))->get();
                $r3 = Respuesta::create([
                    'envio_id' => $envio->id,
                    'pregunta_id' => $p3->id,
                ]);
                $r3->opciones()->attach($opcionesP3->pluck('id'));
            }
        }

        $this->command->info('✅ Base de datos poblada con 3 proyectos, encuestas, secciones, preguntas y respuestas.');
    }
}
