(function(root,factory){const api=factory();if(typeof module==='object'&&module.exports)module.exports=api;else{root.NalkkulYearEnd2025=api;api.mount();}})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 const max=1000000000000n, min=(a,b)=>a<b?a:b, positive=n=>n>0n?n:0n;
 function integer(value,label,cap=max){
  if(typeof value!=='string'||! /^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(value.trim()))throw Error(label+': 0 이상의 원 단위 정수를 입력하세요. 빈칸·음수·소수·지수 표기는 허용하지 않습니다.');
  const n=BigInt(value.trim().replaceAll(',',''));if(n>cap)throw Error(label+': 도구 입력 한도를 넘었습니다.');return n;
 }
 const fields={salary:'총급여',prepaid:'실제 기납부 소득세',dependents:'본인 포함 기본공제 인원',elderly:'경로우대 인원',children:'자녀세액공제 대상 인원',nps:'국민연금 본인 납부액',health:'건강·장기요양보험 본인 납부액',employ:'고용보험 본인 납부액',credit:'일반 신용카드',debit:'일반 체크카드·현금영수증',market:'전통시장',transit:'대중교통',culture:'문화체육',lease:'적격 금융기관 주택임차차입금 원리금',medGeneral:'일반 의료비',medUnlimited:'본인·6세 이하·65세 이상 의료비',eduSelf:'본인 교육비',donation:'당해 일반 비종교 기부금',insurance:'일반 보장성보험료',rent:'적격 월세',savings:'연금저축 납입액',irp:'IRP·DC 본인 추가 납입액'};
 function education(value,cap){
  if(typeof value!=='string')throw Error('교육비는 1명당 한 줄로 입력하세요.');
  const lines=value.trim().split(/\r?\n/);if(lines.length>20||lines.some(v=>v.trim()===''))throw Error('교육비는 빈 줄 없이 1명당 한 줄, 최대 20명입니다. 없으면 0을 입력하세요.');
  return lines.reduce((sum,line)=>sum+min(integer(line,'1인 교육비'),cap),0n);
 }
 function earnedDeduction(s){s=BigInt(s);let d=s<=5000000n?s*70n/100n:s<=15000000n?3500000n+(s-5000000n)*40n/100n:s<=45000000n?7500000n+(s-15000000n)*15n/100n:s<=100000000n?12000000n+(s-45000000n)*5n/100n:14750000n+(s-100000000n)*2n/100n;return min(d,20000000n);}
 function incomeTax(base){base=BigInt(base);const bands=[[14000000n,0n,6n],[50000000n,1260000n,15n],[88000000n,5760000n,24n],[150000000n,15440000n,35n],[300000000n,19940000n,38n],[500000000n,25940000n,40n],[1000000000n,35940000n,42n],[max,65940000n,45n]];for(const[limit,offset,rate]of bands)if(base<=limit)return positive(base*rate/100n-offset);throw Error('과세표준 한도 초과');}
 function earnedCredit(t,s){t=BigInt(t);s=BigInt(s);let limit;if(s<=33000000n)limit=740000n;else if(s<=70000000n)limit=positive(740000000n-(s-33000000n)*8n)/1000n>660000n?positive(740000000n-(s-33000000n)*8n)/1000n:660000n;else if(s<=120000000n)limit=positive(1320000n-(s-70000000n))/2n>500000n?positive(1320000n-(s-70000000n))/2n:500000n;else limit=positive(1000000n-(s-120000000n))/2n>200000n?positive(1000000n-(s-120000000n))/2n:200000n;return min(t<=1300000n?t*55n/100n:715000n+(t-1300000n)*30n/100n,limit);}
 function card(s,credit,debit,market,transit,culture){
  if(s>70000000n&&culture>0n)throw Error('총급여 7천만원 초과자는 문화체육란을 0으로 하고, 해당 사용액을 실제 결제수단별 일반 신용·체크 금액에 구분하세요.');
  let remain=s,weighted=0n;for(const[amount,rate]of[[credit,15n],[debit,30n],[culture,30n],[market,40n],[transit,40n]]){const quarter=amount*4n,used=min(quarter,remain);remain-=used;weighted+=(quarter-used)*rate;}
  const raw=weighted/400n,basic=min(raw,s<=70000000n?3000000n:2500000n),special=(market*40n+transit*40n+culture*30n)/100n,additional=min(min(positive(raw-basic),special),s<=70000000n?3000000n:2000000n);
  return{raw,basic,additional,total:basic+additional};
 }
 function medical(s,g,u){const threshold=s*3n,other=positive(g*100n-threshold),unlimited=positive(u*100n-positive(threshold-g*100n));return(min(other,700000000n)+unlimited)*15n/10000n;}
 function calculate(input){
  if(!input||input.year!=='2025')throw Error('2025년 귀속만 지원합니다.');
  if(input.scope!=='eligible')throw Error('지원 조건을 먼저 확인하세요. 다른 소득·중도 입퇴사·화면 밖 공제나 감면은 홈택스에서 계산하세요.');
  if(input.peopleConfirmed!==true||input.expensesConfirmed!==true)throw Error('인적공제와 적격 지출·제외 조건 확인이 필요합니다.');
  const v={};for(const[k,label]of Object.entries(fields))v[k]=integer(input[k],label,['dependents','elderly','children'].includes(k)?20n:max);
  if(v.salary===0n||v.dependents===0n)throw Error('총급여와 본인 포함 기본공제 인원은 0보다 커야 합니다.');
  if(v.children>v.dependents-1n||v.elderly+v.children>v.dependents)throw Error('자녀·경로우대 인원이 기본공제 인원과 맞지 않습니다. 본인은 자녀 수에 포함하지 마세요.');
  if(v.nps+v.health+v.employ>v.salary)throw Error('보험료 납부액이 총급여보다 큽니다. 일반 연간 납부 범위인지 확인하세요.');
  if(v.rent>0n&&v.salary>80000000n)throw Error('월세 입력이 있으나 이 모델의 총급여 8천만원 이하 조건을 넘었습니다. 월세 적격 여부를 확인하세요.');
  const eid=earnedDeduction(v.salary),earned=v.salary-eid,personal=v.dependents*1500000n+v.elderly*1000000n,cards=card(v.salary,v.credit,v.debit,v.market,v.transit,v.culture),housing=min(v.lease*40n/100n,4000000n),pensionBase=min(min(v.savings,6000000n)+v.irp,9000000n),pension=pensionBase*(v.salary<=55000000n?15n:12n)/100n,child=v.children===0n?0n:v.children===1n?250000n:550000n+(v.children-2n)*400000n;
  const eduBase=v.eduSelf+education(input.eduSchool,3000000n)+education(input.eduCollege,9000000n),donationBase=min(v.donation,earned*30n/100n);
  const credits={medical:medical(v.salary,v.medGeneral,v.medUnlimited),education:eduBase*15n/100n,donation:(min(donationBase,10000000n)*15n+positive(donationBase-10000000n)*30n)/100n,insurance:min(v.insurance,1000000n)*12n/100n,rent:min(v.rent,10000000n)*(v.salary<=55000000n?17n:15n)/100n};
  function branch(kind){
   const specialIncome=kind==='itemized'?v.health+v.employ+housing:0n,base=positive(earned-personal-v.nps-cards.total-specialIncome),tax=incomeTax(base),ec=earnedCredit(tax,v.salary),standard=kind==='standard'?130000n:0n,specialCredit=kind==='itemized'?Object.values(credits).reduce((a,b)=>a+b,0n):0n,totalCredit=ec+child+pension+standard+specialCredit,determined=positive(tax-totalCredit),difference=v.prepaid-determined;
   return{kind,specialIncome,base,tax,earnedCredit:ec,child,pension,standard,specialCredit,totalCredit,determined,difference,unused:positive(totalCredit-tax)};
  }
  const standard=branch('standard'),itemized=branch('itemized'),selected=itemized.determined<standard.determined?itemized:standard;
  return JSON.parse(JSON.stringify({year:'2025',salary:v.salary,prepaid:v.prepaid,earnedDeduction:eid,earnedIncome:earned,personal,nps:v.nps,cards,housing,pensionBase,eduBase,donationBase,credits,standard,itemized,selected},(_,value)=>typeof value==='bigint'?Number(value):value));
 }
 function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-yearend');if(!app)return;
  const form=app.querySelector('form'),status=app.querySelector('[role=status]'),out=app.querySelector('#nk-yearend-result'),submit=form.querySelector('[type=submit]');
  const money=n=>new Intl.NumberFormat('ko-KR').format(n)+'원',node=(tag,text)=>{const e=document.createElement(tag);e.textContent=text;return e;};
  function clear(message){out.replaceChildren();out.hidden=true;status.textContent=message;}
  function row(table,label,value){const tr=document.createElement('tr'),th=node('th',label);th.scope='row';tr.append(th,node('td',money(value)));table.append(tr);}
  function edited(e){if(e.target.type!=='checkbox')form.querySelectorAll('input[type=checkbox]').forEach(el=>el.checked=false);clear('입력이 바뀌었습니다. 확인 항목을 검토하고 다시 계산하세요.');}
  form.addEventListener('input',edited);form.addEventListener('change',edited);
  form.addEventListener('reset',()=>clear('입력과 결과를 초기화했습니다.'));
  form.addEventListener('submit',e=>{e.preventDefault();clear('계산 중입니다.');try{
   const input={};for(const key of[...Object.keys(fields),'eduSchool','eduCollege','year','scope'])input[key]=form.querySelector('[data-field="'+key+'"]').value;
   for(const key of['peopleConfirmed','expensesConfirmed'])input[key]=form.querySelector('[data-field="'+key+'"]').checked;
   const r=calculate(input),s=r.selected;out.append(node('h3','2025년 귀속 소득세 예상 비교'),node('p',(s.difference>0?'예상 환급 차액: ':s.difference<0?'예상 추가납부 차액: ':'입력 기납부액과 모형 세액의 차이: ')+money(Math.abs(s.difference))),node('p','지방소득세·농어촌특별세 제외. 신고용 확정 환급액이 아니며 소액부징수·10원 미만 처리 전의 원 단위 모형입니다.'));
   const table=document.createElement('table');table.append(node('caption','입력값과 소득세 계산 과정 — '+(s.kind==='standard'?'표준공제 선택 가정':'항목별 공제 선택 가정')));
   for(const[label,value]of[['총급여 (비과세 제외)',r.salary],['근로소득공제',r.earnedDeduction],['근로소득금액',r.earnedIncome],['인적공제',r.personal],['국민연금 공제',r.nps],['신용카드 등 공제',r.cards.total],['특별소득공제 (선택 가정)',s.specialIncome],['과세표준',s.base],['산출 소득세',s.tax],['근로소득세액공제',s.earnedCredit],['자녀세액공제',s.child],['연금계좌세액공제',s.pension],['표준세액공제',s.standard],['특별세액·월세 공제 합계',s.specialCredit],['소득세 결정세액 모형',s.determined],['입력한 실제 기납부 소득세',r.prepaid]])row(table,label,value);out.append(table);
   const comparison=document.createElement('table');comparison.append(node('caption','동시 적용하지 않는 두 선택의 결정세액 비교'));row(comparison,'표준공제 선택 가정',r.standard.determined);row(comparison,'항목별 공제 선택 가정',r.itemized.determined);out.append(comparison,node('p','낮은 세액의 선택 가정을 표시했습니다. 동률이면 표준공제 가정입니다. 표준 쪽은 건강·고용보험 및 주택임차차입금 공제, 의료·교육·보험·기부금 및 월세 공제를 포기한 경우입니다. 국민연금·자녀·연금계좌·카드 공제는 해당 조건에서 별도로 반영합니다. 실제 신청 선택은 회사·홈택스에서 확인하세요.'));
   const detail=document.createElement('details');detail.append(node('summary','항목별 선택에서 계산한 세부값'));const dt=document.createElement('table');for(const[label,value]of[['카드 기본한도 적용분',r.cards.basic],['카드 추가한도 적용분',r.cards.additional],['주택임차차입금 공제',r.housing],['연금계좌 대상 납입액',r.pensionBase],['1인별 한도 적용 교육비',r.eduBase],['기부금 당해 한도 적용액',r.donationBase],['의료비 세액공제',r.credits.medical],['교육비 세액공제',r.credits.education],['일반 비종교 기부금 세액공제',r.credits.donation],['일반 보장성보험료 세액공제',r.credits.insurance],['월세 세액공제',r.credits.rent]])row(dt,label,value);detail.append(dt);out.append(detail);
   if(s.unused>0)out.append(node('p','공제 계산 합계 중 산출세액을 넘는 '+money(s.unused)+'은 이 모형에서 추가 환급으로 만들지 않습니다. 이월·환급 가능한 권리의 판정값도 아닙니다.'));
   out.hidden=false;status.textContent='계산을 완료했습니다. 지원 조건·두 선택 가정과 지방세 제외 안내를 함께 확인하세요.';
  }catch(error){clear(error.message);}});
  submit.disabled=false;status.textContent='2025년 귀속 지원 조건을 확인하고 실제 기납부 소득세를 입력하세요.';
 }
 return{integer,earnedDeduction,incomeTax,earnedCredit,card,medical,education,calculate,mount};
});
