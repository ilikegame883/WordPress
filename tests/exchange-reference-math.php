<?php
/** php tests/exchange-reference-math.php; isolated Node arithmetic, no DB/network. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),api=require('./wp-content/mu-plugins/assets/exchange-reference.js');let checks=0;
const ok=(v,m)=>{assert.ok(v,m);checks++;},eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;};
const now=Date.parse('2026-10-25T10:00:00Z'),data={schema:1,base:'EUR',date:'2026-10-23',received_at:Math.floor(now/1000)-120,source_state:'live',rates:{KRW:'1400',USD:'1.25',EUR:'1',JPY:'200',CNY:'8',GBP:'0.8',THB:'40',PHP:'60'}};
ok(api.validReference(data,now),'Complete current reference accepted');
for(const [raw,expected]of[['100',100],['1,000.50',1000.5],['0.000001',0.000001],['1000000000000',1e12],[' 100 ',100]])eq(api.parseAmount(raw),expected,'Strict numeric input '+raw);
for(const raw of['','0','-1','100garbage','50만원','100달러','1e3','Infinity','1,00','1000,000','1.0000001','1000000000001','00.1',[],null]){let bad=false;try{api.parseAmount(raw);}catch(e){bad=true;}ok(bad,'Reject malformed amount');}
eq(api.convert(100,'USD','KRW',data.rates),112000,'EUR base cross-conversion direction');
eq(api.convert(100,'JPY','KRW',data.rates),700,'JPY amount is per single yen');
eq(api.convert(700,'KRW','JPY',data.rates),100,'JPY inverse uses correct scale');
for(const from of api.currencies)for(const to of api.currencies){const a=12345.6789,c=api.convert(a,from,to,data.rates),back=api.convert(c,to,from,data.rates);ok(Math.abs(back-a)<1e-8,'All64 direction/roundtrip combinations');}
for(const [field,value]of[['schema',2],['base','USD'],['date','2026-02-30'],['date','2026-10-26'],['date','2026-10-17'],['received_at',Math.floor(now/1000)-3600],['received_at',Math.floor(now/1000)+301],['source_state','fallback']]){const d=structuredClone(data);d[field]=value;ok(!api.validReference(d,now),'Invalid reference/ref-age/receipt rejected '+field);}
for(const currency of api.currencies){const d=structuredClone(data);delete d.rates[currency];ok(!api.validReference(d,now),'Missing supported currency fails closed');}
for(const value of ['0','-1','NaN','1e2',100,[]]){const d=structuredClone(data);d.rates.USD=value;ok(!api.validReference(d,now),'Invalid quoted rate refused');}
eq(api.format(0.00000001),'< 0.000001','Positive tiny result not rendered zero');eq(api.format(1234.1234567),'1,234.123457','Final six-place display rounding');
let bad=false;try{api.convert(100,'VND','KRW',data.rates);}catch(e){bad=true;}ok(bad,'Unsupported currency cannot use an old fixed rate');
bad=false;try{api.convert(Number.MAX_VALUE,'USD','KRW',data.rates);}catch(e){bad=true;}ok(bad,'Overflow/unsafe output refused');
console.log(`${checks} isolated exchange arithmetic/reference checks passed; fictional fixtures, no network.`);
JS;
$p=proc_open(array('node','-'),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
