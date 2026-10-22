<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    http_response_code( 404 );
    exit;
}
return <<<'HTML'
<!-- wp:paragraph -->
<p>Kakao 우편번호 검색창에서 주소를 선택하면 우편번호·도로명주소·지번주소·영문주소를 표시하고 복사할 수 있습니다. 날꿀닷컴이 우편번호 원자료를 직접 수집하거나 자체 주소 검색 엔진을 운영하는 것은 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[nalkkul_address]
<!-- /wp:shortcode -->
<!-- wp:heading -->
<h2 class="wp-block-heading">사용 순서</h2>
<!-- /wp:heading -->
<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li>주소 검색하기를 누릅니다. 검색창이 보이지 않으면 브라우저 팝업 차단 설정을 확인합니다.</li><li>도로명과 건물번호 또는 건물명을 입력합니다. 예: 테헤란로 152.</li><li>해당 주소를 선택한 뒤 우편번호와 주소를 확인하고 필요한 항목의 복사를 누릅니다.</li></ol>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p>택배 주소를 준비하는 경우 건물 주소를 확인한 뒤 상세 동·호수는 직접 덧붙이세요. 선택된 건물 주소만으로 상세 수령 위치까지 확인되는 것은 아닙니다. 영문주소나 지번주소가 제공되지 않는 항목은 비어 있을 수 있습니다.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">출처와 제한</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="https://postcode.map.kakao.com/guide">Kakao 우편번호 서비스</a>를 사용하며 검색 과정에서 외부 서비스에 연결됩니다. 원자료 갱신은 해당 제공자가 관리합니다. 사이트가 갱신 시각이나 신축 건물의 즉시 반영을 보장하지 않습니다. 검색/복사는 브라우저에서 처리하며 이 도구는 선택 결과를 날꿀닷컴 서버로 전송하는 기능을 두지 않습니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>서비스를 불러오지 못하면 연결·스크립트 차단을 확인하고 다시 시도하세요. 클립보드 권한이 없으면 표시된 주소를 직접 복사할 수 있습니다. 다른 생활 도구는 <a href="/sitemap-page/">도구 모음</a>에서 확인하세요.</p>
<!-- /wp:paragraph -->
HTML;
