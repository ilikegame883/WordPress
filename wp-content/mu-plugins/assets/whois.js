(function(){
    'use strict';
    const script=document.currentScript,root=script.previousElementSibling;
    if(!root||!root.classList.contains('tg-whois-wrap'))return;
    const add=(parent,tag,text)=>{const e=document.createElement(tag);e.textContent=text;parent.append(e);return e;};
    const field=(dl,label,value)=>{add(dl,'dt',label);add(dl,'dd',typeof value==='string'&&value!==''?value:'자료 없음');};
    function render(output,envelope){
        const data=envelope.payload;
        if(!data||!['domain','ip'].includes(data.type)||!Number.isInteger(envelope.received_at)||!['live','cache'].includes(envelope.source_state))throw new Error('Invalid response');
        add(output,'h4','조회 대상: '+data.query);
        const received=new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Seoul',dateStyle:'short',timeStyle:'medium'}).format(new Date(envelope.received_at*1000));
        add(output,'p','원자료 서버 수신: '+received+' KST · '+(envelope.source_state==='cache'?'최대 1시간 캐시 재사용':'이번 요청에서 수신')+' · 원자료의 최종 수정 시각이 아닙니다.');
        const dl=add(output,'dl','');
        if(data.type==='domain'){
            field(dl,'등록기관',data.registrar);field(dl,'등록일 (원문)',data.registDate);field(dl,'등록정보 수정일 (원문)',data.lastUpdatedDate);field(dl,'사용 종료일 (원문)',data.expirationDate);
            field(dl,'DNSSEC (원문)',data.dnssec);if(!Array.isArray(data.nameServers))throw new Error('Invalid nameservers');field(dl,'네임서버 (등록정보)',data.nameServers.join('\n'));
            add(output,'p','종료일 원문이 비어 있거나 9999 등 특수 연도이면 실제 만료일로 해석하지 마세요. 만료 D-day를 계산하지 않습니다. 등록정보는 현재 DNS 응답이나 구매 가능성을 보증하지 않습니다.');
        }else{
            field(dl,'조회 레지스트리',data.registry);field(dl,'국가코드',data.countryCode);
            if(!Array.isArray(data.networks))throw new Error('Invalid networks');
            if(data.countryCode==='KR'&&data.networks.length===0)throw new Error('Missing domestic network');
            if(data.countryCode!=='KR')add(output,'p','해외 IP는 국가코드 정보만 표시합니다. 기관·실제 사용자·위치는 확인하지 않습니다.');
            const roles={ISP:'ISP 보유기관',PI:'PI 할당기관',user:'이용기관'};
            for(const n of data.networks){
                add(output,'h4',roles[n.role]||'원자료 기관');const net=add(output,'dl','');
                field(net,'기관명',n.orgName);field(net,'주소 범위',n.range);field(net,'프리픽스',n.prefix);field(net,'네트워크 이름',n.servName);field(net,'기관 주소 (사용자 위치 아님)',n.addr);field(net,'할당내역 등록일 (원문)',n.regDate);
            }
        }
    }
    for(const form of root.querySelectorAll('form[data-kind]')){
        const input=form.elements.query,button=form.querySelector('button'),status=form.querySelector('.whois-status'),output=form.querySelector('.whois-output');let sequence=0,controller=null;
        function clear(){sequence++;if(controller)controller.abort();controller=null;button.disabled=false;output.replaceChildren();output.hidden=true;status.replaceChildren();status.classList.remove('whois-error');form.setAttribute('aria-busy','false');}
        function fail(message){output.replaceChildren();output.hidden=true;status.textContent=message;status.classList.add('whois-error');status.setAttribute('role','alert');}
        input.addEventListener('input',clear);
        form.addEventListener('submit',async function(event){
            event.preventDefault();clear();const query=input.value.trim(),kind=form.dataset.kind;
            if(!query){fail('조회할 '+(kind==='domain'?'도메인':'공인 IPv4')+'을 입력하세요.');input.focus();return;}
            if(kind==='ip'&&(!/^\d{1,3}(\.\d{1,3}){3}$/.test(query)||query.split('.').some(v=>Number(v)>255))){fail('올바른 IPv4 주소를 입력하세요. IPv6는 지원하지 않습니다.');input.focus();return;}
            const seq=sequence,abort=new AbortController();controller=abort;button.disabled=true;form.setAttribute('aria-busy','true');status.setAttribute('role','status');status.textContent='조회 중…';
            const timer=setTimeout(()=>abort.abort(),22000);
            try{
                const fd=new FormData();fd.append('action','nalkkul_whois_'+kind);fd.append('nonce',root.dataset.nonce);fd.append('query',query);
                const r=await fetch(root.dataset.ajax,{method:'POST',body:fd,signal:abort.signal,cache:'no-store'}),json=await r.json();
                if(seq!==sequence)return;
                if(!r.ok||json.success!==true){fail(typeof json.data?.message==='string'?json.data.message:'조회에 실패했습니다. 잠시 후 다시 시도하세요.');return;}
                if(json.data?.payload?.type!==kind)throw new Error('Mismatched query type');
                render(output,json.data);output.hidden=false;status.textContent='조회 완료. 표시된 조회 대상과 수신 시각을 확인하세요.';
            }catch(e){if(seq===sequence)fail('조회 응답을 확인할 수 없습니다. 잠시 후 다시 시도하거나 공식 WHOIS에서 확인하세요.');}
            finally{clearTimeout(timer);if(seq===sequence){controller=null;button.disabled=false;form.setAttribute('aria-busy','false');}}
        });
    }
})();
