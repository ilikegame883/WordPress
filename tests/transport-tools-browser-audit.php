<?php
/** Parking772 before-change defects; other URLs are access-only controls. Retire after772 correction. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);
const observations=[],controls=[],responses=[];
function eq(v,e,label,control=false){a.deepEqual(v,e,label);(control?controls:observations).push({label,observed:v});}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});
try{
 for(const width of[390,1440]){
  const c=await browser.newContext({viewport:{width,height:980}});
  // Do not execute public upstream API searches or count this as an outage check.
  await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  const p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));let dialogs=0;
  p.on('dialog',async d=>{dialogs++;await d.dismiss();});
  for(const path of['gas-price','ev-charger','parking']){
   const r=await p.goto('https://nalkkul.com/'+path+'/',{waitUntil:'domcontentloaded',timeout:45000});
   eq(r.status(),200,path+' ordinary public GET at'+width,true);
   eq((await p.locator('meta[name=robots]').getAttribute('content')).includes('noindex'),true,path+' remains public/noindex',true);
   responses.push({width,path,status:r.status(),cache:r.headers()['x-fastcgi-cache']||r.headers()['x-cache']||'not-shown'});
  }
  await p.locator('#tg-pk-calc-btn').waitFor();
  const field=k=>p.locator('#tg-pk-calc-'+k),out=p.locator('#tg-pk-calc-result'),calc=()=>p.locator('#tg-pk-calc-btn').click();
  await calc();eq((await out.innerText()).includes('2,000원'),true,'Default literal fee arithmetic control at'+width,true);
  await field('dur').fill('31');await calc();eq((await out.innerText()).includes('1,500원'),true,'One excess minute rounds up one interval at'+width,true);
  const old=await out.innerText();await field('bf').fill('9999');eq(await out.innerText(),old,'Editing a relevant fee leaves old result visible at'+width);
  await field('dur').fill('0');const before=dialogs;await calc();eq([dialogs>before,await out.innerText()],[true,old],'Invalid duration alerts but retains old result at'+width);
  await field('bf').fill('-1000');await field('dur').fill('30');await calc();eq((await out.innerText()).includes('-1,000원'),true,'Negative fee rendered as calculated charge at'+width);
  await field('bf').fill('1000.9');await calc();eq((await out.innerText()).includes('1,000원'),true,'Decimal fee silently truncated at'+width);
  await field('bf').fill('1000');await field('bt').fill('');await field('dur').fill('60');await calc();eq((await out.innerText()).includes('2,000원'),true,'Unknown blank base minutes silently become30 at'+width);
  await field('bt').fill('30');await field('at').fill('-15');await calc();eq((await out.innerText()).includes('1,000원'),true,'Negative extra interval suppresses additional fee at'+width);
  eq(await field('bf').evaluate(el=>el.labels.length),0,'Visible fee label not associated with input at'+width);
  eq(errors,[],'No JavaScript page errors on observed route sequence at'+width,true);
  await c.close();
 }
 const c=await browser.newContext({javaScriptEnabled:false,viewport:{width:390,height:980}}),p=await c.newPage();
 await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());
 await p.goto('https://nalkkul.com/parking/',{waitUntil:'domcontentloaded',timeout:45000});
 eq(await p.locator('#tg-pk-calc-btn').isEnabled(),true,'JS-disabled calculator still presents enabled action');
 eq(await p.locator('.tg-pk noscript').count(),0,'No local JS-disabled instruction');await c.close();
 console.log(JSON.stringify({mode:'Before-change public diagnostic, NOT corrected-tool acceptance or real-user research',observations:observations.length,referenceControls:controls.length,details:observations,controls,responses,viewports:[390,1440],upstreamSearchesExecuted:0,adsInteracted:false},null,2));
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($process))exit(1);
fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($process));
