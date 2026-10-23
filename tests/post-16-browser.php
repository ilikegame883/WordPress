<?php
/** Ordinary public article checks; no Google submission or ad interaction. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}function ok(v,m){a.ok(v,m);checks++;}
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){const c=await b.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js}),p=await c.newPage();const errors=[];p.on('pageerror',e=>errors.push(e.message));await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  const r=await p.goto('https://nalkkul.com/google-search-console-setup/',{waitUntil:'domcontentloaded',timeout:45000});eq(r.status(),200,'Ordinary article200');eq(await p.locator('h1').count(),1,'Single article heading');eq(await p.locator('h1').innerText(),'Google Search Console 등록 및 사이트맵 제출 방법','Original title retained');
  // Installed Yoast Canonical_Presenter::get deliberately returns empty on noindex.
  // Preserve that existing policy; do not force indexing/canonical output to satisfy a test.
  eq(await p.locator('link[rel="canonical"]').count(),0,'Yoast omits canonical on this deliberately noindexed guide');ok((await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Existing search exclusion retained');ok((await p.locator('meta[name="description"]').getAttribute('content')).includes('색인 요청은 등록·AdSense 승인을 보장하지 않습니다'),'Corrected description served');
  const article=p.locator('.entry-content'),text=await article.innerText();eq(await article.locator('#nalkkul-gsc-property-types tbody tr').count(),2,'Property distinctions visible');eq(await article.locator('#nalkkul-gsc-inspection-fields tbody tr').count(),5,'Inspection distinctions visible');
  for(const term of['2026년 10월 24일','DNS 확인이 필요합니다','2026-10-23 24:00','같은 URL을 반복 제출해도 더 빨리 크롤링되지는 않습니다','현재 계정의 심사·색인 상태를 대신 보여주는 보고서는 아닙니다'])ok(text.includes(term),'Current factual caveat '+term);
  for(const old of['반드시 등록해야 하는 서비스','빠르게 구글에 등록할 수 있습니다','구글 봇이 사이트의 모든 글을 크롤링하기 시작','새 글을 발행할 때마다 URL 검사에서 인덱싱을 요청하면'])eq(text.includes(old),false,'Old unsupported claim absent');
  eq(await article.locator('a[href="https://nalkkul.com/sitemap_index.xml"]').count(),1,'Direct sitemap target');eq(await article.locator('a[href="https://nalkkul.com/sitemap.xml"]').count(),0,'No redirected submission link');eq(await article.locator('form').count(),0,'No account-action form');eq(errors,[],'No page JavaScript exceptions');
  evidence.push({...cfg,status:r.status(),cache:r.headers()['x-fastcgi-cache']||r.headers()['cf-cache-status']||null});await c.close();
 }
 const c=await b.newContext(),p=await c.newPage();await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());eq((await p.goto('https://nalkkul.com/?p=16',{waitUntil:'domcontentloaded'})).status(),200,'Original ID entry works');eq(new URL(p.url()).pathname,'/google-search-console-setup/','ID entry resolves to unchanged permalink');
 const rest=await c.request.get('https://nalkkul.com/wp-json/wp/v2/posts/16');eq(rest.status(),200,'Noindex article remains intentionally public');ok((await rest.json()).content.rendered.includes('nalkkul-gsc-inspection-fields'),'REST serves corrected content');const map=await c.request.get('https://nalkkul.com/post-sitemap.xml');eq(map.status(),200,'Post sitemap accessible');eq((await map.text()).includes('/google-search-console-setup/'),false,'Noindex article not newly added to sitemap');
 for(const path of['/sitemap-page/','/about/'])eq((await c.request.get('https://nalkkul.com'+path)).status(),200,'Existing internal destination retained');await c.close();
 console.log(JSON.stringify({checks,evidence,scope:'Actual ordinary390/1440/JS-off/ID/REST/sitemap checks; ads blocked. No Google account action, external policy-link click, forced provider query or approval certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
