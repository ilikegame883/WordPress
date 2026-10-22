<?php
/** php tests/year-end-tax.php — 2025 model assertions + independent Fraction oracle; no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/year-end-tax.js');let checks=0;
function eq(a,b,m){checks++;assert.deepEqual(a,b,m);}function ok(v,m){checks++;assert.ok(v,m);}
const base={year:'2025',scope:'eligible',peopleConfirmed:true,expensesConfirmed:true,salary:'50000000',prepaid:'0',dependents:'1',elderly:'0',children:'0',nps:'0',health:'0',employ:'0',credit:'0',debit:'0',market:'0',transit:'0',culture:'0',lease:'0',medGeneral:'0',medUnlimited:'0',eduSelf:'0',eduSchool:'0',eduCollege:'0',donation:'0',insurance:'0',rent:'0',savings:'0',irp:'0'};
const zero=c.calculate(base);eq(zero.prepaid,0,'Explicit0 actual withholding');eq(zero.itemized.specialIncome,0,'Explicit0 premiums');eq(zero.selected.determined,3387500,'Hypothetical salary50M standard scenario');eq(zero.selected.difference,-3387500,'No invented refund with0 paid');eq(c.calculate({...base,prepaid:'4000000'}).selected.difference,612500,'Hypothetical positive comparison');eq(c.earnedDeduction(1000000000n),20000000n,'Earned deduction cap');eq(c.earnedCredit(10000000n,200000000n),200000n,'High salary earned-credit cap');eq(c.earnedCredit(10000000n,34000000n),732000n,'Earned-credit transition');eq(c.card(40000000n,10000000n,0n,0n,1000000n,0n).total,400000n,'Transit40%2025');
for(const [children,credit]of[['0',0],['1',250000],['2',550000],['3',950000],['4',1350000]])eq(c.calculate({...base,dependents:'5',children}).itemized.child,credit,'2025 child schedule '+children);
eq(c.card(68000000n,30000000n,7000000n,3000000n,2000000n,1000000n).total,5300000n,'Official2025 book p138 card example, non-overlapping categories');
eq(c.earnedDeduction(33800000n),10320000n,'Official NTS earned-deduction example');eq(c.incomeTax(20000000n),1740000n,'Official NTS progressive-tax example');
eq(c.calculate({...base,irp:'9000000'}).itemized.pension,1350000,'National15% not16.5%');eq(c.calculate({...base,savings:'9000000'}).pensionBase,6000000,'Savings own cap');eq(c.calculate({...base,savings:'9000000',irp:'9000000'}).pensionBase,9000000,'Combined pension cap');eq(c.education('4000000\n2000000',3000000n),5000000n,'Per-person school cap');eq(c.education('10000000\n5000000',9000000n),14000000n,'Per-person college cap');eq(c.medical(50000000n,10000000n,0n),1050000n,'Threshold before general medical cap');eq(c.medical(50000000n,1000000n,2000000n),225000n,'Remaining medical threshold hits unlimited bucket');eq(c.card(40000000n,100000000n,0n,100000000n,100000000n,0n).total,6000000n,'Combined basic+additional cap');
const special=c.calculate({...base,nps:'2250000',health:'1772500',employ:'450000',prepaid:'4000000'});eq(special.itemized.determined,2846625,'Actual input amounts, no estimate');eq(special.standard.specialIncome,0,'Standard election excludes special income deductions');eq(special.standard.standard,130000,'Standard credit');eq(special.itemized.standard,0,'Never add standard to itemized');eq(special.selected.kind,'itemized','Compare full election bases');eq(c.calculate({...base,insurance:'1'}).selected.kind,'standard','Compare even nonzero but tiny special expense');
for(const change of[{year:'2026'},{scope:'other'},{scope:'unknown'},{peopleConfirmed:false},{expensesConfirmed:false},{salary:'0'},{salary:''},{salary:'1.5'},{salary:'1e8'},{salary:'50,00,000'},{salary:'1000000000001'},{prepaid:''},{prepaid:'-1'},{nps:''},{health:'-1'},{credit:'-1000'},{dependents:'0'},{dependents:'1.5'},{dependents:'21'},{dependents:'1',children:'1'},{dependents:'2',children:'1',elderly:'2'},{salary:'1',nps:'2'},{eduSchool:''},{eduSchool:'100\n\n200'},{eduCollege:'-1'},{eduSchool:Array(21).fill('0').join('\n')},{salary:'80000001',rent:'1'},{salary:'70000001',culture:'1'},{prepaid:0},{children:[]},{savings:'NaN'}]){checks++;assert.throws(()=>c.calculate({...base,...change}),Error,'Reject '+JSON.stringify(change));}
eq(c.calculate({...base,salary:'50,000,000',prepaid:'0'}).salary,50000000,'Valid grouped won');
const salaries=[1,4999999,5000000,5000001,14999999,15000000,15000001,32999999,33000000,33000001,34000000,42999999,43000000,43000001,44999999,45000000,45000001,54999999,55000000,55000001,69999999,70000000,70000001,70319999,70320000,70320001,79999999,80000000,80000001,99999999,100000000,100000001,120000000,120000001,120599999,120600000,120600001,362500000,362500001,1000000000,1000000000000];
const cases=[];for(const salary of salaries){cases.push({...base,salary:String(salary),prepaid:'4000000'});if(salary>=15000000)cases.push({...base,salary:String(salary),prepaid:'4000000',dependents:'3',children:'1',elderly:'1',nps:'1000001',health:'777777',employ:'111111',credit:'10000003',debit:'20000007',market:'3000001',transit:'2222222',culture:salary<=70000000?'1234567':'0',lease:'10000001',medGeneral:'9000001',medUnlimited:'2000003',eduSelf:'1000001',eduSchool:'4000001\n2000001',eduCollege:'10000001',donation:'2000001',insurance:'1000001',rent:salary<=80000000?'10000001':'0',savings:'6000001',irp:'3000001'});}
const python=String.raw`
import json,sys
from fractions import Fraction as F
def cut(x):return int(x)
def earned(s):
 bands=[(5000000,F(7,10)),(10000000,F(4,10)),(30000000,F(15,100)),(55000000,F(5,100)),(10**12,F(2,100))];r=F(0);remaining=s
 for width,rate in bands:
  take=min(remaining,width);r+=take*rate;remaining-=take
 return min(cut(r),20000000)
def tax(b):
 lows=[0,14000000,50000000,88000000,150000000,300000000,500000000,1000000000,10**12];rates=[6,15,24,35,38,40,42,45]
 return cut(sum(F(max(0,min(b,lows[i+1])-lows[i])*rates[i],100) for i in range(8)))
def ec(t,s):
 if s<=33000000:limit=740000
 elif s<=70000000:limit=max(660000,cut(740000-F(s-33000000)*F(8,1000)))
 elif s<=120000000:limit=max(500000,cut(660000-F(s-70000000,2)))
 else:limit=max(200000,cut(500000-F(s-120000000,2)))
 return min(limit,cut(F(t)*F(55,100) if t<=1300000 else 715000+F(t-1300000)*F(3,10)))
out=[]
for x in json.loads(sys.argv[1]):
 v={k:int(z) for k,z in x.items() if isinstance(z,str) and z.isdigit()};s=v['salary'];eid=earned(s);ei=s-eid;personal=v['dependents']*1500000+v['elderly']*1000000
 cr,de,ma,tr,cu=[v[k] for k in ['credit','debit','market','transit','culture']];threshold=F(s,4);allweighted=F(cr*15+(de+cu)*30+(ma+tr)*40,100)
 if threshold<=cr:sub=threshold*F(15,100)
 elif threshold<=cr+de+cu:sub=F(cr*15,100)+(threshold-cr)*F(30,100)
 else:sub=F(cr*15+(de+cu)*30,100)+(min(threshold,cr+de+cu+ma+tr)-cr-de-cu)*F(40,100)
 raw=cut(max(0,allweighted-sub));basic=min(raw,3000000 if s<=70000000 else 2500000);additional=min(max(0,raw-basic),cut(F(ma*40+tr*40+cu*30,100)),3000000 if s<=70000000 else 2000000)
 housing=min(cut(F(v['lease']*40,100)),4000000);pbase=min(min(v['savings'],6000000)+v['irp'],9000000);pen=cut(F(pbase*(15 if s<=55000000 else 12),100));ch=0 if not v['children'] else 250000 if v['children']==1 else 550000+(v['children']-2)*400000
 school=sum(min(int(a),3000000) for a in x['eduSchool'].splitlines());college=sum(min(int(a),9000000) for a in x['eduCollege'].splitlines());edbase=v['eduSelf']+school+college;donbase=min(v['donation'],cut(F(ei*3,10)))
 med=cut((min(max(0,v['medGeneral']-F(s*3,100)),7000000)+max(0,v['medUnlimited']-max(0,F(s*3,100)-v['medGeneral'])))*F(15,100))
 credits=dict(medical=med,education=cut(F(edbase*15,100)),donation=cut(F(min(donbase,10000000)*15+max(0,donbase-10000000)*30,100)),insurance=cut(F(min(v['insurance'],1000000)*12,100)),rent=cut(F(min(v['rent'],10000000)*(17 if s<=55000000 else 15),100)))
 branches={}
 for kind in ['standard','itemized']:
  inc=v['health']+v['employ']+housing if kind=='itemized' else 0;b=max(0,ei-personal-v['nps']-basic-additional-inc);t=tax(b);e=ec(t,s);std=130000 if kind=='standard' else 0;special=sum(credits.values()) if kind=='itemized' else 0;total=e+ch+pen+std+special;determined=max(0,t-total)
  branches[kind]=dict(kind=kind,specialIncome=inc,base=b,tax=t,earnedCredit=e,child=ch,pension=pen,standard=std,specialCredit=special,totalCredit=total,determined=determined,difference=v['prepaid']-determined,unused=max(0,total-t))
 selected=branches['itemized'] if branches['itemized']['determined']<branches['standard']['determined'] else branches['standard']
 out.append(dict(year='2025',salary=s,prepaid=v['prepaid'],earnedDeduction=eid,earnedIncome=ei,personal=personal,nps=v['nps'],cards=dict(raw=raw,basic=basic,additional=additional,total=basic+additional),housing=housing,pensionBase=pbase,eduBase=edbase,donationBase=donbase,credits=credits,selected=selected,**branches))
print(json.dumps(out))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',python,JSON.stringify(cases)],{encoding:'utf8',maxBuffer:2000000}));cases.forEach((x,i)=>eq(c.calculate(x),oracle[i],'Independent Fraction complete model '+i));
for(const b of[0,1,13999999,14000000,14000001,49999999,50000000,50000001,87999999,88000000,88000001,149999999,150000000,150000001,299999999,300000000,300000001,499999999,500000000,500000001,999999999,1000000000,1000000001]){const pythonTax=execFileSync('python3',['-c',`from fractions import Fraction as F\nb=${b}\nl=[0,14000000,50000000,88000000,150000000,300000000,500000000,1000000000,10**12]\nr=[6,15,24,35,38,40,42,45]\nprint(int(sum(F(max(0,min(b,l[i+1])-l[i])*r[i],100) for i in range(8))))`],{encoding:'utf8'});eq(c.incomeTax(BigInt(b)),BigInt(pythonTax.trim()),'Independent progressive slices '+b);}
ok(c.calculate({...base,salary:'1000000',dependents:'5',prepaid:'0'}).selected.determined===0,'Low taxable income no negative tax');
console.log(`${checks} year-end2025 model assertions passed; ${cases.length} independent full-model Fraction cases plus23 tax boundaries; no DB/API.`);
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
