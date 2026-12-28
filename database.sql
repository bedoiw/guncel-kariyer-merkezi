-- Kampüs Kariyer Merkezi — Veritabanı Şeması ve Örnek Veriler
-- Karakter seti: utf8mb4_unicode_ci (tam Türkçe desteği)
-- Tüm hazır hesapların şifresi: 123456 (PHP password_hash bcrypt)

CREATE DATABASE IF NOT EXISTS kampus_kariyer
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE kampus_kariyer;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Kullanıcılar Tablosu
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'specialist') NOT NULL DEFAULT 'student',
    department VARCHAR(120) NOT NULL DEFAULT '',
    skills TEXT NULL,
    interests TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. İş ve Staj İlanları Tablosu
CREATE TABLE jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    company VARCHAR(160) NOT NULL,
    location VARCHAR(100) NOT NULL,
    job_type ENUM('Staj', 'Yarı Zamanlı', 'Tam Zamanlı') NOT NULL DEFAULT 'Staj',
    target_departments TEXT NOT NULL,
    required_skills TEXT NOT NULL,
    tags TEXT NULL,
    description TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jobs_created_by
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Başvurular Tablosu
CREATE TABLE applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    job_id INT UNSIGNED NOT NULL,
    match_score INT NOT NULL DEFAULT 0,
    status ENUM('Beklemede', 'İnceleniyor', 'Mülakata Çağrıldı', 'Olumsuz') NOT NULL DEFAULT 'Beklemede',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_applications_student_job (student_id, job_id),
    CONSTRAINT fk_applications_student
        FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_applications_job
        FOREIGN KEY (job_id) REFERENCES jobs(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hazır Kullanıcı Hesapları (Şifre hepsinde: 123456)
INSERT INTO users (id, full_name, email, password_hash, role, department, skills, interests) VALUES
(1, 'Onur Bey', 'onur@kampus.edu.tr', '$2y$10$ERotHJSeZuDXyZ6fPBrCNe.FDESm7RZDJ4ZOP1W.SQMBbxhj/fPzW', 'specialist', 'Kariyer Geliştirme Merkezi', 'Kariyer Danışmanlığı, İK, İşveren İlişkileri', 'kariyer, istihdam'),
(2, 'Ahmet Yılmaz', 'ahmet@ogrenci.edu.tr', '$2y$10$POrOQl6X1lEmHCHp3DEUFe4BbQlj1g4HenhdndxT6qaJFJGN6./iu', 'student', 'Bilgisayar Programcılığı', 'PHP, SQL', 'web'),
(3, 'Zeynep Kaya', 'zeynep@ogrenci.edu.tr', '$2y$10$PgkND/NVwzGdQB6qGLgwEuR6.redFmRjk.i9wUJQTyMgLsuq/BF8.', 'student', 'Bilgisayar Programcılığı', 'Java, MySQL, Git', 'backend, veritabanı'),
(4, 'Emre Demir', 'emre@ogrenci.edu.tr', '$2y$10$NAZ84IJbHzLSPiElCUfHLOiBzXtnbhdg3OEowvrU/TYoknxedNS52', 'student', 'İşletme', 'Excel, Raporlama, İletişim', 'finans, ofis'),
(5, 'Selin Arslan', 'selin@ogrenci.edu.tr', '$2y$10$nEbKwWPEXmUy3t4G6aZ2WewENAMSGf1ZRMT3/qus8PKb8Zgs8N88G', 'student', 'Grafik Tasarım', 'Photoshop, Figma, HTML, CSS', 'tasarım, web, ui/ux'),
(6, 'Can Öztürk', 'can@ogrenci.edu.tr', '$2y$10$/NSx1TuH0Q4yY1c.tQXlDuwbz8R0CuZ6T1jMXO.uaN9j4bG/dkrZq', 'student', 'Bilgisayar Mühendisliği', 'Python, SQL, Linux, Ağ', 'siber güvenlik, veri');

-- Hazır Bursa / Uludağ Odaklı 12 İlan (İlk 2 ilan zorunlu örnekler)
INSERT INTO jobs (id, title, company, location, job_type, target_departments, required_skills, tags, description, is_active, created_by) VALUES
(
    1,
    'Junior Web Geliştirici',
    'Nilüfer Yazılım A.Ş.',
    'Bursa',
    'Staj',
    'Bilgisayar Programcılığı, Bilgisayar Mühendisliği',
    'PHP, MySQL',
    'web, backend',
    'Nilüfer Teknoloji Bölgesindeki ekibimizde modern web projelerinin geliştirilmesi ve veritabanı sorgularının iyileştirilmesi süreçlerinde görev alacak, PHP ve MySQL temeli olan genç geliştirici adayları arıyoruz.',
    1,
    1
),
(
    2,
    'Veri Giriş Elemanı',
    'Uludağ Lojistik',
    'Nilüfer',
    'Yarı Zamanlı',
    'İşletme, Büro Yönetimi, Bilgisayar Programcılığı',
    'Excel',
    'ofis, veri',
    'Sevkiyat ve depo hareketlerinin günlük takibi, tabloların düzenlenmesi ve haftalık özet raporların hazırlanmasında görev alacak, düzenli çalışmaya yatkın yarı zamanlı ekip arkadaşı arıyoruz.',
    1,
    1
),
(
    3,
    'Backend Yazılım Stajyeri',
    'Osmangazi Teknoloji',
    'Osmangazi',
    'Staj',
    'Bilgisayar Programcılığı, Bilgisayar Mühendisliği',
    'Java, MySQL, Git',
    'backend, veritabanı',
    'Kurumsal ERP modüllerine REST servisler geliştiren backend ekibimize katılarak Java, ilişkisel veritabanı tasarımı ve Git tabanlı sürüm kontrol süreçlerinde deneyim kazanma fırsatı.',
    1,
    1
),
(
    4,
    'UI/UX Tasarım Stajyeri',
    'Yeşil Dijital Stüdyo',
    'Nilüfer',
    'Staj',
    'Grafik Tasarım, Görsel İletişim Tasarımı, Bilgisayar Programcılığı',
    'Figma, Photoshop, HTML, CSS',
    'tasarım, ui/ux, web',
    'Mobil ve web arayüzleri için wireframe, prototip ve tasarım sistemi hazırlama süreçlerinde tasarım ekibimize destek verecek; Figma ve temel HTML/CSS bilgisine sahip yaratıcı adaylar arıyoruz.',
    1,
    1
),
(
    5,
    'Siber Güvenlik Analist Stajyeri',
    'Marmara Siber Savunma',
    'Görükle',
    'Staj',
    'Bilgisayar Mühendisliği, Bilişim Güvenliği',
    'Linux, Ağ, Python',
    'siber güvenlik, ağ',
    'Güvenlik operasyon merkezi (SOC) bünyesinde ağ trafiği izleme, log analizi ve temel zafiyet tarama otomasyonlarında görev alacak; Linux ve ağ temellerine hâkim öğrenciler aranmaktadır.',
    1,
    1
),
(
    6,
    'Finans ve Raporlama Asistanı',
    'Uludağ Otomotiv Yan Sanayi',
    'Nilüfer',
    'Yarı Zamanlı',
    'İşletme, İktisat, Maliye',
    'Excel, Raporlama, Finansal Analiz',
    'finans, ofis',
    'Aylık bütçe-fiili karşılaştırmalarının yapılması, nakit akış tablolarının güncellenmesi ve yönetim sunumlarının hazırlanmasında finans ekibimize destek olacak öğrenci arıyoruz.',
    1,
    1
),
(
    7,
    'Frontend Geliştirme Stajyeri',
    'Bursa Dijital Ajans',
    'Osmangazi',
    'Staj',
    'Bilgisayar Programcılığı, Bilgisayar Mühendisliği, Grafik Tasarım',
    'HTML, CSS, JavaScript',
    'web, frontend',
    'E-ticaret ve kurumsal tanıtım sitelerinin kullanıcı arayüzlerini modern HTML, CSS ve JavaScript ile responsive olarak kodlayacak, detaylara önem veren stajyer arıyoruz.',
    1,
    1
),
(
    8,
    'Veri Analizi Stajyeri',
    'İnegöl Veri Çözümleri',
    'İnegöl',
    'Staj',
    'Bilgisayar Mühendisliği, Endüstri Mühendisliği, İstatistik',
    'Python, SQL, Excel',
    'veri, analiz',
    'Üretim ve satış verilerinin temizlenmesi, SQL sorgularıyla rapor kümelerinin oluşturulması ve Python ile temel görselleştirme çalışmalarının yapılması süreçlerinde görev alınacaktır.',
    1,
    1
),
(
    9,
    'E-Ticaret Operasyon Asistanı',
    'İpekyolu Tekstil A.Ş.',
    'Yıldırım',
    'Yarı Zamanlı',
    'İşletme, Pazarlama, Halkla İlişkiler',
    'Excel, İletişim, Raporlama',
    'e-ticaret, pazarlama, ofis',
    'Pazaryeri sipariş takibi, ürün içeriklerinin güncellenmesi ve müşteri geri bildirimlerinin raporlanması görevlerinde e-ticaret ekibimize destek olacak enerjik öğrenciler arıyoruz.',
    1,
    1
),
(
    10,
    'PHP & Laravel Geliştirici Stajyeri',
    'Kuzey Kod Yazılım',
    'Nilüfer',
    'Staj',
    'Bilgisayar Programcılığı, Bilgisayar Mühendisliği',
    'PHP, Laravel, SQL',
    'web, backend',
    'B2B SaaS platformumuzda PHP ve Laravel mimarisiyle yeni modüller geliştirecek, SQL veri sorgulama pratiğine sahip ve takım çalışmasına yatkın stajyer geliştiriciler arıyoruz.',
    1,
    1
),
(
    11,
    'Mobil Uygulama Geliştirici',
    'Uludağ Mobil Teknolojiler',
    'Görükle',
    'Tam Zamanlı',
    'Bilgisayar Mühendisliği, Yazılım Mühendisliği',
    'Java, Kotlin, Git, REST API',
    'mobil, yazılım',
    'Android tabanlı saha takip ve lojistik uygulamalarımızın geliştirilmesi, API entegrasyonu ve performans iyileştirmelerinde rol alacak yeni mezun veya son sınıf adaylar arıyoruz.',
    1,
    1
),
(
    12,
    'Kurumsal İletişim ve Ofis Asistanı',
    'Bursa Organize Sanayi Vakfı',
    'Nilüfer',
    'Yarı Zamanlı',
    'İşletme, Halkla İlişkiler, Büro Yönetimi',
    'İletişim, Excel',
    'ofis, iletişim',
    'Etkinlik koordinasyonu, paydaş e-posta trafiğinin yönetimi ve katılımcı listelerinin Excel ile takibinde görev alacak, yazılı ve sözlü iletişimi güçlü öğrenciler aranmaktadır.',
    1,
    1
);

-- Örnek Başvurular (Ahmet'in Junior Web Geliştirici ilanına demo sırasında canlı başvurabilmesi için boş bırakıldı)
INSERT INTO applications (student_id, job_id, match_score, status) VALUES
(3, 3, 100, 'İnceleniyor'),
(4, 6, 77, 'Mülakata Çağrıldı'),
(5, 4, 100, 'Beklemede'),
(6, 5, 81, 'Beklemede');
