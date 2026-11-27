# Performance
Reports paginate at 25, eager-load attendance and organization relationships, and limit export to 1,000 rows and a 93-day window. Test with synthetic datasets and record query count, peak memory, and p50/p95 for report pages and exports. This milestone does not establish capacity or latency targets. Payroll data is not cached for performance.
# Catatan Final Integration — 27 November 2026

Tidak ada benchmark kapasitas 25/100/250 baru pada turn ini, sehingga tidak ada klaim kapasitas produksi. Filter peserta payroll dan pencarian laporan dijalankan server-side, pagination tetap aktif. Benchmark query, memori, export, payroll, dan concurrent request masih wajib sebelum UAT kapasitas.
