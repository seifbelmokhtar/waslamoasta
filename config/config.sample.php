<?php
declare(strict_types=1);
/* WASLA — config/config.sample.php
   Copy to config/config.php (or let install.php create it) and fill in the
   local XAMPP values. config/ is deny-by-default (.htaccess) and config.php
   is matched by the root FilesMatch deny rule (SEC-08). */

return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => '3306',
        'name'    => 'wasla',
        'user'    => 'root',
        'pass'    => '',            // XAMPP default; change on real deployment
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'env'          => 'dev',    // dev | prod  (prod = generic errors, SEC-16)
        'log_path'     => dirname(__DIR__) . '/storage/logs',
        'upload_path'  => dirname(__DIR__) . '/storage/uploads',
        'backup_path'  => dirname(__DIR__) . '/storage/backups',
        'lock_path'    => dirname(__DIR__) . '/storage/installed.lock',
    ],
];
