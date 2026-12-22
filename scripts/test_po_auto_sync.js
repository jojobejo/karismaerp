// Uji polling, antrean CSRF, pemuatan ulang, dan penghentian sesi secara deterministik.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(__dirname + '/../assets/js/po-auto-sync.js', 'utf8');
async function scenario(result, status = 200) {
    const panel = {dataset: {csrfName: 'csrf', csrfHash: 'token0', url: '/auto', runId: '1'}};
    const delays = []; let reloads = 0; let count = 0; let token = 'token0';
    const context = {document: {getElementById: () => panel}, URLSearchParams, Promise,
        window: {addEventListener() {}, location: {reload() {reloads++;}}},
        setTimeout(fn, delay) {delays.push(delay); return 1;}, clearTimeout() {},
        async fetch(url, options) {
            assert.equal(options.body.get('csrf'), token, 'Setiap permintaan harus memakai token terbaru');
            await new Promise(resolve => setImmediate(resolve));
            token = 'token' + (++count);
            return new Response(JSON.stringify({...result, csrf_name: 'csrf', csrf_hash: token}), {status, headers: {'content-type': 'application/json'}});
        }};
    vm.runInNewContext(source, context);
    await context.window.poSyncQueue;
    await new Promise(resolve => setImmediate(resolve));
    return {context, panel, delays, get reloads() {return reloads;}, get count() {return count;}};
}
(async () => {
    const pending = await scenario({status: true, pending: true, run_id: 2});
    assert.equal(pending.delays.at(-1), 1000);
    const reload = await scenario({status: true, pending: false, run_id: 2, updated: 1});
    assert.equal(reload.reloads, 1);
    const stable = await scenario({status: true, pending: false, run_id: 1, updated: 1});
    assert.equal(stable.reloads, 0);
    const request = () => stable.context.window.poSyncFetch('/manual', {method: 'POST', body: new URLSearchParams()});
    await Promise.all([request(), request()]);
    assert.equal(stable.count, 3);
    assert.equal(stable.panel.dataset.csrfHash, 'token3');
    const denied = await scenario({status: false}, 401);
    assert.equal(denied.delays.length, 0);
    console.log('LULUS: batch berlanjut, reload pembaruan, tanpa loop reload, antrean CSRF, dan sesi habis.');
})().catch(error => {console.error(error); process.exitCode = 1;});
