<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpaceController extends Controller
{
    public function index(Request $request)
    {
        $espacios = DB::table('espacios')->get()->map(function ($espacio) {
            $dispositivo = DB::table('dispositivos')
                ->where('espacio_actual_id', $espacio->id)
                ->first();

            $ultimaMedicion = DB::table('mediciones')
                ->where('espacio_id', $espacio->id)
                ->orderByDesc('fecha_hora_registro')
                ->first();

            $ultimoEstado = $ultimaMedicion
                ? DB::table('historial_estados')->where('medicion_id', $ultimaMedicion->id)->value('estado')
                : 'NORMAL';

            if ($ultimaMedicion) {
                $ultimaMedicion->estado_fsm = $ultimoEstado ?? 'NORMAL';
            }

            return [
                'id'              => $espacio->id,
                'location_id'     => $espacio->id,
                'nombre'          => $espacio->nombre,
                'codigo_nodo'     => $dispositivo?->device_uuid ?? 'AERIS-ESP32-NODO-01',
                'ultima_medicion' => $ultimaMedicion,
            ];
        });

        return response()->json(['data' => $espacios]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'location_id' => 'nullable|integer',
            'nombre'      => 'required|string|max:100',
            'codigo_nodo' => 'required|string|max:64',
        ]);

        $espacioId = $validated['location_id'] ?? DB::table('espacios')->insertGetId([
            'usuario_id'  => $request->user()?->id,
            'nombre'      => $validated['nombre'],
            'descripcion' => 'Residencia monitoreada',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Actualizar nombre del espacio si se creó habitación sobre una residencia existente
        DB::table('espacios')->where('id', $espacioId)->update([
            'nombre'     => $validated['nombre'],
            'updated_at' => now(),
        ]);

        DB::table('dispositivos')->updateOrInsert(
            ['device_uuid' => $validated['codigo_nodo']],
            [
                'nombre'            => "Nodo {$validated['nombre']}",
                'usuario_id'        => $request->user()?->id,
                'espacio_actual_id' => $espacioId,
                'activo'            => true,
                'updated_at'        => now(),
            ]
        );

        return response()->json(['data' => ['id' => $espacioId]], 201);
    }

    public function update(Request $request, $id)
    {
        if ($request->filled('codigo_nodo')) {
            DB::table('dispositivos')->updateOrInsert(
                ['device_uuid' => $request->input('codigo_nodo')],
                [
                    'nombre'            => "Nodo Espacio #{$id}",
                    'espacio_actual_id' => $id,
                    'activo'            => true,
                    'updated_at'        => now(),
                ]
            );
        }

        return response()->json(['status' => 'updated']);
    }

    public function destroy($id)
    {
        DB::table('espacios')->where('id', $id)->delete();
        return response()->json(['status' => 'deleted']);
    }

    public function history(Request $request, $id)
    {
        $limit = (int) $request->query('limit', 15);

        $mediciones = DB::table('mediciones')
            ->where('espacio_id', $id)
            ->orderByDesc('fecha_hora_registro')
            ->limit($limit)
            ->get()
            ->map(function ($m) {
                $estado = DB::table('historial_estados')
                    ->where('medicion_id', $m->id)
                    ->value('estado') ?? 'NORMAL';

                $m->historial_estado = ['estado' => $estado];
                return $m;
            });

        return response()->json([
            'data' => [
                'data' => $mediciones
            ]
        ]);
    }
}