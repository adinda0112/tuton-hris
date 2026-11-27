# Progress pengembangan

## Milestone dashboard dan master data

Audit awal menemukan Breeze, login/logout, role owner/office/employee, dashboard dasar, dan Gate. Registrasi publik sudah tidak dirutekan. Paket master data sebelumnya belum terpasang pada struktur yang diperiksa. Gate payroll sebelumnya memberi izin kepada semua office. Shell PowerShell memakai PHP 8.2; PHP 8.4.27 tersedia di Laragon. Workspace tidak memiliki metadata Git.

Implementasi menambah dashboard office dengan agregat database, pencarian dan paginasi, formulir tambah/ubah, serta status aktif/nonaktif untuk bagian, jabatan, dan karyawan. Bagian karyawan diturunkan dari jabatan. Relasi nonaktif yang sudah digunakan tetap tersedia saat mengubah data terkait. Akses payroll office membutuhkan flag eksplisit dengan nilai awal nonaktif.

Seeder OrganizationSeeder memuat nama bagian dan jabatan dari brief. Pengelompokan tersebut perlu ditinjau bersama owner. Akun pengguna tetap terpisah dari karyawan, dengan pengelolaan dan pengaitan akun dijadwalkan pada milestone berikutnya.

## Verifikasi milestone

- PHP 8.4.27 dan Node.js 22.14.0. Build produksi Vite berhasil.
- Suite Laravel lulus dengan 26 pengujian dan 106 asersi pada SQLite dalam memori. Cakupan milestone meliputi otorisasi office dan payroll, registrasi publik, pengelolaan master, penolakan ID duplikat, dan perlindungan relasi yang sudah ada.
- Migration tambahan berhasil di MySQL lokal tuton_hris. Seeder organisasi menghasilkan 6 bagian dan 10 jabatan. Jumlah karyawan awal 0.
- Route office terdaftar. Halaman login pada http://tuton-hris.test merespons HTTP 200. Halaman office diuji dengan autentikasi pada suite Laravel.
- Profil Breeze masih memberi pengguna opsi menghapus akunnya sendiri. Tinjau kebijakan penghapusan akun ketika mengerjakan pengelolaan akun internal.
- Timezone aplikasi masih UTC. Aturan penjadwalan dan tampilan waktu Asia/Jakarta akan ditangani pada tahap jadwal dan absensi.
- AbsenKlik dan berkas Company Profile tidak dapat diakses saat audit. Data awal memakai daftar dalam brief.

## Milestone akun internal dan profil karyawan

- Owner dapat mengelola semua role serta memberi atau mencabut izin payroll untuk office. Office dapat mengelola akun employee. Perubahan terhadap owner terakhir yang masih aktif ditolak.
- Akun memiliki status aktif terpisah dari status karyawan. Foreign key opsional dan unik pada users.employee_id menjaga relasi satu-ke-satu. Akun employee lama tetap dapat masuk selama aktif dan melihat petunjuk pengaitan bila belum terkait.
- Sandi sementara dimasukkan melalui kolom tersamarkan, disimpan sebagai hash, dan wajib diganti sebelum dashboard dapat digunakan. Pengelola menyampaikan sandi sementara di luar aplikasi melalui saluran pribadi. Seeder development meminta sandi melalui prompt tersembunyi untuk akun baru dan melewati akun yang sudah ada.
- Perubahan status akun dan karyawan, role, pengaitan, izin payroll, serta reset sandi mencabut sesi yang terdampak. Penonaktifan karyawan menolak login akun terkait. Modul absensi pada tahap berikutnya perlu memeriksa status karyawan, termasuk pada kiosk.
- Audit log menyimpan ID pelaku, jenis aktivitas, jenis dan ID target, serta waktu kejadian. Penghapusan akun sendiri dinonaktifkan pada route dan tampilan Breeze. Pengguna tetap dapat memperbarui profil pribadi dan mengganti sandi.
- Dasbor employee menampilkan identitas resmi karyawan yang terkait, tanggal dan waktu WIB, serta status pengembangan layanan yang belum tersedia.

### Verifikasi milestone

- Suite SQLite dalam memori lulus dengan 32 pengujian dan 213 asersi. Pengujian mencakup pembatasan akses, relasi unik, pencabutan sesi, pergantian sandi sementara, perlindungan owner terakhir, dan audit.
- Pengujian integrasi akun dan master data lulus pada MySQL terpisah dengan 9 pengujian dan 156 asersi. Skema uji sintetis tuton_hris_test_accounts_5baf2349 ditinggalkan terpisah dari database utama.
- Kedua migrasi tambahan berhasil di MySQL lokal tuton_hris. Database utama tetap berisi 6 bagian, 10 jabatan, dan 1 karyawan yang sudah tersedia sebelum migrasi. Pengujian destruktif dijalankan di database uji terpisah.
- PHP lint, daftar route, pemeriksaan status migration, dan build Vite berhasil.

### Penyempurnaan audit akun

- Perubahan nama atau email oleh pengelola maupun pemilik akun dan pergantian sandi dari sesi login kini mencatat aktivitas audit. Log menyimpan identitas pelaku dan target tanpa nilai pribadi yang diubah.
- Pembaruan profil memeriksa ulang status akun dan versi sesi selama transaksi sebelum menyimpan perubahan.
- Verifikasi terbaru dengan data sintetis pada SQLite dalam memori lulus dengan 32 pengujian dan 216 asersi. PHP lint untuk berkas yang diubah, pemeriksaan route akun, dan build Vite berhasil. Kedua migrasi akun telah terpasang di MySQL lokal, sehingga menjalankannya kembali menghasilkan `Nothing to migrate`.

## Milestone UI global dan perencanaan kerja

- UI office, master organisasi, akun, profil, autentikasi, dan penggajian terbatas memakai token dan komponen bersama. Sidebar desktop dapat dirapatkan. Drawer mobile dan navigasi bawah employee mendukung layar kecil. Panduan desain berada di DESIGN_SYSTEM.md.
- Dashboard office membaca statistik organisasi, distribusi bagian, karyawan terbaru dan ringkasan penugasan dari database. Dashboard employee menampilkan jadwal pribadi pada tanggal WIB.
- Lokasi kerja dan shift memiliki tambah, ubah, pencarian, dan status aktif. Lokasi menyimpan parameter geofence opsional. Shift lintas tengah malam menghitung tanggal akhir secara otomatis.
- Jadwal individu dan massal dapat ditugaskan berdasarkan bagian atau jabatan. Kalender merangkum penugasan bulanan dan agenda menampilkan rincian. Operasi menolak benturan, menolak sumber daya nonaktif, dan menyimpan revisi saat mengganti jadwal.
- Owner mengelola pengaturan perusahaan dan meninjau audit log. Master shift menjadi sumber jam dan toleransi. Hari kerja dan shift default hanya digunakan saat membuat penugasan yang memakai default.
- Form lupa sandi tersedia saat transport pengiriman mail didukung. Alur reset internal tetap tersedia. Metode HP/tablet dan geofence hanya konfigurasi sampai modul absensi tersedia.

### Verifikasi milestone

- 36 pengujian SQLite dalam memori lulus, 291 asersi. Integrasi MySQL terpisah lulus dengan 13 pengujian, 234 asersi. Skema uji sintetis tuton_hris_test_work_65695a15 tetap terpisah.
- PHP lint, route:list, npm.cmd run build, dan migration status berhasil. MySQL lokal menerima lima tabel perencanaan dan data awal shift Reguler serta pengaturan. Jumlah data organisasi dan pengguna sama sebelum dan sesudah migrasi.
- Chrome headless memeriksa 120 kombinasi halaman dan lebar 360, 390, 768, 1024, 1280, 1440 px dengan data sintetis. Tidak terdeteksi overflow halaman, exception JavaScript, atau respons HTTP gagal dari aplikasi. Login, show/hide sandi, sidebar desktop, drawer mobile, dan penutupan dengan Escape diuji. Screenshot tersedia di docs/screenshots.
- Nilai demonstrasi Reguler adalah 08.00–17.00 WIB, istirahat 60 menit, toleransi 15 menit, dan Senin–Sabtu. Batas operasi penugasan 31 hari dan 200 karyawan aktif.

## Milestone fondasi absensi dan penyempurnaan UI

- Monitoring office menghitung kehadiran dari penugasan, termasuk jadwal yang belum dimulai, sedang berjalan, libur, atau berakhir tanpa jam masuk. Riwayat employee hanya menampilkan penugasan miliknya.
- AttendanceService menggunakan waktu server, snapshot jadwal, transaksi, row lock, dan unique constraint. Koreksi menyimpan nilai sebelum dan sesudah. Owner yang berbeda dari pengaju meninjau permohonan. Browser tidak memiliki endpoint masuk atau pulang mandiri.
- Login memakai ilustrasi distribusi orisinal dan kontrol tampil sandi di dalam input. Dashboard office menampilkan sapaan, KPI aktual, aksi monitoring, dan aktivitas terbaru. Master karyawan menampilkan avatar inisial, ID, serta filter bagian dan jabatan. Dashboard employee mengutamakan kartu absensi, jam WIB, dan bottom navigation.
- Demo memakai seeder opsional pada file SQLite tersendiri, membutuhkan opt-in dan environment lokal atau testing, serta menampilkan banner SIMULASI. Database utama tidak menerima data demo. Panduan tersedia di ATTENDANCE_ARCHITECTURE.md.

### Verifikasi milestone

- SQLite dalam memori lulus dengan 43 pengujian dan 347 asersi, termasuk 36 pengujian lama.
- MySQL terpisah lulus dengan 20 pengujian dan 290 asersi. Uji dua proses MySQL menerima satu check-in dan menolak satu duplikat, menghasilkan satu catatan dan satu event.
- PHP lint lulus untuk 94 file. Route list, migrasi tambahan, migration status, dan build Vite berhasil. Jumlah karyawan, akun, serta jadwal sama sebelum dan sesudah migrasi database lokal. Database lokal belum memiliki jadwal.
- Chrome headless lulus pada 144 kombinasi halaman dengan lebar 360, 390, 768, 1024, 1280 dan 1440 px. Tidak terdeteksi overflow halaman, exception JavaScript, atau respons HTTP gagal dari aplikasi. Interaksi login, tampil sandi, sidebar, drawer, dan Escape diperiksa. Screenshot sintetis tersimpan di docs/screenshots dengan awalan attendance-.
- Apache lokal memperlihatkan virtual host HTTP port 80. HTTPS belum terverifikasi. Langkah Auto SSL dan akses perangkat uji dengan sertifikat terpercaya didokumentasikan.

## Berikutnya

Setelah review, evaluasi verifikasi identitas, persetujuan registrasi wajah, pengujian kamera melalui HTTPS, dan desain autentikasi tablet. Tetapkan aturan final toleransi serta batas koreksi bersama perusahaan.


## Milestone Secure Camera, Face Verification Foundation dan UI/UX Polish

- Komponen kamera reusable dan halaman /local/camera untuk owner/office local/testing selesai: preview atas tindakan pengguna, tanpa audio/capture/upload, start/stop/retry, secure context, penanganan error dan penghentian semua stream. Tidak ada kamera fisik yang diuji.
- /office/biometrics mengelola metadata request/revoke/reregister dengan otorisasi backend, konfirmasi, locking, penolakan employee nonaktif dan audit. Aktivasi dan pengumpulan wajah tetap terkunci.
- Migrasi maju batch 7 menambah biometric_enrollments, biometric_templates dan verification_transactions. Template memakai encrypted cast dan hidden serialization. Tidak ada template operasional atau endpoint unduhan; tes memakai string sintetis.
- UI monitoring mempunyai filter lanjutan/reset, label kolom, tanggal Indonesia; kalender mempunyai navigasi bulan/Hari Ini; employee melihat status enrollment; koreksi menampilkan catatan saat ini dan usulan dengan status berlabel. Jumlah terlambat dijelaskan sebagai bagian hadir.
- SQLite penuh 48 tes/390 asersi lulus; MySQL terpisah tuton_hris_test_camera_ff1d656f 25 tes/333 asersi lulus. Regresi setelah polish terakhir 12 tes/99 asersi lulus. Tiga tes JavaScript mock lulus.
- Chrome headless 156 kombinasi halaman dan lebar 360, 390, 768, 1024, 1280, 1440 lulus tanpa overflow, exception JS, atau HTTP gagal aplikasi. Lima skenario kamera mock lulus. Screenshot sintetis di docs/screenshots (secure-camera, biometric-enrollment, camera-polish).
- PHP lint 86 file app/routes/database/tests lulus, route:list, migrate:status dan npm run build berhasil. Tidak ada migrate:fresh di database utama, deployment, push atau perubahan keamanan sistem.
- HTTPS domain belum terverifikasi. Apache port 80 dan public document root benar; APP_URL masih http://localhost:8000. Perubahan Auto SSL/trust store di luar workspace belum dilakukan karena memerlukan persetujuan sesuai brief.
- Evaluasi empat pendekatan terdokumentasi. Kandidat baseline adalah service vision privat YuNet/SFace, dengan PAD terpisah yang perlu dievaluasi. PoC model tidak dijalankan karena belum ada fixture wajah sah dan paket model yang disetujui. Tidak ada klaim akurasi, liveness, atau consumer bukti single-use produksi.
- Rincian file, bukti QA, langkah review dan batas implementasi: docs/SECURE_CAMERA_REVIEW.md. Dokumen baru: HTTPS_CAMERA_SETUP.md, FACE_VERIFICATION_EVALUATION.md, BIOMETRIC_ARCHITECTURE.md, BIOMETRIC_PRIVACY_CHECKLIST.md. Berhenti untuk review; absensi biometrik produksi tetap terkunci.
## HTTPS Validation, Face Verification Readiness dan Kiosk Foundation
Owner dapat mendaftarkan, mencari, mencabut dan merotasi perangkat. Migrasi tambahan kiosk_devices terpasang pada batch 8. Pairing dan preview memakai database sintetis terisolasi, sesi perangkat serta heartbeat. Dashboard employee memberi status kesiapan browser dan akses koreksi. Payload biometrik yang ditolak validasi dikecualikan dari flash session.

SQLite 53 tes/454 asersi. MySQL terpisah 30 tes/397 asersi. JavaScript 6 tes mock. Chrome 174 kombinasi pada 360/390/768/1024/1280/1440 px tanpa overflow, exception atau HTTP gagal. Loopback menunjukkan secure context dan API kamera tersedia. Lima skenario mock kamera lulus. Virtual camera dan kamera fisik belum diuji. Lint 108 file, route list, migration status dan build Vite berhasil.

Vhost khusus proyek dan sertifikat lokal disiapkan. Apache syntax OK. Reload, trust store, APP_URL dan secure cookie masih tertunda. Peninjauan otomatis perubahan ACL folder private key ditolak karena batas penggunaan. Jangan aktifkan vhost sebelum izin key dibatasi dan diperiksa. PoC model tertahan pada paket versi/checksum dan fixture sah. Lihat KIOSK_ARCHITECTURE.md dan docs/HTTPS_CERTIFICATE_APPROVAL.md.

## Verifikasi sertifikat dan ACL TLS
Sertifikat lokal diperiksa ulang pada 26 November 2026. Fingerprint, SAN, Basic Constraints, EKU, masa berlaku dan pasangan RSA cocok. ACL folder sertifikat dan private key dibatasi serta diverifikasi dengan akun proses Apache. Skrip dan rollback ada di docs/tuton-tls-acl.ps1 dan docs/HTTPS_CERTIFICATE_APPROVAL.md. Impor CurrentUser Root menunggu persetujuan akhir. Validasi HTTPS, kamera fisik, serta PoC setelah HTTPS masih tertunda. Tidak ada perubahan source aplikasi atau data karyawan.

## Impor HTTPS setelah persetujuan
Fingerprint sesuai persetujuan dan pemeriksaan sintaks Apache lulus. Windows menampilkan Security Warning pada proses impor CurrentUser Root akun Lenovo. Pemeriksaan ketika dialog masih terbuka menunjukkan sertifikat belum terpasang. Validasi HTTPS, konfigurasi sesi, uji browser dan kamera fisik menunggu penyelesaian dialog. Regresi terpisah lulus dengan SQLite 53/454, MySQL 30/397 dan JavaScript 6. Versi dan digest model resmi dicatat dalam FACE_VERIFICATION_EVALUATION.md. Inferensi dan PAD belum diuji.

## HTTPS dan PoC CPU
Percobaan pertama di-rollback karena Apache Laragon berjalan sebagai proses, sedangkan perintah restart mencari layanan Apache2.4. Setelah konfirmasi ulang Windows, sertifikat yang sama terpasang di CurrentUser Root Lenovo dan vhost aktif. HTTPS login 200, cookie aman terverifikasi dan POST tanpa token mendapat 419. Chrome HTTPS menunjukkan secure context dan Camera API. PoC offline YuNet/SFace berjalan pada fixture geometris, dengan skor 0.934856 dan 0.844502. Hasil hanya smoke test. PAD serta kamera fisik belum diuji. Lihat HTTPS_CAMERA_SETUP.md dan FACE_VERIFICATION_EVALUATION.md.

Regresi setelah pengaturan HTTPS lulus dengan SQLite 53/454, MySQL terpisah 30/397 dan JavaScript 6. Chrome sintetis loopback lulus 174 kombinasi tanpa overflow, exception atau kegagalan HTTP. Login/logout, pairing kiosk dan lima kondisi kamera mock teruji pada demo loopback. Uji domain HTTPS memakai halaman login tanpa akun operasional. Kamera laptop memerlukan langkah manual pada HTTPS_CAMERA_SETUP.md.

## Integrasi runner computer vision pada demo
Laravel memanggil worker Python privat tanpa listener. Runner hanya tersedia untuk demo SQLite, memakai fixture geometris dari server dan memeriksa hash ONNX sebelum inferensi. Endpoint berotorisasi tersedia untuk office, employee, dan kiosk terdaftar. Jalur ini tidak mengubah enrollment atau attendance. Uji HTTP dengan data sintetis menunjukkan aksi office dan employee menjalankan model asli. HTTPS lokal login merespons 200 dengan validasi sertifikat aktif.
Regresi awal SQLite 54/466 dan MySQL 31/409, JavaScript 6, PHP lint untuk file yang berubah, route:list, migrate:status dan build berhasil. Setelah perbaikan penamaan POST office, tes fixture terarah lulus 1/13. Panduan VISION_DEMO_SETUP.md menjelaskan prosedur pemasangan runtime terpisah. PAD dan akurasi belum tervalidasi, sehingga enrollment nyata, bukti transaksi dan absensi biometrik tetap terkunci.
Chrome demo memverifikasi hasil runner pada halaman office dan tampilan employee; screenshot vision-office-1440.png dan vision-employee-390.png tersimpan. Tidak ada exception atau HTTP gagal. Uji browser end-to-end untuk tombol baru kiosk belum dilakukan.

## Demo absensi end-to-end
Employee dan kiosk mencatat masuk/pulang pada SQLite sintetis melalui AttendanceService. Data diperiksa ulang sebelum penulisan, termasuk lokasi perangkat dan akun. Runner JSON versi 1 dan file lock membatasi inferensi. Browser memverifikasi fixture office, employee dan kiosk, pencatatan masuk/pulang serta monitoring. Checkout kiosk memakai percobaan browser kedua pada database demo yang sama. Viewport 360, 390, 768, 1024, 1280 dan 1440 diuji pada halaman transaksi employee dan kiosk. Screenshot attendance-e2e-* tersedia. Kamera fisik, PAD, pelatihan threshold, penerbitan dan konsumsi bukti nyata masih tertunda.
SQLite 55/485, MySQL terpisah 32/428, JavaScript 6. PHP lint file berubah, route list, migration status, build dan worker sintetis lulus. Tidak ada migrasi baru. Panduan DEMO_WALKTHROUGH.md.

## Izin, sakit, cuti dan lembur
Migrasi batch 9 menambahkan enam tabel untuk master, pengajuan, shift, keputusan, ledger serta izin office. Modul employee dan office dapat digunakan untuk pengajuan pribadi dan atas nama karyawan yang tidak memiliki akun. Saldo per tahun, reservasi, kekurangan saldo, persetujuan dan pengembalian diproses terpisah dalam ledger. Ringkasan payroll menggunakan Gate payroll. Status izin, sakit dan cuti terintegrasi dengan monitoring, dashboard dan riwayat absensi. Database utama tidak menerima data sintetis.
SQLite 56/510, MySQL terpisah 33/453, JavaScript 6, PHP lint 120 berkas, route list, migration status dan Vite lulus. Chrome sintetis lulus 12 kombinasi viewport dan alur employee mengajukan izin, owner menyetujui, monitoring menampilkan hasil. Screenshot work-request-* tersimpan.
Investigasi checkout kiosk: middleware sesi, CSRF web, redirect, ID dan batas jam tetap memakai jalur sebelumnya. Regresi Laravel dan JavaScript lulus. Belum ada reproduksi browser baru untuk checkout khusus pada milestone ini; penyebab percobaan kedua sebelumnya belum dapat dipastikan.
Batas: belum ada stress test konkurensi khusus ledger, retensi otomatis, kebijakan kuota/lembur terkonfirmasi atau paket fixture lengkap semua status. Absensi biometrik tetap terkunci. Lihat LEAVE_OVERTIME_ARCHITECTURE.md.

## Penggajian dan regresi
Batch 10 menambah enam tabel payroll. Modul office berizin mendukung komponen tetap/manual, konfigurasi efektif, periode dan cakupan, snapshot kehadiran, penyesuaian, review independen, finalisasi serta pencatatan pembayaran khusus demo. Slip dan rekap PDF A4 dengan Dompdf 3.1.0, serta CSV, menggunakan route berotorisasi dan audit. Database utama tidak menerima data gaji sintetis atau nyata. Finalisasi riil terkunci. Lihat PAYROLL_ARCHITECTURE.md, PAYROLL_CONFIGURATION_GUIDE.md dan PAYROLL_SECURITY_CHECKLIST.md.
Verifikasi lulus SQLite 57/542, MySQL 34/485 pada skema terpisah, JavaScript 6, PHP lint 126 file aplikasi dan skrip QA, migration/route dan build Vite. Chrome lulus 24 kombinasi pada enam viewport dan mengunduh slip demo 21720 byte. PDF dikenali dari header, pemeriksaan tata letak PDF secara visual belum dilakukan.
Uji dua proses MySQL menunjukkan 1 penerimaan dan 1 penolakan untuk pengajuan saldo bersamaan, persetujuan bersamaan, pengembalian bersamaan serta finalisasi payroll. Saldo kembali menjadi 1, dengan satu use dan satu refund. Hanya satu audit finalisasi. Ini uji pasangan proses, belum stress test beban besar.
Percobaan Chrome kiosk tidak memenuhi kriteria konfirmasi end-to-end dalam dua sesi. Penyebab belum terisolasi. Tidak ada perubahan kiosk. Browser seluruh jenis pengajuan belum diulang. Composer melaporkan 11 advisory pada 4 paket ketika menginstal, dan audit rincian berikutnya terkena timeout resolusi Packagist. Audit/patch dependency, konfigurasi hukum dan keamanan at-rest perlu diselesaikan sebelum operasional.

Uji HTTP tambahan pada sesi kiosk berpasangan: pengiriman masuk ulang ditolak sebagai duplikat; checkout DEMO-007 berhasil dan konfirmasi WIB tampil. Ini mengonfirmasi backend pada sesi tersebut, bukan kelulusan browser dua sesi. Uji dua peninjau MySQL bersamaan menghasilkan satu status final dan satu event audit.

## Product refinement, reporting, PWA dan persiapan UAT
Pusat laporan kehadiran /office/reports memfilter 93 hari dan cakupan karyawan/organisasi/lokasi/shift, menghitung KPI memakai AttendanceOverview, dan mengekspor XLSX, CSV, atau PDF terotorisasi dengan audit. PWA memiliki manifest, ikon, indikator status, dan service worker yang hanya menyimpan offline.html. Middleware web memberi no-store serta security headers. Payroll menampilkan ringkasan periode dan waktu finalisasi WIB. Kolom jam pengajuan hanya muncul untuk lembur. Uji teknis kiosk dipisahkan secara visual dan putus sesi perlu konfirmasi.
Composer 11 advisory menjadi 0. Npm 0. SHA-256 kedua ONNX cocok dan worker berhasil saat diuji ulang. SQLite 59/560, MySQL terpisah 36/503, JavaScript 7, PHP lint, route list, migration status dan Vite lulus. Tidak ada migrasi baru. Chrome lulus 18 kombinasi pada enam viewport dan Cache Storage berisi offline.html saja. Offline fallback lulus pada mock, tetapi simulasi offline Chrome belum memenuhi ekspektasi. Restore SQLite sintetis lulus integrity_check dan hitungan tiga tabel. Screenshot before/after sintetis disimpan di docs/screenshots/final-polish.
Belum selesai: pengujian checkout kiosk lintas sesi, seluruh kategori work request di browser, audit menyeluruh data payroll saat tersimpan, pemeriksaan visual seluruh halaman slip PDF, pengukuran kapasitas, instalasi PWA perangkat fisik, dan restore MySQL + file privat + kunci. Payroll operasional dan biometrik tetap terkunci. Gunakan UAT_TEST_PLAN.md, OWNER_DEMO_GUIDE.md, DEPLOYMENT_PLAN.md, serta PRODUCTION_READINESS_CHECKLIST.md untuk review.

Audit ulang Python demo nihil temuan yang diketahui setelah patch pip 26.3 dan setuptools 84.2.1. Worker fixture kembali lulus.

## Final Integration: UI acceptance dan regression

Active navigation diperbaiki agar route top-level tidak memakai wildcard `office.*`. Payroll memiliki halaman create terpisah, hierarchy nominal/status/tanggal Indonesia, dan filter peserta. Work request memiliki halaman create terpisah, tab responsif, filter lanjutan collapsible, empty state bertindakan, field dinamis, serta status konsisten. Laporan kini membedakan empat KPI utama, distribusi status utama, dan atribut hadir yang dapat beririsan; demo 37,5% dijelaskan sebagai 3 hadir dibagi 8 status terhitung tanpa mengubah formula service.

Employee dashboard tidak lagi mengarahkan tindakan utama ke fixture model dan menyediakan preview kamera lokal yang tetap tanpa capture/upload. PWA install memakai banner yang hanya muncul dari event instalasi browser dan tersembunyi pada standalone. Chrome aktual berhasil menampilkan fallback offline generik; Cache Storage hanya berisi `/offline.html`.

Race pada kiosk diidentifikasi pada health check awal yang dapat mereset input sebelum status koneksi siap. Tombol transaksi sekarang menunggu health check dan state tidak dibersihkan saat submit sedang berjalan. Regression JavaScript mencakup urutan tersebut. Validasi final: SQLite 59/560, MySQL terpisah 36/503, JavaScript 8, Chrome final tanpa overflow/exception/HTTP gagal pada halaman yang diperiksa, serta Vite build/migration status/route list lulus. Composer/npm audit ulang terhalang koneksi registry; baseline terakhir tetap 0 tetapi bukan hasil baru.

Screenshot aktual tersedia di `docs/screenshots/final-review`. Pengujian 10 siklus kiosk browser, seluruh matriks E2E pengajuan, render visual seluruh PDF, benchmark kapasitas, restore MySQL+file+key, kamera/PWA perangkat fisik dan keputusan enkripsi payroll masih terbuka. Rincian jujur terdapat di `FINAL_INTEGRATION_REPORT.md`; aplikasi belum dinyatakan siap produksi.

### Pengujian manual kamera fisik — 27 November 2026

Pengguna menguji laptop pada HTTPS lokal terpercaya: halaman terbuka tanpa peringatan sertifikat, halaman preview dapat dibuka, tombol Mulai berfungsi, browser meminta izin, preview muncul, tombol Hentikan bekerja, indikator kamera padam, dan kamera berhenti ketika halaman ditinggalkan. Seluruh delapan pemeriksaan dinyatakan lulus. Pengujian ini hanya memvalidasi secure context, izin, preview, serta pelepasan stream kamera; bukan verifikasi identitas, kecocokan wajah, PAD/liveness, atau absensi biometrik.
