(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else{root.NalkkulGiftInheritance=api;api.mount();}})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 const AS_OF='2026-10-23',MAX=1000000000000n,min=(a,b)=>a<b?a:b,max=(a,b)=>a>b?a:b,pos=x=>max(0n,x);
 function money(v,label='금액'){
  if(typeof v!=='string'||v.trim().length>17||!/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(v.trim()))throw Error(label+': 빈칸 없이 0 이상의 원 단위 정수를 입력하세요. 음수·소수·지수·잘못된 쉼표는 허용하지 않습니다.');
  const n=BigInt(v.trim().replaceAll(',',''));if(n>MAX)throw Error(label+': 각 금액의 입력 한도는 1조원입니다.');return n;
 }
 function date(v,label='날짜'){
  if(typeof v!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(v)||v<'2016-01-01'||v>AS_OF)throw Error(label+': 2016-01-01~'+AS_OF+'의 실제 날짜가 필요합니다.');
  const d=new Date(v+'T00:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==v)throw Error(label+': 존재하지 않는 날짜입니다.');return v;
 }
 function event(v){date(v,'발생일');if(v<'2026-01-02')throw Error('현재 발생일은 2026-01-02~'+AS_OF+'만 지원합니다.');return v;}
 function tax(base){if(base<=0n)return 0n;const bands=[[100000000n,10n,0n],[500000000n,20n,10000000n],[1000000000n,30n,60000000n],[3000000000n,40n,160000000n],[MAX*2n,50n,460000000n]];for(const[ceiling,rate,offset]of bands)if(base<=ceiling)return(base*rate-offset*100n)/100n;throw Error('과세표준 입력 한도 초과');}
 function giftTax(base){return base<500000n?0n:tax(base);}
 function scope(x){if(!x||x.scope!=='eligible'||x.confirmed!==true)throw Error('지원 범위와 사실관계를 먼저 확인하세요. 특례·비거주자·미확인 조건은 공식 계산을 이용하세요.');event(x.date);if(!['apply','none'].includes(x.report))throw Error('신고공제 적용 가정 또는 공제 제외 비교를 선택하세요.');}
 const json=x=>JSON.parse(JSON.stringify(x,(_,v)=>typeof v==='bigint'?Number(v):v));
 function gift(x){
  scope(x);if(!['spouse','asc','desc','relative','other'].includes(x.relation)||!['adult','minor'].includes(x.age))throw Error('확인한 관계와 발생일 현재 성년/미성년 구분을 선택하세요.');
  if(!['none','skip','exception'].includes(x.generation)||((x.generation==='skip'||x.generation==='exception')&&x.relation!=='asc'))throw Error('세대생략 여부·대습 예외와 직계존속 관계를 확인하세요.');
  const amount=money(x.amount,'현재 증여가액'),debt=money(x.debt,'현재 인정 채무');if(!amount||debt>amount)throw Error('증여가액은 양수이며 인정 채무는 증여가액 이하여야 합니다.');
  if(!['none','verified'].includes(x.burden)||(x.burden==='none'&&debt!==0n)||(x.burden==='verified'&&debt===0n))throw Error('부담부증여 여부와 확인한 채무 금액이 맞지 않습니다. 증여자의 양도세는 별도입니다.');
  const allowance=x.relation==='spouse'?600000000n:x.relation==='asc'?(x.age==='minor'?20000000n:50000000n):x.relation==='desc'?50000000n:x.relation==='relative'?10000000n:0n,current=amount-debt;
  let previous=0n,priorDate='',previousBase=0n,previousTax=0n;
  if(x.history==='one'){
   priorDate=date(x.priorDate,'종전 증여일');const boundary=(Number(x.date.slice(0,4))-10)+x.date.slice(4);if(priorDate<=boundary||priorDate>=x.date)throw Error('종전 증여는 현재일보다 앞서고 10년 경계일보다 뒤여야 합니다. 경계일·동시 증여는 공식 확인이 필요합니다.');
   if(x.generation!=='none')throw Error('세대생략·대습과 종전 증여의 결합은 지원하지 않습니다.');
   if(x.priorAge!==x.age)throw Error('종전·현재 나이 구간이 다르거나 종전 나이가 미확인입니다. 공제 한도 변경은 공식 계산이 필요합니다.');
   if(x.relation==='relative'&&priorDate<'2026-01-02')throw Error('기타친족의 과거 법령 경과조치는 지원하지 않습니다.');
   previous=money(x.previous,'종전 일반 현금 증여가액');if(!previous)throw Error('종전 1회 증여가액은 양수여야 합니다.');previousBase=pos(previous-allowance);previousTax=giftTax(previousBase);
  }else if(x.history==='none'){
   if(x.priorDate!==''||x.priorAge!=='none'||money(x.previous,'종전 증여 없음 금액')!==0n)throw Error('종전 증여 없음은 금액 0·날짜 빈칸·종전 나이 해당 없음과 일치해야 합니다.');
  }else throw Error('종전 증여 없음 또는 지원하는 1회 이력을 확인하세요. 여러 증여자·다른 공제그룹 이력은 공식 계산을 이용하세요.');
  const used=min(previous,allowance),remaining=allowance-used,aggregate=previous>=10000000n,added=aggregate?previous:0n,base=pos(current+added-(aggregate?allowance:remaining)),calculated=giftTax(base),priorLimit=aggregate&&base>0n?calculated*previousBase/base:0n,priorCredit=aggregate?min(previousTax,priorLimit):0n;
  const skipRate=x.generation==='skip'?(x.age==='minor'&&amount>2000000000n?40n:30n):0n,surcharge=calculated*skipRate/100n,afterCredit=pos(calculated+surcharge-priorCredit),reportCredit=x.report==='apply'?afterCredit*3n/100n:0n;
  return json({kind:'gift',date:x.date,asOf:AS_OF,amount,debt,current,allowance,previous,priorDate,previousBase,previousTax,used,remaining,aggregate,added,base,calculated,priorLimit,priorCredit,skipRate,surcharge,afterCredit,reportCredit,total:afterCredit-reportCredit});
 }
 function inheritance(x){
  scope(x);if(x.history!=='none')throw Error('사전증여·추정재산·다른 공제한도 조정이 있거나 미확인이면 공식 상속세 계산이 필요합니다.');
  if(!['children','spouseChildren','spouseOnly'].includes(x.family))throw Error('배우자·성년 자녀로 확인한 상속인 구성을 선택하세요.');
  if(typeof x.children!=='string'||!/^(?:0|[1-9][0-9]?)$/.test(x.children)||Number(x.children)>20)throw Error('성년 자녀 수는 0~20의 정수입니다. 5명 이상을 5명으로 바꾸지 않습니다.');
  const children=Number(x.children);if((x.family==='spouseOnly'&&children!==0)||(x.family!=='spouseOnly'&&children<1))throw Error('상속인 구성과 자녀 수가 일치하지 않습니다.');
  const estate=money(x.estate,'상속재산'),debt=money(x.debt,'전체 인정 채무'),publicDues=money(x.publicDues,'인정 공과금'),funeralOrdinary=money(x.funeral,'일반 장례비'),facility=money(x.facility,'봉안·자연장지 비용'),spouseActual=money(x.spouseActual,'배우자 실제 순상속액'),finance=money(x.finance,'적격 금융재산'),financeDebt=money(x.financeDebt,'금융채무'),home=money(x.home,'상속받는 적격 주택 지분가액'),homeDebt=money(x.homeDebt,'그 지분에 대응하는 담보채무');
  if(!estate||debt+publicDues>estate)throw Error('상속재산은 양수, 인정 채무+공과금은 재산 이하여야 합니다.');
  if(finance>estate||financeDebt>finance||financeDebt>debt)throw Error('적격 금융재산·전체 재산·금융채무·전체 채무 범위가 맞지 않습니다.');
  if(home>estate||homeDebt>home||homeDebt>debt||home+finance>estate)throw Error('주택·금융재산 또는 담보채무의 범위가 전체 재산·채무를 넘습니다.');
  const netEstate=estate-debt-publicDues;if(spouseActual>netEstate||(x.family==='children'&&spouseActual!==0n)||(x.family==='spouseOnly'&&spouseActual!==netEstate))throw Error('배우자 실제 순상속액과 상속인 구성·순재산이 맞지 않습니다.');
  if(!['none','verified'].includes(x.cohab)||(x.cohab==='none'&&(home!==0n||homeDebt!==0n))||(x.cohab==='verified'&&(home===0n||x.family==='spouseOnly')))throw Error('확인한 동거주택 대상과 주택가액·상속인 구성을 확인하세요.');
  const netHome=home-homeDebt;if(spouseActual+netHome>netEstate)throw Error('배우자 순상속액과 자녀의 적격 주택 순가액 합계가 순재산을 넘습니다.');
  const funeral=min(max(funeralOrdinary,5000000n),10000000n)+min(facility,5000000n),taxable=pos(netEstate-funeral),personal=BigInt(children)*50000000n,basic=200000000n,general=x.family==='spouseOnly'?basic:max(basic+personal,500000000n),legalShare=x.family==='children'?0n:x.family==='spouseOnly'?netEstate:netEstate*3n/BigInt(3+children*2),spouse=x.family==='children'?0n:max(500000000n,min(min(spouseActual,legalShare),3000000000n));
  const netFinance=finance-financeDebt,financeDeduction=netFinance<=20000000n?netFinance:netFinance<=100000000n?20000000n:min(netFinance*20n/100n,200000000n),cohab=x.cohab==='verified'?min(netHome,600000000n):0n,rawDeduction=general+spouse+financeDeduction+cohab,deduction=min(rawDeduction,taxable),base=taxable-deduction,calculated=tax(base),reportCredit=x.report==='apply'?calculated*3n/100n:0n;
  return json({kind:'inheritance',date:x.date,asOf:AS_OF,family:x.family,children,estate,debt,publicDues,netEstate,funeralOrdinary,facility,funeral,taxable,basic,personal,general,legalShare,spouseActual,spouse,finance,financeDebt,netFinance,financeDeduction,home,homeDebt,netHome,cohab,rawDeduction,deduction,base,calculated,reportCredit,total:calculated-reportCredit});
 }
 function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-gift-inheritance');if(!app)return;
  const node=(tag,text)=>{const n=document.createElement(tag);n.textContent=text;return n;},won=n=>new Intl.NumberFormat('ko-KR').format(n)+'원';
  for(const form of app.querySelectorAll('form')){
   const section=form.parentElement,status=section.querySelector('[role=status]'),out=section.querySelector('[data-result]'),get=k=>form.querySelector('[data-field="'+k+'"]');
   const clear=text=>{out.replaceChildren();out.hidden=true;status.textContent=text;};
   const edited=e=>{if(e.target.dataset.field!=='confirmed')get('confirmed').checked=false;clear('입력이 바뀌었습니다. 조건을 다시 확인하고 계산하세요.');};
   form.addEventListener('input',edited);form.addEventListener('change',edited);form.addEventListener('reset',()=>clear('입력과 결과를 초기화했습니다.'));
   form.addEventListener('submit',e=>{e.preventDefault();clear('계산 중입니다.');try{
    const x={};for(const el of form.querySelectorAll('[data-field]'))x[el.dataset.field]=el.type==='checkbox'?el.checked:el.value;
    const r=form.dataset.kind==='gift'?gift(x):inheritance(x);out.append(node('h3',r.kind==='gift'?'지원 조건의 증여세 계산 결과':'지원 조건의 상속세 계산 결과'),node('p','국세 모형 합계 '+won(r.total)),node('p','선택한 사실관계의 비교값이며 신고용 확정 세액·법적 비과세 판정이 아닙니다. 재산평가·가산세·특례·최종 신고 단수처리는 별도입니다.'));
    const table=document.createElement('table');table.append(node('caption','입력과 계산 단계'));const row=(label,value)=>{const tr=document.createElement('tr'),th=node('th',label);th.scope='row';tr.append(th,node('td',typeof value==='number'?won(value):value));table.append(tr);};row('발생일 / 대조일',r.date+' / '+AS_OF);
    const fields=r.kind==='gift'?[['현재 증여가액','amount'],['인정 채무','debt'],['현재 순증여 과세가액','current'],['관계 공제 한도','allowance'],['종전 1회 증여','previous'],['종전 사용 공제','used'],['현재 남은 관계 공제','remaining'],['누진 합산에 더한 종전 금액','added'],['과세표준','base'],['합산 산출세액','calculated'],['종전 산출세액 모형 (신고공제 전)','previousTax'],['종전세액 공제 한도','priorLimit'],['적용한 종전세액 공제','priorCredit'],['세대생략 할증','surcharge']]:[['상속재산가액','estate'],['인정 채무','debt'],['인정 공과금','publicDues'],['차감한 장례비 합계','funeral'],['상속세 과세가액','taxable'],['기초+자녀 또는 일괄공제','general'],['배우자 법정상속분 기준 한도','legalShare'],['배우자 실제 순상속액','spouseActual'],['배우자 공제 모형','spouse'],['순금융재산','netFinance'],['금융재산 공제','financeDeduction'],['적격 주택 순가액','netHome'],['동거주택 공제','cohab'],['공제 합계 (한도 전)','rawDeduction'],['적용 공제 합계','deduction'],['과세표준','base'],['산출세액','calculated']];
    for(const[label,key]of fields)row(label,r[key]);if(r.kind==='gift'){row('종전 누진 합산',r.aggregate?'1천만원 이상 종전 과세가액 합산':'합산 없음 (관계 공제 사용 이력은 별도 반영)');row('세대생략 할증률',r.skipRate+'%');}
    row('신고공제 모형',r.reportCredit);row('국세 모형 합계',r.total);out.append(table);if(r.total===0)out.append(node('p','계산상 0원은 법적 비과세 확정이나 신고 불필요 안내가 아닙니다. 입력 누락을 0으로 바꾸어 얻은 결과가 아닌지 확인하세요.'));
    if(r.kind==='gift'&&r.debt>0)out.append(node('p','부담부증여에서 증여자의 양도세·취득세 등은 이 결과에 포함되지 않습니다.'));
    out.hidden=false;status.textContent='계산 완료. 지원 범위와 공식 확인 자료를 함께 확인하세요.';
   }catch(err){clear(err.message);}});
   form.querySelector('[type=submit]').disabled=false;status.textContent='필수 입력과 지원 조건을 확인한 뒤 계산하세요.';
  }
 }
 return{AS_OF,money,date,tax,giftTax,gift,inheritance,mount};
});
