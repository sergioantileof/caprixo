<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Consentimiento (opt-in) y bajas por usuario y canal. */
    public function up(): void
    {
        Schema::create('comunicacion_preferencias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->boolean('email_ok')->default(false);
            $table->boolean('wsp_ok')->default(false);
            $table->timestamp('email_ok_at')->nullable();
            $table->timestamp('wsp_ok_at')->nullable();
            $table->string('origen', 40)->nullable();          // manual, registro, tienda, importacion...
            $table->timestamp('baja_email_at')->nullable();
            $table->timestamp('baja_wsp_at')->nullable();
            $table->string('motivo_baja', 120)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacion_preferencias');
    }
};
