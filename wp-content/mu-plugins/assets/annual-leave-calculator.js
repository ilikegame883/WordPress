/* Conditional current-grant reference, not an employment record or settlement engine. */
(function(root,factory){
 'use strict';const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;
 if(root&&root.document){root.NalkkulAnnualLeave=api;const boot=()=>api.mount(root.document);if(root.document.readyState==='loading')root.document.addEventListener('DOMContentLoaded',boot);else boot();}
})(typeof window==='object'?window:null,function(){
 'use strict';const DAY=86400000,iso=d=>d.toISOString().slice(0,10);
 function date(value){
  if(typeof value!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(value))throw Error('입사일과 기준일을 실제 날짜로 입력하세요.');
  const d=new Date(value+'T00:00:00Z');if(!Number.isFinite(+d)||iso(d)!==value||value<'1900-01-01'||value>'2100-12-31')throw Error('날짜는 1900~2100년의 실제 달력 날짜여야 합니다.');return d;
 }
 function period(start,asof){
  const s=date(start),a=date(asof);if(asof<'2022-01-01')throw Error('이 도구의 기준일 입력 범위는 2022~2100년입니다. 과거 법령 소급 정산은 지원하지 않습니다.');
  if(s>a)throw Error('기준일은 입사일 이후 또는 같은 날이어야 합니다.');
  const y=s.getUTCFullYear(),m=s.getUTCMonth(),d=s.getUTCDate();
  if(m===1&&d===29)throw Error('2월 29일 입사의 기산일은 회사 대장·전문가 확인이 필요하여 자동 계산하지 않습니다.');
  const ann=n=>new Date(Date.UTC(y+n,m,d));let years=a.getUTCFullYear()-y;if(a<ann(years))years--;
  if(years===0){
   if(d>28)throw Error('입사일 29~31일의 첫해 월말 경계는 자동 계산하지 않습니다. 회사 대장·전문가에게 월 구간을 확인하세요.');
   let completed=0;for(let n=1;n<=11;n++)if(new Date(Date.UTC(y,m+n,d))<=a)completed++;
   return{start,asof,years,kind:'monthly',completed,grantStart:start,grantEnd:iso(new Date(+ann(1)-DAY)),nextGrant:iso(ann(1)),earningStart:null,earningEnd:null};
  }
  return{start,asof,years,kind:'annual',completed:null,grantStart:iso(ann(years)),grantEnd:iso(new Date(+ann(years+1)-DAY)),nextGrant:iso(ann(years+1)),earningStart:iso(ann(years-1)),earningEnd:iso(new Date(+ann(years)-DAY))};
 }
 function integer(value,max){
  if(typeof value!=='string'||!/^\d{1,2}$/.test(value.trim()))throw Error('개근 개수는 0 이상의 정수로 입력하세요.');
  const n=Number(value.trim());if(n>max)throw Error('개근 개수는 완료된 월 구간 '+max+'개를 넘을 수 없습니다.');return n;
 }
 function usedDays(value,grant){
  if(typeof value!=='string'||!/^\d{1,2}(?:\.\d{1,2})?$/.test(value.trim()))throw Error('사용 일수는 0 이상의 숫자(소수 둘째 자리까지)로 입력하세요. 없으면 0을 입력하세요.');
  const[w,f='']=value.trim().split('.'),n=Number(w)*100+Number(f.padEnd(2,'0'));
  if(n>grant*100)throw Error('사용 일수가 현재 부여분보다 많습니다. 기간·이월·선사용 기록을 회사 대장에서 확인하세요.');return n;
 }
 function calculate(input){
  const p=period(input.start,input.asof);
  if(input.workplace!=='eligible')throw Error('상시 근로자 5인 이상 조건을 먼저 확인하세요. 이 도구의 미지원은 별도 약정상 권리가 없다는 뜻이 아닙니다.');
  if(input.schedule!=='standard')throw Error('이 도구는 주 40시간·1일 8시간의 일반 통상근로자만 지원합니다. 단시간·변동 근로는 비례·시간 기준 확인이 필요합니다.');
  if(input.method!=='hire')throw Error('입사일 기준·계속근로·기준일 당일 재직을 확인하세요. 회계연도 기준·퇴직 정산은 지원하지 않습니다.');
  let grant;
  if(p.kind==='monthly')grant=integer(input.complete,p.completed);
  else{
   if(input.attendance!=='eligible')throw Error('표시된 직전 1년의 출근율 80% 이상 여부를 확인하세요. 80% 미만이면 월 개근 기준을 따로 검토해야 하며 휴가가 0일이라는 뜻은 아닙니다.');
   grant=Math.min(15+Math.floor((p.years-1)/2),25);
  }
  const used=usedDays(input.used,grant);
  return{...p,grant,used:used/100,remaining:(grant*100-used)/100};
 }
 function mount(doc){
  const app=doc.querySelector('#nk-leave');if(!app||app.dataset.ready)return;app.dataset.ready='1';
  const form=app.querySelector('form'),status=app.querySelector('[role=status]'),result=doc.querySelector('#nk-leave-result'),hint=doc.querySelector('#nk-leave-period');
  const field=n=>doc.querySelector('#nk-leave-'+n),get=n=>field(n).value,fmt=n=>n.toLocaleString('ko-KR',{maximumFractionDigits:2});
  function invalidate(){
   result.hidden=true;result.replaceChildren();
   for(const n of['complete','attendance']){field(n).disabled=true;field(n).closest('label').hidden=true;}
   try{
    const p=period(get('start'),get('asof')),monthly=p.kind==='monthly',n=monthly?'complete':'attendance';field(n).disabled=false;field(n).closest('label').hidden=false;
    hint.textContent='현재 부여기간: '+p.grantStart+' ~ '+p.grantEnd+(monthly?' / 완료된 월 구간 '+p.completed+'개 중 실제 개근 개수를 입력하세요.':' / 출근율 확인 기간: '+p.earningStart+' ~ '+p.earningEnd+'.');
   }catch(e){hint.textContent=get('start')&&get('asof')?e.message:'날짜를 입력하면 부여기간과 필요한 출근 자료가 표시됩니다.';}
   status.textContent='기간과 출근 자료를 확인한 뒤 계산하세요.';
  }
  const edited=e=>{if(e.target===field('start')||e.target===field('asof')){field('complete').value='';field('attendance').selectedIndex=0;field('used').value='';}invalidate();};
  form.addEventListener('input',edited);form.addEventListener('change',edited);
  form.addEventListener('reset',e=>{e.preventDefault();for(const el of form.querySelectorAll('input'))el.value=el.defaultValue;for(const el of form.querySelectorAll('select'))el.selectedIndex=0;invalidate();});
  form.addEventListener('submit',e=>{
   e.preventDefault();invalidate();try{
    const r=calculate({start:get('start'),asof:get('asof'),workplace:get('workplace'),schedule:get('schedule'),method:get('method'),complete:get('complete'),attendance:get('attendance'),used:get('used')});
    const title=doc.createElement('h3');title.textContent='현재 부여분 단순 차감: '+fmt(r.remaining)+'일';result.append(title);
    const note=doc.createElement('p');note.textContent='실제 사용 가능한 잔여 연차가 아닙니다. 이월·추가·선사용·소멸 예외·사용촉진·수당은 반영하지 않습니다.';result.append(note);
    const dl=doc.createElement('dl');for(const[label,value]of[
     ['기준일',r.asof+' (당일 재직 조건)'],['현재 부여기간',r.grantStart+' ~ '+r.grantEnd],['부여 기준',r.kind==='monthly'?'완료된 월 구간 '+r.completed+'개 중 입력 개근 '+r.grant+'개':'만 '+r.years+'년 근속 / 직전 1년 출근율 80% 이상 확인 조건'],
     ['현재 부여분',r.grant+'일'+(r.kind==='annual'?' (첫해 사용분을 여기서 다시 차감하지 않음)':'')],['입력 사용분',fmt(r.used)+'일'],['단순 차감식',r.grant+' − '+fmt(r.used)+' = '+fmt(r.remaining)+'일'],
     ['다음 부여 경계',r.nextGrant+' (그날 근로관계·출근 조건 확인 필요, 미래 부여 보장 아님)']
    ]){const dt=doc.createElement('dt'),dd=doc.createElement('dd');dt.textContent=label;dd.textContent=value;dl.append(dt,dd);}result.append(dl);result.hidden=false;status.textContent='계산 완료. 조건부 참고값이며 회사 연차 대장·권리·수당을 확정하지 않습니다.';
   }catch(e){status.textContent=e.message;}
  });invalidate();form.querySelector('[type=submit]').disabled=false;
 }
 return{date,period,calculate,mount};
});
