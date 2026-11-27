# Aturan pengembangan TUTON HRIS

- Lanjutkan proyek Laravel 12 dengan Blade, Tailwind, Vite, dan Breeze. Gunakan PHP 8.4 dari Laragon.
- Terapkan otorisasi di backend. Pisahkan jabatan organisasi, role aplikasi, izin penggajian, dan identitas kiosk.
- Gunakan pengujian SQLite dalam memori dan data sintetis. Lindungi kredensial, data pribadi, penggajian, dan biometrik.
- Gunakan migration maju yang aman. Minta persetujuan sebelum menghapus data, menjalankan migration destruktif, melakukan push, atau deployment.
- Perbarui DEVELOPMENT_PROGRESS.md setelah setiap milestone. Tinjau validasi, otorisasi, pengujian, dan build sebelum menutup milestone.

- Ikuti DESIGN_SYSTEM.md untuk UI. Pakai token dan komponen Blade bersama, status berbasis teks, dan navigasi yang hanya membuka fitur yang tersedia.
- Simpan penugasan jadwal sebagai snapshot WIB, gunakan transaksi untuk penugasan massal serta revisi, dan pertahankan audit log tanpa data sensitif.

- Gunakan AttendanceService sebagai jalur perubahan catatan kehadiran. Verifikasi harus diputuskan di server, review koreksi harus terpisah dari pengaju, dan demo hanya memakai SQLite berlabel dengan data sintetis.


- Kamera hanya preview atas tindakan pengguna, tanpa audio/upload; halaman uji local/testing dengan otorisasi office. Enrollment hanya metadata pending/revoked. Aktivasi, provider wajah dan endpoint punch tetap terkunci sampai evaluasi dan privasi disetujui.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Pencatatan simulasi hanya menggunakan AttendanceService dengan penjagaan AttendanceDemo. Hasil fixture tidak boleh dipakai sebagai bukti.

## Pengajuan kerja
Izin, sakit, cuti dan lembur tersedia pada /office/work-requests dan /employee/work-requests. Lihat LEAVE_OVERTIME_ARCHITECTURE.md untuk otorisasi, saldo, persetujuan, integrasi dan uji manual.

## Penggajian
Lihat PAYROLL_ARCHITECTURE.md dan PAYROLL_CONFIGURATION_GUIDE.md. Akses nominal memerlukan office berizin. Finalisasi hanya pada demo terisolasi, dengan peninjau independen.
