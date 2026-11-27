# Izin, sakit, cuti dan lembur

Work request types menyimpan kategori dan konfigurasi. Work requests menyimpan kategori dan pemakaian saldo saat pengiriman. Pivot work request schedules menyimpan shift terdampak dan fingerprint untuk mendeteksi perubahan sebelum persetujuan. Work request reviews menyimpan keputusan dan alasan. Leave ledger menyimpan perubahan saldo per tahun, termasuk reservasi yang dihitung dari pengajuan menunggu, penggunaan, dan pengembalian. Work request reviewers menyimpan izin eksplisit akun office.

Employee hanya dapat membuka miliknya. Office dapat mencatat untuk karyawan tanpa akun. Owner mengelola jenis, ledger dan izin peninjau. Semua pengajuan memerlukan persetujuan. Pengaju maupun karyawan yang diajukan tidak dapat menyetujui sendiri. Karyawan dapat membatalkan pengajuan pending yang dibuatnya. Pembatalan setelah disetujui memerlukan pihak independen. Penyesuaian dan keputusan mengunci baris karyawan. Ledger memiliki constraint unik per transaksi dan jenis penggunaan/pengembalian.

Hari mengikuti jadwal kerja termasuk shift semalam. Pengajuan saldo yang melintasi tahun harus dipisah. Pengajuan aktif pada tanggal shift yang sama diperlakukan bertabrakan. Lembur harus berada di luar jam kerja dan sementara dibatasi 12 jam secara teknis. Ini bukan persetujuan kebijakan atau durasi legal. Tidak ada klasifikasi gaji otomatis. Untuk kebijakan, verifikasi ketentuan yang berlaku dengan perusahaan dan gunakan sumber resmi [PP 35/2021](https://peraturan.bpk.go.id/Details/161904/pp-no-35-tahun-2021).

AttendanceOverview mengategorikan izin, sakit dan cuti yang disetujui pada shift. AttendanceService menolak punch dan persetujuan koreksi yang bertabrakan. Persetujuan hadir aktual membutuhkan penyelesaian konflik oleh petugas, tanpa penghapusan jejak. PayrollAttendanceSummary dibatasi Gate payroll dan hanya menyiapkan ringkasan periode.

Lampiran maksimal 4 MB, divalidasi MIME, disimpan di disk privat terpisah dengan nama acak, dan disajikan sebagai unduhan terotorisasi. Jangan memasukkan diagnosis atau data berlebih. Perusahaan harus menetapkan retensi dan prosedur penghapusan berotorisasi sebelum pengumpulan rutin. Belum ada purge otomatis.

Uji manual memakai demo SQLite. Masuk sebagai employee, pilih izin pada shift hari ini, masuk sebagai owner, setujui, dan lihat filter Izin pada monitoring. Setelah itu batalkan sesuai role. Untuk saldo, konfigurasi jenis Cuti dan kuota, lalu periksa reservasi, penggunaan dan pengembalian. Untuk lembur, gunakan tanggal shift yang sama dengan jam sebelum/sesudah shift dan bandingkan menit diajukan dengan menit yang disetujui.

## Penggajian
Lihat PAYROLL_ARCHITECTURE.md dan PAYROLL_CONFIGURATION_GUIDE.md. Akses nominal memerlukan office berizin. Finalisasi hanya pada demo terisolasi, dengan peninjau independen.
