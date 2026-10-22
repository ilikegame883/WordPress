<?php
/** php tests/medicine-browser.php /path/to/playwright — limited product queries + browser-only fixtures. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$code= <<<'JS'
const{chromium}=require(process.argv[2]||'playwright');
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true,args:['--no-sandbox']});let checks=0;const liveStates=[];
 function ok(v,m){if(!v)throw Error(m);checks++;}
 async function context(options={}){const c=await browser.newContext(options);c.setDefaultNavigationTimeout(45000);await c.route(/googlesyndication|doubleclick|google-analytics|googletagmanager|adfit|coupang|cdn-cgi\/rum/,r=>r.abort());return c;}
 try{
 for(const width of[390,1440]){
  const c=await context({viewport:{width,height:980}}),p=await c.newPage();let errors=[];p.on('pageerror',e=>errors.push(e.message));
  const response=await p.goto('https://nalkkul.com/medicine/',{waitUntil:'networkidle'}),app=p.locator('#tg-med-app'),input=p.locator('#tg-med-input'),result=p.locator('#tg-med-result'),status=app.locator('[role=status]'),submit=p.locator('#tg-med-btn');
  ok(response.status()===200&&await app.count()===1,'Current widget200');ok(await p.locator('h1').count()===1,'One H1');ok(!(await submit.isDisabled()),'Handler ready');
  await submit.click();ok((await status.innerText()).includes('1~50자')&&await result.locator('article').count()===0,'Blank rejected');
  await input.fill('타이레놀');await submit.click();await p.waitForFunction(()=>document.querySelector('#tg-med-result').getAttribute('aria-busy')==='false');
  if(await result.locator('article').count()>0){
   liveStates.push(width+': live/cache products');ok(true,'Real API/cache query returns products');
   ok((await result.innerText()).includes('품목기준코드')&&(await result.innerText()).includes('제공기관 수정일')&&(await result.innerText()).includes('서버 응답 수신'),'Identity/source dates/receipt separated');
   const detail=result.locator('details').first();await detail.locator('summary').focus();await p.keyboard.press('Enter');ok(await detail.evaluate(el=>el.open),'Keyboard disclosure');
  }else{
   const message=await status.innerText();liveStates.push(width+': live unavailable ('+message+')');ok(/못했습니다|조회 한도|시간이 초과/.test(message),'Observed live error distinct from zero products: '+message);
   ok(!(await submit.isDisabled()),'Live error controls restored');
  }
  await input.fill('가상검증');ok(await result.locator('article').count()===0,'Editing clears old product data');
  let mockedCalls=0;
  await p.route('**/wp-admin/admin-ajax.php',async route=>{
   const body=route.request().postData()||'';if(!body.includes('nalkkul_medicine_search'))return route.continue();mockedCalls++;
   const kw=(body.match(/name="keyword"\r\n\r\n([^\r]*)/)||[])[1],page=Number((body.match(/name="page"\r\n\r\n([^\r]*)/)||[])[1]);
   if(kw==='네트워크실패')return route.abort('failed');
   if(kw==='형식오류')return route.fulfill({status:200,contentType:'text/html',body:'not json'});
   if(kw==='서비스오류')return route.fulfill({status:502,contentType:'application/json',body:JSON.stringify({success:false,data:{message:'제공기관에서 정상 결과를 받지 못했습니다.'}})});
   if(kw==='지연응답')await new Promise(r=>setTimeout(r,450));
   const items=kw==='빈결과'?[]:Array.from({length:page===1?8:1},(_,i)=>({itemSeq:String(202000001+i+(page-1)*8),itemName:'브라우저 전용 가상 제품 '+page+'/'+i,entpName:'가상 업체',openDe:'2024-02-29',updateDe:'',efcyQesitm:'테스트 전용 설명\n두 번째 문단 <12',useMethodQesitm:'',atpnWarnQesitm:'',atpnQesitm:'',intrcQesitm:'',seQesitm:'',depositMethodQesitm:''}));
   try{await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({success:true,data:{keyword:kw,page,totalCount:kw==='빈결과'?0:9,totalPages:kw==='빈결과'?0:2,items,fetchedAtKst:'2026-10-22 12:00:00',fromCache:true}})});}catch(e){if(!['지연응답'].includes(kw))throw e;}
  });
  async function search(kw){await input.fill(kw);await submit.click();await p.waitForFunction(()=>document.querySelector('#tg-med-result').getAttribute('aria-busy')==='false');}
  await search('가상검증');ok(await result.locator('article').count()===8&&(await result.innerText()).includes('전체 9건 / 이번 페이지 8건'),'Provider total versus visible count');
  ok((await result.innerText()).includes('서버 캐시 재사용')&&(await result.innerText()).includes('수정일: 미확인'),'Unknown dates not invented');
  const missing=result.locator('details').nth(1);await missing.locator('summary').click();ok((await missing.innerText()).includes('없다는 뜻이 아니므로'),'Missing warning not interpreted safe');
  const source=result.locator('article a').first();ok(await source.getAttribute('href')==='https://nedrug.mfds.go.kr/searchDrug','Fixed official source alternative');
  const text=result.locator('details').first();await text.locator('summary').focus();await p.keyboard.press('Enter');ok(await text.evaluate(el=>el.open)&&(await text.innerText()).includes('<12')&&await result.locator('script').count()===0,'Keyboard disclosure and provider text not executable markup');
  await result.locator('nav button').filter({hasText:'다음'}).click();await p.waitForFunction(()=>document.querySelector('#tg-med-result').getAttribute('aria-busy')==='false');ok(await result.locator('article').count()===1&&(await result.innerText()).includes('(2/2페이지)'),'Last page and partial count');
  await search('빈결과');ok(await result.locator('article').count()===0&&(await result.innerText()).includes('수록 결과가 없습니다'),'True no-result distinct');
  for(const kw of['서비스오류','형식오류','네트워크실패']){await search(kw);ok(!(await submit.isDisabled())&&await result.locator('article').count()===0&&!(await status.innerText()).includes('수록 결과 없음'),'Error restores controls without empty-success '+kw);}
  const before=mockedCalls;await search('<b>약</b>');ok(mockedCalls===before&&(await status.innerText()).includes('HTML'),'Invalid input no request');
  await input.fill('지연응답');await submit.click();await input.fill('다른검색');await p.waitForTimeout(650);ok(await result.locator('article').count()===0&&!(await submit.isDisabled())&&(await status.innerText()).includes('제품명을 확인'),'Late obsolete response cannot repaint');
  await search('가상검증');await app.locator('[type=reset]').click();ok(await input.inputValue()===''&&await result.locator('article').count()===0,'Reset clears input/result');
  ok(await app.locator('[name]').count()===0,'No native form serialization');ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'No body overflow');ok(errors.length===0,'No JS exception');await c.close();
 }
 const nojs=await context({javaScriptEnabled:false});let p=await nojs.newPage();await p.goto('https://nalkkul.com/medicine/',{waitUntil:'domcontentloaded'});ok(await p.locator('#tg-med-btn').isDisabled(),'No JS disabled');ok(await p.locator('#tg-med-app noscript a').getAttribute('href')==='https://nedrug.mfds.go.kr/searchDrug','No JS official alternative');await nojs.close();
 const missing=await context();await missing.route('**/assets/medicine-info.js*',r=>r.abort('failed'));p=await missing.newPage();await p.goto('https://nalkkul.com/medicine/',{waitUntil:'networkidle'});ok(await p.locator('#tg-med-btn').isDisabled()&&(await p.locator('#tg-med-app [role=status]').innerText()).includes('계속 비활성'),'Missing script safe');await missing.close();
 console.log(checks+' medicine browser checks passed; '+liveStates.join('; ')+'. Ads/analytics/RUM blocked; success/error fixtures browser-only, no real patient inputs.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e.message);process.exitCode=1;});
JS;
$p=proc_open(['node','-',...array_slice($argv,1)],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,dirname(__DIR__));
if(!is_resource($p))exit(1);fwrite($pipes[0],$code);fclose($pipes[0]);exit(proc_close($p));
