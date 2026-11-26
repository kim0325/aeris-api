<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $espacios = DB::table('espacios')
            ->get()
            ->map(function ($item) {
                return [
                    'id'        => $item->id,
                    'nombre'    => $item->nombre,
                    'direccion' => $item->descripcion ?? 'Misantla, Veracruz',
                ];
            });

        return response()->json(['data' => $espacios]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre'    => 'required|string|max:100',
            'direccion' => 'nullable|string|max:255',
        ]);

        $id = DB::table('espacios')->insertGetId([
            'usuario_id'  => $request->user()?->id,
            'nombre'      => $validated['nombre'],
            'descripcion' => $validated['direccion'] ?? null,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return response()->json([
            'data' => [
                'id'        => $id,
                'nombre'    => $validated['nombre'],
                'direccion' => $validated['direccion'] ?? null,
            ]
        ], 201);
    }

    public function destroy($id)
    {
        DB::table('espacios')->where('id', $id)->delete();
        return response()->json(['status' => 'deleted']);
    }
}