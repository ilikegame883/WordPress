<?php
/**
 * Plugin Name: Thisgun WHOIS Lookup (도메인/IP 조회)
 * Description: 한국인터넷진흥원 WHOIS API를 이용한 도메인/IP 주소 정보 조회 (shortcode: [nalkkul_whois])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

define( 'NALKKUL_WHOIS_DOMAIN_API', 'https://apis.data.go.kr/B551505/whois/domain_name' );
define( 'NALKKUL_WHOIS_IP_API',     'https://apis.data.go.kr/B551505/whois/ip_address' );
define( 'NALKKUL_WHOIS_RATE_LIMIT', 20 );

/**
 * Rate limiting per IP (using transients).
 */
function nalkkul_whois_check_rate_limit() {
    $ip   = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key  = 'nalkkul_whois_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_WHOIS_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/**
 * Check if an IP address is private/reserved.
 */
function nalkkul_whois_is_private_ip( $ip ) {
    $private_ranges = array(
        '/^127\./',            // loopback
        '/^10\./',             // class A private
        '/^172\.(1[6-9]|2\d|3[01])\./',  // class B private
        '/^192\.168\./',       // class C private
        '/^0\./',              // current network
        '/^169\.254\./',       // link-local
        '/^224\./',            // multicast
        '/^240\./',            // reserved
        '/^255\./',            // broadcast
    );

    foreach ( $private_ranges as $pattern ) {
        if ( preg_match( $pattern, $ip ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Get cache TTL.
 */
function nalkkul_whois_cache_ttl() {
    return defined( 'NALKKUL_CACHE_WHOIS' ) ? (int) NALKKUL_CACHE_WHOIS : 3600;
}

/* ──────────────────────────────────────────────
 *  2. AJAX: Domain Lookup
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_whois_domain',        'nalkkul_whois_domain_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_whois_domain',  'nalkkul_whois_domain_ajax' );

function nalkkul_whois_domain_ajax() {
    check_ajax_referer( 'nalkkul_whois_nonce', 'nonce' );

    if ( ! nalkkul_whois_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요. (시간당 ' . NALKKUL_WHOIS_RATE_LIMIT . '회)' ) );
    }

    $domain = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
    $domain = strtolower( trim( $domain ) );

    // Remove protocol if present
    $domain = preg_replace( '#^https?://#', '', $domain );
    // Remove trailing slash/path
    $domain = preg_replace( '#/.*$#', '', $domain );

    // Validate domain format
    if ( empty( $domain ) || ! preg_match( '/^[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)+$/', $domain ) ) {
        wp_send_json_error( array( 'message' => '올바른 도메인 형식으로 입력해 주세요. (예: naver.com)' ) );
    }

    // Check cache
    $cache_key = 'nalkkul_whois_d_' . md5( $domain );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // Call API
    $api_key = defined( 'NALKKUL_DATA_GO_KR_KEY' ) ? NALKKUL_DATA_GO_KR_KEY : '';
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $url = NALKKUL_WHOIS_DOMAIN_API . '?serviceKey=' . rawurlencode( $api_key ) . '&query=' . rawurlencode( $domain ) . '&answer=json';

    $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => 'API 요청 중 오류가 발생했습니다: ' . $response->get_error_message() ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 403 ) {
        wp_send_json_error( array( 'message' => '이 서비스는 현재 준비 중입니다. data.go.kr에서 \'한국인터넷진흥원_인터넷주소 정보 검색 서비스\' API 활용 신청 후 이용 가능합니다.' ) );
    }

    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( empty( $body ) ) {
        wp_send_json_error( array( 'message' => 'API 응답을 처리할 수 없습니다.' ) );
    }

    // Check result code
    $result_code = $body['response']['result']['result_code'] ?? '';
    if ( $result_code && $result_code !== '10000' ) {
        $result_msg = $body['response']['result']['result_msg'] ?? '';
        if ( strpos( $result_msg, '부정확' ) !== false ) {
            wp_send_json_error( array( 'message' => '이 도메인은 조회할 수 없습니다. 한국 도메인(.kr, .co.kr, .or.kr 등)만 지원됩니다. 해외 도메인(.com, .net 등)은 조회가 불가합니다.' ) );
        }
        wp_send_json_error( array( 'message' => '조회 실패: ' . $result_msg ) );
    }

    // Parse domain info - Korean WHOIS returns krdomain structure
    $d = $body['response']['whois']['krdomain']
        ?? $body['response']['result']['domain']
        ?? $body['whois']['krdomain']
        ?? $body['whois']['domain']
        ?? null;

    if ( empty( $d ) ) {
        // Try alternate response structures
        if ( isset( $body['response']['whois'] ) ) {
            $d = $body['response']['whois'];
        } elseif ( isset( $body['response']['result'] ) && isset( $body['response']['result']['name'] ) ) {
            $d = $body['response']['result'];
        }
    }

    if ( empty( $d ) ) {
        wp_send_json_error( array( 'message' => '도메인 정보를 찾을 수 없습니다. 한국 도메인(.kr, .co.kr, .or.kr 등)만 조회 가능합니다.' ) );
    }

    $result = array(
        'type'                  => 'domain',
        'name'                  => $d['name'] ?? $d['domainName'] ?? $domain,
        'registrant'            => $d['regName'] ?? $d['registrant'] ?? '',
        'registrantAddress'     => $d['addr'] ?? $d['registrantAddress'] ?? '',
        'administrativeContact' => $d['adminName'] ?? $d['administrativeContact'] ?? '',
        'adminEmail'            => $d['adminEmail'] ?? '',
        'adminPhone'            => $d['adminPhone'] ?? '',
        'registDate'            => $d['regDate'] ?? $d['registDate'] ?? '',
        'lastUpdatedDate'       => $d['lastUpdatedDate'] ?? $d['updDate'] ?? '',
        'expirationDate'        => $d['endDate'] ?? $d['expirationDate'] ?? $d['expDate'] ?? '',
        'registrar'             => $d['registrar'] ?? '',
        'dnssec'                => $d['dnssec'] ?? '',
        'nameServer'            => $d['nameServer'] ?? $d['nameServers'] ?? '',
    );

    // Cache result
    $ttl = nalkkul_whois_cache_ttl();
    if ( $ttl > 0 ) {
        set_transient( $cache_key, $result, $ttl );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  3. AJAX: IP Lookup
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_whois_ip',        'nalkkul_whois_ip_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_whois_ip',  'nalkkul_whois_ip_ajax' );

function nalkkul_whois_ip_ajax() {
    check_ajax_referer( 'nalkkul_whois_nonce', 'nonce' );

    if ( ! nalkkul_whois_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요. (시간당 ' . NALKKUL_WHOIS_RATE_LIMIT . '회)' ) );
    }

    $ip = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
    $ip = trim( $ip );

    // Validate IPv4
    if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
        wp_send_json_error( array( 'message' => '올바른 IPv4 주소를 입력해 주세요. (예: 223.130.195.200)' ) );
    }

    // Block private/reserved IPs
    if ( nalkkul_whois_is_private_ip( $ip ) ) {
        wp_send_json_error( array( 'message' => '사설/예약 IP 주소는 조회할 수 없습니다.' ) );
    }

    // Check cache
    $cache_key = 'nalkkul_whois_ip_' . md5( $ip );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // Call API
    $api_key = defined( 'NALKKUL_DATA_GO_KR_KEY' ) ? NALKKUL_DATA_GO_KR_KEY : '';
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $url = NALKKUL_WHOIS_IP_API . '?serviceKey=' . rawurlencode( $api_key ) . '&query=' . rawurlencode( $ip ) . '&answer=json';

    $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => 'API 요청 중 오류가 발생했습니다: ' . $response->get_error_message() ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 403 ) {
        wp_send_json_error( array( 'message' => '이 서비스는 현재 준비 중입니다. data.go.kr에서 \'한국인터넷진흥원_인터넷주소 정보 검색 서비스\' API 활용 신청 후 이용 가능합니다.' ) );
    }

    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( empty( $body ) ) {
        wp_send_json_error( array( 'message' => 'API 응답을 처리할 수 없습니다.' ) );
    }

    // Check result code
    $ip_result_code = $body['response']['result']['result_code'] ?? '';
    if ( $ip_result_code && $ip_result_code !== '10000' ) {
        wp_send_json_error( array( 'message' => 'IP 조회 실패: ' . ( $body['response']['result']['result_msg'] ?? '알 수 없는 오류' ) ) );
    }

    // Parse IP info
    $w = $body['response']['whois'] ?? $body['whois'] ?? $body['response']['result']['whois'] ?? null;
    if ( empty( $w ) && isset( $body['response']['whois'] ) ) {
        $w = $body['response']['whois'];
    }

    if ( empty( $w ) ) {
        wp_send_json_error( array( 'message' => 'IP 정보를 찾을 수 없습니다.' ) );
    }

    // API returns korean.ISP or ISP directly
    $korean  = $w['korean'] ?? $w;
    $isp     = $korean['ISP'] ?? $w['ISP'] ?? $w['isp'] ?? array();
    $netinfo = $isp['netinfo'] ?? $isp['netInfo'] ?? array();

    $result = array(
        'type'      => 'ip',
        'query'     => $w['query'] ?? $ip,
        'isp'       => $isp['isp'] ?? $isp['name'] ?? '',
        'addr'      => $netinfo['addr'] ?? '',
        'range'     => $netinfo['range'] ?? '',
        'orgName'   => $netinfo['orgName'] ?? '',
        'orgAddr'   => $netinfo['orgAddr'] ?? '',
        'allocDate' => $netinfo['allocDate'] ?? '',
    );

    // Cache result
    $ttl = nalkkul_whois_cache_ttl();
    if ( $ttl > 0 ) {
        set_transient( $cache_key, $result, $ttl );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  4. Shortcode: [nalkkul_whois]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_whois', 'nalkkul_whois_shortcode' );

function nalkkul_whois_shortcode() {
    // Enqueue inline styles and scripts
    add_action( 'wp_footer', 'nalkkul_whois_inline_assets', 99 );

    $nonce = wp_create_nonce( 'nalkkul_whois_nonce' );

    ob_start();
    ?>
    <div class="tg-whois-wrap" id="tg-whois-app"
         data-nonce="<?php echo esc_attr( $nonce ); ?>"
         data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">

        <!-- Hero -->
        <div class="tg-whois-hero">
            <h2>WHOIS Lookup</h2>
            <p class="tg-whois-subtitle">도메인 &amp; IP 주소 정보 조회</p>
        </div>

        <!-- Tabs -->
        <div class="tg-whois-tabs">
            <button class="tg-whois-tab active" data-tab="domain">도메인 조회</button>
            <button class="tg-whois-tab" data-tab="ip">IP 조회</button>
        </div>

        <!-- Domain Tab -->
        <div class="tg-whois-panel active" id="tg-whois-panel-domain">
            <div class="tg-whois-search-row">
                <input type="text" class="tg-whois-input" id="tg-whois-domain-input"
                       placeholder="도메인 입력 (예: naver.com)" autocomplete="off" spellcheck="false">
                <button class="tg-whois-btn" id="tg-whois-domain-btn">조회</button>
            </div>
            <div id="tg-whois-domain-result"></div>
        </div>

        <!-- IP Tab -->
        <div class="tg-whois-panel" id="tg-whois-panel-ip">
            <div class="tg-whois-search-row">
                <input type="text" class="tg-whois-input" id="tg-whois-ip-input"
                       placeholder="IP 주소 입력 (예: 223.130.195.200)" autocomplete="off" spellcheck="false">
                <button class="tg-whois-btn" id="tg-whois-ip-btn">조회</button>
                <button class="tg-whois-btn tg-whois-btn-secondary" id="tg-whois-myip-btn">내 IP 조회</button>
            </div>
            <div id="tg-whois-ip-result"></div>
        </div>

    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  5. Inline CSS & JS
 * ────────────────────────────────────────────── */

function nalkkul_whois_inline_assets() {
    ?>
    <style>
    /* ── WHOIS Lookup Styles ── */
    .tg-whois-wrap{max-width:800px;margin:0 auto;font-family:'Courier New',monospace;-webkit-font-smoothing:antialiased}
    .tg-whois-wrap *{box-sizing:border-box}
    .tg-whois-hero{background:linear-gradient(135deg,#0a0a1a 0%,#1a1a3e 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-whois-hero h2{color:#00ff88;font-size:28px;text-shadow:0 0 20px rgba(0,255,136,.3);margin:0 0 8px;font-family:'Courier New',monospace;letter-spacing:2px}
    .tg-whois-subtitle{color:#7a7aaa;font-size:14px;margin:0}

    /* Tabs */
    .tg-whois-tabs{display:flex;background:#0d0d20;border-bottom:2px solid #1a1a3e}
    .tg-whois-tab{flex:1;padding:14px 20px;background:none;border:none;color:#7a7aaa;font-family:'Courier New',monospace;font-size:14px;font-weight:700;cursor:pointer;position:relative;transition:color .2s}
    .tg-whois-tab:hover{color:#00ff88}
    .tg-whois-tab.active{color:#00ff88}
    .tg-whois-tab.active::after{content:'';position:absolute;bottom:-2px;left:0;right:0;height:2px;background:#00ff88;box-shadow:0 0 8px rgba(0,255,136,.5)}

    /* Panels */
    .tg-whois-panel{display:none;background:#0a0a1a;padding:24px;border-radius:0 0 16px 16px}
    .tg-whois-panel.active{display:block}

    /* Search Row */
    .tg-whois-search-row{display:flex;gap:8px;flex-wrap:wrap}
    .tg-whois-input{background:#0a0a1a;border:2px solid #00ff88;color:#00ff88;font-family:'Courier New',monospace;font-size:16px;padding:14px 20px;border-radius:8px;flex:1;min-width:200px;outline:none;transition:box-shadow .2s}
    .tg-whois-input::placeholder{color:rgba(0,136,68,.53)}
    .tg-whois-input:focus{box-shadow:0 0 12px rgba(0,255,136,.2)}
    .tg-whois-btn{background:#00ff88;color:#0a0a1a;font-weight:800;border:none;padding:14px 32px;border-radius:8px;cursor:pointer;font-family:'Courier New',monospace;font-size:14px;transition:background .2s,transform .1s;white-space:nowrap}
    .tg-whois-btn:hover{background:#00dd77;transform:translateY(-1px)}
    .tg-whois-btn:active{transform:translateY(0)}
    .tg-whois-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}
    .tg-whois-btn-secondary{background:transparent;color:#00ff88;border:2px solid #00ff88}
    .tg-whois-btn-secondary:hover{background:rgba(0,255,136,.1);color:#00ff88}

    /* Result Card */
    .tg-whois-result{background:#12122a;border:1px solid #1a1a3e;border-radius:12px;padding:24px;margin-top:20px;animation:tgWhoisFadeIn .3s ease}
    @keyframes tgWhoisFadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .tg-whois-result-header{display:flex;align-items:center;gap:12px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #1a1a3e}
    .tg-whois-result-icon{width:40px;height:40px;background:rgba(0,255,136,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px}
    .tg-whois-domain,.tg-whois-ip-addr{color:#00ff88;font-size:24px;font-weight:bold;word-break:break-all}
    .tg-whois-grid{display:grid;grid-template-columns:1fr 1fr;gap:0}
    .tg-whois-grid-full{grid-column:1/-1}
    .tg-whois-field{padding:12px 0;border-bottom:1px solid rgba(26,26,62,.5)}
    .tg-whois-label{color:rgba(0,136,68,.53);font-size:11px;text-transform:uppercase;margin-bottom:4px;letter-spacing:1px}
    .tg-whois-value{color:#e0e0e0;font-size:15px}
    .tg-whois-value:empty::after{content:'-';color:#333}

    /* D-day Badge */
    .tg-whois-dday{display:inline-block;padding:4px 10px;border-radius:6px;font-size:13px;font-weight:700;margin-left:8px}
    .tg-whois-expiry-ok{color:#00ff88;background:rgba(0,255,136,.1)}
    .tg-whois-expiry-warn{color:#ffaa00;background:rgba(255,170,0,.1)}
    .tg-whois-expiry-danger{color:#ff4444;background:rgba(255,68,68,.1)}

    /* Nameserver list */
    .tg-whois-ns-list{list-style:none;padding:0;margin:4px 0 0}
    .tg-whois-ns-list li{color:#e0e0e0;font-size:14px;padding:3px 0}
    .tg-whois-ns-list li::before{content:'> ';color:#00ff88}

    /* Loading */
    .tg-whois-loading{text-align:center;padding:32px;color:#00ff88}
    .tg-whois-loading-spinner{display:inline-block;width:24px;height:24px;border:3px solid #1a1a3e;border-top-color:#00ff88;border-radius:50%;animation:tgWhoisSpin .8s linear infinite;margin-bottom:12px}
    @keyframes tgWhoisSpin{to{transform:rotate(360deg)}}

    /* Error */
    .tg-whois-error{background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.2);border-radius:10px;padding:16px 20px;margin-top:20px;color:#ff6666;font-size:14px;line-height:1.6}

    /* Responsive */
    @media(max-width:600px){
        .tg-whois-hero{padding:28px 20px}
        .tg-whois-hero h2{font-size:22px}
        .tg-whois-panel{padding:16px}
        .tg-whois-search-row{flex-direction:column}
        .tg-whois-btn{width:100%;text-align:center}
        .tg-whois-grid{grid-template-columns:1fr}
        .tg-whois-domain,.tg-whois-ip-addr{font-size:20px}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app = document.getElementById('tg-whois-app');
        if(!app) return;

        var AJAX  = app.dataset.ajax;
        var NONCE = app.dataset.nonce;

        /* ── Tab switching ── */
        var tabs   = app.querySelectorAll('.tg-whois-tab');
        var panels = app.querySelectorAll('.tg-whois-panel');

        tabs.forEach(function(tab){
            tab.addEventListener('click', function(){
                var target = this.dataset.tab;
                tabs.forEach(function(t){ t.classList.remove('active'); });
                panels.forEach(function(p){ p.classList.remove('active'); });
                this.classList.add('active');
                document.getElementById('tg-whois-panel-' + target).classList.add('active');
            });
        });

        /* ── Helper: show loading ── */
        function showLoading(container){
            container.innerHTML = '<div class="tg-whois-loading"><div class="tg-whois-loading-spinner"></div><div>조회 중...</div></div>';
        }

        /* ── Helper: show error ── */
        function showError(container, msg){
            container.innerHTML = '<div class="tg-whois-error">' + escHtml(msg) + '</div>';
        }

        /* ── Helper: escape HTML ── */
        function escHtml(str){
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(str));
            return d.innerHTML;
        }

        /* ── Helper: format date string (YYYY.MM.DD or YYYYMMDD) ── */
        function fmtDate(raw){
            if(!raw) return '-';
            raw = raw.replace(/\s+/g,'').replace(/\./g,'-');
            // Handle YYYYMMDD
            if(/^\d{8}$/.test(raw)){
                return raw.substr(0,4)+'.'+raw.substr(4,2)+'.'+raw.substr(6,2);
            }
            // Handle YYYY-MM-DD or similar
            if(/^\d{4}-\d{2}-\d{2}/.test(raw)){
                var parts = raw.split('-');
                return parts[0]+'.'+parts[1]+'.'+parts[2].substr(0,2);
            }
            return raw;
        }

        /* ── Helper: calculate D-day from expiration date ── */
        function calcDday(raw){
            if(!raw) return null;
            raw = raw.replace(/\s+/g,'').replace(/\./g,'-');
            var dateStr;
            if(/^\d{8}$/.test(raw)){
                dateStr = raw.substr(0,4)+'-'+raw.substr(4,2)+'-'+raw.substr(6,2);
            } else if(/^\d{4}-\d{2}-\d{2}/.test(raw)){
                dateStr = raw.substr(0,10);
            } else {
                return null;
            }
            var exp   = new Date(dateStr+'T00:00:00');
            var now   = new Date();
            now.setHours(0,0,0,0);
            var diff  = Math.ceil((exp - now) / (1000*60*60*24));
            return diff;
        }

        /* ── Domain Lookup ── */
        var domainInput  = document.getElementById('tg-whois-domain-input');
        var domainBtn    = document.getElementById('tg-whois-domain-btn');
        var domainResult = document.getElementById('tg-whois-domain-result');

        function doDomainLookup(){
            var query = domainInput.value.trim();
            if(!query){
                showError(domainResult, '도메인을 입력해 주세요.');
                return;
            }
            // Basic validation: at least one dot
            var cleaned = query.replace(/^https?:\/\//,'').replace(/\/.*$/,'');
            if(cleaned.indexOf('.') === -1){
                showError(domainResult, '올바른 도메인 형식으로 입력해 주세요. (예: naver.com)');
                return;
            }

            showLoading(domainResult);
            domainBtn.disabled = true;

            var fd = new FormData();
            fd.append('action', 'nalkkul_whois_domain');
            fd.append('nonce', NONCE);
            fd.append('query', query);

            fetch(AJAX, {method:'POST', body:fd})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    domainBtn.disabled = false;
                    if(!res.success){
                        showError(domainResult, res.data.message || '조회에 실패했습니다.');
                        return;
                    }
                    renderDomainResult(res.data);
                })
                .catch(function(){
                    domainBtn.disabled = false;
                    showError(domainResult, '네트워크 오류가 발생했습니다.');
                });
        }

        domainBtn.addEventListener('click', doDomainLookup);
        domainInput.addEventListener('keydown', function(e){
            if(e.key === 'Enter') doDomainLookup();
        });

        function renderDomainResult(d){
            var dday    = calcDday(d.expirationDate);
            var ddayHtml = '';
            if(dday !== null){
                var cls = 'tg-whois-expiry-ok';
                var txt = 'D-' + dday;
                if(dday < 0){
                    cls = 'tg-whois-expiry-danger';
                    txt = '만료 (' + Math.abs(dday) + '일 전)';
                } else if(dday === 0){
                    cls = 'tg-whois-expiry-danger';
                    txt = '오늘 만료';
                } else if(dday <= 30){
                    cls = 'tg-whois-expiry-warn';
                    txt = 'D-' + dday;
                }
                ddayHtml = ' <span class="tg-whois-dday ' + cls + '">' + txt + '</span>';
            }

            // Nameservers
            var nsHtml = '-';
            if(d.nameServer){
                var nsList;
                if(Array.isArray(d.nameServer)){
                    nsList = d.nameServer;
                } else {
                    nsList = String(d.nameServer).split(/[\s,;|]+/).filter(function(s){ return s.length > 0; });
                }
                if(nsList.length > 0){
                    nsHtml = '<ul class="tg-whois-ns-list">';
                    nsList.forEach(function(ns){
                        nsHtml += '<li>' + escHtml(ns) + '</li>';
                    });
                    nsHtml += '</ul>';
                }
            }

            var html = '<div class="tg-whois-result">'
                + '<div class="tg-whois-result-header">'
                + '<div class="tg-whois-result-icon">&#127760;</div>'
                + '<div class="tg-whois-domain">' + escHtml(d.name || '-') + '</div>'
                + '</div>'
                + '<div class="tg-whois-grid">'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">등록자</div>'
                + '<div class="tg-whois-value">' + escHtml(d.registrant || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">등록기관</div>'
                + '<div class="tg-whois-value">' + escHtml(d.registrar || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">등록일</div>'
                + '<div class="tg-whois-value">' + fmtDate(d.registDate) + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">수정일</div>'
                + '<div class="tg-whois-value">' + fmtDate(d.lastUpdatedDate) + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">만료일</div>'
                + '<div class="tg-whois-value">' + fmtDate(d.expirationDate) + ddayHtml + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">DNSSEC</div>'
                + '<div class="tg-whois-value">' + escHtml(d.dnssec || 'unsigned') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field tg-whois-grid-full">'
                + '<div class="tg-whois-label">네임서버</div>'
                + '<div class="tg-whois-value">' + nsHtml + '</div>'
                + '</div>'

                + '</div></div>';

            domainResult.innerHTML = html;
        }

        /* ── IP Lookup ── */
        var ipInput  = document.getElementById('tg-whois-ip-input');
        var ipBtn    = document.getElementById('tg-whois-ip-btn');
        var myIpBtn  = document.getElementById('tg-whois-myip-btn');
        var ipResult = document.getElementById('tg-whois-ip-result');

        function doIpLookup(){
            var query = ipInput.value.trim();
            if(!query){
                showError(ipResult, 'IP 주소를 입력해 주세요.');
                return;
            }
            // Basic IPv4 validation
            if(!/^\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}$/.test(query)){
                showError(ipResult, '올바른 IPv4 주소를 입력해 주세요. (예: 223.130.195.200)');
                return;
            }

            showLoading(ipResult);
            ipBtn.disabled = true;

            var fd = new FormData();
            fd.append('action', 'nalkkul_whois_ip');
            fd.append('nonce', NONCE);
            fd.append('query', query);

            fetch(AJAX, {method:'POST', body:fd})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    ipBtn.disabled = false;
                    if(!res.success){
                        showError(ipResult, res.data.message || '조회에 실패했습니다.');
                        return;
                    }
                    renderIpResult(res.data);
                })
                .catch(function(){
                    ipBtn.disabled = false;
                    showError(ipResult, '네트워크 오류가 발생했습니다.');
                });
        }

        ipBtn.addEventListener('click', doIpLookup);
        ipInput.addEventListener('keydown', function(e){
            if(e.key === 'Enter') doIpLookup();
        });

        /* ── My IP button ── */
        myIpBtn.addEventListener('click', function(){
            myIpBtn.disabled = true;
            myIpBtn.textContent = '감지 중...';
            fetch('https://api.ipify.org?format=json')
                .then(function(r){ return r.json(); })
                .then(function(d){
                    myIpBtn.disabled = false;
                    myIpBtn.textContent = '내 IP 조회';
                    if(d.ip){
                        ipInput.value = d.ip;
                        doIpLookup();
                    }
                })
                .catch(function(){
                    myIpBtn.disabled = false;
                    myIpBtn.textContent = '내 IP 조회';
                    showError(ipResult, 'IP 감지에 실패했습니다. 직접 입력해 주세요.');
                });
        });

        function renderIpResult(d){
            var html = '<div class="tg-whois-result">'
                + '<div class="tg-whois-result-header">'
                + '<div class="tg-whois-result-icon">&#128421;</div>'
                + '<div class="tg-whois-ip-addr">' + escHtml(d.query || '-') + '</div>'
                + '</div>'
                + '<div class="tg-whois-grid">'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">ISP</div>'
                + '<div class="tg-whois-value">' + escHtml(d.isp || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">기관명</div>'
                + '<div class="tg-whois-value">' + escHtml(d.orgName || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">네트워크 주소</div>'
                + '<div class="tg-whois-value">' + escHtml(d.addr || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">IP 범위</div>'
                + '<div class="tg-whois-value">' + escHtml(d.range || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field tg-whois-grid-full">'
                + '<div class="tg-whois-label">기관 주소</div>'
                + '<div class="tg-whois-value">' + escHtml(d.orgAddr || '') + '</div>'
                + '</div>'

                + '<div class="tg-whois-field">'
                + '<div class="tg-whois-label">할당일</div>'
                + '<div class="tg-whois-value">' + fmtDate(d.allocDate) + '</div>'
                + '</div>'

                + '</div></div>';

            ipResult.innerHTML = html;
        }

    })();
    </script>
    <?php
}
