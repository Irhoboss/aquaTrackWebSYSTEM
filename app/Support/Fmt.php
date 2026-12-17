<?php

namespace App\Support;

use Carbon\Carbon;

class Fmt
{
    public static function tz(): string { return config('aquatrack.display_tz', 'Asia/Manila'); }

    /** Kinoconvert ang naka-UTC na oras para ipakita sa Philippine local time. */
    public static function dt($value, string $format = 'M d, Y h:i A'): string
    {
        return $value ? Carbon::parse($value)->timezone(self::tz())->format($format) : '—';
    }

    /** Format lang ng date column; walang timezone conversion dahil date lang ito. */
    public static function d($value, string $format = 'M d, Y'): string
    {
        return $value ? Carbon::parse($value)->format($format) : '—';
    }

    public static function num($value, int $dec = 2): string
    {
        return $value === null ? '—' : number_format((float) $value, $dec);
    }

    public static function qty($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.') ?: '0';
    }

    /** Ginagawang UTC ang simula ng piniling araw sa Philippine time. */
    public static function dayStart(?string $date): ?Carbon
    {
        return $date ? Carbon::parse($date, self::tz())->startOfDay()->utc() : null;
    }

    public static function dayEnd(?string $date): ?Carbon
    {
        // Sakop ng UTC range ang buong araw ayon sa oras sa Pilipinas.
        return $date ? Carbon::parse($date, self::tz())->endOfDay()->utc() : null;
    }
}
