<?php
/** wp eval-file tests/post-739-content.php [published]; no API or DB writes. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body=require dirname(__DIR__).'/content/posts/739-company-business.php';
$company=file_get_contents(ABSPATH.'wp-content/mu-plugins/company-info.php');
$biz=file_get_contents(ABSPATH.'wp-content/mu-plugins/biz-check.php');
$checks=0;
$assert=function($condition,$message)use(&$checks){++$checks;if(!$condition)WP_CLI::error($message);};
$doc=new DOMDocument();$prior=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8">'.$body,LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($prior);$xpath=new DOMXPath($doc);$plain=$doc->textContent;
$assert($xpath->query('//table[@id="nalkkul-company-api-comparison"]/tbody/tr')->length===3,'Three distinct API tasks documented.');
foreach(array(NALKKUL_COMPANY_API_URL,NALKKUL_BIZ_API_STATUS_URL,NALKKUL_BIZ_API_VALIDATE_URL)as$url){$assert(str_contains($plain,$url),'Endpoint matches deployed constant.');}
$parser=$xpath->query('//pre[@id="nalkkul-bno-parser"]')->item(0)->textContent;
$pattern='/[\s,]+/';
$assert(str_contains($parser,$pattern)&&str_contains($biz,"preg_split( '$pattern'"),'Published parser keeps the whitespace backslash.');
$tokens=preg_split($pattern,"123-45-67890,\n987-65-43210\t1234567890");
$numbers=array_map('nalkkul_biz_sanitize_bno',$tokens);
$assert($numbers===array('1234567890','9876543210','1234567890'),'Synthetic comma/newline/tab input preserves three numbers, including duplicate.');
$assert(nalkkul_biz_format_bno('1234567890')==='123-45-67890','Display grouping matches helper.');
foreach(array('01'=>'계속사업자','02'=>'휴업자','03'=>'폐업자')as$code=>$label){$assert(nalkkul_biz_stt_map()[$code]['label']===$label,'Status label matches deployed map.');}
$assert(str_contains($company,"'pageNo=1'")||str_contains($company,"'&pageNo=1'"),'Company requests first page.');
$assert(str_contains($company,'&numOfRows=20')&&str_contains($plain,'첫 20건'),'Company sample cap disclosed.');
$assert(str_contains($company,"'totalCount' => count( \$filtered )")&&str_contains($plain,'필터링 후 표시 건수'),'Count is local result count, not API total.');
$assert(str_contains($company,'$unique[ $name ]')&&str_contains($plain,'동일 법인 판정이 아닙니다'),'Name grouping limitation explicit.');
$assert(str_contains($plain,'기준일 최신순으로 고르는 로직도 아닙니다'),'No unsupported latest-record promise.');
$assert(str_contains($company,'$search_lower = mb_strtolower( trim( $corp_nm ) )')&&str_contains($plain,'정확 일치가 아닙니다'),'Exact-name comparison caveat matches code.');
$assert(str_contains($plain,'PHP_QUERY_RFC3986')&&str_contains($plain,'자체가 잘못된 함수는 아닙니다'),'Query encoder not falsely prohibited.');
$assert((defined('NALKKUL_CACHE_COMPANY')?NALKKUL_CACHE_COMPANY:3600)===3600&&NALKKUL_CACHE_BIZ===3600,'Dated live TTL observation still matches configuration.');
$assert(str_contains($plain,'대체 기본값은 600초')&&str_contains($plain,'진위확인 함수에는 같은 결과 캐시가 없습니다'),'Fallback versus effective TTL and validation cache distinguished.');
$assert(str_contains($biz,"sessionStorage.setItem")&&str_contains($plain,'sessionStorage')&&str_contains($plain,'tgbiz_recent'),'Browser recent-number storage accurately documented.');
$assert(str_contains($biz,"list.length > 10")&&str_contains($plain,'최대 10개'),'Recent-history cap documented.');
$assert(NALKKUL_COMPANY_RATE_LIMIT===30&&NALKKUL_BIZ_RATE_LIMIT===30&&str_contains($plain,'1시간 TTL을 다시 부여'),'Request counter scope/expiry caveat matches implementation.');
$assert(str_contains($plain,'nonce 검사는 로그인 인증')&&str_contains($plain,'API 호출량 보증이 아닙니다'),'Nonce limits stated without promising authentication.');
$assert(str_contains($plain,'같은 번호는 중복 제거')&&str_contains($plain,'checkdate()'),'Input and calendar validation match corrected implementation.');
$assert(str_contains($plain,'status_code=OK')&&str_contains($plain,'진위 결과 미확인'),'Provider errors and unknown outcomes distinguished.');
foreach(array('이 삽질','처음에 그렇게 짰다가','자동 승인이니 시간은 안 걸리지만','빈 필드도 보내야 한다. 누락하면 API가 에러','fss.or.kr','실제 운영하면서 얻은 노하우')as$obsolete){$assert(!str_contains($plain,$obsolete),'Unsupported/obsolete assertion removed.');}
$assert(str_contains($plain,'표시 후보는 5개와 3개')&&str_contains($plain,'basDt')&&str_contains($plain,'개인의 대표자명'),'Measured scope and unperformed personal-data verification explicit.');
$assert($xpath->query('//script|//iframe|//h1')->length===0&&has_blocks($body),'Safe native block structure without extra H1.');
foreach(array('/company-info/','/biz-check/','/sitemap-page/')as$link){$assert($xpath->query('//a[@href="'.$link.'"]')->length>0,'Useful internal link present.');}
if(in_array('published',$args??array(),true)){
    $post=get_post(739);
    $assert($post->post_status==='publish','Existing post remains published.');
    $assert($post->post_content===$body,'Published body matches reviewed artifact.');
    $assert(get_post_meta(739,'_yoast_wpseo_meta-robots-noindex',true)!=='1','Existing indexing permission preserved.');
    $assert($post->post_title==='워드프레스에서 공공데이터 API 활용하기 (3) — 기업정보 조회와 사업자등록 확인','Original title preserved.');
    $assert(rawurldecode($post->post_name)==='워드프레스에서-공공데이터-api-활용하기-3-기업정','Original slug preserved.');
    $assert(get_post_meta(739,'_yoast_wpseo_metadesc',true)==='금융위원회 기업개요와 국세청 사업자 조회의 요청 구조·입력 처리·캐시·표시 한계를 실제 코드와 제한된 조회로 확인한 구현 기록입니다.','Published Korean description matches correction.');
}
WP_CLI::success("$checks assertions passed; no API calls or database writes.");
