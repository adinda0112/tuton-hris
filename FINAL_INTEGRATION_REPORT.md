# Final Integration, Bug Fixing & QA

Tanggal pemeriksaan: 27 November 2026 (WIB). Semua data browser dan pengujian menggunakan SQLite sintetis terpisah; pengujian MySQL memakai skema `tuton_hris_test_final_01b8905c`. Database utama tidak dihapus atau diisi data demo.

## Hasil implementasi

| Pekerjaan | Sebelumnya | Perubahan | Bukti aktual | Status |
|---|---|---|---|---|
| Active sidebar | Laporan dapat membuat beberapa menu tampak aktif | Pencocokan top-level route dibuat exact; subroute payroll memakai wildcard khusus | `office-navigation.blade.php`; screenshot final-review | Selesai |
| Payroll UI | Form menyatu di bawah dashboard | Halaman `/office/payroll/create`, hierarchy bruto/potongan/net/peserta, status dan tanggal Indonesia; pencarian/filter peserta saat membuat periode dan pada detail | `payroll-dashboard-1440.png`, `payroll-create-period-1440.png` | Selesai; aturan hitung tidak berubah |
| Laporan | 13 statistik setara | Empat KPI, tren, distribusi status utama, atribut tambahan, tabel detail, export di header, filter utama/lanjutan/reset | `reports-dashboard-1440.png`, `reports-dashboard-390.png` | Selesai |
| Formula kehadiran | 37,5% kurang transparan | Menampilkan pembilang dan penyebut service | Demo aktual: 3 hadir / 8 status terhitung = 37,5%; 8 belum absen dan 2 libur tidak masuk denominator | Selesai; formula tidak diubah |
| Work request | Form di bawah riwayat; filter panjang | Halaman create terpisah, lima tab responsif, filter collapsible, empty-state bertindakan, field dinamis, status badge | Screenshot office dan employee terpisah | Selesai untuk UI; seluruh matriks E2E bisnis belum diulang |
| Employee attendance | Tautan fixture teknis menonjol | Fixture dihapus dari tindakan utama; preview kamera lokal atas tindakan pengguna ditambahkan, status verifikasi tetap terkunci | `employee-attendance-390.png` | Selesai secara browser/mock; kamera fisik belum diuji |
| PWA install | Hyperlink biasa | Banner design-system hanya muncul dari `beforeinstallprompt`, tersembunyi pada standalone/appinstalled | Browser memicu UI install; instalasi OS fisik belum dilakukan | Implementasi selesai |
| PWA offline | Mock saja | Versi cache dinaikkan; fallback generik tetap satu-satunya cache | Chrome aktual: cache hanya `/offline.html`, navigasi offline menampilkan `pwa-offline.png`, pulih setelah online | Selesai otomatis; instalasi fisik tertunda |
| Kiosk submit race | Automation kadang kehilangan state sebelum checkout | Tombol menunggu health check; identitas tidak direset saat submit; regression test urutan health/submit | JavaScript test baru lulus | Penyebab konkret diperbaiki; 10 siklus browser independen belum dilakukan |
| PDF | Download pernah diperiksa, render visual belum lengkap | Label metadata formula ekspor diperbaiki setelah regression menemukan HTTP 500 | Reporting/Payroll feature test lulus | Download lulus; render visual semua halaman masih tertunda karena renderer CLI tidak tersedia |
| Payroll at rest | Nominal integer plaintext | Pemetaan/rancangan dipertahankan di checklist; tidak menjalankan migrasi enkripsi tanpa keputusan key/infrastruktur | Permission backend dan no-store tetap aktif | Membutuhkan keputusan perusahaan |
| Capacity | Belum dibenchmark | Tidak ada klaim baru | Belum ada benchmark 25/100/250 pada turn ini | Belum selesai |
| MySQL backup/restore | SQLite saja | Tidak dilakukan pada turn ini | Tidak ada klaim lulus | Belum selesai |

## QA aktual

- SQLite: 59 tes, 560 asersi, lulus.
- MySQL terpisah: 36 tes, 503 asersi, lulus.
- JavaScript: 8 tes, lulus.
- Chrome headless: payroll, laporan, work request office, work request employee, employee dashboard dan offline fallback; tidak ada overflow, exception, atau HTTP gagal pada run final.
- Vite build, PHP lint controller terkait, route list (118 route), dan migration status lulus.
- Composer audit dan npm audit tidak dapat diulang karena koneksi registry ditolak pada environment saat pemeriksaan. Baseline terakhir yang terverifikasi tetap 0 advisory; hasil tersebut tidak dianggap audit baru.

## Bukti visual

Tersedia di `docs/screenshots/final-review`: payroll dashboard/create, laporan desktop/mobile, work request office desktop/mobile, work request employee/create mobile, employee attendance mobile, dan PWA offline. `pwa-install.png`, kiosk landscape/portrait, dan render PDF per halaman belum dibuat karena kriterianya memerlukan instalasi browser/perangkat nyata, pairing kiosk baru, atau renderer PDF yang belum tersedia. Berkas lama tidak disalin sebagai bukti baru.

## Risiko dan tindakan berikutnya

1. Jalankan 10 siklus kiosk masuk/pulang pada sesi browser independen, termasuk expiry, revoke, batal, reload, ganti karyawan dan karyawan tanpa akun.
2. Jalankan matriks E2E seluruh jenis pengajuan termasuk lampiran privat, konflik, saldo, reserve/refund.
3. Pasang PDF renderer (Poppler atau MuPDF) yang disetujui, lalu render slip, rekap dan laporan data sedikit/banyak.
4. Jalankan backup/restore MySQL + private attachment + key pada environment uji terpisah.
5. Tentukan kepemilikan/rotasi key, enkripsi backup/storage dan pemisahan akun DB sebelum field encryption payroll.
6. Uji kamera dan pemasangan PWA pada laptop/HP/tablet fisik. Tidak ada gambar wajah yang boleh disimpan atau diunggah.

Biometrik produksi dan finalisasi payroll operasional tetap terkunci.

## Pembaruan kamera fisik — 27 November 2026

Pengguna menyelesaikan pengujian manual laptop: HTTPS tanpa warning, halaman preview, aksi Mulai, permintaan izin browser, preview, aksi Hentikan, indikator kamera padam, dan stream berhenti ketika halaman ditinggalkan semuanya lulus. Ini adalah bukti lifecycle preview kamera saja dan tidak disamakan dengan verifikasi identitas, PAD/liveness, atau pencatatan absensi biometrik.
