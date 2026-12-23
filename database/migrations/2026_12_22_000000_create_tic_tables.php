<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lista de ambientes (editable más adelante)
        Schema::create('tic_ambientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Lista de tipos de incidencia TIC
        Schema::create('tic_tipos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // El ticket
        Schema::create('tic_incidencias', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 12)->nullable()->unique(); // TIC-0001, se genera al guardar

            $table->foreignId('reportado_por')->constrained('users');
            $table->foreignId('ambiente_id')->constrained('tic_ambientes');
            $table->foreignId('tipo_id')->constrained('tic_tipos');

            $table->string('equipo', 60)->nullable();
            $table->string('codigo_patrimonial', 60)->nullable();
            $table->string('gravedad', 12);                      // Leve | Intermedia | Grave
            $table->string('estado', 12)->default('Pendiente');  // Pendiente | En proceso | Cerrada
            $table->string('canal', 20);                         // Teléfono | Formulario web
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();

            // Lo completa el Administrador al atender y cerrar
            $table->foreignId('atendido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('solucion')->nullable();
            $table->timestamp('cerrada_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('estado');
            $table->index('gravedad');
            $table->index('created_at');
        });

        DB::statement("ALTER TABLE tic_incidencias ADD CONSTRAINT tic_incidencias_gravedad_check CHECK (gravedad IN ('Leve', 'Intermedia', 'Grave'))");
        DB::statement("ALTER TABLE tic_incidencias ADD CONSTRAINT tic_incidencias_estado_check CHECK (estado IN ('Pendiente', 'En proceso', 'Cerrada'))");
        DB::statement("ALTER TABLE tic_incidencias ADD CONSTRAINT tic_incidencias_canal_check CHECK (canal IN ('Teléfono', 'Formulario web'))");

        // Fotos del ticket (mismo estilo que incidencia_fotografias)
        Schema::create('tic_fotografias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tic_incidencia_id')->constrained('tic_incidencias')->cascadeOnDelete();
            $table->string('ruta_archivo');
            $table->string('nombre_original');
            $table->string('tipo_mime', 100);
            $table->unsignedBigInteger('tamano');
            $table->timestamps();
        });

        // Cada cambio de estado, con fecha, hora y quién lo hizo
        Schema::create('tic_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tic_incidencia_id')->constrained('tic_incidencias')->cascadeOnDelete();
            $table->string('estado', 12);
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Datos iniciales
        $ahora = now();
        $ambientes = ['Aula TIC-1', 'Aula TIC-2', 'Aula TIC-3', 'Aula TIC-4', 'Aula TIC-5', 'Aula AIP', 'Secretaría', 'Dirección', 'Otro'];
        $tipos = ['Equipo', 'Red', 'Impresora', 'Proyector', 'Periférico', 'Plataforma', 'Software', 'Otro'];

        DB::table('tic_ambientes')->insert(array_map(
            fn ($n) => ['nombre' => $n, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            $ambientes
        ));
        DB::table('tic_tipos')->insert(array_map(
            fn ($n) => ['nombre' => $n, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            $tipos
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('tic_historial');
        Schema::dropIfExists('tic_fotografias');
        Schema::dropIfExists('tic_incidencias');
        Schema::dropIfExists('tic_tipos');
        Schema::dropIfExists('tic_ambientes');
    }
};