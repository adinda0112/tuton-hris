# UAT test plan
Use the isolated demo from OWNER_DEMO_GUIDE.md. Actual results and decisions are filled by CV TUTON only.

| ID | Role / module | Goal and prerequisite | Synthetic data and steps | Expected | Actual | Status | Notes | Action |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| UAT-01 | Owner / organization | Owner demo account | Create section, employee and account, assign shift | Records visible and audited | | | | |
| UAT-02 | Office / reports | Office demo account, schedules | Filter attendance and export XLSX and PDF | Totals agree, no payroll values | | | | |
| UAT-03 | Employee / leave | Linked demo account, scheduled day | Apply leave and check history | Only own request visible | | | | |
| UAT-04 | Kiosk / attendance | Paired demo device | DEMO-007 enters and leaves | Two confirmations and cleared ID | | | | |
| UAT-05 | Payroll office / review | Two authorized demo offices | Calculate, review, finalize and download slip | Separate reviewer and matching snapshot | | | | |
| UAT-06 | Employee / PWA | Supported browser on HTTPS | Install, log out, disconnect, open private page | Offline fallback contains no personal data | | | | |

Biometric attendance and operational payroll finalization remain locked.
# Tambahan acceptance Final Integration

Catat secara terpisah role, perangkat, viewport, skenario, hasil, dan bukti. Screenshot office 390 px tidak boleh dipakai sebagai bukti employee. UAT manual masih diperlukan untuk instalasi PWA, kamera laptop/Android/tablet, sepuluh siklus kiosk, render PDF, seluruh jenis pengajuan, restore MySQL, dan benchmark. Jangan mengisi PASS sebelum bukti aktual tersedia.
