<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Respuesta extends Model
{
    protected $fillable=['envio_id','pregunta_id','valor_texto','valor_num','valor_escala'];

    public function envio(){ return $this->belongsTo(Envio::class); }
    public function pregunta(){ return $this->belongsTo(Pregunta::class); }

    // opciones marcadas (para single/multi)
    public function opciones(){
        return $this->belongsToMany(
            OpcionPregunta::class,
            'respuesta_opciones',
            'respuesta_id',
            'opcion_pregunta_id'
        )->withTimestamps();
    }
}
