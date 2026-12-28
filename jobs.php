<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Matcher.php';

$currentUser = require_role('student');
$pdo = get_db();

$q = input_str($_GET, 'q');
$location = input_str($_GET, 'location');
$jobType = input_str($_GET, 'job_type');
$sort = input_str($_GET, 'sort', 'score');
if (!in_array($sort, ['score', 'newest'], true)) {
    $sort = 'score';
}

// Konum filtresi için mevcut tüm aktif konumları getir
$locStmt = $pdo->query('SELECT DISTINCT location FROM jobs WHERE is_active = 1 ORDER BY location ASC');
$locations = array_column($locStmt->fetchAll(), 'location');

$where = ['is_active = 1'];
$params = [];

if ($location !== '') {
    $where[] = 'location = ?';
    $params[] = $location;
}

if ($jobType !== '' && in_array($jobType, allowed_job_types(), true)) {
    $where[] = 'job_type = ?';
    $params[] = $jobType;
}

if ($q !== '') {
    $where[] = '(title LIKE ? OR company LIKE ? OR required_skills LIKE ? OR tags LIKE ? OR description LIKE ? OR target_departments LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

$sql = 'SELECT id, title, company, location, job_type, target_departments, required_skills, tags, description, is_active, created_by, created_at
        FROM jobs
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY created_at DESC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$matcher = new Matcher();
$rankedJobs = [];

if ($sort === 'score') {
    $rankedJobs = $matcher->rankJobsForStudent($currentUser, $jobs);
} else {
    foreach ($jobs as $job) {
        $rankedJobs[] = [
            'job' => $job,
            'match' => $matcher->match($currentUser, $job, 'student'),
        ];
    }
}

$appsStmt = $pdo->prepare('SELECT job_id, status, match_score, created_at FROM applications WHERE student_id = ?');
$appsStmt->execute([(int) $currentUser['id']]);
$applicationsByJob = [];
foreach ($appsStmt->fetchAll() as $appRow) {
    $applicationsByJob[(int) $appRow['job_id']] = $appRow;
}

$pageTitle = 'Tüm İlanlar';
$activePage = 'jobs';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Tüm Aktif İlanlar</h1>
        <p class="page-subtitle">Arama, konum ve çalışma türüne göre filtrele; her ilanın profilinle eşleşme nedenini incele.</p>
    </div>
    <span class="section-pill"><?= count($rankedJobs) ?> ilan listeleniyor</span>
</div>

<section class="card" style="margin-bottom:1.25rem; padding:1.1rem 1.25rem;">
    <form method="get" action="jobs.php" class="filter-bar" style="margin-bottom:0;">
        <div class="form-group">
            <label class="form-label" for="search-q">Arama</label>
            <div class="search-input-box">
                <svg class="search-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="text" id="search-q" name="q" value="<?= e($q) ?>" placeholder="İlan başlığı, şirket, beceri (PHP, Excel)...">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="filter-location">Konum</label>
            <select class="form-control" id="filter-location" name="location">
                <option value="">Tüm Konumlar</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= e((string) $loc) ?>" <?= $location === (string) $loc ? 'selected' : '' ?>><?= e((string) $loc) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="filter-type">Çalışma Türü</label>
            <select class="form-control" id="filter-type" name="job_type">
                <option value="">Tüm Türler</option>
                <?php foreach (allowed_job_types() as $typeOption): ?>
                    <option value="<?= e($typeOption) ?>" <?= $jobType === $typeOption ? 'selected' : '' ?>><?= e($typeOption) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="filter-sort">Sıralama</label>
            <select class="form-control" id="filter-sort" name="sort">
                <option value="score" <?= $sort === 'score' ? 'selected' : '' ?>>En Yüksek Uyum</option>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>En Yeni İlanlar</option>
            </select>
        </div>

        <div style="display:flex; gap:0.45rem;">
            <button type="submit" class="btn btn-primary">Filtrele</button>
            <?php if ($q !== '' || $location !== '' || $jobType !== '' || $sort !== 'score'): ?>
                <a href="jobs.php" class="btn btn-outline">Temizle</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<div class="legend-bar">
    <span><strong>Etiket Rehberi:</strong></span>
    <span class="tag tag-exact">✓ Birebir Eşleşen</span>
    <span class="tag tag-related">≈ İlişkili Beceri</span>
    <span class="tag tag-missing">Eksik / Geliştirilebilir</span>
    <span class="tag tag-interest">#Eşleşen İlgi</span>
    <span class="tag tag-dept-ok">Bölüm Uyumlu</span>
</div>

<?php if ($rankedJobs === []): ?>
    <div class="empty-state">
        <h3>Arama kriterlerinize uygun ilan bulunamadı</h3>
        <p>Farklı bir anahtar kelime deneyebilir veya filtreleri temizleyebilirsiniz.</p>
        <div style="margin-top:1rem;">
            <a href="jobs.php" class="btn btn-outline btn-sm">Filtreleri Temizle</a>
        </div>
    </div>
<?php else: ?>
    <div class="job-list">
        <?php foreach ($rankedJobs as $idx => $entry): ?>
            <?php
            $job = $entry['job'];
            $match = $entry['match'];
            $application = $applicationsByJob[(int) $job['id']] ?? null;
            $rankIndex = $sort === 'score' ? $idx + 1 : null;
            $returnTo = 'jobs.php';
            require __DIR__ . '/includes/job_card.php';
            ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
