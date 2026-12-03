<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pre-carga: cada imagen/PDF subido y lo que la IA leyó. Nada llega a compras hasta aprobarlo.
        Schema::create('facturas_cargas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('archivo_path', 255);
            $table->string('archivo_nombre', 180);
            $table->string('archivo_mime', 60);
            $table->unsignedInteger('archivo_bytes')->default(0);
            $table->string('archivo_hash', 64)->index();          // sha256: detecta el mismo archivo subido dos veces

            // en_cola | procesando | por_revisar | aprobada | rechazada | error
            $table->string('estado', 15)->default('en_cola')->index();
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->text('error_mensaje')->nullable();
            $table->timestamp('procesando_desde')->nullable();
            $table->timestamp('procesada_at')->nullable();
            $table->unsignedInteger('duracion_ms')->nullable();
            $table->string('modelo', 60)->nullable();
            $table->unsignedInteger('tokens_entrada')->nullable();
            $table->unsignedInteger('tokens_salida')->nullable();

            // Lo leído (editable en la revisión)
            $table->unsignedInteger('proveedor_rut')->nullable()->index();
            $table->string('proveedor_dv', 1)->nullable();
            $table->string('proveedor_nombre', 120)->nullable();
            $table->unsignedBigInteger('proveedor_id')->nullable();   // existente, o creado al aprobar
            $table->string('tipo_documento', 20)->nullable();         // factura, boleta, factura_exenta, guia_despacho, nota_credito
            $table->unsignedBigInteger('numero_documento')->nullable();
            $table->date('fecha_documento')->nullable()->index();
            $table->string('medio_pago', 15)->nullable();
            $table->integer('neto')->default(0);
            $table->integer('exento')->default(0);
            $table->integer('iva')->default(0);
            $table->integer('otros_impuestos')->default(0);           // ILA, IVA anticipado, etc.
            $table->integer('descuento')->default(0);
            $table->integer('total')->default(0);
            $table->unsignedTinyInteger('confianza')->nullable();     // 0-100 que declara la IA
            $table->json('advertencias')->nullable();                 // diferencias de cálculo, RUT dudoso, etc.
            $table->json('respuesta_ia')->nullable();                 // lo que devolvió la IA, sin tocar

            // Resultado
            $table->unsignedBigInteger('compra_id')->nullable()->index();
            $table->unsignedBigInteger('aprobada_por')->nullable();
            $table->timestamp('aprobada_at')->nullable();
            $table->string('rechazo_motivo', 255)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('proveedor_id')->references('id')->on('proveedores')->nullOnDelete();
            $table->foreign('aprobada_por')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('factura_carga_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('carga_id');
            $table->unsignedSmallInteger('linea');
            $table->string('codigo', 60)->nullable();
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 14, 3)->default(1);
            $table->string('unidad', 20)->nullable();
            $table->decimal('precio_unitario_neto', 14, 4)->default(0);
            $table->integer('descuento')->default(0);                 // neto
            $table->integer('neto')->default(0);                      // neto de la línea ya con descuento
            $table->integer('iva')->default(0);
            $table->integer('total')->default(0);

            // A qué se asigna: subproducto | materia_prima | nueva_materia_prima | omitir
            $table->string('destino', 20)->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('sugerido_id')->nullable();
            $table->string('sugerido_tipo', 20)->nullable();
            $table->unsignedTinyInteger('sugerido_score')->nullable();
            $table->string('nueva_empresa', 20)->nullable();
            $table->string('nueva_formato', 30)->nullable();
            $table->timestamps();

            $table->foreign('carga_id')->references('id')->on('facturas_cargas')->onDelete('cascade');
            $table->index(['carga_id', 'linea']);
        });

        // Bitácora para monitorear cada paso de una carga
        Schema::create('factura_carga_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('carga_id');
            $table->string('nivel', 8)->default('info');              // info | warning | error
            $table->string('evento', 30);                             // subida, en_cola, procesando, transcrita, error, reintento, aprobada...
            $table->string('mensaje', 500)->nullable();
            $table->json('contexto')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('carga_id')->references('id')->on('facturas_cargas')->onDelete('cascade');
            $table->index(['carga_id', 'id']);
        });

        // Memoria de equivalencias: "descripción del proveedor" -> ítem propio (se aprende al aprobar)
        Schema::create('factura_item_alias', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('proveedor_rut');
            $table->string('descripcion_norm', 160);
            $table->string('destino', 20);                            // subproducto | materia_prima
            $table->unsignedBigInteger('item_id');
            $table->timestamps();

            $table->unique(['proveedor_rut', 'descripcion_norm']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factura_item_alias');
        Schema::dropIfExists('factura_carga_logs');
        Schema::dropIfExists('factura_carga_items');
        Schema::dropIfExists('facturas_cargas');
    }
};
