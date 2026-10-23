<?php
/** php tests/home-buying-browser.php [playwright-module-path] — current public acceptance. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);
const url='https://nalkkul.com/'+encodeURIComponent('내집마련-종합-시뮬레이터').toLowerCase()+'/',blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;let checks=0;
function eq(v,e,label){a.deepEqual(v,e,label);checks++;}
(async()=>{const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});
async function context(options,assetFail=false){const c=await browser.newContext(options);await c.route('**/*',r=>blocked.test(r.request().url())||(assetFail&&r.request().url().includes('/assets/home-buying-sim.js'))?r.abort():r.continue());return c;}
try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage(),errors=[],requests=[];let watch=false;
  p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>{if(watch&&!blocked.test(r.url())&&(r.method()==='POST'||/admin-ajax|taxBase=|savingsMonths=|acqRate=/.test(r.url()+(r.postData()||''))))requests.push(r.url().split('?')[0]);});
  const ordinaryUrl=width===390?url:url.replace(/%[0-9a-f]{2}/g,m=>m.toUpperCase());
  const response=await p.goto(ordinaryUrl,{waitUntil:'domcontentloaded',timeout:45000});eq(response.status(),200,'Ordinary public page, lower/uppercase URI');
  const app=p.locator('#nk-home-buying'),form=app.locator('form[data-calculator="purchase"]'),out=app.locator('[data-output="purchase"]'),status=form.locator('[role=status]'),f=k=>form.locator('[data-key="'+k+'"]'),submit=()=>form.locator('[type=submit]').click();
  await form.locator('[type=submit]').waitFor();await p.waitForFunction(()=>!document.querySelector('#nk-home-buying form [type=submit]').disabled);watch=true;
  async function example(){await form.locator('[data-example]').click();await f('confirmed').check();}
  async function edit(k,v){await f(k).fill(v);}
  await example();await submit();eq(await out.isVisible(),true,'Example result');const text=await out.innerText();for(const v of['507,500,000원','7,500,000원','1,347,134원','1,347,183원','184,968,289원','692,468,289원'])eq(text.includes(v),true,'Published amount '+v);
  const detail=out.locator('details');await detail.locator('summary').click();eq(await detail.locator('tbody tr').count(),360,'Actual complete schedule');const row2=await detail.locator('tbody tr').nth(1).locator('td').allTextContents();eq(row2.slice(0,3),['1,347,134원','473,511원','873,623원'],'Exact second row reconciles');
  await edit('cash','-1');eq(await out.isVisible(),false,'Edit clears result');await f('confirmed').check();await submit();eq(await out.isVisible(),false,'Negative rejected');eq(await f('cash').inputValue(),'-1','Invalid unchanged');eq(await f('cash').evaluate(el=>el===document.activeElement),true,'Focused money error');
  await example();await edit('cash','');await f('confirmed').check();await submit();eq(await out.isVisible(),false,'Blank not0');
  await example();await edit('loan','500000001');await f('confirmed').check();await submit();eq(await out.isVisible(),false,'Above price loan refused');
  await example();await edit('cash','600000000');await edit('loan','0');await f('confirmed').check();await submit();eq((await out.innerText()).includes('92,500,000원'),true,'Surplus not clamped');eq((await out.innerText()).includes('대출 없음'),true,'Zero loan');eq(await f('rate').isDisabled(),true,'Inactive rate unused');
  await example();await edit('price','1000000');await edit('loan','1000000');await edit('cash','0');await f('confirmed').check();await submit();eq((await out.innerText()).includes('4,490원'),true,'Small loan nonzero won');
  await example();await f('method').selectOption('bullet');await f('confirmed').check();await submit();eq((await out.innerText()).includes('300,875,000원'),true,'Bullet final principal');
  await example();await f('method').selectOption('equal_principal');await f('confirmed').check();await submit();eq((await out.innerText()).includes('1,708,333원'),true,'Equal principal first');
  await example();await f('taxMode').selectOption('rates');for(const[k,v]of Object.entries({taxBase:'660000000',acqRate:'1.4',eduRate:'0.14',farmRate:'0.2'}))await edit(k,v);await f('confirmed').check();await submit();eq((await out.innerText()).includes('9,240,000원'),true,'Explicit rate scenario');eq((await out.innerText()).includes('1,320,000원'),true,'Separate rural rate base');
  await example();await f('property').selectOption('officetel');await f('brokerMode').selectOption('seoul-house');await f('brokerConfirmed').check();await f('confirmed').check();await submit();eq(await out.isVisible(),false,'Property-table mismatch');
  await f('brokerMode').selectOption('office-qualified');await f('brokerConfirmed').check();await f('confirmed').check();await submit();eq((await out.innerText()).includes('2,500,000원'),true,'Office qualified changes ceiling');
  eq(await f('broker').isDisabled(),true,'Unused negotiated amount disabled');await edit('vat','123');eq(await out.isVisible(),false,'Relevant extra cost clears result');
  await form.locator('[type=reset]').click();eq(await f('price').inputValue(),'','Reset');eq(await f('taxBase').inputValue(),'','Hidden amount reset');
  const outer=app.locator('details').filter({has:p.locator('form[data-calculator="score"]')});await outer.locator(':scope > summary').click();
  const sf=app.locator('form[data-calculator="score"]'),so=app.locator('[data-output="score"]'),s=k=>sf.locator('[data-key="'+k+'"]');
  await sf.locator('[data-example]').click();await s('scopeConfirmed').check();await sf.locator('[type=submit]').click();eq((await so.innerText()).includes('84 / 84점'),true,'Correct maximum');
  await s('homeless').selectOption('unknown');eq(await so.isVisible(),false,'Score edit clears');await s('scopeConfirmed').check();await sf.locator('[type=submit]').click();eq(await so.isVisible(),false,'Incomplete score refused');
  await s('homeless').selectOption('1');await s('dependents').selectOption('0');await s('savingsMonths').fill('12');await s('spouseMode').selectOption('add');await s('spouseMonths').fill('24');await s('scopeConfirmed').check();await sf.locator('[type=submit]').click();eq((await so.innerText()).includes('15 / 84점'),true,'Spouse conditional3 addition');
  await s('scopeConfirmed').uncheck();eq(await so.isVisible(),false,'Acknowledgement withdrawal clears');
  eq(await f('price').evaluate(el=>el.labels.length),1,'Associated label');await s('scopeConfirmed').focus();await p.keyboard.press('Space');eq(await s('scopeConfirmed').isChecked(),true,'Native keyboard checkbox');
  eq(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'No page overflow');eq(errors,[],'No page errors');eq(requests,[],'No observed calculator input POST/API transmission');await c.close();
 }
 for(const mode of['no-js','asset-failure']){const c=await context({viewport:{width:390,height:900},javaScriptEnabled:mode!=='no-js'},mode==='asset-failure'),p=await c.newPage();await p.goto(url+'?hbs_guard='+mode,{waitUntil:'domcontentloaded',timeout:45000});const app=p.locator('#nk-home-buying');eq(await app.locator('form[data-calculator="purchase"] [type=submit]').isDisabled(),true,mode+' disabled calculate');eq(await app.locator('form[data-calculator="purchase"] [data-example]').isDisabled(),true,mode+' disabled example');eq(await app.locator('input[name],select[name]').count(),0,mode+' no input transmission fallback');if(mode==='no-js')eq(await app.locator('noscript').isVisible(),true,'Visible noscript guidance');await c.close();}
 console.log(JSON.stringify({checks,viewports:[390,1440],guards:['no-js','asset-failure'],scope:'Real public synthetic inputs; no ad interaction, not real-user research'}));
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
