<?php

namespace Tests\Unit;

use App\Services\EnvironmentalFsmService;
use PHPUnit\Framework\TestCase;

class EnvironmentalFsmServiceTest extends TestCase
{
    private EnvironmentalFsmService $fsm;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fsm = new EnvironmentalFsmService();
    }

    /**
     * Prueba estado NORMAL: valores dentro del rango seguro.
     */
    public function test_evaluates_normal_state_when_values_are_within_thresholds(): void
    {
        // Humedad 45% (30-60), PM2.5 12 ug/m3 (<=25), PM10 30 ug/m3 (<=50)
        $result = $this->fsm->evaluate(45.0, 12.0, 30.0);

        $this->assertEquals('NORMAL', $result['estado']);
        $this->assertNull($result['alerta']);
    }

    /**
     * Prueba ANOMALIA_HUMEDAD por exceso (humedad > 60%).
     */
    public function test_evaluates_humidity_anomaly_when_humidity_is_high(): void
    {
        // Humedad 75%, partículas normales
        $result = $this->fsm->evaluate(75.0, 15.0, 35.0);

        $this->assertEquals('ANOMALIA_HUMEDAD', $result['estado']);
        $this->assertNotNull($result['alerta']);
        $this->assertEquals('HUMEDAD', $result['alerta']['tipo']);
        $this->assertEquals('ADVERTENCIA', $result['alerta']['severidad']);
    }

    /**
     * Prueba ANOMALIA_HUMEDAD por defecto (humedad < 30%).
     */
    public function test_evaluates_humidity_anomaly_when_humidity_is_low(): void
    {
        // Humedad 22%, partículas normales
        $result = $this->fsm->evaluate(22.0, 10.0, 25.0);

        $this->assertEquals('ANOMALIA_HUMEDAD', $result['estado']);
        $this->assertNotNull($result['alerta']);
        $this->assertEquals('HUMEDAD', $result['alerta']['tipo']);
    }

    /**
     * Prueba ANOMALIA_PARTICULAS (PM2.5 > 25 ug/m3 o PM10 > 50 ug/m3).
     */
    public function test_evaluates_particulate_anomaly_when_pm_exceeds_thresholds(): void
    {
        // Humedad normal (50%), PM2.5 alto (35 ug/m3)
        $result = $this->fsm->evaluate(50.0, 35.0, 40.0);

        $this->assertEquals('ANOMALIA_PARTICULAS', $result['estado']);
        $this->assertNotNull($result['alerta']);
        $this->assertEquals('PARTICULAS', $result['alerta']['tipo']);
        $this->assertEquals('ADVERTENCIA', $result['alerta']['severidad']);
    }

    /**
     * Prueba ANOMALIA_COMBINADA: humedad y material particulado excedidos a la vez.
     */
    public function test_evaluates_combined_anomaly_when_both_exceed(): void
    {
        // Humedad 80%, PM2.5 45 ug/m3, PM10 80 ug/m3
        $result = $this->fsm->evaluate(80.0, 45.0, 80.0);

        $this->assertEquals('ANOMALIA_COMBINADA', $result['estado']);
        $this->assertNotNull($result['alerta']);
        $this->assertEquals('COMBINADA', $result['alerta']['tipo']);
        $this->assertEquals('CRITICA', $result['alerta']['severidad']);
    }

    /**
     * Prueba DATOS_INVALIDOS: lecturas físicas imposibles (sensores desconectados o ruidosos).
     */
    public function test_evaluates_invalid_data_on_impossible_physical_readings(): void
    {
        // Humedad negativa
        $resultNegative = $this->fsm->evaluate(-5.0, 10.0, 20.0);
        $this->assertEquals('DATOS_INVALIDOS', $resultNegative['estado']);
        $this->assertEquals('CRITICA', $resultNegative['alerta']['severidad']);

        // Humedad mayor a 100%
        $resultOverflow = $this->fsm->evaluate(115.0, 10.0, 20.0);
        $this->assertEquals('DATOS_INVALIDOS', $resultOverflow['estado']);
    }
}