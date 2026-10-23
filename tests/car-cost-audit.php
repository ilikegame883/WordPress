<?php
/** php tests/car-cost-audit.php [playwright-module-path] — pinned diagnosis, NOT acceptance. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),vm=require('node:vm'),{execFileSync}=require('node:child_process');
const revision='a204e5de0e',source=execFileSync('git',['show',revision+':wp-content/mu-plugins/car-cost-compare.php'],{encoding:'utf8'});
let script=source.match(/<script>([\s\S]*?)<\/script>/)[1],last=script.lastIndexOf('})();');a.ok(last>0);
const nodes=new Map(),alerts=[];
function node(id){if(!nodes.has(id))nodes.set(id,{id,tagName:id.includes('_type_')?'SELECT':'INPUT',value:'',innerHTML:'',textContent:'',style:{},classList:{add(){},remove(){}},events:{},addEventListener(t,f){this.events[t]=f;},scrollIntoView(){}});return nodes.get(id);}
const ctx={document:{readyState:'loading',addEventListener(){},getElementById:node,createElement(){return{textContent:'',get innerHTML(){return this.textContent.replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;');}};}},window:{},alert:m=>alerts.push(m)};
script=script.slice(0,last)+'globalThis.audit={calcTax,calcResidual,calculate,gn,findBreakEven};const realRender=renderResults;renderResults=function(v,y){globalThis.captured={vehicles:v,years:y};return realRender(v,y);};'+script.slice(last);
vm.runInNewContext(script,ctx);
const observations=[],controls=[],equal=(value,expected,label)=>{a.deepEqual(value,expected,label);observations.push({label,observed:value});},near=(v,w,label)=>{a.ok(Math.abs(v-w)<1e-8,label);controls.push({label,observed:v});};
function run(changes={},years='1',second=null){for(let i=0;i<3;i++)for(const[k,v]of Object.entries({name:'',type:'gasoline',price:'',subsidy:'0',eff:'10',dist:'10000',fprice:'1000',cc:'1000',ins:'0',maint:'0',other:'0',...(i===0?{name:'가상 A',price:'1000',...changes}:i===1&&second?{name:'가상 B',price:'1000',...second}:{})}))node('ccc_'+k+'_'+i).value=String(v);node('tgCccYears').value=years;ctx.audit.calculate();return ctx.captured.vehicles;}
let v=run()[0];near(v.annualFuel,100,'Ordinary literal10000km /10km-per-litre *1000won =1Mwon');near(v.totalCost,310.4,'One-year conditional arithmetic matches given no-extra-cost model');near(ctx.audit.calcResidual(1000,5),495.4752,'Independent product of declared depreciation factors, not market validation');
v=run({dist:'0'})[0];equal([v.dist,v.annualFuel],[15000,150],'Explicit zero distance becomes15000km and positive fuel cost');
v=run({eff:'0'})[0];equal([v.eff,v.dist,v.annualFuel],[0,10000,0],'Positive distance/zero efficiency silently yields free fuel');
v=run({eff:''})[0];equal(v.annualFuel,0,'Missing efficiency silently yields free fuel');
v=run({dist:'-10000'})[0];equal(v.annualFuel,-100,'Negative distance creates negative fuel cost');
v=run({fprice:'-1000'})[0];equal(v.annualFuel,-100,'Negative fuel price creates negative fuel cost');
v=run({ins:'-100'})[0];equal(v.totalIns,-100,'Negative insurance reduces total cost');
v=run({price:'-1000'})[0];equal([v.price,v.netPrice,v.residual],[-1000,0,-800],'Negative purchase accepted/clamped only in one place');
v=run({price:'1000',subsidy:'2000',type:'electric',fprice:'0'})[0];equal([v.netPrice,v.subsidy,v.totalCost],[0,2000,-787],'Grant above price silently clamped to free purchase while positive resale remains');
v=run({cc:''})[0];equal(v.totalTax,0,'Unknown combustion-car displacement silently becomes zero annual tax');
equal(ctx.audit.calcTax('electric',0,3),12.35,'Fixed13-manwon EV base receives third-year5% reduction too');
const evTaxes=[1,2,3,4,5].map(y=>ctx.audit.calcTax('electric',0,y));equal(evTaxes.reduce((x,y)=>x+y,0),61.1,'Observed5-year EV reduction sum, not a correctness reference');
node('probe').value='100junk';equal(ctx.audit.gn('probe'),100,'Isolated parser accepts a numeric prefix (not claimed as type=number UI input)');
run();const old=node('tgCccSummary').innerHTML;node('ccc_price_0').value='2000';equal(node('tgCccResults').style.display==='block'&&node('tgCccSummary').innerHTML===old,true,'Dependent edit leaves old visible result without pinned input conditions');
run();for(let i=0;i<3;i++){node('ccc_name_'+i).value='';node('ccc_price_'+i).value='';}ctx.audit.calculate();equal(alerts.length>0&&node('tgCccResults').style.display==='block',true,'No vehicles alert does not clear preceding result');
const pair=run({type:'electric',price:'2000',subsidy:'1000',fprice:'0',other:'100'},'5',{fprice:'0'});const ev=pair[0],ice=pair[1];equal(ctx.audit.findBreakEven(ev,ice)===1&&ev.totalCost>ice.totalCost,true,'First-year crossover reported though EV is more expensive at5-year selected horizon');
observations.at(-1).qualifiedAmounts={assumptions:'Fictitious fixed old-model input, no quote/approved grant or claim of actual taxes.',evFiveYearCost:ev.totalCost,iceFiveYearCost:ice.totalCost};
equal(source.includes("sv('ccc_subsidy_'+i, 680);"),true,'Selecting electric overwrites subsidy with unexplained680-manwon assumption');
equal(source.includes('취득세')||source.includes('취·등록세'),false,'No explicit acquisition-tax implementation despite page-body promise (generic other cost is not automatic tax)');
equal(/ccc_(?:residual|depreciation)_/.test(source),false,'No editable residual/depreciation input despite page-body promise');
console.log(JSON.stringify({mode:'Pinned implementation diagnostics, NOT correctness acceptance or full tax certification',revision,observations:observations.length,referenceControls:controls.length,details:observations,controls,productionWrites:false},null,2));
async function browserProbe(modulePath){
 const {chromium}=require(modulePath),browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']}),records=[],blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
 const url='https://nalkkul.com/'+encodeURIComponent('자동차-총비용-비교-계산기')+'/';
 const observe=(width,label,value,expected)=>{a.deepEqual(value,expected,label);records.push({width,label,observed:value});};
 async function context(opts){const c=await browser.newContext(opts);await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue());return c;}
 try{
  for(const width of[390,1440]){
   const c=await context({viewport:{width,height:980}}),p=await c.newPage(),tx=[];let watch=false;
   p.on('request',r=>{if(watch&&!blocked.test(r.url())&&(r.method()==='POST'||/admin-ajax|ccc_price|ccc_dist|ev\.or\.kr|opinet/.test(r.url()+(r.postData()||''))))tx.push(r.url().split('?')[0]);});
   const response=await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});a.equal(response.status(),200);await p.waitForSelector('#ccc_price_0');watch=true;
   const app=p.locator('#tgCcc'),f=(k,i=0)=>p.locator('#ccc_'+k+'_'+i),summary=p.locator('#tgCccSummary'),results=p.locator('#tgCccResults'),click=()=>p.locator('#tgCccCalcBtn').click();
   async function fill(changes={},years='1'){
    await p.locator('#tgCccResetBtn').click();
    await p.locator('#tgCccYears').evaluate((el,value)=>{el.value=value;el.dispatchEvent(new Event('input',{bubbles:true}));},years);
    const values={name:'가상 A',price:'1000',eff:'10',dist:'10000',fprice:'1000',cc:'1000',ins:'0',maint:'0',other:'0',...changes};
    for(const[k,v]of Object.entries(values))await f(k).fill(v);
   }
   const cost=label=>summary.locator('tr').filter({has: p.locator('td:first-child',{hasText:label})}).locator('td').last();
   await fill({dist:'0'});await click();observe(width,'Zero km shown with positive150-manwon fuel',await cost('연료비').innerText(),'150만원');
   await fill({eff:'0'});await click();observe(width,'Zero efficiency accepted as free fuel',await cost('연료비').innerText(),'0만원');
   await fill({eff:''});await click();observe(width,'Blank efficiency accepted as free fuel',await cost('연료비').innerText(),'0만원');
   await fill({fprice:'-1000'});await click();observe(width,'Negative fuel price displayed as negative expense',await cost('연료비').innerText(),'-100만원');
   await fill({cc:''});await click();observe(width,'Blank displacement displayed as zero tax',await cost('자동차세').innerText(),'0만원');
   await fill();await click();const old=await summary.innerText();await f('price').fill('2000');observe(width,'Edited price leaves old visible totals',await results.isVisible()&&(await summary.innerText())===old,true);
   const dialogs=[];p.on('dialog',async d=>{dialogs.push(d.message());await d.dismiss();});await f('name').fill('');await f('price').fill('');await click();observe(width,'No vehicles alert still leaves prior totals',dialogs.length>0&&await results.isVisible()&&(await summary.innerText())===old,true);
   await fill();await f('type').selectOption('electric');observe(width,'Electric type injects680 grant',await f('subsidy').inputValue(),'680');
   for(const[k,v]of Object.entries({price:'1000',subsidy:'2000',eff:'10',dist:'10000',fprice:'0',ins:'0',maint:'0',other:'0'}))await f(k).fill(v);await click();observe(width,'Grant above full purchase accepted as negative cost',await summary.locator('.tg-ccc-total-row td').last().innerText(),'-787만원');
   await fill({},'5');await f('type').selectOption('electric');for(const[k,v]of Object.entries({price:'1000',subsidy:'0',eff:'10',dist:'10000',fprice:'0',ins:'0',maint:'0',other:'0'}))await f(k).fill(v);await click();observe(width,'Five-year EV tax visibly rounded from61.1',await cost('자동차세').innerText(),'61만원');
   observe(width,'Vehicle price label is not programmatically associated',await f('price').evaluate(el=>el.labels.length),0);
   observe(width,'No actual residual/acquisition/financing controls',await app.locator('input[id*="residual"],input[id*="deprec"],input[id*="acquis"],input[id*="loan"]').count(),0);
   observe(width,'No calculator input/API transmission',tx.length,0);
   records.push({width,status:response.status(),h1:await p.locator('h1').count(),metaRobots:await p.locator('meta[name="robots"]').getAttribute('content'),overflow:await app.evaluate(el=>({client:el.clientWidth,scroll:el.scrollWidth})),currentScenario:'One EV, five years; not all chart modes audited'});
   await c.close();
  }
  const c=await context({javaScriptEnabled:false,viewport:{width:390,height:980}}),p=await c.newPage();await p.goto(url,{waitUntil:'domcontentloaded',timeout:45000});observe('390 JS-off','Enabled dead calculation, empty panel and no widget-local fallback',[await p.locator('#tgCccCalcBtn').isEnabled(),await p.locator('#ccc_price_0').count(),await p.locator('#tgCcc noscript').count()],[true,0,0]);await c.close();
 }finally{await browser.close();}
 console.log(JSON.stringify({mode:'Before-change public observations, NOT acceptance. Hypothetical data; no fixtures/API/provider submission/ad interaction',liveObservations:records.filter(r=>'label'in r).length,records},null,2));
}
if(process.argv[2])browserProbe(process.argv[2]).catch(e=>{console.error(e.stack);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
