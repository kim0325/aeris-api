<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstado extends Model
{
    protected $table = 'historial_estados';
    protected $fillable = ['medicion_id', 'espacio_id', 'estado', 'detalle_transicion'];

    public function medicion(): BelongsTo
    {
        return $this->belongsTo(Medicion::class, 'medicion_id');
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }
}