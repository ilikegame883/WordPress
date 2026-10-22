<?php
/** wp eval-file scripts/deploy-nutrition-658-20261022.php — one-off guarded alignment. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-nutrition-658-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private backup required.');
$hashes=[658=>'5f74c0533149c5fb224853d08ba4d73b5184d37ecd371a650bb6d4bd36e4e844',297=>'5e2838df500ad665ef805ed48fc80753d42141b9c45b92864623eeba3acc22bb'];$bodies=[];
foreach($hashes as$id=>$hash){$p=get_post($id);if(!$p||$p->post_status!=='publish'||hash('sha256',$p->post_content)!==$hash)WP_CLI::error("Original body changed: $id");$bodies[$id]=$p->post_content;}
if(get_post_meta(658,'_yoast_wpseo_meta-robots-noindex',true)!=='1')WP_CLI::error('658 indexing changed.');
$bodies[658]=require dirname(__DIR__).'/content/pages/658-nutrition.php';
$anchor='<li><strong>분석·광고 서비스 정보</strong>';if(substr_count($bodies[297],$anchor)!==1)WP_CLI::error('Privacy anchor changed.');
$bodies[297]=str_replace($anchor,'<li><strong>식품 영양정보</strong>: 식품명·페이지를 사이트 서버를 거쳐 식약처 API로 전달하고 성공 응답을 최대 3,600초 재사용합니다. 섭취량·선택 목록은 현재 화면 메모리에서만 계산하며 새로고침하면 사라집니다. 새 버전은 식단을 브라우저 저장소에 저장하지 않습니다. 이전 버전의 이 탭 sessionStorage 식단은 새 계산에 불러오지 않으며 ‘이전 버전 탭 식단 기록 지우기’로 해당 기록만 지울 수 있습니다. 이 버튼은 서버 캐시·통신 기록을 삭제하지 않습니다. 개인정보·건강 상태를 검색어에 입력하지 마세요.</li>'.$anchor,$bodies[297]);
foreach($bodies as$id=>$body){$r=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',$id)!==$body)WP_CLI::error("Stored body differs: $id");
 if($id===658)update_post_meta(658,'_yoast_wpseo_metadesc','식약처 식품코드·기준량·자료 날짜와 영양성분을 확인하고 같은 g·mL 단위의 섭취량을 환산합니다. 결측값을 0으로 채우지 않으며 개인별 권장량·의료 식단을 판정하지 않습니다.');
 if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type($id,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$indexable?:false);}
 if(function_exists('wp_cache_post_change'))wp_cache_post_change($id);
 if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink($id),PHP_URL_PATH);foreach(array_unique([$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)])as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
}
WP_CLI::success('658 and one297 disclosure aligned; titles/URLs/publish/index settings preserved.');
