<?php

/*
 | Role => mga puwedeng gawin. Ang '*' ay ibig sabihing lahat ng ability.
 | Dito lang baguhin ang access ng role; ginagamit ito ng route middleware na can:ability
 | at ng @can sa Blade views.
 */
return [
    'roles' => [
        'admin' => ['*'],
        'owner' => ['*'],
        'manager' => [
            'dashboard.view', 'monitoring.view', 'alerts.view', 'alerts.manage',
            'containers.view', 'containers.manage', 'inspections.record',
            'reports.view', 'attendance.view', 'audit.view', 'support.chat', 'orders.manage',
        ],
        'staff' => [
            'dashboard.view', 'alerts.view', 'attendance.view',
            'containers.view', 'inspections.record', 'support.chat', 'orders.manage', 'orders.assign_driver',
            'products.manage',
        ],
        'driver' => ['driver.access', 'support.chat'],
        'customer' => ['shop.view', 'support.chat'],
    ],
    // Mga ability na hindi ibinibigay sa manager/staff; admin at owner ay may '*' na access:
    // users.manage, settings.manage, devices.manage, reports.sensitive, stock.negative
];
