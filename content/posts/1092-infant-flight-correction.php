<?php
/** Preserve original travel experience; correct current guidance without inventing a trip or booking. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
return static function ( $original ) {
    if ( ! is_string( $original ) || hash( 'sha256', $original ) !== '92a5255945927415a8a679233e3fc2e71d223225d0e1b315539ce0261b3ada3f' ) { throw new RuntimeException( 'Original1092 changed.' ); }
    $section = static function ( $start, $end ) use ( $original ) {
        if ( substr_count( $original, $start ) !== 1 || substr_count( $original, $end ) !== 1 ) { throw new RuntimeException( 'Ambiguous original section.' ); }
        $from = strpos( $original, $start ); $to = strpos( $original, $end, $from );
        if ( $to === false ) { throw new RuntimeException( 'Original section order changed.' ); }
        return substr( $original, $from, $to - $from );
    };
    $intro = strstr( $original, '<!-- wp:separator -->', true );
    $experience = $section( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">3. 실제 후기 — 김해 ↔ 제주 왕복 탑승기</h2>", "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">4. 유아 동반, 좌석 부가서비스를 꼭 사야 할까?</h2>" );
    if ( hash( 'sha256', $experience ) !== '534902fce61a784fda7b067d32e1ca614f4cc0e727cf642ef8b7d7a8234f7be4' ) { throw new RuntimeException( 'Original flight experience boundary changed.' ); }
    // Match complete unique paragraphs rather than retyping first-person testimony.
    $original_paragraph = static function ( $beginning ) use ( $original ) {
        $start = "<!-- wp:paragraph -->\n<p>" . $beginning;
        if ( substr_count( $original, $start ) !== 1 ) { throw new RuntimeException( 'Expected one original paragraph.' ); }
        $from = strpos( $original, $start ); $end = "</p>\n<!-- /wp:paragraph -->"; $to = strpos( $original, $end, $from );
        if ( $to === false ) { throw new RuntimeException( 'Unterminated original paragraph.' ); }
        return substr( $original, $from, $to + strlen( $end ) - $from );
    };
    $document_record = $original_paragraph( '저는 아이 이름이 올라가 있는' );
    $pdf_record = $original_paragraph( '저는 만약을 대비해' );
    $pdf_suffix = ' 요즘은 종이로 뽑아가지 않아도 정부24 앱에서 전자 문서로 발급받으면 QR 확인이 가능해서 편하더라고요. 다만 현장 직원 재량에 따라 종이 사본을 요구할 수도 있으니, <strong>프린트 1부 챙겨가는 게 가장 안전</strong>합니다.';
    if ( substr_count( $pdf_record, $pdf_suffix ) !== 1 ) { throw new RuntimeException( 'Expected one unsupported document generalization.' ); }
    $pdf_record = str_replace( $pdf_suffix, '', $pdf_record );
    $mobile_start = $original_paragraph( '출발 24시간 전부터' );
    $mobile_group = $section( '<!-- wp:group {"style":', '<!-- /wp:group -->' ) . '<!-- /wp:group -->';
    $mobile_record = $original_paragraph( '딸의 보호자로 등록된' );
    $mobile_reason = ' 유아 동반 승객은 비상구 좌석이나 앞쪽 줄 같은 특정 좌석 배정이 필요해서 항공사가 수동으로 관리하기 때문이라고 하네요.';
    if ( substr_count( $mobile_record, $mobile_reason ) !== 1 ) { throw new RuntimeException( 'Expected one unsupported check-in explanation.' ); }
    $mobile_record = str_replace( $mobile_reason, '', $mobile_record );
    $closing = $original_paragraph( '아이와 함께하는 첫 비행' );
    $notice = <<<'HTML'
<!-- wp:paragraph -->
<p id="nalkkul-infant-1092-correction"><strong>2026년 10월 24일 정정:</strong> 김해↔제주 탑승 경험은 기존 기록으로 보존하고, 잘못 적은 국내선 유아 운임과 서류·좌석·수하물·도구 기능의 일반 안내를 고쳤습니다. 아래 공식 안내는 확인일 기준이며, 한 번 받은 좌석 배정이 모든 항공편의 보장이 되는 것은 아닙니다. 이번 정정에서 작성자의 예약·탑승·서류 인정 여부를 새로 확인한 것은 아닙니다.</p>
<!-- /wp:paragraph -->
HTML;
    $guidance = <<<'HTML'
<!-- wp:heading -->
<h2 class="wp-block-heading">현재 국내선 안내와 개인 경험을 구분해 읽기</h2>
<!-- /wp:heading -->

<!-- wp:table -->
<figure class="wp-block-table"><table id="nalkkul-infant-domestic-guide"><thead><tr><th>항목</th><th>확인한 안내와 주의할 차이</th></tr></thead><tbody><tr><td>나이·운임</td><td>만 2세 미만 유아의 국내선 탑승 기준은 생후 7일 이상. 좌석을 쓰지 않고 보호자가 안고 타는 유아의 국내선 운임은 무료입니다(성인 1명당 유아 1명). 국제선의 성인 운임 10%와 혼동하지 마세요.</td></tr><tr><td>별도 좌석</td><td>유아용 좌석이 기본 제공되는 것은 아닙니다. 별도 좌석을 쓰려면 소아 요금 예약과 적합한 기내용 안전의자 등 조건을 확인해야 합니다.</td></tr><tr><td>서류</td><td>아이의 생년월일을 확인할 수 있는 주민등록등본·출생증명서·여권 등 공식 안내의 서류를 준비합니다. 가족관계증명서만 유일한 필수 서류라고 단정하지 않습니다.</td></tr><tr><td>모바일 탑승권</td><td>유아와 예약 시 보호자로 지정된 승객은 발급 제한 대상입니다. 발급이 제한되면 공항 카운터에서 수속합니다. 모든 동행 성인에게 같은 제한이 적용된다고 일반화하지 않습니다.</td></tr><tr><td>좌석·수하물</td><td>인접 좌석·특정 열·수하물 품목별 무료 허용 여부는 예약과 운송 조건을 따로 확인합니다. 비상구 좌석은 유아 동반 고객의 이용 제한 대상입니다.</td></tr></tbody></table></figure>
<!-- /wp:table -->

<!-- wp:paragraph -->
<p>위 안내는 제주항공 국내선을 중심으로 읽은 요약입니다. 국제선의 연령·여권·입국서류·운임 조건까지 같은 것으로 적용하지 않습니다. 전체 운송 조건과 본인의 예약 안내가 우선입니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">서류 발급처와 당시 준비 기록</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>가족관계증명서 온라인 발급은 <a href="https://efamily.scourt.go.kr/index.jsp">대한민국 법원 전자가족관계등록시스템</a>에서 확인할 수 있습니다. 주민등록등본과 가족관계증명서를 모두 정부24에서 같은 방식으로 발급하는 것처럼 설명한 기존 문장을 정정했습니다. 발급 경로와 공항에서 인정하는 서류 종류·제시 방식은 서로 다른 확인 사항입니다.</p>
<!-- /wp:paragraph -->
HTML;
    $document_note = <<<'HTML'
<!-- wp:paragraph -->
<p>위 두 문단은 당시 준비한 방식에 대한 기존 개인 기록입니다. 확인을 요청받지 않았다는 경험은 저장한 PDF가 탑승용 증빙으로 인정됐다는 증거가 아닙니다. 단순 저장 파일·캡처와 정식 전자증명서를 같은 것으로 취급하거나, 직원 재량만으로 모든 형식이 통한다고 가정하지 마세요. 출발 전 항공사·출발 공항의 유효 신분확인 서류와 제시 방식을 확인해야 합니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">당시 모바일 탑승권 제한 기록</h2>
<!-- /wp:heading -->
HTML;
    $experience_note = <<<'HTML'
<!-- wp:paragraph -->
<p>위 안내문과 아래 왕복 탑승기는 기존 글에 기록된 경험입니다. 현재 제한 여부는 공식 안내로 확인해야 하며, 발급 제한의 원인을 비상구 좌석을 배정해야 하기 때문이라고 추측하지 않습니다. 유아 동반 고객은 오히려 비상구 좌석 이용 제한 대상입니다.</p>
<!-- /wp:paragraph -->
HTML;
    $after = <<<'HTML'
<!-- wp:heading -->
<h2 class="wp-block-heading">개인 사례로 보장할 수 없는 좌석·수하물 조건</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>공식 가족 여행 안내에는 앞좌석 요청과 보호자 2명까지의 대상 범위가 설명되어 있습니다. 출발 48시간 전까지는 고객센터, 이후에는 공항 카운터로 확인하는 안내입니다. 이를 모든 동행자의 인접 좌석·원하는 열이 자동 확약된다는 의미로 바꾸지 않습니다. 유료 좌석이 무조건 불필요하다거나 구매 후 항상 취소할 수 있다는 기존 구매 조언도 제외했습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>제주항공은 유아차 무료 위탁 서비스를 안내하지만, 품목 이름이 나열되어 있다는 이유로 유모차와 카시트가 각각 모두 무료이거나 모든 물품이 기내에 들어간다고 보장하지 않습니다. 허용 품목·개수·규격·인도 장소와 본인이 구매한 운임의 수하물 조건을 공식 안내에서 확인하세요. 별도 좌석에 안전의자를 쓰려면 항공기 출발 48시간 전까지 고객센터 문의 등 조건을 확인해야 합니다. 단순한 카시트 기내 반입료만 내면 좌석을 사용할 수 있다는 뜻은 아닙니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">공항 도착 권장 시각과 수속 마감은 다릅니다</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>확인한 제주항공 ‘탑승 전 필수 확인사항’은 출발 최소 2시간 전 공항 도착을 권장하고, 국내선 탑승수속 마감은 출발 30분 전으로 안내합니다. 마감 시각은 그때 공항에 도착하면 된다는 뜻이 아닙니다. 개별 항공편·공항·수하물·혼잡도와 예약 안내에 맞춰 여유를 두어야 하며, “1시간만 여유 있게 오면 나머지는 항공사가 해결한다”는 보장은 할 수 없습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>이 글은 아이의 건강상 탑승 적합성이나 울음의 원인을 판단하지 않습니다. 기존의 수유·젖병 사용으로 대부분 울음이 해결된다는 설명도 일반 조언으로 제공하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">확인한 공식 안내</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><li><a href="https://www.jejuair.net/ko/terms/page/FamilyTravelGuide.do">제주항공 가족 여행 안내</a> — 나이·운임·서류·앞좌석 요청과 이용 제한</li><li><a href="https://www.jejuair.net/ko/linkService/help/main.do">제주항공 유아 동반 안내</a> — 별도 좌석·안전의자·유아차 위탁 관련 조건</li><li><a href="https://www.jejuair.net/ko/linkService/fastProcedure/guide.do?index=2&amp;tabIndex=3">제주항공 빠른 수속 안내</a> — 모바일 발급 제한·공항 도착 권장과 수속 마감</li></ul>
<!-- /wp:list -->

<!-- wp:paragraph -->
<p>공식 자료 확인일은 2026년 10월 24일입니다. 정책과 운항 상황은 바뀔 수 있으므로 본인의 항공편에 적용되는 최신 조건을 확인하세요. 이 사이트는 항공사의 예약·좌석·수하물·탑승 승인을 대신하지 않습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">필요할 때 확인할 생활 도구와 공식 정보</h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><li><a href="https://nalkkul.com/holidays/">공휴일 달력</a> — 일정을 검토할 때 사용합니다.</li><li><a href="https://www.0404.go.kr/">외교부 해외안전여행</a> — 해외 일정의 공식 국가별 안내를 확인합니다.</li><li><a href="https://nalkkul.com/hospital/">병원 찾기</a> — 지원 지역·이름으로 기관 연락처 후보를 찾습니다. 거리순·현재 진료 가능 여부를 판정하는 도구가 아닙니다.</li><li><a href="https://nalkkul.com/pharmacy/">약국 찾기</a> — 연락처를 조회하는 도구이며, 야간·주말 운영 여부나 재고를 확인하는 기능은 아닙니다. 방문 전 해당 기관에 직접 확인하세요.</li></ul>
<!-- /wp:list -->
HTML;
    return $notice . "\n\n" . $intro . $guidance . "\n\n" . $pdf_record . "\n\n" . $document_record . "\n\n" . $document_note . "\n\n" . $mobile_start . "\n\n" . $mobile_group . "\n\n" . $mobile_record . "\n\n" . $experience_note . "\n\n" . $experience . $after . "\n\n" . $closing . "\n";
};
