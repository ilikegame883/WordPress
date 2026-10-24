/* Local presentation only; no investment, tax or contract-safety predictions. */
(() => {
 'use strict';
 const root=document.querySelector('.tg-re[data-version="1.1.0"]');if(!root)return;
 const $=id=>root.querySelector('#'+id),region=$('tg-re-region'),month=$('tg-re-month'),search=$('tg-re-search'),next=$('tg-re-next'),results=$('tg-re-results'),status=$('tg-re-status');
 const name=$('tg-re-name'),area=$('tg-re-area'),sort=$('tg-re-sort');let rows=[],pages=[],query=null,total=0,requestId=0;
 class QueryError extends Error {}
 const text=(id,value)=>{$(id).textContent=value;};
 function clear(){rows=[];pages=[];query=null;total=0;results.hidden=true;text('tg-re-rows','');text('tg-re-summary','');next.hidden=true;}
 function busy(value){results.setAttribute('aria-busy',String(value));for(const el of[region,month,search,next])el.disabled=value;}
 function money(value){return new Intl.NumberFormat('ko-KR').format(value)+'만원';}
 function render(){
  if(!query)return;
  text('tg-re-query',`${query.region} · 계약월 ${query.deal_ymd.slice(0,4)}-${query.deal_ymd.slice(4)} · 조회된 결과 조건(선택창을 바꿔도 유지)`);
  const received=pages.reduce((s,p)=>s+p.received_count,0),rejected=pages.reduce((s,p)=>s+p.rejected_count,0);
  text('tg-re-coverage',`API 전체 ${total}건 중 ${pages.length}페이지 수신 ${received}건 · 표시 가능 ${rows.length}건 · 필수값/날짜 오류 제외 ${rejected}건. API 전체 건수는 이 조건의 응답 집계이며 유효 계약 건수 보장이 아닙니다.`);
  text('tg-re-receipt','페이지별 서버 수신 시각(KST): '+pages.map(p=>`${p.page}페이지 ${p.fetched_at_kst}${p.cached?' (저장 응답 재사용)':' (새 응답)'}`).join(' / ')+' · 제공기관 최종 갱신 시각은 아닙니다.');
  const val=area.value.trim();if(val!==''&&(!/^\d+(?:\.\d+)?$/.test(val)||!Number.isFinite(Number(val))||Number(val)<=0)){text('tg-re-filter-note','전용면적은 0보다 큰 숫자로 입력하세요. 이전 필터 결과는 지웠습니다.');text('tg-re-rows','');text('tg-re-summary','');return;}
  let shown=rows.filter(r=>r.apt_name.includes(name.value.trim())&&(val===''||(r.area!==null&&Math.abs(r.area-Number(val))<0.000001)));
  shown.sort((a,b)=>sort.value==='amount_desc'?b.amount-a.amount:sort.value==='amount_asc'?a.amount-b.amount:sort.value==='area_desc'?(b.area??-1)-(a.area??-1):b.deal_date.localeCompare(a.deal_date));
  const unmarked=shown.filter(r=>!r.cancellation_marked);text('tg-re-filter-note',`불러온 행 안의 표시 ${shown.length}건 · 해제 관련 표식 없는 요약 대상 ${unmarked.length}건. 면적 미상은 면적 필터에서 제외됩니다. 여러 면적·층의 평균은 동일 주택 시세가 아닙니다.`);
  const box=$('tg-re-summary');box.replaceChildren();for(const [label,value]of[['표시 행',shown.length+'건'],['표식 없는 행의 단순평균',unmarked.length?money(Math.round(unmarked.reduce((s,r)=>s+r.amount,0)/unmarked.length)):'계산 대상 없음']]){const card=document.createElement('div');card.className='tg-re-card';const title=document.createElement('span'),strong=document.createElement('strong');title.textContent=label;strong.textContent=value;card.append(title,strong);box.append(card);}
  const body=$('tg-re-rows');body.replaceChildren();for(const r of shown){const tr=document.createElement('tr');for(const value of[`${r.apt_name}${r.umd_name?' · '+r.umd_name:''}${r.apt_seq?' ['+r.apt_seq+']':''}`,r.area===null?'미상':r.area+'㎡',r.floor??'미상',money(r.amount),r.deal_date,r.cancellation_marked?`표식 있음 (${r.cancel_type||'여부값 없음'}${r.cancel_day?' / '+r.cancel_day:''}) · 요약 제외`:'표식 없음(유효 보장 아님)']){const td=document.createElement('td');td.textContent=value;tr.append(td);}body.append(tr);}
  if(!shown.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=6;td.textContent='불러온 자료에서 표시 조건에 맞는 행이 없습니다.';tr.append(td);body.append(tr);}
  next.hidden=!pages.at(-1).has_more;
 }
 async function load(append=false){
  if(append&&!query)return;const requested=append?{...query,page:pages.at(-1).page+1}:{lawd_cd:region.value,deal_ymd:month.value,page:1};
  if(!requested.lawd_cd){status.textContent='자치구를 선택하세요.';clear();return;}
  const id=++requestId;if(!append){clear();name.value='';area.value='';sort.value='date_desc';}busy(true);status.textContent=append?'같은 조건의 다음 페이지를 가져오는 중입니다.':'자료를 조회하는 중입니다.';
  const fd=new FormData();for(const[k,v]of Object.entries({action:'nalkkul_re_search',nonce:root.dataset.nonce,...requested}))fd.append(k,String(v));
  try{const response=await fetch(root.dataset.ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'});if(!response.ok)throw Error();const result=await response.json();if(id!==requestId)return;
   if(!result.success||!result.data||!Array.isArray(result.data.items)){throw new QueryError(typeof result.data?.message==='string'?result.data.message:'조회 응답을 확인할 수 없습니다.');}const data=result.data;
   if(!data.query||data.query.lawd_cd!==requested.lawd_cd||data.query.deal_ymd!==requested.deal_ymd||data.page!==requested.page||!Number.isInteger(data.total_count)||!Number.isInteger(data.received_count)||typeof data.has_more!=='boolean')throw new QueryError('조회 조건과 응답이 달라 표시하지 않았습니다.');
   if(append&&data.total_count!==total)throw new QueryError('페이지를 가져오는 사이 전체 건수가 바뀌었습니다. 처음부터 다시 조회하세요.');
   if(!append)query=data.query;rows.push(...data.items);pages.push(data);total=data.total_count;results.hidden=false;render();status.textContent=data.received_count===0?'정상 응답입니다. 이번 조건의 표시할 행이 없습니다.':'조회를 마쳤습니다. 결과 조건·수신 시각·표식과 표본 범위를 확인하세요.';
  }catch(e){if(id!==requestId)return;if(!append)clear();status.textContent=(append?'추가 조회 실패 — 기존 결과는 위에 표시된 조건의 이전 페이지입니다. ':'')+(e instanceof QueryError?e.message:'자료 연결에 실패했습니다. 다시 조회하거나 공식 시스템을 확인하세요.');}
  finally{if(id===requestId)busy(false);}
 }
 search.addEventListener('click',()=>load());next.addEventListener('click',()=>load(true));for(const el of[name,area])el.addEventListener('input',render);sort.addEventListener('change',render);
 root.dataset.ready='true';
})();
