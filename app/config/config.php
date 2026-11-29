<?php
// app/config/config.php

// Muat konfigurasi lokal/hosting jika tersedia (tidak di-commit ke Git)
$localConfigFile = __DIR__ . '/config.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

if (php_sapi_name() !== 'cli') {
    if (session_status() === PHP_SESSION_NONE) {
        $sessDir = __DIR__ . '/../../sessions';
        if (!is_dir($sessDir)) {
            @mkdir($sessDir, 0777, true);
        }
        if (is_dir($sessDir) && is_writable($sessDir)) {
            @session_save_path($sessDir);
        }

        // Sesi berakhir otomatis setelah tidak aktif (default 120 menit) - FR-1.3
        $sessionLifetime = 7200; // 120 menit
        @ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'lifetime' => $sessionLifetime,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }

    // Timeout handler jika tidak aktif > 120 menit
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 7200)) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash_error'] = 'Sesi Anda telah berakhir karena tidak aktif selama 120 menit. Silakan login kembali.';
    }
    $_SESSION['last_activity'] = time();

    // Helper CSRF Token
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// Pengaturan Konfigurasi Aplikasi
if (!defined('APP_NAME')) define('APP_NAME', 'SPK Bundling Matcha Kocok');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');
if (!defined('APP_INSTITUTION')) define('APP_INSTITUTION', 'STIKOM El Rahma');
if (!defined('APP_STUDY_PROGRAM')) define('APP_STUDY_PROGRAM', 'Informatika');
if (!defined('APP_AUTHOR')) define('APP_AUTHOR', 'Ardi Rihwaldi (NIM 2411070009)');
if (!defined('APP_OBJECT')) define('APP_OBJECT', 'Matcha Kocok Cidahu, Kab. Sukabumi');

// Deteksi BASE_URL secara dinamis (mendukung Apache XAMPP, Shared Hosting, maupun Cloud)
if (!defined('BASE_URL')) {
    $envBaseUrl = getenv('APP_BASE_URL');
    if ($envBaseUrl !== false) {
        define('BASE_URL', rtrim($envBaseUrl, '/'));
    } else {
        $reqUri = $_SERVER['REQUEST_URI'] ?? '';
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = dirname($scriptName);

        if (strpos($reqUri, '/spk_matchakocok') === 0 || strpos($scriptName, '/spk_matchakocok') === 0) {
            define('BASE_URL', '/spk_matchakocok');
        } else {
            $base = ($scriptDir === '/' || $scriptDir === '\\' || $scriptDir === '.') ? '' : rtrim(str_replace('\\', '/', $scriptDir), '/');
            define('BASE_URL', $base);
        }
    }
}

// Pengaturan Database (Mendukung Environment Variables Cloud, config.local.php, & XAMPP Lokal)
if (!defined('DB_DRIVER')) {
    define('DB_DRIVER', getenv('DB_DRIVER') ?: 'mysql'); // 'mysql' atau 'sqlite'
}
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1'));
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'spk_matchakocok'));
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
}
if (!defined('DB_PASS')) {
    $envPass = getenv('DB_PASS');
    if ($envPass === false) $envPass = getenv('MYSQLPASSWORD');
    define('DB_PASS', $envPass !== false ? $envPass : '');
}

// Path SQLite fallback jika MySQL tidak aktif atau DB_DRIVER='sqlite'
if (!defined('SQLITE_FILE')) {
    define('SQLITE_FILE', getenv('SQLITE_FILE') ?: (__DIR__ . '/../../database/spk_matchakocok.sqlite'));
}

function csrf_token() {
    return $_SESSION['csrf_token'] ?? '';
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function format_rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function format_decimal($angka, $decimals = 4) {
    return number_format((float)$angka, $decimals, ',', '.');
}

function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

function set_flash($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

function get_flash($type) {
    if (isset($_SESSION['flash_' . $type])) {
        $msg = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $msg;
    }
    return null;
}
