<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MetricController extends Controller
{
    public function fsmSummary(Request $request)
    {
        $conteos = DB::table('historial_estados')
            ->select('estado', DB::raw('count(*) as total'))
            ->groupBy('estado')
            ->pluck('total', 'estado');

        $ultimoEstado = DB::table('historial_estados')
            ->orderByDesc('created_at')
            ->value('estado') ?? 'NORMAL';

        return response()->json([
            'data' => [
                'estado_actual'   => $ultimoEstado,
                'total_registros' => DB::table('historial_estados')->count(),
                'desglose'        => [
                    'NORMAL'              => $conteos['NORMAL'] ?? 0,
                    'ANOMALIA_HUMEDAD'    => $conteos['ANOMALIA_HUMEDAD'] ?? 0,
                    'ANOMALIA_PARTICULAS' => $conteos['ANOMALIA_PARTICULAS'] ?? 0,
                    'ANOMALIA_COMBINADA'  => $conteos['ANOMALIA_COMBINADA'] ?? 0,
                    'DATOS_INVALIDOS'     => $conteos['DATOS_INVALIDOS'] ?? 0,
                ],
            ]
        ]);
    }
}