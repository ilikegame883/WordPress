<?php
/** Actual ordinary functional checks; ads blocked, no forced provider refresh. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);
let checks=0;const evidence=[];
function eq(actual,expected,message){a.deepEqual(actual,expected,message);checks++;}
function ok(value,message){a.ok(value,message);checks++;}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const snapshot=()=>{const box=document.querySelector('#taq-content');return{
 region:document.querySelector('#taq-sido').value,busy:box.getAttribute('aria-busy'),
 hero:box.querySelector('.taq-hero-time')?.textContent.trim(),
 notices:[...box.querySelectorAll('.taq-data-notice:not([hidden])')].map(n=>n.textContent.replace(/\s+/g,' ').trim()),
 unknownNote:[...box.querySelectorAll('p')].find(n=>n.textContent.includes('측정 시각을 확인할 수 없는 측정소:'))?.textContent.trim()||'',
 rows:[...box.querySelectorAll('tbody tr')].map(r=>({name:r.dataset.station,time:r.dataset.time,raw:r.dataset.sourceTime,shown:r.querySelector('.taq-station-time').textContent.trim()}))
};};
function verify(s){ok(s.rows.length>0,s.region+' actual station rows');eq(s.busy,'false','Not indefinitely loading');
 let unknown=0;
 for(const row of s.rows){if(!row.time){unknown++;eq(row.shown,'기록 없음','Missing stays visibly missing');continue;}
  const m=/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})$/.exec(row.raw);ok(m,'Normalized row has source timestamp');
  const expected=new Date(Date.UTC(+m[1],+m[2]-1,+m[3],+m[4],+m[5])).toISOString().slice(0,16).replace('T',' ');
  eq(row.time,expected,'Independent calendar rollover matches KST text');eq(row.shown,row.time,'Visible row and CSV backing timestamp agree');
 }
 if(unknown){ok(s.unknownNote.includes(unknown+'곳'),'Unknown-time count matches actual rows');ok(s.notices.some(n=>n.includes('최신 데이터 아님')),'Missing timestamps never imply fresh coverage');}
 ok(!s.notices.some(n=>n.includes('마지막으로 정상 수집한 측정값을 표시합니다.')),'Successful collection is not described as failed retrieval fallback');
 return unknown;
}
async function csv(p,region,rows){const waiting=p.waitForEvent('download');await p.locator('[data-taq-action="download-csv"]').click();const d=await waiting;
 eq(d.suggestedFilename(),'nalkkul-air-quality-'+region+'.csv','Download names displayed region');const stream=await d.createReadStream(),chunks=[];for await(const chunk of stream)chunks.push(chunk);const content=Buffer.concat(chunks).toString('utf8');
 const lines=content.replace(/^\uFEFF/,'').split('\r\n');eq(lines.length,rows.length+1,'CSV row coverage');ok(lines[0].includes('측정 시각(KST)'),'CSV explicitly labels timezone');
 const parsed=lines.slice(1).map(line=>[...line.matchAll(/"((?:[^"]|"")*)"(?:,|$)/g)].map(m=>m[1].replace(/""/g,'"')));
 eq(parsed.map(r=>[r[0],r[1],r[5]]),rows.map(r=>[region,r.name,r.time]),'Downloaded times agree with displayed rows; missing stays empty');
}
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const width of[390,1440]){const c=await b.newContext({viewport:{width,height:900},acceptDownloads:true}),p=await c.newPage();const errors=[];p.on('pageerror',e=>errors.push(e.message));
  await c.route('**/*',r=>{const u=r.request().url();return blocked.test(u)||u.includes('admin-ajax.php')&&!u.includes('action=nalkkul_aq_fetch')?r.abort():r.continue();});
  const response=await p.goto('https://nalkkul.com/air-quality/',{waitUntil:'domcontentloaded',timeout:45000});eq(response.status(),200,'Ordinary URL accessible');ok((response.headers()['cache-control']||'').includes('no-store'),'Dynamic HTML not retained as fresh static page');
  const seoul=await p.evaluate(snapshot);verify(seoul);ok(!seoul.hero.includes('기록 없음'),'Seoul summary has an actual observation time');
  const ajax=await c.request.get('https://nalkkul.com/wp-admin/admin-ajax.php?action=nalkkul_aq_fetch&sido='+encodeURIComponent('서울'));eq(ajax.status(),200,'Actual AJAX accessible');ok((ajax.headers()['cache-control']||'').includes('no-store'),'AJAX no-store');const payload=await ajax.json();eq(payload.success,true,'Cached Seoul AJAX succeeds');
  const apiRows=await p.evaluate(html=>{const d=new DOMParser().parseFromString(html,'text/html');return[...d.querySelectorAll('tr[data-time]')].map(r=>({name:r.dataset.station,time:r.dataset.time,raw:r.dataset.sourceTime,shown:r.querySelector('.taq-station-time').textContent.trim()}));},payload.data.html);eq(apiRows,seoul.rows,'Ordinary HTML and AJAX show same observation/source times');
  await csv(p,'서울',seoul.rows);
  const changed=p.waitForResponse(r=>r.url().includes('action=nalkkul_aq_fetch'));await p.locator('#taq-sido').selectOption('인천');await changed;await p.waitForFunction(()=>document.querySelector('#taq-content').getAttribute('aria-busy')==='false');
  const incheon=await p.evaluate(snapshot);eq(incheon.region,'인천','Actual second-region switch');const unknown=verify(incheon);await csv(p,'인천',incheon.rows);
  // Browser-only failure injection; never send this condition upstream or modify saved data.
  await c.route('**/admin-ajax.php?action=nalkkul_aq_fetch*',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify({success:false,data:'격리된 브라우저 실패 시나리오'})}));
  await p.locator('#taq-sido').selectOption('부산');await p.waitForFunction(()=>document.querySelector('#taq-content').getAttribute('aria-busy')==='false');
  const failed=await p.evaluate(snapshot);eq(failed.region,'인천','Failed switch rolls selector back to displayed data');eq(failed.rows,incheon.rows,'Failed switch preserves exact source/observation times');ok(await p.locator('.taq-request-error').isVisible(),'Failure is visible');await csv(p,'인천',incheon.rows);
  // Isolated client clock advance verifies open-tab warning without refresh/API/ad requests.
  await p.evaluate(()=>{document.querySelectorAll('.taq-data-notice--stale:not(.taq-age-warning)').forEach(n=>n.remove());const n=document.querySelector('.taq-age-warning');n.dataset.measuredAt=String(Math.floor(Date.now()/1000)-7201);document.dispatchEvent(new Event('visibilitychange'));});
  ok(await p.locator('.taq-age-warning').isVisible(),'Open tab warns after observation age exceeds threshold');eq(errors,[],'No JavaScript exceptions');
  evidence.push({width,seoulRows:seoul.rows.length,seoulTimes:[...new Set(seoul.rows.map(r=>r.time))],incheonRows:incheon.rows.length,incheonUnknown:unknown,cache:response.headers()['x-fastcgi-cache']||null});await c.close();
 }
 const c=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());const p=await c.newPage();const r=await p.goto('https://nalkkul.com/air-quality/?sido='+encodeURIComponent('인천'),{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Direct regional link works with JS off');const s=await p.evaluate(snapshot);eq(s.region,'인천','JS-off region is server-rendered');verify(s);await c.close();
 console.log(JSON.stringify({checks,evidence,scope:'Actual ordinary390/1440/JS-off HTML, cached AJAX and real CSV downloads. Failure/aging only browser-local; no forced provider refresh or ad interaction.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $p ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $p ) );
