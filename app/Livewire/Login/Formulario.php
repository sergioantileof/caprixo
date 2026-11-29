<?php

namespace App\Livewire\Login;

use App\Models\User;
use App\Jobs\Email\EmailEnvioOTP;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Formulario extends Component
{

    public bool $reenviar = false;
    public string $email;
    public string $password;
    public ?string $mensaje;
    
    protected array $rules = [
        'email' => ['required', 'string', 'email', 'max:255'],
        'password' => ['required', 'string', 'min:8'],
    ];

    public function boot()
    {
        $this->mensaje = NULL;
    }

    public function login()
    {
        
        $this->validate($this->rules);

        $user = User::where("email", "=", $this->email)->first();
        $email_verified_at = (!empty($user)) ? $user->email_verified_at : NULL;

        if(empty($user))
        {
            $this->mensaje = 'Usuario no registrado';
            return $this->mensaje;
        }

        if(!empty($user) && empty($email_verified_at))
        {
            $this->reenviar = true;
            $this->mensaje = 'El email no ha sido validado';
            return $this->mensaje;
        }

        $auth = Auth::attempt(['email' => $this->email, 'password' => $this->password]);

        if($auth)
        {
        
            return $this->redirect(route('productos'), navigate: true);
        
        }elseif(!$auth){
            
            $this->mensaje = 'Las credenciales no coinciden';

        }

    }

    public function enviarOtpEmail()
    {
        $this->validate($this->rules);

        $user = User::where("email", "=", $this->email)->first();
        $nombre = $user->name . ' ' . $user->lastname;
        $userId = $user->id;
        
        EmailEnvioOTP::dispatch($this->email, $nombre, "registro");

        return $this->redirect(route('verificacion', [$userId]), navigate: true);

    }   

    public function render()
    {
        return view('livewire.login.formulario');
    }
}
