<?php
/**
 * Plugin Name: Thisgun Real Estate
 * Description: 아파트 실거래가 조회 (국토교통부 API)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Region codes (서울 25개 구)
 * ────────────────────────────────────────────── */
function nalkkul_re_regions() {
    return array(
        '11110' => '서울 종로구',   '11140' => '서울 중구',     '11170' => '서울 용산구',
        '11200' => '서울 성동구',   '11215' => '서울 광진구',   '11230' => '서울 동대문구',
        '11260' => '서울 중랑구',   '11290' => '서울 성북구',   '11305' => '서울 강북구',
        '11320' => '서울 도봉구',   '11350' => '서울 노원구',   '11380' => '서울 은평구',
        '11410' => '서울 서대문구', '11440' => '서울 마포구',   '11470' => '서울 양천구',
        '11500' => '서울 강서구',   '11530' => '서울 구로구',   '11545' => '서울 금천구',
        '11560' => '서울 영등포구', '11590' => '서울 동작구',   '11620' => '서울 관악구',
        '11650' => '서울 서초구',   '11680' => '서울 강남구',   '11710' => '서울 송파구',
        '11740' => '서울 강동구',
    );
}

/* ──────────────────────────────────────────────
 *  Fetch API data (server-side, cached)
 * ────────────────────────────────────────────── */
function nalkkul_re_fetch( $lawd_cd, $deal_ymd ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', 'API 키가 설정되지 않았습니다.' );
    }

    $regions = nalkkul_re_regions();
    if ( ! isset( $regions[ $lawd_cd ] ) ) {
        return new WP_Error( 'bad_region', '유효하지 않은 지역코드입니다.' );
    }

    if ( ! preg_match( '/^\d{6}$/', $deal_ymd ) ) {
        return new WP_Error( 'bad_date', '유효하지 않은 거래년월입니다.' );
    }

    $cache_key = 'nalkkul_re_' . $lawd_cd . '_' . $deal_ymd;
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $urls = array(
        'http://apis.data.go.kr/1613000/RTMSDataSvcAptTradeDev/getRTMSDataSvcAptTradeDev',
        'http://openapi.molit.go.kr/OpenAPI_ToolInstall498/service/rest/RTMSOBJSvc/getRTMSDataSvcAptTradeDev',
    );

    $response = null;
    foreach ( $urls as $base_url ) {
        $url = $base_url
             . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
             . '&LAWD_CD=' . $lawd_cd
             . '&DEAL_YMD=' . $deal_ymd
             . '&pageNo=1'
             . '&numOfRows=100';

        $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

        if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
            break;
        }
    }

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'api_fail', 'API 연결에 실패했습니다: ' . $response->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        // API 미승인 또는 서버 오류 시 안내 메시지
        if ( $code === 403 ) {
            return new WP_Error( 'api_fail', '이 API는 data.go.kr에서 "국토교통부 아파트매매 실거래 상세 자료" 활용 신청 및 승인이 필요합니다. 마이페이지에서 승인 상태를 확인해주세요.' );
        }
        return new WP_Error( 'api_fail', 'API 서비스가 일시적으로 사용할 수 없습니다. (HTTP ' . $code . ')' );
    }

    $body = wp_remote_retrieve_body( $response );
    $xml  = @simplexml_load_string( $body );

    if ( ! $xml ) {
        return new WP_Error( 'parse_fail', 'API 응답을 파싱할 수 없습니다.' );
    }

    // Check result code
    $result_code = (string) ( $xml->header->resultCode ?? '' );
    if ( ! in_array( $result_code, array( '00', '000', '' ), true ) ) {
        $result_msg = (string) ( $xml->header->resultMsg ?? '알 수 없는 오류' );
        return new WP_Error( 'api_error', 'API 오류: ' . $result_msg );
    }

    $items = $xml->body->items->item ?? array();
    $data  = array();

    foreach ( $items as $item ) {
        // SimpleXML returns empty objects for missing props; use isset + string cast
        $amount_str = isset($item->{'거래금액'}) && (string)$item->{'거래금액'} !== ''
            ? (string)$item->{'거래금액'}
            : (isset($item->dealAmount) ? (string)$item->dealAmount : '0');
        $amount = (int) str_replace( ',', '', trim( $amount_str ) );

        $area_str = isset($item->{'전용면적'}) && (string)$item->{'전용면적'} !== ''
            ? (string)$item->{'전용면적'}
            : (isset($item->excluUseAr) ? (string)$item->excluUseAr : '0');
        $area = (float) $area_str;

        $apt_name = isset($item->{'아파트'}) && (string)$item->{'아파트'} !== ''
            ? (string)$item->{'아파트'}
            : (isset($item->aptNm) ? (string)$item->aptNm : '');
        $floor_str = isset($item->{'층'}) && (string)$item->{'층'} !== ''
            ? (string)$item->{'층'}
            : (isset($item->floor) ? (string)$item->floor : '');
        $deal_day = isset($item->{'일'}) && (string)$item->{'일'} !== ''
            ? (string)$item->{'일'}
            : (isset($item->dealDay) ? (string)$item->dealDay : '');
        $build_year = isset($item->{'건축년도'}) && (string)$item->{'건축년도'} !== ''
            ? (string)$item->{'건축년도'}
            : (isset($item->buildYear) ? (string)$item->buildYear : '');

        $data[] = array(
            'apt_name'    => trim( $apt_name ),
            'area'        => $area,
            'area_pyung'  => round( $area / 3.3058, 1 ),
            'floor'       => trim( $floor_str ),
            'amount'      => $amount,
            'deal_day'    => trim( $deal_day ),
            'build_year'  => trim( $build_year ),
        );
    }

    if ( ! empty( $data ) ) {
        $ttl = defined('NALKKUL_CACHE_REALESTATE') ? NALKKUL_CACHE_REALESTATE : 3600; set_transient( $cache_key, $data, $ttl );
    }

    return $data;
}

/* ──────────────────────────────────────────────
 *  Format amount: 만원 → 억 표시
 * ────────────────────────────────────────────── */
function nalkkul_re_format_amount( $amount ) {
    if ( $amount >= 10000 ) {
        $eok   = floor( $amount / 10000 );
        $rest  = $amount % 10000;
        if ( $rest > 0 ) {
            return $eok . '억 ' . number_format( $rest ) . '만';
        }
        return $eok . '억';
    }
    return number_format( $amount ) . '만';
}

/* ──────────────────────────────────────────────
 *  AJAX handler
 * ────────────────────────────────────────────── */
function nalkkul_re_ajax_search() {
    check_ajax_referer( 'nalkkul_re_nonce', 'nonce' );

    $lawd_cd  = sanitize_text_field( $_POST['lawd_cd'] ?? '' );
    $deal_ymd = sanitize_text_field( $_POST['deal_ymd'] ?? '' );

    $data = nalkkul_re_fetch( $lawd_cd, $deal_ymd );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( array( 'message' => $data->get_error_message() ) );
    }

    if ( empty( $data ) ) {
        wp_send_json_success( array(
            'items'   => array(),
            'summary' => null,
            'message' => '해당 기간에 거래 내역이 없습니다.',
        ) );
    }

    // Build summary
    $amounts = array_column( $data, 'amount' );
    $total   = count( $data );
    $avg     = round( array_sum( $amounts ) / $total );
    $max_amt = max( $amounts );
    $min_amt = min( $amounts );

    // Top 3 most traded apartments
    $apt_counts = array();
    foreach ( $data as $row ) {
        $name = $row['apt_name'];
        if ( ! isset( $apt_counts[ $name ] ) ) {
            $apt_counts[ $name ] = 0;
        }
        $apt_counts[ $name ]++;
    }
    arsort( $apt_counts );
    $top3 = array_slice( $apt_counts, 0, 3, true );
    $top3_list = array();
    foreach ( $top3 as $name => $cnt ) {
        $top3_list[] = array( 'name' => $name, 'count' => $cnt );
    }

    // Format items for output
    $formatted = array();
    foreach ( $data as $row ) {
        $formatted[] = array(
            'apt_name'    => $row['apt_name'],
            'area'        => $row['area'],
            'area_pyung'  => $row['area_pyung'],
            'floor'       => $row['floor'],
            'amount'      => $row['amount'],
            'amount_fmt'  => nalkkul_re_format_amount( $row['amount'] ),
            'deal_day'    => $row['deal_day'],
            'build_year'  => $row['build_year'],
        );
    }

    wp_send_json_success( array(
        'items'   => $formatted,
        'summary' => array(
            'total'    => $total,
            'avg'      => nalkkul_re_format_amount( $avg ),
            'avg_raw'  => $avg,
            'max'      => nalkkul_re_format_amount( $max_amt ),
            'max_raw'  => $max_amt,
            'min'      => nalkkul_re_format_amount( $min_amt ),
            'min_raw'  => $min_amt,
            'top3'     => $top3_list,
        ),
    ) );
}
add_action( 'wp_ajax_nalkkul_re_search', 'nalkkul_re_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_re_search', 'nalkkul_re_ajax_search' );

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_realestate]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_realestate', function () {
    $regions = nalkkul_re_regions();

    // Generate last 6 months
    $months = array();
    for ( $i = 0; $i < 6; $i++ ) {
        $ts    = strtotime( "-{$i} months" );
        $val   = date( 'Ym', $ts );
        $label = date( 'Y년 m월', $ts );
        $months[] = array( 'value' => $val, 'label' => $label );
    }

    $nonce = wp_create_nonce( 'nalkkul_re_nonce' );

    ob_start();
    ?>
    <style>
    /* ── Real Estate Widget ── */
    .tg-re{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-re *{box-sizing:border-box}
    .tg-re-hero{background:linear-gradient(135deg,#1e3a5f 0%,#2d5a87 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-re-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-re-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-re-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-re-controls select,.tg-re-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-re-controls select{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:140px;cursor:pointer;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-re-controls select option{color:#333;background:#fff}
    .tg-re-controls button{background:#fff;color:#1e3a5f;font-weight:700;cursor:pointer;min-width:100px;transition:background .2s,transform .1s}
    .tg-re-controls button:hover{background:#e8f0fe}
    .tg-re-controls button:active{transform:scale(.97)}
    .tg-re-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Summary cards */
    .tg-re-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px}
    .tg-re-card{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0}
    .tg-re-card-label{font-size:12px;color:#888;margin-bottom:4px;font-weight:500}
    .tg-re-card-value{font-size:20px;font-weight:800;color:#1e3a5f}
    .tg-re-card-value.high{color:#d32f2f}
    .tg-re-card-value.low{color:#1565c0}
    .tg-re-card-sub{font-size:11px;color:#aaa;margin-top:4px}

    /* Top 3 */
    .tg-re-top3{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-top3 h4{margin:0 0 12px;font-size:14px;font-weight:700;color:#333}
    .tg-re-top3-list{display:flex;flex-direction:column;gap:8px}
    .tg-re-top3-item{display:flex;align-items:center;gap:10px;font-size:13px}
    .tg-re-top3-rank{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0}
    .tg-re-top3-rank.r1{background:#ffd700}
    .tg-re-top3-rank.r2{background:#c0c0c0}
    .tg-re-top3-rank.r3{background:#cd7f32}
    .tg-re-top3-name{font-weight:600;color:#333}
    .tg-re-top3-cnt{color:#888;margin-left:auto;font-size:12px}

    /* Sort controls */
    .tg-re-sort{display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap}
    .tg-re-sort button{padding:6px 14px;border-radius:8px;border:1px solid #e0e0e0;background:#fff;font-size:12px;color:#555;cursor:pointer;font-weight:500;transition:all .15s}
    .tg-re-sort button.active{background:#1e3a5f;color:#fff;border-color:#1e3a5f}
    .tg-re-sort button:hover:not(.active){background:#f5f5f5}

    /* Table */
    .tg-re-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-table{width:100%;border-collapse:collapse;min-width:640px;background:#fff}
    .tg-re-table thead th{background:#f8f9fb;padding:12px 14px;font-size:12px;font-weight:700;color:#555;text-align:left;border-bottom:2px solid #e8e8e8;white-space:nowrap;position:sticky;top:0}
    .tg-re-table tbody tr{transition:background .15s}
    .tg-re-table tbody tr:hover{background:#f0f6ff}
    .tg-re-table tbody td{padding:11px 14px;font-size:13px;color:#333;border-bottom:1px solid #f2f2f2;white-space:nowrap}
    .tg-re-table .amt-high{color:#d32f2f;font-weight:700}
    .tg-re-table .amt-low{color:#1565c0;font-weight:700}
    .tg-re-table .amt-mid{color:#333;font-weight:600}

    /* State messages */
    .tg-re-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-re-msg.error{color:#d32f2f}
    .tg-re-loading{display:none;text-align:center;padding:40px 20px}
    .tg-re-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#1e3a5f;border-radius:50%;animation:tgReSpin .7s linear infinite}
    @keyframes tgReSpin{to{transform:rotate(360deg)}}
    .tg-re-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Responsive */
    @media(max-width:600px){
        .tg-re-hero{padding:24px 18px}
        .tg-re-hero h2{font-size:20px}
        .tg-re-controls{flex-direction:column}
        .tg-re-controls select,.tg-re-controls button{width:100%}
        .tg-re-summary{grid-template-columns:repeat(2,1fr)}
    }

    /* Dark mode */
    body.dark-mode .tg-re-hero{background:linear-gradient(135deg,#0f1f33 0%,#1a3352 100%)}
    body.dark-mode .tg-re-card,body.dark-mode .tg-re-top3{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-re-card-label{color:#71717a}
    body.dark-mode .tg-re-card-value{color:#93c5fd}
    body.dark-mode .tg-re-card-sub{color:#52525b}
    body.dark-mode .tg-re-top3 h4{color:#e4e4e7}
    body.dark-mode .tg-re-top3-name{color:#e4e4e7}
    body.dark-mode .tg-re-top3-cnt{color:#71717a}
    body.dark-mode .tg-re-sort button{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-re-sort button.active{background:#1e3a5f;color:#fff;border-color:#1e3a5f}
    body.dark-mode .tg-re-sort button:hover:not(.active){background:#374151}
    body.dark-mode .tg-re-table-wrap{border-color:#374151}
    body.dark-mode .tg-re-table{background:#1f2937}
    body.dark-mode .tg-re-table thead th{background:#111827;color:#a1a1aa;border-bottom-color:#374151}
    body.dark-mode .tg-re-table tbody tr:hover{background:#263040}
    body.dark-mode .tg-re-table tbody td{color:#d1d5db;border-bottom-color:#2d3748}
    body.dark-mode .tg-re-table .amt-mid{color:#d1d5db}
    body.dark-mode .tg-re-msg{color:#71717a}
    body.dark-mode .tg-re-loading .spinner{border-color:#374151;border-top-color:#93c5fd}
    body.dark-mode .tg-re-loading p{color:#71717a}

    /* ── 전세가율 Badge ── */
    .tg-re-jeonse-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;margin-left:6px;vertical-align:middle}
    .tg-re-jeonse-badge.safe{background:#e8f5e9;color:#2e7d32}
    .tg-re-jeonse-badge.caution{background:#fff8e1;color:#f9a825}
    .tg-re-jeonse-badge.danger{background:#ffebee;color:#c62828}
    body.dark-mode .tg-re-jeonse-badge.safe{background:#1b3d2a;color:#66bb6a}
    body.dark-mode .tg-re-jeonse-badge.caution{background:#3e3215;color:#fdd835}
    body.dark-mode .tg-re-jeonse-badge.danger{background:#3d1c1c;color:#ef5350}

    /* ── 전세가율 Info Box ── */
    .tg-re-jeonse-info{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-jeonse-info h4{margin:0 0 12px;font-size:14px;font-weight:700;color:#333}
    .tg-re-jeonse-info p{margin:6px 0;font-size:13px;color:#555;line-height:1.6}
    .tg-re-jeonse-info .rate-display{font-size:28px;font-weight:800;margin:8px 0}
    body.dark-mode .tg-re-jeonse-info{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-re-jeonse-info h4{color:#e4e4e7}
    body.dark-mode .tg-re-jeonse-info p{color:#a1a1aa}

    /* ── Gap Investment Simulator ── */
    .tg-re-gap-sim{background:#fff;border-radius:12px;padding:22px 24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-gap-sim h4{margin:0 0 16px;font-size:15px;font-weight:700;color:#1e3a5f}
    .tg-re-gap-sim-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
    .tg-re-gap-sim label{display:block;font-size:12px;color:#888;margin-bottom:4px;font-weight:500}
    .tg-re-gap-sim input{width:100%;padding:9px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;outline:none;transition:border-color .2s}
    .tg-re-gap-sim input:focus{border-color:#1e3a5f}
    .tg-re-gap-sim .unit{font-size:11px;color:#aaa;margin-top:2px}
    .tg-re-gap-sim-btn{display:inline-block;padding:10px 24px;border-radius:10px;border:none;background:linear-gradient(135deg,#1e3a5f,#2d5a87);color:#fff;font-size:14px;font-weight:700;cursor:pointer;transition:opacity .2s}
    .tg-re-gap-sim-btn:hover{opacity:.9}
    .tg-re-gap-sim-result{margin-top:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px}
    .tg-re-gap-sim-result .tg-re-card{padding:14px 16px}
    .tg-re-gap-sim-result .tg-re-card-value{font-size:18px}
    .tg-re-gap-sim-result .positive{color:#2e7d32}
    .tg-re-gap-sim-result .negative{color:#c62828}

    body.dark-mode .tg-re-gap-sim{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-re-gap-sim h4{color:#93c5fd}
    body.dark-mode .tg-re-gap-sim label{color:#71717a}
    body.dark-mode .tg-re-gap-sim input{background:#111827;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-re-gap-sim .unit{color:#52525b}

    /* ── Price Trend Chart ── */
    .tg-re-chart{background:#fff;border-radius:12px;padding:22px 24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-chart h4{margin:0 0 6px;font-size:15px;font-weight:700;color:#1e3a5f}
    .tg-re-chart-sub{font-size:12px;color:#888;margin-bottom:16px}
    .tg-re-chart-select{margin-bottom:14px}
    .tg-re-chart-select select{padding:7px 12px;border:1px solid #ddd;border-radius:8px;font-size:13px;outline:none;cursor:pointer}
    .tg-re-chart-bars{display:flex;align-items:flex-end;gap:6px;height:160px;padding:8px 0;border-bottom:2px solid #e8e8e8;position:relative}
    .tg-re-chart-bar-wrap{flex:1;display:flex;flex-direction:column;align-items:center;min-width:0}
    .tg-re-chart-bar{width:100%;max-width:48px;border-radius:6px 6px 0 0;background:linear-gradient(180deg,#2d5a87,#1e3a5f);transition:height .4s ease;position:relative;cursor:pointer;min-height:4px}
    .tg-re-chart-bar:hover{opacity:.85}
    .tg-re-chart-bar-tooltip{display:none;position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:#333;color:#fff;padding:4px 8px;border-radius:6px;font-size:11px;white-space:nowrap;z-index:5}
    .tg-re-chart-bar:hover .tg-re-chart-bar-tooltip{display:block}
    .tg-re-chart-bar-label{font-size:10px;color:#888;margin-top:6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:60px;text-align:center}
    .tg-re-chart-legend{display:flex;gap:16px;margin-top:10px;font-size:11px;color:#888}

    body.dark-mode .tg-re-chart{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-re-chart h4{color:#93c5fd}
    body.dark-mode .tg-re-chart-sub{color:#52525b}
    body.dark-mode .tg-re-chart-select select{background:#111827;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-re-chart-bars{border-bottom-color:#374151}
    body.dark-mode .tg-re-chart-bar{background:linear-gradient(180deg,#3b82f6,#1e40af)}
    body.dark-mode .tg-re-chart-bar-label{color:#71717a}
    body.dark-mode .tg-re-chart-legend{color:#52525b}
    </style>

    <div class="tg-re">
        <!-- Hero -->
        <div class="tg-re-hero">
            <h2>아파트 실거래가 조회</h2>
            <p>국토교통부 실거래가 공개시스템 데이터</p>
            <div class="tg-re-controls">
                <select id="tg-re-region">
                    <option value="">지역을 선택하세요</option>
                    <?php foreach ( $regions as $code => $name ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-re-month">
                    <?php foreach ( $months as $m ) : ?>
                    <option value="<?php echo esc_attr( $m['value'] ); ?>"><?php echo esc_html( $m['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button id="tg-re-search" type="button">조회</button>
            </div>
        </div>

        <!-- Loading -->
        <div class="tg-re-loading" id="tg-re-loading">
            <div class="spinner"></div>
            <p>실거래가를 조회하고 있습니다...</p>
        </div>

        <!-- Results container -->
        <div id="tg-re-results"></div>

        <!-- 전세가율 Info (hidden until data) -->
        <div id="tg-re-jeonse-section" style="display:none"></div>

        <!-- 시세 추이 차트 (hidden until data) -->
        <div id="tg-re-chart-section" style="display:none"></div>

        <!-- 갭투자 수익률 시뮬레이터 -->
        <div class="tg-re-gap-sim" id="tg-re-gap-sim">
            <h4>갭투자 수익률 시뮬레이터</h4>
            <div class="tg-re-gap-sim-grid">
                <div>
                    <label for="tg-gap-buy">매매가 (만원)</label>
                    <input type="number" id="tg-gap-buy" placeholder="예: 50000">
                    <div class="unit">※ 조회 결과에서 자동 입력 가능</div>
                </div>
                <div>
                    <label for="tg-gap-jeonse">전세가 (만원)</label>
                    <input type="number" id="tg-gap-jeonse" placeholder="예: 35000">
                </div>
                <div>
                    <label for="tg-gap-sell">예상 매도가 (만원)</label>
                    <input type="number" id="tg-gap-sell" placeholder="예: 55000">
                </div>
                <div>
                    <label for="tg-gap-years">보유기간 (년)</label>
                    <input type="number" id="tg-gap-years" placeholder="예: 3" value="3" min="1" max="30">
                </div>
            </div>
            <button type="button" class="tg-re-gap-sim-btn" id="tg-gap-calc">수익률 계산하기</button>
            <div id="tg-gap-result" class="tg-re-gap-sim-result" style="display:none"></div>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
        var nonce   = '<?php echo esc_js( $nonce ); ?>';

        var btnSearch  = document.getElementById('tg-re-search');
        var selRegion  = document.getElementById('tg-re-region');
        var selMonth   = document.getElementById('tg-re-month');
        var loading    = document.getElementById('tg-re-loading');
        var resultsDiv = document.getElementById('tg-re-results');

        var currentData = [];
        var currentSort = 'amount_desc';
        var summary     = null;

        btnSearch.addEventListener('click', function(){
            var region = selRegion.value;
            var month  = selMonth.value;
            if(!region){
                alert('지역을 선택해주세요.');
                return;
            }
            doSearch(region, month);
        });

        function doSearch(region, month){
            loading.style.display = 'block';
            resultsDiv.innerHTML  = '';
            btnSearch.disabled    = true;

            var fd = new FormData();
            fd.append('action','nalkkul_re_search');
            fd.append('nonce', nonce);
            fd.append('lawd_cd', region);
            fd.append('deal_ymd', month);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-re-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-re-msg">'+(res.data.message||'거래 내역이 없습니다.')+'</div>';
                    return;
                }
                currentData = res.data.items;
                summary     = res.data.summary;
                currentSort = 'amount_desc';
                renderAll();
                renderChart(currentData);
                autoFillSimulator(summary);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-re-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderAll(){
            var html = '';
            // Summary cards
            if(summary){
                html+='<div class="tg-re-summary">';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">총 거래건수</div><div class="tg-re-card-value">'+summary.total+'<span style="font-size:14px;font-weight:400;color:#888"> 건</span></div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">평균 거래가</div><div class="tg-re-card-value">'+summary.avg+'</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">최고가</div><div class="tg-re-card-value high">'+summary.max+'</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">최저가</div><div class="tg-re-card-value low">'+summary.min+'</div></div>';
                html+='</div>';

                // Top 3
                if(summary.top3&&summary.top3.length>0){
                    html+='<div class="tg-re-top3"><h4>거래 많은 아파트 TOP 3</h4><div class="tg-re-top3-list">';
                    for(var i=0;i<summary.top3.length;i++){
                        var t=summary.top3[i];
                        html+='<div class="tg-re-top3-item"><span class="tg-re-top3-rank r'+(i+1)+'">'+(i+1)+'</span><span class="tg-re-top3-name">'+escHtml(t.name)+'</span><span class="tg-re-top3-cnt">'+t.count+'건</span></div>';
                    }
                    html+='</div></div>';
                }
            }

            // Sort buttons
            html+='<div class="tg-re-sort">';
            html+=sortBtn('amount_desc','거래금액 높은순');
            html+=sortBtn('amount_asc','거래금액 낮은순');
            html+=sortBtn('area_desc','면적 넓은순');
            html+=sortBtn('deal_desc','거래일 최신순');
            html+='</div>';

            // Sort data
            var sorted = currentData.slice();
            sortData(sorted, currentSort);

            // Determine high/low thresholds
            var amounts = sorted.map(function(r){return r.amount;});
            var maxA = Math.max.apply(null,amounts);
            var minA = Math.min.apply(null,amounts);
            var range = maxA - minA;
            var highThresh = maxA - range*0.2;
            var lowThresh  = minA + range*0.2;

            // Table
            html+='<div class="tg-re-table-wrap"><table class="tg-re-table"><thead><tr>';
            html+='<th>아파트명</th><th>전용면적</th><th>층</th><th>거래금액</th><th>거래일</th><th>건축년도</th>';
            html+='</tr></thead><tbody>';

            var ym = selMonth.value;
            var dealY = ym.substring(0,4);
            var dealM = ym.substring(4,6);

            for(var i=0;i<sorted.length;i++){
                var r=sorted[i];
                var amtClass = 'amt-mid';
                if(r.amount >= highThresh) amtClass='amt-high';
                else if(r.amount <= lowThresh) amtClass='amt-low';

                var dealDate = dealY+'.'+dealM+'.'+padDay(r.deal_day);

                html+='<tr>';
                html+='<td>'+escHtml(r.apt_name)+'</td>';
                html+='<td>'+r.area+'㎡ <span style="color:#888;font-size:11px">('+r.area_pyung+'평)</span></td>';
                html+='<td>'+escHtml(r.floor)+'층</td>';
                html+='<td class="'+amtClass+'">'+escHtml(r.amount_fmt)+'</td>';
                html+='<td>'+dealDate+'</td>';
                html+='<td>'+escHtml(r.build_year)+'</td>';
                html+='</tr>';
            }
            html+='</tbody></table></div>';

            resultsDiv.innerHTML = html;

            // Bind sort buttons
            var sortBtns = resultsDiv.querySelectorAll('.tg-re-sort button');
            for(var i=0;i<sortBtns.length;i++){
                sortBtns[i].addEventListener('click',function(){
                    currentSort = this.getAttribute('data-sort');
                    renderAll();
                });
            }
        }

        function sortBtn(key, label){
            var cls = currentSort===key?' active':'';
            return '<button data-sort="'+key+'" class="'+cls+'">'+label+'</button>';
        }

        function sortData(arr, key){
            arr.sort(function(a,b){
                switch(key){
                    case 'amount_desc': return b.amount - a.amount;
                    case 'amount_asc':  return a.amount - b.amount;
                    case 'area_desc':   return b.area - a.area;
                    case 'deal_desc':   return parseInt(b.deal_day||0) - parseInt(a.deal_day||0);
                    default: return 0;
                }
            });
        }

        function padDay(d){
            d=String(parseInt(d)||0);
            return d.length<2?'0'+d:d;
        }

        function escHtml(s){
            if(!s)return'';
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s));
            return d.innerHTML;
        }

        /* ── 시세 추이 간이 차트 ── */
        function renderChart(data){
            var chartSection = document.getElementById('tg-re-chart-section');
            if(!data||data.length===0){chartSection.style.display='none';return;}

            // Group by apt_name, collect amounts
            var aptMap = {};
            for(var i=0;i<data.length;i++){
                var r = data[i];
                var key = r.apt_name;
                if(!aptMap[key]) aptMap[key]=[];
                aptMap[key].push({amount:r.amount, amount_fmt:r.amount_fmt, area:r.area, floor:r.floor, deal_day:r.deal_day});
            }

            // Find apartments with 2+ transactions
            var aptNames = [];
            for(var k in aptMap){
                if(aptMap[k].length>=2) aptNames.push(k);
            }
            if(aptNames.length===0){chartSection.style.display='none';return;}

            aptNames.sort();

            var html='<div class="tg-re-chart">';
            html+='<h4>시세 추이 차트</h4>';
            html+='<p class="tg-re-chart-sub">같은 단지 내 복수 거래가 있는 아파트의 가격 분포를 보여줍니다</p>';

            // Dropdown to select apartment
            html+='<div class="tg-re-chart-select"><select id="tg-re-chart-apt">';
            for(var i=0;i<aptNames.length;i++){
                html+='<option value="'+escHtml(aptNames[i])+'">'+escHtml(aptNames[i])+' ('+aptMap[aptNames[i]].length+'건)</option>';
            }
            html+='</select></div>';
            html+='<div id="tg-re-chart-canvas"></div>';
            html+='</div>';

            chartSection.innerHTML=html;
            chartSection.style.display='block';

            // Store aptMap globally for chart re-render
            window._tgReAptMap = aptMap;

            var aptSelect = document.getElementById('tg-re-chart-apt');
            drawBars(aptNames[0]);
            aptSelect.addEventListener('change',function(){
                drawBars(this.value);
            });
        }

        function drawBars(aptName){
            var canvas = document.getElementById('tg-re-chart-canvas');
            if(!canvas||!window._tgReAptMap) return;
            var records = window._tgReAptMap[aptName];
            if(!records||records.length===0){canvas.innerHTML='';return;}

            // Sort by deal_day
            var sorted = records.slice().sort(function(a,b){return parseInt(a.deal_day||0)-parseInt(b.deal_day||0);});

            // Take last 10 if more
            if(sorted.length>10) sorted = sorted.slice(sorted.length-10);

            var maxAmt = 0;
            for(var i=0;i<sorted.length;i++){
                if(sorted[i].amount>maxAmt) maxAmt=sorted[i].amount;
            }
            if(maxAmt===0) maxAmt=1;

            var ym = document.getElementById('tg-re-month').value;
            var dealM = ym.substring(4,6);

            var html='<div class="tg-re-chart-bars">';
            for(var i=0;i<sorted.length;i++){
                var r=sorted[i];
                var pct = Math.max((r.amount/maxAmt)*100,3);
                var dayStr = dealM+'/'+padDay(r.deal_day);
                var label = r.area+'㎡ '+r.floor+'층';
                html+='<div class="tg-re-chart-bar-wrap">';
                html+='<div class="tg-re-chart-bar" style="height:'+pct+'%">';
                html+='<div class="tg-re-chart-bar-tooltip">'+r.amount_fmt+' ('+label+')</div>';
                html+='</div>';
                html+='<div class="tg-re-chart-bar-label">'+dayStr+'</div>';
                html+='</div>';
            }
            html+='</div>';
            html+='<div class="tg-re-chart-legend"><span>거래일 순서 (좌→우)</span><span>막대 높이 = 거래금액 비율</span></div>';

            canvas.innerHTML=html;
        }

        /* ── Auto-fill simulator from search results ── */
        function autoFillSimulator(summary){
            if(!summary) return;
            var buyInput = document.getElementById('tg-gap-buy');
            if(buyInput && summary.avg_raw){
                buyInput.value = summary.avg_raw;
            }
        }

        /* ── 갭투자 수익률 시뮬레이터 ── */
        var gapCalcBtn = document.getElementById('tg-gap-calc');
        if(gapCalcBtn){
            gapCalcBtn.addEventListener('click', function(){
                var buyPrice   = parseInt(document.getElementById('tg-gap-buy').value)||0;
                var jeonse     = parseInt(document.getElementById('tg-gap-jeonse').value)||0;
                var sellPrice  = parseInt(document.getElementById('tg-gap-sell').value)||0;
                var years      = parseFloat(document.getElementById('tg-gap-years').value)||1;

                if(buyPrice<=0){alert('매매가를 입력해주세요.');return;}
                if(jeonse<=0){alert('전세가를 입력해주세요.');return;}
                if(jeonse>=buyPrice){alert('전세가는 매매가보다 작아야 합니다.');return;}
                if(sellPrice<=0){alert('예상 매도가를 입력해주세요.');return;}
                if(years<=0){alert('보유기간을 1년 이상 입력해주세요.');return;}

                var gap = buyPrice - jeonse;            // 투자금(갭)
                var profit = sellPrice - buyPrice;      // 매매 차익
                var roi = (profit / gap) * 100;         // 수익률
                var annualRoi = (Math.pow(1 + profit/gap, 1/years) - 1)*100; // 연환산 수익률

                // 취득세 개략 (6~9억 이하 1주택 기준: 1~3%)
                var acqTaxRate = 0.011; // 1.1% 기본
                if(buyPrice*10000 > 600000000) acqTaxRate = 0.022; // 6억 초과 2.2%
                if(buyPrice*10000 > 900000000) acqTaxRate = 0.033; // 9억 초과 3.3%
                var acqTax = Math.round(buyPrice * acqTaxRate);

                // 양도세 개략 추정 (2년 이상 보유 1주택 기본세율 적용, 단순화)
                var taxableGain = profit - acqTax; // 필요경비 간이 공제
                var capitalGainTax = 0;
                if(taxableGain > 0 && years >= 2){
                    // 기본공제 250만원
                    var taxBase = Math.max(taxableGain - 250, 0);
                    if(taxBase <= 1400) capitalGainTax = Math.round(taxBase * 0.06);
                    else if(taxBase <= 5000) capitalGainTax = Math.round(84 + (taxBase-1400)*0.15);
                    else if(taxBase <= 8800) capitalGainTax = Math.round(624 + (taxBase-5000)*0.24);
                    else capitalGainTax = Math.round(1536 + (taxBase-8800)*0.35);
                } else if(taxableGain > 0 && years < 2){
                    // 2년 미만 단기: 60~70%
                    capitalGainTax = Math.round(taxableGain * (years < 1 ? 0.70 : 0.60));
                }

                var netProfit = profit - acqTax - capitalGainTax;
                var netRoi = (netProfit / gap) * 100;

                // 전세가율 표시
                var jeonseRatio = (jeonse / buyPrice * 100).toFixed(1);
                var ratioClass = 'safe';
                var ratioLabel = '안전';
                if(jeonseRatio > 80){ ratioClass='danger'; ratioLabel='위험';}
                else if(jeonseRatio > 60){ ratioClass='caution'; ratioLabel='보통';}

                var resultDiv = document.getElementById('tg-gap-result');
                var html = '';

                // 전세가율 badge
                html+='<div class="tg-re-card" style="grid-column:1/-1">';
                html+='<div class="tg-re-card-label">전세가율</div>';
                html+='<div class="tg-re-card-value">'+jeonseRatio+'%';
                html+=' <span class="tg-re-jeonse-badge '+ratioClass+'">'+ratioLabel+'</span></div>';
                html+='<div class="tg-re-card-sub">전세가율 = 전세가 ÷ 매매가 × 100% (60% 이하: 안전, 60~80%: 보통, 80%+: 위험)</div>';
                html+='</div>';

                html+='<div class="tg-re-card"><div class="tg-re-card-label">투자금 (갭)</div><div class="tg-re-card-value">'+formatMan(gap)+'</div><div class="tg-re-card-sub">매매가 - 전세가</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">매매 차익</div><div class="tg-re-card-value '+(profit>=0?'positive':'negative')+'">'+formatMan(profit)+'</div><div class="tg-re-card-sub">예상매도가 - 매매가</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">수익률 (ROI)</div><div class="tg-re-card-value '+(roi>=0?'positive':'negative')+'">'+roi.toFixed(1)+'%</div><div class="tg-re-card-sub">차익 ÷ 투자금</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">연환산 수익률</div><div class="tg-re-card-value '+(annualRoi>=0?'positive':'negative')+'">'+annualRoi.toFixed(1)+'%</div><div class="tg-re-card-sub">보유기간 '+years+'년 기준</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">취득세 (추정)</div><div class="tg-re-card-value">'+formatMan(acqTax)+'</div><div class="tg-re-card-sub">세율 '+(acqTaxRate*100).toFixed(1)+'% (1주택 기준)</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">양도세 (추정)</div><div class="tg-re-card-value">'+formatMan(capitalGainTax)+'</div><div class="tg-re-card-sub">'+(years<2?'단기양도 중과':'기본세율 적용')+'</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">순수익 (세후)</div><div class="tg-re-card-value '+(netProfit>=0?'positive':'negative')+'">'+formatMan(netProfit)+'</div><div class="tg-re-card-sub">차익 - 취득세 - 양도세</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">순수익률</div><div class="tg-re-card-value '+(netRoi>=0?'positive':'negative')+'">'+netRoi.toFixed(1)+'%</div><div class="tg-re-card-sub">순수익 ÷ 투자금</div></div>';

                html+='<div style="grid-column:1/-1;padding:10px 0;font-size:11px;color:#aaa;line-height:1.5">';
                html+='※ 취득세·양도세는 1주택자 기준 개략 추정치이며, 실제 세금은 보유 주택 수, 조정대상지역 여부, 장기보유특별공제 등에 따라 크게 달라집니다. 정확한 세금은 세무사 상담을 권장합니다.';
                html+='</div>';

                resultDiv.innerHTML = html;
                resultDiv.style.display = 'grid';
            });
        }

        function formatMan(v){
            if(v<0) return '-'+formatManAbs(-v);
            return formatManAbs(v);
        }
        function formatManAbs(v){
            if(v>=10000){
                var eok=Math.floor(v/10000);
                var rest=v%10000;
                if(rest>0) return eok+'억 '+numberWithCommas(rest)+'만';
                return eok+'억';
            }
            return numberWithCommas(v)+'만';
        }
        function numberWithCommas(x){
            return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g,',');
        }
    })();
    </script>
    <?php
    return ob_get_clean();
} );
