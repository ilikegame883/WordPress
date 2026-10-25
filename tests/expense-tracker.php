<?php
/** php tests/expense-tracker.php — isolated storage/math/backup fixtures; no actual browser data/DB/network. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),c=require('./wp-content/mu-plugins/assets/expense-tracker-core.js');let checks=0;
const eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;},ok=(v,m)=>{assert.ok(v,m);checks++;},bad=(f,m)=>{assert.throws(f,undefined,m);checks++;};
function storage(initial={}){const map=new Map(Object.entries(initial));return{map,writes:0,getItem(k){return map.has(k)?map.get(k):null;},setItem(k,v){this.writes++;if(this.fail)throw Object.assign(Error('fixture'),{name:'QuotaExceededError'});map.set(k,v);},removeItem(k){map.delete(k);}};}
const empty={data:{},budget:{},fixed:[]},state={data:{'2026-10':[{id:'one',date:'2026-10-21',type:'income',amount:100000,category:'급여',memo:''},{id:'two',date:'2026-10-22',type:'expense',amount:12345,category:'식비',memo:'=1+2'},{id:'three',date:'2026-10-22',type:'expense',amount:5000,category:'교통비',memo:'"쉼표,\n메모"'}],'2025-10':[{id:'older',date:'2025-10-01',type:'expense',amount:1,category:'__proto__',memo:'<img onerror="x">'}]},budget:{default:10000,'2026-10':20000},fixed:[{category:'주거비',amount:500,memo:'임의 예시'}]};
eq(c.validate(state),state,'Valid complete legacy state, dangerous-looking text retained as data');
for(const[v,n]of[['1',1],['1,000',1000],['1000000000000',1e12],[' 500 ',500]])eq(c.amount(v),n,'Exact won');
eq(c.amount('0',true),0,'Zero budget explicitly supported');
for(const v of['','0','-1','1.5','-1.5oops','1e3','1,00','1,0000','1000,000','50만원','NaN','Infinity','1000000000001',null,[],1])bad(()=>c.amount(v),'Strict amount rejects '+v);
for(const d of['2024-02-29','2000-02-29','0096-02-29','2026-12-31'])ok(c.date(d),'Valid date');
for(const d of['2026-02-29','1900-02-29','2026-04-31','0000-01-01','2026-13-01','2026-01-00','2026-01-32','bad'])eq(c.date(d),false,'Invalid date');
const s=storage({'tg_expense_data':JSON.stringify(state.data),'tg_expense_budget':JSON.stringify(state.budget),'tg_expense_fixed':JSON.stringify(state.fixed),unrelated:'keep'}),store=c.createStore(s);
eq(store.read(),state,'Read all legacy groups');eq(s.writes,0,'Reading never migrates/writes');
const original=[...s.map];const next=structuredClone(state);next.budget['2026-11']=0;store.commit(next,'revision-one');eq(s.writes,1,'One-key atomic write');eq(c.createStore(s).read(),next,'Reload envelope contains all groups');
for(const[k,v]of original)eq(s.getItem(k),v,'Legacy and unrelated records unchanged on migration');
const snapshot=store.snapshot();snapshot.data={};eq(store.snapshot(),next,'Snapshot mutation cannot change stored state');
s.fail=true;bad(()=>store.commit(empty,'revision-two'),'Quota failure surfaced');eq(store.snapshot(),next,'No phantom successful state');eq(c.createStore(s).read(),next,'Failed write preserves previous persisted state');s.fail=false;
s.map.set('tg_expense_data','changed-in-an-old-tab');bad(()=>store.commit(empty,'revision-three'),'Legacy conflict prevents overwrite');eq(c.createStore(s).read(),next,'Conflict not silent data loss');
const a=c.createStore(s),b=c.createStore(s);a.read();b.read();a.commit(state,'newer');bad(()=>b.commit(empty,'stale'),'Second tab fingerprint mismatch');
for(const malformed of['{bad','[]','null','"text"','{"2026-10":{}}']){const m=storage({'tg_expense_data':malformed}),st=c.createStore(m);bad(()=>st.read(),'Invalid legacy not empty');eq(m.getItem('tg_expense_data'),malformed,'Malformed original preserved');eq(m.writes,0,'No automatic repair');eq(st.raw().tg_expense_data,malformed,'Raw rescue preserves exact invalid text');}
for(const mutate of[s=>s.data['2026-10'][0].amount=-1,s=>s.data['2026-10'][0].amount=1.5,s=>s.data['2026-10'][0].amount='100',s=>s.data['2026-10'][0].date='2026-02-30',s=>s.data['2026-10'][1].id='one',s=>s.data['2026-10'][0].type='other',s=>s.data['2026-10'][0].memo='x'.repeat(2001),s=>s.data['2026-10'][0].category='',s=>s.budget.other=1,s=>s.fixed[0].amount=0,s=>s.fixed={},s=>s.data=[]]){const x=structuredClone(state);mutate(x);bad(()=>c.validate(x),'Malformed schema rejected without coercion');}
const backup=c.backup(state,'2026-10-25T10:00:00Z');eq(c.parseBackup(backup),state,'Complete exact JSON roundtrip including budgets/fixed/text');eq(c.parseBackup('\uFEFF'+backup),state,'BOM accepted');
for(const raw of['{}','invalid',JSON.stringify({format:'nalkkul-expense-backup',version:2,createdAt:'2026-10-25',state}),JSON.stringify({format:'nalkkul-expense-backup',version:1,createdAt:'bad',state}),JSON.stringify({format:'nalkkul-expense-rescue',raw:{}}),'x'.repeat(c.MAX_BYTES+1)])bad(()=>c.parseBackup(raw),'Unknown/oversized backup fails');
for(const v of['=1+2','+SUM(A1:A2)','-1','@fn','\t=1','\r=1','\n=1','  =1','＝1','＋1','－1','＠a'])ok(c.csvCell(v).startsWith('"\''),'Dangerous CSV text prefixed');
eq(c.csvCell('plain, "memo"'),'"plain, ""memo"""','CSV delimiter and quotes preserved');ok(c.csv(state).includes('"\'=1+2"'),'CSV formula-like memo not emitted bare');ok(c.csv(state).includes('""쉼표,\n메모""'),'Quoted multiline memo');
eq(c.escape('<img "x" & \'y\'>'),'&lt;img &quot;x&quot; &amp; &#39;y&#39;&gt;','HTML escaping');
const years=state.data['2026-10'],inc=years.filter(x=>x.type==='income').reduce((n,x)=>n+x.amount,0),exp=years.filter(x=>x.type==='expense').reduce((n,x)=>n+x.amount,0);eq([inc,exp,inc-exp,(100*(inc-exp)/inc).toFixed(1)],[100000,17345,82655,'82.7'],'Reproducible hypothetical exact-won example');
console.log(`${checks} isolated ledger checks passed; synthetic in-memory storage only, no DB/network/real financial records.`);
JS;
$p=proc_open(array('node','-'),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
