import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';

test('worker caches only generic offline fallback and does not intercept writes or data fetches', async () => {
    const handlers = {}, added = [];
    const fallback = { generic: true };
    const context = {
        URL,
        self: { location: {origin:'https://example.test'}, addEventListener: (name, handler) => handlers[name]=handler },
        caches: {open: async () => ({add: async url => added.push(url), match: async () => fallback})},
        fetch: async () => { throw Error('offline'); },
        Response,
    };
    vm.runInNewContext(fs.readFileSync(new URL('../../public/sw.js',import.meta.url),'utf8'),context);
    let result;
    handlers.install({waitUntil: promise => result=promise}); await result;
    assert.deepEqual(added,['/offline.html']);
    for (const [method,mode,url] of [['POST','navigate','/employee/attendance-demo'],['GET','cors','/office/payroll'],['GET','navigate','https://other.test/']]) {
        handlers.fetch({request:{method,mode,url:new URL(url,'https://example.test').href},respondWith:()=>assert.fail('intercepted')});
    }
    handlers.fetch({request:{method:'GET',mode:'navigate',url:'https://example.test/office/payroll'},respondWith: promise=>result=promise});
    assert.equal(await result,fallback);
    assert.deepEqual(added,['/offline.html']);
});