<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$homeLink = 'index.php';
if (isset($user['role']) && $user['role'] === 'specialist') {
    $homeLink = 'specialist_dashboard.php';
} elseif (isset($user['role']) && $user['role'] === 'student') {
    $homeLink = 'student_dashboard.php';
}
$displayMessage = isset($errorMessage) && is_string($errorMessage) && $errorMessage !== ''
    ? $errorMessage
    : 'Bu sayfaya veya kaynağa erişim yetkiniz bulunmamaktadır.';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Erişim Reddedildi | Kampüs Kariyer Merkezi</title>
    <?= favicon_link_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="error-page-body">
    <main class="error-card">
        <div class="error-code">403</div>
        <h1>Erişim Reddedildi</h1>
        <p class="error-message"><?= e($displayMessage) ?></p>
        <p class="error-hint">Yetkisiz işlem veya başka bir kullanıcıya ait kaynağa erişim güvenlik politikamız gereği engellendi.</p>
        <div class="error-actions">
            <a href="<?= e($homeLink) ?>" class="btn btn-primary">Ana Panelime Dön</a>
            <a href="login.php" class="btn btn-outline">Giriş Sayfası</a>
        </div>
    </main>
</body>
</html>
