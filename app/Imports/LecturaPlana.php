<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

/** Lee la primera hoja del Excel como matriz simple (sin interpretar encabezados). */
class LecturaPlana implements ToArray
{
    public array $filas = [];

    public function array(array $array): void
    {
        $this->filas = $array;
    }
}
