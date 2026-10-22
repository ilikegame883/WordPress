<?php
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
return <<<'HTML'
<!-- wp:paragraph -->
<p>현재 생활과 이사·독립 후의 월 예산을 같은 항목으로 비교합니다. 지역별 평균을 자동으로 넣지 않습니다. 견적서·계약 조건·본인의 지출 기록을 확인해 직접 입력하세요.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[nalkkul_living_cost]
<!-- /wp:shortcode -->
<!-- wp:heading -->
<h2 class="wp-block-heading">사용 예시와 범위</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>가상 예시로 현재 월 지출 합계가 150만원, 이사 후 예산 합계가 170만원이라면 B−A는 월 20만원, 같은 지출이 유지될 때 연 240만원 차이입니다. 실제 지역 시세나 조사 결과가 아니라 계산 방법을 보여주는 예시입니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>주거비에는 본인이 비교할 월 고정 지출만 넣고, 주거비에 이미 넣은 관리비를 공과금에 다시 넣지 마세요. 보증금·이사비 같은 일시 지출이나 대출 이자·기회비용은 자동으로 환산하지 않습니다. 빠진 지출이 있으면 결과도 그만큼 불완전합니다.</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading">자료와 처리 방식</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>이 계산기의 자료는 이용자가 입력한 금액입니다. 공공 통계·지역 평균·가구원 수에 따른 추정 배율을 사용하지 않으며 외부 API 갱신주기도 없습니다. 빈 항목은 0으로 취급하지 않습니다. 0원 지출은 0을 명시하고, 금액은 만원 단위 소수 둘째 자리까지 입력할 수 있습니다. 입력을 바꾸면 이전 결과를 숨기므로 비교 버튼을 다시 눌러주세요.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>입력 금액을 저장하거나 서버로 전송하는 기능은 없습니다. 실제 주거 조건을 찾을 때는 <a href="/rent-price/">전월세 신고 거래 조회</a>를 참고하되, 그 자료도 첫 페이지 표본이며 현재 매물 가격을 보장하지 않습니다. 다른 도구는 <a href="/sitemap-page/">도구 모음</a>에서 확인하세요.</p>
<!-- /wp:paragraph -->
HTML;
