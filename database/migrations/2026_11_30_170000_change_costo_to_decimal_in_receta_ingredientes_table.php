<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** El costo de cada línea de ingrediente pasa de entero a decimal(14,2) para no perder centavos. */
    public function up(): void
    {
        Schema::table('receta_ingredientes', function (Blueprint $table) {
            $table->decimal('costo', 14, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('receta_ingredientes', function (Blueprint $table) {
            $table->integer('costo')->default(0)->change();
        });
    }
};
