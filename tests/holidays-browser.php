<?php
/** wp eval-file tests/holidays-browser.php <playwright-module-path>; ordinary SSR checks, no ad interaction. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$year = (int) nalkkul_hol_today()->format( 'Y' );
$data = get_transient( 'nalkkul_holidays_v2_' . $year );
if ( ! nalkkul_hol_envelope_valid( $data, $year, 86400 ) ) { WP_CLI::error( 'Current verified cache needed for comparison, not a new provider request.' ); }
$expected = wp_json_encode( array( 'year' => $year, 'today' => nalkkul_hol_today()->format( 'Y-m-d' ), 'received' => wp_date( 'Y-m-d H:i:s', $data['received_at'], new DateTimeZone( 'Asia/Seoul' ) ), 'names' => array_column( $data['items'], 'name' ), 'dates' => array_column( $data['items'], 'date' ) ), JSON_UNESCAPED_UNICODE );
$code = <<<'JS'
'use strict';
const assert=require('node:assert/strict'),{chromium}=require(process.argv[2]);
const expected=JSON.parse(process.argv[3]),base='https://nalkkul.com';let checks=0;const evidence=[];
function ok(v,m){assert.ok(v,m);checks++;}function eq(v,e,m){assert.deepEqual(v,e,m);checks++;}
const terms=['모든 일요일을 더한 공식 연간 공휴일 수와 다릅니다','인접 연도 자료를 합친 경계 구간은 계산하지 않습니다','최대 24시간','최대 7일','5분','출처·시각 없는 과거 목록이나 고정 예시 날짜로 대체하지 않습니다'];
(async()=>{const browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});try{
 for(const cfg of[{width:390,js:true},{width:1440,js:true},{width:390,js:false}]){
  const context=await browser.newContext({viewport:{width:cfg.width,height:900},javaScriptEnabled:cfg.js});
  await context.route('**/*',r=>/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/.test(r.request().url())?r.abort():r.continue());
  const p=await context.newPage(),errors=[];p.on('pageerror',e=>errors.push(e.message));
  const r=await p.goto(base+'/holidays/',{waitUntil:'domcontentloaded',timeout:45000});
  eq(r.status(),200,'Ordinary holiday200');eq(await p.locator('h1').count(),1,'SingleH1');eq(await p.locator('h1').innerText(),'공휴일 달력','Year-neutral original object title');
  ok((await p.locator('meta[name="robots"]').getAttribute('content')).includes('noindex'),'Existing noindex retained');
  ok(r.headers()['cache-control'].includes('no-store'),'HTML not frozen with yesterday Dday/fallback');
  ok((await p.locator('meta[name="description"]').getAttribute('content')).includes('한국시간 기준일·서버 수신 시각·저장 응답 여부'),'Current description');
  const source=await p.locator('.thol-source').innerText();ok(source.includes(expected.received),'Original receipt matches verified envelope');ok(source.includes('저장된 API 응답 재사용')||source.includes('API 응답 확인'),'Current source state visible');
  const text=await p.locator('.entry-content').innerText();for(const term of terms)ok(text.includes(term),'Current scope/limit '+term);
  ok(text.includes('기준일(KST): '+expected.today),'Korean date not server UTC');
  eq(await p.locator('.thol-cal-hitem').count(),expected.dates.length,'Visible dates equal unique validated Y dates');
  eq(await p.locator('.thol-cal-hname').allInnerTexts(),expected.names,'Actual displayed names preserved');
  const grids=p.locator('.thol-calendar-grid');ok(await grids.count()>=1,'Calendar available from verified data');
  eq(await grids.first().locator('.thol-cal-month').count(),12,'Twelve months');
  eq(await grids.first().locator('.thol-cal-day--holiday').count(),expected.dates.length,'Same dates highlighted, not all Sundays counted');
  eq(await grids.first().locator('.thol-cal-day--today').count(),1,'Exactly one KST today');
  eq(await p.locator('.thol-hero-stat strong').first().innerText(),expected.dates.length+'일','Label and unique-date count align');
  eq(await p.locator('.thol-next-holiday-dday').count(),expected.dates.some(d=>d>=expected.today)?1:0,'Next banner only when this year has a returned future date');
  eq(await p.locator('.entry-content a[href="https://astro.kasi.re.kr/kor/life/post/almanac"]').count(),1,'Correct official almanac path, not404 guessed path');
  eq(await p.locator('.entry-content a[href="https://astro.kasi.re.kr/kor/life/post/calendar"]').count(),0,'Wrong source link gone');
  if(cfg.js)ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'No whole-page overflow');
  eq(errors,[],'No JavaScript exceptions');evidence.push({...cfg,status:r.status(),fastcgi:r.headers()['x-fastcgi-cache']||null,edge:r.headers()['cf-cache-status']||null,source});await context.close();
 }
 const c=await browser.newContext();const rest=await c.request.get(base+'/wp-json/wp/v2/pages/655');eq(rest.status(),200,'REST200');const json=await rest.json();for(const term of terms)ok(json.content.rendered.includes(term),'Current REST explanation');
 for(const map of['page','post']){const r=await c.request.get(base+'/'+map+'-sitemap.xml');eq(r.status(),200,'Sitemap200');eq((await r.text()).includes(base+'/holidays/'),false,'Noindexed calendar not added to sitemap');}
 for(const path of['/annual-leave-calculator/','/sitemap-page/'])eq((await c.request.get(base+path)).status(),200,'Related live tool');
 for(const path of['/content/pages/655-holidays.php','/scripts/deploy-holidays-655-20261025.php','/tests/holidays.php','/tests/holidays-content.php','/tests/holidays-browser.php','/wp-content/mu-plugins/includes/holidays-data.php'])eq((await c.request.get(base+path)).status(),404,'CLI/source endpoint not public');
 for(const file of['nalkkul-before-holidays-655-20261025.sql','holidays-655-before-20261025.xml','holidays-before-20261025.txt'])eq((await c.request.get(base+'/wp-content/ai-backups/'+file)).status(),403,'Private backup403');
 await c.close();console.log(JSON.stringify({checks,evidence,scope:'Ordinary390/1440/JS-off, validated cached dates versus actual rendered names/highlights/reference day, REST/maps/privacy. No provider fixtures, ad clicks, human task study or AdSense certification.'},null,2));
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p = proc_open( array( 'node', '-', $args[0] ?? '', $expected ), array( 0 => array( 'pipe', 'r' ), 1 => STDOUT, 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $p ) ) { WP_CLI::error( 'Browser runner unavailable.' ); }
fwrite( $pipes[0], $code ); fclose( $pipes[0] );
if ( proc_close( $p ) !== 0 ) { WP_CLI::error( 'Ordinary browser checks failed, not waived by DB checks.' ); }
