# Fondasi absensi TUTON HRIS

## Data dan waktu

Satu catatan presensi terhubung ke satu penugasan kerja. Foreign key mempertahankan referensi karyawan dan penugasan. Indeks unik menjaga satu catatan per penugasan dan per karyawan per tanggal kerja. Attendance events menyimpan jenis kejadian, sumber, waktu sistem, aktor, metode verifikasi jika ada, serta jam dan sumber sebelum dan sesudah perubahan. Koreksi menautkan penugasan, pengaju dan peninjau. Kolom pending_schedule_id yang nullable dan unik membatasi satu permohonan menunggu per penugasan.

Tanggal kerja mengikuti WIB dan melekat pada tanggal mulai shift. Jadwal lama menyimpan waktu lokal, sedangkan timestamp absensi dan usulan koreksi disimpan sebagai UTC. Tampilan mengonversinya ke WIB. Catatan menyalin awal, akhir, istirahat, dan toleransi penugasan. Perubahan master shift tidak mengubah snapshot tersebut. Penugasan yang sudah mempunyai catatan kehadiran dilindungi dari penggantian.

## Status operasional

- **Belum mulai** berlaku sebelum jam mulai shift. **Belum absen** berlaku setelah mulai dan sebelum akhir shift, jika jam masuk belum ada.
- **Tidak hadir** adalah status tampilan setelah shift berakhir dan jam masuk belum ada. Status dapat berubah setelah koreksi disetujui.
- **Hadir** berarti jam masuk sudah ada. Setelah shift berakhir tanpa jam pulang, status menjadi **Belum lengkap**. Jam pulang menghasilkan **Sudah pulang**.
- **Terlambat** dan **Pulang lebih awal** adalah indikator terpisah. Hari libur tampil dari penugasan. Karyawan tanpa penugasan tidak diklasifikasikan tidak hadir.
- Dashboard office menggunakan tanggal mulai penugasan untuk KPI harian. Dashboard employee dapat menampilkan shift kemarin yang masih berlangsung.

## Masuk dan pulang

AttendanceService mengunci karyawan dan penugasan dalam transaksi. Jalur HP memerlukan employee aktif, akun terkait yang dapat masuk, metode diizinkan, penugasan kerja, dan verifikator server yang mengotorisasi aksi. Verifikator bawaan selalu menolak. Endpoint punch belum diterbitkan. Rule lokasi saat ini memerlukan lokasi aktif ketika masuk dan menolak pencatatan mandiri jika validasi lokasi tambahan diminta.

Masuk diizinkan sejak jadwal mulai hingga sebelum jadwal berakhir. Pulang memerlukan jam masuk, keduanya menggunakan jam server. Pulang dapat diterima hingga empat jam setelah akhir shift untuk penugasan aktif terakhir yang belum memiliki jam pulang. Perpanjangan ini adalah aturan sementara; validitas waktu dihitung dari jadwal. Jam pulang tidak boleh mendahului jam masuk.

Tepat pada batas toleransi belum terlambat. Setelah melewati batas, menit keterlambatan dihitung dari jam mulai shift dan dibulatkan ke atas. Pulang lebih awal dihitung dari selisih akhir jadwal dengan jam pulang. Jam aktual dan istirahat yang direncanakan disimpan terpisah. Durasi efektif, upah, potongan, dan lembur berbayar memerlukan kebijakan tersendiri.

## Koreksi dan kontrol akses

Employee mengajukan dari detail penugasan miliknya. Office dan owner dapat mengajukan untuk karyawan terjadwal, termasuk karyawan tanpa akun. Koreksi mencatat waktu aktual dalam WIB, alasan, keputusan, dan catatan peninjauan. Usulan harus berada dalam batas empat jam sebelum awal atau setelah akhir shift, tidak melampaui waktu sekarang, dan memiliki urutan yang valid.

Gate review-attendance memberi izin review kepada owner. Peninjau wajib berbeda dari pengaju. Permohonan yang sudah final tidak dapat ditinjau kembali. Perubahan jadwal atau catatan sejak pengajuan membuat persetujuan ditolak agar data baru tidak tertimpa. Peninjau dapat menolak permohonan usang. Persetujuan menggunakan sumber manual_correction dan menyimpan nilai sebelum dan sesudah. Audit umum mencatat aktivitas dan identitas target.

## Integrasi mendatang

Kontrak AttendanceVerification menerima karyawan, aktor yang diautentikasi server, aksi, dan kanal. Integrasi berikutnya perlu membatasi bukti pada perangkat atau akun, karyawan, aksi, dan masa berlaku. Hasil verifikasi berasal dari server. Data dari browser tidak dapat menetapkan keberhasilan verifikasi.

Rencana kiosk mencakup registrasi tablet oleh admin, kredensial perangkat tersendiri, izin khusus yang hanya dapat mengajukan absensi, dan pencabutan perangkat. Alur yang direncanakan adalah ID karyawan, verifikasi identitas 1:1, pilih masuk atau pulang, lalu hapus state pengguna saat berhasil, gagal, atau kedaluwarsa. Karyawan tanpa akun tetap dapat diidentifikasi dari master karyawan. Kanal kiosk saat ini ditolak oleh service. Penyiapan biometrik menunggu evaluasi keamanan, perlindungan data, dan persetujuan perusahaan.

## Demo lokal dan pengujian manual

Jalankan dari PowerShell di workspace. Contoh ini memakai file SQLite bernama khusus di direktori sementara dan variabel hanya pada shell tersebut. Gunakan folder uji baru untuk mulai dari data kosong. Jangan menjalankan seeder ini pada database operasional.

```powershell
$php = 'C:/laragon/bin/php/php-8.4.27-1-Win32-vs17-x64/php.exe'
$demo = Join-Path $env:TEMP ('tuton-demo-' + [Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $demo | Out-Null
$env:APP_ENV = 'local'
$env:APP_URL = 'http://127.0.0.1:8175'
$env:APP_CONFIG_CACHE = Join-Path $demo 'config.php'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = Join-Path $demo 'tuton-attendance-demo.sqlite'
$env:DB_URL = 'null'
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'tuton_attendance_demo'
$env:SESSION_SECURE_COOKIE = 'false'
$env:TUTON_ATTENDANCE_DEMO = 'true'
New-Item -ItemType File -Path $env:DB_DATABASE | Out-Null
$secret = Read-Host 'Sandi sintetis demo (16–72 byte)' -AsSecureString
$env:TUTON_DEMO_PASSWORD = [System.Net.NetworkCredential]::new('', $secret).Password
& $php artisan migrate
if ($LASTEXITCODE -ne 0) { throw 'Migrasi demo gagal' }
& $php artisan db:seed --class=AttendanceDemoSeeder
Remove-Item Env:TUTON_DEMO_PASSWORD
if ($LASTEXITCODE -ne 0) { throw 'Seeder demo gagal' }
& $php artisan serve --host=127.0.0.1 --port=8175
```

1. Buka http://127.0.0.1:8175/login dan masuk sebagai employee@demo.tuton.test dengan sandi yang Anda isi. Periksa label SIMULASI.
2. Buka Riwayat, pilih tanggal kemarin, dan buka detail. Periksa jam dan sumber pencatatan. Ajukan koreksi kecil dengan waktu aktual dan alasan sintetis.
3. Keluar. Masuk sebagai owner@demo.tuton.test. Buka Monitoring absensi dan gunakan rentang kemarin sampai hari ini. Buka detail yang menunggu dan setujui atau tolak dengan catatan. Ada juga contoh permohonan dari office@demo.tuton.test.
4. Buka Audit log sebagai owner. Periksa aktivitas koreksi. Akhiri server dengan Ctrl+C dan tutup shell demo.

Seeder menambah contoh dengan kunci tersendiri tanpa menimpa catatan yang sudah ada. Demo menampilkan fixture kehadiran. Absensi mandiri tetap terkunci. Mode ini mensyaratkan environment local atau testing, konfigurasi eksplisit, dan file SQLite khusus.

## HTTPS lokal dan kebutuhan kamera

Pemeriksaan lokal menemukan virtual host proyek di port 80. HTTPS proyek belum terverifikasi. Gunakan fitur Auto SSL dari Laragon jika tersedia. Administrator komputer pengujian dapat membuka menu Apache → SSL → Add laragon.crt to Trust Store, lalu membuka https://tuton-hris.test dan memeriksa bahwa browser menerima sertifikat. Setelah HTTPS berfungsi, sesuaikan APP_URL ke URL HTTPS, aktifkan SESSION_SECURE_COOKIE, gunakan sesi HttpOnly dan SameSite yang sesuai, lalu bersihkan cache konfigurasi bila dipakai. Pengaturan sistem dan sertifikat dilakukan oleh pengguna berwenang. [Panduan resmi Laragon](https://laragon.org/docs/auto-ssl)

Browser memerlukan secure context dan izin pengguna untuk kamera. Localhost atau loopback berlaku pada perangkat yang menjalankan browser. Pada tablet, localhost menunjuk ke tablet itu sendiri. Untuk perangkat uji yang berwenang gunakan jaringan pengujian privat, resolusi nama yang tepat, dan sertifikat dengan nama atau IP yang cocok dan dipercaya oleh perangkat. Batasi akses ke perangkat uji. Jaga verifikasi sertifikat dan jangan publikasikan server pengembangan atau database. [Secure contexts](https://developer.mozilla.org/en-US/docs/Web/Security/Defenses/Secure_Contexts) · [Camera API](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)

## Fondasi kamera
Lihat BIOMETRIC_ARCHITECTURE.md untuk pemisahan provider, metadata, template privat, transaksi dan desain kiosk. Verifikator attendance produksi tetap unavailable; tidak ada endpoint punch atau aktivasi enrollment. Halaman preview tidak mengambil/mengunggah gambar. HTTPS domain masih memerlukan validasi sesuai HTTPS_CAMERA_SETUP.md.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo absensi terpisah dari keputusan model
AttendanceService memakai satu jalur penyimpanan untuk absensi dan simulasi. Aksi demo dibatasi AttendanceDemo, memvalidasi akun atau perangkat, mengunci karyawan dan jadwal, memakai waktu server, dan mencatat sumber demo. Kiosk harus cocok lokasi dan dapat melayani karyawan sintetis tanpa akun. Fixture tidak menerbitkan bukti dan tidak mengaktifkan enrollment. Konsumsi bukti nyata belum diterapkan karena keputusan identitas dan PAD belum tersedia.

## Pengajuan kerja
Izin, sakit, cuti dan lembur tersedia pada /office/work-requests dan /employee/work-requests. Lihat LEAVE_OVERTIME_ARCHITECTURE.md untuk otorisasi, saldo, persetujuan, integrasi dan uji manual.
