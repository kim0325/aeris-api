<?php

namespace App\Services;

class EnvironmentalFsmService
{
    // Criterios fijos acordados de la OMS
    public const HUMIDITY_MIN = 30.0;
    public const HUMIDITY_MAX = 60.0;
    public const PM2_5_MAX    = 25.0; // µg/m³
    public const PM10_MAX     = 50.0; // µg/m³

    public function evaluate(float $humedad, float $pm25, float $pm10): array
    {
        // 1. Verificación de rangos físicos de los sensores
        if ($humedad < 0.0 || $humedad > 100.0 || $pm25 < 0.0 || $pm10 < 0.0) {
            return [
                'estado'  => 'DATOS_INVALIDOS',
                'detalle' => 'Lectura fuera del rango físico admisible.',
                'alerta'  => [
                    'tipo'      => 'INTEGRIDAD',
                    'severidad' => 'CRITICA',
                    'mensaje'   => 'Lectura errónea o sensor desconectado.'
                ]
            ];
        }

        $anomaliaHumedad = ($humedad < self::HUMIDITY_MIN || $humedad > self::HUMIDITY_MAX);
        $anomaliaParticulas = ($pm25 > self::PM2_5_MAX || $pm10 > self::PM10_MAX);

        // 2. Transición de estados de la FSM
        if ($anomaliaHumedad && $anomaliaParticulas) {
            return [
                'estado'  => 'ANOMALIA_COMBINADA',
                'detalle' => "Humedad ({$humedad}%) y material particulado exceden umbrales permitidos.",
                'alerta'  => [
                    'tipo'      => 'COMBINADA',
                    'severidad' => 'CRITICA',
                    'mensaje'   => "Alerta crítica combinada: Humedad al {$humedad}%, PM2.5={$pm25} µg/m³, PM10={$pm10} µg/m³."
                ]
            ];
        }

        if ($anomaliaHumedad) {
            return [
                'estado'  => 'ANOMALIA_HUMEDAD',
                'detalle' => "Humedad fuera de rango confortable (30% - 60%).",
                'alerta'  => [
                    'tipo'      => 'HUMEDAD',
                    'severidad' => 'ADVERTENCIA',
                    'mensaje'   => "Anomalía de humedad detectada: {$humedad}%."
                ]
            ];
        }

        if ($anomaliaParticulas) {
            return [
                'estado'  => 'ANOMALIA_PARTICULAS',
                'detalle' => "Material particulado excede límites recomendados.",
                'alerta'  => [
                    'tipo'      => 'PARTICULAS',
                    'severidad' => 'ADVERTENCIA',
                    'mensaje'   => "Anomalía de material particulado: PM2.5={$pm25} µg/m³, PM10={$pm10} µg/m³."
                ]
            ];
        }

        return [
            'estado'  => 'NORMAL',
            'detalle' => 'Variables dentro de los umbrales seguros.',
            'alerta'  => null
        ];
    }
}