(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else{root.NalkkulJeonseComparison=api;api.mount();}})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 const AS_OF='2026-10-23',MAX=1000000000000n,min=(a,b)=>a<b?a:b,pos=n=>n>0n?n:0n;
 function money(v,label='금액'){
  if(typeof v!=='string'||v.trim().length>17||!/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(v.trim()))throw Error(label+': 빈칸 없이 0 이상의 원 단위 정수를 입력하세요. 음수·소수·지수·잘못된 쉼표는 허용하지 않습니다.');
  const n=BigInt(v.trim().replaceAll(',',''));if(n>MAX)throw Error(label+': 각 칸의 입력 한도는 1조원입니다.');return n;
 }
 function date(v){if(typeof v!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(v)||v<'1900-01-01'||v>AS_OF)throw Error('자료 확인일: 1900-01-01~'+AS_OF+'의 실제 날짜를 입력하세요.');const d=new Date(v+'T00:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==v)throw Error('자료 확인일이 실제 날짜가 아닙니다.');return v;}
 function percent(n,d){const bp=n*10000n/d;return(bp/100n).toString()+'.'+(bp%100n).toString().padStart(2,'0')+'%';}
 const json=r=>JSON.parse(JSON.stringify(r,(_,v)=>typeof v==='bigint'?Number(v):v));
 function calculate(x){
  if(!x||x.scope!=='single'||x.confirmed!==true)throw Error('지원 범위와 금액의 출처·같은 담보 범위를 확인하세요. 미확인 자료·다가구 전체·배당 다툼은 이 계산으로 판단하지 않습니다.');
  if(x.lienBasis!=='registered')throw Error('등기상 선순위 근저당 채권최고액을 확인한 시나리오만 지원합니다. 대출원금·미확인 금액을 대신 넣지 마세요.');
  const asOf=date(x.asOf),deposit=money(x.deposit,'본인 보증금'),reference=money(x.reference,'참고 매매가격'),mortgage=money(x.mortgage,'선순위 채권최고액'),otherDeposits=money(x.otherDeposits,'다른 선순위 보증금'),otherPrior=money(x.otherPrior,'기타 선순위 가정액'),cost=money(x.cost,'비용 가정'),saleA=money(x.saleA,'처분가 가정 A'),saleB=money(x.saleB,'처분가 가정 B');
  if(deposit===0n||reference===0n)throw Error('본인 보증금과 참고 매매가격은 0보다 커야 합니다. 모르는 금액을 0으로 바꾸지 마세요.');
  const prior=mortgage+otherDeposits+otherPrior,total=deposit+prior,deductions=prior+cost;
  function scenario(price,label){const raw=price-deductions,residual=pos(raw),applied=min(deposit,residual),shortfall=deposit-applied,excess=pos(residual-deposit);return{label,price,pricePercent:percent(price,reference),deductions,raw,residual,applied,shortfall,excess,appliedPercent:percent(applied,deposit)};}
  const a=scenario(saleA,'A'),b=scenario(saleB,'B');return json({asOf,reviewed:AS_OF,deposit,reference,mortgage,otherDeposits,otherPrior,cost,saleA,saleB,prior,total,deductions,depositPercent:percent(deposit,reference),totalPercent:percent(total,reference),a,b,shortfallDifference:b.shortfall-a.shortfall});
 }
 function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-jeonse');if(!app)return;const form=app.querySelector('form'),out=app.querySelector('[data-result]'),status=app.querySelector('[role=status]'),confirmation=form.querySelector('[data-field=confirmed]');
  const el=(tag,text)=>{const n=document.createElement(tag);n.textContent=text;return n;},won=n=>new Intl.NumberFormat('ko-KR').format(n)+'원',clear=msg=>{out.replaceChildren();out.hidden=true;status.textContent=msg;};
  function edit(e){if(e.target!==confirmation)confirmation.checked=false;clear('입력이 바뀌었습니다. 자료와 가정을 다시 확인하고 계산하세요.');}form.addEventListener('input',edit);form.addEventListener('change',edit);form.addEventListener('reset',()=>clear('입력·가정·결과를 초기화했습니다.'));
  form.addEventListener('submit',e=>{e.preventDefault();clear('계산 중입니다.');try{
   const input={};for(const n of form.querySelectorAll('[data-field]'))input[n.dataset.field]=n.type==='checkbox'?n.checked:n.value;const r=calculate(input);
   out.append(el('h3','두 처분가 가정의 산술 비교'),el('p','자료 확인일 '+r.asOf+' · 도구 설명 대조일 '+r.reviewed),el('p','안전 등급·사기 확률·경매 예상 배당·실제 회수율·보증 가입 가능 여부가 아닙니다. 이 도구는 등기·체납·임대인·보증기관 정보를 조회하지 않습니다.'));
   const table=document.createElement('table');table.append(el('caption','같은 금액·같은 차감 순서로 비교 (원)'));const tr=document.createElement('tr');for(const text of['항목','가정 A','가정 B']){const th=el('th',text);th.scope='col';tr.append(th);}const head=document.createElement('thead');head.append(tr);table.append(head);const body=document.createElement('tbody');table.append(body);
   function row(label,a,b){const tr=document.createElement('tr'),th=el('th',label);th.scope='row';tr.append(th,el('td',typeof a==='number'?won(a):a),el('td',typeof b==='number'?won(b):b));body.append(tr);}
   for(const[label,key]of[['사용자가 정한 처분가','price'],['처분가 / 참고가격','pricePercent'],['입력한 선순위 합계+비용','deductions'],['차감 후 차액 (음수 유지)','raw'],['음수는 0으로 한 잔여금','residual'],['본인 보증금에 산술 배정한 금액','applied'],['그 가정에서 채우지 못한 보증금','shortfall'],['산술 배정액 / 본인 보증금','appliedPercent'],['보증금 배정 후 남는 금액','excess']])row(label,r.a[key],r.b[key]);out.append(table);
   out.append(el('p','본인 보증금 / 참고가격: '+r.depositPercent+' · 입력한 본인 보증금+선순위 합계 / 참고가격: '+r.totalPercent),el('p','보증금 미충당액 차이 (B−A): '+won(r.shortfallDifference)),el('p','근저당 채권최고액 '+won(r.mortgage)+' + 다른 선순위 보증금 '+won(r.otherDeposits)+' + 기타 선순위 가정액 '+won(r.otherPrior)+' = 입력 선순위 합계 '+won(r.prior)+'; 별도 비용 가정 '+won(r.cost)+'. 채권최고액에 1.2배를 다시 곱하지 않았습니다.'));
   if(r.cost===0)out.append(el('p','비용 0원 가정입니다. 실제 집행·매각·세금 비용이 없다는 확인이 아닙니다.'));
   if(r.a.shortfall===0||r.b.shortfall===0)out.append(el('p','미충당액 0원도 계약 안전·전액 반환 보장을 뜻하지 않습니다. 입력 밖의 권리·비용·처분가격 변동은 반영되지 않았습니다.'));
   out.append(el('p','근저당 채권최고액과 실제 채무·배당액은 다를 수 있습니다. 다른 권리의 우선순위·조세·소액임차인·배당요구·공동담보·토지건물·보증 이행은 자동 판정하지 않습니다. 비율은 소수 둘째 자리까지 버린 표시이며 공식 기준선이 아닙니다.'));
   out.hidden=false;status.textContent='계산 완료. 숫자와 가정을 확인하고 별도의 권리·보증 심사를 진행하세요.';
  }catch(err){clear(err.message);}});
  form.querySelector('[type=submit]').disabled=false;status.textContent='확인 자료와 두 가격 가정을 입력한 뒤 비교하세요.';
 }
 return{AS_OF,money,date,percent,calculate,mount};
});
