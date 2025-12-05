<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsignacionEncuesta extends Model
{
    protected $table = 'asignacion_encuestas';

    protected $fillable = [
        'encuesta_id',
        'usuario_id',
        'estado',
        'objetivo'
    ];

    protected $casts = [
        'estado' => 'boolean',
        'objetivo' => 'integer',
    ];

    public function encuesta()
    {
        return $this->belongsTo(Encuesta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
