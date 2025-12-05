<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Encuesta extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'proyecto_id',
        'creador_id',
        'titulo',
        'descripcion',
        'fechaInicio',
        'fechaFinal',
        // 'version',
        'activa',
    ];

    // Relaciones
    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function creador()
    {
        return $this->belongsTo(Usuario::class, 'creador_id');
    }

    public function secciones()
    {
        return $this->hasMany(Seccion::class);
    }

    public function preguntas()
    {
        return $this->hasMany(Pregunta::class);
    }

    public function envios()
    {
        return $this->hasMany(Envio::class);
    }
    public function respuestas()
    {
        return $this->hasManyThrough(Respuesta::class, Envio::class);
    }
    public function aplicadores()
    {
        return $this->belongsToMany(Usuario::class, 'envios', 'encuesta_id', 'aplicador_id')->withTimestamps();
    }
    public function asignaciones()
    {
        return $this->hasMany(AsignacionEncuesta::class);
    }
}
