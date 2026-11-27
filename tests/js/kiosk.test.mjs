import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
const source=fs.readFileSync(new URL('../../resources/js/kiosk.js',import.meta.url),'utf8');
const {default:kioskDemo}=await import('data:text/javascript;base64,'+Buffer.from(source).toString('base64'));
function setup(){
    const listeners={},events=[];
    globalThis.window={addEventListener:(k,v)=>listeners[k]=v,removeEventListener:k=>delete listeners[k],dispatchEvent:e=>events.push(e.type)};
    globalThis.document={hidden:false,addEventListener:(k,v)=>listeners[k]=v,removeEventListener:k=>delete listeners[k]};
    return {listeners,events};
}
test('reset clears shared identity and requests all camera streams to stop',()=>{
    const {events}=setup(); const state=kioskDemo('2026-11-26T00:00:00Z');
    state.employeeId='DEMO-001';state.action='check_in';state.reset();
    assert.equal(state.employeeId,'');assert.equal(state.action,'');assert.deepEqual(events,['kiosk-reset']);
});
test('connection status follows server response and failure clears identity',async()=>{
    setup();const state=kioskDemo('2026-11-26T00:00:00Z');
    globalThis.fetch=async()=>({ok:true,json:async()=>({server_time:'2026-11-26T01:00:00Z'})});
    await state.check();assert.equal(state.connection,'Terhubung ke server');
    globalThis.fetch=async()=>({ok:false});
    state.employeeId='DEMO-001';await state.check();
    assert.equal(state.employeeId,'');assert.match(state.connection,/akses dicabut/);
});
test('transaction waits for health check and keeps identity while form is submitting',async()=>{
    setup(); const state=kioskDemo('2026-11-26T00:00:00Z');
    state.employeeId='DEMO-001';state.action='check_out';
    assert.equal(state.beginSubmit(),false);
    globalThis.fetch=async()=>({ok:true,json:async()=>({server_time:'2026-11-26T01:00:00Z'})});
    await state.check(); assert.equal(state.ready,true); assert.equal(state.beginSubmit(),true);
    state.reset(); assert.equal(state.employeeId,'DEMO-001'); assert.equal(state.action,'check_out');
});
test('hidden navigation resets state and destroy removes handlers',async()=>{
    const {listeners}=setup();globalThis.fetch=async()=>({ok:true,json:async()=>({server_time:'2026-11-26T01:00:00Z'})});
    const state=kioskDemo('2026-11-26T00:00:00Z');state.init();
    state.employeeId='DEMO-001';document.hidden=true;listeners.visibilitychange();assert.equal(state.employeeId,'');
    state.destroy();assert.deepEqual(Object.keys(listeners),[]);
});
