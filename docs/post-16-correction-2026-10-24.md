# Search Console 안내 글16 정정 — 2026-10-24 KST

후속: 글16 수정9개 파일은 **b5d141d29e**로 커밋했다. 직전44/69/19/36/30 검사,4PHP lint/staged whitespace·시크릿 검사 통과; 이전71브라우저는 커밋 직전에 다시 실행하지 않았다. 사용자 auth/discovery 변경 제외/no push. 아래 ‘미커밋’은 최초 적용 당시 상태이며 이 기록이 우선한다.

## 선행 커밋

이전1069 공개 중단 작업11개 파일을 **0f8cb504c7** (`Withdraw misleading legacy air-quality article`)로 커밋했다. 커밋 직전 editorial19/surface69/gas36/parking62/EV48/eight-tool30/air77,6PHP lint 및 staged whitespace·시크릿 검사가 통과했다. 이전71 브라우저 검사를 커밋 직전에 다시 실행하지는 않았다. 사용자 `custom-auth.php`30/0·`search-engine-discovery.md`5/1 변경 제외/no push. 아래 글16 작업은 커밋 이후의 별도 후속이며 아직 커밋하지 않았다.

## 확인한 결함과 선택

기존 공개 글16 `/google-search-console-setup/`에는 Search Console 등록이 수익화에 필수라는 단정, 사이트맵 제출 후 모든 글 크롤링이 시작된다는 설명, 글을 발행할 때마다 색인을 요청하면 빨리 등록된다는 약속이 있었다. URL 접두어 범위는 ‘입력한 URL만’으로 지나치게 좁게 설명했고, 인증 방법도 도메인/DNS와 URL 접두어/HTML 태그를 충분히 구분하지 않았다.

다른 글을 추가하거나 숨기기보다 **이 글의 목적·제목·주소·publish·기존 noindex1을 유지**하고 본문/설명만 정정했다. 사이트의 실제 운영 점검 예시를 넣되 Google 계정 상태를 확인한 것처럼 쓰지 않았다.

- 도메인 속성의 DNS 확인과 URL 접두어의 프로토콜·호스트·경로 범위 및 방법별 인증을 구분했다. Site Kit 설치만으로 확인 완료라고 단정하지 않는다.
- 직접 Yoast 주소 `https://nalkkul.com/sitemap_index.xml`을 안내한다. 이번 공개 점검에서200/XML sitemapindex, `/sitemap.xml`은301→직접 주소였다. 이것은 Search Console에서 제출·정상 처리·연결됨을 확인한 결과가 아니다.
- 저장된 검사/실제 테스트/사용자 선언 canonical/Google 선택 canonical/사이트맵·참조 페이지를 분리한다. 보고서 시각과 현재 수정본을 비교하고, 실시간 통과나 발견 경로를 최종 색인 결과와 혼동하지 않도록 했다.
- 실제10월24일 서울40행의24:00 파서 결함과 수정을 사례로 넣었다. 표시 오류 수정은 색인 제외 원인 확정이나 Google의 수정본 수집 증거가 아니라고 명시했다.
- 반복 요청으로 속도가 보장된다는 주장을 제거하고, 필요한 재크롤링 요청과 이 사이트의 ‘실질적 변경·새 진단 근거를 먼저 확인’ 원칙을 구분했다. Google의 요구 횟수·기다려야 할 기간으로 소개하지 않는다.
- Search Console 소유권 확인·검색 색인·AdSense 심사를 별개로 설명했다. 현재 계정 상태나 승인 효과를 만들어내지 않았다.

## 대조한 공식 자료

2026-10-24 다시 읽은1차 자료다. 정책 문구의 복사나 승인 공식을 만든 것이 아니라 각 주장 범위를 대조했다.

- [Search Console 소개](https://support.google.com/webmasters/answer/9128668?hl=ko): 등록하지 않아도 검색에 포함될 수 있고 보고서는 검색 상태 관찰·문제 해결용이다.
- [소유권 확인](https://support.google.com/webmasters/answer/9008080?hl=ko): 속성과 인증 방법별 요건. 도메인 속성은DNS 확인이 필요하다.
- [사이트맵 개요](https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview?hl=ko): 발견을 돕지만 모든 항목의 크롤링·색인을 보장하지 않는다.
- [URL 검사](https://support.google.com/webmasters/answer/9012289?hl=ko): 저장된 버전과 현재 테스트, 실시간 테스트의 한계, 표준 URL·발견 정보 의미.
- [재크롤링 요청](https://developers.google.com/search/docs/crawling-indexing/ask-google-to-recrawl?hl=ko): 요청이 포함을 보장하지 않고 같은 URL을 반복 요청해도 빨라지지 않는다.
- [AdSense 자격](https://support.google.com/adsense/answer/9724?hl=ko): 콘텐츠·정책 요건은 별도다. 색인 숫자를 승인 기준으로 추가하지 않았다.

Site Kit의 별도 설정 문서는 이번 웹 도구에서 열리지 않았으므로 그 내용을 확인한 것으로 쓰지 않았다. Google 소유권 확인 도움말의 조건부 플러그인 안내만 근거로 사용했다. 어떤 계정 연결/권한 변경도 실행하지 않았다.

## 배포와 보존

- 원문SHA `266441b2c9e3c4314f74d3fc408eda61b06cf126bbe6f12b48a459e7f667b699` → 수정본문SHA **`fd66733c6325b28425a39780dc0a466858b46854d44a265ff645c436e065c975`**.
- 원제목 `Google Search Console 등록 및 사이트맵 제출 방법`, slug `google-search-console-setup`, publish/noindex1 유지. 수정GMT2026-10-23 22:59:34(KST24일07:59:34). 메타 설명만 새 주장에 맞춰 갱신했다.
- DB 변경 전 전체SQL `wp-content/ai-backups/nalkkul-before-post-16-20261024.sql`38,380,415bytes와 대상WXR `post-16-before-20261024.xml`9,868bytes.600/Git ignore/실제 일반GET403. WXR의 대상ID/원문 hash 일치까지 검사했다.
- 소스 `content/posts/016-search-console.php`, 기본dry-run인 `scripts/deploy-post-16-20261024.php`를 사용했다. 원문·상태·메타/백업/보호 객체 가드 통과 후1개 객체에만 apply. 대상 Yoast indexable와WP 페이지 캐시를 정렬했으며 전역·서버 캐시 purge/서버 설정/인증 정보는 건드리지 않았다. 기존 게시 수정 훅의 자동 IndexNow 알림 수신 성공은 확인하지 않았다.
- GSC 실제 검사·색인 요청·사이트맵 제출·AdSense 신청을 실행하지 않았다. 보호693/미세먼지654/737/행동요령1188 원문과1069·764의draft 상태 유지. 사용자 두 파일 변경 보존.

## 검증과 범위

- `wp eval-file tests/post-16-content.php`:31개 초안 artifact 검사, `... published`:**44**개 실제 저장 내용·메타·WXR·보호 객체 검사 통과. 외부 API/Google 계정 호출·의도적DB 쓰기 없음.
- `php tests/post-16-browser.php /home/wpadmin/.npm/_npx/9833c18b2d85bc59/node_modules/playwright`:**71** 실제 일반390/1440/JS-off/ID/REST/sitemap 확인 통과. 세 일반 접속 모두200/HIT/새 본문·설명·기존 단일H1·noindex/follow, ID진입은원래 permalink로 연결. REST 단일 글도 수정본이며 sitemap에서는 계속 제외됐다. 관련 허브/about200. 광고·분석 차단/광고 상호작용·외부 정책 링크 클릭 없음.
- **초기 검사는 canonical 태그를 잘못 기대하여30초 후 실패했다.** 설치된 Yoast `src/presenters/canonical-presenter.php`의 `Canonical_Presenter::get()`는 noindex에서빈값을 반환한다. 실제 응답의 noindex/follow·새 설명·두 표를 확인하고 이 의도적 생략을 검사하도록 기대값을 바로잡았다. noindex를 제거하거나Yoast 코드를 수정해 통과시키지 않았다. 이 noindex 안내 글과 색인 허용 도구의 canonical 검사는 다른 조건이다.
- 회귀 surface69/8철회경로 대상241개 관련anchor, air-post-retirement19/241anchor, gas36, eight-tool30 통과. 기존 기대값을 약화하거나 다른 콘텐츠를 변경하지 않았다. 원래237에서4개 유효한same-site 링크가 늘었다는 뜻이며 모든241개 목적지를 인증했다는 뜻은 아니다.
- 신규 소스/script/test4개 PHP lint, 직접 HTTP404, diff whitespace 검사 통과. 공개104개/noindex83개라는 상태는 바뀌지 않는다. 이 검사는 Google의 현재 색인 수나 AdSense 준비도 판정이 아니다.

다음은 남은 고위험·출처 불명확한 과거 사례의 개별 사실 검토다.1068의 가격/전망을 먼저1차 자료와 대조하되 숫자가 허위라고 미리 결론 내리지 않으며 보호693은 구조 변경하지 않는다. 게시자/실사용자 검수와 계정의 실제 검토 제한 확인은 별개로 남아 있다. 현재 전체 준비 상태는 **changes required**다.
