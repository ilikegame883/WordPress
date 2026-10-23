<?php
/** php tests/compound-invest.php — disclosed arithmetic, not tax/product eligibility. No DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict'; const a=require('node:assert/strict'),{execFileSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/compound-invest.js');
let checks=0;const eq=(x,y,m)=>{checks++;a.deepEqual(x,y,m);},bad=(fn,m)=>{checks++;a.throws(fn,Error,m);};
const x={initial:'10000000',monthly:'0',years:'2',growth:'0',dividendRate:'10',reinvest:false,timing:'end',compare:false,taxMode:'before'};
let s=c.calculate(x).scenarios[0].final;
eq([s.portfolio,s.cash,s.grossDividend,s.profit,s.wealthAfterSale],['10000000','2000000','2000000','2000000','12000000'],'Cash distribution retained in total wealth/profit');
s=c.calculate({...x,reinvest:true}).scenarios[0].final;eq([s.portfolio,s.cash,s.reinvested,s.wealthAfterSale],['12100000','0','2100000','12100000'],'Annual-end reinvestments');
const tax={taxMode:'custom',taxConfirmed:true,dividendTaxRate:'15.4',gainTaxRate:'22',deduction:'0'};
s=c.calculate({...x,...tax,reinvest:true}).scenarios[0].final;eq([s.portfolio,s.grossDividend,s.dividendTax,s.reinvested,s.costBasis,s.priceChange,s.terminalTax],['11763572','2084600','321028','1763572','11763572','0','0'],'Net reinvestment and cost basis exclude double taxation of the same distribution');
s=c.calculate({...x,...tax}).scenarios[0].final;eq([s.cash,s.dividendTax,s.wealthAfterSale],['1692000','308000','11692000'],'Nonreinvested net cash ledger');
s=c.calculate({...x,...tax,dividendTaxRate:'100',gainTaxRate:'100',reinvest:true}).scenarios[0].final;eq([s.portfolio,s.cash,s.profit],['10000000','0','0'],'Full distribution deduction never reinvests gross dividend');
const gain={...x,...tax,growth:'12',dividendRate:'0',years:'1',deduction:'2500000'};
s=c.calculate(gain).scenarios[0].final;eq([s.taxableGain,s.terminalTax],['0','0'],'User deduction exceeds positive price gain: no charge');
const pg=BigInt(s.priceChange);for(const [delta,base,charge] of [[-100n,'100','22'],[0n,'0','0'],[100n,'0','0']]){s=c.calculate({...gain,deduction:String(pg+delta)}).scenarios[0].final;eq([s.taxableGain,s.terminalTax],[base,charge],'Deduction below/at/above entire model gain');}
const zero={...x,initial:'0',monthly:'0'};eq(c.calculate(zero).scenarios[0].final.wealthAfterSale,'0','Explicit zero asset is a valid new result');
const compare=c.calculate({...x,compare:true,growth:'invalid unused',growthA:'0',growthB:'0',growthC:'0'});eq(compare.scenarios.map(s=>[s.growthBps,s.final.wealthAfterSale]),[[0,'12000000'],[0,'12000000'],[0,'12000000']],'All comparison zero assumptions retained, no product defaults');
eq(c.calculate({...x,growth:'-99',dividendRate:'0'}).scenarios[0].final.profit.startsWith('-'),true,'Loss is signed, never profit-clamped');
const contribution={...x,initial:'0',monthly:'500000',growth:'12',dividendRate:'0',years:'1'};
eq(BigInt(c.calculate({...contribution,timing:'start'}).scenarios[0].final.portfolio)>BigInt(c.calculate(contribution).scenarios[0].final.portfolio),true,'Positive growth: month-start deposits grow longer');
eq(BigInt(c.calculate({...contribution,growth:'-12',timing:'start'}).scenarios[0].final.portfolio)<BigInt(c.calculate({...contribution,growth:'-12'}).scenarios[0].final.portfolio),true,'Negative growth: month-start deposits lose longer');
eq(c.money('1,000,000'),1000000n,'Valid grouped won');eq(c.money(' 0 '),0n,'Explicit0 trimmed');eq(c.rate('-0.01','test',-9900,3000),-1,'Hundredth percent parsed to exact basis points');
for(const [n,d,v] of [[5n,10n,1n],[-5n,10n,-1n],[4n,10n,0n],[-4n,10n,0n]])eq(c.round(n,d),v,'Symmetric half-away-from-zero rounding');
for(const key of ['initial','monthly'])for(const v of ['', '-1','1.5','1e6','1,23','01','abc','Infinity','1000000000001'])bad(()=>c.calculate({...x,[key]:v}),'Reject '+key+'/'+v);
for(const v of [null,0,[],{},'0,000','9007199254740993'])bad(()=>c.money(v),'Strict money type/full string '+JSON.stringify(v));
for(const key of ['growth','dividendRate'])for(const v of ['','1e2','NaN','1,5','1.001','+1','abc',null])bad(()=>c.calculate({...x,[key]:v}),'Reject rate '+key+'/'+v);
for(const v of ['','0','41','2.9','1e1','01',2])bad(()=>c.calculate({...x,years:v}),'Reject years '+v);
for(const patch of [{growth:'-99.01'},{growth:'30.01'},{dividendRate:'-0.01'},{dividendRate:'10.01'},{reinvest:'false'},{compare:1},{timing:'unknown'},{taxMode:'isa'},{taxMode:'pension'},{taxMode:'overseas'},{...tax,taxConfirmed:false},{...tax,dividendTaxRate:'100.01'},{...tax,gainTaxRate:'-0.01'},{...tax,deduction:''},{...tax,deduction:'1000000000001'},{compare:true,growthA:'0',growthB:'',growthC:'12'},{compare:true,growthA:'0',growthB:'31',growthC:'12'}])bad(()=>c.calculate({...x,...patch}),'Reject unsupported assumptions '+JSON.stringify(patch));
eq(c.calculate({...x,dividendTaxRate:'junk',gainTaxRate:'junk',deduction:'junk',taxConfirmed:false}).taxMode,'before','Inactive tax assumptions not silently applied');
const saved=JSON.stringify(x);c.calculate(x);eq(JSON.stringify(x),saved,'Pure calculator does not change inputs');
const cases=[];for(let k=0;k<120;k++)cases.push({...x,initial:['0','1','10000000','1000000000000'][k%4],monthly:['0','1','500000','1000000000000'][Math.floor(k/4)%4],years:['1','2','5','10','40'][Math.floor(k/3)%5],growth:['-99','-12.34','0','0.01','8','30'][k%6],dividendRate:['0','1.5','10'][Math.floor(k/2)%3],reinvest:k%2===0,timing:k%3===0?'start':'end',compare:k%5===0,growthA:'0',growthB:'-99',growthC:'30',taxMode:k%3===0?'before':'custom',taxConfirmed:true,dividendTaxRate:['0','15.4','100'][Math.floor(k/5)%3],gainTaxRate:['0','22','100'][Math.floor(k/7)%3],deduction:['0','2500000','1000000000000'][Math.floor(k/11)%3]});
const py=String.raw`
import sys,json
from fractions import Fraction as F
def rounded(q):
 sign=-1 if q<0 else 1
 q=abs(q)+F(1,2)
 return sign*(q.numerator//q.denominator)
def bp(s): return int(F(s)*100)
out=[]
for x in json.loads(sys.argv[1]):
 init=int(x['initial']); monthly=int(x['monthly']); years=int(x['years']); divbp=bp(x['dividendRate']); custom=x['taxMode']=='custom'
 dt=bp(x['dividendTaxRate']) if custom else 0; gt=bp(x['gainTaxRate']) if custom else 0; ded=int(x['deduction']) if custom else 0
 scenarios=[]
 for name in (['A','B','C'] if x['compare'] else ['single']):
  gb=bp(x['growth'+name] if x['compare'] else x['growth']); portfolio=init; paid=0; distributions=0; withheld=0; reinvested=0; changes=0; rows=[]
  for y in range(1,years+1):
   for m in range(12):
    if x['timing']=='start': portfolio+=monthly
    change=rounded(F(portfolio*gb,120000));portfolio+=change;changes+=change
    if x['timing']=='end': portfolio+=monthly
   principal=init+monthly*12*y; dividend=rounded(F(portfolio*divbp,10000)); tax=rounded(F(dividend*dt,10000));net=dividend-tax
   distributions+=dividend;withheld+=tax
   if x['reinvest']:portfolio+=net;reinvested+=net
   else:paid+=net
   basis=principal+reinvested; before=portfolio+paid;base=max(portfolio-basis-ded,0) if custom else 0;terminal=rounded(F(base*gt,10000));after=before-terminal
   row=dict(principal=principal,portfolio=portfolio,cash=paid,grossDividend=distributions,dividendTax=withheld,reinvested=reinvested,priceChange=changes,costBasis=basis,wealthBeforeSale=before,taxableGain=base,terminalTax=terminal,wealthAfterSale=after,profit=after-principal,totalDeductions=withheld+terminal)
   rows.append(dict(year=y,**{k:str(v) for k,v in row.items()}))
  scenarios.append(dict(name=name,growthBps=gb,rows=rows,final=rows[-1]))
 out.append(scenarios)
print(json.dumps(out))
`;
// Names are presentation only; compare the complete numerical schedule and every final field.
const expected=JSON.parse(execFileSync('python3',['-c',py,JSON.stringify(cases)],{encoding:'utf8',maxBuffer:15000000}));let rowsChecked=0;
for(let n=0;n<cases.length;n++){
 const r=c.calculate(cases[n]);eq(r.scenarios.map(({name,...numeric})=>numeric),expected[n].map(({name,...numeric})=>numeric),'Independent Fraction full schedules '+n);
 for(const scenario of r.scenarios)for(const row of scenario.rows){rowsChecked++;const v=Object.fromEntries(Object.entries(row).filter(([k])=>k!=='year').map(([k,v])=>[k,BigInt(v)]));
  eq(v.portfolio,v.principal+v.reinvested+v.priceChange,'Portfolio ledger '+n+'/'+scenario.name+'/'+row.year);
  eq(v.cash+v.reinvested,v.grossDividend-v.dividendTax,'Distribution conservation '+n+'/'+scenario.name+'/'+row.year);
  eq(v.wealthBeforeSale,v.portfolio+v.cash,'Cash included in wealth '+n+'/'+scenario.name+'/'+row.year);
  eq(v.wealthAfterSale,v.wealthBeforeSale-v.terminalTax,'Terminal deduction once '+n+'/'+scenario.name+'/'+row.year);
  eq(v.profit,v.priceChange+v.grossDividend-v.totalDeductions,'Profit conservation '+n+'/'+scenario.name+'/'+row.year);
  eq(v.terminalTax<=v.portfolio&&v.portfolio>=0n&&v.cash>=0n,true,'No impossible negative balances '+n+'/'+scenario.name+'/'+row.year);
 }
}
const extreme=c.calculate({...x,initial:'1000000000000',monthly:'1000000000000',growth:'30',years:'40',reinvest:true,...tax,dividendTaxRate:'0',gainTaxRate:'0'}).scenarios[0].final;
eq(BigInt(extreme.wealthAfterSale)>BigInt(Number.MAX_SAFE_INTEGER),true,'Large result stays exact string/BigInt beyond Number range');
console.log(JSON.stringify({checks,independentSchedules:cases.length,rowsChecked,scope:'Disclosed rounded cash-flow and user tax-assumption arithmetic, not current-law/product eligibility',dbOrApiWrites:false}));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
