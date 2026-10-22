<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    http_response_code( 404 );
    exit;
}
return <<<'HTML'
<!-- wp:paragraph -->
<p>종목명으로 금융위원회 주식시세정보의 기준일별 종가·거래량을 확인합니다. 장중 현재가나 매매 신호를 제공하는 도구가 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[nalkkul_stockprice]
<!-- /wp:shortcode -->
<!-- wp:heading -->
<h2 class="wp-block-heading">조회와 결과 읽기</h2>
<!-- /wp:heading -->
<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li>정확한 종목명을 입력하고 검색합니다. 예: 삼성전자, NAVER.</li><li>결과의 종목명·단축코드·시장과 기준일을 먼저 확인합니다.</li><li>종가는 해당 기준일의 값입니다. 이력은 API 첫 페이지에서 받은 최대 20건을 날짜 내림차순으로 표시합니다.</li></ol>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p>예를 들어 과거에 확인한 종가와 비교하려면 양쪽 자료의 종목코드와 기준일이 같은지 확인하세요. 화면의 가장 위 행은 불러온 범위 안의 가장 최근 날짜이며, 제공기관 전체 자료 중 최신일을 보장하지 않습니다.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">출처·갱신과 한계</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>출처는 <a href="https://www.data.go.kr/data/15094808/openapi.do">금융위원회 주식시세정보 API</a>입니다. 공식 갱신주기는 일 1회이며 사이트는 같은 조건의 응답을 기본 30분 캐시합니다. 새로 검색한 시각과 자료의 기준일은 다릅니다. 휴장·제공 지연·정확한 종목명 불일치로 결과가 없을 수 있습니다. 오류 때는 임의 시세를 대신 표시하지 않습니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>거래 가능 가격·수익·투자 적합성을 보장하지 않습니다. 실제 거래 전에는 이용 중인 증권사와 원자료를 확인하세요. 이 보조 도구는 검색 제외 상태를 유지하며 <a href="/sitemap-page/">주요 공공데이터 도구</a>와 별도로 운영합니다.</p>
<!-- /wp:paragraph -->
HTML;
