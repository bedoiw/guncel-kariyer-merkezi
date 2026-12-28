<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Temel HTTP güvenlik başlıklarını gönderir.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}

/**
 * Güvenli PHP oturumunu başlatır (httponly, samesite=Lax, strict mode).
 */
function start_secure_session(): void
{
    send_security_headers();

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => false, // MAMP localhost HTTP üzerinde çalışıyor
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('KAMPUS_KARIYER_SID');
    session_start();
}

/**
 * Oturumdaki kullanıcıyı veritabanından güncel olarak getirir.
 *
 * @return array<string, mixed>|null
 */
function current_user(bool $refresh = false): ?array
{
    static $cached = false;
    static $user = null;

    start_secure_session();

    if (empty($_SESSION['user_id'])) {
        $cached = true;
        $user = null;
        return null;
    }

    if ($cached && !$refresh) {
        return $user;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, role, department, skills, interests, created_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if (!$row) {
        logout_user();
        $cached = true;
        $user = null;
        return null;
    }

    $_SESSION['role'] = (string) $row['role'];
    $cached = true;
    $user = $row;

    return $user;
}

/**
 * Giriş sonrası oturum kimliğini yenileyip kullanıcı bilgilerini kaydeder.
 *
 * @param array<string, mixed> $user
 */
function login_user(array $user): void
{
    start_secure_session();
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Oturumu ve oturum çerezini güvenli şekilde sonlandırır.
 */
function logout_user(): void
{
    start_secure_session();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Giriş yapmış olmayı zorunlu kılar.
 *
 * @return array<string, mixed>
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Bu sayfayı görüntülemek için lütfen giriş yapın.');
        redirect('login.php');
    }

    return $user;
}

/**
 * Belirli bir rolü zorunlu kılar. Yanlış rolde HTTP 403 döndürür.
 *
 * @return array<string, mixed>
 */
function require_role(string $role): array
{
    $user = require_login();

    if ((string) $user['role'] !== $role) {
        render_403('Bu alana erişim yetkiniz bulunmamaktadır.');
    }

    return $user;
}

/**
 * HTTP 403 Forbidden sayfasını render edip çalışmayı durdurur.
 */
function render_403(string $message = 'Bu sayfaya veya kaynağa erişim yetkiniz bulunmamaktadır.'): never
{
    send_security_headers();

    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
    }

    $errorMessage = $message;
    $user = null;
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
        $user = [
            'role' => (string) ($_SESSION['role'] ?? ''),
        ];
    }

    require dirname(__DIR__) . '/errors/403.php';
    exit;
}

/**
 * Tek seferlik bildirim mesajı ekler.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    if (!isset($_SESSION['flashes']) || !is_array($_SESSION['flashes'])) {
        $_SESSION['flashes'] = [];
    }
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Birikmiş bildirim mesajlarını döndürür ve oturumdan temizler.
 *
 * @return list<array{type: string, message: string}>
 */
function get_flashes(): array
{
    start_secure_session();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);

    return is_array($flashes) ? $flashes : [];
}
