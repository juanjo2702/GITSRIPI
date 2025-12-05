<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Envio extends Model
{
    use SoftDeletes;

    protected $table = 'envios';

    // Opción A (recomendada): especificar fillable
    protected $fillable = [
        'encuesta_id',
        'aplicador_id',
        'lat',
        'lng',
    ];

    // Opción B (solo para pruebas): permitir todo (menos seguro)
    // protected $guarded = [];

    // Relaciones (si aún no las tienes)
    public function encuesta() {
        return $this->belongsTo(Encuesta::class);
    }
    public function respuestas() {
        return $this->hasMany(Respuesta::class);
    }
    public function aplicador() {
        return $this->belongsTo(Usuario::class, 'aplicador_id');
    }

}
