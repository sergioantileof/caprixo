<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EstadosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $estados = [
            [
                'titulo' => 'activo', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'inactivo', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'pendiente', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'recibido', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'en proceso', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'en despacho', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'entregado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'pagado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'rechazado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'anulado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'verificado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],
            [
                'titulo' => 'utilizado', 
                'created_at' => NOW(), 
                'updated_at' => NOW()
            ],

        ];

        DB::table('estados')->insert($estados);
    }
}
