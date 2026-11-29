<?php

namespace App\Livewire\Cliente;

use App\Models\User;
use App\Models\UserDireccion;
use App\Rules\MatchOldPassword;
use App\Services\GestionPuntosClienteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Url;
use Livewire\Component;

class MiCuenta extends Component
{

    #[Url(as: 't', except: '')]
    public string $tag = 'perfil';//compras, direcciones, ofertas 

    public object $user;
    public object $pedidos;
    public int $totalPedidos;
    public object $direcciones;
    public int $totalDirecciones;

    public string $nombre;
    public ?string $apellido;
    public string $email;
    public ?string $celular;
    public ?string $fecha_nacimiento;

    public ?string $password_actual;
    public ?string $password;
    public ?string $password_confirmation;

    public array $colores;

    // UserDirección
    public ?string $calle;
    public ?string $numero;
    public ?string $ciudad;
    public ?string $comuna;
    public ?string $region;
    public ?string $indicacion;
    public ?string $tipo_vivienda;
    public ?bool $predeterminado = false;
    public ?string $alias;

    public int $estadoId;

    public string $avance;
    public int $pedidosTotales;
    public int $restantes;    

    protected array $rulesAgregarDireccion = [
        'alias' => ['required'],
        'tipo_vivienda' => ['required'],
        'comuna' => ['required', 'string'],
        'ciudad' => ['required', 'string'],
        'calle' => ['required', 'string', 'min:5', 'max:250'],
        'numero' => ['required', 'string', 'max:15'],
    ];    

    protected array $rulesPersonales = [
        'nombre' => ['required', 'string', 'max:60'],
        'apellido' => ['required', 'string', 'max:60'],
        'email' => ['required', 'string', 'email', 'max:255'],
        'celular' => ['required', 'string', 'max:11'],
    ];

    protected $listeners = [
        'actualizaComponente' => 'mount'
    ];

    public function mount()
    {
        $this->colores = [
            3 => 'badge-pedido-pendiente',
            8 => 'badge-pedido-pagado',
            4 => 'badge-pedido-preparacion',
            6 => 'badge-pedido-despacho',
            7 => 'badge-pedido-entregado',
            10 => 'badge-pedido-cancelado',
            9 => 'badge-pedido-rechazado'
        ];     

        $this->region = 'metropolitana de santiago';
        $this->estadoId = 3;//pendiente
    }

    public function boot()
    {
        $this->user = Auth::user();
        $this->pedidos = $this->user->pedidos;
        $this->totalPedidos = $this->pedidos->count();
        $this->direcciones = $this->user->direcciones;
        $this->totalDirecciones = $this->direcciones->count();

        $this->nombre = $this->user->name;
        $this->apellido = $this->user->lastname;
        $this->email = $this->user->email;
        $this->celular = $this->user->celular;
        $this->fecha_nacimiento = $this->user->fecha_nacimiento;

        $calculos = GestionPuntosClienteService::calcularPuntos();

        $this->avance = $calculos["avance"];
        $this->pedidosTotales = $calculos["pedidos"];
        $this->restantes = $calculos["restantes"];

    }

    public function seleccionaTag(string $tag)
    {
        $this->tag = $tag;
    }

    public function actualizarPerfil()
    {
        $this->validate($this->rulesPersonales);

        User::where("id", "=",$this->user->id)->update([
            'name' => $this->nombre,
            'lastname' => $this->apellido,
            'celular' => $this->celular,
        ]);

        $this->dispatch("actualizaComponente");
        $this->dispatch("mensaje", texto:"Perfil actualizado exitosamente", icono:"success");
    }

    public function actualizarPassword()
    {
        $this->validate([
            'password_actual' => ['required', 'string', 'min:8', new MatchOldPassword],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::where("id", "=",$this->user->id)->update(['password' => Hash::make($this->password)]);

        $this->reset(['password_actual', 'password', 'password_confirmation']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("mensaje", texto:"Password actualizada exitosamente", icono:"success");
    }

    public function agregarDireccion()
    {
        $this->validate($this->rulesAgregarDireccion);

        if($this->predeterminado === true)
        {
            UserDireccion::where("user_id", "=",$this->user->id)->update(["predeterminado" => false]);   
        }

        if(!empty($this->user))
        {
            UserDireccion::create([
                "alias" => $this->alias,
                "calle" => $this->calle,
                "numero" => $this->numero,
                "ciudad" => $this->ciudad,
                "comuna" => $this->comuna,
                "region" => $this->region,
                "indicacion" => $this->indicacion,
                "tipo_vivienda" => $this->tipo_vivienda,
                "predeterminado" => $this->predeterminado,
                "user_id" => $this->user->id,
                "estado_id" => $this->estadoId,
                "created_at" => NOW(),
                "updated_at" => NOW(),
            ]);
        }
        $this->reset(["alias", "calle", "numero", "ciudad", "comuna", "region", "indicacion", "tipo_vivienda"]);
        $this->dispatch("modal", id:"modalDireccion", estado:"hide");
        $this->dispatch("actualizaComponente");
        $this->dispatch("mensaje", texto:"La dirección fue creda con éxito", icono:"success");
    }

    public function render()
    {
        return view('livewire.cliente.mi-cuenta');
    }
}
