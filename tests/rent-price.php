<?php
/** Isolated rent tool regression suite. No real WordPress DB/API requests. */
if ( PHP_SAPI !== 'cli' ) {
    http_response_code( 404 );
    exit;
}
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'NALKKUL_DATA_GO_KR_KEY', 'isolated-fixture-not-a-real-key' );
class WP_Error {
    public function __construct( public $code, public $message ) {}
    public function get_error_message() { return $this->message; }
}
class RentJsonResponse extends RuntimeException {
    public function __construct( public $payload ) { parent::__construct( 'JSON response' ); }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( ...$args ) {}
function add_shortcode( $name, $callback ) { $GLOBALS['shortcodes'][ $name ] = $callback; }
function get_transient( $key ) { return $GLOBALS['cache'][ $key ][0] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['cache'][ $key ] = array( $value, $ttl ); }
function wp_remote_get( $url, $args ) {
    $GLOBALS['requests']++;
    parse_str( parse_url( $url, PHP_URL_QUERY ), $GLOBALS['request_query'] );
    return $GLOBALS['response'];
}
function wp_remote_retrieve_response_code( $response ) { return $response['status']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function wp_date( $format, $timestamp, $timezone ) { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format ); }
function check_ajax_referer( ...$args ) {}
function sanitize_text_field( $value ) { return trim( strip_tags( $value ) ); }
function wp_send_json_success( $data ) { throw new RentJsonResponse( array( 'success' => true, 'data' => $data ) ); }
function wp_send_json_error( $data ) { throw new RentJsonResponse( array( 'success' => false, 'data' => $data ) ); }
function wp_create_nonce( $action ) { return 'isolated-nonce-fixture'; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_js( $value ) { return addslashes( $value ); }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
require dirname( __DIR__ ) . '/wp-content/mu-plugins/rent-price.php';

$passed = 0;
function check_rent( $ok, $message ) {
    if ( ! $ok ) { fwrite( STDERR, 'FAIL: ' . $message . "\n" ); exit( 1 ); }
    $GLOBALS['passed']++;
    echo 'PASS: ' . $message . "\n";
}
function rent_reset() { $GLOBALS['cache'] = array(); $GLOBALS['requests'] = 0; }
function rent_item( $name, $deposit, $monthly ) {
    return array( 'aptNm' => $name, 'excluUseAr' => '84.5', 'deposit' => $deposit, 'monthlyRent' => $monthly, 'floor' => '5', 'dealDay' => '9', 'buildYear' => '2010' );
}
function rent_response( $items, $code = '00', $status = 200 ) {
    return array( 'status' => $status, 'body' => json_encode( array( 'response' => array(
        'header' => array( 'resultCode' => $code ),
        'body' => array( 'items' => array( 'item' => $items ), 'totalCount' => count( $items ) ),
    ) ) ) );
}
function rent_ajax( $region = '11680', $month = '202609' ) {
    $_POST = array( 'lawd_cd' => $region, 'deal_ymd' => $month );
    try { nalkkul_rent_ajax_search(); } catch ( RentJsonResponse $e ) { return $e->payload; }
    throw new RuntimeException( 'Missing JSON response' );
}

rent_reset();
$GLOBALS['response'] = rent_response( array( rent_item( '가상 단지 A', '50,000', '0' ), rent_item( '가상 단지 B', '10,000', '100' ), rent_item( '가상 단지 C', '20,000', '200' ) ) );
$data = nalkkul_rent_fetch( '11680', '202609' );
check_rent( 3 === count( $data ) && 50000 === $data[0]['deposit'], 'numeric values parsed from real-format fixture' );
check_rent( '전세' === $data[0]['rent_type'] && '월세' === $data[1]['rent_type'], 'rent classification follows monthly amount' );
check_rent( '1' === $GLOBALS['request_query']['pageNo'] && '100' === $GLOBALS['request_query']['numOfRows'], 'request remains first page with 100-row cap' );
check_rent( 3600 === $GLOBALS['cache']['nalkkul_rent_v2_11680_202609'][1], 'data cache stays one hour' );
nalkkul_rent_fetch( '11680', '202609' );
check_rent( 1 === $GLOBALS['requests'], 'same condition uses data cache' );
$result = rent_ajax();
check_rent( $result['success'] && 3 === $result['data']['summary']['total'], 'AJAX summary counts loaded results only' );
check_rent( '5억' === $result['data']['summary']['jeonse_avg'] && '150만원' === $result['data']['summary']['wolse_avg'], 'separate arithmetic averages retained' );
check_rent( '서울 강남구' === $result['data']['query']['region'] && '202609' === $result['data']['query']['deal_ymd'], 'result carries its own immutable query conditions' );
check_rent( wp_date( 'Y-m-d H:i', time(), new DateTimeZone( 'Asia/Seoul' ) ) === substr( $result['data']['query']['checked_at_kst'], 0, 16 ), 'response check timestamp explicitly uses KST' );

foreach ( array( '202600', '202613', '000001', '20261', '<bad>' ) as $bad_month ) {
    $before = $GLOBALS['requests'];
    $error = nalkkul_rent_fetch( '11680', $bad_month );
    check_rent( is_wp_error( $error ) && 'bad_date' === $error->code && $before === $GLOBALS['requests'], 'invalid calendar month rejected without network: ' . $bad_month );
}
check_rent( is_wp_error( nalkkul_rent_fetch( '99999', '202609' ) ), 'unsupported region rejected' );
rent_reset();
$GLOBALS['response'] = rent_response( array() );
$empty = rent_ajax();
check_rent( $empty['success'] && array() === $empty['data']['items'] && null === $empty['data']['summary'], 'empty result is not fabricated or treated as API failure' );
check_rent( '202609' === $empty['data']['query']['deal_ymd'], 'empty response retains query context' );

foreach ( array(
    'timeout' => new WP_Error( 'http_request_failed', 'simulated timeout' ),
    'authorization failure' => rent_response( array(), '00', 403 ),
    'provider error' => rent_response( array(), '22' ),
    'malformed response' => array( 'status' => 200, 'body' => '{' ),
    'empty HTTP body' => array( 'status' => 200, 'body' => '' ),
) as $case => $response ) {
    rent_reset();
    $GLOBALS['response'] = $response;
    $failed = rent_ajax();
    check_rent( ! $failed['success'] && ! isset( $failed['data']['items'] ), "$case is an error, not an invented result list" );
    check_rent( false === get_transient( 'nalkkul_rent_v2_11680_202609' ), "$case is not cached as success" );
}
rent_reset();
$GLOBALS['response'] = array( 'status' => 200, 'body' => '<response><header><resultCode>000</resultCode></header><body><totalCount>1</totalCount><items><item><aptNm>가상 XML 단지</aptNm><excluUseAr>59</excluUseAr><deposit>30,000</deposit><monthlyRent>0</monthlyRent><dealDay>1</dealDay></item></items></body></response>' );
check_rent( 1 === count( nalkkul_rent_fetch( '11110', '202609' ) ), 'XML provider response still parses' );
ob_start();
echo $GLOBALS['shortcodes']['nalkkul_rentprice']();
$html = ob_get_clean();
$body = require dirname( __DIR__ ) . '/content/pages/774-rent-price.php';
preg_match( '/<select id="tg-rp-month"[^>]*>([\s\S]*?)<\/select>/', $html, $month_select );
check_rent( 25 === count( nalkkul_rent_regions() ) && 6 === substr_count( $month_select[1] ?? '', '<option ' ), 'Seoul regions and six-month selector rendered' );
foreach ( array( '750만원', '총 4년 거주 보장', '보증료는 연', '전세자금대출 이자가 월세보다', '전월세 가이드 - 알아야 할 모든 것' ) as $claim ) {
    check_rent( ! str_contains( $html . $body, $claim ), 'unsupported claim absent: ' . $claim );
}
check_rent( str_contains( $html, '불러온 거래 수' ) && ! str_contains( $html, '총 거래건수' ), 'summary no longer implies official overall transaction count' );
check_rent( str_contains( $html, 'var ym=resultQuery.deal_ymd;' ), 'table dates derive from returned query, not edited selector' );
check_rent( str_contains( $html, "selMonth.disabled=true" ) && str_contains( $html, "selMonth.disabled=false" ), 'query controls restored after request' );
check_rent( str_contains( $body, '최초 수집 시각이 아닙니다' ) && str_contains( $body, '최대 1시간' ), 'response timestamp and cache limits explained honestly' );
check_rent( 1 === substr_count( $body, '[nalkkul_rentprice]' ), 'page includes exactly one functional shortcode' );
echo "$passed assertions passed; isolated fixtures only, no live DB/API touched.\n";
