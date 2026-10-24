<?php
/**
 * Plugin Name: Thisgun Real Estate
 * Description: 아파트 실거래가 조회 (국토교통부 API)
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    http_response_code( 404 );
    exit;
}

/* ──────────────────────────────────────────────
 *  Region codes (서울 25개 구)
 * ────────────────────────────────────────────── */
function nalkkul_re_regions() {
    return array(
        '11110' => '서울 종로구',   '11140' => '서울 중구',     '11170' => '서울 용산구',
        '11200' => '서울 성동구',   '11215' => '서울 광진구',   '11230' => '서울 동대문구',
        '11260' => '서울 중랑구',   '11290' => '서울 성북구',   '11305' => '서울 강북구',
        '11320' => '서울 도봉구',   '11350' => '서울 노원구',   '11380' => '서울 은평구',
        '11410' => '서울 서대문구', '11440' => '서울 마포구',   '11470' => '서울 양천구',
        '11500' => '서울 강서구',   '11530' => '서울 구로구',   '11545' => '서울 금천구',
        '11560' => '서울 영등포구', '11590' => '서울 동작구',   '11620' => '서울 관악구',
        '11650' => '서울 서초구',   '11680' => '서울 강남구',   '11710' => '서울 송파구',
        '11740' => '서울 강동구',
    );
}

/** Query arguments are validated before any provider/cache access. */
function nalkkul_re_query( $region, $month, $page = 1 ) {
    if ( ! is_string( $region ) || ! isset( nalkkul_re_regions()[$region] ) ) { return new WP_Error( 'bad_region', '유효하지 않은 서울 자치구입니다.' ); }
    if ( ! is_string( $month ) || ! preg_match( '/^\d{6}$/D', $month ) || ! checkdate( (int) substr( $month, 4, 2 ), 1, (int) substr( $month, 0, 4 ) ) ) { return new WP_Error( 'bad_date', '유효하지 않은 계약년월입니다.' ); }
    if ( ( ! is_int( $page ) && ! is_string( $page ) ) || ! preg_match( '/^[1-9]\d{0,5}$/D', (string) $page ) || (int) $page > 100000 ) { return new WP_Error( 'bad_page', '유효하지 않은 페이지 번호입니다.' ); }
    return array( 'lawd_cd' => $region, 'deal_ymd' => $month, 'region' => nalkkul_re_regions()[$region], 'page' => (int) $page );
}
function nalkkul_re_months( $now = null ) {
    $start = ( $now ?? new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Seoul' ) ) )->setTimezone( new DateTimeZone( 'Asia/Seoul' ) )->modify( 'first day of this month' );
    $months = array(); for ( $i = 0; $i < 6; $i++ ) { $months[] = $start->modify( "-$i months" )->format( 'Ym' ); } return $months;
}
function nalkkul_re_uint( $v ) { return is_string( $v ) && preg_match( '/^(0|[1-9]\d*)$/D', $v ) && strlen( $v ) <= 9 ? (int) $v : null; }
function nalkkul_re_cache_valid( $v, array $q ) {
    if ( ! is_array( $v ) || ( $v['schema'] ?? null ) !== 1 || ( $v['query'] ?? null ) !== array_diff_key( $q, array( 'page' => true ) )
        || ( $v['page'] ?? null ) !== $q['page'] || ! is_array( $v['items'] ?? null ) || ! is_int( $v['fetched_at'] ?? null )
        || $v['fetched_at'] > time() || $v['fetched_at'] <= time() - 3600 || ! is_int( $v['received_count'] ?? null ) || ! is_int( $v['rejected_count'] ?? null )
        || ! is_int( $v['total_count'] ?? null ) || ! is_bool( $v['has_more'] ?? null ) || $v['received_count'] > 100 || $v['received_count'] < 0
        || $v['rejected_count'] < 0 || count( $v['items'] ) + $v['rejected_count'] !== $v['received_count'] ) { return false; }
    $offset = ( $q['page'] - 1 ) * 100;
    if ( $v['total_count'] < 0 || ( $v['page_size'] ?? null ) !== 100 || $v['received_count'] !== min( 100, max( 0, $v['total_count'] - $offset ) )
        || $v['has_more'] !== ( $offset + $v['received_count'] < $v['total_count'] ) || ( $q['page'] > 1 && $offset >= $v['total_count'] ) ) { return false; }
    foreach ( $v['items'] as $row ) { if ( ! is_array( $row ) || ! is_int( $row['amount'] ?? null ) || $row['amount'] <= 0
        || ! is_string( $row['apt_name'] ?? null ) || ! is_string( $row['apt_seq'] ?? null ) || ! is_string( $row['deal_date'] ?? null )
        || ! is_bool( $row['cancellation_marked'] ?? null ) || ! array_key_exists( 'area', $row ) || ( $row['area'] !== null && ( ! is_float( $row['area'] ) || ! is_finite( $row['area'] ) || $row['area'] <= 0 ) )
        || ! array_key_exists( 'floor', $row ) || ! is_string( $row['cancel_type'] ?? null ) || ! is_string( $row['cancel_day'] ?? null )
        || ! is_string( $row['umd_name'] ?? null ) || ! str_starts_with( $row['deal_date'], substr( $q['deal_ymd'], 0, 4 ) . '-' . substr( $q['deal_ymd'], 4, 2 ) . '-' ) ) { return false; } }
    return true;
}
function nalkkul_re_parse( $body, array $q ) {
    $error = static function () { return new WP_Error( 'invalid_response', '공공데이터 응답의 형식·건수·조회 조건을 확인할 수 없습니다. 잠시 후 다시 조회하세요.' ); };
    if ( ! is_string( $body ) || strlen( $body ) > 2097152 || preg_match( '/<!DOCTYPE|<!ENTITY/i', $body ) ) { return $error(); }
    $prior = libxml_use_internal_errors( true ); $xml = simplexml_load_string( $body, SimpleXMLElement::class, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior );
    if ( $xml === false || $xml->getName() !== 'response' || ! isset( $xml->header, $xml->body ) || ! in_array( trim( (string) $xml->header->resultCode ), array( '000', '00' ), true ) ) { return $error(); }
    $total = nalkkul_re_uint( trim( (string) $xml->body->totalCount ) ); $page = nalkkul_re_uint( trim( (string) $xml->body->pageNo ) ); $size = nalkkul_re_uint( trim( (string) $xml->body->numOfRows ) );
    if ( $total === null || $page !== $q['page'] || $size === null || $size < 1 || $size > 100 ) { return $error(); }
    $raw = $xml->body->items->item ?? array(); $received = count( $raw ); $offset = ( $page - 1 ) * 100;
    // Page size is requested100. Last-page size may echo the actual row count.
    if ( $received > $size || $received !== min( 100, max( 0, $total - $offset ) ) || ( $page > 1 && $offset >= $total ) ) { return $error(); }
    $rows = array(); $rejected = 0;
    foreach ( $raw as $item ) {
        $field = static function ( $name ) use ( $item ) { return trim( (string) ( $item->{$name} ?? '' ) ); };
        $name = $field( 'aptNm' ); $seq = $field( 'aptSeq' ); $amount_text = $field( 'dealAmount' );
        $year = $field( 'dealYear' ); $month = $field( 'dealMonth' ); $day = $field( 'dealDay' );
        if ( $name === '' || $seq === '' || strlen( $name ) > 1000 || strlen( $seq ) > 200
            || ! preg_match( '/^(?:[1-9]\d*|[1-9]\d{0,2}(?:,\d{3})+)$/D', $amount_text )
            || strlen( str_replace( ',', '', $amount_text ) ) > 12
            || ! preg_match( '/^\d{4}$/D', $year ) || ! preg_match( '/^\d{1,2}$/D', $month ) || ! preg_match( '/^\d{1,2}$/D', $day )
            || ! checkdate( (int) $month, (int) $day, (int) $year ) || sprintf( '%04d%02d', (int) $year, (int) $month ) !== $q['deal_ymd'] ) { $rejected++; continue; }
        $area_text = $field( 'excluUseAr' ); $area = null;
        if ( preg_match( '/^\d+(?:\.\d+)?$/D', $area_text ) && is_finite( (float) $area_text ) && (float) $area_text > 0 && (float) $area_text <= 1000000000 ) { $area = (float) $area_text; }
        $floor_text = $field( 'floor' ); $floor = preg_match( '/^-?\d{1,5}$/D', $floor_text ) ? $floor_text : null;
        $build = $field( 'buildYear' ); $build = preg_match( '/^\d{4}$/D', $build ) && (int) $build > 0 ? $build : null;
        $cancel_type = $field( 'cdealType' ); $cancel_day = $field( 'cdealDay' );
        if ( strlen( $cancel_type ) > 100 || strlen( $cancel_day ) > 100 ) { $rejected++; continue; }
        $amount = (int) str_replace( ',', '', $amount_text );
        $rows[] = array( 'apt_name' => $name, 'apt_seq' => $seq, 'umd_name' => $field( 'umdNm' ), 'area' => $area,
            'area_pyung' => $area === null ? null : round( $area / 3.3058, 1 ), 'floor' => $floor, 'build_year' => $build,
            'amount' => $amount, 'amount_fmt' => nalkkul_re_format_amount( $amount ), 'deal_day' => $day,
            'deal_date' => sprintf( '%04d-%02d-%02d', (int) $year, (int) $month, (int) $day ),
            'cancel_type' => $cancel_type, 'cancel_day' => $cancel_day, 'cancellation_marked' => $cancel_type !== '' || $cancel_day !== '' );
    }
    if ( $received > 0 && ! $rows ) { return $error(); }
    return array( 'schema' => 1, 'items' => $rows, 'query' => array_diff_key( $q, array( 'page' => true ) ), 'page' => $page, 'page_size' => 100, 'total_count' => $total,
        'received_count' => $received, 'rejected_count' => $rejected, 'has_more' => $offset + $received < $total, 'fetched_at' => time() );
}
function nalkkul_re_fetch( $region, $month, $page = 1 ) {
    $q = nalkkul_re_query( $region, $month, $page ); if ( is_wp_error( $q ) ) { return $q; }
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || ! NALKKUL_DATA_GO_KR_KEY ) { return new WP_Error( 'no_key', '공공데이터 조회 설정을 확인 중입니다. 잠시 후 다시 이용하세요.' ); }
    $key = 'nalkkul_re_v3_' . $region . '_' . $month . '_' . $q['page'];
    $cached = get_transient( $key );
    if ( nalkkul_re_cache_valid( $cached, $q ) ) { $cached['cached'] = true; return $cached; }
    $url = 'https://apis.data.go.kr/1613000/RTMSDataSvcAptTradeDev/getRTMSDataSvcAptTradeDev?'
        . http_build_query( array( 'serviceKey' => NALKKUL_DATA_GO_KR_KEY, 'LAWD_CD' => $region, 'DEAL_YMD' => $month, 'pageNo' => $q['page'], 'numOfRows' => 100 ), '', '&', PHP_QUERY_RFC3986 );
    $response = wp_safe_remote_get( $url, array( 'timeout' => 12, 'redirection' => 0, 'limit_response_size' => 2097152, 'headers' => array( 'User-Agent' => 'nalkkul.com public-data utility' ) ) );
    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) { return new WP_Error( 'api_unavailable', '공공데이터 제공기관에 연결할 수 없습니다. 다시 조회하거나 공식 공개시스템을 확인하세요.' ); }
    $result = nalkkul_re_parse( wp_remote_retrieve_body( $response ), $q ); if ( is_wp_error( $result ) ) { return $result; }
    // A new namespace never assigns a receipt time to old unverified arrays. TTL stays at most one hour.
    $ttl = defined( 'NALKKUL_CACHE_REALESTATE' ) ? max( 1, min( 3600, (int) NALKKUL_CACHE_REALESTATE ) ) : 3600;
    set_transient( $key, $result, $ttl ); $result['cached'] = false; return $result;
}
function nalkkul_re_format_amount( $amount ) {
    if ( $amount >= 10000 ) { $eok = floor( $amount / 10000 ); $rest = $amount % 10000; return $eok . '억' . ( $rest > 0 ? ' ' . number_format( $rest ) . '만' : '' ); }
    return number_format( $amount ) . '만';
}
function nalkkul_re_ajax_search() {
    check_ajax_referer( 'nalkkul_re_nonce', 'nonce' );
    foreach ( array( 'lawd_cd', 'deal_ymd', 'page' ) as $key ) { if ( isset( $_POST[$key] ) && ! is_string( $_POST[$key] ) ) { wp_send_json_error( array( 'message' => '조회 조건의 형식이 잘못되었습니다.' ) ); } }
    $result = nalkkul_re_fetch( $_POST['lawd_cd'] ?? '', $_POST['deal_ymd'] ?? '', $_POST['page'] ?? '1' );
    if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); }
    $result['fetched_at_kst'] = wp_date( 'Y-m-d H:i:s', $result['fetched_at'], new DateTimeZone( 'Asia/Seoul' ) );
    // Compatibility keys for historical consumers; these count only unmarked rows from this page.
    $valid = array_values( array_filter( $result['items'], static function ( $r ) { return ! $r['cancellation_marked']; } ) );
    $amounts = array_column( $valid, 'amount' ); $n = count( $valid );
    $result['summary'] = $n ? array( 'total' => count( $result['items'] ), 'avg' => nalkkul_re_format_amount( round( array_sum( $amounts ) / $n ) ), 'avg_raw' => round( array_sum( $amounts ) / $n ),
        'max' => nalkkul_re_format_amount( max( $amounts ) ), 'min' => nalkkul_re_format_amount( min( $amounts ) ), 'top3' => array() ) : null;
    wp_send_json_success( $result );
}
add_action( 'wp_ajax_nalkkul_re_search', 'nalkkul_re_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_re_search', 'nalkkul_re_ajax_search' );
add_action( 'template_redirect', static function () {
    if ( ! is_singular() ) { return; } $p = get_post();
    if ( $p && has_shortcode( $p->post_content, 'nalkkul_realestate' ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
        nocache_headers(); header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' ); header( 'X-Accel-Expires: 0' );
    }
}, 0 );
add_shortcode( 'nalkkul_realestate', static function () {
    wp_enqueue_script( 'nalkkul-real-estate', plugins_url( 'assets/real-estate.js', __FILE__ ), array(), '1.1.0', true );
    ob_start(); require __DIR__ . '/includes/real-estate-view.php'; return ob_get_clean();
} );
