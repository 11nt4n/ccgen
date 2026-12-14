const encoder=new TextEncoder();
const ignoredDirs=new Set(['vendor','node_modules','.git','.runtime','.ccgen_work','storage','var','dist','build','coverage','target','__pycache__','.venv','venv']);
const allowed=/\.(php|js|jsx|ts|tsx|vue|py|java|kt|go|rs|c|h|cpp|cs|rb|sh|ps1|json|yaml|yml|toml|xml|md|txt|html|css|ini|conf)$/i;
const sensitive=/^(?:.*\.)?env(?:$|\.)|^(?:auth\.json|credentials\.json|secrets\.json|secrets\.php|smtp\.json|id_rsa|id_ed25519)$|\.(pem|key|p12|pfx|keystore|sqlite|db|sql|log)$/i;
export function inspectFolder(files){
 const included=[],skipped=[],seen=new Set();let bytes=0;
 if(files.length>100000)throw new Error('Folder terlalu besar. Pilih subfolder source code (maks. 100.000 file yang dipilih).');
 for(const file of files){
  const path=file.webkitRelativePath;
  if(typeof path==='string'&&!/(^\/|\\|:|[\x00-\x1f\x7f]|(^|\/)\.\.?(\/|$))/.test(path)&&path.split('/').slice(1,-1).some(p=>ignoredDirs.has(p.toLowerCase()))){skipped.push({path,reason:'folder dependensi, data, atau hasil build'});continue;}
  if(!path||!path.includes('/')||encoder.encode(path).length>200||/(^\/|\\|:|[\x00-\x1f\x7f]|(^|\/)\.\.?(\/|$))/.test(path))throw new Error('Jalur folder tidak aman atau terlalu panjang.');
  const parts=path.split('/');
  if(parts.some(p=>!p||/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(\.|$)|[. ]$/i.test(p)))throw new Error('Nama file tidak didukung: '+path);
  const key=path.toLowerCase();if(seen.has(key))throw new Error('Jalur file duplikat: '+path);seen.add(key);
  const name=parts.at(-1);
  let reason;
  if(parts.slice(1,-1).some(p=>ignoredDirs.has(p.toLowerCase())))reason='folder dependensi, data, atau hasil build';
  else if(sensitive.test(name)&&!/^schema(?:_sqlite)?\.sql$/i.test(name))reason='konfigurasi rahasia atau data';
  else if(!allowed.test(name)&&!/^schema(?:_sqlite)?\.sql$|^(Dockerfile|Makefile)$/i.test(name))reason='jenis file tidak diindeks';
  else if(file.size>262144)reason='file melebihi 256 KiB';
  if(reason){skipped.push({path,reason});continue;}
  bytes+=file.size;included.push({path,file});
  if(included.length>500||bytes>2000000)throw new Error('Source melebihi batas 500 file / 2 MB. Pilih subfolder yang lebih spesifik.');
 }
 if(!included.length)throw new Error('Tidak ada file source yang dapat diunggah dari folder ini.');
 return {included,skipped,bytes,name:included[0].path.split('/')[0]};
}
const crcTable=Uint32Array.from({length:256},(_,n)=>{for(let k=0;k<8;k++)n=(n&1)?0xedb88320^(n>>>1):n>>>1;return n>>>0;});
export function crc32(bytes){let n=0xffffffff;for(const b of bytes)n=crcTable[(n^b)&255]^(n>>>8);return (n^0xffffffff)>>>0;}
export async function folderZip(selection,onProgress=()=>{}){
 const local=[],central=[];let offset=0,index=0;
 for(const {path,file} of selection.included){
  const bytes=new Uint8Array(await file.arrayBuffer()),name=encoder.encode(path),crc=crc32(bytes);
  if(bytes.length!==file.size)throw new Error('Ukuran file berubah. Pilih ulang folder.');
  const header=new Uint8Array(30+name.length),v=new DataView(header.buffer);
  v.setUint32(0,0x04034b50,true);v.setUint16(4,20,true);v.setUint16(6,0x800,true);
  v.setUint16(12,33,true);v.setUint32(14,crc,true);v.setUint32(18,bytes.length,true);v.setUint32(22,bytes.length,true);v.setUint16(26,name.length,true);header.set(name,30);
  local.push(header,bytes);
  const entry=new Uint8Array(46+name.length),c=new DataView(entry.buffer);
  c.setUint32(0,0x02014b50,true);c.setUint16(4,20,true);c.setUint16(6,20,true);c.setUint16(8,0x800,true);c.setUint16(14,33,true);
  c.setUint32(16,crc,true);c.setUint32(20,bytes.length,true);c.setUint32(24,bytes.length,true);c.setUint16(28,name.length,true);c.setUint32(42,offset,true);entry.set(name,46);central.push(entry);
  offset+=header.length+bytes.length;
  onProgress(++index,selection.included.length);
  if(index%20===0)await new Promise(resolve=>setTimeout(resolve,0));
 }
 const end=new Uint8Array(22),e=new DataView(end.buffer);
 e.setUint32(0,0x06054b50,true);e.setUint16(8,index,true);e.setUint16(10,index,true);e.setUint32(12,central.reduce((n,b)=>n+b.length,0),true);e.setUint32(16,offset,true);
 return new File([...local,...central,end],selection.name+'.zip',{type:'application/zip'});
}