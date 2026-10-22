/* 2026 resident employee monthly projection. No API, storage or submitted input. */
(function(root){
'use strict';
var table=typeof module==='object'&&module.exports?require('./salary-tax-table.js'):root.NalkkulSalaryTaxTable;
function fail(message){throw new Error(message);}
function amount(raw,scale,label,allowZero){
  if(typeof raw!=='string'||!/^\d+(?:\.\d{1,2})?$/.test(raw.trim()))fail(label+'은 숫자로 입력하세요. 연봉만 소수 둘째 자리까지 허용합니다.');
  var parts=raw.trim().split('.');
  if(scale===1&&parts.length>1)fail(label+'은 정수 원으로 입력하세요.');
  var n=Number(parts[0])*scale+(parts[1]?Number(parts[1].padEnd(2,'0'))*scale/100:0);
  if(!Number.isSafeInteger(n)||n<0||(!allowZero&&n===0)||n>12000000000)fail(label+' 입력 범위를 확인하세요.');
  return n;
}
function integer(raw,min,max,label){
  if(typeof raw!=='string'||!/^\d+$/.test(raw))fail(label+'을 확인하세요.');
  var n=Number(raw);if(!Number.isInteger(n)||n<min||n>max)fail(label+' 범위를 확인하세요.');return n;
}
function ten(n){return Math.floor(n/10)*10;}
function taxBase(wage,family){
  if(!table||!Array.isArray(table.rows)||table.rows.length!==646)fail('공식 세액표를 불러오지 못했습니다. 페이지를 새로고침하세요.');
  if(wage<770000)return 0;
  if(wage<10000000){
    var row=table.rows.find(function(r){return wage>=r[0]&&wage<r[1];});
    if(!row||!Number.isInteger(row[family+1]))fail('급여 구간의 세액을 확인할 수 없습니다.');
    return row[family+1];
  }
  var base=table.atTenMillion[family-1];
  if(wage===10000000)return base;
  // Official XLSX sheet2 rows 652–662. These are NOT annual income-tax brackets.
  if(wage<=14000000)return base+25000+(wage-10000000)*343/1000;
  if(wage<=28000000)return base+1397000+(wage-14000000)*3724/10000;
  if(wage<=30000000)return base+6610600+(wage-28000000)*392/1000;
  if(wage<=45000000)return base+7394600+(wage-30000000)*4/10;
  if(wage<=87000000)return base+13394600+(wage-45000000)*42/100;
  return base+31034600+(wage-87000000)*45/100;
}
function calculate(input){
  var annual=amount(input.annual,10000,'연봉',false);
  var gross=Math.floor(annual/12);
  var excluded=amount(input.excluded,1,'월 제외액',true);
  if(excluded>gross)fail('월 제외액은 가정 월 지급액을 넘을 수 없습니다.');
  var wage=gross-excluded;
  var month=integer(input.month,1,12,'2026년 적용월');
  var family=integer(input.family,1,11,'공제대상 가족 수');
  var children=integer(input.children,0,10,'공제대상 자녀 수');
  if(children>=family)fail('자녀 수는 본인을 포함한 공제대상 가족 수보다 작아야 합니다.');
  var percent=integer(input.percent,80,120,'원천징수 비율');
  if([80,100,120].indexOf(percent)===-1)fail('원천징수 비율은 80·100·120%만 지원합니다.');
  var minimum=month<7?400000:410000,maximum=month<7?6370000:6590000;
  var pensionBase=Math.min(maximum,Math.max(minimum,Math.floor(wage/1000)*1000));
  var insurance;
  if(input.mode==='estimate'){
    var health=Math.min(4591740,Math.max(10080,Math.floor(wage*3595/1000000)*10));
    insurance=[Math.floor(pensionBase*475/100000)*10,health,Math.floor(health*9448/719000)*10,Math.floor(wage*9/10000)*10];
  }else if(input.mode==='actual'){
    insurance=['pension','health','care','employment'].map(function(k){return amount(input[k],1,'명세서 보험료',true);});
  }else fail('보험료 계산 방식을 확인하세요.');
  var childCredit=children===0?0:month<3?(children===1?12500:29160+(children-2)*25000):(children===1?20830:45830+(children-2)*33330);
  var base=taxBase(wage,family);
  var tax100=ten(Math.max(0,base-childCredit));
  var selectedTax=Math.floor(tax100*percent/1000)*10;
  // Income Tax Act art.86: this general monthly wage model does not collect under 1,000 won.
  var income=selectedTax<1000?0:selectedTax;
  var local=Math.floor(income/100)*10;
  var total=insurance.reduce(function(a,b){return a+b;},0)+income+local;
  if(total>gross)fail('공제 합계가 월 지급액을 넘습니다. 가입 예외·저보수·명세서 입력을 확인하세요. 자동 추정은 일반 가입자 가정입니다.');
  return {annual:annual,gross:gross,wage:wage,excluded:excluded,month:month,family:family,children:children,percent:percent,mode:input.mode,
    pensionBase:pensionBase,pensionMin:minimum,pensionMax:maximum,insurance:insurance,tableBase:base,childCredit:childCredit,tax100:tax100,selectedTax:selectedTax,smallTaxWaived:selectedTax>0&&selectedTax<1000,income:income,local:local,total:total,net:gross-total,annualized:(gross-total)*12};
}
var api={calculate:calculate,amount:amount,taxBase:taxBase};
if(typeof module==='object'&&module.exports){module.exports=api;return;}
root.NalkkulSalaryCalculator=api;
function init(){
  var app=document.getElementById('nk-salary');if(!app)return;
  var form=app.querySelector('form'),status=app.querySelector('[role=status]'),result=app.querySelector('#nk-salary-result');
  var button=form.querySelector('[type=submit]'),mode=form.querySelector('#nk-salary-mode'),actual=form.querySelector('#nk-salary-actual');
  function invalidate(){result.hidden=true;result.textContent='';status.textContent='입력 조건이 바뀌었습니다. 다시 계산하세요.';}
  function sync(){var manual=mode.value==='actual';actual.hidden=!manual;actual.querySelectorAll('input').forEach(function(el){el.disabled=!manual;});}
  function fmt(n){return n.toLocaleString('ko-KR')+'원';}
  form.addEventListener('input',invalidate);form.addEventListener('change',function(){sync();invalidate();});
  form.addEventListener('reset',function(){result.hidden=true;result.textContent='';status.textContent='입력을 초기화했습니다.';mode.value='estimate';sync();});
  form.addEventListener('submit',function(e){
    e.preventDefault();result.hidden=true;result.textContent='';
    try{
      var input={};['annual','excluded','month','family','children','percent','mode','pension','health','care','employment'].forEach(function(k){input[k]=form.querySelector('#nk-salary-'+k).value;});
      var r=calculate(input);
      var heading=document.createElement('h3');heading.textContent='월 실수령 추정액 '+fmt(r.net);result.appendChild(heading);
      var context=document.createElement('p');context.textContent='2026년 '+r.month+'월 · 가족 '+r.family+'명 · 공제대상 자녀 '+r.children+'명 · 원천징수 '+r.percent+'% · '+(r.mode==='actual'?'보험료 직접 입력':'보험료 일반 가입자 추정');result.appendChild(context);
      var rows=[['가정 월 지급액 (연봉÷12, 원 미만 버림)',r.gross],['월 제외액',r.excluded],['간이세액표 적용 월급여',r.wage],['국민연금',r.insurance[0]],['건강보험',r.insurance[1]],['장기요양보험',r.insurance[2]],['고용보험',r.insurance[3]],['근로소득세',r.income],['지방소득세',r.local],['공제 합계',r.total],['동일 조건 12개월 환산 (올해 확정 수령액 아님)',r.annualized]];
      var t=document.createElement('table');t.innerHTML='<caption>입력 조건별 월 지급액과 공제 내역</caption><thead><tr><th scope="col">항목</th><th scope="col">금액</th></tr></thead>';
      var tbody=document.createElement('tbody');rows.forEach(function(row){var tr=document.createElement('tr'),th=document.createElement('th'),td=document.createElement('td');th.scope='row';th.textContent=row[0];td.textContent=fmt(row[1]);tr.append(th,td);tbody.appendChild(tr);});t.appendChild(tbody);result.appendChild(t);
      var note=document.createElement('p');note.textContent='세액표: '+(r.month<3?'2024-03-01 시행표 (2026년 1~2월)':'2026-03-01 시행표')+' · 자녀 공제 전 세액 '+fmt(Math.floor(r.tableBase))+' · 자녀 공제 '+fmt(r.childCredit)+' · 100% 산출세액 (소액 부징수 전) '+fmt(r.tax100)+'. '+(r.smallTaxWaived?'선택 비율 반영 세액이 1,000원 미만이어서 소액 부징수로 소득세·지방소득세 0원을 반영했습니다. ':'')+(r.mode==='estimate'?'국민연금 가정 기준소득월액 '+fmt(r.pensionBase)+' (범위 '+fmt(r.pensionMin)+'~'+fmt(r.pensionMax)+').':'보험료는 입력값 그대로 반영했습니다.');result.appendChild(note);
      result.hidden=false;status.textContent='계산했습니다. 조건과 추정 범위를 함께 확인하세요.';
    }catch(error){status.textContent=error.message||'입력값을 확인하세요.';}
  });
  sync();button.disabled=false;status.textContent='연봉과 조건을 입력한 뒤 계산하세요.';
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})(typeof globalThis!=='undefined'?globalThis:this);
