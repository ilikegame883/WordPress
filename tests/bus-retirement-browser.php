<?php
/** php tests/bus-retirement-browser.php <playwright-path>; own-site ordinary markup, no live bus API or ad interaction. */
if ( PHP_SAPI !== 'cli' ) { http_response_code(404);exit; }
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
function eq(v,e,m){assert.deepEqual(v,e,m);checks++;}function ok(v,m){assert.ok(v,m);checks++;}
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){
  const c=await b.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js});let busRequests=0;
  await c.route('**/*',r=>{const req=r.request(),body=req.postData()||'';if(req.url().includes('admin-ajax.php')&&/nalkkul_bus_/.test(body)){busRequests++;return r.abort();}return /googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/.test(req.url())?r.abort():r.continue();});
  for(const path of['/','/sitemap-page/','/bus-arrival/']){
   const p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});
   eq(r.status(),path==='/bus-arrival/'?404:200,'Ordinary status '+path);eq(await p.locator('a[href*="/bus-arrival/"]').count(),0,'No old menu/recommendation');eq(await p.locator('#tg-bus-city,#tg-bus-stop-name,#tg-bus-search').count(),0,'No retired search/automatic-refresh form');if(path!=='/bus-arrival/'){eq(await p.locator('h1').count(),1,'Normal published page has one H1');}eq(errors,[],'No browser exceptions');
   evidence.push({...cfg,path,status:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null});await p.close();
  }
  eq(busRequests,0,'No old bus fetch from rendered current navigation/pages');await c.close();
 }
 console.log(JSON.stringify({checks,evidence,scope:'Ordinary home/hub/retired404390/1440/JS-off. No ad clicks or provider traffic; not account/usefulness/AdSense certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(array('node','-',...array_slice($argv,1)),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
