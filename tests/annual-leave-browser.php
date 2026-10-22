<?php
/** php tests/annual-leave-browser.php /path/to/playwright — hypothetical conditions only. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const{chromium}=require(process.argv[2]||'playwright');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});let checks=0;
 function ok(v,m){if(!v)throw Error(m);checks++;}
 async function context(options={}){const c=await browser.newContext(options);c.setDefaultNavigationTimeout(45000);await c.route(/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/,r=>r.abort());return c;}
 try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage();let errors=[],posts=[];
  p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>{if(r.method()==='POST'&&!r.url().includes('/cdn-cgi/rum'))posts.push(new URL(r.url()).pathname);});
  const response=await p.goto('https://nalkkul.com/annual-leave-calculator/',{waitUntil:'networkidle'}),app=p.locator('#nk-leave'),result=p.locator('#nk-leave-result'),status=app.locator('[role=status]'),submit=app.locator('[type=submit]'),f=n=>p.locator('#nk-leave-'+n);
  ok(response.status()===200&&await app.count()===1,'Current widget200');ok(await p.locator('h1').count()===1,'One H1');ok(!(await submit.isDisabled()),'Handler ready');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('날짜'),'Blank date rejected');
  await f('start').fill('2026-01-01');await f('asof').fill('2026-06-01');await f('complete').fill('4');await f('used').fill('1.5');
  ok((await f('period').innerText()).includes('완료된 월 구간 5개'),'First-year completed periods preview');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('5인'),'Workplace unknown blocked');
  await f('workplace').selectOption('eligible');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('통상근로자'),'Hours unknown blocked');
  await f('schedule').selectOption('standard');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('기준일 당일'),'Employment/method unknown blocked');
  await f('method').selectOption('hire');await submit.click();ok((await result.innerText()).includes('단순 차감: 2.5일')&&(await result.innerText()).includes('실제 사용 가능한 잔여 연차가 아닙니다'),'Confirmed monthly count and truthful result');
  await f('used').fill('0.29');ok(await result.isHidden(),'Editing invalidates old result');await submit.click();ok((await result.innerText()).includes('3.71일'),'Decimal subtraction');
  await f('complete').fill('6');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('5개'),'Cannot confirm more than completed months');
  await f('complete').fill('4');await f('used').fill('-1');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('사용 일수'),'Negative used rejected');
  await f('used').fill('4.01');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('부여분보다'),'Overuse not silently clamped');
  await f('start').fill('2025-01-01');await f('asof').fill('2026-01-01');await f('used').focus();
  ok(await f('complete').isDisabled()&&await f('attendance').isVisible(),'Annual controls synchronized');
  ok(await f('used').inputValue()===''&&await f('attendance').inputValue()==='unknown','Date edits clear dependent evidence');
  await f('used').fill('2.5');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('80%'),'Annual attendance unknown blocked');
  await f('attendance').selectOption('other');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('0일이라는 뜻은 아닙니다'),'Low attendance not falsely zero');
  await f('attendance').selectOption('eligible');await submit.click();ok((await result.innerText()).includes('12.5일')&&(await result.innerText()).includes('현재 부여분\n15일'),'Fresh annual pool not first-year-use deduction');
  await f('start').fill('2023-01-01');await f('asof').fill('2026-01-01');await f('attendance').selectOption('eligible');await f('used').fill('0');await submit.click();ok((await result.innerText()).includes('16일')&&(await result.innerText()).includes('만 3년'),'Completed3years16');
  await f('start').fill('2000-01-01');await f('attendance').selectOption('eligible');await f('used').fill('0');await submit.click();ok((await result.innerText()).includes('25일'),'Long service cap');
  await f('schedule').selectOption('other');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('단시간'),'Part-time safe refusal');
  await f('schedule').selectOption('standard');await f('method').selectOption('other');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('회계연도'),'Fiscal/termination scope refused');
  await f('method').selectOption('hire');await f('start').fill('2026-01-31');await f('asof').fill('2026-06-01');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('월말 경계'),'Month-end refusal');
  await app.locator('[type=reset]').click();ok(await result.isHidden()&&await f('start').inputValue()===''&&await f('used').inputValue()===''&&await f('attendance').isDisabled()&&await f('workplace').inputValue()==='unknown','Reset controls/evidence/results');
  ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No body overflow');ok(errors.length===0,'No JS exception');ok(posts.length===0,'No input POST');ok(await app.locator('[name]').count()===0,'No native serialization');await c.close();
 }
 const nojs=await context({javaScriptEnabled:false});let p=await nojs.newPage();await p.goto('https://nalkkul.com/annual-leave-calculator/',{waitUntil:'domcontentloaded'});ok(await p.locator('#nk-leave [type=submit]').isDisabled(),'No JS disabled');ok((await p.locator('#nk-leave noscript').innerText()).includes('JavaScript'),'No JS explanation');await nojs.close();
 const missing=await context();await missing.route('**/assets/annual-leave-calculator.js*',r=>r.abort('failed'));p=await missing.newPage();await p.goto('https://nalkkul.com/annual-leave-calculator/',{waitUntil:'networkidle'});ok(await p.locator('#nk-leave [type=submit]').isDisabled()&&(await p.locator('#nk-leave [role=status]').innerText()).includes('계속 비활성'),'Missing asset safe');await missing.close();
 console.log(checks+' annual-leave browser checks passed; ads/analytics/RUM blocked, no input submission.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
