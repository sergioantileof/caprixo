<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facturas_cargas', function (Blueprint $table) {
            if (!Schema::hasColumn('facturas_cargas', 'gasto_estado')) {
                $table->string('gasto_estado', 12)->nullable()->index();   // enviado | omitido | error
                $table->unsignedBigInteger('gasto_id')->nullable();         // id del movimiento en App Gastos
                $table->string('gasto_error', 500)->nullable();
                $table->timestamp('gasto_at')->nullable();
                $table->json('gasto_datos')->nullable();                    // lo elegido por el usuario, para reintentar
            }
        });
    }

    public function down(): void
    {
        Schema::table('facturas_cargas', function (Blueprint $table) {
            $table->dropColumn(['gasto_estado', 'gasto_id', 'gasto_error', 'gasto_at', 'gasto_datos']);
        });
    }
};
