<?php
/** php tests/year-end-tax-audit.php — reproduce legacy defects, NOT acceptance tests. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';
const {execFileSync}=require('node:child_process'),vm=require('node:vm'),assert=require('node:assert/strict');
// Historical evidence stays reproducible after the live plugin is corrected.
const source=execFileSync('git',['show','0ccbfdc857:wp-content/mu-plugins/year-end-tax.php'],{encoding:'utf8'});
assert.match(source,/Version: 1\.0\.0/,'Legacy-only audit; replace this reproducer when implementation changes');
const script=source.match(/<script>\s*([\s\S]*?)<\/script>/)[1];
const fields=['Salary','Prepaid','Dependents','Children','Elderly','NPS','Health','Employ','Credit','Debit','Market','Transit','Housing','MedSelf','MedEld','MedOther','EduSelf','EduChild','Donation','Insurance','Rent','Pension'];
let defects=[];
function legacy(overrides={}){
 const elements={};function el(id){return elements[id]??=( {value:'0',innerHTML:'',classList:{add(){},remove(){},toggle(){}},offsetTop:0,getAttribute(){return '1';}});}
 fields.forEach(k=>el('tgYet'+k));el('tgYetSalary').value='50000000';el('tgYetDependents').value='1';for(const[k,v]of Object.entries(overrides))el('tgYet'+k).value=v;
const groups=Array.from({length:3},(_,i)=>el('group'+i));
 const context={document:{getElementById:el,querySelector:()=>el('progress'),querySelectorAll:()=>groups},scrollTo(){},alert:message=>{throw Error('Unexpected alert: '+message);}};context.window=context;
 const exposed=script.replace('window.tgYetCalculate = function(){','window.auditFunctions = {calcEarnedIncomeDeduction,calcCardDeduction,calcIncomeTax,calcEarnedIncomeTaxCredit,estimatePrepaidTax}; window.tgYetCalculate = function(){');
 assert.notEqual(exposed,script,'Extract actual deployed functions without reimplementing them');vm.runInNewContext(exposed,context,{timeout:1000});
 context.window.tgYetCalculate();
 function amount(label){const rows=[...el('tgYetBreakdown').innerHTML.matchAll(/<tr[^>]*><th>([\s\S]*?)<\/th><td>([\s\S]*?)<\/td><\/tr>/g)];const row=rows.find(r=>r[1].replace(/&nbsp;/g,'').trim().replace(/^-\s*/,'')===label);assert.ok(row,'Rendered row '+label);return Number(row[2].replace(/[^0-9.-]/g,''));}
 return{elements,window:context.window,amount,f:context.window.auditFunctions};
}
const zero=legacy({Prepaid:'0',NPS:'0',Health:'0',Employ:'0'});
const observedPaid=zero.amount('기납부세액');assert.ok(observedPaid>0);defects.push({id:'explicit-prepaid-zero-overwritten',observed:observedPaid,expected:0});
const insurance=Math.abs(zero.amount('4대보험 공제'));assert.equal(insurance,4472500);defects.push({id:'explicit-insurance-zero-overwritten',observed:insurance,expected:0});
const eid=zero.f.calcEarnedIncomeDeduction(1000000000);assert.equal(eid,32750000);defects.push({id:'earned-deduction-exceeds-stated-cap',observed:eid,expected:20000000});
const eitc=zero.f.calcEarnedIncomeTaxCredit(10000000,200000000);assert.equal(eitc,500000);defects.push({id:'high-salary-earned-credit-limit',observed:eitc,expected:200000});
const transition=zero.f.calcEarnedIncomeTaxCredit(10000000,34000000);assert.equal(transition,660000);defects.push({id:'earned-credit-transition',observed:transition,expected:732000});
const transit=zero.f.calcCardDeduction(40000000,10000000,0,0,1000000);assert.equal(transit,800000);defects.push({id:'2025-transit-80-not-40-percent',observed:transit,expected:400000});
const child=legacy({Dependents:'2',Children:'1',Prepaid:'1000000'}).amount('자녀세액공제 (1명)');
assert.equal(child,-150000);defects.push({id:'2025-one-qualifying-child',observed:Math.abs(child),expected:250000});
const pension=legacy({Pension:'9000000',Prepaid:'1000000'}).amount('연금저축/IRP 세액공제');assert.equal(pension,-1485000);defects.push({id:'pension-national-local-tax-mixed',observed:Math.abs(pension),expected:1350000});
const fraction=legacy({Dependents:'1.5',Prepaid:'1000000'});assert.equal(fraction.amount('인적공제 (1.5인 x 150만)'),-2250000);defects.push({id:'fractional-dependent-count-accepted',observed:1.5,expected:'reject'});
const negative=legacy({Credit:'-1000',Prepaid:'1000000'});assert.ok(negative.elements.tgYetResultSummary.innerHTML.includes('예상'));defects.push({id:'negative-spending-accepted',observed:-1000,expected:'reject'});
const inconsistent=legacy({Dependents:'1',Children:'1',Prepaid:'1000000'});assert.equal(inconsistent.amount('자녀세액공제 (1명)'),-150000);defects.push({id:'child-count-not-checked-against-basic-dependents',observed:'self-only basic deduction plus child credit',expected:'check eligible count/scope'});
zero.window.tgYetReset();assert.equal(zero.elements.tgYetSalary.value,'50000000');assert.notEqual(zero.elements.tgYetResultSummary.innerHTML,'');
console.log(JSON.stringify({mode:'Historical0ccbfdc857 legacy defects reproduced; NOT current-code/acceptance tests',defects,resetObservation:'Back-to-edit retains values/result DOM; not counted as a tax defect or a clear button',productionWrites:false,apiRequests:false},null,2));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
