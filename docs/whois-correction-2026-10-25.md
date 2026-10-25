# 도메인/IP671 응답 해석·조회 범위 정정

관측·적용: **2026-10-25 KST**. 먼저 공시지가770 관련10파일을 **0fbd97c19f** (`Align land-price guidance and calculator with actual supported scope`)로 커밋했다. fresh36본문/surface74/stock121/gas38/bus25/highway23/real-estate40와5PHP lint·staged whitespace/시크릿 검사 통과. 기존158격리렌더/194일반브라우저는 이전 배포 증거로 이번 커밋 때 재실행하지 않았다. 사용자auth30/0·discovery5/1, 개인백업 제외/no push.

## 실제 결함과 선택

671(`/whois/`) 원문은 도메인 구매 전 등록상태·웹사이트 소유자 정보 확인을 권했고, 폼 예시는 지원하지 않는 `naver.com`이었다. 그러나 사용하는 API는 국가 도메인(.kr·.한국) 범위다. 전체 구코드32,694bytes를 읽고 일반390px브라우저에서 다음을 재현했다.

- `kisa.or.kr`: 기존AJAX HTTP200/성공이나 등록기관·네임서버가 누락됐다. `agency`/`ns` 원문 대신 존재하지 않는 `registrar`/`nameServer`만 읽었다. 원문 종료일9999.12.31에 **D-2,912,145**를 붙였다. 원문의 특수 날짜를 그대로 두는 것과 실제 만료일로 해석하는 것은 다르다.
- `202.30.50.51`: 기존AJAX HTTP200/성공이나 ISP·기관명·범위·주소·할당일이 비어 있는 카드였다. 실제 응답에는 `korean.PI.netinfo`와`user.netinfo`가 있는데`ISP`만 읽고 존재하지 않는 필드를 사용했다.
- 미확인DNSSEC를`unsigned`로대체했고, 오류응답에원문transport/provider메시지를붙이는경로·명시적성공코드검사누락·시각없는기존캐시재사용·입력변경후오래된결과/늦게온응답표시위험·외부ipify‘내IP조회’경로가있었다. 후자의보안·race조건은코드/격리검사범위이며실제키유출이나실사용자피해가발생했다고판정하지않았다.

**API가 실제로 유효한 자료를 반환하므로 도구는 유지하고 해석·지원 범위를 정정했다.** 앞선 버스/고속도로 철회나 noindex 상태를 이유로 다른 도구를 일괄 내리지 않았다. 새계정·신청·키교체·제공기관문의·대체데이터소스는없다. 소유자 신원/위치/안전성/구매가능 판단과 불필요한 개인 연락처 수집을 확대하지 않는다.

## 1차 자료와 진단 구분

- [공공데이터포털 API 상세](https://www.data.go.kr/data/15094277/openapi.do): 현재domain_name경로/국가도메인지원/성공코드10000/agency·ns1 등필드를대조했다. 포털표시의개발10,000/이용허락범위제한없음은공개안내이며현재계정별승인·한도를인증한것이아니다.
- [KISA API 필드 안내](https://whois.kr/kor/openkey/helper.do): 국가도메인/국내할당·해외국가코드범위,netInfo/기관정보와네임서버필드를대조했다. 문서의기존직접키URL로소스를바꾸지않았다. 실제응답의`ns`배열과`PI`/`user`는이번두국내IP/두도메인수신으로따로관측했다.
- [공식 WHOIS](https://whois.kr/kor/whois/whois.jsp)의예시와[IP주소추적설명](https://whois.kr/kor/service/ipTrace.do)을대조해기관등록주소를사용자위치/신원으로표현하지않았다. 공식웹조회와사이트API의지원범위도동일하다고가정하지않았다.
- [IANA 특수IPv4목록](https://www.iana.org/assignments/iana-ipv4-special-registry)은사설·공유·시험용등구분근거다. 이도구는일부특수대역을추가제외하는운영선택을하며거절된모든주소가전세계적으로비라우팅/사설이라고주장하지않는다. 네트워크에실제접속하거나사용자를추적하지않았다.
- 초기별도진단4요청은`add_query_arg`만사용해기존키인코딩과달라403이었다. 실제운영방식의단일`rawurlencode`로다시조회하면두API모두HTTP200/10000이었다. **이403을키미등록·계정만료·도구철회의근거로사용하지않았다.** 실제키·인증URL·원문오류/연락처는기록하지않았다.

## 보존·적용 범위

- 사전SQL `nalkkul-before-whois-671-20261025.sql` **35,878,715bytes**,671 한객체WXR `whois-671-before-20261025.xml` **52,974bytes**,전체구코드 `whois-lookup-before-20261025.txt` **32,694bytes**를ignored `wp-content/ai-backups/`에600/일반GET403으로보존했다. 원문625bytes/SHA **79d2d9984f4f9d6aa2d0e3d30b88ed0c20d59756d2f65b9730aa7def4461d0b7**,원코드SHA **aba079c2f9dc7a7b686be83c3749aaafd126d9c8784d26d57156c220df0f9b76**.
- `content/pages/671-whois.php`와원상태가드deploy로**671본문/설명만변경**,제목/slug/URL/publish/noindex1/메뉴835유지. 적용 **13:20:12KST**(GMT04:20:12),새본문5,878bytes/SHA **69247953ccdb5d282453f6bc6e1d1f003fcfdb007a8ebff7263b71bf9b48fc10**. 다른publish/draft page/post/menu의제목·slug·상태·본문·전체meta snapshot대조통과. 보호693/770/774원문유지.
- `whois-lookup.php`1.1.0 + `includes/whois-view.php`/`assets/whois.js`: 원HTTPS엔드포인트/단일인코딩/4공개·인증AJAX/shortcode유지. 명시적성공·요청대상일치·필수필드/유형검사,agency/ns·국내ISP/PI/user분리·해외국가코드만표시,누락DNSSEC자료없음,원문날짜보존/만료D-day제거. 등록인/관리자이름·집주소·연락처는새응답/캐시에포함하지않는다. IP기관주소는기관필드로표시하며사용자위치가아니다.
- v2정규화캐시는정상응답/실제수신시각/schema만최대1시간보관,cache재사용때시각보존. 기존캐시·만료/미래시각·불일치대상·빈국내응답은미사용,오류를정상캐시나fallback으로저장하지않는다. 이전캐시는보존된원래TTL로만료되며전역삭제하지않았다. 제공기관원자료수정일과수신시각을구분한다.
- 국가도메인/한글IDN·공인IPv4입력검사후캐시를먼저확인한다. 새제공기관시도는서버REMOTE_ADDR해시별20회/고정1시간창,기존처럼접속마다창을연장하지않는다. 잘못된입력·정상cache재사용은소모안함. nonce403/입력400/사이트한도429/원자료조회불가422/통신·필수응답이상502로구분하고원문오류는반환하지않는다. 공개HTML과AJAX는no-store,도구페이지에만X-Accel-Expires0/DONOTCACHEPAGE,대상Yoast/WP경로정렬만수행했다. 서버설정/전역purge없음.
- 두독립label/form,Enter/aria-live/오류·로딩복구/입력수정즉시초기화/AbortController+sequence로늦은결과무시/textContent렌더/JS-off공식조회안내. 외부ipify자동조회와개인연락처표시는제거했지만사이트전체로그·쿠키가없다고하지않는다.
- 처음배포는원상태+당시runtime해시a070319b...가드로apply1회. 후속실제negative검사에서502로설계된응답을JSON으로파싱하지못했다(공개응답HTML). **당시실제HTTP상태/교체계층을기록하지않았으므로CDN단독원인으로확정하지않는다.** 완료된원자료조회실패를게이트웨이장애와분리해422JSON으로후속코드만수정했고실제전달을검증했다. 현재runtimeSHA **8b4505d1445c4808322f033c1f614d867c50d8277d19bbc1df67ce11a31bfb6d**. 최초deploy가드는당시코드/원문검사용으로보존;우회재apply/전체SQL복원금지.

## 검증과 한계

- `php tests/whois.php`: **95격리검사**,WP부팅/실제DB/API/키없음. 도메인agency/ns·PI/ISP/user/영문/목록·누락/불일치/명시성공·연락처제외·IDN/IPv4특수대역·오류/oldcache/수신시각/고정한도20·nonce·422계약검사.
- `wp eval-file tests/whois-content.php`: **48검사**,전체원본/게시일치/동일설정/메뉴/보호본문/조회범위/구개인연락처·ipify·D-day경로부재/안전렌더/다중instance고유ID. 직접제공기관요청/의도한DB쓰기없음.
- 실제서버수신 **13:18:58KST**:kisa.or.kr등록기관한국인터넷진흥원/ns3,202.30.50.51=KR/KRNIC/PI+user. **13:20:37KST**:한국인터넷진흥원.한국/ns3,223.130.195.200=ISP+user. 두건의DOM성공을모든국내기관/IDN영구가용성으로확대하지않는다. 추가1.1.1.1=AU/네트워크0,실패확인용국가도메인질의=lookup_unavailable도관측했으며전자는실제위치,후자는등록가능판정이아니다.
- `php tests/whois-browser.php <playwright-path>`: 최종 **189검사/13:25:49KST**,일반390/1440/JS-off HTTP200/**EXPIRED/DYNAMIC/no-store**에서새본문/설명/기능확인. 위4주조회는검증된v2cache를재사용했고원수신시각을그대로표시했다. 실제해외국가코드/조회불가422/unsupportedTLD400/privateIP400/oldnonce403/no-store,브라우저내부JSON·HTML502/expirednonce/잘못된응답/XSS/race·Enter복구/수신KST·ipify0·예외0·overflow0,REST/사이트맵제외/백업3개403/소스6개404통과. 고의fixture는브라우저내에서만주입해DB/APIcache에기록하지않았고광고/분석요청차단·광고상호작용없음.
- 초기168브라우저는통과했고negative확장검사의HTML실패후상태처리를고쳐189를통과했다. 원래실패를허용하거나반복일반검사를우회응답으로대체하지않았다. **남은일반캐시대기없음**. cache표시EXPIRED는Nginx관측이며purge가성공했다고해석하지않는다.
- 회귀land36/surface74(228관련본문앵커)/stock121/gas38/bus25/highway23/real-estate40,PHP7개lint/JSsyntax/whitespace통과. 공개99=50페이지+49글/noindex79/사이트맵13+7유지,Google색인수가아니다. 일반WP부팅/정상transient/cache/cron부수효과까지0이라고주장하지않는다.

## 다음

671후속은**미커밋**. 관련13파일의임시index whitespace/시크릿검사통과,실제index비어있고사용자auth30/0·discovery5/1및개인백업제외/보존. 공개서비스를정상화한것이지AdSense승인·전체도구·사람게시자검수·실사용자연구·등록인/기관정보의전체사실인증이아니다. 준비상태는 **changes required**. 다음은538환율계산기의실제출처·기준시각·환산방향·오류/캐시를개별대조한다. 별도철회된Yahoo사이드바나주식/주유소서비스를복구하지않는다. 최신인증계정증거·게시자검수·대표도구실사용과제는별도미완료이며색인요청/AdSense재신청없음.
