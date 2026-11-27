# Kontrol keamanan payroll
- Gate access-payroll hanya mengizinkan office dengan izin eksplisit. Owner mengelola izin melalui akun internal dan tidak otomatis dapat membaca nominal.
- Semua route payroll memakai autentikasi, Gate dan no-store. Perubahan memeriksa ulang akun dan hak akses dalam transaksi. Rincian terikat pada periode.
- Tidak ada nominal di model Employee, dashboard umum, localStorage, API umum atau payload audit. Error database disanitasi dan pelaporan hanya mencatat tipe exception.
- Slip dan ekspor dialirkan melalui response terotorisasi. Kendalikan penyimpanan lokal hasil unduhan di perangkat office.
- Nominal masih disimpan sebagai integer dalam database, tanpa enkripsi kolom. Sebelum operasional, tetapkan hak akses DB terpisah, enkripsi disk dan backup, rotasi kunci serta retensi. Jika enkripsi kolom dipilih, rancang ulang agregasi dan pencarian agar tidak membuka nominal melalui indeks.
- [Dompdf](https://github.com/dompdf/dompdf) memakai LGPL-2.1. Lakukan audit dependency, patch dan uji regresi sebelum penggunaan operasional.

Composer melaporkan 11 advisory pada 4 paket saat instalasi. Audit rincian mengalami timeout DNS Packagist. Jadikan audit ulang dan pembaruan terverifikasi sebagai syarat sebelum penggunaan operasional.
# Keputusan perlindungan data tersimpan yang masih diperlukan

Nominal konfigurasi, rate, snapshot, adjustment, finalisasi dan referensi pembayaran masih berupa data database yang dilindungi oleh gate aplikasi/no-store, bukan field-level encryption. Field encryption akan menghambat agregasi, urutan, pencarian dan perhitungan SQL; penerapannya membutuhkan keputusan key custody, rotasi, recovery, enkripsi backup/storage dan akun DB terpisah. APP_KEY tidak dirotasi dan tidak ada migrasi data operasional pada milestone ini.
