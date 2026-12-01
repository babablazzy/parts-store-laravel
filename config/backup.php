<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Database Backups
    |--------------------------------------------------------------------------
    |
    | `php artisan backup:database` writes a gzipped mysqldump plus a manifest
    | of table row counts. `php artisan backup:verify` restores the newest
    | backup into a scratch database and compares the counts. Both are
    | scheduled in routes/console.php.
    |
    | Set BACKUP_DISK to an off-site filesystem disk (e.g. "s3") so a copy is
    | kept away from the server. Media lives in Cloudinary when configured.
    |
    */

    'path' => storage_path('app/private/backups'),

    'disk' => env('BACKUP_DISK'),

    // Keep backups this many days, but never fewer than "keep_minimum" files.
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 14),
    'keep_minimum' => 3,

    'mysqldump' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
    'mysql' => env('BACKUP_MYSQL_PATH', 'mysql'),

    'timeout' => 1800,

];
