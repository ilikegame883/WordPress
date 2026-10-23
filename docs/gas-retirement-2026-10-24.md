# 주유소 서비스 공개 중단 — 2026-10-24

## 결정과 적용

운영자는 ‘이메일을 보낼 정도로 이용 조건이 불확실하다면 서비스를 내리거나 해당 항목을 삭제하는 등 조치해야 한다’고 지시했다. **문의·복구 대기 대신 해당 서비스만 철회**하는 방향으로 적용했다. 공개 가격 결과의 임의 생성/오류와 이용 조건 미확인이 남아 있는 상태에서 서비스 노출을 유지하지 않는다. 이는 상업적 이용의 법적 금지나 이 페이지가 AdSense 거절 원인이라고 확정한 판단이 아니다. 다른 도구의 일괄 삭제도 아니다.

- WordPress764 `/gas-price/`를 publish→**draft**로 전환. 제목/slug/원 본문/기존 noindex1 보존. 적용 수정 GMT `2026-10-23 15:46:46`(KST24일00:46:46). 본문 SHA256 `50301bda3e3c53c6fc8d3a4b5998df02c4b437da99a52325e1283f6bb861f7f5` 그대로다. noindex만 추가한 것이 아니라 공개 게시를 중단했다.
- 메뉴821을 draft로 전환. 원 제목/URL/메뉴15/부모797 보존; 하위 항목0개를 미리 확인했다. 다른 메뉴 항목은 변경하지 않았다.
- 글1092(제주항공 유아 동반 후기)의 주유소 추천 `<li>` **1개만 삭제**. 글은 publish 유지하고 본래 경험담을 재작성하지 않았다. 본문 SHA `b0d26382554a29938d3d2c623301c7c3724268dfedd491e2ec920165efb45d30`→`92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f`. 수정 GMT15:46:47.
- `gas-station.php`를2.0.0 종료 처리 코드로 교체. 외부 유가 호출, 공통 키 참조, 캐시 조회, 임의 가격/상호/주소 생성, 비교 UI/JS 제거. 예전 `nalkkul_gas_avg`/`nalkkul_gas_low10` 요청은 로그인 여부와 관계없이 가격 없이 **HTTP410/service_retired/no-store**. 오래된 브라우저 HTML에서도 공급자 호출을 재개하지 않는다. 예전 shortcode는 정적인 종료 안내만 반환하며 공개 게시물의 잔여 embed는0개다.
- `seo-schema.php`의764 도구 선언 제거. `adsense-review-link-sanitizer.php`에서 해당 경로를 빼, 링크를 `#adsense-review`로 감추는 방식에 의존하지 않는다. 기존 홈페이지/허브에 이 도구 카드가 없었음을 확인하고 다른 항목은 유지했다.
- 공개 post/page105개(54페이지/51글), noindex84개. 이전106/85에서 대상 페이지 하나만 제외. 보호693 및766/772/740/780 본문/게시 상태는 보존했다. 다른 서비스의 출처/기능 검수가 완료됐다는 뜻은 아니다.

오피넷 계정·API 키·서버 설정은 변경하지 않았고 메일도 전송하지 않았다. 기존 미연결 contract helper는 미연결 상태로 보존한다. 운영자가 나중에 명시적으로 복구를 요청하지 않는 한 새 API 연동/문의 workflow를 재개하지 않는다. 공개 중단 자체에 제공기관 답변이나 재인증이 필요한 것은 아니다.

## 백업과 배포 범위

DB 변경 전에 `wp-content/ai-backups/` 아래 생성한 파일은 모두600/Git ignore/일반 공개GET403이다.

- `nalkkul-before-gas-retirement-764-20261024.sql` — 전체 DB38,344,409bytes
- `gas-764-menu-821-before-20261024.xml` — 대상 페이지/메뉴 WXR55,151bytes
- `gas-link-1092-before-20261024.xml` — 수정 전 글 WXR69,964bytes
- `gas-station-before-retirement-20261024.txt` — 교체 전 PHP 원본의 비실행 텍스트; SHA `3311d22260378c8d94e0f674ff76d4d762a9460fe35583085ba1cabb39f9ac27`

`scripts/retire-gas-764-20261024.php`는 기본dry-run. 백업 권한/원본 PHP archive hash/764·821·1092 원상태·본문 hash/메뉴 metadata·자식/보호693/정확히1개 삭제 결과 hash/종료 runtime을 검사한 뒤 `apply`로3개 객체만 변경했다. 이 상태에서는 원본 상태 가드 때문에 재실행되지 않는다.764/1092 Yoast 및 해당 WP 페이지 캐시를 갱신했다. 서비스명 prefix의 transient 정리 대상은 실제0개였다. 무관한 API 캐시/키를 지우지 않았다. 서버 캐시 설정/전역 purge/특수 Googlebot 응답은 사용하지 않았다.

기존 `indexnow-trigger.php`의 게시 상태 변경 자동 훅은 이 사이트의 기존 동작이며764 철회 시 자동 알림을 시도할 수 있다. 이번에 새 자동 알림을 구현하거나 수동 Google/Search Console/AdSense 요청을 실행하지 않았다. 자동 훅의 제공기관 수신 성공은 검증하지 않았다. 향후 원복은 새 운영자 요청 후 대상 객체만 검토하며, 전체 SQL을 무작정 덮어써 다른 변경을 되돌리면 안 된다.

## 실제 외부 확인과 테스트

- 일반 익명 `/gas-price/`, `/?page_id=764`, `/?p=764`, `/gas-price/embed/`: **404**, 원 UI/데모·추천 링크 없음. 관계없는 홈페이지로 리다이렉트하지 않는다.
- 기존 두 조회 AJAX를 nonce 없이 또는 오래된 브라우저 nonce로 실제 익명 POST: **410**, success=false, data에는 code/message만 있고 prices/stations/demo 없음, no-store. 실제 관리자 로그인 세션은 테스트하지 않았으며 양쪽 hook의 동일한 종료 처리는 격리 검증했다.
- 실제390/1440 화면에서 홈페이지/도구 허브/글1092는200이며 해당 페이지·메뉴 링크 없음. JS-off에서도 서버 측404/허브 정상 확인. 광고/분석/RUM 차단, 광고 상호작용 없음. 보조 정상 조회제어는 실행하지 않았다.
- REST 단일ID는 비공개 응답, slug 목록은 `[]`; page-sitemap과사이트feed에서 gas 항목 없음. 이 URL은 기존 noindex 때문에 sitemap에서 이미 빠져 있었으며 이번에 처음 sitemap에서 지웠다고 주장하지 않는다. 전기차/주차장/보호 주식 페이지의200 응답도 확인했다(전체 기능 재인증은 아님).
- **주의: `/gas-price/feed/`까지404라고 말하지 않는다.** 일반 접속은200/HIT의715byte 유효 RSS였고 item0개, 원 본문/조회 UI/공급자 데이터 없음. 초기 브라우저 테스트의 ‘모든 보조 경로가404여야 한다’는 기대가 여기서 실패했다. 서비스 화면/가격 응답을 허용한 것이 아니라, 이 빈 댓글feed를 별도 XML·0item·본문 비노출로 검사하도록 바로잡았다. 서버 설정을 바꾸거나 전역 캐시를 지워 숨기지 않았다.
- `php tests/gas-retirement.php`: **61** 격리 종료 처리 검증, 공급자 호출0/운영 쓰기0. 실제 인증/라이선스 검증은 아니다.
- `wp eval-file tests/gas-retirement-content.php`: **36** DB 상태/본문/링크·메뉴/종료 runtime/보호 객체/백업 검증.
- `php tests/gas-retirement-browser.php /home/wpadmin/.npm/_npx/9833c18b2d85bc59/node_modules/playwright`: **84** 실제 익명 모바일/PC/JS-off/API/REST/XML 확인 통과.
- 회귀: public-surface **68**(7개 철회 경로 대상243개 본문 anchor 확인, 모든 목적지 인증은 아님), eight-tool **30**, parking-content **62**, EV-content **48**, offline gas-contract **486** 통과. 후자의 출력은 이제 publicPluginUnchanged가 아니라 offlineModuleConnected=false로 정확히 표시한다.
- 새 script/test와 종료 plugin의 직접 PHP 접근404, 백업4개GET403. PHP lint/whitespace/시크릿 검사 통과. 운영자 요청으로 종료 코드·테스트·관련 평가 기록15개 파일을 이번 커밋 범위로 한정했다. 기존 사용자 auth30/0·discovery5/1 변경은 보존하고 제외한다. DB 배포를 다시 실행하거나 push하지 않는다.

## 다음 단계

주유소 관련 항목은 **공개 중단 완료/복구 요청 없음**으로 추적한다. ‘메일을 보내야 다음 사이트 작업이 가능하다’는 이전 흐름은 폐기했다. 남은 공개 도구의 실제 기능/출처/표시 정확성과 운영자·실사용자 검수를 이어 간다. 현재 전체 사이트 준비 상태는 `changes required`이며, 이 하나의 철회가 색인이나 AdSense 승인을 보장하지 않는다.
