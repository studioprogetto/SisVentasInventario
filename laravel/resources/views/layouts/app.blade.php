<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', config('business.name', 'Studio & Progetto'))</title>
    {{-- Aplica el tema guardado antes de pintar la página. --}}
    <script src="{{ asset('js/theme.js') }}?v=2"></script>
    <script src="{{ asset('js/image-fallback.js') }}?v={{ filemtime(public_path('js/image-fallback.js')) }}" defer></script>
    <script defer src="{{ asset('js/vendor/vanilla-tilt.min.js') }}"></script>
    <script defer src="{{ asset('js/search.js') }}?v={{ filemtime(public_path('js/search.js')) }}"></script>
    <script defer src="{{ asset('js/workspace.js') }}?v={{ filemtime(public_path('js/workspace.js')) }}"></script>
    <script defer src="{{ asset('js/responsive.js') }}?v={{ filemtime(public_path('js/responsive.js')) }}"></script>
    <script defer src="{{ asset('js/vendor/alpine-csp.min.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('css/tailwind-utilities.css') }}">
    
    
    
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=9">
    <link rel="stylesheet" href="{{ asset('css/seasonal-atmosphere.css') }}?v={{ filemtime(public_path('css/seasonal-atmosphere.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/business.css') }}?v={{ filemtime(public_path('css/business.css')) }}">
    
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
    @stack('styles')
    <style>
        /* Tokens compartidos: las páginas heredan el tema del documento. */
        :root, :root[data-theme="light"] {
            color-scheme: light;
            --bg: #e0e5ec; --surface: #e0e5ec; --raised: #e8edf3;
            --text: #1a2a44; --muted: #52627a; --line: #c1cbd9;
            --accent: #3456bb; --accent-soft: #d2ddf2;
            --green: #166b50; --green-soft: #cfe6dc;
            --amber: #875409; --red: #a72d46; --red-soft: #f0d5dc;
            --shadow-dark: #bec3c9; --shadow-light: #ffffff;
            --shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
            --inset: inset 4px 4px 9px var(--shadow-dark), inset -4px -4px 9px var(--shadow-light);
            --sidebar: var(--surface); --inset-bg: var(--surface);
        }
        :root[data-theme="dark"] {
            color-scheme: dark;
            --bg: #1a2a44; --surface: #1a2a44; --raised: #223550;
            --text: #edf3ff; --muted: #b2c1d8; --line: #405574;
            --accent: #b0c5ff; --accent-soft: #2c4264;
            --green: #85dfbb; --green-soft: #24473f;
            --amber: #f0c780; --red: #ffacbb; --red-soft: #503343;
            --shadow-dark: #111c2d; --shadow-light: #23385b;
        }
        [x-cloak] { display: none !important; }
        body.admin-app { background: var(--bg); color: var(--text); }
        .admin-app .sidebar {
            inset: 18px auto 18px 18px; width: 252px; border-radius: 24px;
            background: var(--surface); color: var(--text); border: 1px solid var(--line);
            box-shadow: var(--shadow); scrollbar-color: var(--muted) transparent;
        }
        .admin-app .brand, .admin-app .sidebar .nav-link { color: var(--text); }
        .admin-app .brand small, .admin-app .nav-group,
        .admin-app .sidebar-footer { color: var(--muted); }
        .admin-app .sidebar .nav-link:hover { background: var(--raised); color: var(--accent); }
        .admin-app .sidebar .nav-link.is-active {
            background: var(--surface); color: var(--accent); box-shadow: var(--inset);
        }
        .admin-app .active-dot { background: var(--accent); }
        .admin-app .workspace { margin-left: 288px; padding: 18px 18px 0 0; }
        .admin-app .topbar {
            height: auto; min-height: 80px; padding: 16px 20px; flex-wrap: wrap;
            border: 1px solid var(--line); border-radius: 24px;
            background: var(--surface); box-shadow: var(--shadow);
        }
        .admin-app .topbar-context, .admin-app .topbar-actions { gap: 12px; }
        .admin-app .shell { padding: 26px 0; }
        .neo-card, .admin-app :is(.card, .panel, .stat-card, .executive-card) {
            background: var(--surface); color: var(--text); border: 1px solid var(--line);
            border-radius: 20px; box-shadow: var(--shadow);
        }
        .neo-button, .admin-app :is(.icon-button, .btn-secondary, .button-secondary) {
            background: var(--surface); color: var(--text); border: 1px solid var(--line);
            box-shadow: var(--shadow); border-radius: 14px;
        }
        .neo-button:active, .admin-app .icon-button:active { box-shadow: var(--inset); }
        .admin-app :is(input, select, textarea), .neo-inset {
            background: var(--surface); color: var(--text); border-color: var(--line);
            box-shadow: var(--inset);
        }
        .admin-app input::placeholder { color: var(--muted); opacity: 1; }
        .admin-app :is(input, select, textarea, button, a):focus-visible {
            outline: 3px solid var(--accent); outline-offset: 4px;
        }
        /* Neutraliza el tema oscuro fijo del dashboard existente. */
        .admin-app .studio-dashboard {
            --text: inherit; --muted: inherit; --accent: inherit; --green: inherit;
            --red: inherit; --line: inherit; --surface: inherit; --shadow: inherit;
            --inset-bg: inherit; color-scheme: inherit;
            background: transparent; color: var(--text); padding: 0;
        }
        .admin-app .studio-dashboard :is(input, .executive-ranking li, .executive-alerts li) {
            background: var(--surface); box-shadow: var(--inset); color: var(--text);
        }
        .admin-app .studio-dashboard button {
            background: var(--surface); color: var(--accent);
            border-color: var(--line); box-shadow: var(--shadow);
        }
        .admin-app .studio-dashboard .executive-track { background: var(--line); }
        .admin-app .studio-dashboard .executive-track > span {
            background: linear-gradient(90deg, var(--accent), var(--green));
        }
        .admin-app .studio-dashboard .executive-card:hover { border-color: var(--accent); }
        .neo-search { position: relative; flex: 1 1 240px; max-width: 420px; }
        .neo-search label { display: flex; align-items: center; gap: 10px; padding: 0 14px; border-radius: 14px; }
        .neo-search input { min-width: 0; border: 0; box-shadow: none; background: transparent; }
        .neo-search-results {
            position: absolute; inset: calc(100% + 12px) 0 auto; z-index: 50;
            padding: 10px; max-height: 300px; overflow-y: auto;
        }
        .neo-search-results a { display: block; padding: 10px; border-radius: 10px; color: var(--text); text-decoration: none; }
        .neo-search-results a:hover, .neo-search-results a:focus { background: var(--accent-soft); }
        .neo-search-results p { padding: 10px; margin: 0; color: var(--muted); }
        .neo-depth { filter: drop-shadow(2px 3px 2px var(--shadow-dark)); }
        .neo-tilt { transform: perspective(900px) rotateX(var(--rx, 0deg)) rotateY(var(--ry, 0deg)); transition: transform 180ms ease; }
        @media (min-width: 1024px) {
            .admin-app.sidebar-collapsed .workspace { margin-left: 124px; }
        }
        @media (max-width: 1023px) {
            .admin-app .sidebar { width: min(310px, 82vw); transform: translateX(calc(-100% - 36px)); }
            .admin-app .sidebar.is-open { transform: translateX(0); }
            .admin-app .workspace { margin-left: 0; padding: 14px; }
            .admin-app .breadcrumb { display: none; }
        }
        @media (max-width: 640px) {
            .neo-search { order: 3; flex-basis: 100%; max-width: none; }
            .admin-app .topbar { gap: 16px; padding: 14px; }
            .admin-app .workspace-footer { flex-direction: column; }
        }
        @media (prefers-reduced-motion: reduce) {
            .neo-tilt { transform: none !important; transition: none; }
        }
        .skip-link:not(:focus) { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); }
        @media(min-width:1024px) {
            body.sidebar-collapsed .sidebar .nav-label { display:none; }
            body.sidebar-collapsed .sidebar .nav-link { width:100%; justify-content:center; }
        }
        body.admin-app .shell :is(button,.btn,.button,.inventory-action-link,.inventory-button,summary.btn) {
            --button-bg:#354fb0; --button-text:white;
            background:var(--button-bg); color:var(--button-text); border:1px solid transparent;
            border-radius:12px; padding:.55rem .85rem; min-height:36px; font-weight:600;
            text-decoration:none; box-shadow:2px 3px 6px var(--shadow-dark);
        }
        body.admin-app .shell :is(.btn-secondary,.button-secondary,.btn-ghost,.inventory-action-link,.inventory-button-soft,[data-close-product-modal]) {
            --button-bg:var(--raised); --button-text:var(--text); border-color:var(--line);
        }
        body.admin-app .shell :is(.btn-success,.button-success,.is-success,[data-open-product-modal="new-product-modal"]) { --button-bg:#126945; --button-text:white; }
        body.admin-app .shell :is(.btn-danger,.button-danger,.is-danger) { --button-bg:#ad2940; --button-text:white; }
        body.admin-app .shell button::before { content:none; }
        body.admin-app .shell button:disabled { opacity:.55; }
        .system-confirm-dialog, .system-feedback-dialog { width:min(480px,calc(100vw - 32px)); max-width:none; max-height:min(84vh,720px); padding:0; overflow:auto; border:1px solid var(--line); border-radius:20px; background:var(--surface); color:var(--text); box-shadow:0 24px 70px #08142655; }
        .system-confirm-dialog::backdrop { background:#07111fcc; backdrop-filter:blur(4px); }
        .system-feedback-dialog::backdrop { background:#07111fcc; backdrop-filter:blur(4px); }
        .system-confirm-dialog__content { padding:24px; }
        .system-confirm-dialog__eyebrow { color:var(--muted); font-size:.7rem; font-weight:750; letter-spacing:.12em; text-transform:uppercase; }
        .system-confirm-dialog h2 { margin:7px 0; color:var(--text); font-size:1.2rem; }
        .system-confirm-dialog p { margin:0; color:var(--muted); line-height:1.5; }
        .system-confirm-dialog__actions { display:flex; justify-content:flex-end; gap:10px; margin-top:22px; }
        .system-confirm-dialog__actions button { min-height:42px; padding:9px 15px; border:1px solid var(--line); border-radius:11px; background:var(--raised); color:var(--text); font:inherit; font-weight:700; cursor:pointer; }
        .system-confirm-dialog__actions [data-confirm-accept] { border-color:transparent; background:#ad2940; color:#fff; }
        .system-feedback-dialog__content { padding:24px; }
        .system-feedback-dialog__eyebrow { color:var(--red); font-size:.72rem; font-weight:750; letter-spacing:.12em; text-transform:uppercase; }
        .system-feedback-dialog h2 { margin:7px 0; color:var(--text); font-size:1.25rem; }
        .system-feedback-dialog p, .system-feedback-dialog li { color:var(--muted); line-height:1.55; }
        .system-feedback-dialog ul { display:grid; gap:8px; margin:12px 0 0; padding-left:20px; }
        .system-feedback-dialog__actions { display:flex; justify-content:flex-end; margin-top:22px; }
        .system-feedback-dialog__actions button { min-height:44px; padding:10px 18px; border:0; border-radius:12px; background:var(--accent); color:#fff; font:inherit; font-weight:750; cursor:pointer; }
        :root[data-theme="dark"] .system-feedback-dialog__actions button { color:#102039; }
        .agency-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr)); gap:18px; }
        .agency-kpis strong { display:block; font-size:1.8rem; }
        .agency-chart { position:relative; height:280px; }
    </style>

    <link rel="stylesheet" href="{{ asset('css/admin-records.css') }}?v={{ filemtime(public_path('css/admin-records.css')) }}">
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ filemtime(public_path('css/responsive.css')) }}">

<link rel="stylesheet" href="{{ asset('css/lectura.css') }}?v={{ filemtime(public_path('css/lectura.css')) }}">
<link rel="stylesheet" href="{{ asset('css/search.css') }}?v={{ filemtime(public_path('css/search.css')) }}">
<link rel="stylesheet" href="{{ asset('css/scrollbars.css') }}?v={{ filemtime(public_path('css/scrollbars.css')) }}">
<link rel="stylesheet" href="{{ asset('css/business.css') }}?v={{ filemtime(public_path('css/business.css')) }}">
<link rel="stylesheet" href="{{ asset('css/layout-polish.css') }}?v={{ filemtime(public_path('css/layout-polish.css')) }}">
<link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v={{ filemtime(public_path('css/sidebar.css')) }}">
<link rel="stylesheet" href="{{ asset('css/responsive-system.css') }}?v={{ filemtime(public_path('css/responsive-system.css')) }}">
<script defer src="{{ asset('js/business.js') }}?v={{ filemtime(public_path('js/business.js')) }}"></script>
</head>
<body class="admin-app sidebar-collapsed">
<a class="skip-link" href="#content">Saltar al contenido</a>
{{-- Conserva los módulos, rutas y permisos de la aplicación. --}}
@include('layouts.sidebar')
<button type="button" class="nav-backdrop" data-close-nav aria-label="Cerrar menú" aria-hidden="true" tabindex="-1"></button>
<div class="workspace">
    @php
        $seasonDate = now('America/Lima')->startOfDay();
        $birthdayDays = null;
        if (auth()->user()->fecha_nacimiento) {
            $nextBirthday = \Carbon\Carbon::parse(auth()->user()->fecha_nacimiento)->setYear($seasonDate->year)->startOfDay();
            if ($nextBirthday->lt($seasonDate)) $nextBirthday->addYear();
            $birthdayDays = $seasonDate->diffInDays($nextBirthday);
        }
        $themeSeason = $birthdayDays !== null && $birthdayDays <= 7 ? 'birthday' : \App\Support\SeasonalTheme::season($seasonDate);
        $themeArt = \App\Support\SeasonalTheme::art($themeSeason);
    @endphp
    <div class="seasonal-atmosphere" data-season="{{ $themeSeason }}" data-season-date="{{ $seasonDate->toDateString() }}" aria-hidden="true">
        @include('layouts.season-art')
    </div>
    <header class="topbar">
        <div class="topbar-context">
            <button type="button" id="nav-toggle" class="icon-button" aria-label="Abrir menú" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu" /></button>
            <span class="breadcrumb">Espacio de trabajo <span>/</span> <strong data-page-title>Administración</strong></span>
        </div>
        <div class="neo-search" x-data="moduleSearch">
            <label class="neo-inset"><x-icon name="search"/><input type="search" aria-label="Buscar módulos" aria-controls="module-search-results" aria-expanded="false" placeholder="Buscar módulos…" autocomplete="off" data-module-search></label>
            <div id="module-search-results" class="neo-search-results neo-card" data-module-results role="region" aria-label="Resultados de módulos" hidden></div>
        </div>
        <div class="topbar-actions">
            @php
                $unread = isset($unreadCount, $trash) && !$trash
                    ? $unreadCount
                    : app(\App\Services\Notifications\Inbox::class)->unread(auth()->user());
            @endphp
            <a class="icon-button notification-link" href="{{ route('notifications.index') }}" aria-label="Notificaciones: {{ $unread }}" title="Notificaciones" data-notification-status="{{ route('notifications.status') }}">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 17h14l-2-3V9a5 5 0 0 0-10 0v5zM10 20a2 2 0 0 0 4 0"/></svg>
                <span data-notification-count @if(!$unread) hidden @endif>{{ $unread }}</span>
            </a>
            <x-theme-toggle />
            <a class="user-profile" href="{{ route('profile.index') }}">
                <x-profile-avatar />
                <span class="user-meta"><strong>{{ auth()->user()->nombre_completo }}</strong><small>Gestionar perfil</small></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-button logout-button" type="submit" aria-label="Cerrar sesión"><x-icon name="logout" /></button></form>
        </div>
    </header>
    @if(auth()->user()->fecha_nacimiento && substr(auth()->user()->fecha_nacimiento, 5) === now()->format('m-d'))
        <aside class="birthday-banner"><strong>¡Hoy es tu cumpleaños, {{ auth()->user()->nombres ?: auth()->user()->nombre_completo }}!</strong> Tu equipo te desea un feliz día.</aside>
    @endif
    @php
        $globalToast = session('system_toast');
        if (!$globalToast && session('status')) {
            $statusMessage = (string) session('status');
            $globalToast = [
                'type' => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($statusMessage), ['desactiv', 'elimin', 'anulad', 'cancelad', 'borrad', 'rechazad']) ? 'danger' : 'success',
                'title' => 'Acción completada',
                'message' => $statusMessage,
            ];
        }
    @endphp
    @if($globalToast && !session('operation.id_venta'))
        <aside class="system-toast is-{{ $globalToast['type'] === 'danger' ? 'danger' : 'success' }}" data-system-toast role="{{ $globalToast['type'] === 'danger' ? 'alert' : 'status' }}" aria-live="{{ $globalToast['type'] === 'danger' ? 'assertive' : 'polite' }}">
            <span class="system-toast-icon"><x-icon :name="$globalToast['type'] === 'danger' ? 'alert' : 'check-circle'"/></span>
            <span class="system-toast-copy"><strong>{{ $globalToast['title'] }}</strong><span>{{ $globalToast['message'] }}</span></span>
            <button type="button" class="system-toast-close" data-close-system-toast aria-label="Cerrar aviso">×</button>
        </aside>
    @endif
    @if(session('operation.id_venta'))
        <div class="sale-toast is-visible" data-sale-toast data-ticket-url="{{ route('sales.ticket', session('operation.id_venta')) }}" role="status" aria-live="polite">
            <div class="sale-toast__header">
                <span class="sale-toast__badge">Venta registrada</span>
                <button type="button" class="sale-toast__close" data-close-sale-toast aria-label="Cerrar notificación">×</button>
            </div>
            <div class="sale-toast__content"><strong>Venta registrada</strong><p>Total: {{ session('operation.total') }}</p></div>
            <div class="sale-toast__actions">
                <a class="btn btn-secondary" href="{{ route('sales.history',['id'=>session('operation.id_venta')]) }}">Entregar desde historial</a>
                <button type="button" data-open-ticket>Ver ticket</button>
                <button type="button" class="button-secondary" data-close-sale-toast>Cerrar</button>
            </div>
        </div>
    @endif
    <main class="shell w-full max-w-full overflow-x-hidden" id="content" tabindex="-1">
        @if(session('status') && !$globalToast && !session('operation.id_venta'))<p class="notice" role="status">{{ session('status') }}</p>@endif
        @include('layouts.season')
        @yield('content')
       
    </main>
</div>
@if($errors->any())
<dialog class="system-feedback-dialog" id="system-feedback-dialog" aria-labelledby="system-feedback-title" aria-describedby="system-feedback-description">
    <div class="system-feedback-dialog__content">
        <span class="system-feedback-dialog__eyebrow">No se completó la acción</span>
        <h2 id="system-feedback-title">Revisa estos datos</h2>
        <p id="system-feedback-description">No se aplicaron los cambios. Corrige lo indicado y vuelve a intentarlo; la información que escribiste se conserva.</p>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        <div class="system-feedback-dialog__actions"><button type="button" data-dismiss-feedback>Volver al formulario</button></div>
    </div>
</dialog>
@endif
<dialog class="system-confirm-dialog" id="system-confirm-dialog" aria-labelledby="system-confirm-title" aria-describedby="system-confirm-message">
    <div class="system-confirm-dialog__content">
        <span class="system-confirm-dialog__eyebrow">Confirmación del sistema</span>
        <h2 id="system-confirm-title">¿Confirmas esta acción?</h2>
        <p id="system-confirm-message"></p>
        <div class="system-confirm-dialog__actions">
            <button type="button" data-confirm-cancel>Cancelar</button>
            <button type="button" data-confirm-accept>Confirmar</button>
        </div>
    </div>
</dialog>
<script defer src="{{ asset('js/notifications.js') }}?v={{ filemtime(public_path('js/notifications.js')) }}"></script>
@stack('scripts')
</body>
</html>
