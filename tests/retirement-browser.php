<?php
/** php tests/retirement-browser.php /path/to/playwright — hypothetical/official example only. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const{chromium}=require(process.argv[2]||'playwright');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});let checks=0;
 function ok(v,m){if(!v)throw Error(m);checks++;}
 async function context(options={}){const c=await browser.newContext(options);await c.route(/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/,r=>r.abort());return c;}
 try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage();let errors=[],posts=[];
  p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>{if(r.method()==='POST'&&!r.url().includes('/cdn-cgi/rum'))posts.push(new URL(r.url()).pathname);});
  const response=await p.goto('https://nalkkul.com/retirement-calculator/',{waitUntil:'networkidle'}),app=p.locator('#nk-retirement'),result=p.locator('#nk-retirement-result'),status=app.locator('[role=status]'),submit=app.locator('[type=submit]');
  const f=n=>p.locator('#nk-retirement-'+n);
  ok(response.status()===200&&await app.count()===1,'Current widget 200');ok(await p.locator('h1').count()===1,'One H1');ok(!(await submit.isDisabled()),'Script bound');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('날짜'),'Blank rejected');
  await f('start').fill('2014-10-02');await f('end').fill('2017-09-16');
  ok((await f('period').innerText()).includes('92일')&&(await f('period').innerText()).includes('2017-06-16'),'Actual period preview before wages');
  await f('wages').fill('7080000');await f('bonus').fill('1000000');await f('leave').fill('75000');await submit.click();
  ok(await result.isHidden()&&(await status.innerText()).includes('소정근로시간'),'Unknown hours blocked');
  await f('hours').selectOption('eligible');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('제외기간'),'Unknown scope blocked');
  await f('scope').selectOption('normal');await submit.click();
  ok((await result.innerText()).includes('7,868,434원')&&(await result.innerText()).includes('통상임금 미확인'),'Average-only amount and warning');
  await f('ordinary-mode').selectOption('known');ok(await result.isHidden()&&await f('ordinary').isVisible(),'Mode change clears old result and reveals ordinary');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('통상임금'),'Missing known wage not zero');
  await f('ordinary').fill('100000');await submit.click();ok((await result.innerText()).includes('8,876,712원')&&(await result.innerText()).includes('더 높은 1일 통상임금'),'Ordinary floor applied');
  await f('ordinary').fill('0');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('0원보다'),'Zero ordinary rejected');
  await f('ordinary-mode').selectOption('unknown');await f('wages').fill('2억');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('정수'),'Malformed amount rejected');
  await f('wages').fill('7080000');await f('bonus').fill('');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('상여금'),'Blank addition not zero');
  await f('bonus').fill('0');await f('leave').fill('0');await submit.click();ok(await result.isVisible(),'Explicit zero additions accepted');
  await f('end').fill('2026-05-31');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('월말 경계일'),'Unsupported month-end safe refusal');
  await f('start').fill('2026-01-01');await f('end').fill('2026-10-22');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('1년 이상'),'Sub-year not misrepresented as qualified');
  await f('start').fill('2023-03-01');await f('end').fill('2024-03-01');await f('scope').selectOption('other');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('조정'),'Excluded period blocked');
  await f('scope').selectOption('normal');await submit.click();ok((await result.innerText()).includes('366일')&&(await result.innerText()).includes('91일'),'Leap dates correct');
  await app.locator('[type=reset]').click();ok(await result.isHidden()&&await f('start').inputValue()===''&&await f('hours').inputValue()==='unknown'&&await f('ordinary').isDisabled(),'Reset values and mode synchronized');
  ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No body overflow');ok(errors.length===0,'No JS exceptions');ok(posts.length===0,'No input POST');ok(await app.locator('[name]').count()===0,'No native serialization');await c.close();
 }
 const nojs=await context({javaScriptEnabled:false});let p=await nojs.newPage();await p.goto('https://nalkkul.com/retirement-calculator/',{waitUntil:'domcontentloaded'});ok(await p.locator('#nk-retirement [type=submit]').isDisabled(),'No JS stays disabled');ok((await p.locator('#nk-retirement noscript').innerText()).includes('JavaScript'),'No JS explanation');await nojs.close();
 const missing=await context();await missing.route('**/assets/retirement-calculator.js*',r=>r.abort('failed'));p=await missing.newPage();await p.goto('https://nalkkul.com/retirement-calculator/',{waitUntil:'networkidle'});ok(await p.locator('#nk-retirement [type=submit]').isDisabled()&&(await p.locator('#nk-retirement [role=status]').innerText()).includes('계속 비활성'),'Asset failure safe');await missing.close();
 console.log(checks+' retirement browser checks passed; no calculator input submission; ads/analytics/RUM blocked.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
