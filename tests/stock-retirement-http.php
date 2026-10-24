<?php
/** wp eval-file tests/stock-retirement-http.php; actual anonymous site requests, no provider query. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
if ( get_post_status( 693 ) !== 'draft' || get_post_status( 669 ) !== 'draft' || ! defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) || ! NALKKUL_STOCK_SERVICE_WITHDRAWN ) { WP_CLI::error( 'Closed runtime required before testing old actions.' ); }
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $label ); } };
foreach ( array( 'nalkkul_sa_search', 'nalkkul_sa_ai', 'nalkkul_sa_market', 'nalkkul_sa_screening', 'nalkkul_sa_history', 'nalkkul_sa_auto_post', 'nalkkul_sa_chart_data', 'nalkkul_stockprice_search', 'nalkkul_sa_unknown_legacy' ) as $action ) {
    $r = wp_safe_remote_post( admin_url( 'admin-ajax.php' ), array( 'timeout' => 20, 'redirection' => 0, 'body' => array( 'action' => $action, 'nonce' => 'old-browser-cache', 'name' => '테스트' ) ) );
    $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 410, 'Actual anonymous410 ' . $action );
    $body = json_decode( wp_remote_retrieve_body( $r ), true );
    $ok( ( $body['success'] ?? null ) === false, 'Not a quote/history success ' . $action );
    $ok( ( $body['data']['code'] ?? '' ) === 'service_retired', 'Retired code ' . $action );
    $keys = array_keys( $body['data'] ?? array() ); sort( $keys );
    $ok( $keys === array( 'code', 'message' ), 'No price/history/secret payload ' . $action );
    $ok( str_contains( (string) wp_remote_retrieve_header( $r, 'cache-control' ), 'no-store' ), 'No-store ' . $action );
}
foreach ( array( '/stock-analysis/', '/stock-price/', '/?page_id=693', '/?page_id=669', '/stock-analysis/embed/', '/stock-price/embed/', '/scripts/retire-stock-services-20261024.php', '/scripts/retire-stock-widget-20261024.php', '/scripts/prune-retired-stock-links-cache-20261024.php', '/scripts/includes/stock-retirement-20261024.php', '/tests/stock-retirement.php', '/tests/stock-retirement-browser.php', '/tests/stock-retirement-http.php' ) as $path ) {
    $r = wp_safe_remote_get( home_url( $path ), array( 'timeout' => 20, 'redirection' => 0 ) );
    $ok( ! is_wp_error( $r ) && wp_remote_retrieve_response_code( $r ) === 404, 'Actual withdrawn/direct-script404 ' . $path );
}
if ( in_array( 'full-surface', $args ?? array(), true ) ) {
    $posts = get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) );
    $stale = array(); $unavailable = array(); $codes = array(); $scanned = 0; $requests = 0;
    // Preserve literal percent-case: WP's HTTP transport can normalize Korean URI escapes,
    // while the deployed nginx cache key includes the original request URI.
    $fetch = static function ( $url ) {
        if ( wp_parse_url( $url, PHP_URL_SCHEME ) !== 'https' || wp_parse_url( $url, PHP_URL_HOST ) !== 'nalkkul.com' ) { return false; }
        $p = proc_open( array( 'curl', '--silent', '--show-error', '--max-time', '20', '--write-out', "\nSTOCK_HTTP_STATUS:%{http_code}", '--url', $url ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
        if ( ! is_resource( $p ) ) { return false; }
        $raw = stream_get_contents( $pipes[1] ); fclose( $pipes[1] ); stream_get_contents( $pipes[2] ); fclose( $pipes[2] ); $exit = proc_close( $p );
        if ( $exit !== 0 || ! preg_match( '/\nSTOCK_HTTP_STATUS:(\d{3})$/D', $raw, $m ) ) { return false; }
        return array( 'status' => (int) $m[1], 'html' => substr( $raw, 0, -strlen( $m[0] ) ) );
    };
    foreach ( $posts as $post ) {
        $canonical = get_permalink( $post ); $scanned++;
        $variants = array_unique( array( $canonical, preg_replace_callback( '/%[a-f0-9]{2}/i', static fn( $m ) => strtoupper( $m[0] ), $canonical ), preg_replace_callback( '/%[a-f0-9]{2}/i', static fn( $m ) => strtolower( $m[0] ), $canonical ) ) );
        foreach ( $variants as $url ) {
            $r = $fetch( $url ); $requests++;
            $label = $post->ID . ( $url === $canonical ? ':canonical' : ':percent-case' );
            if ( $r === false ) { $unavailable[] = $label; continue; }
            $status = $r['status']; $codes[ $status ] = ( $codes[ $status ] ?? 0 ) + 1; $html = $r['html'];
            if ( str_contains( $html, 'class="widget inner-padding widget_nalkkul_stock"' ) || preg_match( '~href=["\'](?:https?://(?:www\.)?nalkkul\.com)?/stock-(?:analysis|price)/["\']~i', $html ) ) { $stale[] = $label; }
        }
        if ( $scanned % 20 === 0 ) { WP_CLI::log( $scanned . '/' . count( $posts ) . ' public objects /' . $requests . ' literal URI responses checked; stale stock surfaces=' . count( $stale ) ); }
    }
    WP_CLI::log( 'Ordinary public inventory scan: ' . wp_json_encode( array( 'objects' => $scanned, 'literal_uris' => $requests, 'http_codes' => $codes, 'stale_stock_ids' => $stale, 'unavailable_ids' => $unavailable ) ) );
    $ok( $unavailable === array(), 'All inventoried routes fetched (redirects are reported, not followed)' );
    $ok( $stale === array(), 'No old stock links/widget in inventoried ordinary responses' );
}
WP_CLI::success( "$checks actual anonymous410/no-store/no-data and404 route assertions, plus optional stock-surface inventory. No authenticated browser, full-site functionality or AdSense certification." );
