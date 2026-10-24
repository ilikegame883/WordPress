<?php
/** Current contract acceptance in isolated memory; never loads WordPress or actual APIs. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', '/isolated-re/' ); define( 'NALKKUL_DATA_GO_KR_KEY', 'SYNTHETIC-NOT-A-CREDENTIAL' );
class WP_Error { public function __construct( public $code, public $message ) {} public function get_error_message() { return $this->message; } }
class ReJson extends RuntimeException { public function __construct( public $payload ) { parent::__construct( 'JSON exit' ); } }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function add_action( ...$args ) {}
function add_shortcode( $name, $fn ) { $GLOBALS['shortcodes'][$name] = $fn; }
function get_transient( $k ) { return $GLOBALS['cache'][$k] ?? false; }
function set_transient( $k, $v, $ttl ) { $GLOBALS['cache'][$k] = $v; $GLOBALS['ttls'][$k] = $ttl; }
function wp_safe_remote_get( $url, $args ) { $GLOBALS['calls'][] = array( $url, $args ); return $GLOBALS['response']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function wp_remote_retrieve_response_code( $r ) { return $r['status']; }
function wp_date( $format, $epoch, $tz ) { return ( new DateTimeImmutable( '@' . $epoch ) )->setTimezone( $tz )->format( $format ); }
function check_ajax_referer( ...$args ) {}
function wp_send_json_success( $v ) { throw new ReJson( array( 'success' => true, 'data' => $v ) ); }
function wp_send_json_error( $v ) { throw new ReJson( array( 'success' => false, 'data' => $v ) ); }
function wp_enqueue_script( ...$args ) {}
function plugins_url( $path, $file ) { return 'https://example.test/' . $path; }
function admin_url( $path ) { return 'https://example.test/' . $path; }
function wp_create_nonce( $action ) { return 'fixture-nonce'; }
function esc_attr( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $v ) { return esc_attr( $v ); }
function esc_url( $v ) { return esc_attr( $v ); }
require dirname( __DIR__ ) . '/wp-content/mu-plugins/real-estate.php';
$checks = 0;
function re_ok( $v, $label ) { $GLOBALS['checks']++; if ( ! $v ) { throw new RuntimeException( $label ); } }
function re_row( $changes = array() ) {
    $fields = array_merge( array( 'aptNm' => '가상 단지', 'aptSeq' => '11110-FIXTURE', 'umdNm' => '가상동', 'dealAmount' => '60,000', 'excluUseAr' => '84.5', 'dealYear' => '2026', 'dealMonth' => '9', 'dealDay' => '9', 'floor' => '5', 'buildYear' => '2010', 'cdealType' => '', 'cdealDay' => '' ), $changes );
    $xml = '<item>'; foreach ( $fields as $k => $v ) { if ( $v !== null ) { $xml .= '<' . $k . '>' . htmlspecialchars( (string) $v, ENT_QUOTES, 'UTF-8' ) . '</' . $k . '>'; } } return $xml . '</item>';
}
function re_response( $rows, $total = 1, $page = 1, $size = 100, $code = '000' ) { return '<response><header><resultCode>' . $code . '</resultCode></header><body><pageNo>' . $page . '</pageNo><numOfRows>' . $size . '</numOfRows><totalCount>' . $total . '</totalCount><items>' . $rows . '</items></body></response>'; }
function re_reset( $body = null, $status = 200 ) { $GLOBALS['cache'] = $GLOBALS['calls'] = $GLOBALS['ttls'] = array(); $GLOBALS['response'] = array( 'status' => $status, 'body' => $body ?? re_response( re_row() ) ); }
function re_ajax( $changes = array() ) { $_POST = array_merge( array( 'lawd_cd' => '11110', 'deal_ymd' => '202609', 'page' => '1' ), $changes ); try { nalkkul_re_ajax_search(); } catch ( ReJson $e ) { return $e->payload; } throw new RuntimeException( 'No JSON exit' ); }
re_reset(); $r = nalkkul_re_fetch( '11110', '202609' );
re_ok( ! is_wp_error( $r ) && count( $r['items'] ) === 1 && $r['items'][0]['amount'] === 60000 && $r['items'][0]['area'] === 84.5, 'Normal parsed values' );
re_ok( $r['items'][0]['deal_date'] === '2026-09-09' && $r['query']['deal_ymd'] === '202609', 'Actual date and immutable query' );
re_ok( $r['items'][0]['cancellation_marked'] === false && $r['total_count'] === 1 && $r['received_count'] === 1 && ! $r['has_more'], 'Unmarked fields/counts retained' );
re_ok( parse_url( $GLOBALS['calls'][0][0], PHP_URL_SCHEME ) === 'https' && $GLOBALS['calls'][0][1]['redirection'] === 0, 'HTTPS only/no fallback redirect' );
parse_str( parse_url( $GLOBALS['calls'][0][0], PHP_URL_QUERY ), $params );
re_ok( $params['serviceKey'] === NALKKUL_DATA_GO_KR_KEY && $params['pageNo'] === '1' && $params['numOfRows'] === '100', 'One encoding/explicit page size' );
$cached = nalkkul_re_fetch( '11110', '202609' );
re_ok( count( $GLOBALS['calls'] ) === 1 && $cached['cached'] && $cached['fetched_at'] === $r['fetched_at'], 'Cache preserves real receipt' );
re_ok( $GLOBALS['ttls']['nalkkul_re_v3_11110_202609_1'] <= 3600, 'TTL bounded1hour' );
$GLOBALS['cache']['nalkkul_re_v3_11110_202609_1']['query']['lawd_cd'] = '11680'; nalkkul_re_fetch( '11110', '202609' ); re_ok( count( $GLOBALS['calls'] ) === 2, 'Wrong-query cache rejected' );
$GLOBALS['cache']['nalkkul_re_v3_11110_202609_1']['fetched_at'] = time() - 3601; nalkkul_re_fetch( '11110', '202609' ); re_ok( count( $GLOBALS['calls'] ) === 3, 'Old receipt not relabeled fresh' );
$GLOBALS['cache']['nalkkul_re_v3_11110_202609_1']['has_more'] = true; nalkkul_re_fetch( '11110', '202609' ); re_ok( count( $GLOBALS['calls'] ) === 4, 'Inconsistent cache paging rejected' );
unset( $GLOBALS['cache']['nalkkul_re_v3_11110_202609_1']['items'][0]['area'] ); nalkkul_re_fetch( '11110', '202609' ); re_ok( count( $GLOBALS['calls'] ) === 5, 'Incomplete normalized cache row rejected' );
foreach ( array( '202613', '202600', '000001', '20269', '202609x', array() ) as $month ) { re_reset(); re_ok( is_wp_error( nalkkul_re_fetch( '11110', $month ) ) && ! $GLOBALS['calls'], 'Invalid calendar/type before network' ); }
foreach ( array( 0, '-1', '1.5', '100001', array() ) as $page ) { re_reset(); re_ok( is_wp_error( nalkkul_re_fetch( '11110', '202609', $page ) ) && ! $GLOBALS['calls'], 'Invalid page before network' ); }
re_reset(); re_ok( is_wp_error( nalkkul_re_fetch( array(), '202609' ) ) && ! $GLOBALS['calls'], 'Invalid region type' );
foreach ( array( 'missing code' => re_response( re_row(), 1, 1, 100, '' ), 'provider error' => re_response( '', 0, 1, 100, '22' ), 'positive total/no rows' => re_response( '', 1 ), 'page mismatch' => re_response( re_row(), 101, 2 ), 'invalid count' => str_replace( '<totalCount>1</totalCount>', '<totalCount>oops</totalCount>', re_response( re_row() ) ), 'malformedXML' => '<', 'DOCTYPE' => '<!DOCTYPE response [<!ENTITY x SYSTEM "file:///not-read">]>' . re_response( re_row() ) ) as $label => $body ) {
    re_reset( $body ); $v = re_ajax(); re_ok( ! $v['success'] && ! get_transient( 'nalkkul_re_v3_11110_202609_1' ), $label . ' not cached as success' );
}
foreach ( array( null, '', 'abc', '0', '-10', '1e5', '10,00', '1000000000000' ) as $amount ) { re_reset( re_response( re_row( array( 'dealAmount' => $amount ) ) ) ); re_ok( ! re_ajax()['success'], 'Missing/malformed price not zero' ); }
foreach ( array( array( 'aptNm' => '' ), array( 'aptSeq' => null ), array( 'dealYear' => '2025' ), array( 'dealDay' => '31' ), array( 'dealMonth' => '13' ) ) as $changes ) { re_reset( re_response( re_row( $changes ) ) ); re_ok( ! re_ajax()['success'], 'Invalid identity/date/month never shown as normal' ); }
re_reset( re_response( re_row() . re_row( array( 'dealAmount' => 'bad' ) ), 2 ) ); $v = re_ajax()['data']; re_ok( count( $v['items'] ) === 1 && $v['received_count'] === 2 && $v['rejected_count'] === 1, 'Partial rejected count explicit' );
re_reset( re_response( re_row( array( 'excluUseAr' => null, 'floor' => null, 'buildYear' => null ) ) ) ); $v = re_ajax()['data']['items'][0]; re_ok( $v['area'] === null && $v['area_pyung'] === null && $v['floor'] === null && $v['build_year'] === null, 'Optional missing stays unknown' );
re_reset( re_response( re_row( array( 'cdealType' => 'UNKNOWN', 'cdealDay' => 'raw-date' ) ) ) ); $v = re_ajax()['data']; re_ok( $v['items'][0]['cancellation_marked'] && $v['items'][0]['cancel_type'] === 'UNKNOWN' && $v['summary'] === null, 'Unknown nonempty mark retained/excluded, not called valid' );
re_reset( re_response( '', 0 ) ); $v = re_ajax(); re_ok( $v['success'] && $v['data']['items'] === array() && ! $v['data']['has_more'], 'Real-format normal zero distinct' );
re_reset( re_response( str_repeat( re_row(), 21 ), 121, 2, 21 ) ); $v = re_ajax( array( 'page' => '2' ) ); re_ok( $v['success'] && $v['data']['received_count'] === 21 && ! $v['data']['has_more'], 'Last page actual-size21 supported' );
re_reset( re_response( str_repeat( re_row(), 100 ), 121 ) ); $v = re_ajax()['data']; re_ok( $v['has_more'] && $v['total_count'] === 121 && $v['received_count'] === 100, 'Partial page and provider total distinct' );
foreach ( array( 302, 403, 500 ) as $status ) { re_reset( re_response( re_row() ), $status ); re_ok( ! re_ajax()['success'] && count( $GLOBALS['calls'] ) === 1, 'HTTP failure no old alternate API' ); }
re_reset(); $GLOBALS['response'] = new WP_Error( 'fixture', 'serviceKey=SYNTHETIC-SHOULD-NOT-BE-DISPLAYED' ); $v = re_ajax(); re_ok( ! $v['success'] && ! str_contains( $v['data']['message'], 'serviceKey' ) && ! get_transient( 'nalkkul_re_v3_11110_202609_1' ), 'Transport raw secret-like string not exposed' );
re_reset(); re_ok( ! re_ajax( array( 'lawd_cd' => array() ) )['success'] && ! $GLOBALS['calls'], 'POST array rejected before fetch' );
re_ok( nalkkul_re_months( new DateTimeImmutable( '2026-03-31T12:00:00+09:00' ) ) === array( '202603', '202602', '202601', '202512', '202511', '202510' ), 'Month-end stable six distinct months' );
re_ok( nalkkul_re_months( new DateTimeImmutable( '2026-10-31T16:00:00Z' ) )[0] === '202611', 'KST month boundary' );
$html = $GLOBALS['shortcodes']['nalkkul_realestate']();
foreach ( array( 'tg-gap', 'capitalGainTax', '시세 추이 차트', '60% 이하: 안전' ) as $old ) { re_ok( ! str_contains( $html, $old ), 'Unverified component absent' ); }
re_ok( substr_count( $html, '<option value="11' ) >= 20 && str_contains( $html, '다음 100건 추가' ) && str_contains( $html, '<noscript>' ), 'Working paginated view/JS-off guidance' );
echo "$checks current real-estate assertions passed; isolated fixtures only, no real DB/API.\n";
