# TUTON HRIS

TUTON HRIS adalah aplikasi internal CV TUTON untuk pengelolaan organisasi, akun karyawan, jadwal, kehadiran, pengajuan kerja, payroll terbatas, pelaporan, audit, dan pengalaman PWA. Aplikasi dirancang untuk mode office, employee mobile, dan tablet kiosk terdaftar.

## Fitur utama

- Dashboard office dan employee yang responsif.
- Master bagian, jabatan, karyawan, lokasi kerja, shift, dan jadwal WIB.
- Akun internal dengan role owner, office, employee, status aktif, reset password, dan audit log.
- Monitoring kehadiran, riwayat, koreksi dengan reviewer terpisah, dan demo terisolasi.
- Pengajuan izin, sakit, cuti, lembur, saldo, keputusan, dan lampiran privat.
- Payroll dengan izin eksplisit, snapshot, review independen, PDF/CSV, dan finalisasi demo saja.
- Laporan kehadiran XLSX/CSV/PDF, filter organisasi, dan PWA dengan fallback offline generik.
- Fondasi kiosk dan biometrik yang tetap terkunci sampai validasi identitas, PAD, keamanan, dan privasi selesai.

## Technology stack

- PHP 8.4, Laravel 12, Breeze, Blade
- Tailwind CSS, Alpine.js, Vite
- MySQL untuk lingkungan aplikasi; SQLite in-memory/terisolasi untuk pengujian dan demo
- Dompdf untuk dokumen PDF
- Python/OpenCV hanya untuk proof of concept fixture sintetis terisolasi

## Prasyarat

- PHP 8.4 beserta extension yang dibutuhkan Laravel
- Composer
- Node.js 22 atau versi LTS yang kompatibel dan npm
- MySQL 8 untuk instalasi aplikasi, atau SQLite untuk pengujian
- HTTPS terpercaya untuk preview kamera pada perangkat

## Instalasi lokal

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Isi koneksi database pada `.env` lokal. Jangan commit `.env`, `APP_KEY`, password database, credential kiosk, certificate/private key, data payroll, atau data biometrik.

Lanjutkan dengan migration maju:

```powershell
php artisan migrate
npm run build
php artisan serve
```

Pada Laragon, gunakan PHP 8.4 dan arahkan document root virtual host ke folder `public`. Panduan HTTPS dan kamera tersedia di [HTTPS_CAMERA_SETUP.md](HTTPS_CAMERA_SETUP.md).

## Pengujian

```powershell
php artisan test
node --test tests/js/*.test.mjs
npm run build
```

Pengujian MySQL harus memakai database testing terpisah. Jangan menjalankan `migrate:fresh` pada database utama.

## Demo terisolasi

Demo hanya boleh memakai SQLite terpisah, data sintetis, environment lokal/testing, dan opt-in eksplisit. Atur password demo melalui environment lokal—jangan menuliskannya dalam source atau command history yang dibagikan.

```powershell
$env:TUTON_ATTENDANCE_DEMO='true'
$env:TUTON_DEMO_PASSWORD='<password-lokal-minimal-16-karakter>'
php artisan migrate
php artisan db:seed --class=AttendanceDemoSeeder
php artisan db:seed --class=PayrollDemoSeeder
```

Lihat [DEMO_WALKTHROUGH.md](DEMO_WALKTHROUGH.md), [VISION_DEMO_SETUP.md](VISION_DEMO_SETUP.md), dan [OWNER_DEMO_GUIDE.md](OWNER_DEMO_GUIDE.md). Jangan gunakan data karyawan, wajah, atau nominal gaji asli.

## Status keamanan dan produksi

- Preview kamera fisik laptop melalui HTTPS lulus pada 27 November 2026. Ini hanya membuktikan akses dan penghentian kamera, bukan verifikasi identitas.
- Absensi biometrik produksi tetap terkunci. Threshold, FAR/FRR, PAD/liveness, dataset berizin, privasi, dan integrasi atomik belum diterima.
- Finalisasi payroll operasional tetap terkunci. Finalisasi yang tersedia hanya untuk demo terisolasi.
- Model YuNet/SFace tidak disertakan. Versi, sumber, lisensi, ukuran, dan SHA-256 terdokumentasi di [FACE_VERIFICATION_EVALUATION.md](FACE_VERIFICATION_EVALUATION.md).
- Repository tidak boleh memuat private key HTTPS, template biometrik, lampiran pribadi, database, backup, atau export payroll privat.

## Dokumentasi

- [PROJECT_CONTEXT.md](PROJECT_CONTEXT.md) — konteks produk dan aturan domain
- [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md) — progres dan bukti pengujian
- [FINAL_INTEGRATION_REPORT.md](FINAL_INTEGRATION_REPORT.md) — hasil integrasi terakhir
- [ATTENDANCE_ARCHITECTURE.md](ATTENDANCE_ARCHITECTURE.md) — arsitektur kehadiran
- [BIOMETRIC_ARCHITECTURE.md](BIOMETRIC_ARCHITECTURE.md) — fondasi biometrik yang terkunci
- [PAYROLL_ARCHITECTURE.md](PAYROLL_ARCHITECTURE.md) — aturan payroll
- [SECURITY_AUDIT_REPORT.md](SECURITY_AUDIT_REPORT.md) — audit keamanan
- [PRODUCTION_READINESS_CHECKLIST.md](PRODUCTION_READINESS_CHECKLIST.md) — blocker produksi

## Catatan checkpoint

Checkpoint ini adalah MVP sebelum milestone validasi biometrik. Belum ada deployment atau klaim siap produksi.
