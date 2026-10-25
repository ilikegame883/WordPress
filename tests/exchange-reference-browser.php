<?php
/** php tests/exchange-reference-browser.php <playwright-path>; ordinary page and browser-local fixtures, no ads or transactions. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[],base='https://nalkkul.com';
const currencies=['KRW','USD','EUR','JPY','CNY','GBP','THB','PHP'];
const ok=(v,m)=>{assert.ok(v,m);checks++;},eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;};
const required=['유럽중앙은행(ECB)이 공개한 EUR 기준환율','VND·TWD는 지원하지 않으며','JPY도 100엔이 아닌 1엔 단위','수신 시각이 오늘이어도','7일은 이 도구의 사용 제한','입력 금액 ÷ 입력 통화 기준값 × 변환 통화 기준값','전송·저장하지 않습니다'];
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const fmt=n=>n>0&&n<0.000001?'< 0.000001':n.toLocaleString('ko-KR',{maximumFractionDigits:6});
const isRates=r=>r.url().includes('admin-ajax.php')&&(r.request().postData()||'').includes('nalkkul_ecb_reference');
async function ready(root){await root.page().waitForFunction(e=>e.getAttribute('aria-busy')==='false',await root.elementHandle());}
(async()=>{const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const width of[390,1440]){
  const c=await browser.newContext({viewport:{width,height:950},timezoneId:width===390?'UTC':'Asia/Seoul'});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());
  const p=await c.newPage(),errors=[];p.setDefaultTimeout(35000);p.on('pageerror',e=>errors.push(e.message));
  const initial=p.waitForResponse(isRates);const page=await p.goto(base+'/exchange-calculator/',{waitUntil:'domcontentloaded',timeout:45000});const response=await initial,json=await response.json();
  const root=p.locator('.tg-exchange-reference'),form=root.locator('form'),output=root.locator('.ec-output'),status=root.locator('.ec-source'),error=root.locator('.ec-error');await ready(root);
  eq(page.status(),200,'Ordinary page200');ok((page.headers()['cache-control']||'').includes('no-store'),'Only tool HTML nonpersistent cache');eq(await p.locator('h1').count(),1,'Duplicate body H1 removed');eq(await p.locator('h1').innerText(),'환율 계산기','Original title');ok((await p.locator('meta[name=robots]').getAttribute('content')).includes('noindex'),'Original noindex retained');eq(await p.locator('link[rel=canonical]').count(),0,'Installed Yoast noindex canonical behavior');ok((await p.locator('meta[name=description]').getAttribute('content')).includes('실시간 시세나 실제 환전 견적은 제공하지 않습니다'),'Current ordinary metadata');
  for(const s of required)ok((await p.locator('.entry-content').innerText()).includes(s),'Current scope '+s);
  for(const s of['약 900~1,000원','50~90%','출국 전 50~70%','실시간 환율로 외화 변환'])eq((await p.locator('.entry-content').innerText()).includes(s),false,'Old unsupported claim absent');
  eq(response.status(),200,'Actual rateAJAX200');eq(json.success,true,'Actual source/cache success');eq(json.data.base,'EUR','Actual baseEUR');eq(Object.keys(json.data.rates),currencies,'Exactly eight supported currencies');
  const source=json.data;ok((await status.innerText()).includes(source.date),'Actual source reference date');ok((await status.innerText()).includes('KST'),'Receipt timezone explicit');
  eq(await form.locator('[name=from] option').evaluateAll(o=>o.map(x=>x.value)),currencies,'No invented VND/TWD choice');
  eq(await form.locator('[name=to] option').count(),8,'Eight target currencies');ok((await p.locator('script[src*="/mu-plugins/assets/exchange-reference.js"]').getAttribute('src')).match(/ver=\d{9,}/),'Scoped MU asset version without bumping legacy tools');eq(await p.locator('script[src*="/thisgun-tools/assets/exchange-calc.js"]').count(),0,'Legacy fixed-rate script not enqueued');
  let sent=0;p.on('request',r=>{if(isRates({url:()=>r.url(),request:()=>r}))sent++;});
  for(const [from,to,amount]of[['USD','KRW','100'],['JPY','KRW','100'],['KRW','USD','100000'],['USD','USD','100.123456'],['KRW','GBP','0.000001']]){
   await form.locator('[name=from]').selectOption(from);await form.locator('[name=to]').selectOption(to);await form.locator('[name=amount]').fill(amount);await form.locator('[type=submit]').click();
   const converted=from===to?Number(amount):Number(amount)/Number(source.rates[from])*Number(source.rates[to]);
   eq(await output.isVisible(),true,'Valid conversion shown');eq(await output.locator('h3').innerText(),fmt(Number(amount))+' '+from+' → '+fmt(converted)+' '+to,'Actual source cross-rate direction/single-yen/rounding');
   eq(await output.locator('tbody tr').count(),7,'Other seven supported conversions');
   for(const currency of currencies){if(currency===from)continue;eq(await output.locator('tr[data-currency="'+currency+'"] td').last().innerText(),fmt(Number(amount)/Number(source.rates[from])*Number(source.rates[currency]))+' '+currency,'Table matches same snapshot '+currency);}
  }
  eq(sent,0,'Amounts/currency changes never posted to server/provider');
  await form.locator('[name=amount]').fill('200');eq(await output.isVisible(),false,'Editing immediately clears previous result');
  for(const bad of['100garbage','50만원','100달러','1e3','1,00','0','-1','1000000000001','1.1234567']){await form.locator('[name=amount]').fill(bad);await form.locator('[type=submit]').click();eq(await output.isVisible(),false,'Malformed amount not converted');eq(await error.isVisible(),true,'Specific validation error');eq(await form.locator('[name=amount]').evaluate(e=>e===document.activeElement),true,'Input error focused');}
  await form.locator('[name=from]').selectOption('USD');await form.locator('[name=to]').selectOption('KRW');await form.locator('[name=amount]').fill('1,000.50');await form.locator('[type=submit]').focus();await p.keyboard.press('Enter');eq(await output.isVisible(),true,'Keyboard recovers after invalid input');
  await root.locator('.ec-swap').click();eq(await form.locator('[name=from]').inputValue(),'KRW','Swap source');eq(await form.locator('[name=to]').inputValue(),'USD','Swap destination');eq(await form.locator('[name=amount]').inputValue(),'1,000.50','Swap preserves amount explicitly');eq(await output.isVisible(),false,'Swap does not leave previous conversion');
  await root.locator('[data-quick="100"]').click();eq(await output.isVisible(),true,'Quick amount computes current chosen direction');
  await p.evaluate(received=>{window.__ecOriginalNow=Date.now;Date.now=()=>received*1000+3600001;},source.received_at);await form.locator('[type=submit]').click();eq(await output.isVisible(),false,'Open-page one-hour age limit checked at calculation time');eq(await form.locator('[type=submit]').isDisabled(),true,'Expired reference cannot be reused');await p.evaluate(()=>{Date.now=window.__ecOriginalNow;delete window.__ecOriginalNow;});
  for(const test of[
   {body:{success:false,data:{message:'현재 원자료를 확인할 수 없습니다.'}},status:503},
   {raw:'<!doctype html><title>Gateway error</title>',status:502},
   {raw:'invalid JSON'},
   {body:{success:true,data:{...source,received_at:Math.floor(Date.now()/1000)-3601}}},
   {body:{success:true,data:{...source,date:'2099-01-01'}}},
   {body:{success:true,data:{...source,rates:{...source.rates,USD:'0'}}}},
   {body:{success:true,data:{...source,rates:{EUR:'1'}}}}
  ]){
   const handler=r=>r.fulfill({status:test.status||200,contentType:test.raw?'text/html':'application/json',body:test.raw||JSON.stringify(test.body)});await p.route('**/admin-ajax.php',handler);await root.locator('.ec-refresh').click();await ready(root);eq(await form.locator('[type=submit]').isDisabled(),true,'Failed/stale/missing reference disables conversion');eq(await output.isVisible(),false,'Failure never shows earlier/fixed result');eq(await error.isVisible(),true,'Failure is explicit');ok((await status.innerText()).includes('이전 값으로 대신 계산하지 않습니다'),'No hidden old fallback');await p.unroute('**/admin-ajax.php',handler);
  }
  const retry=p.waitForResponse(isRates);await root.locator('.ec-refresh').click();const recovered=await(await retry).json();await ready(root);eq(recovered.success,true,'Real server source/cache restored after local fixtures');eq(recovered.data.received_at,source.received_at,'Normal refresh preserves cached original receipt');eq(await form.locator('[type=submit]').isEnabled(),true,'Can calculate again');
  const nonce=await root.getAttribute('data-nonce');const direct=await c.request.post(base+'/wp-admin/admin-ajax.php',{form:{action:'nalkkul_ecb_reference',nonce:'expired-fixture'}});eq(direct.status(),403,'Actual invalid nonceJSON403');eq((await direct.json()).data.code,'invalid_nonce','No source data for bad nonce');ok((direct.headers()['cache-control']||'').includes('no-store'),'AJAX no-store');
  ok(nonce.length>0,'Nonce remains within own AJAX flow, no external API key');eq(errors,[],'No browser exceptions');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No document horizontal overflow');
  evidence.push({width,http:page.status(),fastcgi:page.headers()['x-fastcgi-cache']||null,edge:page.headers()['cf-cache-status']||null,referenceDate:source.date,receivedAt:source.received_at,sourceState:source.source_state,rates:source.rates});await c.close();
 }
 const c=await browser.newContext({viewport:{width:390,height:950},javaScriptEnabled:false});await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());const p=await c.newPage();eq((await p.goto(base+'/exchange-calculator/',{waitUntil:'domcontentloaded'})).status(),200,'OrdinaryJS-off200');for(const s of required)ok((await p.locator('.entry-content').innerText()).includes(s),'Guidance without JavaScript');ok((await p.locator('noscript').innerText()).includes('JavaScript가 필요합니다'),'Explicit JS requirement');
 const rest=await c.request.get(base+'/wp-json/wp/v2/pages/538');eq(rest.status(),200,'REST200');const data=await rest.json();for(const s of required)ok(data.content.rendered.includes(s),'Current REST body');const map=await c.request.get(base+'/page-sitemap.xml');eq(map.status(),200,'Sitemap200');eq((await map.text()).includes(base+'/exchange-calculator/'),false,'Original noindex remains outside sitemap');
 for(const path of ['/content/pages/538-exchange.php','/scripts/deploy-exchange-538-20261025.php','/tests/exchange-reference.php','/tests/exchange-reference-math.php','/tests/exchange-reference-content.php','/tests/exchange-reference-browser.php','/tests/exchange-reference.js','/wp-content/mu-plugins/includes/exchange-reference-view.php'])eq((await c.request.get(base+path)).status(),404,'Executable/temporary test source not public');
 for(const file of ['nalkkul-before-exchange-538-20261025.sql','exchange-538-before-20261025.xml','tools-plugin-before-exchange-538-20261025.txt','exchange-template-before-538-20261025.txt','exchange-script-before-538-20261025.txt'])eq((await c.request.get(base+'/wp-content/ai-backups/'+file)).status(),403,'Backup403');
 for(const path of ['/sitemap-page/','/개인정보처리방침/'])eq((await c.request.get(base+path)).status(),200,'Related destination200');await c.close();
 console.log(JSON.stringify({checks,evidence,observedKST:new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date()),scope:'Ordinary390/1440/JS-off, same source snapshot/8 currencies/arithmetic/errors/staleness/REST/privacy. Browser-only failure/clock fixtures; no money transfers, ads, real-user study, publisher or AdSense certification.'},null,2));
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(array('node','-',...array_slice($argv,1)),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
