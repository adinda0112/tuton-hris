# Panduan konfigurasi penggajian
1. Jalankan database SQLite demo sesuai DEMO_WALKTHROUGH.md. Dengan variabel demo masih aktif dan sandi sintetis disediakan, jalankan php artisan db:seed --class=PayrollDemoSeeder setelah AttendanceDemoSeeder. Gunakan executable PHP 8.4 Laragon yang sama.
2. Masuk sebagai payroll-maker@demo.tuton.test. Di /office/payroll/settings buat komponen pendapatan tetap, potongan tetap atau penyesuaian manual. Komponen awal nonaktif. Tambahkan nominal Rupiah bulat dan tanggal efektif.
3. Buat periode dan pilih karyawan. Hitung draft, periksa peringatan, tambahkan penyesuaian bila perlu dan hitung ulang. Masukkan periode ke review.
4. Masuk sebagai payroll-reviewer@demo.tuton.test untuk finalisasi setelah memeriksa rincian. Demo menyediakan contoh draft, review dan final. Gunakan tombol rekap CSV/PDF atau slip individual.
5. Jika dibutuhkan, catat pembayaran simulasi dengan referensi. Tindakan ini hanya mengubah status pembukuan demo.

Pada 26 November 2026, rujukan diperiksa sebagai bahan validasi kebijakan: [pengupahan PP 49/2025](https://peraturan.bpk.go.id/Details/339037/pp-no-49-tahun-2025), [lembur PP 35/2021](https://peraturan.bpk.go.id/Download/154582/PP%20Nomor%2035%20Tahun%202021.pdf), [PPh 21 DJP](https://www.pajak.go.id/id/pmk-168-tahun-2023-pph-pasal-21-ter), dan [iuran BPJS](https://www.bpjsketenagakerjaan.go.id/cara-membayar-iuran.html). Verifikasi ketentuan dan aturan perusahaan sebelum aktivasi. Persentase, tarif lembur, pajak, BPJS, kontribusi perusahaan dan prorata belum diimplementasikan sebagai aturan aktif.
