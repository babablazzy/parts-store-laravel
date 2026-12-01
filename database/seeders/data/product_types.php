<?php

/*
|--------------------------------------------------------------------------
| Product Types and Specification Fields
|--------------------------------------------------------------------------
|
| Starter definitions. Admins can add, edit and deactivate types and fields
| in the admin without code changes. Field format:
| [label, field_type, unit|null, group, required, options[]]
|
*/

return [
    'tv-screen' => [
        'name' => 'TV Screen',
        'description' => 'Replacement LCD/LED display panels.',
        'fields' => [
            ['Screen Size', 'decimal', 'in', 'Display', true],
            ['Resolution', 'select', null, 'Display', false, ['1366 × 768', '1920 × 1080', '3840 × 2160']],
            ['Panel Technology', 'select', null, 'Display', false, ['IPS', 'VA', 'TN', 'OLED']],
            ['Display Type', 'text', null, 'Display', false],
            ['Refresh Rate', 'number', 'Hz', 'Display', false],
            ['Panel Model', 'text', null, 'Panel Details', true],
            ['Connector Type', 'text', null, 'Connections', false],
            ['Compatible TV Models', 'long_text', null, 'Compatibility', false],
        ],
    ],
    'tv-backlight-strip' => [
        'name' => 'TV Backlight Strip',
        'description' => 'LED backlight strips and strip sets.',
        'fields' => [
            ['Strip Model', 'text', null, 'Strip Details', false],
            ['Strip Length', 'measurement', 'mm', 'Strip Details', false],
            ['Strips per Set', 'number', null, 'Strip Details', false],
            ['LED Quantity', 'text', null, 'Strip Details', false],
            ['LED Type', 'text', null, 'Electrical', false],
            ['Voltage', 'measurement', 'V', 'Electrical', false],
            ['Connector Type', 'text', null, 'Connections', false],
            ['Compatible Panel Models', 'long_text', null, 'Compatibility', false],
            ['Compatible TV Models', 'long_text', null, 'Compatibility', false],
        ],
    ],
    'tv-mainboard' => [
        'name' => 'TV Mainboard',
        'description' => 'Main logic boards, including universal boards.',
        'fields' => [
            ['Board Number', 'text', null, 'Board Details', true],
            ['Processor', 'text', null, 'Board Details', false],
            ['Supported Resolution', 'text', null, 'Board Details', false],
            ['RAM', 'decimal', 'GB', 'Board Details', false],
            ['Storage', 'decimal', 'GB', 'Board Details', false],
            ['Wi-Fi Support', 'text', null, 'Connectivity', false],
            ['Bluetooth Support', 'boolean', null, 'Connectivity', false],
            ['Connector Types', 'text', null, 'Connectivity', false],
            ['Input Voltage', 'measurement', 'VDC', 'Electrical', false],
            ['Compatible TV Models', 'long_text', null, 'Compatibility', false],
        ],
    ],
    'tv-power-board' => [
        'name' => 'TV Power Board',
        'description' => 'Power supply boards for televisions.',
        'fields' => [
            ['Board Number', 'text', null, 'Board Details', true],
            ['Power Supply Model', 'text', null, 'Board Details', false],
            ['Input Voltage', 'measurement', 'VAC', 'Electrical', false],
            ['Output Voltage', 'measurement', 'VDC', 'Electrical', false],
            ['Output Current', 'measurement', 'A', 'Electrical', false],
            ['Connector Type', 'text', null, 'Connections', false],
            ['Compatible TV Models', 'long_text', null, 'Compatibility', false],
        ],
    ],
    'capacitor' => [
        'name' => 'Capacitor',
        'description' => 'Electrolytic, ceramic and film capacitors.',
        'fields' => [
            ['Capacitance', 'decimal', 'µF', 'Electrical', true],
            ['Voltage Rating', 'decimal', 'V', 'Electrical', true],
            ['Tolerance', 'measurement', '%', 'Electrical', false],
            ['ESR', 'decimal', 'Ω', 'Electrical', false],
            ['Polarity', 'select', null, 'Electrical', false, ['Polarised', 'Non-polarised']],
            ['Temperature Rating', 'number', '°C', 'Physical', false],
            ['Package Type', 'text', null, 'Physical', false],
            ['Pack Quantity', 'number', 'pcs', 'Physical', false],
        ],
    ],
    'integrated-circuit' => [
        'name' => 'Integrated Circuit',
        'description' => 'ICs such as op-amps, regulators and controllers.',
        'fields' => [
            ['IC Number', 'text', null, 'Device', true],
            ['Manufacturer', 'text', null, 'Device', false],
            ['Function', 'text', null, 'Device', false],
            ['Operating Voltage', 'measurement', 'V', 'Electrical', false],
            ['Package Type', 'text', null, 'Physical', false],
            ['Pin Count', 'number', null, 'Physical', false],
        ],
    ],
    'led-driver' => [
        'name' => 'LED Driver',
        'description' => 'Constant-voltage and constant-current LED drivers.',
        'fields' => [
            ['Input Voltage', 'measurement', 'VAC', 'Electrical', false],
            ['Output Voltage', 'measurement', 'VDC', 'Electrical', false],
            ['Output Current', 'measurement', 'A', 'Electrical', false],
            ['Rated Power', 'number', 'W', 'Electrical', false],
            ['Dimming', 'text', null, 'Electrical', false],
            ['Ingress Protection', 'select', null, 'Physical', false, ['IP20', 'IP65', 'IP67']],
            ['Connector Type', 'text', null, 'Connections', false],
        ],
    ],
];
