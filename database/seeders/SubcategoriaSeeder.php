<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubcategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subcategorias = [
            [
                'titulo' => 'napolitana', 
                'slug' => 'pizza-napolitana', 
                'imagen' => 'https://images.unsplash.com/photo-1595708684082-a173bb3a06c5?auto=format&fit=crop&w=900&q=80', 
                'descripcion' => 'masa artesanal horneada al horno de piedra, en cuatro estilos distintos.', 
                'activo' => false, 
                'categoria_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'panes', 
                'slug' => 'panaderia-pan', 
                'imagen' => 'https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=900&q=80', 
                'descripcion' => 'doradas de a poco, con rellenos generosos y masa liviana.', 
                'activo' => true, 
                'categoria_id' => 2, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'horno', 
                'slug' => 'empanada-horno', 
                'imagen' => 'https://images.unsplash.com/photo-1679310249395-ae267ae0d273?auto=format&fit=crop&w=900&q=80', 
                'descripcion' => 'el complemento perfecto para la once o para acompañar cualquier plato.', 
                'activo' => true, 
                'categoria_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'chilenos', 
                'slug' => 'pasteleria-chilena', 
                'imagen' => 'https://media.istockphoto.com/id/1161516088/es/foto/alfajores-latinoamericano-peruano-chileno-chileno-peruano-peruano-alfajores-galletas-whith.webp?a=1&b=1&s=612x612&w=0&k=20&c=_pLibPoNEI48wUVZebWK-4a8hzYrZ3rknwj87lIy6l4=', 
                'descripcion' => 'el complemento perfecto para media tarde acompañado de un cafecito.', 
                'activo' => false, 
                'categoria_id' => 4, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'tortas', 
                'slug' => 'pasteleria-tortas', 
                'imagen' => 'https://images.unsplash.com/photo-1606983340126-99ab4feaa64a?w=900&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8dG9ydGFzfGVufDB8fDB8fHww', 
                'descripcion' => 'ideal para celebrar a tus seres queridos en el día de su cumpleaños.', 
                'activo' => false, 
                'categoria_id' => 4, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],            
        ];

        DB::table('subcategorias')->insert($subcategorias);
    }
}
