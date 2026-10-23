<?php
/** php tests/capital-gains.php — conditional model, independent Fraction oracle; no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),{execFileSync}=require('node:child_process'),c=require('./wp-content/mu-plugins/assets/capital-gains-tax.js');let checks=0;
function eq(x,y,m){checks++;a.deepEqual(x,y,m);}function reject(fn,m){checks++;a.throws(fn,Error,m);}
const h={asset:'housing',scope:'eligible',annual:'single',confirmed:true,regime:'general',houses:'1',acquiredRegulated:'no',transferRegulated:'no',acquired:'2016-01-01',contract:'2026-01-01',sold:'2026-02-01',residence:'none',residenceStart:'',residenceEnd:'',sell:'500000000',buy:'300000000',expense:'10000000'};
const s={scope:'eligible',otherDomestic:'none',confirmed:true,year:'2025',coverage:'complete',rows:[{sell:'10000000',buy:'6500000',fee:'0'}]};
eq(c.money('1,000,000'),1000000n,'Grouped won');eq(c.money(' 0 '),0n,'Explicit0');eq(c.money('1000000000000'),1000000000000n,'Input ceiling');
for(const v of['',' ','-1000','1.5','1e8','50,00,000','01','0,000','1000000000001','9007199254740993','NaN','Infinity','１２３',null,0,{},[]])reject(()=>c.money(v),'Strict money '+JSON.stringify(v));
for(const v of['2026-02-30','2025-02-29','2026-13-01','2026-10-24','1899-12-31','2026-1-01','',null])reject(()=>c.date(v),'Real dated scope '+v);
eq(c.date('2024-02-29'),'2024-02-29','Real leap day');eq(c.years('2023-10-23','2026-10-22'),2,'Completed anniversaries');eq(c.years('2023-10-23','2026-10-23'),3,'Exact anniversary');reject(()=>c.years('2024-02-29','2026-03-01'),'Unsupported leap start');
let r=c.housing(h);eq([r.gain,r.rate,r.deduction,r.base,r.national,r.local,r.total],[190000000,20,38000000,149500000,36885000,3688500,40573500],'Ordinary hypothetical example');
const one={...h,regime:'one',sell:'1500000000',buy:'800000000',expense:'30000000',residence:'period',residenceStart:'2016-01-01',residenceEnd:'2026-01-01'};
r=c.housing(one);eq([r.gain,r.taxableGain,r.rate,r.deduction,r.income],[670000000,134000000,80,107200000,26800000],'Official high-price intermediate formula, hypothetical2026 dates (not2022 tax)');eq([r.national,r.local,r.total],[2385000,238500,2623500],'2023+ progressive model on example base');
eq(c.housing({...one,sell:'1200000000'}).base,0,'Exact highprice threshold conditional');eq(c.housing({...one,sell:'1200000001'}).taxableGain,0,'One-won over threshold, integer model');
eq(c.housing({...h,acquired:'2023-01-01',regime:'one',residence:'period',residenceStart:'2024-01-01',residenceEnd:'2026-01-01'}).rate,20,'Three-year hold + two-year live20%');eq(c.housing({...h,acquired:'1900-01-01'}).rate,30,'Ordinary30% cap');eq(c.housing({...h,sell:'1'}).national,0,'Loss is arithmeticzero');
for(const change of[{asset:'other'},{scope:'unknown'},{scope:'other'},{annual:'other'},{annual:'unknown'},{confirmed:false},{regime:'unknown'},{houses:'unknown'},{acquiredRegulated:'unknown'},{transferRegulated:'unknown'},{sold:'2022-12-31',contract:'2022-01-01'},{sold:'2026-10-24'},{acquired:'2026-03-01'},{contract:'2026-03-01'},{acquired:'2026-02-01',contract:'2026-02-01'},{acquired:'2024-02-29'},{residence:'multiple'},{residence:'unknown'},{residence:'period',residenceStart:'2006-01-01',residenceEnd:'2026-01-01'},{residence:'period',residenceStart:'2026-01-02',residenceEnd:'2026-01-01'},{residence:'period',residenceStart:'2016-01-01',residenceEnd:'2026-03-01'},{residenceStart:'2020-01-01'},{sell:'-1000'},{buy:'1.5'},{expense:'1e4'},{sell:'0'},{buy:'0'},{expense:''},{regime:'one',houses:'2'},{regime:'one',acquired:'2025-01-01'},{regime:'one',acquired:'2018-01-01',acquiredRegulated:'yes'},{regime:'surcharge2',houses:'1',transferRegulated:'yes'},{regime:'surcharge3',houses:'3',transferRegulated:'no'},{regime:'surcharge2',houses:'2',transferRegulated:'yes',sold:'2026-05-09'}])reject(()=>c.housing({...h,...change}),'Housing guard '+JSON.stringify(change));
eq(c.housing({...h,regime:'surcharge2',houses:'2',transferRegulated:'yes',sold:'2026-05-10'}).rate,0,'Post-May9 externally confirmed scenario, not automatic eligibility');
const competing={...h,acquired:'2026-01-01',contract:'2026-06-01',sold:'2026-07-01',houses:'3',transferRegulated:'yes',regime:'surcharge3',sell:'3000000000',buy:'100000000',expense:'0'};
r=c.housing(competing);eq([r.national,r.shortTax,r.surcharged],[2107185000,2028250000,2107185000],'Largest competing short/surcharge candidate');eq(c.housing({...competing,regime:'general'}).national,2028250000,'Short70 ordinary');eq(c.housing({...h,acquired:'2025-01-01'}).shortRate,60,'One-to-two-year short60');
r=c.stocks(s);eq([r.gain,r.base,r.national,r.local,r.total],[3500000,1000000,200000,20000,220000],'Foreign20% plus reference2%');eq(c.stocks({...s,rows:[...s.rows,{sell:'2000000',buy:'3000000',fee:'0'}]}).base,0,'Losses before ONE annual basic cap');eq(c.stocks({...s,rows:[...s.rows,...s.rows]}).base,4500000,'Never apply2.5M cap per row');
eq(c.stocks({...s,year:'2026',coverage:'sofar'}).year,'2026','Current-year snapshot only');eq(c.stocks({...s,rows:Array(20).fill(s.rows[0])}).rows.length,20,'Twenty rows accepted');
for(const change of[{scope:'unknown'},{scope:'other'},{otherDomestic:'other'},{otherDomestic:'unknown'},{confirmed:false},{year:'2022'},{year:'2027'},{year:2025},{year:'2026',coverage:'complete'},{coverage:'sofar'},{coverage:'unknown'},{rows:[]},{rows:Array(21).fill(s.rows[0])},{rows:[null]},{rows:[{sell:'0',buy:'0',fee:'0'}]},{rows:[{sell:'-1000',buy:'0',fee:'0'}]},{rows:[{sell:'10000000',buy:'',fee:'0'}]},{rows:[{sell:'10000000',buy:'6500000',fee:''}]}])reject(()=>c.stocks({...s,...change}),'Stock guard '+JSON.stringify(change));
// Independently use progressive slices + exact fractions rather than production offsets/partial().
const cases=[];for(const sold of['2023-01-01','2026-05-09','2026-05-10','2026-10-23'])for(const acquired of['2010-01-01','2016-01-01','2022-01-02','2023-01-02'])if(acquired<sold)for(const sell of['1200000001','1500000017','500000000001'])for(const regime of['general','one']){if(regime==='one'&&c.years(acquired,sold)<2)continue;cases.push({...h,acquired,contract:sold,sold,sell,buy:'100000003',expense:'30000007',regime,residence:'period',residenceStart:acquired,residenceEnd:sold});}
for(const regime of['general','surcharge2','surcharge3'])for(const acquired of['2026-01-01','2025-01-01','2023-01-01'])for(const sell of['200000001','3000000001','900000000001'])cases.push({...h,acquired,sold:'2026-10-23',contract:'2026-10-23',regime,houses:regime==='surcharge2'?'2':'3',transferRegulated:'yes',sell,buy:'100000001',expense:'0'});
const py=String.raw`
import sys,json,datetime
from fractions import Fraction as F
def years(a,b):
 a=datetime.date.fromisoformat(a);b=datetime.date.fromisoformat(b)
 return b.year-a.year-((b.month,b.day)<(a.month,a.day))
def tax(b):
 l=[0,14000000,50000000,88000000,150000000,300000000,500000000,1000000000,10**12];r=[6,15,24,35,38,40,42,45]
 return sum(F(max(0,min(b,l[i+1])-l[i])*r[i],100) for i in range(8))
out=[]
for x in json.loads(sys.argv[1]):
 held=years(x['acquired'],x['sold']);live=years(x['residenceStart'],x['residenceEnd']) if x['residence']=='period' else 0;sell,buy,ex=map(int,[x['sell'],x['buy'],x['expense']]);g=sell-buy-ex;reg=x['regime'];sur=20 if reg=='surcharge2' else 30 if reg=='surcharge3' else 0
 rate=0 if sur or held<3 else min(held*4,40)+min(live*4,40) if reg=='one' and live>=2 else min(held*2,30)
 portion=F(max(0,sell-1200000000),sell) if reg=='one' else F(1);tg=int(max(0,g)*portion);ded=int(max(0,g)*F(rate,100)*portion);income=tg-ded;base=max(0,income-2500000);ordinary=int(tax(base));surcharged=int(tax(base)+F(base*sur,100));short=70 if held<1 else 60 if held<2 else 0;shorttax=int(F(base*short,100));nat=max(surcharged,shorttax);local=nat//10
 out.append([held,live,rate,g,tg,ded,income,base,ordinary,surcharged,shorttax,nat,local,nat+local])
print(json.dumps(out))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',py,JSON.stringify(cases)],{encoding:'utf8',maxBuffer:2000000}));cases.forEach((x,i)=>{const r=c.housing(x);eq(['heldYears','residentYears','rate','gain','taxableGain','deduction','income','base','ordinary','surcharged','shortTax','national','local','total'].map(k=>r[k]),oracle[i],'Independent complete scenario '+i);});
for(const b of[0,1,13999999,14000000,14000001,49999999,50000000,50000001,87999999,88000000,88000001,149999999,150000000,150000001,299999999,300000000,300000001,499999999,500000000,500000001,999999999,1000000000,1000000001]){const o=execFileSync('python3',['-c',`from fractions import Fraction as F\nb=${b}\nl=[0,14000000,50000000,88000000,150000000,300000000,500000000,1000000000,10**12]\nr=[6,15,24,35,38,40,42,45]\nprint(int(sum(F(max(0,min(b,l[i+1])-l[i])*r[i],100) for i in range(8))))`],{encoding:'utf8'});eq(c.taxNumerator(BigInt(b))/100n,BigInt(o.trim()),'Independent bracket '+b);}
const stockCases=[];for(let n=1;n<=20;n++)for(const loss of[false,true])stockCases.push({...s,rows:Array.from({length:n},(_,i)=>({sell:String(10000003+i*70000001),buy:String(loss?1000000001:5000003+i*30000001),fee:String(17+i*19)}))});
stockCases.push({...s,rows:Array(20).fill({sell:'1000000000000',buy:'1',fee:'0'})});
const stockOracle=JSON.parse(execFileSync('python3',['-c',String.raw`import sys,json
from fractions import Fraction as F
out=[]
for x in json.loads(sys.argv[1]):
 rows=x['rows'];sell=sum(int(r['sell']) for r in rows);buy=sum(int(r['buy']) for r in rows);fee=sum(int(r['fee']) for r in rows);gain=sell-buy-fee;base=max(0,gain-2500000);national=int(F(base,5));local=int(F(base,50));out.append([sell,buy,fee,gain,base,national,local,national+local])
print(json.dumps(out))`,JSON.stringify(stockCases)],{encoding:'utf8'}));stockCases.forEach((x,i)=>{const r=c.stocks(x);eq(['sell','buy','fee','gain','base','national','local','total'].map(k=>r[k]),stockOracle[i],'Independent annual stocks '+i);});
console.log(`${checks} capital-gains assertions passed; ${cases.length} housing +${stockCases.length} stock independent Fraction scenarios plus23 bracket boundaries; conditional arithmetic, not legal certification.`);
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
