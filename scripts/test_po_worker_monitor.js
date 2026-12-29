'use strict';
const fs = require('fs');
const vm = require('vm');
const assert = require('assert');
const source = fs.readFileSync(__dirname + '/../assets/js/po-worker-monitor.js', 'utf8');
async function scenario(options = {}) {
    const nodes = ['message','job_state','heartbeat_at','next_run_at'].map(field => ({textContent:'',getAttribute:()=>field}));
    const requests = [], timers = [];
    const panel = {dataset:{url:'/ics/po-sync-status'},querySelectorAll:()=>nodes};
    const context = {
        document:{hidden:!!options.hidden,getElementById:()=>options.absent?null:panel},
        window:{setTimeout:(callback,delay)=>timers.push({callback,delay})},
        fetch:async (url,config)=>{
            requests.push({url,config});
            if(options.failure) throw new Error('fixture');
            return {status:options.status||200,ok:!options.status||options.status===200,redirected:!!options.redirected,
                json:async()=>({job_state:'RUNNING',message:'<img src=x onerror=alert(1)>',heartbeat_at:'2026-12-29 10:00:00'})};
        }
    };
    vm.runInNewContext(source,context);
    await new Promise(resolve=>setImmediate(resolve));
    return {nodes,requests,timers};
}
(async function () {
    let checks=0;
    let result=await scenario();
    assert.strictEqual(result.requests[0].config.method,'GET');checks++;
    assert.strictEqual(result.requests[0].config.cache,'no-store');checks++;
    assert.strictEqual(result.nodes[0].textContent,'<img src=x onerror=alert(1)>');checks++;
    assert.strictEqual(result.nodes[1].textContent,'Sedang berjalan');checks++;
    assert.strictEqual(result.nodes[3].textContent,'—');checks++;
    assert.strictEqual(result.timers[0].delay,30000);checks++;
    result=await scenario({status:403});
    assert.strictEqual(result.timers.length,0);checks++;
    assert.strictEqual(result.nodes[1].textContent,'Monitoring tidak tersedia');checks++;
    result=await scenario({redirected:true});assert.strictEqual(result.timers.length,0);checks++;
    result=await scenario({failure:true});assert.strictEqual(result.timers.length,1);checks++;
    result=await scenario({hidden:true});assert.strictEqual(result.requests.length,0);checks++;
    assert.strictEqual(result.timers.length,1);checks++;
    result=await scenario({absent:true});assert.strictEqual(result.requests.length,0);checks++;
    console.log('SELESAI: '+checks+' pemeriksaan monitoring; tanpa browser atau request jaringan.');
}()).catch(error=>{console.error(error);process.exitCode=1;});
