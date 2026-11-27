# Fondasi biometrik
## Implementasi saat ini
Camera interface Alpine reusable hanya preview. Tidak ada canvas capture, upload, endpoint verifikasi, endpoint punch, aktivasi enrollment atau model biometrik. AttendanceVerification tetap terikat ke UnavailableAttendanceVerification. Browser boolean dan token tidak dapat mengubah kehadiran.

biometric_enrollments berelasi unik employee_id; metadata status pending/active/revoked, model_version, operator_id, enrolled_at, revoked_at dan timestamps. Tidak ada baris berarti belum terdaftar. UI office/owner hanya request dan revoke; active disediakan sebagai skema masa depan, bukan aksi. Karyawan nonaktif tidak boleh request. Registrasi ulang hanya setelah revoke dan selalu kembali pending. Semua perubahan di-lock/transaksional dan diaudit tanpa payload.

biometric_templates dipisah dari metadata, foreign key unik enrollment, payload encrypted Laravel dan hidden dari serialisasi, key_version serta expires_at. Tabel kosong pada operasional dan tidak mempunyai writer/reader HTTP. Tidak ada berkas template di public. Enkripsi aplikasi melindungi database mentah; proses aplikasi dengan akses kunci tetap dapat mendekripsi.

verification_transactions menyediakan UUID, enrollment, actor, action check_in/check_out, context_hash, expiry, consumed_at dan status pending/rejected/consumed. Tidak ada status approved maupun penerbit bukti pada milestone ini. Revoke menolak transaksi pending. Uji request palsu/replay membuktikan tidak ada endpoint yang menerimanya, bukan bukti consumer transaksi produksi telah tersedia.

## Kontrak integrasi berikutnya
Pisahkan detector, quality assessor, enrollment provider, verifier 1:1, PAD, transaction service, AttendanceService dan audit. Service privat harus terautentikasi, dibatasi jaringan, memiliki timeout dan ukuran request serta tidak mencatat wajah. Klaim mobile berasal dari akun terautentikasi, bukan employee_id kiriman. Kiosk memakai identitas perangkat terdaftar dan ID yang diklaim; tidak melakukan pencarian 1:N.

Rancangan bukti backend: transaction UUID, employee/enrollment revision, actor atau device ID, session version, action, schedule ID, channel, nonce hash, model dan PAD version, decision serta expiry. Hanya provider terpercaya dapat menerbitkan keputusan setelah quality + PAD + matching lulus. Konsumsi dalam transaksi database yang sama dengan punch: lock identitas, enrollment, jadwal dan transaksi; validasi seluruh konteks, aktif, expiry, nonce, status dan session; ubah consumed hanya sekali. Rollback bersama bila attendance gagal. Tidak ada fallback menerima boolean browser. Consumer dan penerbit ini sengaja belum diaktifkan karena provider belum dievaluasi.

## Kiosk — wireframe nonoperasional
[Perangkat terdaftar] → [ID karyawan + masuk/pulang] → [kamera + instruksi] → [verifikasi/PAD server] → [hasil] → [hapus state].
Preview alur tersedia pada halaman kamera. Kredensial perangkat khusus, rate limit dan revocation tersendiri, tanpa akses payroll atau daftar PII. Semua data pengguna sebelumnya dibersihkan saat batal, timeout, gagal dan berhasil. Karyawan tanpa akun tetap didukung melalui master; kanal kiosk tetap ditolak AttendanceService sekarang.

## Retensi dan kunci
APP_KEY tidak boleh di Git, response, log atau screenshot. Cadangkan/rotasi kunci secara terkontrol; key_version adalah metadata untuk prosedur rotasi mendatang. Pisahkan kunci biometrik dengan KMS sebelum aktivasi nyata. expires_at belum memiliki job purge otomatis; TTL dan prosedur backup/penghapusan harus disetujui perusahaan sebelum pengumpulan. Revoke mencegah penggunaan, bukan bukti penghapusan dari backup. Tidak ada biometrik asli yang disimpan pada milestone ini.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Runner fixture memakai kontrak JSON versi 1. Hasil ini bukan bagian dari kontrak verification_transactions.
