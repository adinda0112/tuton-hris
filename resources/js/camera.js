export default function cameraPreview(healthUrl = '/local/camera/health') {
    let stream = null;
    let generation = 0;
    let timer = null;
    return {
        status: 'Kamera belum dimulai.', busy: false, active: false,
        init() {
            this.onLeave = () => this.stop();
            this.onHidden = () => { if (document.hidden) this.stop(); };
            this.onOffline = () => { this.stop(); this.status = 'Koneksi terputus. Sambungkan kembali lalu coba lagi.'; };
            window.addEventListener('pagehide', this.onLeave);
            window.addEventListener('kiosk-reset', this.onLeave);
            window.addEventListener('offline', this.onOffline);
            document.addEventListener('visibilitychange', this.onHidden);
        },
        async start() {
            this.stop();
            const request = ++generation;
            if (!window.isSecureContext) { this.status = 'Kamera memerlukan HTTPS terpercaya atau localhost pada perangkat ini.'; return; }
            if (!navigator.mediaDevices?.getUserMedia) { this.status = 'Browser tidak mendukung kamera.'; return; }
            if (!navigator.onLine) { this.onOffline(); return; }
            this.busy = true;
            this.status = 'Menunggu izin kamera…';
            try {
                const acquired = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'user' } } });
                if (request !== generation) { acquired.getTracks().forEach(track => track.stop()); return; }
                stream = acquired;
                this.$refs.preview.srcObject = stream;
                await this.$refs.preview.play();
                if (request !== generation) return;
                this.active = true;
                this.status = 'Kamera aktif. Preview saja; identitas belum diverifikasi.';
                stream.getVideoTracks().forEach(track => track.addEventListener('ended', () => {
                    if (request === generation) { this.stop(); this.status = 'Kamera terputus. Coba lagi.'; }
                }));
                timer = setInterval(async () => {
                    try {
                        const response = await fetch(healthUrl, { cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(5000) });
                        if (!response.ok) throw new Error();
                    } catch { if (request === generation) this.onOffline(); }
                }, 15000);
            } catch (error) {
                if (request !== generation) return;
                this.stop();
                this.status = ({
                    NotAllowedError: 'Izin kamera ditolak. Izinkan kamera melalui pengaturan situs lalu coba lagi.',
                    NotFoundError: 'Perangkat kamera tidak ditemukan.',
                    NotReadableError: 'Kamera tidak dapat digunakan. Tutup aplikasi lain yang memakai kamera.',
                    AbortError: 'Kamera gagal dimulai. Coba lagi.'
                })[error.name] || 'Kamera gagal dimulai. Periksa perangkat dan coba lagi.';
            } finally { if (request === generation) this.busy = false; }
        },
        stop() {
            generation++;
            clearInterval(timer);
            stream?.getTracks().forEach(track => track.stop());
            stream = null;
            if (this.$refs.preview) this.$refs.preview.srcObject = null;
            this.active = false; this.busy = false;
            this.status = 'Kamera berhenti.';
        },
        destroy() {
            this.stop();
            window.removeEventListener('pagehide', this.onLeave);
            window.removeEventListener('kiosk-reset', this.onLeave);
            window.removeEventListener('offline', this.onOffline);
            document.removeEventListener('visibilitychange', this.onHidden);
        }
    };
}
