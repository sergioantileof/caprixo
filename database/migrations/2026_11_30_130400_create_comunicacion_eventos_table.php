<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bitácora cruda de los webhooks (Brevo y Meta) para auditoría y depuración. */
    public function up(): void
    {
        Schema::create('comunicacion_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('canal', 10);
            $table->string('evento', 40);
            $table->string('proveedor_id', 191)->nullable()->index();
            $table->unsignedBigInteger('envio_id')->nullable()->index();
            $table->json('payload')->nullable();
            $table->boolean('procesado')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacion_eventos');
    }
};
