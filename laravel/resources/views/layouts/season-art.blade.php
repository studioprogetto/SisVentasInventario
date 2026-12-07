@php
    if (!isset($themeSeason) || !isset($themeArt)) {
        $artDate = now('America/Lima');
        $artDay = $artDate->format('m-d');
        $artBirthday = auth()->user()?->fecha_nacimiento;
        $themeSeason = $artBirthday && \Carbon\Carbon::parse($artBirthday)->format('m-d') === $artDay ? 'birthday' : match (true) {
            $artDate->month === 12 => 'christmas',
            $artDate->month === 1 => 'new-year',
            $artDay === '02-14' => 'valentine',
            $artDay === '10-31' => 'criolla',
            $artDay === '11-01' => 'saints',
            $artDate->month === 11 => 'remembrance',
            in_array($artDate->month, [7, 8], true) => 'peru',
            $artDay === '04-22' => 'earth',
            $artDay === '09-23' => 'spring',
            default => 'everyday',
        };
        $themeArt = match ($themeSeason) {
            'christmas' => '✳ · · ☆ · · ✳ · · ☆ · · ✳',
            'new-year' => '✦ · · ✧ · · ✦ · · ✧ · · ✦',
            'peru' => '◇ · · ✦ · · ◇ · · ✦ · · ◇',
            'valentine' => '♡ · · ✧ · · ♡ · · ✧ · · ♡',
            'birthday' => '○ · · ✦ · · ○ · · ✦ · · ○',
            'remembrance', 'saints' => '✿ · · ✧ · · ✿ · · ✧ · · ✿',
            'criolla' => '♫ · · ✦ · · ♫ · · ✦ · · ♫',
            'earth', 'spring' => '✿ · · ◇ · · ✿ · · ◇ · · ✿',
            default => '✧ · · ✦ · · ✧ · · ✦ · · ✧',
        };
    }
@endphp
<span class="season-doodles" aria-hidden="true">{{ $themeArt }}</span>
<span class="season-doodles season-doodles-bottom" aria-hidden="true">{{ $themeArt }}</span>
<div class="season-silhouette-grid" aria-hidden="true">
    @for ($i = 0; $i < 40; $i++)
        @php($motif = $i % 4)
        <svg class="season-silhouette" viewBox="0 0 100 100" focusable="false" aria-hidden="true">
            <g fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                @if ($themeSeason === 'christmas')
                    @if ($motif === 0)<path d="m50 10 9 17 18 3-13 13 3 19-17-9-17 9 3-19-13-13 18-3zM50 62v18m-13 0h26"/><circle cx="50" cy="38" r="3"/>
                    @elseif ($motif === 1)<path d="M19 35h62v48H19zM19 48h62M50 35v48M39 35v-8a11 11 0 0 1 22 0v8"/>
                    @elseif ($motif === 2)<circle cx="50" cy="50" r="27"/><path d="M50 23v-9m0 72v-9M23 50h-9m72 0h-9M31 31l-7-7m52 52-7-7m0-38 7-7m-52 52 7-7"/><circle cx="50" cy="50" r="5"/>
                    @else<path d="M24 38h52v46H24zM24 49h52M50 38v46M37 38v-7a13 13 0 0 1 26 0v7"/><path d="M16 25h5m58 0h5M18 16l4 4m56 0 4-4"/>
                    @endif
                @elseif ($themeSeason === 'new-year')
                    @if ($motif === 0)<circle cx="50" cy="50" r="7"/><path d="M50 12v22m0 32v22M12 50h22m32 0h22M23 23l16 16m22 22 16 16m0-54L61 39M39 61 23 77"/>
                    @elseif ($motif === 1)<circle cx="50" cy="54" r="28"/><path d="M50 36v19l13 8M42 15h16m-8-6v6"/>
                    @elseif ($motif === 2)<path d="M20 32h60v52H20zM20 46h60M50 32v52M38 32v-7a12 12 0 0 1 24 0v7"/>
                    @else<path d="m23 24 4 10 10 4-10 4-4 10-4-10-10-4 10-4zM72 54l4 10 10 4-10 4-4 10-4-10-10-4 10-4zM57 13l3 7 7 3-7 3-3 7-3-7-7-3 7-3z"/>
                    @endif
                @elseif ($themeSeason === 'peru')
                    @if ($motif === 0)<path d="M18 28h64v44H18zM39 28v44m22-44v44"/><path d="M47 43h6v14h-6z"/>
                    @elseif ($motif === 1)<circle cx="50" cy="50" r="23"/><path d="M50 13v12m0 50v12M13 50h12m50 0h12M24 24l9 9m34 34 9 9m0-52-9 9m-34 34-9 9"/><circle cx="50" cy="50" r="8"/>
                    @elseif ($motif === 2)<path d="M16 65c12-16 24 16 36 0s24 16 32 0M16 77c12-16 24 16 36 0s24 16 32 0M50 18v30m-12-18 12-12 12 12"/>
                    @else<path d="m50 14 8 20 21 1-16 14 6 21-19-12-19 12 6-21-16-14 21-1z"/>
                    @endif
                @elseif ($themeSeason === 'birthday')
                    @if ($motif === 0)<ellipse cx="34" cy="35" rx="15" ry="20"/><path d="M34 55c-4 14 8 17 2 30m-2-66c-8-10-18-8-22-17"/><ellipse cx="68" cy="43" rx="13" ry="17"/><path d="M68 60c-2 10 7 14 2 22"/>
                    @elseif ($motif === 1)<path d="M20 49h60v35H20zM20 59h60M50 49v35M39 49v-7a11 11 0 0 1 22 0v7"/><path d="M50 15v16m-8-8h16"/>
                    @elseif ($motif === 2)<path d="M15 66h70v19H15zM20 66V46h60v20M30 46V31h40v15M39 31V19h22v12"/><path d="M50 19v-8"/>
                    @else<path d="m50 12 8 17 19 3-14 13 4 19-17-9-17 9 4-19-14-13 19-3z"/>
                    @endif
                @elseif ($themeSeason === 'valentine')
                    @if ($motif === 0)<path d="M50 78 20 49C2 31 27 8 45 26l5 6 5-6c18-18 43 5 25 23z"/>
                    @elseif ($motif === 1)<path d="M50 19c-20 0-32 17-27 35 4 15 19 23 27 31 8-8 23-16 27-31 5-18-7-35-27-35zM50 32v18l12 7"/><path d="M50 12v7m-34 18 8 3m52-3-8 3"/>
                    @elseif ($motif === 2)<path d="M18 31h64v49H18zM18 42h64M50 31v49M39 31v-7a11 11 0 0 1 22 0v7"/><path d="m43 50 7 7 9-10"/>
                    @else<path d="M18 25h64v50H18zM18 25l32 27 32-27"/><path d="m40 57 10 11 10-11"/>
                    @endif
                @elseif (in_array($themeSeason, ['remembrance','saints']))
                    @if ($motif === 0)<path d="M42 25h16v54H42zM37 79h26M40 35h20M50 12c-8 10-7 15 0 19 7-4 8-9 0-19z"/>
                    @elseif ($motif === 1)<circle cx="50" cy="50" r="7"/><path d="M50 20c17 0 20 17 7 25 16-9 29 2 20 17-8 14-22 8-27-7 5 17-8 28-22 19-14-8-8-23 7-27-17 4-27-9-18-23 8-13 23-7 26 9-3-17 7-27 21-19"/><circle cx="50" cy="50" r="3"/>
                    @elseif ($motif === 2)<path d="M20 36h60v48H20zM20 48h60M50 36v48M39 36v-8a11 11 0 0 1 22 0v8"/>
                    @else<path d="m50 13 8 18 19 3-14 13 4 19-17-9-17 9 4-19-14-13 19-3z"/>
                    @endif
                @elseif ($themeSeason === 'criolla')
                    @if ($motif === 0)<path d="M31 24c-8 0-13 8-10 16l8 19c4 9 16 10 22 3 6 7 18 6 22-3l8-19c3-8-2-16-10-16-7 0-12 6-20 6s-13-6-20-6zM50 62v22m-13 0h26"/>
                    @elseif ($motif === 1)<path d="M25 20v54m0-40h42M67 20v54M67 28l16-8v43"/><circle cx="75" cy="74" r="8"/>
                    @elseif ($motif === 2)<path d="M25 23h50v58H25zM25 37h50M50 23v58M40 23v-7a10 10 0 0 1 20 0v7"/>
                    @else<path d="M50 12v56m0-56c-16 15-25 3-29 19-4 14 9 22 29 15m0-34c16 15 25 3 29 19 4 14-9 22-29 15M50 68l-6 17m6-17 6 17"/>
                    @endif
                @elseif (in_array($themeSeason, ['earth','spring']))
                    @if ($motif === 0)<path d="M50 83V36m0 24C28 60 19 46 19 28c18 0 31 8 31 26m0 1c21 0 31-14 31-32-18 0-31 8-31 26"/>
                    @elseif ($motif === 1)<circle cx="50" cy="50" r="8"/><path d="M50 15c11 0 15 12 6 21 13-7 24 1 19 13-5 11-17 8-22-3 5 13-5 23-16 16-11-6-7-18 5-22-13 3-21-7-14-18 6-10 18-5 21 6-2-10 0-13 1-13"/>
                    @elseif ($motif === 2)<path d="M25 22h50v62H25zM25 36h50M50 22v62M40 22v-7a10 10 0 0 1 20 0v7"/>
                    @else<path d="M20 79 69 30m-8-11 19 19M22 72l7 7m-13-1 7 7"/><path d="m69 30 10-10 8 8-10 10"/>
                    @endif
                @else
                    @if ($motif === 0)<path d="M18 34h64v50H18zM18 47h64M50 34v50M39 34v-7a11 11 0 0 1 22 0v7"/>
                    @elseif ($motif === 1)<path d="M25 18v64m0-48h48M73 18v64M73 28l13-7v44"/><circle cx="80" cy="73" r="7"/>
                    @elseif ($motif === 2)<path d="M22 22h56v62H22zM32 34h36m-36 12h36m-36 12h24"/><path d="m67 18 15 15M67 18l-5 20 20-5"/>
                    @else<path d="M50 16 19 72h62zM50 16v56m-20-36h40M38 52h24"/><circle cx="50" cy="66" r="2"/>
                    @endif
                @endif
            </g>
        </svg>
    @endfor
</div>
