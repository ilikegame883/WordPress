<?php
/** php tests/utility-generation-pages.php <playwright>; ordinary page/policy/JS-off deployment checks. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
const eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;},ok=(v,m)=>{assert.ok(v,m);checks++;};
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
const privacy='/'+encodeURIComponent('개인정보처리방침')+'/';
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 const c=await b.newContext({viewport:{width:390,height:950},javaScriptEnabled:false});let provider=0;await c.route('**/*',r=>{if(new URL(r.request().url()).hostname==='api.qrserver.com'){provider++;return r.abort();}return blocked.test(r.request().url())?r.abort():r.continue();});const p=await c.newPage();
 for(const t of[{id:410,path:'/qr-generator/',phrases:['입력 내용 전체가 외부 이미지 제공자','외부 전송하여 QR 생성','이전 버전의 탭 기록','입력을 고치면 이전 이미지']},{id:411,path:'/password-generator/',phrases:['해킹 방지나 특정 해독 시간을 보장하지 않습니다','안전한 난수 기능이 없거나 실패하면','종류마다 최소 하나','crypto.getRandomValues']},{id:297,path:privacy,phrases:['QR 이미지 생성','api.qrserver.com','QR 이전 탭 기록','2026년 10월 25일']},{id:297,path:privacy.toLowerCase(),phrases:['QR 이미지 생성','api.qrserver.com','QR 이전 탭 기록','2026년 10월 25일']}]){
  const r=await p.goto('https://nalkkul.com'+t.path,{waitUntil:'domcontentloaded'});eq(r.status(),200,'Ordinary HTML200 '+t.id);const body=await p.locator('.entry-content').innerText();for(const phrase of t.phrases)ok(body.includes(phrase),'Current actual body '+t.id+' '+phrase);
  eq(await p.locator('h1').count(),1,'One H1 '+t.id);if(t.id!==297){ok((await p.locator('meta[name=robots]').getAttribute('content')).includes('noindex'),'Noindex retained '+t.id);eq(await p.locator('noscript').count()>0,true,'JS-off guidance '+t.id);}
  eq(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'JS-off no overflow '+t.id);evidence.push({id:t.id,path:t.path,http:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,cloudflare:r.headers()['cf-cache-status']||null});
 }
 eq(provider,0,'No QR provider request with JavaScript off');
 for(const path of['/sitemap-page/','/contact/','/qr-generator/','/password-generator/']){const r=await c.request.get('https://nalkkul.com'+path,{maxRedirects:0});eq(r.status(),200,'Actual internal destination '+path);}
 for(const id of[410,411,297]){const r=await c.request.get('https://nalkkul.com/wp-json/wp/v2/pages/'+id);eq(r.status(),200,'REST current page '+id);const data=await r.json();ok(data.content.rendered.includes(id===297?'QR 이미지 생성':id===410?'외부 전송하여 QR 생성':'해킹 방지나 특정 해독 시간'),'Current REST content '+id);}
 for(const name of['nalkkul-before-qr-password-20261025.sql','qr-password-before-20261025.xml','qr-input-before-20261025.txt','password-input-before-20261025.txt']){const r=await c.request.get('https://nalkkul.com/wp-content/ai-backups/'+name,{maxRedirects:0});eq(r.status(),403,'Private backup403');}
 for(const path of['tests/utility-generation-browser.php','tests/utility-generation-content.php','tests/utility-generation-pages.php','scripts/deploy-qr-password-20261025.php']){const r=await c.request.get('https://nalkkul.com/'+path,{maxRedirects:0});eq(r.status(),404,'CLI-only script404');}
 await c.close();console.log(JSON.stringify({checks,evidence,observedKST:new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date()),scope:'Ordinary public/REST/JS-off/policy variants and scoped private backup checks only. No cache-busting, account access, ad interaction or real records; not privacy-law/publisher/AdSense certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(array('node','-',...array_slice($argv,1)),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
