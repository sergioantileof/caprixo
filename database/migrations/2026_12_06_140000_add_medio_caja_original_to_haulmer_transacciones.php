<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('haulmer_transacciones', function (Blueprint $table) {
            if (!Schema::hasColumn('haulmer_transacciones', 'medio_caja_original')) {
                $table->string('medio_caja_original', 20)->nullable(); // medio con que estaba la venta en caja antes de igualarlo al POS
            }
        });
    }

    public function down(): void
    {
        Schema::table('haulmer_transacciones', function (Blueprint $table) {
            $table->dropColumn('medio_caja_original');
        });
    }
};
