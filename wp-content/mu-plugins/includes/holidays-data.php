<?php
/** Validated special-day data; never promotes old provenance-free arrays. */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }

function nalkkul_hol_error() {
    return new WP_Error( 'holiday_unavailable', '공휴일 자료를 확인할 수 없습니다. 공식 달력자료를 확인하거나 잠시 후 다시 이용해주세요.' );
}

function nalkkul_hol_valid_year( $year ) {
    return ( is_int( $year ) || is_string( $year ) ) && preg_match( '/^[12][0-9]{3}$/D', (string) $year );
}

function nalkkul_hol_uint( $value ) {
    return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/^(0|[1-9][0-9]{0,5})$/D', (string) $value ) ? (int) $value : null;
}

function nalkkul_hol_parse( $raw, $year ) {
    $json = json_decode( $raw, true );
    if ( ! is_array( $json ) || ! in_array( $json['response']['header']['resultCode'] ?? null, array( '00', '000' ), true ) ) { return nalkkul_hol_error(); }
    $body = $json['response']['body'] ?? null;
    if ( ! is_array( $body ) ) { return nalkkul_hol_error(); }
    $total = nalkkul_hol_uint( $body['totalCount'] ?? null );
    $size = nalkkul_hol_uint( $body['numOfRows'] ?? null );
    if ( $total === null || $total > 100 || $size === null || $size > 100 || $size < $total || nalkkul_hol_uint( $body['pageNo'] ?? null ) !== 1 || ! array_key_exists( 'items', $body ) ) { return nalkkul_hol_error(); }
    $rows = is_array( $body['items'] ) ? ( $body['items']['item'] ?? null ) : null;
    if ( $total === 0 && in_array( $body['items'], array( '', null, array() ), true ) ) { $rows = array(); }
    if ( is_array( $rows ) && isset( $rows['locdate'] ) ) { $rows = array( $rows ); }
    if ( ! is_array( $rows ) || ! array_is_list( $rows ) || count( $rows ) !== $total ) { return nalkkul_hol_error(); }
    $dates = array(); $seen = array(); $excluded = 0;
    foreach ( $rows as $row ) {
        if ( ! is_array( $row ) || ! ( is_int( $row['locdate'] ?? null ) || is_string( $row['locdate'] ?? null ) ) ) { return nalkkul_hol_error(); }
        $date = (string) $row['locdate']; $name = $row['dateName'] ?? null; $flag = $row['isHoliday'] ?? null;
        if ( ! preg_match( '/^[0-9]{8}$/D', $date ) || substr( $date, 0, 4 ) !== (string) $year
            || ! checkdate( (int) substr( $date, 4, 2 ), (int) substr( $date, 6, 2 ), (int) $year )
            || ! is_string( $name ) || trim( $name ) === '' || mb_strlen( $name ) > 200 || preg_match( '/[\x00-\x1f\x7f]/', $name )
            || ! in_array( $flag, array( 'Y', 'N' ), true ) || ( $row['dateKind'] ?? null ) !== '01' ) { return nalkkul_hol_error(); }
        $identity = $date . '|' . $name;
        if ( isset( $seen[$identity] ) ) { return nalkkul_hol_error(); }
        $seen[$identity] = true;
        if ( $flag === 'N' ) { $excluded++; continue; }
        $dates[$date][] = trim( $name );
    }
    ksort( $dates ); $items = array();
    foreach ( $dates as $date => $names ) {
        $date = (string) $date;
        $items[] = array( 'date' => substr( $date, 0, 4 ) . '-' . substr( $date, 4, 2 ) . '-' . substr( $date, 6, 2 ), 'name' => implode( ' · ', array_unique( $names ) ), 'isHoliday' => true, 'year' => (int) $year, 'month' => (int) substr( $date, 4, 2 ), 'day' => (int) substr( $date, 6, 2 ) );
    }
    return array( 'items' => $items, 'api_rows' => $total, 'nonholiday_rows' => $excluded );
}

function nalkkul_hol_envelope_valid( $value, $year, $max_age ) {
    if ( ! is_array( $value ) || ( $value['schema'] ?? null ) !== 1 || ( $value['year'] ?? null ) !== (int) $year
        || ! is_int( $value['received_at'] ?? null ) || $value['received_at'] > time() || time() - $value['received_at'] > $max_age
        || ! is_array( $value['items'] ?? null ) || ! array_is_list( $value['items'] )
        || ! is_int( $value['api_rows'] ?? null ) || $value['api_rows'] < 0 || $value['api_rows'] > 100
        || ! is_int( $value['nonholiday_rows'] ?? null ) || $value['nonholiday_rows'] < 0 || $value['nonholiday_rows'] > $value['api_rows']
        || count( $value['items'] ) > $value['api_rows'] - $value['nonholiday_rows']
        || ( $value['api_rows'] > $value['nonholiday_rows'] && count( $value['items'] ) === 0 ) ) { return false; }
    $previous = '';
    foreach ( $value['items'] as $item ) {
        if ( ! is_array( $item ) || ( $item['year'] ?? null ) !== (int) $year || ( $item['isHoliday'] ?? null ) !== true
            || ! is_int( $item['month'] ?? null ) || ! is_int( $item['day'] ?? null ) || ! checkdate( $item['month'], $item['day'], (int) $year )
            || ( $item['date'] ?? null ) !== sprintf( '%04d-%02d-%02d', $year, $item['month'], $item['day'] ) || $item['date'] <= $previous
            || ! is_string( $item['name'] ?? null ) || trim( $item['name'] ) === '' || mb_strlen( $item['name'] ) > 1000 ) { return false; }
        $previous = $item['date'];
    }
    return true;
}

function nalkkul_hol_fetch_year( $year ) {
    if ( ! nalkkul_hol_valid_year( $year ) ) { return nalkkul_hol_error(); }
    $year = (int) $year;
    $key = 'nalkkul_holidays_v2_' . $year;
    $cached = get_transient( $key );
    if ( nalkkul_hol_envelope_valid( $cached, $year, 86400 ) ) { return array_merge( $cached, array( 'source_state' => 'cache' ) ); }
    $fallback_key = 'nalkkul_hol_verified_v2_' . $year;
    $fallback = get_option( $fallback_key );
    $fallback_valid = nalkkul_hol_envelope_valid( $fallback, $year, 7 * 86400 );
    if ( get_transient( $key . '_retry' ) !== false ) { return $fallback_valid ? array_merge( $fallback, array( 'source_state' => 'fallback' ) ) : nalkkul_hol_error(); }
    $parsed = nalkkul_hol_error();
    if ( defined( 'NALKKUL_DATA_GO_KR_KEY' ) && is_string( NALKKUL_DATA_GO_KR_KEY ) && NALKKUL_DATA_GO_KR_KEY !== '' ) {
        $url = 'https://apis.data.go.kr/B090041/openapi/service/SpcdeInfoService/getRestDeInfo?' . http_build_query( array( 'serviceKey' => NALKKUL_DATA_GO_KR_KEY, 'solYear' => $year, 'pageNo' => 1, 'numOfRows' => 100, '_type' => 'json' ), '', '&', PHP_QUERY_RFC3986 );
        $response = wp_remote_get( $url, array( 'timeout' => 12, 'redirection' => 0, 'limit_response_size' => 1048576, 'headers' => array( 'User-Agent' => 'nalkkul.com public-data utility' ) ) );
        if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) { $parsed = nalkkul_hol_parse( wp_remote_retrieve_body( $response ), $year ); }
    }
    if ( is_wp_error( $parsed ) ) {
        set_transient( $key . '_retry', true, 300 );
        return $fallback_valid ? array_merge( $fallback, array( 'source_state' => 'fallback' ) ) : nalkkul_hol_error();
    }
    $envelope = array_merge( $parsed, array( 'schema' => 1, 'year' => $year, 'received_at' => time() ) );
    set_transient( $key, $envelope, 86400 );
    update_option( $fallback_key, $envelope, false );
    delete_transient( $key . '_retry' );
    return array_merge( $envelope, array( 'source_state' => 'live' ) );
}

function nalkkul_hol_today() {
    return new DateTimeImmutable( wp_date( 'Y-m-d', null, new DateTimeZone( 'Asia/Seoul' ) ), new DateTimeZone( 'Asia/Seoul' ) );
}

function nalkkul_hol_provenance( $data ) {
    $labels = array( 'live' => 'API 응답 확인', 'cache' => '저장된 API 응답 재사용', 'fallback' => '현재 조회 실패 — 이전에 검증한 응답 표시' );
    return ( $labels[$data['source_state']] ?? '자료 상태 미상' ) . ' · 서버 수신 시각(KST): ' . wp_date( 'Y-m-d H:i:s', $data['received_at'], new DateTimeZone( 'Asia/Seoul' ) );
}
