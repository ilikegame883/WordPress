<?php
/** wp eval-file scripts/deploy-medicine-683-20261022.php — scoped, original-hash guarded. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$backup=ABSPATH.'wp-content/ai-backups/nalkkul-before-medicine-683-20261022.sql';
if(!is_file($backup)||filesize($backup)<1000||(fileperms($backup)&0777)!==0600)WP_CLI::error('Private SQL backup required.');
$hashes=[683=>'59c4b6ec8d54954591dd2e42f5295216b3a49fc53d18aa780b69a22ff4802aff',297=>'20e81adb77541c1df2e04bccf02004cc732130269c7274b39a377f377392eb7b'];$bodies=[];
foreach($hashes as$id=>$hash){$p=get_post($id);if(!$p||$p->post_status!=='publish'||hash('sha256',$p->post_content)!==$hash)WP_CLI::error("Original body changed: $id");$bodies[$id]=$p->post_content;}
if(get_post_meta(683,'_yoast_wpseo_meta-robots-noindex',true)!=='1')WP_CLI::error('683 indexing changed.');
$bodies[683]=require dirname(__DIR__).'/content/pages/683-medicine.php';
$anchor='<li><strong>분석·광고 서비스 정보</strong>';
if(substr_count($bodies[297],$anchor)!==1)WP_CLI::error('Privacy anchor changed.');
$bodies[297]=str_replace($anchor,'<li><strong>의약품 검색</strong>: 제품명·페이지를 사이트 서버를 거쳐 식약처 e약은요 API로 전달하며, 의약품명·페이지별 응답을 최대 3,600초 재사용합니다. 만료된 결과는 조회에 재사용하지 않고 워드프레스 만료 캐시 정리 대상이 됩니다. 이 도구에는 브라우저 검색 기록 저장 기능이 없습니다. 남용 방지용 IP 해시 카운터는 첫 허용 요청부터 최대 1시간 사용하며 같은 IP를 공유하는 사용자는 한도를 함께 적용받을 수 있습니다. 검색어에 증상·환자 이름·처방전 등 개인정보를 입력하지 마세요.</li>'.$anchor,$bodies[297]);
foreach($bodies as$id=>$body){$r=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$body]),true);if(is_wp_error($r)||get_post_field('post_content',$id)!==$body)WP_CLI::error("Stored body differs: $id");
 if($id===683)update_post_meta(683,'_yoast_wpseo_metadesc','식약처 e약은요의 제품명·업체·품목기준코드와 제공기관 날짜를 대조하고 사용법·주의사항을 확인합니다. 모든 의약품·전문일반 구분·개인별 복약 판단은 제공하지 않습니다.');
 if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){$repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);$indexable=$repo->find_by_id_and_type($id,'post',false);YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$indexable?:false);}
 if(function_exists('wp_cache_post_change'))wp_cache_post_change($id);
 if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){$path=wp_parse_url(get_permalink($id),PHP_URL_PATH);$variants=[$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)];foreach(array_unique($variants)as$v)if(!str_contains($v,'..')&&$v!=='/')prune_super_cache(get_supercache_dir().ltrim($v,'/'),true,true);}
}
WP_CLI::success('683 and one297 disclosure aligned; original title/URL/publish/index settings retained.');
