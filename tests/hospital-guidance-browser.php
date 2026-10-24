<?php
/** Ordinary public-response checks; no API search, medical/booking actions or ad interaction. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),{chromium}=require(process.argv[2]);let checks=0;const evidence=[];
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}function ok(v,m){a.ok(v,m);checks++;}
const pages=[
 {id:350,type:'pages',path:'/about/',title:'소개',required:['지원 지역·명칭으로 기본정보 조회','진료과목·거리순 검색 아님'],removed:['지역·명칭·진료과목 검색에 필요한']},
 {id:675,type:'pages',path:'/hospital/',title:'병원 찾기',required:['진료과목 검색, 현재 위치 기준 거리순 정렬, 현재 진료 여부 확인은 제공하지 않습니다','시군구 미선택 시에는 해당 시도 조건의 첫 30건','실제 방문 후기가 아닌 검색 절차 예시'],removed:['지역명 또는 진료과목을 기준으로 검색합니다','지역명과 소아청소년과 키워드','예시 3. 미세먼지 나쁨인 날 병원을 찾을 때']},
 {id:1193,type:'posts',path:'/weekend-holiday-hospital-pharmacy-guide/',title:'주말·공휴일 문 여는 병원·약국 찾는 방법 — 방문 전 확인 체크리스트',required:['진료과목 필터는 제공하지 않습니다','서울·부산·경기 일부 시군구','병원은 요청 코드별 첫 30건, 약국은 첫 20건','실제 방문 기록이 아닌 절차 예시'],removed:['현재 지역과 소아청소년과를 기준으로','지역명과 진료과목을 기준으로 병·의원 후보']}
];
const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
(async()=>{const b=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){
  const c=await b.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js});
  await c.route('**/*',r=>blocked.test(r.request().url())||r.request().url().includes('admin-ajax.php')?r.abort():r.continue());
  for(const spec of pages){const p=await c.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
   const r=await p.goto('https://nalkkul.com'+spec.path,{waitUntil:'domcontentloaded',timeout:45000});
   eq(r.status(),200,'Ordinary200 '+spec.id);eq(await p.locator('h1').count(),1,'OneH1 '+spec.id);eq(await p.locator('h1').innerText(),spec.title,'Title retained '+spec.id);
   ok(!(await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Index permission retained');eq(await p.locator('link[rel="canonical"]').getAttribute('href'),'https://nalkkul.com'+spec.path,'Self canonical');
   const text=await p.locator('.entry-content').innerText();for(const term of spec.required)ok(text.includes(term),'Current guidance visible '+spec.id+' '+term);for(const term of spec.removed)eq(text.includes(term),false,'Unsupported instruction absent');
   if(spec.id===675){eq(await p.locator('#tg-hosp-city').count(),1,'Original city control');eq(await p.locator('#tg-hosp-type').count(),1,'Original institution-type control');eq(await p.locator('#tg-hosp-name').count(),1,'Original name control');eq(await p.locator('#tg-hosp-type option[value="31"]').innerText(),'의원','31 is institution type');eq(await p.locator('#tg-hosp-type option').filter({hasText:'소아청소년과'}).count(),0,'No specialty filter invented');ok((await p.locator('meta[name="description"]').getAttribute('content')).includes('진료과목·거리순·현재 진료 여부는 확인하지 않으며'),'Current675 description');}
   eq(errors,[],'No browser exception');evidence.push({id:spec.id,...cfg,status:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null});await p.close();
  }await c.close();
 }
 const c=await b.newContext();
 for(const spec of pages){const r=await c.request.get('https://nalkkul.com/wp-json/wp/v2/'+spec.type+'/'+spec.id);eq(r.status(),200,'Public REST object');const data=await r.json();for(const term of spec.required)ok(data.content.rendered.includes(term),'Current REST guidance');const map=await c.request.get('https://nalkkul.com/'+(spec.type==='pages'?'page':'post')+'-sitemap.xml');eq(map.status(),200,'Sitemap200');ok((await map.text()).includes('https://nalkkul.com'+spec.path),'Original URL stays in sitemap');}
 for(const path of['/content/hospital-guidance-correction.php','/scripts/deploy-hospital-guidance-20261024.php','/tests/hospital-guidance-content.php','/tests/hospital-guidance-browser.php'])eq((await c.request.get('https://nalkkul.com'+path)).status(),404,'CLI artifact not public');
 for(const name of['nalkkul-before-hospital-guidance-20261024.sql','hospital-guidance-before-20261024.xml'])eq((await c.request.get('https://nalkkul.com/wp-content/ai-backups/'+name)).status(),403,'Private backup403');await c.close();
 console.log(JSON.stringify({checks,evidence,scope:'Ordinary390/1440/JS-off/REST/sitemap/privacy only; ads/analytics/AJAX blocked. No real medical search, calling, user study or AdSense certification.'},null,2));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$process = proc_open( array( 'node', '-', ...array_slice( $argv, 1 ) ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { exit( 1 ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] ); exit( proc_close( $process ) );
