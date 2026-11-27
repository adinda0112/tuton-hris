# PWA
Manifest identifies TUTON HRIS with a provisional SVG icon. On secure origins the service worker caches only /offline.html. Navigations always go to network first without HTTP cache. Requests to write and non-navigation APIs do not enter Cache Storage. No background sync. The generic offline page does not expose user state. An update button activates a waiting worker with consent and reloads. Chrome desktop or Android can use the installation button when offered, or the browser install menu. Physical installation is pending.
# Pembaruan Final Integration — 27 November 2026

Kontrol instalasi hanya tampil sesudah `beforeinstallprompt`; tidak ada tombol instalasi palsu dan kontrol disembunyikan pada standalone/appinstalled. Chrome headless aktual mengonfirmasi service worker aktif, Cache Storage hanya `/offline.html`, navigasi offline menampilkan fallback generik, dan halaman privat tidak tersimpan. Instalasi desktop/Android fisik tetap membutuhkan UAT manual.
