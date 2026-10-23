<?php
/** php tests/jeonse-comparison.php — conditional arithmetic/strict input/Fraction checks; no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{execFileSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/jeonse-comparison.js');let checks=0;const eq=(x,y,m)=>{checks++;a.deepEqual(x,y,m);},bad=(fn,m)=>{checks++;a.throws(fn,Error,m);};
const x={scope:'single',confirmed:true,lienBasis:'registered',asOf:'2026-10-23',deposit:'300000000',reference:'500000000',mortgage:'100000000',otherDeposits:'0',otherPrior:'0',cost:'10000000',saleA:'500000000',saleB:'400000000'};
let r=c.calculate(x);eq([r.prior,r.deductions,r.depositPercent,r.totalPercent],[100000000,110000000,'60.00%','80.00%'],'Literal lien/cost, no1.2 multiplier');eq([r.a.raw,r.a.applied,r.a.shortfall,r.a.excess],[390000000,300000000,0,90000000],'Hypothetical A');eq([r.b.raw,r.b.applied,r.b.shortfall,r.b.appliedPercent,r.shortfallDifference],[290000000,290000000,10000000,'96.66%',10000000],'Hypothetical B and truncated fraction');eq(c.calculate({...x,saleB:'600000000'}).shortfallDifference,0,'Increasing assumption not rejected as legal price limit');eq(c.calculate({...x,saleA:'400000000',saleB:'500000000'}).shortfallDifference,-10000000,'Signed B-A difference');eq(c.calculate({...x,saleB:x.saleA}).shortfallDifference,0,'Equal scenarios allowed');
eq(c.calculate({...x,saleA:'0',cost:'20000000'}).a.raw,-120000000,'Negative raw remainder preserved');eq(c.calculate({...x,saleA:'0'}).a.shortfall,300000000,'Zero disposal assumption not unknown input');eq(c.calculate({...x,deposit:'1000000000',reference:'1'}).depositPercent,'100000000000.00%','No arbitrary3x deposit block or finite-number overflow');eq(c.money('1,000,000'),1000000n,'Grouped won');eq(c.money(' 0 '),0n,'Explicit0');eq(c.money('1000000000000'),1000000000000n,'Per-field ceiling');eq(c.percent(1n,3n),'33.33%','Percent floor, not safe threshold');
for(const key of['deposit','reference','mortgage','otherDeposits','otherPrior','cost','saleA','saleB'])for(const v of['','-1000','1.5','1e6','1,23','abc','1000000000001'])bad(()=>c.calculate({...x,[key]:v}),'Reject '+key+'/'+v);
for(const v of[null,0,[],{},'01','0,000','9007199254740993','Infinity','NaN'])bad(()=>c.money(v),'Strict entire string '+JSON.stringify(v));
for(const change of[{scope:'unknown'},{scope:'other'},{confirmed:false},{confirmed:'true'},{lienBasis:'balance'},{lienBasis:'unknown'},{deposit:'0'},{reference:'0'},{asOf:''},{asOf:'2026-02-30'},{asOf:'2025-02-29'},{asOf:'2026-10-24'},{asOf:'1899-12-31'},{asOf:'2026-1-01'}])bad(()=>c.calculate({...x,...change}),'Scope/date gate '+JSON.stringify(change));
eq(c.date('2024-02-29'),'2024-02-29','Actual leap date');eq(c.calculate({...x,mortgage:'0',cost:'0'}).a.applied,300000000,'Explicit0 not assumed missing');
const extreme={...x,...Object.fromEntries(['deposit','reference','mortgage','otherDeposits','otherPrior','cost','saleA','saleB'].map(k=>[k,'1000000000000']))};r=c.calculate(extreme);eq([r.total,r.deductions,r.a.raw,r.a.shortfall],[4000000000000,4000000000000,-3000000000000,1000000000000],'Exact aggregate bound');eq(['grade','risk','hugEligible','probability','recoveryForecast'].filter(k=>k in r),[],'No invented legal/risk/guarantee fields');
const cases=[];for(let k=0;k<180;k++)cases.push({...x,deposit:String([1,300000000,1000000000000][k%3]),reference:String([3,500000000,1000000000000][Math.floor(k/3)%3]),mortgage:String([0,100000001,999999999999][Math.floor(k/9)%3]),otherDeposits:String(k*1234567),otherPrior:String(k*76543),cost:String([0,1,10000003][Math.floor(k/27)%3]),saleA:String([0,400000007,1000000000000][Math.floor(k/7)%3]),saleB:String([0,500000011,999999999999][Math.floor(k/11)%3])});
const py=String.raw`
import sys,json
from fractions import Fraction as F
def percent(n,d):
 v=int(F(n,d)*10000)
 return str(v//100)+'.'+str(v%100).zfill(2)+'%'
out=[]
for x in json.loads(sys.argv[1]):
 v={k:int(x[k]) for k in ['deposit','reference','mortgage','otherDeposits','otherPrior','cost','saleA','saleB']};prior=sum(v[k] for k in ['mortgage','otherDeposits','otherPrior']);ded=prior+v['cost'];rows=[]
 for label,price in [('A',v['saleA']),('B',v['saleB'])]:
  raw=price-ded;res=max(raw,0);used=min(v['deposit'],res);rows.append(dict(label=label,price=price,pricePercent=percent(price,v['reference']),deductions=ded,raw=raw,residual=res,applied=used,shortfall=v['deposit']-used,excess=max(res-v['deposit'],0),appliedPercent=percent(used,v['deposit'])))
 out.append(dict(asOf=x['asOf'],reviewed='2026-10-23',**v,prior=prior,total=v['deposit']+prior,deductions=ded,depositPercent=percent(v['deposit'],v['reference']),totalPercent=percent(v['deposit']+prior,v['reference']),a=rows[0],b=rows[1],shortfallDifference=rows[1]['shortfall']-rows[0]['shortfall']))
print(json.dumps(out))
`;
const o=JSON.parse(execFileSync('python3',['-c',py,JSON.stringify(cases)],{encoding:'utf8',maxBuffer:2000000}));cases.forEach((x,n)=>{const r=c.calculate(x);eq(r,o[n],'Independent whole model Fraction '+n);for(const t of[r.a,r.b]){eq(t.applied+t.shortfall,r.deposit,'Deposit conservation '+n+'/'+t.label);eq(t.applied+t.excess,t.residual,'Remainder conservation '+n+'/'+t.label);}});
console.log(`${checks} jeonse comparison assertions passed; ${cases.length} independent Fraction scenarios +720 conservation assertions; no DB/API or legal grading.`);
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
