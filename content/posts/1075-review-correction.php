<?php
/** Preserve the original review prefix; remove only the appended unverified AI medical dialogue. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
return static function ( $original ) {
    $marker = "<!-- wp:paragraph -->\n<p>아래는 제미나이에게 물어본 답변내용이다.</p>";
    if ( ! is_string( $original ) || hash( 'sha256', $original ) !== '0c888da9a4f3cc00614403beec43093bc1ac31a89963272e7b425abb46e82028' || substr_count( $original, $marker ) !== 1 ) {
        throw new RuntimeException( 'Original1075 does not match the reviewed article.' );
    }
    $prefix = explode( $marker, $original, 2 )[0];
    if ( hash( 'sha256', $prefix ) !== '245b8bc60e5f98d3341a513957787147ead0a96f060f0ae46414893bb02fce40' ) { throw new RuntimeException( 'Original experience boundary changed.' ); }
    $notice = <<<'HTML'
<!-- wp:paragraph -->
<p id="nalkkul-review-1075-correction"><strong>2026년 10월 24일 편집 정정:</strong> 기존 사진과 구매·사용감 기록은 그대로 두고, 뒤에 붙어 있던 AI 상담 답변의 진단 추정·제품 비교·병용·사용 횟수 권고는 제외했습니다. 아래 개인 기록은 치료 효과를 검증한 자료나 독자의 진단·약 선택·사용 방법을 정하는 지침이 아닙니다. 이 정정이 작성자의 진료 내용이나 구매 내역을 새로 확인했다는 뜻도 아닙니다.</p>
<!-- /wp:paragraph -->
HTML;
    $footer = <<<'HTML'
<!-- wp:heading -->
<h2 class="wp-block-heading">개인 사용감과 의약품 정보는 구분해서 확인하세요</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>위의 청량감·가려움에 대한 표현은 기존 글에 남겨진 개인의 느낌입니다. 구매 당시의 금액도 현재 가격이나 다른 약국의 판매가를 나타내지 않습니다. 이 기록으로 질환의 원인이나 치료 효과, 다른 약보다 낫다는 결론을 내릴 수는 없습니다.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>제품 정보는 <a href="https://www.taiguk.co.kr/product/view.jsp?pid=AHG72261">태극제약의 노비프록스액 제품 안내와 설명서</a>, <a href="https://nedrug.mfds.go.kr/">식품의약품안전처 의약품안전나라</a>에서 제품명을 확인해 살펴보세요. 제조사 안내는 2026년 10월 24일 확인했습니다. 개인에게 맞는 사용 여부나 다른 약과의 병용·사용 방법 변경은 후기나 AI 답변으로 정하지 말고, 실제 제품의 설명서와 의사·약사의 안내를 확인해야 합니다. 이 페이지는 새 진단이나 개인별 사용 횟수·치료 기간을 제시하지 않습니다.</p>
<!-- /wp:paragraph -->
HTML;
    return $notice . "\n\n" . $prefix . $footer . "\n";
};
