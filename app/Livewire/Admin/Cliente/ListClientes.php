<?php

namespace App\Livewire\Admin\Cliente;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Url;
use Livewire\Component;

class ListClientes extends Component
{

    #[Url(as: 'busqueda', except: '')]
    public string $busqueda = '';

    //public object $users;

    public string $accion = "crear";
    public int $userId;
    public string $nombre;
    public string $apellido;
    public string $email;
    public string $celular;

    protected $listeners = [
        'actualizaComponente' => 'mount'
    ];

    public function boot()
    {

    }
    
    public function crearCliente()
    {
        $this->validate([
            'nombre' => ['required','string','max:60'],
            'apellido' => ['required','string','max:60'],
            'email' => ['required','string','email','max:255','unique:users'],
            'celular' => ['required','string','max:11'],
        ]);

        $codigo = Str::uuid()->toString();

        User::create([
            'codigo' => $codigo,
            'name' => $this->nombre,
            'lastname' => $this->apellido,
            'email' => $this->email,
            'celular' => $this->celular,
            'password' => Hash::make('12345678'),
        ]);

        $this->reset(['nombre', 'apellido', 'email', 'celular']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalCliente", estado:"hide");
        $this->dispatch("mensaje", texto:"Cliente creado exitosamente", icono:"success");
    }

    public function editarCliente(int $userId)
    {

        $cliente = User::where("id", "=", $userId)->first();

        $this->accion = "actualizar";
        $this->userId = $cliente->id;
        $this->nombre = $cliente->name;
        $this->apellido = $cliente->lastname;
        $this->email = $cliente->email;
        $this->celular = $cliente->celular;

        $this->dispatch("modal", id:"modalCliente", estado:"show");
    }

    public function actualizarCliente()
    {
        $this->validate([
            'nombre' => ['required','string','max:60'],
            'apellido' => ['required','string','max:60'],
            'email' => ['required','string','email','max:255'],
            'celular' => ['required','string','max:11'],
        ]);

        User::where("id", "=", $this->userId)
        ->update([
            'name' => $this->nombre,
            'lastname' => $this->apellido,
            'email' => $this->email,
            'celular' => $this->celular,
        ]);

        $this->reset(['nombre', 'apellido', 'email', 'celular']);
        $this->dispatch("actualizaComponente");
        $this->dispatch("modal", id:"modalCliente", estado:"hide");
        $this->dispatch("mensaje", texto:"Cliente actualizado exitosamente", icono:"success");
    }

    public function render()
    {
        $users = User::with(['pedidos'])
            ->when(!empty($this->busqueda), function ($query) {
                $query->where('name', 'like', "%{$this->busqueda}%")
                    ->orWhere('lastname', 'like', "%{$this->busqueda}%")
                    ->orWhere('celular', 'like', "%{$this->busqueda}%");
            })->orderBy("id", "asc")
            ->get();

        $totalUsers = $users->count();

        return view('livewire.admin.cliente.list-clientes', compact('users', 'totalUsers'));
    }
}
