<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * neto_unidad pasa de integer a decimal(12,2) para guardar centavos.
     */
    public function up(): void
    {
        Schema::table('materia_primas', function (Blueprint $table) {
            $table->decimal('neto_unidad', 12, 2)->change();
        });

        // Recalcula los registros existentes (antes estaban redondeados a entero).
        // neto * 1.0 evita la división entera en PostgreSQL; funciona igual en MySQL.
        DB::table('materia_primas')
            ->where('cantidad', '>', 0)
            ->update(['neto_unidad' => DB::raw('ROUND(neto * 1.0 / cantidad, 2)')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materia_primas', function (Blueprint $table) {
            $table->integer('neto_unidad')->change();
        });
    }
};
