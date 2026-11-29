<?php

namespace App\Livewire\Registro;

use App\Models\User;
use App\Models\OtpCodigo;
use App\Jobs\Email\EmailBienvenida;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class FormularioVerificacion extends Component
{

    public string $codigo;
    public string $email;

    public ?string $codigoOtp1;
    public ?string $codigoOtp2;
    public ?string $codigoOtp3;
    public ?string $codigoOtp4;
    public ?string $codigoOtp5;
    public ?string $codigoOtp6;
    public string $codigoOtp;

    protected array $rules = [
        'name' => ['required', 'string', 'max:60'],
        'lastname' => ['required', 'string', 'max:60'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'celular' => ['required', 'string', 'max:11'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
        'aceptoPolitica' => ['required'],
    ];
    
    public function mount(string $codigo)
    {
        $this->codigo = $codigo;
    }

    public function verificarCodigo()
    {

        $user = User::where("codigo", "=", $this->codigo)->first();
        $codigoCliente = $this->codigoOtp1.$this->codigoOtp2.$this->codigoOtp3.$this->codigoOtp4.$this->codigoOtp5.$this->codigoOtp6;
        $ahora = NOW();

        $userId = $user->id;
        $email = $user->email;
        $this->email = $email;
        $otp = OtpCodigo::where("codigo", "=", $codigoCliente)->where("email", "=", $email)->where("estado_id", "=", 1)->first();
        
        $codigo = (!empty($otp)) ? $otp->codigo : NULL;
        $fechaExpiracion = (!empty($otp)) ? $otp->fecha_expiracion : NULL;

        $ahora = Carbon::parse($codigo);
        $expiracion = Carbon::parse($fechaExpiracion);
        $esMenor = $ahora->lt($expiracion); // true

        if( empty($codigo) )
        {

            $this->dispatch("mensaje", texto:"El código no es correcto.", icono:"error");

        }elseif( $esMenor )
        {

            User::where("id", "=", $userId)->update(['email_verified_at' => NOW()]);
       
            $nombre = $user->name . ' ' . $user->lastname;

            Auth::login($user);
            
            EmailBienvenida::dispatch($email, $nombre);

            return $this->redirect(route('micuenta'), navigate: true);
            
        }else
        {

            $this->dispatch("mensaje", texto:"El código ya expiró.", icono:"error");

        }

    }   

    public function render()
    {
        return view('livewire.registro.formulario-verificacion');
    }
}
