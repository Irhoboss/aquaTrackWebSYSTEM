<?php

return [
    // Naka-UTC ang timestamps sa database; dito kukunin ang timezone na ipapakita sa screens.
    'display_tz' => env('APP_DISPLAY_TZ', 'Asia/Manila'),

    // Default settings lang ito; puwedeng palitan ng owner sa Settings at mase-save sa system_settings.
    // Panimulang pH range lang ito ng app, hindi opisyal na drinking-water standard.
    'defaults' => [
        'station_name'               => 'Philzen Water Refilling Station',
        'station_address'            => '',
        'station_contact'            => '',
        'legal_operator_name'        => '',
        'privacy_contact_email'      => '',
        'delivery_fee'               => 0,
        'logo'                       => '',
        'favicon'                    => '',
        'ph_min'                     => 6.5,
        'ph_max'                     => 8.5,
        'ph_valid_min'               => 0,
        'ph_valid_max'               => 14,
        'reporting_interval_seconds' => 60,
        'offline_minutes'            => 10,
        'default_min_stock'          => 5,
        'default_inspection_days'    => 30,
        'default_replacement_months' => 12,
        'registration_enabled'       => 1,
        'password_min_length'        => 8,
        'notify_ph_alerts'           => 1,
        'notify_container_alerts'    => 1,
    ],

    // Dito tinutukoy kung aling roles ang padadalhan ng bawat uri ng alert.
    'alert_roles' => [
        'ph_low'             => ['admin', 'owner', 'manager'],
        'ph_high'            => ['admin', 'owner', 'manager'],
        'sensor_offline'     => ['admin', 'owner', 'manager'],
        'sensor_invalid'     => ['admin', 'owner', 'manager'],
        'inspection_overdue' => ['admin', 'owner', 'manager', 'staff'],
        'replacement_due'    => ['admin', 'owner', 'manager', 'staff'],
    ],

    'alert_types' => [
        'ph_low' => 'pH below range', 'ph_high' => 'pH above range',
        'sensor_offline' => 'Sensor not reporting', 'sensor_invalid' => 'Invalid sensor reading',
        'inspection_overdue' => 'Inspection overdue', 'replacement_due' => 'Replacement due',
    ],
];
