# API 설명 글60 정정

관측·적용: **2026-10-24 KST**, 직전 실제 커밋82604338a3. 이번 글 정정과 앞선 주식 기능 철회는 아직 커밋하지 않았다. 기존 사용자 변경 custom-auth.php30/0, search-engine-discovery.md5/1은 건드리지 않았다.

## 발견한 문제와 선택

공개/noindex 글60을 전체 읽고 현재 구현 및 공식 문서와 대조했다. noindex여도 방문자에게 공개되므로 본문 오류를 고치는 대상이다. API·공공데이터라는 주제는 사이트 도구와 관련 있어, 글 수를 줄이려고 초안 전환하는 대신 **이 글 하나를 정정**했다. 원제의 ‘완벽’도 실제 다루는 범위를 넘어 새 제목에서 제외했다.

- REST가 HTTP+JSON이면 된다는 설명과 근거 없는 ‘API의80% 이상’ 수치. REST가 모든 필드를 항상 반환한다는 설명도 부정확하다. 실제 사이트 WordPress API의 `_fields` 선택 응답으로 반례를 확인했다.
- 약국 도구 제공기관을 ‘보건복지부 의료기관 API’로 적었으나 실제 경로는 건강보험심사평가원 `pharmacyInfoService/getParmacyBasisList`다.
- 기상청 ‘초단기예보’라면서 `getUltraSrtNcst`를 사용하고, 고정 과거 날짜·줄 연결 없는 curl과 관측 출처 없는 기온 예시를 즉시 실행 가능한 실시간 조회처럼 제시했다. 기상청 계약·과거 관측값을 이번에 검증했다고 하지 않는다. 이 예시는 제거하고 실제 확인한 **사이트 공개 페이지 메타데이터 조회**로 대체했다. 이를 공공 API 키 또는 현재 측정값 검증으로 부르지 않는다.
- 공공 API는 무료·상업 이용 가능, 일반 한도1만~10만, 단순 API1~2일/운영2~4주, 키는6개월 교체 등의 근거 없는 일반화와 고정 기간. 개별 서비스의 이용조건·계정 한도·보안 요구사항으로 구분했다.
- 실제 도구를 소개하면서 지역 코드별 첫20개/전체 약국 아님/실시간 영업·재고 아님/HTTP와 API 성공 코드 차이/측정·수신·열람 시각/마지막 성공 자료 구분이 없었다. 현재 코드 범위로 정정했으며 새로운 성공 사례·운영자 경험·후기를 지어내지 않았다.

## 대조한 근거

공식 문서를2026-10-24에 읽었다. 아래는 본문의 근거이지 해당 사이트 계정의 권한 확인서나 법률 자문이 아니다.

- [WordPress REST 개요](https://developer.wordpress.org/rest-api/), [Pages API](https://developer.wordpress.org/rest-api/reference/pages/), [전역 매개변수](https://developer.wordpress.org/rest-api/using-the-rest-api/global-parameters/): 공개 콘텐츠·단일 페이지·필드 선택.
- [건강보험심사평가원 약국정보서비스](https://www.data.go.kr/data/15001673/openapi.do): 제공기관·REST/XML 안내·출처표시 제1유형. 현재 프로젝트 코드는 `_type=json`을 요청한다. 실제 기관 API를 새로 호출하지 않았다.
- [에어코리아 대기오염정보](https://www.data.go.kr/data/15073861/openapi.do): 제공 기능·형식·출처표시/변경금지 제3유형. 기존 도구의 모든 가공·계정 승인 범위를 새로 인증한 것이 아니다.
- [공공데이터 이용정책](https://www.data.go.kr/ugs/selectPortalPolicyView.do): 제3자 권리·개별 이용허락 구분. ‘제한 없음’ 또는 키 보유만으로 모든 API 이용조건을 동일시하지 않는다.
- 읽은 배포 소스 `pharmacy-finder.php`의 fetch/검증/중복 처리, `air-quality.php`의 성공코드·원자료 시각·캐시·fallback. 코드를 검사한 것이 모든 지역의 현재 응답을 검사한 것은 아니다.

실제 익명 GET `https://nalkkul.com/wp-json/wp/v2/pages/654?_fields=id,link,title`은200이며 id654/link air-quality/title‘전국 미세먼지 측정소 비교’를 반환했다. 본문 예제와 일치한다. `_fields`로 측정값/본문을 요청하지 않았고 제공기관의 측정 API나 키를 사용하지 않았다.

## 변경과 원본 보존

- 대상은60의 제목·본문·Yoast설명뿐. 새 제목 **API란? 날꿀닷컴 도구로 이해하는 공공데이터 요청과 응답**. 기존 slug/URL/publish/noindex1 유지, 색인 후보로 승격하지 않았다.
- 본문 artifact `content/posts/060-api-guide.php`, 기본dry-run/원본 가드 `scripts/deploy-post-60-20261024.php`. 원본 hash/제목/slug/설명/WXR/백업403/보호693을 확인한 뒤apply1회. 적용 후에는 원상태 가드가 재적용을 거부하므로 우회하지 않는다.
- 적용 전 전체SQL **38,567,474bytes**, 단일60 WXR **66,866bytes**: `wp-content/ai-backups/nalkkul-before-post-60-20261024.sql`, `post-60-before-20261024.xml`.600/Git ignored/실제GET403. 전체SQL을 나중 상태 위에 덮어쓰지 않는다.
- 원본SHA **8a54a080c7ce05dcc1e625ff781ec24b64633547941db808f453ff08c4966500**은 앞선 주식 링크1개 제거가 적용된 상태다. 그 전 원문은 기존 주식 WXR에 보존되어 있다. 새 본문SHA **074eec9184288ebf3a83d95b090695447bb9a185d832b59fe4112f383d91ccaf**.
- DB `post_modified`/GMT는 **2026-10-24 08:01:28**, WP timezone는`+00:00`. **KST로는17:01:28**이며 DB 숫자를 한국시간으로 오독하지 않았다. 시간대 설정 자체를 바꾸지 않았다.
- 대상 Yoast indexable과 WP 캐시만 정렬했다. URL의 percent 소문자/대문자/디코딩된 경로만 범위로 삼았고 서버 설정·전역 purge·키/계정·타 도구·보호693 원문은 변경하지 않았다.
- `tests/stock-retirement.php`는60의 별도 정정 후 상태를 명시적으로 검사한다. 주식 WXR→링크1개 제거→이번 단일 WXR가 정확히 이어지는지2개 검사를 추가했으므로 이전 스코프 검사를 단순 삭제한 것이 아니다.

## 검증과 한계

- `wp eval-file tests/post-60-content.php` **49**, `... published` **59** 통과. 본문 구분·공식 링크·실제 로컬 REST 메타데이터·코드 대조·원본/보호 객체 검사. 의도한 DB/제공기관 요청 없음.
- `php tests/post-60-browser.php /home/wpadmin/.npm/_npx/9833c18b2d85bc59/node_modules/playwright` **93** 통과. 실제 일반390/1440/JS-off, 단일H1·새 제목/본문/설명·noindex·원래 Yoast noindex canonical 생략 유지. 첫390응답 FastCGI MISS, PC/JS-off HIT, edge DYNAMIC. literal curl로 percent 소문자/대문자 두 URI도200/새 본문/옛80%없음을 확인했다. cache-busting 결과로 대체하지 않았다.
- 실제 REST 글60/공개 페이지 예제200, post sitemap200/60미포함, 신규CLI4개404/백업2개403. 광고·분석·AJAX차단, 광고 상호작용/Google 계정 제출/새 기관 측정 질의 없음.
- 회귀 stock **121**(기존119+이력연속성2), 공개 표면 **72**/관련anchor241,16본문 **44** 통과.241은 관련 퇴역 링크 검사 표본이지 모든 링크·주장 검증이 아니다. 신규·수정PHP5개 lint/whitespace 검사 통과.
- 이번10개 관련 파일만 임시Git index에 담아 staged whitespace·`scripts/pre-commit-secrets-check.sh` 검사도 통과했다. 실제index는 건드리지 않았고 사용자auth/discovery는 제외했다. 커밋·push하지 않았다.
- 공개101/noindex81/sitemap13페이지+7글 유지. Google 색인 수는 새로 조회하지 않았다. 기존 stock full-surface148URI의 전수 브라우저 검사를 이번 글 하나 때문에 다시 돌렸다는 뜻도 아니다.

**현재 판단: changes required.** 이 글의 확인된 오류·배포는 정리했지만, 전체 공개 글과 고위험 조언의 사실·게시자 검수 및 대표 도구의 실제 사용자 과제는 아직 남아 있다. 다음은 남은 건강/생활 글을 근거별로 개별 검토하고, 미세먼지 측정소 비교·검색·CSV를 사용하는 실제 과제에서 혼란/완수 여부를 수집하는 일이다. 운영자 경험 글1075/1079/1092를 주제만으로 자동 삭제하거나 확인되지 않은 경험을 대필하지 않는다. 추가 글 양산·반복 색인 요청·즉시 AdSense 재신청으로 대체하지 않는다. 승인 보장이나 Google이 이 글 때문에 거절했다는 판단은 없다.
