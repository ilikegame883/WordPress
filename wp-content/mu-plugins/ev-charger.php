<?php
/**
 * Plugin Name: Thisgun EV Charger Finder
 * Description: 전기차 충전소 찾기 (환경부 API + 내장 데이터)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. 시도 코드 매핑
 * ────────────────────────────────────────────── */
function nalkkul_ev_sido_codes() {
    return array(
        '11' => '서울특별시',
        '26' => '부산광역시',
        '27' => '대구광역시',
        '28' => '인천광역시',
        '29' => '광주광역시',
        '30' => '대전광역시',
        '31' => '울산광역시',
        '36' => '세종특별자치시',
        '41' => '경기도',
        '42' => '강원도',
        '43' => '충청북도',
        '44' => '충청남도',
        '45' => '전라북도',
        '46' => '전라남도',
        '47' => '경상북도',
        '48' => '경상남도',
        '50' => '제주특별자치도',
    );
}

/* ──────────────────────────────────────────────
 *  2. 내장 충전소 데이터 (API 실패 시 폴백)
 * ────────────────────────────────────────────── */
function nalkkul_ev_builtin_data() {
    return array(
        array('name'=>'서울역 환경부 급속충전소','address'=>'서울특별시 용산구 한강대로 405','sido'=>'서울특별시','charger_type'=>'DC콤보+DC차데모+AC3상','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'강남역 공영 충전소','address'=>'서울특별시 강남구 강남대로 396','sido'=>'서울특별시','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'여의도 IFC 충전소','address'=>'서울특별시 영등포구 국제금융로 10','sido'=>'서울특별시','charger_type'=>'DC콤보+AC완속','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'한전','hours'=>'07:00~23:00'),
        array('name'=>'코엑스 지하 충전소','address'=>'서울특별시 강남구 영동대로 513','sido'=>'서울특별시','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'잠실 롯데월드타워 충전소','address'=>'서울특별시 송파구 올림픽로 300','sido'=>'서울특별시','charger_type'=>'DC콤보+AC3상','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'한전','hours'=>'06:00~24:00'),
        array('name'=>'홍대 공영주차장 충전소','address'=>'서울특별시 마포구 어울마당로 118','sido'=>'서울특별시','charger_type'=>'AC완속','output'=>'7','speed'=>'완속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'광화문 세종문화회관 충전소','address'=>'서울특별시 종로구 세종대로 175','sido'=>'서울특별시','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'09:00~21:00'),
        array('name'=>'서울시청 충전소','address'=>'서울특별시 중구 세종대로 110','sido'=>'서울특별시','charger_type'=>'DC콤보+DC차데모','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'동대문 DDP 충전소','address'=>'서울특별시 중구 을지로 281','sido'=>'서울특별시','charger_type'=>'DC콤보','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'한전','hours'=>'24시간'),
        array('name'=>'노원구청 충전소','address'=>'서울특별시 노원구 노해로 437','sido'=>'서울특별시','charger_type'=>'AC완속','output'=>'7','speed'=>'완속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'판교 테크노밸리 충전소','address'=>'경기도 성남시 분당구 판교역로 235','sido'=>'경기도','charger_type'=>'DC콤보+DC차데모+AC3상','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'수원역 환승주차장 충전소','address'=>'경기도 수원시 팔달구 덕영대로 924','sido'=>'경기도','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'05:30~01:00'),
        array('name'=>'고양 스타필드 충전소','address'=>'경기도 고양시 덕양구 고양대로 1955','sido'=>'경기도','charger_type'=>'DC콤보+AC완속','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'한전','hours'=>'10:00~22:00'),
        array('name'=>'용인 에버랜드 충전소','address'=>'경기도 용인시 처인구 포곡읍 에버랜드로 199','sido'=>'경기도','charger_type'=>'DC콤보','output'=>'200','speed'=>'급속','available'=>true,'operator'=>'테슬라','hours'=>'24시간'),
        array('name'=>'부천시청 충전소','address'=>'경기도 부천시 길주로 210','sido'=>'경기도','charger_type'=>'DC콤보+AC완속','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'해운대 해수욕장 충전소','address'=>'부산광역시 해운대구 해운대해변로 264','sido'=>'부산광역시','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'부산역 광장 충전소','address'=>'부산광역시 동구 중앙대로 206','sido'=>'부산광역시','charger_type'=>'DC콤보+DC차데모','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'대구 동성로 공영 충전소','address'=>'대구광역시 중구 동성로 100','sido'=>'대구광역시','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
        array('name'=>'인천공항 제1터미널 충전소','address'=>'인천광역시 중구 공항로 272','sido'=>'인천광역시','charger_type'=>'DC콤보+DC차데모+AC3상','output'=>'100','speed'=>'급속','available'=>true,'operator'=>'한전','hours'=>'24시간'),
        array('name'=>'제주국제공항 충전소','address'=>'제주특별자치도 제주시 공항로 2','sido'=>'제주특별자치도','charger_type'=>'DC콤보','output'=>'50','speed'=>'급속','available'=>true,'operator'=>'환경부','hours'=>'24시간'),
    );
}

/* ──────────────────────────────────────────────
 *  3. API 호출 함수
 * ────────────────────────────────────────────── */
function nalkkul_ev_fetch_api( $zcode, $keyword = '' ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return false;
    }

    $cache_key = 'nalkkul_ev_' . md5( $zcode . '_' . $keyword );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $endpoints = array(
        'http://apis.data.go.kr/B552584/EvCharger/getChargerInfo',
        'http://apis.data.go.kr/B552584/EvCharger/getChargerStatus',
    );

    foreach ( $endpoints as $endpoint ) {
        $params = array(
            'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
            'numOfRows'  => '30',
            'pageNo'     => '1',
            'dataType'   => 'JSON',
        );
        if ( ! empty( $zcode ) ) {
            $params['zcode'] = $zcode;
        }

        $url = $endpoint . '?';
        $query_parts = array();
        foreach ( $params as $k => $v ) {
            if ( $k === 'serviceKey' ) {
                $query_parts[] = 'serviceKey=' . rawurlencode( $v );
            } else {
                $query_parts[] = rawurlencode( $k ) . '=' . rawurlencode( $v );
            }
        }
        $url .= implode( '&', $query_parts );

        $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );
        if ( is_wp_error( $response ) ) {
            continue;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code === 403 || $code !== 200 ) {
            continue;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body ) ) {
            continue;
        }

        $raw = $body['items']['item'] ?? $body['response']['body']['items']['item'] ?? null;
        if ( ! $raw ) {
            continue;
        }
        if ( isset( $raw['statNm'] ) ) {
            $raw = array( $raw );
        }

        $items = array();
        $sido_codes = nalkkul_ev_sido_codes();
        foreach ( $raw as $item ) {
            $stat  = (int)( $item['stat'] ?? 0 );
            $avail = ( $stat === 2 );

            $charger_tp = $item['chgerType'] ?? '';
            $type_label = nalkkul_ev_charger_type_label( $charger_tp );

            $output_kw = $item['output'] ?? $item['powerType'] ?? '';

            $items[] = array(
                'name'         => trim( $item['statNm'] ?? '' ),
                'address'      => trim( $item['addr'] ?? '' ),
                'sido'         => $sido_codes[ $zcode ] ?? '',
                'charger_type' => $type_label,
                'output'       => $output_kw,
                'speed'        => ( (int)$output_kw >= 50 ) ? '급속' : '완속',
                'available'    => $avail,
                'operator'     => trim( $item['busiNm'] ?? '' ),
                'hours'        => trim( $item['useTime'] ?? '' ),
            );
        }

        // keyword filter
        if ( ! empty( $keyword ) && ! empty( $items ) ) {
            $items = array_values( array_filter( $items, function( $i ) use ( $keyword ) {
                return mb_strpos( $i['name'], $keyword ) !== false || mb_strpos( $i['address'], $keyword ) !== false;
            } ) );
        }

        if ( ! empty( $items ) ) {
            $ttl = defined( 'NALKKUL_CACHE_EVCHARGER' ) ? NALKKUL_CACHE_EVCHARGER : 1800;
            set_transient( $cache_key, $items, $ttl );
            return $items;
        }
    }

    return false;
}

function nalkkul_ev_charger_type_label( $code ) {
    $map = array(
        '01' => 'DC차데모',
        '02' => 'AC완속',
        '03' => 'DC차데모+AC3상',
        '04' => 'DC콤보',
        '05' => 'DC차데모+DC콤보',
        '06' => 'DC차데모+AC3상+DC콤보',
        '07' => 'AC3상',
    );
    return $map[ $code ] ?? ( $code ?: 'DC콤보' );
}

/* ──────────────────────────────────────────────
 *  4. 데이터 조회 (API 우선, 실패 시 내장 데이터)
 * ────────────────────────────────────────────── */
function nalkkul_ev_search( $zcode, $keyword = '' ) {
    $api_result = nalkkul_ev_fetch_api( $zcode, $keyword );
    if ( ! empty( $api_result ) ) {
        return $api_result;
    }

    $sido_codes = nalkkul_ev_sido_codes();
    $sido_name = $sido_codes[ $zcode ] ?? '';

    $data = nalkkul_ev_builtin_data();
    $filtered = array();
    foreach ( $data as $item ) {
        if ( ! empty( $sido_name ) && $item['sido'] !== $sido_name ) {
            continue;
        }
        if ( ! empty( $keyword ) && mb_strpos( $item['name'], $keyword ) === false && mb_strpos( $item['address'], $keyword ) === false ) {
            continue;
        }
        $filtered[] = $item;
    }

    return $filtered;
}

/* ──────────────────────────────────────────────
 *  5. AJAX 핸들러
 * ────────────────────────────────────────────── */
function nalkkul_ev_ajax() {
    check_ajax_referer( 'nalkkul_ev_nonce', 'nonce' );

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $rate_key = 'nalkkul_ev_rate_' . md5( $ip );
    $rate = (int) get_transient( $rate_key );
    if ( $rate > 30 ) {
        wp_send_json_error( array( 'message' => '요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' ) );
    }
    set_transient( $rate_key, $rate + 1, 60 );

    $zcode   = sanitize_text_field( $_POST['zcode'] ?? '' );
    $keyword = sanitize_text_field( $_POST['keyword'] ?? '' );

    if ( empty( $zcode ) && empty( $keyword ) ) {
        wp_send_json_error( array( 'message' => '지역을 선택하거나 검색어를 입력해주세요.' ) );
    }

    $data = nalkkul_ev_search( $zcode, $keyword );

    if ( empty( $data ) ) {
        wp_send_json_success( array( 'items' => array(), 'message' => '검색 결과가 없습니다.' ) );
    }

    wp_send_json_success( array(
        'items' => $data,
        'count' => count( $data ),
    ) );
}
add_action( 'wp_ajax_nalkkul_ev_search', 'nalkkul_ev_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_ev_search', 'nalkkul_ev_ajax' );

/* ──────────────────────────────────────────────
 *  6. Shortcode: [nalkkul_evcharger]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_evcharger', function() {
    $sido_codes = nalkkul_ev_sido_codes();
    $nonce = wp_create_nonce( 'nalkkul_ev_nonce' );

    ob_start();
    ?>
    <style>
    .tg-ev{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-ev *{box-sizing:border-box}
    .tg-ev-hero{background:linear-gradient(135deg,#1b7a3d 0%,#27ae60 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-ev-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-ev-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-ev-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-ev-controls select,.tg-ev-controls input,.tg-ev-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-ev-controls select,.tg-ev-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:130px;cursor:pointer;backdrop-filter:blur(4px)}
    .tg-ev-controls select option{color:#333;background:#fff}
    .tg-ev-controls input::placeholder{color:rgba(255,255,255,.6)}
    .tg-ev-controls button{background:#fff;color:#1b7a3d;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-ev-controls button:hover{background:#e8f8ef}
    .tg-ev-controls button:active{transform:scale(.97)}
    .tg-ev-controls button:disabled{opacity:.6;cursor:not-allowed}
    .tg-ev-divider{color:rgba(255,255,255,.5);align-self:center;font-size:12px;padding:0 4px}

    /* Filter */
    .tg-ev-filter{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
    .tg-ev-filter button{padding:6px 16px;border-radius:20px;border:1px solid #ddd;background:#fff;font-size:12px;cursor:pointer;font-weight:500;transition:all .15s}
    .tg-ev-filter button.active{background:#27ae60;color:#fff;border-color:#27ae60}
    .tg-ev-filter button:hover:not(.active){background:#f0fdf4}

    /* Cards */
    .tg-ev-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:20px}
    .tg-ev-card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;transition:transform .2s,box-shadow .2s}
    .tg-ev-card:hover{transform:translateY(-2px);box-shadow:0 4px 16px rgba(0,0,0,.1)}
    .tg-ev-card-head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px}
    .tg-ev-card-name{font-size:16px;font-weight:700;color:#1a1a1a;flex:1}
    .tg-ev-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;margin-left:6px;flex-shrink:0}
    .tg-ev-badge.fast{background:#dcfce7;color:#166534}
    .tg-ev-badge.slow{background:#fef9c3;color:#854d0e}
    .tg-ev-badge.avail{background:#dcfce7;color:#166534}
    .tg-ev-badge.unavail{background:#fecaca;color:#991b1b}
    .tg-ev-card-addr{font-size:13px;color:#666;margin-bottom:10px;line-height:1.5}
    .tg-ev-card-types{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px}
    .tg-ev-type-badge{display:inline-block;padding:3px 10px;border-radius:8px;font-size:11px;font-weight:500;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
    .tg-ev-card-info{display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:12px}
    .tg-ev-card-info dt{color:#888;font-weight:500}
    .tg-ev-card-info dd{color:#333;font-weight:600;margin:0}
    .tg-ev-card-output{margin-top:8px;padding:8px 12px;background:#f0fdf4;border-radius:8px;display:inline-block}
    .tg-ev-card-output-val{font-size:20px;font-weight:800;color:#27ae60}
    .tg-ev-card-output-unit{font-size:12px;color:#666;margin-left:2px}

    /* Messages */
    .tg-ev-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-ev-msg.error{color:#d32f2f}
    .tg-ev-loading{display:none;text-align:center;padding:40px 20px}
    .tg-ev-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#27ae60;border-radius:50%;animation:tgEvSpin .7s linear infinite}
    @keyframes tgEvSpin{to{transform:rotate(360deg)}}
    .tg-ev-loading p{margin:12px 0 0;font-size:13px;color:#888}
    .tg-ev-count{font-size:13px;color:#888;margin-bottom:12px}

    /* SEO */
    .tg-ev-seo{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:24px;font-size:14px;line-height:1.8;color:#444}
    .tg-ev-seo h3{font-size:18px;font-weight:700;color:#27ae60;margin:0 0 16px}
    .tg-ev-seo h4{font-size:15px;font-weight:700;color:#333;margin:16px 0 8px}
    .tg-ev-seo ul{margin:8px 0;padding-left:20px}
    .tg-ev-seo li{margin-bottom:4px}

    @media(max-width:600px){
        .tg-ev-hero{padding:24px 18px}
        .tg-ev-hero h2{font-size:20px}
        .tg-ev-controls{flex-direction:column}
        .tg-ev-controls select,.tg-ev-controls input,.tg-ev-controls button{width:100%}
        .tg-ev-grid{grid-template-columns:1fr}
    }

    body.dark-mode .tg-ev-hero{background:linear-gradient(135deg,#0d3320 0%,#1a5c36 100%)}
    body.dark-mode .tg-ev-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-ev-card-name{color:#e4e4e7}
    body.dark-mode .tg-ev-card-addr{color:#a1a1aa}
    body.dark-mode .tg-ev-card-info dt{color:#71717a}
    body.dark-mode .tg-ev-card-info dd{color:#d1d5db}
    body.dark-mode .tg-ev-card-output{background:#0d3320}
    body.dark-mode .tg-ev-card-output-val{color:#4ade80}
    body.dark-mode .tg-ev-type-badge{background:#0d3320;color:#4ade80;border-color:#166534}
    body.dark-mode .tg-ev-badge.fast{background:#052e16;color:#4ade80}
    body.dark-mode .tg-ev-badge.slow{background:#422006;color:#fcd34d}
    body.dark-mode .tg-ev-badge.avail{background:#052e16;color:#4ade80}
    body.dark-mode .tg-ev-badge.unavail{background:#450a0a;color:#fca5a5}
    body.dark-mode .tg-ev-filter button{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-ev-filter button.active{background:#27ae60;color:#fff;border-color:#27ae60}
    body.dark-mode .tg-ev-seo{background:#1f2937;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-ev-seo h3{color:#4ade80}
    body.dark-mode .tg-ev-seo h4{color:#e4e4e7}
    body.dark-mode .tg-ev-msg{color:#71717a}
    body.dark-mode .tg-ev-loading .spinner{border-color:#374151;border-top-color:#4ade80}
    </style>

    <div class="tg-ev">
        <div class="tg-ev-hero">
            <h2>전기차 충전소 찾기</h2>
            <p>전국 전기차 충전소 위치와 충전기 정보를 확인하세요</p>
            <div class="tg-ev-controls">
                <select id="tg-ev-sido">
                    <option value="">시/도 선택</option>
                    <?php foreach ( $sido_codes as $code => $name ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="tg-ev-divider">또는</span>
                <input type="text" id="tg-ev-keyword" placeholder="충전소명/주소 검색" maxlength="50">
                <button id="tg-ev-search" type="button">검색</button>
            </div>
        </div>

        <div class="tg-ev-loading" id="tg-ev-loading">
            <div class="spinner"></div>
            <p>충전소 정보를 검색하고 있습니다...</p>
        </div>

        <div id="tg-ev-results"></div>

        <div class="tg-ev-seo">
            <h3>전기차 충전 완전 가이드</h3>
            <p>전기차 보급이 급격히 증가하면서 충전 인프라도 빠르게 확충되고 있습니다. 2024년 기준 전국에 약 20만 개 이상의 충전기가 설치되어 있으며, 환경부, 한국전력, 민간 사업자 등이 다양한 충전 네트워크를 운영하고 있습니다. 이 서비스에서는 전국 주요 전기차 충전소의 위치, 충전기 유형, 충전 속도 정보를 간편하게 확인할 수 있습니다.</p>

            <h4>급속 충전 vs 완속 충전</h4>
            <p>급속 충전(50kW 이상)은 30~60분이면 80%까지 충전할 수 있어 장거리 이동 시 유용합니다. 100kW, 200kW급 초급속 충전기도 늘어나는 추세입니다. 완속 충전(7kW)은 6~8시간이 소요되지만, 전기 요금이 저렴하여 집이나 직장에서 야간 충전에 적합합니다.</p>

            <h4>충전 요금 비교</h4>
            <ul>
                <li><strong>환경부 충전소</strong>: 급속 347.2원/kWh, 완속 292.9원/kWh (2024년 기준, 회원가)</li>
                <li><strong>한국전력</strong>: 급속 309.1원/kWh, 완속 253.1원/kWh</li>
                <li><strong>테슬라 슈퍼차저</strong>: 약 320~400원/kWh (차량/시간대별 상이)</li>
                <li><strong>아파트/개인 충전</strong>: 주택용 전기요금 적용 시 약 100~200원/kWh</li>
            </ul>

            <h4>충전 시간 계산</h4>
            <p>충전 시간은 배터리 용량(kWh) / 충전기 출력(kW)으로 대략 계산할 수 있습니다. 예를 들어 64kWh 배터리를 50kW 급속 충전기로 충전하면 약 64/50 = 1시간 17분(80%까지)이 소요됩니다. 실제로는 배터리 온도, 잔량 등에 따라 달라질 수 있습니다.</p>

            <h4>충전소 에티켓</h4>
            <ul>
                <li>충전이 완료되면 즉시 차량을 이동해 다른 이용자에게 양보하세요.</li>
                <li>충전기 커넥터는 사용 후 거치대에 정리해주세요.</li>
                <li>급속 충전은 80%까지만 하고, 100% 충전은 완속 충전기를 이용하세요.</li>
                <li>내연기관 차량은 충전소 자리에 주차하지 않도록 합니다.</li>
            </ul>

            <h4>주요 충전 네트워크</h4>
            <p>환경부 공공충전 인프라가 가장 넓게 분포해 있으며, 한국전력(차지비), 현대차(E-pit), 테슬라(슈퍼차저), SK시그넷, 대영채비 등 민간 사업자도 충전 인프라를 적극 확대하고 있습니다. 최근에는 CCS(DC콤보) 규격이 표준으로 자리잡아, 대부분의 신규 충전소에서 이 규격을 지원합니다.</p>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl='<?php echo esc_js( admin_url("admin-ajax.php") ); ?>';
        var nonce='<?php echo esc_js( $nonce ); ?>';
        var selSido=document.getElementById('tg-ev-sido');
        var inpKeyword=document.getElementById('tg-ev-keyword');
        var btnSearch=document.getElementById('tg-ev-search');
        var loading=document.getElementById('tg-ev-loading');
        var resultsDiv=document.getElementById('tg-ev-results');
        var allItems=[];
        var currentFilter='all';

        btnSearch.addEventListener('click',doSearch);
        inpKeyword.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch();});

        function doSearch(){
            var zcode=selSido.value;
            var keyword=inpKeyword.value.trim();
            if(!zcode&&!keyword){alert('지역을 선택하거나 검색어를 입력해주세요.');return;}
            loading.style.display='block';
            resultsDiv.innerHTML='';
            btnSearch.disabled=true;
            var fd=new FormData();
            fd.append('action','nalkkul_ev_search');
            fd.append('nonce',nonce);
            fd.append('zcode',zcode);
            fd.append('keyword',keyword);
            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-ev-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-ev-msg">'+(res.data.message||'검색 결과가 없습니다.')+'</div>';
                    return;
                }
                allItems=res.data.items;
                currentFilter='all';
                renderAll();
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-ev-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderAll(){
            var filtered=allItems;
            if(currentFilter==='fast')filtered=allItems.filter(function(i){return i.speed==='급속';});
            else if(currentFilter==='slow')filtered=allItems.filter(function(i){return i.speed==='완속';});

            var html='<div class="tg-ev-count">총 <strong>'+allItems.length+'</strong>개의 충전소를 찾았습니다.</div>';
            html+='<div class="tg-ev-filter">';
            html+=filterBtn('all','전체');
            html+=filterBtn('fast','급속 (50kW+)');
            html+=filterBtn('slow','완속 (7kW)');
            html+='</div>';
            html+='<div class="tg-ev-grid">';
            for(var i=0;i<filtered.length;i++){
                var it=filtered[i];
                var speedBadge=it.speed==='급속'?'<span class="tg-ev-badge fast">급속</span>':'<span class="tg-ev-badge slow">완속</span>';
                var availBadge=it.available?'<span class="tg-ev-badge avail">이용가능</span>':'<span class="tg-ev-badge unavail">이용불가</span>';
                var types=(it.charger_type||'').split('+');
                html+='<div class="tg-ev-card">';
                html+='<div class="tg-ev-card-head"><span class="tg-ev-card-name">'+esc(it.name)+'</span>'+speedBadge+'</div>';
                html+='<div class="tg-ev-card-addr">'+esc(it.address)+'</div>';
                html+='<div class="tg-ev-card-types">';
                for(var j=0;j<types.length;j++){
                    if(types[j].trim())html+='<span class="tg-ev-type-badge">'+esc(types[j].trim())+'</span>';
                }
                html+='</div>';
                html+='<div class="tg-ev-card-output"><span class="tg-ev-card-output-val">'+esc(it.output)+'</span><span class="tg-ev-card-output-unit">kW</span></div> '+availBadge;
                html+='<dl class="tg-ev-card-info">';
                if(it.operator)html+='<dt>운영기관</dt><dd>'+esc(it.operator)+'</dd>';
                if(it.hours)html+='<dt>이용시간</dt><dd>'+esc(it.hours)+'</dd>';
                html+='</dl>';
                html+='</div>';
            }
            html+='</div>';
            resultsDiv.innerHTML=html;

            // Bind filter
            var fbtns=resultsDiv.querySelectorAll('.tg-ev-filter button');
            for(var i=0;i<fbtns.length;i++){
                fbtns[i].addEventListener('click',function(){
                    currentFilter=this.getAttribute('data-filter');
                    renderAll();
                });
            }
        }

        function filterBtn(key,label){
            var cls=currentFilter===key?' active':'';
            return '<button data-filter="'+key+'" class="'+cls+'">'+label+'</button>';
        }

        function esc(s){if(!s)return'';var d=document.createElement('div');d.appendChild(document.createTextNode(String(s)));return d.innerHTML;}
    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  7. 페이지 자동 생성 & 메뉴 등록
 * ────────────────────────────────────────────── */
function nalkkul_ev_setup_page() {
    if ( get_option( 'nalkkul_ev_page_created' ) ) {
        return;
    }

    $existing = get_page_by_path( 'ev-charger' );
    if ( $existing ) {
        update_option( 'nalkkul_ev_page_created', true );
        return;
    }

    $page_id = wp_insert_post( array(
        'post_title'   => '전기차 충전소',
        'post_name'    => 'ev-charger',
        'post_content' => '[nalkkul_evcharger]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );

    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_ev_page_created', true );

        $locations = get_nav_menu_locations();
        $menu_id = $locations['primary'] ?? 0;
        if ( ! $menu_id ) {
            $menu_obj = wp_get_nav_menu_object( urldecode( '%eb%a9%94%ec%9d%b8-%eb%a9%94%eb%89%b4' ) );
            if ( $menu_obj ) $menu_id = $menu_obj->term_id;
        }
        if ( $menu_id ) {
            $menu_items = wp_get_nav_menu_items( $menu_id );
            $parent_id = 0;
            if ( $menu_items ) {
                foreach ( $menu_items as $item ) {
                    if ( $item->title === '도구' ) { $parent_id = $item->ID; break; }
                }
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => '전기차 충전소',
                'menu-item-url'       => home_url( '/ev-charger/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_ev_setup_page' );
