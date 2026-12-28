# Kampüs Kariyer Merkezi

Üniversite staj ve iş ilanlarının tüm öğrencilere toplu e-posta ile gönderilmesi yerine, her öğrenciye **bölümü, becerileri ve ilgi alanlarıyla en uyumlu 5 ilanı** sıralayan ve **neden eşleştiğini açıkça anlatan** tam fonksiyonel PHP 8+ / MySQL web uygulamasıdır.

## Özellikler

- **Açıklanabilir Eşleştirme Motoru (`includes/Matcher.php`)**
  - Türkçe karakterlere duyarlı büyük/küçük harf normalizasyonu (`İ`, `I`, `ı`, `Ş`, `Ğ`, `Ü`, `Ö`, `Ç` dahil) ve İngilizce teknik terim uyumu (`LINUX`, `GIT`, `UI/UX`, `FIGMA` vb.).
  - İlişkili beceri sözlüğü (*Semantic/Synonym Map*): ör. `SQL → MySQL`, `js → JavaScript`, `excel → raporlama/ofis`, `web → PHP/HTML/CSS/backend`.
  - Ağırlıklı özellik vektörü ve **Kosinüs Benzerliği (Cosine Similarity)**:
    - Beceriler: `3.0` ağırlık (birebir `1.0`, ilişkili `0.7`)
    - İlgi Alanları / İlan Etiketleri: `2.0` ağırlık
    - Bölüm Uyumu: `2.0` ağırlık
  - Her ilan için yüzde skoru, Kosinüs değeri, ortak beceri oranı (`eşleşen / toplam`), renkli etiketler (birebir, ilişkili, eksik, ilgi, bölüm) ve doğal Türkçe özet cümle.
- **Öğrenci Paneli**
  - Profil özeti ve anında yeniden eşleştirme yapan **Hızlı Profil Düzenle** formu.
  - **Sana En Uygun 5 İlan** listesi ve tek tıkla başvuru.
  - **Tüm İlanlar (`jobs.php`)**: Arama, konum, çalışma türü ve sıralama filtreleri (ikon ve metin çakışmayan arama kutusu).
  - **Başvurularım (`my_applications.php`)**: Başvuru durumu takibi ve bekleyen başvuruyu geri çekme.
- **Kariyer Uzmanı Paneli (`specialist_dashboard.php`)**
  - Özet KPI kartları (Aktif İlanlar, Kayıtlı Öğrenciler, Toplam Başvuru, Mülakata Çağrılan).
  - İlan ekleme, düzenleme, aktif/pasif yapma ve silme (CRUD).
  - **Tersine Eşleştirme (`job_matches.php?id=...`)**: Bir ilana en uygun öğrencileri yüksekten düşüğe gerekçeleriyle sıralar.
  - Gelen başvuruların durumunu güncelleme (`Beklemede`, `İnceleniyor`, `Mülakata Çağrıldı`, `Olumsuz`).
- **Güvenlik**
  - Tüm sorgularda **PDO Prepared Statements** (uzman KPI sorguları dahil `created_by` kapsamlı).
  - Tüm çıktılarda `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` (**XSS** koruması).
  - Tüm POST formlarında **CSRF token** doğrulaması (`includes/csrf.php`).
  - **RBAC**: Öğrenci, uzman sayfalarına erişmeye çalışırsa **HTTP 403 Forbidden** alır; uzman `apply.php` üzerinden başvuramaz.
  - **IDOR**: Başka öğrencinin başvurusu veya yetkisiz ilan düzenleme/silme denemeleri **HTTP 403 Forbidden** ile engellenir.
  - Girişte `session_regenerate_id(true)`, `httponly` ve `SameSite=Lax` oturum çerezleri.
  - Çıkışta (`logout.php`) oturum ve çerez tamamen yok edilir (`login.php?logged_out=1`).
  - **HTTP Güvenlik Başlıkları** (`includes/auth.php`): `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
  - Güvenli skaler girdi doğrulaması (`input_str` / `input_raw`) ve sunucu taraflı maksimum karakter uzunluğu kontrolleri (PHP 8 dizi parametresi uyarılarını ve taşmaları önler).

## MAMP Kurulum Adımları

1. **MAMP'i Başlatın:**
   - MAMP uygulamasını açın.
   - PHP sürümünü **PHP 8.x** (ör. `8.2` veya `8.3`) olarak seçin.
   - Apache (port `8888`) ve MySQL (port `8889`) sunucularını başlatın.
2. **Proje Klasörü:**
   - Klasör `/Applications/MAMP/htdocs/kampus-kariyer-merkezi` konumunda bulunmalıdır.
3. **Veritabanını İçe Aktarın:**
   - `http://localhost:8888/phpMyAdmin` adresini açın.
   - **İçe Aktar (Import)** sekmesinden proje kökündeki `database.sql` dosyasını seçip çalıştırın.
   - `kampus_kariyer` veritabanı (`utf8mb4_unicode_ci`) ve örnek veriler otomatik oluşturulacaktır.
4. **Uygulamayı Açın:**
   - Tarayıcıda `http://localhost:8888/kampus-kariyer-merkezi/` adresine gidin.

> `config/db.php` önce `127.0.0.1:8889` (`root` / `root`) bağlantısını dener; hata alırsa otomatik olarak `/Applications/MAMP/tmp/mysql/mysql.sock` Unix socket bağlantısını kullanır.

## Hazır Test Hesapları

Tüm hesapların şifresi: **`123456`** (gerçek bcrypt hash ile saklanır).

| Rol | Ad Soyad | E-posta | Profil Özeti |
| --- | --- | --- | --- |
| Kariyer Uzmanı | Onur Bey | `onur@kampus.edu.tr` | İlan yönetimi ve tersine eşleştirme |
| Öğrenci | Ahmet Yılmaz | `ahmet@ogrenci.edu.tr` | Bilgisayar Programcılığı · `PHP, SQL` · `web` |
| Öğrenci | Zeynep Kaya | `zeynep@ogrenci.edu.tr` | Bilgisayar Programcılığı · `Java, MySQL, Git` · `backend, veritabanı` |
| Öğrenci | Emre Demir | `emre@ogrenci.edu.tr` | İşletme · `Excel, Raporlama, İletişim` · `finans, ofis` |
| Öğrenci | Selin Arslan | `selin@ogrenci.edu.tr` | Grafik Tasarım · `Photoshop, Figma, HTML, CSS` · `tasarım, web, ui/ux` |
| Öğrenci | Can Öztürk | `can@ogrenci.edu.tr` | Bilgisayar Mühendisliği · `Python, SQL, Linux, Ağ` · `siber güvenlik, veri` |

Giriş ekranındaki **Hızlı Test Hesapları** butonlarıyla e-posta ve şifre tek tıkla doldurulabilir.
