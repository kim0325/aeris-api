<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class SimulateTelemetryStream extends Command
{
    protected $signature = 'telemetry:simulate-stream {--interval=3 : Intervalo en segundos entre envíos}';
    protected $description = 'Publica periódicamente datos de prueba simulados a Mosquitto';

    public function handle(): int
    {
        $server   = env('MQTT_HOST', '127.0.0.1');
        $port     = (int) env('MQTT_PORT', 1883);
        $interval = (int) $this->option('interval');
        $clientId = 'simulator_' . uniqid();

        $this->info("Iniciando simulador hacia {$server}:{$port} cada {$interval} segundos...");

        try {
            // Se fuerza el protocolo MQTT v3.1.1 compatible con Mosquitto en Windows
            $mqtt = new MqttClient($server, $port, $clientId, MqttClient::MQTT_3_1_1);

            $settings = (new ConnectionSettings)
                ->setKeepAliveInterval(60)
                ->setConnectTimeout(10);

            $mqtt->connect($settings, true);
            $this->info("Conectado a Mosquitto desde el simulador.");

            $scenarios = [
                ['name' => 'Condición Normal', 'hum' => [45.0, 55.0], 'pm25' => [8.0, 15.0], 'pm10' => [15.0, 30.0]],
                ['name' => 'Anomalía de Humedad (alta)', 'hum' => [68.0, 82.0], 'pm25' => [10.0, 18.0], 'pm10' => [20.0, 35.0]],
                ['name' => 'Anomalía de Partículas (polvo)', 'hum' => [48.0, 56.0], 'pm25' => [32.0, 48.0], 'pm10' => [65.0, 95.0]],
                ['name' => 'Anomalía Combinada (crítica)', 'hum' => [75.0, 85.0], 'pm25' => [35.0, 55.0], 'pm10' => [70.0, 110.0]],
            ];

            $spaceId = 1;

            while (true) {
                // Rotar entre los 6 espacios de estudio
                $scenario = $scenarios[array_rand($scenarios)];

                $humedad     = round(mt_rand((int) ($scenario['hum'][0] * 10), (int) ($scenario['hum'][1] * 10)) / 10, 1);
                $pm25        = round(mt_rand((int) ($scenario['pm25'][0] * 10), (int) ($scenario['pm25'][1] * 10)) / 10, 1);
                $pm10        = round(mt_rand((int) ($scenario['pm10'][0] * 10), (int) ($scenario['pm10'][1] * 10)) / 10, 1);
                $temperatura = round(mt_rand(220, 290) / 10, 1);

                $payload = json_encode([
                    'device_uuid' => 'ESP32-IAQ-NODE-01',
                    'espacio_id'  => $spaceId,
                    'humedad'     => $humedad,
                    'pm2_5'       => $pm25,
                    'pm10'        => $pm10,
                    'temperatura' => $temperatura,
                    'origen_dato' => 'SIMULADO',
                    'timestamp'   => now()->toIso8601String(),
                ]);

                $topic = "environmental/spaces/{$spaceId}/telemetry";
                $mqtt->publish($topic, $payload, 0);

                $this->line("Publicado en [{$topic}] - Escenario: {$scenario['name']} (Hum: {$humedad}%, PM2.5: {$pm25})");

                $spaceId = ($spaceId % 6) + 1; // Avanzar al siguiente espacio (1 al 6)
                sleep($interval);
            }
        } catch (\Exception $e) {
            $this->error("Error en simulador: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}