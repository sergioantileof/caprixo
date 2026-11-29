<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(UserSeeder::class);
        $this->call(EstadosSeeder::class);  
        // $this->call(CategoriaSeeder::class);  
        // $this->call(SubcategoriaSeeder::class);
        // $this->call(ProductoSeeder::class);  
        // $this->call(SubproductoSeeder::class);
        // $this->call(SubproductosImagenesSeeder::class);
        // $this->call(SubproductosAtributosSeeder::class);
              
    }
}
