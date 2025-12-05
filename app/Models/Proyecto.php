<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Proyecto extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'titulo',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'responsable_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin'    => 'date',
    ];

    // Usuario responsable del proyecto
    public function responsable()
    {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }

    // Encuestas del proyecto
    public function encuestas()
    {
        return $this->hasMany(Encuesta::class);
    }
}
