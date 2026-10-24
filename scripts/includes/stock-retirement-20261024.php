<?php
/** Exact owner-authorized scope. Shared by guarded deployment and read-only verification. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
return array(
    'original_hashes' => array(
        693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5',
        669 => '606aa8f0fc6f0259fca30da5827d3fbcf8b30a9d6edb03d21dc11b79f18054f0',
        806 => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
        807 => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855',
        559 => '67edf477fa4bc4a55f79ec395c68fc18052662b4aebfc961771bb0e1a067c89d',
        667 => '7c2e7e1bef458b40d9dd00895a2655a82361d5ba3b2c6bdcc28410c13237d57a',
        60 => '339034a18e5a98fe7a370061be8b8b66e001a982e8383da9c3674352ff97b175',
        716 => '63313bbfd041d55aa1b8dfa914a7dfe16abafd226b40e8641a26be4152bcd66c',
        717 => '961b4308a6aad624bc4b61065d91f07567bf917bab1dbd4f3bd89011be90d0c7',
        718 => '083879f9439c8aa9f9dcd9e2f93cef4f9af97faba5ecce42a3f775d3a1f30199',
        719 => '7907e28eecc40898d08c887d0fb8c08d70fdbac96fc4f68984b30bc915884f3e',
        720 => 'e1be7a20817187f8bdda4a56eb4ff41ae840de6f4cc8588161219be752955f25',
        839 => 'b2ba7dfe055bef0afea27447bb5175134e7536ccb73cf1884901c81322465e23',
    ),
    'retire_ids' => array( 693, 669, 806, 807 ),
    'history_ids' => array( 716, 717, 718, 719, 720, 839 ),
    'notice' => '<aside class="nalkkul-stock-retirement-note"><p><strong>운영 변경 안내 · 2026-10-24</strong></p><p>이 글은 주식 도구의 과거 개발 기록입니다. 주식 시세 조회·분석 대시보드와 자동 수집·발행 기능은 현재 공개 중단했습니다. API 활용 승인과 광고 수익 사이트에서의 데이터 재게시 허용은 별개이므로, 이용 범위가 확인되지 않은 상태에서 서비스를 계속 제공하지 않기로 했습니다. 아래 구현 설명은 현재 이용 가능한 기능이나 투자 추천을 뜻하지 않습니다. 현재 제공하는 기능은 <a href="/sitemap-page/">도구 모음</a>에서 확인하세요.</p></aside>',
    'rewrite' => static function ( $id, $body, $notice ) {
        if ( $id === 559 ) {
            $row = '<tr><td><a href="/stock-analysis/">주식 분석 대시보드</a></td><td>국내 주식 가격 데이터와 기술 지표</td><td>투자 추천이나 수익 보장이 아닙니다.</td></tr>';
            if ( substr_count( $body, $row ) !== 1 ) { throw new RuntimeException( 'Expected one hub row.' ); }
            return str_replace( $row, '', $body );
        }
        if ( $id === 667 ) {
            $link = '<li><a href="/stock-analysis/">주식 분석 대시보드</a> — 국내 상장 종목의 일별 시세 기반 기술적 지표 확인</li>';
            if ( substr_count( $body, $link ) !== 1 ) { throw new RuntimeException( 'Expected one company recommendation.' ); }
            return str_replace( $link, '', $body );
        }
        if ( $id === 60 ) {
            $link = ', <a href="/stock-analysis/">주식 분석 대시보드</a>';
            if ( substr_count( $body, $link ) !== 1 ) { throw new RuntimeException( 'Expected one API example link.' ); }
            return str_replace( $link, '', $body );
        }
        if ( in_array( $id, array( 716, 717, 718, 719, 720, 839 ), true ) ) {
            $body = preg_replace( '~<a\b[^>]*href=["\'](?:https://nalkkul\.com)?/stock-analysis/["\'][^>]*>(.*?)</a>~su', '$1', $body );
            return $notice . "\n\n" . $body;
        }
        throw new RuntimeException( 'Unexpected rewrite target.' );
    },
);
