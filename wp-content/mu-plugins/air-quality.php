<?php
/**
 * Plugin Name: Thisgun Air Quality (미세먼지)
 * Description: 에어코리아 대기오염정보 실시간 조회 (shortcode: [thisgun_airquality])
 * Author: ThisGun
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

function thisgun_aq_sido_list() {
    return array(
        '서울', '부산', '대구', '인천', '광주', '대전', '울산', '세종',
        '경기', '강원', '충북', '충남', '전북', '전남', '경북', '경남', '제주',
    );
}

function thisgun_aq_pm10_grade( $val ) {
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#999', 'bg' => '#f5f5f5', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 30 )  return array( 'label' => '좋음',     'color' => '#1976d2', 'bg' => '#e3f2fd', 'level' => 1 );
    if ( $v <= 80 )  return array( 'label' => '보통',     'color' => '#388e3c', 'bg' => '#e8f5e9', 'level' => 2 );
    if ( $v <= 150 ) return array( 'label' => '나쁨',     'color' => '#f57c00', 'bg' => '#fff3e0', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#d32f2f', 'bg' => '#fbe9e7', 'level' => 4 );
}

function thisgun_aq_pm25_grade( $val ) {
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#999', 'bg' => '#f5f5f5', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 15 )  return array( 'label' => '좋음',     'color' => '#1976d2', 'bg' => '#e3f2fd', 'level' => 1 );
    if ( $v <= 35 )  return array( 'label' => '보통',     'color' => '#388e3c', 'bg' => '#e8f5e9', 'level' => 2 );
    if ( $v <= 75 )  return array( 'label' => '나쁨',     'color' => '#f57c00', 'bg' => '#fff3e0', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#d32f2f', 'bg' => '#fbe9e7', 'level' => 4 );
}

function thisgun_aq_overall_grade( $pm10_level, $pm25_level ) {
    $max = max( $pm10_level, $pm25_level );
    $map = array(
        0 => array( 'label' => '정보없음', 'color' => '#999',    'bg' => '#f5f5f5' ),
        1 => array( 'label' => '좋음',     'color' => '#1976d2', 'bg' => '#e3f2fd' ),
        2 => array( 'label' => '보통',     'color' => '#388e3c', 'bg' => '#e8f5e9' ),
        3 => array( 'label' => '나쁨',     'color' => '#f57c00', 'bg' => '#fff3e0' ),
        4 => array( 'label' => '매우나쁨', 'color' => '#d32f2f', 'bg' => '#fbe9e7' ),
    );
    return isset( $map[ $max ] ) ? $map[ $max ] : $map[0];
}

/* ──────────────────────────────────────────────
 *  2. Fetch API data with caching
 * ────────────────────────────────────────────── */

function thisgun_aq_fetch_data( $sido = '서울' ) {
    if ( ! defined( 'THISGUN_DATA_GO_KR_KEY' ) || empty( THISGUN_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    $valid = thisgun_aq_sido_list();
    if ( ! in_array( $sido, $valid, true ) ) {
        $sido = '서울';
    }

    $cache_key = 'thisgun_aq_' . md5( $sido );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $url = 'http://apis.data.go.kr/B552584/ArpltnInforInqireSvc/getCtprvnRltmMesureDnsty'
         . '?serviceKey=' . rawurlencode( THISGUN_DATA_GO_KR_KEY )
         . '&returnType=json'
         . '&numOfRows=100'
         . '&pageNo=1'
         . '&sidoName=' . rawurlencode( $sido )
         . '&ver=1.0';

    $resp = wp_remote_get( $url, array( 'timeout' => 15 ) );

    if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) {
        $fallback = get_option( 'thisgun_aq_fallback_' . md5( $sido ) );
        if ( $fallback ) {
            return $fallback;
        }
        return new WP_Error( 'api_fail', '대기오염 정보를 불러올 수 없습니다.' );
    }

    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    $items = $body['response']['body']['items'] ?? array();

    if ( empty( $items ) ) {
        $fallback = get_option( 'thisgun_aq_fallback_' . md5( $sido ) );
        if ( $fallback ) {
            return $fallback;
        }
        return new WP_Error( 'no_data', '데이터가 없습니다.' );
    }

    // Parse stations
    $stations = array();
    $pm10_sum = 0;
    $pm25_sum = 0;
    $pm10_cnt = 0;
    $pm25_cnt = 0;

    foreach ( $items as $item ) {
        $pm10 = isset( $item['pm10Value'] ) && $item['pm10Value'] !== '-' && $item['pm10Value'] !== '' ? intval( $item['pm10Value'] ) : null;
        $pm25 = isset( $item['pm25Value'] ) && $item['pm25Value'] !== '-' && $item['pm25Value'] !== '' ? intval( $item['pm25Value'] ) : null;
        $o3   = isset( $item['o3Value'] )   && $item['o3Value']   !== '-' && $item['o3Value']   !== '' ? floatval( $item['o3Value'] ) : null;

        if ( $pm10 !== null ) { $pm10_sum += $pm10; $pm10_cnt++; }
        if ( $pm25 !== null ) { $pm25_sum += $pm25; $pm25_cnt++; }

        $stations[] = array(
            'name'       => $item['stationName'] ?? '',
            'pm10'       => $pm10,
            'pm25'       => $pm25,
            'o3'         => $o3,
            'pm10_grade' => thisgun_aq_pm10_grade( $pm10 ),
            'pm25_grade' => thisgun_aq_pm25_grade( $pm25 ),
            'dataTime'   => $item['dataTime'] ?? '',
        );
    }

    $avg_pm10 = $pm10_cnt > 0 ? round( $pm10_sum / $pm10_cnt ) : null;
    $avg_pm25 = $pm25_cnt > 0 ? round( $pm25_sum / $pm25_cnt ) : null;

    $data = array(
        'sido'       => $sido,
        'stations'   => $stations,
        'avg_pm10'   => $avg_pm10,
        'avg_pm25'   => $avg_pm25,
        'pm10_grade' => thisgun_aq_pm10_grade( $avg_pm10 ),
        'pm25_grade' => thisgun_aq_pm25_grade( $avg_pm25 ),
        'overall'    => thisgun_aq_overall_grade(
            thisgun_aq_pm10_grade( $avg_pm10 )['level'],
            thisgun_aq_pm25_grade( $avg_pm25 )['level']
        ),
        'dataTime'   => ! empty( $stations ) ? $stations[0]['dataTime'] : '',
        'count'      => count( $stations ),
    );

    $ttl = defined('THISGUN_CACHE_AIR') ? THISGUN_CACHE_AIR : 1800; set_transient( $cache_key, $data, $ttl );
    update_option( 'thisgun_aq_fallback_' . md5( $sido ), $data, false );

    return $data;
}

/* ──────────────────────────────────────────────
 *  3. AJAX handler for city change
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_thisgun_aq_fetch',        'thisgun_aq_ajax_handler' );
add_action( 'wp_ajax_nopriv_thisgun_aq_fetch',  'thisgun_aq_ajax_handler' );

function thisgun_aq_ajax_handler() {
    $sido = isset( $_GET['sido'] ) ? sanitize_text_field( wp_unslash( $_GET['sido'] ) ) : '서울';
    $data = thisgun_aq_fetch_data( $sido );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( $data->get_error_message() );
    }

    ob_start();
    thisgun_aq_render_content( $data );
    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html ) );
}

/* ──────────────────────────────────────────────
 *  4. Render helpers
 * ────────────────────────────────────────────── */

function thisgun_aq_render_content( $data ) {
    $overall = $data['overall'];
    ?>
    <!-- Hero -->
    <div class="taq-hero">
        <div class="taq-hero-circle" style="background:<?php echo esc_attr( $overall['bg'] ); ?>;border:3px solid <?php echo esc_attr( $overall['color'] ); ?>">
            <span class="taq-hero-grade" style="color:<?php echo esc_attr( $overall['color'] ); ?>"><?php echo esc_html( $overall['label'] ); ?></span>
        </div>
        <div class="taq-hero-info">
            <h2 class="taq-hero-city"><?php echo esc_html( $data['sido'] ); ?> 대기질</h2>
            <div class="taq-hero-summary">
                <span class="taq-badge" style="background:<?php echo esc_attr( $data['pm10_grade']['bg'] ); ?>;color:<?php echo esc_attr( $data['pm10_grade']['color'] ); ?>">
                    미세먼지 <?php echo $data['avg_pm10'] !== null ? esc_html( $data['avg_pm10'] ) . ' ㎍/㎥' : '정보없음'; ?>
                    <em>(<?php echo esc_html( $data['pm10_grade']['label'] ); ?>)</em>
                </span>
                <span class="taq-badge" style="background:<?php echo esc_attr( $data['pm25_grade']['bg'] ); ?>;color:<?php echo esc_attr( $data['pm25_grade']['color'] ); ?>">
                    초미세먼지 <?php echo $data['avg_pm25'] !== null ? esc_html( $data['avg_pm25'] ) . ' ㎍/㎥' : '정보없음'; ?>
                    <em>(<?php echo esc_html( $data['pm25_grade']['label'] ); ?>)</em>
                </span>
            </div>
            <p class="taq-hero-time">측정시간: <?php echo esc_html( $data['dataTime'] ); ?> | 측정소 <?php echo esc_html( $data['count'] ); ?>곳</p>
        </div>
    </div>

    <!-- Station Grid -->
    <div class="taq-grid">
        <?php foreach ( $data['stations'] as $st ) :
            $st_overall = thisgun_aq_overall_grade( $st['pm10_grade']['level'], $st['pm25_grade']['level'] );
        ?>
        <div class="taq-card" style="border-top:3px solid <?php echo esc_attr( $st_overall['color'] ); ?>">
            <div class="taq-card-header">
                <span class="taq-station-name"><?php echo esc_html( $st['name'] ); ?></span>
                <span class="taq-card-badge" style="background:<?php echo esc_attr( $st_overall['bg'] ); ?>;color:<?php echo esc_attr( $st_overall['color'] ); ?>">
                    <?php echo esc_html( $st_overall['label'] ); ?>
                </span>
            </div>
            <div class="taq-card-body">
                <!-- PM10 -->
                <div class="taq-metric">
                    <div class="taq-metric-label">미세먼지 (PM10)</div>
                    <div class="taq-metric-row">
                        <div class="taq-bar-wrap">
                            <div class="taq-bar" style="width:<?php echo $st['pm10'] !== null ? min( 100, intval( $st['pm10'] ) / 2 ) : 0; ?>%;background:<?php echo esc_attr( $st['pm10_grade']['color'] ); ?>"></div>
                        </div>
                        <span class="taq-metric-val" style="color:<?php echo esc_attr( $st['pm10_grade']['color'] ); ?>">
                            <?php echo $st['pm10'] !== null ? esc_html( $st['pm10'] ) : '-'; ?>
                        </span>
                    </div>
                    <div class="taq-metric-grade" style="color:<?php echo esc_attr( $st['pm10_grade']['color'] ); ?>">
                        <?php echo esc_html( $st['pm10_grade']['label'] ); ?>
                    </div>
                </div>
                <!-- PM2.5 -->
                <div class="taq-metric">
                    <div class="taq-metric-label">초미세먼지 (PM2.5)</div>
                    <div class="taq-metric-row">
                        <div class="taq-bar-wrap">
                            <div class="taq-bar" style="width:<?php echo $st['pm25'] !== null ? min( 100, intval( $st['pm25'] ) / 1.5 ) : 0; ?>%;background:<?php echo esc_attr( $st['pm25_grade']['color'] ); ?>"></div>
                        </div>
                        <span class="taq-metric-val" style="color:<?php echo esc_attr( $st['pm25_grade']['color'] ); ?>">
                            <?php echo $st['pm25'] !== null ? esc_html( $st['pm25'] ) : '-'; ?>
                        </span>
                    </div>
                    <div class="taq-metric-grade" style="color:<?php echo esc_attr( $st['pm25_grade']['color'] ); ?>">
                        <?php echo esc_html( $st['pm25_grade']['label'] ); ?>
                    </div>
                </div>
                <!-- O3 -->
                <div class="taq-metric">
                    <div class="taq-metric-label">오존 (O3)</div>
                    <div class="taq-metric-val-single"><?php echo $st['o3'] !== null ? esc_html( $st['o3'] ) . ' ppm' : '-'; ?></div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php
}

/* ──────────────────────────────────────────────
 *  5. CSS
 * ────────────────────────────────────────────── */

function thisgun_aq_styles() {
    ?>
    <style>
    /* Air Quality Page */
    .taq-wrap{max-width:1100px;margin:0 auto;padding:20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .taq-selector{margin-bottom:24px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
    .taq-selector label{font-size:15px;font-weight:600;color:#333}
    .taq-selector select{padding:8px 14px;border:1px solid #ddd;border-radius:8px;font-size:14px;background:#fff;color:#333;cursor:pointer;min-width:120px}
    .taq-selector select:focus{outline:none;border-color:#1976d2;box-shadow:0 0 0 2px rgba(25,118,210,.15)}
    .taq-loading{text-align:center;padding:40px;color:#999;font-size:14px}
    .taq-error{text-align:center;padding:40px;color:#d32f2f;font-size:14px}

    /* Hero */
    .taq-hero{display:flex;align-items:center;gap:24px;padding:28px 32px;background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.06);margin-bottom:24px}
    .taq-hero-circle{width:100px;height:100px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
    .taq-hero-grade{font-size:20px;font-weight:800}
    .taq-hero-info{flex:1}
    .taq-hero-city{font-size:22px;font-weight:700;color:#222;margin:0 0 10px}
    .taq-hero-summary{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px}
    .taq-badge{display:inline-flex;align-items:center;gap:4px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600}
    .taq-badge em{font-style:normal;font-weight:400;opacity:.85}
    .taq-hero-time{font-size:12px;color:#999;margin:0}

    /* Station Grid */
    .taq-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
    .taq-card{background:#fff;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.05);overflow:hidden;transition:transform .2s,box-shadow .2s}
    .taq-card:hover{transform:translateY(-2px);box-shadow:0 4px 16px rgba(0,0,0,.1)}
    .taq-card-header{display:flex;justify-content:space-between;align-items:center;padding:14px 16px 10px}
    .taq-station-name{font-size:15px;font-weight:700;color:#333}
    .taq-card-badge{font-size:12px;font-weight:600;padding:3px 10px;border-radius:12px}
    .taq-card-body{padding:0 16px 16px}

    /* Metric bars */
    .taq-metric{margin-bottom:12px}
    .taq-metric:last-child{margin-bottom:0}
    .taq-metric-label{font-size:11px;color:#888;margin-bottom:4px;font-weight:500}
    .taq-metric-row{display:flex;align-items:center;gap:8px}
    .taq-bar-wrap{flex:1;height:8px;background:#f0f0f0;border-radius:4px;overflow:hidden}
    .taq-bar{height:100%;border-radius:4px;transition:width .6s ease}
    .taq-metric-val{font-size:14px;font-weight:700;min-width:32px;text-align:right}
    .taq-metric-grade{font-size:11px;font-weight:600;margin-top:2px}
    .taq-metric-val-single{font-size:14px;font-weight:600;color:#555}

    /* Responsive */
    @media (max-width:900px){
        .taq-grid{grid-template-columns:repeat(2,1fr)}
    }
    @media (max-width:600px){
        .taq-grid{grid-template-columns:1fr}
        .taq-hero{flex-direction:column;text-align:center;padding:20px}
        .taq-hero-summary{justify-content:center}
        .taq-hero-circle{width:80px;height:80px}
        .taq-hero-grade{font-size:17px}
    }

    /* Dark mode */
    body.dark-mode .taq-hero,
    body.dark-mode .taq-card{background:#1f2937;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .taq-hero-city,
    body.dark-mode .taq-station-name{color:#e4e4e7}
    body.dark-mode .taq-hero-time{color:#71717a}
    body.dark-mode .taq-metric-label{color:#9ca3af}
    body.dark-mode .taq-metric-val-single{color:#d1d5db}
    body.dark-mode .taq-bar-wrap{background:#374151}
    body.dark-mode .taq-selector label{color:#e4e4e7}
    body.dark-mode .taq-selector select{background:#374151;color:#e4e4e7;border-color:#4b5563}
    body.dark-mode .taq-loading{color:#9ca3af}

    /* Dark mode grade colors */
    body.dark-mode .taq-hero-circle{opacity:.9}
    body.dark-mode .taq-badge{opacity:.9}
    body.dark-mode .taq-card-badge{opacity:.9}
    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  6. Shortcode [thisgun_airquality]
 * ────────────────────────────────────────────── */

add_shortcode( 'thisgun_airquality', 'thisgun_aq_shortcode' );

function thisgun_aq_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'sido' => '서울' ), $atts );
    $sido = sanitize_text_field( $atts['sido'] );
    $data = thisgun_aq_fetch_data( $sido );

    ob_start();
    thisgun_aq_styles();
    ?>
    <div class="taq-wrap" id="taq-wrap">
        <div class="taq-selector">
            <label for="taq-sido">지역 선택</label>
            <select id="taq-sido">
                <?php foreach ( thisgun_aq_sido_list() as $s ) : ?>
                    <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $sido, $s ); ?>><?php echo esc_html( $s ); ?></option>
                <?php endforeach; ?>
            </select>
            <span class="taq-loading" id="taq-spinner" style="display:none;padding:0">불러오는 중...</span>
        </div>

        <div id="taq-content">
            <?php if ( is_wp_error( $data ) ) : ?>
                <div class="taq-error"><?php echo esc_html( $data->get_error_message() ); ?></div>
            <?php else : ?>
                <?php thisgun_aq_render_content( $data ); ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function(){
        var sel = document.getElementById('taq-sido');
        var box = document.getElementById('taq-content');
        var spinner = document.getElementById('taq-spinner');
        if(!sel||!box) return;

        sel.addEventListener('change', function(){
            var sido = sel.value;
            spinner.style.display = 'inline';
            box.style.opacity = '0.5';

            var xhr = new XMLHttpRequest();
            xhr.open('GET', '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>?action=thisgun_aq_fetch&sido=' + encodeURIComponent(sido));
            xhr.onload = function(){
                spinner.style.display = 'none';
                box.style.opacity = '1';
                try {
                    var res = JSON.parse(xhr.responseText);
                    if(res.success && res.data.html){
                        box.innerHTML = res.data.html;
                    } else {
                        box.innerHTML = '<div class="taq-error">' + (res.data || '데이터를 불러올 수 없습니다.') + '</div>';
                    }
                } catch(e){
                    box.innerHTML = '<div class="taq-error">오류가 발생했습니다.</div>';
                }
            };
            xhr.onerror = function(){
                spinner.style.display = 'none';
                box.style.opacity = '1';
                box.innerHTML = '<div class="taq-error">네트워크 오류가 발생했습니다.</div>';
            };
            xhr.send();
        });
    })();
    </script>
    <?php
    return ob_get_clean();
}
