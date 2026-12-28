<?php

declare(strict_types=1);

/**
 * Güvenli skaler string girdi okuyucu (dizi gönderildiğinde PHP uyarısını önler).
 *
 * @param array<string, mixed> $source
 */
function input_str(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? null;
    if (!is_scalar($value)) {
        return $default;
    }

    return trim((string) $value);
}

/**
 * Kırpma yapmadan güvenli skaler string okuyucu (şifre gibi alanlar için).
 *
 * @param array<string, mixed> $source
 */
function input_raw(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? null;
    if (!is_scalar($value)) {
        return $default;
    }

    return (string) $value;
}

/**
 * Tarayıcıda /favicon.ico 404 hatasını önleyen satır içi SVG favicon etiketi.
 */
function favicon_link_tag(): string
{
    return '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 32 32%22%3E%3Crect width=%2232%22 height=%2232%22 rx=%228%22 fill=%22%230d9488%22/%3E%3Cpath d=%22M16 7l11 5.5L16 18 5 12.5 16 7zm-7 8.5v4.5c0 2 3.1 4 7 4s7-2 7-4v-4.5l-7 3.5-7-3.5z%22 fill=%22%23ffffff%22/%3E%3C/svg%3E">';
}

/**
 * XSS korumalı HTML çıktı kaçış fonksiyonu.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Virgülle ayrılmış etiket metnini temiz diziye dönüştürür.
 *
 * @return list<string>
 */
function parse_csv_tags(?string $value): array
{
    if ($value === null || trim($value) === '') {
        return [];
    }

    $parts = preg_split('/[,;\r\n]+/u', $value) ?: [];
    $result = [];

    foreach ($parts as $part) {
        $trimmed = trim($part);
        if ($trimmed !== '') {
            $result[] = $trimmed;
        }
    }

    return $result;
}

/**
 * Tarih string'ini Türkçe okunabilir formata çevirir.
 */
function format_date_tr(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }

    $months = [
        1 => 'Oca',
        2 => 'Şub',
        3 => 'Mar',
        4 => 'Nis',
        5 => 'May',
        6 => 'Haz',
        7 => 'Tem',
        8 => 'Ağu',
        9 => 'Eyl',
        10 => 'Eki',
        11 => 'Kas',
        12 => 'Ara',
    ];

    $day = (int) date('j', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? '';
    $year = date('Y', $timestamp);

    return "{$day} {$month} {$year}";
}

/**
 * Uyum skoruna göre CSS sınıfı döndürür.
 */
function score_level_class(int $score): string
{
    if ($score >= 70) {
        return 'score-high';
    }
    if ($score >= 40) {
        return 'score-medium';
    }
    return 'score-low';
}

/**
 * Başvuru durumuna göre rozet CSS sınıfı döndürür.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Beklemede' => 'status-pending',
        'İnceleniyor' => 'status-reviewing',
        'Mülakata Çağrıldı' => 'status-interview',
        'Olumsuz' => 'status-rejected',
        default => 'status-pending',
    };
}

/**
 * İzin verilen başvuru durumları.
 *
 * @return list<string>
 */
function allowed_application_statuses(): array
{
    return ['Beklemede', 'İnceleniyor', 'Mülakata Çağrıldı', 'Olumsuz'];
}

/**
 * İzin verilen ilan türleri.
 *
 * @return list<string>
 */
function allowed_job_types(): array
{
    return ['Staj', 'Yarı Zamanlı', 'Tam Zamanlı'];
}

/**
 * Güvenli yönlendirme ve çıkış.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Kullanıcının adı soyadından baş harfler üretir.
 */
function user_initials(string $fullName): string
{
    $parts = preg_split('/\s+/u', trim($fullName)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
        }
    }
    return $initials !== '' ? $initials : 'K';
}
