<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Usuario de prueba
        $usuarioId = DB::table('usuarios')->insertGetId([
            'nombre'     => 'Kimberly Heredia García',
            'correo'     => 'admin@tesis.com',
            'password'   => Hash::make('admin123'),
            'rol'        => 'investigador',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Los 6 Espacios Residenciales de observación
        $espacioInicialId = null;
        for ($i = 1; $i <= 6; $i++) {
            $id = DB::table('espacios')->insertGetId([
                'usuario_id'  => $usuarioId,
                'nombre'      => "Espacio Residencial {$i}",
                'descripcion' => "Vivienda {$i} de observación en Misantla",
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            if ($i === 1) {
                $espacioInicialId = $id;
            }
        }

        // 3. Dispositivo ESP32
        $dispositivoId = DB::table('dispositivos')->insertGetId([
            'device_uuid'        => 'ESP32-IAQ-NODE-01',
            'nombre'             => 'Nodo ESP32 Monitoreo Móvil',
            'usuario_id'         => $usuarioId,
            'espacio_actual_id'  => $espacioInicialId,
            'activo'             => true,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // 4. Sensores instalados en el ESP32
        DB::table('sensores')->insert([
            [
                'dispositivo_id' => $dispositivoId,
                'modelo'         => 'BME280',
                'tipo_variable'  => 'HUMEDAD_TEMPERATURA',
                'unidad_medida'  => '% / °C',
                'activo'         => true,
                'created_at'     => now(),
                'updated_at'     => now(),
            ],
            [
                'dispositivo_id' => $dispositivoId,
                'modelo'         => 'PMS5003',
                'tipo_variable'  => 'MATERIAL_PARTICULADO',
                'unidad_medida'  => 'µg/m³',
                'activo'         => true,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]
        ]);
    }
}