import {test} from 'node:test';
import assert from 'node:assert/strict';
import {inspectFolder,folderZip,crc32} from '../resources/js/source-folder.js';
function file(path,text='source'){const f=new File([text],path.split('/').at(-1));Object.defineProperty(f,'webkitRelativePath',{value:path});return f;}
test('folder selection preserves nested paths and skips secrets/dependencies/data',()=>{
 const s=inspectFolder([file('product/src/app.php'),file('product/README.md'),file('product/.env'),file('product/vendor/a.php'),file('product/var/customer.json'),file('product/private.key'),file('product/schema.sql'),file('product/photo.png')]);
 assert.deepEqual(s.included.map(f=>f.path),['product/src/app.php','product/README.md','product/schema.sql']);assert.equal(s.skipped.length,5);
});
test('rejects unsafe paths, duplicates, empty source and limits',()=>{
 for(const p of ['product/../a.php','product/C:/a.php','product/CON.php','product/a /b.php'])assert.throws(()=>inspectFolder([file(p)]));
 assert.throws(()=>inspectFolder([file('product/a.php'),file('product/A.php')]));
 assert.throws(()=>inspectFolder([file('product/.env')]));
 assert.throws(()=>inspectFolder(Array.from({length:501},(_,i)=>file('product/'+i+'.php'))));
 assert.throws(()=>inspectFolder(Array.from({length:9},(_,i)=>file('product/'+i+'.txt','x'.repeat(250000)))));
 assert.equal(inspectFolder([file('product/huge.txt','x'.repeat(262145)),file('product/ok.php')]).skipped.length,1);
});
test('ZIP stores UTF-8 nested names, contents, CRC and central directory offsets',async()=>{
 const source=[file('produk/src/utama.php','<?php echo "uji";'),file('produk/docs/catatan-é.md','Informasi keamanan'),file('produk/empty.txt','')];
 const archive=await folderZip(inspectFolder(source)),bytes=new Uint8Array(await archive.arrayBuffer()),v=new DataView(bytes.buffer),decode=new TextDecoder();
 assert.equal(archive.name,'produk.zip');assert.equal(crc32(new TextEncoder().encode('123456789')),0xcbf43926);
 let offset=0;
 for(const f of source){
  assert.equal(v.getUint32(offset,true),0x04034b50);assert.equal(v.getUint16(offset+6,true),0x800);
  const len=v.getUint16(offset+26,true),size=v.getUint32(offset+18,true),data=bytes.slice(offset+30+len,offset+30+len+size);
  assert.equal(decode.decode(bytes.slice(offset+30,offset+30+len)),f.webkitRelativePath);assert.equal(decode.decode(data),await f.text());assert.equal(v.getUint32(offset+14,true),crc32(data));offset+=30+len+size;
 }
 assert.equal(v.getUint32(offset,true),0x02014b50);assert.equal(v.getUint32(bytes.length-22,true),0x06054b50);assert.equal(v.getUint16(bytes.length-12,true),3);assert.equal(v.getUint32(bytes.length-6,true),offset);
});
test('large dependency folder is skipped before included-source limits',()=>{
 const files=Array.from({length:23831},(_,i)=>file('product/node_modules/package/'+i+'.js'));
 files.push(file('product/node_modules/'+('long-package/').repeat(25)+'app.js'));files.push(file('product/src/app.php'));
 const selected=inspectFolder(files);assert.equal(selected.included.length,1);assert.equal(selected.skipped.length,23832);
});