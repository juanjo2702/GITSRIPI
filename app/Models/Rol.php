<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    protected $table = 'rols';

    protected $fillable = [
        'nombre',
        'descripcion'
    ];

    public $timestamps = true;

    /**
     * Obtener los usuarios con este rol
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'rol_id');
    }
}
