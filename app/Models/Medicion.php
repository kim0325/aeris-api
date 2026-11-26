<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicion extends Model
{
    protected $table = 'mediciones';
    protected $fillable = [
        'dispositivo_id',
        'espacio_id',
        'humedad',
        'pm2_5',
        'pm10',
        'temperatura',
        'origen_dato',
        'fecha_hora_registro'
    ];

    protected $casts = [
        'fecha_hora_registro' => 'datetime',
        'humedad'             => 'float',
        'pm2_5'               => 'float',
        'pm10'                => 'float',
        'temperatura'         => 'float',
    ];

    public function dispositivo(): BelongsTo
    {
        return $this->belongsTo(Dispositivo::class, 'dispositivo_id');
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }

    public function historialEstado(): HasOne
    {
        return $this->hasOne(HistorialEstado::class, 'medicion_id');
    }

    public function alertas(): HasMany
    {
        return $this->hasMany(Alerta::class, 'medicion_id');
    }
}