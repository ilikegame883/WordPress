/* Product-name lookup only. No medical inference, storage, or provider HTML insertion. */
(function(){
 'use strict';const app=document.querySelector('#tg-med-app');if(!app)return;
 const form=app.querySelector('form'),input=document.querySelector('#tg-med-input'),button=document.querySelector('#tg-med-btn'),result=document.querySelector('#tg-med-result'),status=app.querySelector('[role=status]');
 let sequence=0,controller=null;
 const add=(parent,tag,text)=>{const el=document.createElement(tag);el.textContent=text;parent.append(el);return el;};
 function clear(){sequence++;if(controller)controller.abort();controller=null;button.disabled=false;result.replaceChildren();result.setAttribute('aria-busy','false');status.textContent='제품명을 확인한 뒤 검색하세요.';}
 input.addEventListener('input',clear);form.addEventListener('reset',()=>clear());
 function render(data){
  const count=data.items.length;add(result,'p','검색어 ‘'+data.keyword+'’ — 제공기관 전체 '+data.totalCount+'건 / 이번 페이지 '+count+'건'+(data.totalPages?' ('+data.page+'/'+data.totalPages+'페이지)':''));
  add(result,'p','서버 응답 수신: '+data.fetchedAtKst+' KST'+(data.fromCache?' (서버 캐시 재사용)':'')+' — 제품 수정일·실시간 안전성 확인 시각이 아닙니다.');
  if(!count){add(result,'p','이 검색어로 e약은요 수록 결과가 없습니다. 제품명 철자를 확인하거나 공식 허가정보를 검색하세요.');return;}
  const fields=[['효능·효과','efcyQesitm'],['사용법','useMethodQesitm'],['사용 전 경고','atpnWarnQesitm'],['주의사항','atpnQesitm'],['상호작용','intrcQesitm'],['이상반응','seQesitm'],['보관법','depositMethodQesitm']];
  data.items.forEach(item=>{
   const card=document.createElement('article');result.append(card);add(card,'h3',item.itemName);add(card,'p','업체: '+(item.entpName||'제공정보 미확인')+' / 품목기준코드: '+item.itemSeq);
   add(card,'p','제공기관 공개일: '+(item.openDe||'미확인')+' / 제공기관 수정일: '+(item.updateDe||'미확인'));
   for(const[label,key]of fields){const details=document.createElement('details');card.append(details);add(details,'summary',label);add(details,'p',item[key]||'제공된 설명이 없습니다. 위험·상호작용·이상반응이 없다는 뜻이 아니므로 공식 허가사항과 의사·약사에게 확인하세요.');}
   const link=add(card,'a','의약품안전나라에서 제품명·품목기준코드 대조');link.href='https://nedrug.mfds.go.kr/searchDrug';link.rel='noreferrer';
  });
  if(data.totalPages>1){const nav=document.createElement('nav');nav.setAttribute('aria-label','검색 결과 페이지');result.append(nav);
   for(const[label,page]of[['이전',data.page-1],['다음',data.page+1]]){const b=add(nav,'button',label);b.type='button';b.disabled=page<1||page>data.totalPages;b.addEventListener('click',()=>search(page));}
  }
 }
 async function search(page){
  clear();const keyword=input.value.trim(),ticket=sequence;
  if(!keyword||Array.from(keyword).length>50||/[\x00-\x1f\x7f<>]/u.test(keyword)){status.textContent='의약품명 1~50자를 입력하세요. 개인정보나 HTML은 입력하지 마세요.';return;}
  button.disabled=true;result.setAttribute('aria-busy','true');status.textContent='의약품 정보를 요청하고 있습니다.';controller=new AbortController();const active=controller,timer=setTimeout(()=>active.abort(),18000);
  try{
   const fd=new FormData();fd.append('action','nalkkul_medicine_search');fd.append('nonce',app.dataset.nonce);fd.append('keyword',keyword);fd.append('page',String(page));
   const response=await fetch(app.dataset.ajax,{method:'POST',body:fd,signal:active.signal});let res;
   try{res=await response.json();}catch(e){throw Error('검색 서버 응답을 확인하지 못했습니다. 다시 조회하거나 공식 검색을 이용해 주세요.');}
   if(ticket!==sequence)return;
   if(!res||typeof res!=='object')throw Error('검색 요청을 확인하지 못했습니다. 페이지를 새로고침하거나 공식 검색을 이용해 주세요.');
   if(!res.success)throw Error(res.data&&typeof res.data.message==='string'?res.data.message:'조회하지 못했습니다. 공식 검색을 이용해 주세요.');
   const d=res.data;if(!response.ok||!d||d.keyword!==keyword||d.page!==page||!Array.isArray(d.items)||!Number.isInteger(d.totalCount)||d.items.length>8||typeof d.fetchedAtKst!=='string')throw Error('검색 응답을 확인하지 못했습니다. 공식 검색을 이용해 주세요.');
   render(d);status.textContent=d.items.length?'조회 완료. 제품 식별 정보와 제공기관 날짜를 확인하세요.':'조회 완료: e약은요 수록 결과 없음. 모든 의약품에 대한 존재·안전 판정이 아닙니다.';
  }catch(e){if(ticket===sequence){result.replaceChildren();status.textContent=e.name==='AbortError'?'요청 시간이 초과됐습니다. 다시 조회하거나 공식 검색을 이용해 주세요.':e instanceof TypeError?'검색 서버에 연결하지 못했습니다. 다시 조회하거나 공식 검색을 이용해 주세요.':e.message;}}
  finally{clearTimeout(timer);if(ticket===sequence){button.disabled=false;controller=null;result.setAttribute('aria-busy','false');}}
 }
 form.addEventListener('submit',e=>{e.preventDefault();search(1);});button.disabled=false;status.textContent='제품명을 확인한 뒤 검색하세요.';
})();
