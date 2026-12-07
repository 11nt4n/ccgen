using System;
using System.IO;
using System.Net;
using System.Net.Http;
using System.Net.Http.Headers;
using System.Threading;
using System.Threading.Tasks;
using System.Collections.Generic;
public static class CCGenSmallDownload {
 public static async Task Run(string url,string directory,string name,long total){
  ServicePointManager.DefaultConnectionLimit=80;
  Directory.CreateDirectory(directory);
  long width=262144;int count=(int)((total+width-1)/width);
  var gate=new SemaphoreSlim(64);int complete=0;
  using(var client=new HttpClient()){client.Timeout=TimeSpan.FromSeconds(120);
   var tasks=new List<Task>();
   for(int i=0;i<count;i++){int index=i;long start=i*width,end=Math.Min(total-1,start+width-1);
    tasks.Add(Task.Run(async()=>{
     await gate.WaitAsync();
     try{
      string file=Path.Combine(directory,name+"-small-"+index);
      if(!File.Exists(file)||new FileInfo(file).Length!=end-start+1){
       byte[] bytes=null;
       for(int retry=0;retry<3;retry++){
        try{
         using(var request=new HttpRequestMessage(HttpMethod.Get,url)){
          request.Headers.Range=new RangeHeaderValue(start,end);
          using(var response=await client.SendAsync(request)){
           if((int)response.StatusCode!=206)throw new Exception("Range response "+response.StatusCode);
           bytes=await response.Content.ReadAsByteArrayAsync();
          }
         }
         if(bytes.LongLength!=end-start+1)throw new Exception("Part size mismatch");
         File.WriteAllBytes(file,bytes);break;
        }catch{if(retry==2)throw;}
       }
      }
      int done=Interlocked.Increment(ref complete);
      if(done%50==0||done==count)Console.WriteLine(name+": "+done+"/"+count+" parts");
     }finally{gate.Release();}
    }));
   }
   await Task.WhenAll(tasks);
  }
  using(var output=File.Create(Path.Combine(directory,name+".zip"))){
   for(int i=0;i<count;i++){using(var input=File.OpenRead(Path.Combine(directory,name+"-small-"+i))){await input.CopyToAsync(output);}}
  }
 }
}
