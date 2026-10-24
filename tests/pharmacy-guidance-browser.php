<?php
/** php tests/pharmacy-guidance-browser.php <playwright-module-path>. Public checks, no calls/bookings/ad clicks. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const assert = require('node:assert/strict');
const {chromium} = require(process.argv[2]);
let checks = 0;
const evidence = [];
function ok(v, m) { assert.ok(v, m); checks++; }
function eq(v, expected, m) { assert.deepEqual(v, expected, m); checks++; }
const base = 'https://nalkkul.com';
const description = '서울·부산·경기 10개 도시의 약국 주소와 연락처 후보를 조회합니다. 코드별 첫 20건 기준이며 거리순·현재 영업·약 재고는 확인하지 않습니다.';
const required = [
 '현재 영업 여부·의약품 재고·현재 위치 기준 거리순 검색은 제공하지 않습니다',
 '지역 전체 약국 수가 아닙니다',
 '다음 페이지 조회와 거리순 정렬은 지원하지 않습니다',
 '실제 방문 후기가 아닌 검색 절차',
 '동 이름을 약국명 칸에 넣어 주소 검색으로 사용하지 마세요',
 '현재 카드에는 원자료 수정 시각·서버 수신 시각이 표시되지 않으므로',
 '영업시간 필드가 없으면 카드에 시간 항목이 나오지 않습니다',
 '진료과목 검색이나 현재 진료 여부 확인은 지원하지 않습니다'
];
const removed = ['주변 행정동 이름을 바꿔', '진료과목과 지역 기준', '운영 가능성이 있는 약국', '아이 감기약', '미세먼지 나쁨인 날 약국'];
const blocked = /googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
async function settled(p) { await p.waitForFunction(() => !document.querySelector('#tg-ph-search').disabled); }
async function realQuery(p, district, name='') {
 await p.selectOption('#tg-ph-district', district);
 await p.fill('#tg-ph-name', name);
 const wait = p.waitForResponse(r => r.url().includes('admin-ajax.php') && r.request().method() === 'POST');
 await p.click('#tg-ph-search');
 const response = await wait;
 eq(response.status(), 200, 'Actual AJAX HTTP200');
 const json = await response.json();
 eq(json.success, true, 'Actual supported query succeeds');
 ok(Array.isArray(json.data.items) && json.data.items.length > 0 && json.data.items.length <= 20, 'Returned first-page candidates, not regional total');
 await settled(p);
 eq(await p.locator('.tg-ph-card').count(), json.data.items.length, 'Actual cards equal returned count');
 for (const item of json.data.items) {
  ok(item.address.includes(district), 'Returned address matches selected district');
  if (name) ok(item.name.toLocaleLowerCase().includes(name.toLocaleLowerCase()), 'Actual provider/name recheck matches name');
 }
 eq((await p.locator('.tg-ph-count').innerText()).replace(/\s/g, ''), '검색결과'+json.data.items.length+'건', 'Unchanged UI count explained by nearby coverage note');
 return json.data.items;
}
(async () => {
 const browser = await chromium.launch({channel:'chrome', args:['--no-sandbox']});
 try {
  for (const width of [390,1440]) {
   const context = await browser.newContext({viewport:{width,height:900}});
   await context.route('**/*', r => blocked.test(r.request().url()) ? r.abort() : r.continue());
   const p = await context.newPage(), errors = [];
   p.setDefaultTimeout(40000);
   p.on('pageerror', e => errors.push(e.message));
   const response = await p.goto(base+'/pharmacy/', {waitUntil:'domcontentloaded'});
   eq(response.status(),200,'Ordinary page200');
   eq(await p.locator('h1').count(),1,'Original singleH1');
   eq(await p.locator('h1').innerText(),'약국 찾기','Original title');
   eq(await p.locator('meta[name="description"]').getAttribute('content'),description,'Ordinary current description');
   eq(await p.locator('link[rel="canonical"]').getAttribute('href'),base+'/pharmacy/','Self canonical');
   ok(!(await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Indexing permission retained');
   const text = await p.locator('.entry-content').innerText();
   for (const s of required) ok(text.includes(s),'Corrected scope: '+s);
   for (const s of removed) eq(text.includes(s),false,'Unsupported claim absent: '+s);
   ok(await p.locator('#pharmacy-coverage').evaluate(e => !!(e.compareDocumentPosition(document.querySelector('.tg-ph')) & Node.DOCUMENT_POSITION_FOLLOWING)), 'Partial scope directly precedes tool');
   eq(await p.locator('#tg-ph-city option').count(),4,'Only three supported provinces plus placeholder');
   for (const [city,count] of [['서울특별시',25],['부산광역시',16],['경기도',10]]) {
    await p.selectOption('#tg-ph-city',city);
    eq(await p.locator('#tg-ph-district option').count(),count+1,'Actual supported district options');
   }
   let requests=0;
   p.on('request',r => {if(r.url().includes('admin-ajax.php')) requests++;});
   await p.selectOption('#tg-ph-city','');
   let dialogs=0;
   const dismiss=async d => {dialogs++;await d.dismiss();};
   p.on('dialog',dismiss);
   await p.click('#tg-ph-search');
   eq(dialogs,1,'Missing city stops query');
   await p.selectOption('#tg-ph-city','서울특별시');
   await p.click('#tg-ph-search');
   eq(dialogs,2,'Missing district stops query');
   eq(requests,0,'No upstream for missing required selections');
   p.off('dialog',dismiss);
   const city=width===390?'서울특별시':'부산광역시', district=width===390?'강북구':'강서구';
   await p.selectOption('#tg-ph-city',city);
   const items = await realQuery(p,district);
   const hours = items.filter(item => item.hours).length;
   eq(await p.locator('.tg-ph-hours').count(),hours,'Missing hours not invented');
   const selectedName = items[0].name;
   ok(selectedName.length>0,'Observed real name available for name search');
   await realQuery(p,district,selectedName);
   evidence.push({width,city,district,firstPageCount:items.length,hoursRows:hours,nameSearch:'Observed name queried successfully; no phone/booking action',status:response.status(),fastcgi:response.headers()['x-fastcgi-cache']||null,edge:response.headers()['cf-cache-status']||null});
   // All following responses exist in this browser only; no provider, cache or DB fixture writes.
   for (const test of [
    {label:'normal empty',payload:{success:true,data:{items:[],message:'검색 결과가 없습니다.'}},expected:'검색 결과가 없습니다.',error:false},
    {label:'API failure',payload:{success:false,data:{message:'공공데이터 제공기관에 연결할 수 없습니다. 잠시 후 다시 시도해주세요.'}},expected:'공공데이터 제공기관에 연결할 수 없습니다.',error:true},
    {label:'malformed JSON',raw:'not json',expected:'네트워크 오류가 발생했습니다.',error:true},
    {label:'HTTP502 malformed response',status:502,raw:'upstream unavailable',expected:'네트워크 오류가 발생했습니다.',error:true}
   ]) {
    const handler=r=>r.fulfill({status:test.status||200,contentType:'application/json',body:test.raw||JSON.stringify(test.payload)});
    await p.route('**/admin-ajax.php',handler);
    await p.click('#tg-ph-search');
    await settled(p);
    ok((await p.locator('#tg-ph-results').innerText()).includes(test.expected),'Explicit '+test.label);
    eq(await p.locator('.tg-ph-card').count(),0,'No previous/fake card after '+test.label);
    eq(await p.locator('#tg-ph-results .error').count(),test.error?1:0,'Empty versus error distinct');
    eq(await p.locator('#tg-ph-loading').isVisible(),false,'Loading reset');
    await p.unroute('**/admin-ajax.php',handler);
   }
   await p.selectOption('#tg-ph-city',city);
   await p.selectOption('#tg-ph-district',district);
   await p.fill('#tg-ph-name','');
   await p.locator('#tg-ph-search').focus();
   const retry=p.waitForResponse(r=>r.url().includes('admin-ajax.php')&&r.request().method()==='POST');
   await p.keyboard.press('Enter');
   const recovered=await(await retry).json();
   eq(recovered.success,true,'Keyboard query recovers after error');
   await settled(p);
   eq(await p.locator('.tg-ph-card').count(),items.length,'Real cached candidates restored, no fixture persisted');
   eq(errors,[],'No JavaScript exceptions');
   ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No whole-page horizontal overflow');
   await context.close();
  }
  const context = await browser.newContext({viewport:{width:390,height:900},javaScriptEnabled:false});
  const p=await context.newPage();
  await context.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());
  eq((await p.goto(base+'/pharmacy/',{waitUntil:'domcontentloaded'})).status(),200,'OrdinaryJS-off200');
  for (const s of required) ok((await p.locator('.entry-content').innerText()).includes(s),'Guidance accessible without JavaScript');
  eq(await p.locator('a[href="https://www.e-gen.or.kr/egen/holiday_medical.do"]').count(),1,'Official alternate directory present withoutJavaScript');
  const api=await context.request.get(base+'/wp-json/wp/v2/pages/660');
  eq(api.status(),200,'Public REST200');
  const data=await api.json();for(const s of required)ok(data.content.rendered.includes(s),'Current REST text');
  const map=await context.request.get(base+'/page-sitemap.xml');eq(map.status(),200,'Ordinary sitemap200');ok((await map.text()).includes(base+'/pharmacy/'),'Same URL in sitemap');
  for(const path of ['/hospital/','/weekend-holiday-hospital-pharmacy-guide/','/sitemap-page/'])eq((await context.request.get(base+path)).status(),200,'Related destination200 '+path);
  for(const path of ['/content/pages/660-pharmacy.php','/scripts/deploy-pharmacy-660-20261025.php','/tests/pharmacy-guidance-content.php','/tests/pharmacy-guidance-browser.php'])eq((await context.request.get(base+path)).status(),404,'CLI/source notpublic');
  for(const file of ['nalkkul-before-pharmacy-660-20261025.sql','pharmacy-660-before-20261025.xml'])eq((await context.request.get(base+'/wp-content/ai-backups/'+file)).status(),403,'Privatebackup403');
  await context.close();
  console.log(JSON.stringify({checks,observedKST:new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date()),evidence,scope:'Two actual supported regions, name search, local empty/error fixtures, ordinary390/1440/JS-off/REST/XML/privacy. No telephone, ad interaction, medical certification, human user study or AdSense decision.'},null,2));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
