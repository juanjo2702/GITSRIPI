<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pregunta extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'seccion_id','enunciado','tipo','obligatoria','orden','min','max','estado','configuracion'
    ];

    protected $casts = [
        'configuracion' => 'array',
        'activa' => 'boolean',
        'obligatoria' => 'boolean',
        'estado' => 'boolean'
    ];

    // Si tu tabla se llama 'preguntas', no hace falta $table.
    // protected $table = 'preguntas';

    public function seccion()
    {
        return $this->belongsTo(Seccion::class);
    }

    // 👇 ESTA ES LA RELACIÓN QUE FALTA
    public function opciones()
    {
        return $this->hasMany(OpcionPregunta::class, 'pregunta_id');
    }

    public function respuestas()
    {
        return $this->hasMany(Respuesta::class, 'pregunta_id');
    }
}
