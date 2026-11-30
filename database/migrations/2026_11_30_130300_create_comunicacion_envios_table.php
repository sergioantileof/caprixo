<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Un registro por cada mensaje enviado (email o WhatsApp), asociado al usuario. */
    public function up(): void
    {
        Schema::create('comunicacion_envios', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();  // destinatario (null solo en chats con números no registrados)
            $table->unsignedBigInteger('campana_id')->nullable()->index();
            $table->unsignedBigInteger('plantilla_id')->nullable();
            $table->string('canal', 10);                                  // email | whatsapp
            $table->string('tipo', 12)->default('individual');            // individual | masivo | chat
            $table->string('destino', 255);                               // email o teléfono E.164
            $table->string('asunto', 200)->nullable();
            $table->longText('contenido')->nullable();                    // lo que se envió ya con variables
            $table->string('estado', 12)->default('en_cola');             // en_cola, enviado, entregado, leido, fallido, rebotado, cancelado
            $table->string('proveedor_id', 191)->nullable()->index();     // message-id de Brevo o wamid de Meta
            $table->text('error')->nullable();
            $table->timestamp('enviado_at')->nullable();
            $table->timestamp('entregado_at')->nullable();
            $table->timestamp('leido_at')->nullable();
            $table->timestamp('clic_at')->nullable();
            $table->unsignedSmallInteger('clics')->default(0);
            $table->unsignedBigInteger('enviado_por')->nullable();        // administrador que lo envió
            $table->timestamps();

            $table->index(['canal', 'estado']);
            $table->index('created_at');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('campana_id')->references('id')->on('comunicacion_campanas')->nullOnDelete();
            $table->foreign('plantilla_id')->references('id')->on('comunicacion_plantillas')->nullOnDelete();
            $table->foreign('enviado_por')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacion_envios');
    }
};
