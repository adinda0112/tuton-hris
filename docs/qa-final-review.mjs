import fs from 'node:fs';
import path from 'node:path';
const out=process.argv[2], base='http://127.0.0.1:8206', cdp='http://127.0.0.1:9210';
const demoPassword=process.env.TUTON_DEMO_PASSWORD;
if(!demoPassword || demoPassword.length < 16) throw Error('TUTON_DEMO_PASSWORD wajib diisi untuk QA lokal.');
fs.mkdirSync(out,{recursive:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));
let target;
for(let i=0;i<40;i++){try{target=await fetch(cdp+'/json/new?about:blank',{method:'PUT'}).then(r=>r.json());break;}catch{await wait(250)}}
if(!target) throw Error('Chrome CDP tidak tersedia');
const ws=new WebSocket(target.webSocketDebuggerUrl); await new Promise((ok,no)=>{ws.onopen=ok;ws.onerror=no});
let seq=0; const pending=new Map(), errors=[], failed=[];
ws.onmessage=({data})=>{const m=JSON.parse(data);if(m.id){const p=pending.get(m.id);pending.delete(m.id);m.error?p.no(m.error):p.ok(m.result)}if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.text);if(m.method==='Network.responseReceived'&&m.params.response.status>=400&&m.params.response.url.startsWith(base))failed.push(m.params.response.status+' '+m.params.response.url)};
const call=(method,params={})=>new Promise((ok,no)=>{const id=++seq;pending.set(id,{ok,no});ws.send(JSON.stringify({id,method,params}))});
const evalJs=async expression=>(await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true})).result.value;
await call('Page.enable');await call('Runtime.enable');await call('Network.enable');await call('ServiceWorker.enable');
const viewport=(width,height=1000)=>call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<600});
const load=async route=>{await call('Page.navigate',{url:base+route});for(let i=0;i<120;i++){if(await evalJs(`document.readyState==='complete'&&location.pathname===${JSON.stringify(new URL(route,base).pathname)}`)){await wait(250);return}await wait(100)}throw Error('Gagal memuat '+route+'; aktual '+await evalJs('location.pathname'))};
const login=async email=>{await call('Network.clearBrowserCookies');await load('/login');await evalJs(`document.querySelector('#email').value=${JSON.stringify(email)};document.querySelector('#password').value=${JSON.stringify(demoPassword)};document.querySelector('form').requestSubmit()`);for(let i=0;i<100;i++){if((await evalJs('location.pathname')).includes('dashboard'))return;await wait(100)}throw Error('Login gagal '+email)};
const shot=async name=>{const size=await evalJs('({width:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight})');const data=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width:size.width,height:size.height,scale:1}});fs.writeFileSync(path.join(out,name+'.png'),Buffer.from(data.data,'base64'))};
const audit=async name=>{const state=await evalJs(`({overflow:document.documentElement.scrollWidth>innerWidth+1,title:document.querySelector('h1')?.innerText||'',active:[...document.querySelectorAll('[aria-current=page]')].map(x=>x.innerText.trim())})`);if(state.overflow)throw Error('Overflow '+name);return state};
const results={};
await viewport(1440);await login('payroll-maker@demo.tuton.test');
for(const [route,name] of [['/office/payroll','payroll-dashboard-1440'],['/office/payroll/create','payroll-create-period-1440'],['/office/reports','reports-dashboard-1440'],['/office/work-requests','work-request-office-1440']]){await load(route);results[name]=await audit(name);await shot(name)}
await load('/office/payroll');const period=await evalJs(`[...document.querySelectorAll('a[href*="/office/payroll/"]')].map(a=>a.getAttribute('href')).find(h=>/\\/office\\/payroll\\/\\d+$/.test(new URL(h,location.origin).pathname))`);if(period){await load(new URL(period,base).pathname);await shot('payroll-detail-1440')}
await viewport(390,844);await load('/office/reports');await shot('reports-dashboard-390');await load('/office/work-requests');await shot('work-request-office-390');
await viewport(390,844);await login('employee@demo.tuton.test');await load('/employee/work-requests');results.employee=await audit('employee');await shot('work-request-employee-390');await load('/employee/work-requests/create');await shot('work-request-create-390');await load('/employee/dashboard');await shot('employee-attendance-390');
await evalJs(`navigator.serviceWorker.ready.then(()=>true)`);const cachesList=await evalJs(`(async()=>{const out=[];for(const key of await caches.keys()){const c=await caches.open(key);out.push(...(await c.keys()).map(r=>new URL(r.url).pathname))}return out})()`);
await call('Network.emulateNetworkConditions',{offline:true,latency:0,downloadThroughput:0,uploadThroughput:0});await call('Page.navigate',{url:base+'/employee/dashboard?offline-review=1'});for(let i=0;i<80;i++){if((await evalJs(`document.body?.innerText.includes('Koneksi diperlukan')`)))break;await wait(100)}await shot('pwa-offline');await call('Network.emulateNetworkConditions',{offline:false,latency:0,downloadThroughput:-1,uploadThroughput:-1});
console.log(JSON.stringify({results,cachesList,errors,failed},null,2));ws.close();if(errors.length||failed.length)process.exitCode=1;
