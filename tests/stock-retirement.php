<?php
/** wp eval-file tests/stock-retirement.php — read-only runtime/content checks; no financial calls. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
$plan = require dirname( __DIR__ ) . '/scripts/includes/stock-retirement-20261024.php';
$ok( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN, 'Owner-authorized retirement runtime' );
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/stock-retirement-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
$saved = array(); foreach ( $xml->channel->item as $item ) { $saved[ (int) $item->children( 'http://wordpress.org/export/1.2/' )->post_id ] = $item; }
$ok( count( $saved ) === 13, '13 scoped originals in WXR' );
foreach ( $plan['original_hashes'] as $id => $hash ) {
    $item = $saved[ $id ]; $p = get_post( $id ); $wp = $item->children( 'http://wordpress.org/export/1.2/' );
    $body = (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded;
    $ok( hash( 'sha256', $body ) === $hash && (string) $wp->status === 'publish', 'Verified original before change ' . $id );
    $title = $id === 60 ? 'API란? 날꿀닷컴 도구로 이해하는 공공데이터 요청과 응답' : (string) $item->title;
    $ok( $p->post_title === $title && $p->post_name === (string) $wp->post_name, 'Original title/slug retained except separately corrected60 title ' . $id );
    $retired = in_array( $id, $plan['retire_ids'], true );
    $ok( $p->post_status === ( $retired ? 'draft' : 'publish' ), 'Only authorized status change ' . $id );
    $expected = $retired ? $body : $plan['rewrite']( $id, $body, $plan['notice'] );
    if ( $id === 60 ) {
        // Separate, backed-up editorial correction follows the completed one-link removal.
        $correction = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-60-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET );
        $before = $correction->channel->item[0];
        $ok( count( $correction->channel->item ) === 1 && (int) $before->children( 'http://wordpress.org/export/1.2/' )->post_id === 60 && (string) $before->title === (string) $item->title, 'One-object editorial backup preserves original60 identity' );
        $ok( (string) $before->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded === $expected, 'Original stock-link-only transition preserved before subsequent60 correction' );
        $expected = require dirname( __DIR__ ) . '/content/posts/060-api-guide.php';
    }
    $ok( $p->post_content === $expected, 'Exact original or scoped content change ' . $id );
}
foreach ( array( 'nalkkul_stock_analysis', 'nalkkul_stockprice' ) as $tag ) {
    $ok( do_shortcode( '[' . $tag . ']' ) === nalkkul_stock_retired_shortcode(), 'Retired embed inert ' . $tag );
}
foreach ( array( 'nalkkul_sa_search', 'nalkkul_sa_ai', 'nalkkul_sa_market', 'nalkkul_sa_screening', 'nalkkul_sa_history', 'nalkkul_sa_auto_post', 'nalkkul_sa_chart_data', 'nalkkul_stockprice_search' ) as $action ) {
    foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
        global $wp_filter; $callbacks = $wp_filter[ $prefix . $action ]->callbacks ?? array(); $all = array();
        foreach ( $callbacks as $priority ) { foreach ( $priority as $callback ) { $all[] = $callback['function']; } }
        $ok( $all === array( 'nalkkul_stock_retired_response' ), 'Only410 handler registered ' . $prefix . $action );
    }
}
$attempts = 0;
$block = static function () use ( &$attempts ) { $attempts++; return new WP_Error( 'test_blocked', 'No outbound requests in this test.' ); };
add_filter( 'pre_http_request', $block, -100 );
foreach ( array( 'nalkkul_sa_fetch_stock' => array(), 'nalkkul_stockprice_fetch' => array( '테스트' ), 'nalkkul_get_stock_data' => array() ) as $f => $params ) {
    $result = $f( ...$params ); $ok( is_wp_error( $result ) && $result->get_error_code() === 'service_retired', 'Fetch/cache entry point closed ' . $f );
}
remove_filter( 'pre_http_request', $block, -100 );
$ok( $attempts === 0, 'Retired fetches do not attempt provider requests' );
foreach ( array( 'nalkkul_sa_cron_screening', 'nalkkul_sa_cron_cleanup' ) as $hook ) {
    $ok( ! wp_next_scheduled( $hook ) && ! has_action( $hook ), 'No stock cron event/callback ' . $hook );
    $event = (object) array( 'hook' => $hook );
    $ok( apply_filters( 'pre_schedule_event', null, $event, false ) === false, 'Stock event cannot be rescheduled ' . $hook );
}
$ok( get_option( 'nalkkul_sa_auto_post_enabled' ) === '0', 'Automatic stock article publishing off' );
global $wpdb; $table = $wpdb->prefix . 'nalkkul_screening_history';
$ok( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) === 170985, 'Historical private rows preserved, not deleted' );
foreach ( array( 'nalkkul-before-stock-retirement-20261024.sql', 'stock-retirement-before-20261024.xml', 'stock-analysis-before-retirement-20261024.txt', 'stock-price-before-retirement-20261024.txt', 'stock-advanced-before-retirement-20261024.txt', 'stock-widget-before-retirement-20261024.txt' ) as $file ) {
    $path = WP_CONTENT_DIR . '/ai-backups/' . $file;
    $ok( is_file( $path ) && filesize( $path ) > 1000 && ( fileperms( $path ) & 0777 ) === 0600, 'Private archive ' . $file );
}
// Reconstruction proves only the documented withdrawal gates changed the legacy implementations.
foreach ( array(
    'stock-analysis' => array( '// Owner-authorized withdrawal: preserve this implementation without registering public/cron hooks.', 'function nalkkul_sa_fetch_stock( $params = array() ) {' ),
    'stock-price' => array( '// Preserve original implementation; no public hooks while the service is withdrawn.', "function nalkkul_stockprice_fetch( \$itms_nm, \$bas_dt = '', \$mrkt_cls = '' ) {" ),
    'stock-advanced' => array( "// Do not inject the retired dashboard's UI or browser requests.", null ),
    'stock-widget' => array( '// Withdraw the separate unofficial quote widget too; preserve its implementation and settings.', 'function nalkkul_get_stock_data() {' ),
) as $module => $spec ) {
    $current = file_get_contents( WPMU_PLUGIN_DIR . '/' . $module . '.php' );
    $gate = "\n" . $spec[0] . "\nif ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return; }\n";
    $ok( substr_count( $current, $gate ) === 1, 'One module withdrawal gate ' . $module );
    $original = str_replace( $gate, '', $current );
    if ( $module === 'stock-widget' ) {
        $render_guard = "\n    if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return ''; }";
        $ok( substr_count( $original, $render_guard ) === 1, 'One direct-render retirement gate' );
        $original = str_replace( 'function nalkkul_stock_render() {' . $render_guard, 'function nalkkul_stock_render() {', $original );
    }
    if ( $spec[1] ) {
        $guard = "\n    if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) {\n        return new WP_Error( 'service_retired', '주식 시세·분석 서비스는 현재 제공하지 않습니다.' );\n    }";
        $ok( substr_count( $original, $guard ) === 1, 'One direct-fetch gate ' . $module );
        $original = str_replace( $spec[1] . $guard, $spec[1], $original );
    }
    $ok( $original === file_get_contents( WP_CONTENT_DIR . '/ai-backups/' . $module . '-before-retirement-20261024.txt' ), 'All other legacy implementation retained ' . $module );
}
$references = array(); $links = 0;
$posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
$ok( count( $posts ) === 99 && get_post_status( 674 ) === 'draft' && get_post_status( 768 ) === 'draft', '99 public objects after separate bus674/highway768 withdrawals, not GSC count' );
$ok( count( array_filter( $posts, static fn( $p ) => get_post_meta( $p->ID, '_yoast_wpseo_meta-robots-noindex', true ) === '1' ) ) === 79 && get_post_meta( 674, '_yoast_wpseo_meta-robots-noindex', true ) === '1' && get_post_meta( 768, '_yoast_wpseo_meta-robots-noindex', true ) === '1', '79 remaining noindex objects;674/768 original settings retained' );
foreach ( $posts as $p ) {
    $d = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $d->loadHTML( '<?xml encoding="UTF-8">' . $p->post_content, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior );
    foreach ( ( new DOMXPath( $d ) )->query( '//a[@href][not(ancestor::pre) and not(ancestor::code)]' ) as $a ) {
        $url = $a->getAttribute( 'href' ); $host = wp_parse_url( $url, PHP_URL_HOST ); if ( $host && ! in_array( strtolower( $host ), array( 'nalkkul.com', 'www.nalkkul.com' ), true ) ) { continue; }
        $links++; parse_str( wp_parse_url( $url, PHP_URL_QUERY ) ?? '', $q );
        if ( in_array( strtolower( rtrim( rawurldecode( wp_parse_url( $url, PHP_URL_PATH ) ?? '' ), '/' ) ), array( '/stock-analysis', '/stock-price' ), true ) || in_array( (string) ( $q['p'] ?? $q['page_id'] ?? '' ), array( '693', '669' ), true ) ) { $references[] = $p->ID; }
    }
}
$ok( $references === array(), 'No public-body links to retired stock paths or IDs' );
$menus = array(); foreach ( wp_get_nav_menus() as $nav ) { foreach ( wp_get_nav_menu_items( $nav->term_id ) ?: array() as $item ) { if ( in_array( (int) $item->ID, array( 806, 807 ), true ) || preg_match( '~/(?:stock-analysis|stock-price)/~', $item->url ) ) { $menus[] = $item->ID; } } }
$ok( $menus === array(), 'No retired stock menu recommendations' );
foreach ( array( 'sitemap-page.php', 'custom-404.php', 'sidebar-widgets.php', 'seo-schema.php', 'chatbot.php', 'adsense-review-link-sanitizer.php' ) as $file ) { $ok( ! str_contains( file_get_contents( WPMU_PLUGIN_DIR . '/' . $file ), '/stock-analysis/' ) && ! str_contains( file_get_contents( WPMU_PLUGIN_DIR . '/' . $file ), "'/stock-price/'" ), 'No hardcoded retired recommendation ' . $file ); }
$ok( ! nalkkul_chatbot_is_public_result( get_post( 693 ) ) && ! nalkkul_chatbot_is_public_result( get_post( 669 ) ), 'Chatbot rejects withdrawn results' );
$ok( do_shortcode( '[nalkkul_stock]' ) === '' && nalkkul_stock_render() === '', 'Separate quote widget cannot render current or stored quotes' );
global $wp_registered_widgets;
$ok( ! isset( $wp_registered_widgets['nalkkul_stock-1'] ), 'Legacy sidebar settings retained but quote widget no longer registered for rendering' );
$widgets = get_option( 'widget_block' ); $old_link = '<li><a href="/stock-analysis/">주식 분석 대시보드</a></li>';
$ok( ! str_contains( $widgets[7]['content'], '/stock-analysis/' ), 'Actual sidebar block7 link removed' );
$widgets[7]['content'] = str_replace( '<ul>', '<ul>' . $old_link, $widgets[7]['content'] );
$ok( hash( 'sha256', serialize( $widgets ) ) === 'c4e88697f32eb6e842c67b383990a63417a77da06ded3d4dbdb9be4663f5036c', 'Reconstruct original settings: only one widget link changed' );
foreach ( array( 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098', 766 => '89ecd340c14ced79fe484b6d5a692473d2f5881bc6751ff00b2a704f83e051a7', 772 => '07333185f33a23f14a470eced2b860e00b7fdace81dbe1cf57949771ee1f8952', 16 => 'fd66733c6325b28425a39780dc0a466858b46854d44a265ff645c436e065c975' ) as $id => $hash ) { $ok( get_post_status( $id ) === 'publish' && hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Unrelated verified content retained ' . $id ); }
WP_CLI::success( "$checks stock retirement checks; $links related public-body anchors examined. No provider queries/intentional DB writes; not AdSense certification." );
