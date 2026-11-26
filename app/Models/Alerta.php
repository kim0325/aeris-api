<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alerta extends Model
{
    protected $table = 'alertas';
    protected $fillable = ['medicion_id', 'espacio_id', 'tipo_alerta', 'severidad', 'mensaje', 'resuelta'];

    public function medicion(): BelongsTo
    {
        return $this->belongsTo(Medicion::class, 'medicion_id');
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }
}