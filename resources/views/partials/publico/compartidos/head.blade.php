<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{$title}}</title>
<meta name="description" content="Caprixo — pizzas, empanadas y panes artesanales horneados todos los días. Pide en línea con despacho o retiro en tienda.">
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/logo_caprixo.svg') }}">
<!-- Bootstrap 5.3 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Tipografías: Fraunces (display) + Manrope (texto) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<!-- Estilos de marca Caprixo -->
<link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600&display=swap" rel="stylesheet" />
<style>
    .pdp-main-image {
        border-radius: 18px;
        overflow: hidden;
        aspect-ratio: 4/3.4;
        box-shadow: var(--sombra);
        border: 6px solid #fff;
        background: var(--crema-2);
    }

    .pdp-main-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .pdp-thumbs {
        display: flex;
        gap: 0.6rem;
        margin-top: 0.85rem;
    }

    .pdp-thumbs button {
        width: 78px;
        height: 78px;
        border-radius: 10px;
        overflow: hidden;
        padding: 0;
        border: 2.5px solid transparent;
        background: var(--crema-2);
        flex: none;
        cursor: pointer;
        transition: border-color 0.15s ease;
    }

    .pdp-thumbs button img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .pdp-thumbs button.active {
        border-color: var(--dorado);
    }

    .pdp-thumbs button:hover {
        border-color: var(--dorado-suave);
    }

    .qty-control-lg {
        border-width: 1.5px;
    }

    .qty-control-lg button {
        width: 40px;
        height: 40px;
        font-size: 1.1rem;
    }

    .qty-input {
        width: 56px;
        height: 40px;
        border: none;
        text-align: center;
        font-weight: 700;
        font-size: 1rem;
        background: transparent;
        color: var(--verde-oscuro);
        -moz-appearance: textfield;
    }

    .qty-input::-webkit-outer-spin-button,
    .qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .qty-input:focus {
        outline: none;
    }

    .pdp-attr-table td {
        padding: 0.85rem 1.25rem;
        border-bottom: 1px dashed rgba(0, 75, 38, 0.15);
        font-size: 0.92rem;
        vertical-align: top;
    }

    .pdp-attr-table tr:last-child td {
        border-bottom: none;
    }

    .pdp-attr-table td:first-child {
        font-weight: 700;
        color: var(--verde-oscuro);
        width: 42%;
        white-space: nowrap;
    }

    .pdp-attr-table td:last-child {
        color: #4a5a4f;
    }

    .breadcrumb-item a {
        color: #6b7a70;
    }

    .breadcrumb-item.active {
        color: var(--verde);
        font-weight: 600;
    }

    .breadcrumb-item+.breadcrumb-item::before {
        color: #b9c2ab;
    }
</style>
<style>
    .error-404-badge {
        width: 260px;
        height: 260px;
        border-radius: 50%;
        border: 3px dashed var(--dorado-suave);
        background: var(--verde-oscuro);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .error-404-badge::before {
        content: "";
        position: absolute;
        inset: 18px;
        border-radius: 50%;
        border: 1.5px solid rgba(250, 245, 228, 0.25);
    }

    .error-404-num {
        font-family: var(--font-display);
        font-weight: 700;
        font-size: 4rem;
        line-height: 1;
        color: var(--dorado-suave);
    }

    .error-404-txt {
        margin-top: 0.5rem;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
        color: var(--crema-2);
        text-align: center;
        padding: 0 1.5rem;
    }

    @media (max-width: 991.98px) {
        .error-404-badge {
            width: 200px;
            height: 200px;
        }

        .error-404-num {
            font-size: 3rem;
        }
    }
</style>
<style>
    .otp-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: var(--crema-2);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .otp-inputs {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .otp-box {
        width: 100%;
        max-width: 54px;
        height: 58px;
        text-align: center;
        font-family: var(--font-display);
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--verde-oscuro);
        border: 1.5px solid #d8cfae;
        border-radius: 12px;
        background: var(--crema);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .otp-box:focus {
        outline: none;
        border-color: var(--verde);
        background: #fff;
        box-shadow: 0 0 0 3px rgba(0, 75, 38, 0.12);
    }

    .otp-box.filled {
        border-color: var(--dorado);
    }

    .otp-box.otp-error {
        border-color: var(--rojo);
        box-shadow: 0 0 0 3px rgba(190, 8, 20, 0.12);
    }

    .otp-sep {
        color: #b9b295;
        font-size: 1.3rem;
        padding: 0 0.1rem;
    }

    @media (max-width: 420px) {
        .otp-box {
            height: 50px;
            font-size: 1.25rem;
        }
    }
</style>