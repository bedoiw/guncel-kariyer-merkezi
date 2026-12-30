<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Matcher.php';

$currentUser = require_role('student');
$pdo = get_db();

$editOpen = false;
$profileError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input_str($_POST, 'action') === 'update_profile') {
    verify_csrf();

    $department = input_str($_POST, 'department');
    $skills = input_str($_POST, 'skills');
    $interests = input_str($_POST, 'interests');

    if ($department === '') {
        $profileError = 'Bölüm alanı boş bırakılamaz.';
        $editOpen = true;
    } elseif (mb_strlen($department, 'UTF-8') > 120) {
        $profileError = 'Bölüm alanı en fazla 120 karakter olabilir.';
        $editOpen = true;
    } elseif (mb_strlen($skills, 'UTF-8') > 1000) {
        $profileError = 'Beceriler alanı en fazla 1000 karakter olabilir.';
        $editOpen = true;
    } elseif (mb_strlen($interests, 'UTF-8') > 1000) {
        $profileError = 'İlgi alanları alanı en fazla 1000 karakter olabilir.';
        $editOpen = true;
    } else {
        $stmt = $pdo->prepare(
            'UPDATE users
             SET department = ?, skills = ?, interests = ?
             WHERE id = ? AND role = \'student\''
        );
        $stmt->execute([$department, $skills, $interests, (int) $currentUser['id']]);

        set_flash('success', 'Profiliniz güncellendi! Sana en uygun 5 ilan yeni bilgilerine göre yeniden sıralandı.');
        redirect('student_dashboard.php');
    }
}

$jobsStmt = $pdo->query(
    'SELECT id, title, company, location, job_type, target_departments, required_skills, tags, description, is_active, created_by, created_at
     FROM jobs
     WHERE is_active = 1
     ORDER BY id ASC'
);
$activeJobs = $jobsStmt->fetchAll();

$matcher = new Matcher();
$topMatches = $matcher->rankJobsForStudent($currentUser, $activeJobs, 5);

$appsStmt = $pdo->prepare(
    'SELECT job_id, status, match_score, created_at
     FROM applications
     WHERE student_id = ?'
);
$appsStmt->execute([(int) $currentUser['id']]);
$applicationsByJob = [];
foreach ($appsStmt->fetchAll() as $appRow) {
    $applicationsByJob[(int) $appRow['job_id']] = $appRow;
}

$skillTags = parse_csv_tags((string) ($currentUser['skills'] ?? ''));
$interestTags = parse_csv_tags((string) ($currentUser['interests'] ?? ''));

$pageTitle = 'Öğrenci Paneli';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Merhaba, <?= e((string) $currentUser['full_name']) ?></h1>
        <p class="page-subtitle">Bölümün, becerilerin ve ilgi alanların analiz edilerek sana en uygun 5 aktif ilan gerekçesiyle sıralandı.</p>
    </div>
    <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
        <a href="jobs.php" class="btn btn-outline">Tüm İlanları Gör (<?= count($activeJobs) ?>)</a>
        <a href="my_applications.php" class="btn btn-primary">Başvurularım (<?= count($applicationsByJob) ?>)</a>
    </div>
</div>

<!-- Profil Özeti ve Hızlı Profil Düzenle -->
<section class="card profile-card" aria-label="Profil özeti">
    <div class="profile-top">
        <div class="profile-heading">
            <h2>Mevcut Kariyer Profilin</h2>
            <p>Becerilerini veya ilgi alanlarını değiştirdiğinde eşleşme puanları ve sıralama anında yeniden hesaplanır.</p>
        </div>
        <button
            type="button"
            class="btn btn-outline btn-sm"
            data-toggle-target="quick-profile-edit"
            aria-expanded="<?= $editOpen ? 'true' : 'false' ?>"
            aria-controls="quick-profile-edit"
        >
            Hızlı Profil Düzenle
        </button>
    </div>

    <div class="profile-grid">
        <div>
            <div class="profile-field-label">Bölüm</div>
            <div class="profile-dept"><?= e((string) $currentUser['department']) ?></div>
        </div>

        <div>
            <div class="profile-field-label">Beceriler</div>
            <div class="tag-list">
                <?php if ($skillTags === []): ?>
                    <span class="tag tag-missing">Henüz beceri eklenmedi</span>
                <?php else: ?>
                    <?php foreach ($skillTags as $skill): ?>
                        <span class="tag tag-neutral"><?= e($skill) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="profile-field-label">İlgi Alanları</div>
            <div class="tag-list">
                <?php if ($interestTags === []): ?>
                    <span class="tag tag-missing">Henüz ilgi alanı eklenmedi</span>
                <?php else: ?>
                    <?php foreach ($interestTags as $interest): ?>
                        <span class="tag tag-interest">#<?= e($interest) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="quick-profile-edit" class="profile-edit-panel" <?= $editOpen ? '' : 'hidden' ?>>
        <?php if ($profileError !== ''): ?>
            <div class="alert alert-error" style="margin-bottom:0.85rem;"><?= e($profileError) ?></div>
        <?php endif; ?>

        <form method="post" action="student_dashboard.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label" for="department">Bölüm</label>
                    <input class="form-control" type="text" id="department" name="department" value="<?= e((string) $currentUser['department']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="skills">Beceriler (virgülle ayırın)</label>
                    <input class="form-control" type="text" id="skills" name="skills" value="<?= e((string) ($currentUser['skills'] ?? '')) ?>" placeholder="Örn: PHP, SQL, JavaScript">
                </div>

                <div class="form-group">
                    <label class="form-label" for="interests">İlgi Alanları (virgülle ayırın)</label>
                    <input class="form-control" type="text" id="interests" name="interests" value="<?= e((string) ($currentUser['interests'] ?? '')) ?>" placeholder="Örn: web, backend">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-teal btn-sm">Profili Kaydet ve Yeniden Eşleştir</button>
                <button type="button" class="btn btn-outline btn-sm" data-toggle-target="quick-profile-edit">İptal</button>
            </div>
        </form>
    </div>
</section>

<!-- Sana En Uygun 5 İlan -->
<div class="section-header">
    <h2>
        Sana En Uygun 5 İlan
        <span class="section-pill">Kosinüs Benzerliği ile Sıralandı</span>
    </h2>
    <a href="jobs.php" style="font-size:0.9rem; font-weight:600; color:var(--teal-dark);">Tüm ilanları filtrele →</a>
</div>

<div class="legend-bar" aria-label="Etiket açıklamaları">
    <span><strong>Etiket Rehberi:</strong></span>
    <span class="tag tag-exact">✓ Birebir Eşleşen</span>
    <span class="tag tag-related">≈ İlişkili (SQL → MySQL)</span>
    <span class="tag tag-missing">Eksik / Geliştirilebilir</span>
    <span class="tag tag-interest">#Eşleşen İlgi</span>
    <span class="tag tag-dept-ok">Bölüm Uyumlu</span>
</div>

<?php if ($topMatches === []): ?>
    <div class="empty-state">
        <h3>Şu anda aktif ilan bulunmuyor</h3>
        <p>Kariyer Merkezi yeni staj ve iş ilanları eklediğinde burada sana özel olarak sıralanacaktır.</p>
    </div>
<?php else: ?>
    <div class="job-list">
        <?php foreach ($topMatches as $idx => $entry): ?>
            <?php
            $job = $entry['job'];
            $match = $entry['match'];
            $application = $applicationsByJob[(int) $job['id']] ?? null;
            $rankIndex = $idx + 1;
            $returnTo = 'student_dashboard.php';
            require __DIR__ . '/includes/job_card.php';
            ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
