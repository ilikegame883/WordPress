<?php
/** Corrected post60 body. A versioned publishing artifact, not a web endpoint. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
return <<<'HTML'
<!-- wp:paragraph -->
<p>API(Application Programming Interface)는 프로그램이 다른 프로그램의 기능이나 데이터를 쓰는 접점입니다. 공공데이터 도구에서는 “어느 지역의 자료를 요청하고, 어떤 항목이 돌아왔으며, 무엇을 화면에 보여줄 것인가”를 정하는 규칙으로 이해하면 됩니다. 이 글은 날꿀닷컴의 약국·미세먼지 도구를 예로 요청과 응답을 읽는 방법을 설명합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>2026년 10월 24일 정정:</strong> 약국 데이터 제공기관, API 형식, 이용조건 설명을 현재 구현과 공식 문서에 맞췄습니다. 출처 없는 사용 비율·개발 기간과 그대로 실행할 수 없던 과거 날짜의 날씨 명령은 제외했습니다. 아래 공개 페이지 조회는 실제 확인한 예이고, 공공 API 설명은 운영 코드 대조입니다. API 계정 권한이나 모든 지역의 현재 조회 성공을 인증하는 글은 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">1. 요청과 응답은 무엇인가요?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>식당에서 메뉴와 주문 방법이 정해져 있듯, API 문서는 요청할 주소, 전달할 조건, 필요한 인증, 결과의 형식을 정합니다. 이 비유에서 중요한 것은 “서버의 모든 정보를 마음대로 가져온다”가 아니라 <strong>허용된 기능과 조건으로 요청한다</strong>는 점입니다. 인터넷 주소로 호출하는 웹 API는 API의 한 종류이며, 모든 API가 HTTP나 JSON을 사용하는 것은 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-api-terms"><thead><tr><th>항목</th><th>공공데이터 조회에서 확인할 내용</th></tr></thead><tbody><tr><td>엔드포인트</td><td>약국 목록처럼 특정 기능을 제공하는 요청 주소</td></tr><tr><td>매개변수</td><td>지역 코드, 이름, 페이지 번호처럼 결과를 좁히는 조건</td></tr><tr><td>인증</td><td>서비스키·토큰 등 해당 API가 요구하는 접근 수단</td></tr><tr><td>응답</td><td>HTTP 상태와 JSON·XML 본문, 제공기관의 결과코드·항목·건수</td></tr><tr><td>이용조건</td><td>비용, 계정별 한도, 출처표시, 재게시·가공 허용 범위</td></tr></tbody></table></figure>
<!-- /wp:table -->

<!-- wp:paragraph -->
<p>HTTP의 <code>GET</code>은 자료 조회에 쓰입니다. 다른 API에는 생성·변경·삭제 기능도 있지만, 이 글의 예시는 조회만 합니다. <strong>REST는 JSON의 다른 이름이 아닙니다.</strong> 실제로 공공데이터포털의 건강보험심사평가원 약국정보서비스는 REST 유형·XML 형식으로 안내되고, 날꿀닷컴 코드는 JSON 응답을 요청해 해석합니다. 형식과 지원 매개변수는 각 서비스 문서를 확인해야 합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">2. 키 없이 요청·응답을 확인하는 공개 페이지 예</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>먼저 공공 API 신청 없이, 날꿀닷컴이 공개한 WordPress 페이지 정보를 읽어볼 수 있습니다. 다음 명령은 미세먼지 도구 페이지의 번호·주소·제목만 요청합니다. <strong>측정값을 조회하거나 공공데이터 API 키를 시험하는 명령이 아닙니다.</strong> 터미널이 없다면 <a href="https://nalkkul.com/wp-json/wp/v2/pages/654?_fields=id,link,title">동일한 공개 JSON 주소</a>를 브라우저에서 열어도 됩니다.</p>
<!-- /wp:paragraph -->

<!-- wp:code -->
<pre class="wp-block-code"><code>curl --fail --show-error --silent 'https://nalkkul.com/wp-json/wp/v2/pages/654?_fields=id,link,title'</code></pre>
<!-- /wp:code -->

<!-- wp:paragraph -->
<p>2026년 10월 24일 KST에 이 주소에서 확인한 응답을 읽기 좋게 들여쓴 것입니다. 이후 페이지 제목이 바뀌면 실제 응답도 달라질 수 있습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:code -->
<pre class="wp-block-code"><code>{
  "id": 654,
  "link": "https://nalkkul.com/air-quality/",
  "title": {
    "rendered": "전국 미세먼지 측정소 비교"
  }
}</code></pre>
<!-- /wp:code -->

<!-- wp:paragraph -->
<p><code>/pages/654</code>는 페이지 654를, <code>_fields=id,link,title</code>은 필요한 필드만 돌려달라는 조건을 뜻합니다. REST 조회에서도 필요한 필드만 선택할 수 있으므로 “REST는 모든 정보를 항상 내려준다”는 설명은 맞지 않습니다. WordPress의 일반 공개 콘텐츠 조회와 글 수정·비공개 자료 접근은 권한이 다릅니다. 이 한 번의 성공이 모든 API에 인증이 필요 없다는 뜻은 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">3. 약국 찾기는 요청한 자료를 어떻게 다루나요?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><a href="/pharmacy/">약국 찾기</a>의 제공기관은 보건복지부로 뭉뚱그려 표기할 것이 아니라 <strong>건강보험심사평가원</strong>입니다. 현재 서버 코드는 <code>pharmacyInfoService/getParmacyBasisList</code> 경로를 사용합니다. 실제 서비스키는 서버에서만 붙이며, 여기에는 키 값이나 인증된 요청 주소를 싣지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><li>화면에서 지원하는 시·도와 시·군·구를 고르면 서버가 정해진 지역 코드로 바꿉니다. 약국 이름을 입력하면 <code>yadmNm</code> 조건도 보냅니다.</li><li>현재 요청은 지역 코드별 <code>pageNo=1</code>, <code>numOfRows=20</code>입니다. 여러 구를 묶는 선택지는 코드별 결과를 합치지만, <strong>전국 또는 해당 지역의 모든 약국을 빠짐없이 받은 것은 아닙니다.</strong></li><li>서버는 HTTP 상태·응답 구조·제공기관 결과코드와 반환된 지역·이름을 확인한 뒤 중복을 제거합니다. 실제 결과가 없으면 빈 결과이지, 운영 중인 약국이 없다는 증명은 아닙니다.</li><li>화면의 주소와 전화번호는 원자료의 기관 정보입니다. 실시간 영업 여부나 특정 약의 재고를 확인한 결과가 아니므로 방문 전 해당 약국에 확인해야 합니다.</li></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>이 도구의 역할은 공개 목록을 그대로 길게 붙이는 것이 아니라, 지원 지역과 이름으로 연락처 후보를 좁히고 잘못된 조건·중복을 걸러내는 것입니다. 지역 코드와 현재 구현의 상세 내용은 <a href="/hospital/">병원 찾기</a> 안내와 각 도구의 출처·지원 범위를 함께 확인하세요.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">4. HTTP 200인데 왜 도구는 오류라고 하나요?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>HTTP 200은 HTTP 단계에서 응답을 받았다는 정보입니다. 제공기관이 본문에 인증 실패·한도 초과를 담을 수도 있으므로, 그것만으로 데이터 조회 성공을 결정하지 않습니다. 날꿀닷컴의 <a href="/air-quality/">미세먼지 도구</a>는 HTTP 200 다음에 <code>response.header.resultCode</code>가 <code>00</code>인지, 항목이 실제 배열로 왔는지 등을 검사합니다. <code>00</code>을 모든 API에 공통인 성공 코드로 가정해서는 안 됩니다.</p>
<!-- /wp:paragraph -->

<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-api-result-checks"><thead><tr><th>관찰한 상태</th><th>확인할 대상</th><th>하면 안 되는 해석</th></tr></thead><tbody><tr><td>연결 실패·HTTP 오류</td><td>제공기관 상태, 권한, 요청 조건과 안전하게 정리한 오류</td><td>정상 조회한 0건으로 처리하기</td></tr><tr><td>HTTP 200·제공기관 실패 코드</td><td>해당 서비스의 결과코드 정의</td><td>200이니 최신 자료라고 표시하기</td></tr><tr><td>정상 응답·항목 0건</td><td>지역·이름·기간·페이지 조건과 제공 범위</td><td>실제 대상이 세상에 없다고 결론 내리기</td></tr><tr><td>저장한 자료를 표시</td><td>측정 시각, 수신 시각, 저장 자료 표시와 경과 시간</td><td>페이지를 방금 열었으니 방금 측정한 값으로 보기</td></tr></tbody></table></figure>
<!-- /wp:table -->

<!-- wp:paragraph -->
<p>미세먼지 서버 코드는 성공한 자료를 최대 30분 캐시하고, 새 조회에 실패하면 별도로 보관한 마지막 성공 자료를 경고와 함께 사용할 수 있습니다. 이때 <strong>측정 시각, 서버 수신 시각, 화면을 연 시각은 서로 다릅니다.</strong> 캐시가 있다는 이유만으로 오류도 아니고, 방금 받은 응답이라는 이유만으로 모든 측정값이 최신인 것도 아닙니다. 이 설명은 현재 코드의 처리 방식이며 지금 제공기관이 정상이라는 보증은 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">5. 무료·공개·상업 이용은 같은 조건이 아닙니다</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>API의 무료 여부, 신청·승인 상태, 호출 한도, 출처표시와 재게시·가공 조건은 따로 확인해야 합니다. 공공데이터포털의 이용정책도 제3자 권리가 포함된 데이터는 정당한 이용허락이 필요하다고 안내합니다. 따라서 “공공 API니까 광고 사이트에 제한 없이 써도 된다”거나 “키가 발급됐으니 모든 기능을 쓸 수 있다”고 일반화하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>예를 들어 2026년 10월 24일 공개 안내에서 약국정보서비스는 출처표시 제1유형이고, 에어코리아 대기오염정보는 출처표시·변경금지 제3유형입니다. 공개 개발계정 트래픽 안내도 서로 다릅니다. 이 안내는 개별 계정의 승인 범위를 확인한 결과가 아닙니다. 서비스를 설계할 때는 실제 사용할 기능의 조건, 원자료와 자체 계산의 구분, 필요한 표시를 확인해야 합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">6. 키를 숨기는 것만으로 보안이 끝나지는 않습니다</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>공공데이터 서비스키처럼 비밀로 취급해야 하는 값은 공개 HTML·브라우저 스크립트·저장소·스크린샷·오류 로그에 넣지 않습니다. 서버 경유 방식이어도 입력값 검증, 요청량 제한, 안전한 오류 표시가 필요합니다. 반대로 일부 서비스에는 공개를 전제로 설계한 클라이언트용 키가 있으므로, 모든 키의 공개 가능 여부를 이름만 보고 판단하지 말고 제공기관의 문서를 따릅니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>유출이 의심되면 해당 서비스의 공식 절차로 사용 중지·재발급과 사용 이력 확인을 진행해야 합니다. 이 글은 모든 서비스에 통하는 “6개월마다 교체” 같은 주기나 개발 완료 기간을 정하지 않습니다. 비밀값이 포함된 실제 요청 주소를 문의글이나 공개 저장소에 붙이지 않는 것도 중요합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">직접 도구를 볼 때 확인할 세 가지</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li><a href="/pharmacy/">약국 찾기</a>에서 지원 지역과 기관명을 좁혀 연락처 후보를 찾습니다. 결과가 전체 목록인지, 영업시간까지 확인한 것인지 구분합니다.</li><li><a href="/air-quality/">미세먼지 도구</a>에서 지역·측정소·측정 시각과 유효값 수를 함께 확인합니다. 평균 하나만으로 모든 측정소의 상태를 대신하지 않습니다.</li><li>오류·빈 결과·저장 자료 안내가 나왔다면 각각 다른 상태로 읽습니다. 원자료가 필요하면 도구의 출처 링크로 확인하고, 정보 오류는 <a href="/contact/">문의 페이지</a>로 알려주세요. 비밀키나 불필요한 개인정보는 보내지 않습니다.</li></ol>
<!-- /wp:list -->

<!-- wp:heading -->
<h2 class="wp-block-heading">확인한 공식 문서</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><li><a href="https://developer.wordpress.org/rest-api/">WordPress REST API 개요</a> — 공개 콘텐츠와 인증·접근 범위</li><li><a href="https://developer.wordpress.org/rest-api/reference/pages/">WordPress Pages API</a>와 <a href="https://developer.wordpress.org/rest-api/using-the-rest-api/global-parameters/">전역 매개변수</a> — 단일 페이지 조회와 <code>_fields</code></li><li><a href="https://www.data.go.kr/data/15001673/openapi.do">건강보험심사평가원 약국정보서비스</a> — 제공기관·형식·이용조건</li><li><a href="https://www.data.go.kr/data/15073861/openapi.do">한국환경공단 에어코리아 대기오염정보</a> — 제공 기능·형식·이용조건</li><li><a href="https://www.data.go.kr/ugs/selectPortalPolicyView.do">공공데이터포털 이용정책</a> — 제3자 권리와 이용허락범위</li></ul>
<!-- /wp:list -->
HTML;
