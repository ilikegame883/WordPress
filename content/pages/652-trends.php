<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
return <<<'HTML'
<!-- wp:paragraph -->
<p>Google Trends 한국 RSS의 급상승 검색어 항목을 최대 20개 보여주는 보조 화면입니다. 최근 검색 관심이 급증한 주제 자료이며, 한국의 전체 검색량 순위나 여러 포털을 합친 순위가 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[nalkkul_trends]
<!-- /wp:shortcode -->
<!-- wp:heading -->
<h2 class="wp-block-heading">시각과 숫자 읽기</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>앞의 숫자는 RSS에 표시된 순서입니다. 검색량은 Google이 제공한 추정치이고 날꿀닷컴 방문자 수가 아닙니다. ‘사이트 수집’은 사이트가 RSS를 받은 한국시간이며 항목에 담긴 원자료 시각과 다릅니다. 항목의 뉴스 링크는 외부 보도로 연결되며 사이트가 사실관계를 검증한 기사라는 뜻은 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>기본 30분 캐시를 사용하며, 캐시가 만료된 뒤 방문 요청이 있을 때 다시 수집합니다. 화면을 열어둔다고 30분마다 자동으로 바뀌지는 않습니다. 실패하면 마지막 저장 자료에 경고를 표시하며 수집 시각을 새로 쓰지 않습니다. 과거 저장본의 수집 시각을 알 수 없으면 ‘미확인’으로 표시합니다. 장애 후 5분 동안은 반복 수집을 쉬어갑니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>이 자료로 어떤 검색어가 가장 많이 검색됐는지 단정하지 마세요. 현재 상태·기간·관련 검색어는 <a href="https://trends.google.com/trending?geo=KR">Google Trends 원본</a>과 <a href="https://support.google.com/trends/answer/3076011?hl=ko">공식 자료 설명</a>에서 확인하세요. 다른 생활 도구는 <a href="/sitemap-page/">도구 모음</a>에서 찾을 수 있습니다.</p>
<!-- /wp:paragraph -->
HTML;
