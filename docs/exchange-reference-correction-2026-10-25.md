# 환율538 — 출처 없는 고정값을 ECB 기준 참고환율로 정정

관측·적용: **2026-10-25 KST**. 먼저671 WHOIS 관련13파일을 **5574674a80** (`Correct WHOIS response mapping, provenance and failure handling`)로 커밋했다. fresh95격리/48본문/land36/surface74/stock121/gas38/bus25/highway23/real-estate40와7PHP lint·JSsyntax·staged whitespace/시크릿 검사 통과. 기존189브라우저는 이전 배포 증거로 커밋 때 재실행하지 않았다. 사용자auth30/0·discovery5/1과개인백업제외/no push.

## 발견·선택

538(`/exchange-calculator/`) 본문은 실시간 환율이라고 안내했지만 실제 등록된shortcode는 로컬`thisgun-tools`의출처/기준일없는10개고정값(KRW/USD/EUR/JPY/CNY/GBP/THB/VND/PHP/TWD)을계산했다. 제공기관/API호출·시각·캐시가없었다. 원본문은중복H1과근거없는현재엔화수준·수수료율·우대율·여행지/환전시점조언도포함했다.

변경전일반390px브라우저는HTTP200/MISS/H1두개,USD100→KRW135,000이었다. `100garbage`도100으로받아같은결과를보였고,200으로수정해도재계산전이전결과가남았다. 모든고정값이모든시점에틀렸다거나Google의거절원인이이페이지였다는판정은아니다.

**도구를유지하되공식출처가있는‘기준환율참고계산기’로지원범위를정정했다.** 무료공개ECB자료의날짜·기준값을정확히인용하고교차환산은사이트계산으로구분한다. 실시간시장가/은행견적을새로약속하지않는다. VND·TWD는이원자료에없어제외하고KRW/USD/EUR/JPY/CNY/GBP/THB/PHP8개만지원한다. Yahoo위젯/주식/주유소철회를복구한것이아니며키·계정·제공기관문의·가입은없다.

## 확인한1차자료·출처조건

- [ECB 기준환율안내](https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html): EUR기준값,통상영업일16:00CET전후/TARGET휴일제외갱신,정보참고용/거래목적비권고와지원통화를대조했다. 실시간가격이나실제환전/현찰/카드금액으로표현하지않는다.
- [ECB 이용·저작권조건](https://www.ecb.europa.eu/services/using-our-site/disclaimer/html/index.en.html): 공개정보의정확한인용·ECB출처표시·가공사실명시·상업사이트링크의비프레임표시조건을확인했다. 페이지에무료원자료링크/출처·자체교차환산사실·비제휴/거래비권고를표시했다. 개별계약/AdSense적격성/전문법률판정을받았다는뜻은아니다. 자료판매/구독/ECB로고·명의사용도추가하지않았다.
- [공식일별XML](https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml)은web도구의XML콘텐츠형식미지원으로직접읽지못했지만,서버의실제HTTPSGET에서HTTP200/1,547bytes/2026-10-23자료를읽었다. 직접확인한원문은USD1.1193/KRW1482.46/JPY175.51등EUR당단위이며VND/TWD는없었다. 첫보조SimpleXML진단의통화수1/빈속성은진단코드의namespace속성읽기문제로원자료의통화누락으로해석하지않았다. 배포코드는DOMnamespace/속성검사로필수7통화와정의상EUR1을확인한다.

## 백업·정확한변경범위

- 사전SQL `nalkkul-before-exchange-538-20261025.sql` **35,896,002bytes**,538한객체WXR `exchange-538-before-20261025.xml` **56,395bytes**,구플러그인/템플릿/JS전체텍스트 **2,850/3,529/3,898bytes**를ignored `wp-content/ai-backups/`에600/일반GET403으로보존했다. 원본문SHA **eb266d3cb6b456bdc5e4c65085032408a548c2348e2e599918883654a6136880**.
- 원코드SHA:플러그인 **244f2a2cecc698841d3b099e56f8361539e22056635f3ac731ff5c568837b5db**/템플릿 **076a1f8ac02df29d088de734debd863360386b04c54cffb00ba6e298753fe059**/JS **113de56d6eed118e0ba228d7175394b4a176c62aa111701c7c3ef493ae304155**. 최종상태에서세기존파일모두원해시와같다. 개발초기에변경한코드는검사된자체수정분임을확인하고apply_patch로원본을복원한후MU구조로옮겼다. ignored플러그인디렉터리를강제추가하거나다른계산기의등록/자산버전을바꾸지않았다.
- `content/pages/538-exchange.php`와원상태가드스크립트로**538본문/설명만변경**했다. 제목/slug/URL/publish/noindex1/메뉴804유지,적용 **17:06:12KST**(GMT08:06:12). 새본문5,102bytes/SHA **d63d4e6682ba15ad994a47d96dc40c540fbdeeb0f1746a1164d8ec0a9ab346a1**. 다른publish/draft post/page/menu의제목·slug·상태·본문·전체meta snapshot대조통과,보호693/671/770원문유지.
- 현재runtime는MU `exchange-reference.php`/`includes/exchange-reference-view.php`/`assets/exchange-reference.js`. 기존플러그인의plugins_loaded10등록후30에서**이shortcode하나만**교체하며,신규JS는파일mtime버전으로별도enqueue한다. 최초본문배포후코드배치를MU로정리했으며본문을다시적용하지않았다. deploy가드는최종runtime/원본legacy해시·원본문조건으로정렬했다. 원상태가드를우회해재apply하거나전체SQL을후속편집위에복원하지않는다.

## 실제지원·계산·시각·실패

- 고정HTTPSXML/12초timeout/redirect0/256KiB상한/DOM+LIBXML_NONET,DTD·entity거부/단일기준일/달력날짜/미래·7일초과거부/중복통화/양수·유한값/필수통화검사. EUR1은기준통화정의이며실제원문환율인것처럼새가격을만든것이아니다. 7일은본도구의사용제한이지ECB의공표주기·장애기준/Google대기기간이아니다.
- 검증성공의schema1/EUR기준값/기준일/실제서버수신시각만최대1시간캐시한다. 읽을때시각을바꾸지않고미래/만료/누락캐시를미사용한다. 오류후최대5분재요청백오프,실패/오래된자료를고정값·0값·이전성공fallback으로대체하지않는다. 자료기준일과수신KST·cache/live표시를별도노출한다.
- 계산식은`amount / EUR당입력통화단위 × EUR당변환통화단위`. JPY도1엔단위. 중간반올림없음/표시최대소수6자리/작은양수는`< 0.000001`/안전표시범위밖거부. 잘못된접미사·만원·지수·쉼표·음수/0·소수자리/상한입력을거부하고입력/통화변경시이전결과를지운다. 바꾸기버튼은통화만교환/금액유지,명시재계산. 수신1시간이경과하면기존결과를지우고재확인전계산금지한다.
- 새AJAX는환율자료만전송하며금액/선택통화는보내거나저장하지않는다. nonce403/자료실패503·안전한문구,브라우저는비JSON/네트워크오류도고정안내로처리한다. 사이트전체접속로그/쿠키가없다는주장은아니다. 공개HTML과AJAXno-store,이shortcode페이지에만X-Accel-Expires0/DONOTCACHEPAGE,대상Yoast/WP경로정렬. 서버설정/전역purge/cron/수익화·계정·색인설정변경없음.

## 검증

- `php tests/exchange-reference.php`: **55격리서버검사**,실제DB/API없음. XML/namespace/중복·누락·음수·미래·7일·DTD·캐시/수신시각·오류/백오프·nonce·no-fallback계약.
- `php tests/exchange-reference-math.php`: **114격리산술검사**,가상기준값/숫자입력·64통화방향/역산·JPY단위·미래/만료/누락/잘못된기준값·표시/overflow. 거래가격·모든사용자정산정밀도인증이아니다.
- `wp eval-file tests/exchange-reference-content.php`: **48검사**,원문/코드백업·새본문/메타·동일설정/메뉴/보호본문/기존3플러그인파일동일·단일shortcode교체·다중고유ID. 직접제공기관요청/의도한DB쓰기없음.
- 실제ECB서버수신 **17:01:39KST**,기준일**2026-10-23**. USD100→KRW **132,445.278299**,JPY100→KRW **844.658424**(소수6자리표시),당시원문값의산술대조이지현재은행매입·매도견적이아니다. 주말에이전영업일기준일이표시되는것을‘실시간’으로바꾸지않았다.
- `php tests/exchange-reference-browser.php <playwright-path>`: **최종338검사/17:14:22KST**,일반390/1440/JS-off **HTTP200/EXPIRED/DYNAMIC/no-store**에서최종MU본문·설명·자산/고정JS미로드확인. 실제원수신시각을유지한cache재사용/8통화/5방향·각7행/입력후결과삭제/invalid·키보드·바꾸기/서버로금액전송0. 내부fixture는JSON실패/HTML502/누락/미래/만료/0값/열린화면1시간경과·복구이고브라우저에만주입했다. 실제badnonce403/REST/지도제외/관련URL/백업5개403/소스8개404도통과했다. 임시Node검사는CLI가드PHP로옮겨독립JS시험파일은제거·일반404확인. 광고/분석차단·광고상호작용/환전거래없음.
- 초기검사는테스트가본문에없는‘ECB가’라는정확문구를기대해실패했으며실제‘유럽중앙은행(ECB)이’로고쳤다. 334검사는임시legacy배치,336은MU중간확인이며,최종338이현재배포증거다. 구캐시허용/우회쿼리로대체하지않았다. **남은일반캐시대기없음**. EXPIRED는관측캐시표시이지purge성공/기대TTL의주장이아니다.
- 회귀stock121/surface74(230관련본문앵커)/whois48/land36/gas38/bus25/highway23/real-estate40,다른산술salary83/loan205/retirement164/annualleave189통과. 후자의기존모델회귀이지현행세법/노무전체재검토가아니다. PHP8개lint/JSsyntax/whitespace확인. 공개99=50페이지+49글/noindex79/사이트맵13+7유지,Google색인수가아니다.

## 다음

이번538후속은**미커밋**. 관련14파일의임시index whitespace/시크릿검사통과,실제index비어있고사용자auth30/0·discovery5/1및개인백업제외/보존. 기존3플러그인원해시와일반사이트맵13+7도마지막에재확인했다. 사이트준비상태는 **changes required**이며테스트수·새공개원자료·noindex가승인조건이아니다. 최신계정제한·사람게시자검수·대표도구실사용자과제는별도미완료다. 다음은844가계부/지출추적기의저장위치·백업/내보내기·데이터손실/개인정보안내와실제동작을개별대조한다. 사용자기록을삭제하거나실제거래를만들지않는다. 철회서비스복구/반복색인요청/AdSense재신청/제공기관문의는하지않았다.
