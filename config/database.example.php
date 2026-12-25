<?php
// config/database.example.php
// Template koneksi PDO DanusGo ke danushub_db — salin menjadi config/database.php
// TIDAK boleh ada output HTML di file ini

declare(strict_types=1);

$host    = getenv('DB_HOST') ?: '127.0.0.1';
$dbname  = getenv('DB_NAME') ?: 'danushub_db';
$user    = getenv('DB_USER') ?: 'root';
$pass    = getenv('DB_PASS') ?: '';          // XAMPP / Laragon default: kosong
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // lempar exception, jangan silent
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statement asli (SR-05)
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // SR-08: jangan bocorkan detail DB ke user
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Terjadi kesalahan pada server. Silakan coba lagi nanti.');
}
