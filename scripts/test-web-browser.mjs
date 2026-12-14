import fs from 'node:fs/promises';
import path from 'node:path';
import assert from 'node:assert/strict';
const root=process.env.CCGEN_PROJECT_ROOT;
const profile=process.env.CCGEN_WEB_QA_PROFILE;
const origin='http://127.0.0.1:8090';
assert(root&&profile);
const checks=[];const sleep=ms=>new Promise(r=>setTimeout(r,ms));
async function wait(callback,timeout=60000){const until=Date.now()+timeout;let last;while(Date.now()<until){try{const result=await callback();if(result)return result;}catch(e){last=e;}await sleep(250);}throw last??new Error('Web QA timeout');}
async function findPort(dir,depth=0){if(depth>4)return null;try{for(const entry of await fs.readdir(dir,{withFileTypes:true})){const file=path.join(dir,entry.name);if(entry.name==='DevToolsActivePort')return Number((await fs.readFile(file,'utf8')).split(/\r?\n/)[0]);if(entry.isDirectory()){const result=await findPort(file,depth+1);if(result)return result;}}}catch{}return null;}
const page=await wait(async()=>{const port=await findPort(profile);if(!port)return;return (await(await fetch('http://127.0.0.1:'+port+'/json/list')).json()).find(p=>p.type==='page'&&p.webSocketDebuggerUrl);});
const socket=new WebSocket(page.webSocketDebuggerUrl);await new Promise((resolve,reject)=>{socket.addEventListener('open',resolve,{once:true});socket.addEventListener('error',reject,{once:true});});
let counter=0;const pending=new Map();
socket.addEventListener('message',event=>{const msg=JSON.parse(String(event.data));const promise=pending.get(msg.id);if(!promise)return;pending.delete(msg.id);msg.error?promise.reject(new Error(msg.error.message)):promise.resolve(msg.result);});
function command(method,params={}){const id=++counter;return new Promise((resolve,reject)=>{const timer=setTimeout(()=>{pending.delete(id);reject(new Error('CDP timeout '+method));},60000);pending.set(id,{resolve:v=>{clearTimeout(timer);resolve(v)},reject:e=>{clearTimeout(timer);reject(e)}});socket.send(JSON.stringify({id,method,params}));});}
const client={
 command,
 async evaluate(expression){const result=await command('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(result.exceptionDetails)throw new Error(result.exceptionDetails.exception?.description||result.exceptionDetails.text);return result.result.value;},
 async screenshot(name){const result=await command('Page.captureScreenshot',{format:'png'});await fs.writeFile(path.join(root,'.runtime','reports','web-'+name),Buffer.from(result.data,'base64'));},
};
let report={started_at:new Date().toISOString(),backend:'Laravel / MySQL',browser:'Chromium portable on D',passed:false,checks};
try{
 await command('Page.enable');await command('Runtime.enable');
 await command('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
 await command('Page.navigate',{url:origin+'/login'});
 await wait(()=>client.evaluate("document.readyState==='complete' && Boolean(document.querySelector('#email'))"));
 const envText=await fs.readFile(path.join(root,'.env'),'utf8');
 const env=name=>{const line=envText.split(/\r?\n/).find(l=>l.startsWith(name+'='));return (line?.slice(name.length+1)||'').replace(/^(['"])(.*)\1$/,'$2');};
 const email=env('DEMO_ADMIN_EMAIL'),password=env('DEMO_SEED_PASSWORD');assert(email&&password);
 await client.evaluate("document.querySelector('#email').value="+JSON.stringify(email)+";document.querySelector('#password').value="+JSON.stringify(password)+";document.querySelector('.login-form').requestSubmit();true");
 await wait(()=>client.evaluate("location.pathname==='/dashboard'"));checks.push('Browser login reaches Laravel dashboard using MySQL');
 if(process.env.CCGEN_WEB_SOURCE_ONLY!=='1'){const {reviewStructured}=await import('../desktop/tests/structured-review.mjs');await reviewStructured(client,checks,origin);}
 if(process.env.CCGEN_WEB_FOLDER_UPLOAD==='1'){const {reviewFolderUpload}=await import('../desktop/tests/folder-upload.mjs');await reviewFolderUpload(client,checks,origin);}
 if(process.env.CCGEN_WEB_SOURCE_AI==='1'){const {reviewSourceCode}=await import('../desktop/tests/source-code-review.mjs');await reviewSourceCode(client,checks,origin);}
 if(process.env.CCGEN_WEB_LIVE_AI==='1'){const {reviewDummyPrd}=await import('../desktop/tests/dummy-prd-ai.mjs');await reviewDummyPrd(client,checks,origin);}
 // The structured QA leaves a clean dashboard; verify normal browser logout.
 await client.evaluate("document.querySelector('form[action$=\"/logout\"]').requestSubmit();true");
 await wait(()=>client.evaluate("location.pathname==='/login'"));checks.push('Browser logout returns to login');
 report.passed=true;report.completed_at=new Date().toISOString();
 console.log(JSON.stringify(report,null,2));
}catch(error){report.error=error.message;try{await client.screenshot('failed.png')}catch{}throw error;}
finally{await fs.writeFile(path.join(root,'.runtime','reports','web-browser-qa.json'),JSON.stringify(report,null,2));try{await command('Browser.close')}catch{}socket.close();}
