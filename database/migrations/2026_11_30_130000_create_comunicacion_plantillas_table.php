<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicacion_plantillas', function (Blueprint $table) {
            $table->id();
            $table->string('canal', 10);                 // email | whatsapp
            $table->string('codigo', 60);                // identificador interno
            $table->string('nombre', 120);
            $table->string('asunto', 200)->nullable();   // solo email
            $table->longText('contenido');               // email: HTML con {{variable}} | whatsapp: cuerpo con {{1}}, {{2}}
            $table->json('variables')->nullable();       // whatsapp: orden de variables para {{1}}, {{2}}...
            $table->string('wsp_nombre', 100)->nullable();       // nombre de la plantilla aprobada en Meta
            $table->string('wsp_idioma', 10)->nullable();
            $table->string('wsp_categoria', 20)->nullable();     // marketing | utility | authentication
            $table->string('wsp_estado', 20)->nullable();        // pendiente | aprobada | rechazada | pausada
            $table->boolean('marketing')->default(true);         // true: exige consentimiento (opt-in)
            $table->boolean('activo')->default(true);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();

            $table->unique(['canal', 'codigo']);
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comunicacion_plantillas');
    }
};
