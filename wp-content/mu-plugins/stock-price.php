<?php
/**
 * Plugin Name: Thisgun Stock Price (주식시세 조회)
 * Description: 금융위원회 주식시세정보 API를 이용한 개별 종목 시세 조회 (shortcode: [nalkkul_stockprice])
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Preserve original implementation; no public hooks while the service is withdrawn.
if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return; }

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

define( 'NALKKUL_STOCKPRICE_API_URL', 'https://apis.data.go.kr/1160100/service/GetStockSecuritiesInfoService/getStockPriceInfo' );
define( 'NALKKUL_STOCKPRICE_RATE_LIMIT', 30 );

/**
 * Rate limiting per IP (using transients).
 */
function nalkkul_stockprice_check_rate_limit() {
    $ip   = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key  = 'nalkkul_sp_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_STOCKPRICE_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/**
 * Format price with commas: 85400 -> "85,400"
 */
function nalkkul_stockprice_format_price( $val ) {
    $val = trim( (string) $val );
    if ( ! is_numeric( $val ) ) {
        return $val;
    }
    return number_format( (int) $val );
}

/**
 * Format change with sign and arrow: 500 -> "▲ 500", -300 -> "▼ 300"
 */
function nalkkul_stockprice_format_change( $val ) {
    $num = (int) $val;
    if ( $num > 0 ) {
        return "\xE2\x96\xB2 " . number_format( $num );
    } elseif ( $num < 0 ) {
        return "\xE2\x96\xBC " . number_format( abs( $num ) );
    }
    return '0';
}

/**
 * Format percentage: 1.42 -> "+1.42%", -0.94 -> "-0.94%"
 */
function nalkkul_stockprice_format_percent( $val ) {
    $num = (float) $val;
    $sign = $num > 0 ? '+' : '';
    return $sign . number_format( $num, 2 ) . '%';
}

/**
 * Format large monetary value to 조/억 units.
 * e.g. 510000000000000 -> "510조"
 * e.g. 1234567890000 -> "1조 2,345억"
 */
function nalkkul_stockprice_format_large_number( $val ) {
    $num = (float) $val;
    if ( $num <= 0 ) {
        return '0';
    }

    $jo  = floor( $num / 1000000000000 );   // 조 (trillion)
    $eok = floor( ( $num - $jo * 1000000000000 ) / 100000000 ); // 억

    if ( $jo > 0 && $eok > 0 ) {
        return number_format( $jo ) . '조 ' . number_format( $eok ) . '억';
    } elseif ( $jo > 0 ) {
        return number_format( $jo ) . '조';
    } elseif ( $eok > 0 ) {
        return number_format( $eok ) . '억';
    }
    return number_format( $num );
}

/**
 * Format trade amount to 억 단위.
 * e.g. 1234567890000 -> "1조 2,345억"
 */
function nalkkul_stockprice_format_trade_amount( $val ) {
    return nalkkul_stockprice_format_large_number( $val );
}

/**
 * Format date: "20260325" -> "2026.03.25"
 */
function nalkkul_stockprice_format_date( $raw ) {
    $raw = trim( (string) $raw );
    if ( strlen( $raw ) < 8 ) {
        return $raw;
    }
    return substr( $raw, 0, 4 ) . '.' . substr( $raw, 4, 2 ) . '.' . substr( $raw, 6, 2 );
}

/* ──────────────────────────────────────────────
 *  2. API Call: 주식시세정보
 * ────────────────────────────────────────────── */

function nalkkul_stockprice_fetch( $itms_nm, $bas_dt = '', $mrkt_cls = '' ) {
    if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) {
        return new WP_Error( 'service_retired', '주식 시세·분석 서비스는 현재 제공하지 않습니다.' );
    }
    if ( mb_strlen( trim( $itms_nm ) ) < 2 || mb_strlen( $itms_nm ) > 50 ) {
        return new WP_Error( 'bad_name', '종목명을 2~50글자로 입력해주세요.' );
    }
    if ( '' !== $bas_dt && ( ! preg_match( '/^\d{8}$/', $bas_dt )
        || ! checkdate( (int) substr( $bas_dt, 4, 2 ), (int) substr( $bas_dt, 6, 2 ), (int) substr( $bas_dt, 0, 4 ) ) ) ) {
        return new WP_Error( 'bad_date', '유효한 기준일을 입력해주세요. (YYYYMMDD)' );
    }
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    // Build cache key
    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;
    $cache_key = 'nalkkul_sp_v2_' . md5( $itms_nm . '_' . $bas_dt . '_' . $mrkt_cls );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    // Build URL - serviceKey must NOT be double-encoded
    $url = NALKKUL_STOCKPRICE_API_URL
        . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
        . '&numOfRows=20'
        . '&pageNo=1'
        . '&resultType=json'
        . '&itmsNm=' . rawurlencode( $itms_nm );

    if ( ! empty( $bas_dt ) ) {
        $url .= '&basDt=' . rawurlencode( $bas_dt );
    }
    if ( ! empty( $mrkt_cls ) ) {
        $url .= '&mrktCls=' . rawurlencode( $mrkt_cls );
    }

    $resp = wp_remote_get( $url, array(
        'timeout' => 15,
        'headers' => array( 'Accept' => 'application/json' ),
    ) );

    if ( is_wp_error( $resp ) ) {
        return new WP_Error( 'api_fail', '시세 제공기관에 연결하지 못했습니다. 잠시 후 다시 시도해주세요.' );
    }

    $code = wp_remote_retrieve_response_code( $resp );
    $raw  = wp_remote_retrieve_body( $resp );

    // Handle 403 - API not yet approved
    if ( $code === 403 || $code === 401 ) {
        return new WP_Error( 'not_approved', '이 서비스는 현재 준비 중입니다. data.go.kr에서 \'금융위원회_주식시세정보\' API 활용 신청 후 이용 가능합니다.' );
    }

    if ( $code !== 200 ) {
        return new WP_Error( 'api_fail', 'API 응답 오류 (HTTP ' . $code . ')' );
    }

    $body = json_decode( $raw, true );

    $result_code = (string) ( $body['response']['header']['resultCode'] ?? '' );
    if ( ! in_array( $result_code, array( '00', '000' ), true ) ) {
        return new WP_Error( 'api_error', '시세 제공기관에서 정상 자료를 받지 못했습니다. 잠시 후 다시 시도해주세요.' );
    }
    $response_body = $body['response']['body'] ?? null;
    if ( ! is_array( $response_body ) || ! isset( $response_body['totalCount'] )
        || ! is_numeric( $response_body['totalCount'] ) || (int) $response_body['totalCount'] < 0 ) {
        return new WP_Error( 'bad_response', '시세 응답 형식을 확인할 수 없습니다.' );
    }

    // Parse response: response > body > items > item
    $items = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $items = $body['response']['body']['items']['item'];
        // Ensure it's always a list
        if ( isset( $items['basDt'] ) ) {
            $items = array( $items );
        }
    }

    $total = $body['response']['body']['totalCount'] ?? 0;
    if ( ! is_array( $items ) || ( (int) $total > 0 && empty( $items ) )
        || ( 0 === (int) $total && ! empty( $items ) ) ) {
        return new WP_Error( 'bad_response', '시세 응답의 건수와 자료가 일치하지 않습니다.' );
    }
    foreach ( $items as $item ) {
        if ( ! is_array( $item ) || ! isset( $item['basDt'], $item['itmsNm'], $item['clpr'] )
            || ! preg_match( '/^\d{8}$/', (string) $item['basDt'] )
            || ! checkdate( (int) substr( $item['basDt'], 4, 2 ), (int) substr( $item['basDt'], 6, 2 ), (int) substr( $item['basDt'], 0, 4 ) )
            || ! is_numeric( $item['clpr'] ) || (float) $item['clpr'] < 0 ) {
            return new WP_Error( 'bad_response', '시세 응답의 필수 항목을 확인할 수 없습니다.' );
        }
    }
    usort( $items, fn( $a, $b ) => strcmp( (string) $b['basDt'], (string) $a['basDt'] ) );

    $result = array(
        'totalCount' => (int) $total,
        'items'      => $items,
    );

    set_transient( $cache_key, $result, $ttl );
    return $result;
}

/* ──────────────────────────────────────────────
 *  3. AJAX Handler
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_stockprice_search', 'nalkkul_stockprice_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_stockprice_search', 'nalkkul_stockprice_ajax_search' );

function nalkkul_stockprice_ajax_search() {
    // Nonce check
    if ( ! check_ajax_referer( 'nalkkul_stockprice_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.' ), 403 );
    }

    // Rate limit
    if ( ! nalkkul_stockprice_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '요청 한도를 초과했습니다. 잠시 후 다시 시도해주세요.' ), 429 );
    }

    $itms_nm  = isset( $_POST['itms_nm'] ) ? sanitize_text_field( wp_unslash( $_POST['itms_nm'] ) ) : '';
    $bas_dt   = isset( $_POST['bas_dt'] ) ? sanitize_text_field( wp_unslash( $_POST['bas_dt'] ) ) : '';
    $mrkt_cls = isset( $_POST['mrkt_cls'] ) ? sanitize_text_field( wp_unslash( $_POST['mrkt_cls'] ) ) : '';

    if ( empty( $itms_nm ) || mb_strlen( $itms_nm ) < 2 ) {
        wp_send_json_error( array( 'message' => '종목명을 2글자 이상 입력해주세요.' ) );
    }

    // Validate bas_dt format if provided
    if ( ! empty( $bas_dt ) && ( ! preg_match( '/^\d{8}$/', $bas_dt )
        || ! checkdate( (int) substr( $bas_dt, 4, 2 ), (int) substr( $bas_dt, 6, 2 ), (int) substr( $bas_dt, 0, 4 ) ) ) ) {
        wp_send_json_error( array( 'message' => '날짜 형식이 올바르지 않습니다. (YYYYMMDD)' ) );
    }

    // Validate mrkt_cls
    if ( ! empty( $mrkt_cls ) && ! in_array( $mrkt_cls, array( 'KOSPI', 'KOSDAQ' ), true ) ) {
        $mrkt_cls = '';
    }

    $result = nalkkul_stockprice_fetch( $itms_nm, $bas_dt, $mrkt_cls );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  4. Shortcode: [nalkkul_stockprice]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_stockprice', function () {
    ob_start();

    $nonce    = wp_create_nonce( 'nalkkul_stockprice_nonce' );
    $ajax_url = admin_url( 'admin-ajax.php' );
    $has_key  = defined( 'NALKKUL_DATA_GO_KR_KEY' ) && ! empty( NALKKUL_DATA_GO_KR_KEY );
    ?>
    <style>
    /* ── Stock Price Widget ── */
    .tg-sp-wrap{max-width:900px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}

    /* Hero */
    .tg-sp-hero{background:linear-gradient(135deg,#1a237e 0%,#283593 100%);border-radius:20px;padding:48px 32px 40px;text-align:center;margin-bottom:32px;position:relative;overflow:hidden}
    .tg-sp-hero::before{content:'';position:absolute;top:-50%;right:-30%;width:60%;height:200%;background:radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%);pointer-events:none}
    .tg-sp-hero-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-sp-hero h2{color:#fff;font-size:28px;font-weight:800;margin:0 0 8px;letter-spacing:-.5px}
    .tg-sp-hero p{color:rgba(255,255,255,.75);font-size:15px;margin:0 0 28px}

    /* Search */
    .tg-sp-search-box{display:flex;gap:10px;max-width:560px;margin:0 auto 20px;position:relative}
    .tg-sp-search-box input{flex:1;padding:14px 20px;border:none;border-radius:12px;font-size:16px;background:#fff;color:#1e293b;box-shadow:0 4px 20px rgba(0,0,0,.15);outline:none;transition:box-shadow .2s}
    .tg-sp-search-box input::placeholder{color:#94a3b8}
    .tg-sp-search-box input:focus{box-shadow:0 4px 24px rgba(26,35,126,.3)}
    .tg-sp-search-box button{padding:14px 28px;border:none;border-radius:12px;background:#fff;color:#1a237e;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-sp-search-box button:hover{background:#e8eaf6;transform:translateY(-1px)}
    .tg-sp-search-box button:disabled{opacity:.6;cursor:not-allowed;transform:none}

    /* Popular tags */
    .tg-sp-tags{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
    .tg-sp-tag{padding:6px 16px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:20px;color:rgba(255,255,255,.9);font-size:13px;cursor:pointer;transition:all .2s;text-decoration:none}
    .tg-sp-tag:hover{background:rgba(255,255,255,.25);color:#fff;transform:translateY(-1px)}

    /* Loading */
    .tg-sp-loading{text-align:center;padding:48px 20px;display:none}
    .tg-sp-spinner{display:inline-block;width:40px;height:40px;border:3px solid #e2e8f0;border-top-color:#1a237e;border-radius:50%;animation:tgSpSpin 0.8s linear infinite}
    @keyframes tgSpSpin{to{transform:rotate(360deg)}}
    .tg-sp-loading-text{color:#64748b;font-size:14px;margin-top:12px}

    /* Error / Empty */
    .tg-sp-message{text-align:center;padding:48px 20px;display:none}
    .tg-sp-message-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-sp-message-text{color:#64748b;font-size:15px;line-height:1.6}

    /* Result section */
    .tg-sp-results{display:none}

    /* Main card */
    .tg-sp-card{background:#fff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;margin-bottom:24px;box-shadow:0 2px 12px rgba(0,0,0,.06)}
    .tg-sp-card-header{padding:24px 28px 20px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:flex-start;gap:16px}
    .tg-sp-card-name{font-size:24px;font-weight:800;color:#1e293b;line-height:1.3}
    .tg-sp-card-code{font-size:13px;color:#94a3b8;margin-top:4px}
    .tg-sp-badge{padding:5px 12px;border-radius:8px;font-size:12px;font-weight:700;white-space:nowrap;flex-shrink:0}
    .tg-sp-badge-kospi{background:#dbeafe;color:#1d4ed8}
    .tg-sp-badge-kosdaq{background:#dcfce7;color:#16a34a}

    /* Price section */
    .tg-sp-price-section{padding:28px;text-align:center;border-bottom:1px solid #f1f5f9}
    .tg-sp-price-main{font-size:40px;font-weight:800;letter-spacing:-1px;margin-bottom:8px}
    .tg-sp-price-change{font-size:18px;font-weight:600}
    .tg-sp-up .tg-sp-price-main,.tg-sp-up .tg-sp-price-change{color:#d32f2f}
    .tg-sp-down .tg-sp-price-main,.tg-sp-down .tg-sp-price-change{color:#1565c0}
    .tg-sp-flat .tg-sp-price-main,.tg-sp-flat .tg-sp-price-change{color:#757575}
    .tg-sp-price-date{font-size:13px;color:#94a3b8;margin-top:8px}

    /* Detail grid */
    .tg-sp-detail-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-bottom:1px solid #f1f5f9}
    .tg-sp-detail-item{padding:16px 20px;text-align:center;border-right:1px solid #f1f5f9}
    .tg-sp-detail-item:nth-child(3n){border-right:none}
    .tg-sp-detail-label{font-size:12px;color:#94a3b8;margin-bottom:4px;font-weight:500}
    .tg-sp-detail-value{font-size:16px;font-weight:700;color:#1e293b}

    /* Extra info */
    .tg-sp-extra{display:grid;grid-template-columns:repeat(2,1fr);gap:0}
    .tg-sp-extra-item{padding:16px 20px;text-align:center;border-right:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9}
    .tg-sp-extra-item:nth-child(2n){border-right:none}
    .tg-sp-extra-item:nth-last-child(-n+2){border-bottom:none}
    .tg-sp-extra-label{font-size:12px;color:#94a3b8;margin-bottom:4px;font-weight:500}
    .tg-sp-extra-value{font-size:15px;font-weight:700;color:#1e293b}

    /* History table */
    .tg-sp-history{display:none}
    .tg-sp-history h3{font-size:18px;font-weight:700;color:#1e293b;margin:0 0 16px;padding-left:4px}
    .tg-sp-table-wrap{overflow-x:auto;border-radius:12px;border:1px solid #e2e8f0}
    .tg-sp-table{width:100%;border-collapse:collapse;font-size:14px}
    .tg-sp-table thead{background:#f8fafc}
    .tg-sp-table th{padding:12px 16px;text-align:center;font-weight:600;color:#64748b;font-size:13px;border-bottom:2px solid #e2e8f0;white-space:nowrap}
    .tg-sp-table td{padding:10px 16px;text-align:center;border-bottom:1px solid #f1f5f9;white-space:nowrap}
    .tg-sp-table tbody tr:last-child td{border-bottom:none}
    .tg-sp-table tbody tr:hover{background:#f8fafc}
    .tg-sp-table .tg-sp-row-up{background:rgba(211,47,47,.04)}
    .tg-sp-table .tg-sp-row-down{background:rgba(21,101,192,.04)}
    .tg-sp-table .tg-sp-row-up:hover{background:rgba(211,47,47,.08)}
    .tg-sp-table .tg-sp-row-down:hover{background:rgba(21,101,192,.08)}
    .tg-sp-table .tg-sp-td-up{color:#d32f2f;font-weight:600}
    .tg-sp-table .tg-sp-td-down{color:#1565c0;font-weight:600}
    .tg-sp-table .tg-sp-td-flat{color:#757575}
    .tg-sp-table .tg-sp-td-price{font-weight:700;color:#1e293b}

    /* Mobile responsive */
    @media(max-width:640px){
        .tg-sp-hero{padding:36px 20px 32px}
        .tg-sp-hero h2{font-size:22px}
        .tg-sp-search-box{flex-direction:column}
        .tg-sp-search-box button{padding:12px}
        .tg-sp-card-header{padding:20px;flex-direction:column;gap:8px}
        .tg-sp-card-name{font-size:20px}
        .tg-sp-price-section{padding:20px}
        .tg-sp-price-main{font-size:32px}
        .tg-sp-price-change{font-size:16px}
        .tg-sp-detail-grid{grid-template-columns:repeat(3,1fr)}
        .tg-sp-detail-item{padding:12px 8px}
        .tg-sp-detail-value{font-size:14px}
        .tg-sp-extra{grid-template-columns:1fr 1fr}
        .tg-sp-extra-item{padding:12px}
        .tg-sp-extra-value{font-size:14px}
    }

    /* Dark mode */
    body.dark-mode .tg-sp-card{background:#1f2937;border-color:#374151;box-shadow:0 2px 12px rgba(0,0,0,.2)}
    body.dark-mode .tg-sp-card-header{border-bottom-color:#374151}
    body.dark-mode .tg-sp-card-name{color:#e4e4e7}
    body.dark-mode .tg-sp-card-code{color:#71717a}
    body.dark-mode .tg-sp-badge-kospi{background:#1e3a5f;color:#60a5fa}
    body.dark-mode .tg-sp-badge-kosdaq{background:#14532d;color:#4ade80}
    body.dark-mode .tg-sp-price-section{border-bottom-color:#374151}
    body.dark-mode .tg-sp-flat .tg-sp-price-main,body.dark-mode .tg-sp-flat .tg-sp-price-change{color:#a1a1aa}
    body.dark-mode .tg-sp-price-date{color:#71717a}
    body.dark-mode .tg-sp-detail-grid{border-bottom-color:#374151}
    body.dark-mode .tg-sp-detail-item{border-right-color:#374151}
    body.dark-mode .tg-sp-detail-label{color:#71717a}
    body.dark-mode .tg-sp-detail-value{color:#e4e4e7}
    body.dark-mode .tg-sp-extra-item{border-right-color:#374151;border-bottom-color:#374151}
    body.dark-mode .tg-sp-extra-label{color:#71717a}
    body.dark-mode .tg-sp-extra-value{color:#e4e4e7}
    body.dark-mode .tg-sp-table-wrap{border-color:#374151}
    body.dark-mode .tg-sp-table thead{background:#111827}
    body.dark-mode .tg-sp-table th{color:#9ca3af;border-bottom-color:#374151}
    body.dark-mode .tg-sp-table td{border-bottom-color:#374151}
    body.dark-mode .tg-sp-table .tg-sp-td-price{color:#e4e4e7}
    body.dark-mode .tg-sp-table tbody tr:hover{background:#111827}
    body.dark-mode .tg-sp-table .tg-sp-row-up{background:rgba(211,47,47,.08)}
    body.dark-mode .tg-sp-table .tg-sp-row-down{background:rgba(21,101,192,.08)}
    body.dark-mode .tg-sp-table .tg-sp-row-up:hover{background:rgba(211,47,47,.12)}
    body.dark-mode .tg-sp-table .tg-sp-row-down:hover{background:rgba(21,101,192,.12)}
    body.dark-mode .tg-sp-history h3{color:#e4e4e7}
    body.dark-mode .tg-sp-loading-text{color:#71717a}
    body.dark-mode .tg-sp-message-text{color:#71717a}
    </style>

    <div class="tg-sp-wrap">
        <!-- Hero -->
        <div class="tg-sp-hero">
            <span class="tg-sp-hero-icon">&#x1F4C8;</span>
            <h2>주식시세 조회</h2>
            <p>금융위원회 주식시세정보 API로 국내 주식 시세를 조회합니다</p>

            <?php if ( ! $has_key ) : ?>
                <div style="background:rgba(255,255,255,.1);border-radius:12px;padding:16px;color:rgba(255,255,255,.9);font-size:14px;">
                    API 키가 설정되지 않았습니다.
                </div>
            <?php else : ?>
                <div class="tg-sp-search-box">
                    <input type="text" id="tg-sp-input" aria-label="조회할 종목명" placeholder="종목명을 입력하세요 (예: 삼성전자)" maxlength="50" autocomplete="off">
                    <button type="button" id="tg-sp-btn" onclick="tgSpSearch()">검색</button>
                </div>

                <div class="tg-sp-tags">
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('삼성전자')">삼성전자</button>
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('SK하이닉스')">SK하이닉스</button>
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('NAVER')">NAVER</button>
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('카카오')">카카오</button>
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('현대차')">현대차</button>
                    <button type="button" class="tg-sp-tag" onclick="tgSpQuick('LG에너지솔루션')">LG에너지솔루션</button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Loading -->
        <div class="tg-sp-loading" id="tg-sp-loading">
            <div class="tg-sp-spinner"></div>
            <div class="tg-sp-loading-text">시세 정보를 조회하고 있습니다...</div>
        </div>

        <!-- Message (error / empty) -->
        <div class="tg-sp-message" id="tg-sp-message">
            <span class="tg-sp-message-icon" id="tg-sp-msg-icon">&#x1F50D;</span>
            <div class="tg-sp-message-text" id="tg-sp-msg-text"></div>
        </div>

        <!-- Results -->
        <div class="tg-sp-results" id="tg-sp-results">
            <!-- Main card -->
            <div class="tg-sp-card">
                <div class="tg-sp-card-header">
                    <div>
                        <div class="tg-sp-card-name" id="tg-sp-name"></div>
                        <div class="tg-sp-card-code" id="tg-sp-code"></div>
                    </div>
                    <span class="tg-sp-badge" id="tg-sp-market"></span>
                </div>

                <div class="tg-sp-price-section" id="tg-sp-price-section">
                    <div class="tg-sp-price-main" id="tg-sp-price"></div>
                    <div class="tg-sp-price-change" id="tg-sp-change"></div>
                    <div class="tg-sp-price-date" id="tg-sp-date"></div>
                </div>

                <div class="tg-sp-detail-grid">
                    <div class="tg-sp-detail-item">
                        <div class="tg-sp-detail-label">시가</div>
                        <div class="tg-sp-detail-value" id="tg-sp-mkp">-</div>
                    </div>
                    <div class="tg-sp-detail-item">
                        <div class="tg-sp-detail-label">고가</div>
                        <div class="tg-sp-detail-value" id="tg-sp-hipr">-</div>
                    </div>
                    <div class="tg-sp-detail-item">
                        <div class="tg-sp-detail-label">저가</div>
                        <div class="tg-sp-detail-value" id="tg-sp-lopr">-</div>
                    </div>
                </div>

                <div class="tg-sp-extra">
                    <div class="tg-sp-extra-item">
                        <div class="tg-sp-extra-label">거래량</div>
                        <div class="tg-sp-extra-value" id="tg-sp-trqu">-</div>
                    </div>
                    <div class="tg-sp-extra-item">
                        <div class="tg-sp-extra-label">거래대금</div>
                        <div class="tg-sp-extra-value" id="tg-sp-trprc">-</div>
                    </div>
                    <div class="tg-sp-extra-item">
                        <div class="tg-sp-extra-label">시가총액</div>
                        <div class="tg-sp-extra-value" id="tg-sp-mktot">-</div>
                    </div>
                    <div class="tg-sp-extra-item">
                        <div class="tg-sp-extra-label">상장주식수</div>
                        <div class="tg-sp-extra-value" id="tg-sp-lstg">-</div>
                    </div>
                </div>
            </div>

            <!-- History table -->
            <div class="tg-sp-history" id="tg-sp-history">
                <h3>불러온 시세 이력 (최대 20건)</h3>
                <div class="tg-sp-table-wrap">
                    <table class="tg-sp-table">
                        <thead>
                            <tr>
                                <th>날짜</th>
                                <th>종가</th>
                                <th>전일대비</th>
                                <th>등락률</th>
                                <th>거래량</th>
                            </tr>
                        </thead>
                        <tbody id="tg-sp-history-body">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
        var nonce   = <?php echo wp_json_encode( $nonce ); ?>;
        var debounceTimer = null;
        var isSearching = false;

        // Debounced search on input
        var input = document.getElementById('tg-sp-input');
        if (input) {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    tgSpSearch();
                }
            });
            input.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function() {
                    var val = input.value.trim();
                    if (val.length >= 2) {
                        tgSpSearch();
                    }
                }, 500);
            });
        }

        // Format number with commas
        function fmt(n) {
            if (!n && n !== 0) return '-';
            return Number(n).toLocaleString('ko-KR');
        }

        // Format large number (조/억)
        function fmtLarge(n) {
            n = parseFloat(n) || 0;
            if (n <= 0) return '0';
            var jo  = Math.floor(n / 1000000000000);
            var eok = Math.floor((n - jo * 1000000000000) / 100000000);
            if (jo > 0 && eok > 0) return jo.toLocaleString('ko-KR') + '조 ' + eok.toLocaleString('ko-KR') + '억';
            if (jo > 0) return jo.toLocaleString('ko-KR') + '조';
            if (eok > 0) return eok.toLocaleString('ko-KR') + '억';
            return Number(n).toLocaleString('ko-KR');
        }

        // Format date
        function fmtDate(d) {
            d = String(d || '');
            if (d.length < 8) return d;
            return d.substring(0,4) + '.' + d.substring(4,6) + '.' + d.substring(6,8);
        }

        // Format percent
        function fmtPct(v) {
            var n = parseFloat(v) || 0;
            var sign = n > 0 ? '+' : '';
            return sign + n.toFixed(2) + '%';
        }

        // Format change with arrow
        function fmtChange(v) {
            var n = parseInt(v) || 0;
            if (n > 0) return '\u25B2 ' + Math.abs(n).toLocaleString('ko-KR');
            if (n < 0) return '\u25BC ' + Math.abs(n).toLocaleString('ko-KR');
            return '0';
        }

        // Direction class
        function dirClass(v) {
            var n = parseFloat(v) || 0;
            if (n > 0) return 'up';
            if (n < 0) return 'down';
            return 'flat';
        }

        function showEl(id, show) {
            var el = document.getElementById(id);
            if (el) el.style.display = show ? 'block' : 'none';
        }

        function showMsg(icon, text) {
            document.getElementById('tg-sp-msg-icon').innerHTML = icon;
            document.getElementById('tg-sp-msg-text').textContent = text;
            showEl('tg-sp-message', true);
        }

        window.tgSpSearch = function() {
            var val = (document.getElementById('tg-sp-input') || {}).value;
            if (!val) val = '';
            val = val.trim();
            if (val.length < 2) return;
            if (isSearching) return;

            isSearching = true;
            showEl('tg-sp-loading', true);
            showEl('tg-sp-message', false);
            showEl('tg-sp-results', false);
            showEl('tg-sp-history', false);

            var btn = document.getElementById('tg-sp-btn');
            if (btn) btn.disabled = true;

            var fd = new FormData();
            fd.append('action', 'nalkkul_stockprice_search');
            fd.append('nonce', nonce);
            fd.append('itms_nm', val);

            fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                showEl('tg-sp-loading', false);
                if (btn) btn.disabled = false;
                isSearching = false;

                if (!res.success) {
                    showMsg('&#x26A0;&#xFE0F;', res.data && res.data.message ? res.data.message : '조회에 실패했습니다.');
                    return;
                }

                var data = res.data;
                if (!data.items || data.items.length === 0) {
                    showMsg('&#x1F50D;', '이번 응답에 검색 결과가 없습니다. 종목명을 정확히 입력해주세요. 예: 삼성전자, NAVER, 카카오');
                    return;
                }

                // Server sorts the returned first-page subset, not the complete market history.
                var item = data.items[0];

                // Name and code
                document.getElementById('tg-sp-name').textContent = item.itmsNm || '';
                document.getElementById('tg-sp-code').textContent = (item.srtnCd || '') + (item.isinCd ? ' / ' + item.isinCd : '');

                // Market badge
                var marketEl = document.getElementById('tg-sp-market');
                var mrkt = (item.mrktCtg || '').toUpperCase();
                marketEl.textContent = mrkt;
                marketEl.className = 'tg-sp-badge';
                if (mrkt === 'KOSPI') marketEl.classList.add('tg-sp-badge-kospi');
                else if (mrkt === 'KOSDAQ') marketEl.classList.add('tg-sp-badge-kosdaq');

                // Price direction
                var vs = parseInt(item.vs) || 0;
                var dir = dirClass(vs);
                var priceSection = document.getElementById('tg-sp-price-section');
                priceSection.className = 'tg-sp-price-section tg-sp-' + dir;

                // Price
                document.getElementById('tg-sp-price').textContent = fmt(item.clpr) + '원';
                document.getElementById('tg-sp-change').textContent = fmtChange(item.vs) + ' (' + fmtPct(item.fltRt) + ')';
                document.getElementById('tg-sp-date').textContent = fmtDate(item.basDt) + ' 기준 종가 · 장중 실시간 시세 아님';

                // Details
                document.getElementById('tg-sp-mkp').textContent = fmt(item.mkp);
                document.getElementById('tg-sp-hipr').textContent = fmt(item.hipr);
                document.getElementById('tg-sp-lopr').textContent = fmt(item.lopr);
                document.getElementById('tg-sp-trqu').textContent = fmt(item.trqu);
                document.getElementById('tg-sp-trprc').textContent = fmtLarge(item.trPrc);
                document.getElementById('tg-sp-mktot').textContent = fmtLarge(item.mrktTotAmt);
                document.getElementById('tg-sp-lstg').textContent = fmt(item.lstgStCnt);

                showEl('tg-sp-results', true);

                // History table (if more than 1 item)
                if (data.items.length > 1) {
                    var tbody = document.getElementById('tg-sp-history-body');
                    tbody.innerHTML = '';
                    for (var i = 0; i < data.items.length; i++) {
                        var row = data.items[i];
                        var rVs = parseInt(row.vs) || 0;
                        var rDir = dirClass(rVs);
                        var tr = document.createElement('tr');
                        tr.className = rDir === 'up' ? 'tg-sp-row-up' : (rDir === 'down' ? 'tg-sp-row-down' : '');

                        tr.innerHTML = '<td>' + fmtDate(row.basDt) + '</td>'
                            + '<td class="tg-sp-td-price">' + fmt(row.clpr) + '</td>'
                            + '<td class="tg-sp-td-' + rDir + '">' + fmtChange(row.vs) + '</td>'
                            + '<td class="tg-sp-td-' + rDir + '">' + fmtPct(row.fltRt) + '</td>'
                            + '<td>' + fmt(row.trqu) + '</td>';
                        tbody.appendChild(tr);
                    }
                    showEl('tg-sp-history', true);
                }

                // Scroll to results
                document.querySelector('.tg-sp-results').scrollIntoView({behavior:'smooth',block:'start'});
            })
            .catch(function(err){
                showEl('tg-sp-loading', false);
                if (btn) btn.disabled = false;
                isSearching = false;
                showMsg('&#x26A0;&#xFE0F;', '네트워크 오류가 발생했습니다. 잠시 후 다시 시도해주세요.');
            });
        };

        window.tgSpQuick = function(name) {
            var input = document.getElementById('tg-sp-input');
            if (input) {
                input.value = name;
                tgSpSearch();
            }
        };
    })();
    </script>
    <?php
    return ob_get_clean();
} );
