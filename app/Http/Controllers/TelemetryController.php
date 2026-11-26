<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TelemetryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_uuid' => 'required|string|max:64',
            'humedad'     => 'required|numeric|min:0|max:100',
            'pm2_5'       => 'required|numeric|min:0',
            'pm10'        => 'required|numeric|min:0',
            'temperatura' => 'nullable|numeric',
            'origen_dato' => 'nullable|in:REAL,SIMULADO',
        ]);

        // 1. Buscar o registrar automáticamente el dispositivo ESP32
        $dispositivo = DB::table('dispositivos')
            ->where('device_uuid', $validated['device_uuid'])
            ->first();

        if (!$dispositivo) {
            // Asegurar que exista al menos un espacio por defecto si aún no creaste uno
            $espacioId = DB::table('espacios')->value('id');
            if (!$espacioId) {
                $espacioId = DB::table('espacios')->insertGetId([
                    'nombre'      => 'Sala Principal (Nodo Aeris)',
                    'descripcion' => 'Espacio vinculado automáticamente',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            $dispositivoId = DB::table('dispositivos')->insertGetId([
                'device_uuid'       => $validated['device_uuid'],
                'nombre'            => 'Nodo Aeris ESP32',
                'espacio_actual_id' => $espacioId,
                'activo'            => true,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            $dispositivo = DB::table('dispositivos')->where('id', $dispositivoId)->first();
        }

        if (!$dispositivo->espacio_actual_id) {
            return response()->json(['message' => 'El dispositivo no tiene un espacio asignado.'], 422);
        }

        // 2. Guardar la medición ambiental
        $ahora = Carbon::now();
        $medicionId = DB::table('mediciones')->insertGetId([
            'dispositivo_id'      => $dispositivo->id,
            'espacio_id'          => $dispositivo->espacio_actual_id,
            'humedad'             => $validated['humedad'],
            'pm2_5'               => $validated['pm2_5'],
            'pm10'                => $validated['pm10'],
            'temperatura'         => $validated['temperatura'] ?? null,
            'origen_dato'         => $validated['origen_dato'] ?? 'REAL',
            'fecha_hora_registro' => $ahora,
            'created_at'          => $ahora,
            'updated_at'          => $ahora,
        ]);

        // 3. Evaluación FSM (Anomalías de Humedad > 70% y Partículas PM2.5 > 35 ug/m3 o PM10 > 50 ug/m3)
        $anomaliaHumedad    = $validated['humedad'] > 70.0;
        $anomaliaParticulas = ($validated['pm2_5'] > 35.0) || ($validated['pm10'] > 50.0);

        $estado = 'NORMAL';
        if ($anomaliaHumedad && $anomaliaParticulas) {
            $estado = 'ANOMALIA_COMBINADA';
        } elseif ($anomaliaHumedad) {
            $estado = 'ANOMALIA_HUMEDAD';
        } elseif ($anomaliaParticulas) {
            $estado = 'ANOMALIA_PARTICULAS';
        }

        DB::table('historial_estados')->insert([
            'medicion_id'        => $medicionId,
            'espacio_id'         => $dispositivo->espacio_actual_id,
            'estado'             => $estado,
            'detalle_transicion' => "Evaluación automática: HR={$validated['humedad']}%, PM2.5={$validated['pm2_5']} µg/m³",
            'created_at'         => $ahora,
            'updated_at'         => $ahora,
        ]);

        // 4. Generar alerta si hay anomalía
        if ($estado !== 'NORMAL') {
            $tipo = str_replace('ANOMALIA_', '', $estado);
            DB::table('alertas')->insert([
                'medicion_id' => $medicionId,
                'espacio_id'  => $dispositivo->espacio_actual_id,
                'tipo_alerta' => $tipo,
                'severidad'   => ($estado === 'ANOMALIA_COMBINADA') ? 'CRITICA' : 'ADVERTENCIA',
                'mensaje'     => "Anomalía detectada ({$estado}): Humedad {$validated['humedad']}%, PM2.5 {$validated['pm2_5']} µg/m³.",
                'resuelta'    => false,
                'created_at'  => $ahora,
                'updated_at'  => $ahora,
            ]);
        }

        return response()->json([
            'status'      => 'ok',
            'medicion_id' => $medicionId,
            'estado_fsm'  => $estado,
        ], 201);
    }
}