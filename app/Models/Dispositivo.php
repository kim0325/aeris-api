<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispositivo extends Model
{
    protected $table = 'dispositivos';
    protected $fillable = ['device_uuid', 'nombre', 'usuario_id', 'espacio_actual_id', 'activo'];

    public function espacioActual(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'espacio_actual_id');
    }

    public function sensores(): HasMany
    {
        return $this->hasMany(Sensor::class, 'dispositivo_id');
    }

    public function mediciones(): HasMany
    {
        return $this->hasMany(Medicion::class, 'dispositivo_id');
    }
}