<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $productos = [
            //pizzas
            [
                'titulo' => 'pepperoni', 
                'slug' => 'pizza-napolitana-pepperoni', 
                'activo' => false, 
                'subcategoria_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'pollo', 
                'slug' => 'pizza-napolitana-pollo', 
                'activo' => false, 
                'subcategoria_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'champiñon', 
                'slug' => 'pizza-napolitana-champiñon', 
                'activo' => false, 
                'subcategoria_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

            //panes
            [
                'titulo' => 'amasado', 
                'slug' => 'panaderia-pan-amasado', 
                'activo' => true, 
                'subcategoria_id' => 2, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'dobladitas', 
                'slug' => 'panaderia-pan-dobladitas', 
                'activo' => true, 
                'subcategoria_id' => 2, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            
            //empanadas
            [
                'titulo' => 'pino', 
                'slug' => 'empanada-horno-pino', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'napolitana', 
                'slug' => 'empanada-horno-napolitana', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'queso', 
                'slug' => 'empanada-horno-queso', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'queso aceituna', 
                'slug' => 'empanada-horno-queso-aceituna', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'queso champiñon', 
                'slug' => 'empanada-horno-queso-champiñon', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'queso mechada', 
                'slug' => 'empanada-horno-queso-mechada', 
                'activo' => true, 
                'subcategoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
        ];

        DB::table('productos')->insert($productos);
    }
}
