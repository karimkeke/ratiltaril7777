<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'tilawa_platform');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site configuration
define('SITE_URL', 'http://localhost/tilawa project');
define('SITE_NAME', 'رتل معي');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// FFmpeg Configuration
// Set to empty string to use system PATH, or specify full path to FFmpeg binaries
define('FFMPEG_PATH', ''); // e.g., 'C:\\ffmpeg\\bin\\ffmpeg.exe'
define('FFPROBE_PATH', ''); // e.g., 'C:\\ffmpeg\\bin\\ffprobe.exe'

// Enable FFmpeg conversion (set to false to disable conversion)
define('ENABLE_FFMPEG_CONVERSION', true);

define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS

// Timezone
date_default_timezone_set('Africa/Algiers');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE   => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES    => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create upload directory if it doesn't exist
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
