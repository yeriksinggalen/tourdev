<p align="center">
  <img src="docs/banner.svg" alt="TourDev" width="100%">
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="Chart.js" src="https://img.shields.io/badge/Chart.js-Grafik-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white">
  <img alt="Lisensi" src="https://img.shields.io/badge/Lisensi-MIT-16A34A?style=for-the-badge">
    <img alt="Studi Kasus" src="https://img.shields.io/badge/Studi%20Kasus-BUKU%20SIM-0F766E?style=for-the-badge&logo=bookstack&logoColor=white">
</p>

<p align="center">
  <a href="https://yeriksinggalen.github.io/karya-inovasi/tourdev/"><img alt="Coba Versi Online" src="https://img.shields.io/badge/Coba%20Versi%20Online-Buka%20Aplikasi-2563EB?style=for-the-badge&logo=googlechrome&logoColor=white"></a>
</p>

<p align="center">
  <b>Versi online:</b> <a href="https://yeriksinggalen.github.io/karya-inovasi/tourdev/">https://yeriksinggalen.github.io/karya-inovasi/tourdev/</a><br>
  <sub>Simulasi interaktif di portal Karya Inovasi, dapat dibuka langsung di peramban tanpa instalasi dan tanpa login.</sub>
</p>

<p align="center">
  <b>Sistem pengembangan produk wisata yang terstruktur dan terukur: analisis pasar, desain pengalaman, paket, keuangan, SOP, uji pasar, hingga review peluncuran.</b>
</p>

<p align="center">
  <a href="docs/ALUR-SISTEM.md">📘 Panduan Alur Sistem</a> ·
  <a href="#-fitur-utama">✨ Fitur</a> ·
  <a href="#️-tampilan-aplikasi">🖼️ Tampilan</a> ·
  <a href="#-menjalankan-secara-lokal">🚀 Instalasi</a> ·
  <a href="#-sitasi">📚 Sitasi</a>
</p>

---

## 📖 Tentang

**TourDev** memandu tim merancang **produk wisata** (misalnya paket tur berbasis budaya atau alam) secara bertahap. Setiap produk punya **versi**, dan setiap versi melewati analisis pasar, desain *customer journey*, penyusunan paket dan itinerary, perhitungan **biaya, harga, BEP, dan ROI**, *service blueprint*, **SOP**, dan **manajemen risiko**. Sebelum diajukan ke evaluator, sistem memeriksa **readiness gate**. Uji pasar dilakukan lewat **token responden** tanpa perlu akun.

> [!TIP]
> **Baru belajar?** Mulailah dari [**Panduan Alur Sistem**](docs/ALUR-SISTEM.md). Panduan ini menjelaskan arsitektur, peran pengguna, alur proses, dan struktur database lewat diagram yang mudah diikuti.

## ✨ Fitur Utama

- **Analisis pasar**: per segmen wisatawan
- **Desain pengalaman**: konsep, USP, dan customer journey
- **Paket & itinerary**: susunan kegiatan dan mitra stakeholder
- **Kalkulator keuangan**: struktur biaya, skenario harga, grafik BEP, ROI, dan kampanye promosi
- **Operasional**: service blueprint, SOP dengan verifikasi bukti, dan matriks risiko
- **Readiness gate**: cek margin, BEP, ROI, utilisasi, risiko, dan bukti sebelum review
- **Uji pasar bertoken**: responden mengisi kuesioner tanpa akun, hasilnya dianalisis otomatis
- **Review & versioning**: pilot dan launch, revisi membuat versi baru, laporan PDF/Excel

## 👥 Peran Pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| `admin` | Kelola akun, tim produk, data master, dan parameter sistem |
| `developer` | Merancang produk dari analisis pasar sampai pengajuan review |
| `evaluator` | Menilai pengajuan pilot dan launch |
| Responden | Mengisi kuesioner uji pasar dengan token (tanpa akun) |

## 🖼️ Tampilan Aplikasi

<table>
<tr><td width="50%" align="center"><img src="docs/screenshots/02_dashboard.jpg" alt="Dashboard pengembangan produk"><br><sub><b>Dashboard pengembangan produk</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/03_produk.jpg" alt="Daftar produk wisata"><br><sub><b>Daftar produk wisata</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/04_detail_produk.jpg" alt="Desain pengalaman & prototipe"><br><sub><b>Desain pengalaman & prototipe</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/05_keuangan.jpg" alt="Struktur biaya & skenario harga"><br><sub><b>Struktur biaya & skenario harga</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/01_login.jpg" alt="Halaman masuk"><br><sub><b>Halaman masuk</b></sub></td></tr>
</table>



## 🧭 Gambaran Arsitektur

```mermaid
flowchart LR
    A["Analisis pasar"] --> B["Desain pengalaman"] --> C["Paket & itinerary"]
    C --> D["Keuangan<br/>BEP & ROI"]
    C --> E["SOP & risiko"]
    D --> G{"Readiness gate"}
    E --> G
    G -->|"lolos"| H["Review pilot"] --> I["Uji pasar bertoken"] --> J["Review launch"]
```

Penjelasan lengkap setiap alur, beserta diagram status dan ERD, ada di [**docs/ALUR-SISTEM.md**](docs/ALUR-SISTEM.md).

## 🛠️ Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Tampilan | Blade, Tailwind CSS, Bootstrap, Chart.js, Leaflet |
| Logika domain | `FinanceCalculatorService`, `ReadinessService`, `TestingAnalyticsService`, `ReportExportService` |
| Database | MySQL/MariaDB atau SQLite |

## 🚀 Menjalankan Secara Lokal

**Prasyarat:** PHP 8.3+, Composer 2, Node.js 20 atau lebih baru, dan MySQL/MariaDB (misalnya lewat XAMPP). SQLite juga bisa dipakai untuk mencoba.

```bash
git clone https://github.com/yeriksinggalen/tourdev.git
cd tourdev
composer install
npm install
cp .env.example .env          # sesuaikan koneksi database
php artisan key:generate
php artisan migrate --seed    # membuat tabel dan data contoh
php artisan storage:link
npm run build
php artisan serve             # buka http://127.0.0.1:8000
```

Halaman responden uji pasar ada di `/respond`.


**Akun demo** (dibuat oleh seeder, hanya untuk komputer lokal):

| Peran | Login | Kata sandi |
|---|---|---|
| Admin | `admin` | `1234567890` |
| Developer | `developer` | `1234567890` |
| Evaluator | `evaluator` | `1234567890` |

## 📁 Struktur Proyek

```
app/
├── Http/Controllers/   # logika halaman
├── Models/             # model Eloquent (tabel database)
├── Services/           # keuangan, kesiapan, analitik uji pasar, ekspor
routes/web.php           # daftar URL
database/
├── migrations/         # struktur tabel
└── seeders/            # data contoh
resources/views/        # tampilan Blade
docs/
├── ALUR-SISTEM.md      # panduan alur sistem untuk pemula
├── screenshots/        # tangkapan layar aplikasi
├── TourDev_System_Design.drawio
└── banner.svg
```

## 📚 Sitasi

Repositori ini dipakai sebagai studi kasus dalam buku **Sistem Informasi Manajemen (BUKU SIM)**. Jika Anda merujuknya, gunakan format berikut:

```text
Yerik Afrianto Singgalen. (2026). TourDev: Sistem Perancangan Produk Wisata Terstruktur dan Terukur [Perangkat lunak]. GitHub. https://github.com/yeriksinggalen/tourdev
```

## ⚖️ Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE). Anda bebas memakai, memodifikasi, dan membagikan kode ini, termasuk untuk pembelajaran, asalkan mencantumkan nama pengembang dan menyertakan teks lisensi.

## 👤 Pengembang

**Yerik Afrianto Singgalen**. Karya inovasi sistem informasi pariwisata.

Lihat juga karya lain dalam seri ini: [NusantaraXR](https://github.com/yeriksinggalen/ar-vr) · [GeoTour](https://github.com/yeriksinggalen/geotour) · [TourCom](https://github.com/yeriksinggalen/tourcom) · [TourLink](https://github.com/yeriksinggalen/tourlink) · [Tourism360](https://github.com/yeriksinggalen/tourism360) · [UrbanCap](https://github.com/yeriksinggalen/urbancap)

---

<p align="center"><sub>Dibuat dengan Laravel · Dokumentasi alur sistem ada di <a href="docs/ALUR-SISTEM.md">docs/ALUR-SISTEM.md</a></sub></p>
