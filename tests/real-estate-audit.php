<?php
/** Pinned defect reproduction, NOT acceptance. No WordPress bootstrap, real keys, DB or network. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', '/isolated-real-estate-audit/' );
define( 'NALKKUL_DATA_GO_KR_KEY', 'SYNTHETIC-NOT-A-CREDENTIAL' );
class WP_Error {
    public function __construct( public string $code, public string $message ) {}
    public function get_error_message() { return $this->message; }
}
class ReAuditJson extends RuntimeException {
    public function __construct( public array $payload ) { parent::__construct( 'Synthetic JSON exit' ); }
}
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function get_transient( $key ) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['cache'][$key] = $value; }
function wp_remote_get( $url, $args ) { $GLOBALS['calls'][] = $url; return $GLOBALS['upstream']; }
function wp_remote_retrieve_response_code( $r ) { return $r['status']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
function check_ajax_referer( ...$args ) {}
function sanitize_text_field( $v ) { return trim( strip_tags( $v ) ); }
function wp_send_json_success( $v ) { throw new ReAuditJson( array( 'success' => true, 'data' => $v ) ); }
function wp_send_json_error( $v ) { throw new ReAuditJson( array( 'success' => false, 'data' => $v ) ); }
function re_audit_reset( $body = '', $status = 200 ) { $GLOBALS['cache'] = $GLOBALS['calls'] = array(); $GLOBALS['upstream'] = array( 'status' => $status, 'body' => $body ); }
function re_audit_response( $items, $total = 1, $header = '<header><resultCode>000</resultCode></header>' ) { return '<response>' . $header . '<body><totalCount>' . $total . '</totalCount><items>' . $items . '</items></body></response>'; }
function re_audit_ajax() { $_POST = array( 'lawd_cd' => '11680', 'deal_ymd' => '202609' ); try { nalkkul_re_ajax_search(); } catch ( ReAuditJson $e ) { return $e->payload; } throw new RuntimeException( 'No synthetic response' ); }
$observations = $controls = array();
$eq = static function ( $actual, $expected, $label, $control = false ) use ( &$observations, &$controls ) {
    if ( $actual !== $expected ) { throw new RuntimeException( 'Unexpected pinned behavior: ' . $label ); }
    if ( $control ) { $controls[] = $label; } else { $observations[] = array( 'label' => $label, 'observed' => $actual ); }
};
$revision = '0c1bfb32ba';
$process = proc_open( array( 'git', 'show', $revision . ':wp-content/mu-plugins/real-estate.php' ), array( 1 => array( 'pipe', 'w' ), 2 => STDERR ), $pipes, dirname( __DIR__ ) );
if ( ! is_resource( $process ) ) { throw new RuntimeException( 'Pinned source unavailable' ); }
$source = stream_get_contents( $pipes[1] ); fclose( $pipes[1] );
if ( proc_close( $process ) !== 0 || ! str_starts_with( $source, '<?php' ) ) { throw new RuntimeException( 'Pinned source unavailable' ); }
eval( substr( $source, 5 ) );
$item = '<item><aptNm>가상단지A</aptNm><excluUseAr>84.5</excluUseAr><dealAmount>60,000</dealAmount><dealDay>9</dealDay><floor>5</floor><buildYear>2010</buildYear></item>';
re_audit_reset( re_audit_response( $item ) );
$rows = nalkkul_re_fetch( '11680', '202609' );
$eq( array( count( $rows ), $rows[0]['amount'], $rows[0]['area'] ), array( 1, 60000, 84.5 ), 'Ordinary English-field fixture parses', true );
nalkkul_re_fetch( '11680', '202609' ); $eq( count( $GLOBALS['calls'] ), 1, 'Same-condition fixture cache reused', true );
$eq( parse_url( $GLOBALS['calls'][0], PHP_URL_SCHEME ), 'http', 'Source constructs plaintext HTTP request with synthetic credential; no actual transmission' );
parse_str( parse_url( $GLOBALS['calls'][0], PHP_URL_QUERY ), $query );
$eq( array( $query['pageNo'], $query['numOfRows'] ), array( '1', '100' ), 'Only first100 requested' );
re_audit_reset( re_audit_response( '' , 0 ) );
$eq( array( is_array( nalkkul_re_fetch( '11680', '202613' ) ), count( $GLOBALS['calls'] ) ), array( true, 1 ), 'Invalid calendar month13 accepted and reaches synthetic transport' );
re_audit_reset( re_audit_response( $item, 1, '' ) );
$eq( count( nalkkul_re_fetch( '11680', '202609' ) ), 1, 'Missing success header accepted' );
re_audit_reset( re_audit_response( '', 100 ) );
$r = re_audit_ajax();
$eq( array( $r['success'], $r['data']['message'] ), array( true, '해당 기간에 거래 내역이 없습니다.' ), 'Positive provider total with no rows becomes no-transactions success' );
foreach ( array( 'missing' => '', 'malformed' => '<dealAmount>not-a-number</dealAmount>' ) as $label => $amount ) {
    re_audit_reset( re_audit_response( '<item><aptNm>가상단지</aptNm><excluUseAr>84</excluUseAr>' . $amount . '</item>' ) );
    $rows = nalkkul_re_fetch( '11680', '202609' );
    $eq( $rows[0]['amount'], 0, $label . ' price becomes zero' );
}
re_audit_reset( re_audit_response( '<item><dealAmount>50,000</dealAmount></item>' ) );
$rows = nalkkul_re_fetch( '11680', '202609' );
$eq( array( $rows[0]['apt_name'], $rows[0]['area'] ), array( '', 0.0 ), 'Missing apartment/area accepted as empty/zero' );
re_audit_reset( re_audit_response( str_replace( '</item>', '<cdealType>O</cdealType><cdealDay>26.09.10</cdealDay></item>', $item ), 333 ) );
$r = re_audit_ajax();
$eq( array( $r['data']['summary']['total'], isset( $r['data']['items'][0]['cdealType'] ), isset( $r['data']['query'] ), isset( $r['data']['total_count'] ) ), array( 1, false, false, false ), 'First-page summary loses total/query and supplied cancellation-marker fields; actual provider semantics not certified' );
re_audit_reset();
$GLOBALS['upstream'] = new WP_Error( 'fixture_timeout', 'Synthetic transport failure with serviceKey=FAKE-AUDIT-TOKEN' );
$r = re_audit_ajax();
$eq( str_contains( $r['data']['message'], 'FAKE-AUDIT-TOKEN' ), true, 'Raw synthetic transport message is passed to visitor (no real key used)' );
re_audit_reset( '', 403 );
$r = re_audit_ajax();
$eq( array( count( $GLOBALS['calls'] ), str_contains( $r['data']['message'], '마이페이지에서 승인' ) ), array( 2, true ), 'Both configured endpoints fail; visitor gets operator approval instructions' );
$eq( nalkkul_re_format_amount( 60000 ), '6억', 'Declared10K-won formatter control', true );
$eq( date( 'Ym', strtotime( '-1 months', strtotime( '2026-03-31 12:00:00 UTC' ) ) ), '202603', 'Synthetic month-end selector arithmetic repeatsMarch instead ofFebruary' );
$eq( str_contains( $source, 'var ym = selMonth.value;' ), true, 'Table dates derive from mutable selector' );
$eq( str_contains( $source, 'buyInput.value = summary.avg_raw' ), true, 'District sample average auto-fills one property purchase price' );
$eq( str_contains( $source, '60% 이하: 안전' ), true, 'Fixed ratio is labeled safe despite missing rights/valuation inputs' );
$eq( str_contains( $source, 'acqTaxRate = 0.022' ) && str_contains( $source, 'capitalGainTax' ), true, 'Unverified tax model embedded; this test does not certify current-law rates' );
echo json_encode( array( 'mode' => 'Pinned diagnostic observations, NOT correctness acceptance', 'revision' => $revision, 'source_sha256' => hash( 'sha256', $source ), 'observations' => count( $observations ), 'controls' => count( $controls ), 'details' => $observations, 'reference_controls' => $controls, 'network_calls' => 0, 'wordpress_bootstrap' => false, 'production_writes' => false ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . PHP_EOL;
