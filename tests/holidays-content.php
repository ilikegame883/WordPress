<?php
/** wp eval-file tests/holidays-content.php; read-only, does not fetch provider data. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$body = require dirname( __DIR__ ) . '/content/pages/655-holidays.php';
$checks = 0; $ok = static function ( $value, $label ) use ( &$checks ) { if ( ! $value ) { WP_CLI::error( $label ); } $checks++; };
$p = get_post( 655 );
$ok( $p && $p->post_content === $body && $p->post_title === '공휴일 달력' && $p->post_name === 'holidays' && $p->post_status === 'publish', 'Exact reviewed title/body, same URL/publication' );
$ok( get_post_meta( 655, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing noindex retained, not a concealment strategy' );
$ok( get_post_meta( 655, '_yoast_wpseo_metadesc', true ) === '한국천문연구원 공휴일 응답을 달력과 날짜 목록으로 확인합니다. 한국시간 기준일·서버 수신 시각·저장 응답 여부와 토·일 휴무 가정의 연속 구간을 구분합니다.', 'Description aligned' );
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/holidays-655-before-20261025.xml', SimpleXMLElement::class, LIBXML_NONET );
$ok( count( $xml->channel->item ) === 1 && (int) $xml->channel->item->children( 'http://wordpress.org/export/1.2/' )->post_id === 655, 'Exactly655 WXR retained' );
$ok( hash( 'sha256', (string) $xml->channel->item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === 'a163334e5faf1e9ff43e15daf79937e6235f475aeef3445855517c7c18c6b4a2', 'Original body retained privately' );
$ok( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/holidays-before-20261025.txt' ) === '4717f1c465a2460f08cc2106d8673f73c066963d6badb9745d06be02abf366f1', 'Full original runtime preserved' );
$ok( substr_count( $body, '[nalkkul_holidays]' ) === 1 && shortcode_exists( 'nalkkul_holidays' ), 'One current tool embed' );
foreach ( array( '출처·시각 없는 과거 목록이나 고정 예시 날짜로 대체하지 않습니다', '모든 일요일을 더한 공식 연간 공휴일 수와 다릅니다', '인접 연도 자료를 합친 경계 구간은 계산하지 않습니다', '11·12월', '최대 24시간', '최대 7일', '5분', '개인별 유급휴일·근무일을 판정하는 계산기는 아닙니다' ) as $term ) {
    $ok( str_contains( $body, $term ), 'Accurate task/scope/disclosure: ' . $term );
}
$ok( ! str_contains( $body, '설날, 추석, 어린이날' ) && ! str_contains( $body, '2026년 공휴일 달력' ), 'Oversimplified substitute rule and frozen body year removed' );
$ok( ! preg_match( '/<(h1|script|iframe)\b/i', $body ), 'No extraH1/script/embed in content' );
$dom = new DOMDocument(); $previous = libxml_use_internal_errors( true ); $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $previous );
$xp = new DOMXPath( $dom );
$ok( $xp->query( '//a[@href="https://astro.kasi.re.kr/kor/life/post/almanac"]' )->length === 1 && ! str_contains( $body, 'https://astro.kasi.re.kr/kor/life/post/calendar"' ), 'Verified official almanac destination, not guessed404 path' );
foreach ( array( '/annual-leave-calculator/', '/sitemap-page/' ) as $url ) { $id = url_to_postid( home_url( $url ) ); $ok( $id && get_post_status( $id ) === 'publish' && $xp->query( '//a[@href="' . $url . '"]' )->length === 1, 'Relevant live internal destination:' . $url ); }
$source = file_get_contents( WPMU_PLUGIN_DIR . '/holidays.php' ); $data_source = file_get_contents( WPMU_PLUGIN_DIR . '/includes/holidays-data.php' );
$ok( ! str_contains( $source, 'nalkkul_hol_builtin_data' ) && ! str_contains( $data_source, "get_option( 'nalkkul_hol_fallback_'" ), 'No legacy/built-in promotion path' );
$ok( str_contains( $source, 'DONOTCACHEPAGE' ) && str_contains( $source, 'has_shortcode' ) && str_contains( $source, 'X-Accel-Expires: 0' ), 'Only shortcode HTML opts out of shared cache' );
foreach ( array( 660 => 'bf935884e651553d70dbc056e917b63aa737fa3458797e0cb3708f527d2de5fc', 659 => '6a06d3902b743e0dd2f9f953ea4a536014e2fc81913c65cf0638a630bce445bf', 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5' ) as $id => $sha ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $sha, 'Other/protected body unchanged:' . $id ); }
$ok( get_post_status( 693 ) === 'draft', 'Protected retirement retained' );
WP_CLI::success( "$checks holiday content checks; no intentional DB/provider writes, not legal/publisher/AdSense certification." );
