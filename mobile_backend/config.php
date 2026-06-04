<?php
declare(strict_types=1);

return [
    'app' => [
        'name' => 'MEO GeoSys Mobile Backend',
        'token_expiry_days' => 30,
        'max_upload_size' => 10 * 1024 * 1024,
    ],
    'db' => [
        'host' => 'localhost',
        'username' => 'root',
        'password' => '',
        'database' => 'municipal_engineering_mobile',
    ],
    'host_bridge' => [
        'host' => 'localhost',
        'username' => 'root',
        'password' => '',
        'database' => 'municipal_engineering',
    ],
    'location_bounds' => [
        'min_latitude'  =>  9.5000000,   // southern Negros Occidental
        'max_latitude'  => 11.0000000,   // northern Negros Occidental
        'min_longitude' => 122.2000000,  // western coast
        'max_longitude' => 123.5000000,  // eastern boundary
    ],
];