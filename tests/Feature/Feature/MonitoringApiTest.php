<?php

namespace Tests\Feature;

use App\Models\Alerta;
use App\Models\Dispositivo;
use App\Models\Espacio;
use App\Models\HistorialEstado;
use App\Models\Medicion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringApiTest extends TestCase
{
    use RefreshDatabase; // Ejecuta las migraciones en la base de datos de test automáticamente

    private Espacio $espacio;
    private Dispositivo $dispositivo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->espacio = Espacio::create([
            'nombre'      => 'Espacio de Prueba Test',
            'descripcion' => 'Espacio temporal para testing',
        ]);

        $this->dispositivo = Dispositivo::create([
            'device_uuid' => 'TEST-NODE-UNIT-01',
            'nombre'      => 'Nodo Test',
            'activo'      => true,
        ]);
    }

    /**
     * Valida endpoint GET /api/monitoring/spaces
     */
    public function test_can_get_spaces_overview(): void
    {
        $response = $this->getJson('/api/monitoring/spaces');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'nombre',
                        'descripcion',
                        'ultima_medicion',
                    ]
                ]
            ]);
    }

    /**
     * Valida endpoint GET /api/monitoring/spaces/{id}/history con paginación
     */
    public function test_can_get_space_measurement_history(): void
    {
        $medicion = Medicion::create([
            'dispositivo_id'      => $this->dispositivo->id,
            'espacio_id'          => $this->espacio->id,
            'humedad'             => 50.0,
            'pm2_5'               => 10.0,
            'pm10'                => 20.0,
            'temperatura'         => 24.5,
            'origen_dato'         => 'SIMULADO',
            'fecha_hora_registro' => now(),
        ]);

        HistorialEstado::create([
            'medicion_id'        => $medicion->id,
            'espacio_id'         => $this->espacio->id,
            'estado'             => 'NORMAL',
            'detalle_transicion' => 'Valores normales en prueba unitaria',
        ]);

        $response = $this->getJson("/api/monitoring/spaces/{$this->espacio->id}/history?limit=10");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure([
                'status',
                'espacio' => ['id', 'nombre'],
                'data'    => ['data', 'total', 'current_page']
            ]);
    }

    /**
     * Valida resolución de una alerta vía PATCH /api/monitoring/alerts/{id}/resolve
     */
    public function test_can_resolve_an_alert(): void
    {
        $medicion = Medicion::create([
            'dispositivo_id'      => $this->dispositivo->id,
            'espacio_id'          => $this->espacio->id,
            'humedad'             => 85.0,
            'pm2_5'               => 40.0,
            'pm10'                => 70.0,
            'origen_dato'         => 'SIMULADO',
            'fecha_hora_registro' => now(),
        ]);

        $alerta = Alerta::create([
            'medicion_id' => $medicion->id,
            'espacio_id'  => $this->espacio->id,
            'tipo_alerta' => 'COMBINADA',
            'severidad'   => 'CRITICA',
            'mensaje'     => 'Alerta de prueba',
            'resuelta'    => false,
        ]);

        $response = $this->patchJson("/api/monitoring/alerts/{$alerta->id}/resolve");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.resuelta', true);

        $this->assertDatabaseHas('alertas', [
            'id'       => $alerta->id,
            'resuelta' => true,
        ]);
    }

    /**
     * Valida conteo de métricas FSM GET /api/monitoring/metrics/fsm
     */
    public function test_can_get_fsm_metrics(): void
    {
        $response = $this->getJson('/api/monitoring/metrics/fsm');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure([
                'status',
                'data'
            ]);
    }
}