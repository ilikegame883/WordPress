<?php
/** Historical diagnosis, NOT acceptance: php tests/compound-invest-audit.php [playwright-module-path]. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$code = <<<'JS'
'use strict';
const a=require('node:assert/strict'),vm=require('node:vm'),{execFileSync}=require('node:child_process');
const revision='57bb7b7132',source=execFileSync('git',['show',revision+':wp-content/mu-plugins/compound-invest.php'],{encoding:'utf8'});
let script=source.match(/<script>([\s\S]*?)<\/script>/)[1];
const nodes=new Map();
function node(id){if(!nodes.has(id)){const classes=new Set();nodes.set(id,{id,value:'',checked:false,textContent:'',innerHTML:'',style:{},events:{},classList:{add:x=>classes.add(x),remove:x=>classes.delete(x),contains:x=>classes.has(x)},addEventListener(t,fn){this.events[t]=fn;},scrollIntoView(){}});}return nodes.get(id);}
const ctx={document:{getElementById:node},setTimeout(){},clearTimeout(){},requestAnimationFrame(){}};
const end=script.lastIndexOf('})();');a.ok(end>0,'Pinned inline boundary');
script=script.slice(0,end)+'globalThis.audit={calcCompound,runCalc,fmtWonFull};'+script.slice(end);
vm.runInNewContext(script,ctx);
const calc=ctx.audit.calcCompound,observed=[],controls=[];
function eq(value,expected,defect){a.deepEqual(value,expected,defect);observed.push({defect,observed:value});}
function near(value,expected,label){a.ok(Math.abs(value-expected)<1e-7,label);controls.push({label,value});}
function set(values={},flags={}){for(const[k,v]of Object.entries({tgCiInitial:'1000',tgCiMonthly:'0',tgCiRate:'0',tgCiYears:'1',tgCiDivRate:'0',tgCiTax:'0',tgCiCompA:'3.5',tgCiCompB:'8',tgCiCompC:'12',...values}))node(k).value=String(v);for(const[k,v]of Object.entries({tgCiDivReinvest:true,tgCiCompareToggle:false,...flags}))node(k).checked=v;ctx.audit.runCalc(false);}
// Independent closed-form ordinary end-month annuity. This is a control, not proof of tax/market realism.
const monthly=.12/12,months=24,closed=1000*Math.pow(1+monthly,months)+50*(Math.pow(1+monthly,months)-1)/monthly;
near(calc(1000,50,12,2,0,true,0).totalAsset,closed,'Closed-form end-month annuity agrees with ordinary zero-tax branch');
near(calc(1000,50,0,2,0,true,0).totalAsset,2200,'Zero-growth contribution control');
const paid=calc(1000,0,0,2,10,false,0),noDividend=calc(1000,0,0,2,0,false,0),reinvested=calc(1000,0,0,2,10,true,0);
eq([paid.totalAsset,paid.totalProfit,paid.afterTaxTotal],[1000,0,1000],'Two annual100-manwon cash dividends absent from total assets/profit');
eq(paid.totalAsset===noDividend.totalAsset,true,'Paid dividend and no-dividend scenarios produce the same final asset');
eq(Object.keys(paid).some(k=>/cash|dividend/i.test(k)),false,'No separate paid-cash/dividend field in returned summary');
near(reinvested.totalAsset,1210,'Two annual10% reinvestments control');
const overseas=calc(1000,0,12,1,0,true,.22);
eq(overseas.totalProfit>0&&overseas.totalProfit<250&&overseas.taxAmount>0,true,'Positive gain below model250-manwon allowance still taxed22%');
observed.at(-1).qualifiedReference={assumptions:'Ordinary eligible foreign-share gains, all sold within one tax year, KRW annual net gain, no other shared-deduction use or special rules; no dividends.',gainWon:Math.round(overseas.totalProfit*10000),modelTaxWon:Math.round(overseas.taxAmount*10000),basicDeductionTaxBaseWon:0};
set({}, {tgCiCompareToggle:true});node('tgCiCompB').value='0';node('tgCiCompC').value='0';ctx.audit.runCalc(false);
eq(node('tgCiCompareGrid').innerHTML.includes('ETF 적립 (8%)')&&node('tgCiCompareGrid').innerHTML.includes('자유 설정 (12%)'),true,'Explicit comparison0% silently replaced by8% and12%');
set({tgCiMonthly:'-10'});eq(node('tgCiTotalPrincipal').textContent,'880만원','Negative contribution is calculated despite native min0, without withdrawal model');
set({tgCiInitial:'',tgCiMonthly:'50'});eq(node('tgCiTotalPrincipal').textContent,'600만원','Blank initial capital silently interpreted as confirmed0');
set({tgCiInitial:'1000001'});eq(node('tgCiTotalPrincipal').textContent,'100억원','Above-max amount accepted and rounded to indistinguishable display');
set();const before=node('tgCiTotalPrincipal').textContent;node('tgCiInitial').value='0';node('tgCiMonthly').value='0';ctx.audit.runCalc(false);
eq(node('tgCiResults').classList.contains('show')&&node('tgCiTotalPrincipal').textContent===before,true,'Zeroing both amounts leaves old visible result unchanged');
set({tgCiCompB:'31'},{tgCiCompareToggle:true});eq(node('tgCiCompareGrid').innerHTML.includes('ETF 적립 (31%)'),true,'Comparison rate above native30% maximum reaches result');
eq(ctx.audit.fmtWonFull(100000001),'1억원','Unlabeled full formatter drops sub10000-won remainder');
eq(source.includes('<option value="0">비과세 (ISA/연금저축)</option>'),true,'Distinct conditional tax regimes offered as unlimited blanket0%');
eq(source.includes('.tg-ci-toggle input[type=checkbox]{display:none}'),true,'Both interactive switches removed from keyboard focus order');
console.log(JSON.stringify({mode:'Historical defects, NOT correctness passes or full tax certification',revision,diagnosticObservations:observed.length,controls:controls.length,observed,referenceControls:controls,productionWrites:false},null,2));

async function browserProbe(modulePath){
 const {chromium}=require(modulePath),browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']}),records=[];
 const url='https://nalkkul.com/'+encodeURIComponent('적립식-투자-복리-시뮬레이터')+'/';
 const blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/i;
 async function context(options){const c=await browser.newContext(options);await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());return c;}
 function diagnostic(width,label,value,expected){a.deepEqual(value,expected,label);records.push({width,label,observed:value});}
 try{
  for(const width of[390,1440]){
   const c=await context({viewport:{width,height:900}}),p=await c.newPage();
   const response=await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});a.equal(response.status(),200);
   await p.waitForSelector('#tgCiResults.show');
   async function setUI(values={},flags={}){
    const all={tgCiInitial:'1000',tgCiMonthly:'0',tgCiRate:'0',tgCiYears:'2',tgCiDivRate:'0',tgCiTax:'0',...values};
    for(const[id,val]of Object.entries(all)){const el=p.locator('#'+id),type=await el.getAttribute('type');if(type==='range')await el.evaluate((el,v)=>{el.value=v;el.dispatchEvent(new Event('input',{bubbles:true}));},val);else if(id==='tgCiTax')await el.selectOption(val);else await el.fill(val);}
    for(const[id,val]of Object.entries({tgCiDivReinvest:true,tgCiCompareToggle:false,...flags}))if(await p.locator('#'+id).isChecked()!==val)await p.locator('label[for="'+id+'"]').click();
    await p.locator('#tgCiCalcBtn').click();await p.waitForTimeout(250);
   }
   await setUI({tgCiDivRate:'10'},{tgCiDivReinvest:false});
   diagnostic(width,'Paid10% dividend/zero growth/two years shows0 profit',await p.locator('#tgCiTotalProfit').innerText(),'+0원');
   diagnostic(width,'Paid dividend total remains initial1000manwon',await p.locator('#tgCiTotalAssetSub').innerText(),'(1,000만원)');
   await setUI({tgCiRate:'12',tgCiYears:'1',tgCiTax:'0.22'});
   diagnostic(width,'Below250manwon gain still shows tax',/세금: 28만원/.test(await p.locator('#tgCiAfterTaxSub').innerText()),true);
   await setUI({}, {tgCiCompareToggle:true});await p.locator('#tgCiCompB').fill('0');await p.locator('#tgCiCompC').fill('0');await p.locator('#tgCiCalcBtn').click();
   diagnostic(width,'Actual visible comparison rates0 are rendered as8/12',/ETF 적립 \(8%\)/.test(await p.locator('#tgCiCompareGrid').innerText())&&/자유 설정 \(12%\)/.test(await p.locator('#tgCiCompareGrid').innerText()),true);
   await setUI({tgCiMonthly:'-10',tgCiYears:'1'});
   diagnostic(width,'Native-invalid negative contribution nevertheless calculated',[await p.locator('#tgCiMonthly').evaluate(el=>el.validity.valid),await p.locator('#tgCiTotalPrincipal').innerText()],[false,'880만원']);
   await setUI({tgCiInitial:'',tgCiMonthly:'50',tgCiYears:'1'});
   diagnostic(width,'Blank initial treated as0',await p.locator('#tgCiTotalPrincipal').innerText(),'600만원');
   await setUI();const old=await p.locator('#tgCiTotalAssetSub').innerText();await p.locator('#tgCiInitial').fill('0');await p.locator('#tgCiCalcBtn').click();await p.waitForTimeout(250);
   diagnostic(width,'Both0 leave old result visible',await p.locator('#tgCiResults').isVisible()&&(await p.locator('#tgCiTotalAssetSub').innerText())===old,true);
   diagnostic(width,'Dividend switch cannot receive keyboard focus',await p.locator('#tgCiDivReinvest').evaluate(el=>{el.focus();return document.activeElement===el;}),false);
   diagnostic(width,'FAQ div lacks keyboard activation semantics',await p.locator('.tg-ci-faq-q').first().evaluate(el=>({tag:el.tagName,tab:el.tabIndex,role:el.getAttribute('role')})),{tag:'DIV',tab:-1,role:null});
   records.push({width,ordinaryGET:response.status(),metaRobots:await p.locator('meta[name="robots"]').getAttribute('content'),h1:await p.locator('h1').count(),toolOverflow:await p.locator('#tgCiApp').evaluate(el=>({width:el.clientWidth,scrollWidth:el.scrollWidth}))});
   await c.close();
  }
  const c=await context({javaScriptEnabled:false,viewport:{width:390,height:900}}),p=await c.newPage();await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});
  diagnostic('390 JS-off','Enabled dead button and no widget-local fallback',[await p.locator('#tgCiCalcBtn').isEnabled(),await p.locator('#tgCiApp noscript').count()],[true,0]);await c.close();
 }finally{await browser.close();}
 console.log(JSON.stringify({mode:'Before-change live diagnostic observations, NOT acceptance; fictitious input, no API/provider submission or ad interaction',browserDiagnostics:records.filter(x=>'label'in x).length,records},null,2));
}
if(process.argv[2])browserProbe(process.argv[2]).catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p = proc_open(['node', '-', ...array_slice($argv, 1)], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, dirname(__DIR__));
if (!is_resource($p)) exit(1);
fwrite($pipes[0], $code); fclose($pipes[0]); exit(proc_close($p));
