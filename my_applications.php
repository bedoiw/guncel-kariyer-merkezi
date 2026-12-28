<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Matcher.php';

$currentUser = require_role('student');
$pdo = get_db();

// IDOR koruması: Başka bir öğrencinin student_id parametresiyle erişim denemesi
if (isset($_GET['student_id']) && input_str($_GET, 'student_id') !== '') {
    $requestedStudentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT);
    if ($requestedStudentId === false || $requestedStudentId === null || $requestedStudentId !== (int) $currentUser['id']) {
        render_403('Başka bir öğrencinin başvurularını görüntüleme yetkiniz bulunmamaktadır.');
    }
}

// Başvuru geri çekme (IDOR korumalı)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'withdraw') {
    verify_csrf();

    $appId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
    if (!$appId || $appId <= 0) {
        set_flash('error', 'Geçersiz başvuru kaydı.');
        redirect('my_applications.php');
    }

    $checkStmt = $pdo->prepare('SELECT id, student_id, status FROM applications WHERE id = ? LIMIT 1');
    $checkStmt->execute([$appId]);
    $appRow = $checkStmt->fetch();

    if (!$appRow) {
        set_flash('warning', 'İlgili başvuru kaydı bulunamadı.');
        redirect('my_applications.php');
    }

    if ((int) $appRow['student_id'] !== (int) $currentUser['id']) {
        render_403('Başka bir öğrenciye ait başvuruyu iptal etme yetkiniz bulunmamaktadır.');
    }

    $delStmt = $pdo->prepare('DELETE FROM applications WHERE id = ? AND student_id = ?');
    $delStmt->execute([$appId, (int) $currentUser['id']]);
    set_flash('info', 'Başvurunuz geri çekildi.');
    redirect('my_applications.php');
}

$stmt = $pdo->prepare(
    'SELECT a.id, a.job_id, a.match_score, a.status, a.created_at,
            j.title, j.company, j.location, j.job_type, j.target_departments, j.required_skills, j.tags, j.description, j.is_active
     FROM applications a
     INNER JOIN jobs j ON j.id = a.job_id
     WHERE a.student_id = ?
     ORDER BY a.created_at DESC, a.id DESC'
);
$stmt->execute([(int) $currentUser['id']]);
$applications = $stmt->fetchAll();

$matcher = new Matcher();

$pageTitle = 'Başvurularım';
$activePage = 'applications';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Başvurularım</h1>
        <p class="page-subtitle">Başvurduğun ilanların güncel değerlendirme durumunu ve eşleşme gerekçelerini buradan takip edebilirsin.</p>
    </div>
    <a href="student_dashboard.php" class="btn btn-outline">Önerilen İlanlara Dön</a>
</div>

<?php if ($applications === []): ?>
    <div class="empty-state">
        <h3>Henüz bir başvurunuz yok</h3>
        <p>Sana en uygun 5 ilanı inceleyip tek tıkla başvurabilirsin.</p>
        <div style="margin-top:1rem;">
            <a href="student_dashboard.php" class="btn btn-teal btn-sm">En Uygun İlanları Gör</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>İlan &amp; Şirket</th>
                    <th>Konum / Tür</th>
                    <th>Uyum Skoru</th>
                    <th>Başvuru Tarihi</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                    <?php
                    $liveMatch = $matcher->match($currentUser, $app, 'student');
                    $score = (int) $app['match_score'];
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:700; color:var(--navy);"><?= e((string) $app['title']) ?></div>
                            <div style="font-size:0.83rem; color:var(--text-muted);"><?= e((string) $app['company']) ?></div>
                            <div style="font-size:0.79rem; color:#475569; margin-top:0.25rem; max-width:360px;">
                                <?= e((string) $liveMatch['explanation']) ?>
                            </div>
                        </td>
                        <td>
                            <div><?= e((string) $app['location']) ?></div>
                            <span class="type-badge" style="margin-top:0.2rem;"><?= e((string) $app['job_type']) ?></span>
                        </td>
                        <td>
                            <span class="score-pill <?= e(score_level_class($score)) ?>" style="font-size:0.84rem; padding:0.28rem 0.65rem;">%<?= $score ?></span>
                            <div style="font-size:0.74rem; color:var(--text-muted); margin-top:0.2rem;">
                                <?= (int) $liveMatch['skill_match_count'] ?>/<?= (int) $liveMatch['total_required_skills'] ?> beceri
                            </div>
                        </td>
                        <td><?= e(format_date_tr((string) $app['created_at'])) ?></td>
                        <td>
                            <span class="status-badge <?= e(status_badge_class((string) $app['status'])) ?>">
                                <?= e((string) $app['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($app['status'] === 'Beklemede'): ?>
                                <form method="post" action="my_applications.php" data-confirm="Bu başvuruyu geri çekmek istediğinize emin misiniz?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="withdraw">
                                    <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Geri Çek</button>
                                </form>
                            <?php else: ?>
                                <span style="font-size:0.8rem; color:var(--text-soft);">Değerlendirmede</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
