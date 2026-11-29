<?php

namespace App\Livewire\Registro;

use App\Models\User;
use App\Jobs\Email\EmailEnvioOTP;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;

class Formulario extends Component
{

    public string $name;
    public string $lastname;
    public string $email;
    public string $celular;
    public string $password;
    public string $password_confirmation;
    public bool $aceptoPolitica;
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

    public function register()
    {
        $this->validate($this->rules);

        $nombre = $this->name . ' ' . $this->lastname;
        
        EmailEnvioOTP::dispatch($this->email, $nombre, "registro");

        $codigo = Str::uuid()->toString();

        User::create([
            'codigo' => $codigo,
            'name' => $this->name,
            'lastname' => $this->lastname,
            'email' => $this->email,
            'celular' => $this->celular,
            'password' => Hash::make($this->password),
        ]);
        $nombre = $this->name . ' ' . $this->lastname;

        $this->reset(['name', 'lastname', 'email', 'celular', 'password', 'password_confirmation']);

        return $this->redirect(route('verificacion', [$codigo]), navigate: true);

    }   

    public function render()
    {
        return view('livewire.registro.formulario');
    }
}
