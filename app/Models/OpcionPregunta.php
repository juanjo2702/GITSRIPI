<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpcionPregunta extends Model
{
    use SoftDeletes;

    protected $fillable = ['pregunta_id','texto','valor','orden'];

    // Por convención Laravel usa 'opcion_preguntas', así que no necesitas $table.
    // protected $table = 'opcion_preguntas';

    public function pregunta()
    {
        return $this->belongsTo(Pregunta::class, 'pregunta_id');
    }
}
