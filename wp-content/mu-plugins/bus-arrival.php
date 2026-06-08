<?php
/**
 * Plugin Name: Thisgun Bus Arrival
 * Description: 버스 도착정보 조회 (국토교통부 API)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  City codes for bus API
 * ────────────────────────────────────────────── */
function nalkkul_bus_city_codes() {
    return array(
        '서울'   => 11,
        '부산'   => 21,
        '대구'   => 22,
        '인천'   => 23,
        '광주'   => 24,
        '대전'   => 25,
        '울산'   => 26,
        '세종'   => 12,
        '경기'   => 31,
        '강원'   => 32,
        '충북'   => 33,
        '충남'   => 34,
        '전북'   => 35,
        '전남'   => 36,
        '경북'   => 37,
        '경남'   => 38,
        '제주'   => 39,
    );
}

/* ──────────────────────────────────────────────
 *  AJAX: Search bus stops by name
 * ────────────────────────────────────────────── */
function nalkkul_bus_ajax_search_stops() {
    check_ajax_referer( 'nalkkul_bus_nonce', 'nonce' );

    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $city_name = sanitize_text_field( $_POST['city'] ?? '' );
    $stop_name = sanitize_text_field( $_POST['stop_name'] ?? '' );

    if ( empty( $city_name ) || empty( $stop_name ) ) {
        wp_send_json_error( array( 'message' => '도시와 정류장명을 입력해주세요.' ) );
    }

    $city_codes = nalkkul_bus_city_codes();
    if ( ! isset( $city_codes[ $city_name ] ) ) {
        wp_send_json_error( array( 'message' => '유효하지 않은 도시입니다.' ) );
    }

    $city_code = $city_codes[ $city_name ];

    // Cache key
    $cache_key = 'nalkkul_bus_stops_' . md5( $city_code . '_' . $stop_name );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    $params = array(
        'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
        'cityCode'   => $city_code,
        'nodeNm'     => $stop_name,
        'numOfRows'  => 30,
        'pageNo'     => 1,
        '_type'      => 'json',
    );

    $url = 'http://apis.data.go.kr/1613000/BusSttnInfoInqireService/getSttnNoList?';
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
        wp_send_json_error( array( 'message' => 'API 연결에 실패했습니다: ' . $response->get_error_message() ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    $stops = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $raw = $body['response']['body']['items']['item'];
        // Single item comes as object
        if ( isset( $raw['nodeid'] ) || isset( $raw['nodeId'] ) ) {
            $raw = array( $raw );
        }
        foreach ( $raw as $item ) {
            $stops[] = array(
                'nodeId'   => $item['nodeid'] ?? $item['nodeId'] ?? '',
                'nodeName' => $item['nodenm'] ?? $item['nodeNm'] ?? '',
                'nodeNo'   => $item['nodeno'] ?? $item['nodeNo'] ?? '',
            );
        }
    }

    $result = array(
        'stops'   => $stops,
        'message' => empty( $stops ) ? '검색 결과가 없습니다.' : '',
    );

    if ( ! empty( $stops ) ) {
        set_transient( $cache_key, $result, 3600 );
    }

    wp_send_json_success( $result );
}
add_action( 'wp_ajax_nalkkul_bus_search_stops', 'nalkkul_bus_ajax_search_stops' );
add_action( 'wp_ajax_nopriv_nalkkul_bus_search_stops', 'nalkkul_bus_ajax_search_stops' );

/* ──────────────────────────────────────────────
 *  AJAX: Get arrival info for a bus stop
 * ────────────────────────────────────────────── */
function nalkkul_bus_ajax_arrival() {
    check_ajax_referer( 'nalkkul_bus_nonce', 'nonce' );

    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $city_name = sanitize_text_field( $_POST['city'] ?? '' );
    $node_id   = sanitize_text_field( $_POST['node_id'] ?? '' );

    if ( empty( $city_name ) || empty( $node_id ) ) {
        wp_send_json_error( array( 'message' => '필수 정보가 누락되었습니다.' ) );
    }

    $city_codes = nalkkul_bus_city_codes();
    if ( ! isset( $city_codes[ $city_name ] ) ) {
        wp_send_json_error( array( 'message' => '유효하지 않은 도시입니다.' ) );
    }

    $city_code = $city_codes[ $city_name ];

    $params = array(
        'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
        'cityCode'   => $city_code,
        'nodeId'     => $node_id,
        'numOfRows'  => 30,
        'pageNo'     => 1,
        '_type'      => 'json',
    );

    $url = 'http://apis.data.go.kr/1613000/ArvlInfoInqireService/getSttnAcctoArvlPrearngeInfoList?';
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
        wp_send_json_error( array( 'message' => 'API 연결에 실패했습니다: ' . $response->get_error_message() ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    $arrivals = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $raw = $body['response']['body']['items']['item'];
        if ( isset( $raw['routeno'] ) || isset( $raw['routeNo'] ) ) {
            $raw = array( $raw );
        }
        foreach ( $raw as $item ) {
            $arr_time = $item['arrtime'] ?? $item['arrTime'] ?? 0;
            $arr_prev = $item['arrprevstationcnt'] ?? $item['arrPrevStationCnt'] ?? 0;
            $route_no = $item['routeno'] ?? $item['routeNo'] ?? '';
            $route_tp = $item['routetp'] ?? $item['routeTp'] ?? '';
            $vehicle  = $item['vehicletp'] ?? $item['vehicleTp'] ?? '';

            // Format arrival time
            $arr_sec = intval( $arr_time );
            if ( $arr_sec > 0 ) {
                $min = floor( $arr_sec / 60 );
                $sec = $arr_sec % 60;
                $time_str = $min > 0 ? $min . '분' : '';
                if ( $sec > 0 && $min < 10 ) {
                    $time_str .= $sec . '초';
                }
                if ( empty( $time_str ) ) {
                    $time_str = '곧 도착';
                }
            } else {
                $time_str = '정보없음';
            }

            $arrivals[] = array(
                'routeNo'     => $route_no,
                'routeType'   => $route_tp,
                'arrivalTime' => $time_str,
                'arrivalSec'  => $arr_sec,
                'prevStops'   => intval( $arr_prev ),
                'vehicle'     => $vehicle,
            );
        }

        // Sort by arrival time
        usort( $arrivals, function( $a, $b ) {
            return $a['arrivalSec'] - $b['arrivalSec'];
        } );
    }

    wp_send_json_success( array(
        'arrivals' => $arrivals,
        'message'  => empty( $arrivals ) ? '도착 예정 버스가 없습니다.' : '',
    ) );
}
add_action( 'wp_ajax_nalkkul_bus_arrival', 'nalkkul_bus_ajax_arrival' );
add_action( 'wp_ajax_nopriv_nalkkul_bus_arrival', 'nalkkul_bus_ajax_arrival' );

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_bus]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_bus', function () {
    $city_codes = nalkkul_bus_city_codes();
    $nonce = wp_create_nonce( 'nalkkul_bus_nonce' );

    ob_start();
    ?>
    <style>
    /* ── Bus Arrival ── */
    .tg-bus{max-width:800px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-bus *{box-sizing:border-box}
    .tg-bus-hero{background:linear-gradient(135deg,#0d6e3d 0%,#2196f3 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-bus-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-bus-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-bus-controls{display:flex;gap:10px;flex-wrap:wrap}
    .tg-bus-controls select,.tg-bus-controls input,.tg-bus-controls button{padding:10px 14px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-bus-controls select{background:rgba(255,255,255,.15);color:#fff;min-width:100px;cursor:pointer;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-bus-controls select option{color:#333;background:#fff}
    .tg-bus-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:140px;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-bus-controls input::placeholder{color:rgba(255,255,255,.5)}
    .tg-bus-controls button{background:#fff;color:#0d6e3d;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-bus-controls button:hover{background:#e8f5e9}
    .tg-bus-controls button:active{transform:scale(.97)}
    .tg-bus-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Stop selection */
    .tg-bus-stops{margin-bottom:20px}
    .tg-bus-stops-title{font-size:14px;font-weight:700;color:#333;margin-bottom:10px;display:flex;align-items:center;gap:8px}
    .tg-bus-stops-title .count{font-size:12px;font-weight:500;color:#888}
    .tg-bus-stop-list{display:flex;flex-direction:column;gap:6px}
    .tg-bus-stop-item{background:#fff;border:1px solid #e0e0e0;border-radius:12px;padding:14px 18px;cursor:pointer;transition:all .2s;display:flex;justify-content:space-between;align-items:center}
    .tg-bus-stop-item:hover{border-color:#2196f3;background:#e3f2fd}
    .tg-bus-stop-item.selected{border-color:#2196f3;background:#e3f2fd;box-shadow:0 0 0 2px rgba(33,150,243,.2)}
    .tg-bus-stop-name{font-size:15px;font-weight:600;color:#222}
    .tg-bus-stop-no{font-size:12px;color:#888;background:#f5f5f5;padding:3px 8px;border-radius:6px}

    /* Arrival info */
    .tg-bus-arrival{margin-top:8px}
    .tg-bus-arrival-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
    .tg-bus-arrival-title{font-size:16px;font-weight:700;color:#333}
    .tg-bus-arrival-refresh{font-size:12px;color:#2196f3;cursor:pointer;padding:4px 10px;border-radius:8px;border:1px solid #2196f3;background:transparent;transition:all .2s}
    .tg-bus-arrival-refresh:hover{background:#e3f2fd}
    .tg-bus-arrival-timer{font-size:11px;color:#999;margin-left:8px}
    .tg-bus-arrival-list{display:flex;flex-direction:column;gap:8px}
    .tg-bus-arrival-item{background:#fff;border-radius:12px;padding:16px 18px;box-shadow:0 1px 6px rgba(0,0,0,.05);border:1px solid #f0f0f0;display:flex;align-items:center;gap:14px;transition:box-shadow .2s}
    .tg-bus-arrival-item:hover{box-shadow:0 3px 12px rgba(0,0,0,.08)}
    .tg-bus-route-badge{min-width:70px;text-align:center;padding:8px 12px;border-radius:10px;font-size:16px;font-weight:800;color:#fff;background:#2196f3;flex-shrink:0}
    .tg-bus-route-badge.type-city{background:#2196f3}
    .tg-bus-route-badge.type-village{background:#4caf50}
    .tg-bus-route-badge.type-express{background:#f44336}
    .tg-bus-route-badge.type-intercity{background:#ff9800}
    .tg-bus-route-badge.type-airport{background:#9c27b0}
    .tg-bus-route-badge.type-general{background:#607d8b}
    .tg-bus-arrival-info{flex:1}
    .tg-bus-arrival-time{font-size:18px;font-weight:700;color:#d32f2f}
    .tg-bus-arrival-time.soon{color:#f44336;animation:tgBusPulse 1s infinite}
    .tg-bus-arrival-stops{font-size:13px;color:#888;margin-top:2px}
    @keyframes tgBusPulse{0%,100%{opacity:1}50%{opacity:.5}}

    /* States */
    .tg-bus-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-bus-msg.error{color:#d32f2f}
    .tg-bus-loading{display:none;text-align:center;padding:40px 20px}
    .tg-bus-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#2196f3;border-radius:50%;animation:tgBusSpin .7s linear infinite}
    @keyframes tgBusSpin{to{transform:rotate(360deg)}}
    .tg-bus-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Responsive */
    @media(max-width:600px){
        .tg-bus-hero{padding:24px 18px}
        .tg-bus-hero h2{font-size:20px}
        .tg-bus-controls{flex-direction:column}
        .tg-bus-controls select,.tg-bus-controls input,.tg-bus-controls button{width:100%}
        .tg-bus-arrival-item{flex-direction:column;align-items:flex-start;gap:10px}
        .tg-bus-route-badge{min-width:auto;align-self:flex-start}
    }

    /* Dark mode */
    body.dark-mode .tg-bus-hero{background:linear-gradient(135deg,#064e24 0%,#0d47a1 100%)}
    body.dark-mode .tg-bus-stops-title{color:#e4e4e7}
    body.dark-mode .tg-bus-stops-title .count{color:#71717a}
    body.dark-mode .tg-bus-stop-item{background:#1f2937;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-bus-stop-item:hover{border-color:#2196f3;background:#1e3a5f}
    body.dark-mode .tg-bus-stop-item.selected{border-color:#2196f3;background:#1e3a5f}
    body.dark-mode .tg-bus-stop-name{color:#e4e4e7}
    body.dark-mode .tg-bus-stop-no{background:#374151;color:#a1a1aa}
    body.dark-mode .tg-bus-arrival-header .tg-bus-arrival-title{color:#e4e4e7}
    body.dark-mode .tg-bus-arrival-item{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-bus-arrival-item:hover{box-shadow:0 3px 12px rgba(0,0,0,.3)}
    body.dark-mode .tg-bus-arrival-stops{color:#71717a}
    body.dark-mode .tg-bus-msg{color:#71717a}
    body.dark-mode .tg-bus-loading .spinner{border-color:#374151;border-top-color:#2196f3}
    body.dark-mode .tg-bus-loading p{color:#71717a}
    </style>

    <div class="tg-bus">
        <!-- Hero -->
        <div class="tg-bus-hero">
            <h2>버스 도착정보</h2>
            <p>전국 버스 정류장 실시간 도착정보 조회</p>
            <div class="tg-bus-controls">
                <select id="tg-bus-city">
                    <option value="">도시 선택</option>
                    <?php foreach ( $city_codes as $name => $code ) : ?>
                    <option value="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="tg-bus-stop-name" placeholder="정류장명 입력" />
                <button id="tg-bus-search" type="button">정류장 검색</button>
            </div>
        </div>

        <!-- Loading -->
        <div class="tg-bus-loading" id="tg-bus-loading">
            <div class="spinner"></div>
            <p>검색 중...</p>
        </div>

        <!-- Results container -->
        <div id="tg-bus-results"></div>
    </div>

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
        var nonce   = '<?php echo esc_js( $nonce ); ?>';

        var selCity     = document.getElementById('tg-bus-city');
        var inputStop   = document.getElementById('tg-bus-stop-name');
        var btnSearch   = document.getElementById('tg-bus-search');
        var loading     = document.getElementById('tg-bus-loading');
        var resultsDiv  = document.getElementById('tg-bus-results');

        var refreshTimer = null;
        var countdownTimer = null;
        var currentCity = '';
        var currentNodeId = '';

        /* Search stops */
        btnSearch.addEventListener('click', doSearchStops);
        inputStop.addEventListener('keypress', function(e){
            if(e.key==='Enter') doSearchStops();
        });

        function doSearchStops(){
            var city = selCity.value;
            var name = inputStop.value.trim();
            if(!city){ alert('도시를 선택해주세요.'); return; }
            if(!name){ alert('정류장명을 입력해주세요.'); return; }

            clearTimers();
            loading.style.display = 'block';
            resultsDiv.innerHTML  = '';
            btnSearch.disabled    = true;

            var fd = new FormData();
            fd.append('action','nalkkul_bus_search_stops');
            fd.append('nonce', nonce);
            fd.append('city', city);
            fd.append('stop_name', name);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-bus-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                var data = res.data;
                if(!data.stops||data.stops.length===0){
                    resultsDiv.innerHTML='<div class="tg-bus-msg">'+(data.message||'검색 결과가 없습니다.')+'</div>';
                    return;
                }
                currentCity = city;
                renderStops(data.stops);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-bus-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderStops(stops){
            var html = '<div class="tg-bus-stops">';
            html += '<div class="tg-bus-stops-title">정류장 선택 <span class="count">'+stops.length+'건</span></div>';
            html += '<div class="tg-bus-stop-list">';
            for(var i=0;i<stops.length;i++){
                var s = stops[i];
                html += '<div class="tg-bus-stop-item" data-node-id="'+escAttr(s.nodeId)+'" data-node-name="'+escAttr(s.nodeName)+'">';
                html += '<span class="tg-bus-stop-name">'+escHtml(s.nodeName)+'</span>';
                if(s.nodeNo){
                    html += '<span class="tg-bus-stop-no">'+escHtml(String(s.nodeNo))+'</span>';
                }
                html += '</div>';
            }
            html += '</div></div>';
            html += '<div id="tg-bus-arrival-area"></div>';
            resultsDiv.innerHTML = html;

            /* Bind click on stops */
            resultsDiv.querySelectorAll('.tg-bus-stop-item').forEach(function(el){
                el.addEventListener('click', function(){
                    resultsDiv.querySelectorAll('.tg-bus-stop-item').forEach(function(e){e.classList.remove('selected');});
                    this.classList.add('selected');
                    var nodeId = this.getAttribute('data-node-id');
                    var nodeName = this.getAttribute('data-node-name');
                    currentNodeId = nodeId;
                    loadArrival(nodeId, nodeName);
                });
            });
        }

        function loadArrival(nodeId, nodeName){
            clearTimers();
            var arrArea = document.getElementById('tg-bus-arrival-area');
            if(!arrArea) return;
            arrArea.innerHTML = '<div class="tg-bus-loading" style="display:block"><div class="spinner"></div><p>도착정보를 불러오는 중...</p></div>';

            var fd = new FormData();
            fd.append('action','nalkkul_bus_arrival');
            fd.append('nonce', nonce);
            fd.append('city', currentCity);
            fd.append('node_id', nodeId);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                if(!res.success){
                    arrArea.innerHTML='<div class="tg-bus-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                renderArrival(res.data, nodeName, nodeId);
                /* Auto-refresh every 30s */
                startAutoRefresh(nodeId, nodeName);
            })
            .catch(function(){
                arrArea.innerHTML='<div class="tg-bus-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderArrival(data, nodeName, nodeId){
            var arrArea = document.getElementById('tg-bus-arrival-area');
            if(!arrArea) return;

            var html = '<div class="tg-bus-arrival">';
            html += '<div class="tg-bus-arrival-header">';
            html += '<span class="tg-bus-arrival-title">'+escHtml(nodeName)+' 도착정보</span>';
            html += '<span><button class="tg-bus-arrival-refresh" id="tg-bus-refresh-btn" type="button">새로고침</button>';
            html += '<span class="tg-bus-arrival-timer" id="tg-bus-countdown">30초 후 자동 갱신</span></span>';
            html += '</div>';

            if(!data.arrivals||data.arrivals.length===0){
                html += '<div class="tg-bus-msg">'+(data.message||'도착 예정 버스가 없습니다.')+'</div>';
            } else {
                html += '<div class="tg-bus-arrival-list">';
                for(var i=0;i<data.arrivals.length;i++){
                    var a = data.arrivals[i];
                    var badgeClass = getRouteTypeClass(a.routeType);
                    var timeClass = a.arrivalSec > 0 && a.arrivalSec <= 180 ? ' soon' : '';
                    html += '<div class="tg-bus-arrival-item">';
                    html += '<div class="tg-bus-route-badge '+badgeClass+'">'+escHtml(String(a.routeNo))+'</div>';
                    html += '<div class="tg-bus-arrival-info">';
                    html += '<div class="tg-bus-arrival-time'+timeClass+'">'+escHtml(a.arrivalTime)+'</div>';
                    if(a.prevStops > 0){
                        html += '<div class="tg-bus-arrival-stops">'+a.prevStops+'개 정류장 전</div>';
                    }
                    html += '</div>';
                    html += '</div>';
                }
                html += '</div>';
            }
            html += '</div>';
            arrArea.innerHTML = html;

            /* Bind refresh button */
            var refreshBtn = document.getElementById('tg-bus-refresh-btn');
            if(refreshBtn){
                refreshBtn.addEventListener('click', function(){
                    loadArrival(nodeId, nodeName);
                });
            }
        }

        function getRouteTypeClass(type){
            if(!type) return 'type-general';
            var t = String(type).toLowerCase();
            if(t.indexOf('city')>=0 || t.indexOf('시내')>=0 || t==='11' || t==='12') return 'type-city';
            if(t.indexOf('village')>=0 || t.indexOf('마을')>=0 || t==='13') return 'type-village';
            if(t.indexOf('express')>=0 || t.indexOf('급행')>=0 || t.indexOf('광역')>=0 || t==='14') return 'type-express';
            if(t.indexOf('inter')>=0 || t.indexOf('시외')>=0 || t==='15') return 'type-intercity';
            if(t.indexOf('airport')>=0 || t.indexOf('공항')>=0 || t==='16') return 'type-airport';
            return 'type-general';
        }

        function startAutoRefresh(nodeId, nodeName){
            var seconds = 30;
            countdownTimer = setInterval(function(){
                seconds--;
                var el = document.getElementById('tg-bus-countdown');
                if(el){
                    el.textContent = seconds + '초 후 자동 갱신';
                }
                if(seconds <= 0){
                    clearInterval(countdownTimer);
                }
            }, 1000);

            refreshTimer = setTimeout(function(){
                if(currentNodeId === nodeId){
                    loadArrival(nodeId, nodeName);
                }
            }, 30000);
        }

        function clearTimers(){
            if(refreshTimer){ clearTimeout(refreshTimer); refreshTimer=null; }
            if(countdownTimer){ clearInterval(countdownTimer); countdownTimer=null; }
        }

        function escHtml(s){
            if(!s)return'';
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s));
            return d.innerHTML;
        }
        function escAttr(s){
            return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }
    })();
    </script>
    <?php
    return ob_get_clean();
} );
