<?php
/**
 * Plugin Name: Thisgun Food Nutrition
 * Description: 식약처 식품영양성분DB정보03 기준량·결측값을 보존한 조회.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
define('NALKKUL_NUTRITION_API','https://apis.data.go.kr/1471000/FoodNtrCpntDbInfo03/getFoodNtrCpntDbInq03');
function nalkkul_nutrition_fields(){return ['calories'=>['AMT_NUM1','열량','kcal'],'carbs'=>['AMT_NUM6','탄수화물','g'],'protein'=>['AMT_NUM3','단백질','g'],'fat'=>['AMT_NUM4','지방','g'],'sugar'=>['AMT_NUM7','당류','g'],'fiber'=>['AMT_NUM8','식이섬유','g'],'sodium'=>['AMT_NUM13','나트륨','mg'],'cholesterol'=>['AMT_NUM23','콜레스테롤','mg'],'saturated_fat'=>['AMT_NUM24','포화지방산','g'],'trans_fat'=>['AMT_NUM25','트랜스지방산','g']];}
function nalkkul_nutrition_ttl(){return max(0,min(3600,defined('NALKKUL_CACHE_NUTRITION')?(int)NALKKUL_CACHE_NUTRITION:3600));}
function nalkkul_nutrition_input($keyword,$page){
 if(!is_string($keyword)||preg_match('//u',$keyword)!==1)return new WP_Error('input','식품명을 1~50자로 입력하세요.');
 $keyword=trim($keyword);
 if(mb_strlen($keyword)<1||mb_strlen($keyword)>50||preg_match('/[\x00-\x1f\x7f<>]/u',$keyword))return new WP_Error('input','식품명 1~50자만 입력하세요. 개인정보나 HTML은 입력하지 마세요.');
 if((!is_int($page)&&!is_string($page))||!preg_match('/^[1-9][0-9]{0,4}$/D',(string)$page))return new WP_Error('input','페이지는 1~99999의 정수여야 합니다.');
 return ['keyword'=>$keyword,'page'=>(int)$page];
}
function nalkkul_nutrition_count($v){return (is_string($v)||is_int($v))&&preg_match('/^[0-9]{1,7}$/D',(string)$v)?(int)$v:null;}
function nalkkul_nutrition_parse($raw,$page){
 $error=fn()=>new WP_Error('schema','제공기관 응답을 확인하지 못했습니다. 결과 없음으로 판단하지 말고 공식 자료를 확인하세요.');
 $j=json_decode($raw,true);if(!is_array($j))return $error();$e=$j['response']??$j;if(!is_array($e)||!is_array($e['header']??null))return $error();
 if(!in_array($e['header']['resultCode']??null,['00','0',0],true))return new WP_Error('provider','제공기관에서 정상 자료를 받지 못했습니다. 잠시 후 다시 조회하거나 공식 검색을 이용하세요.');
 $b=$e['body']??null;if(!is_array($b))return $error();$total=nalkkul_nutrition_count($b['totalCount']??null);
 if($total===null||nalkkul_nutrition_count($b['pageNo']??null)!==$page||nalkkul_nutrition_count($b['numOfRows']??null)!==20)return $error();
 $pages=(int)ceil($total/20);if($page>max(1,$pages))return new WP_Error('page','결과 범위를 벗어났습니다. 첫 페이지부터 다시 검색하세요.');
 $items=$b['items']??[];if($items===null||$items==='')$items=[];if(is_array($items)&&array_key_exists('item',$items))$items=$items['item'];if(is_array($items)&&isset($items['FOOD_CD']))$items=[$items];
 if(!is_array($items)||!array_is_list($items)||count($items)!==min(20,max(0,$total-($page-1)*20)))return $error();
 $out=[];$seen=[];$meta=['FOOD_CD','FOOD_NM_KR','SERVING_SIZE','NUTRI_AMOUNT_SERVING','DISH_ONE_SERVING','MAKER_NM','SUB_REF_NAME','RESEARCH_YMD','UPDATE_DATE'];
 foreach($items as$item){
  if(!is_array($item))return $error();$row=[];
  foreach($meta as$key){$value=$item[$key]??'';if(!is_string($value))return $error();$row[$key]=trim(wp_strip_all_tags($value));}
  if($row['FOOD_CD']===''||strlen($row['FOOD_CD'])>100||$row['FOOD_NM_KR']===''||isset($seen[$row['FOOD_CD']]))return $error();$seen[$row['FOOD_CD']]=true;
  $row['nutrients']=[];foreach(nalkkul_nutrition_fields()as$key=>$field){$v=$item[$field[0]]??'';if(!is_string($v)&&!is_int($v)&&!is_float($v))return $error();if(is_float($v)&&!is_finite($v))return $error();$row['nutrients'][$key]=trim((string)$v);}
  $out[]=$row;
 }
 return ['total'=>$total,'page'=>$page,'totalPages'=>$pages,'items'=>$out];
}
function nalkkul_nutrition_cache_valid($r,$keyword,$page,$ttl){
 if(!is_array($r)||($r['version']??null)!==3||($r['keyword']??null)!==$keyword||($r['page']??null)!==$page||!is_int($r['fetchedAt']??null)||$r['fetchedAt']>time()||$r['fetchedAt']<=time()-$ttl||!is_array($r['items']??null)||!array_is_list($r['items'])||!is_int($r['total']??null)||$r['total']<0||($r['totalPages']??null)!==(int)ceil($r['total']/20)||$page>max(1,$r['totalPages'])||count($r['items'])!==min(20,max(0,$r['total']-($page-1)*20)))return false;
 $seen=[];foreach($r['items']as$row){if(!is_array($row))return false;foreach(['FOOD_CD','FOOD_NM_KR','SERVING_SIZE','NUTRI_AMOUNT_SERVING','DISH_ONE_SERVING','MAKER_NM','SUB_REF_NAME','RESEARCH_YMD','UPDATE_DATE']as$key)if(!is_string($row[$key]??null))return false;if($row['FOOD_CD']===''||$row['FOOD_NM_KR']===''||isset($seen[$row['FOOD_CD']]))return false;$seen[$row['FOOD_CD']]=true;foreach(nalkkul_nutrition_fields()as$key=>$unused)if(!is_string($row['nutrients'][$key]??null))return false;}return true;
}
function nalkkul_nutrition_fetch($keyword,$page=1){
 $input=nalkkul_nutrition_input($keyword,$page);if(is_wp_error($input))return $input;$keyword=$input['keyword'];$page=$input['page'];$ttl=nalkkul_nutrition_ttl();$ck='nalkkul_nutrition_v3_'.md5($keyword.'_'.$page);$cached=$ttl>0?get_transient($ck):false;
 if(nalkkul_nutrition_cache_valid($cached,$keyword,$page,$ttl)){$cached['fromCache']=true;return $cached;}
 $key=defined('NALKKUL_DATA_GO_KR_KEY')?NALKKUL_DATA_GO_KR_KEY:'';if(!is_string($key)||$key==='')return new WP_Error('configuration','현재 조회할 수 없습니다. 공식 식품영양성분 검색을 이용하세요.');
 $url=NALKKUL_NUTRITION_API.'?'.http_build_query(['serviceKey'=>rawurldecode($key),'FOOD_NM_KR'=>$keyword,'numOfRows'=>20,'pageNo'=>$page,'type'=>'json'],'','&',PHP_QUERY_RFC3986);
 $r=wp_remote_get($url,['timeout'=>12,'redirection'=>0,'limit_response_size'=>2000000]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return new WP_Error('transport','영양정보를 가져오지 못했습니다. 잠시 후 다시 조회하거나 공식 검색을 이용하세요.');
 $result=nalkkul_nutrition_parse(wp_remote_retrieve_body($r),$page);if(is_wp_error($result))return $result;
 $result+=['version'=>3,'keyword'=>$keyword,'fetchedAt'=>time(),'fromCache'=>false];$result['fetchedAtKst']=wp_date('Y-m-d H:i:s',$result['fetchedAt'],new DateTimeZone('Asia/Seoul'));
 if($ttl>0)set_transient($ck,$result,$ttl);return $result;
}
function nalkkul_nutrition_ajax_search(){
 check_ajax_referer('nalkkul_nutrition_nonce','nonce');$r=nalkkul_nutrition_fetch(isset($_POST['keyword'])?wp_unslash($_POST['keyword']):'',$_POST['page']??'1');
 if(is_wp_error($r))wp_send_json_error(['message'=>$r->get_error_message()]);wp_send_json_success($r);
}
add_action('wp_ajax_nalkkul_nutrition_search','nalkkul_nutrition_ajax_search');add_action('wp_ajax_nopriv_nalkkul_nutrition_search','nalkkul_nutrition_ajax_search');
add_action('template_redirect',function(){if(is_page(658)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
function nalkkul_nutrition_shortcode(){
 wp_enqueue_script('nalkkul-nutrition-v3',plugin_dir_url(__FILE__).'assets/food-nutrition.js',[],(string)filemtime(__DIR__.'/assets/food-nutrition.js'),true);ob_start(); ?>
 <section id="tg-nutrition-app" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_nutrition_nonce')); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" aria-labelledby="nk-nut-title">
 <h2 id="nk-nut-title">기준량을 확인하는 식품 영양정보 검색</h2>
 <form novalidate><label for="tg-nut-search-input">식품명 (1~50자)</label><input id="tg-nut-search-input" type="text" maxlength="50" autocomplete="off" required><button id="tg-nut-search-btn" type="submit" disabled>검색</button><button type="reset">검색 지우기</button></form>
 <noscript><p>검색·환산에는 JavaScript가 필요합니다. <a href="https://www.foodsafetykorea.go.kr/fcdb/detail/search/list.do">공식 영양정보 검색</a>을 이용하세요.</p></noscript>
 <p role="status" aria-live="polite">검색 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하거나 공식 검색을 이용하세요.</p>
 <p>식품명은 사이트 서버를 거쳐 식약처 API로 전달되며 성공 응답은 최대 <?php echo esc_html((string)nalkkul_nutrition_ttl()); ?>초 재사용합니다. 개인정보·건강 상태는 입력하지 마세요. 입력 중 자동 조회하지 않습니다.</p>
 <p>자료의 영양성분함량 기준량과 1회 참고량은 다릅니다. g와 mL를 서로 바꾸지 않습니다. 빈 값·미량·부등호 표기는 0으로 보거나 숫자로 강제 환산하지 않습니다. 개인별 권장량·알레르기·의료 식단 판정은 제공하지 않습니다.</p>
 <div id="tg-nut-results" aria-busy="false"></div>
 <section aria-labelledby="nk-nut-selected-title"><h3 id="nk-nut-selected-title">이번 화면에서 선택한 환산 목록</h3><p>각 자료의 기준량과 같은 단위로 입력한 참고 계산입니다. 새로고침하면 사라지며, 하루 전체 실제 섭취량이나 개인별 식단 권장량이 아닙니다. 미확인 성분이 섞이면 그 성분의 합계는 확정하지 않습니다.</p><div id="nk-nut-selected"></div><button type="button" id="nk-nut-clear">선택 목록 지우기</button><button type="button" id="nk-nut-legacy-clear">이전 버전 탭 식단 기록 지우기</button></section>
 <p>이전 버전의 탭 식단 기록은 새 계산에 불러오지 않습니다. 지우기 버튼은 이 탭의 이전 기록만 삭제하며 서버 조회 캐시·통신 로그를 지우지 않습니다. <a href="https://www.data.go.kr/data/15127578/openapi.do">식약처 데이터 출처</a></p>
 </section>
 <style>
 #tg-nutrition-app{max-width:950px;margin:24px auto;padding:18px;border:1px solid #cbd5e1;border-radius:12px}#tg-nutrition-app *{box-sizing:border-box}#tg-nutrition-app input{width:100%;max-width:450px;display:block;padding:10px;margin:8px 0;font-size:16px;background:#fff;color:#111827;border:1px solid #64748b;border-radius:6px}#tg-nutrition-app button{padding:10px 14px;margin:8px 8px 8px 0;cursor:pointer}#tg-nutrition-app button:disabled{opacity:.6;cursor:not-allowed}#tg-nutrition-app :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#tg-nutrition-app article{padding:16px 0;border-top:1px solid #94a3b8;overflow-wrap:anywhere}#tg-nutrition-app details{padding:10px;border:1px solid #cbd5e1;margin:10px 0;border-radius:6px}#tg-nutrition-app summary{font-weight:600;cursor:pointer}#tg-nutrition-app table{border-collapse:collapse;width:100%}#tg-nutrition-app th,#tg-nutrition-app td{border:1px solid #cbd5e1;padding:6px;text-align:left}#tg-nutrition-app nav{display:flex;flex-wrap:wrap}#nk-nut-selected{overflow-wrap:anywhere}#tg-nutrition-app [hidden]{display:none!important}@media(max-width:600px){#tg-nutrition-app{padding:12px}}
 </style>
 <?php return ob_get_clean();
}
add_shortcode('nalkkul_nutrition','nalkkul_nutrition_shortcode');
