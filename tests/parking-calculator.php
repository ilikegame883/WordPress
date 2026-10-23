<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const a=require('node:assert/strict'),{calculate}=require(process.cwd()+'/wp-content/mu-plugins/assets/parking-info.js');let checks=0,cases=0;
function eq(v,e,m){a.deepEqual(v,e,m);checks++;}
const valid={mode:'metered',basicTime:'30',basicFee:'1000',extraTime:'15',extraFee:'500',duration:'60',basis:'Synthetic tariff assumption',confirmed:true};
for(const bt of[0,1,30,60])for(const fee of[0,1000,1000000000])for(const at of[1,15,60])for(const af of[0,500,1000000000])for(const duration of[0,1,29,30,31,60,1440]){
 let blocks=0,end=bt;while(end<duration){end+=at;blocks++;}if(duration===0)blocks=0;
 const actual=calculate({...valid,basicTime:String(bt),basicFee:String(fee),extraTime:String(at),extraFee:String(af),duration:String(duration)});
 eq(actual.total,BigInt(duration===0?0:fee+blocks*af),'Independent interval-stepping oracle');eq(actual.base+actual.extra,actual.total,'Won ledger');cases++;
}
for(const key of['basicTime','basicFee','extraTime','extraFee','duration'])for(const bad of['','-1','1.2','1e3','Infinity','1,00','01',null,[]]){let threw=false;try{calculate({...valid,[key]:bad});}catch(e){threw=true;}eq(threw,true,'Invalid input '+key);}
for(const patch of[{extraTime:'0'},{duration:'1441'},{basicTime:'1441'},{basicFee:'1000000001'},{extraFee:'1000000001'},{basis:''},{confirmed:false},{mode:'guess'}])a.throws(()=>calculate({...valid,...patch}));
checks+=8;eq(calculate({...valid,basicFee:'1,000',duration:'31'}).total,1500n,'Comma grouping and ceiling');
eq(calculate({mode:'free',duration:'60',basis:'Explicit free assumption',confirmed:true}).total,0n,'Explicit free only, unused prices not read');
eq(calculate({mode:'flat',basicFee:'1000',duration:'0',basis:'Explicit flat assumption',confirmed:true}).total,0n,'Zero time within model');
eq(calculate({mode:'flat',basicFee:'1000',duration:'1440',basis:'Explicit flat assumption',confirmed:true}).total,1000n,'Flat single-visit assumption');
console.log(JSON.stringify({checks,independentCases:cases,scope:'Explicit tariff assumptions, not legal/venue billing certification'}));
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
