<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Usuarios (si no usas la tabla 'users' por defecto de Laravel)
        if (!Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100);
                $table->string('correo', 150)->unique();
                $table->string('password');
                $table->string('rol', 50)->default('investigador'); // o 'residente'
                $table->timestamps();
            });
        }

        // 2. Espacios residenciales
        Schema::create('espacios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->string('nombre', 100);
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        // 3. Dispositivos (ESP32)
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->string('device_uuid', 64)->unique();
            $table->string('nombre', 100);
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->foreignId('espacio_actual_id')->nullable()->constrained('espacios')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 4. Sensores instalados en los dispositivos
        Schema::create('sensores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispositivo_id')->constrained('dispositivos')->cascadeOnDelete();
            $table->string('modelo', 50);          // Ej: BME280, PMS5003
            $table->string('tipo_variable', 50);   // Ej: HUMEDAD, PARTICULAS, TEMPERATURA
            $table->string('unidad_medida', 20);   // Ej: %, µg/m³, °C
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 5. Mediciones ambientales
        Schema::create('mediciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispositivo_id')->constrained('dispositivos')->cascadeOnDelete();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            
            // Variables de entrada según metodología
            $table->decimal('humedad', 5, 2);               // %
            $table->decimal('pm2_5', 6, 2);                  // µg/m³
            $table->decimal('pm10', 6, 2);                   // µg/m³
            $table->decimal('temperatura', 5, 2)->nullable(); // °C auxiliar
            
            $table->enum('origen_dato', ['REAL', 'SIMULADO'])->default('REAL');
            $table->timestamp('fecha_hora_registro')->index();
            $table->timestamps();

            $table->index(['espacio_id', 'fecha_hora_registro']);
        });

        // 6. Historial de estados (FSM)
        Schema::create('historial_estados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicion_id')->constrained('mediciones')->cascadeOnDelete();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            $table->enum('estado', [
                'NORMAL',
                'ANOMALIA_HUMEDAD',
                'ANOMALIA_PARTICULAS',
                'ANOMALIA_COMBINADA',
                'DATOS_INVALIDOS'
            ])->default('NORMAL');
            $table->text('detalle_transicion')->nullable();
            $table->timestamps();
        });

        // 7. Alertas generadas
        Schema::create('alertas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicion_id')->constrained('mediciones')->cascadeOnDelete();
            $table->foreignId('espacio_id')->constrained('espacios')->cascadeOnDelete();
            $table->string('tipo_alerta', 50); // HUMEDAD, PARTICULAS, COMBINADA, INTEGRIDAD
            $table->enum('severidad', ['INFO', 'ADVERTENCIA', 'CRITICA'])->default('ADVERTENCIA');
            $table->text('mensaje');
            $table->boolean('resuelta')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('historial_estados');
        Schema::dropIfExists('mediciones');
        Schema::dropIfExists('sensores');
        Schema::dropIfExists('dispositivos');
        Schema::dropIfExists('espacios');
        Schema::dropIfExists('usuarios');
    }
};