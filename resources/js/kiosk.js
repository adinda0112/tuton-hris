export default function kioskDemo(serverTime) {
    let timer, heartbeat, lastActivity = Date.now(), anchor = performance.now(), start = Date.parse(serverTime);
    return {
        employeeId:'', action:'', clock:'', date:'', connection:'Memeriksa koneksi server…', ready:false, submitting:false,
        init() {
            this.hidden = () => { if(document.hidden && !this.submitting) this.reset(); };
            this.leave = () => { if (!this.submitting) this.reset(); };
            this.offline = () => { this.connection='Koneksi terputus'; this.reset(); };
            document.addEventListener('visibilitychange',this.hidden);
            window.addEventListener('pagehide',this.leave);
            window.addEventListener('offline',this.offline);
            this.tick(); this.check();
            timer=setInterval(()=>{this.tick(); if(Date.now()-lastActivity>=60000)this.reset();},1000);
            heartbeat=setInterval(()=>this.check(),15000);
        },
        tick() {
            const now=new Date(start+performance.now()-anchor);
            this.clock=new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(now)+' WIB';
            this.date=new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',dateStyle:'full'}).format(now);
        },
        touch() { lastActivity=Date.now(); },
        reset() { if (this.submitting) return; this.employeeId='';this.action='';this.touch();window.dispatchEvent(new Event('kiosk-reset')); },
        beginSubmit() { if (!this.ready || !this.action || !this.employeeId.trim()) return false; this.submitting=true; return true; },
        async check() {
            try {
                const response=await fetch('/kiosk/health',{headers:{Accept:'application/json'},cache:'no-store',redirect:'error',signal:AbortSignal.timeout(5000)});
                if(!response.ok)throw Error();
                const data=await response.json(); start=Date.parse(data.server_time);anchor=performance.now();
                this.ready=true; this.connection='Terhubung ke server';
            } catch { this.ready=false; this.connection='Server tidak terjangkau atau akses dicabut';this.reset(); }
        },
        destroy() { clearInterval(timer);clearInterval(heartbeat);this.reset();document.removeEventListener('visibilitychange',this.hidden);window.removeEventListener('pagehide',this.leave);window.removeEventListener('offline',this.offline); }
    };
}
