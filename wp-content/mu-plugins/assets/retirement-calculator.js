/* Pure UTC-date/rational core plus local-only UI. No wage classifications or legal eligibility inference. */
(function(root,factory){
 'use strict';const api=factory();
 if(typeof module==='object'&&module.exports)module.exports=api;
 if(root&&root.document){root.NalkkulRetirement=api;const boot=()=>api.mount(root.document);if(root.document.readyState==='loading')root.document.addEventListener('DOMContentLoaded',boot);else boot();}
})(typeof window==='object'?window:null,function(){
 'use strict';const DAY=86400000;
 const iso=date=>date.toISOString().slice(0,10);
 function date(value){
  if(typeof value!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(value))throw Error('입사일과 퇴직일을 실제 날짜로 입력하세요.');
  const d=new Date(value+'T00:00:00Z');
  if(!Number.isFinite(+d)||iso(d)!==value||value<'1900-01-01'||value>'2100-12-31')throw Error('날짜는 1900~2100년의 실제 달력 날짜여야 합니다.');
  return d;
 }
 function period(start,end){
  const s=date(start),e=date(end);if(e<=s)throw Error('퇴직일은 입사일 이후여야 합니다.');
  const anniversary=new Date(Date.UTC(s.getUTCFullYear()+1,s.getUTCMonth(),s.getUTCDate()));
  if(e<anniversary)throw Error('이 도구는 달력상 1년 이상 계속근로한 일반 사례만 지원합니다. 개별 수급권을 부정하는 판단은 아닙니다.');
  const y=e.getUTCFullYear(),m=e.getUTCMonth()-3,day=e.getUTCDate();
  const candidate=new Date(Date.UTC(y,m,day)),first=new Date(Date.UTC(y,m,1));
  if(candidate.getUTCMonth()!==first.getUTCMonth())throw Error('월말 경계일: 3개월 전 같은 날짜가 없어 이 도구가 산정기간을 자동 확정하지 않습니다. 고용노동부 계산기에서 기간을 확인하세요.');
  return{start,end,periodStart:iso(candidate),periodEnd:iso(new Date(+e-DAY)),periodDays:(e-candidate)/DAY,serviceDays:(e-s)/DAY};
 }
 function money(value,label,decimal=false,max=1000000000000n){
  if(typeof value!=='string')throw Error(label+'을 원 단위 숫자로 입력하세요.');
  const text=value.trim(),pattern=decimal?/^(?:\d+|[1-9]\d{0,2}(?:,\d{3})+)(?:\.\d{1,2})?$/:/^(?:\d+|[1-9]\d{0,2}(?:,\d{3})+)$/;
  if(text.length>20||!pattern.test(text))throw Error(label+'은 숫자 또는 세 자리 쉼표 형식'+(decimal?'(소수 둘째 자리까지)':'의 원 단위 정수')+'로 입력하세요. 없으면 0을 입력하세요.');
  const [whole,fraction='']=text.replace(/,/g,'').split('.');const cents=BigInt(whole)*100n+BigInt(fraction.padEnd(2,'0'));
  if(cents>max*100n)throw Error(label+'이 도구 입력 한도를 넘습니다.');return cents;
 }
 const round=(n,d)=>(2n*n+d)/(2n*d);
 function calculate(input){
  const p=period(input.start,input.end);
  if(input.hours!=='eligible')throw Error('소정근로시간 조건을 먼저 확인하세요. 15시간 미만·변동 사례의 수급권은 이 도구가 판단하지 않습니다.');
  if(input.scope!=='normal')throw Error('제외기간·근속 조정·중간정산 여부를 먼저 확인하세요. 조정 사례는 공식 계산기나 급여 담당자에게 확인하세요.');
  const wages=money(input.wages,'3개월 기본급·수당 합계'),bonus=money(input.bonus,'상여금 배분액'),leave=money(input.leave,'연차수당 배분액');
  const total=wages+bonus+leave;if(total===0n)throw Error('산입 임금 합계는 0원보다 커야 합니다.');
  if(!['known','unknown'].includes(input.ordinaryMode))throw Error('통상임금 확인 여부를 선택하세요.');
  const ordinary=input.ordinaryMode==='known'?money(input.ordinary,'1일 통상임금',true,100000000n):null;
  if(ordinary===0n)throw Error('확인한 1일 통상임금은 0원보다 커야 합니다. 모르면 미확인 모드를 선택하세요.');
  const days=BigInt(p.periodDays),higher=ordinary!==null&&ordinary*days>total;
  const n=higher?ordinary:total,d=higher?1n:days;
  return{...p,wages:Number(wages/100n),bonus:Number(bonus/100n),leave:Number(leave/100n),total:Number(total/100n),
   averageDaily:Number(round(total,days))/100,ordinaryDaily:ordinary===null?null:Number(ordinary)/100,
   basis:higher?'ordinary':'average',basisDaily:Number(round(n,d))/100,
   amount:Number(round(n*30n*BigInt(p.serviceDays),d*365n*100n)),provisional:ordinary===null};
 }
 function mount(doc){
  const app=doc.querySelector('#nk-retirement');if(!app||app.dataset.ready)return;app.dataset.ready='1';
  const form=app.querySelector('form'),status=app.querySelector('[role=status]'),result=doc.querySelector('#nk-retirement-result'),hint=doc.querySelector('#nk-retirement-period');
  const field=name=>doc.querySelector('#nk-retirement-'+name),fmt=n=>n.toLocaleString('ko-KR',{maximumFractionDigits:2}),get=name=>field(name).value;
  function invalidate(){
   result.hidden=true;result.replaceChildren();status.textContent='입력 조건을 확인한 뒤 계산하세요.';
   const known=get('ordinary-mode')==='known';field('ordinary').disabled=!known;field('ordinary').closest('label').hidden=!known;
   try{const p=period(get('start'),get('end'));hint.textContent='임금 산정기간: '+p.periodStart+' ~ '+p.periodEnd+' ('+p.periodDays+'일), 재직 '+p.serviceDays+'일. 이 기간의 실제 임금 자료를 입력하세요.';}
   catch(e){hint.textContent=get('start')&&get('end')?e.message:'날짜를 입력하면 임금 자료를 준비할 산정기간이 표시됩니다.';}
  }
  form.addEventListener('input',invalidate);form.addEventListener('change',invalidate);
  form.addEventListener('reset',e=>{e.preventDefault();for(const el of form.querySelectorAll('input'))el.value='';for(const el of form.querySelectorAll('select'))el.selectedIndex=0;invalidate();});
  form.addEventListener('submit',e=>{
   e.preventDefault();invalidate();
   try{
    const r=calculate({start:get('start'),end:get('end'),hours:get('hours'),scope:get('scope'),wages:get('wages'),bonus:get('bonus'),leave:get('leave'),ordinaryMode:get('ordinary-mode'),ordinary:get('ordinary')});
    const title=doc.createElement('h3');title.textContent=(r.provisional?'평균임금만 적용한 참고액: ':'통상임금 비교 후 세전 참고액: ')+fmt(r.amount)+'원';result.append(title);
    const note=doc.createElement('p');note.textContent=r.provisional?'통상임금 미확인: 최종 퇴직금이 아닙니다. 1일 통상임금이 더 크면 금액이 달라집니다.':'입력한 통상임금과 비교했습니다. 수급권·임금 항목·회사 규정의 최종 확인은 별도입니다.';result.append(note);
    const dl=doc.createElement('dl');
    for(const[label,value]of[
     ['임금 산정기간',r.periodStart+' ~ '+r.periodEnd+' / '+r.periodDays+'일'],['재직기간',r.start+' ~ '+r.periodEnd+' / '+r.serviceDays+'일'],
     ['입력 임금',fmt(r.wages)+' + 상여 배분 '+fmt(r.bonus)+' + 연차 배분 '+fmt(r.leave)+' = '+fmt(r.total)+'원'],
     ['1일 평균임금',fmt(r.total)+' ÷ '+r.periodDays+' = 약 '+fmt(r.averageDaily)+'원'],['1일 통상임금',r.ordinaryDaily===null?'미확인':fmt(r.ordinaryDaily)+'원'],
     ['적용 기준',r.basis==='ordinary'?'더 높은 1일 통상임금':'1일 평균임금'+(r.provisional?' (통상임금 비교 전)':'')],
     ['계산식','적용 일액(약 '+fmt(r.basisDaily)+'원) × 30 × '+r.serviceDays+' ÷ 365'],
     ['반올림','일액 표시만 소수 둘째 자리, 계산 중간값은 반올림하지 않고 최종 참고액만 원 단위 반올림']
    ]){const dt=doc.createElement('dt'),dd=doc.createElement('dd');dt.textContent=label;dd.textContent=value;dl.append(dt,dd);}
    result.append(dl);result.hidden=false;status.textContent='계산 완료. 세전 참고액이며 실제 지급액·세금·수급권 확정이 아닙니다.';
   }catch(error){status.textContent=error.message;}
  });
  invalidate();form.querySelector('[type=submit]').disabled=false;
 }
 return{date,period,calculate,mount};
});
