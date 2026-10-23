<?php
/** Ordinary anonymous withdrawal checks, no ad interaction or provider search. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
const upper=encodeURI('/서울·인천-초미세먼지-나쁨-4월에도-방심-금물-지/'),lower=upper.replace(/%[A-F0-9]{2}/g,m=>m.toLowerCase());
function eq(actual,expected,message){a.deepEqual(actual,expected,message);checks++;}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const hasRetiredLink=()=>[...document.querySelectorAll('a[href]')].some(a=>{try{const u=new URL(a.href,location.href);return['nalkkul.com','www.nalkkul.com'].includes(u.hostname)&&(decodeURI(u.pathname).replace(/\/$/,'')==='/서울·인천-초미세먼지-나쁨-4월에도-방심-금물-지'||u.searchParams.get('p')==='1069');}catch{return false;}});
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const width of[390,1440]){const c=await b.newContext({viewport:{width,height:900}}),p=await c.newPage();await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  for(const path of[lower,upper,'/?p=1069',lower+'embed/']){const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),404,'Withdrawn ordinary route '+path);eq(new URL(p.url()).pathname==='/',path==='/?p=1069','No unrelated redirect');const text=await p.locator('body').innerText();eq(text.includes('환기팬 사용 최소화'),false,'Incorrect advice not publicly served');eq(text.includes('2026년 4월 14일 20시 기준 주요 도시 대기질'),false,'Withdrawn article body absent');eq(await p.evaluate(hasRetiredLink),false,'No navigation to retired post');evidence.push({width,path,status:r.status(),cache:r.headers()['x-fastcgi-cache']||null});}
  for(const path of['/air-quality/','/bad-air-quality-ventilation-mask-guide/','/today-air-quality-pm10-pm25-check/','/sitemap-page/']){const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Useful existing tool/guide retained '+path);eq(await p.evaluate(hasRetiredLink),false,'No retired recommendation '+path);}
  const single=await c.request.get('https://nalkkul.com/wp-json/wp/v2/posts/1069');eq([401,404].includes(single.status()),true,'Draft REST object not public');eq((await single.text()).includes('환기팬 사용 최소화'),false,'No draft advice via REST');
  for(const path of['/post-sitemap.xml','/feed/']){const r=await c.request.get('https://nalkkul.com'+path);eq(r.status(),200,'Other public XML retained');eq((await r.text()).includes('4월에도 방심 금물')||(await r.text()).includes(lower),false,'No retired post entry');}
  const feed=await c.request.get('https://nalkkul.com'+lower+'feed/');eq([200,404].includes(feed.status()),true,'Comments feed absent or separately checked');if(feed.status()===200){eq((feed.headers()['content-type']||'').includes('rss+xml'),true,'Feed is RSS, not public article');const body=await feed.text();const count=await p.evaluate(s=>{const d=new DOMParser().parseFromString(s,'application/xml');return{errors:d.querySelectorAll('parsererror').length,items:d.querySelectorAll('item').length};},body);eq(count,{errors:0,items:0},'No draft body/comments in empty RSS');eq(body.includes('환기팬 사용 최소화'),false,'No old advice in RSS');}evidence.push({width,commentsFeed:feed.status()});await c.close();
 }
 const c=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());const p=await c.newPage();eq((await p.goto('https://nalkkul.com'+lower,{waitUntil:'domcontentloaded'})).status(),404,'Withdrawal server-side with JS off');await c.close();
 console.log(JSON.stringify({checks,evidence,scope:'Actual ordinary390/1440/JS-off URL/ID/embed/menu/REST/XML checks. Ads blocked, no provider query controls, not an AdSense certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
