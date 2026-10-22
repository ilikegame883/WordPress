<?php
/** wp eval-file tests/company-business-content.php; read-only deployed content checks. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;
$assert=function($ok,$message)use(&$checks){++$checks;if(!$ok)WP_CLI::error($message);};
$expected=[665=>'사업자등록 상태조회',667=>'기업정보 조회',739=>'워드프레스에서 공공데이터 API 활용하기 (3) — 기업정보 조회와 사업자등록 확인',297=>null];
foreach($expected as$id=>$title){
 $p=get_post($id);
 $assert($p&&$p->post_status==='publish',"Published $id");
 $assert(get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)!=='1',"Index permission retained $id");
 if($title!==null)$assert($p->post_title===$title,"Title retained $id");
}
$biz=get_post_field('post_content',665);$company=get_post_field('post_content',667);$privacy=get_post_field('post_content',297);
foreach(['[nalkkul_bizcheck]','달력상 유효한','02는','sessionStorage','3,600초','잘못된 번호를 건너뛰고']as$piece){$assert(str_contains($biz,$piece),'Business content: '.$piece);}
foreach(['[nalkkul_company]','첫 20행','표시 후보 수','KST 응답 수신 시각','최대 8개']as$piece){$assert(str_contains($company,$piece),'Company content: '.$piece);}
foreach(['국세청 API에 사이트 서버를 거쳐 전달','대표자명·개업일자','기업 검색어 최대 8개','사업자번호 최대 10개','세션 복원','2026년 10월 22일','허용 요청마다']as$piece){$assert(str_contains($privacy,$piece),'Privacy: '.$piece);}
$assert(hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected dashboard unchanged');
WP_CLI::success("$checks assertions passed; no API calls or database writes.");
