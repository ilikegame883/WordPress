<?php
/** php tests/annual-leave-calculator.php — pure model and independent calendar fixtures. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
const calc=require('./wp-content/mu-plugins/assets/annual-leave-calculator.js');let checks=0;
function eq(a,b,m){checks++;assert.deepEqual(a,b,m);}function ok(a,m){checks++;assert.ok(a,m);}
const input={start:'2026-01-01',asof:'2026-06-01',workplace:'eligible',schedule:'standard',method:'hire',complete:'4',attendance:'eligible',used:'1.5'};
let r=calc.calculate(input);eq([r.completed,r.grant,r.used,r.remaining,r.grantStart,r.grantEnd],[5,4,1.5,2.5,'2026-01-01','2026-12-31'],'First-year example uses real confirmed count, not all months');
r=calc.calculate({...input,start:'2025-01-01',asof:'2026-01-01',used:'2.5'});eq([r.years,r.grant,r.remaining,r.earningStart,r.earningEnd,r.grantStart,r.grantEnd],[1,15,12.5,'2025-01-01','2025-12-31','2026-01-01','2026-12-31'],'Fresh grant independent of first-year used days');
r=calc.calculate({...input,start:'2023-01-01',asof:'2026-01-01',used:'0'});eq([r.years,r.grant,r.remaining],[3,16,16],'Three completed years, not loosely third year');
for(let y=27;y<=30;y++){r=calc.calculate({...input,start:'1995-03-15',asof:(1995+y)+'-03-15',used:'0'});eq(r.grant,25,'Long service cap '+y);}
const fresh={...input,start:'2026-01-01',used:'0'};
eq(calc.calculate({...fresh,asof:'2026-01-01',complete:'0'}).grant,0,'Admission day no completed month');
eq(calc.calculate({...fresh,asof:'2026-01-31',complete:'0'}).completed,0,'Last day alone does not reach next-day grant');
eq(calc.calculate({...fresh,asof:'2026-02-01',complete:'1'}).grant,1,'Monthly right starts following day while employed');
eq(calc.calculate({...fresh,asof:'2026-12-31',complete:'11'}).grant,11,'Exact one-year final employed day max11');
eq(calc.calculate({...fresh,asof:'2027-01-01',complete:'11',used:'0'}).grant,15,'Next day employed condition changes current pool to15, not26');
eq(calc.calculate({...input,complete:'0',used:'0'}).remaining,0,'Explicit zero attendance count allowed');
eq(calc.calculate({...input,complete:'4',used:'0.29'}).remaining,3.71,'Exact hundredth subtraction');
eq(calc.period('2023-03-01','2024-02-29').kind,'monthly','Leap day does not prematurely create annual grant');
eq(calc.period('2023-03-01','2024-03-01').years,1,'Calendar anniversary not365-day floor');
eq(calc.period('2020-01-31','2026-01-31').kind,'annual','Non-Feb month-end supported for annual-only periods');
eq(calc.period('2025-12-15','2026-02-15').completed,2,'Monthly periods cross year');
for(const change of[
 {start:''},{asof:''},{start:'2026-02-30'},{asof:'2026-02-29'},{start:'2027-01-01'},
 {start:'2026-1-01'},{start:20260101},{start:'1899-01-01'},{asof:'2101-01-01'},{asof:'2021-12-31',start:'2021-01-01'},
 {start:'2024-02-29',asof:'2026-03-01'},{start:'2026-01-31',asof:'2026-06-01'},{start:'2026-03-30',asof:'2026-06-01'},
 {workplace:'unknown'},{workplace:'other'},{workplace:'bad'},{schedule:'unknown'},{schedule:'other'},{method:'unknown'},{method:'other'},
 {complete:''},{complete:'5.0'},{complete:'-1'},{complete:'6'},{complete:'1x'},{complete:'1e0'},{complete:4},{complete:'Infinity'},
 {used:''},{used:'-1'},{used:'1x'},{used:'1e0'},{used:'NaN'},{used:'0.001'},{used:'4.01'},{used:'1,000'},{used:0},
 {start:'2025-01-01',asof:'2026-01-01',attendance:'unknown'},{start:'2025-01-01',asof:'2026-01-01',attendance:'other'}
]){checks++;assert.throws(()=>calc.calculate({...input,...change}),Error,'Invalid or unsupported '+JSON.stringify(change));}
const cases=[];
for(const year of[2024,2026])for(const duration of[1,2,3,5,20,21])for(const month of[1,3,7])for(const day of[1,15]){
 const start=(year-duration)+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0'),asof=year+'-'+String(month).padStart(2,'0')+'-'+String(day).padStart(2,'0');
 for(const delta of(duration===1?[0]:[-1,0])){const a=new Date(asof+'T00:00:00Z');a.setUTCDate(a.getUTCDate()+delta);cases.push({...input,start,asof:a.toISOString().slice(0,10),used:'2.25'});}
}
const python=String.raw`
import datetime as D,json,sys
out=[]
for c in json.loads(sys.argv[1]):
 s=D.date.fromisoformat(c['start']);a=D.date.fromisoformat(c['asof']);y=a.year-s.year
 if (a.month,a.day)<(s.month,s.day):y-=1
 grant=min(15+(y-1)//2,25);gs=s.replace(year=s.year+y);gn=s.replace(year=s.year+y+1)
 out.append([y,grant,(grant*100-225)/100,gs.isoformat(),(gn-D.timedelta(days=1)).isoformat()])
print(json.dumps(out))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',python,JSON.stringify(cases)],{encoding:'utf8'}));
cases.forEach((c,i)=>{const r=calc.calculate(c);eq([r.years,r.grant,r.remaining,r.grantStart,r.grantEnd],oracle[i],'Independent date oracle '+c.start+'/'+c.asof);});
console.log(checks+' annual-leave assertions passed; '+cases.length+' independent anniversary-boundary comparisons; no DB/API.');
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
