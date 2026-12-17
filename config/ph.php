<?php

return [
    // Mga pH threshold na gamit ng project para sa classification at LED status.
    'acidic_below'   => 6.5,   // Mas mababa sa 6.5 = acidic (dilaw na ilaw).
    'alkaline_above' => 8.5,   // Mas mataas sa 8.5 = alkaline (pulang ilaw).

    // Neutral point na ginagamit ng calibration formula sa firmware.
    'neutral'        => 7.0,

    // Optional shared key; kapag naka-set, dapat ipadala ito ng ESP32 sa X-Device-Key header.
    'device_key'     => env('PH_DEVICE_KEY'),
];
