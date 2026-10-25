<?php
/** Isolated closure checks; no WP bootstrap, DB, credentials or network. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
$actions = array(); $shortcodes = array(); $calls = 0; $cache_reads = 0; $headers_calls = 0;
function add_action( $tag, $callback ) { $GLOBALS['actions'][$tag][] = $callback; }
function add_shortcode( $tag, $callback ) { $GLOBALS['shortcodes'][$tag] = $callback; }
function nocache_headers() { $GLOBALS['headers_calls']++; }
function wp_remote_get( ...$v ) { $GLOBALS['calls']++; throw new RuntimeException( 'Unexpected provider request' ); }
function get_transient( ...$v ) { $GLOBALS['cache_reads']++; throw new RuntimeException( 'Unexpected old-cache read' ); }
class BusReply extends RuntimeException { public function __construct( public $data, public $status ) { parent::__construct( 'Captured response' ); } }
function wp_send_json_error( $data, $status ) { throw new BusReply( $data, $status ); }
require dirname( __DIR__ ) . '/wp-content/mu-plugins/bus-arrival.php';
$checks = 0; $ok = static function ( $v, $label ) use ( &$checks ) { if ( ! $v ) { throw new RuntimeException( $label ); } $checks++; };
$ok( count( $actions ) === 4, 'Exactly old two actions, public/authenticated closed' );
foreach ( array( 'nalkkul_bus_search_stops', 'nalkkul_bus_arrival' ) as $action ) {
    foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefix ) {
        $ok( $actions[$prefix . $action] === array( 'nalkkul_bus_retired_response' ), 'Only closed handler registered' );
        foreach ( array( array(), array( 'nonce'=>'stale', 'city'=>'경기', 'stop_name'=>'터미널', 'node_id'=>'legacy' ), array( 'city'=>array( 'bad' ), 'node_id'=>'../unexpected' ) ) as $input ) {
            $_POST = $input;
            try { ( $actions[$prefix . $action][0] )(); throw new RuntimeException( 'Response did not stop' ); }
            catch ( BusReply $reply ) {
                $ok( $reply->status === 410, 'Closed irrespective of nonce/inputs' );
                $ok( $reply->data === array( 'code'=>'service_retired', 'message'=>'버스 도착정보 서비스는 현재 제공하지 않습니다.' ), 'No arrivals/stops/raw transport or credentials returned' );
            }
        }
    }
}
$ok( $calls === 0 && $cache_reads === 0 && $headers_calls === 12, 'No provider attempts or stored old result reads; nocache for every response' );
$ok( $shortcodes === array( 'nalkkul_bus' => 'nalkkul_bus_retired_notice' ), 'Legacy shortcode remains registered and inert' );
$notice = nalkkul_bus_retired_notice();
$ok( str_contains( $notice, '현재 제공하지 않습니다' ) && ! preg_match( '/<script|<form|<select|fetch\(|setTimeout|setInterval/i', $notice ), 'No search, automatic refresh or unexpanded shortcode from legacy embed' );
$ok( ! function_exists( 'nalkkul_bus_ajax_search_stops' ) && ! function_exists( 'nalkkul_bus_ajax_arrival' ), 'Old callable network handlers not loaded' );
echo "$checks bus retirement checks passed; isolated hooks/replies, zero real DB/API.\n";
