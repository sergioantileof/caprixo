<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subproductos', function (Blueprint $table) {
            $table->decimal('precio_compra_neto', 12, 2)->nullable()->after('precio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subproductos', function (Blueprint $table) {
            $table->dropColumn('precio_compra_neto');
        });
    }
};
