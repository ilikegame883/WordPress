(function (root) {
    'use strict';
    function number(value, max, key) {
        if (typeof value !== 'string' || !/^(?:0|[1-9]\d*|[1-9]\d{0,2}(?:,\d{3})+)$/.test(value.trim())) throw Object.assign(new Error('비어 있지 않은 음수·소수 없는 정수를 입력하세요.'), {key});
        const n = BigInt(value.trim().replace(/,/g, '')); if (n > BigInt(max)) throw Object.assign(new Error('도구의 입력 범위를 초과했습니다.'), {key}); return n;
    }
    function calculate(v) {
        if (!['metered','flat','free'].includes(v.mode)) throw Object.assign(new Error('요금 가정을 선택하세요.'), {key:'mode'});
        const duration = number(v.duration,1440,'duration');
        if (typeof v.basis !== 'string' || !v.basis.trim() || v.basis.trim().length > 200) throw Object.assign(new Error('요금표 출처 또는 가정 근거를 200자 이내로 입력하세요.'), {key:'basis'});
        if (v.confirmed !== true) throw Object.assign(new Error('계산 범위와 가정을 확인한 뒤 체크하세요.'), {key:'confirmed'});
        let base=0n, blocks=0n, extra=0n, basicTime=0n, unit=0n, extraFee=0n;
        if(v.mode!=='free') base=number(v.basicFee,1000000000,'basicFee');
        if(v.mode==='metered'){
            basicTime=number(v.basicTime,1440,'basicTime'); unit=number(v.extraTime,1440,'extraTime'); extraFee=number(v.extraFee,1000000000,'extraFee');
            if(unit===0n)throw Object.assign(new Error('추가시간은 1분 이상이어야 합니다.'), {key:'extraTime'});
            const rest=duration-basicTime;if(rest>0n)blocks=(rest+unit-1n)/unit;extra=blocks*extraFee;
        }
        if(duration===0n){base=0n;blocks=0n;extra=0n;}
        return {total:base+extra,base,blocks,extra,duration,mode:v.mode,basicTime,unit,extraFee,basis:v.basis.trim()};
    }
    const api={calculate}; if(typeof module!=='undefined'&&module.exports)module.exports=api;
    if(!root.document)return;
    const app=document.getElementById('nk-parking');if(!app)return;
    const form=app.querySelector('[data-search]'),city=app.querySelector('#pk-city'),district=app.querySelector('#pk-district'),keyword=app.querySelector('#pk-keyword'),submit=form.querySelector('[type=submit]');
    const result=app.querySelector('[data-results]'),status=app.querySelector('[data-search-status]'),catalog=JSON.parse(app.querySelector('[data-cities]').textContent);
    const calc=app.querySelector('[data-calculator]'),out=app.querySelector('[data-calculation]'),calcStatus=calc.querySelector('[role=status]'),f=k=>calc.querySelector('[data-key="'+k+'"]');
    let controller=null,sequence=0,data=null;
    const el=(tag,text)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=String(text);return n;};
    const fmt=n=>String(n).replace(/\B(?=(\d{3})+(?!\d))/g,',');
    function invalidate(){out.hidden=true;out.replaceChildren();calcStatus.textContent='입력 또는 가져온 가정을 확인한 뒤 계산하세요.';}
    function mode(){const free=f('mode').value==='free',metered=f('mode').value==='metered';f('basicFee').disabled=free;for(const k of['basicTime','extraTime','extraFee'])f(k).disabled=!metered;}
    calc.addEventListener('input',e=>{invalidate();if(e.target!==f('confirmed'))f('confirmed').checked=false;});
    calc.addEventListener('change',e=>{invalidate();if(e.target!==f('confirmed'))f('confirmed').checked=false;mode();});
    calc.addEventListener('reset',()=>{invalidate();setTimeout(mode,0);});
    calc.addEventListener('submit',e=>{e.preventDefault();invalidate();try{
        const values={};for(const k of['mode','duration','basis','basicFee','basicTime','extraTime','extraFee'])values[k]=f(k).value;values.confirmed=f('confirmed').checked;
        const value=calculate(values);out.append(el('h3','입력 가정의 계산 결과: '+fmt(value.total)+'원'));
        out.append(el('p',`${value.basis} · ${value.duration}분 · ${value.mode==='free'?'전 시간 무료 가정':value.mode==='flat'?'1회 고정요금 가정':'기본시간 이후 추가 단위마다 올림 과금 가정'}`));
        out.append(el('p',`기본료 ${fmt(value.base)}원 + 추가 ${value.blocks}단위 × ${fmt(value.extraFee)}원 = ${fmt(value.extra)}원. 합계 ${fmt(value.total)}원.`));
        out.append(el('p','현장 청구액·감면·주차권·일 최대요금·날짜 경과를 판정하지 않는 단일 방문 가정입니다. 주차시간 0분은 이 모델에서 0원입니다.'));out.hidden=false;calcStatus.textContent='가정 계산이 완료되었습니다.';
    }catch(error){calcStatus.textContent=error.message;const target=f(error.key);if(target)target.focus();}});
    function loadExample(){calc.reset();f('mode').value='metered';for(const[k,v]of Object.entries({basicTime:'30',basicFee:'1000',extraTime:'15',extraFee:'500',duration:'60',basis:'가상 예제: 실제 주차장 요금표가 아닙니다.'}))f(k).value=v;mode();invalidate();}
    app.querySelector('[data-example]').addEventListener('click',loadExample);
    function clear(){sequence++;if(controller)controller.abort();controller=null;data=null;submit.disabled=!Object.keys(catalog).length;result.hidden=true;result.replaceChildren();invalidate();}
    city.addEventListener('change',()=>{clear();district.replaceChildren(new Option('전체',''));for(const name of Object.keys(catalog[city.value]?.districts||{}))district.add(new Option(name,name));district.disabled=!city.value;status.textContent='지역 조건이 바뀌었습니다. 다시 조회하세요.';});
    for(const node of[district,keyword])node.addEventListener(node===keyword?'input':'change',()=>{clear();status.textContent='검색 조건이 바뀌었습니다. 다시 조회하세요.';});
    form.addEventListener('reset',()=>{clear();district.replaceChildren(new Option('전체',''));district.disabled=true;status.textContent='저장자료에서 지역을 선택해 조회하세요.';});
    form.addEventListener('submit',e=>{e.preventDefault();search(1);});
    async function search(page){
        if(!city.value){clear();status.textContent='자료에 있는 시/도를 선택하세요.';city.focus();return;}
        const query={city:city.value,district:district.value,keyword:keyword.value.trim(),page};clear();const ticket=sequence;controller=new AbortController();submit.disabled=true;status.textContent='공식 저장자료를 검색하고 있습니다.';
        const body=new FormData();body.append('action','nalkkul_parking_search');body.append('nonce',app.dataset.nonce);body.append('version','2');for(const[k,v]of Object.entries(query))body.append(k,String(v));
        try{const response=await fetch(app.dataset.endpoint,{method:'POST',body,credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!response.ok)throw new Error(response.status===429?'조회 횟수가 많습니다. 1분 뒤 다시 시도하세요.':'요청을 확인하지 못했습니다. 새로고침 후 다시 시도하세요.');const json=await response.json();if(ticket!==sequence)return;if(!json.success)throw new Error(json.data?.message||'자료 검색에 실패했습니다.');
            const value=json.data;if(value?.schema!==2||!Array.isArray(value.items)||Object.entries(query).some(([k,v])=>value.query?.[k]!==v))throw new Error('조건에 맞는 응답을 확인하지 못했습니다.');data=value;render();status.textContent='저장자료 검색이 완료되었습니다. 기준일과 제한을 확인하세요.';
        }catch(error){if(ticket!==sequence)return;data=null;result.hidden=true;result.replaceChildren();status.textContent=error.name==='AbortError'?'요청을 취소했습니다.':error instanceof SyntaxError||error instanceof TypeError?'네트워크 또는 응답 형식을 확인하지 못했습니다. 다시 조회하세요.':error.message;}
        finally{if(ticket===sequence)submit.disabled=false;}
    }
    const unknown=(n,unit)=>n===null?'미확인':fmt(n)+unit;
    const hours=a=>a?.[0]&&a?.[1]?a[0]+'–'+a[1]:'미확인';
    function importRate(row){invalidate();f('confirmed').checked=false;f('mode').value='metered';for(const[k,v]of Object.entries({basicTime:row.basic_time,basicFee:row.basic_fee,extraTime:row.add_time,extraFee:row.add_fee}))f(k).value=v===null?'':String(v);
        f('basis').value=(row.name+' / 원자료 '+(row.reference_date||'기준일 미확인')+' / 내려받기 '+data.downloaded_kst+' KST').slice(0,200);mode();calcStatus.textContent='기록의 네 단위만 불러왔습니다. 무료·감면·주차권 등의 조건은 별도 확인하고 가정 체크 후 계산하세요.';f('duration').focus();calc.scrollIntoView({behavior:'smooth',block:'start'});
    }
    function render(){result.replaceChildren();result.hidden=false;
        result.append(el('p',`${data.query.city} · ${data.query.district||'전체'} · 검색어 ${data.query.keyword||'없음'} | 저장자료 일치 ${fmt(data.total)}건 중 ${data.items.length?data.offset+1:0}–${data.offset+data.items.length}건 (페이지 ${data.query.page}, 최대 20건)`));
        result.append(el('p',`공식 파일 내려받기: ${data.downloaded_kst} KST. 실시간 API·빈자리 조회가 아닙니다. 원본 ${fmt(data.source_total)}행 중 검증 ${fmt(data.indexed_count)}행, 식별·주소 불명 ${data.invalid_count}행 및 표시필드 중복 ${data.duplicate_count}행 제외.`));
        if(data.refresh_failed||data.old_snapshot){const warning=el('p',(data.refresh_failed?'최근 갱신 확인에 실패해 이전 저장자료를 유지합니다. ':'')+(data.old_snapshot?'내려받은 지 8일이 넘었습니다. ':'')+'현장 최신 상태를 보장하지 않습니다.');warning.className='pk-warning';result.append(warning);}
        if(!data.items.length)result.append(el('p','이 저장자료에서 일치하는 기록이 없습니다. 해당 지역에 주차장이 없다는 뜻은 아닙니다.'));
        for(const row of data.items){const card=el('article');card.append(el('h3',row.name),el('p',row.address));if(row.land_address&&row.land_address!==row.address)card.append(el('p','지번 원문: '+row.land_address));
            card.append(el('p',`관리번호 ${row.id} · ${row.category||'공영/민영 미확인'} · 유형 ${row.type||'미확인'} · 주차면 ${unknown(row.capacity,'면')} (빈자리 수 아님)`));
            card.append(el('p',`원자료 기준일: ${row.reference_date||'미확인'} · 요금 정보: ${row.charge_type||'미확인'}`));
            card.append(el('p',`기본 ${unknown(row.basic_time,'분')} / ${unknown(row.basic_fee,'원')} · 추가 ${unknown(row.add_time,'분')} / ${unknown(row.add_fee,'원')}`));
            card.append(el('p',`1일 주차권 ${unknown(row.day_ticket,'원')} · 적용시간 원문 ${row.day_ticket_hours||'미확인'} (일 최대요금으로 자동 적용하지 않음)`));
            card.append(el('p',`운영요일 ${row.days||'미확인'} · 평일 ${hours(row.weekday)} · 토요일 ${hours(row.saturday)} · 공휴일 ${hours(row.holiday)}. 현재 영업 여부는 판단하지 않습니다.`));
            card.append(el('p',`관리기관 ${row.institution||'미확인'} · 연락처 ${row.phone||'미확인'}`),el('p',row.note||'특기사항 미제공: 제한·감면은 현장 확인'));
            const button=el('button','이 기록의 단위요금을 가정으로 불러오기');button.type='button';button.disabled=row.basic_time===null||row.basic_fee===null||row.add_time===null||row.add_time===0||row.add_fee===null;button.addEventListener('click',()=>importRate(row));card.append(button);if(button.disabled)card.append(el('p','단위요금이 불완전하거나 추가시간이 0분이어서 자동으로 불러오지 않습니다. 확인한 요금표로 직접 입력하세요.'));result.append(card);
        }
        const nav=el('nav');nav.setAttribute('aria-label','주차장 저장자료 페이지');const prev=el('button','이전 20건'),next=el('button','다음 20건');prev.type=next.type='button';prev.disabled=data.query.page<=1;next.disabled=!data.has_next;prev.addEventListener('click',()=>search(data.query.page-1));next.addEventListener('click',()=>search(data.query.page+1));nav.append(prev,el('span',` ${data.query.page} / ${Math.max(1,Math.ceil(data.total/20))}페이지 `),next);result.append(nav);
    }
    submit.disabled=!Object.keys(catalog).length;calc.querySelector('[type=submit]').disabled=false;app.querySelector('[data-example]').disabled=false;mode();status.textContent=Object.keys(catalog).length?'공식 저장자료에서 지역을 선택해 조회하세요.':'공식 저장자료를 준비하지 못했습니다. 계산기는 별도로 이용할 수 있습니다.';
})(typeof globalThis!=='undefined'?globalThis:this);
