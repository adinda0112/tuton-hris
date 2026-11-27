# TUTON HRIS

Aplikasi internal CV TUTON untuk seluruh bagian perusahaan distribusi consumer goods. Targetnya satu aplikasi PWA dengan database MySQL terpusat, mode office, employee mobile, dan tablet kiosk terdaftar.

## Organisasi dan akses

Bagian awal mengikuti pengelompokan sementara dari brief. Manajemen mencakup Direktur. Sales mencakup Supervisor dan Sales. Administrasi mencakup Koor. Admin dan Admin. Perpajakan mencakup Pajak. Gudang mencakup Koor. Gudang dan Gudang. Dropping mencakup Koor. Dropping dan Dropping.

Akun terpisah dari data karyawan. Owner dan office mengelola data organisasi. Employee mengakses data pribadi. Tablet hanya menjalankan absensi. Office membutuhkan izin penggajian eksplisit. Akses payroll owner memerlukan keputusan perusahaan.

## Akun internal dan profil karyawan

Owner mengelola role, status akun, dan izin payroll office. Office dapat mengelola akun employee. Sistem melindungi akun owner aktif terakhir. Setiap akun employee baru harus dikaitkan dengan satu karyawan. Hubungan pada users.employee_id bersifat opsional dan unik agar karyawan dapat terdaftar tanpa akun dan akun lama dapat dikaitkan kemudian.

Penonaktifan akun atau karyawan mencabut sesi dan mempertahankan data. Modul absensi berikutnya harus memeriksa status karyawan, termasuk pada kiosk. Sandi sementara wajib diganti sebelum dashboard terbuka. Audit log mencatat pelaku, aktivitas, target, serta waktu. Profil employee memisahkan nama dan email akun yang dapat diubah sendiri dari data resmi perusahaan yang dikelola office.

## Perencanaan kerja

Lokasi dan shift dikelola owner atau office. Pengaturan perusahaan dan peninjauan audit log tersedia untuk owner. Lokasi mempunyai kategori dan parameter validasi opsional. Aplikasi belum mengambil atau melacak lokasi perangkat.

Jadwal disimpan per karyawan per tanggal WIB. Penugasan dapat mencakup individu, bagian, atau jabatan, maksimal 31 hari dan 200 karyawan aktif per operasi. Jenis hari eksplisit mengungguli default perusahaan. Shift yang dipilih mengungguli shift default. Toleransi diambil dari shift. Snapshot waktu, toleransi, dan label lokasi melindungi penugasan lama dari perubahan master. Penggantian menyimpan revisi. Jam lintas tengah malam menggunakan tanggal akhir untuk pemeriksaan benturan.

Reguler 08.00–17.00 WIB, istirahat 60 menit, toleransi 15 menit, dan Senin–Sabtu adalah data demonstrasi yang dapat diubah. Tanpa penugasan eksplisit, employee melihat jadwal belum ditugaskan. Metode HP/tablet dan validasi lokasi masih konfigurasi rencana.

## Tahap lanjutan

- Gunakan asumsi uji 08.00–17.00 WIB, toleransi 15 menit, Senin–Sabtu, zona Asia/Jakarta. Simpan aturan kerja di database sebelum digunakan sebagai kebijakan.
- Catat absensi memakai waktu server, cegah absensi ganda, dan audit koreksi manual.
- Evaluasi verifikasi wajah 1:1, liveness, replay, HTTPS, kompatibilitas kamera, dan jalur manual. Gunakan simulasi berlabel pada pengembangan awal. Biometrik asli membutuhkan persetujuan, dasar pemrosesan, retensi, dan evaluasi keamanan.
- Tambahkan absensi mobile dan kiosk, izin/sakit/cuti/lembur, payroll bulanan dengan review dan persetujuan, laporan Excel/PDF, PWA, QA, dan dokumentasi deployment.
- Simpan pengaturan payroll dan komponen gaji sebagai konfigurasi setelah dikonfirmasi perusahaan. Batasi akses slip dan data gaji di backend.

## Fondasi absensi

Monitoring office dan riwayat employee memakai penugasan jadwal sebagai dasar status. Timestamp aktual tersimpan sebagai UTC dan ditampilkan dalam WIB. Koreksi manual memerlukan persetujuan owner yang berbeda dari pengaju dan menyimpan jejak perubahan. Absensi mandiri menunggu verifikator identitas yang sah. Rancangan, aturan, demo, serta langkah HTTPS terdapat di ATTENDANCE_ARCHITECTURE.md.


## Kamera dan fondasi biometrik
Halaman /local/camera menyediakan preview reusable untuk owner/office local/testing. /office/biometrics mengelola permohonan/pencabutan metadata. Tiga tabel baru memisahkan enrollment, template terenkripsi, dan transaksi. Tidak ada pengumpulan wajah atau aktivasi nyata. Evaluasi model, HTTPS, privasi dan rancangan transaksi terdapat pada HTTPS_CAMERA_SETUP.md, FACE_VERIFICATION_EVALUATION.md, BIOMETRIC_ARCHITECTURE.md dan BIOMETRIC_PRIVACY_CHECKLIST.md.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Demo employee dan kiosk dapat mencatat masuk/pulang berlabel SIMULASI. Lihat DEMO_WALKTHROUGH.md.

## Pengajuan kerja
Izin, sakit, cuti dan lembur tersedia pada /office/work-requests dan /employee/work-requests. Lihat LEAVE_OVERTIME_ARCHITECTURE.md untuk otorisasi, saldo, persetujuan, integrasi dan uji manual.

## Penggajian
Lihat PAYROLL_ARCHITECTURE.md dan PAYROLL_CONFIGURATION_GUIDE.md. Akses nominal memerlukan office berizin. Finalisasi hanya pada demo terisolasi, dengan peninjau independen.
