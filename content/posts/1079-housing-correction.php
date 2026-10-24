<?php
/** Exact-source edit: preserve the author's historical experience, distinguish dated policy guidance. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
return static function ( $original ) {
    if ( ! is_string( $original ) || hash( 'sha256', $original ) !== '65b382efa79d2a8ad126b2eff53db9a07846038355c0c287c7276982a65e67b2' ) { throw new RuntimeException( 'Original1079 changed.' ); }
    $section = static function ( $start, $end ) use ( $original ) {
        if ( substr_count( $original, $start ) !== 1 || substr_count( $original, $end ) !== 1 ) { throw new RuntimeException( 'Ambiguous original section.' ); }
        $from = strpos( $original, $start ); $to = strpos( $original, $end, $from );
        if ( $to === false ) { throw new RuntimeException( 'Original section order changed.' ); }
        return substr( $original, $from, $to - $from );
    };
    $intro = strstr( $original, '<!-- wp:separator -->', true );
    $conditions = $section( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">저의 신청 조건</h2>", "<!-- wp:paragraph -->\n<p>\"무주택 + 서울 거주 + 출산\"" );
    $timeline = $section( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">신청 → 승인 → 수령 타임라인</h2>", "<!-- wp:paragraph -->\n<p>신청에서 실제 지급까지" );
    $gallery = $section( '<!-- wp:gallery {"linkTo":"none"} -->', '<!-- /wp:gallery -->' ) . '<!-- /wp:gallery -->';
    $receipt = $section( "<!-- wp:paragraph -->\n<p>위 스크린샷이", "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">신청 시 체크할 점</h2>" );
    // Correct the temporal referent, not the author's reported dates or received months.
    if ( substr_count( $receipt, '신청 시점 전월(11월)' ) !== 1 ) { throw new RuntimeException( 'Expected one mistaken temporal reference.' ); }
    $receipt = str_replace( '신청 시점 전월(11월)', '지급 직전월(11월)', $receipt );
    $closing = substr( $original, strpos( $original, "<!-- wp:paragraph -->\n<p>제 경험이 다른 부모님들께" ) );
    $notice = <<<'HTML'
<!-- wp:paragraph -->
<p id="nalkkul-housing-1079-correction"><strong>2026년 10월 24일 정정:</strong> 이 글의 경험 부분은 2025년 신청·수령 기록입니다. 당시 개인 기록과 사진은 보존하고, 단순한 세 가지 조건만으로 자격이 된다는 설명, 소득 기준 범위, 일반적인 심사 기간·소급 보장 표현을 고쳤습니다. 아래 2026년 안내는 확인일 기준의 별도 요약이며, 작성자의 계정·입금 내역이나 현재 신청 자격을 새로 검증한 것은 아닙니다.</p>
<!-- /wp:paragraph -->
HTML;
    $policy = <<<'HTML'
<!-- wp:heading -->
<h2 class="wp-block-heading">2025년 경험과 2026년 신청조건을 나누어 보세요</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>서울 거주·출산·무주택만으로 자격이 확정되지는 않습니다. 소득, 가구와 주소, 임차주택, 다른 주거지원 이용 여부 등도 확인해야 합니다. 아래는 두 모집의 차이를 읽기 위한 일부 기준이며, 전체 자격을 판정하는 표가 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-housing-policy-periods"><thead><tr><th>확인할 항목</th><th>2025년 하반기 모집</th><th>2026년 하반기 모집</th></tr></thead><tbody><tr><td>접수 기간</td><td>2025.08.01~10.31</td><td>2026.07.01~12.31</td></tr><tr><td>소득 기준</td><td>기준 중위소득 180% 이하</td><td>기준 중위소득 180% 이하</td></tr><tr><td>전세보증금 기준</td><td>3억 원 이하</td><td>5억 원 이하</td></tr><tr><td>월세 주택 기준</td><td>보증금을 월세로 환산한 금액과 월세의 합계 130만 원 이하</td><td>같은 합계 기준 229만 원 이하</td></tr><tr><td>주택 면적</td><td>전용 85㎡ 이하</td><td>전용 85㎡ 이하</td></tr></tbody></table></figure>
<!-- /wp:table -->

<!-- wp:paragraph -->
<p>근거: 서울시 공고 제2025-2338호와 제2026-1974호. 월세 기준은 월 임대료만 비교하는 것이 아니며, 보증금 환산과 절사 방식도 해당 공고를 확인해야 합니다. 소득의 원 단위 기준·산정 자료 역시 연도와 가구원 수에 따라 확인해야 하므로, “맞벌이라도 대부분 해당”이라고 단정하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>기본 지원은 실제로 낸 전세·임차보증금 대출이자 또는 월세에 대해 월 최대 30만 원, 2년간 최대 720만 원입니다. 대출 원금이나 모든 종류의 대출이자가 대상이라는 뜻은 아닙니다. 다른 주거지원·공공임대 거주 여부와 세부 예외도 해당 모집공고에서 확인해야 합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">기존 글에 기록된 개인 사례</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>이하 신청 조건·날짜·사진은 기존 글의 개인 기록입니다. 한 가구의 기록을 다른 신청자의 자격이나 처리 기간으로 일반화하지 않습니다. 아래 표의 2025년 날짜를 현재 모집 일정으로 읽지 마세요.</p>
<!-- /wp:paragraph -->
HTML;
    $timeline_note = <<<'HTML'
<!-- wp:paragraph -->
<p>위 표의 신청일부터 지급일까지 걸린 시간은 이 글에 기록된 개인 사례일 뿐, 통상 3~5개월 걸린다는 통계가 아닙니다. 2025년 하반기 공고는 출생월부터 지급 직전월인 11월까지 증빙 가능한 지출을 대상으로 안내했습니다. 따라서 아래 문장의 “신청 시점 전월(11월)”은 “지급 직전월(11월)”로 바로잡았습니다. 기록된 7~11월과 신청·승인·수령 날짜 자체를 바꾼 것은 아닙니다.</p>
<!-- /wp:paragraph -->
HTML;
    $next = <<<'HTML'
<!-- wp:heading -->
<h2 class="wp-block-heading">현재 신청을 검토할 때 확인할 순서</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li>본인의 출산·입양일과 접수 회차를 확인하세요. 2026년 하반기 출산 가구는 출산 후 1년 이내 신청 요건이 있으므로 모집 종료일만 보고 본인의 신청기한을 판단하면 안 됩니다. 입양 가구는 신청일 기준 아동의 출생 후 48개월 이하 여부 등 별도 조건을 공고에서 확인하세요.</li><li>공식 모집공고에서 가구·소득·주소·주택·중복지원 요건과 제출서류를 확인하세요. 예전 후기의 서류 목록을 그대로 쓰지 말고, 해당 회차의 발급 시점·필수/해당 시 제출 구분을 따르세요.</li><li>신청, 자격심사, 지출증빙, 지급은 별도 단계입니다. 2026년 하반기 공고의 일정은 2027년 1월 결과 발표, 1~2월 증빙, 2월 지급 예정입니다. 일정이 확정 입금일을 보장하는 것은 아닙니다.</li></ol>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>2026년 공고는 6개월분씩 4회에 나누는 사후 지급 방식입니다. 개인 사례의 5개월분 수령을 현재 모든 가구의 소급 범위로 적용하지 않습니다. 다른 출산 지원의 수급 가능성이나 동시 신청 가능 여부도 이 글에서 일괄 보장하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">확인한 공식 공고와 신청 경로</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><li><a href="https://seoul.childcare.go.kr/ccef/community/common/DownloadBoardFile.jsp?ATCHMNFLSEQ=1&amp;BBSGB=47&amp;BID=208824">서울시 공고 제2025-2338호 PDF</a> — 2025년 하반기 신청·지급 기준을 읽는 자료입니다. 종료된 모집입니다.</li><li><a href="https://www.seoul.go.kr/news/news_notice.do?nttNo=460743">서울시 공고 제2026-1974호</a> — 2026년 하반기 모집공고·첨부서류·일정을 확인하는 곳입니다.</li><li><a href="https://umppa.seoul.go.kr/hmpg/sprt/bzin/bzmgComtDetail.do?biz_mng_no=197DA8F773AAE8DCE063A6022162FF67">탄생육아 몽땅정보통 사업 안내</a> — 현재 사업 소개·신청 경로입니다. 기존 기록의 ‘몽땅정보만능키’와 구분해 현재 이름을 적었습니다.</li></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>공식 자료 확인일은 2026년 10월 24일입니다. 조건 변경·개별 자격·지급 일정은 해당 기관의 최신 공고와 개별 통지를 우선 확인하세요. 이 사이트는 신청을 접수하거나 심사 결과를 정하는 기관이 아닙니다.</p>
<!-- /wp:paragraph -->
HTML;
    return $notice . "\n\n" . $intro . $policy . "\n\n" . $conditions . $timeline . $timeline_note . "\n\n" . $gallery . "\n\n" . $receipt . $next . "\n\n" . $closing;
};
