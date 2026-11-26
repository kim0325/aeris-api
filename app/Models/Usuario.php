<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usuario extends Model
{
    protected $table = 'usuarios';
    protected $fillable = ['nombre', 'correo', 'password', 'rol'];
    protected $hidden = ['password'];

    public function espacios(): HasMany
    {
        return $this->hasMany(Espacio::class, 'usuario_id');
    }

    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class, 'usuario_id');
    }
}