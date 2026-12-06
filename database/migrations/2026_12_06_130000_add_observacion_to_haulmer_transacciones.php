<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('haulmer_transacciones', function (Blueprint $table) {
            if (!Schema::hasColumn('haulmer_transacciones', 'observacion')) {
                $table->string('observacion', 160)->nullable(); // p. ej. medio de pago distinto entre caja y POS
            }
        });
    }

    public function down(): void
    {
        Schema::table('haulmer_transacciones', function (Blueprint $table) {
            $table->dropColumn('observacion');
        });
    }
};
