<?php
/** wp eval-file tests/real-estate-content.php; current body/original preservation, no provider query. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/real-estate-659-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array(); foreach ( $xml->channel->item as $item ) { $saved[(int) $item->children( 'http://wordpress.org/export/1.2/' )->post_id] = $item; }
$ok( count( $saved ) === 2, 'Two original objects' );
foreach ( array( 659 => array( 'pages/659-real-estate.php', 'c42474e69e3e0624daa983724eb0b3d625ea034fd63ea6c4232ab124f2d74e96' ), 1199 => array( 'posts/1199-real-estate-comparison.php', 'ce6bc5f181966a397f05995ef2bc43e9d5b0feab2166f627395ddee977ff2fe4' ) ) as $id => $spec ) {
    $body = require dirname( __DIR__ ) . '/content/' . $spec[0]; $p = get_post( $id ); $wp = $saved[$id]->children( 'http://wordpress.org/export/1.2/' );
    $ok( hash( 'sha256', (string) $saved[$id]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === $spec[1], 'Whole original preserved ' . $id );
    $ok( $p->post_content === $body, 'Published equals versioned content ' . $id );
    $ok( $p->post_title === (string) $saved[$id]->title && $p->post_name === (string) $wp->post_name && $p->post_status === 'publish' && get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ) !== '1', 'Identity/visibility/index permission retained ' . $id );
    $ok( ! str_contains( $body, '<script' ) && ! str_contains( $body, '<h1' ), 'No injected script/H1 ' . $id );
    foreach ( array( '/real-estate/', '/rent-price/', '/sitemap-page/' ) as $link ) { $ok( str_contains( $body, $link ) || ( $id === 659 && $link === '/real-estate/' ), 'Related useful link ' . $id . $link ); }
}
$body = get_post_field( 'post_content', 659 );
$ok( substr_count( $body, '[nalkkul_realestate]' ) === 1 && shortcode_exists( 'nalkkul_realestate' ), 'Original working tool retained once' );
foreach ( array( '페이지별', '단지 일련번호', '해제 관련 표식', '최대 1시간', '제공기관 최종 수정 시각이 아닙니다', '숫자와 같은 값을 입력' ) as $term ) { $ok( str_contains( $body, $term ), '659 scope ' . $term ); }
$guide = get_post_field( 'post_content', 1199 );
foreach ( array( '첫 100건만', '다음 페이지 기능 없음', '자동으로 같은 주택을 연결', '실제 거래 조회 결과가 아닌 산술 예시', '80%', '판정하지 않습니다' ) as $term ) { $ok( str_contains( $guide, $term ), '1199 honest comparison ' . $term ); }
$runtime = file_get_contents( WPMU_PLUGIN_DIR . '/real-estate.php' ); $view = file_get_contents( WPMU_PLUGIN_DIR . '/includes/real-estate-view.php' ); $js = file_get_contents( WPMU_PLUGIN_DIR . '/assets/real-estate.js' );
foreach ( array( 'capitalGainTax', 'acqTaxRate', 'tg-gap', '60% 이하: 안전', 'Math.pow' ) as $old ) { $ok( ! str_contains( $runtime . $view . $js, $old ), 'Unvalidated model removed ' . $old ); }
$ok( str_contains( $runtime, 'https://apis.data.go.kr/1613000/RTMSDataSvcAptTradeDev/' ) && ! str_contains( $runtime, 'http://openapi' ) && ! str_contains( $runtime, 'http://apis' ), 'One documented HTTPS provider' );
$ok( str_contains( $runtime, 'X-Accel-Expires: 0' ) && str_contains( $runtime, 'has_shortcode' ), 'Only tool HTML bypasses new full-page caching' );
$ok( hash_file( 'sha256', WP_CONTENT_DIR . '/ai-backups/real-estate-before-20261024.txt' ) === '44087896fd6be6f9ac3b9d1bb61f6721b67fe54e98d21fca546666583e81916f', 'Complete old implementation retained' );
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 774 => 'b594e32cb3dc5a1f3934ab1fc221bf8ccbf9b2d920347a1f56ef483267f3849d', 675 => 'e5191625a4b4effae2bef8607ecf1c9936887015f721f518bca5f9c25fd8d22c', 777 => '10880368c4e6435d3a3e956f773d3c3dc2d38ed1c50786ddf78b8b7981e8a19b' ) as $id => $hash ) { $ok( hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash && get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ), 'Protected/prior content retained ' . $id ); }
WP_CLI::success( "$checks current real-estate content checks; no provider query or intentional DB write. Not publisher/AdSense certification." );
