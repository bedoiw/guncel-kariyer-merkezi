<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

/**
 * Mevcut oturum için CSRF token döndürür veya oluşturur.
 */
function csrf_token(): string
{
    start_secure_session();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * HTML formları içine eklenecek gizli CSRF input alanı.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * POST isteğindeki CSRF token değerini doğrular.
 */
function verify_csrf(): void
{
    start_secure_session();

    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($submitted) ||
        !is_string($expected) ||
        $submitted === '' ||
        $expected === '' ||
        !hash_equals($expected, $submitted)
    ) {
        render_403('Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.');
    }
}
