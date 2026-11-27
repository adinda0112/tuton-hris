# Demo computer vision TUTON HRIS

Jalankan server SQLite demo sesuai ATTENDANCE_ARCHITECTURE.md. Dari PowerShell yang sama, atur TUTON_VISION_PYTHON ke path absolut python.exe dalam venv dan TUTON_VISION_MODELS ke folder model yang berisi yunet.onnx serta sface.onnx. Gunakan versi Python dan wheel yang dicatat dalam FACE_VERIFICATION_EVALUATION.md. Model diverifikasi terhadap hash resmi setiap kali runner dijalankan. Di Linux evaluasi wheel CPU setara dan gunakan path absolut bin/python. Hentikan server demo dengan Ctrl+C. Tidak ada daemon vision atau port tambahan.

Masuk sebagai owner atau office dan buka /office/vision-fixture. Pilih Registrasi lalu jalankan fixture. Sebagai employee buka /employee/vision-fixture untuk simulasi masuk atau pulang. Setelah melakukan pairing kiosk pada database yang sama, pilih aksi dan jalankan fixture pada /kiosk. Browser hanya mengirim jenis alur dan token CSRF. Identitas serta gambar dari kamera tidak digunakan. Fixture geometris dibuat di direktori sementara setiap kali, dihapus oleh worker dan tidak diteruskan kepada frontend. Worker menghasilkan status terbatas, dengan timeout Laravel 12 detik dan timeout per anak proses. Kesalahan checksum, runtime, deteksi, atau timeout menghasilkan gagal.

Kondisi terkonfigurasi hanya memeriksa keberadaan runtime dan model. Uji fixture merupakan probe aktif untuk inferensi. Tidak ada pencatatan absensi, aktivasi enrollment, atau bukti transaksi selama demo. Bukti otomatis hanya menguji demonstrasi terisolasi. Sebelum integrasi nyata, perlukan dataset berizin yang representatif, threshold tervalidasi, PAD terpisah, kebijakan privasi, dan konsumsi bukti sekali pakai atomik di AttendanceService.

Worker mengeluarkan JSON version/status yang dicocokkan secara ketat. File lock membatasi proses menjadi satu pada host demo. Subprocess tetap memadai untuk penggunaan ini. Untuk proses persisten, evaluasi kebutuhan berdasarkan pengukuran beban dan penggunaan memori pada pilot.

Gunakan pip 26.3 dan setuptools 84.2.1 untuk mereproduksi venv demo yang diaudit pada 27 November 2026.
