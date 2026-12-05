<?php

namespace App\Services;

use App\Models\MateriaPrima;

/**
 * Lee y valida el archivo de importación de materias primas.
 * No usa base de datos ni el framework: recibe los datos ya cargados (RUT de proveedores
 * y materias primas existentes), así se puede probar de forma aislada.
 */
class MateriaPrimaImportService
{
    public const MAX_FILAS = 2000;
    private const MAX_INT = 2147483647; // columnas integer de la tabla

    /** Columnas del archivo, en orden. */
    public const COLUMNAS = [
        'empresa'       => ['obligatorio' => true,  'tipo' => 'Texto',   'detalle' => 'Amasandería o Centro Market'],
        'categoria'     => ['obligatorio' => true,  'tipo' => 'Texto',   'detalle' => 'Materia prima, Producto (se revende), Insumo o Maquinaria'],
        'titulo'        => ['obligatorio' => true,  'tipo' => 'Texto',   'detalle' => 'Máximo 150 caracteres'],
        'formato'       => ['obligatorio' => true,  'tipo' => 'Texto',   'detalle' => 'Kilo, Bolsa, Unidad o Paquete'],
        'cantidad'      => ['obligatorio' => true,  'tipo' => 'Entero',  'detalle' => 'Mayor o igual a 1'],
        'precio'        => ['obligatorio' => true,  'tipo' => 'Entero',  'detalle' => 'CLP con IVA incluido, mayor o igual a 0'],
        'proveedor_rut' => ['obligatorio' => true,  'tipo' => 'RUT',     'detalle' => 'RUT de un proveedor ya creado, ej.: 76.123.456-K'],
        'estado'        => ['obligatorio' => false, 'tipo' => 'Texto',   'detalle' => 'Activo o Inactivo (vacío = Activo)'],
    ];

    /* ------------------------------------------------------------------ */
    /*  Utilidades de texto                                                */
    /* ------------------------------------------------------------------ */

    /** Minúsculas, sin tildes y con espacios simples. */
    public static function normalizar(mixed $valor): string
    {
        $s = mb_strtolower(trim((string) $valor));
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/\s+/u', ' ', $s);
    }

    public static function normalizarEncabezado(mixed $valor): string
    {
        $s = preg_replace('/[^a-z0-9]+/', '_', self::normalizar(ltrim((string) $valor, "\xEF\xBB\xBF")));

        return trim($s, '_');
    }

    /** Clave para detectar materias primas repetidas. */
    public static function clave(string $empresa, string $formato, int $proveedorId, string $titulo): string
    {
        return $empresa . '|' . $formato . '|' . $proveedorId . '|' . self::normalizar($titulo);
    }

    /** Clave de un RUT: "76123456-K". Devuelve null si el formato no es válido. */
    public static function claveRut(mixed $valor): ?string
    {
        $s = strtoupper(preg_replace('/[\.\s]/', '', trim((string) $valor)));

        if (!preg_match('/^(\d{1,8})-?([0-9K])$/', $s, $m)) {
            return null;
        }

        return ((int) $m[1]) . '-' . $m[2];
    }

    /** Entero tolerante: 1500, 1500.0, "1500", "1.500", "$1.500". */
    private static function entero(mixed $v): array
    {
        if ($v === null || (is_string($v) && trim($v) === '')) {
            return ['vacio' => true, 'valor' => null];
        }
        if (is_bool($v)) {
            return ['vacio' => false, 'valor' => null];
        }
        if (is_int($v)) {
            return ['vacio' => false, 'valor' => $v];
        }
        if (is_float($v)) {
            return ['vacio' => false, 'valor' => abs($v - round($v)) < 1e-9 ? (int) round($v) : null];
        }

        $s = str_replace([' ', '$'], '', trim((string) $v));
        if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^(-?\d+)[.,]0+$/', $s, $m)) {
            $s = $m[1];
        }

        return ['vacio' => false, 'valor' => preg_match('/^-?\d{1,15}$/', $s) ? (int) $s : null];
    }

    /* ------------------------------------------------------------------ */
    /*  Lectura de CSV                                                     */
    /* ------------------------------------------------------------------ */

    /** CSV -> matriz de filas. Detecta separador (; , tab) y codificación (UTF-8 o Windows-1252 de Excel). */
    public static function leerCsv(string $contenido): array
    {
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);

        if (!mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }

        $primera = strtok($contenido, "\r\n") ?: '';
        $separador = ';';
        $mejor = -1;
        foreach ([';', ',', "\t"] as $candidato) {
            $n = substr_count($primera, $candidato);
            if ($n > $mejor) {
                $mejor = $n;
                $separador = $candidato;
            }
        }

        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $contenido);
        rewind($flujo);

        $filas = [];
        while (($fila = fgetcsv($flujo, 0, $separador, '"', '')) !== false) {
            $filas[] = $fila;
        }
        fclose($flujo);

        return $filas;
    }

    /* ------------------------------------------------------------------ */
    /*  Análisis y validación                                              */
    /* ------------------------------------------------------------------ */

    /**
     * @param array $matriz       Filas del archivo; la primera con datos son los encabezados.
     * @param array $proveedores  ['76123456-K' => id_proveedor, ...]
     * @param array $existentes   Claves (ver clave()) de materias primas que ya existen.
     * @return array{fatal: array, ignoradas: array, total: int, filas: array, errores: array, validas: int, con_error: int}
     */
    public static function analizar(array $matriz, array $proveedores, array $existentes = []): array
    {
        $existentes = array_flip($existentes);
        $resultado = ['fatal' => [], 'ignoradas' => [], 'total' => 0, 'filas' => [], 'errores' => [], 'validas' => 0, 'con_error' => 0];

        // Encabezados = primera fila con contenido
        $indiceEncabezado = null;
        foreach ($matriz as $i => $fila) {
            if (self::filaVacia($fila)) {
                continue;
            }
            $indiceEncabezado = $i;
            break;
        }

        if ($indiceEncabezado === null) {
            $resultado['fatal'][] = 'El archivo está vacío.';

            return $resultado;
        }

        $posicion = [];
        foreach ($matriz[$indiceEncabezado] as $col => $nombre) {
            $clave = self::normalizarEncabezado($nombre);
            if ($clave === '') {
                continue;
            }
            if (isset(self::COLUMNAS[$clave])) {
                $posicion[$clave] ??= $col;
            } else {
                $resultado['ignoradas'][] = trim((string) $nombre);
            }
        }

        $faltantes = [];
        foreach (self::COLUMNAS as $col => $def) {
            if ($def['obligatorio'] && !isset($posicion[$col])) {
                $faltantes[] = $col;
            }
        }
        if ($faltantes) {
            $resultado['fatal'][] = 'Faltan columnas obligatorias en el encabezado: ' . implode(', ', $faltantes) . '.';

            return $resultado;
        }

        $datos = array_slice($matriz, $indiceEncabezado + 1, null, true);
        $datos = array_filter($datos, fn ($f) => !self::filaVacia($f));

        if (count($datos) > self::MAX_FILAS) {
            $resultado['fatal'][] = 'El archivo tiene ' . count($datos) . ' filas; el máximo por importación es ' . self::MAX_FILAS . '. Divídelo en varios archivos.';

            return $resultado;
        }
        if (!$datos) {
            $resultado['fatal'][] = 'El archivo solo tiene encabezados, no hay filas para importar.';

            return $resultado;
        }

        $empresas = self::mapaOpciones(MateriaPrima::EMPRESAS);
        $categorias = self::mapaOpciones(MateriaPrima::CATEGORIAS);
        // Nombres alternativos que la gente suele escribir
        foreach (['producto' => 'subproducto', 'producto reventa' => 'subproducto', 'reventa' => 'subproducto', 'insumos' => 'insumo', 'maquina' => 'maquinaria', 'maquinarias' => 'maquinaria', 'equipo' => 'maquinaria', 'equipos' => 'maquinaria', 'materia' => 'materia prima', 'materias primas' => 'materia prima'] as $alias => $clave) {
            $categorias[$alias] ??= $clave;
        }
        $formatos = self::mapaOpciones(MateriaPrima::FORMATOS);
        $estados = ['' => 1, 'activo' => 1, '1' => 1, 'inactivo' => 2, '2' => 2];

        $vistas = []; // clave => número de fila (para duplicados dentro del archivo)
        $filasConError = [];

        foreach ($datos as $indice => $fila) {
            $n = $indice + 1; // número de fila tal como se ve en Excel
            $celda = fn (string $col) => isset($posicion[$col]) ? ($fila[$posicion[$col]] ?? null) : null;
            $errores = [];
            $error = function (string $campo, string $mensaje) use (&$errores, $n) {
                $errores[] = ['fila' => $n, 'campo' => $campo, 'mensaje' => $mensaje];
            };

            // Listas cerradas
            $listas = [
                'empresa'   => [$empresas, 'Debe ser: ' . implode(' o ', MateriaPrima::EMPRESAS)],
                'categoria' => [$categorias, 'Debe ser: ' . implode(', ', MateriaPrima::CATEGORIAS)],
                'formato'   => [$formatos, 'Debe ser: ' . implode(', ', MateriaPrima::FORMATOS)],
            ];
            $valores = [];
            foreach ($listas as $campo => [$mapa, $ayuda]) {
                $bruto = trim((string) $celda($campo));
                if ($bruto === '') {
                    $error($campo, 'Es obligatorio.');
                } elseif (!isset($mapa[self::normalizar($bruto)])) {
                    $error($campo, "Valor \"$bruto\" no válido. $ayuda.");
                } else {
                    $valores[$campo] = $mapa[self::normalizar($bruto)];
                }
            }

            // Título
            $titulo = trim((string) $celda('titulo'));
            if ($titulo === '') {
                $error('titulo', 'Es obligatorio.');
            } elseif (mb_strlen($titulo) > 150) {
                $error('titulo', 'Máximo 150 caracteres (tiene ' . mb_strlen($titulo) . ').');
            }

            // Enteros
            $cantidad = self::entero($celda('cantidad'));
            if ($cantidad['vacio']) {
                $error('cantidad', 'Es obligatorio.');
            } elseif ($cantidad['valor'] === null) {
                $error('cantidad', 'Debe ser un número entero, sin decimales.');
            } elseif ($cantidad['valor'] < 1 || $cantidad['valor'] > self::MAX_INT) {
                $error('cantidad', 'Debe ser mayor o igual a 1.');
            }

            $precio = self::entero($celda('precio'));
            if ($precio['vacio']) {
                $error('precio', 'Es obligatorio.');
            } elseif ($precio['valor'] === null) {
                $error('precio', 'Debe ser un número entero en pesos, sin decimales.');
            } elseif ($precio['valor'] < 0 || $precio['valor'] > self::MAX_INT) {
                $error('precio', 'Debe ser mayor o igual a 0.');
            }

            // Proveedor por RUT
            $rutBruto = trim((string) $celda('proveedor_rut'));
            $proveedorId = null;
            if ($rutBruto === '') {
                $error('proveedor_rut', 'Es obligatorio.');
            } elseif (($claveRut = self::claveRut($rutBruto)) === null) {
                $error('proveedor_rut', "RUT \"$rutBruto\" con formato inválido (ej.: 76.123.456-K).");
            } elseif (!isset($proveedores[$claveRut])) {
                $error('proveedor_rut', "No existe un proveedor con RUT $rutBruto. Créalo antes en Proveedores.");
            } else {
                $proveedorId = (int) $proveedores[$claveRut];
            }

            // Estado (opcional)
            $estadoBruto = self::normalizar($celda('estado'));
            $estadoId = null;
            if (!array_key_exists($estadoBruto, $estados)) {
                $error('estado', 'Valor "' . trim((string) $celda('estado')) . '" no válido. Debe ser Activo o Inactivo.');
            } else {
                $estadoId = $estados[$estadoBruto];
            }

            // Duplicados (solo si lo anterior está bien)
            if (!$errores) {
                $clave = self::clave($valores['empresa'], $valores['formato'], $proveedorId, $titulo);
                if (isset($vistas[$clave])) {
                    $error('titulo', 'Repetida: es igual a la fila ' . $vistas[$clave] . ' (misma empresa, formato, proveedor y título).');
                } elseif (isset($existentes[$clave])) {
                    $error('titulo', 'Ya existe en el sistema una materia prima igual (misma empresa, formato, proveedor y título).');
                } else {
                    $vistas[$clave] = $n;
                }
            }

            if ($errores) {
                $filasConError[$n] = true;
                array_push($resultado['errores'], ...$errores);
                continue;
            }

            $resultado['filas'][] = [
                'fila'         => $n,
                'empresa'      => $valores['empresa'],
                'categoria'    => $valores['categoria'],
                'titulo'       => $titulo,
                'formato'      => $valores['formato'],
                'cantidad'     => $cantidad['valor'],
                'precio'       => $precio['valor'],
                'proveedor_id' => $proveedorId,
                'estado_id'    => $estadoId,
            ] + MateriaPrima::calcular($precio['valor'], $cantidad['valor']);
        }

        $resultado['total'] = count($datos);
        $resultado['validas'] = count($resultado['filas']);
        $resultado['con_error'] = count($filasConError);

        return $resultado;
    }

    private static function filaVacia(mixed $fila): bool
    {
        foreach ((array) $fila as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return false;
            }
        }

        return true;
    }

    /** ['amasanderia' => 'amasandería', ...] aceptando clave o etiqueta. */
    private static function mapaOpciones(array $opciones): array
    {
        $mapa = [];
        foreach ($opciones as $clave => $etiqueta) {
            $mapa[self::normalizar($clave)] = $clave;
            $mapa[self::normalizar($etiqueta)] = $clave;
        }

        return $mapa;
    }
}
