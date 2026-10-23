<?php
/** Pinned historical reproduction, NOT acceptance. Old live probe archived in4a69cedf10. */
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

// Before-change browser expectations are retired. See4a69cedf10; use home-buying-browser.php for acceptance.
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);
fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
