# 주차장772 교정 — 2026-10-23

## 완료 범위와 커밋

- 앞선 충전소766 수정16개 파일을 **6b32073fe4** (`Correct EV charger source status and paginated regional lookup`)로 커밋했다. Fresh370 backend/48 content, PHP3개·JS syntax/staged whitespace/secrets 확인. 앞선141 browser/11 lint 기록은 유지하되 이번 커밋 직전 다시 실행했다고 주장하지 않는다. 인증30/0·검색엔진 문서5/1 변경은 제외했고 push하지 않았다.
- 후속은772의 검색/출처/누락값/요금 가정 계산을 실제로 교정한 것으로 **아직 미커밋**이다. 제목 `주차장 찾기`, `/parking/`, publish/noindex1 유지. 보호693/766/764와 기존 교정 본문은 보존했다. 준비 상태는 여전히 `changes required`이며 이번에 Google의 거절 이유를 인증하거나 승인을 보장하지 않았다.

## API가 아니라 공식 다운로드 저장자료를 선택한 이유

- [전국주차장정보표준데이터](https://www.data.go.kr/data/15012896/standard.do)의 실제 계약을 읽었다. 기존 임의 HTTP 두 endpoint 대신 공식 HTTPS 표준 API를 제한 조회했지만 HTTP403/코드30 `SERVICE_KEY_IS_NOT_REGISTERED_ERROR`가 반환됐다. 서비스키 없이 성공했다고 하거나, 다른 서비스 승인을 이 서비스의 승인으로 간주하거나, 키/계정 신청을 변경하지 않았다. 현 키의 표준 API 접근은 복구된 것으로 보고하지 않는다.
- 같은 공식 페이지의 공개 JSON 다운로드 버튼은 로그인·서비스키 없이 실제 자료를 제공한다. 버튼의 [다운로드 코드](https://www.data.go.kr/js/biz/mvc/std/std-download-manager.js), 공개 header `https://www.data.go.kr/download/columList.json?pk=15012896&ext=JSON`와 `/download/standard.json` 요청 형식을 확인했다. 정상 공개 다운로드 경로를 사용했으며 인증/CAPTCHA를 우회하거나 API 키를 재사용하지 않았다. 파일 기반 검색으로 전환한다는 판단을 작업 중 설명했다.
- 공개 다운로드의 전체18,939행을 받아 검증했다. 화면에 사용하는 정규화 필드가 동일한69행과 식별/주소 불명7행을 제외한 **18,863개 기록**을 색인했다.69는 원문 모든 필드의 바이트 동일성이나 동일한 실제 주차장 판정이 아니라 **표시필드 중복**이다. 관리번호와 제공 원문·요금·날짜를 보존하며 시설 전체 수를 보장하지 않는다. 주소 접두어18개는 저장자료의 구/신 명칭이지 전국 행정구역 수가 아니다.
- 지역은 입력 선택값으로 덮어쓰지 않고 도로명/지번 원문의 검증 가능한 접두어에서 추출한다. 도로명 해석이 불가능하면 유효한 지번 주소를 사용한다. 전국 모든 주차장·현장 빈자리·지리 좌표 정합성을 검증한 서비스가 아니다. 이름·주소는 선택 지역의 **내려받은 전체 기록**에서 검색하고20건씩 페이지를 나눈다. 실패를 고정 예시 장소나 빈 결과로 대체하지 않는다.
- [공공데이터 이용정책](https://www.data.go.kr/ugs/selectPortalPolicyView.do)과 출처/제공기관을 안내한다. 포털은 기관별 자료를 매월 초 병합, 기본정보 갱신은 반기로 안내한다. 파일을 다시 받은 시각과 각 행의 원자료 기준일을 구분하며 현장 정보가 그때 새로 측정됐다고 하지 않는다. 별도 운영자 검수/이용조건 최종 확인은 남아 있고 제3자 권리까지 포괄 인증하지 않는다.

## 수집·저장·실패 처리

- `includes/parking-data.php`가 공개 header/열/건수/각 다운로드 페이지 행 수와 전후 전체 건수를 확인한다. 공식 다운로드 범위50,000행을 넘으면 임의 절삭하지 않고 실패한다. 한 번에5,000행씩 받아 정리하며 공식 버튼과 같은 공개 경로/열을 쓰되 메모리용 배치 크기만 줄였다. 제공자 서버의 트랜잭션 단위 고정 snapshot까지 증명하는 것은 아니다.
- 주간 갱신은 `nalkkul_pk_weekly_refresh` 한 이벤트,604800초 간격. DISABLE_WP_CRON=false 확인, 다음 예정은 **2026-10-30 20:04:09 KST**다. WordPress 방문/서버 실행에 의존하므로 예정시각의 자동 실행 성공을 인증하지 않는다. 수집 실패 시 기존 성공 버전/내려받기 시각을 유지하고 실패 상태를 별도 저장한다.8일 경과 경고/30일 초과 검색 중단은 자체 운영 정책이다.
- 생성 JSON은 **wp-content/nalkkul-data/parking/** 아래 directory700/file600으로 저장하고 .gitignore에 제외했다. 일반 페이지 캐시와 분리해 캐시 삭제 시 검색 자료가 함께 지워지지 않도록 했다. 초기 우리 생성자료는 cache의 전용 폴더에서 guard 후 atomic rename으로 옮겼으며 다른 사용자 캐시/파일을 삭제하지 않았다. 공개 current.json 경로는404로 접근되지 않았다. 이것을 서버 규칙 변경이나 암호화라고 부르지 않는다.
- file lock으로 동시 갱신을 막고, 새 버전의 모든 지역 파일을 만든 뒤 current manifest를 atomic rename한다. 현재+이전 정상 버전 두 개를 유지하며 정해진 이름의 자체 생성 JSON 디렉터리만 정리한다. 예상 밖 파일/심볼릭 링크는 지우지 않는다. 원격 JSON을 PHP로 실행하지 않는다. 검색은 로컬 파일만 읽고 외부 요청을 만들지 않는다.
- 초기 CLI peak251,461,632bytes(~240MiB)에서 페이지별 정리/5,000행 배치로 **178,061,312bytes(~170MiB)**까지 낮췄다. 이는 현재18,939행의 CLI 관찰값이지 모든 크기/cron 환경의 메모리 보장이 아니다. 최종 실제 내려받기 **2026-10-23 20:08:27 KST**,5,000행 배치별 decoded JSON digest를 합친 source_digest `387a42e617dc2802b54e71280f0b09447d10a5c35bfd3daf2839499e84f94182`다. 원문 전체 파일의 SHA라고 표현하지 않는다.

## 요금과 화면

- parking-info.php2.0.2 +parking-view.php/parking-info.js. 하드코딩32개 장소·요금, 두 번째 출처 판정 API 호출, 자동 페이지/메뉴 생성 제거. 구분(공영/민영)과 유형, 운영요일과 요일별 시간, 주차면수와 빈자리, 원자료 기준일과 내려받기를 분리했다. 누락 요금·시간·면수·구분을 임의0/공영/24시간으로 채우지 않는다.
- 기본+반복 추가/1회 고정/명시적 전체 무료의 **단일 방문 가정** 계산이다. 원 단위 BigInt, 정수/그룹 쉼표/범위 검증, 초과 단위 올림, 0분=0원이라는 모델 가정. 불명 요금을 무료로 추정하지 않는다. 무료 회차/소급/다일/시간대/감면/주차권/일 최대는 자동 적용하지 않는다. `1일 주차권`을 시간제 요금의 최대치로 간주하지 않는다.
- 알려진 네 단위만 가정 폼으로 불러오며 누락/추가시간0이면 차단한다. 불러오기가 실제 청구액 계산/사용자 확인을 자동 실행하지 않는다. 출처 근거/방문시간/적용 범위를 확인해야 한다. 수정·체크 해제·초기화는 결과 무효화, 잘못된 값은 원래 입력 유지+해당 칸 포커스. late response 무시/HTML 실행 방지/textContent/명시적 오류/JS-off·asset 실패 비활성 폼 적용.
- 계산 금액·시간·근거는 전송/영구저장하지 않는다. 지역·구·검색어·페이지는 사이트 서버에 전달된다. 별도 검색 이력 DB는 만들지 않지만 일반 로그와 IP 해시 기반1분30조회 제한 자료는 별도로 존재할 수 있으므로 사이트 전체 ‘무저장’으로 설명하지 않았다.

## 배포와 검증

- DB 변경 전 full SQL `nalkkul-before-parking-772-20261023.sql`(38,329,831bytes) +772 WXR `parking-772-before-20261023.xml`,600/ignored/공개403. Guarded deploy script가 원래 본문/정체성/noindex/보호693과 실제 manifest를 확인해772 본문·설명/대상 Yoast/WP 캐시만 정렬했다. 본문 source `content/pages/772-parking.php`, SHA **07333185f33a23f14a470eced2b860e00b7fdace81dbe1cf57949771ee1f8952**, modifiedGMT **2026-10-23 11:04:09**. 일반 URL200/MISS/새 widget+asset/no-store/oneH1/noindex 확인. 전체 캐시·서버 설정 변경 없음.
- **57** 독립 backend(합성 다운로드·메모리 option·임시 테스트 디렉터리만), **1,569** 계산 검사/756 독립 interval-stepping 경우, **62** 배포 본문 검사, **169** 실제 일반 공개390/1440/JS-off/asset 실패 브라우저 검증 통과. 실제 서울 종로구32건(20+12), 부산 중구26건(20+6)을 먼저 조회하고 이후 실패/빈 결과/불명/노후/동시응답/가정 입력은 브라우저 전용 합성 fixture로 검증했다. fixture를 운영 자료에 넣지 않았다. 실제 사용자/현장 검증과 다르다. 광고/분석/RUM 차단, 광고 상호작용 없음.
- PHP CLI 테스트: `php tests/parking.php`, `php tests/parking-calculator.php`. 배포: `wp eval-file tests/parking-content.php`. 브라우저: `php tests/parking-browser.php /home/wpadmin/.npm/_npx/9833c18b2d85bc59/node_modules/playwright`. 갱신 운영 명령: `wp eval-file scripts/refresh-parking-data.php` (전체 공개 파일 수집이므로 불필요한 반복 실행 금지).
- 회귀: public-surface67/관련 body anchors244개(특정6개 퇴역 경로 검사), EV370/48 통과. EV content의772 옛 hash guard가 처음 의도된772 교정에 반응해 실패했으므로 검증한 새772 hash로 한 항목만 갱신했고 다른 보호 hash는 그대로 검사했다. 실패를 숨기거나 보호 검사를 삭제하지 않았다.
- 옛 실시간 주차 결함 기대값은6b32073fe4에 보존하고 transport-tools-browser-audit.php는 퇴역 안내만 출력한다(수용 통과 수가 아님). 고정7e569 PHP 역사 진단30/2는 남긴다.12 PHP lint/JS syntax/scoped staged whitespace/secrets 검사를 통과했다. 새 PHP 소스/CLI 파일 공개404, 자료 manifest404/백업403, sitemap14pages+7posts=21와106published/85noindex 유지. Noindex는 비공개나 AdSense 심사 제외가 아니다.
- 후속 작업은 미커밋. 인증/검색엔진 문서 사용자 변경 제외, 보호693 및 기존 교정 유지. 운영자/원자료·요금 해석 검수와 실제 사용자 과제, 다음 자연 예약 갱신은 별도 남아 있다. 다음은764 주유소의 임의 가격/주소·지역 타입 오류와 서비스별 계약/키/이용조건 확인이다. GSC/AdSense 요청·키/코어/서버/전체 캐시/계정 신청/push는 하지 않았다.
