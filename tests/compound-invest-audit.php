<?php
/** Historical diagnosis only. Before-change browser probe archived in99812587ce, not acceptance. */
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

// Old live selectors retired; before-change browser evidence archived in99812587ce.
JS;
$p = proc_open(['node', '-', ...array_slice($argv, 1)], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, dirname(__DIR__));
if (!is_resource($p)) exit(1);
fwrite($pipes[0], $code); fclose($pipes[0]); exit(proc_close($p));
