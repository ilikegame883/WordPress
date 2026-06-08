<?php
/**
 * Plugin Name: Thisgun Travel Safety (해외여행 안전정보)
 * Description: 외교부 해외안전여행 API를 이용한 국가별 여행경보 조회 (shortcode: [nalkkul_travelsafety])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Rate Limiting
 * ────────────────────────────────────────────── */

define( 'NALKKUL_TRAVELSAFETY_API', 'http://apis.data.go.kr/1262000/TravelAlarmService2/getTravelAlarmList2' );
define( 'NALKKUL_TRAVELSAFETY_RATE_LIMIT', 30 );

function nalkkul_travelsafety_cache_ttl() {
    return defined( 'NALKKUL_CACHE_TRAVELSAFETY' ) ? (int) NALKKUL_CACHE_TRAVELSAFETY : 3600;
}

function nalkkul_travelsafety_check_rate_limit() {
    $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key = 'nalkkul_travelsafety_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_TRAVELSAFETY_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/* ──────────────────────────────────────────────
 *  2. AJAX Handler
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_travelsafety_search',        'nalkkul_travelsafety_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_travelsafety_search',  'nalkkul_travelsafety_ajax' );

function nalkkul_travelsafety_ajax() {
    check_ajax_referer( 'nalkkul_travelsafety_nonce', 'nonce' );

    if ( ! nalkkul_travelsafety_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요.' ) );
    }

    $country = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';

    if ( empty( $country ) ) {
        wp_send_json_error( array( 'message' => '국가명을 입력해 주세요.' ) );
    }

    if ( mb_strlen( $country ) < 1 || mb_strlen( $country ) > 30 ) {
        wp_send_json_error( array( 'message' => '국가명은 1~30자로 입력해 주세요.' ) );
    }

    // Check cache
    $cache_key = 'nalkkul_travel_' . md5( $country );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // API key check
    $api_key = defined( 'NALKKUL_DATA_GO_KR_KEY' ) ? NALKKUL_DATA_GO_KR_KEY : '';
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $url = NALKKUL_TRAVELSAFETY_API . '?' . http_build_query( array(
        'serviceKey'          => $api_key,
        'numOfRows'           => 10,
        'pageNo'              => 1,
        'returnType'          => 'JSON',
        'cond[country_nm::EQ]'=> $country,
    ) );

    $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $response ) ) {
        // Fallback to built-in data
        $fallback = nalkkul_travelsafety_builtin( $country );
        if ( $fallback ) {
            wp_send_json_success( $fallback );
        }
        wp_send_json_error( array( 'message' => 'API 요청 중 오류가 발생했습니다.' ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 403 ) {
        // Fallback to built-in data
        $fallback = nalkkul_travelsafety_builtin( $country );
        if ( $fallback ) {
            $fallback['source'] = 'builtin';
            wp_send_json_success( $fallback );
        }
        wp_send_json_error( array( 'message' => '서비스 준비 중입니다.', 'code' => 403 ) );
    }

    if ( $code !== 200 ) {
        $fallback = nalkkul_travelsafety_builtin( $country );
        if ( $fallback ) {
            wp_send_json_success( $fallback );
        }
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    $items = $body['data'] ?? $body['response']['body']['items'] ?? $body['items'] ?? array();
    if ( ! is_array( $items ) ) {
        $items = array();
    }
    if ( ! empty( $items ) && ! isset( $items[0] ) ) {
        $items = array( $items );
    }

    if ( empty( $items ) ) {
        $fallback = nalkkul_travelsafety_builtin( $country );
        if ( $fallback ) {
            $fallback['source'] = 'builtin';
            wp_send_json_success( $fallback );
        }
        wp_send_json_error( array( 'message' => '\'' . $country . '\' 국가의 여행경보 정보를 찾을 수 없습니다.' ) );
    }

    $results = array();
    foreach ( $items as $item ) {
        $results[] = array(
            'country'     => $item['country_nm'] ?? $item['countryNm'] ?? $country,
            'alarmLvl'    => $item['alarm_lvl'] ?? $item['alarmLvl'] ?? '',
            'remark'      => $item['remark'] ?? '',
            'written_dt'  => $item['written_dt'] ?? $item['writtenDt'] ?? '',
            'continent'   => $item['continent_nm'] ?? $item['continentNm'] ?? '',
            'country_eng' => $item['country_eng_nm'] ?? $item['countryEngNm'] ?? '',
            'flag_url'    => $item['flag_download_url'] ?? $item['flagDownloadUrl'] ?? '',
            'map_url'     => $item['dang_map_download_url'] ?? $item['dangMapDownloadUrl'] ?? '',
        );
    }

    $result = array(
        'source' => 'api',
        'items'  => $results,
    );

    // Cache
    $ttl = nalkkul_travelsafety_cache_ttl();
    if ( $ttl > 0 ) {
        set_transient( $cache_key, $result, $ttl );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  3. Built-in fallback data
 * ────────────────────────────────────────────── */

function nalkkul_travelsafety_builtin( $country ) {
    $builtin = array(
        '일본'   => array( 'country'=>'일본','country_eng'=>'Japan','continent'=>'아시아','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 일반적인 여행 주의 필요.','flag'=>'JP' ),
        '미국'   => array( 'country'=>'미국','country_eng'=>'United States of America','continent'=>'북아메리카','alarmLvl'=>'1','remark'=>'일부 도시 치안 주의. 총기 관련 사건 주의 필요. 대도시 야간 외출 주의.','flag'=>'US' ),
        '중국'   => array( 'country'=>'중국','country_eng'=>'China','continent'=>'아시아','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 티베트, 신장위구르 자치구 방문 시 사전 허가 필요.','flag'=>'CN' ),
        '태국'   => array( 'country'=>'태국','country_eng'=>'Thailand','continent'=>'아시아','alarmLvl'=>'1','remark'=>'남부 4개주(나라티왓, 파타니, 얄라, 송클라 일부) 여행자제. 기타 지역 여행유의.','flag'=>'TH' ),
        '베트남'  => array( 'country'=>'베트남','country_eng'=>'Vietnam','continent'=>'아시아','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 오토바이 교통사고 주의. 소매치기 주의.','flag'=>'VN' ),
        '프랑스'  => array( 'country'=>'프랑스','country_eng'=>'France','continent'=>'유럽','alarmLvl'=>'1','remark'=>'파리 등 대도시 소매치기 주의. 시위 지역 접근 주의.','flag'=>'FR' ),
        '호주'   => array( 'country'=>'호주','country_eng'=>'Australia','continent'=>'대양주','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 자연재해(산불, 홍수) 주의. 해양생물 주의.','flag'=>'AU' ),
        '필리핀'  => array( 'country'=>'필리핀','country_eng'=>'Philippines','continent'=>'아시아','alarmLvl'=>'2','remark'=>'민다나오 섬 및 남부 일부 여행자제. 마닐라 등 치안 주의.','flag'=>'PH' ),
        '우크라이나' => array( 'country'=>'우크라이나','country_eng'=>'Ukraine','continent'=>'유럽','alarmLvl'=>'4','remark'=>'전 지역 여행금지(특별여행주의보). 러시아-우크라이나 전쟁 지속 중.','flag'=>'UA' ),
        '이라크'  => array( 'country'=>'이라크','country_eng'=>'Iraq','continent'=>'중동','alarmLvl'=>'4','remark'=>'전 지역 여행금지. 무력 충돌 및 테러 위험.','flag'=>'IQ' ),
        '시리아'  => array( 'country'=>'시리아','country_eng'=>'Syria','continent'=>'중동','alarmLvl'=>'4','remark'=>'전 지역 여행금지. 내전 지속 중.','flag'=>'SY' ),
        '영국'   => array( 'country'=>'영국','country_eng'=>'United Kingdom','continent'=>'유럽','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 런던 소매치기 주의.','flag'=>'GB' ),
        '독일'   => array( 'country'=>'독일','country_eng'=>'Germany','continent'=>'유럽','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 관광지 소매치기 주의.','flag'=>'DE' ),
        '캐나다'  => array( 'country'=>'캐나다','country_eng'=>'Canada','continent'=>'북아메리카','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 겨울철 혹한 및 도로 결빙 주의.','flag'=>'CA' ),
        '인도'   => array( 'country'=>'인도','country_eng'=>'India','continent'=>'아시아','alarmLvl'=>'1','remark'=>'카슈미르 지역 여행자제. 기타 지역 여행유의. 위생 및 식수 주의.','flag'=>'IN' ),
        '터키'   => array( 'country'=>'터키','country_eng'=>'Turkiye','continent'=>'중동','alarmLvl'=>'1','remark'=>'시리아·이라크 접경지역 여행자제. 기타 지역 여행유의.','flag'=>'TR' ),
        '이집트'  => array( 'country'=>'이집트','country_eng'=>'Egypt','continent'=>'아프리카','alarmLvl'=>'2','remark'=>'시나이반도 일부 여행금지. 리비아 접경 여행자제. 기타 여행유의.','flag'=>'EG' ),
        '러시아'  => array( 'country'=>'러시아','country_eng'=>'Russia','continent'=>'유럽','alarmLvl'=>'3','remark'=>'우크라이나 접경지역 출국권고. 기타 지역 여행자제.','flag'=>'RU' ),
        '스페인'  => array( 'country'=>'스페인','country_eng'=>'Spain','continent'=>'유럽','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 바르셀로나 등 관광지 소매치기 주의.','flag'=>'ES' ),
        '이탈리아' => array( 'country'=>'이탈리아','country_eng'=>'Italy','continent'=>'유럽','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 로마, 나폴리 등 소매치기 주의.','flag'=>'IT' ),
        '싱가포르' => array( 'country'=>'싱가포르','country_eng'=>'Singapore','continent'=>'아시아','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 법규 엄격, 껌 반입 금지 등 현지법 준수.','flag'=>'SG' ),
        '말레이시아'=> array( 'country'=>'말레이시아','country_eng'=>'Malaysia','continent'=>'아시아','alarmLvl'=>'1','remark'=>'사바주 동부 해안 여행자제. 기타 지역 여행유의.','flag'=>'MY' ),
        '인도네시아'=> array( 'country'=>'인도네시아','country_eng'=>'Indonesia','continent'=>'아시아','alarmLvl'=>'1','remark'=>'파푸아 일부 지역 여행자제. 기타 지역 여행유의. 자연재해 주의.','flag'=>'ID' ),
        '대만'   => array( 'country'=>'대만','country_eng'=>'Taiwan','continent'=>'아시아','alarmLvl'=>'','remark'=>'전 지역 경보 없음. 태풍, 지진 주의.','flag'=>'TW' ),
        '멕시코'  => array( 'country'=>'멕시코','country_eng'=>'Mexico','continent'=>'중남미','alarmLvl'=>'2','remark'=>'일부 주 여행자제(치와와, 시날로아, 타마울리파스 등). 마약 카르텔 주의.','flag'=>'MX' ),
        '브라질'  => array( 'country'=>'브라질','country_eng'=>'Brazil','continent'=>'남아메리카','alarmLvl'=>'1','remark'=>'대도시 빈민가(파벨라) 접근 금지. 강력범죄 주의.','flag'=>'BR' ),
    );

    if ( isset( $builtin[ $country ] ) ) {
        $d = $builtin[ $country ];
        return array(
            'source' => 'builtin',
            'items'  => array( array(
                'country'     => $d['country'],
                'alarmLvl'    => $d['alarmLvl'],
                'remark'      => $d['remark'],
                'written_dt'  => '',
                'continent'   => $d['continent'],
                'country_eng' => $d['country_eng'],
                'flag_url'    => '',
                'map_url'     => '',
            ) ),
        );
    }

    return null;
}

/* ──────────────────────────────────────────────
 *  4. Shortcode: [nalkkul_travelsafety]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_travelsafety', 'nalkkul_travelsafety_shortcode' );

function nalkkul_travelsafety_shortcode() {
    add_action( 'wp_footer', 'nalkkul_travelsafety_inline_assets', 99 );

    $nonce = wp_create_nonce( 'nalkkul_travelsafety_nonce' );

    ob_start();
    ?>
    <div class="tg-travel-wrap" id="tg-travel-app"
         data-nonce="<?php echo esc_attr( $nonce ); ?>"
         data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">

        <!-- Hero -->
        <div class="tg-travel-hero">
            <div class="tg-travel-hero-icon">&#9992;&#65039;</div>
            <h2>해외여행 안전정보</h2>
            <p class="tg-travel-subtitle">여행 전 꼭 확인! 국가별 여행경보 단계를 확인하세요</p>
        </div>

        <!-- Alert Legend -->
        <div class="tg-travel-legend">
            <div class="tg-travel-legend-item"><span class="tg-travel-level-dot" style="background:#1565c0"></span>여행유의 (1단계)</div>
            <div class="tg-travel-legend-item"><span class="tg-travel-level-dot" style="background:#f9a825"></span>여행자제 (2단계)</div>
            <div class="tg-travel-legend-item"><span class="tg-travel-level-dot" style="background:#e65100"></span>출국권고 (3단계)</div>
            <div class="tg-travel-legend-item"><span class="tg-travel-level-dot" style="background:#1a1a1a"></span>여행금지 (4단계)</div>
        </div>

        <!-- Search -->
        <div class="tg-travel-search">
            <div class="tg-travel-search-row">
                <input type="text" class="tg-travel-input" id="tg-travel-input"
                       placeholder="국가명 입력 (예: 일본, 미국, 태국)" autocomplete="off" spellcheck="false">
                <button class="tg-travel-btn" id="tg-travel-btn">조회</button>
            </div>
            <div class="tg-travel-tags">
                <span class="tg-travel-tag" data-country="일본">&#127471;&#127477; 일본</span>
                <span class="tg-travel-tag" data-country="미국">&#127482;&#127480; 미국</span>
                <span class="tg-travel-tag" data-country="중국">&#127464;&#127475; 중국</span>
                <span class="tg-travel-tag" data-country="태국">&#127481;&#127469; 태국</span>
                <span class="tg-travel-tag" data-country="베트남">&#127483;&#127475; 베트남</span>
                <span class="tg-travel-tag" data-country="프랑스">&#127467;&#127479; 프랑스</span>
                <span class="tg-travel-tag" data-country="호주">&#127462;&#127482; 호주</span>
            </div>
        </div>

        <!-- Results -->
        <div id="tg-travel-result"></div>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  5. Inline CSS & JS
 * ────────────────────────────────────────────── */

function nalkkul_travelsafety_inline_assets() {
    ?>
    <style>
    /* ── Travel Safety Styles ── */
    .tg-travel-wrap{max-width:860px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
    .tg-travel-wrap *{box-sizing:border-box}

    .tg-travel-hero{background:linear-gradient(135deg,#004d40 0%,#00695c 50%,#00897b 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-travel-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-travel-hero h2{color:#fff;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-travel-subtitle{color:rgba(255,255,255,.8);font-size:14px;margin:0}

    .tg-travel-legend{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;padding:14px 24px;background:#e0f2f1;border-bottom:1px solid #b2dfdb}
    .tg-travel-legend-item{display:flex;align-items:center;gap:6px;font-size:13px;color:#333;font-weight:600}
    .tg-travel-level-dot{width:14px;height:14px;border-radius:50%;display:inline-block}

    .tg-travel-search{background:#e0f2f1;padding:20px 24px;border-bottom:1px solid #b2dfdb}
    .tg-travel-search-row{display:flex;gap:8px;flex-wrap:wrap}
    .tg-travel-input{flex:1;min-width:200px;padding:14px 20px;border:2px solid #00897b;border-radius:8px;font-size:16px;outline:none;background:#fff;color:#333;transition:box-shadow .2s}
    .tg-travel-input::placeholder{color:#80cbc4}
    .tg-travel-input:focus{box-shadow:0 0 0 3px rgba(0,137,123,.15)}
    .tg-travel-btn{background:#00695c;color:#fff;font-weight:800;border:none;padding:14px 32px;border-radius:8px;cursor:pointer;font-size:15px;transition:background .2s,transform .1s;white-space:nowrap}
    .tg-travel-btn:hover{background:#004d40;transform:translateY(-1px)}
    .tg-travel-btn:active{transform:translateY(0)}
    .tg-travel-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}

    .tg-travel-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
    .tg-travel-tag{background:#fff;border:1px solid #80cbc4;color:#00695c;padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;transition:all .2s;font-weight:600}
    .tg-travel-tag:hover{background:#00695c;color:#fff}

    /* Result Card */
    .tg-travel-card{background:#fff;padding:0;border-radius:0 0 16px 16px;overflow:hidden}
    .tg-travel-card-header{padding:24px;display:flex;align-items:center;gap:16px;border-bottom:1px solid #f0f0f0}
    .tg-travel-flag{width:60px;height:40px;border-radius:4px;object-fit:cover;border:1px solid #e0e0e0;flex-shrink:0}
    .tg-travel-flag-placeholder{width:60px;height:40px;border-radius:4px;background:#e0f2f1;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0}
    .tg-travel-country-info{flex:1}
    .tg-travel-country-name{font-size:24px;font-weight:800;color:#1a1a2e}
    .tg-travel-country-eng{font-size:14px;color:#888;margin-top:2px}
    .tg-travel-continent{font-size:12px;color:#00897b;font-weight:700;background:#e0f2f1;padding:3px 10px;border-radius:10px}

    /* Alert Level Badge */
    .tg-travel-alert{padding:20px 24px;text-align:center}
    .tg-travel-alert-badge{display:inline-flex;align-items:center;gap:10px;padding:16px 32px;border-radius:12px;font-size:20px;font-weight:800}
    .tg-travel-alert-badge.level-0{background:#e8f5e9;color:#2e7d32;border:2px solid #a5d6a7}
    .tg-travel-alert-badge.level-1{background:#e3f2fd;color:#1565c0;border:2px solid #90caf9}
    .tg-travel-alert-badge.level-2{background:#fff8e1;color:#f57f17;border:2px solid #ffca28}
    .tg-travel-alert-badge.level-3{background:#fff3e0;color:#e65100;border:2px solid #ff9800}
    .tg-travel-alert-badge.level-4{background:#212121;color:#fff;border:2px solid #424242}

    .tg-travel-alert-icon{font-size:28px}

    /* Remark */
    .tg-travel-remark{padding:20px 24px;border-top:1px solid #f0f0f0}
    .tg-travel-remark-title{font-size:14px;font-weight:700;color:#00695c;margin-bottom:8px}
    .tg-travel-remark-text{font-size:15px;color:#333;line-height:1.8}

    /* Map */
    .tg-travel-map{padding:0 24px 24px;text-align:center}
    .tg-travel-map img{max-width:100%;border-radius:8px;border:1px solid #e0e0e0}

    /* Source Badge */
    .tg-travel-source-badge{padding:10px 24px;background:#f5f5f5;font-size:12px;color:#999;text-align:center;border-radius:0 0 16px 16px}

    /* Loading & Error */
    .tg-travel-loading{text-align:center;padding:40px;color:#00695c}
    .tg-travel-loading-spinner{display:inline-block;width:28px;height:28px;border:3px solid #b2dfdb;border-top-color:#00695c;border-radius:50%;animation:tgTravelSpin .8s linear infinite;margin-bottom:12px}
    @keyframes tgTravelSpin{to{transform:rotate(360deg)}}
    .tg-travel-error{background:#fce4ec;border:1px solid #f8bbd0;border-radius:12px;padding:20px;margin:16px 0;color:#c62828;font-size:14px;line-height:1.6;text-align:center}
    .tg-travel-empty{text-align:center;padding:40px;color:#999;font-size:15px;background:#fafafa;border-radius:0 0 16px 16px}

    /* Dark mode */
    body.dark-mode .tg-travel-hero{background:linear-gradient(135deg,#002420 0%,#00382e 100%)}
    body.dark-mode .tg-travel-legend{background:#0d1f1c;border-bottom-color:#1a3a34}
    body.dark-mode .tg-travel-legend-item{color:#b2dfdb}
    body.dark-mode .tg-travel-search{background:#0d1f1c;border-bottom-color:#1a3a34}
    body.dark-mode .tg-travel-input{background:#1a1a2e;color:#e0e0e0;border-color:#00897b}
    body.dark-mode .tg-travel-input::placeholder{color:#445}
    body.dark-mode .tg-travel-tag{background:#1a1a2e;color:#80cbc4;border-color:#1a3a34}
    body.dark-mode .tg-travel-tag:hover{background:#00695c;color:#fff}
    body.dark-mode .tg-travel-card{background:#1e1e2f}
    body.dark-mode .tg-travel-card-header{border-bottom-color:#2d2d40}
    body.dark-mode .tg-travel-country-name{color:#e0e0e0}
    body.dark-mode .tg-travel-country-eng{color:#888}
    body.dark-mode .tg-travel-continent{background:#0d2a24;color:#80cbc4}
    body.dark-mode .tg-travel-flag-placeholder{background:#0d2a24}
    body.dark-mode .tg-travel-remark{border-top-color:#2d2d40}
    body.dark-mode .tg-travel-remark-title{color:#80cbc4}
    body.dark-mode .tg-travel-remark-text{color:#ccc}
    body.dark-mode .tg-travel-source-badge{background:#12121f;color:#666}
    body.dark-mode .tg-travel-empty{background:#12121f;color:#666}
    body.dark-mode .tg-travel-error{background:#2d1111;border-color:#4a1c1c;color:#ef9a9a}
    body.dark-mode .tg-travel-alert-badge.level-0{background:#0d2a12;color:#66bb6a;border-color:#1b5e20}
    body.dark-mode .tg-travel-alert-badge.level-1{background:#0d1f3a;color:#64b5f6;border-color:#1565c0}
    body.dark-mode .tg-travel-alert-badge.level-2{background:#2d2a0e;color:#ffca28;border-color:#f9a825}
    body.dark-mode .tg-travel-alert-badge.level-3{background:#2d1b0e;color:#ff9800;border-color:#e65100}
    body.dark-mode .tg-travel-alert-badge.level-4{background:#1a1a1a;color:#eee;border-color:#333}

    @media(max-width:600px){
        .tg-travel-hero{padding:28px 20px}
        .tg-travel-hero h2{font-size:22px}
        .tg-travel-search{padding:16px}
        .tg-travel-search-row{flex-direction:column}
        .tg-travel-btn{width:100%;text-align:center}
        .tg-travel-legend{flex-direction:column;align-items:center;gap:6px}
        .tg-travel-card-header{flex-direction:column;text-align:center}
        .tg-travel-alert-badge{font-size:16px;padding:12px 20px}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app = document.getElementById('tg-travel-app');
        if(!app) return;

        var AJAX  = app.dataset.ajax;
        var NONCE = app.dataset.nonce;

        var input     = document.getElementById('tg-travel-input');
        var btn       = document.getElementById('tg-travel-btn');
        var resultDiv = document.getElementById('tg-travel-result');
        var tags      = app.querySelectorAll('.tg-travel-tag');

        function escHtml(s){
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s||''));
            return d.innerHTML;
        }

        function showLoading(){
            resultDiv.innerHTML='<div class="tg-travel-loading"><div class="tg-travel-loading-spinner"></div><div>여행경보 조회 중...</div></div>';
        }

        function showError(msg){
            resultDiv.innerHTML='<div class="tg-travel-error">'+escHtml(msg)+'</div>';
        }

        function alertInfo(lvl){
            var level = String(lvl).trim();
            // Parse multi-level (e.g. "1, 2" or contain ranges)
            // Use the highest level found
            var maxLvl = 0;
            if(level){
                var nums = level.match(/\d/g);
                if(nums){
                    nums.forEach(function(n){
                        var v=parseInt(n);
                        if(v>maxLvl) maxLvl=v;
                    });
                }
            }

            switch(maxLvl){
                case 1: return {cls:'level-1',icon:'&#128309;',label:'1단계 여행유의',desc:'남색경보 - 신변안전 주의'};
                case 2: return {cls:'level-2',icon:'&#128992;',label:'2단계 여행자제',desc:'황색경보 - 불필요한 여행 자제'};
                case 3: return {cls:'level-3',icon:'&#128308;',label:'3단계 출국권고',desc:'적색경보 - 즉시 출국 권고'};
                case 4: return {cls:'level-4',icon:'&#11035;',label:'4단계 여행금지',desc:'흑색경보 - 여행금지 국가'};
                default: return {cls:'level-0',icon:'&#9989;',label:'경보 없음',desc:'안전한 여행이 가능합니다'};
            }
        }

        function doSearch(){
            var kw = input.value.trim();
            if(!kw){showError('국가명을 입력해 주세요.');return;}
            showLoading();
            btn.disabled=true;

            var fd = new FormData();
            fd.append('action','nalkkul_travelsafety_search');
            fd.append('nonce',NONCE);
            fd.append('country',kw);

            fetch(AJAX,{method:'POST',body:fd})
                .then(function(r){return r.json();})
                .then(function(res){
                    btn.disabled=false;
                    if(!res.success){
                        showError(res.data.message||'조회에 실패했습니다.');
                        return;
                    }
                    renderResults(res.data);
                })
                .catch(function(){
                    btn.disabled=false;
                    showError('네트워크 오류가 발생했습니다.');
                });
        }

        function renderResults(data){
            if(!data.items || data.items.length===0){
                resultDiv.innerHTML='<div class="tg-travel-empty">해당 국가의 여행경보 정보를 찾을 수 없습니다.</div>';
                return;
            }

            var html='';

            data.items.forEach(function(item){
                var info = alertInfo(item.alarmLvl);

                html+='<div class="tg-travel-card">';

                // Header
                html+='<div class="tg-travel-card-header">';
                if(item.flag_url){
                    html+='<img class="tg-travel-flag" src="'+escHtml(item.flag_url)+'" alt="'+escHtml(item.country)+' 국기" onerror="this.outerHTML=\'<div class=tg-travel-flag-placeholder>&#127758;</div>\'">';
                } else {
                    html+='<div class="tg-travel-flag-placeholder">&#127758;</div>';
                }
                html+='<div class="tg-travel-country-info">'
                    +'<div class="tg-travel-country-name">'+escHtml(item.country)+'</div>'
                    +(item.country_eng?'<div class="tg-travel-country-eng">'+escHtml(item.country_eng)+'</div>':'')
                    +'</div>';
                if(item.continent){
                    html+='<span class="tg-travel-continent">'+escHtml(item.continent)+'</span>';
                }
                html+='</div>';

                // Alert Badge
                html+='<div class="tg-travel-alert">'
                    +'<div class="tg-travel-alert-badge '+info.cls+'">'
                    +'<span class="tg-travel-alert-icon">'+info.icon+'</span>'
                    +'<span>'+info.label+'</span>'
                    +'</div>'
                    +'<div style="margin-top:8px;font-size:14px;color:#888">'+info.desc+'</div>'
                    +'</div>';

                // Remark
                if(item.remark){
                    html+='<div class="tg-travel-remark">'
                        +'<div class="tg-travel-remark-title">&#128196; 안전 정보</div>'
                        +'<div class="tg-travel-remark-text">'+escHtml(item.remark)+'</div>'
                        +'</div>';
                }

                // Map
                if(item.map_url){
                    html+='<div class="tg-travel-map">'
                        +'<img src="'+escHtml(item.map_url)+'" alt="'+escHtml(item.country)+' 여행경보 지도" loading="lazy">'
                        +'</div>';
                }

                // Source
                var sourceText = data.source==='builtin' ? '내장 데이터 기준 (외교부 해외안전여행 참고)' : '출처: 외교부 해외안전여행 API';
                if(item.written_dt){
                    sourceText += ' | 업데이트: '+escHtml(item.written_dt);
                }
                html+='<div class="tg-travel-source-badge">'+sourceText+'</div>';

                html+='</div>';
            });

            resultDiv.innerHTML=html;
        }

        btn.addEventListener('click', doSearch);
        input.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch();});

        tags.forEach(function(tag){
            tag.addEventListener('click',function(){
                input.value=this.dataset.country;
                doSearch();
            });
        });
    })();
    </script>
    <?php
}
