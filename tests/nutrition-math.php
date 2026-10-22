<?php
/** php tests/nutrition-math.php — exact-rational basis/quantity/unknown propagation. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$js= <<<'JS'
const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process'),math=require('./wp-content/mu-plugins/assets/food-nutrition.js');let checks=0;
const eq=(a,b,m)=>{checks++;assert.deepEqual(a,b,m);},item={FOOD_NM_KR:'가상',FOOD_CD:'T1',SERVING_SIZE:'100g',nutrients:{}};
for(const k of Object.keys(math.fields))item.nutrients[k]='0';Object.assign(item.nutrients,{calories:'130.000',sodium:'349.000',fat:'4.03',sugar:'',fiber:'<0.1'});
const r=math.convert(item,'150');eq(math.format(r.values.calories),'195','Example calories');eq(math.format(r.values.sodium),'523.5','Example sodium');eq(math.format(r.values.fat),'6.05','Exact half-hundredth rounding');eq(r.values.sugar,null,'Blank is unknown');eq(r.values.fiber,null,'Inequality not silently numeric');eq(math.format(r.values.protein),'0','Explicit0 distinct');
eq(math.format(math.totals([r,r]).calories),'390','Sum fractions before display rounding');eq(math.totals([r,r]).sugar,null,'Unknown blocks aggregate');eq(math.format({n:1n,d:100000n}),'<0.01','Positive small not zero');
eq(math.basis('100mL').unit,'mL','Volume unit retained');eq(math.basis('100ml').unit,'mL','Case insensitive canonical volume');eq(math.basis('2.5 g').n,25n,'Decimal basis supported');
for(const basis of['','1인분','100kcal','100mg','100g (1봉)','0g','-100g'])eq(math.basis(basis),null,'No guessed basis '+basis);
for(const v of['','-1','<0.1','미량','N/A','1e2','1,000',undefined,0])eq(math.decimal(v),null,'Whole source value not coerced '+v);
for(const v of['','0','-1','1e2','1.001','100000.01','1,000','1g',NaN,100]){checks++;assert.throws(()=>math.convert(item,v),Error,'Invalid quantity '+v);}
checks++;assert.throws(()=>math.convert({...item,SERVING_SIZE:'100kcal'},'100'),Error,'No density/energy conversion');
const cases=[];for(const basis of['1g','100g','100mL','2.5mL'])for(const amount of['0.01','1','2.5','150','100000'])for(const value of['0','0.0001','0.29','4.03','130.000','99999.999'])cases.push({basis,amount,value});
const python=String.raw`
import sys,json,re
from fractions import Fraction as F
out=[]
for c in json.loads(sys.argv[1]):
 v=F(c['value'])*F(c['amount'])/F(re.match(r'[0-9.]+',c['basis']).group());cent=(2*v.numerator*100+v.denominator)//(2*v.denominator)
 if cent==0 and v>0: text='<0.01'
 else:
  w,f=divmod(cent,100);text=format(w,',')+(('.'+str(f).zfill(2).rstrip('0')) if f else '')
 out.append(text)
print(json.dumps(out))
`;
const oracle=JSON.parse(execFileSync('python3',['-c',python,JSON.stringify(cases)],{encoding:'utf8'}));cases.forEach((c,i)=>eq(math.format(math.convert({...item,SERVING_SIZE:c.basis,nutrients:{...item.nutrients,calories:c.value}},c.amount).values.calories),oracle[i],'Independent Fraction '+JSON.stringify(c)));
console.log(checks+' nutrition math assertions passed; '+cases.length+' independent Fraction conversions; no DB/API.');
JS;
$p=proc_open(['node','-'],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));if(!is_resource($p))exit(1);fwrite($pipes[0],$js);fclose($pipes[0]);exit(proc_close($p));
