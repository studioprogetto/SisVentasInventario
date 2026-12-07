<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class SeasonalTheme
{
    public static function season(CarbonInterface $date): string
    {
        $day = $date->format('m-d');

        return match (true) {
            $date->month === 12 => 'christmas',
            $date->month === 1 => 'new-year',
            $day === '02-14' => 'valentine',
            $day === '10-31' => 'criolla',
            $day === '11-01' => 'saints',
            $day === '11-02' => 'remembrance',
            $date->month === 11 => 'remembrance',
            in_array($date->month, [7, 8], true) => 'peru',
            $day === '06-24' => 'peru',
            $day === '03-08' => 'celebration',
            $day === '04-22' => 'earth',
            $day === '09-23' => 'spring',
            default => 'everyday',
        };
    }

    public static function art(string $season): string
    {
        return match ($season) {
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
}
