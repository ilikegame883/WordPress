<?php
/** php tests/capital-gains-audit.php — historical parser only; old browser probe lives in Git283ed72880. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
'use strict';
const assert=require('node:assert/strict'),vm=require('node:vm'),{execFileSync}=require('node:child_process');
const source=execFileSync('git',['show','1b11fd213b:wp-content/mu-plugins/capital-gains-tax.php'],{encoding:'utf8'}),parser=source.match(/function parseNum\(v\)\{[\s\S]*?\n\}/)[0];const context={};vm.runInNewContext(parser+';this.parse=parseNum;',context);let checks=0;const parserDefects=[];
for(const[input,observed]of[['-1000',1000],['1.5',15],['1e6',16],['1,23',123],['abc',0],['9007199254740993',9007199254740992]]){assert.equal(context.parse(input),observed);checks++;parserDefects.push({input,observed,expected:'reject, never silently reinterpret'});}
console.log(JSON.stringify({mode:'Historical parser defects only; legacy browser probe archived in283ed72880',checks,parserSnapshot:'1b11fd213b',parserDefects,productionWrites:false}));
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
