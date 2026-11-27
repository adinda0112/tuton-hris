import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
const source = fs.readFileSync(new URL('../../resources/js/camera.js', import.meta.url), 'utf8');
const {default: cameraPreview} = await import('data:text/javascript;base64,' + Buffer.from(source).toString('base64'));
function setup(getUserMedia) {
    const listeners = {};
    globalThis.window = { isSecureContext: true, addEventListener: (k,v)=>listeners[k]=v, removeEventListener: k=>delete listeners[k] };
    globalThis.document = { hidden:false, addEventListener: (k,v)=>listeners[k]=v, removeEventListener: k=>delete listeners[k] };
    Object.defineProperty(globalThis, 'navigator', { configurable:true, value:{onLine:true, mediaDevices:{getUserMedia}} });
    const component = cameraPreview();
    component.$refs = { preview: { srcObject:null, play:async()=>{} } };
    component.init();
    return {component,listeners};
}
test('camera never requests audio and stops all tracks on hidden and destroy', async()=>{
    let stopped=0;
    const track={stop:()=>stopped++,addEventListener:()=>{}};
    const {component,listeners}=setup(async options=>{
        assert.equal(options.audio,false); assert.equal(options.video.facingMode.ideal,'user');
        return {getTracks:()=>[track],getVideoTracks:()=>[track]};
    });
    await component.start(); assert.equal(component.active,true);
    document.hidden=true; listeners.visibilitychange();
    assert.equal(stopped,1); assert.equal(component.$refs.preview.srcObject,null);
    component.destroy(); assert.deepEqual(Object.keys(listeners),[]);
});
test('late permission grant after cancel releases acquired tracks', async()=>{
    let resolve, stopped=0;
    const {component}=setup(()=>new Promise(r=>resolve=r));
    const pending=component.start(); component.stop();
    resolve({getTracks:()=>[{stop:()=>stopped++}]});
    await pending; assert.equal(stopped,1); assert.equal(component.active,false); component.destroy();
});
test('insecure, unsupported, offline and permission errors are explicit', async()=>{
    const {component}=setup(async()=>{throw new DOMException('denied','NotAllowedError')});
    await component.start(); assert.match(component.status,/Izin kamera ditolak/);
    window.isSecureContext=false; await component.start(); assert.match(component.status,/HTTPS/);
    window.isSecureContext=true; navigator.mediaDevices=undefined; await component.start(); assert.match(component.status,/tidak mendukung/);
    navigator.mediaDevices={getUserMedia:async()=>{throw Error('must not run')}};
    navigator.onLine=false; await component.start(); assert.match(component.status,/Koneksi terputus/);
    component.destroy();
});
