# Backup and recovery
Plan encrypted backups of the database and private storage together. Record application version, migration status and backup checksum. Keep configuration secrets and APP_KEY encrypted in a separate access-controlled location. Set retention with the owner and review access regularly. Restore to a fresh isolated schema and storage path. Verify counts, private attachment access and decryption, then run core regression smoke tests. Do not use the operational database as a restore target for testing. Restore rehearsal remains pending.

Uji restore SQLite demo memakai VACUUM INTO ke nama baru. PRAGMA integrity_check mengembalikan ok dan jumlah baris cocok untuk 10 karyawan, 18 jadwal, dan 4 entri payroll. Backup MySQL, kunci, dan file privat belum direhearsal.
# Status latihan Final Integration — 27 November 2026

Latihan SQLite sintetis sebelumnya tetap valid. Restore MySQL yang mencakup database, lampiran privat dan data terenkripsi dengan key uji belum dijalankan pada milestone ini dan tidak boleh ditandai lulus. Gunakan schema testing baru, key khusus testing, verifikasi record/FK/login/lampiran/snapshot, lalu musnahkan artefak sesuai prosedur yang disetujui tanpa menyentuh `tuton_hris`.
