# HTTPS dan kamera lokal
Audit 26 November 2026: Apache httpd-2.4.54 berjalan; virtual host tuton-hris.test memakai port 80 dengan DocumentRoot C:/laragon/www/tuton-hris/public. APP_URL saat audit adalah http://localhost:8000, sesi database. Curl HTTPS gagal SEC_E_NO_CREDENTIALS; ini bukan bukti server HTTPS tersedia atau tidak tersedia. Sertifikat proyek terpercaya belum berhasil diverifikasi. Tidak ada konfigurasi Windows, Laragon, firewall, trust store, atau .env yang diubah.

## Perubahan yang perlu persetujuan
Aktifkan Auto SSL Laragon untuk hostname tuton-hris.test, tinjau sertifikat dan SAN, percayai CA lokal pada perangkat uji yang sah, kemudian reload Apache. Simpan salinan konfigurasi sebelum perubahan. Ini menyentuh konfigurasi di luar workspace dan trust store Windows, sehingga belum dilakukan sesuai instruksi pengguna. Jangan memakai ignore-certificate-errors atau flag insecure origin.

Setelah sertifikat valid, ubah APP_URL=https://tuton-hris.test dan SESSION_SECURE_COOKIE=true. Pertahankan HttpOnly serta SameSite=lax. Jalankan artisan config:clear dengan PHP 8.4. Jangan mengaktifkan secure cookie pada demo HTTP loopback. Build Vite memakai asset dari manifest di origin aplikasi; jangan jalankan HMR HTTP pada halaman HTTPS. Periksa DevTools Network untuk mixed content, termasuk link reset password yang memakai APP_URL.

## Laptop
1. Buka https://tuton-hris.test/login; pastikan tidak ada peringatan sertifikat.
2. Login owner/office, buka /local/camera. Di console baca window.isSecureContext; hasil harus true.
3. Klik Mulai, izinkan kamera saja. Pastikan browser menampilkan indikator kamera.
4. Klik Batal, pindah tab, atau tinggalkan halaman; indikator harus berhenti. Coba menolak izin lalu mengizinkan kembali.
5. Periksa Network: tidak ada gambar/video terkirim. Heartbeat GET /local/camera/health berjalan setiap 15 detik; kegagalan menghentikan preview setelah timeout 5 detik.
6. Loopback 127.0.0.1 pada demo lokal adalah alternatif secure context browser, tetapi bukan validasi HTTPS domain.

## Android dan tablet kantor
Gunakan jaringan privat yang diizinkan, resolusi hostname ke IP laptop, dan sertifikat SAN yang cocok serta CA terpercaya pada perangkat. localhost pada HP menunjuk HP, bukan laptop. Administrator perlu menyetujui perubahan DNS/hosts, kepercayaan CA, dan firewall terbatas untuk perangkat uji. Jangan membuka MySQL atau development server ke internet. Ulangi langkah laptop, putar orientasi, uji kamera depan dan kembali dari aplikasi lain. Pengujian fisik belum dilakukan. Kamera reusable memakai video responsif; audio selalu false. Permissions-Policy camera=(self), microphone=(); halaman dibatasi owner/office local/testing.

Referensi: [Laragon Auto SSL](https://laragon.org/docs/auto-ssl), [MDN getUserMedia](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia).

## Validasi lanjutan
Vhost khusus TUTON telah disiapkan dengan Require local. Lihat docs/HTTPS_CERTIFICATE_APPROVAL.md sebelum melanjutkan. Jangan reload Apache sebelum ACL private key dibatasi. Setelah HTTPS laptop tervalidasi, admin jaringan dapat menyiapkan DNS privat untuk tuton-hris.test, mengarahkan ke IP Wi-Fi laptop (audit 192.168.18.88, dapat berubah), dan meminta persetujuan terpisah untuk membuka TCP 443 hanya dari perangkat uji serta mengubah allowlist Apache. MySQL tidak diperlukan dari klien Android. Siapkan trust yang cocok dengan browser/perangkat secara terpisah. Self-signed leaf untuk laptop mungkin tidak cocok dengan kebijakan trust Android. Jika demikian gunakan PKI internal yang disetujui. Periksa HTTPS, cookie, CSRF, login/logout, aset, Network dan window.isSecureContext sebelum uji kamera portrait dan landscape.

## Setelah persetujuan sertifikat
Aktifkan vhost dan validasi domain terlebih dahulu. Di laptop, masuk pada https://tuton-hris.test/login sebagai owner atau office, lalu buka https://tuton-hris.test/local/camera. Klik Mulai, konfirmasi izin kamera, cek preview dan indikator browser, lalu klik Hentikan atau pindah tab. Ulangi dengan izin ditolak dan kemudian aktifkan izin situs untuk mencoba lagi. Halaman hanya menampilkan preview dan tidak menyimpan frame. Untuk Android dan tablet, ikuti bagian jaringan lokal dan uji kedua orientasi setelah DNS, trust dan akses LAN masing-masing mendapat persetujuan.

## HTTPS aktif pada laptop Lenovo
Impor sertifikat yang disetujui terverifikasi dan curl serta Chrome membuka https://tuton-hris.test/login tanpa bypass. APP_URL memakai HTTPS dan cookie sesi memakai Secure, HttpOnly serta SameSite=Lax. Chrome menunjukkan secure context dan Camera API tersedia. CSS/JS login memakai HTTPS, tanpa error jaringan aplikasi pada halaman tersebut. POST tanpa CSRF ditolak 419.
Masuk dengan akun owner atau office, buka /local/camera, tekan Mulai, dan izinkan akses kamera. Periksa preview dan indikator kamera, tekan Hentikan, lalu ulangi dengan pindah tab. Untuk mencoba penolakan izin, gunakan pengaturan situs browser dan kembalikan izin setelah tes. Tidak ada pengambilan atau penyimpanan frame. Android dan tablet memerlukan konfigurasi DNS, trust dan akses LAN tersendiri sebagaimana bagian sebelumnya.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Kamera fisik masih membutuhkan uji manual. Preview tersedia di https://tuton-hris.test/local/camera untuk owner/office.
# Hasil manual laptop — 27 November 2026

Pengguna mengonfirmasi HTTPS terbuka tanpa peringatan sertifikat; halaman preview, tombol Mulai, dialog izin, preview video, tombol Hentikan, padamnya indikator kamera, dan penghentian stream saat meninggalkan halaman seluruhnya lulus pada laptop fisik. Tidak ada klaim pengambilan/penyimpanan gambar. Hasil ini tidak membuktikan verifikasi identitas, akurasi model, PAD/liveness, atau keamanan absensi biometrik.
