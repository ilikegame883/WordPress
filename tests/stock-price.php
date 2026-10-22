<?php
/** Isolated tests; no WordPress boot, production DB, or live requests. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', '/isolated/' );
define( 'NALKKUL_DATA_GO_KR_KEY', 'fixture-not-a-key' );
$cache = array(); $calls = 0; $assertions = 0;
class WP_Error { public function __construct( public string $code, public string $message ) {} }
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function get_transient( $key ) { global $cache; return $cache[ $key ] ?? false; }
function set_transient( $key, $value, $ttl ) { global $cache; $cache[ $key ] = $value; }
function wp_remote_get( $url, $args ) { global $response, $calls; ++$calls; return $response; }
function wp_remote_retrieve_response_code( $r ) { return $r['code']; }
function wp_remote_retrieve_body( $r ) { return $r['body']; }
require dirname( __DIR__ ) . '/wp-content/mu-plugins/stock-price.php';
function sp_assert( $condition, $name ) { global $assertions; ++$assertions; if ( ! $condition ) throw new RuntimeException( $name ); }
function sp_response( $items, $total = 1, $code = '00' ) {
    return array( 'code' => 200, 'body' => json_encode( array( 'response' => array( 'header' => array( 'resultCode' => $code ), 'body' => array( 'totalCount' => $total, 'items' => array( 'item' => $items ) ) ) ) ) );
}
$one = array( 'basDt' => '20261020', 'itmsNm' => '테스트', 'clpr' => '10000' );
$response = sp_response( array( $one, array_merge( $one, array( 'basDt' => '20261021' ) ) ), 2 );
$r = nalkkul_stockprice_fetch( '테스트' );
sp_assert( ! is_wp_error( $r ) && 2 === count( $r['items'] ), 'Valid list retained.' );
sp_assert( '20261021' === $r['items'][0]['basDt'], 'Returned subset sorted by basis date descending.' );
$before = $calls; nalkkul_stockprice_fetch( '테스트' );
sp_assert( $before === $calls, 'Valid cache reused.' );
foreach ( array( '20260230', '20261301', '20260010', '00000101', '202610' ) as $date ) {
    sp_assert( is_wp_error( nalkkul_stockprice_fetch( '테스트', $date ) ), 'Invalid calendar date rejected.' );
}
sp_assert( $before === $calls, 'Invalid dates consume no requests.' );
sp_assert( is_wp_error( nalkkul_stockprice_fetch( '가' ) ), 'Short name rejected.' );
sp_assert( is_wp_error( nalkkul_stockprice_fetch( str_repeat( '가', 51 ) ) ), 'Long name rejected.' );
$cache = array(); $response = sp_response( $one );
$r = nalkkul_stockprice_fetch( '단일항목' );
sp_assert( 1 === count( $r['items'] ), 'Single item normalized.' );
$cache = array(); $response = sp_response( array(), 0 );
$r = nalkkul_stockprice_fetch( '없는종목' );
sp_assert( ! is_wp_error( $r ) && array() === $r['items'], 'Genuine empty response distinct from error.' );
$bad = array(
    new WP_Error( 'timeout', 'secret upstream URL must not escape' ),
    array( 'code' => 503, 'body' => '' ),
    array( 'code' => 403, 'body' => '' ),
    array( 'code' => 200, 'body' => '<html>error</html>' ),
    sp_response( array(), 0, '22' ),
    sp_response( array(), 12 ),
    sp_response( array( array( 'basDt' => '20261020' ) ) ),
    sp_response( array( array_merge( $one, array( 'clpr' => 'not a price' ) ) ) ),
    sp_response( array( array_merge( $one, array( 'basDt' => '20260230' ) ) ) ),
    sp_response( array( array_merge( $one, array( 'clpr' => '-1000' ) ) ) ),
    sp_response( array( $one ), 0 ),
);
foreach ( $bad as $i => $response ) {
    $cache = array(); $r = nalkkul_stockprice_fetch( '오류시험' );
    sp_assert( is_wp_error( $r ), "Failure $i not reported as empty success." );
    sp_assert( empty( $cache ), "Failure $i not cached." );
    sp_assert( ! str_contains( $r->message, 'secret upstream' ), 'Raw transport details not exposed.' );
}
echo "Stock price: {$assertions} assertions passed; no live DB/API touched.\n";
