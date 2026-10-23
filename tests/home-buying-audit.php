<?php
/** Pinned defect reproduction, NOT acceptance. Optional real browser: php this-file.php [playwright-path]. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$code = <<<'JS'
'use strict';
const a = require('node:assert/strict'), vm = require('node:vm');
const {execFileSync} = require('node:child_process');
const revision = '6018b8d8c0';
const source = execFileSync('git', ['show', revision + ':wp-content/mu-plugins/home-buying-sim.php'], {encoding: 'utf8'});
let script = source.match(/<script>([\s\S]*?)<\/script>/)[1];
const nodes = new Map(), alerts = [];
function node(id) {
    if (!nodes.has(id)) nodes.set(id, {id, value: '', checked: false, textContent: '', innerHTML: '', style: {},
        events: {}, classList: {toggle() {}}, addEventListener(t, f) {this.events[t] = f;}, focus() {}, scrollIntoView() {}});
    return nodes.get(id);
}
let count = '1', method = 'equal_payment';
const ctx = {document: {getElementById: node, querySelector: q => ({value: q.includes('hbs-count') ? count : method})}, alert: s => alerts.push(s)};
const end = script.lastIndexOf('})();'); a.ok(end > 0);
script = script.slice(0, end) + 'globalThis.audit={calcAcqTax,calcBrokerage,calcLoan,calcCheongScore,fmtWon,schedule:()=>fullSchedule};' + script.slice(end);
vm.runInNewContext(script, ctx);
const observations = [], controls = [], plain = v => JSON.parse(JSON.stringify(v));
function eq(value, expected, label) {a.deepEqual(plain(value), expected, label); observations.push({label, observed: plain(value)});}
function near(value, expected, label) {a.ok(Math.abs(value - expected) < 1e-7, label); controls.push({label, observed: value});}
function run(values = {}, houseCount = '1', repay = 'equal_payment') {
    for (const [k,v] of Object.entries({price:'50000', cash:'20000', area:'84', 'rate-slider':'3.5', 'term-slider':'30',
        homeless:'-1', dependents:'-1', savings:'-1', ...values})) node('hbs-' + k).value = String(v);
    count = houseCount; method = repay; node('hbs-regulated').checked = values.regulated === true;
    node('hbs-calculate').events.click();
}
function score(h, d, s) {for (const [k,v] of Object.entries({homeless:h, dependents:d, savings:s})) node('hbs-'+k).value=String(v); return ctx.audit.calcCheongScore();}
const tax = ctx.audit.calcAcqTax, loan = ctx.audit.calcLoan;
near(tax(50000,1,false).tax, 500, 'Conditional ordinary5억 main-tax1% control, no relief/eligibility certification');
near(tax(66000,1,false).tax, 924, 'Conditional single-home6.6억1.4% main-tax control');
near(ctx.audit.calcBrokerage(50000), 200, 'Seoul ordinary dwelling5억 maximum-before-negotiation control');
near(loan(1200,0,1,'equal_payment').schedule[0].payment,100,'Zero-rate12-month principal-only arithmetic');
near(loan(1200,12,1,'bullet').totalInterest,144,'Fictitious12% bullet annual-interest arithmetic');
near(loan(1200,12,1,'equal_principal').totalInterest,78,'Fictitious12% equal-principal closed-form interest');
eq(tax(66000,2,false).tax,1320,'Nonregulated two-home6.6억 uses flat2%, not ordinary1.4% curve');
run({price:'100000',cash:'100000',area:'100'});
eq(node('hbs-summary').innerHTML.includes('600만원'),true,'Ordinary10억/100㎡ rural tax600만원 instead of conditional0.2%-of-price200만원');
run({price:'50000',cash:'50000',area:'100',regulated:true},'2');
eq(node('hbs-summary').innerHTML.includes('400만원')&&node('hbs-summary').innerHTML.includes('800만원'),true,'8%-branch education400/rural800만원 instead of conditional200/300');
eq(tax(50000,3,false).rate,0.08,'Three-or-more selector has only8% nonregulated, no fourth-home12% branch');
eq((source.match(/hbs-type/g)||[]).length,1,'Officetel/type control occurs only in markup, never read by calculation');
eq(ctx.audit.calcBrokerage(100),1,'100만원 transaction maximum0.6만원 rounded UP to1만원');
eq([score(1,0,1).hScore,score(1,0,1).sScore],[2,2],'One-year homelessness/savings return2/2 rather than4/3');
eq([score(15,6,15).hScore,score(15,6,15).sScore,score(15,6,15).total],[30,16,81],'All maximum controls yield81/84, not84');
eq([score(0,0,0).sScore,score(0,0,.5).sScore],[0,1],'Under6months/6–12months savings off by one');
eq(score(-1,-1,15).total,16,'Incomplete optional score presents16 as total, silently treating unknown categories as0');
eq(/배우자/.test(source),false,'No spouse savings input or scope note despite combined-score provision');
run({cash:'-100'}); eq(node('hbs-loan').value,50100,'Negative cash accepted, increases loan above property price');
run({cash:''}); eq(node('hbs-loan').value,50000,'Unknown blank cash silently treated as confirmed0');
run({cash:'60000'}); eq(node('hbs-loan').value,0,'Excess cash silently clamped to zero loan, no remaining-cash ledger');
run({area:'-10',cash:'50000'}); eq(node('hbs-summary').innerHTML.includes('비과세'),true,'Negative area accepted as rural-tax exemption');
run({area:'0',cash:'50000'}); eq(node('hbs-summary').innerHTML.includes('비과세'),true,'Explicit zero area silently becomes84');
run(); const before=node('hbs-total-amount').textContent; node('hbs-price').value='60000'; node('hbs-price').events.input();
eq(node('hbs-results').style.display==='block'&&node('hbs-total-amount').textContent===before,true,'Dependent price change leaves stale visible result');
node('hbs-price').value=''; node('hbs-calculate').events.click();
eq(alerts.length>0&&node('hbs-results').style.display==='block'&&node('hbs-total-amount').textContent===before,true,'Invalid subsequent price alerts but retains old result');
run({price:'50000',cash:'50000'});
eq([node('hbs-loan').value,node('hbs-total-amount').textContent,node('hbs-monthly-amount').textContent],[0,'5억 750만원','대출 없음'],'Cash equal to price: no loan but750만원 incidental gap not reconciled to available cash');
eq(source.includes('const totalUpfront =')&&source.split('totalUpfront').length===2,true,'Upfront subtotal calculated once but never consumed/displayed');
run({price:'100',cash:'0'}); eq(node('hbs-monthly-amount').textContent,'0만원','100만원 loan first payment around4490won rendered0만원');
run(); const row=ctx.audit.schedule().find(s=>Math.round(s.payment)!==Math.round(s.principal)+Math.round(s.interest));
eq(!!row,true,'Independent rounding in만원 produces a visible payment/principal/interest mismatch');
observations.at(-1).example={month:row.month,paymentMan:Math.round(row.payment),principalMan:Math.round(row.principal),interestMan:Math.round(row.interest)};
eq(source.includes('.tg-hbs-radio-group input{display:none}')&&source.includes('.tg-hbs-toggle input{display:none}'),true,'Repayment/house-count/regulated controls removed from keyboard focus');
eq(/<label[^>]*for=/.test(source),false,'No label-for association on ordinary price/cash/area/select/sliders');
eq(/<noscript/.test(source),false,'No explicit JavaScript-disabled alternative/instruction');
eq(/(?:hbs-(?:ltv|dti|dsr|income|saving-month|target-time))/.test(source),false,'No LTV/DTI/DSR eligibility or monthly-saving timeline controls despite body promises');
console.log(JSON.stringify({mode:'Pinned defect observations, NOT correctness passes or full legal certification',revision,observations:observations.length,referenceControls:controls.length,details:observations,controls,productionWrites:false},null,2));

async function browserProbe(modulePath) {
    const {chromium}=require(modulePath), browser=await chromium.launch({channel:'chrome',args:['--no-sandbox']});
    const url='https://nalkkul.com/'+encodeURIComponent('내집마련-종합-시뮬레이터')+'/', blocked=/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/;
    const records=[],observe=(width,label,value,expected)=>{a.deepEqual(value,expected,label); records.push({width,label,observed:value});};
    async function context(options){const c=await browser.newContext(options); await c.route('**/*',r=>blocked.test(r.request().url())?r.abort():r.continue()); return c;}
    try {
        for(const width of [390,1440]) {
            const c=await context({viewport:{width,height:980}}),p=await c.newPage(); const errors=[],tx=[];let watch=false;
            p.on('pageerror',e=>errors.push(e.message)); p.on('request',r=>{if(watch&&!blocked.test(r.url())&&(r.method()==='POST'||/admin-ajax|hbs-price|hbs-cash/.test(r.url()+(r.postData()||''))))tx.push(r.url().split('?')[0]);});
            const response=await p.goto(url+(width===1440?'?hbs_audit=20261023':''),{waitUntil:'domcontentloaded',timeout:45000}); a.equal(response.status(),200); await p.waitForSelector('#hbs-price');watch=true;
            const f=k=>p.locator('#hbs-'+k),calc=()=>f('calculate').click(),summary=()=>f('summary').innerText();
            async function fill(price='50000',cash='20000',area='84') {await f('price').fill(price);await f('cash').fill(cash);await f('area').fill(area);}
            await fill();await calc();observe(width,'Ordinary result and first12 rows',await f('results').isVisible()&&await f('schedule-body').locator('tr').count()===12,true);
            await f('more-btn').click();observe(width,'Expand actual360-month schedule',await f('schedule-body').locator('tr').count(),360);
            const old=await f('total-amount').innerText(); await f('price').fill('60000');observe(width,'Old result visible after price edit',await f('results').isVisible()&&(await f('total-amount').innerText())===old,true);
            const dialogs=[];p.on('dialog',async d=>{dialogs.push(d.message());await d.dismiss();});await f('price').fill('');await calc();observe(width,'Bad price alert retains preceding result',dialogs.length>0&&await f('results').isVisible()&&(await f('total-amount').innerText())===old,true);
            await fill();await p.locator('label').filter({has:p.locator('input[name="hbs-repay"][value="equal_principal"]')}).click();await calc();
            observe(width,'Second repayment method first-month171만원',await f('monthly-amount').innerText(),'171만원');
            await p.locator('label').filter({has:p.locator('input[name="hbs-repay"][value="bullet"]')}).click();await calc();
            observe(width,'Bullet final-row includes principal',await f('monthly-amount').innerText(),'88만원');
            await f('more-btn').click();observe(width,'Bullet final principal and zero balance',await f('schedule-body').locator('tr').last().locator('td').allTextContents(),['360','30,088만원','30,000만원','88만원','0만원']);
            await p.locator('label').filter({has:p.locator('input[name="hbs-repay"][value="equal_payment"]')}).click();
            await fill('66000','66000');await p.locator('label').filter({has:p.locator('input[name="hbs-count"][value="2"]')}).click();await calc();observe(width,'Nonregulated two-home6.6억 main tax', (await summary()).includes('1,320만원'),true);
            await p.locator('label').filter({has:p.locator('input[name="hbs-count"][value="1"]')}).click();await fill('100000','100000','100');await calc();observe(width,'10억 large dwelling rural tax600만원',(await summary()).includes('600만원'),true);
            await fill();await calc();const apartment=await summary();await f('type').selectOption('officetel');await calc();observe(width,'Officetel selection leaves every tax/fee unchanged',await summary(),apartment);
            await fill('50000','-100');await calc();observe(width,'Negative cash loan50100만원',await f('loan').inputValue(),'50100');
            await fill('50000','');await calc();observe(width,'Blank cash loan50000만원',await f('loan').inputValue(),'50000');
            await fill('50000','50000','-10');await calc();observe(width,'Negative area output says exemption',(await summary()).includes('비과세'),true);
            await fill('100','0');await calc();observe(width,'Small loan monthly0만원',await f('monthly-amount').innerText(),'0만원');
            await f('cheong-toggle').click();await f('homeless').selectOption('15');await f('dependents').selectOption('6');await f('savings').selectOption('15');await calc();observe(width,'Maximum score visible81/84',await f('cheong-score').innerText(),'81');
            await f('homeless').selectOption('-1');await f('dependents').selectOption('-1');await calc();observe(width,'Partial score shown as total16',await f('cheong-score').innerText(),'16');
            observe(width,'Price input no accessible label',await f('price').evaluate(el=>el.labels.length),0);
            observe(width,'Repayment native radio display none',await p.locator('input[name="hbs-repay"]').first().evaluate(el=>getComputedStyle(el).display),'none');
            observe(width,'Collapsed panel no expanded state',await f('cheong-toggle').getAttribute('aria-expanded'),null);
            observe(width,'Core controls/results horizontal overflow',await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
            observe(width,'Observed page JS errors',errors,[]);observe(width,'Observed calculator POST/API input transmission',tx,[]);
            await c.close();
        }
        const c=await context({viewport:{width:390,height:900},javaScriptEnabled:false}),p=await c.newPage();
        const response=await p.goto(url+'?hbs_audit_nojs=20261023',{waitUntil:'domcontentloaded',timeout:45000});a.equal(response.status(),200);
        observe('no-js','Calculation button enabled without script',await p.locator('#hbs-calculate').isEnabled(),true);
        observe('no-js','No app noscript message',await p.locator('.tg-hbs noscript').count(),0);await c.close();
        console.log(JSON.stringify({mode:'Current before-change browser observations, NOT acceptance/real-user study',observations:records.length,records,productionWrites:false},null,2));
    } finally {await browser.close();}
}
if(process.argv[2])browserProbe(process.argv[2]).catch(e=>{console.error(e);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);
fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
