<?php
/** Isolated regression tests. No WordPress database or real API requests. */
if ( PHP_SAPI !== 'cli' ) {
    http_response_code( 404 );
    exit;
}
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'NALKKUL_DATA_GO_KR_KEY', 'isolated-fixture-not-a-real-key' );
define( 'NALKKUL_CACHE_AIR', 86400 ); // The implementation must cap this at 30 minutes.

class WP_Error {
    public function __construct( public $code, public $message ) {}
    public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function wp_timezone() { return new DateTimeZone( 'UTC' ); }
function wp_date( $format, $timestamp, $timezone ) {
    return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format );
}
function current_time( $format ) { return gmdate( 'Y-m-d H:i:s' ); }
function get_transient( $key ) { return $GLOBALS['cache'][ $key ][0] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['cache'][ $key ] = array( $value, $ttl ); }
function delete_transient( $key ) { unset( $GLOBALS['cache'][ $key ] ); }
function get_option( $key ) { return $GLOBALS['options'][ $key ] ?? false; }
function update_option( $key, $value, $autoload ) { $GLOBALS['options'][ $key ] = $value; }
function wp_remote_get( $url, $args ) {
    $GLOBALS['requests']++;
    $GLOBALS['request_timeout'] = $args['timeout'];
    return $GLOBALS['response'];
}
function wp_remote_retrieve_response_code( $response ) { return $response['status']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function wp_unique_id( $prefix ) { static $id = 0; return $prefix . ++$id; }

require dirname( __DIR__ ) . '/wp-content/mu-plugins/air-quality.php';

function check( $condition, $description ) {
    if ( ! $condition ) {
        fwrite( STDERR, "FAIL: $description\n" );
        exit( 1 );
    }
    $GLOBALS['passed']++;
    echo "PASS: $description\n";
}
function reset_fixture() {
    $GLOBALS['cache'] = $GLOBALS['options'] = array();
    $GLOBALS['requests'] = 0;
}
function measurement( $age ) {
    return wp_date( 'Y-m-d H:i', time() - $age, new DateTimeZone( 'Asia/Seoul' ) );
}
function api_response( $items, $code = '00', $status = 200 ) {
    return array( 'status' => $status, 'body' => json_encode( array( 'response' => array(
        'header' => array( 'resultCode' => $code ),
        'body' => array( 'items' => $items, 'totalCount' => is_array( $items ) ? count( $items ) : 0 ),
    ) ) ) );
}
function station( $name, $age = 1800, $pm10 = '20', $pm25 = '10' ) {
    return array( 'stationName' => $name, 'dataTime' => measurement( $age ), 'pm10Value' => $pm10, 'pm25Value' => $pm25, 'o3Value' => '0.012' );
}
$GLOBALS['passed'] = 0;
reset_fixture();
$GLOBALS['response'] = api_response( array( station( '측정소 A' ), station( '측정소 B', 1800, '-', '-1' ) ) );
$data = nalkkul_aq_fetch_data( '서울' );
check( ! is_wp_error( $data ) && ! $data['is_stale'], 'normal API result is fresh' );
check( 2 === $data['count'] && null === $data['stations'][1]['pm25'], 'missing and negative values remain null; all stations retained' );
check( 20.0 === $data['avg_pm10'] && 10.0 === $data['avg_pm25'], 'averages exclude missing values' );
check( 8 === $GLOBALS['request_timeout'], 'upstream wait bounded at eight seconds' );
check( 1800 === $GLOBALS['cache'][ 'nalkkul_aq_' . md5( '서울' ) ][1], 'cache TTL capped at 30 minutes' );
check( false === get_transient( 'nalkkul_aq_retry_' . md5( '서울' ) ), 'success clears retry guard' );
nalkkul_aq_fetch_data( '서울' );
check( 1 === $GLOBALS['requests'], 'fresh cache hit does not call API again' );
check( strtotime( '2026-10-21 01:00:00 UTC' ) === nalkkul_aq_measurement_timestamp( '2026-10-21 10:00' ), 'measurement timestamps interpreted in KST, not WordPress UTC' );
check( 0 === nalkkul_aq_measurement_timestamp( '2026-02-30 10:00' ), 'invalid calendar timestamp rejected' );

$old_data = $data;
$old_data['stations'][1]['dataTime'] = measurement( 10800 );
$aged = nalkkul_aq_apply_data_status( $old_data );
check( $aged['is_stale'] && str_contains( $aged['stale_reason'], '2시간' ), 'mixed-age station results warn on the oldest measurement' );
check( str_contains( $aged['measurement_label'], ' ~ ' ), 'mixed measurement times displayed as a range' );
set_transient( 'nalkkul_aq_' . md5( '서울' ), $old_data, 1800 );
check( nalkkul_aq_fetch_data( '서울' )['is_stale'], 'cache hit re-evaluates measurement age' );
$unknown = $data;
$unknown['stations'][0]['dataTime'] = '';
check( nalkkul_aq_apply_data_status( $unknown )['is_stale'], 'unknown measurement time does not imply freshness' );
$future = $data;
$future['stations'][0]['dataTime'] = measurement( -3600 );
check( nalkkul_aq_apply_data_status( $future )['is_stale'], 'future measurement time warns' );

delete_transient( 'nalkkul_aq_' . md5( '서울' ) );
$GLOBALS['response'] = new WP_Error( 'http_request_failed', 'simulated timeout' );
$fallback = nalkkul_aq_fetch_data( '서울' );
check( $fallback['is_stale'] && 2 === $fallback['count'], 'timeout preserves last successful stations with warning' );
check( $data['fetched_at_ts'] === $fallback['fetched_at_ts'], 'fallback does not rewrite last collection time' );
check( nalkkul_aq_apply_data_status( $fallback )['is_stale'], 'cached failure warning is not reset to fresh' );
$request_count = $GLOBALS['requests'];
nalkkul_aq_fetch_data( '서울' );
check( $request_count === $GLOBALS['requests'], 'repeated failure uses five-minute backoff without another request' );
check( 300 === $GLOBALS['cache'][ 'nalkkul_aq_retry_' . md5( '서울' ) ][1], 'failure backoff expires after five minutes' );
ob_start();
nalkkul_aq_render_content( $fallback );
$html = ob_get_clean();
check( str_contains( $html, '최신 데이터 아님' ) && str_contains( $html, '한국시간 KST' ), 'fallback rendered with stale and timezone labels' );
check( str_contains( $html, wp_date( 'Y-m-d H:i:s', $data['fetched_at_ts'], new DateTimeZone( 'Asia/Seoul' ) ) ), 'collection epoch displayed in KST' );
$legacy = $fallback;
unset( $legacy['fetched_at_ts'] );
$legacy['fetched_at'] = '2026-10-21 01:50:40';
ob_start();
nalkkul_aq_render_content( $legacy );
$html = ob_get_clean();
check( str_contains( $html, '2026-10-21 10:50:40' ), 'legacy UTC snapshot collection time converted to KST' );

foreach ( array(
    'empty result' => api_response( array() ),
    'malformed items' => api_response( 'not-an-array' ),
    'invalid station' => api_response( array( 'not-a-station', array( 'stationName' => array() ) ) ),
    'API error' => api_response( array(), '30' ),
    'HTTP 503' => api_response( array(), '00', 503 ),
    'invalid JSON' => array( 'status' => 200, 'body' => '{' ),
) as $case => $response ) {
    delete_transient( 'nalkkul_aq_retry_' . md5( '서울' ) );
    $GLOBALS['response'] = $response;
    check( nalkkul_aq_fetch_data( '서울' )['is_stale'], "$case uses labeled fallback" );
    check( $data === get_option( 'nalkkul_aq_fallback_' . md5( '서울' ) ), "$case does not overwrite successful snapshot" );
}

delete_transient( 'nalkkul_aq_retry_' . md5( '서울' ) );
$GLOBALS['response'] = api_response( array( station( '복구 측정소' ) ) );
$recovered = nalkkul_aq_fetch_data( '서울' );
check( ! $recovered['is_stale'] && '복구 측정소' === $recovered['stations'][0]['name'], 'recovered API replaces fallback with fresh data' );
check( false === get_transient( 'nalkkul_aq_retry_' . md5( '서울' ) ), 'recovery clears failure backoff' );

reset_fixture();
$GLOBALS['response'] = api_response( array( station( '지연 측정소', 10800 ) ) );
$delayed = nalkkul_aq_fetch_data( '서울' );
check( $delayed['is_stale'], 'HTTP 200 and API success do not make old measurements fresh' );
check( nalkkul_aq_fetch_data( '서울' )['is_stale'] && 1 === $GLOBALS['requests'], 'delayed successful response remains labeled on cache hits' );
$GLOBALS['response'] = api_response( array( station( '인천 측정소' ) ) );
check( '인천' === nalkkul_aq_fetch_data( '인천' )['sido'] && 2 === $GLOBALS['requests'], 'second region has an independent cache and usable response' );

reset_fixture();
$GLOBALS['response'] = new WP_Error( 'http_request_failed', 'simulated timeout' );
check( is_wp_error( nalkkul_aq_fetch_data( '부산' ) ), 'failure without snapshot returns honest empty/error state' );
check( is_wp_error( nalkkul_aq_fetch_data( '부산' ) ) && 1 === $GLOBALS['requests'], 'empty/error state also respects retry backoff' );
reset_fixture();
$GLOBALS['response'] = api_response( array( station( '서울 측정소' ) ) );
check( '서울' === nalkkul_aq_fetch_data( 'invalid city' )['sido'], 'invalid input safely defaults to supported city' );

// Regression: the actual saved Seoul response on 2026-10-24 had40 instances of24:00.
foreach ( array(
    '2026-10-23 24:00' => '2026-10-23 15:00:00 UTC',
    '2026-01-31 24:00' => '2026-01-31 15:00:00 UTC',
    '2026-12-31 24:00' => '2026-12-31 15:00:00 UTC',
    '2024-02-29 24:00' => '2024-02-29 15:00:00 UTC',
    '2025-02-28 24:00' => '2025-02-28 15:00:00 UTC',
) as $raw => $utc ) {
    check( strtotime( $utc ) === nalkkul_aq_measurement_timestamp( $raw ), "KST day-end correctly normalized: $raw" );
}
foreach ( array( '2026-02-30 24:00', '2025-02-29 24:00', '0000-01-01 24:00', '2026-10-23 24:01', '2026-10-23 25:00', '2026-10-23 23:60', "2026-10-23 24:00\n", '', null, array(), '2026-10-23 24:00:00' ) as $invalid ) {
    check( 0 === nalkkul_aq_measurement_timestamp( $invalid ), 'Malformed calendar/time is not normalized as day-end: ' . json_encode( $invalid ) );
}
$date_cases = 0;
$dates_valid = true;
foreach ( array( 2024, 2025, 2026 ) as $year ) {
    for ( $month = 1; $month <= 12; $month++ ) {
        for ( $day = 1; checkdate( $month, $day, $year ); $day++ ) {
            $raw = sprintf( '%04d-%02d-%02d 24:00', $year, $month, $day );
            // Independent UTC arithmetic: local day-end is15:00 UTC on that same date.
            $dates_valid = $dates_valid && gmmktime( 15, 0, 0, $month, $day, $year ) === nalkkul_aq_measurement_timestamp( $raw );
            $date_cases++;
        }
    }
}
check( 1096 === $date_cases && $dates_valid, 'All1096 day-end dates across leap/common years match independent UTC oracle' );

reset_fixture();
$GLOBALS['response'] = api_response( array( station( '캐시 측정소' ) ) );
$clean = nalkkul_aq_fetch_data( '서울' );
$legacy_unknown = $clean;
unset( $legacy_unknown['is_fallback'] );
$legacy_unknown['is_stale'] = true;
$legacy_unknown['stale_reason'] = '일부 측정 시각을 확인할 수 없어 최신성을 보장할 수 없습니다.';
set_transient( 'nalkkul_aq_' . md5( '서울' ), $legacy_unknown, 1800 );
$requests_before = $GLOBALS['requests'];
$rechecked = nalkkul_aq_fetch_data( '서울' );
check( ! $rechecked['is_stale'], 'Previously derived unknown-time warning is recalculated, not sticky' );
check( ! isset( $rechecked['stale_reason'] ), 'Resolved derived warning is removed' );
check( $requests_before === $GLOBALS['requests'] && $clean['fetched_at_ts'] === $rechecked['fetched_at_ts'], 'Cache reinterpretation needs no new provider request or collection time' );
check( $legacy_unknown === get_transient( 'nalkkul_aq_' . md5( '서울' ) ), 'Cache migration is read-time reinterpretation, not synthetic source replacement' );
$preserved_failure = nalkkul_aq_apply_data_status( $clean, true, '현재 공공데이터 API에 연결하지 못했습니다.' );
check( nalkkul_aq_apply_data_status( $preserved_failure )['is_stale'], 'Real retrieval failure stays labeled even with recent valid measurements' );
check( nalkkul_aq_apply_data_status( $preserved_failure )['is_fallback'], 'Failure provenance is explicit and survives repeat rendering' );
$legacy_failure = $legacy_unknown;
$legacy_failure['stale_reason'] = '현재 공공데이터 API에 연결하지 못했습니다.';
check( nalkkul_aq_apply_data_status( $legacy_failure )['is_stale'], 'Legacy failure warning is not mistaken for resolved parser warning' );

$midnight_raw = wp_date( 'Y-m-d', strtotime( '-1 day', nalkkul_aq_measurement_timestamp( wp_date( 'Y-m-d', time(), new DateTimeZone( 'Asia/Seoul' ) ) . ' 00:00' ) ), new DateTimeZone( 'Asia/Seoul' ) ) . ' 24:00';
$midnight_data = $clean;
$midnight_data['stations'][0]['dataTime'] = $midnight_raw;
$midnight_data['is_stale'] = true;
$midnight_data['stale_reason'] = '일부 측정 시각을 확인할 수 없어 최신성을 보장할 수 없습니다.';
unset( $midnight_data['is_fallback'] );
$midnight_status = nalkkul_aq_apply_data_status( $midnight_data );
check( nalkkul_aq_measurement_timestamp( $midnight_raw ) === $midnight_status['measurement_at_ts'], 'Midnight station contributes a real observation epoch' );
check( ( time() - $midnight_status['measurement_at_ts'] > 7200 ) === $midnight_status['is_stale'], 'Midnight data freshness uses actual age, not receipt time or parser error' );
ob_start(); nalkkul_aq_render_content( $midnight_data ); $midnight_html = ob_get_clean();
check( str_contains( $midnight_html, 'data-source-time="' . $midnight_raw . '"' ), 'Original provider day-end notation retained separately' );
check( str_contains( $midnight_html, 'data-time="' . $midnight_status['measurement_label'] . '"' ), 'Row and CSV use the same normalized KST observation time' );
check( str_contains( $midnight_html, '24:00' ) && str_contains( $midnight_html, '다음 날 00:00' ), 'Day-end conversion is explained, not silently guessed' );
check( ! str_contains( $midnight_html, '기록 없음' ), 'Valid midnight is not displayed as missing' );

$mixed = $clean;
$mixed['stations'][] = $clean['stations'][0];
$mixed['stations'][1]['name'] = '시각 미제공 측정소';
$mixed['stations'][1]['dataTime'] = '';
$mixed['count'] = 2;
ob_start(); nalkkul_aq_render_content( $mixed ); $mixed_html = ob_get_clean();
$doc = new DOMDocument(); @$doc->loadHTML( $mixed_html ); $xpath = new DOMXPath( $doc );
check( 1 === $xpath->query( '//tr[@data-time=""]' )->length, 'Missing station time remains blank; never borrows another station/global time' );
check( str_contains( $mixed_html, '기록 없음' ) && str_contains( $mixed_html, '최신 데이터 아님' ), 'Truly missing measurement still has visible missing/freshness warning' );
check( str_contains( $mixed_html, '측정 시각을 확인할 수 없는 측정소: 1곳' ), 'Unknown-time coverage is explicit' );
check( ! str_contains( $mixed_html, '마지막으로 정상 수집한 측정값을 표시합니다.' ), 'Successful response with unknown times is not mislabeled as retrieval-failure fallback' );
$legacy_future = $clean;
unset( $legacy_future['is_fallback'] );
$legacy_future['is_stale'] = true;
$legacy_future['stale_reason'] = '제공기관 측정 시각이 현재보다 미래로 표시되어 확인이 필요합니다.';
check( ! nalkkul_aq_apply_data_status( $legacy_future )['is_stale'], 'A formerly future measurement is re-evaluated when clock catches up' );
echo $GLOBALS['passed'] . " assertions passed; no live database or API touched.\n";
