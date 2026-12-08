<?php

return [

    // Shown above the menu and on printed reports.
    'hospital' => env('HOSPITAL_NAME', 'General Hospital'),

    /*
    | Priority suggestion (FR-20). Score = importance (1-4) + service impact (1-4)
    | + no_alternative_points when no similar device is available.
    | Each value is the lowest score that earns that priority.
    | The Maintenance Officer always confirms or overrides the suggestion.
    */
    'priority' => [
        'no_alternative_points' => 1,
        'minimum_score' => [
            'Critical' => 7,
            'High' => 6,
            'Medium' => 4,
            'Low' => 0,
        ],
    ],

    // Fault photos and equipment photos (FR-15, NFR-03).
    'uploads' => [
        'disk' => 'local', // storage/app/private - not reachable from the web
        'max_kilobytes' => 5120,
        'max_files' => 5,
    ],

    // Preventive work is "Upcoming" when due within this many days (FR-33).
    'preventive_due_soon_days' => 14,

    // Equipment is flagged when it reaches this many faults in the period (FR-41).
    'frequent_faults' => [
        'count' => 3,
        'months' => 6,
    ],

    'per_page' => 25,

    // php artisan mems:backup (NFR-06)
    'backup' => [
        'folder' => env('BACKUP_FOLDER', base_path('backups')),
        'mysqldump' => env('MYSQLDUMP_PATH', PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump'),
    ],

    'demo_password' => env('DEMO_PASSWORD'),
];
