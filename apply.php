<?php

declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/Matcher.php';

$student = require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('student_dashboard.php');
}

verify_csrf();

$allowedReturns = ['student_dashboard.php', 'jobs.php', 'my_applications.php'];
$returnTo = input_str($_POST, 'return_to', 'student_dashboard.php');
if (!in_array($returnTo, $allowedReturns, true)) {
    $returnTo = 'student_dashboard.php';
}

$jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
if (!$jobId || $jobId <= 0) {
    set_flash('error', 'Geçersiz ilan bilgisi gönderildi.');
    redirect($returnTo);
}

$pdo = get_db();
$jobStmt = $pdo->prepare(
    'SELECT id, title, company, location, job_type, target_departments, required_skills, tags, description, is_active
     FROM jobs
     WHERE id = ?
     LIMIT 1'
);
$jobStmt->execute([$jobId]);
$job = $jobStmt->fetch();

if (!$job || (int) $job['is_active'] !== 1) {
    set_flash('warning', 'Bu ilan artık aktif değil veya bulunamadı.');
    redirect($returnTo);
}

$matcher = new Matcher();
$matchResult = $matcher->match($student, $job, 'student');
$matchScore = (int) $matchResult['score'];

try {
    $insertStmt = $pdo->prepare(
        'INSERT INTO applications (student_id, job_id, match_score, status)
         VALUES (?, ?, ?, \'Beklemede\')'
    );
    $insertStmt->execute([(int) $student['id'], $jobId, $matchScore]);

    set_flash(
        'success',
        "\"{$job['title']}\" ({$job['company']}) ilanına başvurunuz alındı! Uyum skorunuz: %{$matchScore}."
    );
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        set_flash('info', "\"{$job['title']}\" ilanına daha önce başvurdunuz.");
    } else {
        error_log('Basvuru kayit hatasi: ' . $e->getMessage());
        set_flash('error', 'Başvurunuz kaydedilirken beklenmeyen bir hata oluştu.');
    }
}

redirect($returnTo);
