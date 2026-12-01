<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedido_encabezados', function (Blueprint $table) {
            $table->unsignedBigInteger('caja_id')->nullable()->after('cliente_id')->index();
            $table->string('anulado_motivo', 200)->nullable();
            $table->unsignedBigInteger('anulado_por')->nullable();
            $table->timestamp('anulado_at')->nullable();
            $table->foreign('caja_id')->references('id')->on('cajas')->nullOnDelete();
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->unsignedBigInteger('caja_id')->nullable()->index();
            $table->foreign('caja_id')->references('id')->on('cajas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropForeign(['caja_id']);
            $table->dropColumn('caja_id');
        });
        Schema::table('pedido_encabezados', function (Blueprint $table) {
            $table->dropForeign(['caja_id']);
            $table->dropColumn(['caja_id', 'anulado_motivo', 'anulado_por', 'anulado_at']);
        });
    }
};
