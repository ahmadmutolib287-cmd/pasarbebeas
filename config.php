<?php
/* =========================================================
   Koneksi database — urutan pengambilan setting:
   1. config.local.php  (dibuat otomatis oleh GitHub Actions saat deploy ke hosting)
   2. Environment variable (dipakai GitHub Codespaces / .devcontainer)
   3. Default XAMPP/Laragon (root tanpa password)
   ========================================================= */
$local = file_exists(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

$DB_HOST = $local['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
$DB_PORT = $local['port'] ?? (getenv('DB_PORT') ?: '3306');
$DB_NAME = $local['name'] ?? (getenv('DB_NAME') ?: 'pasarbebas');
$DB_USER = $local['user'] ?? (getenv('DB_USER') ?: 'root');
$DB_PASS = $local['pass'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER, $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:20px;border:1px solid #f99;border-radius:10px;background:#fff5f5">'
      . '<h2>❌ Gagal konek ke database</h2><p>' . htmlspecialchars($e->getMessage()) . '</p>'
      . '<p>Pastikan MySQL jalan dan <b>database.sql</b> sudah di-import. Cek juga setting database (lihat README).</p></div>');
}
