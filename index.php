<?php
declare(strict_types=1);
require __DIR__ . '/app/llm_metrics.php';
require __DIR__ . '/app/system_metrics.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'");
if (isset($_GET['metrics'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['timestamp' => microtime(true), 'llm' => collectLlmMetrics(), 'system' => collectSystemMetrics(), 'gpu' => collectGpuMetrics()], JSON_THROW_ON_ERROR);
    exit;
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>KUZAI-MONITOR</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#10151d;color:#e5eaf2;font:15px system-ui,sans-serif}main{max-width:1280px;margin:auto;padding:28px}header{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}h1{font-size:26px;letter-spacing:2px;margin:0}h2{font-size:15px;letter-spacing:1px;color:#aab8ca;margin-top:30px}section{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}.metric{background:#192330;border:1px solid #2d3b4b;border-radius:8px;padding:16px}.label{color:#aab8ca;font-size:13px}.value{font-size:27px;font-weight:600;margin-top:8px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}footer{margin-top:32px;color:#aab8ca;font-size:12px}#status{color:#aab8ca}
#live .metric:first-child{grid-column:span 2;border-color:#65c8ee}#live .metric:first-child .value{font-size:clamp(17.6px,2.75vw,30.8px);color:#65c8ee}#live .metric .value{font-size:22px}.value{font-size:23px;overflow-wrap:normal}@media(max-width:540px){#live .metric:first-child{grid-column:span 1}main{padding:14px}}
</style></head><body><main><header><h1>KUZAI-MONITOR</h1><span id="status" role="status">Connecting</span></header>
<h2>LIVE / GENERATION</h2><section id="live"></section><canvas id="history" width="1000" height="260" style="width:100%;height:260px;background:#192330;margin-top:12px" aria-label="One hour decode rate history"></canvas><h2>LLM / HISTORICAL COUNTERS & REQUESTS</h2><section id="llm"></section>
<h2>GPU / NVIDIA</h2><section id="gpu"></section>
<h2>HOST / LINUX</h2><section id="host"></section>
<h2>NETWORK / INTERFACES</h2><section id="network"></section>
<footer>THE KUZ NETWORK - KUSANAGI8200 - @2026</footer></main>
<script>
'use strict';
let previous=null,history=[],sum=0,duration=0,peak=0;
function liveHistory(t,v){
 history.push([t,v]);history=history.filter(a=>a[0]>=t-3600);
 const canvas=document.getElementById("history"),ctx=canvas.getContext("2d"),w=canvas.width,h=canvas.height;
 ctx.clearRect(0,0,w,h);
 const max=Math.max(40,Math.ceil(Math.max(0,...history.map(a=>a[1]??0))/10)*10),left=58,right=w-20,top=22,bottom=h-32;
 ctx.font="13px system-ui";ctx.fillStyle="#aab8ca";ctx.strokeStyle="#344354";ctx.lineWidth=1;
 for(let i=0;i<=4;i++){const y=bottom-(bottom-top)*i/4;ctx.beginPath();ctx.moveTo(left,y);ctx.lineTo(right,y);ctx.stroke();ctx.fillText((max*i/4).toFixed(0),12,y+4);}
 for(let i=0;i<=6;i++){const x=left+(right-left)*i/6;ctx.beginPath();ctx.moveTo(x,top);ctx.lineTo(x,bottom);ctx.stroke();ctx.fillText(i===6?"now":"-"+(60-i*10)+"m",x-15,h-10);}
 ctx.fillText("decode/s",12,14);
 ctx.strokeStyle="#65c8ee";ctx.lineWidth=2;ctx.beginPath();let started=false;
 for(const [x,y] of history){if(y===null){started=false;continue;}const px=left+(right-left)*(x-t+3600)/3600,py=bottom-(bottom-top)*y/max;if(started)ctx.lineTo(px,py);else ctx.moveTo(px,py);started=true;}ctx.stroke();
}
const number=(n,d=0)=>typeof n==='number'&&Number.isFinite(n)?n.toLocaleString('en-US',{maximumFractionDigits:d}):'N/A';
const unit=(n,u,d=0)=>number(n,d)+(typeof n==='number'&&Number.isFinite(n)?' '+u:'');
const ratio=(a,b)=>typeof a==='number'&&typeof b==='number'&&b>0?100*a/b:null;
const gib=n=>typeof n==='number'?n/1073741824:null;
function render(id,items){
 const el=document.getElementById(id);
 el.replaceChildren(...items.map(([label,value])=>{
  const card=document.createElement('div');card.className='metric';
  const l=document.createElement('div');l.className='label';l.textContent=label;
  const v=document.createElement('div');v.className='value';v.textContent=value;
  card.append(l,v);return card;
 }));
}
async function refresh(){
 try{
  const response=await fetch('?metrics=1',{cache:'no-store',signal:AbortSignal.timeout(6000)});
  if(!response.ok)throw Error('HTTP '+response.status);
  const d=await response.json(),m=d.llm.metrics,s=d.system,g=d.gpu.devices[0],p=previous;
  const dt=p?d.timestamp-p.timestamp:0;
  const rate=(a,b)=>dt>0&&typeof a==='number'&&typeof b==='number'&&a>=b?(a-b)/dt:null;
  const active=m.requests_processing, old=p?.llm.metrics;
  const valid=d.llm.available&&p?.llm.available&&dt>0&&dt<=5;
  const decode=active===0&&d.llm.available?0:valid&&active>0&&old.requests_processing>0?rate(m.n_decode_total,old.n_decode_total):null;
  const mono=active===1&&old?.requests_processing===1&&decode!==null&&m.prompt_tokens_total===old.prompt_tokens_total&&m.tokens_predicted_total===old.tokens_predicted_total;
  if(!valid||active===0||old?.requests_processing!==active||decode===null){sum=0;duration=0;peak=0;}
  if(decode!==null&&active>0){sum+=decode*dt;duration+=dt;peak=Math.max(peak,decode);}
  render('live',[
   [mono?'LIVE TOKENS/S (ESTIMATE)':active===0&&d.llm.available?'LIVE TOKENS/S (IDLE)':'LIVE DECODE RATE',unit(decode,mono||active===0?'tok/s':'decode/s',2)],
   ['Observed active mean',unit(duration>0?sum/duration:active===0?0:null,'decode/s',2)],
   ['Observed active peak',unit(duration>0?peak:active===0?0:null,'decode/s',2)],
   ['Measurement status',!d.llm.available?'Unavailable':active===0?'Idle':mono?'Single slot / estimate':'Decode only / unverified phase']
  ]);
  liveHistory(d.timestamp,decode);
  render('llm',[
   ['Prompt tokens (engine lifetime)',number(m.prompt_tokens_total)],
   ['Generated tokens (engine lifetime)',number(m.tokens_predicted_total)],
   ['Historical generation throughput',unit(m.predicted_tokens_seconds,'tok/s',2)],
   
   ['Historical prompt throughput',unit(m.prompt_tokens_seconds,'tok/s',2)],
   ['Active requests',number(m.requests_processing)],['Queued requests',number(m.requests_deferred)],
   ['Generation time (cumulative)',unit(m.tokens_predicted_seconds_total,'s',2)],
   ['Prompt time (cumulative)',unit(m.prompt_seconds_total,'s',2)]
  ]);
  render('gpu',g?[
   ['Device',g.name],['GPU utilization',unit(g['utilization.gpu'],'%')],
   ['Temperature',unit(g['temperature.gpu'],'°C')],
   ['VRAM used',unit(g['memory.used'],'MiB')+' / '+unit(g['memory.total'],'MiB')],
   ['Power',unit(g['power.draw'],'W',2)],['Graphics clock',unit(g['clocks.current.graphics'],'MHz')]
  ]:[['GPU','Unavailable']]);
  const c=s.cpu,pc=p?.system.cpu,mem=s.memory_bytes;
  const cpu=c&&pc&&c.total_ticks>pc.total_ticks&&c.idle_ticks>=pc.idle_ticks?100*(1-(c.idle_ticks-pc.idle_ticks)/(c.total_ticks-pc.total_ticks)):null;
  render('host',[
   ['CPU utilization',unit(cpu,'% ',1)],['Load average (1 min)',number(s.load_average?.[0],2)],
   ['RAM used',unit(gib(mem.MemTotal-mem.MemAvailable),'GiB',2)],
   ['RAM utilization',unit(ratio(mem.MemTotal-mem.MemAvailable,mem.MemTotal),'%',1)],
   ['Swap used',unit(gib(mem.SwapTotal-mem.SwapFree),'GiB',2)],
   ['Disk free',unit(gib(s.disk.free_bytes),'GiB',1)],['Uptime',unit(s.uptime_seconds/3600,'h',2)]
  ]);
  render('network',Object.entries(s.network).flatMap(([name,n])=>[
   [name+' RX',unit(rate(n.rx_bytes,p?.system.network[name]?.rx_bytes),'B/s',0)],
   [name+' TX',unit(rate(n.tx_bytes,p?.system.network[name]?.tx_bytes),'B/s',0)]
  ]));
  previous=d;
  document.getElementById('status').textContent=(d.llm.available&&d.gpu.available?'ONLINE':'DEGRADED')+' / '+new Date().toLocaleTimeString();
 }catch(e){previous=null;sum=0;duration=0;peak=0;render('live',[['LIVE DECODE RATE','N/A'],['Measurement status','Stale']]);liveHistory(Date.now()/1000,null);document.getElementById('status').textContent='STALE / '+e.message;}
 finally{setTimeout(refresh,1000);}
}
refresh();
</script></body></html>
