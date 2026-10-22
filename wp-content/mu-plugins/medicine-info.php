<?php
/**
 * Plugin Name: Thisgun Medicine Info (의약품 정보 검색)
 * Description: 식약처 e약은요의 제품별 안내를 검증하여 조회합니다.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
define('NALKKUL_MEDICINE_API','https://apis.data.go.kr/1471000/DrbEasyDrugInfoService/getDrbEasyDrugList');
define('NALKKUL_MEDICINE_RATE_LIMIT',30);
function nalkkul_medicine_cache_ttl(){return max(0,min(3600,defined('NALKKUL_CACHE_MEDICINE')?(int)NALKKUL_CACHE_MEDICINE:3600));}
function nalkkul_medicine_check_rate_limit(){
 $ip=sanitize_text_field($_SERVER['REMOTE_ADDR']??'0.0.0.0');$key='nalkkul_medicine_rl_v2_'.md5($ip);$now=time();$data=get_transient($key);
 if(!is_array($data)||!isset($data['count'],$data['start'])||$data['start']>$now||$data['start']+3600<=$now)$data=['count'=>0,'start'=>$now];
 if($data['count']>=NALKKUL_MEDICINE_RATE_LIMIT)return false;
 $data['count']++;set_transient($key,$data,max(1,$data['start']+3600-$now));return true;
}
function nalkkul_medicine_input($keyword,$page){
 if(!is_string($keyword)||preg_match('//u',$keyword)!==1)return new WP_Error('input','의약품명을 1~50자로 입력하세요.');
 $keyword=trim($keyword);
 if(mb_strlen($keyword)<1||mb_strlen($keyword)>50||preg_match('/[\x00-\x1f\x7f<>]/u',$keyword))return new WP_Error('input','검색어는 의약품명 1~50자만 입력하세요. 증상·이름·개인정보나 HTML은 입력하지 마세요.');
 if((!is_string($page)&&!is_int($page))||!preg_match('/^[1-9][0-9]{0,4}$/D',(string)$page))return new WP_Error('input','페이지는 1~99999의 정수여야 합니다.');
 return ['keyword'=>$keyword,'page'=>(int)$page];
}
function nalkkul_medicine_count($value){
 if((!is_int($value)&&!is_string($value))||!preg_match('/^[0-9]{1,7}$/D',(string)$value))return null;return (int)$value;
}
function nalkkul_medicine_text($value){
 // Preserve paragraph boundaries and units; do not summarize or invent medical advice.
 // Decode entities only after removing markup so medical comparisons such as &lt;12 survive.
 $text=preg_replace('/<(?!\/?[a-zA-Z!])/u','&lt;',$value);
 $text=preg_replace('~<br\s*/?>|</(?:p|div|li|tr|h[1-6])\s*>~i',"\n",$text);
 $text=preg_replace('~</(?:td|th)\s*>~i',' ',$text);
 $text=html_entity_decode(wp_strip_all_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');$text=preg_replace('/[\t ]+/u',' ',$text);return trim(preg_replace('/\n\s*\n+/u',"\n\n",$text));
}
function nalkkul_medicine_date($value){
 if($value==='')return '';
 if(preg_match('/^(\d{4})-?(\d{2})-?(\d{2})$/D',$value,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1]))return "$m[1]-$m[2]-$m[3]";
 return '';
}
function nalkkul_medicine_parse($raw,$page){
 $j=json_decode($raw,true);$error=fn()=>new WP_Error('upstream_schema','제공기관 응답을 확인하지 못했습니다. 결과 없음으로 판단하지 말고 공식 정보에서 확인해 주세요.');
 if(!is_array($j))return $error();$envelope=isset($j['response'])?$j['response']:$j;
 if(!is_array($envelope)||!is_array($envelope['header']??null))return $error();
 if(!in_array($envelope['header']['resultCode']??null,['00','0',0],true))return new WP_Error('upstream_service','제공기관에서 정상 결과를 받지 못했습니다. 잠시 후 다시 조회하거나 공식 경로를 이용하세요.');
 $b=$envelope['body']??null;if(!is_array($b))return $error();
 $total=nalkkul_medicine_count($b['totalCount']??null);$rp=nalkkul_medicine_count($b['pageNo']??null);$rows=nalkkul_medicine_count($b['numOfRows']??null);
 if($total===null||$rp!==$page||$rows!==8)return $error();
 $pages=(int)ceil($total/8);if($page>max(1,$pages))return new WP_Error('page_range','조회 범위를 벗어났습니다. 검색어를 다시 입력해 첫 페이지부터 조회하세요.');
 $items=$b['items']??[];
 if($items===null||$items==='')$items=[];
 if(is_array($items)&&array_key_exists('item',$items))$items=$items['item'];
 if(is_array($items)&&isset($items['itemSeq']))$items=[$items];
 if(!is_array($items)||!array_is_list($items)||count($items)!==min(8,max(0,$total-($page-1)*8)))return $error();
 $results=[];$seen=[];$fields=['entpName','itemName','efcyQesitm','useMethodQesitm','atpnWarnQesitm','atpnQesitm','intrcQesitm','seQesitm','depositMethodQesitm','openDe','updateDe'];
 foreach($items as$item){
  if(!is_array($item)||(!is_string($item['itemSeq']??null)&&!is_int($item['itemSeq']??null))||!preg_match('/^[0-9]{9}$/D',(string)$item['itemSeq']))return $error();
  $seq=(string)$item['itemSeq'];if(isset($seen[$seq]))return $error();$seen[$seq]=true;$out=['itemSeq'=>$seq];
  foreach($fields as$field){$value=$item[$field]??'';if(!is_string($value))return $error();$out[$field]=in_array($field,['openDe','updateDe'],true)?nalkkul_medicine_date($value):nalkkul_medicine_text($value);}
  if($out['itemName']==='')return $error();$results[]=$out;
 }
 return ['totalCount'=>$total,'page'=>$page,'totalPages'=>$pages,'items'=>$results];
}
function nalkkul_medicine_fetch($keyword,$page=1){
 $input=nalkkul_medicine_input($keyword,$page);if(is_wp_error($input))return $input;
 $keyword=$input['keyword'];$page=$input['page'];$ttl=nalkkul_medicine_cache_ttl();$key='nalkkul_medicine_v2_'.md5($keyword.'_'.$page);$cached=$ttl>0?get_transient($key):false;
 if(is_array($cached)&&($cached['version']??null)===2&&($cached['keyword']??null)===$keyword&&($cached['page']??null)===$page&&is_int($cached['fetchedAt']??null)&&$cached['fetchedAt']<=time()&&$cached['fetchedAt']>time()-$ttl&&is_array($cached['items']??null)){
  $validated=nalkkul_medicine_parse(json_encode(['header'=>['resultCode'=>'00'],'body'=>['totalCount'=>$cached['totalCount']??null,'pageNo'=>$page,'numOfRows'=>8,'items'=>$cached['items']]]),$page);
  if(!is_wp_error($validated)&&($cached['totalPages']??null)===$validated['totalPages']){
   $cached['fetchedAtKst']=wp_date('Y-m-d H:i:s',$cached['fetchedAt'],new DateTimeZone('Asia/Seoul'));$cached['fromCache']=true;return $cached;
  }
 }
 $api_key=defined('NALKKUL_DATA_GO_KR_KEY')?NALKKUL_DATA_GO_KR_KEY:'';
 if(!is_string($api_key)||$api_key==='')return new WP_Error('configuration','현재 정보를 조회할 수 없습니다. 공식 의약품 정보에서 확인해 주세요.');
 $url=NALKKUL_MEDICINE_API.'?'.http_build_query(['serviceKey'=>rawurldecode($api_key),'pageNo'=>$page,'numOfRows'=>8,'type'=>'json','itemName'=>$keyword],'','&',PHP_QUERY_RFC3986);
 $r=wp_remote_get($url,['timeout'=>12,'redirection'=>0,'limit_response_size'=>2000000]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return new WP_Error('upstream_transport','의약품 정보를 가져오지 못했습니다. 잠시 후 다시 조회하거나 공식 경로를 이용하세요.');
 $result=nalkkul_medicine_parse(wp_remote_retrieve_body($r),$page);if(is_wp_error($result))return $result;
 $result+=['version'=>2,'keyword'=>$keyword,'fetchedAt'=>time(),'fromCache'=>false];
 $result['fetchedAtKst']=wp_date('Y-m-d H:i:s',$result['fetchedAt'],new DateTimeZone('Asia/Seoul'));
 if($ttl>0)set_transient($key,$result,$ttl);return $result;
}
add_action('wp_ajax_nalkkul_medicine_search','nalkkul_medicine_ajax');
add_action('wp_ajax_nopriv_nalkkul_medicine_search','nalkkul_medicine_ajax');
function nalkkul_medicine_ajax(){
 check_ajax_referer('nalkkul_medicine_nonce','nonce');
 $input=nalkkul_medicine_input(isset($_POST['keyword'])?wp_unslash($_POST['keyword']):'',$_POST['page']??'1');
 if(is_wp_error($input))wp_send_json_error(['message'=>$input->get_error_message()],400);
 if(!nalkkul_medicine_check_rate_limit())wp_send_json_error(['message'=>'조회 한도를 초과했습니다. 첫 허용 요청부터 1시간 뒤 다시 이용해 주세요.'],429);
 // Keep operational failure in the WordPress AJAX envelope: edge proxies replace origin502 JSON with HTML.
 $r=nalkkul_medicine_fetch($input['keyword'],$input['page']);if(is_wp_error($r))wp_send_json_error(['message'=>$r->get_error_message()]);
 wp_send_json_success($r);
}
add_action('template_redirect',function(){if(is_page(683)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
add_shortcode('nalkkul_medicine','nalkkul_medicine_shortcode');
function nalkkul_medicine_shortcode(){
 wp_enqueue_script('nalkkul-medicine-v2',plugin_dir_url(__FILE__).'assets/medicine-info.js',[],(string)filemtime(__DIR__.'/assets/medicine-info.js'),true);
 ob_start(); ?>
 <section id="tg-med-app" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_medicine_nonce')); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" aria-labelledby="tg-med-title">
 <h2 id="tg-med-title">제품명을 확인하고 e약은요 안내 읽기</h2>
 <p>식약처 e약은요에 수록된 공급실적이 있는 일반의약품의 개요 정보입니다. 모든 의약품의 목록·전문/일반 구분·개인별 복용 적합성·회수 여부를 조회하지 않습니다.</p>
 <form novalidate><label for="tg-med-input">제품명 (1~50자)</label><input id="tg-med-input" type="text" maxlength="50" placeholder="포장의 제품명을 입력하세요" autocomplete="off" required><button id="tg-med-btn" type="submit" disabled>검색</button><button type="reset">지우기</button></form>
 <noscript><p>검색에는 JavaScript가 필요합니다. <a href="https://nedrug.mfds.go.kr/searchDrug">의약품안전나라에서 직접 검색</a>할 수 있습니다.</p></noscript>
 <p role="status" aria-live="polite">검색 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하거나 공식 검색을 이용하세요.</p>
 <p>검색어와 페이지는 사이트 서버를 거쳐 식약처 API에 전달되며 응답은 최대 <?php echo esc_html((string)nalkkul_medicine_cache_ttl()); ?>초 재사용됩니다. 증상·이름·처방전 등 개인정보는 입력하지 마세요. 이 도구에는 브라우저 검색 기록 저장 기능이 없습니다.</p>
 <p>검색되지 않거나 항목이 비어 있어도 제품이 없거나 안전하다는 뜻은 아닙니다. 포장의 제품명·함량·제형·업체와 품목기준코드를 확인하고, 복용·병용·변경 판단은 의사·약사에게 확인하세요. <a href="https://nedrug.mfds.go.kr/searchDrug">공식 허가정보 검색</a></p>
 <div id="tg-med-result" aria-busy="false"></div>
 </section>
 <style>
 #tg-med-app{max-width:900px;margin:24px auto;padding:18px;border:1px solid #cbd5e1;border-radius:12px}#tg-med-app *{box-sizing:border-box}#tg-med-app input{display:block;width:100%;padding:12px;margin:8px 0;font-size:16px;background:#fff;color:#111827;border:1px solid #64748b;border-radius:6px}#tg-med-app button{padding:10px 16px;margin:8px 8px 8px 0;cursor:pointer}#tg-med-app button:disabled{opacity:.6;cursor:not-allowed}#tg-med-app :focus-visible{outline:3px solid #2563eb;outline-offset:2px}
 #tg-med-result article{border-top:1px solid #94a3b8;padding:16px 0;overflow-wrap:anywhere}#tg-med-result details{border:1px solid #cbd5e1;border-radius:6px;margin:8px 0;padding:10px}#tg-med-result summary{cursor:pointer;font-weight:600}#tg-med-result details p{white-space:pre-wrap;line-height:1.8}#tg-med-result nav{display:flex;flex-wrap:wrap;gap:8px}#tg-med-app [hidden]{display:none!important}@media(max-width:600px){#tg-med-app{padding:12px}}
 </style>
 <?php return ob_get_clean();
}
