<?php
/**
 * Plugin Name: Thisgun Company Info (기업정보 조회)
 * Description: 금융위원회 기업기본정보 API를 이용한 기업개요 조회 (shortcode: [nalkkul_company])
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

define( 'NALKKUL_COMPANY_API_URL', 'https://apis.data.go.kr/1160100/service/GetCorpBasicInfoService_V2/getCorpOutline_V2' );
define( 'NALKKUL_COMPANY_RATE_LIMIT', 30 );

add_action( 'template_redirect', function () {
    if ( is_page( 667 ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
        nocache_headers();
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    }
}, 0 );

/**
 * Rate limiting per IP (using transients).
 */
function nalkkul_company_check_rate_limit() {
    $ip   = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key  = 'nalkkul_co_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_COMPANY_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/**
 * Format raw date string "20210315" to "2021년 03월 15일".
 */
function nalkkul_company_format_date( $raw ) {
    $raw = trim( $raw );
    if ( empty( $raw ) || strlen( $raw ) < 8 ) {
        return '';
    }
    $y = substr( $raw, 0, 4 );
    $m = substr( $raw, 4, 2 );
    $d = substr( $raw, 6, 2 );
    return $y . '년 ' . $m . '월 ' . $d . '일';
}

/**
 * Format number with commas: "1250" -> "1,250".
 */
function nalkkul_company_format_number( $raw ) {
    $raw = trim( $raw );
    if ( empty( $raw ) || ! is_numeric( $raw ) || (int) $raw === 0 ) {
        return '';
    }
    return number_format( (int) $raw );
}

/**
 * Format salary: "85000000" -> "8,500만원".
 */
function nalkkul_company_format_salary( $raw ) {
    $raw = trim( $raw );
    if ( empty( $raw ) || ! is_numeric( $raw ) || (int) $raw === 0 ) {
        return '';
    }
    $val = (int) $raw;
    $man = round( $val / 10000 );
    return number_format( $man ) . '만원';
}

/**
 * Check if a field value is empty/meaningless.
 */
function nalkkul_company_is_empty( $val ) {
    if ( is_null( $val ) ) {
        return true;
    }
    $val = trim( (string) $val );
    return $val === '' || $val === '0' || $val === '-';
}

/* ──────────────────────────────────────────────
 *  2. API Call: 기업개요조회
 * ────────────────────────────────────────────── */

function nalkkul_company_fetch( $corp_nm ) {
    if ( ! is_string( $corp_nm ) || mb_strlen( trim( $corp_nm ) ) < 2 || mb_strlen( $corp_nm ) > 50 ) {
        return new WP_Error( 'bad_input', '회사명을 2~50글자로 입력해주세요.' );
    }
    $corp_nm = trim( $corp_nm );
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    // Check cache
    $ttl = defined( 'NALKKUL_CACHE_COMPANY' ) ? NALKKUL_CACHE_COMPANY : 3600;
    $cache_key = 'nalkkul_co_v2_' . md5( $corp_nm );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    // Encode original parameter values once; never log the key-bearing URL.
    $url = NALKKUL_COMPANY_API_URL
        . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
        . '&pageNo=1'
        . '&numOfRows=20'
        . '&resultType=json'
        . '&corpNm=' . rawurlencode( $corp_nm );

    $resp = wp_remote_get( $url, array(
        'timeout' => 15,
        'redirection' => 0,
        'limit_response_size' => 1048576,
        'headers' => array( 'Accept' => 'application/json' ),
    ) );

    if ( is_wp_error( $resp ) ) {
        return new WP_Error( 'api_fail', '기업정보 제공기관에 연결하지 못했습니다. 잠시 후 다시 시도해주세요.' );
    }

    $code = wp_remote_retrieve_response_code( $resp );
    $raw  = wp_remote_retrieve_body( $resp );

    if ( $code !== 200 ) {
        if ( strpos( $raw, '등록되지 않은 인증키' ) !== false || $code === 401 || $code === 403 ) {
            return new WP_Error( 'auth_error', 'API 인증키가 유효하지 않습니다. data.go.kr에서 해당 API 활용 신청을 확인해주세요.' );
        }
        return new WP_Error( 'api_fail', 'API 응답 오류 (HTTP ' . $code . ')' );
    }

    $body = json_decode( $raw, true );
    $result_code = $body['response']['header']['resultCode'] ?? null;
    if ( ! is_string( $result_code ) || ! in_array( $result_code, array( '00', '000' ), true ) ) {
        return new WP_Error( 'api_error', '기업정보 제공기관에서 정상 자료를 받지 못했습니다. 검색 결과 없음과는 다릅니다.' );
    }
    $payload = $body['response']['body'] ?? null;
    $total = $payload['totalCount'] ?? null;
    if ( ! is_array( $payload ) || ! ( is_int( $total ) || is_string( $total ) )
        || ! preg_match( '/^\d+$/', (string) $total ) ) {
        return new WP_Error( 'bad_response', '기업정보 응답 형식을 확인할 수 없습니다.' );
    }
    $items = $payload['items']['item'] ?? null;
    // An explicit zero with the provider's empty container is a genuine empty result.
    if ( 0 === (int) $total && in_array( $payload['items'] ?? null, array( '', array(), null ), true ) ) {
        $items = array();
    }
    if ( is_array( $items ) && isset( $items['corpNm'] ) ) { $items = array( $items ); }
    if ( ! is_array( $items ) || ! array_is_list( $items ) || count( $items ) > 20
        || count( $items ) !== min( 20, (int) $total ) ) {
        return new WP_Error( 'bad_response', '기업정보 응답 건수와 자료가 일치하지 않습니다.' );
    }
    foreach ( $items as $index => $item ) {
        if ( ! is_array( $item ) || ! isset( $item['corpNm'] ) || ! is_string( $item['corpNm'] ) || '' === trim( $item['corpNm'] ) ) {
            return new WP_Error( 'bad_response', '기업정보 응답의 필수 항목을 확인할 수 없습니다.' );
        }
        foreach ( $item as $value ) {
            if ( ! is_scalar( $value ) && null !== $value ) {
                return new WP_Error( 'bad_response', '기업정보 응답의 항목 형식이 올바르지 않습니다.' );
            }
        }
        $items[ $index ] = array_map( fn( $value ) => null === $value ? '' : (string) $value, $item );
    }

    // 중복 제거: 같은 법인명은 대표 1건만 표시 (상장사 우선, 종업원수 많은 순)
    $unique = array();
    foreach ( $items as $item ) {
        $name = trim( $item['corpNm'] ?? '' );
        if ( empty( $name ) ) continue;

        // 시장 우선순위: 유가증권 > 코스닥 > 코넥스 > 비상장
        $market = $item['corpRegMrktDcdNm'] ?? '';
        $priority = 0;
        if ( strpos( $market, '유가' ) !== false ) $priority = 4;
        elseif ( strpos( $market, '코스닥' ) !== false ) $priority = 3;
        elseif ( strpos( $market, '코넥스' ) !== false ) $priority = 2;
        elseif ( ! empty( $market ) ) $priority = 1;

        $emp = (int) ( $item['enpEmpeCnt'] ?? 0 );

        if ( ! isset( $unique[ $name ] ) ) {
            $unique[ $name ] = array( 'item' => $item, 'priority' => $priority, 'emp' => $emp );
        } else {
            // 같은 이름이면: 시장 우선순위가 높거나, 같으면 종업원수가 많은 것
            $prev = $unique[ $name ];
            if ( $priority > $prev['priority'] || ( $priority === $prev['priority'] && $emp > $prev['emp'] ) ) {
                $unique[ $name ] = array( 'item' => $item, 'priority' => $priority, 'emp' => $emp );
            }
        }
    }

    // 정확히 일치하는 것을 맨 위로
    $exact = array();
    $partial = array();
    $search_lower = mb_strtolower( trim( $corp_nm ) );
    foreach ( $unique as $name => $data ) {
        if ( mb_strtolower( $name ) === $search_lower ) {
            $exact[] = $data['item'];
        } else {
            $partial[] = $data['item'];
        }
    }
    $filtered = array_merge( $exact, $partial );

    $result = array(
        'totalCount' => count( $filtered ),
        'items'      => $filtered,
        'providerTotal' => (int) $total,
        'sourceCount' => count( $items ),
        'fetchedAt' => gmdate( 'Y-m-d H:i:s', time() + 9 * 3600 ) . ' KST',
    );

    set_transient( $cache_key, $result, $ttl );
    return $result;
}

/* ──────────────────────────────────────────────
 *  3. AJAX Handler
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_company_search', 'nalkkul_company_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_company_search', 'nalkkul_company_ajax_search' );

function nalkkul_company_ajax_search() {
    // Nonce check
    if ( ! check_ajax_referer( 'nalkkul_company_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.' ), 403 );
    }

    // Rate limit
    if ( ! nalkkul_company_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '요청 한도를 초과했습니다. 잠시 후 다시 시도해주세요.' ), 429 );
    }

    $corp_nm = isset( $_POST['corp_nm'] ) && is_string( $_POST['corp_nm'] ) ? sanitize_text_field( wp_unslash( $_POST['corp_nm'] ) ) : '';
    if ( mb_strlen( $corp_nm ) < 2 || mb_strlen( $corp_nm ) > 50 ) {
        wp_send_json_error( array( 'message' => '회사명을 2~50글자로 입력해주세요.' ) );
    }

    $result = nalkkul_company_fetch( $corp_nm );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  4. Shortcode: [nalkkul_company]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_company', function () {
    ob_start();

    $nonce = wp_create_nonce( 'nalkkul_company_nonce' );
    $ajax_url = admin_url( 'admin-ajax.php' );

    // Check API key
    $has_key = defined( 'NALKKUL_DATA_GO_KR_KEY' ) && ! empty( NALKKUL_DATA_GO_KR_KEY );
    ?>
    <style>
    /* ── Company Info Widget ── */
    .tg-company-wrap{max-width:900px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}

    /* Hero */
    .tg-company-hero{background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 100%);border-radius:20px;padding:48px 32px 40px;text-align:center;margin-bottom:32px;position:relative;overflow:hidden}
    .tg-company-hero::before{content:'';position:absolute;top:-50%;right:-30%;width:60%;height:200%;background:radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%);pointer-events:none}
    .tg-company-hero-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-company-hero h2{color:#fff;font-size:28px;font-weight:800;margin:0 0 8px;letter-spacing:-.5px}
    .tg-company-hero p{color:rgba(255,255,255,.75);font-size:15px;margin:0 0 28px}

    /* Search */
    .tg-company-search-box{display:flex;gap:10px;max-width:560px;margin:0 auto 20px;position:relative}
    .tg-company-search-box input{flex:1;padding:14px 20px;border:none;border-radius:12px;font-size:16px;background:#fff;color:#1e293b;box-shadow:0 4px 20px rgba(0,0,0,.15);outline:none;transition:box-shadow .2s}
    .tg-company-search-box input::placeholder{color:#94a3b8}
    .tg-company-search-box input:focus{box-shadow:0 4px 24px rgba(37,99,235,.3)}
    .tg-company-search-box button{padding:14px 28px;border:none;border-radius:12px;background:#fff;color:#2563eb;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-company-search-box button:hover{background:#f0f7ff;transform:translateY(-1px)}
    .tg-company-search-box button:disabled{opacity:.6;cursor:not-allowed;transform:none}

    /* Popular tags */
    .tg-company-tags{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
    .tg-company-tag{padding:6px 16px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:20px;color:rgba(255,255,255,.9);font-size:13px;cursor:pointer;transition:all .2s;text-decoration:none}
    .tg-company-tag:hover{background:rgba(255,255,255,.25);color:#fff;transform:translateY(-1px)}

    /* Loading */
    .tg-company-loading{text-align:center;padding:48px 20px;display:none}
    .tg-company-spinner{display:inline-block;width:40px;height:40px;border:3px solid #e2e8f0;border-top-color:#2563eb;border-radius:50%;animation:tgCoSpin 0.8s linear infinite}
    @keyframes tgCoSpin{to{transform:rotate(360deg)}}
    .tg-company-loading-text{color:#64748b;font-size:14px;margin-top:12px}

    /* Error / Empty */
    .tg-company-message{text-align:center;padding:48px 20px;display:none}
    .tg-company-message-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-company-message-text{color:#64748b;font-size:15px;line-height:1.6}

    /* Results header */
    .tg-company-results-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;display:none}
    .tg-company-results-count{font-size:14px;color:#64748b}
    .tg-company-results-count strong{color:#1e293b}

    /* Card grid */
    .tg-company-grid{display:grid;grid-template-columns:1fr;gap:16px}
    @media(min-width:640px){.tg-company-grid{grid-template-columns:repeat(2,1fr)}}

    /* Card */
    .tg-company-card{background:#fff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;transition:all .2s;cursor:pointer}
    .tg-company-card:hover{border-color:#93c5fd;box-shadow:0 4px 20px rgba(37,99,235,.1);transform:translateY(-2px)}
    .tg-company-card-header{padding:20px 20px 16px;border-bottom:1px solid #f1f5f9}
    .tg-company-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:4px}
    .tg-company-card-name{font-size:18px;font-weight:700;color:#1e293b;line-height:1.3}
    .tg-company-card-name-en{font-size:12px;color:#94a3b8;margin-top:2px;line-height:1.3}
    .tg-company-badge{padding:4px 10px;border-radius:8px;font-size:11px;font-weight:700;white-space:nowrap;flex-shrink:0}
    .tg-company-badge-kospi{background:#dbeafe;color:#1d4ed8}
    .tg-company-badge-kosdaq{background:#dcfce7;color:#16a34a}
    .tg-company-badge-konex{background:#fef3c7;color:#d97706}
    .tg-company-badge-unlisted{background:#f1f5f9;color:#64748b}

    /* Card body */
    .tg-company-card-body{padding:16px 20px}
    .tg-company-field{display:flex;align-items:flex-start;padding:6px 0;font-size:14px;line-height:1.5}
    .tg-company-field-label{color:#64748b;min-width:80px;flex-shrink:0;font-weight:500}
    .tg-company-field-value{color:#1e293b;word-break:break-all}
    .tg-company-field-value a{color:#2563eb;text-decoration:none}
    .tg-company-field-value a:hover{text-decoration:underline}

    /* Expand section */
    .tg-company-expand{display:none;border-top:1px solid #f1f5f9;padding:16px 20px;background:#f8fafc}
    .tg-company-card.expanded .tg-company-expand{display:block}
    .tg-company-expand-btn{display:flex;justify-content:center;align-items:center;gap:6px;padding:10px;border-top:1px solid #f1f5f9;font-size:13px;color:#64748b;cursor:pointer;transition:color .2s;background:none;border-left:none;border-right:none;border-bottom:none;width:100%}
    .tg-company-expand-btn:hover{color:#2563eb;background:#f8fafc}
    .tg-company-expand-btn .arrow{transition:transform .2s;display:inline-block}
    .tg-company-card.expanded .tg-company-expand-btn .arrow{transform:rotate(180deg)}

    /* Recent searches */
    .tg-company-recent{max-width:560px;margin:-16px auto 20px;text-align:center;display:none}
    .tg-company-recent-label{font-size:12px;color:rgba(255,255,255,.5);margin-bottom:6px}
    .tg-company-recent-items{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
    .tg-company-recent-item{padding:4px 12px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);border-radius:16px;color:rgba(255,255,255,.8);font-size:12px;cursor:pointer;transition:all .2s}
    .tg-company-recent-item:hover{background:rgba(255,255,255,.2)}

    /* No key message */
    .tg-company-nokey{background:#fef3c7;border:1px solid #f59e0b;border-radius:12px;padding:20px;text-align:center;color:#92400e;font-size:14px;margin-top:20px}

    /* Dark mode */
    body.dark-mode .tg-company-hero{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 100%)}
    body.dark-mode .tg-company-search-box input{background:#1e293b;color:#e2e8f0;box-shadow:0 4px 20px rgba(0,0,0,.4)}
    body.dark-mode .tg-company-search-box input::placeholder{color:#64748b}
    body.dark-mode .tg-company-search-box button{background:#1e3a5f;color:#93c5fd}
    body.dark-mode .tg-company-search-box button:hover{background:#1e4078}
    body.dark-mode .tg-company-tag{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.12)}
    body.dark-mode .tg-company-loading-text{color:#94a3b8}
    body.dark-mode .tg-company-message-text{color:#94a3b8}
    body.dark-mode .tg-company-results-count{color:#94a3b8}
    body.dark-mode .tg-company-results-count strong{color:#e2e8f0}
    body.dark-mode .tg-company-card{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-company-card:hover{border-color:#3b82f6;box-shadow:0 4px 20px rgba(59,130,246,.15)}
    body.dark-mode .tg-company-card-header{border-bottom-color:#334155}
    body.dark-mode .tg-company-card-name{color:#e2e8f0}
    body.dark-mode .tg-company-card-name-en{color:#64748b}
    body.dark-mode .tg-company-field-label{color:#94a3b8}
    body.dark-mode .tg-company-field-value{color:#e2e8f0}
    body.dark-mode .tg-company-field-value a{color:#60a5fa}
    body.dark-mode .tg-company-expand{background:#0f172a;border-top-color:#334155}
    body.dark-mode .tg-company-expand-btn{color:#94a3b8;border-top-color:#334155}
    body.dark-mode .tg-company-expand-btn:hover{color:#60a5fa;background:#0f172a}
    body.dark-mode .tg-company-badge-kospi{background:#1e3a5f;color:#60a5fa}
    body.dark-mode .tg-company-badge-kosdaq{background:#14532d;color:#4ade80}
    body.dark-mode .tg-company-badge-konex{background:#451a03;color:#fbbf24}
    body.dark-mode .tg-company-badge-unlisted{background:#334155;color:#94a3b8}
    body.dark-mode .tg-company-recent-item{background:rgba(255,255,255,.05);border-color:rgba(255,255,255,.1)}
    body.dark-mode .tg-company-nokey{background:#451a03;border-color:#d97706;color:#fbbf24}

    /* Responsive */
    @media(max-width:640px){
        .tg-company-hero{padding:36px 20px 32px;border-radius:16px}
        .tg-company-hero h2{font-size:22px}
        .tg-company-search-box{flex-direction:column}
        .tg-company-search-box button{padding:12px}
        .tg-company-card-name{font-size:16px}
        .tg-company-field{font-size:13px}
        .tg-company-field-label{min-width:70px}
    }
    </style>

    <div class="tg-company-wrap" id="tgCompanyWrap">
        <!-- Hero -->
        <div class="tg-company-hero">
            <span class="tg-company-hero-icon">&#x1F3E2;</span>
            <h2>기업정보 조회</h2>
            <p>회사명으로 기업 기본 정보를 검색합니다</p>

            <div class="tg-company-search-box">
                <input type="text" id="tgCompanyInput" placeholder="회사명을 입력하세요 (예: 삼성전자)" autocomplete="off" maxlength="50">
                <button type="button" id="tgCompanyBtn">검색</button>
            </div>

            <!-- Recent searches -->
            <div class="tg-company-recent" id="tgCompanyRecent">
                <div class="tg-company-recent-label">최근 검색</div>
                <div class="tg-company-recent-items" id="tgCompanyRecentItems"></div>
                <button type="button" id="tgCompanyClearRecent">이 탭의 검색 기록 지우기</button>
            </div>

            <!-- Popular tags -->
            <div class="tg-company-tags" id="tgCompanyTags">
                <a class="tg-company-tag" data-query="삼성전자">삼성전자</a>
                <a class="tg-company-tag" data-query="현대자동차">현대자동차</a>
                <a class="tg-company-tag" data-query="네이버">네이버</a>
                <a class="tg-company-tag" data-query="카카오">카카오</a>
                <a class="tg-company-tag" data-query="SK하이닉스">SK하이닉스</a>
            </div>
        </div>

        <?php if ( ! $has_key ) : ?>
        <div class="tg-company-nokey">
            &#9888; 공공데이터 API 키가 설정되지 않았습니다.<br>
            <code>wp-config.php</code>에 <code>NALKKUL_DATA_GO_KR_KEY</code> 상수를 정의해주세요.
        </div>
        <?php endif; ?>

        <!-- Loading -->
        <div class="tg-company-loading" id="tgCompanyLoading">
            <div class="tg-company-spinner"></div>
            <div class="tg-company-loading-text">기업정보를 검색하고 있습니다...</div>
        </div>

        <!-- Message (error/empty) -->
        <div class="tg-company-message" id="tgCompanyMessage">
            <span class="tg-company-message-icon" id="tgCompanyMsgIcon"></span>
            <div class="tg-company-message-text" id="tgCompanyMsgText"></div>
        </div>

        <!-- Results -->
        <div class="tg-company-results-header" id="tgCompanyResultsHeader">
            <span class="tg-company-results-count" id="tgCompanyResultsCount"></span>
        </div>
        <div class="tg-company-grid" id="tgCompanyGrid"></div>
        <p>첫 20개 행을 회사명별로 묶은 표시 후보이며 전체 법인 목록이나 최신순 결과가 아닙니다. 기업 결과는 최대 <?php echo esc_html( (string) ( defined( 'NALKKUL_CACHE_COMPANY' ) ? NALKKUL_CACHE_COMPANY : 3600 ) ); ?>초 재사용합니다. 검색어는 금융위원회 API로 전달되며, 이 탭의 최근 검색 최대 8개는 sessionStorage에 저장됩니다. 기록 지우기는 브라우저 목록만 지웁니다. <a href="/개인정보처리방침/">정보 처리 안내</a></p>
    </div>

    <script>
    (function(){
        var AJAX_URL = <?php echo wp_json_encode( $ajax_url ); ?>;
        var NONCE    = <?php echo wp_json_encode( $nonce ); ?>;

        var input    = document.getElementById('tgCompanyInput');
        var btn      = document.getElementById('tgCompanyBtn');
        var loading  = document.getElementById('tgCompanyLoading');
        var msgWrap  = document.getElementById('tgCompanyMessage');
        var msgIcon  = document.getElementById('tgCompanyMsgIcon');
        var msgText  = document.getElementById('tgCompanyMsgText');
        var grid     = document.getElementById('tgCompanyGrid');
        var resHeader= document.getElementById('tgCompanyResultsHeader');
        var resCount = document.getElementById('tgCompanyResultsCount');
        var recentWrap = document.getElementById('tgCompanyRecent');
        var recentItems= document.getElementById('tgCompanyRecentItems');
        var tags     = document.getElementById('tgCompanyTags');

        var debounceTimer = null;
        var currentXHR    = null;

        /* ── Recent searches (sessionStorage) ── */
        function getRecent(){
            try{
                var r = sessionStorage.getItem('tg_company_recent');
                var list = r ? JSON.parse(r) : [];
                return Array.isArray(list) ? list.filter(function(q){return typeof q==='string' && q.length>=2 && q.length<=50;}).slice(0,8) : [];
            }catch(e){return [];}
        }
        function addRecent(q){
            var arr = getRecent().filter(function(v){return v!==q;});
            arr.unshift(q);
            if(arr.length>8) arr=arr.slice(0,8);
            try{sessionStorage.setItem('tg_company_recent',JSON.stringify(arr));}catch(e){}
            renderRecent();
        }
        function renderRecent(){
            var arr = getRecent();
            if(!arr.length){recentWrap.style.display='none';return;}
            recentWrap.style.display='block';
            recentItems.innerHTML='';
            arr.forEach(function(q){
                var el=document.createElement('button');
                el.type='button';
                el.className='tg-company-recent-item';
                el.textContent=q;
                el.addEventListener('click',function(){input.value=q;doSearch(q);});
                recentItems.appendChild(el);
            });
        }
        renderRecent();
        document.getElementById('tgCompanyClearRecent').addEventListener('click',function(){
            try{sessionStorage.removeItem('tg_company_recent');}catch(e){}
            renderRecent();
        });

        /* ── Tag clicks ── */
        tags.addEventListener('click',function(e){
            var tag=e.target.closest('.tg-company-tag');
            if(!tag) return;
            e.preventDefault();
            var q=tag.getAttribute('data-query');
            input.value=q;
            doSearch(q);
        });

        /* ── Search trigger ── */
        btn.addEventListener('click', function(){ doSearch(input.value.trim()); });
        input.addEventListener('keydown', function(e){
            if(e.key==='Enter'){
                e.preventDefault();
                clearTimeout(debounceTimer);
                doSearch(input.value.trim());
            }
        });
        input.addEventListener('input', function(){
            clearTimeout(debounceTimer);
            var q=input.value.trim();
            if(q.length>=2){
                debounceTimer=setTimeout(function(){doSearch(q);},500);
            }
        });

        /* ── Main search ── */
        function doSearch(query){
            if(!query || query.length<2){
                showMessage('&#x1F50D;','회사명을 2글자 이상 입력해주세요.');
                return;
            }

            // Abort previous
            if(currentXHR){try{currentXHR.abort();}catch(e){}}

            hideAll();
            loading.style.display='block';
            btn.disabled=true;
            addRecent(query);

            var fd=new FormData();
            fd.append('action','nalkkul_company_search');
            fd.append('nonce',NONCE);
            fd.append('corp_nm',query);

            currentXHR = new XMLHttpRequest();
            currentXHR.open('POST',AJAX_URL,true);
            currentXHR.onload=function(){
                btn.disabled=false;
                loading.style.display='none';
                if(currentXHR.status===200){
                    try{
                        var resp=JSON.parse(currentXHR.responseText);
                        if(resp.success && resp.data){
                            renderResults(resp.data,query);
                        } else {
                            showMessage('&#9888;&#65039;', resp.data && resp.data.message ? resp.data.message : 'API 오류가 발생했습니다.');
                        }
                    }catch(e){
                        showMessage('&#9888;&#65039;','응답 처리 중 오류가 발생했습니다.');
                    }
                } else if(currentXHR.status===429){
                    showMessage('&#9200;','요청 한도를 초과했습니다. 잠시 후 다시 시도해주세요.');
                } else {
                    try{
                        var errResp=JSON.parse(currentXHR.responseText);
                        showMessage('&#9888;&#65039;', errResp.data && errResp.data.message ? errResp.data.message : '오류가 발생했습니다.');
                    }catch(e){
                        showMessage('&#9888;&#65039;','오류가 발생했습니다 (HTTP '+currentXHR.status+')');
                    }
                }
            };
            currentXHR.onerror=function(){
                btn.disabled=false;
                loading.style.display='none';
                showMessage('&#9888;&#65039;','네트워크 오류가 발생했습니다. 인터넷 연결을 확인해주세요.');
            };
            currentXHR.send(fd);
        }

        /* ── Render results ── */
        function renderResults(data, query){
            var items = data.items || [];
            var total = data.totalCount || 0;

            if(!items.length){
                showMessage('&#128269;','<strong>"'+escHtml(query)+'"</strong>에 대한 검색 결과가 없습니다.<br>정확한 법인명을 입력해보세요.');
                return;
            }

            resHeader.style.display='flex';
            resCount.innerHTML='<strong>"'+escHtml(query)+'"</strong> 표시 후보 <strong>'+total.toLocaleString()+'</strong>건 (응답 '+escHtml(data.sourceCount)+'행 / API 전체 '+escHtml(data.providerTotal)+'건)<br>사이트 응답 수신: '+escHtml(data.fetchedAt)+' · 자료 기준일 아님';

            grid.innerHTML='';
            items.forEach(function(item, idx){
                grid.appendChild(buildCard(item, idx));
            });
        }

        /* ── Build single card ── */
        function buildCard(item, idx){
            var card = document.createElement('div');
            card.className = 'tg-company-card';
            card.setAttribute('data-idx', idx);

            // Badge
            var badgeClass = 'tg-company-badge-unlisted';
            var badgeText  = '비상장';
            var mkt = (item.corpRegMrktDcdNm || '').trim();
            if(mkt.indexOf('유가증권')!==-1){badgeClass='tg-company-badge-kospi';badgeText='유가증권';}
            else if(mkt.indexOf('코스닥')!==-1){badgeClass='tg-company-badge-kosdaq';badgeText='코스닥';}
            else if(mkt.indexOf('코넥스')!==-1){badgeClass='tg-company-badge-konex';badgeText='코넥스';}
            else if(mkt && mkt!=='비상장'){badgeText=mkt;}

            // Header
            var headerHtml = '<div class="tg-company-card-header">';
            headerHtml += '<div class="tg-company-card-top">';
            headerHtml += '<div>';
            headerHtml += '<div class="tg-company-card-name">'+escHtml(item.corpNm || '')+'</div>';
            if(!isEmpty(item.corpEnsnNm)){
                headerHtml += '<div class="tg-company-card-name-en">'+escHtml(item.corpEnsnNm)+'</div>';
            }
            headerHtml += '</div>';
            headerHtml += '<span class="tg-company-badge '+badgeClass+'">'+escHtml(badgeText)+'</span>';
            headerHtml += '</div></div>';

            // Body fields
            var bodyHtml = '<div class="tg-company-card-body">';
            bodyHtml += fieldHtml('대표자', item.enpRprFnm);
            bodyHtml += fieldHtml('업종', item.sicNm);
            bodyHtml += fieldHtml('설립일', formatDate(item.enpEstbDt));
            var addr = buildAddress(item.enpBsadr, item.enpDtadr);
            bodyHtml += fieldHtml('주소', addr);
            bodyHtml += fieldHtml('종업원수', formatEmployee(item.enpEmpeCnt));
            bodyHtml += fieldHtml('주요사업', item.enpMainBizNm);

            // Homepage (link)
            if(!isEmpty(item.enpHmpgUrl)){
                var url = item.enpHmpgUrl.trim();
                if(url.indexOf('http')!==0) url='http://'+url;
                bodyHtml += '<div class="tg-company-field"><span class="tg-company-field-label">홈페이지</span><span class="tg-company-field-value"><a href="'+escAttr(url)+'" target="_blank" rel="noopener noreferrer">'+escHtml(item.enpHmpgUrl.trim())+'</a></span></div>';
            }

            // Phone (tel link)
            if(!isEmpty(item.enpTlno)){
                var phone = item.enpTlno.trim();
                bodyHtml += '<div class="tg-company-field"><span class="tg-company-field-label">전화번호</span><span class="tg-company-field-value"><a href="tel:'+escAttr(phone)+'">'+escHtml(phone)+'</a></span></div>';
            }

            bodyHtml += '</div>';

            // Expandable section
            var expandHtml = '<div class="tg-company-expand">';
            expandHtml += fieldHtml('사업자등록번호', formatBizNo(item.bzno));
            expandHtml += fieldHtml('법인등록번호', item.crno);
            expandHtml += fieldHtml('결산월', formatMonth(item.enpStacMm));
            expandHtml += fieldHtml('주거래은행', item.enpMntrBnkNm);
            expandHtml += fieldHtml('거래소상장일', formatDate(item.enpXchgLstgDt));
            expandHtml += fieldHtml('코스닥상장일', formatDate(item.enpKosdaqLstgDt));
            expandHtml += fieldHtml('1인평균급여', formatSalary(item.enpPn1AvgSlryAmt));
            expandHtml += fieldHtml('중소기업', formatSmEnt(item.smenpYn));
            expandHtml += fieldHtml('팩스번호', item.enpFxno);
            expandHtml += fieldHtml('우편번호', item.enpOzpno);
            expandHtml += fieldHtml('금감원고유번호', item.fssCorpUnqNo);
            expandHtml += '</div>';

            // Expand button
            var expandBtnHtml = '<button class="tg-company-expand-btn" type="button">상세정보 <span class="arrow">&#9660;</span></button>';

            card.innerHTML = headerHtml + bodyHtml + expandHtml + expandBtnHtml;

            // Click to expand
            card.querySelector('.tg-company-expand-btn').addEventListener('click', function(e){
                e.stopPropagation();
                card.classList.toggle('expanded');
            });

            return card;
        }

        /* ── Helpers ── */
        function hideAll(){
            loading.style.display='none';
            msgWrap.style.display='none';
            resHeader.style.display='none';
            grid.innerHTML='';
        }

        function showMessage(icon, text){
            hideAll();
            msgIcon.innerHTML=icon;
            msgText.innerHTML=text;
            msgWrap.style.display='block';
        }

        function isEmpty(val){
            if(val===null||val===undefined) return true;
            var s=String(val).trim();
            return s===''||s==='0'||s==='-';
        }

        function fieldHtml(label, value){
            if(isEmpty(value)) return '';
            return '<div class="tg-company-field"><span class="tg-company-field-label">'+escHtml(label)+'</span><span class="tg-company-field-value">'+escHtml(value)+'</span></div>';
        }

        function formatDate(raw){
            if(isEmpty(raw)) return '';
            raw=String(raw).trim();
            if(raw.length<8) return raw;
            return raw.substr(0,4)+'년 '+raw.substr(4,2)+'월 '+raw.substr(6,2)+'일';
        }

        function formatEmployee(raw){
            if(isEmpty(raw)) return '';
            var n=parseInt(raw,10);
            if(!n||n<=0) return '';
            return n.toLocaleString()+'명';
        }

        function formatSalary(raw){
            if(isEmpty(raw)) return '';
            var n=parseInt(raw,10);
            if(!n||n<=0) return '';
            var man=Math.round(n/10000);
            return man.toLocaleString()+'만원';
        }

        function formatMonth(raw){
            if(isEmpty(raw)) return '';
            return String(raw).trim()+'월';
        }

        function formatSmEnt(raw){
            if(isEmpty(raw)) return '';
            var s=String(raw).trim().toUpperCase();
            if(s==='Y') return '해당';
            if(s==='N') return '비해당';
            return '';
        }

        function formatBizNo(raw){
            if(isEmpty(raw)) return '';
            var d=String(raw).replace(/[^0-9]/g,'');
            if(d.length===10){
                return d.substr(0,3)+'-'+d.substr(3,2)+'-'+d.substr(5,5);
            }
            return raw;
        }

        function buildAddress(base, detail){
            var parts=[];
            if(!isEmpty(base)) parts.push(String(base).trim());
            if(!isEmpty(detail)) parts.push(String(detail).trim());
            return parts.join(' ');
        }

        function escHtml(s){
            if(!s) return '';
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(String(s)));
            return d.innerHTML;
        }

        function escAttr(s){
            return escHtml(s).replace(/"/g,'&quot;');
        }
    })();
    </script>
    <?php
    return ob_get_clean();
} );
