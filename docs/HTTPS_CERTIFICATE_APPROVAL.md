# Usulan persetujuan sertifikat lokal TUTON
Sertifikat dibuat pada mesin ini dengan C:/laragon/bin/git/usr/bin/openssl.exe (OpenSSL 1.1.1q bawaan instalasi Laragon), mengikuti struktur template lokal Laragon dan membatasi SAN ke tuton-hris.test. Bukan sertifikat yang diunduh, bukan CA eksternal, dan bukan hasil tombol Auto SSL Laragon. Tool lokal lama ini hanya dipakai offline untuk persiapan; pembaruan runtime perlu ditinjau terpisah.

## Konfigurasi yang sudah disiapkan
C:/laragon/etc/apache2/sites-enabled/tuton-hris-https.conf: vhost *:443, hostname tuton-hris.test, document root C:/laragon/www/tuton-hris/public, TLS 1.2/1.3, Require local. Syntax Apache lulus. Konfigurasi global dan vhost HTTP proyek lain tidak diubah. Belum reload Apache, trust store belum diubah, .env belum diubah.

## Sertifikat untuk ditinjau
- Path: C:/laragon/etc/ssl/tuton-hris-local/tuton-hris.crt
- Private key: folder yang sama, tuton-hris.key; tidak disalin ke repo atau ditampilkan.
- Subject dan issuer: O=TUTON HRIS Local Development; OU=Generated locally with Laragon bundled OpenSSL; CN=tuton-hris.test.
- Self-signed, RSA 3072, SHA-256, CA:FALSE, extended key usage serverAuth.
- SAN: DNS:tuton-hris.test saja; bukan wildcard atau IP LAN.
- Berlaku 26 November 2026 pukul 13:50:10 WIB sampai 24 Februari 2027 pukul 13:50:10 WIB.
- SHA-256: 43:C5:9C:68:7D:93:66:3E:C6:E2:A8:A9:6F:21:F6:94:A8:DE:22:06:BA:A5:F0:29:80:FD:99:62:BE:79:5D:28
- Thumbprint SHA-1 (identifier Windows): 4EDD5670C04831F07640547D27D6CBC5E099A66D

## Tindakan yang memerlukan persetujuan spesifik
Impor tepat sertifikat di atas ke Cert:/CurrentUser/Root (Trusted Root Certification Authorities pengguna Windows saat ini), bukan LocalMachine. Ini mengubah kepercayaan TLS aplikasi yang memakai trust store pengguna tersebut. Sertifikat hanya menyatakan hostname TUTON; tidak membuat hostname Laragon lain otomatis terpercaya. Private key harus tetap dibatasi dan tidak dibagikan. Tidak ada sertifikat lain yang dihapus. Tidak ada Defender/firewall/UAC/browser security yang dimatikan. Jika tindakan apa pun meminta administrator, hentikan dan minta persetujuan baru.

Setelah persetujuan: reload Apache melalui Laragon tanpa elevasi bila tersedia, verifikasi HTTPS tanpa bypass, lalu ubah APP_URL dan secure session cookie jika hasilnya benar. Belum menyetujui akses LAN: Require local tetap membatasi perangkat lain.

## Rollback
Hapus hanya sertifikat yang baru diimpor dan hanya jika thumbprint tepat 4EDD5670C04831F07640547D27D6CBC5E099A66D pada CurrentUser/Root; jangan menyentuh sertifikat lain. Nonaktifkan vhost baru dengan mengganti ekstensi .conf menjadi .disabled dan reload Apache. Kembalikan APP_URL dan SESSION_SECURE_COOKIE ke nilai sebelum perubahan bila keduanya sudah diubah. Berkas kunci tidak perlu dihapus untuk rollback konfigurasi. Tidak ada perubahan firewall/DNS untuk dipulihkan.

## Status izin private key
ACL bawaan masih mengizinkan grup pengguna Windows membaca kunci. Perubahan ACL ditolak peninjauan otomatis karena batas penggunaan, sehingga vhost tidak boleh diaktifkan dahulu. Persetujuan sertifikat tidak menggantikan pembatasan ACL. Setelah ACL diverifikasi, lanjutkan validasi tanpa bypass.

## Pemeriksaan terbaru
Pada 26 November 2026, SHA-256 sesuai catatan di atas, SAN hanya DNS:tuton-hris.test, Basic Constraints kritis CA:FALSE, EKU TLS Web Server Authentication, dan modulus RSA sertifikat cocok dengan private key. ACL lama folder dan kunci masih mewarisi akses pengguna umum. ACL sekarang hanya memuat Lenovo, SYSTEM, dan Administrators. File berhasil dibuka untuk baca dengan akun Lenovo yang menjalankan kedua proses Apache. Folder TLS proyek lain tidak disentuh. Cadangan ACL ada di %LOCALAPPDATA%\TutonHris-TlsAcl-v1.json pada akun Lenovo.

Dari workspace dan akun Lenovo jalankan `& .\docs\tuton-tls-acl.ps1 -Rollback` untuk memulihkan ACL lama. Sebelum rollback ACL, nonaktifkan vhost dan reload Apache jika sebelumnya telah diaktifkan. Perlakuan ACL ini tidak membuktikan kunci belum pernah diakses saat izin lama berlaku. Untuk pemakaian di luar uji lokal, terbitkan pasangan baru setelah ACL dikunci.

Impor CurrentUser Root dan reload belum dilakukan. Fingerprint di atas merupakan identitas yang dimintakan persetujuan.

Impor ulang selesai dengan thumbprint yang disetujui pada CurrentUser Root Lenovo. Apache berjalan dengan virtual host TUTON aktif. Rollback sebelumnya telah diselesaikan dan bukan status saat ini. Cara memulihkan bila diperlukan tetap menggunakan vhost khusus TUTON dan thumbprint persis yang tercantum di atas.
