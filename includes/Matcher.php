<?php

declare(strict_types=1);

/**
 * Kampüs Kariyer Merkezi — Açıklanabilir Eşleştirme Motoru
 *
 * Öğrenci profili ile ilan gereksinimlerini ağırlıklı özellik vektörlerine
 * dönüştürür, ilişkili beceri sözlüğünü (Semantic/Synonym Map) uygular ve
 * Kosinüs Benzerliği (Cosine Similarity) hesaplar.
 */
final class Matcher
{
    public const WEIGHT_SKILL = 3.0;
    public const WEIGHT_INTEREST = 2.0;
    public const WEIGHT_DEPARTMENT = 2.0;

    public const EXACT_MULTIPLIER = 1.0;
    public const RELATED_MULTIPLIER = 0.7;

    /**
     * İlişkili beceri ve alan kavramları sözlüğü (çift yönlü kontrol edilir).
     *
     * @var array<string, list<string>>
     */
    private const SYNONYM_MAP = [
        'sql' => ['mysql', 'postgresql', 'mssql', 'sqlite', 'veritabanı', 'database'],
        'js' => ['javascript', 'typescript', 'frontend', 'web'],
        'web' => ['php', 'html', 'css', 'javascript', 'js', 'frontend', 'backend', 'laravel', 'e-ticaret'],
        'php' => ['laravel', 'backend', 'web'],
        'excel' => ['raporlama', 'ofis', 'finans', 'finansal analiz', 'veri', 'analiz'],
        'java' => ['kotlin', 'backend', 'rest api', 'yazılım'],
        'python' => ['veri', 'analiz', 'backend', 'siber güvenlik'],
        'photoshop' => ['figma', 'tasarım', 'ui/ux', 'grafik tasarım'],
        'linux' => ['ağ', 'siber güvenlik', 'sistem'],
        'git' => ['yazılım', 'backend', 'frontend', 'rest api'],
        'iletişim' => ['pazarlama', 'ofis', 'e-ticaret'],
    ];

    /**
     * Türkçe karakterlere duyarlı küçük harf ve boşluk normalizasyonu.
     * Karşılaştırma anahtarı için noktasız 'ı' harfi de 'i' ile katlanır
     * (böylece BİLGİSAYAR/bilgisayar ve LINUX/linux aynı anda doğru eşleşir).
     */
    public function normalize(string $text): string
    {
        $text = str_replace(["İ", "I\u{0307}", "i\u{0307}"], 'i', $text);
        $text = str_replace('I', 'i', $text);
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace('ı', 'i', $text);
        $text = trim($text);
        $text = (string) preg_replace('/\s+/u', ' ', $text);

        return $text;
    }

    /**
     * Virgül, noktalı virgül veya satır sonuyla ayrılmış metni
     * [normalized => trimmedOriginalLabel] biçimine dönüştürür.
     *
     * @return array<string, string>
     */
    public function parseList(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [];
        }

        $parts = preg_split('/[,;\r\n]+/u', $csv) ?: [];
        $result = [];

        foreach ($parts as $part) {
            $label = trim($part);
            if ($label === '') {
                continue;
            }
            $norm = $this->normalize($label);
            if ($norm !== '' && !isset($result[$norm])) {
                $result[$norm] = $label;
            }
        }

        return $result;
    }

    /**
     * Sözlük anahtarlarını ve değerlerini normalize edilmiş biçimde önbelleğe alır.
     *
     * @return array<string, list<string>>
     */
    private function getNormalizedSynonymMap(): array
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $map = [];
        foreach (self::SYNONYM_MAP as $key => $values) {
            $normKey = $this->normalize($key);
            if (!isset($map[$normKey])) {
                $map[$normKey] = [];
            }
            foreach ($values as $value) {
                $normVal = $this->normalize($value);
                if ($normVal !== '' && !in_array($normVal, $map[$normKey], true)) {
                    $map[$normKey][] = $normVal;
                }
            }
        }

        return $map;
    }

    /**
     * İki normalize edilmiş terimin sözlük üzerinden ilişkili olup olmadığını kontrol eder.
     */
    public function areRelated(string $a, string $b): bool
    {
        $a = $this->normalize($a);
        $b = $this->normalize($b);

        if ($a === '' || $b === '' || $a === $b) {
            return false;
        }

        $map = $this->getNormalizedSynonymMap();

        if (isset($map[$a]) && in_array($b, $map[$a], true)) {
            return true;
        }

        if (isset($map[$b]) && in_array($a, $map[$b], true)) {
            return true;
        }

        return false;
    }

    /**
     * Bir öğrenci ve bir ilan arasındaki uyum skorunu ve açıklamasını üretir.
     *
     * @param array<string, mixed> $student
     * @param array<string, mixed> $job
     * @return array<string, mixed>
     */
    public function match(array $student, array $job, string $perspective = 'student'): array
    {
        $studentSkills = $this->parseList((string) ($student['skills'] ?? ''));
        $jobSkills = $this->parseList((string) ($job['required_skills'] ?? ''));

        $studentInterests = $this->parseList((string) ($student['interests'] ?? ''));
        $jobTags = $this->parseList((string) ($job['tags'] ?? ''));

        $studentDeptRaw = trim((string) ($student['department'] ?? ''));
        $studentDeptNorm = $this->normalize($studentDeptRaw);
        $jobDepts = $this->parseList((string) ($job['target_departments'] ?? ''));

        $vecStudent = [];
        $vecJob = [];

        // 1) Beceriler (Ağırlık: 3.0)
        $usedStudentSkills = [];
        $matchedJobSkills = [];
        $matchedSkills = [];
        $relatedSkills = [];
        $relatedSkillPairs = [];
        $missingSkills = [];

        // Önce birebir eşleşmeler (1.0)
        foreach ($jobSkills as $jNorm => $jLabel) {
            if (isset($studentSkills[$jNorm])) {
                $key = 'skill:exact:' . $jNorm;
                $vecJob[$key] = self::WEIGHT_SKILL;
                $vecStudent[$key] = self::WEIGHT_SKILL * self::EXACT_MULTIPLIER;

                $matchedSkills[] = $jLabel;
                $matchedJobSkills[$jNorm] = true;
                $usedStudentSkills[$jNorm] = true;
            }
        }

        // Ardından ilişkili eşleşmeler (0.7) — her öğrenci becerisi en fazla 1 kez kullanılır
        foreach ($jobSkills as $jNorm => $jLabel) {
            if (isset($matchedJobSkills[$jNorm])) {
                continue;
            }

            $matchedPair = null;
            foreach ($studentSkills as $sNorm => $sLabel) {
                if (isset($usedStudentSkills[$sNorm])) {
                    continue;
                }
                if ($this->areRelated($sNorm, $jNorm)) {
                    $matchedPair = ['student_norm' => $sNorm, 'student_label' => $sLabel];
                    break;
                }
            }

            if ($matchedPair !== null) {
                $sNorm = $matchedPair['student_norm'];
                $sLabel = $matchedPair['student_label'];

                $key = 'skill:related:' . $sNorm . ':' . $jNorm;
                $vecJob[$key] = self::WEIGHT_SKILL;
                $vecStudent[$key] = self::WEIGHT_SKILL * self::RELATED_MULTIPLIER;

                $relatedSkills[] = $sLabel . ' → ' . $jLabel;
                $relatedSkillPairs[] = [
                    'student' => $sLabel,
                    'job' => $jLabel,
                ];
                $matchedJobSkills[$jNorm] = true;
                $usedStudentSkills[$sNorm] = true;
            } else {
                $key = 'skill:missing:' . $jNorm;
                $vecJob[$key] = self::WEIGHT_SKILL;
                $vecStudent[$key] = 0.0;
                $missingSkills[] = $jLabel;
            }
        }

        // Öğrencide olup ilanda karşılığı olmayan beceriler
        foreach ($studentSkills as $sNorm => $sLabel) {
            if (!isset($usedStudentSkills[$sNorm])) {
                $key = 'skill:extra:' . $sNorm;
                $vecJob[$key] = 0.0;
                $vecStudent[$key] = self::WEIGHT_SKILL;
            }
        }

        // 2) İlgi Alanları ve İlan Etiketleri (Ağırlık: 2.0)
        $usedStudentInterests = [];
        $matchedJobTags = [];
        $matchedInterests = [];
        $relatedInterests = [];

        foreach ($jobTags as $tNorm => $tLabel) {
            if (isset($studentInterests[$tNorm])) {
                $key = 'interest:exact:' . $tNorm;
                $vecJob[$key] = self::WEIGHT_INTEREST;
                $vecStudent[$key] = self::WEIGHT_INTEREST * self::EXACT_MULTIPLIER;

                $matchedInterests[] = $tLabel;
                $matchedJobTags[$tNorm] = true;
                $usedStudentInterests[$tNorm] = true;
            }
        }

        foreach ($jobTags as $tNorm => $tLabel) {
            if (isset($matchedJobTags[$tNorm])) {
                continue;
            }

            $matchedPair = null;
            foreach ($studentInterests as $iNorm => $iLabel) {
                if (isset($usedStudentInterests[$iNorm])) {
                    continue;
                }
                if ($this->areRelated($iNorm, $tNorm)) {
                    $matchedPair = ['student_norm' => $iNorm, 'student_label' => $iLabel];
                    break;
                }
            }

            if ($matchedPair !== null) {
                $iNorm = $matchedPair['student_norm'];
                $iLabel = $matchedPair['student_label'];

                $key = 'interest:related:' . $iNorm . ':' . $tNorm;
                $vecJob[$key] = self::WEIGHT_INTEREST;
                $vecStudent[$key] = self::WEIGHT_INTEREST * self::RELATED_MULTIPLIER;

                $relatedInterests[] = $iLabel . ' → ' . $tLabel;
                $matchedJobTags[$tNorm] = true;
                $usedStudentInterests[$iNorm] = true;
            } else {
                $key = 'interest:missing:' . $tNorm;
                $vecJob[$key] = self::WEIGHT_INTEREST;
                $vecStudent[$key] = 0.0;
            }
        }

        foreach ($studentInterests as $iNorm => $iLabel) {
            if (!isset($usedStudentInterests[$iNorm])) {
                $key = 'interest:extra:' . $iNorm;
                $vecJob[$key] = 0.0;
                $vecStudent[$key] = self::WEIGHT_INTEREST;
            }
        }

        // 3) Bölüm (Ağırlık: 2.0)
        $departmentMatch = false;
        if ($studentDeptNorm !== '' && isset($jobDepts[$studentDeptNorm])) {
            $departmentMatch = true;
        } elseif ($studentDeptNorm !== '' && isset($jobDepts['tüm bölümler'])) {
            $departmentMatch = true;
        }

        if ($departmentMatch) {
            $vecJob['dept:match'] = self::WEIGHT_DEPARTMENT;
            $vecStudent['dept:match'] = self::WEIGHT_DEPARTMENT;
        } else {
            if ($jobDepts !== []) {
                $vecJob['dept:job'] = self::WEIGHT_DEPARTMENT;
                $vecStudent['dept:job'] = 0.0;
            }
            if ($studentDeptNorm !== '') {
                $vecJob['dept:student'] = 0.0;
                $vecStudent['dept:student'] = self::WEIGHT_DEPARTMENT;
            }
        }

        // 4) Kosinüs Benzerliği
        $rawCosine = $this->cosineSimilarity($vecStudent, $vecJob);
        $rawCosine = max(0.0, min(1.0, $rawCosine));
        $cosineRounded = round($rawCosine, 2);
        $score = (int) round($rawCosine * 100);

        $totalRequiredSkills = count($jobSkills);
        $skillMatchCount = count($matchedSkills) + count($relatedSkills);

        // 5) Kırılım (Breakdown) hesapları
        $skillPoints = (count($matchedSkills) * self::EXACT_MULTIPLIER) + (count($relatedSkills) * self::RELATED_MULTIPLIER);
        $skillRatio = $totalRequiredSkills > 0 ? min(100, (int) round(($skillPoints / $totalRequiredSkills) * 100)) : 0;

        $totalJobTags = count($jobTags);
        $interestPoints = (count($matchedInterests) * self::EXACT_MULTIPLIER) + (count($relatedInterests) * self::RELATED_MULTIPLIER);
        $interestRatio = $totalJobTags > 0 ? min(100, (int) round(($interestPoints / $totalJobTags) * 100)) : 0;

        $breakdown = [
            'skills' => [
                'weight' => self::WEIGHT_SKILL,
                'exact' => count($matchedSkills),
                'related' => count($relatedSkills),
                'missing' => count($missingSkills),
                'matched' => $skillMatchCount,
                'total' => $totalRequiredSkills,
                'percent' => $skillRatio,
            ],
            'interests' => [
                'weight' => self::WEIGHT_INTEREST,
                'exact' => count($matchedInterests),
                'related' => count($relatedInterests),
                'matched' => count($matchedInterests) + count($relatedInterests),
                'total' => $totalJobTags,
                'percent' => $interestRatio,
            ],
            'department' => [
                'weight' => self::WEIGHT_DEPARTMENT,
                'matched' => $departmentMatch,
                'student_department' => $studentDeptRaw,
                'percent' => $departmentMatch ? 100 : 0,
            ],
        ];

        $explanation = $this->buildExplanation(
            $perspective,
            $studentDeptRaw,
            $departmentMatch,
            $matchedSkills,
            $relatedSkillPairs,
            $missingSkills,
            $matchedInterests,
            $relatedInterests
        );

        return [
            'score' => $score,
            'cosine_similarity' => $cosineRounded,
            'matched_skills' => $matchedSkills,
            'related_skills' => $relatedSkills,
            'related_skill_pairs' => $relatedSkillPairs,
            'missing_skills' => $missingSkills,
            'skill_match_count' => $skillMatchCount,
            'total_required_skills' => $totalRequiredSkills,
            'matched_interests' => $matchedInterests,
            'related_interests' => $relatedInterests,
            'department_match' => $departmentMatch,
            'explanation' => $explanation,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Bir öğrenci için ilanları eşleşme puanına göre azalan sıralar.
     *
     * @param array<string, mixed> $student
     * @param array<int, array<string, mixed>> $jobs
     * @return array<int, array{job: array<string, mixed>, match: array<string, mixed>}>
     */
    public function rankJobsForStudent(array $student, array $jobs, ?int $limit = null): array
    {
        $ranked = [];

        foreach ($jobs as $job) {
            $ranked[] = [
                'job' => $job,
                'match' => $this->match($student, $job, 'student'),
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            $cmp = $b['match']['score'] <=> $a['match']['score'];
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmpCos = $b['match']['cosine_similarity'] <=> $a['match']['cosine_similarity'];
            if ($cmpCos !== 0) {
                return $cmpCos;
            }
            $cmpSkill = $b['match']['skill_match_count'] <=> $a['match']['skill_match_count'];
            if ($cmpSkill !== 0) {
                return $cmpSkill;
            }
            return ((int) ($b['job']['id'] ?? 0)) <=> ((int) ($a['job']['id'] ?? 0));
        });

        if ($limit !== null && $limit > 0) {
            return array_slice($ranked, 0, $limit);
        }

        return $ranked;
    }

    /**
     * Bir ilan için öğrencileri eşleşme puanına göre azalan sıralar (tersten eşleştirme).
     *
     * @param array<string, mixed> $job
     * @param array<int, array<string, mixed>> $students
     * @return array<int, array{student: array<string, mixed>, match: array<string, mixed>}>
     */
    public function rankStudentsForJob(array $job, array $students, ?int $limit = null): array
    {
        $ranked = [];

        foreach ($students as $student) {
            $ranked[] = [
                'student' => $student,
                'match' => $this->match($student, $job, 'specialist'),
            ];
        }

        usort($ranked, static function (array $a, array $b): int {
            $cmp = $b['match']['score'] <=> $a['match']['score'];
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmpCos = $b['match']['cosine_similarity'] <=> $a['match']['cosine_similarity'];
            if ($cmpCos !== 0) {
                return $cmpCos;
            }
            $cmpSkill = $b['match']['skill_match_count'] <=> $a['match']['skill_match_count'];
            if ($cmpSkill !== 0) {
                return $cmpSkill;
            }
            return strcmp((string) ($a['student']['full_name'] ?? ''), (string) ($b['student']['full_name'] ?? ''));
        });

        if ($limit !== null && $limit > 0) {
            return array_slice($ranked, 0, $limit);
        }

        return $ranked;
    }

    /**
     * İki ilişkisel vektör arasındaki Kosinüs Benzerliğini hesaplar.
     *
     * @param array<string, float> $vecA
     * @param array<string, float> $vecB
     */
    private function cosineSimilarity(array $vecA, array $vecB): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        $keys = array_unique(array_merge(array_keys($vecA), array_keys($vecB)));

        foreach ($keys as $key) {
            $a = (float) ($vecA[$key] ?? 0.0);
            $b = (float) ($vecB[$key] ?? 0.0);
            $dot += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Doğal ve akıcı Türkçe açıklama cümlesi oluşturur.
     *
     * @param list<string> $matchedSkills
     * @param list<array{student: string, job: string}> $relatedSkillPairs
     * @param list<string> $missingSkills
     * @param list<string> $matchedInterests
     * @param list<string> $relatedInterests
     */
    private function buildExplanation(
        string $perspective,
        string $studentDept,
        bool $departmentMatch,
        array $matchedSkills,
        array $relatedSkillPairs,
        array $missingSkills,
        array $matchedInterests,
        array $relatedInterests
    ): string {
        $isStudent = $perspective === 'student';
        $hasSkillMatch = $matchedSkills !== [] || $relatedSkillPairs !== [];
        $hasInterestMatch = $matchedInterests !== [] || $relatedInterests !== [];
        $clauses = [];
        $onlyDeptMismatch = false;

        if ($departmentMatch && $studentDept !== '') {
            $clauses[] = $isStudent
                ? "{$studentDept} bölümünle uyumlu"
                : "{$studentDept} bölümü hedeflenen bölümler arasında";
        } elseif (!$departmentMatch && $studentDept !== '') {
            if ($hasSkillMatch || $hasInterestMatch) {
                $onlyDeptMismatch = true;
                $clauses[] = $isStudent
                    ? "farklı bir bölümü hedefliyor olsa da ({$studentDept})"
                    : "farklı bir bölüm ({$studentDept}) profilinde olsa da";
            } else {
                $clauses[] = $isStudent
                    ? "{$studentDept} bölümü bu ilanın hedef bölümleri arasında yer almıyor"
                    : "öğrencinin bölümü ({$studentDept}) bu ilanın hedef bölümleri arasında yer almıyor";
            }
        }

        $skillParts = [];
        if ($matchedSkills !== []) {
            $list = implode(', ', $matchedSkills);
            $noun = count($matchedSkills) > 1 ? ($isStudent ? 'becerilerin' : 'becerileri') : ($isStudent ? 'becerin' : 'becerisi');
            $skillParts[] = "{$list} {$noun} birebir";
        }

        if ($relatedSkillPairs !== []) {
            $relText = array_map(
                static function (array $pair) use ($isStudent): string {
                    return $isStudent
                        ? "{$pair['student']} becerin ise {$pair['job']} ile ilişkili"
                        : "{$pair['student']} becerisi {$pair['job']} ile ilişkili";
                },
                $relatedSkillPairs
            );
            $skillParts[] = implode(', ', $relText) . ' olarak örtüşüyor';
        } elseif ($matchedSkills !== []) {
            $skillParts[0] .= ' eşleşiyor';
        }

        if ($skillParts !== []) {
            $clauses[] = implode(', ', $skillParts);
        }

        $interestText = '';
        if ($matchedInterests !== []) {
            $quoted = array_map(static fn(string $t): string => "'{$t}'", $matchedInterests);
            $joined = implode(', ', $quoted);
            $interestText = $isStudent
                ? "{$joined} ilginle eşleşiyor"
                : "{$joined} ilgi alanıyla örtüşüyor";
        } elseif ($relatedInterests !== []) {
            $joined = implode(', ', $relatedInterests);
            $interestText = $isStudent
                ? "{$joined} ilişkili ilgi eşleşmesi sağlıyor"
                : "{$joined} ilişkili ilgi eşleşmesi sunuyor";
        }

        if ($clauses === [] && $interestText === '') {
            return $isStudent
                ? 'Mevcut profil bilgilerinle doğrudan eşleşen bir özellik bulunamadı; beceri ve ilgi alanlarını güncelleyerek önerilerini iyileştirebilirsin.'
                : 'Bu öğrencinin profilinde ilanla doğrudan örtüşen bir özellik bulunamadı.';
        }

        $sentence = '';
        if ($clauses !== []) {
            if ($onlyDeptMismatch && count($clauses) >= 2) {
                $deptClause = array_shift($clauses);
                $sentence = $deptClause . ' ' . implode('; ', $clauses);
            } else {
                $sentence = implode('; ', $clauses);
            }
        }

        if ($interestText !== '') {
            if ($sentence === '') {
                $sentence = $interestText;
            } elseif ($onlyDeptMismatch && !$hasSkillMatch) {
                $sentence = $sentence . ' ' . $interestText;
            } else {
                $sentence = $sentence . ' ve ' . $interestText;
            }
        }

        $sentence = $this->mbUcfirst(trim($sentence)) . '.';

        if ($missingSkills !== [] && $hasSkillMatch) {
            $missingList = implode(', ', $missingSkills);
            $sentence .= $isStudent
                ? " Gelişim alanı: {$missingList}."
                : " Eksik beceriler: {$missingList}.";
        } elseif ($missingSkills !== [] && !$hasSkillMatch) {
            $missingList = implode(', ', $missingSkills);
            $sentence .= $isStudent
                ? " Aranan becerilerden ({$missingList}) henüz profilinde ekli olan yok."
                : " Öğrencide {$missingList} becerisi henüz yer almıyor.";
        }

        return $sentence;
    }

    private function mbUcfirst(string $text): string
    {
        if ($text === '') {
            return '';
        }
        $first = mb_substr($text, 0, 1, 'UTF-8');
        $rest = mb_substr($text, 1, null, 'UTF-8');
        if ($first === 'i') {
            return 'İ' . $rest;
        }
        return mb_strtoupper($first, 'UTF-8') . $rest;
    }
}
