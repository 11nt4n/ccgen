import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
const root='D:\\1. Kuliah\\0. PKL\\ccgen';
const dir=path.join(root,'.runtime','downloads');
const [kind]=process.argv.slice(2);
const config=kind==='mysql'?{url:'https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-8.4.13.1-winx64.zip',name:'mysql-node.zip',md5:'d05e97a33b1bb0f49d88f09447bc3f9c'}:null;
let selected=config;
if(kind==='chrome'){
 const manifest=JSON.parse((await fs.readFile(path.join(dir,'chrome-source.json'),'utf8')).replace(/^\uFEFF/,''));
 selected={url:manifest.channels.Stable.downloads.chrome.find(i=>i.platform==='win64').url,name:'chrome-node.zip'};
}
if(!selected)throw new Error('Unknown runtime');
const head=await fetch(selected.url,{method:'HEAD'});if(!head.ok)throw new Error('HEAD '+head.status);
const total=Number(head.headers.get('content-length'));console.log(kind+' total='+total);
const count=12,width=Math.ceil(total/count);
await Promise.all(Array.from({length:count},async(_,index)=>{
 const start=index*width,end=Math.min(total-1,start+width-1);
 const file=path.join(dir,kind+'-node-part-'+index);
 try{if((await fs.stat(file)).size===end-start+1)return;}catch{}
 const response=await fetch(selected.url,{headers:{Range:'bytes='+start+'-'+end}});
 if(response.status!==206)throw new Error('Range '+index+' '+response.status);
 const handle=await fs.open(file,'w');
 let received=0;
 try{for await(const chunk of response.body){await handle.write(chunk);received+=chunk.length;}}
 finally{await handle.close();}
 if(received!==end-start+1)throw new Error('Size mismatch '+index);
 console.log(kind+' part '+index+' ready');
}));
const output=await fs.open(path.join(dir,selected.name),'w');
const md5=crypto.createHash('md5'),sha=crypto.createHash('sha256');
try{for(let i=0;i<count;i++){const buffer=await fs.readFile(path.join(dir,kind+'-node-part-'+i));md5.update(buffer);sha.update(buffer);await output.write(buffer);}}
finally{await output.close();}
if(selected.md5&&md5.digest('hex')!==selected.md5)throw new Error('Checksum mismatch');
console.log(kind+' complete sha256='+sha.digest('hex'));
