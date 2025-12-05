<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seccion extends Model
{
    //
    
    protected $table = 'seccions'; // 👈 importante si no usas plural inglés

    protected $fillable = [
        'encuesta_id',
        'titulo',
        // 'nro', // si en el futuro agregas numeración
        'orden', // si vuelves a usar orden en el futuro
    ];
    
    public function encuesta()
    {
        // FK: seccions.encuesta_id -> encuestas.id
        return $this->belongsTo(Encuesta::class);
    }
    public function preguntas()
    {
        return $this->hasMany(Pregunta::class)->orderBy('orden');
    }
}
