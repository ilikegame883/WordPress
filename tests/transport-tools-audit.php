<?php
/** Historical defect reproduction, NOT acceptance. No WordPress bootstrap or network. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ABSPATH', '/isolated-audit/');
define('HOUR_IN_SECONDS', 3600);
define('NALKKUL_DATA_GO_KR_KEY', 'SYNTHETIC-NOT-A-CREDENTIAL');
$revision = '7e569b3049';
$cache = $calls = $shortcodes = $observations = $controls = [];
$upstream = null;
class WP_Error {
    public function __construct(public string $code, public string $message) {}
    public function get_error_message() { return $this->message; }
}
class AuditJson extends RuntimeException {
    public function __construct(public array $payload) { parent::__construct('Simulated JSON exit'); }
}
function add_action(...$args) {}
function add_shortcode($name, $callback) { $GLOBALS['shortcodes'][$name] = $callback; }
function get_transient($key) { return $GLOBALS['cache'][$key] ?? false; }
function set_transient($key, $value, $ttl) { $GLOBALS['cache'][$key] = $value; }
function check_ajax_referer(...$args) { /* Isolated tests do NOT test authentication. */ }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function wp_remote_get($url, $args) {
    $GLOBALS['calls'][] = $url;
    return ($GLOBALS['upstream'])($url, count($GLOBALS['calls']));
}
function is_wp_error($value) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function wp_remote_retrieve_body($response) { return json_encode($response['body']); }
function wp_send_json_success($data) { throw new AuditJson(['success' => true, 'data' => $data]); }
function wp_send_json_error($data) { throw new AuditJson(['success' => false, 'data' => $data]); }
function audit_reset(?callable $callback = null) {
    $GLOBALS['cache'] = $GLOBALS['calls'] = [];
    $GLOBALS['upstream'] = $callback ?? fn() => new WP_Error('fixture_timeout', 'Synthetic timeout');
    $_POST = []; $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
}
function audit_json($handler, $post) {
    $_POST = $post;
    try { $handler(); } catch (AuditJson $response) { return $response->payload; }
    throw new RuntimeException('JSON handler did not terminate');
}
function audit_eq($actual, $expected, $label, $control = false) {
    if ($actual !== $expected) { throw new RuntimeException($label . ': unexpected result ' . json_encode($actual)); }
    $GLOBALS[$control ? 'controls' : 'observations'][] = ['label' => $label, 'observed' => $actual];
}
function audit_response($body, $code = 200) { return ['code' => $code, 'body' => $body]; }
function audit_ev_rows($rows) { return audit_response(['resultCode' => '00', 'totalCount' => $rows ? 100 : 0, 'items' => ['item' => $rows]]); }
function audit_parking_rows($rows) { return audit_response(['response' => ['header' => ['resultCode' => '00'], 'body' => ['totalCount' => $rows ? 100 : 0, 'items' => ['item' => $rows]]]]); }
foreach (['gas-station', 'ev-charger', 'parking-info'] as $file) {
    $process = proc_open(['git', 'show', "$revision:wp-content/mu-plugins/$file.php"], [1 => ['pipe', 'w'], 2 => STDERR], $pipes, dirname(__DIR__));
    if (!is_resource($process)) { throw new RuntimeException('Cannot read pinned source'); }
    $source = stream_get_contents($pipes[1]); fclose($pipes[1]);
    if (proc_close($process) !== 0 || !str_starts_with($source, '<?php')) { throw new RuntimeException('Missing pinned source'); }
    $sources[$file] = $source;
    eval(substr($source, 5));
}

// EV: every response below is synthetic; these are not real availability observations.
audit_reset();
$ev = nalkkul_ev_search('11');
audit_eq(count($ev), 10, 'EV timeout substitutes ten fixed Seoul records');
audit_eq(array_unique(array_column($ev, 'available')), [true], 'All fallback chargers marked available without observation');
audit_eq(count($calls), 2, 'EV timeout tries both distinct endpoint types');
$json = audit_json('nalkkul_ev_ajax', ['zcode' => '11']);
audit_eq([$json['success'], isset($json['data']['source']), isset($json['data']['fetched_at'])], [true, false, false], 'EV AJAX success carries no fallback provenance or fetch time');
audit_reset();
audit_eq(count(nalkkul_ev_search('not-a-region')), 20, 'Invalid EV region broadens fallback to all twenty records');
audit_reset(fn() => audit_ev_rows([]));
audit_eq(count(nalkkul_ev_search('11')), 10, 'Valid synthetic empty API response also substitutes fixed EV records');
audit_reset(fn() => audit_ev_rows([['statNm' => 'Synthetic station', 'addr' => 'Synthetic address']]));
$ev = nalkkul_ev_fetch_api('11');
audit_eq([$ev[0]['available'], $ev[0]['speed'], $ev[0]['charger_type']], [false, '완속', 'DC콤보'], 'Unknown status/output/type becomes unavailable/slow/DC combo');
parse_str(parse_url($calls[0], PHP_URL_QUERY), $params);
audit_eq([$params['pageNo'], $params['numOfRows'], count($calls)], ['1', '30', 1], 'Only first thirty-row page requested despite larger synthetic total');
audit_eq(parse_url($calls[0], PHP_URL_SCHEME), 'http', 'Configured EV request starts with plaintext HTTP');
audit_reset(fn() => audit_ev_rows([
    ['statNm' => 'Same synthetic station', 'statId' => 'X', 'chgerId' => '01', 'stat' => '2', 'output' => '100'],
    ['statNm' => 'Same synthetic station', 'statId' => 'X', 'chgerId' => '02', 'stat' => '3', 'output' => '50'],
]));
$ev = nalkkul_ev_fetch_api('11');
audit_eq(count($ev), 2, 'Two chargers at one synthetic station remain two station-count rows');
audit_eq([$ev[0]['available'], $ev[1]['available']], [true, false], 'Existing narrow status mapping control', true);
audit_reset(fn() => audit_ev_rows([['statNm' => 'Unrelated synthetic station', 'addr' => 'Other address']]));
audit_eq(nalkkul_ev_search('11', '서울역')[0]['name'], '서울역 환경부 급속충전소', 'No match in first API page silently replaced by matching builtin');

// Parking: conditions, missing data and provenance can diverge independently of API uptime.
audit_reset();
$parking = nalkkul_parking_search('서울특별시', '강남구');
audit_eq(count($parking), 2, 'Parking timeout substitutes two hardcoded Gangnam records');
audit_eq(count($calls), 2, 'Parking fallback follows two failed synthetic endpoint calls');
audit_reset(fn() => audit_parking_rows([]));
audit_eq(count(nalkkul_parking_search('서울특별시', '강남구')), 2, 'Valid empty parking API response also substitutes builtins');
audit_reset(fn() => audit_parking_rows([['prkplceNm' => 'Synthetic Busan lot', 'rdnmadr' => '부산광역시 동구 테스트주소']]));
$parking = nalkkul_parking_fetch_api('서울특별시', '강남구');
parse_str(parse_url($calls[0], PHP_URL_QUERY), $params);
audit_eq([isset($params['city']), isset($params['district']), count($params)], [false, false, 4], 'Selected city/district absent from provider request');
audit_eq([$parking[0]['address'], $parking[0]['city'], $parking[0]['district']], ['부산광역시 동구 테스트주소', '서울특별시', '강남구'], 'Unrelated API address accepted and tagged as selected region');
audit_eq([$parking[0]['basic_fee'], $parking[0]['add_fee'], $parking[0]['category']], [0, 0, '공영'], 'Missing parking fees/category become zero/public');
audit_eq([$params['pageNo'], $params['numOfRows'], count($calls)], ['1', '30', 1], 'Parking only first thirty-row page despite synthetic total100');
audit_eq(parse_url($calls[0], PHP_URL_SCHEME), 'http', 'Configured parking request starts with plaintext HTTP');
audit_reset(fn($url, $number) => $number <= 2 ? new WP_Error('fixture_timeout', 'Synthetic timeout') : audit_parking_rows([['prkplceNm' => 'Different synthetic API row']]));
$json = audit_json('nalkkul_parking_ajax', ['city' => '서울특별시', 'district' => '강남구']);
$gangnam = array_values(array_filter(nalkkul_parking_builtin_data(), fn($row) => $row['city'] === '서울특별시' && $row['district'] === '강남구'));
audit_eq([$json['data']['source'], $json['data']['items'][0]['name'], count($calls)], ['api', $gangnam[0]['name'], 3], 'Second source-check fetch can label builtin rows as API');
audit_eq(str_contains($sources['parking-info'], 'res.data.source'), false, 'Parking browser does not consume response source field');

// Gas fallback is explicitly marked demo; do not misreport it as wholly undisclosed.
audit_reset(fn() => audit_response([], 403));
$json = audit_json('nalkkul_gas_ajax_avg', ['prodcd' => 'B027']);
audit_eq([$json['success'], $json['data']['demo'], count($json['data']['prices'])], [true, true, 17], 'Gas API failure returns synthetic prices as success with demo flag');
audit_eq(str_contains($sources['gas-station'], '데모 데이터입니다'), true, 'Gas source contains a visible demo-warning path', true);
audit_eq(nalkkul_gas_demo_avg_data('K015'), nalkkul_gas_demo_avg_data('B027'), 'Kerosene demo silently reuses gasoline prices');
audit_reset(fn() => audit_response([], 403));
$json = audit_json('nalkkul_gas_ajax_low10', ['prodcd' => 'K015', 'area' => '10']);
audit_eq([$json['data']['demo'], count($json['data']['stations']), $json['data']['stations'][0]['address']], [true, 10, '서울 중앙로 100'], 'Valid string area10 rejected by strict int-key comparison and silently changed to Seoul');
audit_eq(nalkkul_gas_demo_low10_data('K015', '10')[0]['address'], '부산 중앙로 100', 'Gas demo directly generates station-like addresses, not observed stations');
audit_eq(str_contains($sources['gas-station'], 'rand( 0, 5 )'), true, 'Gas demo prices include random variation');
audit_reset(fn($url, $number) => $number === 1 ? audit_response(['response' => ['body' => ['items' => ['PRICE' => 1234]]]], 500) : new WP_Error('fixture_timeout', 'Synthetic timeout'));
$gas = nalkkul_gas_fetch_avg_all('B027');
audit_eq([$gas, count($calls)], [['서울' => 1234.0], 17], 'Gas accepts HTTP500 body and caches one-region coverage after seventeen requests');
nalkkul_gas_fetch_avg_all('B027');
audit_eq(count($calls), 17, 'One-region partial gas cache reused without coverage metadata');
audit_reset(fn() => audit_response(['response' => ['body' => ['items' => [['OS_NM' => 'Synthetic no-price station']]]]], 500));
$gas = nalkkul_gas_fetch_low10('B027', '01');
audit_eq([$gas[0]['price'], count($gas)], [0.0, 1], 'Gas HTTP500 row without price accepted as zero-priced station');
audit_eq(str_contains($sources['gas-station'], 'new Date()'), true, 'Gas display creates local response-time date, not provider observation time');
echo json_encode(['mode' => 'Pinned historical defects, NOT correctness acceptance or live provider checks', 'revision' => $revision,
    'observations' => count($observations), 'referenceControls' => count($controls), 'details' => $observations, 'controls' => $controls,
    'networkCalls' => 0, 'wordpressBootstrap' => false, 'productionWrites' => false], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
