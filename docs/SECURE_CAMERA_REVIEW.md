# Review milestone Secure Camera — 26 November 2026
## Implementasi
Preview reusable berbasis MediaDevices, start/stop, video depan ideal, audio false, pesan izin/perangkat/busy/secure-context, retry, loading, indikator status dan penghentian stream. Stream yang datang setelah pembatalan juga dihentikan. Halaman tidak menyimpan atau mengunggah frame. Heartbeat server dan offline/hidden/pagehide menutup preview. Office/owner local/testing saja.

Metadata enrollment memiliki belum terdaftar, pending, active (cadangan schema), revoked. UI hanya request/revoke/reregister, mengunci employee dan actor dalam transaksi serta mencatat audit. Tidak ada aktivasi, upload wajah, template publik, atau endpoint punch. Payload sintetis diuji terenkripsi dan tidak diserialisasi.

UI: login touch target 48 px; monitoring primary/advanced filters dan reset, header desktop serta tanggal Indonesia; ringkasan late bagian dari present; kalender navigasi bulan dan Hari ini; employee status enrollment dan scan disabled; koreksi pending memperlihatkan catatan saat ini versus usulan, keputusan dengan label warna. Histori audit yang ada tetap menyimpan sebelum/sesudah saat koreksi disetujui. Tidak ada redesign total.

## File source yang diubah/ditambahkan
- app/Http/Controllers/CameraController.php
- app/Http/Controllers/BiometricEnrollmentController.php
- app/Models/BiometricEnrollment.php
- app/Models/BiometricTemplate.php
- database/migrations/2026_11_26_100000_create_biometric_foundation.php
- routes/web.php
- resources/js/app.js, resources/js/camera.js
- resources/css/app.css
- resources/views/components/camera-preview.blade.php
- resources/views/components/office-layout.blade.php
- resources/views/camera/index.blade.php
- resources/views/biometrics/index.blade.php
- resources/views/attendance/index.blade.php, resources/views/attendance/show.blade.php
- resources/views/office/dashboard.blade.php, resources/views/office/schedule/index.blade.php
- resources/views/employee/dashboard.blade.php
- tests/Feature/BiometricFoundationTest.php, tests/js/camera.test.mjs
- public/build/manifest.json dan hasil build Vite
- AGENTS.md, PROJECT_CONTEXT.md, DEVELOPMENT_PROGRESS.md, DESIGN_SYSTEM.md, ATTENDANCE_ARCHITECTURE.md
- HTTPS_CAMERA_SETUP.md, FACE_VERIFICATION_EVALUATION.md, BIOMETRIC_ARCHITECTURE.md, BIOMETRIC_PRIVACY_CHECKLIST.md
- docs/screenshots/secure-camera-*.png, biometric-enrollment-*.png, camera-polish-*.png

## Validasi
- SQLite memory: 48 tes, 390 asersi lulus. Semua 43 tes sebelumnya dipertahankan.
- MySQL terpisah tuton_hris_test_camera_ff1d656f: 25 tes, 333 asersi lulus (attendance, biometrik, akun, master, jadwal).
- Regresi setelah polish terakhir: 12 tes SQLite, 99 asersi lulus.
- JavaScript mock unit: 3 tes lulus, node --test tests/js/camera.test.mjs.
- Chrome headless: 156 kombinasi, lebar 360/390/768/1024/1280/1440. Tidak ada overflow halaman, exception JS, atau HTTP gagal aplikasi. Lima skenario mock kamera mencakup error izin, perangkat tidak ada, perangkat sibuk, abort, dan stream izin terlambat setelah pembatalan.
- PHP lint 86 file di app/routes/database/tests, nol kegagalan. Route list serta migration status berhasil; migrasi maju batch 7. Build Vite berhasil.
- Screenshot kamera dan enrollment diperiksa visual. Tidak ada kamera fisik atau virtual camera feed yang diuji; pengujian lifecycle memakai mock. Preview screenshot kamera kosong secara sengaja.
- Tidak menjalankan migrate:fresh pada database utama, tidak melakukan deployment/push, tidak mengirim biometrik ke layanan eksternal.

## Review manual
Login owner/office lalu buka http://tuton-hris.test/office/biometrics. Gunakan database demo terpisah dari ATTENDANCE_ARCHITECTURE.md untuk mencoba request, revoke, request ulang dan audit. Employee harus mendapat 403 pada pengelolaan. Halaman http://tuton-hris.test/local/camera bisa direview tetapi HTTP domain akan menolak start kamera; localhost demo dapat dipakai untuk preview laptop. Ikuti HTTPS_CAMERA_SETUP.md untuk target HTTPS dan pengujian Android/tablet yang sah.

## Batas dan pekerjaan berikutnya
HTTPS domain belum diverifikasi dan perubahan Auto SSL/trust store perlu persetujuan sesuai brief. APP_URL masih http://localhost:8000; belum disesuaikan sebelum HTTPS valid. Model 1:1/PAD, benchmark/FAR/FRR, threshold, consumer bukti single-use, key khusus, purge/retensi otomatis dan aktivasi biometrik belum tersedia. Tabel transaksi adalah fondasi schema; penolakan replay saat ini berupa tidak adanya endpoint penerima, bukan implementasi consumer bukti produksi. PoC dihentikan pada bagian model karena fixture sah serta model/version yang disetujui belum tersedia. Rekomendasi berikutnya: review privasi/lisensi, HTTPS perangkat, lalu PoC service vision privat + PAD yang dievaluasi sebelum integrasi attendance.
