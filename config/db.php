<?php

declare(strict_types=1);

/**
 * Veritabanı bağlantısı (PDO Singleton).
 * MAMP varsayılan TCP ayarlarını (127.0.0.1:8889) dener,
 * başarısız olursa MAMP Unix socket bağlantısına geri döner.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbName = 'kampus_kariyer';
    $user = 'root';
    $pass = 'root';
    $socket = '/Applications/MAMP/tmp/mysql/mysql.sock';

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $dsns = [
        "mysql:host=127.0.0.1;port=8889;dbname={$dbName};charset=utf8mb4",
        "mysql:unix_socket={$socket};dbname={$dbName};charset=utf8mb4",
    ];

    $lastError = null;

    foreach ($dsns as $dsn) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
        }
    }

    error_log('Kampus Kariyer veritabani baglanti hatasi: ' . ($lastError ? $lastError->getMessage() : 'bilinmeyen hata'));

    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
    }

    echo <<<'HTML'
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veritabanı Bağlantı Hatası — Kampüs Kariyer Merkezi</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f6f9; color: #1e293b; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
        .card { max-width: 560px; width: 100%; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 2rem; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06); }
        h1 { color: #1e3a5f; font-size: 1.35rem; margin: 0 0 0.75rem; }
        p { line-height: 1.6; color: #475569; margin: 0 0 1rem; }
        ol { line-height: 1.75; color: #334155; padding-left: 1.25rem; margin: 0 0 1.25rem; }
        code { background: #f1f5f9; padding: 0.15rem 0.4rem; border-radius: 5px; font-size: 0.9em; color: #0f172a; }
        .btn { display: inline-block; background: #1e3a5f; color: #fff; text-decoration: none; padding: 0.65rem 1.2rem; border-radius: 8px; font-weight: 600; font-size: 0.92rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Veritabanına Bağlanılamadı</h1>
        <p>Kampüs Kariyer Merkezi şu anda MySQL veritabanına erişemiyor. Lütfen aşağıdaki kurulum adımlarını kontrol edin:</p>
        <ol>
            <li>MAMP uygulamasının ve <strong>MySQL Sunucusunun</strong> çalıştığından emin olun.</li>
            <li>phpMyAdmin (<code>http://localhost:8888/phpMyAdmin</code>) üzerinden proje kök dizinindeki <code>database.sql</code> dosyasını içe aktarın.</li>
            <li><code>kampus_kariyer</code> veritabanının oluşturulduğunu ve MAMP varsayılan MySQL portunun (<code>8889</code>) aktif olduğunu doğrulayın.</li>
        </ol>
        <a class="btn" href="">Tekrar Dene</a>
    </div>
</body>
</html>
HTML;
    exit;
}
