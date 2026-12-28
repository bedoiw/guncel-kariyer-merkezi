<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Matcher.php';

$currentUser = require_role('specialist');
$pdo = get_db();

$jobId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$jobId || $jobId <= 0) {
    set_flash('error', 'Geçerli bir ilan seçilmedi.');
    redirect('specialist_dashboard.php');
}

$jobStmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? LIMIT 1');
$jobStmt->execute([$jobId]);
$job = $jobStmt->fetch();

if (!$job) {
    set_flash('warning', 'İlgili ilan bulunamadı.');
    redirect('specialist_dashboard.php');
}

// IDOR koruması
if ((int) $job['created_by'] !== (int) $currentUser['id']) {
    render_403('Bu ilanın aday eşleşmelerini görüntüleme yetkiniz bulunmamaktadır.');
}

$studentsStmt = $pdo->query(
    "SELECT id, full_name, email, department, skills, interests, created_at
     FROM users
     WHERE role = 'student'
     ORDER BY id ASC"
);
$students = $studentsStmt->fetchAll();

$appsStmt = $pdo->prepare(
    'SELECT student_id, status, match_score, created_at
     FROM applications
     WHERE job_id = ?'
);
$appsStmt->execute([$jobId]);
$appsByStudent = [];
foreach ($appsStmt->fetchAll() as $app) {
    $appsByStudent[(int) $app['student_id']] = $app;
}

$matcher = new Matcher();
$rankedStudents = $matcher->rankStudentsForJob($job, $students);

$pageTitle = 'Uygun Öğrenciler — ' . (string) $job['title'];
$activePage = 'specialist';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Tersine Eşleştirme: Uygun Öğrenciler</h1>
        <p class="page-subtitle">Toplu e-posta yerine bu ilana en uyumlu öğrencileri uyum puanı sırasına göre inceleyin.</p>
    </div>
    <a href="specialist_dashboard.php" class="btn btn-outline">← Uzman Paneline Dön</a>
</div>

<section class="job-summary-banner">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap;">
        <div>
            <h2 class="banner-title"><?= e((string) $job['title']) ?></h2>
            <p><?= e((string) $job['company']) ?> · <?= e((string) $job['location']) ?> · <?= e((string) $job['job_type']) ?></p>
        </div>
        <span class="status-badge <?= (int) $job['is_active'] === 1 ? 'badge-active' : 'badge-passive' ?>">
            <?= (int) $job['is_active'] === 1 ? 'Aktif İlan' : 'Pasif İlan' ?>
        </span>
    </div>

    <div class="banner-tags">
        <span class="banner-tag">Hedef Bölümler: <?= e((string) $job['target_departments']) ?></span>
        <span class="banner-tag">Aranan Beceriler: <?= e((string) $job['required_skills']) ?></span>
        <?php if (!empty($job['tags'])): ?>
            <span class="banner-tag">Etiketler: <?= e((string) $job['tags']) ?></span>
        <?php endif; ?>
    </div>
</section>

<div class="legend-bar">
    <span><strong>Etiket Rehberi:</strong></span>
    <span class="tag tag-exact">✓ Birebir Beceri</span>
    <span class="tag tag-related">≈ İlişkili Beceri</span>
    <span class="tag tag-missing">Eksik Beceri</span>
    <span class="tag tag-interest">#Eşleşen İlgi</span>
    <span class="tag tag-dept-ok">Bölüm Uyumlu</span>
</div>

<?php if ($rankedStudents === []): ?>
    <div class="empty-state">
        <h3>Kayıtlı öğrenci bulunamadı</h3>
        <p>Sistemde öğrenci hesabı oluşturulduğunda burada eşleşme skorlarına göre sıralanacaktır.</p>
    </div>
<?php else: ?>
    <div class="job-list">
        <?php foreach ($rankedStudents as $idx => $entry): ?>
            <?php
            $student = $entry['student'];
            $match = $entry['match'];
            $score = (int) $match['score'];
            $cosine = number_format((float) $match['cosine_similarity'], 2, '.', '');
            $studentApp = $appsByStudent[(int) $student['id']] ?? null;
            $breakdown = $match['breakdown'];
            ?>
            <article class="job-card <?= $idx === 0 ? 'is-top-rank' : '' ?>">
                <div class="job-card-head">
                    <div class="job-head-left">
                        <div class="job-rank-row">
                            <span class="rank-badge">#<?= $idx + 1 ?></span>
                            <?php if (!empty($match['department_match'])): ?>
                                <span class="tag tag-dept-ok">Bölüm Uyumlu</span>
                            <?php else: ?>
                                <span class="tag tag-dept-no">Farklı Bölüm</span>
                            <?php endif; ?>

                            <?php if ($studentApp): ?>
                                <span class="status-badge <?= e(status_badge_class((string) $studentApp['status'])) ?>">
                                    Başvurdu · <?= e((string) $studentApp['status']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h3 class="job-title"><?= e((string) $student['full_name']) ?></h3>
                        <div class="job-meta">
                            <span><?= e((string) $student['department']) ?></span>
                            <span><?= e((string) $student['email']) ?></span>
                        </div>
                    </div>

                    <div class="score-box">
                        <span class="score-pill <?= e(score_level_class($score)) ?>">%<?= $score ?> Uyumlu</span>
                        <span class="score-metrics">Kosinüs: <?= e($cosine) ?> · <?= (int) $match['skill_match_count'] ?>/<?= (int) $match['total_required_skills'] ?> beceri</span>
                    </div>
                </div>

                <div class="explain-box">
                    <div class="explain-title">Neden Bu Öğrenci Eşleşti?</div>
                    <p class="explain-text"><?= e((string) $match['explanation']) ?></p>

                    <div class="tag-list">
                        <?php foreach (($match['matched_skills'] ?? []) as $skill): ?>
                            <span class="tag tag-exact">✓ <?= e((string) $skill) ?></span>
                        <?php endforeach; ?>
                        <?php foreach (($match['related_skills'] ?? []) as $rel): ?>
                            <span class="tag tag-related">≈ <?= e((string) $rel) ?></span>
                        <?php endforeach; ?>
                        <?php foreach (($match['missing_skills'] ?? []) as $miss): ?>
                            <span class="tag tag-missing">Eksik: <?= e((string) $miss) ?></span>
                        <?php endforeach; ?>
                        <?php foreach (($match['matched_interests'] ?? []) as $interest): ?>
                            <span class="tag tag-interest">#<?= e((string) $interest) ?></span>
                        <?php endforeach; ?>
                        <?php foreach (($match['related_interests'] ?? []) as $relInt): ?>
                            <span class="tag tag-interest">#<?= e((string) $relInt) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <div class="explain-breakdown">
                        <div class="breakdown-item">
                            <div class="breakdown-label">
                                <span>Beceri (3x)</span>
                                <span>%<?= (int) $breakdown['skills']['percent'] ?></span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= (int) $breakdown['skills']['percent'] ?>%;"></div>
                            </div>
                        </div>
                        <div class="breakdown-item">
                            <div class="breakdown-label">
                                <span>İlgi / Etiket (2x)</span>
                                <span>%<?= (int) $breakdown['interests']['percent'] ?></span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill purple" style="width: <?= (int) $breakdown['interests']['percent'] ?>%;"></div>
                            </div>
                        </div>
                        <div class="breakdown-item">
                            <div class="breakdown-label">
                                <span>Bölüm Uyumu (2x)</span>
                                <span><?= !empty($match['department_match']) ? 'Uyumlu' : 'Farklı' ?></span>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill navy" style="width: <?= (int) $breakdown['department']['percent'] ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="job-card-footer">
                    <div class="job-target-dept">
                        <strong>Öğrenci Profili:</strong>
                        Beceriler: <?= e((string) ($student['skills'] ?: 'Belirtilmedi')) ?> ·
                        İlgi: <?= e((string) ($student['interests'] ?: 'Belirtilmedi')) ?>
                    </div>
                    <a href="mailto:<?= e((string) $student['email']) ?>?subject=<?= rawurlencode((string) $job['title'] . ' — Önerilen İlan') ?>" class="btn btn-outline btn-sm">
                        Öğrenciye Bilgilendirme Gönder
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
