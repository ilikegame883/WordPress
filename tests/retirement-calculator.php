<?php
/** php tests/retirement-calculator.php — pure calculations, independent Fraction/date oracle. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
const calc=require('./wp-content/mu-plugins/assets/retirement-calculator.js');let checks=0;
function eq(a,b,m){checks++;assert.deepEqual(a,b,m);}function ok(a,m){checks++;assert.ok(a,m);}
const input={start:'2014-10-02',end:'2017-09-16',hours:'eligible',scope:'normal',wages:'7080000',bonus:'1000000',leave:'75000',ordinaryMode:'unknown',ordinary:''};
let r=calc.calculate(input);
eq([r.serviceDays,r.periodStart,r.periodEnd,r.periodDays,r.total,r.averageDaily,r.amount,r.provisional],[1080,'2017-06-16','2017-09-15',92,8155000,88641.30,7868434,true],'Official input example, unrounded rational reference');
r=calc.calculate({...input,ordinaryMode:'known',ordinary:'100000'});eq([r.basis,r.amount,r.provisional],['ordinary',8876712,false],'Higher ordinary-wage floor');
r=calc.calculate({...input,ordinaryMode:'known',ordinary:'80000.25'});eq([r.basis,r.amount],['average',7868434],'Lower ordinary wage does not reduce average');
eq(calc.calculate({...input,wages:'7,080,000',bonus:'1,000,000',leave:'75,000'}),calc.calculate(input),'Strict valid commas');
eq(calc.period('2023-03-01','2024-03-01').serviceDays,366,'Leap service day retained');
eq(calc.period('2023-01-01','2024-03-01').periodDays,91,'Leap February in period');
eq(calc.period('2022-01-01','2023-03-01').periodDays,90,'Non-leap March period');
eq(calc.period('2022-01-01','2023-05-01').periodDays,89,'89-day period');
eq(calc.period('2022-01-01','2023-08-01').periodDays,92,'92-day period');
eq(calc.period('2022-01-01','2023-04-01').periodDays,90,'90-day period');
eq(calc.period('2022-01-01','2023-07-01').periodDays,91,'91-day period');
eq(calc.period('2020-02-29','2021-03-01').serviceDays,366,'Leap admission safely reaches next calendar anniversary');
eq(calc.period('2022-01-01','2024-05-29').periodStart,'2024-02-29','Existing leap correspondence allowed');
for(const override of[
 {start:''},{end:''},{start:'2026-02-30'},{end:'2026-02-29'},{start:'2026-01-01',end:'2026-01-01'},
 {start:'2027-01-01',end:'2026-01-01'},{start:'2024-01-01',end:'2024-12-31'},
 {start:'2020-02-29',end:'2021-02-28'},{start:'1899-01-01'},{end:'2101-01-01'},
 {end:'2026-05-29'},{end:'2026-05-30'},{end:'2026-05-31'},{end:'2026-07-31'},{end:'2026-12-31'},
 {start:20200101},{end:'2026-2-01'},{end:'2026-01-01T00:00:00Z'},
 {hours:'unknown'},{hours:'other'},{scope:'unknown'},{scope:'other'},
 {wages:''},{bonus:''},{leave:''},{wages:'-1'},{bonus:'1억'},{leave:'12x'},
 {wages:'7,08,000'},{wages:'1.50'},{wages:'1e6'},{wages:7080000},
 {wages:'1000000000001'},{wages:'0',bonus:'0',leave:'0'},
 {ordinaryMode:'bad'},{ordinaryMode:'known',ordinary:''},{ordinaryMode:'known',ordinary:'0'},
 {ordinaryMode:'known',ordinary:'-1'},{ordinaryMode:'known',ordinary:'100.001'},
 {ordinaryMode:'known',ordinary:'100000000.01'},{ordinaryMode:'known',ordinary:'NaN'}
]){checks++;assert.throws(()=>calc.calculate({...input,...override}),Error,'Reject invalid/out-of-scope '+JSON.stringify(override));}
const cases=[];
for(const year of[2023,2024,2026])for(let month=1;month<=12;month++)for(const day of[1,16,28]){
 const end=year+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0');
 cases.push({...input,start:'2020-01-01',end,wages:String(7000000+month*11+day),ordinaryMode:day===16?'known':'unknown',ordinary:month%2?'100000.51':'80000.25'});
}
const python=String.raw`
import json,sys,datetime as D
from fractions import Fraction as F
def rounded(v): return (2*v.numerator+v.denominator)//(2*v.denominator)
out=[]
for c in json.loads(sys.argv[1]):
 s=D.date.fromisoformat(c['start']);e=D.date.fromisoformat(c['end'])
 y,m=e.year,e.month-3
 if m<=0: y-=1;m+=12
 p=D.date(y,m,e.day);days=(e-p).days;service=(e-s).days
 total=int(c['wages'])+int(c['bonus'])+int(c['leave']);avg=F(total,days)
 basis=max(avg,F(c['ordinary'])) if c['ordinaryMode']=='known' else avg
 out.append([days,service,rounded(basis*30*service/365)])
print(json.dumps(out))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',python,JSON.stringify(cases)],{encoding:'utf8'}));
cases.forEach((c,i)=>{const r=calc.calculate(c);eq([r.periodDays,r.serviceDays,r.amount],oracle[i],'Independent calendar/Fraction oracle '+c.end);});
const max=calc.calculate({...input,wages:'1000000000000',bonus:'1000000000000',leave:'1000000000000',start:'1900-01-01',end:'2100-01-01'});ok(Number.isSafeInteger(max.amount)&&max.amount>0,'Maximum bounds remain safe');
const zeroWage=calc.calculate({...input,wages:'0',bonus:'1000',leave:'0'});ok(zeroWage.amount>0,'Zero component allowed, not silently missing');
console.log(checks+' retirement assertions passed; 108 independent calendar/Fraction comparisons; no DB/API.');
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
