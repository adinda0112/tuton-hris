# Kiosk TUTON HRIS

Owner membuka /office/kiosks, memilih lokasi aktif, mendaftarkan kode unik dan kredensial acak 32–72 karakter ASCII, serta dapat mencabut atau menerbitkan ulang kredensial. Tabel kiosk_devices menyimpan nama, kode, FK lokasi dan petugas, hash tersembunyi, versi kredensial, status, registrasi, pencabutan dan aktivitas terakhir. Audit menyimpan pelaku dan ID perangkat. Simpan kredensial di password manager.

Untuk demo, jalankan SQLite sintetis sesuai ATTENDANCE_ARCHITECTURE.md, daftar perangkat pada database demo, keluar dari akun owner dan buka /kiosk/pair. Pairing dibatasi lima percobaan per menit dan menggunakan CSRF. Demo hanya di local/testing dengan opt-in database sintetis, melalui HTTPS atau loopback lokal. Sesi perangkat terpisah dari identitas web, berumur maksimum delapan jam dan diperiksa ulang pada setiap request. Pencabutan, rotasi atau lokasi nonaktif menolak akses sesi. Heartbeat memperbarui aktivitas yang benar-benar diterima server.

Preview tidak memberikan akses office, payroll, akun, daftar karyawan, pengaturan atau template. ID sintetis dan pilihan aksi hanya berada di memori browser, dibersihkan ketika batal, tab ditinggalkan, heartbeat gagal atau tidak ada interaksi 60 detik. Area kamera berhenti saat state dibersihkan. Tidak ada endpoint pencatatan.

Integrasi berikutnya memerlukan verifikasi 1:1 tepercaya dan PAD, binding bukti sekali pakai ke perangkat, versi kredensial, karyawan, jadwal, aksi dan kedaluwarsa. Validasi bukti dan perubahan kehadiran harus atomik melalui AttendanceService. Sebelum pilot, tetapkan distribusi kredensial, perangkat terkelola, prosedur pencabutan perangkat hilang dan isolasi jaringan.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Pencatatan demo menggunakan ID sintetis dan jadwal di lokasi yang sama. Perangkat diperiksa ulang sebelum penyimpanan. Lihat DEMO_WALKTHROUGH.md.
# Pembaruan Final Integration — 27 November 2026

Health check pertama kini menjadi gate tombol transaksi. Ini mencegah input ID/aksi dipakai sebelum sesi perangkat terverifikasi dan mencegah heartbeat mereset state saat form sedang disubmit. Regression JavaScript lulus. Bukti 10 siklus browser independen belum selesai dan tetap menjadi acceptance terbuka.
