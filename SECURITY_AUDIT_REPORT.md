# Security audit
Review date 27 November 2026. Use OWASP ASVS and Top 10 as review references. Web responses add no-store, nosniff, frame denial, same-origin referrer and microphone denial. CSP restricts framing, forms, base and objects. A stricter script policy requires reviewing Alpine and Vite in a separate rollout.

Payroll permission remains explicit and snapshots stay outside employee serialization. Persisted nominal amounts still require database, disk and backup encryption controls and access review before operational use. Column encryption was deferred because current aggregates use numeric columns. Do not rotate APP_KEY without a migration and recovery plan.

Composer baseline was 11 advisories on Dompdf, Symfony HttpKernel, Mailer and Routing. npm audit reported zero. See DEVELOPMENT_PROGRESS.md for the verified outcome. Python dependency advisory audit and model revalidation are tracked separately.

Audit Composer akhir melaporkan advisories dan abandoned kosong. Paket yang diperbarui: Dompdf 3.1.0 ke 3.1.6; Symfony HttpKernel 7.4.23, Mailer 7.4.22, Routing 7.4.23, dan HttpFoundation 7.4.23 ke 7.4.24. Advisory baseline: CVE-2026-59943, 59942, 59941, 56722, 55555, 55554 (Dompdf), CVE-2026-133743 (HttpKernel), 133751 dan 133755 (Mailer), 133746 dan 133754 (Routing). HttpFoundation ikut sebagai dependency terkait. Temuan baseline meliputi risiko renderer terhadap file lokal serta pemrosesan header, email, dan routing. Npm melaporkan nol advisory.

Python demo: pip diperbarui dari 22.2.1 ke 26.3, setuptools dari 63.2.0 ke 84.2.1. Audit ulang venv demo tidak menemukan advisory yang diketahui. OpenCV 4.10.0.84 dan NumPy 1.26.4 tetap. Checksum kedua model dan inferensi fixture lulus.
# Catatan Final Integration — 27 November 2026

Route create baru tetap di dalam middleware auth, gate office/employee, dan gate payroll. Export tetap POST+CSRF, no-store, throttled, dan diaudit. Service worker tidak meng-cache halaman privat atau request tulis. Audit dependency ulang gagal karena registry tidak dapat dijangkau; baseline 0 advisory sebelumnya tidak diperlakukan sebagai scan baru.
