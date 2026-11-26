<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alerta;
use App\Models\Espacio;
use App\Models\HistorialEstado;
use App\Models\Medicion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    /**
     * Lista todos los espacios con su estado y última medición registrada.
     */
    public function getSpacesOverview(): JsonResponse
    {
        $espacios = Espacio::with(['mediciones' => function ($query) {
            $query->latest('fecha_hora_registro')->with('historialEstado')->limit(1);
        }])->get()->map(function ($espacio) {
            $ultimaMedicion = $espacio->mediciones->first();

            return [
                'id'              => $espacio->id,
                'nombre'          => $espacio->nombre,
                'descripcion'     => $espacio->descripcion,
                'ultima_medicion' => $ultimaMedicion ? [
                    'id'                  => $ultimaMedicion->id,
                    'humedad'             => $ultimaMedicion->humedad,
                    'pm2_5'               => $ultimaMedicion->pm2_5,
                    'pm10'                => $ultimaMedicion->pm10,
                    'temperatura'         => $ultimaMedicion->temperatura,
                    'origen_dato'         => $ultimaMedicion->origen_dato,
                    'fecha_hora_registro' => $ultimaMedicion->fecha_hora_registro->toIso8601String(),
                    'estado_fsm'          => $ultimaMedicion->historialEstado?->estado ?? 'SIN_ESTADO',
                ] : null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $espacios,
        ]);
    }

    /**
     * Obtiene el historial de mediciones de un espacio con filtros de fecha.
     */
    public function getSpaceHistory(Request $request, int $espacioId): JsonResponse
    {
        $espacio = Espacio::findOrFail($espacioId);

        $query = Medicion::where('espacio_id', $espacioId)
            ->with('historialEstado')
            ->orderBy('fecha_hora_registro', 'desc');

        if ($request->filled('desde')) {
            $query->where('fecha_hora_registro', '>=', $request->query('desde'));
        }

        if ($request->filled('hasta')) {
            $query->where('fecha_hora_registro', '<=', $request->query('hasta'));
        }

        $limite = min((int) $request->query('limit', 50), 200);
        $mediciones = $query->paginate($limite);

        return response()->json([
            'status'  => 'success',
            'espacio' => [
                'id'     => $espacio->id,
                'nombre' => $espacio->nombre,
            ],
            'data'    => $mediciones,
        ]);
    }

    /**
     * Obtiene las alertas activas o históricas, filtrables por espacio y severidad.
     */
    public function getAlerts(Request $request): JsonResponse
    {
        $query = Alerta::with(['espacio:id,nombre', 'medicion'])
            ->orderBy('created_at', 'desc');

        if ($request->has('resuelta')) {
            $query->where('resuelta', filter_var($request->query('resuelta'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('espacio_id')) {
            $query->where('espacio_id', (int) $request->query('espacio_id'));
        }

        if ($request->filled('severidad')) {
            $query->where('severidad', strtoupper($request->query('severidad')));
        }

        $alertas = $query->paginate((int) $request->query('limit', 20));

        return response()->json([
            'status' => 'success',
            'data'   => $alertas,
        ]);
    }

    /**
     * Resuelve o atiende una alerta ambiental.
     */
    public function resolveAlert(int $alertaId): JsonResponse
    {
        $alerta = Alerta::findOrFail($alertaId);
        $alerta->update(['resuelta' => true]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Alerta marcada como resuelta.',
            'data'    => $alerta,
        ]);
    }

    /**
     * Métricas agregadas de transiciones de estado para gráficas de tesis.
     */
    public function getFsmMetrics(Request $request): JsonResponse
    {
        $query = HistorialEstado::query();

        if ($request->filled('espacio_id')) {
            $query->where('espacio_id', (int) $request->query('espacio_id'));
        }

        $resumen = $query->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');

        return response()->json([
            'status' => 'success',
            'data'   => $resumen,
        ]);
    }
}