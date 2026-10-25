# 844 가계부 — 저장 무결성·백업·안내 정정

관측·적용: 2026-10-25 KST. 먼저 환율538의 14개 관련 파일을 **999f7db9f7**로 커밋했다. 새 검증은 서버55/산술114/본문48, stock121/surface74(230 anchors)/WHOIS48/land36/gas38/bus25/highway23/realestate40, PHP8개 lint/JS syntax/staged whitespace/secrets다. 이전338 브라우저는 배포 당시 증거이며 이번 커밋에서 재실행한 것으로 쓰지 않는다. 사용자 `custom-auth.php`30/0, `search-engine-discovery.md`5/1 및 개인 백업은 제외했고 push하지 않았다. 아래844 후속은 **미커밋**이다.

## 발견과 조치

| 실제 결함 | 선택한 수정 | 완료 확인 방법 |
| --- | --- | --- |
| 본문은 ‘회원가입 후 저장’, 자동 분류·카테고리별 예산을 약속하지만 실제로는 브라우저 수기 입력·월 전체 예산이다. | 계정/기기 동기화·서버 백업 없음, 직접 분류·선택 월 예산으로 안내를 맞춤. | 일반 페이지와 REST가 같은 안내를 표시하는지 확인. |
| 빈390px 브라우저에서 `-1.5oops`가 `15`로 바뀌어 저장됐다. | 원 단위 정수·올바른 천 단위 쉼표만 허용. 잘못된 입력은 바꾸거나 저장하지 않음. | 음수/소수/지수/문자/잘못된 쉼표/범위 초과의 기록 불변 검사. |
| 메모가 innerHTML에 직접 들어간다. 가상 `<img>`의 로컬 무해 표식이1이 됐고 DOM 이미지1개를 관측했다. | 거래·고정 항목·분류를 HTML escape. 범주 집계는 null-prototype map. | 새/구버전 메모·분류를 문자로 표시하며 표식 실행0. 실제 사용자 기록을 읽거나 공격한 것은 아님. |
| 저장 자료의 JSON 오류를 빈 객체로 치환, 저장 실패 처리 없음. | 엄격한 전체 구조 검증, 오류 상태에서는 쓰기/빈 가계부 표시 중지. 원본 문자열 구조 파일 보관 경로 제공. | 손상/알 수 없는 버전/접근 거부/용량 실패 후 원문·기존 자료 불변. |
| CSV는 거래만 있고 복원 기능이 없는데 ‘백업’으로만 소개됐다. 수식 모양 메모도 그대로 출력. | 전체 거래/예산/고정 설정 JSON 다운로드·미리보기·취소·확인 후 전체 복원. CSV는 열람용, 셀 quoting·위험 접두 문자 보호와 한계 안내. | 실제 다운로드 파일의 모든 그룹 대조 및 초기화 후 같은 JSON 복원. 형식·중복ID·버전·2MiB 검증 실패/취소는 저장하지 않음. |
| 다른 월에도 예산 기본값을 바꾸고 고정지출 재적용은 중복 기록. 연간 거래 건수는 모든 연도를 셈. 합계는 만 원 단위 반올림 표시. | 선택 월 예산만 변경, 0은 상속 예산도 명시적으로 해제. 고정 항목 수동·중복 방지, 선택 연도 건수, 원 단위 합계. 잔액률을 실제 저축률/은행 잔고로 부르지 않음. | 두 연도·구버전 예산/고정 설정·반복 적용·수입0·가상 합계 검산. |

## 저장 형식과 개인정보 범위

- 기존 `tg_expense_data`, `tg_expense_budget`, `tg_expense_fixed`는 읽을 때 변경하지 않는다. 첫 정상 사용자 쓰기 때만 검증한 세 그룹을 `tg_expense_state_v2` 한 키로 저장한다. 기존 문자열은 보관하므로 개별 삭제/JSON 복원이 구버전 원본도 지운다는 주장을 하지 않는다. 전체 초기화만 두 번 확인 후 현재 가계부와 세 구버전 키를 정리하며 다른 사이트 설정은 유지한다.
- JSON 복원은 모든 월·예산·고정 설정 **교체**이며 병합이 아니다. 현재 자료 보관 확인과 최종 확인이 필요하고, 미리보기 후 다른 저장이 있으면 그 미리보기를 취소한다. 파일은 브라우저 내부에서 처리하며 업로드하지 않는다.
- 원본 구조 파일은 손상/미지원 자료의 문자열 보관용이지 자동 복원 JSON이 아니다. 원본을 빈 데이터로 고치거나 알 수 없는 기존 자료를 자동 삭제하지 않는다.
- 새 저장을 한 키로 처리하고 Web Locks로 최신 탭끼리 직렬화한다. 저장 전 원문 fingerprint도 대조하며 다른 탭의 storage 변경은 표시/쓰기를 멈춘다. 미지원 브라우저는 읽기·내보내기만 허용한다. 구버전 열린 탭까지 제어한다고 주장하지 않으며 닫도록 안내한다.
- 저장/복원 2MiB, 거래20,000건, 고정 설정2,000건, 거래 금액1원~1조 원, 안전 정수 합계 한도는 이 도구의 검증 범위다. Google 기준이 아니다. 범위 밖 기존 자료는 자동 삭제하지 않는다. JSON/CSV/원본 구조 파일은 암호화되지 않으며 공용 프로필·민감정보·시크릿 창 종료/브라우저 데이터 삭제 위험을 안내한다. ‘개인정보 걱정 없음’ 같은 보장은 제거했다.
- 이 도구의 기록 전송 코드가 없다는 제한된 사실과 사이트 전체 쿠키/접속 로그는 구분한다. 은행 연동·실제 자동이체·세무/금융 판단은 제공하지 않는다. 무관한 저축 비율/실제 절약액 조언은 삭제했다.

기술 근거: [WHATWG Web Storage](https://html.spec.whatwg.org/multipage/webstorage.html)에서 origin별 저장, 쓰기 실패 및 탭 간 잠금 부재를 확인했다. [MDN localStorage](https://developer.mozilla.org/en-US/docs/Web/API/Window/localStorage)와 [저장 한도/제거](https://developer.mozilla.org/en-US/docs/Web/API/Storage_API/Storage_quotas_and_eviction_criteria)도 읽었다. [OWASP CSV Injection](https://community.owasp.org/attacks/CSV_Injection)은 quote/접두 문자와 스프레드시트별·재저장 후 한계를 설명한다. 개별 스프레드시트 모든 버전의 수식 실행 방지나 법적 개인정보 적합성 인증은 아니다. 처음 시도한 별도 CSV cheat-sheet URL은 도구에서 접근되지 않아 근거로 쓰지 않았고, 실제 접근 가능한 OWASP 원문을 사용했다.

## 백업·적용 범위

- 적용 전 `wp-content/ai-backups/`의 SQL **35,730,506 bytes**,844 WXR **53,082 bytes**, 원 MU 모듈 **59,610 bytes**를 생성. 세 파일 모두600/ignored/일반HTTP403 확인. 이름은 `nalkkul-before-expense-844-20261025.sql`, `expense-844-before-20261025.xml`, `expense-tracker-before-844-20261025.txt`.
- 원본문653bytes SHA `83ba1f80442e8a029f40f02231dc030decf3289b63b90f81e8e07d732890e7e5`, 원 MU SHA `cfdb9031faa6f5cd41c19ccac47ba38256b51f3cf5adbd3ee001c942c247a9c3` 보존. 실제 브라우저 사용자 기록은 수집·변경·삭제하지 않았다. 시험은 새 독립 컨텍스트의 가상 기록뿐이다.
- `scripts/deploy-expense-844-20261025.php` dry-run 후 한 번 apply.844 **본문+설명만** 수정, 제목·URL·publish/noindex1·기존 메뉴 유지. 다른 publish/draft 글/페이지/메뉴의 본문·제목·slug·status·전체 메타 snapshot 일치, 보호693 원본 보존.
- 새본문 **5,539 bytes**, SHA `c2aaf3e5196ebf0cac705f6a05c723f8e10ae884c3438e5901ccbd9491c6c426`. WP timezone+00:00 그대로이며 post_modified/GMT **12:48:23UTC=21:48:23KST**. 새 MU1.1.0은 기존 UI/분석을 유지하고 JS를 versioned assets로 분리, 해당 페이지 HTML만 no-store. 원본 백업 위에 전체 SQL을 복원하거나 완료된 배포를 원상태 가드 우회로 재실행하지 않는다.

## 검증과 일반 캐시 상태

- `php tests/expense-tracker.php`: **106** 격리 검증. 실제 DB/네트워크/개인 금융 기록 없이 구조·정수·달력·구버전 읽기/보존·단일 쓰기·용량 실패·동시 수정 충돌·JSON 완전 roundtrip·CSV·escaping을 확인.
- `wp eval-file tests/expense-tracker-content.php`: **47** readonly 본문/실제 callback/라벨/의존성·버전/전송 코드 부재/원본·보호 페이지 대조. 최초 exact-phrase 검사가 본문의 ‘자동 삭제하지’를 ‘자동 초기화하지’로 기대해 실패한 것을 실제 문구로 고쳤다.
- `php tests/expense-tracker-browser.php <playwright-path> isolated`: 최종 **178**, **21:54:03KST**. WP 렌더 fixture를 새 브라우저 context에서만 제공.390/1440·실제 다운로드/복원·잘못된 JSON/중복/큰 파일/취소·quota/탭충돌·정상/손상 구버전·미지원 버전/저장 거부/잠금 미지원·키보드·JS-off·전송0·예외0·overflow0. 이는 일반 캐시 배포 증거가 아니다. 초기 연간 건수 검사는 innerText 줄바꿈을 포함하지 않은 기대 문자열 때문에 실패했고 해당 값 노드를 직접 비교하도록 정정했다.
- **초기 일반 캐시 실패(아래22:08:56 최종 게이트로 종료):** 최초 Unicode/대문자 percent URI 브라우저는 구HTML에 새 status 노드가 없어 실패. 소문자 경로만 purge하면 충분하지 않았고 uppercase WordPress 생성 파일2개도 확인했다. `prune_super_cache(...,true,true)`는 삭제 대신 `.needs-rebuild`로 바꾸어2→2였으며 이를 성공한 삭제로 보지 않았다. 같은844 경로에 `true,false`를 적용해 **2→0**을 확인, guarded deploy의 이후 경로 처리도 대·소문자/실제 삭제로 수정. 서버설정·전역/서버 purge는 하지 않았다.
- **21:51경** 소문자 일반 GET는200/EXPIRED/no-store/현재본문·자산인 반면 Unicode→대문자 URI는200/HIT/구본문이었다. 따라서 하나의 경로/DB/예상 TTL만으로 배포 완료를 선언하지 않는다. 최종 일반390/1440·JS-off/REST/XML/링크/백업·CLI 검사를 남겨 둔다. 광고·분석은 시험에서 차단, 광고 클릭/노출 생성·은행/서버 거래·Google/AdSense 조작 없음.
- 새 회귀: exchange48/stock121/surface74(**233 anchors**)/WHOIS48/land36/gas38/bus25/highway23/realestate40. 테스트 수는 독창성·유용성·사람 게시자 검수·Google 색인/승인을 인증하지 않는다.

### 21:59:49KST 소문자 일반 경로 확인

`php tests/expense-tracker-browser.php <playwright-path> lowercase` **205검사 통과**. 소문자 percent URI의 일반390/1440 모두200/**EXPIRED/DYNAMIC/no-store**, 현재 본문·메타, 실제 JSON/CSV 다운로드·전체 복원, 입력/실패/구버전/충돌과 JS-off·REST/XML/관련 링크·백업403/CLI404까지 확인했다. 새 브라우저 프로필의 가상 자료만 사용했다. 공개99=50페이지+49글/noindex79 유지, Google 색인 수가 아니다.

최초 소문자 일반 검사는 기록 처리 중 POST/XHR 1건을 잡아 실패했다. 추가 관측으로 **`/cdn-cgi/rum`의 페이지 성능 측정 시도이며 이미 route에서 abort되는 요청**임을 확인했다. 기록·백업 내용이 전송된 요청은 아니었다. 이후 runner는 이미 차단하는 광고/분석/RUM 요청을 따로 센다(최종 각 viewport2건); 차단되지 않은 POST/XHR/fetch가 생기면 계속 실패한다. 알 수 없는 요청을 무시하거나 전체 사이트에 분석 기능이 없다고 주장하는 변경은 아니다. 현재 UI 자체에는 fetch/XHR/beacon 코드가 없다.

이 결과는 **Unicode/대문자 URI의 구HTML 캐시 문제를 닫지 않는다**. 마지막 확인21:58경 대문자 GET는 여전히200/HIT/구본문이었다. 남은 캐시를 확인할 때 DB재apply, 임의 query-bust, 전역/서버purge 또는 예상 TTL 경과만으로 성공 처리하지 않는다. 일반 default 경로를 같은 브라우저 검사로 재확인하는 것이 다음 작업이다.

**22:04:35KST 새 runner로 isolated 181검사 통과.** 실제 차단 요청의 별도 계수와 ‘미리보기 후 새 기록 저장 시 기존 복원 동의 취소/새 자료 보존’ 검사를 추가해 재실행했다. 일반 소문자205는21:59의 검사 범위이며 새3개 검사를 당시 수행한 것으로 소급하지 않는다. PHP6개 lint/JS2개 syntax/whitespace, 실제13파일 임시 index의 whitespace/secrets도 통과했고 실제 index는 비어 있다. 기존 ignored 환율 플러그인3파일 원해시도 유지된다.

### 22:08:56KST 최종 기본 경로 게이트 완료

일반 Unicode→대문자 percent 경로를 query-bust 없이 관측하던 중 **22:08:08KST HTTP200/EXPIRED/새본문**을 실제로 확인했다. 그 다음 `php tests/expense-tracker-browser.php <playwright-path>` 전체를 실행해 **208검사 통과/22:08:56KST**.390/1440 모두200/EXPIRED/DYNAMIC/no-store, JS-off 안내·현재 메타·실제 가상 거래/파일 다운로드/복원·실패/구버전/동시 수정·복원 동의 무효화·REST/XML/관련 링크·백업/CLI 보호까지 확인했다. 광고/분석/RUM은 차단(각 viewport 관측2건)하고 가계부 상호작용 중 비차단 POST/XHR/fetch0, 예외0/가로 넘침0이었다. 소문자205와 격리181은 각각 다른 앞선 검사 범위다.

이는 예상 TTL이나 DB 일치를 성공으로 바꾼 것이 아니라 **실제 일반 캐시 응답과 전체 재시험**으로 초기 실패를 종료한 것이다. 이 캐시 대기를 재시작하지 않는다. 공개99/50페이지49글/noindex79, 사이트맵13+7 유지. Coverage는844의 제한된 기능 정정 기록을 더해32/독립완료전9로 옮긴다. 은행/실제 계정 잔고·개인정보법·게시자 검수·실제 이용자·AdSense 인증이 아니다.

준비 상태는 **changes required**. 지금 자동 AdSense 재신청/반복 색인 요청은 하지 않는다. 다음은410 QR 생성기의 입력 처리·실제 다운로드·개인정보 안내를 개별 대조한다. 계정 최신 제한/사람 게시자 검수/대표 도구의 실제 이용자 과제는 별도 미완료다.844 후속13파일은 미커밋이고 사용자auth/discovery/privatebackups는 제외한다.
