<?php
/**
 * Read-only published-content inventory. Run: wp eval-file scripts/audit-public-content.php [live]
 * Does not execute shortcodes, submit URLs, change visibility, or write a report to disk.
 * Optional live mode fetches ordinary same-site HTML only, four requests at a time.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    http_response_code( 404 );
    exit;
}

function nalkkul_inventory_fetch( array $urls ): array {
    $out = array();
    foreach ( array_chunk( $urls, 4, true ) as $batch ) {
        $multi = curl_multi_init();
        $handles = array();
        foreach ( $batch as $key => $url ) {
            if ( wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
                throw new RuntimeException( 'Only same-site URLs are permitted.' );
            }
            $ch = curl_init( $url );
            curl_setopt_array( $ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'Nalkkul read-only public-content inventory',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            ) );
            $handles[ $key ] = $ch;
            curl_multi_add_handle( $multi, $ch );
        }
        do {
            $status = curl_multi_exec( $multi, $running );
            if ( $running ) {
                curl_multi_select( $multi, 0.25 );
            }
        } while ( $running && CURLM_OK === $status );
        foreach ( $handles as $key => $ch ) {
            $out[ $key ] = array(
                'status' => (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE ),
                'curl_error' => curl_errno( $ch ),
                'html' => (string) curl_multi_getcontent( $ch ),
            );
            curl_multi_remove_handle( $multi, $ch );
            curl_close( $ch );
        }
        curl_multi_close( $multi );
    }
    return $out;
}

function nalkkul_inventory_html( string $html ): array {
    $doc = new DOMDocument();
    $prior = libxml_use_internal_errors( true );
    $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
    libxml_clear_errors();
    libxml_use_internal_errors( $prior );
    $xpath = new DOMXPath( $doc );
    $robots = $xpath->query( '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"]/@content' );
    $canon = $xpath->query( '//link[@rel="canonical"]/@href' );
    preg_match_all( '/\[(nalkkul_[a-zA-Z0-9_]+)\b[^\]]*\]/', html_entity_decode( strip_tags( $html ), ENT_QUOTES, 'UTF-8' ), $leaks );
    return array(
        'robots' => $robots->length ? $robots->item( 0 )->nodeValue : null,
        'canonical' => $canon->length ? $canon->item( 0 )->nodeValue : null,
        'h1_count' => $xpath->query( '//h1' )->length,
        'visible_shortcode_candidates' => array_values( array_unique( $leaks[1] ) ),
    );
}

// Isolated helper tests may load the parser without booting WordPress or fetching URLs.
if ( defined( 'NALKKUL_INVENTORY_LIBRARY_ONLY' ) && NALKKUL_INVENTORY_LIBRARY_ONLY ) {
    return;
}

$live = in_array( 'live', $args ?? array(), true );
$posts = get_posts( array(
    'post_type' => array( 'post', 'page' ), 'post_status' => 'publish',
    'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true,
) );
$rows = array();
$urls = array();
foreach ( $posts as $post ) {
    // Namespace restriction avoids misreporting code examples like $items[i] as broken tools.
    preg_match_all( '/\[(nalkkul_[a-zA-Z0-9_]+)\b/', $post->post_content, $matches );
    $shortcodes = array();
    foreach ( array_unique( $matches[1] ) as $tag ) {
        $shortcodes[ $tag ] = shortcode_exists( $tag );
    }
    $plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $post->post_content ) ) );
    $urls[ $post->ID ] = get_permalink( $post );
    $rows[ $post->ID ] = array(
        'id' => $post->ID, 'type' => $post->post_type, 'title' => $post->post_title,
        'url' => $urls[ $post->ID ],
        'explicit_noindex' => '1' === get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ),
        'modified_gmt' => $post->post_modified_gmt,
        'body_chars' => mb_strlen( $plain ), // Triage only; not a quality/approval threshold.
        'body_hash' => hash( 'sha256', $plain ),
        'shortcodes' => $shortcodes,
        'protected' => 693 === $post->ID,
    );
}
$sitemap_urls = array();
if ( $live ) {
    $maps = nalkkul_inventory_fetch( array( home_url( '/page-sitemap.xml' ), home_url( '/post-sitemap.xml' ) ) );
    foreach ( $maps as $map ) {
        if ( 200 !== $map['status'] ) {
            throw new RuntimeException( 'Child sitemap fetch failed.' );
        }
        $xml = simplexml_load_string( $map['html'], 'SimpleXMLElement', LIBXML_NONET );
        if ( false === $xml ) {
            throw new RuntimeException( 'Invalid child sitemap XML.' );
        }
        foreach ( $xml->children() as $entry ) {
            $sitemap_urls[] = (string) $entry->loc;
        }
    }
    foreach ( nalkkul_inventory_fetch( $urls ) as $id => $result ) {
        $rows[ $id ]['live'] = array_merge(
            array( 'status' => $result['status'], 'curl_error' => $result['curl_error'] ),
            nalkkul_inventory_html( $result['html'] ),
            array( 'in_sitemap' => in_array( $urls[ $id ], $sitemap_urls, true ) )
        );
    }
}
echo wp_json_encode( array(
    'checked_at_kst' => ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Seoul' ) ) )->format( 'Y-m-d H:i:s T' ),
    'mode' => $live ? 'live' : 'database-only',
    'scope' => 'Published posts/pages only; not functional, factual, or authenticated-account approval.',
    'published_count' => count( $rows ),
    'explicit_noindex_count' => count( array_filter( $rows, fn( $row ) => $row['explicit_noindex'] ) ),
    'sitemap_count' => count( $sitemap_urls ),
    'rows' => array_values( $rows ),
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
