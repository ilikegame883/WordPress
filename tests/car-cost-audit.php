<?php
/** Historical diagnostics only; old browser probe archived in b6a86cc78f, not acceptance. */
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
// Legacy live probe retired; see b6a86cc78f for before-change observations.
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
