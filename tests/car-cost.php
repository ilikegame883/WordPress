<?php
/** php tests/car-cost.php — conditional cost-model arithmetic, no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{execFileSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/car-cost-compare.js');
let checks=0;const eq=(x,y,m)=>{checks++;a.deepEqual(x,y,m);},bad=(fn,m)=>{checks++;a.throws(fn,Error,m);};
const v={enabled:true,name:'가상 A',basis:'assumption',asOf:'2026-10-23',kind:'gasoline',price:'10000000',subsidy:'0',acquisition:'0',oneTime:'0',distance:'10000',efficiency:'10',energyPrice:'1000',insurance:'0',maintenance:'0',other:'0',taxMode:'fixed',annualTax:'200000',financeMode:'cash',resaleMode:'rates',firstRate:'20',laterRate:'10'};
const input=(patch={},n='5')=>({years:n,confirmed:true,vehicles:[{...v,...patch}]}),vehicle=(patch={},n='5')=>c.calculate(input(patch,n)).vehicles[0];
let r=vehicle();eq([r.annualFuel,r.totals.beforeResale,r.totals.resale,r.totals.net],['1000000','16000000','5248800','10751200'],'Published hypothetical A');
let b=vehicle({price:'12000000',kind:'electric',efficiency:'5',energyPrice:'200'});eq([b.annualFuel,b.totals.beforeResale,b.totals.resale,b.totals.net],['400000','15000000','6298560','8701440'],'Published hypothetical B');eq(BigInt(r.totals.net)-BigInt(b.totals.net),2049760n,'Published difference');
r=vehicle({distance:'0',efficiency:'unknown inactive',energyPrice:''});eq([r.annualFuel,r.efficiency,r.energyPrice],['0',null,null],'Explicit parked vehicle has zero energy, no invented efficiency/price');
r=vehicle({subsidy:'1000000',acquisition:'500000',oneTime:'100000',insurance:'300000',maintenance:'100000',other:'50000',financeMode:'quote',financeFee:'50000',financeYears:['200000'],resaleMode:'values',resaleYears:['8000000']},'1');
eq([r.initialCost,r.totals.beforeResale,r.totals.net,r.totals.monthlyRunning,r.totals.monthlyAllIn],['9650000','11500000','3500000','137500','291667'],'Quote interest/fees and initial costs, principal once');
eq(vehicle({kind:'electric'},'5').rows.map(x=>x.tax),['200000','200000','200000','200000','200000'],'No automatic EV/age treatment of a fixed tax assumption');
eq(vehicle({taxMode:'series',taxYears:['130000','140000']},'2').rows.map(x=>x.tax),['130000','140000'],'User annual tax series');
eq(vehicle({firstRate:'100',laterRate:'0'}).totals.resale,'0','Explicit100% write-down');
eq(vehicle({firstRate:'0',laterRate:'0'}).totals.resale,'10000000','Explicit0% preserved');
eq(vehicle({resaleMode:'values',resaleYears:['20000000']},'1').totals.net,'-8800000','Above-cost resale hypothesis retains signed cost, not an actual gain claim');
const base={...v,distance:'0',annualTax:'0',resaleMode:'values',resaleYears:['9000000','5000000','8000000','9000000']};
r=c.calculate({years:'4',confirmed:true,vehicles:[base,{...base,name:'가상 B',resaleYears:Array(4).fill('8000000')}]});
eq(r.pairs[0].rows.map(x=>[x.difference,x.relation]),[['-1000000','left'],['3000000','right'],['0','equal'],['-1000000','left']],'Annual samples change strict advantage, with tie');
eq([r.pairs[0].firstLeftLower,r.pairs[0].firstRightLower,r.pairs[0].equalYears,r.pairs[0].reversals.length,r.pairs[0].transitions.length],[1,2,[3],2,3],'First strict advantage, ties and reversals not permanent break-even');
r=c.calculate({years:'4',confirmed:true,vehicles:[base,{...base},{...base}]});eq(r.pairs.length,3,'Three vehicles produce all three pairs');eq(r.pairs.map(p=>[p.firstLeftLower,p.firstRightLower,p.equalYears]),[[null,null,[1,2,3,4]],[null,null,[1,2,3,4]],[null,null,[1,2,3,4]]],'Equal is not cheaper and no arbitrary winner');
eq(c.calculate({years:'1',confirmed:true,vehicles:[{enabled:false},{...v}]}).vehicles[0].id,'B','Inactive gaps retain actual slot');
eq(c.money('1,000,000'),1000000n,'Grouped won');eq(c.decimal('200.55','test',0n,100000n),20055n,'Exact hundredth price');eq(c.round(-5n,10n),-1n,'Negative half rounding');eq(c.round(5n,10n),1n,'Positive half rounding');
for(const k of ['price','subsidy','acquisition','oneTime','insurance','maintenance','other','annualTax'])for(const s of ['', '-1','1.5','1e6','1,23','abc','1000000000001'])bad(()=>vehicle({[k]:s}),'Reject '+k+'/'+s);
for(const s of ['', '-1','1e6','1,23','1000001'])bad(()=>vehicle({distance:s}),'Reject distance '+s);
for(const k of ['efficiency','energyPrice','firstRate','laterRate'])for(const s of ['', '-1','1e3','1,5','1.001','Infinity',null])bad(()=>vehicle({[k]:s}),'Reject decimal '+k+'/'+s);
for(const patch of [{price:'0'},{subsidy:'10000001'},{basis:'unknown'},{kind:'unknown'},{asOf:''},{asOf:'2026-02-30'},{asOf:'2025-02-29'},{asOf:'2999-12-31'},{name:1},{name:'x'.repeat(41)},{efficiency:'0'},{efficiency:'1000.01'},{energyPrice:'10000000.01'},{firstRate:'100.01'},{laterRate:'100.01'},{taxMode:'automatic'},{taxMode:'series',taxYears:['1']},{financeMode:'lease'},{financeMode:'quote',financeFee:'',financeYears:Array(5).fill('0')},{financeMode:'quote',financeFee:'0',financeYears:['0']},{resaleMode:'market'},{resaleMode:'values',resaleYears:['1']}])bad(()=>vehicle(patch),'Unsupported/conflicting condition '+JSON.stringify(patch));
for(const key of ['taxYears','financeYears','resaleYears']){
 const patch=key==='taxYears'?{taxMode:'series'}:key==='financeYears'?{financeMode:'quote',financeFee:'0'}:{resaleMode:'values'};
 for(const values of [null,Array(6).fill('0'),['0','0','','0','0'],['0','0','-1','0','0']])bad(()=>vehicle({...patch,[key]:values}),'Complete valid series '+key);
}
for(const years of ['', '0','11','2.9','1e1','01',1])bad(()=>c.calculate({...input(),years}),'Strict horizon '+years);
for(const patch of [{confirmed:false},{confirmed:'true'},{vehicles:[]},{vehicles:Array(4).fill(v)},{vehicles:[{enabled:false}]},{vehicles:[{...v,enabled:'true'}]}])bad(()=>c.calculate({...input(),...patch}),'Selection/confirmation '+JSON.stringify(patch));
for(const s of [null,1,[],{},'0,000','9007199254740993'])bad(()=>c.money(s),'Strict money '+JSON.stringify(s));
eq(c.date('2024-02-29','date','2026-10-23'),'2024-02-29','Actual leap date');bad(()=>c.date('2026-10-24','date','2026-10-23'),'Future relative to explicit KST cutoff');eq(c.date('2026-10-23','date','2026-10-23'),'2026-10-23','Known comparison date boundary');const saved=input();const before=JSON.stringify(saved);c.calculate(saved);eq(JSON.stringify(saved),before,'No mutation of input');
const cases=[];
for(let k=0;k<120;k++){
 const years=[1,2,5,10][k%4],vehicles=[];
 for(let i=0;i<1+k%3;i++){
  const price=['10000000','1','1000000000000'][(k+i)%3],n=BigInt(price),m=k+i;
  vehicles.push({...v,name:'가상 '+i,basis:m%2?'quote':'assumption',kind:['gasoline','diesel','hybrid','electric','lpg'][m%5],price,subsidy:[0n,n/2n,n][m%3].toString(),acquisition:['0','1','1000000000000'][m%3],oneTime:String(m*901),distance:['0','1','10000','1000000'][m%4],efficiency:['0.01','5.12','10','1000'][m%4],energyPrice:['0','200.55','1000','10000000'][Math.floor(m/3)%4],insurance:String(m*1001),maintenance:String(m*309),other:String(m*77),taxMode:m%2?'series':'fixed',annualTax:['0','130000','1000000000000'][m%3],taxYears:Array.from({length:years},(_,y)=>String((m+y)*2013)),financeMode:m%3?'quote':'cash',financeFee:String(m*501),financeYears:Array.from({length:years},(_,y)=>String(y%2?0:m*139+y)),resaleMode:m%2?'values':'rates',firstRate:['0','10.25','100'][m%3],laterRate:['0','20','100'][Math.floor(m/2)%3],resaleYears:Array.from({length:years},(_,y)=>(y%2?n/2n:1000000000000n).toString())});
 }cases.push({years:String(years),confirmed:true,vehicles});
}
const py=String.raw`
import sys,json
from fractions import Fraction as F
def rounded(q):
 sign=-1 if q<0 else 1;q=abs(q)+F(1,2);return sign*(q.numerator//q.denominator)
out=[]
for x in json.loads(sys.stdin.read()):
 years=int(x['years']);vehicles=[]
 for i,v in enumerate(x['vehicles']):
  price=int(v['price']);sub=int(v['subsidy']);acq=int(v['acquisition']);one=int(v['oneTime']);ins=int(v['insurance']);maint=int(v['maintenance']);other=int(v['other']);dist=int(v['distance'])
  fuel=rounded(F(dist)*F(v['energyPrice'])/F(v['efficiency'])) if dist else 0
  taxes=[int(v['annualTax'])]*years if v['taxMode']=='fixed' else list(map(int,v['taxYears']))
  fee=int(v['financeFee']) if v['financeMode']=='quote' else 0
  fin=list(map(int,v['financeYears'])) if v['financeMode']=='quote' else [0]*years
  if v['resaleMode']=='rates':
   resale=[];previous=price
   for y in range(years):
    previous=rounded(previous*(1-F(v['firstRate'] if y==0 else v['laterRate'])/100));resale.append(previous)
  else:resale=list(map(int,v['resaleYears']))
  initial=price-sub+acq+one+fee;rows=[]
  for y in range(years):
   running=fuel+taxes[y]+ins+maint+other;opc=(fuel+ins+maint+other)*(y+1)+sum(taxes[:y+1]);fc=sum(fin[:y+1]);gross=initial+opc+fc;net=gross-resale[y]
   vals=dict(fuel=fuel,tax=taxes[y],insurance=ins,maintenance=maint,other=other,finance=fin[y],operating=running,operatingCum=opc,financeCum=fc,resale=resale[y],beforeResale=gross,net=net)
   rows.append(dict(year=y+1,**{k:str(n) for k,n in vals.items()}))
  final=rows[-1];months=years*12
  t=dict(purchaseNet=price-sub,acquisition=acq,oneTime=one,financeFee=fee,fuel=fuel*years,tax=sum(taxes),insurance=ins*years,maintenance=maint*years,other=other*years,finance=sum(fin),resale=resale[-1],beforeResale=int(final['beforeResale']),net=int(final['net']),monthlyRunning=rounded(F(int(final['operatingCum']),months)),monthlyAllIn=rounded(F(int(final['net']),months)))
  vehicles.append(dict(id=chr(65+i),initialCost=str(initial),annualFuel=str(fuel),rows=rows,totals={k:str(n) for k,n in t.items()}))
 pairs=[]
 for i,left in enumerate(vehicles):
  for right in vehicles[i+1:]:
   rows=[];trans=[];rev=[];last=None
   for y,(l,r) in enumerate(zip(left['rows'],right['rows'])):
    diff=int(l['net'])-int(r['net']);rel='left' if diff<0 else 'right' if diff>0 else 'equal';row=dict(year=y+1,difference=str(diff),relation=rel)
    if rows and rel!=rows[-1]['relation']:trans.append(dict(fromYear=y,toYear=y+1,**{'from':rows[-1]['relation'],'to':rel}))
    if rel!='equal':
     if last and last['relation']!=rel:rev.append(dict(fromYear=last['year'],toYear=y+1,**{'from':last['relation'],'to':rel}))
     last=row
    rows.append(row)
   pairs.append(dict(left=left['id'],right=right['id'],rows=rows,firstLeftLower=next((r['year'] for r in rows if r['relation']=='left'),None),firstRightLower=next((r['year'] for r in rows if r['relation']=='right'),None),equalYears=[r['year'] for r in rows if r['relation']=='equal'],transitions=trans,reversals=rev,upfrontDifference=str(int(left['initialCost'])-int(right['initialCost']))))
 out.append(dict(vehicles=vehicles,pairs=pairs))
print(json.dumps(out))
`;
const expected=JSON.parse(execFileSync('python3',['-c',py],{input:JSON.stringify(cases),encoding:'utf8',maxBuffer:15000000}));let annualRows=0;
for(let k=0;k<cases.length;k++){
 const r=c.calculate(cases[k]);eq(r.vehicles.map(({id,initialCost,annualFuel,rows,totals})=>({id,initialCost,annualFuel,rows,totals})),expected[k].vehicles,'Independent complete schedules '+k);eq(r.pairs,expected[k].pairs,'Independent comparisons/reversals '+k);
 for(const v of r.vehicles)for(const row of v.rows){annualRows++;const n=Object.fromEntries(Object.entries(row).filter(([k])=>k!=='year').map(([k,n])=>[k,BigInt(n)]));eq(n.net+n.resale,n.beforeResale,'Sale conservation '+k+'/'+v.id+'/'+row.year);eq(n.beforeResale,BigInt(v.initialCost)+n.operatingCum+n.financeCum,'Cost ledger '+k+'/'+v.id+'/'+row.year);eq(n.operating,n.fuel+n.tax+n.insurance+n.maintenance+n.other,'Running categories '+k+'/'+v.id+'/'+row.year);eq(n.beforeResale>=0n&&n.financeCum>=0n,true,'No negative component expenses '+k+'/'+v.id+'/'+row.year);}
}
const extreme=vehicle({distance:'1000000',efficiency:'0.01',energyPrice:'10000000'},'10');eq(BigInt(extreme.totals.beforeResale)>BigInt(Number.MAX_SAFE_INTEGER),true,'Large amount exact beyond Number safety');
console.log(JSON.stringify({checks,independentCases:cases.length,annualRows,scope:'Conditional cost/quote-assumption model, not tax/market eligibility',dbOrApiWrites:false}));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
