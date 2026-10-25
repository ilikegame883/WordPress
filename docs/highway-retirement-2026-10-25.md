# 고속도로 도구768 개별 공개 중단

관측·적용: **2026-10-25 KST**. 먼저 버스674/825 정리15파일을 **d2af05f17c** (`Withdraw unavailable bus search and close legacy requests`)로 커밋했다. fresh bus33/25, public-surface73, stock121, gas38, holiday65/26, PHP10개 lint·staged whitespace/시크릿 검사를 통과했다. 이전35HTTP/45브라우저/147URI 검사는 버스 배포 증거로, 이번 커밋에서 재실행한 것은 아니다. 사용자 auth30/0·discovery5/1과 개인 백업은 제외했고 push하지 않았다.

## 실제 발견과 선택

768(`/highway/`)은 **‘한국도로공사 실시간 도로정보 API의 공식 데이터를 사용’**하고 소요시간·정체·사고 정보를 제공한다고 소개했다. 그러나 전체 운영 코드를 읽으면 API 호출 없이 출처·기준일 없는 **7개 고속도로/25개 구간의 고정 거리·차종별 금액**을 검색하는 기능뿐이다.

변경 전 일반 모바일 브라우저에서 전체 검색25행, 경부고속도로 검색8행을 확인했다. HTTP200/성공이었고 실제 표 행 수도 같았다. 응답 필드는 고속도로·출발·도착·거리·4종류 금액과 형식화 금액뿐이며, 약속한 소요시간·정체·사고 항목은 없었다. 브라우저의 직접 제공기관 요청도0이었다. 백엔드 함수는 고정 배열만 읽는다는 코드 대조와 일치했다. 이 점검은 실제 요금의 정확성 인증이 아니다.

할인 시간·비율·자동 적용, 통행료 차종 범주, 혼잡 회피 시간대와 휴게소 추천에도 별도 근거·관측일이 없었다. 일부 공식 페이지를 조회하려 했지만 [도로공사](https://www.ex.co.kr), [로드플러스](https://www.roadplus.co.kr), [하이패스](https://www.hipass.co.kr) 홈페이지는 web도구에서 timeout/오류였고, 기존 `road.re.kr` 링크도 확인하지 못했다. 검색으로 확인한 [로드플러스 예상 소요시간 화면](https://www.roadplus.co.kr/forecast/predict/selectPredictView.do)은 별도 서비스이며 이 사이트의 실제 API 연결을 증명하지 않는다. 제3자 블로그의 요율을 공식 검증으로 대신하지 않았다.

**현재 근거 없는 요금표를 공식 실시간 도구로 계속 제공할 수 없다고 판단해, 이 페이지와 연결 메뉴만 원본 보존/초안으로 전환했다.** 금액25개가 전부 틀렸다거나 작성자가 의도적으로 조작했다는 판정은 아니다. 버스 API 거절이나 가스·주식의 개별 결정을 다른 도구의 일괄 철회 이유로 사용하지 않았다. 새 통행료 API 신청·키 교체·메일·가격 추정식·별도 예산 계산기 신설은 하지 않았다. 이미 있는 차량 계산기 등 다른 도구는 유지했다.

## 보존과 변경 범위

- 사전 SQL `nalkkul-before-highway-768-20261025.sql` **35,865,217bytes**, 768/메뉴823 두 객체 WXR `highway-768-before-20261025.xml` **55,070bytes**, 전체 기존 코드 `highway-traffic-before-20261025.txt` **27,192bytes**. 모두 ignored `wp-content/ai-backups/`에600/일반GET403으로 보존했다.
- 원문 **435bytes**, SHA **254d1dbc01aa08b6dc1e500bbe9511d746eb46140e304f1433dd84a8d7c648b2**, 원본 코드 SHA **276ad6ac75e22ba0e4c211f728b255a0ea7f6e8df75cea3d0f001b720a5d4f72** 보존. 기존 고정표와 설명은 백업/Git에 남으며 현재 도구의 데이터로 사용하지 않는다.
- 768/사용자정의 메뉴823의 **publish→draft만 변경**했다. 제목·slug·본문·전체 객체 메타를 유지했다. 메뉴 URL `https://nalkkul.com/highway/`도 원설정에 보존했다. 수정GMT768=02:01:23,823=02:01:24, 즉 **11:01:23~24KST**다.
- `highway-traffic.php`2.0.0은 기존 `nalkkul_hw_search`의 공개/인증 요청에 **410/실패/고정 중단 문구/no-store**만 반환한다. 오래된 nonce·입력에 관계없이 요금/거리·원문 오류·인증값을 보내지 않으며, 구 rate counter/cache/provider 호출도 하지 않는다. shortcode는 중단 문구만 반환한다.
- 이전 고정표·검색 함수와 `init` 페이지/메뉴 자동 생성 함수를 로드하지 않는다. `nalkkul_hw_page_created='1'` 옵션은 그대로 유지했다. 이 플래그를 바꾸거나 페이지/메뉴를 재생성하지 않는다.
- 기본 dry-run 스크립트가 원문/원본 코드 해시·WXR·백업600/403·참조 객체·보호693을 검사했다. apply1회 후 다른 publish/draft 객체와 전체 해당 메타 snapshot을 대조했다. 새 페이지나 새 메뉴는 만들지 않았다. 보호693/674/655/660 등의 본문·상태는 유지했다.
- 768 Yoast/WP 경로와 해당 메뉴 객체 캐시만 정렬했고, 서버 설정·전역purge는 없다. 실제 일반 응답의 반영은 아래에서 따로 확인한다. 전체 SQL을 후속 편집 위에 복원하거나 원상태 가드를 우회해 재apply하지 않는다.

## 검증

- `php tests/highway-retirement.php`: **21격리검사**. 두 기존 hook의 nonce누락/오래된nonce/비정상입력 모두410/고정payload, 구캐시/카운터/provider 시도0, shortcode무동작, 고정표/자동생성 함수 미로드. 실제 DB/API/키를 사용하지 않는다.
- `wp eval-file tests/highway-retirement-content.php`: **23검사**. 두 객체의 원문·현재draft·메타·백업·only410 hook·자동생성차단/옵션유지·공개참조/메뉴/임베드부재·다른 본문/보호693 유지. 직접 제공기관 요청/의도한 DB쓰기 없음.
- `php tests/highway-retirement-browser.php <playwright-path>`: **45검사 통과**. 홈/허브200·highway404,390/1440/JS-off·구링크/폼/조회요청0·예외0. 홈/허브EXPIRED/MISS→HIT·edgeDYNAMIC, highway404. 광고/분석 차단, 실제 사용자 연구나 광고 클릭이 아니다.
- `wp eval-file tests/highway-retirement-http.php full-surface`: **23highway HTTP + 35공통bus/route 검사 통과**. 실제 old 검색410/no-store/no가격, 직접URL/ID/embed/CLI404, REST401/`rest_forbidden`/초안내용없음, 백업403, sitemap제외. 현재 **99객체/146개일반literalURI**(한글percentcase포함)는145HTTP200/1기존profile로그인302, 구highway/bus링크·폼0/통신실패0이었다. 우회쿼리·DB일치·기대TTL로 대체하지 않았고 남은 캐시 대기는 없다. 이는 링크/폼 위생 범위이며 타 도구 기능 전체의 인증이 아니다.
- 기존 inventory 검사4파일은 현재99/79와768draft/원noindex 보존 확인으로 갱신했다. public-surface는13철회대상으로 확대해 **74**검사, stock121/gas38/bus25를 통과했다. 기존 성공 조건을 지워 통과시킨 것이 아니다. 수정 PHP11개 lint도 통과했다.

현재 공개 **99=50페이지+49글/noindex79**이며, 768은 이미noindex여서 사이트맵13페이지+7글은 동일하다. 이 수치는 Google 색인 수·승인 점수·최소 페이지 요건이 아니다. 공개 수 감소 자체를 사용자 가치로 주장하지 않는다. 기술 검사와 AI 정리는 사람 게시자 검수·원요금 사실 인증·실제 이용자 과제·Google의 심사 판단을 대신하지 않는다. 일반 WP부팅/캐시/cron 부수효과까지0이라고 주장하지 않는다.

## 다음

마무리 시 관련16파일의 임시index whitespace·시크릿 검사를 통과했다. 실제index는 비어 있고, 사용자 auth30/0·discovery5/1 및 개인백업은 제외했다. 실행 중 검사나 캐시 대기는 없다.

이번768/823 후속은 **미커밋**, 준비상태는 **changes required**. 복구는 별도 요청과 확인 가능한 요금/교통 원자료·지원 조건·시각·오류 처리 및 정상 사용자 과제 검증이 선행되어야 한다. 일반적인 커밋/다음 요청으로 자동 복구하거나 API 신청을 시작하지 않는다. 다음 개별 점검은770공시지가의 실제 자료·주소 조건·기준연도다. 최신 계정 증거·사람 게시자 검수·대표 도구 실사용자 과제는 별도 미완료이며, 색인 요청/AdSense재신청/보호693변경은 하지 않았다.
