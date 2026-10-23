/* Conditional purchase ledger; quoted taxes or explicit rate assumptions, not eligibility. */
(function(root,factory){
 'use strict';
 const loan=typeof module==='object'&&module.exports?require('./loan-calculator.js'):root.NalkkulLoanCalculator;
 const api=factory(loan);
 if(typeof module==='object'&&module.exports)module.exports=api;else{root.NalkkulHomeBuying=api;api.mount();}
})(typeof globalThis!=='undefined'?globalThis:this,function(loan){
 'use strict';
 const MODEL_DATE='2026-10-23',MAX=1000000000000;
 function fail(field,message){const e=Error(message);e.field=field;throw e;}
 function money(v,key){if(typeof v!=='string'||v.length>17||!/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(v.trim()))fail(key,'금액은 빈칸이 아닌 0 이상의 원 단위 정수로 입력하세요. 음수·소수·지수·잘못된 쉼표는 지원하지 않습니다.');const n=Number(v.trim().replaceAll(',',''));if(!Number.isSafeInteger(n)||n>MAX)fail(key,'금액 각 칸은 0~1조원까지입니다. 이는 계산 한도이지 법정 한도나 대출 가능액이 아닙니다.');return n;}
 function rate(v,key){if(typeof v!=='string'||v.length>9||!/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/.test(v))fail(key,'세율 가정은 0~100%, 소수 넷째 자리까지 직접 입력하세요.');const [a,b='']=v.split('.'),n=Number(a)*10000+Number(b.padEnd(4,'0'));if(n>1000000)fail(key,'세율 가정은 0~100%입니다.');return n;}
 function integer(v,key,max){if(typeof v!=='string'||!/^\d{1,5}$/.test(v)||Number(v)>max)fail(key,'선택한 항목을 모두 확인하세요. 모르는 값은 0이 아닙니다.');return Number(v);}
 function today(){return new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}
 function date(v,key){if(typeof v!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(v)||v<'1900-01-01'||v>today())fail(key,'1900-01-01부터 오늘(KST)까지의 실제 확인일을 입력하세요.');const d=new Date(v+'T00:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==v)fail(key,'실제 달력 날짜를 입력하세요.');return v;}
 // A fee ceiling must not be rounded upward beyond the exact rational maximum.
 function ceiling(price,kind){
  let perMille,cap=null;
  if(kind==='seoul-house'){if(price<50000000){perMille=6;cap=250000;}else if(price<200000000){perMille=5;cap=800000;}else if(price<900000000)perMille=4;else if(price<1200000000)perMille=5;else if(price<1500000000)perMille=6;else perMille=7;}
  else if(kind==='office-qualified')perMille=5;
  else if(kind==='office-other')perMille=9;
  else fail('brokerMode','지원하는 중개보수 기준을 선택하세요.');
  const value=Number(BigInt(price)*BigInt(perMille)/1000n);return{value:cap===null?value:Math.min(value,cap),perMille,kind};
 }
 function calculate(x){
  if(!x||typeof x!=='object')throw Error('입력을 확인하세요.');
  if(!['quote','assumption'].includes(x.basis))fail('basis','확인 자료 또는 직접 정한 가정을 선택하세요.');
  const asOf=date(x.asOf,'asOf');
  if(!['house','officetel'].includes(x.property))fail('property','주택 또는 오피스텔을 선택하세요.');
  const get=k=>money(x[k],k),price=get('price'),cash=get('cash'),principal=get('loan'),other=get('other'),financeFee=get('financeFee'),vat=get('vat');
  if(!price)fail('price','매매가격은 0보다 커야 합니다. 무상 취득·전세·분양권·지분 매입은 지원하지 않습니다.');
  if(principal>price)fail('loan','대출 가정은 매매가격 이하로 입력하세요. 별도 대출이나 부대비용 금융은 이 모델 범위 밖입니다.');
  let taxes,taxBase=null,taxRates=null;
  if(x.taxMode==='amount')taxes=['acq','edu','farm'].map(get);
  else if(x.taxMode==='rates'){
   taxBase=get('taxBase');if(!taxBase)fail('taxBase','세율 가정의 공통 과세표준은 0보다 커야 합니다.');
   taxRates=['acqRate','eduRate','farmRate'].map(k=>rate(x[k],k));
   taxes=taxRates.map(r=>Number(BigInt(taxBase)*BigInt(r)/1000000n));
  }else fail('taxMode','확인 세액 또는 명시적 세율 가정을 선택하세요.');
  let brokerCeiling=null,broker;
  if(!['amount','seoul-house','office-qualified','office-other'].includes(x.brokerMode))fail('brokerMode','중개보수 기준을 선택하세요.');
  if(x.brokerMode==='amount')broker=get('broker');
  else{
   if(x.brokerMode==='seoul-house'&&x.property!=='house')fail('brokerMode','서울 주택 상한표는 오피스텔에 적용하지 않습니다.');
   if(x.brokerMode.startsWith('office-')&&x.property!=='officetel')fail('brokerMode','오피스텔 상한표는 오피스텔 선택에만 적용합니다.');
   if(x.brokerConfirmed!==true)fail('brokerConfirmed','소재지·매매 및 물건 분류·설비 요건을 확인한 경우에만 상한표를 선택하세요.');
   brokerCeiling=ceiling(price,x.brokerMode);broker=brokerCeiling.value;
  }
  if(x.confirmed!==true)fail('confirmed','금액 근거·중복 없음·대출 및 세액 자동 판정 아님을 확인하세요.');
  let financing=null;
  if(principal>0){rate(x.rate,'rate');if(!['months','years'].includes(x.unit))fail('unit','기간 단위를 선택하세요.');const n=integer(x.period,'period',600)*(x.unit==='years'?12:1);if(n<1||n>600)fail('period','상환 기간은 1~600개월입니다.');if(!['equal_payment','equal_principal','bullet'].includes(x.method))fail('method','상환 방식을 선택하세요.');try{financing=loan.calculate({principal:String(principal),rate:x.rate,period:x.period,unit:x.unit,method:x.method});}catch(e){fail('rate',e.message);}}
  const taxTotal=taxes.reduce((a,b)=>a+b,0),upfront=price+taxTotal+broker+vat+other+financeFee,resources=cash+principal,balance=resources-upfront,interest=financing?financing.selected.totalInterest:0;
  return{modelDate:MODEL_DATE,basis:x.basis,asOf,property:x.property,price,cash,loan:principal,taxMode:x.taxMode,taxBase,taxRates,acq:taxes[0],edu:taxes[1],farm:taxes[2],taxTotal,brokerMode:x.brokerMode,brokerCeiling,broker,vat,other,financeFee,upfront,resources,balance,shortfall:Math.max(0,-balance),surplus:Math.max(0,balance),cashRequired:upfront-principal,lifetime:upfront+interest,interest,financing};
 }
 function score(x){
  if(!x||x.scopeConfirmed!==true)fail('scopeConfirmed','일반 민영주택 가점제 적용·기간·부양가족 기준을 별도로 확인한 경우에만 점수를 계산하세요.');
  const h=integer(x.homeless,'homeless',15),d=integer(x.dependents,'dependents',6),m=integer(x.savingsMonths,'savingsMonths',1200);
  const hScore=Math.min(32,2*(h+1)),dScore=5*(d+1),own=m<6?1:m<12?2:Math.min(17,Math.floor(m/12)+2);
  let spouse=0;
  if(x.spouseMode==='add'){const sm=integer(x.spouseMonths,'spouseMonths',1200),half=Math.floor(sm/2);spouse=half<6?1:half<12?2:3;}
  else if(x.spouseMode!=='none')fail('spouseMode','배우자 합산 적용 여부를 명시하세요. 불명확하면 모집공고·청약홈에서 확인하세요.');
  const sScore=Math.min(17,own+spouse);return{hScore,dScore,ownSavings:own,spouseAddition:spouse,appliedAddition:sScore-own,sScore,total:hScore+dScore+sScore,modelDate:MODEL_DATE};
 }
 function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-home-buying');if(!app)return;
  const el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;},won=v=>v.toLocaleString('ko-KR')+'원';
  function table(caption,columns,rows){const t=el('table');t.append(el('caption',caption));const head=el('thead'),h=el('tr');columns.forEach(v=>{const c=el('th',v);c.scope='col';h.append(c);});head.append(h);t.append(head);const body=el('tbody');rows.forEach(row=>{const tr=el('tr');row.forEach((v,i)=>{const c=el(i?'td':'th',String(v));if(!i)c.scope='row';tr.append(c);});body.append(tr);});t.append(body);const box=el('div');box.className='nk-hbs-scroll';box.tabIndex=0;box.setAttribute('role','region');box.setAttribute('aria-label',caption+' — 좌우 스크롤 가능');box.append(t);return box;}
  for(const form of app.querySelectorAll('form')){
   const type=form.dataset.calculator,out=app.querySelector('[data-output="'+type+'"]'),status=form.querySelector('[role=status]'),field=k=>form.querySelector('[data-key="'+k+'"]');
   function clear(message){out.hidden=true;out.replaceChildren();status.textContent=message;}
   function sync(){
    const on=(key,show)=>{const box=form.querySelector('[data-block="'+key+'"]');if(!box)return;box.hidden=!show;for(const f of box.querySelectorAll('input,select'))f.disabled=!show;};
    if(type==='purchase'){on('taxAmounts',field('taxMode').value==='amount');on('taxRates',field('taxMode').value==='rates');on('brokerAmount',field('brokerMode').value==='amount');on('brokerConfirm',field('brokerMode').value!=='amount');on('finance',!/^0$/.test(field('loan').value.trim()));}
    else on('spouse',field('spouseMode').value==='add');
   }
   function edited(event){clear('입력이 바뀌었습니다. 조건을 확인하고 다시 계산하세요.');const k=type==='purchase'?'confirmed':'scopeConfirmed';if(event.target!==field(k))field(k).checked=false;if(type==='purchase'&&event.target!==field('brokerConfirmed')&&['property','brokerMode','price'].includes(event.target.dataset.key))field('brokerConfirmed').checked=false;sync();}
   form.addEventListener('input',edited);form.addEventListener('change',edited);
   form.addEventListener('reset',()=>{clear('모든 입력과 결과를 지웠습니다.');setTimeout(sync,0);});
   const example=form.querySelector('[data-example]');
   example.addEventListener('click',()=>{
    form.reset();
    const values=type==='purchase'?{basis:'assumption',asOf:today(),property:'house',price:'500000000',cash:'200000000',loan:'300000000',taxMode:'amount',acq:'5000000',edu:'500000',farm:'0',brokerMode:'amount',broker:'2000000',vat:'0',other:'0',financeFee:'0',rate:'3.5',period:'30',unit:'years',method:'equal_payment'}:{homeless:'15',dependents:'6',savingsMonths:'180',spouseMode:'none'};
    for(const[k,v]of Object.entries(values))field(k).value=v;
    sync();status.textContent='실제 거래·승인 세액·청약 자격이 아닌 가상 예제입니다. 확인 체크 후 계산하세요.';
   });
   form.addEventListener('submit',event=>{
    event.preventDefault();clear('계산 중입니다.');const x={};for(const f of form.querySelectorAll('[data-key]'))x[f.dataset.key]=f.type==='checkbox'?f.checked:f.value;
    try{
     if(type==='score'){const r=score(x);out.append(el('h3','입력한 조건의 가점 합계 '+r.total+' / 84점'));out.append(table('조건별 점수',['항목','점수'],[['무주택기간',r.hScore],['부양가족',r.dScore],['본인 통장',r.ownSavings],['배우자 추가 산정 / 상한 후 반영',r.spouseAddition+' / '+r.appliedAddition],['통장 합산 (최대17)',r.sScore]]));out.append(el('p','일반 가점 표의 조건부 합산이며 자격 확인·신청 결과·경쟁력·당첨 확률이 아닙니다. 변경하면 이 결과는 지워집니다.'));}
     else{
      const r=calculate(x),s=r.financing?.selected;
      out.append(el('h3','취득 시점 필요자금 '+won(r.upfront)));
      out.append(el('p','입력 근거: '+(r.basis==='quote'?'사용자가 확인한 자료':'사용자 가정')+' · 확인일 '+r.asOf+' · '+(r.property==='house'?'주택':'오피스텔')+' · 모든 금액 원 단위'));
      out.append(table('취득비용과 자금 대조',['항목','금액'],[['매매가격',won(r.price)],['취득세 입력/가정',won(r.acq)],['지방교육세 입력/가정',won(r.edu)],['농어촌특별세 입력/가정',won(r.farm)],['중개보수 '+(r.brokerCeiling?'상한 가정':'입력액'),won(r.broker)],['별도 입력 부가세',won(r.vat)],['기타 일시비용',won(r.other)],['최초 금융수수료',won(r.financeFee)],['필요자금',won(r.upfront)],['자기자금',won(r.cash)],['대출 가정 — 승인 아님',won(r.loan)],['자금 합계',won(r.resources)],['추가로 필요한 자금',won(r.shortfall)],['필요자금 초과분',won(r.surplus)]]));
      if(r.taxMode==='rates')out.append(el('p','직접 정한 공통 과세표준 '+won(r.taxBase)+' × 각 세율 가정의 산술 결과입니다. 각 세액의 원 미만을 버렸습니다. 세목별 과세표준이 다르거나 신고세액·감면·법정 절사가 필요하면 확인 세액 방식을 사용하세요.'));
      if(r.brokerCeiling)out.append(el('p','선택 상한표 '+r.brokerCeiling.perMille+'‰ 기준 '+won(r.broker)+'를 지출 가정에 넣었습니다. 실제 협의 보수·부가세 확정이 아닙니다. 견적이 있으면 확인 금액 방식으로 바꾸세요.'));
      out.append(el('p','선택 방식의 기간 전체 이자 '+won(r.interest)+' · 취득비용+이자 '+won(r.lifetime)+' (명목합계, 원금 한 번 반영). 취득 시 필요한 자기자금 '+won(r.cashRequired)+'. 재산세·수선·관리·기회비용·매각은 제외합니다.'));
      if(!s)out.append(el('p','대출 없음 — 상환표와 금리·기간은 사용하지 않습니다. 부대비용 부족액은 위 자금 대조에서 확인하세요.'));
      else{
       out.append(el('h3',s.name+' — 첫 납부 '+won(s.firstPayment)));
       out.append(el('p','마지막 '+won(s.lastPayment)+' / 최대 '+won(s.maxPayment)+' / 총 상환 '+won(s.totalPayment)+' = 원금 '+won(r.loan)+' + 이자 '+won(s.totalInterest)));
       out.append(el('p','입력 고정 연이율 '+r.financing.conditions.rate+'% ÷12, '+r.financing.conditions.months+'개월, 월말 납부. 월 이자를 원 단위 반올림하고 잔여 원금은 마지막에 조정합니다. 만기일시는 마지막 원금도 포함합니다. 실제 은행의 일수·변동금리·거치·중도상환은 반영하지 않습니다.'));
       out.append(table('같은 조건의 세 상환 방식',['방식','첫 납부','마지막 납부','총 이자'],Object.values(r.financing.results).map(v=>[v.name,won(v.firstPayment),won(v.lastPayment),won(v.totalInterest)])));
       const details=el('details');details.append(el('summary','선택 방식 전체 '+s.rows.length+'회차 상환표'));
       details.append(table('월별 원금·이자·잔액',['회차','납부','원금','이자','잔액'],s.rows.map(v=>[v.month,won(v.payment),won(v.principal),won(v.interest),won(v.balance)])));out.append(details);
      }
      const chart=el('div');chart.className='nk-hbs-bars';chart.setAttribute('aria-hidden','true');const costs=[['매매가',r.price],['입력 세금',r.taxTotal],['중개+부가세',r.broker+r.vat],['기타+금융수수료',r.other+r.financeFee],['전체 이자',r.interest]],max=Math.max(...costs.map(v=>v[1]),1);for(const[name,v]of costs){const line=el('div',name+' '+won(v)),bar=el('span');bar.style.width=(v/max*100)+'%';line.append(bar);chart.append(line);}out.append(el('p','비용 구성 (위 표와 같은 금액, 공통 눈금)'));out.append(chart);
     }
     out.hidden=false;status.textContent='계산했습니다. 실제 세액·대출 승인·청약 자격은 별도로 확인하세요.';
    }catch(e){status.textContent=e.message||'입력을 확인하세요.';const target=field(e.field);if(target&&!target.disabled)target.focus();else{status.tabIndex=-1;status.focus();}}
   });
   if(!loan?.calculate&&type==='purchase')continue;
   form.querySelector('[type=submit]').disabled=false;example.disabled=false;status.textContent='각 값을 입력하세요. 빈칸은 0이 아닙니다.';sync();
  }
 }
 return{calculate,score,ceiling,mount};
});
