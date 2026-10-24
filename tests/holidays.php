<?php
/** Isolated runtime contracts. No WordPress bootstrap, real cache/DB or network. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'NALKKUL_DATA_GO_KR_KEY', 'isolated-fixture-not-a-real-key' );
class WP_Error { public function __construct( public $code, public $message ) {} public function get_error_message() { return $this->message; } }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
$cache = array(); $options = array(); $requests = array(); $response = null; $clock = time();
function get_transient( $key ) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient( $key, $v, $ttl ) { $GLOBALS['cache'][$key] = $v; return true; }
function delete_transient( $key ) { unset( $GLOBALS['cache'][$key] ); }
function get_option( $key ) { return $GLOBALS['options'][$key] ?? false; }
function update_option( $key, $v, $autoload = false ) { $GLOBALS['options'][$key] = $v; }
function wp_remote_get( $url, $args ) { $GLOBALS['requests'][] = array( $url, $args ); return $GLOBALS['response']; }
function wp_remote_retrieve_response_code( $v ) { return $v['code']; }
function wp_remote_retrieve_body( $v ) { return $v['body']; }
function wp_date( $format, $timestamp = null, $tz = null ) { return ( new DateTimeImmutable( '@' . ( $timestamp ?? $GLOBALS['clock'] ) ) )->setTimezone( $tz ?? new DateTimeZone( 'UTC' ) )->format( $format ); }
function add_shortcode( ...$v ) {}
function add_action( ...$v ) {}
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $v ) { return esc_html( $v ); }
require dirname( __DIR__ ) . '/wp-content/mu-plugins/holidays.php';
$checks = 0;
$ok = static function ( $v, $label ) use ( &$checks ) { if ( ! $v ) { throw new RuntimeException( $label ); } $checks++; };
$row = static fn( $date = 20270101, $name = '신정', $flag = 'Y' ) => array( 'locdate' => $date, 'dateName' => $name, 'isHoliday' => $flag, 'dateKind' => '01' );
$fixture = static fn( $rows, $total = null ) => array( 'response' => array( 'header' => array( 'resultCode' => '00' ), 'body' => array( 'pageNo' => 1, 'numOfRows' => 100, 'totalCount' => $total ?? count( $rows ), 'items' => array( 'item' => $rows ) ) ) );
$reset = static function () use ( &$cache, &$options, &$requests ) { $cache = $options = $requests = array(); };
$set_response = static function ( $data, $code = 200 ) use ( &$response ) { $response = array( 'code' => $code, 'body' => is_string( $data ) ? $data : json_encode( $data ) ); };
$normal = $fixture( array( $row() ) );
$p = nalkkul_hol_parse( json_encode( $normal ), 2027 );
$ok( ! is_wp_error( $p ) && $p['items'][0]['date'] === '2027-01-01', 'Valid date parsed' );
$merged = $fixture( array( $row(), $row( 20270101, '같은 날 다른 명칭' ), $row( 20270102, '비휴일', 'N' ) ) );
$p = nalkkul_hol_parse( json_encode( $merged ), 2027 );
$ok( count( $p['items'] ) === 1 && $p['nonholiday_rows'] === 1 && str_contains( $p['items'][0]['name'], '다른 명칭' ), 'Unique Y dates merge names; explicit N excluded' );
foreach ( array( 20270230, 20261301, 20260101, '2027-01-01', array() ) as $date ) {
    $ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $row( $date ) ) ) ), 2027 ) ), 'Invalid/crossyear date rejected' );
}
foreach ( array( 'locdate', 'dateName', 'isHoliday', 'dateKind' ) as $field ) {
    $badrow = $row(); unset( $badrow[$field] );
    $ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $badrow ) ) ), 2027 ) ), 'Missing required row field rejected:' . $field );
}
foreach ( array( 'yes', '', true, null, array() ) as $flag ) { $ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $row( 20270101, '신정', $flag ) ) ) ), 2027 ) ), 'Unknown holiday flag not defaulted to Y' ); }
foreach ( array( '', array(), "abc\n", str_repeat( '가', 201 ) ) as $name ) { $ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $row( 20270101, $name ) ) ) ), 2027 ) ), 'Invalid name rejected' ); }
$single = $normal; $single['response']['body']['items']['item'] = $row();
$ok( count( nalkkul_hol_parse( json_encode( $single ), 2027 )['items'] ) === 1, 'Single object response supported' );
$ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $row(), $row() ) ) ), 2027 ) ), 'Duplicate identical source rows rejected' );
foreach ( array( 'resultCode' => null, 'resultMsg' => 'source private diagnostic' ) as $field => $value ) {
    $bad = $normal; $bad['response']['header'] = array( $field => $value );
    $ok( is_wp_error( nalkkul_hol_parse( json_encode( $bad ), 2027 ) ), 'Explicit successful header required' );
}
foreach ( array( 'pageNo' => 2, 'totalCount' => 101, 'numOfRows' => 0, 'items' => null ) as $field => $value ) {
    $bad = $normal; $bad['response']['body'][$field] = $value;
    $ok( is_wp_error( nalkkul_hol_parse( json_encode( $bad ), 2027 ) ), 'Partial/inconsistent envelope rejected:' . $field );
}
$ok( is_wp_error( nalkkul_hol_parse( json_encode( $fixture( array( $row() ), 2 ) ), 2027 ) ), 'Count mismatch rejected' );
foreach ( array( '', array(), null ) as $items ) {
    $empty = $fixture( array() ); $empty['response']['body']['items'] = $items;
    $p = nalkkul_hol_parse( json_encode( $empty ), 2027 );
    $ok( ! is_wp_error( $p ) && $p['items'] === array(), 'Normal zero distinct from failure' );
}
foreach ( array( 2027.0, '2027x', array(), null, true, 0 ) as $year ) { $reset(); $ok( is_wp_error( nalkkul_hol_fetch_year( $year ) ) && count( $requests ) === 0, 'Invalid whole year stops before network' ); }
$reset(); $set_response( $normal );
$fresh = nalkkul_hol_fetch_year( 2027 );
$ok( $fresh['source_state'] === 'live' && count( $requests ) === 1, 'One successful provider request' );
$url = $requests[0][0]; parse_str( parse_url( $url, PHP_URL_QUERY ), $q );
$ok( str_starts_with( $url, 'https://apis.data.go.kr/' ) && $q['serviceKey'] === NALKKUL_DATA_GO_KR_KEY && $q['solYear'] === '2027' && $q['numOfRows'] === '100' && $q['pageNo'] === '1', 'HTTPS single encoded request /100 first page' );
$ok( $requests[0][1]['redirection'] === 0 && $requests[0][1]['timeout'] === 12 && $requests[0][1]['limit_response_size'] === 1048576, 'Bounded no-redirect transport' );
$again = nalkkul_hol_fetch_year( 2027 );
$ok( $again['source_state'] === 'cache' && $again['received_at'] === $fresh['received_at'] && count( $requests ) === 1, 'Cache reuse preserves actual receipt' );
$key = 'nalkkul_holidays_v2_2027'; $option = 'nalkkul_hol_verified_v2_2027';
$cache[$key]['received_at'] = time() - 86401; $options[$option] = $cache[$key]; $set_response( 'bad JSON' );
$fallback = nalkkul_hol_fetch_year( 2027 );
$ok( $fallback['source_state'] === 'fallback' && $fallback['received_at'] === $options[$option]['received_at'], 'Only verified limited-age fallback / no fake receipt' );
$ok( str_contains( nalkkul_hol_provenance( $fallback ), '현재 조회 실패' ), 'Fallback visible source warning' );
$n = count( $requests ); nalkkul_hol_fetch_year( 2027 ); $ok( count( $requests ) === $n, 'Failure retry backoff suppresses repeated provider request' );
foreach ( array( time() - 7 * 86400 - 1, time() + 3600 ) as $stamp ) {
    $options[$option]['received_at'] = $stamp;
    $ok( is_wp_error( nalkkul_hol_fetch_year( 2027 ) ), 'Overage/future fallback refused even in backoff' );
}
foreach ( array( 'schema' => 2, 'year' => 2026, 'items' => array(), 'api_rows' => -1 ) as $field => $value ) {
    $bad = $fresh; $bad[$field] = $value; $ok( ! nalkkul_hol_envelope_valid( $bad, 2027, 86400 ), 'Invalid normalized cache rejected:' . $field );
}
$bad = $fresh; $bad['items'][0]['date'] = '2027-02-30'; $ok( ! nalkkul_hol_envelope_valid( $bad, 2027, 86400 ), 'Tampered cached row rejected' );
$reset(); $cache['nalkkul_holidays_2027'] = array( $row() ); $options['nalkkul_hol_fallback_2027'] = array( $row() );
$response = new WP_Error( 'transport', 'private-key-bearing-url' );
$failure = nalkkul_hol_fetch_year( 2027 );
$ok( is_wp_error( $failure ) && ! str_contains( $failure->get_error_message(), 'private-key' ), 'Legacy/provenance-free data ignored / raw transport never shown' );
$ok( ! isset( $cache[$key] ) && ! isset( $options[$option] ), 'Failure not saved as success or verified fallback' );
$reset(); $set_response( $fixture( array() ) ); $empty = nalkkul_hol_fetch_year( 2027 );
$ok( $empty['source_state'] === 'live' && $empty['items'] === array(), 'Normal empty not replaced with fabricated built-in calendar' );
$clock = strtotime( '2026-12-31 15:05:00 UTC' );
$ok( nalkkul_hol_today()->format( 'Y-m-d' ) === '2027-01-01' && nalkkul_hol_dday( '2027-01-01' ) === 0, 'KST year boundary, not PHP UTC today' );
$ok( nalkkul_hol_dday( '2027-01-02' ) === 1, 'KST Dday next day' );
$clock = strtotime( '2026-10-31 16:00:00 UTC' );
$reset(); $cache['nalkkul_holidays_v2_2026'] = array_merge( $fresh, array( 'year' => 2026, 'items' => array( array( 'date'=>'2026-12-25','name'=>'기독탄신일','year'=>2026,'month'=>12,'day'=>25,'isHoliday'=>true ) ) ) );
$cache[$key] = $fresh;
$html = nalkkul_hol_shortcode();
$ok( str_contains( $html, '2027년 공휴일 미리보기' ) && str_contains( $html, '2026-11-01' ) && count( $requests ) === 0, 'November preview and KST reference with isolated valid cached years' );
$ok( ! str_contains( $html, '<h1' ) && str_contains( $html, '조회된 날짜 수' ) && str_contains( $html, '토·일 휴무 가정' ), 'No duplicateH1 / no official total or personal leave guarantee' );
$reset(); $response = new WP_Error( 'fail', 'private-key' ); $html = nalkkul_hol_shortcode();
$ok( str_contains( $html, '공휴일 자료를 확인할 수 없습니다' ) && ! str_contains( $html, '<div class="thol-calendar-grid">' ) && ! str_contains( $html, 'private-key' ), 'Unavailable data produces explicit error not successful calendar' );
$ok( ! function_exists( 'nalkkul_hol_builtin_data' ), 'Unverified built-in dates no longer used' );
$clock = strtotime( '2026-10-25 00:00:00 Asia/Seoul' );
$reset();
$old = array_merge( $fresh, array( 'year'=>2026, 'received_at'=>time()-86401, 'items'=>array( array( 'date'=>'2026-12-25','name'=>'기독탄신일','year'=>2026,'month'=>12,'day'=>25,'isHoliday'=>true ) ) ) );
$options['nalkkul_hol_verified_v2_2026'] = $old;
$response = new WP_Error( 'failed', 'do-not-disclose' ); $html = nalkkul_hol_shortcode();
$ok( str_contains( $html, '현재 조회 실패 — 이전에 검증한 응답 표시' ) && str_contains( $html, '최대 7일 이내의 이전 응답' ), 'SSR fallback calendar retains explicit stale warning' );
$ok( str_contains( $html, wp_date( 'Y-m-d H:i:s', $old['received_at'], new DateTimeZone( 'Asia/Seoul' ) ) ), 'SSR fallback original receipt not page load time' );
$reset(); $set_response( $fixture( array() ) ); $html = nalkkul_hol_shortcode();
$ok( str_contains( $html, '공휴일 표시(Y) 날짜가 반환되지 않았습니다' ) && ! str_contains( $html, '<div class="thol-next-holiday">' ), 'SSR true zero honest notice without fabricated next holiday' );
$clock = strtotime( '2026-10-31 16:00:00 UTC' );
$reset(); $cache['nalkkul_holidays_v2_2026'] = array_merge( $old, array( 'received_at'=>time() ) );
$response = new WP_Error( 'failed', 'do-not-disclose' ); $html = nalkkul_hol_shortcode();
$ok( str_contains( $html, '다음 연도는 자료를 확인할 수 없거나 표시할 날짜가 없어' ) && ! str_contains( $html, '2027년 공휴일 미리보기' ), 'Next-year failure visible, no built-in preview' );
echo "$checks holiday assertions passed; isolated fixtures only, no real DB/API.\n";
