<?php
/**
 * Plugin Name: Thisgun Gas Station Price Finder (주유소 가격 비교)
 * Description: 한국석유공사 오피넷 API 연동 - 전국 시도별 평균 유가, 지역별 최저가 TOP 10 (shortcode: [nalkkul_gasstation])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ══════════════════════════════════════════════
 *  Constants & Config
 * ══════════════════════════════════════════════ */
define( 'NALKKUL_GAS_API_AVG',    'http://apis.data.go.kr/B553530/oilPriceInfo/getAreaAvgPrice' );
define( 'NALKKUL_GAS_API_LOW10',  'http://apis.data.go.kr/B553530/oilPriceInfo/getLowTop10' );
define( 'NALKKUL_GAS_RATE_LIMIT', 30 );

function nalkkul_gas_cache_ttl() {
    return defined( 'NALKKUL_CACHE_GAS' ) ? (int) NALKKUL_CACHE_GAS : 3600;
}

/* ── 시도 코드 매핑 ── */
function nalkkul_gas_area_codes() {
    return array(
        '01' => '서울',
        '02' => '경기',
        '03' => '강원',
        '04' => '충북',
        '05' => '충남',
        '06' => '전북',
        '07' => '전남',
        '08' => '경북',
        '09' => '경남',
        '10' => '부산',
        '11' => '제주',
        '12' => '대구',
        '13' => '인천',
        '14' => '광주',
        '15' => '대전',
        '16' => '울산',
        '17' => '세종',
    );
}

/* ── 유종 코드 매핑 ── */
function nalkkul_gas_product_codes() {
    return array(
        'B027' => '휘발유',
        'D047' => '경유',
        'B034' => '고급휘발유',
        'K015' => '등유',
    );
}

/* ── 데모 데이터 (API 실패 시 표시) ── */
function nalkkul_gas_demo_avg_data( $prodcd ) {
    $base_prices = array(
        'B027' => array(
            '서울' => 1698, '경기' => 1672, '강원' => 1685, '충북' => 1658, '충남' => 1653,
            '전북' => 1649, '전남' => 1657, '경북' => 1663, '경남' => 1661, '부산' => 1679,
            '제주' => 1728, '대구' => 1670, '인천' => 1665, '광주' => 1655, '대전' => 1651,
            '울산' => 1659, '세종' => 1645,
        ),
        'D047' => array(
            '서울' => 1538, '경기' => 1512, '강원' => 1525, '충북' => 1498, '충남' => 1493,
            '전북' => 1489, '전남' => 1497, '경북' => 1503, '경남' => 1501, '부산' => 1519,
            '제주' => 1568, '대구' => 1510, '인천' => 1505, '광주' => 1495, '대전' => 1491,
            '울산' => 1499, '세종' => 1485,
        ),
        'B034' => array(
            '서울' => 1928, '경기' => 1902, '강원' => 1915, '충북' => 1888, '충남' => 1883,
            '전북' => 1879, '전남' => 1887, '경북' => 1893, '경남' => 1891, '부산' => 1909,
            '제주' => 1958, '대구' => 1900, '인천' => 1895, '광주' => 1885, '대전' => 1881,
            '울산' => 1889, '세종' => 1875,
        ),
    );

    if ( ! isset( $base_prices[ $prodcd ] ) ) {
        $prodcd = 'B027';
    }

    return $base_prices[ $prodcd ];
}

function nalkkul_gas_demo_low10_data( $prodcd, $area ) {
    $areas  = nalkkul_gas_area_codes();
    $region = isset( $areas[ $area ] ) ? $areas[ $area ] : '서울';

    $brands   = array( 'SK에너지', 'GS칼텍스', 'S-OIL', '현대오일뱅크', '알뜰주유소', 'E1' );
    $suffixes = array( '주유소', 'SS', '셀프', '에너지', '석유' );
    $streets  = array( '중앙로', '역삼로', '테헤란로', '강남대로', '올림픽대로', '시청로', '종로', '세종대로', '국회대로', '여의대방로' );

    $base = array( 'B027' => 1590, 'D047' => 1430, 'B034' => 1820 );
    $bp   = isset( $base[ $prodcd ] ) ? $base[ $prodcd ] : 1590;

    $stations = array();
    for ( $i = 0; $i < 10; $i++ ) {
        $stations[] = array(
            'name'    => $brands[ $i % count( $brands ) ] . ' ' . $region . $suffixes[ $i % count( $suffixes ) ],
            'brand'   => $brands[ $i % count( $brands ) ],
            'price'   => $bp + ( $i * 7 ) + rand( 0, 5 ),
            'address' => $region . ' ' . $streets[ $i % count( $streets ) ] . ' ' . ( 100 + $i * 23 ),
        );
    }

    return $stations;
}

/* ══════════════════════════════════════════════
 *  Rate Limiting
 * ══════════════════════════════════════════════ */
function nalkkul_gas_check_rate_limit() {
    $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key = 'nalkkul_gas_rl_' . md5( $ip );
    $data = get_transient( $key );
    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1 ), HOUR_IN_SECONDS );
        return true;
    }
    if ( $data['count'] >= NALKKUL_GAS_RATE_LIMIT ) {
        return false;
    }
    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/* ══════════════════════════════════════════════
 *  API Helpers
 * ══════════════════════════════════════════════ */

/**
 * Fetch area average prices for all regions for a given product code
 */
function nalkkul_gas_fetch_avg_all( $prodcd ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', 'API 키가 설정되지 않았습니다.' );
    }

    $cache_key = 'nalkkul_gas_avg_' . $prodcd;
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $areas  = nalkkul_gas_area_codes();
    $result = array();

    // Fetch all areas
    foreach ( $areas as $code => $name ) {
        $url = NALKKUL_GAS_API_AVG
            . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
            . '&prodcd=' . $prodcd
            . '&area=' . $code
            . '&pageNo=1'
            . '&numOfRows=1'
            . '&resultType=json';

        $response = wp_remote_get( $url, array(
            'timeout' => 15,
            'headers' => array( 'User-Agent' => 'Mozilla/5.0' ),
        ) );

        if ( is_wp_error( $response ) ) {
            continue;
        }

        $code_resp = wp_remote_retrieve_response_code( $response );
        if ( $code_resp === 403 ) {
            return new WP_Error( 'api_403', 'API 접근이 거부되었습니다.' );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $items = $body['response']['body']['items'] ?? array();

        if ( ! empty( $items ) ) {
            $item = is_array( $items ) && isset( $items[0] ) ? $items[0] : $items;
            $price = floatval( $item['PRICE'] ?? $item['price'] ?? 0 );
            if ( $price > 0 ) {
                $result[ $name ] = round( $price, 1 );
            }
        }
    }

    if ( ! empty( $result ) ) {
        $ttl = nalkkul_gas_cache_ttl();
        set_transient( $cache_key, $result, $ttl );
    }

    return $result;
}

/**
 * Fetch cheapest top 10 stations for a given area and product
 */
function nalkkul_gas_fetch_low10( $prodcd, $area ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', 'API 키가 설정되지 않았습니다.' );
    }

    $cache_key = 'nalkkul_gas_low10_' . $prodcd . '_' . $area;
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $url = NALKKUL_GAS_API_LOW10
        . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
        . '&prodcd=' . $prodcd
        . '&area=' . $area
        . '&pageNo=1'
        . '&numOfRows=10'
        . '&resultType=json';

    $response = wp_remote_get( $url, array(
        'timeout' => 15,
        'headers' => array( 'User-Agent' => 'Mozilla/5.0' ),
    ) );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $code_resp = wp_remote_retrieve_response_code( $response );
    if ( $code_resp === 403 ) {
        return new WP_Error( 'api_403', 'API 접근이 거부되었습니다.' );
    }

    $body  = json_decode( wp_remote_retrieve_body( $response ), true );
    $items = $body['response']['body']['items'] ?? array();

    if ( empty( $items ) ) {
        return new WP_Error( 'no_data', '데이터가 없습니다.' );
    }

    // Normalize: items could be a single object or array
    if ( isset( $items['POLL_DIV_CD'] ) || isset( $items['OS_NM'] ) ) {
        $items = array( $items );
    }

    $stations = array();
    foreach ( $items as $item ) {
        $stations[] = array(
            'name'    => $item['OS_NM'] ?? $item['osNm'] ?? '주유소',
            'brand'   => nalkkul_gas_brand_name( $item['POLL_DIV_CD'] ?? $item['pollDivCd'] ?? '' ),
            'price'   => floatval( $item['PRICE'] ?? $item['price'] ?? 0 ),
            'address' => $item['NEW_ADR'] ?? $item['newAdr'] ?? $item['VAN_ADR'] ?? $item['vanAdr'] ?? '',
        );
    }

    if ( ! empty( $stations ) ) {
        $ttl = nalkkul_gas_cache_ttl();
        set_transient( $cache_key, $stations, $ttl );
    }

    return $stations;
}

/**
 * Brand code to name mapping
 */
function nalkkul_gas_brand_name( $code ) {
    $map = array(
        'SKE'  => 'SK에너지',
        'GSC'  => 'GS칼텍스',
        'HDO'  => '현대오일뱅크',
        'SOL'  => 'S-OIL',
        'RTO'  => '자영알뜰',
        'RTX'  => '고속도로알뜰',
        'NHO'  => '농협알뜰',
        'ETC'  => '기타',
        'E1G'  => 'E1',
        'SKG'  => 'SK가스',
    );
    return $map[ $code ] ?? $code;
}

/* ══════════════════════════════════════════════
 *  AJAX Handlers
 * ══════════════════════════════════════════════ */
add_action( 'wp_ajax_nalkkul_gas_avg',        'nalkkul_gas_ajax_avg' );
add_action( 'wp_ajax_nopriv_nalkkul_gas_avg', 'nalkkul_gas_ajax_avg' );

function nalkkul_gas_ajax_avg() {
    check_ajax_referer( 'nalkkul_gas_nonce', 'nonce' );

    if ( ! nalkkul_gas_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요.' ) );
    }

    $prodcd = isset( $_POST['prodcd'] ) ? sanitize_text_field( $_POST['prodcd'] ) : 'B027';
    $valid_prods = array_keys( nalkkul_gas_product_codes() );
    if ( ! in_array( $prodcd, $valid_prods, true ) ) {
        $prodcd = 'B027';
    }

    $data = nalkkul_gas_fetch_avg_all( $prodcd );

    if ( is_wp_error( $data ) ) {
        // Use demo data
        $demo = nalkkul_gas_demo_avg_data( $prodcd );
        wp_send_json_success( array(
            'prices' => $demo,
            'demo'   => true,
            'error'  => $data->get_error_message(),
        ) );
        return;
    }

    if ( empty( $data ) ) {
        $demo = nalkkul_gas_demo_avg_data( $prodcd );
        wp_send_json_success( array(
            'prices' => $demo,
            'demo'   => true,
        ) );
        return;
    }

    wp_send_json_success( array(
        'prices' => $data,
        'demo'   => false,
    ) );
}

add_action( 'wp_ajax_nalkkul_gas_low10',        'nalkkul_gas_ajax_low10' );
add_action( 'wp_ajax_nopriv_nalkkul_gas_low10', 'nalkkul_gas_ajax_low10' );

function nalkkul_gas_ajax_low10() {
    check_ajax_referer( 'nalkkul_gas_nonce', 'nonce' );

    if ( ! nalkkul_gas_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요.' ) );
    }

    $prodcd = isset( $_POST['prodcd'] ) ? sanitize_text_field( $_POST['prodcd'] ) : 'B027';
    $area   = isset( $_POST['area'] )   ? sanitize_text_field( $_POST['area'] )   : '01';

    $valid_prods = array_keys( nalkkul_gas_product_codes() );
    if ( ! in_array( $prodcd, $valid_prods, true ) ) {
        $prodcd = 'B027';
    }
    $valid_areas = array_keys( nalkkul_gas_area_codes() );
    if ( ! in_array( $area, $valid_areas, true ) ) {
        $area = '01';
    }

    $data = nalkkul_gas_fetch_low10( $prodcd, $area );

    if ( is_wp_error( $data ) ) {
        $demo = nalkkul_gas_demo_low10_data( $prodcd, $area );
        wp_send_json_success( array(
            'stations' => $demo,
            'demo'     => true,
            'error'    => $data->get_error_message(),
        ) );
        return;
    }

    if ( empty( $data ) ) {
        $demo = nalkkul_gas_demo_low10_data( $prodcd, $area );
        wp_send_json_success( array(
            'stations' => $demo,
            'demo'     => true,
        ) );
        return;
    }

    wp_send_json_success( array(
        'stations' => $data,
        'demo'     => false,
    ) );
}

/* ══════════════════════════════════════════════
 *  Shortcode
 * ══════════════════════════════════════════════ */
add_shortcode( 'nalkkul_gasstation', 'nalkkul_gasstation_render' );

function nalkkul_gasstation_render( $atts ) {
    $areas    = nalkkul_gas_area_codes();
    $products = nalkkul_gas_product_codes();
    $has_key  = defined( 'NALKKUL_DATA_GO_KR_KEY' ) && ! empty( NALKKUL_DATA_GO_KR_KEY );

    ob_start();
    ?>
<style>
/* ═══ Gas Station Widget Reset ═══ */
.nk-gas * { box-sizing: border-box; margin: 0; padding: 0; }
.nk-gas { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans KR', sans-serif; color: #333; max-width: 960px; margin: 0 auto; padding: 20px 0; line-height: 1.6; }

/* ═══ Header ═══ */
.nk-gas-header { background: linear-gradient(135deg, #e74c3c 0%, #f39c12 100%); color: #fff; padding: 40px 28px; border-radius: 20px; margin-bottom: 28px; text-align: center; position: relative; overflow: hidden; }
.nk-gas-header::before { content: ''; position: absolute; top: -30px; right: -30px; width: 120px; height: 120px; background: rgba(255,255,255,.1); border-radius: 50%; }
.nk-gas-header::after { content: ''; position: absolute; bottom: -20px; left: -20px; width: 80px; height: 80px; background: rgba(255,255,255,.08); border-radius: 50%; }
.nk-gas-header h2 { font-size: 2rem; font-weight: 800; margin-bottom: 8px; text-shadow: 0 2px 8px rgba(0,0,0,.15); }
.nk-gas-header h2 .icon { font-size: 2.2rem; vertical-align: middle; margin-right: 8px; }
.nk-gas-header p { font-size: 1.05rem; opacity: .92; }
.nk-gas-update { font-size: .82rem; opacity: .75; margin-top: 10px; }

/* ═══ Product Selector ═══ */
.nk-gas-prod-bar { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-bottom: 24px; }
.nk-gas-prod-btn { padding: 10px 22px; border: 2px solid #e74c3c; background: #fff; color: #e74c3c; border-radius: 30px; font-size: .95rem; font-weight: 600; cursor: pointer; transition: all .2s; }
.nk-gas-prod-btn:hover { background: #fef0ee; }
.nk-gas-prod-btn.active { background: #e74c3c; color: #fff; box-shadow: 0 4px 12px rgba(231,76,60,.3); }

/* ═══ Tabs ═══ */
.nk-gas-tabs { display: flex; gap: 0; margin-bottom: 0; border-bottom: 3px solid #e74c3c; }
.nk-gas-tab { flex: 1; padding: 14px 16px; text-align: center; font-weight: 700; font-size: 1rem; cursor: pointer; background: #f8f8f8; color: #888; border: 1px solid #ddd; border-bottom: none; border-radius: 12px 12px 0 0; transition: all .2s; margin-right: 2px; }
.nk-gas-tab:last-child { margin-right: 0; }
.nk-gas-tab:hover { background: #fff0ee; color: #e74c3c; }
.nk-gas-tab.active { background: #fff; color: #e74c3c; border-color: #e74c3c; border-bottom: 3px solid #fff; margin-bottom: -3px; }

.nk-gas-panel { display: none; background: #fff; border: 1px solid #ddd; border-top: none; border-radius: 0 0 16px 16px; padding: 24px; }
.nk-gas-panel.active { display: block; }

/* ═══ Loading ═══ */
.nk-gas-loading { text-align: center; padding: 50px 20px; }
.nk-gas-spinner { display: inline-block; width: 40px; height: 40px; border: 4px solid #f3d9d4; border-top-color: #e74c3c; border-radius: 50%; animation: nkGasSpin .8s linear infinite; }
@keyframes nkGasSpin { to { transform: rotate(360deg); } }
.nk-gas-loading p { margin-top: 12px; color: #888; font-size: .95rem; }

/* ═══ Average Price Table ═══ */
.nk-gas-avg-wrap { overflow-x: auto; }
.nk-gas-avg-summary { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 24px; }
.nk-gas-avg-card { flex: 1; min-width: 160px; background: linear-gradient(135deg, #fff5f3, #fff); border: 1px solid #f5c6c0; border-radius: 14px; padding: 20px; text-align: center; }
.nk-gas-avg-card .label { font-size: .85rem; color: #888; margin-bottom: 4px; }
.nk-gas-avg-card .value { font-size: 1.8rem; font-weight: 800; color: #e74c3c; }
.nk-gas-avg-card .unit { font-size: .85rem; color: #999; font-weight: 400; }
.nk-gas-avg-card.highest .value { color: #c0392b; }
.nk-gas-avg-card.lowest .value { color: #27ae60; }

/* Bar Chart */
.nk-gas-chart { margin-top: 20px; }
.nk-gas-chart-title { font-size: 1.1rem; font-weight: 700; color: #444; margin-bottom: 16px; }
.nk-gas-bar-row { display: flex; align-items: center; margin-bottom: 8px; gap: 10px; }
.nk-gas-bar-label { width: 42px; font-size: .85rem; font-weight: 600; color: #555; text-align: right; flex-shrink: 0; }
.nk-gas-bar-wrap { flex: 1; background: #f0f0f0; border-radius: 8px; height: 28px; overflow: hidden; position: relative; }
.nk-gas-bar { height: 100%; border-radius: 8px; transition: width .6s ease; display: flex; align-items: center; justify-content: flex-end; padding-right: 10px; min-width: 60px; }
.nk-gas-bar span { font-size: .78rem; font-weight: 700; color: #fff; white-space: nowrap; text-shadow: 0 1px 2px rgba(0,0,0,.2); }
.nk-gas-bar.high { background: linear-gradient(90deg, #e74c3c, #c0392b); }
.nk-gas-bar.mid { background: linear-gradient(90deg, #f39c12, #e67e22); }
.nk-gas-bar.low { background: linear-gradient(90deg, #27ae60, #2ecc71); }

/* ═══ Low10 Section ═══ */
.nk-gas-low-controls { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; align-items: center; }
.nk-gas-area-select { padding: 10px 16px; border: 2px solid #e74c3c; border-radius: 10px; font-size: .95rem; background: #fff; color: #333; cursor: pointer; min-width: 120px; }
.nk-gas-area-select:focus { outline: none; border-color: #c0392b; box-shadow: 0 0 0 3px rgba(231,76,60,.15); }

.nk-gas-station-list { display: flex; flex-direction: column; gap: 12px; }
.nk-gas-station-card { display: flex; align-items: stretch; background: #fff; border: 1px solid #eee; border-radius: 14px; overflow: hidden; transition: all .2s; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
.nk-gas-station-card:hover { box-shadow: 0 6px 20px rgba(231,76,60,.12); transform: translateY(-2px); }
.nk-gas-station-rank { display: flex; align-items: center; justify-content: center; min-width: 52px; font-size: 1.3rem; font-weight: 800; color: #fff; background: linear-gradient(180deg, #e74c3c, #c0392b); }
.nk-gas-station-rank.top3 { background: linear-gradient(180deg, #f39c12, #e67e22); }
.nk-gas-station-info { flex: 1; padding: 16px 20px; }
.nk-gas-station-name { font-size: 1.05rem; font-weight: 700; color: #333; margin-bottom: 4px; }
.nk-gas-station-brand { display: inline-block; padding: 2px 10px; background: #f0f0f0; border-radius: 20px; font-size: .78rem; color: #666; margin-bottom: 6px; }
.nk-gas-station-addr { font-size: .85rem; color: #888; }
.nk-gas-station-price { display: flex; align-items: center; justify-content: center; min-width: 130px; padding: 10px 16px; background: #fff8f6; border-left: 1px solid #f0e0dc; }
.nk-gas-station-price .amount { font-size: 1.5rem; font-weight: 800; color: #e74c3c; }
.nk-gas-station-price .won { font-size: .85rem; color: #999; margin-left: 3px; }

/* ═══ Demo Badge ═══ */
.nk-gas-demo-badge { display: inline-block; padding: 6px 14px; background: #fff3cd; color: #856404; border-radius: 8px; font-size: .85rem; font-weight: 600; margin-bottom: 16px; border: 1px solid #ffc107; }
.nk-gas-demo-badge a { color: #0056b3; text-decoration: underline; }

/* ═══ Error ═══ */
.nk-gas-error { padding: 24px; background: #fff8f6; border: 1px solid #f5c6c0; border-radius: 12px; text-align: center; color: #c0392b; }
.nk-gas-error a { color: #e74c3c; font-weight: 600; }

/* ═══ Disclaimer ═══ */
.nk-gas-disclaimer { margin-top: 24px; padding: 16px 20px; background: #f8f9fa; border-radius: 10px; font-size: .82rem; color: #888; text-align: center; border: 1px solid #eee; }

/* ═══ SEO Section ═══ */
.nk-gas-seo { margin-top: 36px; padding: 28px; background: #fafafa; border-radius: 16px; border: 1px solid #eee; }
.nk-gas-seo h3 { font-size: 1.2rem; font-weight: 700; color: #444; margin-bottom: 16px; border-left: 4px solid #e74c3c; padding-left: 12px; }
.nk-gas-seo p { font-size: .92rem; color: #555; margin-bottom: 14px; line-height: 1.8; }
.nk-gas-seo ul { padding-left: 20px; margin-bottom: 14px; }
.nk-gas-seo li { font-size: .92rem; color: #555; margin-bottom: 6px; line-height: 1.7; }

/* ═══ Dark Mode ═══ */
@media (prefers-color-scheme: dark) {
    .nk-gas { color: #ddd; }
    .nk-gas-header { background: linear-gradient(135deg, #b71c1c 0%, #e65100 100%); }
    .nk-gas-prod-btn { background: #1e1e1e; color: #ff8a80; border-color: #ff8a80; }
    .nk-gas-prod-btn:hover { background: #2c1a1a; }
    .nk-gas-prod-btn.active { background: #c62828; color: #fff; border-color: #c62828; }
    .nk-gas-tab { background: #1e1e1e; color: #999; border-color: #333; }
    .nk-gas-tab:hover { background: #2c1a1a; color: #ff8a80; }
    .nk-gas-tab.active { background: #121212; color: #ff8a80; border-color: #c62828; border-bottom-color: #121212; }
    .nk-gas-panel { background: #121212; border-color: #333; }
    .nk-gas-avg-card { background: linear-gradient(135deg, #1e1212, #121212); border-color: #442222; }
    .nk-gas-avg-card .label { color: #999; }
    .nk-gas-avg-card .value { color: #ff8a80; }
    .nk-gas-avg-card.lowest .value { color: #69f0ae; }
    .nk-gas-bar-wrap { background: #2a2a2a; }
    .nk-gas-bar-label { color: #bbb; }
    .nk-gas-area-select { background: #1e1e1e; color: #ddd; border-color: #c62828; }
    .nk-gas-station-card { background: #1e1e1e; border-color: #333; }
    .nk-gas-station-card:hover { box-shadow: 0 6px 20px rgba(198,40,40,.2); }
    .nk-gas-station-name { color: #eee; }
    .nk-gas-station-brand { background: #333; color: #bbb; }
    .nk-gas-station-addr { color: #999; }
    .nk-gas-station-price { background: #1a1212; border-left-color: #442222; }
    .nk-gas-station-price .amount { color: #ff8a80; }
    .nk-gas-demo-badge { background: #332b00; color: #ffc107; border-color: #665500; }
    .nk-gas-error { background: #1e1212; border-color: #442222; color: #ff8a80; }
    .nk-gas-disclaimer { background: #1a1a1a; border-color: #333; color: #777; }
    .nk-gas-seo { background: #1a1a1a; border-color: #333; }
    .nk-gas-seo h3 { color: #ccc; }
    .nk-gas-seo p, .nk-gas-seo li { color: #aaa; }
    .nk-gas-chart-title { color: #ccc; }
    .nk-gas-loading p { color: #999; }
}

/* ═══ Responsive ═══ */
@media (max-width: 600px) {
    .nk-gas { padding: 12px 0; }
    .nk-gas-header { padding: 28px 18px; border-radius: 14px; }
    .nk-gas-header h2 { font-size: 1.5rem; }
    .nk-gas-prod-bar { gap: 6px; }
    .nk-gas-prod-btn { padding: 8px 14px; font-size: .85rem; }
    .nk-gas-tab { padding: 10px 8px; font-size: .85rem; }
    .nk-gas-panel { padding: 16px 12px; }
    .nk-gas-avg-summary { flex-direction: column; }
    .nk-gas-avg-card { min-width: auto; }
    .nk-gas-station-card { flex-direction: column; }
    .nk-gas-station-rank { min-width: auto; min-height: 40px; flex-direction: row; padding: 8px; font-size: 1rem; }
    .nk-gas-station-info { padding: 12px 14px; }
    .nk-gas-station-price { min-width: auto; border-left: none; border-top: 1px solid #f0e0dc; padding: 12px; justify-content: center; }
    .nk-gas-bar-label { width: 36px; font-size: .78rem; }
    .nk-gas-seo { padding: 20px 16px; }
}
</style>

<div class="nk-gas" id="nkGas">
    <!-- Header -->
    <div class="nk-gas-header">
        <h2><span class="icon">&#9981;</span> 주유소 가격 비교</h2>
        <p>전국 시도별 평균 유가 및 최저가 주유소를 한눈에 비교하세요</p>
        <div class="nk-gas-update" id="nkGasUpdate">데이터 로딩 중...</div>
    </div>

    <!-- Product Selector -->
    <div class="nk-gas-prod-bar">
        <?php foreach ( $products as $code => $name ) :
            if ( $code === 'K015' ) continue; // 등유는 주유소 비교에서 제외
        ?>
        <button type="button" class="nk-gas-prod-btn<?php echo $code === 'B027' ? ' active' : ''; ?>" data-prod="<?php echo esc_attr( $code ); ?>">
            <?php echo esc_html( $name ); ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Tabs -->
    <div class="nk-gas-tabs">
        <div class="nk-gas-tab active" data-tab="avg">&#128202; 전국 평균 유가</div>
        <div class="nk-gas-tab" data-tab="low10">&#127942; 지역별 최저가 TOP 10</div>
    </div>

    <!-- Panel 1: Average Prices -->
    <div class="nk-gas-panel active" id="nkGasAvgPanel" data-tab="avg">
        <div class="nk-gas-loading" id="nkGasAvgLoading">
            <div class="nk-gas-spinner"></div>
            <p>전국 평균 유가를 불러오는 중...</p>
        </div>
        <div id="nkGasAvgContent" style="display:none;"></div>
    </div>

    <!-- Panel 2: Cheapest Top 10 -->
    <div class="nk-gas-panel" id="nkGasLow10Panel" data-tab="low10">
        <div class="nk-gas-low-controls">
            <select class="nk-gas-area-select" id="nkGasAreaSelect">
                <?php foreach ( $areas as $code => $name ) : ?>
                <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="nk-gas-prod-btn active" id="nkGasLow10Search" style="margin-left:auto;">검색</button>
        </div>
        <div class="nk-gas-loading" id="nkGasLow10Loading" style="display:none;">
            <div class="nk-gas-spinner"></div>
            <p>최저가 주유소를 검색 중...</p>
        </div>
        <div id="nkGasLow10Content"></div>
    </div>

    <!-- Disclaimer -->
    <div class="nk-gas-disclaimer">
        &#9888;&#65039; 가격은 한국석유공사(OPINET) 기준 참고용이며 실제 주유소 가격과 다를 수 있습니다. 정확한 가격은 <a href="https://www.opinet.co.kr" target="_blank" rel="noopener">오피넷(opinet.co.kr)</a>에서 확인하세요.
    </div>

    <!-- SEO Content -->
    <div class="nk-gas-seo">
        <h3>주유소 가격 비교 가이드</h3>
        <p>
            국내 유가는 국제 원유 가격, 환율, 세금 구조에 따라 매일 변동됩니다.
            한국석유공사(OPINET)에서 제공하는 전국 주유소 가격 정보를 기반으로,
            시도별 평균 유가와 지역별 최저가 주유소를 실시간으로 비교할 수 있습니다.
        </p>
        <h3>유종별 특징</h3>
        <ul>
            <li><strong>휘발유(가솔린)</strong>: 일반 승용차에 가장 많이 사용되는 연료입니다. 옥탄가 91~94 수준으로 대부분의 가솔린 차량에 적합합니다.</li>
            <li><strong>경유(디젤)</strong>: 디젤 엔진 차량에 사용됩니다. 연비가 좋고 토크가 강해 SUV, 트럭, 화물차에 주로 사용됩니다. 휘발유보다 저렴한 편입니다.</li>
            <li><strong>고급휘발유(프리미엄)</strong>: 옥탄가 95 이상의 고급 연료로, 고성능 차량이나 수입차에 권장됩니다. 일반 휘발유 대비 리터당 200~300원 비쌉니다.</li>
        </ul>
        <h3>주유비 절약 팁</h3>
        <ul>
            <li><strong>셀프 주유소 이용</strong>: 직원이 없는 셀프 주유소는 리터당 30~80원 저렴한 경우가 많습니다.</li>
            <li><strong>알뜰 주유소 활용</strong>: 정부 지정 알뜰 주유소(자영, 농협 등)는 평균보다 40~100원 저렴합니다.</li>
            <li><strong>유가 비교 후 주유</strong>: 이 페이지나 오피넷(opinet.co.kr) 앱으로 주변 최저가를 확인하고 주유하세요.</li>
            <li><strong>신용카드 할인 활용</strong>: 주유 할인 특화 신용카드를 사용하면 리터당 50~100원 추가 할인이 가능합니다.</li>
            <li><strong>적정 속도 유지</strong>: 경제속도(80~100km/h)를 유지하면 연비를 최대 20%까지 개선할 수 있습니다.</li>
            <li><strong>타이어 공기압 관리</strong>: 적정 공기압을 유지하면 연비가 3~5% 향상됩니다.</li>
        </ul>
        <p>
            현재 국내 주유소 약 11,000여 곳의 가격 정보가 매일 업데이트됩니다.
            지역별 가격 차이는 물류비, 경쟁 환경, 브랜드 정책 등에 따라 발생하며,
            제주도와 서울이 가장 높고 세종, 충남 지역이 비교적 저렴한 편입니다.
            위 정보를 활용해 스마트하게 주유비를 절약하세요.
        </p>
    </div>
</div>

<script>
(function(){
    const AJAX_URL = '<?php echo esc_js( admin_url( "admin-ajax.php" ) ); ?>';
    const NONCE    = '<?php echo wp_create_nonce( "nalkkul_gas_nonce" ); ?>';

    let currentProd = 'B027';
    let currentArea = '01';

    /* ── Tab switching ── */
    document.querySelectorAll('.nk-gas-tab').forEach(function(tab){
        tab.addEventListener('click', function(){
            document.querySelectorAll('.nk-gas-tab').forEach(function(t){ t.classList.remove('active'); });
            document.querySelectorAll('.nk-gas-panel').forEach(function(p){ p.classList.remove('active'); });
            tab.classList.add('active');
            var target = tab.getAttribute('data-tab');
            document.querySelector('.nk-gas-panel[data-tab="'+target+'"]').classList.add('active');
        });
    });

    /* ── Product switching ── */
    document.querySelectorAll('.nk-gas-prod-btn[data-prod]').forEach(function(btn){
        btn.addEventListener('click', function(){
            document.querySelectorAll('.nk-gas-prod-btn[data-prod]').forEach(function(b){ b.classList.remove('active'); });
            btn.classList.add('active');
            currentProd = btn.getAttribute('data-prod');
            loadAvgData();
        });
    });

    /* ── Area select for low10 ── */
    var areaSelect = document.getElementById('nkGasAreaSelect');
    var low10SearchBtn = document.getElementById('nkGasLow10Search');

    low10SearchBtn.addEventListener('click', function(){
        currentArea = areaSelect.value;
        loadLow10Data();
    });

    /* ── Load Average Prices ── */
    function loadAvgData(){
        var loading = document.getElementById('nkGasAvgLoading');
        var content = document.getElementById('nkGasAvgContent');
        loading.style.display = 'block';
        content.style.display = 'none';

        var fd = new FormData();
        fd.append('action', 'nalkkul_gas_avg');
        fd.append('nonce', NONCE);
        fd.append('prodcd', currentProd);

        fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(res){
            loading.style.display = 'none';
            content.style.display = 'block';

            if(!res.success){
                content.innerHTML = '<div class="nk-gas-error">' + (res.data && res.data.message ? res.data.message : '데이터를 불러올 수 없습니다.') + '</div>';
                return;
            }

            var d = res.data;
            var prices = d.prices;
            var isDemo = d.demo;

            var prodNames = {B027:'휘발유', D047:'경유', B034:'고급휘발유'};
            var prodName = prodNames[currentProd] || '휘발유';

            /* Calculate stats */
            var vals = Object.values(prices);
            var keys = Object.keys(prices);
            var avg = vals.reduce(function(a,b){return a+b;},0) / vals.length;
            var maxP = Math.max.apply(null, vals);
            var minP = Math.min.apply(null, vals);
            var maxRegion = keys[vals.indexOf(maxP)];
            var minRegion = keys[vals.indexOf(minP)];

            var html = '';

            if(isDemo){
                html += '<div class="nk-gas-demo-badge">&#9888; 데모 데이터입니다. 실시간 정보는 <a href="https://www.opinet.co.kr" target="_blank">오피넷</a>에서 확인하세요.</div>';
            }

            /* Summary Cards */
            html += '<div class="nk-gas-avg-summary">';
            html += '<div class="nk-gas-avg-card"><div class="label">전국 평균 (' + prodName + ')</div><div class="value">' + Math.round(avg).toLocaleString() + '<span class="unit"> 원/L</span></div></div>';
            html += '<div class="nk-gas-avg-card highest"><div class="label">최고가 (' + maxRegion + ')</div><div class="value">' + Math.round(maxP).toLocaleString() + '<span class="unit"> 원/L</span></div></div>';
            html += '<div class="nk-gas-avg-card lowest"><div class="label">최저가 (' + minRegion + ')</div><div class="value">' + Math.round(minP).toLocaleString() + '<span class="unit"> 원/L</span></div></div>';
            html += '</div>';

            /* Bar Chart */
            /* Sort by price descending */
            var sorted = keys.map(function(k){ return {name: k, price: prices[k]}; });
            sorted.sort(function(a,b){ return b.price - a.price; });

            html += '<div class="nk-gas-chart">';
            html += '<div class="nk-gas-chart-title">시도별 ' + prodName + ' 평균가격 비교</div>';

            var maxVal = sorted[0].price;
            var minVal = sorted[sorted.length-1].price;
            var range = maxVal - minVal;

            sorted.forEach(function(item, idx){
                var pct = range > 0 ? ((item.price - minVal) / range * 50 + 50) : 80;
                var cls = 'mid';
                if(idx < 3) cls = 'high';
                else if(idx >= sorted.length - 3) cls = 'low';

                html += '<div class="nk-gas-bar-row">';
                html += '<div class="nk-gas-bar-label">' + item.name + '</div>';
                html += '<div class="nk-gas-bar-wrap"><div class="nk-gas-bar ' + cls + '" style="width:' + pct.toFixed(1) + '%"><span>' + Math.round(item.price).toLocaleString() + '원</span></div></div>';
                html += '</div>';
            });

            html += '</div>';

            content.innerHTML = html;

            /* Update timestamp */
            var now = new Date();
            var ts = now.getFullYear() + '.' + String(now.getMonth()+1).padStart(2,'0') + '.' + String(now.getDate()).padStart(2,'0') + ' ' + String(now.getHours()).padStart(2,'0') + ':' + String(now.getMinutes()).padStart(2,'0');
            document.getElementById('nkGasUpdate').textContent = (isDemo ? '[데모] ' : '') + '기준일시: ' + ts;
        })
        .catch(function(){
            loading.style.display = 'none';
            content.style.display = 'block';
            content.innerHTML = '<div class="nk-gas-error">데이터를 불러오는 중 오류가 발생했습니다.<br><a href="https://www.opinet.co.kr" target="_blank">오피넷(opinet.co.kr)</a>에서 직접 확인해 주세요.</div>';
        });
    }

    /* ── Load Low10 Stations ── */
    function loadLow10Data(){
        var loading = document.getElementById('nkGasLow10Loading');
        var content = document.getElementById('nkGasLow10Content');
        loading.style.display = 'block';
        content.style.display = 'none';

        var fd = new FormData();
        fd.append('action', 'nalkkul_gas_low10');
        fd.append('nonce', NONCE);
        fd.append('prodcd', currentProd);
        fd.append('area', currentArea);

        fetch(AJAX_URL, { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(res){
            loading.style.display = 'none';
            content.style.display = 'block';

            if(!res.success){
                content.innerHTML = '<div class="nk-gas-error">' + (res.data && res.data.message ? res.data.message : '데이터를 불러올 수 없습니다.') + '</div>';
                return;
            }

            var d = res.data;
            var stations = d.stations;
            var isDemo = d.demo;

            var html = '';

            if(isDemo){
                html += '<div class="nk-gas-demo-badge">&#9888; 데모 데이터입니다. 실시간 정보는 <a href="https://www.opinet.co.kr" target="_blank">오피넷</a>에서 확인하세요.</div>';
            }

            var areaNames = <?php echo wp_json_encode( $areas ); ?>;
            var areaName = areaNames[currentArea] || '서울';
            var prodNames = {B027:'휘발유', D047:'경유', B034:'고급휘발유'};
            var prodName = prodNames[currentProd] || '휘발유';

            html += '<p style="font-weight:700;font-size:1.05rem;margin-bottom:16px;color:#e74c3c;">' + areaName + ' ' + prodName + ' 최저가 TOP 10</p>';

            html += '<div class="nk-gas-station-list">';
            stations.forEach(function(s, idx){
                var rankCls = idx < 3 ? ' top3' : '';
                html += '<div class="nk-gas-station-card">';
                html += '<div class="nk-gas-station-rank' + rankCls + '">' + (idx+1) + '</div>';
                html += '<div class="nk-gas-station-info">';
                html += '<div class="nk-gas-station-name">' + escHtml(s.name) + '</div>';
                html += '<span class="nk-gas-station-brand">' + escHtml(s.brand) + '</span>';
                if(s.address){ html += '<div class="nk-gas-station-addr">' + escHtml(s.address) + '</div>'; }
                html += '</div>';
                html += '<div class="nk-gas-station-price"><span class="amount">' + Math.round(s.price).toLocaleString() + '</span><span class="won">원/L</span></div>';
                html += '</div>';
            });
            html += '</div>';

            content.innerHTML = html;
        })
        .catch(function(){
            loading.style.display = 'none';
            content.style.display = 'block';
            content.innerHTML = '<div class="nk-gas-error">데이터를 불러오는 중 오류가 발생했습니다.<br><a href="https://www.opinet.co.kr" target="_blank">오피넷(opinet.co.kr)</a>에서 직접 확인해 주세요.</div>';
        });
    }

    function escHtml(str){
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str));
        return d.innerHTML;
    }

    /* ── Initial load ── */
    loadAvgData();
})();
</script>
    <?php
    return ob_get_clean();
}
