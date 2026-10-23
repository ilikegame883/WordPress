<?php
/** Reviewed source for existing post16. No account actions or indexing requests. */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }
return <<<'HTML'
<!-- wp:paragraph -->
<p>Search Console은 검색에서 사이트가 발견·크롤링·색인되는 상태를 살펴보는 도구입니다. 가입이나 사이트맵 제출이 검색 노출의 필수 조건이거나 빠른 등록을 보장하는 절차는 아닙니다. 이 글은 날꿀닷컴의 WordPress 운영에서 구분해야 할 속성·사이트맵·URL 검사 항목을 정리합니다. <strong>공식 문서와 공개 주소 확인일: 2026년 10월 24일.</strong> 현재 계정의 심사·색인 상태를 대신 보여주는 보고서는 아닙니다. <a href="https://support.google.com/webmasters/answer/9128668?hl=ko" rel="noopener">Google의 Search Console 소개</a>에서 서비스의 역할을 확인할 수 있습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">1. 속성 범위에 맞는 소유권 확인</h2>
<!-- /wp:heading -->
<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-gsc-property-types"><thead><tr><th>속성</th><th>포함 범위 예시</th><th>소유권 확인</th></tr></thead><tbody><tr><td>도메인: <code>nalkkul.com</code></td><td>http·https 및 www 같은 하위 도메인을 포함합니다.</td><td>DNS 확인이 필요합니다. 홈페이지에 HTML 태그만 넣어 도메인 속성을 확인할 수는 없습니다.</td></tr><tr><td>URL 접두어: <code>https://nalkkul.com/</code></td><td>지정한 프로토콜·호스트·경로 접두어 아래 URL을 포함합니다. http 또는 www 버전은 별도 범위입니다.</td><td>해당 속성에서 제공하는 HTML 파일·태그·DNS 등의 방법 중 사용할 수 있는 것을 선택합니다.</td></tr></tbody></table></figure>
<!-- /wp:table -->
<!-- wp:paragraph -->
<p>Search Console에서 올바른 속성을 선택하고 소유권 확인 안내를 따릅니다. WordPress의 Site Kit은 연결을 도울 수 있지만 플러그인을 설치했다는 사실만으로 확인이 완료된 것은 아닙니다. 이미 확인한 속성이 있다면 같은 목적의 속성을 새로 만들기보다 연결 범위를 먼저 확인하세요. 확인 토큰·파일·DNS 레코드를 임의로 제거하거나 공개 글에 복사하지 않습니다. <a href="https://support.google.com/webmasters/answer/9008080?hl=ko" rel="noopener">Google 소유권 확인 안내</a>에 방법별 요건이 있습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">2. 날꿀닷컴의 직접 사이트맵 주소</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>이 사이트의 Yoast 사이트맵 인덱스는 <a href="https://nalkkul.com/sitemap_index.xml"><code>https://nalkkul.com/sitemap_index.xml</code></a>입니다. 공개 주소 점검에서는 이 경로가 XML을 직접 반환하고, <code>/sitemap.xml</code>은 이 경로로 이동합니다. 다른 사이트에서도 같은 파일명이 보장되는 것은 아니므로 실제 생성된 주소를 먼저 확인해야 합니다.</p>
<!-- /wp:paragraph -->
<!-- wp:list {"ordered":true} -->
<ol><li>브라우저에서 직접 주소를 열어 XML이 반환되는지 확인합니다.</li><li>Search Console의 해당 속성에서 Sitemaps 메뉴를 열고 기존 제출 주소와 처리 결과를 확인합니다. 아직 제출하지 않았다면 직접 주소를 제출합니다.</li><li>하위 사이트맵 안에 점검할 최종 URL이 실제로 있는지 확인합니다. 이미 정상 처리된 같은 사이트맵을 페이지 수정 때마다 재제출하지 않습니다.</li></ol>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p>사이트맵은 URL 발견을 돕는 목록이지 크롤링·색인 보장 목록이 아닙니다. 이 사이트에서 검색 제외로 설정한 페이지는 사이트맵에 없을 수 있고, 사이트맵에 없어도 내부 링크로 발견될 수 있습니다. 검색 제외 설정은 페이지를 비공개로 만들지 않습니다. <a href="https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview?hl=ko" rel="noopener">Google 사이트맵 설명</a>도 모든 항목의 크롤링·색인을 보장하지 않는다고 안내합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">3. 저장된 URL 검사와 실제 URL 테스트는 다릅니다</h2>
<!-- /wp:heading -->
<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-gsc-inspection-fields"><thead><tr><th>기록할 항목</th><th>확인하는 이유</th></tr></thead><tbody><tr><td>저장된 검사 결과·최근 크롤링 시각</td><td>Google이 수집한 과거 버전을 봅니다. 현재 수정본이 반영됐는지 시각을 비교합니다.</td></tr><tr><td>실제 URL 테스트</td><td>현재 가져오기·렌더링·일부 색인 허용 조건을 확인합니다. 통과가 색인 완료나 최종 표준 URL 선택을 뜻하지는 않습니다.</td></tr><tr><td>사용자 선언 표준 URL</td><td>사이트가 canonical로 제안한 주소입니다.</td></tr><tr><td>Google에서 선택한 표준 URL</td><td>Google의 별도 판단입니다. 실시간 테스트로 최종 선택을 예측할 수 없습니다.</td></tr><tr><td>사이트맵·참조 페이지</td><td>발견 경로에 관한 정보입니다. 참조 페이지는 검사 대상이나 표준 URL과 같은 항목이 아닙니다.</td></tr></tbody></table></figure>
<!-- /wp:table -->
<!-- wp:paragraph -->
<p>검사는 상단 입력창에 대상의 전체 URL을 입력해 엽니다. 보고서의 표시 날짜와 검사 대상을 먼저 적고 위 항목을 구분하세요. 사이트맵 미감지만으로 실제 XML이 없다고 단정하거나, 참조 페이지의 noindex가 대상 도구에 그대로 적용된다고 해석하지 않습니다. 자세한 의미와 실시간 테스트의 한계는 <a href="https://support.google.com/webmasters/answer/9012289?hl=ko" rel="noopener">공식 URL 검사 도움말</a>에서 확인할 수 있습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">4. 미세먼지 도구에서 실제로 구분한 문제</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>2026년 10월 24일 <a href="/air-quality/">미세먼지 측정소 비교</a>의 서울 저장 자료에는 측정소 40곳의 시각이 모두 <code>2026-10-23 24:00</code>으로 들어 있었습니다. 사이트의 시간 해석 코드가 이를 거부해 요약에 ‘기록 없음’을 표시했습니다. 정확한 24:00만 다음 날 00:00으로 해석하도록 수정하고 원래 표기와 실제 수집 시각은 보존했습니다. 이는 <strong>방문자에게 보여주는 결과의 오류를 고친 기록</strong>이지 Google의 미색인 원인을 밝혔거나 색인을 완료했다는 증거가 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>‘크롤링됨 - 현재 색인이 생성되지 않음’을 볼 때도 현재 일반 페이지의 HTTP 상태·robots 지시·canonical·사이트맵 포함 여부와 수정 시각을 먼저 대조합니다. 접근과 색인 허용이 정상이라면 표시 오류·유용성·관련 내부 링크와 Google의 실제 재수집 여부를 살펴봅니다. 과거 검사 시각만 보고 수정된 도구까지 거절됐다고 결론 내리지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">5. 요청 버튼보다 변경 내용과 결과를 기록하세요</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>새 페이지나 중요한 수정은 필요할 때 재크롤링을 요청할 수 있습니다. 하지만 요청은 즉시 등록이나 최종 색인을 보장하지 않으며 같은 URL을 반복 제출해도 더 빨리 크롤링되지는 않습니다. 동일한 페이지를 다시 요청하는 일을 매 발행의 필수 절차로 삼지 마세요. <a href="https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl?hl=ko" rel="noopener">Google 재크롤링 안내</a>가 설명하는 한계입니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>날꿀닷컴에서는 실질적인 변경 후 필요한 접근 검사를 통과한 주소에 한해 요청을 검토하고, 이미 여러 번 요청한 동일 주소라면 새로운 진단 근거 없이 다시 누르지 않는 운영 원칙을 사용합니다. 이후에는 수정 내용·공개 시각·최근 크롤링·색인 사유를 비교합니다. 이것은 이 사이트의 운영 선택이며 Google이 요구하는 정해진 횟수나 대기 기간이 아닙니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Search Console 소유권 확인, Google 검색 색인, AdSense 사이트 심사는 서로 다른 판단입니다. 검색 검사 통과를 광고 승인으로 해석하지 말고 <a href="https://support.google.com/adsense/answer/9724?hl=ko" rel="noopener">AdSense 자격 요건</a>의 콘텐츠·정책 요건도 별도로 검토해야 합니다. 이 글을 수정하면서 계정 연결, 색인 요청, 사이트맵 재제출, AdSense 재신청을 실행하지 않았습니다.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>이 사이트가 실제로 무엇을 제공하는지는 <a href="/sitemap-page/">공공데이터 도구 모음</a>과 <a href="/about/">사이트 소개</a>에서 확인할 수 있습니다. 이 글의 기술 설명과 실제 데이터 결과도 별개로 검수해야 합니다.</p>
<!-- /wp:paragraph -->
HTML;
