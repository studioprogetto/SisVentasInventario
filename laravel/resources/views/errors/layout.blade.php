<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code ?? 'Error' }} — {{ config('business.name', 'Studio & Progetto') }}</title>
    <style>
        :root{font-family:Poppins,system-ui,-apple-system,"Segoe UI",sans-serif;color:#eaf0fc;background:#1a2a44;color-scheme:dark}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:28px;overflow-x:hidden;background:radial-gradient(ellipse at 18% 12%,#29466d 0,#1a2a44 47%,#101b2e 100%)}
        .error-shell{width:min(100%,960px);display:grid;grid-template-columns:minmax(220px,.9fr) minmax(0,1.1fr);gap:clamp(28px,6vw,72px);align-items:center}
        .scene{min-height:340px;display:grid;place-items:center;perspective:1000px;isolation:isolate}
        .logo-stage{position:relative;display:grid;place-items:center;width:230px;height:230px;transform-style:preserve-3d;animation:stage-float 5s ease-in-out infinite}
        .logo-stage::before{content:"";position:absolute;left:13%;right:8%;bottom:1%;height:30px;border-radius:50%;background:#050c18a8;filter:blur(17px);transform:rotateX(68deg) translateZ(-34px)}
        .logo-stage::after{content:"";position:absolute;z-index:-1;inset:22px;border:1px solid #9ab5e866;border-radius:48px;transform:rotateX(62deg) rotateZ(-35deg) translateZ(-34px);box-shadow:0 0 34px #83a8df30}
        .brand-emblem{position:relative;display:grid;place-items:center;width:184px;height:184px;border:1px solid #a9c4ee80;border-radius:42px;background:linear-gradient(145deg,#2d4c76,#172944 72%);box-shadow:14px 18px 34px #07101f9c,-7px -7px 18px #87a8d52e,inset 2px 2px 1px #ffffff35,inset -3px -4px 12px #07101f70;transform:rotateX(12deg) rotateY(-16deg) rotateZ(-5deg) translateZ(20px);transform-style:preserve-3d}
        .brand-emblem::before{content:"";position:absolute;inset:17px;border:1px solid #ffffff24;border-radius:31px;background:radial-gradient(circle at 28% 20%,#f59e0b35,transparent 58%);box-shadow:inset 0 0 36px #8fb2ff19;transform:translateZ(8px)}
        .brand-emblem img{position:relative;width:120px;height:120px;object-fit:contain;padding:12px;filter:drop-shadow(0 12px 10px #050b16a8);transform:translateZ(25px)}
        .copy{min-width:0}.eyebrow{color:#8fb2ff;text-transform:uppercase;letter-spacing:.18em;font-size:.7rem;font-weight:750}.copy h1{font-size:clamp(4.5rem,12vw,8rem);line-height:.86;letter-spacing:-.07em;margin:.7rem 0;color:#fff}.copy h2{font-size:clamp(1.3rem,2.5vw,1.65rem);line-height:1.25;margin:.65rem 0}.copy p{max-width:48ch;margin:0;color:#c4d1e5;line-height:1.75}
        .actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.7rem;margin-top:1.6rem}
        .btn{position:relative;display:flex;min-width:0;min-height:46px;align-items:center;justify-content:center;padding:.68rem .72rem;border:1px solid transparent;border-radius:12px;text-align:center;text-decoration:none;font-size:.86rem;font-weight:700;line-height:1.2;color:#fff;background:linear-gradient(135deg,#3e6cf2,#2853dc);box-shadow:0 10px 20px #0b183566;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
        .btn:hover{transform:translateY(-2px);box-shadow:0 14px 24px #07101f77}.btn:focus-visible{outline:3px solid #a9c4ff;outline-offset:3px}.btn.alt{background:#ffffff08;border-color:#7896c2;color:#eaf0fc}.btn.alt:hover{background:#ffffff12;border-color:#a9c4ee}
        @keyframes stage-float{0%,100%{transform:translateY(0) rotateY(-2deg)}50%{transform:translateY(-12px) rotateY(3deg)}}
        @media(max-width:700px){body{padding:24px 18px}.error-shell{grid-template-columns:minmax(0,1fr);gap:6px;text-align:center}.scene{min-height:220px}.logo-stage{width:180px;height:180px}.brand-emblem{width:144px;height:144px;border-radius:34px}.brand-emblem::before{inset:13px;border-radius:25px}.brand-emblem img{width:98px;height:98px;padding:10px}.copy p{margin-inline:auto}.actions{gap:.5rem;margin-top:1.25rem}.btn{min-height:48px;padding:.58rem .38rem;font-size:clamp(.68rem,2.8vw,.82rem);overflow-wrap:anywhere}}
        @media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition-duration:.01ms!important}}
    </style>
    <link rel="stylesheet" href="{{ asset('css/scrollbars.css') }}?v={{ filemtime(public_path('css/scrollbars.css')) }}">
</head>
<body>
    <main class="error-shell">
        <div class="scene" aria-hidden="true">
            <div class="logo-stage">
                <div class="brand-emblem"><img src="{{ route('brand.logo') }}" alt=""></div>
            </div>
        </div>
        <section class="copy" aria-labelledby="error-title">
            <span class="eyebrow">{{ config('business.name', 'Studio & Progetto') }} · Soporte</span>
            <h1 id="error-title">{{ $code ?? 'Error' }}</h1>
            <h2>{{ $title ?? 'Ha ocurrido un problema' }}</h2>
            <p>{{ $message ?? 'No pudimos completar esta solicitud. Puedes volver al menú principal o contactar con soporte.' }}</p>
            <nav class="actions" aria-label="Acciones de soporte">
                <a class="btn" href="{{ url('/') }}">Volver al menú</a>
                <a class="btn alt" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Retroceder</a>
                <a class="btn alt" href="https://wa.me/51976399537?text={{ urlencode('Hola, necesito soporte en el sistema Studio & Progetto.') }}" target="_blank" rel="noopener">Contactar soporte</a>
            </nav>
        </section>
    </main>
</body>
</html>
