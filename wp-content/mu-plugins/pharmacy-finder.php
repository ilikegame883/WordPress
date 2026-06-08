<?php
/**
 * Plugin Name: Thisgun Pharmacy Finder
 * Description: 약국 찾기 (건강보험심사평가원 API)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  City / District data
 * ────────────────────────────────────────────── */
function nalkkul_pharm_cities() {
    return array(
        '서울특별시' => array('강남구','강동구','강북구','강서구','관악구','광진구','구로구','금천구','노원구','도봉구','동대문구','동작구','마포구','서대문구','서초구','성동구','성북구','송파구','양천구','영등포구','용산구','은평구','종로구','중구','중랑구'),
        '부산광역시' => array('강서구','금정구','기장군','남구','동구','동래구','부산진구','북구','사상구','사하구','서구','수영구','연제구','영도구','중구','해운대구'),
        '경기도' => array('수원시','성남시','고양시','용인시','부천시','안산시','안양시','남양주시','화성시','평택시'),
    );
}

/* ──────────────────────────────────────────────
 *  시도코드 매핑
 * ────────────────────────────────────────────── */
function nalkkul_pharm_sido_codes() {
    return array(
        '서울특별시' => '110000',
        '부산광역시' => '210000',
        '경기도'     => '310000',
    );
}

/* ──────────────────────────────────────────────
 *  시군구코드 매핑
 * ────────────────────────────────────────────── */
function nalkkul_pharm_sggu_codes() {
    return array(
        '서울특별시' => array(
            '강남구'=>'110001','강동구'=>'110002','강북구'=>'110003','강서구'=>'110004',
            '관악구'=>'110005','광진구'=>'110006','구로구'=>'110007','금천구'=>'110008',
            '노원구'=>'110009','도봉구'=>'110010','동대문구'=>'110011','동작구'=>'110012',
            '마포구'=>'110013','서대문구'=>'110014','서초구'=>'110015','성동구'=>'110016',
            '성북구'=>'110017','송파구'=>'110018','양천구'=>'110019','영등포구'=>'110020',
            '용산구'=>'110021','은평구'=>'110022','종로구'=>'110023','중구'=>'110024','중랑구'=>'110025',
        ),
        '부산광역시' => array(
            '강서구'=>'210001','금정구'=>'210002','기장군'=>'210003','남구'=>'210004',
            '동구'=>'210005','동래구'=>'210006','부산진구'=>'210007','북구'=>'210008',
            '사상구'=>'210009','사하구'=>'210010','서구'=>'210011','수영구'=>'210012',
            '연제구'=>'210013','영도구'=>'210014','중구'=>'210015','해운대구'=>'210016',
        ),
        '경기도' => array(
            '수원시'=>'310001','성남시'=>'310002','고양시'=>'310003','용인시'=>'310004',
            '부천시'=>'310005','안산시'=>'310006','안양시'=>'310007','남양주시'=>'310008',
            '화성시'=>'310009','평택시'=>'310010',
        ),
    );
}

/* ──────────────────────────────────────────────
 *  Fetch pharmacy data from API
 * ────────────────────────────────────────────── */
function nalkkul_pharm_fetch( $city, $district, $name = '' ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', 'API 키가 설정되지 않았습니다.' );
    }

    $cities = nalkkul_pharm_cities();
    if ( ! isset( $cities[ $city ] ) ) {
        return new WP_Error( 'bad_city', '유효하지 않은 시/도입니다.' );
    }
    if ( ! empty( $district ) && ! in_array( $district, $cities[ $city ], true ) ) {
        return new WP_Error( 'bad_district', '유효하지 않은 시/군/구입니다.' );
    }

    // Build cache key
    $cache_parts = array( $city, $district );
    if ( ! empty( $name ) ) {
        $cache_parts[] = $name;
    }
    $cache_key = 'nalkkul_pharm_' . md5( implode( '_', $cache_parts ) );

    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    // 시도/시군구 코드 매핑
    $sido_codes = nalkkul_pharm_sido_codes();
    $sggu_codes = nalkkul_pharm_sggu_codes();

    $sido_cd = $sido_codes[ $city ] ?? '';
    $sggu_cd = '';
    if ( ! empty( $district ) && isset( $sggu_codes[ $city ][ $district ] ) ) {
        $sggu_cd = $sggu_codes[ $city ][ $district ];
    }

    if ( empty( $sido_cd ) ) {
        return new WP_Error( 'no_code', '시도 코드를 찾을 수 없습니다.' );
    }

    $params = array(
        'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
        'sidoCd'     => $sido_cd,
        'pageNo'     => '1',
        'numOfRows'  => '20',
        '_type'      => 'json',
    );
    if ( ! empty( $sggu_cd ) ) {
        $params['sgguCd'] = $sggu_cd;
    }

    // Build URL manually to control encoding
    $url = 'http://apis.data.go.kr/B551182/pharmacyInfoService/getParmacyBasisList?';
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
        return new WP_Error( 'api_fail', 'API 연결에 실패했습니다: ' . $response->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        return new WP_Error( 'api_fail', 'API 응답 오류 (HTTP ' . $code . ')' );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( empty( $body ) ) {
        // Might be XML error response, try alternate endpoint
        return nalkkul_pharm_fetch_alt( $city, $district, $name, $cache_key );
    }

    // Check response structure
    $items = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $raw = $body['response']['body']['items']['item'];
        // Single item comes as object, multiple as array
        if ( isset( $raw['yadmNm'] ) || isset( $raw['dutyName'] ) ) {
            $raw = array( $raw );
        }
        foreach ( $raw as $item ) {
            $items[] = nalkkul_pharm_parse_item( $item );
        }
    }

    // 이름으로 필터링 (API에서 이름 검색 미지원)
    if ( ! empty( $name ) && ! empty( $items ) ) {
        $items = array_values( array_filter( $items, function( $i ) use ( $name ) {
            return mb_strpos( $i['name'], $name ) !== false;
        } ) );
    }

    if ( ! empty( $items ) ) {
        $ttl = defined('NALKKUL_CACHE_PHARMACY') ? NALKKUL_CACHE_PHARMACY : 3600; set_transient( $cache_key, $items, $ttl );
    }

    return $items;
}

/* ──────────────────────────────────────────────
 *  Alternate endpoint (getParmacyListInfoInqire)
 * ────────────────────────────────────────────── */
function nalkkul_pharm_fetch_alt( $city, $district, $name, $cache_key ) {
    $params = array(
        'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
        'Q0'         => $city,
        'Q1'         => $district,
        'QT'         => '1',
        'ORD'        => 'NAME',
        'pageNo'     => '1',
        'numOfRows'  => '20',
        '_type'      => 'json',
    );
    if ( ! empty( $name ) ) {
        $params['QN'] = $name;
    }

    $url = 'http://apis.data.go.kr/B551182/pharmacyInfoService/getParmacyListInfoInqire?';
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
        return new WP_Error( 'api_fail', 'API 연결에 실패했습니다.' );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        return new WP_Error( 'api_fail', 'API 응답 오류 (HTTP ' . $code . ')' );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    $items = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $raw = $body['response']['body']['items']['item'];
        if ( isset( $raw['yadmNm'] ) || isset( $raw['dutyName'] ) ) {
            $raw = array( $raw );
        }
        foreach ( $raw as $item ) {
            $items[] = nalkkul_pharm_parse_item( $item );
        }
    }

    if ( ! empty( $items ) ) {
        $ttl = defined('NALKKUL_CACHE_PHARMACY') ? NALKKUL_CACHE_PHARMACY : 3600; set_transient( $cache_key, $items, $ttl );
    }

    return $items;
}

/* ──────────────────────────────────────────────
 *  Parse a single pharmacy item
 * ────────────────────────────────────────────── */
function nalkkul_pharm_parse_item( $item ) {
    $result = array(
        'name'    => $item['yadmNm'] ?? $item['dutyName'] ?? '',
        'address' => $item['addr'] ?? $item['dutyAddr'] ?? '',
        'phone'   => $item['telno'] ?? $item['dutyTel1'] ?? '',
    );

    // Parse business hours
    $days_map = array(
        1 => '월', 2 => '화', 3 => '수', 4 => '목',
        5 => '금', 6 => '토', 7 => '일', 8 => '공휴일',
    );

    $hours = array();
    foreach ( $days_map as $num => $day_name ) {
        $start = $item[ 'dutyTime' . $num . 's' ] ?? '';
        $end   = $item[ 'dutyTime' . $num . 'c' ] ?? '';
        if ( ! empty( $start ) && ! empty( $end ) ) {
            $start_fmt = nalkkul_pharm_format_time( $start );
            $end_fmt   = nalkkul_pharm_format_time( $end );
            $hours[]   = $day_name . ' ' . $start_fmt . '~' . $end_fmt;
        }
    }

    $result['hours'] = implode( ', ', $hours );

    return $result;
}

/* ──────────────────────────────────────────────
 *  Format time: "0900" → "09:00"
 * ────────────────────────────────────────────── */
function nalkkul_pharm_format_time( $t ) {
    $t = str_pad( (string) $t, 4, '0', STR_PAD_LEFT );
    return substr( $t, 0, 2 ) . ':' . substr( $t, 2, 2 );
}

/* ──────────────────────────────────────────────
 *  AJAX: get districts for selected city
 * ────────────────────────────────────────────── */
function nalkkul_pharm_ajax_districts() {
    check_ajax_referer( 'nalkkul_pharm_nonce', 'nonce' );

    $city   = sanitize_text_field( $_POST['city'] ?? '' );
    $cities = nalkkul_pharm_cities();

    if ( ! isset( $cities[ $city ] ) ) {
        wp_send_json_error( array( 'message' => '유효하지 않은 시/도입니다.' ) );
    }

    wp_send_json_success( array( 'districts' => $cities[ $city ] ) );
}
add_action( 'wp_ajax_nalkkul_pharm_districts', 'nalkkul_pharm_ajax_districts' );
add_action( 'wp_ajax_nopriv_nalkkul_pharm_districts', 'nalkkul_pharm_ajax_districts' );

/* ──────────────────────────────────────────────
 *  AJAX: search pharmacies
 * ────────────────────────────────────────────── */
function nalkkul_pharm_ajax_search() {
    check_ajax_referer( 'nalkkul_pharm_nonce', 'nonce' );

    $city     = sanitize_text_field( $_POST['city'] ?? '' );
    $district = sanitize_text_field( $_POST['district'] ?? '' );
    $name     = sanitize_text_field( $_POST['pharm_name'] ?? '' );

    $data = nalkkul_pharm_fetch( $city, $district, $name );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( array( 'message' => $data->get_error_message() ) );
    }

    if ( empty( $data ) ) {
        wp_send_json_success( array(
            'items'   => array(),
            'message' => '검색 결과가 없습니다.',
        ) );
    }

    wp_send_json_success( array( 'items' => $data ) );
}
add_action( 'wp_ajax_nalkkul_pharm_search', 'nalkkul_pharm_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_pharm_search', 'nalkkul_pharm_ajax_search' );

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_pharmacy]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_pharmacy', function () {
    $cities = nalkkul_pharm_cities();
    $nonce  = wp_create_nonce( 'nalkkul_pharm_nonce' );

    ob_start();
    ?>
    <style>
    /* ── Pharmacy Finder ── */
    .tg-ph{max-width:800px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-ph *{box-sizing:border-box}
    .tg-ph-hero{background:linear-gradient(135deg,#0d7c3d 0%,#16a34a 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-ph-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-ph-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-ph-controls{display:flex;gap:10px;flex-wrap:wrap}
    .tg-ph-controls select,.tg-ph-controls input,.tg-ph-controls button{padding:10px 14px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-ph-controls select{background:rgba(255,255,255,.15);color:#fff;min-width:130px;cursor:pointer;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);flex:1}
    .tg-ph-controls select option{color:#333;background:#fff}
    .tg-ph-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1.5;min-width:140px;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-ph-controls input::placeholder{color:rgba(255,255,255,.5)}
    .tg-ph-controls button{background:#fff;color:#0d7c3d;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-ph-controls button:hover{background:#e8fce8}
    .tg-ph-controls button:active{transform:scale(.97)}
    .tg-ph-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Results */
    .tg-ph-count{font-size:13px;color:#666;margin-bottom:12px;padding-left:4px}
    .tg-ph-list{display:flex;flex-direction:column;gap:12px}
    .tg-ph-card{background:#fff;border-radius:14px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;transition:box-shadow .2s,transform .15s}
    .tg-ph-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.1);transform:translateY(-1px)}
    .tg-ph-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px}
    .tg-ph-name{font-size:17px;font-weight:700;color:#111}
    .tg-ph-phone-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:10px;background:#16a34a;color:#fff;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap;transition:background .2s}
    .tg-ph-phone-btn:hover{background:#15803d;color:#fff;text-decoration:none}
    .tg-ph-phone-btn svg{width:16px;height:16px;fill:currentColor}
    .tg-ph-addr{font-size:13px;color:#555;margin-bottom:6px;line-height:1.5}
    .tg-ph-hours{font-size:12px;color:#888;line-height:1.6}
    .tg-ph-hours-label{font-weight:600;color:#666}

    /* State messages */
    .tg-ph-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-ph-msg.error{color:#d32f2f}
    .tg-ph-loading{display:none;text-align:center;padding:40px 20px}
    .tg-ph-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#16a34a;border-radius:50%;animation:tgPhSpin .7s linear infinite}
    @keyframes tgPhSpin{to{transform:rotate(360deg)}}
    .tg-ph-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Responsive */
    @media(max-width:600px){
        .tg-ph-hero{padding:24px 18px}
        .tg-ph-hero h2{font-size:20px}
        .tg-ph-controls{flex-direction:column}
        .tg-ph-controls select,.tg-ph-controls input,.tg-ph-controls button{width:100%}
        .tg-ph-card-top{flex-direction:column;gap:10px}
        .tg-ph-phone-btn{align-self:flex-start}
    }

    /* Dark mode */
    body.dark-mode .tg-ph-hero{background:linear-gradient(135deg,#064e24 0%,#0d7c3d 100%)}
    body.dark-mode .tg-ph-count{color:#71717a}
    body.dark-mode .tg-ph-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-ph-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.3)}
    body.dark-mode .tg-ph-name{color:#e4e4e7}
    body.dark-mode .tg-ph-addr{color:#a1a1aa}
    body.dark-mode .tg-ph-hours{color:#71717a}
    body.dark-mode .tg-ph-hours-label{color:#a1a1aa}
    body.dark-mode .tg-ph-msg{color:#71717a}
    body.dark-mode .tg-ph-loading .spinner{border-color:#374151;border-top-color:#16a34a}
    body.dark-mode .tg-ph-loading p{color:#71717a}
    </style>

    <div class="tg-ph">
        <!-- Hero -->
        <div class="tg-ph-hero">
            <h2>약국 찾기</h2>
            <p>건강보험심사평가원 약국 정보서비스</p>
            <div class="tg-ph-controls">
                <select id="tg-ph-city">
                    <option value="">시/도 선택</option>
                    <?php foreach ( $cities as $city_name => $districts ) : ?>
                    <option value="<?php echo esc_attr( $city_name ); ?>"><?php echo esc_html( $city_name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-ph-district" disabled>
                    <option value="">시/군/구 선택</option>
                </select>
                <input type="text" id="tg-ph-name" placeholder="약국명 (선택)" />
                <button id="tg-ph-search" type="button">검색</button>
            </div>
        </div>

        <!-- Loading -->
        <div class="tg-ph-loading" id="tg-ph-loading">
            <div class="spinner"></div>
            <p>약국을 검색하고 있습니다...</p>
        </div>

        <!-- Results -->
        <div id="tg-ph-results"></div>
    </div>

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
        var nonce   = '<?php echo esc_js( $nonce ); ?>';

        /* Built-in districts for instant dropdown (no extra AJAX needed) */
        var allDistricts = <?php echo wp_json_encode( $cities ); ?>;

        var selCity     = document.getElementById('tg-ph-city');
        var selDistrict = document.getElementById('tg-ph-district');
        var inputName   = document.getElementById('tg-ph-name');
        var btnSearch   = document.getElementById('tg-ph-search');
        var loading     = document.getElementById('tg-ph-loading');
        var resultsDiv  = document.getElementById('tg-ph-results');

        /* City change → populate districts */
        selCity.addEventListener('change', function(){
            var city = this.value;
            selDistrict.innerHTML = '<option value="">시/군/구 선택</option>';
            if(city && allDistricts[city]){
                var dists = allDistricts[city];
                for(var i=0;i<dists.length;i++){
                    var opt = document.createElement('option');
                    opt.value = dists[i];
                    opt.textContent = dists[i];
                    selDistrict.appendChild(opt);
                }
                selDistrict.disabled = false;
            } else {
                selDistrict.disabled = true;
            }
        });

        /* Search */
        btnSearch.addEventListener('click', doSearch);
        inputName.addEventListener('keypress', function(e){
            if(e.key==='Enter') doSearch();
        });

        function doSearch(){
            var city = selCity.value;
            var district = selDistrict.value;
            var name = inputName.value.trim();

            if(!city){
                alert('시/도를 선택해주세요.');
                return;
            }
            if(!district){
                alert('시/군/구를 선택해주세요.');
                return;
            }

            loading.style.display = 'block';
            resultsDiv.innerHTML  = '';
            btnSearch.disabled    = true;

            var fd = new FormData();
            fd.append('action','nalkkul_pharm_search');
            fd.append('nonce', nonce);
            fd.append('city', city);
            fd.append('district', district);
            if(name) fd.append('pharm_name', name);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-ph-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-ph-msg">'+(res.data.message||'검색 결과가 없습니다.')+'</div>';
                    return;
                }
                renderResults(res.data.items);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-ph-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderResults(items){
            var html = '<div class="tg-ph-count">검색 결과 <strong>'+items.length+'</strong>건</div>';
            html += '<div class="tg-ph-list">';
            for(var i=0;i<items.length;i++){
                var p = items[i];
                html += '<div class="tg-ph-card">';
                html += '<div class="tg-ph-card-top">';
                html += '<span class="tg-ph-name">'+escHtml(p.name)+'</span>';
                if(p.phone){
                    html += '<a href="tel:'+escAttr(p.phone)+'" class="tg-ph-phone-btn">';
                    html += '<svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z"/></svg>';
                    html += escHtml(p.phone);
                    html += '</a>';
                }
                html += '</div>';
                if(p.address){
                    html += '<div class="tg-ph-addr">'+escHtml(p.address)+'</div>';
                }
                if(p.hours){
                    html += '<div class="tg-ph-hours"><span class="tg-ph-hours-label">영업시간</span> '+escHtml(p.hours)+'</div>';
                }
                html += '</div>';
            }
            html += '</div>';
            resultsDiv.innerHTML = html;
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
