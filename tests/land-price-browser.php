<?php
/** php tests/land-price-browser.php <playwright-path> [isolated]; no ads, upstream APIs or persisted fixtures. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),{spawnSync}=require('node:child_process'),{chromium}=require(process.argv[2]);
const isolated=process.argv.includes('isolated'),base='https://nalkkul.com';let checks=0;const evidence=[];
const eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;},ok=(v,m)=>{assert.ok(v,m);checks++;};
const required=['주소별 공시지가를 조회하거나 국토교통부 API 데이터를 수신하지 않습니다','가격기준년도·기준일자·공시일자','가상 입력 예시','165,000,000원','자동 수집·갱신하지 않습니다'];
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
async function exercise(p){
 const root=p.locator('.tg-lp').first(),form=root.locator('form'),result=root.locator('.tg-lp-result'),error=form.locator('[role=alert]');
 const fill=async(a,v,d='2026-01-01')=>{await form.locator('[name=area]').fill(a);await form.locator('[name=price]').fill(v);await form.locator('[name=date]').fill(d);};
 eq(await root.locator('select').count(),0,'No unverified ratio choices');eq(await result.isVisible(),false,'No prefilled prices or results');
 for(const [area,price,total] of [['330','500000','165,000,000원'],['1','10001','10,001원'],['0.01','149','1원'],['0.01','150','2원'],['1.23','123456','151,851원'],['100000000','1000000000000','100,000,000,000,000,000,000원']]){
  await fill(area,price);await form.locator('button').click();eq(await result.isVisible(),true,'Valid inputs render');eq(await result.locator('[data-result=total]').innerText(),total,'Exact product/half-up rounding '+area+'*'+price);eq(await result.locator('[data-result=date]').innerText(),'2026-01-01','User reference date, not latest fetched time');eq(await error.isVisible(),false,'No error for valid input');
 }
 await form.locator('[name=area]').fill('2');eq(await result.isVisible(),false,'Changed inputs immediately hide obsolete result');eq(await result.locator('[data-result=total]').innerText(),'','No stale hidden amount');
 for(const [a,v,d,field] of [['','10','2026-01-01','area'],['-1','10','2026-01-01','area'],['0','10','2026-01-01','area'],['1.001','10','2026-01-01','area'],['1e2','10','2026-01-01','area'],['100000001','10','2026-01-01','area'],['1','0','2026-01-01','price'],['1','1.5','2026-01-01','price'],['1','1,000','2026-01-01','price'],['1','1000000000001','2026-01-01','price'],['1','10','','date'],['1','10','2100-01-01','date']]){
  await fill(a,v,d);await form.locator('button').click();eq(await error.isVisible(),true,'Invalid input gets explicit error');eq(await result.isVisible(),false,'No result for invalid input');eq(await form.locator(':focus').getAttribute('name'),field,'Error focus points to invalid field');
 }
 await fill('330','500000','2025-07-01');await form.locator('button').focus();await p.keyboard.press('Enter');eq(await result.locator('[data-result=total]').innerText(),'165,000,000원','Keyboard recovers after invalid input');eq(await result.locator('[data-result=date]').innerText(),'2025-07-01','No automatic year replacement');
}
(async()=>{
 const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
  let html='';if(isolated){const r=spawnSync('wp',['eval',`echo do_shortcode(require getcwd().'/content/pages/770-land-price.php');`],{encoding:'utf8',maxBuffer:2e6});assert.equal(r.status,0,'WP-rendered fixture');html=r.stdout;}
  for(const width of [390,1440]){
   const c=await browser.newContext({viewport:{width,height:900}});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());
   const p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
   let status=null,headers={};if(isolated){await p.setContent(html);}else{
    const r=await p.goto(base+'/land-price/',{waitUntil:'domcontentloaded',timeout:45000});status=r.status();headers=r.headers();eq(status,200,'Ordinary HTTP200');eq(await p.locator('h1').innerText(),'공시지가 조회','Original title retained');ok((await p.locator('meta[name=robots]').getAttribute('content')).includes('noindex'),'Noindex retained, not AdSense exclusion');eq(await p.locator('link[rel=canonical]').count(),0,'Installed Yoast suppresses canonical on noindex');ok((await p.locator('meta[name=description]').getAttribute('content')).includes('시가·세금 추정은 제공하지 않습니다'),'Current ordinary description');
   }
   const text=await p.locator('body').innerText();for(const s of required)ok(text.includes(s),'Current guidance '+s);
   for(const s of ['공시지가 정보 API의 공식 데이터를 사용합니다','70% (평균)','예상 시가 (시장가)','2024년 공시지가 현실화율 참고'])eq(text.includes(s),false,'Old unsupported claim absent '+s);
   let sent=0;const listener=r=>{if(/fetch|xhr/.test(r.resourceType())||r.method()==='POST')sent++;};p.on('request',listener);
   await exercise(p);eq(sent,0,'Calculator interactions send no form/fetch/XHR requests');p.off('request',listener);
   eq(errors,[],'No JavaScript exceptions');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No document horizontal overflow');
   eq(await p.locator('a[href="https://www.realtyprice.kr/notice/gsindividual/search.htm"]').count(),1,'Official lookup link');
   evidence.push({width,mode:isolated?'isolated WP-rendered document':'ordinary public page',status,fastcgi:headers['x-fastcgi-cache']||null,edge:headers['cf-cache-status']||null});await c.close();
  }
  if(!isolated){
   const c=await browser.newContext({viewport:{width:390,height:900},javaScriptEnabled:false});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());const p=await c.newPage();eq((await p.goto(base+'/land-price/',{waitUntil:'domcontentloaded'})).status(),200,'OrdinaryJS-off200');for(const s of required)ok((await p.locator('body').innerText()).includes(s),'Guidance without JS');ok((await p.locator('noscript').innerText()).includes('JavaScript가 필요합니다'),'Honest JS fallback');
   const rest=await c.request.get(base+'/wp-json/wp/v2/pages/770');eq(rest.status(),200,'Public REST200');const data=await rest.json();for(const s of required)ok(data.content.rendered.includes(s),'Current REST content '+s);
   const map=await c.request.get(base+'/page-sitemap.xml');eq(map.status(),200,'Sitemap200');eq((await map.text()).includes(base+'/land-price/'),false,'Retained noindex omitted from sitemap');
   for(const path of ['/real-estate/','/rent-price/','/sitemap-page/','/개인정보처리방침/'])eq((await c.request.get(base+path)).status(),200,'Related destination200');
   for(const path of ['/content/pages/770-land-price.php','/scripts/deploy-land-price-770-20261025.php','/tests/land-price-content.php','/tests/land-price-browser.php'])eq((await c.request.get(base+path)).status(),404,'CLI source not public');
   for(const name of ['nalkkul-before-land-price-770-20261025.sql','land-price-770-before-20261025.xml','land-price-before-20261025.txt'])eq((await c.request.get(base+'/wp-content/ai-backups/'+name)).status(),403,'Backup403');await c.close();
  }
  console.log(JSON.stringify({checks,evidence,observedKST:new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date()),scope:'Synthetic arithmetic/validation/accessibility and explicit page scope. No official parcel result, ad interaction, human user study, publisher certification or AdSense decision.'},null,2));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(array('node','-',...array_slice($argv,1)),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
