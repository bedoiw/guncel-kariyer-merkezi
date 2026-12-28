<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';

$currentUser = require_role('specialist');
$pdo = get_db();

$specialistId = (int) $currentUser['id'];
$formErrors = [];
$editingJob = null;
$showForm = false;

$jobForm = [
    'title' => '',
    'company' => '',
    'location' => 'Bursa',
    'job_type' => 'Staj',
    'target_departments' => '',
    'required_skills' => '',
    'tags' => '',
    'description' => '',
    'is_active' => 1,
];

/**
 * İlanın bu kariyer uzmanına ait olduğunu doğrular (IDOR koruması).
 *
 * @return array<string, mixed>
 */
function require_owned_job(PDO $pdo, int $jobId, int $specialistId): array
{
    $stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? LIMIT 1');
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();

    if (!$job) {
        set_flash('warning', 'İlgili ilan bulunamadı.');
        redirect('specialist_dashboard.php');
    }

    if ((int) $job['created_by'] !== $specialistId) {
        render_403('Bu ilanı düzenleme, silme veya yönetme yetkiniz bulunmamaktadır.');
    }

    return $job;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = input_str($_POST, 'action');

    if ($action === 'create_job' || $action === 'update_job') {
        $jobForm = [
            'title' => input_str($_POST, 'title'),
            'company' => input_str($_POST, 'company'),
            'location' => input_str($_POST, 'location'),
            'job_type' => input_str($_POST, 'job_type', 'Staj'),
            'target_departments' => input_str($_POST, 'target_departments'),
            'required_skills' => input_str($_POST, 'required_skills'),
            'tags' => input_str($_POST, 'tags'),
            'description' => input_str($_POST, 'description'),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($jobForm['title'] === '') {
            $formErrors[] = 'İlan başlığı zorunludur.';
        } elseif (mb_strlen($jobForm['title'], 'UTF-8') > 160) {
            $formErrors[] = 'İlan başlığı en fazla 160 karakter olabilir.';
        }
        if ($jobForm['company'] === '') {
            $formErrors[] = 'Şirket adı zorunludur.';
        } elseif (mb_strlen($jobForm['company'], 'UTF-8') > 160) {
            $formErrors[] = 'Şirket adı en fazla 160 karakter olabilir.';
        }
        if ($jobForm['location'] === '') {
            $formErrors[] = 'Konum bilgisi zorunludur.';
        } elseif (mb_strlen($jobForm['location'], 'UTF-8') > 100) {
            $formErrors[] = 'Konum bilgisi en fazla 100 karakter olabilir.';
        }
        if (!in_array($jobForm['job_type'], allowed_job_types(), true)) {
            $formErrors[] = 'Geçerli bir çalışma türü seçin.';
        }
        if ($jobForm['target_departments'] === '') {
            $formErrors[] = 'En az bir hedef bölüm belirtin.';
        } elseif (mb_strlen($jobForm['target_departments'], 'UTF-8') > 1000) {
            $formErrors[] = 'Hedef bölümler alanı en fazla 1000 karakter olabilir.';
        }
        if ($jobForm['required_skills'] === '') {
            $formErrors[] = 'En az bir aranan beceri belirtin.';
        } elseif (mb_strlen($jobForm['required_skills'], 'UTF-8') > 1000) {
            $formErrors[] = 'Aranan beceriler alanı en fazla 1000 karakter olabilir.';
        }
        if (mb_strlen($jobForm['tags'], 'UTF-8') > 1000) {
            $formErrors[] = 'Etiketler alanı en fazla 1000 karakter olabilir.';
        }
        if ($jobForm['description'] === '') {
            $formErrors[] = 'İlan açıklaması zorunludur.';
        } elseif (mb_strlen($jobForm['description'], 'UTF-8') > 5000) {
            $formErrors[] = 'İlan açıklaması en fazla 5000 karakter olabilir.';
        }

        if ($action === 'create_job') {
            if ($formErrors === []) {
                $stmt = $pdo->prepare(
                    'INSERT INTO jobs (title, company, location, job_type, target_departments, required_skills, tags, description, is_active, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $jobForm['title'],
                    $jobForm['company'],
                    $jobForm['location'],
                    $jobForm['job_type'],
                    $jobForm['target_departments'],
                    $jobForm['required_skills'],
                    $jobForm['tags'],
                    $jobForm['description'],
                    $jobForm['is_active'],
                    $specialistId,
                ]);

                set_flash('success', "\"{$jobForm['title']}\" ilanı başarıyla eklendi.");
                redirect('specialist_dashboard.php');
            }
            $showForm = true;
        } else {
            $jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
            if (!$jobId || $jobId <= 0) {
                set_flash('error', 'Geçersiz ilan kimliği.');
                redirect('specialist_dashboard.php');
            }
            $owned = require_owned_job($pdo, $jobId, $specialistId);

            if ($formErrors === []) {
                $stmt = $pdo->prepare(
                    'UPDATE jobs
                     SET title = ?, company = ?, location = ?, job_type = ?, target_departments = ?, required_skills = ?, tags = ?, description = ?, is_active = ?
                     WHERE id = ? AND created_by = ?'
                );
                $stmt->execute([
                    $jobForm['title'],
                    $jobForm['company'],
                    $jobForm['location'],
                    $jobForm['job_type'],
                    $jobForm['target_departments'],
                    $jobForm['required_skills'],
                    $jobForm['tags'],
                    $jobForm['description'],
                    $jobForm['is_active'],
                    $jobId,
                    $specialistId,
                ]);

                set_flash('success', "\"{$jobForm['title']}\" ilanı güncellendi.");
                redirect('specialist_dashboard.php');
            }
            $editingJob = $owned;
            $showForm = true;
        }
    } elseif ($action === 'toggle_job') {
        $jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
        if (!$jobId || $jobId <= 0) {
            set_flash('error', 'Geçersiz ilan kimliği.');
            redirect('specialist_dashboard.php');
        }
        $owned = require_owned_job($pdo, $jobId, $specialistId);
        $newStatus = (int) $owned['is_active'] === 1 ? 0 : 1;

        $stmt = $pdo->prepare('UPDATE jobs SET is_active = ? WHERE id = ? AND created_by = ?');
        $stmt->execute([$newStatus, $jobId, $specialistId]);

        $label = $newStatus === 1 ? 'aktif hale getirildi' : 'pasife alındı';
        set_flash('info', "\"{$owned['title']}\" ilanı {$label}.");
        redirect('specialist_dashboard.php');
    } elseif ($action === 'delete_job') {
        $jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
        if (!$jobId || $jobId <= 0) {
            set_flash('error', 'Geçersiz ilan kimliği.');
            redirect('specialist_dashboard.php');
        }
        $owned = require_owned_job($pdo, $jobId, $specialistId);

        $stmt = $pdo->prepare('DELETE FROM jobs WHERE id = ? AND created_by = ?');
        $stmt->execute([$jobId, $specialistId]);

        set_flash('success', "\"{$owned['title']}\" ilanı ve ilişkili başvuruları silindi.");
        redirect('specialist_dashboard.php');
    } elseif ($action === 'update_application_status') {
        $appId = filter_input(INPUT_POST, 'application_id', FILTER_VALIDATE_INT);
        $status = input_str($_POST, 'status');

        if (!$appId || $appId <= 0 || !in_array($status, allowed_application_statuses(), true)) {
            set_flash('error', 'Geçersiz başvuru durumu veya kimliği.');
            redirect('specialist_dashboard.php');
        }

        $checkStmt = $pdo->prepare(
            'SELECT a.id, j.created_by, j.title, u.full_name
             FROM applications a
             INNER JOIN jobs j ON j.id = a.job_id
             INNER JOIN users u ON u.id = a.student_id
             WHERE a.id = ?
             LIMIT 1'
        );
        $checkStmt->execute([$appId]);
        $appRow = $checkStmt->fetch();

        if (!$appRow) {
            set_flash('warning', 'İlgili başvuru bulunamadı.');
            redirect('specialist_dashboard.php');
        }

        if ((int) $appRow['created_by'] !== $specialistId) {
            render_403('Bu başvurunun durumunu güncelleme yetkiniz bulunmamaktadır.');
        }

        $updStmt = $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?');
        $updStmt->execute([$status, $appId]);

        set_flash('success', "{$appRow['full_name']} — \"{$appRow['title']}\" başvuru durumu \"{$status}\" olarak güncellendi.");
        redirect('specialist_dashboard.php');
    }
}

// Düzenleme modu (GET ?edit=ID) — IDOR korumalı
if ($editingJob === null && isset($_GET['edit']) && input_str($_GET, 'edit') !== '') {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId && $editId > 0) {
        $editingJob = require_owned_job($pdo, $editId, $specialistId);
        $jobForm = [
            'title' => (string) $editingJob['title'],
            'company' => (string) $editingJob['company'],
            'location' => (string) $editingJob['location'],
            'job_type' => (string) $editingJob['job_type'],
            'target_departments' => (string) $editingJob['target_departments'],
            'required_skills' => (string) $editingJob['required_skills'],
            'tags' => (string) ($editingJob['tags'] ?? ''),
            'description' => (string) $editingJob['description'],
            'is_active' => (int) $editingJob['is_active'],
        ];
        $showForm = true;
    }
}

// KPI İstatistikleri (uzmanın ilanlarına göre kapsamlı — prepared statements)
$activeJobsStmt = $pdo->prepare('SELECT COUNT(*) FROM jobs WHERE is_active = 1 AND created_by = ?');
$activeJobsStmt->execute([$specialistId]);
$activeJobsCount = (int) $activeJobsStmt->fetchColumn();

$studentsStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'student'");
$studentsStmt->execute();
$studentsCount = (int) $studentsStmt->fetchColumn();

$totalAppsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM applications a INNER JOIN jobs j ON j.id = a.job_id WHERE j.created_by = ?'
);
$totalAppsStmt->execute([$specialistId]);
$totalAppsCount = (int) $totalAppsStmt->fetchColumn();

$interviewStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM applications a INNER JOIN jobs j ON j.id = a.job_id WHERE j.created_by = ? AND a.status = 'Mülakata Çağrıldı'"
);
$interviewStmt->execute([$specialistId]);
$interviewCount = (int) $interviewStmt->fetchColumn();

// Uzmanın ilanları ve başvuru sayıları
$jobsStmt = $pdo->prepare(
    'SELECT j.*, COUNT(a.id) AS app_count
     FROM jobs j
     LEFT JOIN applications a ON a.job_id = j.id
     WHERE j.created_by = ?
     GROUP BY j.id
     ORDER BY j.is_active DESC, j.id DESC'
);
$jobsStmt->execute([$specialistId]);
$jobs = $jobsStmt->fetchAll();

// Gelen başvurular
$appsStmt = $pdo->prepare(
    'SELECT a.id, a.student_id, a.job_id, a.match_score, a.status, a.created_at,
            u.full_name, u.email, u.department,
            j.title AS job_title, j.company
     FROM applications a
     INNER JOIN users u ON u.id = a.student_id
     INNER JOIN jobs j ON j.id = a.job_id
     WHERE j.created_by = ?
     ORDER BY a.created_at DESC, a.id DESC'
);
$appsStmt->execute([$specialistId]);
$applications = $appsStmt->fetchAll();

$pageTitle = 'Kariyer Uzmanı Paneli';
$activePage = 'specialist';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Kariyer Uzmanı Paneli</h1>
        <p class="page-subtitle">Toplu e-posta yerine ilanları yönetin, her ilana en uygun öğrencileri tersine eşleştirme ile görün ve başvuruları değerlendirin.</p>
    </div>
    <button
        type="button"
        class="btn btn-teal"
        data-toggle-target="job-form-panel"
        aria-expanded="<?= $showForm ? 'true' : 'false' ?>"
        aria-controls="job-form-panel"
    >
        <?= $editingJob ? 'Düzenleme Formunu Gizle / Göster' : '+ Yeni İlan Ekle' ?>
    </button>
</div>

<!-- KPI Kartları -->
<section class="kpi-grid" aria-label="Özet istatistikler">
    <div class="kpi-card teal">
        <div class="kpi-label">Aktif İlanlar</div>
        <div class="kpi-value"><?= $activeJobsCount ?></div>
        <div class="kpi-sub">Öğrencilere önerilen ilan</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Kayıtlı Öğrenciler</div>
        <div class="kpi-value"><?= $studentsCount ?></div>
        <div class="kpi-sub">Eşleştirme havuzundaki profil</div>
    </div>
    <div class="kpi-card purple">
        <div class="kpi-label">Toplam Başvuru</div>
        <div class="kpi-value"><?= $totalAppsCount ?></div>
        <div class="kpi-sub">Platform genelindeki başvuru</div>
    </div>
    <div class="kpi-card green">
        <div class="kpi-label">Mülakata Çağrılan</div>
        <div class="kpi-value"><?= $interviewCount ?></div>
        <div class="kpi-sub">Olumlu ilerleyen aday</div>
    </div>
</section>

<!-- İlan Ekleme / Düzenleme Formu -->
<section id="job-form-panel" class="card collapsible-panel" style="margin-bottom:1.5rem;" <?= $showForm ? '' : 'hidden' ?>>
    <h2 style="font-size:1.2rem; margin-bottom:0.3rem;">
        <?= $editingJob ? 'İlanı Düzenle: ' . e((string) $editingJob['title']) : 'Yeni Staj / İş İlanı Ekle' ?>
    </h2>
    <p style="font-size:0.88rem; color:var(--text-muted); margin-bottom:1rem;">
        Beceri ve etiketleri virgülle ayırarak girin; öğrencilerle eşleştirme otomatik olarak yapılır.
    </p>

    <?php if ($formErrors !== []): ?>
        <div class="alert alert-error" style="margin-bottom:1rem;">
            <ul style="margin:0; padding-left:1.2rem;">
                <?php foreach ($formErrors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="specialist_dashboard.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editingJob ? 'update_job' : 'create_job' ?>">
        <?php if ($editingJob): ?>
            <input type="hidden" name="job_id" value="<?= (int) $editingJob['id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label" for="job-title">İlan Başlığı</label>
                <input class="form-control" type="text" id="job-title" name="title" value="<?= e($jobForm['title']) ?>" placeholder="Örn: Junior PHP Geliştirici" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="job-company">Şirket Adı</label>
                <input class="form-control" type="text" id="job-company" name="company" value="<?= e($jobForm['company']) ?>" placeholder="Örn: Nilüfer Yazılım A.Ş." required>
            </div>

            <div class="form-group">
                <label class="form-label" for="job-location">Konum</label>
                <input class="form-control" type="text" id="job-location" name="location" value="<?= e($jobForm['location']) ?>" placeholder="Örn: Bursa, Nilüfer" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="job-type">Çalışma Türü</label>
                <select class="form-control" id="job-type" name="job_type" required>
                    <?php foreach (allowed_job_types() as $typeOption): ?>
                        <option value="<?= e($typeOption) ?>" <?= $jobForm['job_type'] === $typeOption ? 'selected' : '' ?>><?= e($typeOption) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full-width">
                <label class="form-label" for="job-departments">Hedef Bölümler (virgülle ayırın)</label>
                <input class="form-control" type="text" id="job-departments" name="target_departments" value="<?= e($jobForm['target_departments']) ?>" placeholder="Örn: Bilgisayar Programcılığı, Bilgisayar Mühendisliği" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="job-skills">Aranan Beceriler (virgülle ayırın)</label>
                <input class="form-control" type="text" id="job-skills" name="required_skills" value="<?= e($jobForm['required_skills']) ?>" placeholder="Örn: PHP, MySQL" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="job-tags">İlgi / Alan Etiketleri (virgülle ayırın)</label>
                <input class="form-control" type="text" id="job-tags" name="tags" value="<?= e($jobForm['tags']) ?>" placeholder="Örn: web, backend">
            </div>

            <div class="form-group full-width">
                <label class="form-label" for="job-description">İlan Açıklaması</label>
                <textarea class="form-control" id="job-description" name="description" placeholder="Pozisyon sorumlulukları ve aranan nitelikler..." required><?= e($jobForm['description']) ?></textarea>
            </div>

            <div class="form-group full-width">
                <label style="display:inline-flex; align-items:center; gap:0.5rem; font-size:0.9rem; font-weight:600; cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= (int) $jobForm['is_active'] === 1 ? 'checked' : '' ?>>
                    İlan aktif olsun (öğrenci eşleştirmelerinde görünsün)
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-teal"><?= $editingJob ? 'Değişiklikleri Kaydet' : 'İlanı Yayınla' ?></button>
            <a href="specialist_dashboard.php" class="btn btn-outline">İptal</a>
        </div>
    </form>
</section>

<!-- İlan Yönetimi Tablosu -->
<div class="section-header" style="margin-top:0.5rem;">
    <h2>İlan Yönetimi <span class="section-pill"><?= count($jobs) ?> ilan</span></h2>
</div>

<?php if ($jobs === []): ?>
    <div class="empty-state">
        <h3>Henüz eklenmiş bir ilan bulunmuyor</h3>
        <p>Yukarıdaki "Yeni İlan Ekle" butonunu kullanarak ilk ilanı oluşturabilirsiniz.</p>
    </div>
<?php else: ?>
    <div class="table-wrap" style="margin-bottom:2rem;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>İlan &amp; Şirket</th>
                    <th>Tür / Konum</th>
                    <th>Aranan Beceriler</th>
                    <th>Durum</th>
                    <th>Başvuru</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td>
                            <div style="font-weight:700; color:var(--navy);"><?= e((string) $job['title']) ?></div>
                            <div style="font-size:0.82rem; color:var(--text-muted);"><?= e((string) $job['company']) ?></div>
                        </td>
                        <td>
                            <span class="type-badge"><?= e((string) $job['job_type']) ?></span>
                            <div style="font-size:0.82rem; color:var(--text-muted); margin-top:0.2rem;"><?= e((string) $job['location']) ?></div>
                        </td>
                        <td>
                            <div class="tag-list">
                                <?php foreach (parse_csv_tags((string) $job['required_skills']) as $skill): ?>
                                    <span class="tag tag-neutral"><?= e($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td>
                            <?php if ((int) $job['is_active'] === 1): ?>
                                <span class="status-badge badge-active">Aktif</span>
                            <?php else: ?>
                                <span class="status-badge badge-passive">Pasif</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= (int) $job['app_count'] ?></strong></td>
                        <td>
                            <div class="table-actions">
                                <a href="job_matches.php?id=<?= (int) $job['id'] ?>" class="btn btn-teal btn-sm">Uygun Öğrencileri Gör</a>
                                <a href="specialist_dashboard.php?edit=<?= (int) $job['id'] ?>" class="btn btn-outline btn-sm">Düzenle</a>

                                <form method="post" action="specialist_dashboard.php" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_job">
                                    <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        <?= (int) $job['is_active'] === 1 ? 'Pasif Yap' : 'Aktif Yap' ?>
                                    </button>
                                </form>

                                <form method="post" action="specialist_dashboard.php" style="margin:0;" data-confirm="Bu ilanı ve ilana bağlı tüm başvuruları silmek istediğinize emin misiniz?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_job">
                                    <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                    <button type="submit" class="btn btn-danger-outline btn-sm">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Gelen Başvurular -->
<div class="section-header">
    <h2>Gelen Başvurular <span class="section-pill"><?= count($applications) ?> başvuru</span></h2>
</div>

<?php if ($applications === []): ?>
    <div class="empty-state">
        <h3>Henüz başvuru gelmedi</h3>
        <p>Öğrenciler ilanlara başvurduğunda burada eşleşme skorlarıyla birlikte listelenecektir.</p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>İlan</th>
                    <th>Uyum Skoru</th>
                    <th>Tarih</th>
                    <th>Mevcut Durum</th>
                    <th>Durum Güncelle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                    <?php $score = (int) $app['match_score']; ?>
                    <tr>
                        <td>
                            <div style="font-weight:700; color:var(--navy);"><?= e((string) $app['full_name']) ?></div>
                            <div style="font-size:0.8rem; color:var(--text-muted);"><?= e((string) $app['department']) ?> · <?= e((string) $app['email']) ?></div>
                        </td>
                        <td>
                            <div style="font-weight:600;"><?= e((string) $app['job_title']) ?></div>
                            <div style="font-size:0.8rem; color:var(--text-muted);"><?= e((string) $app['company']) ?></div>
                        </td>
                        <td>
                            <span class="score-pill <?= e(score_level_class($score)) ?>" style="font-size:0.84rem; padding:0.25rem 0.62rem;">%<?= $score ?></span>
                        </td>
                        <td><?= e(format_date_tr((string) $app['created_at'])) ?></td>
                        <td>
                            <span class="status-badge <?= e(status_badge_class((string) $app['status'])) ?>">
                                <?= e((string) $app['status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" action="specialist_dashboard.php" class="inline-status-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_application_status">
                                <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                                <select name="status" aria-label="<?= e((string) $app['full_name']) ?> başvuru durumu">
                                    <?php foreach (allowed_application_statuses() as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $app['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm">Güncelle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
