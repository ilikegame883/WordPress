/* Fixed-rate monthly comparison model; input stays in the browser. */
(function(root){
'use strict';
var names={equal_payment:'원리금균등',equal_principal:'원금균등',bullet:'만기일시'};
function fail(message){throw new Error(message);}
function principalValue(raw){
 if(typeof raw!=='string'||! /^(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)$/.test(raw.trim()))fail('대출 원금은 원 단위 정수로 입력하세요. 예: 10000000 또는 10,000,000');
 var n=Number(raw.trim().replace(/,/g,''));if(!Number.isSafeInteger(n)||n<1||n>1000000000000)fail('대출 원금은 1원~1조원 범위로 입력하세요.');return n;
}
function rateValue(raw){
 if(typeof raw!=='string'||! /^(?:[0-9]+)(?:\.[0-9]{1,4})?$/.test(raw.trim()))fail('연 이율은 0~100% 숫자로 입력하세요. 소수 넷째 자리까지 지원합니다.');
 var parts=raw.trim().split('.'),n=Number(parts[0])*10000+Number((parts[1]||'').padEnd(4,'0'));
 if(!Number.isSafeInteger(n)||n>1000000)fail('연 이율은 0~100% 범위만 지원합니다. 이는 법정 한도나 상품 금리 안내가 아닙니다.');return n;
}
function inputs(input){
 if(!input||typeof input!=='object')fail('입력 조건을 확인하세요.');
 var p=principalValue(input.principal),rate=rateValue(input.rate);
 if(typeof input.period!=='string'||! /^[0-9]+$/.test(input.period.trim()))fail('기간은 정수로 입력하세요. 소수 년은 개월로 바꿔 입력합니다.');
 var count=Number(input.period.trim());if(!Number.isSafeInteger(count)||count<1)fail('기간은 1 이상이어야 합니다.');
 if(input.unit!=='months'&&input.unit!=='years')fail('기간 단위를 확인하세요.');
 var months=count*(input.unit==='years'?12:1);if(months>600)fail('지원 기간은 1~600개월(최대 50년)입니다.');
 if(!Object.hasOwn(names,input.method))fail('지원하는 상환 방식을 선택하세요.');
 return{principal:p,rateUnits:rate,rate:rate/10000,months:months,period:count,unit:input.unit,method:input.method};
}
function interestOn(balance,rate){
 // rate has four decimal percentage places; exact positive half-up rounding to won.
 return Number((BigInt(balance)*BigInt(rate)+6000000n)/12000000n);
}
function regularPayment(p,rate,months){
 // Exact rational annuity formula. Avoid floating cancellation and half-won tie errors.
 var principal=BigInt(p),n=BigInt(months),q=BigInt(rate),d=12000000n,numerator,denominator;
 if(q===0n){numerator=principal;denominator=n;}
 else{var power=(d+q)**n;numerator=principal*q*power;denominator=d*(power-d**n);}
 return Number((2n*numerator+denominator)/(2n*denominator));
}
function schedule(p,rate,months,method){
 var installment=method==='equal_payment'?regularPayment(p,rate,months):0,fixedPrincipal=Math.floor(p/months),balance=p,rows=[],totalInterest=0,totalPayment=0,maxPayment=0;
 for(var month=1;month<=months;month++){
  var interest=interestOn(balance,rate),principal;
  if(month===months)principal=balance;
  else if(method==='equal_payment')principal=Math.min(balance,Math.max(0,installment-interest));
  else if(method==='equal_principal')principal=Math.min(balance,fixedPrincipal);
  else principal=0;
  balance-=principal;var payment=principal+interest;
  totalInterest+=interest;totalPayment+=payment;maxPayment=Math.max(maxPayment,payment);
  rows.push({month:month,payment:payment,principal:principal,interest:interest,balance:balance});
 }
 if(balance!==0||totalPayment!==p+totalInterest||!Number.isSafeInteger(totalPayment))fail('상환표 합계 검증에 실패했습니다.');
 return{method:method,name:names[method],rows:rows,firstPayment:rows[0].payment,lastPayment:rows[months-1].payment,maxPayment:maxPayment,totalInterest:totalInterest,totalPayment:totalPayment,installment:installment};
}
function calculate(input){
 var c=inputs(input),results={};Object.keys(names).forEach(function(method){results[method]=schedule(c.principal,c.rateUnits,c.months,method);});
 return{conditions:c,results:results,selected:results[c.method]};
}
var api={calculate:calculate};
if(typeof module==='object'&&module.exports){module.exports=api;return;}
root.NalkkulLoanCalculator=api;
function init(){
 var app=document.getElementById('nk-loan');if(!app)return;
 var form=app.querySelector('form'),status=app.querySelector('[role=status]'),result=app.querySelector('#nk-loan-result'),button=form.querySelector('[type=submit]');
 function clear(){result.hidden=true;result.textContent='';}
 function fmt(n){return n.toLocaleString('ko-KR')+'원';}
 function paragraph(text){var p=document.createElement('p');p.textContent=text;return p;}
 function makeTable(caption,columns,rows){
  var table=document.createElement('table'),cap=document.createElement('caption');cap.textContent=caption;table.appendChild(cap);
  var head=document.createElement('thead'),tr=document.createElement('tr');columns.forEach(function(c){var th=document.createElement('th');th.scope='col';th.textContent=c;tr.appendChild(th);});head.appendChild(tr);table.appendChild(head);
  var body=document.createElement('tbody');rows.forEach(function(row){var tr=document.createElement('tr');row.forEach(function(value,i){var cell=document.createElement(i===0?'th':'td');if(i===0)cell.scope='row';cell.textContent=value;tr.appendChild(cell);});body.appendChild(tr);});table.appendChild(body);return table;
 }
 function scrollBox(table,label){var box=document.createElement('div');box.className='nk-loan-scroll';box.tabIndex=0;box.setAttribute('role','region');box.setAttribute('aria-label',label);box.appendChild(table);return box;}
 form.addEventListener('input',function(){clear();status.textContent='입력 조건이 바뀌었습니다. 다시 계산하세요.';});
 form.addEventListener('change',function(){clear();status.textContent='입력 조건이 바뀌었습니다. 다시 계산하세요.';});
 form.addEventListener('reset',function(){clear();status.textContent='입력을 초기화했습니다.';});
 form.addEventListener('submit',function(event){
  event.preventDefault();clear();
  try{
   var input={};['principal','rate','period','unit','method'].forEach(function(k){input[k]=form.querySelector('#nk-loan-'+k).value;});var r=calculate(input),c=r.conditions,s=r.selected;
   var h=document.createElement('h3');h.textContent=s.name+' 상환 추정';result.appendChild(h);
   result.appendChild(paragraph('원금 '+fmt(c.principal)+' · 고정 연이율 '+c.rate+'% · '+c.months+'개월 · 월이율=연이율÷12 · 월말 납부 가정'));
   result.appendChild(paragraph('첫 회차 '+fmt(s.firstPayment)+' / 마지막 회차 '+fmt(s.lastPayment)+' / 최대 회차 납부액 '+fmt(s.maxPayment)));
   result.appendChild(paragraph('총 이자 '+fmt(s.totalInterest)+' / 총 상환액 '+fmt(s.totalPayment)+' = 원금 '+fmt(c.principal)+' + 이자 '+fmt(s.totalInterest)));
   result.appendChild(paragraph('같은 원금·고정금리·기간의 세 방식 비교입니다. 표가 넓으면 안쪽을 좌우로 스크롤하세요.'));
   var comparison=Object.keys(names).map(function(k){var x=r.results[k];return[x.name,fmt(x.firstPayment),fmt(x.lastPayment),fmt(x.totalInterest),fmt(x.totalPayment)];});
   result.appendChild(scrollBox(makeTable('상환 방식 비교',['방식','첫 회차','마지막 회차','총 이자','총 상환액'],comparison),'세 상환 방식 비교표, 좌우 스크롤 가능'));
   var details=document.createElement('details'),summary=document.createElement('summary');summary.textContent=s.name+' 전체 '+c.months+'회차 상환표 보기';details.appendChild(summary);
   var rows=s.rows.map(function(row){return[row.month+'회',fmt(row.payment),fmt(row.principal),fmt(row.interest),fmt(row.balance)];});
   details.appendChild(scrollBox(makeTable('선택 방식의 월별 상환 내역',['회차','납부액','상환 원금','이자','납부 후 잔액'],rows),'월별 상환표, 좌우 스크롤 가능'));result.appendChild(details);
   result.appendChild(paragraph('월별 이자를 원 단위 반올림하고 원금 잔여분은 마지막 회차에 조정했습니다. 일수·휴일·수수료·금리 변경은 반영하지 않습니다. 만기일시는 마지막 원금 납부액도 반드시 확인하세요.'));
   result.hidden=false;status.textContent='계산했습니다. 요약과 상환표는 같은 원 단위 금액을 합산합니다.';
  }catch(error){status.textContent=error.message||'입력값을 확인하세요.';}
 });
 button.disabled=false;status.textContent='원금·금리·기간을 입력한 뒤 계산하세요.';
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})(typeof globalThis!=='undefined'?globalThis:this);
