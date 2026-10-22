<?php
/** php tests/loan-calculator.php — Node fixtures + independent rational oracle; no DB/network. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';
const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
const calc=require('./wp-content/mu-plugins/assets/loan-calculator.js');let checks=0;
function ok(c,m){checks++;assert.ok(c,m);}function eq(a,b,m){checks++;assert.deepEqual(a,b,m);}
const input={principal:'1200000',rate:'12',period:'12',unit:'months',method:'equal_payment'};
const base=calc.calculate(input);
for(const[k,expected]of Object.entries({equal_payment:[106619,106614,79423,1279423],equal_principal:[112000,101000,78000,1278000],bullet:[12000,1212000,144000,1344000]})){
 const r=base.results[k];eq([r.firstPayment,r.lastPayment,r.totalInterest,r.totalPayment],expected,'Documented model sample '+k);
}
function valid(r,p,n){
 return r.rows.length===n&&r.rows.at(-1).balance===0&&r.totalPayment===p+r.totalInterest&&r.rows.reduce((a,b)=>a+b.principal,0)===p
  &&r.rows.reduce((a,b)=>a+b.payment,0)===r.totalPayment&&r.rows.reduce((a,b)=>a+b.interest,0)===r.totalInterest
  &&r.rows.every((row,i)=>Object.values(row).every(v=>Number.isSafeInteger(v)&&v>=0)&&row.month===i+1&&row.payment===row.principal+row.interest&&row.balance===(i===0?p:r.rows[i-1].balance)-row.principal);
}
for(const principal of['1','2','5','100','10050','1000000','1000000000000']){
 for(const rate of['0','0.0001','4.5','12','100']){
  for(const period of['1','2','12','600']){
   const c=calc.calculate({...input,principal,rate,period});
   ok(Object.values(c.results).every(r=>valid(r,Number(principal),Number(period))),'All rows/integer cashflow identities '+principal+'/'+rate+'/'+period);
  }
 }
}
for(const method of['equal_payment','equal_principal','bullet']){
 const r=calc.calculate({...input,rate:'0',method}).selected;
 eq([r.totalInterest,r.totalPayment],[0,1200000],'0% no fee/interest '+method);
 const one=calc.calculate({...input,period:'1',method}).selected;eq([one.firstPayment,one.lastPayment],[1212000,1212000],'One month includes full principal '+method);
}
const bulletZero=calc.calculate({...input,rate:'0',method:'bullet'}).selected;
eq([bulletZero.firstPayment,bulletZero.lastPayment],[0,1200000],'0% bullet still owes final principal');
eq(calc.calculate({...input,principal:'1,200,000'}),base,'Strict valid commas');
eq(calc.calculate({...input,period:'1',unit:'years'}).results,base.results,'Years/months unambiguous conversion');
eq(calc.calculate({...input,principal:'10050',period:'2'}).selected.installment,5101,'Exact half-won annuity rounds up');
eq(calc.calculate({...input,principal:'410',rate:'60',period:'2'}).selected.installment,221,'Second exact half-won annuity tie');
for(const override of[
 {principal:''},{principal:'0'},{principal:'-1'},{principal:'1000000000001'},{principal:'1.5'},{principal:'1e6'},{principal:'1,20,000'},{principal:'1000abc'},{principal:'2억 5천'},{principal:1200000},
 {rate:''},{rate:'-1'},{rate:'100.0001'},{rate:'4.12345'},{rate:'Infinity'},{rate:'NaN'},{rate:'1e-4'},{rate:0},
 {period:''},{period:'0'},{period:'-1'},{period:'1.9'},{period:'601'},{period:'51',unit:'years'},{period:'12x'},{period:12},
 {unit:'bad'},{method:'bad'},{method:'__proto__'},{method:undefined}
]){checks++;assert.throws(()=>calc.calculate({...input,...override}),Error,'Reject invalid input '+JSON.stringify(override));}
// Full row equality with Python Fraction; finite Decimal precision can misround exact half-won annuity ties.
const cases=[input,{...input,principal:'10050',period:'2'},{...input,principal:'410',rate:'60',period:'2'},{...input,principal:'123456789',rate:'4.1234',period:'360'},{...input,principal:'1000000000000',rate:'0.0001',period:'600'},{...input,principal:'1000000000000',rate:'100',period:'600'},{...input,principal:'5',rate:'0',period:'3'}];
const python=String.raw`
import json,sys
from fractions import Fraction as F
def rounded(v): return (2*v.numerator+v.denominator)//(2*v.denominator)
results=[]
for c in json.loads(sys.argv[1]):
 p=int(c['principal']); rate=F(c['rate'])/1200; n=int(c['period']); kinds={}
 target=rounded(F(p,n) if not rate else F(p)*rate/(1-(1+rate)**(-n)))
 for method in ['equal_payment','equal_principal','bullet']:
  bal=p;rows=[]
  for month in range(1,n+1):
   interest=rounded(F(bal)*rate)
   if month==n: principal=bal
   elif method=='equal_payment': principal=min(bal,max(0,target-interest))
   elif method=='equal_principal': principal=min(bal,p//n)
   else: principal=0
   bal-=principal
   rows.append(dict(month=month,payment=principal+interest,principal=principal,interest=interest,balance=bal))
  kinds[method]=rows
 results.append(kinds)
print(json.dumps(results))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',python,JSON.stringify(cases)],{encoding:'utf8',maxBuffer:2000000}));
cases.forEach((c,i)=>{const result=calc.calculate(c);for(const method of Object.keys(result.results))eq(result.results[method].rows,oracle[i][method],'Independent Fraction schedule '+i+'/'+method);});
console.log('Loan calculator: '+checks+' assertions passed; integer-invariant grid and independent Fraction full-row oracle, no DB/API.');
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p)){fwrite(STDERR,"Cannot start Node.\n");exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
