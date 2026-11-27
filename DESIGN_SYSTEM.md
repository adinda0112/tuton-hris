# TUTON HRIS · Design system

## Fondasi

Token pusat berada pada resources/css/app.css. Gunakan Primary #2563EB, Primary Hover #1D4ED8, Sidebar Navy #0F172A, Background #F8FAFC, Surface #FFFFFF, Secondary Surface #F1F5F9, Border #E2E8F0, Text #0F172A, Muted #64748B, Success #059669, Warning #D97706, Danger #DC2626 dan Info #0284C7. Pilih warna teks yang lebih gelap untuk label pada latar status. Selalu sertakan teks status.

Gunakan Inter dengan fallback system-ui dan sans-serif. Judul halaman 24–30 px, judul bagian 16 px, isi 14–16 px, dan label sekunder minimal 12 px. Spacing kelipatan 4 px, gap umum 12–16 px, padding panel 16–24 px. Gunakan radius 6 px untuk kontrol, radius panel sekitar 10 px, dan bayangan halus.

## Komponen

- Gunakan btn dan varian primary, secondary, outline, ghost, serta danger. Satu aksi utama per konteks.
- Gunakan label yang terhubung dengan input, select, textarea, atau date picker. Sesuai kebutuhan, jelaskan format dan tanda wajib. Tampilkan error di bawah field atau di ringkasan form.
- Gunakan toolbar untuk pencarian dan filter, table-surface untuk area scroll tabel, status-badge dengan label, dan office.pagination untuk navigasi halaman.
- Gunakan panel dan form-panel untuk grup konten. Breadcrumb dan judul halaman berada di office-layout.
- Gunakan page-feedback untuk sukses dan error. Gunakan pernyataan konfirmasi eksplisit untuk perubahan penting. Gunakan native dialog untuk drawer; pertahankan dialog dan dropdown agar dapat digunakan dari keyboard.
- Tampilkan empty state sesuai konteks, misalnya pencarian tanpa hasil atau jadwal yang belum ditugaskan. Tampilkan ajakan hanya jika tersedia tindakan yang relevan. Saat login sedang dikirim, tombol berubah status dan terkunci untuk mencegah pengiriman ulang.
- Gunakan komponen SVG hr-icon dengan garis 1,65 dan kanvas 24×24. Ikon yang mendampingi teks adalah dekoratif. Ikon tombol tunggal memerlukan nama yang dapat dibaca teknologi bantu. Wordmark sementara memakai nama aplikasi, nama perusahaan, dan monogram T.

## Layout

Office memakai sidebar sticky pada desktop mulai 1024 px. Tombol di topbar merapatkan sidebar. Pada tablet dan HP, tombol membuka drawer native dengan backdrop. Gunakan akun berinisial dan menu profil/keluar di topbar.

Employee memakai header singkat dan navigasi bawah di HP. Utamakan ringkasan jadwal dan agenda. Tampilkan layanan dalam pengembangan sebagai teks. Pada tablet/desktop, navigasi berada di bawah header. Jadwal office memakai kalender bulanan mulai 768 px, dengan agenda sebagai alternatif.

Kiosk berikutnya dapat memakai layar penuh dengan satu tugas per langkah, tombol sentuh minimal 48 px, label status yang jelas, dan tanpa navigasi administrasi. Hindari penggunaan warna sebagai satu-satunya indikator.

## Responsivitas

Target lebar QA 360, 390, 768, 1024, 1280 dan 1440 px. Batasi overflow tabel pada pembungkus tabel, izinkan judul dan nama panjang membungkus, gunakan focus ring, dan hormati reduced motion. Gunakan judul, landmark, label form, serta status teks yang dapat dipahami tanpa melihat ikon.

## Penyempurnaan absensi

Panel autentikasi memakai ilustrasi garis orisinal yang menggambarkan operasi distribusi dan kontrol tampil sandi di dalam bidang input. Office menampilkan satu aksi monitoring utama, ringkasan operasional, dan aktivitas aktual. Employee menempatkan kartu absensi dan jam WIB sebelum informasi identitas. Navigasi bawah memuat Beranda, Absensi, Riwayat, dan Profil.

Status kehadiran menggunakan label utama dan indikator terpisah untuk terlambat atau pulang lebih awal. Pemantauan dan riwayat memakai kalender/periode serta agenda yang tetap terbaca di layar kecil. Tindakan mandiri yang belum aktif harus tampil nonaktif dengan penjelasan dan jalur koreksi yang tersedia. Banner SIMULASI digunakan pada seluruh halaman office dan employee ketika database demo terisolasi terdeteksi.


## Kamera dan polish
Preview kamera memakai frame netral, status teks, tombol mulai/coba lagi dan batal minimal 48 px; tanpa animasi atau skor verifikasi palsu. Monitoring menyimpan filter organisasi dalam disclosure Filter lanjutan, reset dan jumlah hasil. Terlambat adalah bagian dari hadir. Kalender memiliki navigasi bulan dan label Hari ini. Employee melihat status enrollment dan scan nonaktif. Status koreksi pending amber, approved hijau, rejected merah dengan label teks.

## Demo end-to-end
Pisahkan tombol uji fixture dan pencatatan SIMULASI. Konfirmasi mencantumkan jam WIB dari catatan aktual.

## Pengajuan kerja
Izin, sakit, cuti dan lembur tersedia pada /office/work-requests dan /employee/work-requests. Lihat LEAVE_OVERTIME_ARCHITECTURE.md untuk otorisasi, saldo, persetujuan, integrasi dan uji manual.

## Penggajian
Lihat PAYROLL_ARCHITECTURE.md dan PAYROLL_CONFIGURATION_GUIDE.md. Akses nominal memerlukan office berizin. Finalisasi hanya pada demo terisolasi, dengan peninjau independen.

## Penyempurnaan produk
Dashboard payroll menampilkan ringkasan periode aktual dan nama status Indonesia. Form pengajuan hanya menampilkan jam saat jenis lembur dipilih. Pusat laporan memakai tampilan KPI, label satuan, dan tabel atau daftar dengan filter yang sama seperti ekspor.
# Final UI acceptance — 27 November 2026

Dashboard analitik memakai maksimum empat KPI utama; status utama dipisahkan dari atribut yang dapat beririsan. Form panjang memakai halaman khusus, filter sekunder memakai `details`, tindakan utama terlihat sebelum riwayat, dan mobile tetap memakai target sentuh minimal 44–48 px. Promosi PWA hanya boleh muncul dari capability browser yang nyata.
