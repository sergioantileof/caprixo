<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $categorias = [
            [
                'titulo' => 'pizzas', 
                'slug' => 'pizzas', 
                'imagen' => 'https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=900&q=80', 
                'activo' => false, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'panadería', 
                'slug' => 'panadería', 
                'imagen' => 'https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=900&q=80', 
                'activo' => true, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'empanadas', 
                'slug' => 'empanadas', 
                'imagen' => 'https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=900&q=80', 
                'activo' => true, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'pastelería', 
                'slug' => 'pasteleria',
                'imagen' => 'https://media.istockphoto.com/id/1161516088/es/foto/alfajores-latinoamericano-peruano-chileno-chileno-peruano-peruano-alfajores-galletas-whith.webp?a=1&b=1&s=612x612&w=0&k=20&c=_pLibPoNEI48wUVZebWK-4a8hzYrZ3rknwj87lIy6l4=', 
                'activo' => false, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
        ];

        DB::table('categorias')->insert($categorias);
    }
}
