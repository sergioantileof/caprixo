<?php

namespace App\Livewire\Compra;

use App\Models\User;
use App\Models\UserDireccion;
use App\Models\Pago;
use App\Models\PedidoEncabezado;
use App\Models\PedidoProducto;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Collection;
use Livewire\Component;

class Verificar extends Component
{

    public object $user;
    public object $direcciones;
    public int $totalDirecciones;
    public ?int $direccionId = NULL;

    public Collection $cart;
    public int $totalProductos;
    public int $totalPagar;
    public string $nombre;
    public string $apellido;
    public string $email;
    public string $celular;
    public string $tipoEntrega;
    public ?string $direccion = NULL;
    public ?string $numero;
    public ?string $tipoVivienda = NULL;
    public ?string $comuna = NULL;
    public ?string $region = NULL;
    public ?string $indicaciones = NULL;
    public string $aceptaTerminos;
    public string $medioPago;
    public int $estadoId;

    protected array $rules = [
        'nombre' => ['required', 'string', 'max:60'],
        'apellido' => ['required', 'string', 'max:60'],
        'email' => ['required', 'string', 'email', 'max:255'],
        'celular' => ['required', 'string', 'min:9'],
        'direccion' => ['required_if:tipoEntrega,domicilio', 'max:250'],
        'numero' => ['required_if:tipoEntrega,domicilio', 'max:15'],
        'comuna' => ['required_if:tipoEntrega,domicilio'],
        'aceptaTerminos' => ['required'],
        'medioPago' => ['required'],
    ];

    public function mount()
    {
        $this->tipoEntrega = 'domicilio';
        $this->medioPago = 'webpay';
        $this->region = 'Metropolitana de Santiago';
        $this->estadoId = 3;//pendiente

        if(Auth::check())
        {
            $this->user = Auth::user();
            $this->nombre = $this->user->name;
            $this->apellido = $this->user->lastname;
            $this->email = $this->user->email;
            $this->celular = $this->user->celular;
            $this->direcciones = $this->user->direcciones;
            $this->totalDirecciones = $this->direcciones->count();
        }        
    }

    public function updatedDireccionId(int $value)
    {
        
        $this->resetValidation();

        if(!empty($value))
        {

            $direccion = UserDireccion::find($value);
            $this->direccion = $direccion->calle;
            $this->numero = $direccion->numero;
            $this->comuna = $direccion->comuna;
            $this->region = $direccion->region;
        
        }else{
            
            $this->direccionId = NULL;
            $this->direccion = NULL;
            $this->numero = NULL;
            $this->comuna = NULL;
            $this->region = NULL;

        }

    }

    public function updatedTipoEntrega(string $value)
    {
        
        if($value === 'retiro')
        {
            
            $this->direccionId = NULL;
            $this->direccion = NULL;
            $this->numero = NULL;
            $this->comuna = NULL;
            $this->region = NULL;

        }

    }    

    public function boot()
    {
        $this->cart = collect(Session::get('cart', []));
        $this->totalPagar = $this->cart->sum('total');
        $this->totalProductos = $this->cart->sum('cantidad');
    }

    public function procesarPedido()
    {

        $this->validate($this->rules);

        $password = date("Ymd");

        if($this->tipoEntrega === 'retiro')
        {
            $this->reset(['direccion', 'comuna', 'region', 'indicaciones']);   
        }

        DB::beginTransaction();

        try{
            //Verificar si existe el usuario con el email
            $user = User::where("email", "=", $this->email)->first();
            $userId = (!empty($user)) ? $user->id : NULL;

            //Si no existe, crear al usuario asignando contraseña del día
            if($userId === NULL)
            {
                $codigo = Str::uuid()->toString();

                $user = User::create([
                    'codigo' => $codigo,
                    'name' => $this->nombre,
                    'lastname' => $this->apellido,
                    'email' => $this->email,
                    'celular' => $this->celular,
                    'password' => Hash::make($password),
                ]);

                $userId = $user->id;
            }

            if(!Auth::check())
            {
                Auth::login($user);
            }

            //Crear user contacto (email, celular, dirección)
            if(!empty($userId) && ($this->tipoEntrega === 'domicilio') && (empty($this->direccionId)))
            {
                $userDir = UserDireccion::create([
                    "alias" => "casa",
                    "calle" => $this->direccion,
                    "numero" => $this->numero,
                    "ciudad" => $this->comuna,
                    "comuna" => $this->comuna,
                    "region" => $this->region,
                    "indicacion" => $this->indicaciones,
                    "user_id" => $userId,
                    "estado_id" => $this->estadoId,
                    "created_at" => NOW(),
                    "updated_at" => NOW(),
                ]);

                $this->direccionId = $userDir->id;
            }

            //Crear pedido encabezado
            $pedido = PedidoEncabezado::create([
                "tipo_entrega" => $this->tipoEntrega,
                "medio_pago" => $this->medioPago,
                "cantidad" => $this->totalProductos,
                "subtotal" => $this->totalPagar,
                "descuento" => 0,
                "total" => $this->totalPagar,
                "codigo_descuento" => NULL,
                "user_id" => $userId,
                "cliente_id" => $userId,
                "estado_id" => $this->estadoId,
                "created_at" => NOW(),
                "updated_at" => NOW(),
                "direccion_id" => $this->direccionId,
            ]);
            $pedidoId = $pedido->id;

            //Crear pedido productos
            foreach($this->cart as $idProducto => $product)
            {
                PedidoProducto::create([
                    "cantidad" => $product['cantidad'],
                    "subtotal" => $product['total'],
                    "descuento" => 0,
                    "total" => $product['total'],
                    "codigo_descuento" => NULL,
                    "subproducto_id" => $idProducto,
                    "pedido_id" => $pedidoId,
                    "user_id" => $userId,
                    "estado_id" => $this->estadoId,
                    "created_at" => NOW(),
                    "updated_at" => NOW(),
                ]);
            }

            //Crear el pago que queda a la espera de actualizar dependiendo el medio de pago elegido 
            $pago = Pago::create([
                "medio_pago" => $this->medioPago,
                "monto" => $this->totalPagar,
                "tarjeta" => NULL,
                "fecha_autorizacion" => NULL,
                "fecha_transaccion" => NOW(),
                "codigo_autorizacion" => NULL,
                "tipo_pago" => NULL,
                "codigo_respuesta" => NULL,
                "monto_cuota" => NULL,
                "cantidad_cuota" => NULL,
                "balance" => NULL,
                "token" => NULL,
                "pedido_id" => $pedidoId,
                "user_id" => $userId,
                "estado_id" => $this->estadoId,
                "created_at" => NOW(),
                "updated_at" => NOW(),
            ]);
            $pagoId = $pago->id;

            //Borrar La sessión de Cart
            Session::forget('cart');

            DB::commit();


            if( $this->medioPago === 'webpay' )
            {
            
                return redirect()->route('transbank.redireccionar', [$pedidoId, $pagoId]);

            }else
            {

                return redirect()->route('comprobante.pago', [$pedidoId, $pagoId]);

            }

        }catch(\Exception $e){
            
            DB::rollBack();

            $error = 'ERROR: ' . $e->getMessage() . ' LINE: ' . $e->getLine()  . ' FILE: ' . $e->getFile() ;
            $this->dispatch('mensaje', texto:'Ocurrió un error inesperado y no se pudo procesar el pedido: ' . $error, icono:'error');

        }

    }

    public function render()
    {
        return view('livewire.compra.verificar');
    }
}
