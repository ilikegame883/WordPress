<?php
/** Normal-cache observation, not forced refresh or a provider availability guarantee. */
if ( PHP_SAPI !== 'cli' || ! defined( 'ABSPATH' ) ) {
    http_response_code( 404 );
    exit;
}
$trace = array();
$current_region = '';
add_action( 'http_api_debug', static function ( $response, $context, $class, $args, $url ) use ( &$trace, &$current_region ) {
    if ( 'response' !== $context || ! str_starts_with( $url, 'https://apis.data.go.kr/B552584/ArpltnInforInqireSvc/getCtprvnRltmMesureDnsty?' ) ) {
        return;
    }
    // Never output the URL, request arguments, key, raw response or error message.
    $entry = array( 'region' => $current_region, 'http' => is_wp_error( $response ) ? null : wp_remote_retrieve_response_code( $response ) );
    $body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
    $entry['api_code'] = $body['response']['header']['resultCode'] ?? null;
    $items = $body['response']['body']['items'] ?? array();
    $entry['row_count'] = is_array( $items ) ? count( $items ) : null;
    $entry['raw_times'] = array();
    foreach ( is_array( $items ) ? $items : array() as $item ) {
        $time = is_array( $item ) && is_string( $item['dataTime'] ?? null ) ? $item['dataTime'] : '[missing]';
        $entry['raw_times'][ $time ] = ( $entry['raw_times'][ $time ] ?? 0 ) + 1;
    }
    $trace[] = $entry;
}, 10, 5 );
$observations = array();
foreach ( array( '서울', '인천' ) as $region ) {
    $current_region = $region;
    $before = get_option( 'nalkkul_aq_fallback_' . md5( $region ) );
    $data = nalkkul_aq_fetch_data( $region );
    if ( is_wp_error( $data ) ) {
        $observations[] = array( 'region' => $region, 'state' => 'unavailable', 'error_code' => $data->get_error_code() );
        continue;
    }
    $raw_times = array();
    foreach ( $data['stations'] as $row ) {
        $raw = is_string( $row['dataTime'] ?? null ) ? $row['dataTime'] : '[missing]';
        $raw_times[ $raw ] = ( $raw_times[ $raw ] ?? 0 ) + 1;
    }
    ob_start(); nalkkul_aq_render_content( $data ); $html = ob_get_clean();
    $doc = new DOMDocument(); @$doc->loadHTML( '<?xml encoding="UTF-8">' . $html ); $xpath = new DOMXPath( $doc );
    $observations[] = array(
        'region' => $region, 'rows' => $data['count'], 'total' => $data['total_count'],
        'raw_times' => $raw_times, 'measurement_label' => $data['measurement_label'],
        'oldest_epoch' => $data['measurement_at_ts'], 'unknown_times' => $data['unknown_time_count'],
        'day_end_count' => $data['day_end_count'], 'is_stale' => $data['is_stale'],
        'is_fallback' => $data['is_fallback'], 'stale_reason' => $data['stale_reason'] ?? null,
        'receipt_kst' => wp_date( 'Y-m-d H:i:s', $data['fetched_at_ts'], new DateTimeZone( 'Asia/Seoul' ) ),
        'receipt_advanced' => ( $before['fetched_at_ts'] ?? 0 ) < $data['fetched_at_ts'],
        'rendered_rows' => $xpath->query( '//tr[@data-time]' )->length,
        'rendered_unknown' => $xpath->query( '//tr[@data-time=""]' )->length,
        'rendered_first_time' => $xpath->evaluate( 'string((//tr[@data-time])[1]/@data-time)' ),
        'rendered_first_source_time' => $xpath->evaluate( 'string((//tr[@data-time])[1]/@data-source-time)' ),
    );
}
echo wp_json_encode( array( 'observed_kst' => wp_date( 'Y-m-d H:i:s', time(), new DateTimeZone( 'Asia/Seoul' ) ), 'provider_requests' => count( $trace ), 'trace' => $trace, 'observations' => $observations, 'scope' => 'Normal cache path only; may update its normal transient/last-success snapshot. No forced refresh, page mutation, key output or account action.' ), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ) . PHP_EOL;
