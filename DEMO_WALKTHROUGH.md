# Demo absensi TUTON HRIS

1. Jalankan Laravel pada loopback dengan database SQLite khusus dan seeder sintetis sesuai ATTENDANCE_ARCHITECTURE.md. Sebelum memulai server, set path Python dan model sesuai VISION_DEMO_SETUP.md. Gunakan satu browser terpisah untuk kiosk atau keluar dahulu dari akun pribadi.
2. Masuk sebagai owner sintetis. Gunakan lokasi Gudang Simulasi dan shift Reguler atau buat penugasan untuk tanggal serta jam WIB yang sedang berjalan. Seeder menyediakan DEMO-001 dengan akun dan DEMO-007 tanpa akun. Pastikan lokasi pada jadwal sama dengan lokasi perangkat.
3. Buka /office/biometrics. Pilih karyawan dan ajukan registrasi bila diperlukan. Pada /office/vision-fixture pilih Registrasi dan jalankan fixture. Hasil menunjukkan pemrosesan model. Status enrollment operasional tetap terpisah.
4. Masuk sebagai employee dan buka /employee/vision-fixture. Jalankan fixture, lalu gunakan Simulasi masuk. Lihat jam WIB yang dikonfirmasi dan catatan pada Riwayat. Ulangi dengan Simulasi pulang. Preview kamera opsional dan tidak mengirim gambar.
5. Sebagai owner, gunakan /office/kiosks untuk membuat perangkat di lokasi simulasi. Keluar, buka /kiosk/pair, dan masukkan kode serta kredensial perangkat. Isi DEMO-007, pilih Masuk, dan jalankan fixture. Isi ulang ID serta aksi setelah halaman kembali, kemudian pilih Catat absensi SIMULASI. Ulangi dengan Pulang. Kiosk menghapus state browser setelah navigasi dan tidak menampilkan nama karyawan.
6. Sebagai owner buka /office/attendance untuk memeriksa catatan. Detail penugasan menampilkan sumber SIMULASI dan event masuk/pulang. Pengujian tidak membuat bukti verifikasi biometrik.
7. Hentikan server demo dengan Ctrl+C. Tutup shell untuk membuang variabel demo. Simpan database sintetis terpisah dari database operasional.

Untuk perangkat fisik mulai dari HTTPS_CAMERA_SETUP.md. Android memerlukan hostname dan trust yang sesuai. Preview meminta izin kamera saja. Catat hasil preview terpisah dari hasil mock. Untuk penggunaan operasional gunakan prosedur koreksi yang sudah diaudit sampai akurasi, PAD, privasi, dan konsumsi bukti sekali pakai dapat divalidasi.

## Pengajuan kerja
Izin, sakit, cuti dan lembur tersedia pada /office/work-requests dan /employee/work-requests. Lihat LEAVE_OVERTIME_ARCHITECTURE.md untuk otorisasi, saldo, persetujuan, integrasi dan uji manual.

## Penggajian
Lihat PAYROLL_ARCHITECTURE.md dan PAYROLL_CONFIGURATION_GUIDE.md. Akses nominal memerlukan office berizin. Finalisasi hanya pada demo terisolasi, dengan peninjau independen.
