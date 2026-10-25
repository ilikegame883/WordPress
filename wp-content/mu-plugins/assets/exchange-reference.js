(function(){
'use strict';
const currencies=['KRW','USD','EUR','JPY','CNY','GBP','THB','PHP'];
function parseAmount(raw){
    if(typeof raw!=='string')throw new Error('선택한 통화의 금액을 숫자로 입력하세요.');
    const s=raw.trim();
    if(!/^(?:0|[1-9]\d*|[1-9]\d{0,2}(?:,\d{3})+)(?:\.\d{1,6})?$/.test(s))throw new Error('금액은 숫자와 올바른 쉼표로 입력하세요. 소수 6자리까지 지원하며 만원·통화명·지수 표기는 허용하지 않습니다.');
    const n=Number(s.replace(/,/g,''));
    if(!Number.isFinite(n)||n<=0||n>1e12)throw new Error('금액은 0 초과 1,000,000,000,000 이하로 입력하세요.');
    return n;
}
function validReference(data,now=Date.now()){
    if(!data||data.schema!==1||data.base!=='EUR'||!['live','cache'].includes(data.source_state)||!Number.isInteger(data.received_at)||data.received_at*1000>now+300000||now-data.received_at*1000>=3600000||!data.rates||JSON.stringify(Object.keys(data.rates))!==JSON.stringify(currencies))return false;
    if(!/^\d{4}-\d{2}-\d{2}$/.test(data.date))return false;
    const day=new Date(data.date+'T00:00:00Z');if(!Number.isFinite(day.getTime())||day.toISOString().slice(0,10)!==data.date)return false;
    const parts=new Intl.DateTimeFormat('en',{timeZone:'Europe/Berlin',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date(now));
    const part=k=>parts.find(p=>p.type===k).value,today=Date.parse(part('year')+'-'+part('month')+'-'+part('day')+'T00:00:00Z');
    if(day.getTime()>today||today-day.getTime()>7*86400000||data.rates.EUR!=='1')return false;
    return currencies.every(c=>typeof data.rates[c]==='string'&&/^(?:0|[1-9]\d*)(?:\.\d+)?$/.test(data.rates[c])&&Number.isFinite(Number(data.rates[c]))&&Number(data.rates[c])>0&&Number(data.rates[c])<=1e9);
}
function convert(amount,from,to,rates){
    if(!currencies.includes(from)||!currencies.includes(to))throw new Error('지원 통화를 선택하세요.');
    const n=from===to?amount:amount/Number(rates[from])*Number(rates[to]);
    if(!Number.isFinite(n)||n<=0||n>Number.MAX_SAFE_INTEGER)throw new Error('표시할 수 있는 계산 범위를 벗어났습니다. 금액을 줄여주세요.');
    return n;
}
function format(n){return n>0&&n<0.000001?'< 0.000001':n.toLocaleString('ko-KR',{maximumFractionDigits:6});}
const api={currencies,parseAmount,validReference,convert,format};
if(typeof module==='object'&&module.exports)module.exports=api;
if(typeof document==='undefined')return;
const add=(p,tag,text)=>{const n=document.createElement(tag);n.textContent=text;p.append(n);return n;};
for(const root of document.querySelectorAll('.tg-exchange-reference')){
    if(root.dataset.bound)continue;root.dataset.bound='1';
    const form=root.querySelector('form'),output=root.querySelector('.ec-output'),error=root.querySelector('.ec-error'),status=root.querySelector('.ec-source'),quotes=root.querySelector('.ec-quotes'),submit=form.querySelector('[type=submit]'),refresh=root.querySelector('.ec-refresh');
    let data=null,sequence=0,controller=null;
    function clear(){output.replaceChildren();output.hidden=true;error.textContent='';error.hidden=true;}
    function fail(message){clear();error.textContent=message;error.hidden=false;}
    function provenance(){
        quotes.replaceChildren();
        add(status,'p','자료 기준일: '+data.date+' (ECB의 날짜, 실시간 시각 아님)');
        const stamp=new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date(data.received_at*1000));
        add(status,'p','서버 수신: '+stamp+' KST · '+(data.source_state==='cache'?'최대 1시간 캐시 재사용':'이번 요청에서 수신')+' · 수신 시각은 환율 고시 시각이 아닙니다.');
        for(const c of currencies){add(quotes,'dt','1 EUR당 '+c);add(quotes,'dd',data.rates[c]+' '+c);}
    }
    function ensureReference(){
        if(validReference(data))return true;
        clear();data=null;submit.disabled=true;status.textContent='유효한 기준환율 자료가 없습니다. 자료를 다시 확인하거나 공식 ECB 자료를 이용하세요.';return false;
    }
    async function load(){
        sequence++;const seq=sequence;if(controller)controller.abort();controller=new AbortController();const abort=controller;
        clear();data=null;quotes.replaceChildren();submit.disabled=true;refresh.disabled=true;root.setAttribute('aria-busy','true');status.textContent='ECB 기준환율 자료를 확인하는 중입니다.';
        const timer=setTimeout(()=>abort.abort(),20000);
        try{
            const fd=new FormData();fd.append('action','nalkkul_ecb_reference');fd.append('nonce',root.dataset.nonce);
            const response=await fetch(root.dataset.ajax,{method:'POST',body:fd,signal:abort.signal,cache:'no-store'}),json=await response.json();
            if(seq!==sequence)return;
            if(!response.ok||json.success!==true){const error=new Error(typeof json.data?.message==='string'?json.data.message:'기준환율 자료를 확인할 수 없습니다.');error.userSafe=true;throw error;}
            if(!validReference(json.data)){const error=new Error('기준환율의 날짜·수신 시각·지원 통화를 확인할 수 없어 계산하지 않습니다.');error.userSafe=true;throw error;}
            data=json.data;status.replaceChildren();provenance();submit.disabled=false;
        }catch(e){if(seq===sequence){data=null;status.textContent='환율 자료를 확인할 수 없습니다. 미확인 고정 환율이나 이전 값으로 대신 계산하지 않습니다.';fail(e.name==='AbortError'?'조회 시간이 초과되었습니다. 잠시 후 다시 시도하세요.':(e.userSafe?e.message:'환율 응답을 확인할 수 없습니다. 잠시 후 다시 시도하거나 공식 ECB 자료를 확인하세요.'));}}
        finally{clearTimeout(timer);if(seq===sequence){controller=null;refresh.disabled=false;root.setAttribute('aria-busy','false');}}
    }
    form.addEventListener('input',clear);form.addEventListener('change',clear);
    form.addEventListener('submit',function(event){
        event.preventDefault();clear();if(!ensureReference())return;
        try{
            const amount=parseAmount(form.elements.amount.value),from=form.elements.from.value,to=form.elements.to.value,converted=convert(amount,from,to,data.rates);
            add(output,'h3',format(amount)+' '+from+' → '+format(converted)+' '+to);
            add(output,'p','기준일 '+data.date+' · 입력 금액 ÷ '+data.rates[from]+' ('+from+'/EUR) × '+data.rates[to]+' ('+to+'/EUR)');
            add(output,'p','날꿀닷컴의 교차환산 결과이며 수수료·현찰·카드·송금 환율을 반영하지 않습니다. 중간 값은 반올림하지 않고 표시만 소수 6자리까지 반올림합니다. 거래·정산 금액이 아닙니다.');
            const wrap=add(output,'div','');wrap.className='tg-table-wrap';const table=add(wrap,'table','');table.className='tg-table';table.setAttribute('aria-label','같은 기준일의 다른 지원 통화 환산');const head=add(table,'thead',''),tr=add(head,'tr','');add(tr,'th','통화 (1단위)');add(tr,'th','참고 환산 금액');const body=add(table,'tbody','');
            for(const c of currencies){if(c===from)continue;const row=add(body,'tr','');row.dataset.currency=c;add(row,'td',c);add(row,'td',format(convert(amount,from,c,data.rates))+' '+c);}
            output.hidden=false;
        }catch(e){fail(e.message);form.elements.amount.focus();}
    });
    root.querySelector('.ec-swap').addEventListener('click',()=>{const from=form.elements.from.value;form.elements.from.value=form.elements.to.value;form.elements.to.value=from;clear();});
    for(const quick of root.querySelectorAll('[data-quick]'))quick.addEventListener('click',()=>{form.elements.amount.value=Number(quick.dataset.quick).toLocaleString('ko-KR');clear();if(!submit.disabled)form.requestSubmit();});
    refresh.addEventListener('click',load);setInterval(()=>{if(data)ensureReference();},30000);load();
}
})();
