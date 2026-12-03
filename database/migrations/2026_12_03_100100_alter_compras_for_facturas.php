<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adapta compras_encabezados / compras_productos a facturas reales:
 *  - Cada línea apunta a UN subproducto O a UNA materia prima (dos FK reales + CHECK), en vez de un
 *    polimórfico (itemable_type/id) que perdería las claves foráneas y rompería las consultas de stock.
 *  - Cantidades decimales (kilos), precio unitario neto con decimales, descuentos e impuestos adicionales.
 *  - Se guarda el archivo de la factura en la compra.
 * Cada cambio comprueba si la columna ya existe: tu base puede tener columnas que no están en las migraciones antiguas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras_encabezados', function (Blueprint $table) {
            if (!Schema::hasColumn('compras_encabezados', 'proveedor_id')) {
                $table->unsignedBigInteger('proveedor_id')->nullable()->index();
            }
            if (!Schema::hasColumn('compras_encabezados', 'factura_carga_id')) {
                $table->unsignedBigInteger('factura_carga_id')->nullable()->index();
            }
            if (!Schema::hasColumn('compras_encabezados', 'archivo_path')) {
                $table->string('archivo_path', 255)->nullable();       // imagen / PDF de la factura
            }
            foreach (['exento', 'otros_impuestos', 'descuento'] as $col) {
                if (!Schema::hasColumn('compras_encabezados', $col)) {
                    $table->integer($col)->default(0);
                }
            }
        });

        Schema::table('compras_productos', function (Blueprint $table) {
            if (!Schema::hasColumn('compras_productos', 'materia_prima_id')) {
                $table->unsignedBigInteger('materia_prima_id')->nullable()->index();
                $table->foreign('materia_prima_id')->references('id')->on('materia_primas')->onDelete('cascade');
            }
            if (!Schema::hasColumn('compras_productos', 'precio_unitario_neto')) {
                $table->decimal('precio_unitario_neto', 14, 4)->nullable();
            }
            if (!Schema::hasColumn('compras_productos', 'descripcion')) {
                $table->string('descripcion', 255)->nullable();        // texto tal como venía en la factura
            }
            if (!Schema::hasColumn('compras_productos', 'codigo_proveedor')) {
                $table->string('codigo_proveedor', 60)->nullable();
            }
            if (!Schema::hasColumn('compras_productos', 'unidad')) {
                $table->string('unidad', 20)->nullable();
            }
            if (!Schema::hasColumn('compras_productos', 'descuento')) {
                $table->integer('descuento')->default(0);
            }
        });

        // Kilos y litros llegan con decimales; y la línea puede ser de una materia prima (sin subproducto)
        Schema::table('compras_productos', function (Blueprint $table) {
            $table->decimal('cantidad', 14, 3)->change();
            $table->unsignedBigInteger('subproducto_id')->nullable()->change();
        });

        // Exactamente uno de los dos
        $driver = DB::getDriverName();
        if (in_array($driver, ['pgsql', 'mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE compras_productos ADD CONSTRAINT compras_productos_un_solo_item
                CHECK ((subproducto_id IS NOT NULL AND materia_prima_id IS NULL) OR (subproducto_id IS NULL AND materia_prima_id IS NOT NULL))');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE compras_productos DROP CONSTRAINT IF EXISTS compras_productos_un_solo_item');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE compras_productos DROP CONSTRAINT compras_productos_un_solo_item');
        }

        Schema::table('compras_productos', function (Blueprint $table) {
            $table->dropForeign(['materia_prima_id']);
            $table->dropColumn(['materia_prima_id', 'precio_unitario_neto', 'descripcion', 'codigo_proveedor', 'unidad', 'descuento']);
        });
        Schema::table('compras_encabezados', function (Blueprint $table) {
            $table->dropColumn(['factura_carga_id', 'archivo_path', 'exento', 'otros_impuestos', 'descuento']);
        });
    }
};
