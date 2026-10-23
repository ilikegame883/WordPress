<?php
/** Public acceptance: actual region queries first, then clearly isolated browser fixtures. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);
const bypass=process.argv.includes('--bypass'),url='https://nalkkul.com/ev-charger/'+(bypass?'?ev_acceptance=20261023':''),live=[];
let checks=0;function eq(v,e,label){a.deepEqual(v,e,label);checks++;}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});
async function context(options){const c=await browser.newContext(options);await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());return c;}
try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));await p.clock.install();
  const response=await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});eq(response.status(),200,'Public page');
  const app=p.locator('#nk-ev');eq(await app.count(),1,'NEW UI required, not a cached old screen');
  const form=app.locator('form'),region=app.locator('#nk-ev-region'),district=app.locator('#nk-ev-district'),submit=form.locator('[type=submit]'),result=app.locator('[data-result]'),status=app.locator('[data-message]'),rows=app.locator('tbody tr');
  await p.waitForFunction(()=>!document.querySelector('#nk-ev form [type=submit]').disabled);
  eq(await p.locator('h1').count(),1,'One H1');eq((await p.locator('meta[name=robots]').getAttribute('content')).includes('noindex'),true,'Noindex unchanged');
  await submit.click();eq((await status.innerText()).includes('시/도'),true,'Blank rejected');eq(await region.evaluate(el=>el===document.activeElement),true,'Invalid focus');
  const done=()=>p.waitForFunction(()=>document.querySelector('#nk-ev [data-result]').getAttribute('aria-busy')==='false'&&!document.querySelector('#nk-ev form [type=submit]').disabled,{},{timeout:25000});
  async function choose(r,d){await region.selectOption(r);await district.selectOption(d);}
  for(const [r,d]of[['11','11110'],['26','26110']]){
   await choose(r,d);eq(await result.isVisible(),false,'Region change clears result');await submit.click();await done();
   const visible=await result.isVisible();const entry={width,region:r,district:d,status:await status.innerText(),rows:await rows.count(),cache:response.headers()['x-fastcgi-cache']||null};
   if(visible){entry.coverage=await app.locator('[data-coverage]').innerText();entry.freshness=await app.locator('[data-freshness]').innerText();eq(entry.rows>0,true,'Actual validated rows');eq(entry.coverage.includes('최대 100행'),true,'Actual scope');eq(entry.freshness.includes('KST'),true,'Actual receipt timezone');eq((await rows.locator('td:nth-child(4)').allTextContents()).some(t=>t.includes('이용가능')),false,'No unqualified available status claim (provider hours may legitimately contain that word)');}
   else{eq(entry.rows,0,'Actual failure has no invented rows');eq(/실패|연결|조회|확인/.test(entry.status),true,'Actual API failure explicit');}
   live.push(entry);
   if(r==='26'&&visible&&!(await app.locator('[data-next]').isDisabled())){
    await app.locator('[data-next]').click();await done();
    const second={width,region:r,district:d,page:2,rows:await rows.count(),status:await status.innerText()};
    if(await result.isVisible()){second.coverage=await app.locator('[data-coverage]').innerText();eq(second.coverage.includes('101–'),true,'Actual provider second-page offset');eq(second.rows>0&&second.rows<=100,true,'Actual second-page rows bounded');}
    else eq(second.rows,0,'Actual second-page failure has no fake replacement');live.push(second);
   }
  }
  let requests=0,mode='normal',sent=[];
  function field(raw,name){return(raw.match(new RegExp('name="'+name+'"\\r?\\n\\r?\\n([^\\r\\n]*)'))||[])[1]||'';}
  function fixture(query){
   const first={station_key:'TEST|A',station_id:'A',charger_id:'01',name:'합성 시험 <img src=x onerror="window.__evInjected=true">',address:'가상 주소',detail:'가상 상세',operator:'가상 기관',hours:'가상 이용시간',type:'NACS',output:'100',speed:'fast',status_code:'2',status_label:'충전대기 보고',status_changed_at:1,changed_kst:'2026-10-23 18:00:00',limit:'Y',limit_detail:'가상 제한',parking_free:null,note:'합성 시험 전용'};
   const items=query.page===1?[first,{...first,charger_id:'02',output:null,speed:'unknown',type:'종류 미확인',status_label:'상태 미확인',status_code:null},{...first,station_key:'TEST|B',station_id:'B',charger_id:'01',name:'합성 두 번째',output:'7',speed:'slow'}]:[{...first,station_key:'TEST|LAST',station_id:'LAST',name:'합성 마지막'}];
   return{schema:2,query:{...query,size:100},fetched_at:1,total:101,raw_count:items.length,offset:(query.page-1)*100,has_next:query.page===1,deleted_count:0,invalid_count:0,duplicate_count:0,items:mode==='empty'?[]:items,stale:mode==='stale',api_failed:mode==='stale',age_seconds:mode==='aged'?65:0,received_kst:'2026-10-23 18:00:00',source:'합성 시험 출처'};
  }
  await p.route('**/wp-admin/admin-ajax.php',async route=>{
   const raw=route.request().postData()||'';if(field(raw,'action')!=='nalkkul_ev_search'){await route.abort();return;}
   requests++;sent.push([...raw.matchAll(/name="([^"]+)"/g)].map(m=>m[1]).sort().join(','));
   const query={region:field(raw,'region'),district:field(raw,'district'),page:Number(field(raw,'page'))};
   if(mode==='network'){await route.abort();return;}
   if(mode==='malformed'){await route.fulfill({status:200,contentType:'text/html',body:'not JSON'});return;}
   const current=mode;
   const data=fixture(query);if(mode==='empty'){data.total=0;data.raw_count=0;data.has_next=false;}
   if(mode==='mismatch')data.query.region='26';
   if(current==='delay')await new Promise(r=>setTimeout(r,350));
   try{await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify(current==='error'?{success:false,data:{message:'합성 API 실패'}}:{success:true,data})});}catch(e){if(current!=='delay')throw e;}
  });
  await choose('11','11110');async function search(m='normal'){mode=m;await submit.click();await done();}
  await search();eq(await rows.count(),3,'Fixture rows');eq((await app.locator('[data-count]').innerText()).includes('충전소 2곳 · 충전기 3기'),true,'Station versus charger counts');
  eq(await rows.first().innerText().then(t=>t.includes('<img')),true,'Provider text remains literal');eq(await p.evaluate(()=>window.__evInjected||false),false,'No HTML execution');eq(await app.locator('tbody img').count(),0,'No injected DOM image');
  eq((await rows.first().innerText()).includes('이용 제한 있음'),true,'Limit preserved');eq((await rows.nth(1).innerText()).includes('출력 미확인'),true,'Unknown output not0');
  const before=requests;await app.locator('#nk-ev-keyword').fill('두 번째');eq(await rows.count(),1,'Local keyword filter');await app.locator('#nk-ev-output').selectOption('fast');eq(await rows.count(),0,'Combined local filters');eq((await result.innerText()).includes('다른 페이지도'),true,'No-match scoped to page');eq(requests,before,'No keyword/filter API transmission');
  await app.locator('#nk-ev-keyword').fill('');await app.locator('#nk-ev-output').selectOption('unknown');eq(await rows.count(),1,'Unknown output filter');await app.locator('#nk-ev-output').selectOption('all');
  await app.locator('[data-next]').click();await done();eq(await rows.count(),1,'Next page');eq((await app.locator('[data-coverage]').innerText()).includes('101–101'),true,'Last page range');eq(await app.locator('[data-next]').isDisabled(),true,'Last page next disabled');
  await app.locator('[data-previous]').click();await done();eq(await rows.count(),3,'Previous page');
  await search('stale');eq((await result.innerText()).includes('현 상태 미확인'),true,'Failure snapshot unknown');eq((await app.locator('[data-warning]').innerText()).includes('실패'),true,'Explicit failure snapshot warning');eq((await app.locator('[data-freshness]').innerText()).includes('2026-10-23 18:00:00'),true,'Snapshot timestamp not renewed');eq((await app.locator('tbody').innerText()).includes('충전대기 보고'),false,'Stale snapshot cannot report current waiting');
  await search('aged');eq((await app.locator('tbody').innerText()).includes('충전대기 보고'),false,'Old cached receipt immediately unknown');
  await search('empty');eq(await rows.count(),0,'Genuine empty fixture no replacement');eq((await result.innerText()).includes('반환한 행이 없습니다'),true,'Empty distinct from API error');
  for(const m of['error','network','malformed','mismatch']){await search(m);eq(await result.isVisible(),false,'Failure clears result '+m);eq(await rows.count(),0,'No invented rows '+m);eq(await submit.isDisabled(),false,'Can retry '+m);}
  await search();mode='delay';await submit.click();await region.selectOption('26');await p.waitForTimeout(450);eq(await result.isVisible(),false,'Late response ignored after changed query');eq(await submit.isDisabled(),false,'Abort unlocks form');
  await choose('11','11110');await search();await form.locator('[type=reset]').click();eq(await region.inputValue(),'','Reset region');eq(await district.isDisabled(),true,'Reset dependent region');eq(await result.isVisible(),false,'Reset result');
  await search();eq(await result.isVisible(),false,'Missing region still rejected after reset');
  await choose('11','11110');await search();const noPolling=requests;await p.clock.fastForward(65000);eq((await app.locator('tbody').innerText()).includes('충전대기 보고'),false,'Open screen ages to unknown');eq(requests,noPolling,'No automatic API polling');
  eq(sent.every(keys=>keys==='action,district,nonce,page,region'),true,'Only declared query fields transmitted, no local keyword');
  for(const id of['nk-ev-region','nk-ev-district','nk-ev-keyword','nk-ev-output'])eq(await app.locator('#'+id).evaluate(el=>el.labels.length),1,'Associated label');
  eq(await app.locator('input[name],select[name]').count(),0,'No native values serialized');eq(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true,'No body overflow');
  eq(errors,[],'No JavaScript exceptions');await c.close();
 }
 for(const mode of['no-js','asset-failure']){
  const c=await context({javaScriptEnabled:mode!=='no-js',viewport:{width:390,height:900}});
  if(mode==='asset-failure')await c.route('**/assets/ev-charger.js*',r=>r.abort());
  const p=await c.newPage();await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});const app=p.locator('#nk-ev');eq(await app.locator('[type=submit]').isDisabled(),true,mode+' safe disabled submit');
  if(mode==='no-js')eq(await app.locator('noscript a').isVisible(),true,'No-JS official alternative');await c.close();
 }
 console.log(JSON.stringify({checks,urlMode:bypass?'Explicit query-bypass, NOT ordinary-cache proof':'Ordinary public URI',live,fixtures:'Browser-only UI/error/age fixtures AFTER real queries; never written to production cache',adsInteracted:false},null,2));
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
