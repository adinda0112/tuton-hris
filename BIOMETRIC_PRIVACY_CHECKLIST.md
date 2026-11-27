# Pemeriksaan privasi sebelum aktivasi
Referensi hukum: [UU Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi](https://peraturan.bpk.go.id/Details/229798/uu-no-27-tahun-2022). Checklist ini membantu implementasi; pemenuhan hukum harus ditinjau perusahaan. Template wajah tetap data pribadi sensitif, bukan data anonim.

- [ ] Tetapkan pengendali/prosesor, tujuan terbatas, dasar pemrosesan yang sah, dan penilaian risiko/dampak.
- [ ] Sediakan pemberitahuan yang mudah dipahami: tujuan, data, penerima, penyimpanan, hak subjek dan kontak.
- [ ] Tetapkan alternatif absensi nonbiometrik tanpa memaksa registrasi; koreksi manual sudah tersedia.
- [ ] Tetapkan TTL template, transaksi dan audit; prosedur akses/koreksi/pencabutan/penghapusan termasuk backup.
- [ ] Tinjau akses petugas, logging tanpa template, enkripsi, rotasi key, backup serta respons insiden.
- [ ] Tinjau kontrak vendor, lokasi pemrosesan dan transfer data sebelum memakai pihak ketiga.
- [ ] Setujui lisensi model/dataset, evaluasi PAD, FAR/FRR dan prosedur pengujian.
- [ ] Bila pengujian manusia diperlukan, peserta harus dewasa dengan izin sadar melalui prosedur yang disetujui.

Saat ini hanya metadata permohonan tersedia. Tidak ada pengumpulan biometrik asli atau foto mentah. Tes memakai string sintetis untuk memeriksa enkripsi; kamera preview tidak mengirim gambar. Status aktif, TTL model, bukti PAD, kunci khusus, dan purge otomatis belum diaktifkan.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Demo end-to-end
Demo memakai fixture server. Preview tidak mengirim frame. ID kiosk dikirim hanya untuk catatan sintetis.
