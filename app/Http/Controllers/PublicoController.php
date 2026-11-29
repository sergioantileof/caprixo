<?php

namespace App\Http\Controllers;

use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PublicoController extends Controller
{
    
    public function home()
    {
        return view('publico.home');
    }
    
    public function productos()
    {
        return view('publico.productos');
    } 

    public function contacto()
    {
        return view('publico.contacto');
    } 
    
    public function quienesSomos()
    {
        return view('publico.quienes-somos');
    }

    public function politicas()
    {
        return view('publico.politicas');
    }

    public function registro()
    {
        return view('publico.registro');
    }

    public function verificacion(string $codigo)
    {
        return view('publico.verificacion', compact('codigo'));
    }    

    public function login()
    {
        return view('publico.login');
    } 
    
    public function detalle(string $slug)
    {
        return view('publico.detalle', compact('slug'));
    }
    
    public function carroCompras()
    {
        return view('publico.carro-compras');
    }

    public function verificar()
    {
        return view('publico.verificar');
    }  
    
    public function comprobantePago(int $pedidoId, int $pagoId)
    {
        return view('publico.comprobante-pago', compact('pedidoId', 'pagoId'));
    }      

    public function googleLogin()
    {
        return Socialite::driver('google')->redirect();
    }

    public function googleLoginRespuesta()
    {
        $googleUser = Socialite::driver('google')->user();

        $email = $googleUser->getEmail();

        $user = User::where("email", "=", $email)->first();

        if($user)
        {

            Auth::login($user);
            return redirect()->route('home');            
        
        }elseif(!$user){

            return redirect()->route('login')->with('mensaje', 'No se encontró registrado el email ' . $email . ' debes registrarte.');

        }

    }    
}
