<?php
/** Ordinary anonymous withdrawal checks. Ads/analytics blocked; no stock query or ad interaction. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const retiredLinks=()=>[...document.querySelectorAll('a[href]')].filter(a=>{try{const u=new URL(a.href,location.href);return['nalkkul.com','www.nalkkul.com'].includes(u.hostname)&&(['/stock-analysis','/stock-price'].includes(decodeURI(u.pathname).toLowerCase().replace(/\/$/,''))||['693','669'].includes(u.searchParams.get('p')||u.searchParams.get('page_id')));}catch{return false;}}).map(a=>a.href);
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const width of[390,1440]){
  const c=await b.newContext({viewport:{width,height:900}}),p=await c.newPage();let stockRequests=0;
  await c.route('**/*',r=>{const req=r.request(),u=req.url(),body=req.postData()||'';if(u.includes('admin-ajax.php')&&/nalkkul_sa_|nalkkul_stockprice_search/.test(u+body))stockRequests++;return blocked.test(u)||u.includes('admin-ajax.php')||u.includes('apis.data.go.kr')?r.abort():r.continue();});
  for(const [id,slug] of[['693','stock-analysis'],['669','stock-price']]){
   for(const path of['/'+slug+'/','/'+slug.toUpperCase()+'/','/?page_id='+id,'/?p='+id,'/'+slug+'/embed/']){
    const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),404,'Withdrawn ordinary route '+path+' at'+width);eq(new URL(p.url()).pathname==='/',path.startsWith('/?'),'No unrelated redirect');const html=await p.content();eq(/id="(?:tg-sa-wrap|tg-sa-results|nkSpResults)"/.test(html),false,'Old stock UI absent');eq(await p.evaluate(retiredLinks),[],'No retired recommendations on404');evidence.push({width,path,status:r.status(),cache:r.headers()['x-fastcgi-cache']||null});
   }
   const single=await c.request.get('https://nalkkul.com/wp-json/wp/v2/pages/'+id);eq([401,404].includes(single.status()),true,'Draft REST object not public '+id);eq((await single.text()).includes('[nalkkul_stock'),false,'No draft shortcode via REST');
   const list=await c.request.get('https://nalkkul.com/wp-json/wp/v2/pages?slug='+slug);eq(list.status(),200,'REST collection preserved');eq(await list.json(),[],'Draft absent in slug collection');
   const feed=await c.request.get('https://nalkkul.com/'+slug+'/feed/');eq([200,404].includes(feed.status()),true,'Withdrawn comments feed absent or empty');if(feed.status()===200){eq((feed.headers()['content-type']||'').includes('rss+xml'),true,'Empty RSS not a hidden tool page');eq(await p.evaluate(s=>{const d=new DOMParser().parseFromString(s,'application/xml');return{errors:d.querySelectorAll('parsererror').length,items:d.querySelectorAll('item').length};},await feed.text()),{errors:0,items:0},'No retired body/comments in feed');}evidence.push({width,slug,commentsFeed:feed.status()});
  }
  const retained={'/':'공공데이터를 직접 비교하는 무료 생활 도구','/sitemap-page/':'도구별 확인 범위','/company-info/':'기업개요 조회','/about/':'날꿀닷컴','/air-quality/':'PM2.5'};
  for(const [path,expected] of Object.entries(retained)){const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Unrelated public destination retained '+path);const text=await p.locator('body').innerText();eq(text.includes(expected),true,'Expected retained content, not empty200 '+path);eq(await p.evaluate(retiredLinks),[],'No broken stock recommendations '+path);eq(await p.locator('.widget_nalkkul_stock').count(),0,'Separate quote widget absent '+path);if(path==='/sitemap-page/')eq(text.includes('국내 주식 가격 데이터와 기술 지표'),false,'Obsolete hub row removed');}
  for(const id of['716','717','718','719','720','839']){const r=await p.goto('https://nalkkul.com/?p='+id,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Historical development article retained '+id);eq(await p.locator('.nalkkul-stock-retirement-note').count(),1,'One current retirement notice '+id);eq(await p.evaluate(retiredLinks),[],'No retired CTA in development article '+id);}
  eq(stockRequests,0,'No browser-generated retired AJAX');await c.close();
 }
 const c=await b.newContext({javaScriptEnabled:false,viewport:{width:390,height:900}});await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());const p=await c.newPage();
 for(const path of['/stock-analysis/','/stock-price/'])eq((await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded'})).status(),404,'Server-side withdrawal without JS');
 eq((await p.goto('https://nalkkul.com/sitemap-page/',{waitUntil:'domcontentloaded'})).status(),200,'Hub available without JS');eq(await p.evaluate(retiredLinks),[],'JS-off navigation clean');
 for(const action of['nalkkul_sa_search','nalkkul_sa_ai','nalkkul_sa_market','nalkkul_sa_screening','nalkkul_sa_history','nalkkul_sa_auto_post','nalkkul_sa_chart_data','nalkkul_stockprice_search','nalkkul_sa_unknown_legacy']){
  const r=await c.request.post('https://nalkkul.com/wp-admin/admin-ajax.php',{form:{action,nonce:'old-browser-cache',itmsNm:'테스트',name:'테스트'}});eq(r.status(),410,'Closed anonymous endpoint '+action);const body=await r.json();eq(body.success,false,'Not a price/data success');eq(body.data.code,'service_retired','Explicit withdrawal reason');eq(Object.keys(body.data).sort(),['code','message'],'No cached prices/history/credentials');eq((r.headers()['cache-control']||'').includes('no-store'),true,'Retirement response not cacheable');
 }
 for(const path of['/page-sitemap.xml','/post-sitemap.xml','/feed/']){const r=await c.request.get('https://nalkkul.com'+path);eq(r.status(),200,'Other XML retained '+path);eq(/\/stock-(?:analysis|price)\//i.test(await r.text()),false,'No withdrawn entries/CTAs in public XML '+path);}
 await c.close();console.log(JSON.stringify({checks,evidence,scope:'Actual anonymous390/1440/JS-off/REST/XML/410 checks. No retired provider query or ad interaction. Authenticated hooks verified separately, not logged-in browser certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $p ) ) { exit( 1 ); } fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $p ) );
