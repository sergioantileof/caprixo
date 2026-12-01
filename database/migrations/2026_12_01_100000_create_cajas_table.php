<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id(); // el id es el folio de la caja
            $table->unsignedBigInteger('user_id');                       // responsable
            // = user_id mientras la caja está abierta y NULL al cerrarla. Al ser único, la base de datos
            // impide que un usuario tenga dos cajas abiertas, pero permite abrir una nueva tras cerrar.
            $table->unsignedBigInteger('usuario_abierta')->nullable()->unique();
            $table->string('estado', 10)->default('abierta')->index();    // abierta | cerrada
            $table->timestamp('abierta_at');
            $table->timestamp('cerrada_at')->nullable();
            $table->integer('monto_inicial')->default(0);
            $table->string('nota_apertura', 255)->nullable();
            $table->unsignedBigInteger('cerrada_por')->nullable();

            // Foto del cierre (se guarda para que el historial no cambie si después se modifican datos)
            $table->integer('n_ventas')->nullable();
            $table->integer('total_ventas')->nullable();
            $table->integer('total_descuentos')->nullable();
            $table->integer('total_ingresos')->nullable();
            $table->integer('total_retiros')->nullable();
            $table->integer('total_gastos')->nullable();
            $table->integer('total_esperado')->nullable();
            $table->integer('total_declarado')->nullable();
            $table->integer('total_faltante')->nullable();
            $table->integer('total_sobrante')->nullable();
            $table->json('cierre')->nullable();                          // detalle por medio de pago
            $table->string('nota_cierre', 500)->nullable();

            // Revisión de un administrador
            $table->unsignedBigInteger('aprobada_por')->nullable();
            $table->timestamp('aprobada_at')->nullable();
            $table->string('nota_aprobacion', 255)->nullable();

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('cerrada_por')->references('id')->on('users')->nullOnDelete();
            $table->foreign('aprobada_por')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_id', 'abierta_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
