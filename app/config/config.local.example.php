<?php
// Salin file ini menjadi "config.local.php" di folder app/config/ saat di-upload ke Shared Hosting
// (misal InfinityFree, AlwaysData, Hostinger, cPanel) lalu isi sesuai kredensial MySQL hosting Anda.

define('DB_DRIVER', 'mysql');
define('DB_HOST', 'sqlXXX.infinityfree.com'); // Contoh: mysql-namaakun.alwaysdata.net atau localhost
define('DB_PORT', '3306');
define('DB_NAME', 'if0_XXXXXXXX_spk');        // Nama database MySQL di panel hosting
define('DB_USER', 'if0_XXXXXXXX');            // Username database MySQL
define('DB_PASS', 'password_database_anda');  // Password database MySQL
