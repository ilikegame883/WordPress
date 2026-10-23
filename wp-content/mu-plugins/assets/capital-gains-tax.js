(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else{root.NalkkulCapitalGains=api;api.mount();}})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 const AS_OF='2026-10-23',MAX=1000000000000n,min=(a,b)=>a<b?a:b,max=(a,b)=>a>b?a:b,positive=x=>max(x,0n);
 function money(value,label='금액',cap=MAX){
  if(typeof value!=='string'||value.trim().length>17||!/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(value.trim()))throw Error(label+': 빈칸 없이 0 이상의 원 단위 정수를 입력하세요. 음수·소수·지수·잘못된 쉼표는 허용하지 않습니다.');
  const n=BigInt(value.trim().replaceAll(',',''));if(n>cap)throw Error(label+': 입력 한도를 넘었습니다.');return n;
 }
 function date(value,label='날짜'){
  if(typeof value!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(value)||value<'1900-01-01'||value>AS_OF)throw Error(label+': 1900-01-01부터 '+AS_OF+'까지의 실제 날짜를 입력하세요.');
  const d=new Date(value+'T00:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==value)throw Error(label+': 존재하지 않는 날짜입니다.');return value;
 }
 function years(start,end){
  if(start>end)throw Error('기간의 시작일이 종료일보다 늦습니다.');
  if(start.slice(5)==='02-29')throw Error('2월 29일 기산의 기간 판정은 이 모형에서 지원하지 않습니다. 공식 계산을 이용하세요.');
  return Number(end.slice(0,4))-Number(start.slice(0,4))-(end.slice(5)<start.slice(5)?1:0);
 }
 function taxNumerator(base){const bands=[[14000000n,6n,0n],[50000000n,15n,1260000n],[88000000n,24n,5760000n],[150000000n,35n,15440000n],[300000000n,38n,19940000n],[500000000n,40n,25940000n],[1000000000n,42n,35940000n],[MAX,45n,65940000n]];for(const[ceiling,rate,offset]of bands)if(base<=ceiling)return base*rate-offset*100n;throw Error('과세표준 한도 초과');}
 function partial(gain,sell,rate){const over=positive(sell-1200000000n);return{taxableGain:gain*over/sell,deduction:gain*BigInt(rate)*over/(100n*sell)};}
 const json=result=>JSON.parse(JSON.stringify(result,(_,v)=>typeof v==='bigint'?Number(v):v));
 function housing(input){
  if(!input||input.asset!=='housing'||input.scope!=='eligible'||input.annual!=='single'||input.confirmed!==true)throw Error('등록주택·일반 취득·단독 전체 지분·동일군 연간 단일 거래와 과세유형 확인이 필요합니다. 토지·상가·특례·다른 거래가 있으면 공식 계산을 이용하세요.');
  if(!['general','one','surcharge2','surcharge3'].includes(input.regime)||!['1','2','3'].includes(input.houses)||!['yes','no'].includes(input.acquiredRegulated)||!['yes','no'].includes(input.transferRegulated))throw Error('과세유형·주택 수·취득/양도 당시 조정지역 여부를 먼저 확인하세요.');
  const acquired=date(input.acquired,'취득일'),contract=date(input.contract,'매매계약일'),sold=date(input.sold,'양도일');
  if(sold<'2023-01-01'||acquired>contract||contract>sold||acquired>=sold)throw Error('2023-01-01 이후 양도, 취득일 ≤ 매매계약일 ≤ 양도일, 취득일 < 양도일 조건을 확인하세요.');
  const heldYears=years(acquired,sold);let residentYears=0;
  if(input.residence==='period'){
   const a=date(input.residenceStart,'거주 시작일'),b=date(input.residenceEnd,'거주 종료일');if(a<acquired||b>sold||a>b)throw Error('거주기간은 취득일~양도일 안에 있어야 합니다.');residentYears=years(a,b);
  }else if(input.residence==='none'){
   if(input.residenceStart!==''||input.residenceEnd!=='')throw Error('거주 없음 선택에서는 거주 날짜를 비워 주세요.');
  }else throw Error('거주 없음 또는 확인된 단일 거주기간을 선택하세요. 여러 기간 합산은 지원하지 않습니다.');
  if(input.regime==='one'&&(input.houses!=='1'||heldYears<2))throw Error('일반 1세대1주택 가정은 주택 수 1·2년 이상 보유가 필요합니다. 예외 특례는 지원하지 않습니다.');
  if(input.regime==='one'&&acquired>='2017-08-03'&&input.acquiredRegulated==='yes'&&residentYears<2)throw Error('취득 당시 조정지역인 일반 1세대1주택 가정은 2년 이상 거주를 확인해야 합니다.');
  const surcharge=input.regime==='surcharge2'?20n:input.regime==='surcharge3'?30n:0n;
  if(surcharge&&((input.regime==='surcharge2'&&input.houses!=='2')||(input.regime==='surcharge3'&&input.houses!=='3')||input.transferRegulated!=='yes'))throw Error('선택한 중과유형과 주택 수·양도 당시 조정지역 조건이 맞지 않습니다.');
  if(surcharge&&heldYears>=2&&sold<='2026-05-09')throw Error('이 기간의 2년 이상 보유 일반 등록주택은 중과 한시 배제 대상입니다. 공식 안내로 일반과세 여부를 확인하세요.');
  const sell=money(input.sell,'양도가액'),buy=money(input.buy,'취득가액'),expense=money(input.expense,'필요경비');if(sell===0n||buy===0n)throw Error('양도·취득가액은 0보다 커야 합니다. 모르는 취득가액을 0으로 넣지 마세요.');
  const gain=sell-buy-expense;let holdRate=0,liveRate=0;
  if(!surcharge&&heldYears>=3){if(input.regime==='one'&&residentYears>=2){holdRate=Math.min(heldYears*4,40);liveRate=Math.min(residentYears*4,40);}else holdRate=Math.min(heldYears*2,30);}
  const rate=holdRate+liveRate;let taxableGain=positive(gain),deduction=taxableGain*BigInt(rate)/100n;
  if(input.regime==='one'&&gain>0n){const r=partial(gain,sell,rate);taxableGain=r.taxableGain;deduction=r.deduction;}
  const income=taxableGain-deduction,basic=2500000n,base=positive(income-basic),ordinary=taxNumerator(base)/100n,surcharged=(taxNumerator(base)+base*surcharge)/100n,shortRate=heldYears<1?70n:heldYears<2?60n:0n,shortTax=base*shortRate/100n;
  const national=shortRate?max(surcharged,shortTax):surcharged,local=national/10n;
  return json({kind:'housing',asOf:AS_OF,acquired,contract,sold,regime:input.regime,houses:input.houses,heldYears,residentYears,sell,buy,expense,gain,taxableGain,holdRate,liveRate,rate,deduction,income,basic,base,ordinary,surcharge:Number(surcharge),surcharged,shortRate:Number(shortRate),shortTax,national,local,total:national+local});
 }
 function stocks(input){
  if(!input||input.scope!=='eligible'||input.otherDomestic!=='none'||input.confirmed!==true)throw Error('국내 계속 거주 5년 이상·일반 20% 국외상장주식·같은 연도 원화 자료와 국내 과세주식 등 다른 공유공제 거래 없음을 확인하세요.');
  if(typeof input.year!=='string'||!['2023','2024','2025','2026'].includes(input.year))throw Error('2023~2026년 중 지원 연도를 선택하세요.');
  if((input.year==='2026'&&input.coverage!=='sofar')||(input.year!=='2026'&&input.coverage!=='complete'))throw Error('지난 연도는 연간 전체, 2026년은 '+AS_OF+'까지 입력자료 스냅샷만 지원합니다. 미래 연말 결과를 예측하지 않습니다.');
  if(!Array.isArray(input.rows)||input.rows.length<1||input.rows.length>20)throw Error('집계 행은 1~20개입니다.');
  let sell=0n,buy=0n,fee=0n;const rows=input.rows.map((row,i)=>{if(!row||typeof row!=='object')throw Error('집계 행 형식이 잘못되었습니다.');const a=money(row.sell,(i+1)+'행 매도금액'),b=money(row.buy,(i+1)+'행 취득금액'),f=money(row.fee,(i+1)+'행 비용');if(a===0n)throw Error((i+1)+'행은 실제 매도한 자료의 양수 매도금액이 필요합니다. 빈 행은 삭제하세요.');sell+=a;buy+=b;fee+=f;return{sell:a,buy:b,fee:f,gain:a-b-f};});
  const gain=sell-buy-fee,basic=2500000n,base=positive(gain-basic),national=base*20n/100n,local=base*2n/100n;
  return json({kind:'stocks',asOf:AS_OF,year:input.year,coverage:input.coverage,rows,sell,buy,fee,gain,basic,base,national,local,total:national+local});
 }
 function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-cgt');if(!app)return;
  const node=(tag,text)=>{const e=document.createElement(tag);e.textContent=text;return e;},won=n=>new Intl.NumberFormat('ko-KR').format(n)+'원';
  for(const form of app.querySelectorAll('form[data-calculator]')){
   const type=form.dataset.calculator,section=form.parentElement,status=section.querySelector('[role=status]'),out=section.querySelector('[data-result]'),submit=form.querySelector('[type=submit]'),get=k=>form.querySelector('[data-field="'+k+'"]');
   const clear=message=>{out.replaceChildren();out.hidden=true;status.textContent=message;};
   function edited(e){if(e.target.type!=='checkbox')get('confirmed').checked=false;clear('입력이 바뀌었습니다. 조건을 다시 확인하고 계산하세요.');}
   form.addEventListener('input',edited);form.addEventListener('change',edited);
   if(type==='housing'){
    function residence(){const enabled=get('residence').value==='period';for(const k of['residenceStart','residenceEnd']){get(k).disabled=!enabled;if(!enabled)get(k).value='';}}
    get('residence').addEventListener('change',residence);form.addEventListener('reset',()=>{for(const k of['residenceStart','residenceEnd'])get(k).disabled=true;});residence();
   }else{
    const rows=form.querySelector('[data-rows]'),template=app.querySelector('template'),add=form.querySelector('[data-add]');
    function renumber(){[...rows.children].forEach((r,i)=>{r.querySelector('legend').textContent='집계 '+(i+1);r.querySelector('[data-remove]').disabled=rows.children.length===1;});add.disabled=rows.children.length>=20;}
    function addRow(){if(rows.children.length>=20)return;rows.append(template.content.cloneNode(true));renumber();get('confirmed').checked=false;clear('행을 추가했습니다. 모든 집계가 같은 연도인지 확인하세요.');}
    add.addEventListener('click',addRow);rows.addEventListener('click',e=>{if(e.target.matches('[data-remove]')&&rows.children.length>1){e.target.closest('fieldset').remove();renumber();get('confirmed').checked=false;clear('행을 삭제했습니다. 집계 범위를 다시 확인하세요.');}});
    form.addEventListener('reset',()=>{rows.replaceChildren(template.content.cloneNode(true));renumber();});addRow();
   }
   form.addEventListener('reset',()=>clear('입력과 결과를 초기화했습니다.'));
   form.addEventListener('submit',e=>{e.preventDefault();clear('계산 중입니다.');try{
    const input={};for(const el of form.querySelectorAll('[data-field]'))input[el.dataset.field]=el.type==='checkbox'?el.checked:el.value;
    if(type==='stocks')input.rows=[...form.querySelectorAll('[data-rows]>fieldset')].map(r=>({sell:r.querySelector('[data-amount="sell"]').value,buy:r.querySelector('[data-amount="buy"]').value,fee:r.querySelector('[data-amount="fee"]').value}));
    const r=type==='housing'?housing(input):stocks(input);out.append(node('h3',type==='housing'?'확인한 과세유형을 전제로 한 주택 시나리오':'같은 연도 입력자료의 해외주식 합산 시나리오'),node('p','국세 모형 '+won(r.national)+' · 지방세 참고 '+won(r.local)+' · 합계 참고 '+won(r.total)),node('p','신고용 확정 세액이나 비과세 판정이 아닙니다. 가산세·감면·납부세액 공제·최종 신고 단수처리는 적용하지 않습니다.'));
    const table=document.createElement('table');table.append(node('caption','입력 조건과 계산 단계'));function row(label,value){const tr=document.createElement('tr'),th=node('th',label);th.scope='row';tr.append(th,node('td',typeof value==='number'?won(value):value));table.append(tr);}
    if(type==='housing'){
     row('양도일 / 매매계약일',r.sold+' / '+r.contract);row('취득일',r.acquired);row('선택한 과세유형 (적격 자동 판정 안 함)',{general:'일반과세·중과배제 확인 가정',one:'일반 1세대1주택 요건 확인 가정',surcharge2:'조정지역 2주택 중과 적용 확인 가정',surcharge3:'조정지역 3주택 이상 중과 적용 확인 가정'}[r.regime]);row('완료 보유 / 거주기간',r.heldYears+'년 / '+r.residentYears+'년');
     for(const[label,key]of[['양도가액','sell'],['취득가액','buy'],['필요경비','expense'],['양도차익','gain'],['가정에 따른 과세 양도차익','taxableGain'],['장기보유특별공제액','deduction'],['양도소득금액','income'],['연간 단일 거래 가정 기본공제 한도','basic'],['과세표준','base'],['기본세율 세액','ordinary'],['기본세율+선택 중과 후보 세액','surcharged'],['단기세율 후보 세액','shortTax']])row(label,r[key]);row('공제율 (보유 + 거주)',r.holdRate+'% + '+r.liveRate+'%');row('단기 / 중과 추가율',r.shortRate+'% / '+r.surcharge+'%p');
     if(r.regime==='one')out.append(node('p','1세대1주택 요건 충족은 사용자가 별도로 확인한 가정입니다. 0원 표시도 법적 비과세 확정을 의미하지 않습니다. 거주·지역·세대·경과조치 판단이 미확인이면 이 결과를 쓰지 마세요.'));
     out.append(node('p','지방세 참고값은 국세 모형의 10%를 원 단위로 버린 단순 비교입니다. 지방세 자체의 감면·공제·신고 단수는 별도입니다.'));
    }else{
     row('집계 연도 / 범위',r.year+' / '+(r.coverage==='sofar'?AS_OF+'까지 입력자료 스냅샷':'해당 연도 전체 입력자료'));for(const[label,key]of[['합산 매도금액','sell'],['합산 취득금액','buy'],['합산 비용','fee'],['손익통산 차액','gain'],['공유공제 대상 다른 거래 없음 가정 기본공제 한도','basic'],['과세표준','base']])row(label,r[key]);
     const detail=document.createElement('details');detail.append(node('summary','행별 손익 확인'));r.rows.forEach((v,i)=>detail.append(node('p',(i+1)+'행: 매도 '+won(v.sell)+' − 취득 '+won(v.buy)+' − 비용 '+won(v.fee)+' = '+won(v.gain))));out.append(detail);
     out.append(node('p','국내 과세주식 등 다른 공유공제 거래, 외국납부세액·다른 세율·환율 미확인 자료가 있으면 이 모델 밖입니다. 2026년 자료는 연말 예상 세액이나 연간 전체 거래 완료를 뜻하지 않습니다.'));
    }
    row('국세 모형',r.national);row('지방세 참고',r.local);row('합계 참고',r.total);out.append(table);if(r.base===0)out.append(node('p','계산상 과세표준이 0입니다. 손실·기본공제 이내라는 계산 결과와 법적 비과세·신고 의무는 다른 문제입니다.'));out.hidden=false;status.textContent='계산 완료. 가정과 지원 범위·공식 확인 자료를 함께 확인하세요.';
   }catch(error){clear(error.message);}});
   submit.disabled=false;status.textContent='필수 입력과 지원 조건을 확인한 뒤 계산하세요.';
  }
 }
 return{AS_OF,money,date,years,taxNumerator,partial,housing,stocks,mount};
});
