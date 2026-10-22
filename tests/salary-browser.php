<?php
/** php tests/salary-browser.php /path/to/playwright; real page, hypothetical inputs, ads/analytics blocked. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const{chromium}=require(process.argv[2]||'playwright');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});
 let checks=0;function ok(v,m){if(!v)throw Error(m);checks++;}
 async function context(options={}){
  const c=await browser.newContext(options);
  await c.route(/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/,r=>r.abort());
  return c;
 }
 try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage();let errors=[],submitted=[];
  p.on('pageerror',e=>errors.push(e.message));
  // The common Cloudflare RUM attempt is blocked and is not a calculator submission.
  p.on('request',r=>{if(r.method()==='POST'&&!r.url().includes('/cdn-cgi/rum'))submitted.push(new URL(r.url()).pathname);});
  await p.goto('https://nalkkul.com/salary-calculator/',{waitUntil:'networkidle'});
  const app=p.locator('#nk-salary'),status=app.locator('[role=status]'),result=p.locator('#nk-salary-result'),submit=app.locator('[type=submit]');
  ok(await app.count()===1,'New widget on ordinary URL');ok(await p.locator('h1').count()===1,'One H1');ok(!(await submit.isDisabled()),'JS ready');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('숫자로'),'Blank rejected');
  await p.locator('#nk-salary-annual').fill('4200');await p.locator('#nk-salary-family').selectOption('4');await p.locator('#nk-salary-children').selectOption('2');await submit.click();
  ok((await result.innerText()).includes('3,156,040원')&&(await result.innerText()).includes('3,510원'),'Official example and projected net');
  await p.locator('#nk-salary-month').selectOption('2');ok(await result.isHidden(),'Changed conditions clear result');await submit.click();ok((await result.innerText()).includes('20,180원')&&(await result.innerText()).includes('2024-03-01'),'Earlier period');
  await p.locator('#nk-salary-annual').fill('12000');await p.locator('#nk-salary-family').selectOption('1');await p.locator('#nk-salary-children').selectOption('0');await p.locator('#nk-salary-month').selectOption('6');await submit.click();ok((await result.innerText()).includes('302,570원'),'June pension ceiling');
  await p.locator('#nk-salary-month').selectOption('7');await submit.click();ok((await result.innerText()).includes('313,020원'),'July pension ceiling');
  await p.locator('#nk-salary-children').selectOption('1');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('자녀 수'),'Invalid family combination');
  await p.locator('#nk-salary-annual').fill('1272');await p.locator('#nk-salary-children').selectOption('0');await p.locator('#nk-salary-percent').selectOption('80');await submit.click();ok((await result.innerText()).includes('소액 부징수로 소득세·지방소득세 0원'),'Small tax non-collection shown');await p.locator('#nk-salary-percent').selectOption('100');
  await p.locator('#nk-salary-annual').fill('4200');await p.locator('#nk-salary-family').selectOption('4');await p.locator('#nk-salary-children').selectOption('2');await p.locator('#nk-salary-mode').selectOption('actual');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('명세서 보험료'),'All manual amounts required');
  for(const k of['pension','health','care','employment'])await p.locator('#nk-salary-'+k).fill('0');await submit.click();ok((await result.innerText()).includes('3,496,140원'),'Zero insurance preserved');
  await p.locator('#nk-salary-health').fill('12345');await submit.click();ok((await result.innerText()).includes('3,483,795원'),'Manual won retained');
  await p.locator('#nk-salary-percent').selectOption('80');await submit.click();ok((await result.innerText()).includes('2,800원'),'Withholding percentage');
  await p.locator('#nk-salary-excluded').fill('3500001');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('넘을 수'),'Over-exclusion rejected');
  await app.locator('[type=reset]').click();ok(await result.isHidden()&&(await p.locator('#nk-salary-annual').inputValue())==='','Reset clears result/input');
  ok(await p.locator('#nk-salary-actual').isHidden(),'Reset disables manual mode');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No page overflow');ok(errors.length===0,'No JS exceptions');ok(submitted.length===0,'No calculation POSTs (separate blocked RUM ignored)');ok(await app.locator('[name]').count()===0,'No native serialization');
  await c.close();
 }
 const nojs=await context({javaScriptEnabled:false});let p=await nojs.newPage();await p.goto('https://nalkkul.com/salary-calculator/',{waitUntil:'domcontentloaded'});ok(await p.locator('#nk-salary [type=submit]').isDisabled(),'JS-disabled submit disabled');ok((await p.locator('#nk-salary noscript').innerText()).includes('JavaScript'),'JS-disabled explanation');await nojs.close();
 const failed=await context();await failed.route('**/salary-tax-table.js*',r=>r.abort('failed'));p=await failed.newPage();await p.goto('https://nalkkul.com/salary-calculator/',{waitUntil:'networkidle'});await p.locator('#nk-salary-annual').fill('4200');await p.locator('#nk-salary [type=submit]').click();ok(await p.locator('#nk-salary-result').isHidden()&&(await p.locator('#nk-salary [role=status]').innerText()).includes('공식 세액표'),'Missing table is an error, never invented tax');await failed.close();
 console.log(checks+' salary browser checks passed; ads/analytics blocked; no calculator input submissions.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p)){fwrite(STDERR,"Cannot start Node.\n");exit(1);}
fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
