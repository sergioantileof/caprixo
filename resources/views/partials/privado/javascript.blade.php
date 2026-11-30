<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{asset('assets/js/products.js')}}"></script>
<script src="{{asset('assets/js/cart.js')}}"></script>
<script src="{{asset('assets/js/admin.js')}}"></script>
<script src="https://code.jquery.com/jquery-4.0.0.min.js" integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script src="{{asset('assets/js/select-buscable.js')}}"></script>
<script>
    Livewire.on('alerta', function(m) {
        Swal.fire({
            title: m.titulo,
            position: "top-end",
            icon: m.icono,
            showConfirmButton: false,
            timer: 1500
        });
    });

    Livewire.on('mensaje', function(m) {
        Swal.fire({text: m.texto, icon: m.icono});
    });
    
    Livewire.on('modal', function(e) {
        $('#'+e.id).modal(e.estado);
    });


</script>
