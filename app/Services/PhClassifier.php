<?php

namespace App\Services;

use App\Support\Setting;

// Iniuuri ang sensor reading bilang low, normal, high, invalid, o sensor error.
class PhClassifier
{
    /** Status na ibinabalik: low, normal, high, invalid, o sensor_error; hindi itinuturing na safe ang walang value. */
    public static function classify(?float $ph, string $sensorStatus = 'ok'): string
    {
        if ($sensorStatus !== 'ok') return 'sensor_error';
        if ($ph === null || !is_finite($ph)) return 'invalid';
        if ($ph < (float) Setting::get('ph_valid_min') || $ph > (float) Setting::get('ph_valid_max')) return 'invalid';
        if ($ph < (float) Setting::get('ph_min')) return 'low';
        if ($ph > (float) Setting::get('ph_max')) return 'high';
        return 'normal';
    }
}
