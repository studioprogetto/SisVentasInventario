@php
    $date = now('America/Lima');
    $day = $date->format('m-d');
    $celebration = match (true) {
        auth()->user()->fecha_nacimiento && \Carbon\Carbon::parse(auth()->user()->fecha_nacimiento)->format('m-d') === $day => ['🎈', '¡Feliz cumpleaños! Que este día esté lleno de buenos momentos.'],
        isset($birthdayDays) && $birthdayDays > 0 && $birthdayDays <= 7 => ['🎈', '¡Tu cumpleaños se acerca! Faltan '.$birthdayDays.' días. Prepárate para celebrar.'],
        $day === '12-24' || $day === '12-25' => ['🎁', '¡Feliz Navidad! Compartamos creatividad y buenos momentos.'],
        $date->month === 12 => ['🎄', 'Diciembre · Navidad creativa para organizar tus productos, regalos y detalles.'],
        $day === '01-01' => ['✨', '¡Feliz año '.$date->year.'! Nuevas ideas y nuevos comienzos.'],
        $date->month === 1 => ['🎉', 'Enero · Empezamos el año con nuevas ideas.'],
        $day === '01-06' => ['👑', 'Día de Reyes · Un día para compartir detalles especiales.'],
        $day === '02-14' => ['💝', 'San Valentín · Celebremos la amistad y el cariño.'],
        $day === '03-08' => ['🌷', 'Día Internacional de la Mujer · Reconocemos su talento y aporte.'],
        $day === '04-22' => ['🌎', 'Día de la Tierra · Cuidemos los recursos de nuestro entorno.'],
        $day === '06-24' => ['🌞', 'Inti Raymi · Celebramos la historia y cultura del Perú.'],
        $day === '06-28' => ['🍽️', 'Día Nacional del Cebiche · Celebramos la cocina peruana.'],
        $day === '10-31' => ['🎵 🎃', 'Día de la Canción Criolla y Halloween · Tradición y creatividad.'],
        $day === '11-01' => ['🕯️', 'Día de Todos los Santos · Un momento para recordar.'],
        $day === '11-02' => ['🌼', 'Día de los Difuntos · Recordamos con cariño a quienes nos acompañaron.'],
        $date->month === 7 => ['🇵🇪', 'Julio · Celebramos las Fiestas Patrias del Perú.'],
        $day === '08-06' => ['🇵🇪', 'Conmemoración de la Batalla de Junín.'],
        $day === '08-30' => ['🌹', 'Santa Rosa de Lima · Tradición del Perú.'],
        $day === '09-23' => ['🌼', 'Inicio de la primavera · Nuevas ideas florecen.'],
        $day === '12-31' => ['🥂', 'Cerramos el año agradeciendo y preparando nuevos comienzos.'],
        $day === '05-01' => ['🤝', 'Día del Trabajo · Gracias por tu dedicación.'],
        default => null,
    };
@endphp
@php
    $themeSeason = auth()->user()->fecha_nacimiento && \Carbon\Carbon::parse(auth()->user()->fecha_nacimiento)->format('m-d') === $day ? 'birthday' : match(true) {
        $date->month === 12 => 'christmas', $date->month === 1 => 'new-year', $date->month === 11 => 'remembrance',
        $date->month === 7 || $day === '08-06' || $day === '08-30' => 'peru', $day === '02-14' => 'valentine',
        default => 'celebration',
    };
    $themeArt = match($themeSeason) {
        'christmas' => '✳ · · ☆ · · ✳ · · ☆ · · ✳', 'new-year' => '✦ · · ✧ · · ✦ · · ✧ · · ✦',
        'peru' => '◇ · · ✦ · · ◇ · · ✦ · · ◇', 'valentine' => '♡ · · ✧ · · ♡ · · ✧ · · ♡',
        'remembrance' => '✿ · · ✧ · · ✿ · · ✧ · · ✿', 'birthday' => '○ · · ✦ · · ○ · · ✦ · · ○',
        default => '✧ · · ✦ · · ✧ · · ✦ · · ✧',
    };
@endphp
@if($celebration)
@php
    $season = str_contains($celebration[1], 'cumpleaños') || str_contains($celebration[1], 'Feliz cumpleaños') ? 'birthday' : match (true) {
        $date->month === 12 => 'christmas', $date->month === 1 => 'new-year', $date->month === 11 => 'remembrance',
        $date->month === 7 || $day === '08-06' || $day === '08-30' => 'peru', $day === '02-14' => 'valentine',
        default => 'celebration',
    };
    $art = match($season) {
        'christmas' => '✳ · · ☆ · · ✳ · · ☆ · · ✳',
        'new-year' => '✦ · · ✧ · · ✦ · · ✧ · · ✦',
        'peru' => '◇ · · ✦ · · ◇ · · ✦ · · ◇',
        'valentine' => '♡ · · ✧ · · ♡ · · ✧ · · ♡',
        'remembrance' => '✿ · · ✧ · · ✿ · · ✧ · · ✿',
        'birthday' => '○ · · ✦ · · ○ · · ✦ · · ○',
        default => '✧ · · ✦ · · ✧ · · ✦ · · ✧',
    };
@endphp
<div class="season-drawer" data-season-drawer>
    <button type="button" class="season-drawer-tab" data-toggle-season aria-expanded="false" aria-controls="season-drawer-panel" aria-label="Mostrar celebración del día">
        <span class="season-symbol" aria-hidden="true">{{ $celebration[0] }}</span><span class="season-drawer-tab-label">Temporada</span>
    </button>
    <aside id="season-drawer-panel" class="season-greeting" aria-label="Celebración del día" data-season-date="{{ $date->toDateString() }}" hidden>
        <div class="season-greeting-copy"><span class="season-symbol" aria-hidden="true">{{ $celebration[0] }}</span><p>{{ $celebration[1] }}</p></div>
        <div class="season-greeting-actions">
            <button type="button" class="btn btn-secondary" data-close-season>Cerrar</button>
            <button type="button" class="btn btn-secondary" aria-label="Ocultar esta celebración por hoy" data-hide-season>Ocultar hoy</button>
        </div>
    </aside>
</div>
@endif
