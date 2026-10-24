<?php
/** Ordinary public medical-review cleanup checks, with ads/analytics/AJAX blocked. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';const a=require('node:assert/strict'),{spawnSync}=require('node:child_process'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}function ok(v,m){a.ok(v,m);checks++;}
const path='/'+encodeURIComponent('노비프록스-지루성피부염-비듬치료제후기').replace(/%[a-f0-9]{2}/gi,m=>m.toLowerCase())+'/';
const title='노비프록스 (지루성피부염, 비듬치료제)후기';
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){const c=await b.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js}),p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  const r=await p.goto('https://nalkkul.com'+path,{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Ordinary article200');eq(await p.locator('h1').count(),1,'One article heading');eq(await p.locator('h1').innerText(),title,'Original title retained');ok((await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Search exclusion retained');eq(await p.locator('link[rel="canonical"]').count(),0,'Yoast noindex suppression unchanged');ok((await p.locator('meta[name="description"]').getAttribute('content')).includes('AI 상담의 진단·병용·용법 권고를 제외'),'New non-recommendation description');
  const article=p.locator('.entry-content'),text=await article.innerText();eq(await article.locator('#nalkkul-review-1075-correction').count(),1,'One dated correction');ok(await article.locator('#nalkkul-review-1075-correction').evaluate(e=>!e.previousElementSibling),'Correction precedes original photos and account');eq(await article.locator('img.wp-image-1077,img.wp-image-1076').count(),2,'Both original photos retained');
  for(const term of['노원 보룡약국에서 노비프록스를 7천원 주고 샀는데','여전히 간지럽다','바르는약은 두피앤과 데옥신을 처방 받았다','제미나이에게 물어보았는데','현재 가격이나 다른 약국의 판매가를 나타내지 않습니다','새 진단이나 개인별 사용 횟수·치료 기간을 제시하지 않습니다'])ok(text.includes(term),'Original experience or new explicit scope visible');
  for(const old of['아래는 제미나이에게 물어본 답변내용이다','만성 민감성 상태','맞춤 처방','하루 1~2회','오늘 당장 약국에','강력히 추천','안전하게 검증된','두피에 써도 괜찮은 성분인지 제가 봐'])eq(text.includes(old),false,'Raw AI medical recommendation absent');
  eq(await article.locator('a[href="https://www.taiguk.co.kr/product/view.jsp?pid=AHG72261"]').count(),1,'Manufacturer source link');eq(await article.locator('a[href="https://nedrug.mfds.go.kr/"]').count(),1,'Official product search link');eq(errors,[],'No browser exceptions');evidence.push({...cfg,status:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null});await c.close();
 }
 for(const literal of[path,path.replace(/%[a-f0-9]{2}/g,m=>m.toUpperCase())]){const r=spawnSync('curl',['--silent','--show-error','--max-time','30','--dump-header','-','https://nalkkul.com'+literal],{encoding:'utf8',maxBuffer:3e6});eq(r.status,0,'Literal curl succeeds');ok(/^HTTP\/\S+ 200/m.test(r.stdout),'Literal ordinary200');ok(r.stdout.includes('nalkkul-review-1075-correction'),'Current correction in literal URI cache');eq(r.stdout.includes('맞춤 처방'),false,'Old AI text not cached');}
 const c=await b.newContext(),rest=await c.request.get('https://nalkkul.com/wp-json/wp/v2/posts/1075');eq(rest.status(),200,'Public noindex article REST accessible');const data=await rest.json();eq(data.title.rendered,title,'Original REST title');ok(data.content.rendered.includes('nalkkul-review-1075-correction'),'REST corrected');eq(data.content.rendered.includes('맞춤 처방'),false,'No stale AI advice in REST');
 const map=await c.request.get('https://nalkkul.com/post-sitemap.xml');eq(map.status(),200,'Post sitemap accessible');eq(decodeURIComponent(await map.text()).includes('노비프록스'),false,'Noindex article not promoted to sitemap');
 for(const path of['/content/posts/1075-review-correction.php','/scripts/deploy-post-1075-20261024.php','/tests/post-1075-content.php','/tests/post-1075-browser.php'])eq((await c.request.get('https://nalkkul.com'+path)).status(),404,'CLI artifact inaccessible');for(const name of['nalkkul-before-post-1075-20261024.sql','post-1075-before-20261024.xml'])eq((await c.request.get('https://nalkkul.com/wp-content/ai-backups/'+name)).status(),403,'Private original blocked');await c.close();
 console.log(JSON.stringify({checks,evidence,scope:'Ordinary390/1440/JS-off, literal percent-case variants, public REST/sitemap/privacy. Ads/analytics/AJAX blocked, no medical product lookup or Google submission. Not diagnosis, clinical efficacy or owner-experience verification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
