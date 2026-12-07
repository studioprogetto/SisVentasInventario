<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Tu compra · {{ config('business.name', 'Studio & Progetto') }}</title>
    <link rel="stylesheet" href="{{ asset('css/seasonal-atmosphere.css') }}?v={{ filemtime(public_path('css/seasonal-atmosphere.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/customer-display.css') }}?v={{ filemtime(public_path('css/customer-display.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/customer-display-mobile.css') }}?v={{ filemtime(public_path('css/customer-display-mobile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/customer-display-fit.css') }}?v={{ filemtime(public_path('css/customer-display-fit.css')) }}">
    <script defer src="{{ asset('js/customer-display.js') }}?v={{ filemtime(public_path('js/customer-display.js')) }}"></script>
</head>
<body class="customer-display-page">
    @php
        $themeSeason = \App\Support\SeasonalTheme::season(now('America/Lima'));
        $themeArt = \App\Support\SeasonalTheme::art($themeSeason);
    @endphp
    <div class="seasonal-atmosphere" data-season="{{ $themeSeason }}" aria-hidden="true">
        @include('layouts.season-art')
    </div>
    <main class="customer-display" data-customer-display data-state-url="{{ $stateUrl }}" aria-live="polite">
        <header class="customer-display__header">
            <div class="customer-display__brand">
                <img class="customer-display__mark" src="{{ route('brand.logo') }}" width="64" height="64" alt="">
                <div><strong>{{ config('business.name', 'Studio & Progetto') }}</strong><h1>Resumen de tu compra</h1></div>
            </div>
            <span class="customer-display__connection"><i></i><span data-display-status role="status">Esperando el inicio de la compra…</span></span>
        </header>

        <section class="customer-display__content" data-display-content>
            <div class="customer-display__greeting" data-display-greeting hidden>
                <h2>Hola, <span data-display-customer></span></h2>
                <div class="customer-display__loyalty" data-display-loyalty hidden><span aria-hidden="true">★</span><strong data-display-stamps></strong><small>sellos</small></div>
            </div>
            <div class="customer-display__table-wrap" tabindex="0" role="region" aria-label="Productos y servicios de tu compra">
                <table class="customer-display__table" data-display-table hidden>
                    <thead><tr><th>Producto o servicio</th><th>Cantidad</th><th>Precio</th><th>Importe</th></tr></thead>
                    <tbody data-display-items></tbody>
                </table>
                <div class="customer-display__empty" data-display-empty>
                    <span class="customer-display__empty-icon" aria-hidden="true">＋</span>
                    <strong>Tu compra aparecerá aquí</strong>
                    <p>Los productos se mostrarán conforme los agreguen al POS.</p>
                </div>
            </div>
            <footer class="customer-display__total" data-display-total-wrap hidden>
                <span data-display-phase>Total a pagar</span>
                <strong data-display-total>{{ config('business.display_currency', 'S/') }} 0.00</strong>
            </footer>
        </section>

        <div class="customer-display__thanks" data-display-thanks hidden><span aria-hidden="true">✓</span><div><strong>Venta registrada</strong><p>Gracias por tu compra. Si solicitaste ticket, el equipo te mostrará un código QR.</p></div></div>
    </main>
</body>
</html>
