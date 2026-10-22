<?php
/** php tests/loan-browser.php /path/to/playwright — hypothetical values, no ads/input submission. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const{chromium}=require(process.argv[2]||'playwright');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});let checks=0;
 function ok(v,m){if(!v)throw Error(m);checks++;}
 async function context(options={}){const c=await browser.newContext(options);await c.route(/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/,r=>r.abort());return c;}
 try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage();let errors=[],posts=[];p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>{if(r.method()==='POST'&&!r.url().includes('/cdn-cgi/rum'))posts.push(new URL(r.url()).pathname);});
  const response=await p.goto('https://nalkkul.com/loan-calculator/',{waitUntil:'networkidle'}),app=p.locator('#nk-loan'),result=p.locator('#nk-loan-result'),status=app.locator('[role=status]'),submit=app.locator('[type=submit]');
  ok(response.status()===200&&await app.count()===1,'Ordinary URL current widget');ok(await p.locator('h1').count()===1,'One H1');ok(!(await submit.isDisabled()),'Script ready');
  await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('원금'),'Blank error');
  await p.locator('#nk-loan-principal').fill('1,200,000');await p.locator('#nk-loan-rate').fill('12');await p.locator('#nk-loan-period').fill('12');await submit.click();
  ok((await result.innerText()).includes('총 이자 79,423원')&&(await result.innerText()).includes('마지막 회차 106,614원'),'Known projected cashflows');
  ok(await result.locator('> .nk-loan-scroll tbody tr').count()===3,'True three-way comparison');
  await result.locator('details summary').click();ok(await result.locator('details tbody tr').count()===12,'Full schedule count');
  ok((await result.locator('details tbody tr').last().innerText()).endsWith('0원'),'Final balance zero');
  if(width===390){const box=result.locator('details .nk-loan-scroll');await box.focus();await p.keyboard.press('ArrowRight');await p.waitForFunction(()=>document.querySelector('#nk-loan-result details .nk-loan-scroll').scrollLeft>0);ok(await box.evaluate(el=>el.scrollWidth>el.clientWidth&&el.scrollLeft>0),'Keyboard scroll inside schedule');}
  await p.locator('#nk-loan-method').selectOption('equal_principal');ok(await result.isHidden(),'Changing method clears old result');await submit.click();ok((await result.innerText()).includes('총 이자 78,000원'),'Equal principal');
  await p.locator('#nk-loan-method').selectOption('bullet');await submit.click();ok((await result.innerText()).includes('마지막 회차 1,212,000원'),'Bullet final principal visible');
  await p.locator('#nk-loan-rate').fill('0');await submit.click();ok((await result.innerText()).includes('첫 회차 0원')&&(await result.innerText()).includes('마지막 회차 1,200,000원'),'0% bullet not falsely free');
  await p.locator('#nk-loan-method').selectOption('equal_payment');await submit.click();ok((await result.innerText()).includes('총 이자 0원')&&(await result.innerText()).includes('첫 회차 100,000원'),'0% annuity');
  await p.locator('#nk-loan-unit').selectOption('years');await p.locator('#nk-loan-period').fill('1');await submit.click();ok((await result.innerText()).includes('12개월'),'Explicit year conversion');
  await p.locator('#nk-loan-period').fill('1.9');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('정수'),'Fractional years rejected');
  await p.locator('#nk-loan-unit').selectOption('months');await p.locator('#nk-loan-period').fill('601');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('600개월'),'Overlong term rejected');
  await p.locator('#nk-loan-period').fill('12');await p.locator('#nk-loan-rate').fill('-1');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('연 이율'),'Negative rate rejected');
  await p.locator('#nk-loan-rate').fill('12');await p.locator('#nk-loan-principal').fill('1000abc');await submit.click();ok(await result.isHidden()&&(await status.innerText()).includes('원 단위 정수'),'Suffix not silently stripped');
  await p.locator('#nk-loan-principal').fill('10050');await p.locator('#nk-loan-period').fill('2');await submit.click();ok((await result.innerText()).includes('첫 회차 5,101원'),'Half-won tie rounding');
  await p.locator('#nk-loan-principal').fill('1000000000000');await p.locator('#nk-loan-rate').fill('100');await p.locator('#nk-loan-period').fill('600');await submit.click();ok(await result.locator('details tbody tr').count()===600,'Maximum range renders all rows');
  await app.locator('[type=reset]').click();ok(await result.isHidden()&&await p.locator('#nk-loan-principal').inputValue()==='','Reset clears input and result');
  ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No body overflow');ok(errors.length===0,'No JS exceptions');ok(posts.length===0,'No input POST (blocked RUM separate)');ok(await app.locator('[name]').count()===0,'No native serialization');
  await c.close();
 }
 const nojs=await context({javaScriptEnabled:false});let p=await nojs.newPage();await p.goto('https://nalkkul.com/loan-calculator/',{waitUntil:'domcontentloaded'});ok(await p.locator('#nk-loan [type=submit]').isDisabled(),'JS-disabled submit disabled');ok((await p.locator('#nk-loan noscript').innerText()).includes('JavaScript'),'JS-disabled explanation');await nojs.close();
 const missing=await context();await missing.route('**/assets/loan-calculator.js*',r=>r.abort('failed'));p=await missing.newPage();await p.goto('https://nalkkul.com/loan-calculator/',{waitUntil:'networkidle'});ok(await p.locator('#nk-loan [type=submit]').isDisabled()&&(await p.locator('#nk-loan [role=status]').innerText()).includes('계속 비활성'),'Missing asset fails safely with guidance');await missing.close();
 console.log(checks+' loan browser checks passed; ads/analytics/RUM blocked; no calculator input submission.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p)){fwrite(STDERR,"Cannot start Node.\n");exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
