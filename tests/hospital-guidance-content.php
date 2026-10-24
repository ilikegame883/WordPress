<?php
/** wp eval-file tests/hospital-guidance-content.php [published]; no provider calls or DB writes. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$plan = require dirname( __DIR__ ) . '/content/hospital-guidance-correction.php';
$checks = 0;
$ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/hospital-guidance-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array(); foreach ( $xml->channel->item as $item ) { $saved[(int) $item->children( 'http://wordpress.org/export/1.2/' )->post_id] = $item; }
$ok( count( $saved ) === 3 && ! array_diff( array_keys( $saved ), array_keys( $plan['original_hashes'] ) ), 'Exactly350/675/1193 originals' );
$expected = array( 350 => '57c16c0a8dfd8577590b64a0d300c95b3cb79fcabc413a46db46dcad742364ab', 675 => 'e5191625a4b4effae2bef8607ecf1c9936887015f721f518bca5f9c25fd8d22c', 1193 => '604d25bada98c6046131d453753f70a8f237fa2ef5993d22e0e6072c0cb92bc4' );
$bodies = array();
foreach ( $plan['original_hashes'] as $id => $hash ) {
    $original = (string) $saved[$id]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
    $ok( hash( 'sha256', $original ) === $hash, 'Original body retained privately ' . $id );
    $body = $plan['compose']( $id, $original ); $bodies[$id] = $body;
    $ok( hash( 'sha256', $body ) === $expected[$id], 'Exact reviewed transformation ' . $id );
    $ok( ! str_contains( $body, '<script' ) && ! str_contains( $body, '<h1' ), 'No new scripts/extraH1 ' . $id );
    $threw = false; try { $plan['compose']( $id, $original . $original ); } catch ( RuntimeException $e ) { $threw = true; }
    $ok( $threw, 'Ambiguous duplicate original rejected ' . $id );
    $old_links = array(); $new_links = array();
    preg_match_all( '/href="([^"]+)"/', $original, $old_links ); preg_match_all( '/href="([^"]+)"/', $body, $new_links );
    $ok( ! array_diff( $new_links[1], $old_links[1] ), 'No unrelated/new external destination ' . $id );
    if ( in_array( 'published', $args ?? array(), true ) ) {
        $p = get_post( $id ); $wp = $saved[$id]->children( 'http://wordpress.org/export/1.2/' );
        $ok( $p->post_content === $body, 'Published body matches reviewed correction ' . $id );
        $ok( $p->post_title === (string) $saved[$id]->title && $p->post_name === (string) $wp->post_name && $p->post_status === 'publish' && '1' !== get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), 'Title/URL/public/index permission retained ' . $id );
    }
}
$ok( substr_count( $bodies[675], '[nalkkul_hospital]' ) === 1 && shortcode_exists( 'nalkkul_hospital' ), 'Same working tool embed retained once' );
foreach ( array( '진료과목 검색, 현재 위치 기준 거리순 정렬, 현재 진료 여부 확인은 제공하지 않습니다', '시군구 미선택 시에는 해당 시도 조건의 첫 30건', '실제 방문 후기가 아닌 검색 절차 예시', '기관 종류이며 소아청소년과·내과 같은 진료과목을 뜻하지 않습니다' ) as $term ) { $ok( str_contains( $bodies[675], $term ), '675 supported scope/limits/example ' . $term ); }
foreach ( array( '진료과목 기준으로 후보', '지역명 또는 진료과목', '지역명과 소아청소년과 키워드', '지역명과 진료과목', '목 통증, 기침, 코막힘', '현재 지역과 소아청소년과를 기준으로' ) as $term ) { $ok( ! str_contains( $bodies[675] . $bodies[1193], $term ), 'Unsupported instruction removed ' . $term ); }
$ok( str_contains( $bodies[1193], '진료과목 필터는 제공하지 않습니다' ) && str_contains( $bodies[1193], '서울·부산·경기 일부 시군구' ) && str_contains( $bodies[1193], '병원은 요청 코드별 첫 30건, 약국은 첫 20건' ), '1193 scope and partial coverage explicit' );
$ok( str_contains( $bodies[350], '진료과목·거리순 검색 아님' ) && ! str_contains( $bodies[350], '지역·명칭·진료과목 검색에 필요한' ), 'About matches actual filters' );
$source = file_get_contents( WPMU_PLUGIN_DIR . '/hospital-finder.php' );
$ok( str_contains( $source, "\$params['clCd'] = \$type" ) && ! str_contains( $source, "\$params['dgsbjtCd']" ) && nalkkul_hosp_types()['31'] === '의원', 'Runtime sends institution type, not medical specialty' );
$ok( (bool) preg_match( "/'pageNo'\s*=>\s*'1'/", $source ) && (bool) preg_match( "/'numOfRows'\s*=>\s*'30'/", $source ), 'Actual first30 contract unchanged' );
$ok( array_keys( nalkkul_pharm_cities() ) === array( '서울특별시', '부산광역시', '경기도' ), 'Pharmacy support not falsely nationwide' );
if ( in_array( 'published', $args ?? array(), true ) ) { $ok( get_post_meta( 675, '_yoast_wpseo_metadesc', true ) === $plan['descriptions'][675], 'Correct675 description published' ); }
$ok( get_post_status( 693 ) === 'draft' && hash( 'sha256', get_post_field( 'post_content', 693 ) ) === '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 'Protected693 retained' );
WP_CLI::success( "$checks hospital-guidance checks; no medical/provider calls or intentional DB writes. Not whole-tool/publisher/AdSense certification." );
