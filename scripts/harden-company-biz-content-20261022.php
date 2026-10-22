<?php
/** One-off, guarded content alignment. wp eval-file scripts/harden-company-biz-content-20261022.php */
if ( ! defined('WP_CLI') || ! WP_CLI ) { http_response_code(404); exit; }
$backup = ABSPATH . 'wp-content/ai-backups/nalkkul-before-company-biz-hardening-20261022.sql';
if ( ! is_file($backup) || filesize($backup) < 1000 || (fileperms($backup) & 0777) !== 0600 ) { WP_CLI::error('Private SQL backup required.'); }
$hashes = [
 665=>'447174b0e58f063e18a92794aef75e2a2ebf097f9df16a340e283433c01ed411',
 667=>'e7f4a1cafad0e9715c1cda7fb7fc512dbb22f3ccedad1d70112e92f4823d8fde',
 739=>'6bcd279a55a1f5cc7bffc45191093ed40190ed325773479b85f7da69ad45583c',
 297=>'c327c6d3cbc9d7eb96d5d439b0043431ed4538f74d9eb0a96d42a153ef38afbe',
];
$patches = [
 665=>[
  '<li><strong>사업자등록번호 형식</strong>: 10자리 번호가 올바른 형식인지 확인합니다.</li>'=>'<li><strong>번호 형식</strong>: 숫자 10자리 또는 000-00-00000 형식인지 검사합니다. 체크섬·실제 등록 여부의 판정은 아닙니다. 잘못된 번호를 건너뛰고 나머지만 조회하지 않습니다.</li>',
  '<li>조회 시점 이후 사업자 상태가 변경될 수 있으므로, 중요한 거래는 계약 직전에 다시 확인하는 것이 좋습니다.</li>'=>'<li>조회 시점 이후 상태가 바뀔 수 있으며, 다시 조회해도 최대 3,600초의 서버 캐시를 재사용할 수 있습니다. 중요한 확인은 공식 경로와 최신 증빙을 대조하세요.</li>',
  '<p>처음 거래하는 업체가 견적서를 보냈다면, 계약 전에 사업자등록번호를 입력해 계속사업자인지 확인합니다. 조회 결과가 휴업 또는 폐업으로 나오면 세금계산서 발행이 어렵거나 거래 리스크가 있을 수 있으므로, 업체에 최신 사업자등록증과 거래 가능 여부를 다시 확인해야 합니다.</p>'=>'<p>가상 시나리오: 처음 거래하는 업체가 준 번호를 넣었을 때 계속사업자·휴업·폐업 등 국세청 등록 상태를 확인합니다. 상대가 설명한 내용과 다르면 최신 서류와 공식 경로로 추가 확인합니다. 이 상태만으로 세무 처리 가능 여부나 계약의 안전성을 판정하지 않습니다.</p>',
  '<h2>데이터 출처와 업데이트</h2>'=>'<h2>진위확인 결과 읽기</h2><p>진위확인 탭은 번호·개업일자·대표자명 세 필수 항목만 전송합니다. 개업일자는 달력상 유효한 날짜인지도 검사합니다. 국세청의 01은 입력 정보 일치, 02는 ‘확인할 수 없습니다’로 표시합니다. 다른 코드는 미확인으로 구분하며 통신·제공기관·형식 오류를 불일치나 결과 없음으로 바꾸지 않습니다. 02만으로 사기나 허위 사업자라고 판단하지 마세요.</p><h2>데이터 출처와 업데이트</h2>',
  '<p>이 도구는 국세청 사업자등록 상태조회 API를 기준으로 합니다. 사업자 상태 변경은 신고와 처리 시점에 따라 반영까지 시간이 걸릴 수 있습니다. 조회 결과는 거래 판단을 돕는 참고 정보이며, 공식 증빙이 필요한 경우에는 국세청 홈택스와 세무 전문가 확인을 함께 이용하세요.</p>'=>'<p>출처는 <a href="https://www.data.go.kr/data/15081808/openapi.do">국세청 사업자등록정보 API</a>입니다. 제공기관의 갱신과 신규 개업 반영에 지연이 있으며 상태 응답은 사이트 서버에서 최대 3,600초 재사용합니다. 결과의 KST 응답 수신 시각은 국세청 갱신 시각이나 실시간 영업 확인이 아닙니다. 번호·상태 응답은 서버 캐시에, 최근 번호 최대 10개는 이 탭의 sessionStorage에 남습니다. 진위확인의 대표자명·개업일자는 국세청 API로 전달하지만 도구의 서버 캐시·최근 목록에는 저장하지 않습니다. 기록 지우기는 브라우저 목록만 지웁니다. 자세한 범위는 <a href="/개인정보처리방침/">정보 처리 안내</a>를 확인하세요.</p>',
 ],
 667=>[
  '<p>데이터 출처는 공공데이터포털의 <a href="https://www.data.go.kr/data/15043184/openapi.do" target="_blank" rel="noopener noreferrer">금융위원회 기업기본정보 API</a> 중 기업개요 조회 기능입니다. 날꿀닷컴은 API 응답 안정성을 위해 일정 시간 캐시할 수 있으며, 제공기관의 수집·정정 시점에 따라 실제 최신 정보와 차이가 날 수 있습니다.</p>'=>'<p>출처는 <a href="https://www.data.go.kr/data/15043184/openapi.do" target="_blank" rel="noopener noreferrer">금융위원회 기업기본정보 API</a>의 기업개요입니다. 첫 20행 안에서 회사명이 같은 행을 시장 분류·종업원 수 기준으로 하나로 묶습니다. 동일 법인이나 최신순 판정은 아니며 화면은 표시 후보 수·반환 행 수·API 전체 건수를 구분합니다. 결과는 최대 3,600초 재사용합니다. KST 응답 수신 시각은 자료 기준일이 아닙니다. 검색어는 제공기관으로 전달되며 최근 검색어 최대 8개는 이 탭의 sessionStorage에 남습니다. 기록 지우기는 브라우저 목록만 지웁니다. <a href="/개인정보처리방침/">정보 처리 안내</a></p>',
 ],
 297=>[
  '<li><strong>남용 방지</strong>: 짧은 시간의 과도한 요청을 제한하기 위해 IP 주소를 일방향 해시한 임시 식별값을 최대 1시간 사용합니다.</li>'=>'<li><strong>남용 방지</strong>: 짧은 시간의 과도한 요청을 제한하기 위해 IP 주소를 해시한 임시 식별값을 사용합니다. 기업·사업자 도구는 허용 요청마다 카운터의 1시간 유효기간을 다시 부여합니다. 해시는 완전한 익명성이나 사용자별 구분을 보장하지 않습니다.</li>',
  '<li><strong>요청 제한용 해시</strong>: 최대 1시간</li>'=>'<li><strong>기업·사업자 요청 제한용 해시</strong>: 마지막 허용 요청 후 1시간 유효한 임시 카운터</li><li><strong>기업·사업자 조회 캐시</strong>: 회사명별 기업 응답 및 번호별 사업자 상태 응답을 최대 3,600초 재사용합니다. 만료 후에는 조회 결과로 사용하지 않고 워드프레스 만료 캐시 정리 대상으로 처리합니다. 진위확인의 대표자명·개업일자·응답은 이 도구의 서버 결과 캐시에 저장하지 않습니다.</li><li><strong>브라우저 최근 검색·조회</strong>: 이 탭의 sessionStorage에 기업 검색어 최대 8개, 사업자번호 최대 10개를 보관합니다. 대표자명·개업일자는 최근 목록에 넣지 않습니다. 도구의 기록 지우기로 직접 삭제할 수 있습니다. 탭을 닫으면 보통 사라지지만 브라우저 세션 복원 시 복구될 수 있으며, 이 버튼은 서버 캐시를 지우지 않습니다.</li>',
  '<li><strong>공공데이터 제공기관</strong>: 이용자가 선택한 조회 조건에 맞는 결과 제공</li>'=>'<li><strong>공공데이터 제공기관</strong>: 이용자가 선택한 조회 조건에 맞는 결과 제공. 기업 조회는 회사명을 금융위원회 API에, 사업자 상태조회는 사업자번호를 국세청 API에, 진위확인은 사업자번호·개업일자·대표자명을 국세청 API에 사이트 서버를 거쳐 전달합니다.</li>',
  '<p>이 개인정보처리방침은 <strong>2026년 7월 10일</strong>부터 적용합니다. 처리 방식이 달라지면 시행일과 변경 내용을 이 페이지에 안내합니다.</p>'=>'<p>기존 방침 적용일은 2026년 7월 10일이며, <strong>2026년 10월 22일</strong> 기업·사업자 조회의 전달 항목·서버 캐시·탭별 최근 기록·기록 삭제 범위와 요청 카운터 유효기간 안내를 구체화했습니다.</p>',
 ],
];
$bodies=[];
foreach($hashes as $id=>$hash){
 $p=get_post($id);
 if(!$p||$p->post_status!=='publish'||hash('sha256',$p->post_content)!==$hash){WP_CLI::error("Original content changed: $id");}
 $body=$p->post_content;
 if($id===739){$body=require dirname(__DIR__).'/content/posts/739-company-business.php';}
 else{foreach($patches[$id] as $old=>$new){
   if(substr_count($body,$old)!==1)WP_CLI::error("Replacement not unique: $id");
   $body=str_replace($old,$new,$body);
 }}
 $bodies[$id]=$body;
}
foreach($bodies as $id=>$body){
 $result=wp_update_post(wp_slash(['ID'=>$id,'post_content'=>$body]),true);
 if(is_wp_error($result))WP_CLI::error("Update failed: $id");
 if(get_post($id)->post_content!==$body)WP_CLI::error("Stored body differs: $id");
 if(class_exists('Yoast\\WP\\SEO\\Repositories\\Indexable_Repository')&&function_exists('YoastSEO')){
   $repo=YoastSEO()->classes->get(Yoast\WP\SEO\Repositories\Indexable_Repository::class);
   $indexable=$repo->find_by_id_and_type($id,'post',false);
   YoastSEO()->classes->get(Yoast\WP\SEO\Builders\Indexable_Builder::class)->build_for_id_and_type($id,'post',$indexable?:false);
 }
 if(function_exists('wp_cache_post_change'))wp_cache_post_change($id);
 if(function_exists('prune_super_cache')&&function_exists('get_supercache_dir')){
   $path=wp_parse_url(get_permalink($id),PHP_URL_PATH);
   $variants=[$path,rawurldecode($path),preg_replace_callback('/%[a-f0-9]{2}/',fn($m)=>strtoupper($m[0]),$path)];
   foreach(array_unique($variants)as$variant){if(!str_contains($variant,'..')&&$variant!=='/')prune_super_cache(get_supercache_dir().ltrim($variant,'/'),true,true);}
 }
 WP_CLI::log("Aligned $id; title/URL/publish/indexing retained.");
}
WP_CLI::success('Scoped alignment applied; check ordinary cached URLs separately.');
