# Panduan Alur Sistem TourDev (Pengembangan Produk Wisata)

Dokumen ini ditulis untuk pemula. Bacalah berurutan: gambaran besar, peran pengguna, alur kerja, lalu struktur database. Semua diagram ditulis dengan [Mermaid](https://mermaid.js.org/) sehingga langsung tampil sebagai gambar di GitHub.

## 1. Aplikasi ini untuk apa?

TourDev membantu **merancang produk wisata** (misalnya paket tur) dari ide sampai siap diluncurkan. Satu produk melewati tahapan berikut:

1. **Analisis pasar**: segmen wisatawan yang dituju.
2. **Desain pengalaman**: konsep dan *customer journey*.
3. **Paket dan itinerary**: susunan kegiatan dan mitra (stakeholder).
4. **Keuangan**: biaya, skenario harga, BEP, ROI, dan kampanye promosi.
5. **Operasional**: *service blueprint*, SOP, dan risiko.
6. **Uji pasar (pilot)**: responden mengisi kuesioner lewat **token**.
7. **Review**: evaluator menilai, lalu produk disetujui atau direvisi.
8. **Laporan**: diekspor ke PDF atau Excel.

Setiap perubahan besar dibuat sebagai **versi baru** (`product_versions`), sehingga riwayat produk tetap tersimpan.

## 2. Teknologi yang dipakai

| Lapisan | Teknologi | Fungsinya |
|---|---|---|
| Backend | Laravel (PHP) | Routing, logika bisnis, autentikasi |
| Tampilan | Blade + Tailwind CSS, Bootstrap, Chart.js, Leaflet | Halaman, grafik BEP/benchmark, peta |
| Logika domain | `app/Services/*` | Hitung keuangan, cek kesiapan, analitik uji pasar, ekspor laporan |
| Database | MySQL/MariaDB atau SQLite | Menyimpan semua data |

## 3. Gambaran besar arsitektur

```mermaid
flowchart LR
    U["Pengguna internal<br/>(browser)"] -->|"login"| R["routes/web.php"]
    RS["Responden uji pasar<br/>(tanpa login, pakai token)"] -->|"/respond/{token}"| R
    R --> MW{"Middleware<br/>auth & role"}
    MW --> C["Controller<br/>Product, Respondent, Report,<br/>Evidence, Admin, Dashboard"]
    C --> S["Service<br/>FinanceCalculator, Readiness,<br/>TestingAnalytics, ProductVersion,<br/>ReportExport, AuditLogger"]
    S <--> M["Model Eloquent"]
    C <--> M
    M <--> DB[("Database")]
    C --> V["View Blade + Chart.js"] --> U
    S -->|"PDF / XLSX"| U
```

## 4. Peran pengguna

```mermaid
flowchart TB
    ADM["admin"] --> A["Kelola pengguna & anggota tim produk<br/>Data master: destinasi, segmen, stakeholder<br/>Parameter sistem (batas margin, ROI, dll.)"]
    DEV["developer<br/>(pengembang produk)"] --> B["Membuat produk & versi<br/>Mengisi analisis pasar s.d. risiko<br/>Membuka uji pasar & membagikan token<br/>Mengajukan review"]
    EVA["evaluator<br/>(penilai produk)"] --> C["Menilai pengajuan pilot & launch<br/>Memberi keputusan setuju / revisi"]
    RES["Responden<br/>(tanpa akun)"] --> D["Mengisi kuesioner uji pasar<br/>dengan token"]
```

## 5. Alur utama

### 5a. Perjalanan sebuah versi produk

```mermaid
stateDiagram-v2
    [*] --> draft: versi dibuat
    draft --> pilot_submitted: ajukan review pilot (lolos cek kesiapan)
    pilot_submitted --> pilot_approved: evaluator setuju
    pilot_submitted --> pilot_rejected: evaluator minta revisi
    pilot_rejected --> pilot_submitted: perbaiki lalu ajukan lagi
    pilot_approved --> final_submitted: ajukan review launch (setelah uji pasar)
    final_submitted --> approved: evaluator setuju, siap diluncurkan
    final_submitted --> revision_required: evaluator minta revisi
    revision_required --> final_submitted: ajukan lagi
    approved --> [*]
```

Kapan saja, developer bisa membuat **versi revisi** baru (status kembali `draft`). Persetujuan dan token dari versi lama tidak ikut terbawa.

### 5b. Isi satu versi produk, dari ide ke paket siap jual

```mermaid
flowchart LR
    MA["Analisis pasar<br/>(per segmen)"] --> DS["Desain pengalaman<br/>+ customer journey"]
    DS --> PK["Paket"]
    PK --> IT["Itinerary<br/>(+ stakeholder)"]
    PK --> FIN["Biaya, skenario harga,<br/>kampanye"]
    PK --> OPS["Service blueprint,<br/>SOP, risiko"]
    FIN --> RD{"Cek kesiapan<br/>(ReadinessService)"}
    OPS --> RD
    IT --> RD
    RD -->|"lolos"| SUB["Boleh diajukan review"]
    RD -->|"belum"| FIX["Perbaiki dulu"]
```

`ReadinessService` memeriksa angka-angka penting, antara lain margin minimal, rasio BEP, ROI minimal, utilisasi kapasitas, skor risiko residual, bukti SOP, dan jumlah minimal responden pilot sebelum launch. Batas-batas ini bisa diatur admin di menu **Parameter**.

### 5c. Uji pasar dengan token responden

```mermaid
sequenceDiagram
    actor D as Developer
    participant APP as TourDev
    actor R as Responden
    actor E as Evaluator

    E->>APP: Setujui pilot
    D->>APP: Buka uji pasar (market test)
    D->>APP: Buat token, unduh CSV
    D-->>R: Bagikan token
    R->>APP: Buka /respond lalu masukkan token
    R->>APP: Isi dan kirim kuesioner
    APP->>APP: Simpan feedback_responses & feedback_answers
    D->>APP: Lihat analitik + benchmark
    D->>APP: Catat aksi perbaikan
    D->>APP: Ajukan review launch
    E->>APP: Putuskan approved / revision_required
```

## 6. Struktur database (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "dimiliki"
    DESTINATIONS ||--o{ STAKEHOLDERS : "punya mitra"
    DESTINATIONS ||--o{ PRODUCTS : "lokasi"
    USERS ||--o{ PRODUCTS : "pemilik"
    PRODUCTS ||--o{ PRODUCT_MEMBERS : "tim"
    PRODUCTS ||--o{ PRODUCT_VERSIONS : "versi"
    PRODUCT_VERSIONS ||--o{ MARKET_ANALYSES : "analisis"
    SEGMENTS ||--o{ MARKET_ANALYSES : "segmen"
    PRODUCT_VERSIONS ||--o| PRODUCT_DESIGNS : "desain"
    PRODUCT_VERSIONS ||--o{ PACKAGES : "paket"
    PACKAGES ||--o{ ITINERARY_ITEMS : "itinerary"
    PACKAGES ||--o{ COST_ITEMS : "biaya"
    PACKAGES ||--o{ PRICING_SCENARIOS : "harga"
    PACKAGES ||--o{ CAMPAIGNS : "promosi"
    PACKAGES ||--o{ SERVICE_STEPS : "blueprint"
    PACKAGES ||--o{ SOP_ITEMS : "SOP"
    PACKAGES ||--o{ RISKS : "risiko"
    PACKAGES ||--o{ READINESS_CHECKS : "cek kesiapan"
    PACKAGES ||--o{ MARKET_TESTS : "uji pasar"
    MARKET_TESTS ||--o{ TEST_TOKENS : "token"
    MARKET_TESTS ||--o{ FEEDBACK_RESPONSES : "jawaban"
    FEEDBACK_RESPONSES ||--o{ FEEDBACK_ANSWERS : "per pertanyaan"
    PRODUCT_VERSIONS ||--o{ REVIEWS : "dinilai"
    PRODUCT_VERSIONS ||--o{ BENCHMARKS : "pembanding"
    PRODUCT_VERSIONS ||--o{ IMPROVEMENT_ACTIONS : "perbaikan"
    USERS ||--o{ AUDIT_LOGS : "aktivitas"

    PRODUCT_VERSIONS {
        int product_id FK
        int version_no
        string status "draft, pilot_submitted, ... approved"
    }
    SOP_ITEMS {
        int package_id FK
        string status "pending, completed, verified"
    }
    RISKS {
        int package_id FK
        string status "open, mitigated, accepted"
    }
    MARKET_TESTS {
        int package_id FK
        string status "draft, open, closed"
    }
    IMPROVEMENT_ACTIONS {
        int version_id FK
        string status "open, in_progress, done"
    }
```

## 7. Di mana mencari kodenya?

| Kalau ingin mengubah... | Buka file ini |
|---|---|
| Alamat URL | `routes/web.php` |
| Hampir semua fitur produk (pasar s.d. review) | `app/Http/Controllers/ProductController.php` |
| Halaman responden token | `app/Http/Controllers/RespondentController.php` |
| Rumus biaya, harga, BEP, ROI | `app/Services/FinanceCalculatorService.php` |
| Syarat kesiapan pilot/launch | `app/Services/ReadinessService.php` |
| Analitik hasil uji pasar | `app/Services/TestingAnalyticsService.php` |
| Ekspor PDF/XLSX | `app/Services/ReportExportService.php` |
| Struktur tabel | `database/migrations/` |

Desain sistem versi draw.io ada di [`docs/TourDev_System_Design.drawio`](./TourDev_System_Design.drawio). Buka di [app.diagrams.net](https://app.diagrams.net).

## 8. Menjalankan di komputer sendiri

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```
