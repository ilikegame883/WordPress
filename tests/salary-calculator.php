<?php
/** php tests/salary-calculator.php [2024.xlsx 2026.xlsx]; Node fixtures, no DB/network. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const calc=require('./wp-content/mu-plugins/assets/salary-calculator.js');
const table=require('./wp-content/mu-plugins/assets/salary-tax-table.js');
let checks=0;
function ok(value,message){checks++;assert.ok(value,message);}
function equal(a,b,message){checks++;assert.deepEqual(a,b,message);}
function reject(overrides,message){checks++;assert.throws(()=>calc.calculate({...input,...overrides}),Error,message);}
const input={annual:'4200',excluded:'0',month:'10',family:'4',children:'2',percent:'100',mode:'estimate'};
equal(table.rows.length,646,'646 contiguous official intervals');
equal(table.rows[0].slice(0,2),[770000,775000],'Official lower bound');
equal(table.rows.at(-1).slice(0,2),[9980000,10000000],'Official last interval');
ok(table.rows.every((r,i)=>r.length===13&&r.every(Number.isInteger)&&r.every(n=>n>=0)&&r[0]<r[1]&&(i===0||r[0]===table.rows[i-1][1])),'Numeric columns/contiguous coverage');
ok(table.rows.every(r=>Array.from({length:11},(_,f)=>calc.taxBase(r[0],f+1)===r[f+2]&&calc.taxBase(r[1]-1,f+1)===r[f+2]).every(Boolean)),'Every lower/upper boundary maps to its official column (14,212 comparisons)');
equal(calc.taxBase(769999,1),0,'Below first official interval');
equal(Array.from({length:11},(_,f)=>calc.taxBase(10000000,f+1)),table.atTenMillion,'Separate exactly-10M row');
const r=calc.calculate(input);
equal([r.tableBase,r.childCredit,r.income,r.local],[49340,45830,3510,350],'Official HomeTax 3.5M/family4/children2 example');
equal(r.insurance,[166250,125820,16530,31500],'Documented projection rounding and exact care ratio');
equal([r.total,r.net,r.annualized],[343960,3156040,37872480],'Displayed integer sums and 12-month scenario');
equal(calc.calculate({...input,month:'2'}).childCredit,29160,'Pre-March child credit');
equal(calc.calculate({...input,month:'3'}).childCredit,45830,'March effective date');
for(const [m,c,n]of [['1','1',12500],['2','3',54160],['3','1',20830],['10','3',79160],['10','0',0]])equal(calc.calculate({...input,month:m,children:c}).childCredit,n,'Child count/period rules');
const high={...input,annual:'12000',children:'0',family:'1'};
equal(calc.calculate({...high,month:'6'}).pensionBase,6370000,'June pension ceiling');
equal(calc.calculate({...high,month:'7'}).pensionBase,6590000,'July pension ceiling');
equal(calc.calculate({...high,month:'6'}).insurance[0],302570,'June pension employee estimate rounding');
equal(calc.calculate({...high,month:'7'}).insurance[0],313020,'July pension employee estimate rounding');
equal(calc.calculate({...input,annual:'360',month:'6',children:'0',family:'1'}).pensionBase,400000,'First-half pension floor');
equal(calc.calculate({...input,annual:'360',month:'7',children:'0',family:'1'}).pensionBase,410000,'Second-half pension floor');
equal(calc.calculate({...input,annual:'360',children:'0',family:'1'}).insurance[1],10780,'Low wage health estimate above floor');
equal(calc.calculate({...input,annual:'240',children:'0',family:'1'}).insurance[1],10080,'Employee health floor');
equal(calc.calculate({...high,annual:'1200000'}).insurance[1],4591740,'Employee health ceiling');
for(const [w,add]of [[10000001,25000+.343],[14000000,1397000],[14000001,1397000+.3724],[28000000,6610600],[28000001,6610600+.392],[30000000,7394600],[30000001,7394600+.4],[45000000,13394600],[45000001,13394600+.42],[87000000,31034600],[87000001,31034600+.45]]){
 ok(Math.abs(calc.taxBase(w,1)-(table.atTenMillion[0]+add))<.000001,'Official high-wage rule '+w);
}
equal(calc.calculate({...input,percent:'80'}).income,2800,'80% income rounding');
equal(calc.calculate({...input,percent:'80'}).local,280,'80% local rounding');
equal(calc.calculate({...input,percent:'120'}).income,4210,'120% income rounding');
equal(calc.calculate({...input,percent:'120'}).local,420,'120% local rounding');
equal(calc.calculate({...input,annual:'1272',family:'1',children:'0',percent:'80'}).income,0,'Under-1,000 selected income tax not collected');
equal(calc.calculate({...input,annual:'1272',family:'1',children:'0',percent:'80'}).local,0,'No local tax when income tax not collected');
equal(calc.calculate({...input,annual:'1290',family:'1',children:'0',percent:'80'}).income,1000,'Exactly 1,000 selected income tax is collected');
equal(calc.calculate({...input,family:'11',children:'10'}).income,0,'Child deduction clamps at zero');
const actual=calc.calculate({...input,mode:'actual',pension:'0',health:'12345',care:'999',employment:'0'});
equal(actual.insurance,[0,12345,999,0],'Manual values preserved including explicit zero, no hidden estimates');
equal(actual.net,3500000-12345-999-3510-350,'Manual insurance plus verified withholding');
equal(calc.calculate({...input,annual:'4200.01'}).gross,3500008,'Annual unit/decimal and monthly won truncation');
equal(calc.calculate({...input,excluded:'200000'}).wage,3300000,'Exclusion deducted once, still included in gross payout');
for(const annual of ['',undefined,null,0,'0','-1','1e4','5000만원','5천','1억 2천','1,200','5000abc','1.234','Infinity','NaN','1200000.01'])reject({annual},'Strict annual value');
for(const overrides of [{excluded:''},{excluded:'-1'},{excluded:'0.1'},{excluded:'3500001'},{family:'0'},{family:'12'},{family:'1x'},{children:'4'},{children:'-1'},{children:'11'},{month:'0'},{month:'13'},{month:'2027-01'},{percent:'90'},{mode:'bad'},{mode:'actual',pension:'',health:'0',care:'0',employment:'0'},{mode:'actual',pension:'4000000',health:'0',care:'0',employment:'0'},{annual:'0.01'}])reject(overrides,'Invalid/unsupported combination');
if(process.argv.length===4){
 const json=JSON.parse(execFileSync('php',['scripts/extract-salary-tax-table.php',...process.argv.slice(2)],{cwd:process.cwd(),encoding:'utf8'}));
 equal(table,json,'All 7,117 tax amounts and 1,292 interval bounds match both hash-verified official XLSX files');
}
console.log(`Salary calculator: ${checks} assertions passed; full boundary coverage reported separately, no live DB/API.`);
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p)){fwrite(STDERR,"Cannot start Node.\n");exit(1);}
fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
