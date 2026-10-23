<?php
/** php tests/jeonse-audit.php — historical defects, NOT acceptance passes; no DB/API. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';const a=require('node:assert/strict'),vm=require('node:vm'),{execFileSync}=require('node:child_process');const revision='614d6631ae',src=execFileSync('git',['show',revision+':wp-content/mu-plugins/jeonse-safety.php'],{encoding:'utf8'}),script=src.match(/<script>([\s\S]*?)<\/script>/)[1],nodes=new Map();function n(id){if(!nodes.has(id))nodes.set(id,{value:'0',checked:false,style:{},textContent:'',innerHTML:'',scrollIntoView(){}});return nodes.get(id);}const ctx={document:{getElementById:n},alert:msg=>{throw Error('Unexpected alert '+msg);}};vm.runInNewContext(script,ctx);let checks=0;const observations=[];function ok(v,m){checks++;a.ok(v,m);observations.push(m);}function run(values={},flags={}){for(const[k,v]of Object.entries({'tg-js-deposit':'4000','tg-js-market':'10000','tg-js-mortgage':'5500','tg-js-prior-deposit':'0','tg-js-other-debt':'0','tg-js-housing-type':'apt','tg-js-location':'seoul',...values}))n(k).value=v;for(const[k,v]of Object.entries({'tg-js-insurance':false,'tg-js-movein':true,...flags}))n(k).checked=v;ctx.tgJsAnalyze();return n('tg-js-metrics').innerHTML;}
let h=run();ok(h.includes('<dd>가능</dd>'),'HUG yes despite deposit40M+senior55M on reference100M (official ordinary counterexample)');ok(n('tg-js-risk-msg').textContent==='비교적 안전한 전세입니다','Same case arbitrary30-point grade says safe');ok(h.includes('72.5%'),'Recovery assumes5% market cost and1.2x already registered mortgage');
h=run({'tg-js-deposit':'9500','tg-js-mortgage':'0'});ok(h.includes('<dd>가능</dd>'),'Apartment95% says HUG yes under hardcoded150%, unlike ordinary official example');
h=run({'tg-js-deposit':'3000','tg-js-mortgage':'-10000'});ok(h.includes('-70.0%')&&n('tg-js-risk-score').textContent==='5점','Negative senior lien improves ratio/score instead of rejection');
h=run({'tg-js-mortgage':''});ok(h.includes('100.0%'),'Blank senior amount silently equals0 with full modeled recovery');
run({}, {'tg-js-insurance':false});const before=n('tg-js-risk-score').textContent;run({}, {'tg-js-insurance':true});ok(before==='30점'&&n('tg-js-risk-score').textContent==='25점','Insurance intention reduces score without any issued guarantee');
h=run({'tg-js-market':'1e309','tg-js-mortgage':'0'});ok(h.includes('NaN%')||h.includes('Infinity')||h.includes('<dd>가능</dd>'),'Overflow/reference input not checked for finiteness');
ok(src.includes('집주인')&&!/fetch\(|XMLHttpRequest/.test(script),'No landlord/arrears/provider lookup backs advertised diagnosis');
console.log(JSON.stringify({mode:'Historical source defects only, NOT correctness passes',revision,checks,observations,productionWrites:false},null,2));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
