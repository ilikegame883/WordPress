# 색상412·글자수419·단위420 정정

커밋후속:사용자의‘일단커밋’요청으로이정정23파일과juju비교기록1파일을같은24파일커밋에포함한다.새345격리/31values/35generation/21text/121stock/74surface250anchors/47ledger/48exchange와12PHP/4JS통과,공백·시크릿검사후정확한범위만stage한다.이전일반브라우저를다시실행한것으로세지않으며아래미커밋기록은배포당시상태다.사용자변경/백업제외,push/새기능/DB변경/Google제출없음.실제커밋해시는Git기록참고.

관측·배포:2026-10-25 KST. 이전 QR/비밀번호20파일은 **e3ba9ffe56**로 커밋했다. 커밋 전35generation/21text/121stock/74surface(241anchors)/47ledger,11PHP lint/2JS syntax/공백·시크릿 통과. 이전128/51브라우저는 커밋 때 재실행하지 않았다. 사용자auth30/0·discovery5/1·개인백업은 제외했고 push하지 않았다.

이번은 기존 고정 목록의 세 도구 정정이며 새 서비스나 글 발행이 아니다. 현재 판정은 **changes required**. 테스트 수·noindex·커밋은 Google 승인 점수가 아니다.

## 바꾼 동작

- **색상412:** RGB `-1,2,3`을`#010203`으로 잘라 받아들이던 부분을 완전한 입력·범위 검사로 변경했다.6자리HEX·정수RGB0~255·쉼표HSL H0~360/S,L0~100만 지원하며 알파·CSS4전체문법은 지원하지 않는다고 명시했다. 오류 때 다른 변환칸·미리보기·배색을 비우고 복사를 막는다. RGB정수/HSL소수2자리 반올림, 고정 이름 후보의RGB거리 근사·색상환 배색일 뿐 접근성 판정이 아님을 표시했다. 복사 실패를 성공으로 표시하지 않는다.
- **최근 색상 보존:** 기존`tg_cc_palette`최대20개를 읽되 페이지를 열기만 해서는 쓰지 않는다. 유효한 입력 변경 때만 저장한다. 손상값·차단·quota오류는 원본을 지우거나 빈 배열로 덮지 않고 저장을 중단한다. 가상 새 컨텍스트로 malformed/기존문자열/타키/quota보존을 확인했고 실제 이용자 기록을 읽거나 삭제하지 않았다. 저장 위치·공용 프로필·브라우저 전체 사이트 데이터 삭제의 영향을 본문에 설명했다.
- **글자수419:** UTF-16길이를 모호하게 글자로 표시하고 surrogate쌍을6bytes로 세던 것을 코드포인트 수·TextEncoder UTF-8로 분리했다. `가 A😀`=4코드포인트/공백제외3/9bytes, `😀`=1/4bytes. 결합문자·가족이모지는 여러 코드포인트임을 설명했다. 어절·문장·문단·원고지는 단순 규칙이며 제출처의 실제 제한이 아님을 표시하고 근거 없는 최신 SNS제한 막대를 없앴다. TextEncoder가 없으면 계산불가로 표시한다. 미완성 surrogate는 TextEncoder의 대체문자 인코딩을 따르며 grapheme/원파일 크기를 인증하는 것이 아니다.
- **단위420:** 값·원본/대상단위·종류·교체 변경 때 이전 결과를 지우고 버튼/Enter로만 새 결과를 만든다. 숫자 전체·유한값·극단값·알 수 없는 단위·절대영도 미만 입력은 결과 없이 오류를 표시한다. 기존7종류를 유지하며 미국 관습컵/액량갤런·상용온스/파운드·미터톤·국제마일/노트·이진KiB계열을 명시했다. 기존1024배를KB/MB라고 표시하던 혼동은KiB/MiB로 고쳤다. 평은 기존3.305785㎡근사 계수임을 유지·공개했다. 최대유효숫자10자리/부동소수점/다른 국가 단위·밀도·거래 인증 미지원도 설명한다.

`utility-values.php`의 세 handle 필터와 shortcode 출력 필터, 공통core/3UI자산/보정CSS/2템플릿을 사용한다. 기존 shortcode callback과 ignored plugin source·기존 공통CSS는 그대로다. 색상은 원래 템플릿에 상태·JS-off안내만 붙이고 두 도구는 같은 ID의 한정 교정 템플릿을 쓴다. 원래 QR/비밀번호·417/418안전처리·보호693는 유지한다. 기존text-safety계약검사의 ‘다른handle미변경’ 대상 중 이제 의도적으로 교정한 unit/counter는 무관한예시handle로 교체했고 새31계약에서 해당 두 handle을 직접 검증한다.

## 원본·배포 경계

- 사전 개인SQL `nalkkul-before-text-unit-color-20261025.sql` **35,795,693bytes**,3개WXR `text-unit-color-before-20261025.xml` **61,658bytes**. 원본JS `color-before-20261025.txt` **11,674bytes**, `counter-before-20261025.txt` **1,950bytes**, `unit-before-20261025.txt` **4,168bytes**. 모두600/ignored/일반HTTP403.
- 원본JS SHA:color `abdf88a97d06cbd5c825a2024b0fe3b44931ebf3a774928cc87698c161676f26`,counter `275c017dc1dc1b902b9a1f239dbcfb0b8dc26eaf7fb9518c455e204a3a714317`,unit `a53464d46e7c0c6734914774f18210b5af5e158bbb180a555ff090fd1c4b0c2b`. ignored 원본은byte-identical이다.
- `scripts/deploy-utility-values-20261025.php`는WXR·원본문해시/제목/slug/상태/수정시각/메타/693를 검사하고 dry-run후 적용했다.3본문·3설명만 변경, 원래 title/URL/publish/noindex1/menu는 유지했다. 모든 다른publish/draft글·페이지·메뉴 및 전체메타 snapshot 불변. 실제 브라우저 저장소를 건드리지 않았다. 현재 상태에 재적용하거나 전체SQL을 복원하지 않는다.
- 적용 **23:39:50KST**(DB UTC14:39:50,WPtimezone그대로). 새본문4122,989bytes SHA `ca6f4a24f72efa37036144a4a132606290c15fad8241e2577952cd345adeb94f`;4192,998bytes SHA `7032fe8f3547ecf1aee17b2feb800706f53a266204c1e7874946e21ed702c1bf`;4203,668bytes SHA `596f79ba2586677acbddaefdda484b170e2bba40abb0c14ae9fa100769ad2750`.
- 대상Yoast/WP캐시만 갱신하고 세경로의 생성파일 각각2→0실제삭제(`true,false`) 확인. 세HTML만no-store/X-Accel-Expires0. 서버/전역purge나 설정변경은 없다. 아래ordinary새본문·자산으로 반영을 확인해 **캐시대기 없음**.

## 검증

- `php tests/utility-values.php`: **345격리검사**, 엄격입력·RGB/HSL/Unicode/TextEncoder부재·7종류전환/역환산·실패·경계/표시. NIST모든단위/표준구현을 독립 인증한 것은 아니다. 처음 RGB/HSL시험은 부동소수점의`-0`경계 때문에 실패했고 채널0~255 정규화로 고쳤다. HSL소수2자리의 왕복은8비트채널1단계 이내를 검사하며 정확한왕복을 약속하지 않는다.
- **114격리 렌더23:38:44KST**, **138ordinary23:40:18KST** 통과.390/1440각세페이지HTTP200/MISS/no-store/실제MU자산/1H1/가로넘침·예외0. 색상정상·잘못된전체입력·복사거절·손상/quota,이모지/결합/줄바꿈/지원부재,단위Enter/변경/교체/5다른조건/빈값·Kelvin실패. 레코드는 새컨텍스트의가상값만 사용하고 생성네트워크XHR/fetch/POST0,광고/분석/RUM은 별도 차단했다. 실제사용자과제/게시자/가용성전반 인증아니다.
- **31readonly본문/source계약**:원본문파일과일치/상태/메타·callback/의존성·versionedhandle/원본JS+개인백업/693보존. **39ordinary페이지23:40:44KST**:JS-off현재본문·REST·링크200/백업5개403/CLI5개404/가로넘침0,200/MISS/edgeDYNAMIC. 캐시버스터·DB확인만으로 통과시키지 않았다.
- 회귀35generation/21text/121stock/74surface(**250anchors**)/47ledger/48exchange 통과. 직전 QR128/51·대표미세먼지694를 이번 새 실행으로 세지 않는다. 격리 재실행과44ordinary417/418도 최종 handoff에 기록한다. 전체99일반HTTP조회는 이번에 다시 하지 않았으며 기존집합·지도는 별도 최신확인 범위만 기록한다.

## 1차 자료와 한계

[MDN TextEncoder](https://developer.mozilla.org/en-US/docs/Web/API/TextEncoder/encode)는UTF-8결과를,[String.length](https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/String/length)는UTF-16단위를설명한다.[W3C HSL](https://www.w3.org/TR/css-color-4/#hsl-color)의변환개념과대조했으나전체CSS4문법을지원하지않는다.[NIST B.8](https://www.nist.gov/pml/special-publication-811/nist-guide-si-appendix-b-conversion-factors/nist-guide-si-appendix-b8),[정의주석](https://www.nist.gov/pml/special-publication-811/nist-guide-si-footnotes),[이진접두어](https://physics.nist.gov/cuu/Units/binary.html)로기준을대조했다.미국갤런/컵계수는일관된같은계열을사용하며평은별도기존근사다. 처음짧은NIST주소2개는404여서실제B.8주소를찾아읽었다. 이작업은공인계량/법률/건강/접근성/사람게시자/Google검수를대신하지않는다.

## 다음

최종게이트: **138ordinary재실행23:46:12/39페이지23:46:30KST** 통과,114격리재실행23:41:11/44기존안전ordinary23:41:21통과.12PHP lint/4JS syntax와후속23파일임시index공백·시크릿검사통과.색상JS끝빈줄경고는제거후재검사했고실패한임시index도삭제했다.실제index는비어있고사용자auth30/0·discovery5/1은유지,개인백업은제외했다.실행중시험/남은캐시대기없음.컨텍스트는중복역사를줄여압축했고이전전체는e3ba9ffe56커밋으로보존한다.

412/419/420을한정정정기록으로옮겨 **37페이지/독립완료전4(416/417/418/594)** 로갱신한다.298현재서비스약관안내·235/254보장·727실측근거·30글책임있는검토와현재계정/게시자확인은여전히열려있다. 고정목록을마친뒤한번준비여부를판정한다. 새기능·글양산·일괄삭제·전부색인·반복Google요청을조건으로추가하지않는다. 이번후속은미커밋이며push/자동Google제출없음.
