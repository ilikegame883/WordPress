<?php
/** Existing ordinary UI diagnostics with browser-only synthetic AJAX; NOT correctness acceptance. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);const observations=[],controls=[],screens=[];
function eq(v,e,label,control=false){a.deepEqual(v,e,label);(control?controls:observations).push({label,observed:v});}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const fixture={success:true,data:{items:[{apt_name:'가상단지A',area:59,area_pyung:17.8,floor:'3',amount:40000,amount_fmt:'4억',deal_day:'1',build_year:'2010'},{apt_name:'가상단지A',area:84,area_pyung:25.4,floor:'5',amount:60000,amount_fmt:'6억',deal_day:'9',build_year:'2010'}],summary:{total:2,avg:'5억',avg_raw:50000,max:'6억',max_raw:60000,min:'4억',min_raw:40000,top3:[{name:'가상단지A',count:2}]}}};
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const width of [390,1440]){const c=await b.newContext({viewport:{width,height:950}}),p=await c.newPage();let mode='normal',intercepted=0;const errors=[];p.on('pageerror',e=>errors.push(e.message));
  await c.route('**/*',async r=>{const url=r.request().url();if(blocked.test(url))return r.abort();if(url.includes('admin-ajax.php')){const params=new URLSearchParams(r.request().postData()||'');if(!(r.request().postData()||'').includes('nalkkul_re_search'))return r.abort();intercepted++;const data=mode==='normal'?fixture:mode==='error'?{success:false,data:{message:'Synthetic provider failure'}}:{success:true,data:{items:[],summary:null,message:'Synthetic empty page'}};return r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(data)});}return r.continue();});
  let r=await p.goto('https://nalkkul.com/real-estate/',{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Sale ordinary200 '+width,true);eq(await p.locator('#tg-re-region option').count(),26,'25regions plus prompt '+width,true);eq(await p.locator('#tg-re-month option').count(),6,'Current six month options '+width,true);
  eq(await p.locator('input[id*="apt"],select[id*="area"]').count(),0,'No direct apartment/area table filter '+width);
  await p.locator('#tg-re-region').selectOption('11680');await p.locator('#tg-re-month').selectOption('202609');await p.locator('#tg-re-search').click();await p.locator('.tg-re-table tbody tr').first().waitFor();eq(await p.locator('.tg-re-table tbody tr').count(),2,'Synthetic two-row response rendered '+width,true);
  eq(await p.locator('#tg-gap-buy').inputValue(),'50000','Mixed-area sample mean auto-fills property price '+width);
  eq((await p.locator('.tg-re-table tbody').innerText()).includes('2026.09.09'),true,'Original requested month control '+width,true);
  eq(await p.locator('#tg-re-chart-section').isVisible(),true,'Synthetic same-name chart shown '+width,true);
  await p.locator('#tg-re-month').selectOption('202610');await p.locator('[data-sort="amount_asc"]').click();eq([(await p.locator('.tg-re-table tbody').innerText()).includes('2026.10.09'),intercepted],[true,1],'Unqueried selector month relabels old transactions '+width);
  mode='error';await p.locator('#tg-re-search').click();await p.getByText('Synthetic provider failure',{exact:true}).waitFor();eq(await p.locator('#tg-re-chart-section').isVisible(),true,'Previous chart persists after failed query '+width);
  mode='empty';await p.locator('#tg-re-search').click();await p.getByText('Synthetic empty page',{exact:true}).waitFor();eq(await p.locator('#tg-re-chart-section').isVisible(),true,'Previous chart persists after empty query '+width);
  for(const [id,value]of Object.entries({'tg-gap-buy':'50000','tg-gap-jeonse':'35000','tg-gap-sell':'20000','tg-gap-years':'3'}))await p.locator('#'+id).fill(value);await p.locator('#tg-gap-calc').click();eq((await p.locator('#tg-gap-result').innerText()).includes('NaN'),true,'Loss beyond declared gap produces NaN annual return '+width);
  await p.locator('#tg-gap-jeonse').fill('30000');await p.locator('#tg-gap-sell').fill('55000');await p.locator('#tg-gap-calc').click();eq((await p.locator('#tg-gap-result').innerText()).includes('안전'),true,'Ratio60percent labeled safe without rights inputs '+width);
  const old=await p.locator('#tg-gap-result').innerText();await p.locator('#tg-gap-buy').fill('60000');eq((await p.locator('#tg-gap-result').innerText())===old,true,'Edited inputs leave old result visible '+width);
  eq(intercepted,3,'Only three browser-local synthetic sale queries '+width,true);eq(errors,[],'No page exceptions in sampled sequence '+width,true);screens.push({width,saleStatus:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null});
  r=await p.goto('https://nalkkul.com/rent-price/',{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Rent ordinary200 '+width,true);eq(await p.locator('#tg-rp-region').count(),1,'Separate rent region control '+width,true);eq(await p.locator('#tg-rp-month').count(),1,'Separate rent month control '+width,true);eq(await p.locator('input[id*="apt"],select[id*="area"]').count(),0,'No direct apartment/area rent filter '+width);
  r=await p.goto('https://nalkkul.com/jeonse-monthly-rent-real-price-guide/',{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Comparison guide ordinary200 '+width,true);const text=await p.locator('.entry-content').innerText();eq(text.includes('3~6개월'),true,'Guide recommends multi-month matching '+width);eq(text.includes('첫 100건'),false,'Guide omits two-tool first-page limitation '+width);await c.close();
 }
 console.log(JSON.stringify({mode:'Observed existing UI defects, NOT acceptance or real property/tax results',observations:observations.length,controls:controls.length,details:observations,evidence:screens,upstreamRequests:0,fixtureDestination:'Browser interception only; never provider/WordPress DB/cache',scope:'Ads/analytics blocked; no real API search, booking, production writes, Google account submission or user study.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
