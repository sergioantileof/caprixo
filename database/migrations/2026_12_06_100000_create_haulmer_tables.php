<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('haulmer_transacciones')) {
            Schema::create('haulmer_transacciones', function (Blueprint $table) {
                $table->id();
                $table->string('clave', 40)->unique();            // sha1 que identifica la transacción (evita duplicados)
                $table->string('serie', 40)->index();             // N° de serie de la máquina
                $table->string('maquina', 60)->nullable();        // nombre de la máquina
                $table->string('sale_id', 40)->nullable();
                $table->string('secuencia', 40)->nullable()->index();
                $table->string('estado', 30)->nullable();
                $table->decimal('monto', 14, 2)->default(0);
                $table->string('moneda', 5)->default('CLP');
                $table->string('tipo', 20)->nullable();           // DEBIT | CREDIT | CASH …
                $table->string('medio', 20)->nullable()->index(); // debito | credito | efectivo | otro
                $table->timestamp('fecha_pago')->index();
                $table->decimal('comision', 14, 2)->default(0);
                $table->decimal('monto_sin_comision', 14, 2)->nullable();
                $table->date('abono_fecha')->nullable();          // última fecha de abono informada
                $table->json('items')->nullable();
                $table->json('abonos')->nullable();
                $table->json('bruto')->nullable();                // respuesta original de la API

                // Conciliación con la venta registrada en caja
                $table->string('conciliacion', 12)->default('pendiente')->index(); // pendiente | automatica | manual | ignorada
                $table->unsignedBigInteger('pedido_id')->nullable()->index();
                $table->unsignedBigInteger('pago_id')->nullable();
                $table->integer('diferencia_minutos')->nullable();
                $table->timestamp('conciliada_at')->nullable();
                $table->unsignedBigInteger('conciliada_por')->nullable();
                $table->string('documento_tipo', 10)->nullable(); // boleta | factura
                $table->string('documento_folio', 30)->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('haulmer_ajustes')) {
            Schema::create('haulmer_ajustes', function (Blueprint $table) {
                $table->string('clave', 40)->primary();
                $table->text('valor')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('pedido_encabezados', function (Blueprint $table) {
            if (!Schema::hasColumn('pedido_encabezados', 'documento_tipo')) {
                $table->string('documento_tipo', 10)->nullable();   // boleta | factura
            }
            if (!Schema::hasColumn('pedido_encabezados', 'documento_folio')) {
                $table->string('documento_folio', 30)->nullable()->index();
            }
            if (!Schema::hasColumn('pedido_encabezados', 'documento_origen')) {
                $table->string('documento_origen', 10)->nullable(); // haulmer | manual
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedido_encabezados', function (Blueprint $table) {
            foreach (['documento_origen', 'documento_folio', 'documento_tipo'] as $c) {
                if (Schema::hasColumn('pedido_encabezados', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
        Schema::dropIfExists('haulmer_ajustes');
        Schema::dropIfExists('haulmer_transacciones');
    }
};
