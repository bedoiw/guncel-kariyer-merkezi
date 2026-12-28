<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

$headerUser = $currentUser ?? current_user();
$activeNav = $activePage ?? '';
$docTitle = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' — Kampüs Kariyer Merkezi'
    : 'Kampüs Kariyer Merkezi';
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($docTitle) ?></title>
    <?= favicon_link_tag() ?>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Ana menü">
                <a class="brand" href="<?= ($headerUser && $headerUser['role'] === 'specialist') ? 'specialist_dashboard.php' : 'student_dashboard.php' ?>">
                    <span class="brand-mark" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                        </svg>
                    </span>
                    <span>
                        Kampüs Kariyer Merkezi
                        <span class="brand-sub">Akıllı &amp; Açıklanabilir Eşleştirme</span>
                    </span>
                </a>

                <?php if ($headerUser !== null): ?>
                    <div class="nav-links">
                        <?php if ($headerUser['role'] === 'student'): ?>
                            <a href="student_dashboard.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">Panelim</a>
                            <a href="jobs.php" class="nav-link <?= $activeNav === 'jobs' ? 'active' : '' ?>">Tüm İlanlar</a>
                            <a href="my_applications.php" class="nav-link <?= $activeNav === 'applications' ? 'active' : '' ?>">Başvurularım</a>
                        <?php else: ?>
                            <a href="specialist_dashboard.php" class="nav-link <?= $activeNav === 'specialist' ? 'active' : '' ?>">Uzman Paneli</a>
                        <?php endif; ?>
                    </div>

                    <div class="nav-user">
                        <div class="user-chip">
                            <span class="user-avatar" aria-hidden="true"><?= e(user_initials((string) $headerUser['full_name'])) ?></span>
                            <div class="user-meta">
                                <span class="user-name"><?= e((string) $headerUser['full_name']) ?></span>
                                <span class="user-role"><?= $headerUser['role'] === 'specialist' ? 'Kariyer Uzmanı' : e((string) $headerUser['department']) ?></span>
                            </div>
                        </div>

                        <form method="post" action="logout.php" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-logout">Çıkış Yap</button>
                        </form>
                    </div>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php if ($flashes !== []): ?>
                <div class="flash-stack" role="status" aria-live="polite">
                    <?php foreach ($flashes as $flash): ?>
                        <?php
                        $type = in_array($flash['type'], ['success', 'info', 'warning', 'error', 'danger'], true)
                            ? $flash['type']
                            : 'info';
                        ?>
                        <div class="alert alert-<?= e($type) ?>"><?= e($flash['message']) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
