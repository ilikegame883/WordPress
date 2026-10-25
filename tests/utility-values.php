<?php
/** php tests/utility-values.php; isolated math/Unicode/parser tests, no WordPress/network/storage. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code=<<<'JS'
'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),core=require(process.cwd()+'/wp-content/mu-plugins/assets/utility-values-core.js');let checks=0;
const eq=(a,b,m)=>{assert.deepEqual(a,b,m);checks++;},close=(a,b)=>{assert.ok(Math.abs(a-b)<=Math.max(1,Math.abs(b))*1e-12);checks++;},bad=(fn)=>{assert.throws(fn);checks++;};
for(const x of['',' ','1oops','1,000','NaN','Infinity','1e309','1e-400','0x10'])bad(()=>core.number(x));
for(const [x,n]of[['0',0],['-0',-0],['.5',.5],['-1.5',-1.5],['1e3',1000]])eq(core.number(x),n);
for(const [type,input,expected]of[['hex','ff0000','#FF0000'],['rgb','rgb(255, 0, 0)','#FF0000'],['rgb','0,255,0','#00FF00'],['hsl','hsl(360, 100%, 50%)','#FF0000'],['hsl','240,100,50','#0000FF'],['hsl','0,0,50','#808080'],['hsl','60,100,50','#FFFF00']])eq(core.color(input,type),expected);
for(const [type,input]of[['hex','#fff'],['hex','#00000080'],['hex','#AABBCCoops'],['rgb','-1,2,3'],['rgb','256,0,0'],['rgb','1.5,0,0'],['rgb','abc1,2,3'],['rgb','rgb(1,2,3)junk'],['rgb','1 2 3'],['rgb','1,2,3,0.5'],['hsl','361,100,50'],['hsl','0,101,50'],['hsl','-1,0,0'],['hsl','0,0,50blah']])bad(()=>core.color(input,type));
for(const r of[0,1,127,128,254,255])for(const g of[0,127,255])for(const b of[0,127,255]){const h=core.rgbToHsl(r,g,b),a=core.hslToRgb(h.h,h.s,h.l);assert.ok([a.r-r,a.g-g,a.b-b].every(x=>Math.abs(x)<=1),'Rounded HSL round trip within one 8-bit channel step');checks++;}
for(const [s,chars,bytes]of[['',0,0],['가 A😀',4,9],['😀',1,4],['e\u0301',2,3],['👨‍👩‍👧‍👧',7,25],['🇰🇷',2,8],['\ud800',1,3],['a\nb',3,3]]){const c=core.count(s);eq(c.chars,chars,'Codepoints');eq(c.bytes,bytes,'UTF8');}
eq(core.count('가 A😀').charsNS,3);eq(core.count('  a b\n\nc ').words,3);eq(core.count('a\n\nb').paragraphs,2);eq(core.count('a. b!?').sentences,2);eq(core.count('a'.repeat(201)).ms200,2);
const ctx={};vm.createContext(ctx);vm.runInContext(fs.readFileSync('wp-content/mu-plugins/assets/utility-values-core.js','utf8'),ctx);eq(ctx.NalkkulValues.count('😀').bytes,null,'Missing TextEncoder no fake byte count');
for(const [category,from,to,value,expected]of[['length','m','cm',1,100],['length','inch','cm',1,2.54],['length','mile','km',1,1.609344],['weight','lb','g',1,453.59237],['weight','oz','lb',16,1],['area','acre','sqm',1,4046.8564224],['area','pyeong','sqm',1,3.305785],['volume','gallon','cup',1,16],['volume','cup','tbsp',1,16],['volume','tbsp','tsp',1,3],['speed','kmh','ms',36,10],['speed','knot','kmh',1,1.852],['data','KiB','B',1,1024],['data','MiB','KiB',1,1024],['temperature','F','C',32,0],['temperature','F','C',-40,-40],['temperature','K','C',0,-273.15]])close(core.convert(value,from,to,category),expected);
for(const [category,units]of Object.entries(core.units))for(const from of Object.keys(units))for(const to of Object.keys(units)){const value=category==='temperature'?300:12.345;close(core.convert(core.convert(value,from,to,category),to,from,category),value);}
bad(()=>core.convert('1e309','m','cm','length'));bad(()=>core.convert('1e308','km','mm','length'));bad(()=>core.convert('-1','K','C','temperature'));bad(()=>core.convert(1,'KB','B','data'));bad(()=>core.convert(1,'toString','m','length'));eq(core.format(1e-12),'1e-12');
console.log(JSON.stringify({checks,scope:'Isolated strict parsers, rounded RGB/HSL, codepoint/UTF8 and declared unit math only; no provider/real records/publisher or AdSense certification.'}));
JS;
$p=proc_open(array('node','-'),array(0=>array('pipe','r'),1=>STDOUT,2=>STDERR),$pipes,dirname(__DIR__));if(!is_resource($p)){exit(1);}fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
