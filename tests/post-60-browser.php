<?php
/** Actual ordinary article/REST checks; no provider query, ad interaction or Google submission. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{spawnSync}=require('node:child_process'),{chromium}=require(process.argv[2]);
let checks=0;const evidence=[];
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}function ok(v,m){a.ok(v,m);checks++;}
const path='/api%eb%9e%80-%eb%b9%84%ea%b0%9c%eb%b0%9c%ec%9e%90%eb%a5%bc-%ec%9c%84%ed%95%9c-%ec%89%ac%ec%9a%b4-%ec%84%a4%eb%aa%85/';
const title='API란? 날꿀닷컴 도구로 이해하는 공공데이터 요청과 응답';
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){
  const c=await b.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js}),p=await c.newPage(),errors=[];
  p.on('pageerror',e=>errors.push(e.message));await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Ordinary article200');eq(await p.locator('h1').count(),1,'One article heading');eq(await p.locator('h1').innerText(),title,'Corrected title actually deployed');
  ok((await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Search exclusion retained');eq(await p.locator('link[rel="canonical"]').count(),0,'Installed Yoast noindex canonical suppression unchanged');ok((await p.locator('meta[name="description"]').getAttribute('content')).includes('부분 조회, 캐시와 이용조건'),'Corrected description');
  const article=p.locator('.entry-content'),text=await article.innerText();eq(await article.locator('#nalkkul-api-terms tbody tr').count(),5,'Request/response terms visible');eq(await article.locator('#nalkkul-api-result-checks tbody tr').count(),4,'Distinct result states visible');
  for(const term of['2026년 10월 24일 정정','건강보험심사평가원','REST는 JSON의 다른 이름이 아닙니다','측정값을 조회하거나 공공데이터 API 키를 시험하는 명령이 아닙니다','모든 약국을 빠짐없이 받은 것은 아닙니다','개별 계정의 승인 범위를 확인한 결과가 아닙니다'])ok(text.includes(term),'Reviewed distinction visible: '+term);
  for(const old of['80% 이상','보건복지부 의료기관 API','getUltraSrtNcst','보통 1만~10만','6개월에 한 번 재발급','/stock-analysis/'])eq(text.includes(old),false,'Obsolete unsupported claim/referral absent');
  eq(await article.locator('pre code').count(),2,'Runnable public request and observed JSON');eq(await article.locator('a[href^="https://www.data.go.kr/"]').count(),3,'Three relevant official provider/policy sources');eq(await article.locator('form').count(),0,'No account-action form');eq(errors,[],'No browser exceptions');
  evidence.push({...cfg,status:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null});await c.close();
 }
 // Do not let a URL library normalize percent-case and hide a separate FastCGI cache key.
 for(const literal of[path,path.replace(/%[a-f0-9]{2}/g,m=>m.toUpperCase())]){
  const r=spawnSync('curl',['--silent','--show-error','--max-time','30','--dump-header','-','https://nalkkul.com'+literal],{encoding:'utf8',maxBuffer:3e6});eq(r.status,0,'Literal curl succeeded');ok(/^HTTP\/\S+ 200/m.test(r.stdout),'Ordinary literal response200');ok(r.stdout.includes('nalkkul-api-result-checks')&&r.stdout.includes(title),'Current literal URI content');eq(r.stdout.includes('80% 이상'),false,'No old cached ratio');
 }
 const c=await b.newContext();
 const rest=await c.request.get('https://nalkkul.com/wp-json/wp/v2/posts/60');eq(rest.status(),200,'Public noindex article REST remains accessible');const data=await rest.json();eq(data.title.rendered,title,'REST title corrected');ok(data.content.rendered.includes('nalkkul-api-result-checks'),'REST body corrected');
 const demo=await c.request.get('https://nalkkul.com/wp-json/wp/v2/pages/654?_fields=id,link,title');eq(demo.status(),200,'Article example actually succeeds');eq(await demo.json(),{id:654,link:'https://nalkkul.com/air-quality/',title:{rendered:'전국 미세먼지 측정소 비교'}},'Observed page metadata matches example; no measurement query');
 const map=await c.request.get('https://nalkkul.com/post-sitemap.xml');eq(map.status(),200,'Post sitemap accessible');eq((await map.text()).includes('api%eb%9e%80'),false,'Noindex guide not promoted to sitemap');
 for(const path of['/content/posts/060-api-guide.php','/scripts/deploy-post-60-20261024.php','/tests/post-60-content.php','/tests/post-60-browser.php'])eq((await c.request.get('https://nalkkul.com'+path)).status(),404,'CLI artifact not a public page');
 for(const name of['nalkkul-before-post-60-20261024.sql','post-60-before-20261024.xml'])eq((await c.request.get('https://nalkkul.com/wp-content/ai-backups/'+name)).status(),403,'Private original blocked');
 await c.close();console.log(JSON.stringify({checks,evidence,scope:'Ordinary390/1440/JS-off, two literal percent-case URI variants, public metadata REST, sitemap and artifact privacy. Ads/analytics/AJAX blocked; no upstream measurement request or account submission. Not human publisher review/AdSense certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
