<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Espacio extends Model
{
    protected $table = 'espacios';
    protected $fillable = ['usuario_id', 'nombre', 'descripcion'];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function mediciones(): HasMany
    {
        return $this->hasMany(Medicion::class, 'espacio_id');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class, 'espacio_id');
    }
}