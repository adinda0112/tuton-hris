# Before production
- [ ] Review dependency audit and retest security controls.
- [ ] Confirm payroll policies and controls for data at rest.
- [ ] Rehearse encrypted backup and restore in isolation.
- [ ] Complete device and role-based UAT.
- [ ] Measure performance using representative synthetic load.
- [ ] Validate camera, authorized dataset, accuracy and PAD before enabling biometrics.
- [ ] Approve deployment and rollback plan.
# Status Final Integration — 27 November 2026

- [x] UI payroll/report/work request direview ulang dengan screenshot role-specific.
- [x] PWA fallback offline diuji pada Chrome aktual; hanya fallback generik yang dicache.
- [x] Race health-check/submit kiosk diperbaiki dan diuji unit JavaScript.
- [ ] Sepuluh siklus kiosk end-to-end lintas sesi.
- [ ] Render visual seluruh halaman PDF data sedikit dan banyak.
- [ ] Benchmark dataset 25/100/250.
- [ ] Restore MySQL + file privat + key environment uji.
- [x] Preview kamera fisik laptop melalui HTTPS: izin, tampil, hentikan, indikator padam, dan stop saat meninggalkan halaman (manual, 27 November 2026).
- [ ] Pengujian kamera HP/tablet dan instalasi PWA perangkat fisik.
- [ ] Keputusan perusahaan untuk key management/enkripsi payroll, PAD, privasi dan kebijakan biometrik.

Status: belum siap produksi. Biometrik dan finalisasi payroll operasional tetap terkunci.

Catatan: kelulusan preview laptop tidak membuktikan verifikasi identitas, PAD/liveness, threshold, atau integrasi absensi.
