<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubproductosImagenesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $subproductosImagenes = [
            [
                'titulo' => 'individual', 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'individual', 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 2, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'mediana', 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 3, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1655673654158-9f7285b7d1ea?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8cGl6emElMjBuYXBvbGl0YW5hJTIwcG9sbG98ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 4, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1655673654158-9f7285b7d1ea?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8cGl6emElMjBuYXBvbGl0YW5hJTIwcG9sbG98ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 5, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1679310249395-ae267ae0d273?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcG9sbG98ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 6, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1724116382291-02878f4a13e5?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cGl6emElMjBuYXBvbGl0YW5hJTIwY2hhbXBpJUMzJUIxb258ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 7, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1679310249395-ae267ae0d273?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcG9sbG98ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 8, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1548228586-171fb0887ac0?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cGl6emElMjBuYXBvbGl0YW5hJTIwY2hhbXBpJUMzJUIxb258ZW58MHx8MHx8fDA%3D', 
                'activo' => true,
                'subproducto_id' => 9, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8cGFuJTIwYW1hc2Fkb3xlbnwwfHwwfHx8MA%3D%3D', 
                'activo' => true,
                'subproducto_id' => 10, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://media.istockphoto.com/id/2015930635/es/foto/variedad-de-empanadas-chilenas-antecedentes-de-la-comida-de-chile-ingredientes-frescos-sobre.webp?a=1&b=1&s=612x612&w=0&k=20&c=DDZ4AZ2dkwXm5r0MQordcZFNChcjESeT-YPI0Bza5cg=', 
                'activo' => true, 
                'subproducto_id' => 11, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://media.istockphoto.com/id/2015930635/es/foto/variedad-de-empanadas-chilenas-antecedentes-de-la-comida-de-chile-ingredientes-frescos-sobre.webp?a=1&b=1&s=612x612&w=0&k=20&c=DDZ4AZ2dkwXm5r0MQordcZFNChcjESeT-YPI0Bza5cg=', 
                'activo' => true, 
                'subproducto_id' => 12,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://media.istockphoto.com/id/179259625/es/foto/empanadas-argentinas.webp?a=1&b=1&s=612x612&w=0&k=20&c=kkdzAkGT5us5qO8JOiLMpC-jTZg6CKpUMJemxizPP08=', 
                'activo' => true, 
                'subproducto_id' => 13,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://media.istockphoto.com/id/2005201316/es/foto/hornear-deliciosas-empanadas-argentinas-con-pollo-y-verduras.webp?a=1&b=1&s=612x612&w=0&k=20&c=DO44ixr3mq3h26epfIc2oAsehyxrV1n4kLOLpYcZ5HE=', 
                'activo' => true, 
                'subproducto_id' => 14,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1760446260022-b9d485ee80b0?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8OHx8RW1wYW5hZGElMjBob3JubyUyMHF1ZXNvJTIwYWNlaXR1bmF8ZW58MHx8MHx8fDA%3D', 
                'activo' => true, 
                'subproducto_id' => 15,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://media.istockphoto.com/id/1361801407/es/foto/empanadas-argentinas.webp?a=1&b=1&s=612x612&w=0&k=20&c=7Mk7YB7TvXNmd3hVqN1wXaS-pYDOyt7uvPqv7-XwZCo=', 
                'activo' => true, 
                'subproducto_id' => 16,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'unidad', 
                'imagen' => 'https://images.unsplash.com/photo-1624128082323-beb6b8b508db?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8N3x8ZW1wYW5hZGElMjBxdWVzbyUyMG1lY2hhZGF8ZW58MHx8MHx8fDA%3D', 
                'activo' => true, 
                'subproducto_id' => 17,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],                                                

        ];

        DB::table('subproductos_imagenes')->insert($subproductosImagenes);
    }
}
