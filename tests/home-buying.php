<?php
/** php tests/home-buying.php — independent conditional ledger/schedule/score acceptance, no API/DB. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{spawnSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/home-buying-sim.js');
let checks=0;const eq=(v,e,label)=>{a.deepEqual(v,e,label);checks++;};
const base={basis:'assumption',asOf:'2026-10-23',property:'house',price:'500000000',cash:'200000000',loan:'300000000',other:'0',financeFee:'0',vat:'0',taxMode:'amount',acq:'5000000',edu:'500000',farm:'0',brokerMode:'amount',broker:'2000000',confirmed:true,rate:'3.5',period:'30',unit:'years',method:'equal_payment'};
let r=c.calculate(base);eq([r.upfront,r.resources,r.shortfall,r.surplus,r.cashRequired],[507500000,500000000,7500000,0,207500000],'Acquisition funding gap');eq([r.interest,r.lifetime,r.financing.selected.firstPayment,r.financing.selected.lastPayment],[184968289,692468289,1347134,1347183],'Fictitious published monthly example');
r=c.calculate({...base,loan:'0',cash:'600000000',rate:'unknown',period:'unknown'});eq([r.shortfall,r.surplus,r.interest,r.financing],[0,92500000,0,null],'Zero loan ignores inactive finance, excess cash preserved');
r=c.calculate({...base,loan:'0',cash:'500000000'});eq(r.shortfall,7500000,'Cash equal to price still lacks incidentals');
r=c.calculate({...base,taxMode:'rates',taxBase:'660000000',acqRate:'1.4',eduRate:'0.14',farmRate:'0.2'});eq([r.acq,r.edu,r.farm],[9240000,924000,1320000],'Explicit percentage hypotheses, NOT automatic tax assessment');
for(const[k,expected]of [['seoul-house',2000000],['office-qualified',2500000],['office-other',4500000]]){r=c.calculate({...base,property:k==='seoul-house'?'house':'officetel',brokerMode:k,brokerConfirmed:true});eq(r.broker,expected,k+' explicit maximum assumption');}
eq(c.ceiling(1000000,'seoul-house').value,6000,'Small maximum not rounded upward');
const edges=[[1,0],[49999999,250000],[50000000,250000],[199999999,800000],[200000000,800000],[899999999,3599999],[900000000,4500000],[1199999999,5999999],[1200000000,7200000],[1499999999,8999999],[1500000000,10500000]];
for(const[p,v]of edges)eq(c.ceiling(p,'seoul-house').value,v,'Housing maximum boundary '+p);
const cases=[];for(let i=0;i<48;i++)cases.push({...base,price:String(10000000+i*99731),loan:String(1+i*189913),cash:String(i*31001),acq:String(i*100),edu:String(i),farm:String(i*3),other:String(i*5),financeFee:String(i*7),vat:String(i*9),broker:String(i*11),rate:['0','0.0001','3.5','4.1234','100'][i%5],period:String([1,2,3,12,60,360,600][i%7]),unit:'months',method:['equal_payment','equal_principal','bullet'][i%3]});
cases.push({...base,price:'1000000000000',loan:'1000000000000',cash:'1000000000000',rate:'100',period:'600',unit:'months'});
const python=String.raw`
import json,sys
from fractions import Fraction as F
def rnd(v): return (2*v.numerator+v.denominator)//(2*v.denominator)
out=[]
for c in json.load(sys.stdin):
 p=int(c['loan']); n=int(c['period']); r=F(c['rate'])/1200
 target=rnd(F(p,n) if not r else F(p)*r/(1-(1+r)**(-n)))
 allrows={}
 for method in ['equal_payment','equal_principal','bullet']:
  balance=p; rows=[]
  for m in range(1,n+1):
   interest=rnd(balance*r)
   principal=balance if m==n else min(balance,max(0,target-interest)) if method=='equal_payment' else min(balance,p//n) if method=='equal_principal' else 0
   balance-=principal
   rows.append(dict(month=m,payment=principal+interest,principal=principal,interest=interest,balance=balance))
  allrows[method]=rows
 upfront=sum(int(c[k]) for k in ['price','acq','edu','farm','broker','vat','other','financeFee'])
 out.append(dict(rows=allrows,upfront=upfront,balance=int(c['cash'])+p-upfront))
json.dump(out,sys.stdout)
`;
const py=spawnSync('python3',['-c',python],{input:JSON.stringify(cases),encoding:'utf8',maxBuffer:30000000});a.equal(py.status,0,py.stderr);const refs=JSON.parse(py.stdout);let rows=0;
cases.forEach((x,i)=>{const r=c.calculate(x),ref=refs[i];eq([r.upfront,r.balance],[ref.upfront,ref.balance],'Independent upfront/resources ledger');eq(r.lifetime,r.upfront+r.interest,'No duplicate financing principal');for(const[k,s]of Object.entries(r.financing.results)){eq(s.rows,ref.rows[k],'Complete Fraction reference '+i+'/'+k);for(const v of s.rows){eq(v.payment,v.principal+v.interest,'Payment conservation');rows++;}eq(s.rows.reduce((n,v)=>n+v.principal,0),r.loan,'All principal repaid once');eq(s.totalPayment,r.loan+s.totalInterest,'Total ledger');}});
// Literal public Appendix1 bands, independent expected tables, not eligibility decisions.
const months=[0,5,6,11,12,23,24,119,179,180,1200],sPoints=[1,1,2,2,3,3,4,11,16,17,17],hPoints=[2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32],dPoints=[5,10,15,20,25,30,35];let scores=0;
for(let h=0;h<16;h++)for(let d=0;d<7;d++)for(let m=0;m<months.length;m++)for(const[mode,sm,add]of [['none','',0],['add','0',1],['add','11',1],['add','12',2],['add','24',3],['add','1200',3]]){const s=c.score({scopeConfirmed:true,homeless:String(h),dependents:String(d),savingsMonths:String(months[m]),spouseMode:mode,spouseMonths:sm});eq(s.total,hPoints[h]+dPoints[d]+Math.min(17,sPoints[m]+add),'Complete conditional score matrix');eq(s.appliedAddition,Math.min(17,sPoints[m]+add)-sPoints[m],'Spouse cap');scores++;}
function bad(changes,field){let e;try{c.calculate({...base,...changes});}catch(error){e=error;}eq(e?.field,field,'Reject '+JSON.stringify(changes));}
for(const key of ['price','cash','loan','acq','edu','farm','other','financeFee','vat','broker'])for(const v of ['','-1','1.5','1e3','1x','1,00','1000000000001'])bad({[key]:v},key);
bad({price:'0'},'price');bad({loan:'500000001'},'loan');bad({basis:'unknown'},'basis');bad({asOf:'2026-02-30'},'asOf');bad({asOf:'2999-01-01'},'asOf');bad({confirmed:false},'confirmed');bad({brokerMode:'seoul-house',brokerConfirmed:false},'brokerConfirmed');bad({brokerMode:'seoul-house',brokerConfirmed:true,property:'officetel'},'brokerMode');bad({brokerMode:'office-qualified',brokerConfirmed:true},'brokerMode');bad({taxMode:'unknown'},'taxMode');bad({taxMode:'rates',taxBase:'0'},'taxBase');bad({period:'0'},'period');bad({period:'51',unit:'years'},'period');bad({period:'3.5'},'period');bad({rate:'-1'},'rate');bad({rate:'100.0001'},'rate');bad({method:'unknown'},'method');
for(const changes of [{homeless:'unknown'},{dependents:'unknown'},{savingsMonths:''},{spouseMode:'unknown'},{scopeConfirmed:false},{homeless:'16'},{dependents:'7'},{savingsMonths:'1.5'},{spouseMode:'add',spouseMonths:''}]){let threw=false;try{c.score({scopeConfirmed:true,homeless:'0',dependents:'0',savingsMonths:'0',spouseMode:'none',...changes});}catch(e){threw=true;}eq(threw,true,'Reject incomplete/unsupported score');}
console.log(JSON.stringify({checks,independentFinancingCases:cases.length,annualOrMonthlyRows:rows,conditionalScoreCases:scores,scope:'Quote/assumption ledger, conditional general score bands; NOT legal eligibility',productionWrites:false}));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
