<?php

namespace App\Console\Commands;

use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Models\HistorialEstado;
use App\Models\Medicion;
use App\Services\EnvironmentalFsmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class ListenMqttTelemetry extends Command
{
    protected $signature = 'mqtt:listen-telemetry';
    protected $description = 'Worker MQTT para ingesta de telemetría y evaluación FSM';

    public function handle(EnvironmentalFsmService $fsmService): int
    {
        $server   = env('MQTT_HOST', '127.0.0.1');
        $port     = (int) env('MQTT_PORT', 1883);
        $clientId = 'laravel_worker_' . uniqid();

        $this->info("Conectando al broker MQTT en {$server}:{$port}...");

        try {
            // Se fuerza el protocolo MQTT v3.1.1 compatible con Mosquitto en Windows
            $mqtt = new MqttClient($server, $port, $clientId, MqttClient::MQTT_3_1_1);

            $settings = (new ConnectionSettings)
                ->setKeepAliveInterval(60)
                ->setConnectTimeout(10);

            $mqtt->connect($settings, true);
            $this->info("Conectado a Mosquitto exitosamente.");

            // Tópico wildcard para telemetría de cualquier espacio
            $topic = 'environmental/spaces/+/telemetry';
            $this->info("Suscrito a: {$topic}");

            $mqtt->subscribe($topic, function (string $topic, string $message) use ($fsmService) {
                $data = json_decode($message, true);
                if (!$data) {
                    $this->error("JSON recibido no válido.");
                    return;
                }

                $deviceUuid  = $data['device_uuid'] ?? 'ESP32-IAQ-NODE-01';
                $dispositivo = Dispositivo::firstOrCreate(
                    ['device_uuid' => $deviceUuid],
                    ['nombre' => 'Nodo ESP32', 'activo' => true]
                );

                $espacioId   = (int) ($data['espacio_id'] ?? 1);
                $humedad     = (float) ($data['humedad'] ?? 0);
                $pm25        = (float) ($data['pm2_5'] ?? 0);
                $pm10        = (float) ($data['pm10'] ?? 0);
                $temperatura = isset($data['temperatura']) ? (float) $data['temperatura'] : null;
                $origenDato  = $data['origen_dato'] ?? 'SIMULADO';
                $fechaHora   = isset($data['timestamp']) ? date('Y-m-d H:i:s', strtotime($data['timestamp'])) : now();

                // Evaluar FSM
                $eval = $fsmService->evaluate($humedad, $pm25, $pm10);

                DB::transaction(function () use ($dispositivo, $espacioId, $humedad, $pm25, $pm10, $temperatura, $eval, $origenDato, $fechaHora) {
                    // 1. Guardar medición
                    $medicion = Medicion::create([
                        'dispositivo_id'      => $dispositivo->id,
                        'espacio_id'          => $espacioId,
                        'humedad'             => $humedad,
                        'pm2_5'               => $pm25,
                        'pm10'                => $pm10,
                        'temperatura'         => $temperatura,
                        'origen_dato'         => $origenDato,
                        'fecha_hora_registro' => $fechaHora,
                    ]);

                    // 2. Registrar en historial de estados FSM
                    HistorialEstado::create([
                        'medicion_id'        => $medicion->id,
                        'espacio_id'         => $espacioId,
                        'estado'             => $eval['estado'],
                        'detalle_transicion' => $eval['detalle'],
                    ]);

                    // 3. Generar alerta si hubo anomalía
                    if ($eval['alerta'] !== null) {
                        Alerta::create([
                            'medicion_id' => $medicion->id,
                            'espacio_id'  => $espacioId,
                            'tipo_alerta' => $eval['alerta']['tipo'],
                            'severidad'   => $eval['alerta']['severidad'],
                            'mensaje'     => $eval['alerta']['mensaje'],
                            'resuelta'    => false,
                        ]);
                    }
                });

                $this->line("-> [Espacio {$espacioId}] Registrado: Hum={$humedad}%, PM2.5={$pm25} | Estado: [{$eval['estado']}]");
            }, 0);

            $mqtt->loop(true);
        } catch (\Exception $e) {
            $this->error("Error MQTT: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}