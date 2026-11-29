<?php

namespace App\Services;

use Illuminate\Support\Facades\Session;

class CarroGestionService 
{

    public static function addCarro(object $cart, int $productId, int $precio, string $categoria, string $subcategoria, string $producto, string $subproducto, string $imagen, ?int $cantidad = 1): void
    {

        if( $cart->has($productId) )
        {
            $cart->transform(function ($item, $key) use($productId) {

                if($key === $productId)
                {
                    $cantidadActual = $item['cantidad'];
                    $precioActual = $item['precio'];
                    $cantidadNueva = $cantidadActual + 1;
                    $totalNuevo = $cantidadNueva * $precioActual;
                    $item['cantidad'] = $cantidadNueva;
                    $item['total'] = $totalNuevo;                    
                }

                return $item;

            });
        
        }else
        {

            $cart[$productId] = [
                'id' => $productId,
                'categoria' => $categoria,
                'subcategoria' => $subcategoria,
                'producto' => $producto,
                'subproducto' => $subproducto,
                'imagen' => $imagen,
                'precio' => $precio,
                'cantidad' => $cantidad,
                'total' => $precio * $cantidad,
                'precio_original' => $precio,
                'descuento_codigo' => NULL,
                'descuento_metodo' => NULL,
                'descuento_valor' => NULL,
                'extras' => []
            ];

        }

        // Guardamos el arreglo actualizado en la sesión de Laravel
        Session::put('cart', collect($cart));

    }

    public static function deleteCarro(): void
    {
        Session::forget('cart');
    }

    public static function removeCart(object $cart, int $idProducto): void
    {
        $cart->forget($idProducto); 
        Session::put('cart', collect($cart));
    }

    public static function updateCart(object $cart, int $productId, string $accion): void
    {
        $suma = ($accion === 'inc') ? 1 : -1;

        if( $cart->has($productId) )
        {

            $cart->transform(function ($item, $key) use($productId, $suma) {

                if($key === $productId)
                {
                    $cantidadActual = $item['cantidad'];
                    $precioActual = $item['precio'];
                    $cantidadNueva = $cantidadActual + $suma;
                    $totalNuevo = $cantidadNueva * $precioActual;
                    $item['cantidad'] = $cantidadNueva;
                    $item['total'] = $totalNuevo;                    
                }

                return $item;

            });
        
        }
        
        Session::put('cart', collect($cart));

    }

}