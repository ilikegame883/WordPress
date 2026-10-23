<?php
/** php tests/compound-invest-browser.php /path/to/playwright — hypothetical UI checks, no fixtures/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{chromium}=require(process.argv[2]||'playwright'),math=require('./wp-content/mu-plugins/assets/compound-invest.js');
(async()=>{const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});let checks=0;const ok=(v,m)=>{a.ok(v,m);checks++;},blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
async function context(options={}){const c=await browser.newContext(options);await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());return c;}
const url='https://nalkkul.com/'+encodeURIComponent('적립식-투자-복리-시뮬레이터')+'/';
try{for(const width of[390,1440]){
 const ctx=await context({viewport:{width,height:980}}),p=await ctx.newPage(),errors=[],tx=[];let watch=false;
 p.on('pageerror',e=>errors.push(e.message));p.on('request',r=>{if(watch&&!blocked.test(r.url())&&(r.method()==='POST'||/admin-ajax|initial=|monthly=|10000000|investor\.gov|nts\.go\.kr/.test(r.url()+(r.postData()||''))))tx.push(r.url().split('?')[0]);});
 const response=await p.goto(url+'?compound_verify=20261023',{waitUntil:'domcontentloaded',timeout:45000}),app=p.locator('#nk-compound'),form=app.locator('form'),out=app.locator('[data-result]'),status=app.locator('[role=status]'),f=k=>form.locator('[data-field="'+k+'"]');
 await form.locator('[type=submit]:enabled').waitFor();watch=true;
 const submit=async()=>{if(await f('taxMode').inputValue()==='custom')await f('taxConfirmed').check();await form.locator('[type=submit]').click();};
 async function fill(values){for(const[k,v]of Object.entries(values)){const n=f(k);if(await n.evaluate(n=>n.tagName==='SELECT'))await n.selectOption(v);else await n.fill(v);}}
 const metric=(key,scenario='단일')=>out.locator('[data-metric="'+key+'"][data-scenario="'+scenario+'"]');
 const won=n=>BigInt(n).toLocaleString('ko-KR')+'원';
 ok(response.status()===200&&await app.count()===1,'Current200');ok(await p.locator('h1').count()===1,'One H1');ok(await p.locator('#tgCiApp').count()===0&&await app.locator('[onclick]').count()===0,'Legacy UI/inline click handlers absent');
 ok(await f('initial').inputValue()===''&&await f('monthly').inputValue()===''&&await f('growth').inputValue()==='','No invented financial amounts');
 await form.locator('[type=submit]').click();ok(await out.isHidden()&&(await status.innerText()).includes('초기 투자금')&&await f('initial').evaluate(el=>document.activeElement===el),'Blank rejected and focused');
 await app.locator('[data-example]').click();ok(await out.isHidden()&&await f('initial').inputValue()==='10000000'&&!(await f('reinvest').isChecked()),'Hypothetical example only fills, does not calculate');await submit();
 ok(await metric('wealthAfterSale').innerText()==='12,000,000원','Paid distributions included');ok(await metric('cash').innerText()==='2,000,000원'&&await metric('portfolio').innerText()==='10,000,000원','Separate cash and portfolio');
 ok(await metric('grossDividend').innerText()==='2,000,000원'&&await metric('profit').innerText()==='2,000,000원','Income and gain reconcile');
 ok((await out.innerText()).includes('세전 모드')&&(await out.innerText()).includes('비과세 자격'),'Before-tax does not certify exemption');
 await f('reinvest').focus();await p.keyboard.press('Space');ok(await f('reinvest').isChecked()&&await out.isHidden(),'Keyboard switch clears old result');await submit();
 ok(await metric('wealthAfterSale').innerText()==='12,100,000원'&&await metric('cash').innerText()==='0원','Reinvested distribution path retained');
 await out.locator('details summary').click();ok(await out.locator('details table tbody tr').count()===2,'Every annual row accessible');
 await out.locator('details summary').focus();await p.keyboard.press('Enter');ok(!(await out.locator('details').evaluate(el=>el.open)),'Yearly detail keyboard toggle');
 await f('taxMode').selectOption('custom');await form.locator('[type=submit]').click();ok(await out.isHidden()&&(await status.innerText()).includes('차감률·공제'),'Custom assumptions cannot be used without confirmation');
 await fill({dividendTaxRate:'15.4',gainTaxRate:'22',deduction:'0'});await submit();
 ok(await metric('wealthAfterSale').innerText()==='11,763,572원','Net dividend compounding');ok(await metric('dividendTax').innerText()==='321,028원'&&await metric('costBasis').innerText()==='11,763,572원'&&await metric('terminalTax').innerText()==='0원','Taxed distribution not taxed again as price gain');
 await f('dividendRate').fill('0');ok(await out.isHidden()&&!(await f('taxConfirmed').isChecked()),'Edit invalidates output and custom acknowledgment');
 await fill({growth:'12',years:'1',deduction:'2500000'});await submit();ok(await metric('terminalTax').innerText()==='0원'&&await metric('taxableGain').innerText()==='0원','No terminal deduction within user allowance');
 await f('deduction').fill('0');await submit();ok(await metric('terminalTax').innerText()==='279,015원','Positive model gain deducted only after allowance');
 await f('taxMode').selectOption('before');ok(await out.isHidden()&&await form.locator('[data-custom-tax]').isHidden()&&await f('deduction').isDisabled(),'Inactive tax branch disabled and hidden');
 await fill({initial:'0',monthly:'500000',growth:'0',dividendRate:'0',years:'1'});await submit();ok(await metric('wealthAfterSale').innerText()==='6,000,000원','Pure accumulation/zero growth');
 await f('initial').fill('0');await f('monthly').fill('0');ok(await out.isHidden(),'Zero edit immediately removes old result');await submit();ok(await metric('wealthAfterSale').innerText()==='0원'&&await metric('principal').innerText()==='0원','Explicit both0 produces fresh zero result');
 await f('monthly').fill('500000');await f('compare').focus();await p.keyboard.press('Space');ok(await form.locator('[data-compare-rates]').isVisible()&&await f('growth').isDisabled(),'Comparison keyboard switch activates three supported inputs');
 await fill({growthA:'0',growthB:'0',growthC:'0'});await submit();ok((await out.locator('thead').first().innerText()).includes('B (가격변동 가정 0%)'),'Visible comparison0 preserved');for(const name of['A','B','C'])ok(await metric('wealthAfterSale',name).innerText()==='6,000,000원','Equal zero scenario '+name);
 await fill({growthA:'-12',growthB:'0',growthC:'12'});await submit();
 const model=math.calculate({initial:'0',monthly:'500000',years:'1',growth:'',dividendRate:'0',reinvest:true,timing:'end',compare:true,growthA:'-12',growthB:'0',growthC:'12',taxMode:'before'});
 for(const s of model.scenarios)ok(await metric('wealthAfterSale',s.name).innerText()===won(s.final.wealthAfterSale),'Three assumption summary '+s.name);
 ok((await out.innerText()).includes('B−A')&&!/BEST|정기예금 고정금리|ETF 적립/.test(await out.innerText()),'Signed differences, no product ranking');
 await f('compare').uncheck();await fill({initial:'10000000',monthly:'0',growth:'-12',dividendRate:'0'});await submit();ok((await metric('profit').innerText()).startsWith('-'),'Signed loss displayed, not plus-negative/clamped');
 for(const[k,v,message]of[['initial','-1','원 단위'],['initial','1.5','원 단위'],['initial','1e6','원 단위'],['initial','1,23','원 단위'],['initial','1000000000001','1조원'],['monthly','','원 단위'],['years','2.9','정수'],['growth','-99.01','허용 범위'],['growth','30.01','허용 범위'],['dividendRate','10.01','허용 범위']]){
  const previous=await f(k).inputValue();await f(k).fill(v);await submit();ok(await out.isHidden()&&(await status.innerText()).includes(message)&&await f(k).inputValue()===v,'Reject unchanged '+k+'/'+v);await f(k).fill(previous);
 }
 await fill({initial:'1000000000000',monthly:'1000000000000',years:'40',growth:'30',dividendRate:'10'});await submit();
 const extreme=math.calculate({initial:'1000000000000',monthly:'1000000000000',years:'40',growth:'30',dividendRate:'10',reinvest:true,timing:'end',compare:false,taxMode:'before'});
 ok(await metric('wealthAfterSale').innerText()===won(extreme.scenarios[0].final.wealthAfterSale),'Large integer displayed exactly beyond Number safety');await out.locator('details summary').click();ok(await out.locator('details tbody tr').count()===40,'All40 years retained');
 const wrap=out.locator('.nk-ci-scroll').last();await wrap.focus();await p.keyboard.press('ArrowRight');await p.waitForFunction(el=>el.scrollLeft>0,await wrap.elementHandle(),{timeout:3000});ok(await wrap.evaluate(el=>el.scrollWidth>el.clientWidth&&el.scrollLeft>0),'Annual table keyboard scroll');
 await form.locator('[type=reset]').click();ok(await out.isHidden()&&await f('initial').inputValue()===''&&await f('deduction').inputValue()===''&&await f('taxMode').inputValue()==='before'&&!(await f('compare').isChecked())&&await f('reinvest').isChecked(),'Immediate explicit reset of values/branches/result');
 await app.locator('details summary').last().focus();await p.keyboard.press('Enter');ok(await app.locator('details').last().evaluate(el=>el.open),'Methodology disclosure keyboard control');
 ok(await app.locator('[name]').count()===0,'No form serialization');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No document horizontal overflow');ok(tx.length===0,'No calculation input/API/provider transmission');ok(errors.length===0,'No JS errors');
 await ctx.close();
}
const off=await context({javaScriptEnabled:false,viewport:{width:390,height:900}}),p=await off.newPage();await p.goto(url+'?compound_verify=off',{waitUntil:'domcontentloaded'});ok(await p.locator('#nk-compound [type=submit]').isDisabled()&&await p.locator('#nk-compound [data-example]').isDisabled()&&await p.locator('#nk-compound noscript a').count()===1,'JS-off actions disabled/alternative');await off.close();
const missing=await context();await missing.route('**/assets/compound-invest.js*',r=>r.abort('failed'));const q=await missing.newPage();await q.goto(url+'?compound_verify=missing',{waitUntil:'domcontentloaded'});ok(await q.locator('#nk-compound [type=submit]').isDisabled()&&await q.locator('#nk-compound [data-example]').isDisabled(),'Missing script actions disabled');await missing.close();
console.log(JSON.stringify({checks,widths:[390,1440],fixtures:false,inputs:'Hypothetical, no input/API/provider submission/ad interaction'}));
}finally{await browser.close();}})().catch(e=>{console.error(e.stack);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
