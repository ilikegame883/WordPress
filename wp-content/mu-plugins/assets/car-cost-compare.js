(function(root,factory){
 'use strict'; const api=factory();
 if(typeof module==='object'&&module.exports)module.exports=api;
 else{root.NalkkulCarCost=api;api.mount();}
})(typeof globalThis!=='undefined'?globalThis:this,function(){
 'use strict';
 const MODEL_DATE='2026-10-23',MAX=1000000000000n,KINDS=['gasoline','diesel','hybrid','electric','lpg'];
 const FIELD_LABELS={price:'차량가격',subsidy:'보조금',acquisition:'취득세 입력액',oneTime:'일시비용',insurance:'보험료',maintenance:'정비비',other:'기타 연간비용',annualTax:'연간 자동차세',financeFee:'최초 금융수수료',distance:'주행거리',efficiency:'효율',energyPrice:'에너지 단가',asOf:'확인일',basis:'금액 기준',kind:'유형',name:'이름',firstRate:'첫해 감가율',laterRate:'이후 감가율',taxMode:'자동차세 방식',financeMode:'금융비용 방식',resaleMode:'매각가 방식'};
 function fail(field,message){const e=Error(message);e.field=field;throw e;}
 function money(v,field='금액',limit=MAX){
  if(typeof v!=='string'||v.trim().length>17||!/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(v.trim()))fail(field,field+': 빈칸이 아닌 0 이상의 원 단위 정수를 입력하세요. 음수·소수·지수·잘못된 쉼표는 허용하지 않습니다.');
  const n=BigInt(v.trim().replaceAll(',',''));if(n>limit)fail(field,field+': 입력 한도를 초과했습니다. 금액은 각 칸 1조원, 거리는 연 100만km까지입니다.');return n;
 }
 function decimal(v,field,min,max){
  if(typeof v!=='string'||v.trim().length>13||!/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/.test(v.trim()))fail(field,field+': 0 이상의 숫자를 소수 둘째 자리까지 입력하세요. 빈칸·음수·지수·쉼표는 허용하지 않습니다.');
  const [whole,fraction='']=v.trim().split('.'),n=BigInt(whole)*100n+BigInt(fraction.padEnd(2,'0'));
  if(n<min||n>max)fail(field,field+': 허용 범위를 확인하세요. 효율은 0 초과~1000, 단가는 0~10000000, 감가율은 0~100%입니다.');return n;
 }
 function todayKst(){return new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());}
 function date(v,field,cutoff=todayKst()){if(typeof v!=='string'||!/^\d{4}-\d{2}-\d{2}$/.test(v)||v<'1900-01-01'||v>cutoff)fail(field,field+': 1900-01-01~'+cutoff+'의 실제 자료·가정 확인일을 입력하세요.');const d=new Date(v+'T00:00:00Z');if(!Number.isFinite(d.getTime())||d.toISOString().slice(0,10)!==v)fail(field,field+': 실제 날짜가 아닙니다.');return v;}
 function round(n,d){return n<0n?-((-n+d/2n)/d):(n+d/2n)/d;}
 function series(v,years,field){if(!Array.isArray(v)||v.length!==years)fail(field,field+': 선택한 보유 기간의 모든 연차 금액을 입력하세요.');return v.map((s,i)=>money(s,field+' '+(i+1)+'년'));}
 const serial=x=>JSON.parse(JSON.stringify(x,(_,v)=>typeof v==='bigint'?v.toString():v));
 function crossings(left,right){
  const rows=left.rows.map((row,i)=>{const difference=row.net-right.rows[i].net;return{year:row.year,difference,relation:difference<0n?'left':difference>0n?'right':'equal'};}),transitions=[],reversals=[];
  let previousStrict=null;
  rows.forEach((r,i)=>{if(i&&r.relation!==rows[i-1].relation)transitions.push({fromYear:rows[i-1].year,toYear:r.year,from:rows[i-1].relation,to:r.relation});if(r.relation!=='equal'){if(previousStrict&&previousStrict.relation!==r.relation)reversals.push({fromYear:previousStrict.year,toYear:r.year,from:previousStrict.relation,to:r.relation});previousStrict=r;}});
  return{left:left.id,right:right.id,rows,firstLeftLower:rows.find(r=>r.relation==='left')?.year??null,firstRightLower:rows.find(r=>r.relation==='right')?.year??null,equalYears:rows.filter(r=>r.relation==='equal').map(r=>r.year),transitions,reversals,upfrontDifference:left.initialCost-right.initialCost};
 }
 function calculate(x){
  if(!x||typeof x.years!=='string'||!/^(?:[1-9]|10)$/.test(x.years))fail('years','보유 기간: 1~10년의 정수를 입력하세요.');
  if(!Array.isArray(x.vehicles)||x.vehicles.length<1||x.vehicles.length>3)throw Error('차량은 1~3개 비교 칸을 지원합니다.');
  const years=Number(x.years);
  const vehicles=[];
  for(let i=0;i<x.vehicles.length;i++){
   const v=x.vehicles[i],id=String.fromCharCode(65+i),label='차량 '+id+' ';
   if(!v||typeof v.enabled!=='boolean')throw Error(label+'비교 여부를 확인하세요.');if(!v.enabled)continue;
   if(!['assumption','quote'].includes(v.basis))fail(label+'금액 기준',label+'견적 또는 직접 정한 가정을 선택하세요.');
   const asOf=date(v.asOf,label+'확인일');
   if(!KINDS.includes(v.kind))fail(label+'유형',label+'지원하는 연료 유형을 선택하세요.');
   if(typeof v.name!=='string'||v.name.length>40)fail(label+'이름',label+'비교 이름은 40자 이내입니다.');
   const get=key=>money(v[key],label+FIELD_LABELS[key]),price=get('price'),subsidy=get('subsidy'),acquisition=get('acquisition'),oneTime=get('oneTime'),insurance=get('insurance'),maintenance=get('maintenance'),other=get('other'),distance=money(v.distance,label+'주행거리',1000000n);
   if(price===0n)fail(label+'차량가격',label+'구매 가격은 0보다 커야 합니다. 무상 취득은 지원하지 않습니다.');
   if(subsidy>price)fail(label+'보조금',label+'차량대금에서 차감하는 보조금은 차량 가격을 넘을 수 없습니다. 다른 지원금·중복 반영을 확인하세요.');
   let efficiency=null,energyPrice=null,annualFuel=0n;
   if(distance>0n){efficiency=decimal(v.efficiency,label+'효율',1n,100000n);energyPrice=decimal(v.energyPrice,label+'에너지 단가',0n,1000000000n);annualFuel=round(distance*energyPrice,efficiency);}
   let taxes;
   if(v.taxMode==='fixed')taxes=Array(years).fill(get('annualTax'));
   else if(v.taxMode==='series')taxes=series(v.taxYears,years,label+'연도별 자동차세');
   else fail(label+'자동차세 방식',label+'자동차세는 직접 정한 매년 동일액 또는 연도별 금액을 선택하세요.');
   let financeFee=0n,finance=Array(years).fill(0n);
   if(v.financeMode==='quote'){financeFee=get('financeFee');finance=series(v.financeYears,years,label+'연도별 이자·수수료');}
   else if(v.financeMode!=='cash')fail(label+'금융비용 방식',label+'일시불 또는 별도 금융비용 견적을 선택하세요.');
   let resales,firstRate=null,laterRate=null;
   if(v.resaleMode==='rates'){
    firstRate=decimal(v.firstRate,label+'첫해 감가율',0n,10000n);laterRate=decimal(v.laterRate,label+'이후 감가율',0n,10000n);resales=[];let residual=price;
    for(let y=0;y<years;y++){residual=round(residual*(10000n-(y===0?firstRate:laterRate)),10000n);resales.push(residual);}
   }else if(v.resaleMode==='values')resales=series(v.resaleYears,years,label+'연도별 매각가');
   else fail(label+'매각가 방식',label+'직접 정한 감가율 또는 연도별 매각가를 선택하세요.');
   const purchaseNet=price-subsidy,initialCost=purchaseNet+acquisition+oneTime+financeFee,annualBase=annualFuel+insurance+maintenance+other,rows=[];
   let operatingCum=0n,financeCum=0n,taxCum=0n;
   for(let y=0;y<years;y++){
    const operating=annualBase+taxes[y];operatingCum+=operating;financeCum+=finance[y];taxCum+=taxes[y];
    const beforeResale=initialCost+operatingCum+financeCum,net=beforeResale-resales[y];
    rows.push({year:y+1,fuel:annualFuel,tax:taxes[y],insurance,maintenance,other,finance:finance[y],operating,operatingCum,financeCum,resale:resales[y],beforeResale,net});
   }
   const final=rows[rows.length-1],months=BigInt(years*12),totals={purchaseNet,acquisition,oneTime,financeFee,fuel:annualFuel*BigInt(years),tax:taxCum,insurance:insurance*BigInt(years),maintenance:maintenance*BigInt(years),other:other*BigInt(years),finance:financeCum,resale:final.resale,beforeResale:final.beforeResale,net:final.net,monthlyRunning:round(operatingCum,months),monthlyAllIn:round(final.net,months)};
   vehicles.push({id,name:v.name.trim()||'차량 '+id,basis:v.basis,asOf,kind:v.kind,price,subsidy,distance,efficiency,energyPrice,taxMode:v.taxMode,financeMode:v.financeMode,resaleMode:v.resaleMode,firstRate,laterRate,annualFuel,initialCost,rows,totals});
  }
  if(!vehicles.length)throw Error('최소 1대의 비교 차량을 선택하세요.');
  if(x.confirmed!==true)fail('confirmed','입력 근거·가정·원금 중복 없음을 확인한 뒤 비교하세요.');
  const pairs=[];for(let i=0;i<vehicles.length;i++)for(let j=i+1;j<vehicles.length;j++)pairs.push(crossings(vehicles[i],vehicles[j]));
  return serial({modelDate:MODEL_DATE,years,vehicles,pairs});
 }
function mount(){
  if(typeof document==='undefined')return;const app=document.getElementById('nk-car-cost');if(!app)return;
  const form=app.querySelector('form'),out=app.querySelector('[data-result]'),status=app.querySelector('[role=status]'),cards=[...form.querySelectorAll('[data-car]')],global=key=>form.querySelector('[data-global="'+key+'"]');
  const input=(card,key)=>card.querySelector('[data-key="'+key+'"]'),el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;},won=n=>BigInt(n).toLocaleString('ko-KR')+'원',dec=n=>n===null?'미사용':(BigInt(n)/100n).toString()+'.'+(BigInt(n)%100n).toString().padStart(2,'0');
  const kinds={gasoline:'가솔린',diesel:'디젤',hybrid:'하이브리드',electric:'전기',lpg:'LPG'};
  function clear(message){out.replaceChildren();out.hidden=true;status.textContent=message;}
  function sync(){
   const n=/^(?:[1-9]|10)$/.test(global('years').value)?Number(global('years').value):0;
   for(const card of cards){
    const enabled=input(card,'enabled').checked,body=card.querySelector('[data-car-body]');body.hidden=!enabled;body.disabled=!enabled;
    const set=(key,on)=>{const box=card.querySelector('[data-block="'+key+'"]');box.hidden=!on;for(const node of box.querySelectorAll('input'))node.disabled=!on;};
    set('taxFixed',input(card,'taxMode').value==='fixed');set('taxSeries',input(card,'taxMode').value==='series');set('finance',input(card,'financeMode').value==='quote');set('resaleRates',input(card,'resaleMode').value==='rates');set('resaleValues',input(card,'resaleMode').value==='values');
    for(const row of card.querySelectorAll('[data-year-row]')){const visible=Number(row.dataset.yearRow)<=n;row.hidden=!visible;row.querySelector('input').disabled=!visible||row.closest('[data-block]').hidden;}
    const parked=input(card,'distance').value.trim()==='0';input(card,'efficiency').disabled=parked;input(card,'energyPrice').disabled=parked;
    card.querySelector('[data-unit]').textContent=input(card,'kind').value==='electric'?'전비 km/kWh · 청구 에너지 단가 원/kWh':'연비 km/L · 주유 에너지 단가 원/L (유형을 확인하세요)';
   }
  }
  function edit(e){if(e.target!==global('confirmed'))global('confirmed').checked=false;sync();clear('입력이 바뀌었습니다. 비교 조건을 확인하고 다시 계산하세요.');}
  form.addEventListener('input',edit);form.addEventListener('change',edit);
  form.addEventListener('reset',e=>{
   e.preventDefault();for(const n of form.querySelectorAll('input,select')){if(n.type==='checkbox')n.checked=n.dataset.default==='true';else n.value=n.tagName==='SELECT'?n.dataset.default:'';}
   sync();clear('모든 금액·가정·확인·결과를 초기화했습니다. 0원도 직접 입력하세요.');
  });
  app.querySelector('[data-example]').addEventListener('click',()=>{
   form.reset();global('years').value='5';
   for(let i=0;i<2;i++){
    const card=cards[i];input(card,'enabled').checked=true;
    const example={name:'가상 '+(i===0?'가솔린 A':'전기 B'),basis:'assumption',asOf:MODEL_DATE,kind:i===0?'gasoline':'electric',price:i===0?'10000000':'12000000',subsidy:'0',acquisition:'0',oneTime:'0',distance:'10000',efficiency:i===0?'10':'5',energyPrice:i===0?'1000':'200',insurance:'0',maintenance:'0',other:'0',taxMode:'fixed',annualTax:'200000',financeMode:'cash',resaleMode:'rates',firstRate:'20',laterRate:'10'};
    for(const[k,v]of Object.entries(example))input(card,k).value=v;
   }
   sync();clear('가상 예제를 채웠습니다. 실제 차량·세율·보조금·가격이 아닙니다. 근거와 가정을 확인한 뒤 계산하세요.');
  });
  function wrap(table,label){const d=el('div');d.className='nk-car-scroll';d.tabIndex=0;d.setAttribute('role','region');d.setAttribute('aria-label',label+' — 가로 스크롤 가능');d.append(table);return d;}
  function head(table,labels){const h=el('thead'),tr=el('tr');for(const t of labels){const th=el('th',t);th.scope='col';tr.append(th);}h.append(tr);table.append(h);}
  function render(r){
   out.append(el('h3','입력 가정의 구매·보유 비용 비교'),el('p',r.years+'년, 계산 규칙 대조일 '+r.modelDate+'. 실제 상품·세금·보조금·매각가를 조회하거나 구매를 추천한 결과가 아닙니다. 모든 금액은 원 단위입니다.'));
   const summary=el('table');summary.append(el('caption','차량대금은 한 번 합산, 매각가는 한 번 차감 — 실제 대출 현금흐름표 아님'));head(summary,['항목',...r.vehicles.map(v=>v.id+' · '+v.name)]);const body=el('tbody');summary.append(body);
   for(const[label,key]of[['보조금 차감 차량대금','purchaseNet'],['취득 관련 세금 입력액','acquisition'],['등록·채권·충전기 등 일시비용','oneTime'],['최초 금융 수수료','financeFee'],['전체 에너지 비용','fuel'],['전체 자동차세 입력액','tax'],['전체 보험료','insurance'],['전체 정비비','maintenance'],['전체 기타 연간 비용','other'],['전체 이자·수수료','finance'],['매각 차감 전 비용 합계','beforeResale'],['마지막 매각가 가정 (차감)','resale'],['매각 차감 후 총 소유비용','net'],['월평균 유지비 (금융비용 제외)','monthlyRunning'],['월평균 총 소유비용 (매각 포함)','monthlyAllIn']]){
    const tr=el('tr'),th=el('th',label);th.scope='row';tr.append(th);for(const v of r.vehicles){const td=el('td',won(v.totals[key]));td.dataset.metric=key;td.dataset.vehicle=v.id;tr.append(td);}body.append(tr);
   }out.append(wrap(summary,'총 소유비용 비교'));
   for(const v of r.vehicles){
    const section=el('section');section.dataset.vehicleDetail=v.id;section.append(el('h4',v.id+' · '+v.name+' — '+kinds[v.kind]),el('p',(v.basis==='quote'?'사용자가 정리한 견적':'사용자가 직접 정한 가정')+' · 확인일 '+v.asOf+' · 원차량가격 '+won(v.price)+' · 차량대금 차감 보조금 '+won(v.subsidy)+' · 연 주행 '+BigInt(v.distance).toLocaleString('ko-KR')+'km · '+(v.efficiency===null?'0km이므로 효율·단가는 계산에 사용하지 않음':'효율 '+dec(v.efficiency)+(v.kind==='electric'?'km/kWh':'km/L')+' · 단가 '+dec(v.energyPrice)+(v.kind==='electric'?'원/kWh':'원/L'))+'.'));
    section.append(el('p','자동차세 '+(v.taxMode==='fixed'?'사용자 입력 매년 동일액':'사용자 입력 연도별 금액')+' · 금융비용 '+(v.financeMode==='cash'?'일시불 가정, 금융비용 없음':'견적 이자·수수료만 합산, 대출원금 중복 제외')+' · 매각가 '+(v.resaleMode==='rates'?'첫해 '+dec(v.firstRate)+'%, 이후 매년 '+dec(v.laterRate)+'% 감가 가정':'입력한 각 연말 금액')+'.'));
    if(v.energyPrice==='0')section.append(el('p','에너지 단가 0원 가정입니다. 실제 무료 주유·충전 가능성을 확인한 결과가 아닙니다.'));
    if(BigInt(v.totals.net)<0n)section.append(el('p','차감 후 비용이 음수입니다. 입력한 매각가가 합산 비용보다 크다는 뜻이며 실제 이익·지원금 적격성·판매 가능성을 보장하지 않습니다.'));
    const chart=el('div');chart.className='nk-car-chart';chart.setAttribute('aria-hidden','true');const max=r.vehicles.reduce((max,v)=>v.rows.reduce((m,row)=>BigInt(row.beforeResale)>m?BigInt(row.beforeResale):m,max),0n);
    for(const row of v.rows){const bar=el('div'),span=el('span');bar.append(el('span',row.year+'년'));span.className='nk-car-bar';span.style.width=(max>0n?Number(BigInt(row.beforeResale)*10000n/max)/100:0)+'%';bar.append(span);chart.append(bar);}
    section.append(el('p','막대는 모든 비교 차량에서 같은 최대값을 기준으로 한 매각 차감 전 누적 비용의 상대 크기이며, 아래 표의 매각 후 비용과 다른 지표입니다.'),chart);
    const detail=el('details');detail.append(el('summary',v.id+' 연도별 에너지·세금·금융·매각 비용 보기'));const table=el('table');table.append(el('caption','각 연말에 보유를 끝내고 매각한다고 가정한 비교입니다. 매년 실제로 매각하지 않습니다.'));head(table,['연차','에너지','자동차세','보험','정비','기타','이자·수수료','연간 유지비','매각 전 누계','매각가 가정','매각 후 총비용']);const tb=el('tbody');table.append(tb);
    for(const row of v.rows){const tr=el('tr'),th=el('th',row.year+'년');th.scope='row';tr.append(th);for(const key of['fuel','tax','insurance','maintenance','other','finance','operating','beforeResale','resale','net'])tr.append(el('td',won(row[key])));tb.append(tr);}detail.append(wrap(table,v.id+' 연도별 비용'));section.append(detail);out.append(section);
   }
   if(r.pairs.length)out.append(el('h4','연말 표본의 비용 차이와 우위 전환'),el('p','첫 낮은 연말이 이후에도 계속 유리하다는 뜻은 아닙니다. 같은 비용은 더 저렴함으로 세지 않습니다. 선택한 기간 밖·연중 정확한 손익분기 시점은 계산하지 않습니다.'));
   for(const pair of r.pairs){
    const label=rel=>rel==='left'?pair.left+' 비용 낮음':rel==='right'?pair.right+' 비용 낮음':'같음',section=el('section');section.dataset.pair=pair.left+pair.right;
    section.append(el('h5',pair.left+' − '+pair.right+' 총 소유비용 차이'),el('p',pair.left+'가 처음 엄격히 낮은 연말: '+(pair.firstLeftLower===null?'선택 범위에 없음':pair.firstLeftLower+'년')+' · '+pair.right+'가 처음 엄격히 낮은 연말: '+(pair.firstRightLower===null?'선택 범위에 없음':pair.firstRightLower+'년')+' · 같은 연말: '+(pair.equalYears.length?pair.equalYears.join(', ')+'년':'없음')+' · 엄격한 우위 전환 '+pair.reversals.length+'회.'));
    if(pair.reversals.length)section.append(el('p','선택 범위에서 비용 우위가 바뀌었습니다. 첫 우위 연도만으로 계속 저렴하다고 판단하지 마세요.'));
    if(pair.transitions.length)section.append(el('p','연말 상태 변화: '+pair.transitions.map(t=>t.fromYear+'년 '+label(t.from)+' → '+t.toYear+'년 '+label(t.to)).join(' / ')));
    const table=el('table');table.append(el('caption','차이 = '+pair.left+' − '+pair.right+'; 음수면 '+pair.left+' 비용이 낮습니다'));head(table,['연말','부호 있는 비용 차이','이 연말 비교']);const tb=el('tbody');table.append(tb);
    for(const row of pair.rows){const tr=el('tr'),th=el('th',row.year+'년');th.scope='row';tr.append(th,el('td',won(row.difference)),el('td',label(row.relation)));tb.append(tr);}section.append(wrap(table,pair.left+pair.right+' 비용 차이'));out.append(section);
   }
   out.append(el('p','총비용의 월평균은 비용을 보유 개월로 나눈 값이지 월 할부 납입액이 아닙니다. 이자·기회비용 할인·물가·미반영 비용·견적의 정확성·매각 가능성은 별도로 검토하세요.'));
   out.hidden=false;
  }
  form.addEventListener('submit',e=>{
   e.preventDefault();clear('계산 중입니다.');try{
    const n=/^(?:[1-9]|10)$/.test(global('years').value)?Number(global('years').value):0;
    const data={years:global('years').value,confirmed:global('confirmed').checked,vehicles:cards.map(card=>{
     const v={};for(const f of card.querySelectorAll('[data-key]'))v[f.dataset.key]=f.type==='checkbox'?f.checked:f.value;
     for(const key of['taxYears','financeYears','resaleYears'])v[key]=[...card.querySelectorAll('[data-series="'+key+'"]')].slice(0,n).map(f=>f.value);return v;
    })};render(calculate(data));status.textContent='계산 완료. 입력 근거·연말 매각가·비용 차이를 확인하세요. 구매 추천·실제 세금·지원금 심사 결과가 아닙니다.';
   }catch(err){clear(err.message);if(err.field==='years'||err.field==='confirmed')global(err.field).focus();else{
    const m=/^차량 ([ABC]) (.+)$/.exec(err.field||'');if(m){const card=cards[m[1].charCodeAt(0)-65],key=Object.keys(FIELD_LABELS).find(k=>FIELD_LABELS[k]===m[2]);let target=key&&input(card,key);const annual=/^연도별 (자동차세|이자·수수료|매각가) ([0-9]+)년$/.exec(m[2]);if(annual){const key={'자동차세':'taxYears','이자·수수료':'financeYears','매각가':'resaleYears'}[annual[1]];target=card.querySelectorAll('[data-series="'+key+'"]')[Number(annual[2])-1];}if(target&&!target.disabled)target.focus();}
   }}
  });
  sync();form.querySelector('[type=submit]').disabled=false;app.querySelector('[data-example]').disabled=false;status.textContent='차량과 같은 보유 기간을 선택하고 금액·가정을 입력하세요. 0원·0km는 그 값 그대로 처리합니다.';
 }
 return{MODEL_DATE,money,decimal,date,round,calculate,mount};
});
