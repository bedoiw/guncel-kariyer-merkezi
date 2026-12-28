<?php

declare(strict_types=1);

/**
 * Tekrar kullanılabilir açıklanabilir ilan kartı bileşeni.
 *
 * Beklenen değişkenler:
 * @var array<string, mixed> $job
 * @var array<string, mixed> $match
 * @var array<string, mixed>|null $application
 * @var string $returnTo
 * @var int|null $rankIndex
 */
$score = (int) ($match['score'] ?? 0);
$cosine = number_format((float) ($match['cosine_similarity'] ?? 0), 2, '.', '');
$matchedCount = (int) ($match['skill_match_count'] ?? 0);
$totalSkills = (int) ($match['total_required_skills'] ?? 0);
$scoreClass = score_level_class($score);
$breakdown = $match['breakdown'] ?? [];
$skillPct = (int) ($breakdown['skills']['percent'] ?? 0);
$interestPct = (int) ($breakdown['interests']['percent'] ?? 0);
$deptPct = (int) ($breakdown['department']['percent'] ?? 0);
$isTopRank = isset($rankIndex) && $rankIndex <= 2;
$safeReturn = $returnTo ?? 'student_dashboard.php';
?>
<article class="job-card <?= $isTopRank ? 'is-top-rank' : '' ?>">
    <div class="job-card-head">
        <div class="job-head-left">
            <div class="job-rank-row">
                <?php if (isset($rankIndex)): ?>
                    <span class="rank-badge">#<?= (int) $rankIndex ?></span>
                <?php endif; ?>
                <span class="type-badge"><?= e((string) $job['job_type']) ?></span>
                <?php if (!empty($match['department_match'])): ?>
                    <span class="tag tag-dept-ok">Bölüm Uyumlu</span>
                <?php else: ?>
                    <span class="tag tag-dept-no">Farklı Bölüm Hedefi</span>
                <?php endif; ?>
            </div>
            <h3 class="job-title"><?= e((string) $job['title']) ?></h3>
            <div class="job-meta">
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                    <?= e((string) $job['company']) ?>
                </span>
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <?= e((string) $job['location']) ?>
                </span>
                <span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <?= e(format_date_tr((string) $job['created_at'])) ?>
                </span>
            </div>
        </div>

        <div class="score-box">
            <span class="score-pill <?= e($scoreClass) ?>">%<?= $score ?> Uyumlu</span>
            <span class="score-metrics">Kosinüs: <?= e($cosine) ?> · <?= $matchedCount ?>/<?= $totalSkills ?> beceri</span>
        </div>
    </div>

    <p class="job-description"><?= e((string) $job['description']) ?></p>

    <div class="explain-box">
        <div class="explain-title">Neden Eşleşti?</div>
        <p class="explain-text"><?= e((string) $match['explanation']) ?></p>

        <div class="tag-list">
            <?php foreach (($match['matched_skills'] ?? []) as $skill): ?>
                <span class="tag tag-exact" title="Birebir eşleşen beceri">✓ <?= e((string) $skill) ?></span>
            <?php endforeach; ?>

            <?php foreach (($match['related_skills'] ?? []) as $rel): ?>
                <span class="tag tag-related" title="İlişkili beceri eşleşmesi">≈ <?= e((string) $rel) ?></span>
            <?php endforeach; ?>

            <?php foreach (($match['missing_skills'] ?? []) as $miss): ?>
                <span class="tag tag-missing" title="Profilde eksik / geliştirilebilir beceri">Eksik: <?= e((string) $miss) ?></span>
            <?php endforeach; ?>

            <?php foreach (($match['matched_interests'] ?? []) as $interest): ?>
                <span class="tag tag-interest" title="Eşleşen ilgi alanı / etiket">#<?= e((string) $interest) ?></span>
            <?php endforeach; ?>

            <?php foreach (($match['related_interests'] ?? []) as $relInt): ?>
                <span class="tag tag-interest" title="İlişkili ilgi alanı">#<?= e((string) $relInt) ?></span>
            <?php endforeach; ?>
        </div>

        <div class="explain-breakdown">
            <div class="breakdown-item">
                <div class="breakdown-label">
                    <span>Beceri (Ağırlık 3x)</span>
                    <span>%<?= $skillPct ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= $skillPct ?>%;"></div>
                </div>
            </div>
            <div class="breakdown-item">
                <div class="breakdown-label">
                    <span>İlgi / Etiket (2x)</span>
                    <span>%<?= $interestPct ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill purple" style="width: <?= $interestPct ?>%;"></div>
                </div>
            </div>
            <div class="breakdown-item">
                <div class="breakdown-label">
                    <span>Bölüm Uyumu (2x)</span>
                    <span><?= !empty($match['department_match']) ? 'Uyumlu' : 'Farklı' ?></span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill navy" style="width: <?= $deptPct ?>%;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="job-card-footer">
        <div class="job-target-dept">
            <strong>Hedef Bölümler:</strong> <?= e((string) $job['target_departments']) ?>
        </div>

        <div>
            <?php if (!empty($application)): ?>
                <div class="applied-state">
                    <span class="status-badge <?= e(status_badge_class((string) $application['status'])) ?>">
                        Başvuruldu · <?= e((string) $application['status']) ?>
                    </span>
                </div>
            <?php else: ?>
                <form method="post" action="apply.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= e($safeReturn) ?>">
                    <button type="submit" class="btn btn-teal btn-sm">Başvur</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
