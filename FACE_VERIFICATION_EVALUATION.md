# Evaluasi teknologi verifikasi wajah
Tanggal tinjauan: 26 November 2026. Tidak ada model, SDK biometrik, atau layanan eksternal yang dipasang atau dipanggil. Rekomendasi di bawah adalah kandidat evaluasi, bukan persetujuan produksi.

| Pendekatan | Kemampuan dan batas | Operasi, perangkat, lisensi dan biaya |
| --- | --- | --- |
| Browser MediaPipe Face Detector | Deteksi dan landmark dasar; bukan pencocokan identitas 1:1, template identitas, atau PAD. Cocok untuk bantuan framing; hasil JavaScript tidak dipercaya backend. | Web/Android tersedia; beban CPU dan memori berada pada perangkat. Perangkat rendah perlu benchmark. Review lisensi paket dan artefak model terpilih secara terpisah; belum dipin versi atau diunduh. Tidak ada biaya layanan dari aplikasi saat ini. |
| OpenCV YuNet + SFace pada backend perusahaan | Kandidat deteksi, alignment, ekstraksi fitur dan perbandingan 1:1. Tidak menyediakan bukti PAD memadai sendiri. Kualitas sampel perlu modul dan evaluasi terpisah. | OpenCV/ONNX dapat dipisahkan dari Laravel melalui service privat Windows/Linux. CPU kandidat awal; RAM, GPU, ukuran model aktual, latensi p95 dan throughput belum diukur. SFace directory mencantumkan Apache 2.0, YuNet MIT; verifikasi LICENSE dan checksum artefak yang benar sebelum unduhan. Biaya server dan pemeliharaan internal. |
| InsightFace service privat | Analisis wajah dan embedding untuk 1:1 memungkinkan; PAD bukan jaminan dari detektor/embedding. | Kode MIT, model pralatih yang dibagikan proyek dibatasi penelitian nonkomersial. HRIS perusahaan perlu lisensi model yang sesuai. Runtime ONNX/Python terpisah, CUDA opsional tergantung model; ukuran/CPU/RAM belum diukur. Lisensi komersial dan maintenance perlu penawaran. |
| Amazon Rekognition Face Liveness dan perbandingan wajah | Layanan liveness menghasilkan skor probabilistik dan reference image untuk perbandingan. Tidak menjamin hasil sempurna; threshold dan evaluasi integrasi tetap diperlukan. | Beban inferensi di cloud; mobile/web membutuhkan integrasi capture yang didukung. Tarif per pemakaian, region, penyimpanan dan transfer harus dihitung dari volume. Memerlukan pengiriman data keluar perusahaan sehingga tidak diaktifkan tanpa persetujuan resmi. |

Rekomendasi: evaluasi service vision privat dengan YuNet/SFace sebagai baseline teknis 1:1, sambil mencari PAD dengan bukti evaluasi independen dan lisensi komersial yang jelas. Pisahkan service dari PHP agar model dapat diganti dan resource dibatasi. Browser hanya menangani UI, izin, dan kualitas awal. Jika PAD privat yang memenuhi kebutuhan tidak tersedia, gunakan koreksi manual; solusi cloud hanya alternatif setelah persetujuan transfer data.

## Bukti dan sumber primer
- [MediaPipe Face Detector](https://ai.google.dev/edge/mediapipe/solutions/vision/face_detector): dokumentasi deteksi, bukan otorisasi identitas.
- [YuNet](https://github.com/opencv/opencv_zoo/tree/main/models/face_detection_yunet) dan [SFace](https://github.com/opencv/opencv_zoo/tree/main/models/face_recognition_sface): README, contoh, LICENSE dan model. Status repo tersedia saat tinjauan; SLA dan keamanan dependency belum diaudit.
- [InsightFace](https://github.com/deepinsight/insightface): perbedaan lisensi kode dan model. Jangan menyimpulkan model boleh komersial dari lisensi kode.
- [Rekognition liveness](https://docs.aws.amazon.com/rekognition/latest/dg/face-liveness.html) dan [harga](https://aws.amazon.com/rekognition/pricing/): evaluasi biaya belum dilakukan karena volume/region belum ditetapkan.
- [NIST SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b.html): referensi PAD dan batas biometrik, bukan sertifikasi aplikasi.

## PoC dan keputusan
PoC inferensi belum dijalankan: tidak tersedia pasangan fixture wajah berizin dan tervalidasi serta paket model/version/checksum yang disetujui. Fixture string pada tes enkripsi bukan wajah dan bukan verifikasi. Tidak ada angka akurasi, false acceptance, false rejection, latensi, penggunaan memori, atau threshold yang diklaim.

Sebelum PoC: pin dependency dan model, inventaris lisensi tiap artefak/dataset, audit dependency dan kerentanan, gunakan fixture sintetis yang sah dengan pasangan cocok/tidak cocok. Ukur cold/warm p50/p95, peak RAM/CPU dan GPU bila dipakai. Pisahkan data kalibrasi dan evaluasi, laporkan FAR/FRR dengan jumlah sampel, confidence interval, kondisi cahaya dan perangkat. PAD perlu evaluasi serangan presentasi serta injeksi kamera/replay; kedipan atau gerakan kepala bukan bukti cukup. Jangan mengekstrapolasi hasil dataset sintetis menjadi akurasi karyawan nyata. Uji manusia tahap selanjutnya hanya peserta dewasa yang memberikan izin melalui prosedur disetujui.

## Tinjauan lanjutan
Contoh resmi SFace menggunakan Python dengan numpy dan OpenCV >=4.10 serta menyediakan backend CPU. Instalasi lokal memiliki Python 3.10.6. Belum ada runtime inferensi dipin. Tinjau wheel Windows/Linux serta lisensi dependency dan artefak sebelum memakai paket komersial. [Contoh resmi](https://raw.githubusercontent.com/opencv/opencv_zoo/main/models/face_recognition_sface/demo.py) · [OpenCV 4.x](https://github.com/opencv/opencv/blob/4.x/LICENSE) · [YuNet MIT](https://raw.githubusercontent.com/opencv/opencv_zoo/main/models/face_detection_yunet/LICENSE) · [SFace Apache 2.0](https://raw.githubusercontent.com/opencv/opencv_zoo/main/models/face_recognition_sface/LICENSE).

Untuk PoC, sepakati snapshot ONNX resmi beserta SHA-256 dan fixture berlisensi dengan pasangan cocok/tidak cocok. Tanpa itu, latensi, CPU/RAM/GPU dan akurasi belum dapat diukur. Pilihan alternatif adalah vendor PAD privat dengan evaluasi independen atau mempertahankan koreksi manual.

## Artefak kandidat untuk PoC terisolasi
- YuNet 2023mar, 232589 byte, SHA-256 8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4.
- SFace 2021dec, 38696353 byte, SHA-256 0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79.

Digest berasal dari pointer Git LFS resmi OpenCV Zoo. Cocokkan digest byte ONNX hasil unduhan sebelum memuat model. Gunakan Python terisolasi dan wheel OpenCV >=4.10 serta NumPy yang dipin, dengan backend CPU pada Windows dan Linux. Untuk smoke test, buat identitas rekaan menggunakan mesh wajah 3D buatan sendiri, render pose/pencahayaan berbeda untuk identitas sama dan identitas berbeda, dan simpan manifest asal serta hak penggunaan. Jika detektor menolak render, catat kegagalan kualitas. Jangan menganggap hasil sintetis sebagai dasar threshold produksi. Setelah runtime siap, catat waktu cold start, p50/p95 dan peak RAM. PAD memerlukan evaluasi terpisah, termasuk presentasi cetak/layar dan integritas jalur capture, sebelum pilot.

Sumber: https://github.com/opencv/opencv_zoo/tree/main/models/face_detection_yunet dan https://github.com/opencv/opencv_zoo/tree/main/models/face_recognition_sface.

## Hasil PoC CPU Windows
Python 3.10, opencv-python-headless 4.10.0.84, NumPy 1.26.4 pada virtual environment sementara. Kedua ONNX diperoleh dari OpenCV Zoo dengan digest cocok. Jalankan docs/face-poc-fixtures.py dengan direktori keluaran, kemudian docs/face-poc.py dengan path YuNet, SFace, reference.png, same.png, dan different.png. Fixture geometris dibuat procedural tanpa foto manusia.
Satu pengukuran CPU satu thread menghasilkan inisialisasi 241.4 ms dan pemrosesan tiga citra 215.2, 120.6 dan 113.2 ms. Cosine pasangan sama 0.934856 dan berbeda 0.844502. Skor negatif yang tinggi dan sampel tunggal tidak mendukung threshold operasional. Linux, peak RAM, latency persentil dan akurasi belum diukur.
PAD belum diuji. Ukur APCER/BPCER pada perangkat sasaran dengan skenario presentasi cetak dan layar serta uji integritas jalur capture secara terpisah. Pertahankan evaluasi PAD di luar threshold SFace. Prasyarat pilot termasuk protokol PAD tervalidasi, fixture representatif yang sah, pemeriksaan privasi dan bukti verifikasi sekali pakai. Jalur produksi tetap terkunci.

Referensi evaluasi terpisah: NIST FATE PAD (https://pages.nist.gov/frvt/html/frvt_pad.html) mengukur PAD pasif pada gambar 2D. Pakai hasil tersebut untuk menyaring kandidat, lalu ukur ulang pada kamera dan kondisi cahaya target. Alternatif capture dengan sensor depth memerlukan perangkat baru serta bukti kompatibilitas. Untuk pilot, catat hasil PAD terpisah dari skor matcher dan pertahankan jalur kehadiran nonbiometrik.

## Runner fixture demo
Lihat VISION_DEMO_SETUP.md. Runner privat dipanggil Laravel hanya dalam demo SQLite. Aksi UI menggunakan fixture sintetis yang dibuat di server dan melaporkan status pemrosesan. Tidak ada upload wajah, aktivasi enrollment, penerbitan bukti verifikasi atau pencatatan kehadiran.

## Interpreting the geometric smoke test
The renderer varies a few proportions and rotation but preserves the drawing style, palette, facial structure and most features across both identities. This can plausibly compress the distance between embeddings. YuNet reporting one face shows detector acceptance only. SFace performs landmark alignment and extraction using alignCrop and feature, then compares cosine scores. The harness does not verify landmark accuracy or measure real-world false acceptance. Review landmark overlays separately on authorized fixtures and expand the dataset before considering a threshold. No alternative model or PAD candidate was benchmarked in this increment. The earlier MediaPipe, InsightFace and AWS comparisons remain candidates for a separate evaluation with artifact-specific licensing and deployment review.

## Demo end-to-end
Milestone ini menguji ulang konsistensi pipeline dan kontrak JSON, bukan akurasi. Protokol pilot tetap memerlukan peserta dewasa berizin, kondisi representatif, pemisahan data kalibrasi/evaluasi, retensi dan penghapusan terencana. Bandingkan kandidat PAD pasif berlisensi komersial yang punya bukti NIST FATE dengan sensor depth yang membutuhkan perangkat khusus. Keduanya belum diukur atau diberi penawaran biaya pada perangkat target.
