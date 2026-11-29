<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubproductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $subproductos = [
            [
                'slug' => 'pizza-napolitana-pepperoni-individual', 
                'subtitulo' => 'individual', 
                'precio' => 5490, 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'mozzarella, pepperoni y un hilo de oliva. Horneada en horno de piedra', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 1, 
                'estado_id' => 1, 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-pepperoni-mediana', 
                'subtitulo' => 'mediana', 
                'precio' => 8990, 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'mozzarella, pepperoni y un hilo de oliva. Horneada en horno de piedra', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 1, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-pepperoni-familiar', 
                'subtitulo' => 'familiar', 
                'precio' => 14990, 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'mozzarella, pepperoni y un hilo de oliva. Horneada en horno de piedra', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 1, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

            [
                'slug' => 'pizza-napolitana-pollo-saltado-individual', 
                'subtitulo' => 'individual', 
                'precio' =>  5490, 
                'imagen' => 'https://images.unsplash.com/photo-1655673654158-9f7285b7d1ea?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8cGl6emElMjBuYXBvbGl0YW5hJTIwcG9sbG98ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 2, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-pollo-saltado-mediana', 
                'subtitulo' => 'mediana', 
                'precio' =>  8990, 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 2, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-pollo-saltado-familiar', 
                'subtitulo' => 'familiar', 
                'precio' =>  14990, 
                'imagen' => 'https://images.unsplash.com/photo-1628840042765-356cda07504e?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8M3x8cGl6emElMjBuYXBvbGl0YW5hJTIwcGVwZXJvbml8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 2, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

            [
                'slug' => 'pizza-napolitana-champiñon-individual',
                'subtitulo' => 'individual', 
                'precio' =>  5490, 
                'imagen' => 'https://images.unsplash.com/photo-1724116382291-02878f4a13e5?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cGl6emElMjBuYXBvbGl0YW5hJTIwY2hhbXBpJUMzJUIxb258ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 3, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-champiñon-mediana',
                'subtitulo' => 'mediana', 
                'precio' =>  8990, 
                'imagen' => 'https://images.unsplash.com/photo-1724116382291-02878f4a13e5?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cGl6emElMjBuYXBvbGl0YW5hJTIwY2hhbXBpJUMzJUIxb258ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 3, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'pizza-napolitana-champiñon-familiar',
                'subtitulo' => 'familiar', 
                'precio' =>  14990, 
                'imagen' => 'https://images.unsplash.com/photo-1724116382291-02878f4a13e5?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cGl6emElMjBuYXBvbGl0YW5hJTIwY2hhbXBpJUMzJUIxb258ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'pollo saltado, mozzarella y aceitunas: la clásica favorita de toda la familia', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => false,
                'producto_id' => 3, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],            

            [
                'slug' => 'panaderia-pan-amasado',
                'subtitulo' => 'unidad', 
                'precio' => 250, 
                'imagen' => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8Mnx8cGFuJTIwYW1hc2Fkb3xlbnwwfHwwfHx8MA%3D%3D', 
                'descripcion' => 'pan casero tradicional horneado en piedra. Bolsa de 6 unidades, ideal para el once.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 4, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'panaderia-pan-dobladitas',
                'subtitulo' => 'unidad', 
                'precio' => 300, 
                'imagen' => 'https://media.istockphoto.com/id/2214702738/es/foto/pan-t%C3%ADpico-chileno-delicioso-doblado-dobladitas.webp?a=1&b=1&s=612x612&w=0&k=20&c=WHxJ2BLyThFwRNlhHrjc5aCNPECzsfLZfLsgow6rn8k=', 
                'descripcion' => 'pan italiano de corteza crocante y miga alveolada, horneado a diario', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 5, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

            [
                'slug' => 'empanadas-horno-pino',
                'subtitulo' => 'unidad', 
                'precio' => 2200, 
                'imagen' => 'https://media.istockphoto.com/id/2015930635/es/foto/variedad-de-empanadas-chilenas-antecedentes-de-la-comida-de-chile-ingredientes-frescos-sobre.webp?a=1&b=1&s=612x612&w=0&k=20&c=DDZ4AZ2dkwXm5r0MQordcZFNChcjESeT-YPI0Bza5cg=', 
                'descripcion' => 'carne cortada a cuchillo, cebolla cocida a la perfección, huevo duro y aceitunas.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 6, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'empanadas-horno-napolitana',
                'subtitulo' => 'unidad', 
                'precio' => 2200, 
                'imagen' => 'https://media.istockphoto.com/id/179259625/es/foto/empanadas-argentinas.webp?a=1&b=1&s=612x612&w=0&k=20&c=kkdzAkGT5us5qO8JOiLMpC-jTZg6CKpUMJemxizPP08=', 
                'descripcion' => 'combinación cremosa de queso mozzarella, jamón, tomates frescos y aceitunas.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 7, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'empanadas-horno-queso',
                'subtitulo' => 'unidad', 
                'precio' => 2200, 
                'imagen' => 'https://media.istockphoto.com/id/2005201316/es/foto/hornear-deliciosas-empanadas-argentinas-con-pollo-y-verduras.webp?a=1&b=1&s=612x612&w=0&k=20&c=DO44ixr3mq3h26epfIc2oAsehyxrV1n4kLOLpYcZ5HE=', 
                'descripcion' => 'masa frita al momento, crocante por fuera y rellena de queso bien derretido.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 8, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'empanadas-horno-queso-aceituna',
                'subtitulo' => 'unidad', 
                'precio' => 2200, 
                'imagen' => 'https://images.unsplash.com/photo-1760446260022-b9d485ee80b0?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8OHx8RW1wYW5hZGElMjBob3JubyUyMHF1ZXNvJTIwYWNlaXR1bmF8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'masa frita al momento, crocante por fuera y rellena de queso bien derretido con abundante aceitunas.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 9, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'empanadas-horno-queso-champiñon',
                'subtitulo' => 'unidad', 
                'precio' => 2200, 
                'imagen' => 'https://media.istockphoto.com/id/1361801407/es/foto/empanadas-argentinas.webp?a=1&b=1&s=612x612&w=0&k=20&c=7Mk7YB7TvXNmd3hVqN1wXaS-pYDOyt7uvPqv7-XwZCo=', 
                'descripcion' => 'combinación cremosa de queso mozzarella y champiñones saltados.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true,
                'producto_id' => 10, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'slug' => 'empanadas-horno-queso-mechada',
                'subtitulo' => 'unidad', 
                'precio' => 3000, 
                'imagen' => 'https://images.unsplash.com/photo-1624128082323-beb6b8b508db?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8N3x8ZW1wYW5hZGElMjBxdWVzbyUyMG1lY2hhZGF8ZW58MHx8MHx8fDA%3D', 
                'descripcion' => 'combinación cremosa de queso mozzarella y carne desmechada.', 
                'cantidad' => 10, 
                'enstock' => true, 
                'activo' => true, 
                'producto_id' => 11, 
                'estado_id' => 1,
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

        ];

        DB::table('subproductos')->insert($subproductos);
    }
}
