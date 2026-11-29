import assert from 'node:assert/strict';
import crypto from 'node:crypto';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import {fileURLToPath,pathToFileURL} from 'node:url';
import {spawn} from 'node:child_process';

const here=path.dirname(fileURLToPath(import.meta.url));
const root=path.resolve(here,'..');
const backend=path.join(root,'.integration','backend');
const source=path.join(root,'.integration','syndamorph','plugin','includes','ai-models.php');
assert.ok(fs.existsSync(path.join(backend,'server','index.js')),'backend migration branch must be checked out');
assert.ok(fs.existsSync(source),'real SyndaMorph feature branch must be checked out');
const temp=fs.mkdtempSync(path.join(os.tmpdir(),'syndamorph-cross-repo-'));
const old={};
const set=(key,value)=>{old[key]=process.env[key];process.env[key]=value;};
let server;
try{
  const admin=crypto.randomBytes(32).toString('hex');
  const consumer=crypto.randomBytes(32).toString('hex');
  set('SYNDAMORPH_POC_API_KEY',admin);
  set('SYNDAMORPH_POC_CONSUMER_KEYS_JSON',JSON.stringify([{
    id:'wordpress_replay',key:consumer,monthlyUsdLimit:1,
    scopes:['ai:execute','catalog:read','usage:read']
  }]));
  set('SYNDAMORPH_POC_CONFIG_FILE',path.join(temp,'provider.enc.json'));
  set('SYNDAMORPH_POC_USAGE_FILE',path.join(temp,'usage.jsonl'));
  set('SYNDAMORPH_POC_REQUEST_CLAIMS_DIR',path.join(temp,'claims'));
  set('SYNDAMORPH_POC_QUOTA_DIR',path.join(temp,'quota'));
  const provider=await import(pathToFileURL(path.join(backend,'server','provider-settings.js')).href);
  provider.saveProviderSettings({apiKey:'offline-fixture-provider-key-0123456789',
    model:'claude-haiku-5-5',maxJobBudgetUsd:1});
  provider.saveProviderSettings({enabled:true});
  const {createServer}=await import(pathToFileURL(path.join(backend,'server','index.js')).href);
  const usage={inputTokens:120,outputTokens:25,cacheReadTokens:20,cacheWriteTokens:8};
  const makeResult=(input)=>({
    text:input.input==='token-limit'?'partial':'{"ok":true}',
    model:'claude-haiku-5-5',
    stopReason:input.input==='token-limit'?'max_tokens':'end_turn',
    usage:{...usage,outputTokens:input.input==='token-limit'?2048:25},
    metering:'provider_reported',estimatedCostUsd:0.000025,reservedEstimateUsd:0.004,
    ...(input.input==='token-limit'?{error:'generation_token_limit'}:{})
  });
  const received=[];
  server=createServer({
    generate:async input=>{received.push(input);return makeResult(input);},
    stream:async function* (input){
      received.push(input);
      yield {type:'delta',text:'{"ok":'};
      yield {type:'delta',text:'true}'};
      yield {type:'final',result:makeResult(input)};
    }
  });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const url='http://127.0.0.1:'+server.address().port;
  // Spawn asynchronously: this Node process must keep serving the HTTP requests.
  const result=await new Promise((resolve,reject)=>{
    const child=spawn('php',[path.join(root,'tests','production-contract-replay.php')],{
      env:{...process.env,POC_BACKEND_URL:url,POC_CONSUMER_KEY:consumer,
        SYNDAMORPH_SOURCE_FILE:source},stdio:['ignore','pipe','pipe']
    });
    let stdout='',stderr='';
    const timer=setTimeout(()=>{child.kill('SIGKILL');reject(Error('PHP replay timed out'));},30000);
    child.stdout.on('data',b=>stdout+=b.toString());
    child.stderr.on('data',b=>stderr+=b.toString());
    child.on('error',error=>{clearTimeout(timer);reject(error);});
    child.on('close',code=>{clearTimeout(timer);resolve({status:code,stdout,stderr});});
  });
  if(result.stdout)process.stdout.write(result.stdout);
  if(result.stderr)process.stderr.write(result.stderr);
  assert.equal(result.status,0,'cross-repository PHP contract replay must pass');
  assert.ok(received.length>=2,'real HTTP API must receive PHP adapter requests');
  assert.equal(received[0].maxTokens,16384);
  assert.equal(received[0].cachePrefix,'Cached system instructions');
  assert.equal(received[0].images.length,1);
  assert.equal(received[0].images[0].media_type,'image/png');
  const journal=fs.readFileSync(path.join(temp,'usage.jsonl'),'utf8');
  assert.ok(!journal.includes('Cached system instructions'),'usage journal never retains prompts');
  assert.ok(!journal.includes('offline-fixture-provider-key'),'usage journal never retains secrets');
  console.log('Cross-repo POC transport replay PASS');
}finally{
  if(server)await new Promise(resolve=>server.close(resolve));
  for(const [key,value] of Object.entries(old)){
    if(value===undefined)delete process.env[key];else process.env[key]=value;
  }
  fs.rmSync(temp,{recursive:true,force:true});
}
