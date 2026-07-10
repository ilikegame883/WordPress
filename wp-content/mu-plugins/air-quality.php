<?php
/**
 * Plugin Name: Thisgun Air Quality (미세먼지)
 * Description: 에어코리아 대기오염정보 실시간 조회 (shortcode: [nalkkul_airquality])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

function nalkkul_aq_sido_list() {
    return array(
        '서울', '부산', '대구', '인천', '광주', '대전', '울산', '세종',
        '경기', '강원', '충북', '충남', '전북', '전남', '경북', '경남', '제주',
    );
}

function nalkkul_aq_pm10_grade( $val ) {
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#999', 'bg' => '#f5f5f5', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 30 )  return array( 'label' => '좋음',     'color' => '#1976d2', 'bg' => '#e3f2fd', 'level' => 1 );
    if ( $v <= 80 )  return array( 'label' => '보통',     'color' => '#388e3c', 'bg' => '#e8f5e9', 'level' => 2 );
    if ( $v <= 150 ) return array( 'label' => '나쁨',     'color' => '#f57c00', 'bg' => '#fff3e0', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#d32f2f', 'bg' => '#fbe9e7', 'level' => 4 );
}

function nalkkul_aq_pm25_grade( $val ) {
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#999', 'bg' => '#f5f5f5', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 15 )  return array( 'label' => '좋음',     'color' => '#1976d2', 'bg' => '#e3f2fd', 'level' => 1 );
    if ( $v <= 35 )  return array( 'label' => '보통',     'color' => '#388e3c', 'bg' => '#e8f5e9', 'level' => 2 );
    if ( $v <= 75 )  return array( 'label' => '나쁨',     'color' => '#f57c00', 'bg' => '#fff3e0', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#d32f2f', 'bg' => '#fbe9e7', 'level' => 4 );
}

function nalkkul_aq_overall_grade( $pm10_level, $pm25_level ) {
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

function nalkkul_aq_apply_data_status( $data, $is_stale = false, $stale_reason = '' ) {
    if ( ! is_array( $data ) ) {
        return $data;
    }

    $data['is_stale']   = (bool) $is_stale;
    $data['source_name'] = '한국환경공단 에어코리아 대기오염정보 API';
    $data['source_url']  = 'https://www.airkorea.or.kr/';

    if ( $is_stale ) {
        $data['stale_reason'] = $stale_reason;
    } else {
        unset( $data['stale_reason'] );
    }

    return $data;
}

function nalkkul_aq_get_last_success( $sido, $stale_reason ) {
    $fallback = get_option( 'nalkkul_aq_fallback_' . md5( $sido ) );

    if ( ! is_array( $fallback ) || empty( $fallback ) ) {
        return null;
    }

    return nalkkul_aq_apply_data_status( $fallback, true, $stale_reason );
}

/* ──────────────────────────────────────────────
 *  2. Fetch API data with caching
 * ────────────────────────────────────────────── */

function nalkkul_aq_fetch_data( $sido = '서울' ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    $valid = nalkkul_aq_sido_list();
    if ( ! in_array( $sido, $valid, true ) ) {
        $sido = '서울';
    }

    $cache_key = 'nalkkul_aq_' . md5( $sido );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return nalkkul_aq_apply_data_status( $cached );
    }

    $url = 'https://apis.data.go.kr/B552584/ArpltnInforInqireSvc/getCtprvnRltmMesureDnsty'
         . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
         . '&returnType=json'
         . '&numOfRows=100'
         . '&pageNo=1'
         . '&sidoName=' . rawurlencode( $sido )
         . '&ver=1.0';

    $resp = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) {
        $fallback = nalkkul_aq_get_last_success( $sido, '현재 공공데이터 API에 연결하지 못했습니다.' );
        if ( null !== $fallback ) {
            return $fallback;
        }
        return new WP_Error( 'api_fail', '대기오염 정보를 불러올 수 없습니다.' );
    }

    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    $items = $body['response']['body']['items'] ?? array();

    if ( empty( $items ) ) {
        $fallback = nalkkul_aq_get_last_success( $sido, '현재 공공데이터 API 응답에 측정값이 없습니다.' );
        if ( null !== $fallback ) {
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
            'pm10_grade' => nalkkul_aq_pm10_grade( $pm10 ),
            'pm25_grade' => nalkkul_aq_pm25_grade( $pm25 ),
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
        'pm10_grade' => nalkkul_aq_pm10_grade( $avg_pm10 ),
        'pm25_grade' => nalkkul_aq_pm25_grade( $avg_pm25 ),
        'overall'    => nalkkul_aq_overall_grade(
            nalkkul_aq_pm10_grade( $avg_pm10 )['level'],
            nalkkul_aq_pm25_grade( $avg_pm25 )['level']
        ),
        'dataTime'   => ! empty( $stations ) ? $stations[0]['dataTime'] : '',
        'fetched_at' => current_time( 'mysql' ),
        'count'      => count( $stations ),
    );

    $data = nalkkul_aq_apply_data_status( $data );

    $ttl = defined('NALKKUL_CACHE_AIR') ? NALKKUL_CACHE_AIR : 1800; set_transient( $cache_key, $data, $ttl );
    update_option( 'nalkkul_aq_fallback_' . md5( $sido ), $data, false );

    return $data;
}

/* ──────────────────────────────────────────────
 *  3. AJAX handler for city change
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_aq_fetch',        'nalkkul_aq_ajax_handler' );
add_action( 'wp_ajax_nopriv_nalkkul_aq_fetch',  'nalkkul_aq_ajax_handler' );

function nalkkul_aq_ajax_handler() {
    $sido = isset( $_GET['sido'] ) ? sanitize_text_field( wp_unslash( $_GET['sido'] ) ) : '서울';
    $data = nalkkul_aq_fetch_data( $sido );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( $data->get_error_message() );
    }

    ob_start();
    nalkkul_aq_render_content( $data );
    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html ) );
}

/* ──────────────────────────────────────────────
 *  4. Render helpers
 * ────────────────────────────────────────────── */

function nalkkul_aq_render_content( $data ) {
    $overall         = $data['overall'];
    $is_stale       = ! empty( $data['is_stale'] );
    $measurement_at = $data['dataTime'] ?? '';
    $fetched_at     = $data['fetched_at'] ?? '';
    $source_name    = $data['source_name'] ?? '한국환경공단 에어코리아 대기오염정보 API';
    $source_url     = $data['source_url'] ?? 'https://www.airkorea.or.kr/';
    $table_title_id = wp_unique_id( 'taq-stations-title-' );
    $table_help_id  = wp_unique_id( 'taq-stations-help-' );
    ?>
    <?php if ( $is_stale ) : ?>
    <div class="taq-data-notice taq-data-notice--stale" role="status">
        <strong>최신 데이터 아님</strong>
        <span><?php echo esc_html( $data['stale_reason'] ?? '현재 API에서 새 측정값을 확인하지 못했습니다.' ); ?> 마지막으로 정상 수집한 측정값을 표시합니다.</span>
        <span>자료 출처: <a href="<?php echo esc_url( $source_url ); ?>"><?php echo esc_html( $source_name ); ?></a></span>
        <span>측정 시각: <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?></span>
        <?php if ( $fetched_at ) : ?>
            <span>마지막 저장 시각: <?php echo esc_html( $fetched_at ); ?></span>
        <?php endif; ?>
    </div>
    <?php else : ?>
    <div class="taq-data-notice">
        <span>자료 출처: <a href="<?php echo esc_url( $source_url ); ?>"><?php echo esc_html( $source_name ); ?></a></span>
        <span>측정 시각: <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?></span>
    </div>
    <?php endif; ?>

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
            <p class="taq-hero-time"><?php echo $is_stale ? '마지막 측정시간' : '측정시간'; ?>: <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?> | 측정소 <?php echo esc_html( $data['count'] ); ?>곳</p>
        </div>
    </div>

    <!-- Activity Recommendation Card -->
    <?php
    $act_pm25 = $data['avg_pm25'] !== null ? intval( $data['avg_pm25'] ) : null;
    $act_pm10 = $data['avg_pm10'] !== null ? intval( $data['avg_pm10'] ) : null;
    $act_level = max( ($act_pm10 !== null ? nalkkul_aq_pm10_grade( $act_pm10 )['level'] : 0), ($act_pm25 !== null ? nalkkul_aq_pm25_grade( $act_pm25 )['level'] : 0) );

    $act_cards = array(
        1 => array( 'icon' => "\xF0\x9F\x8F\x83", 'text' => '야외 운동 적합', 'desc' => '달리기, 자전거, 등산 등 야외 활동을 즐기기 좋은 날씨입니다.', 'color' => '#16a34a', 'bg' => '#f0fdf4', 'border' => '#bbf7d0' ),
        2 => array( 'icon' => "\xF0\x9F\x9A\xB6", 'text' => '가벼운 외출 OK', 'desc' => '일반적인 외출은 괜찮지만, 장시간 야외 활동은 자제하세요.', 'color' => '#ca8a04', 'bg' => '#fefce8', 'border' => '#fef08a' ),
        3 => array( 'icon' => "\xF0\x9F\x98\xB7", 'text' => '마스크 착용 권장', 'desc' => '외출 시 KF94 마스크를 착용하고, 노약자는 외출을 자제하세요.', 'color' => '#ea580c', 'bg' => '#fff7ed', 'border' => '#fed7aa' ),
        4 => array( 'icon' => "\xF0\x9F\x8F\xA0", 'text' => '외출 자제', 'desc' => '가급적 실내에 머물고, 창문을 닫아주세요. 공기청정기 사용을 권장합니다.', 'color' => '#dc2626', 'bg' => '#fef2f2', 'border' => '#fecaca' ),
    );

    if ( $act_level >= 1 && $act_level <= 4 ) :
        $act = $act_cards[ $act_level ];
    ?>
    <div class="taq-activity-card" style="background:<?php echo esc_attr( $act['bg'] ); ?>;border:2px solid <?php echo esc_attr( $act['border'] ); ?>">
        <div class="taq-activity-icon"><?php echo $act['icon']; ?></div>
        <div class="taq-activity-content">
            <div class="taq-activity-title" style="color:<?php echo esc_attr( $act['color'] ); ?>"><?php echo esc_html( $act['text'] ); ?></div>
            <div class="taq-activity-desc"><?php echo esc_html( $act['desc'] ); ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Complete station table -->
    <section class="taq-stations" aria-labelledby="<?php echo esc_attr( $table_title_id ); ?>">
        <div class="taq-stations-header">
            <h3 id="<?php echo esc_attr( $table_title_id ); ?>">측정소별 실제 측정값</h3>
            <p id="<?php echo esc_attr( $table_help_id ); ?>">전체 <?php echo esc_html( $data['count'] ); ?>개 측정소입니다. 표 안에서 위아래와 좌우로 이동할 수 있습니다.</p>
        </div>
        <div class="taq-table-scroll" role="region" aria-labelledby="<?php echo esc_attr( $table_title_id ); ?>" aria-describedby="<?php echo esc_attr( $table_help_id ); ?>" tabindex="0">
            <table class="taq-table">
                <caption class="taq-sr-only"><?php echo esc_html( $data['sido'] ); ?> 측정소별 PM10, PM2.5, 오존 실제 측정값과 측정 시각</caption>
                <thead>
                    <tr>
                        <th scope="col">측정소</th>
                        <th scope="col">종합</th>
                        <th scope="col">PM10 <span class="taq-unit">㎍/㎥</span></th>
                        <th scope="col">PM2.5 <span class="taq-unit">㎍/㎥</span></th>
                        <th scope="col">O3 <span class="taq-unit">ppm</span></th>
                        <th scope="col">측정 시각</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $data['stations'] as $st ) :
                        $st_overall = nalkkul_aq_overall_grade( $st['pm10_grade']['level'], $st['pm25_grade']['level'] );
                        $station_time = ! empty( $st['dataTime'] ) ? $st['dataTime'] : $measurement_at;
                    ?>
                    <tr>
                        <th scope="row"><?php echo esc_html( $st['name'] ); ?></th>
                        <td>
                            <span class="taq-status" style="background:<?php echo esc_attr( $st_overall['bg'] ); ?>;color:<?php echo esc_attr( $st_overall['color'] ); ?>">
                                <?php echo esc_html( $st_overall['label'] ); ?>
                            </span>
                        </td>
                        <td class="taq-reading">
                            <strong style="color:<?php echo esc_attr( $st['pm10_grade']['color'] ); ?>"><?php echo null !== $st['pm10'] ? esc_html( $st['pm10'] ) : '-'; ?></strong>
                            <small style="color:<?php echo esc_attr( $st['pm10_grade']['color'] ); ?>"><?php echo esc_html( $st['pm10_grade']['label'] ); ?></small>
                        </td>
                        <td class="taq-reading">
                            <strong style="color:<?php echo esc_attr( $st['pm25_grade']['color'] ); ?>"><?php echo null !== $st['pm25'] ? esc_html( $st['pm25'] ) : '-'; ?></strong>
                            <small style="color:<?php echo esc_attr( $st['pm25_grade']['color'] ); ?>"><?php echo esc_html( $st['pm25_grade']['label'] ); ?></small>
                        </td>
                        <td><?php echo null !== $st['o3'] ? esc_html( $st['o3'] ) : '-'; ?></td>
                        <td class="taq-station-time"><?php echo $station_time ? esc_html( $station_time ) : '기록 없음'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php
}

/* ──────────────────────────────────────────────
 *  5. CSS
 * ────────────────────────────────────────────── */

function nalkkul_aq_styles() {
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

    /* Data provenance and freshness */
    .taq-data-notice{display:flex;align-items:center;gap:6px 16px;flex-wrap:wrap;padding:12px 16px;margin-bottom:16px;border:1px solid #dbeafe;border-radius:10px;background:#eff6ff;color:#334155;font-size:12px;line-height:1.55}
    .taq-data-notice a{color:#1d4ed8;text-decoration:underline;text-underline-offset:2px}
    .taq-data-notice--stale{align-items:flex-start;border-color:#f59e0b;background:#fffbeb;color:#78350f}
    .taq-data-notice--stale strong{font-size:13px;color:#b45309}
    .taq-data-notice--stale a{color:#92400e}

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

    /* Complete station table */
    .taq-stations{overflow:hidden;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.05)}
    .taq-stations-header{padding:16px 18px 12px}
    .taq-stations-header h3{margin:0 0 4px;color:#222;font-size:17px;line-height:1.4}
    .taq-stations-header p{margin:0;color:#64748b;font-size:12px;line-height:1.5}
    .taq-table-scroll{max-height:620px;overflow:auto;border-top:1px solid #e5e7eb;overscroll-behavior:contain;scrollbar-gutter:stable}
    .taq-table-scroll:focus{outline:3px solid rgba(25,118,210,.3);outline-offset:-3px}
    .taq-table{width:100%;min-width:700px;border:0;border-collapse:separate;border-spacing:0;margin:0;background:#fff;font-size:13px}
    .taq-table th,.taq-table td{padding:9px 12px;border:0;border-bottom:1px solid #eef2f7;text-align:left;vertical-align:middle;white-space:nowrap}
    .taq-table thead th{position:sticky;top:0;z-index:2;background:#f8fafc;color:#475569;font-size:11px;font-weight:700;letter-spacing:.01em}
    .taq-table thead th:first-child{left:0;z-index:4}
    .taq-table tbody th{position:sticky;left:0;z-index:1;min-width:105px;background:#fff;color:#1f2937;font-weight:700}
    .taq-table tbody tr:hover td,.taq-table tbody tr:hover th{background:#f8fafc}
    .taq-table tbody tr:last-child th,.taq-table tbody tr:last-child td{border-bottom:0}
    .taq-unit{display:block;color:#94a3b8;font-size:10px;font-weight:500}
    .taq-status{display:inline-block;min-width:58px;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;text-align:center}
    .taq-reading strong{display:block;font-size:14px;line-height:1.2}
    .taq-reading small{display:block;margin-top:1px;font-size:10px;font-weight:600}
    .taq-station-time{color:#64748b;font-size:11px}
    .taq-sr-only{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}

    /* Responsive */
    @media (max-width:600px){
        .taq-hero{flex-direction:column;text-align:center;padding:20px}
        .taq-hero-summary{justify-content:center}
        .taq-hero-circle{width:80px;height:80px}
        .taq-hero-grade{font-size:17px}
        .taq-data-notice{display:block;padding:11px 13px}
        .taq-data-notice span{display:block;margin-top:3px}
        .taq-data-notice strong+span{margin-top:5px}
        .taq-activity-card{align-items:flex-start;padding:16px}
        .taq-activity-icon{font-size:32px}
        .taq-table-scroll{max-height:520px}
        .taq-stations-header{padding:14px 15px 10px}
    }

    /* Activity Recommendation Card */
    .taq-activity-card{display:flex;align-items:center;gap:16px;padding:20px 24px;border-radius:14px;margin-bottom:20px;transition:transform .2s}
    .taq-activity-card:hover{transform:translateY(-1px)}
    .taq-activity-icon{font-size:40px;flex-shrink:0;line-height:1}
    .taq-activity-content{flex:1}
    .taq-activity-title{font-size:18px;font-weight:700;margin-bottom:4px}
    .taq-activity-desc{font-size:13px;color:#555;line-height:1.5}

    /* Dark mode */
    body.dark-mode .taq-hero,
    body.dark-mode .taq-stations{background:#1f2937;border-color:#374151;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .taq-hero-city,
    body.dark-mode .taq-stations-header h3{color:#e4e4e7}
    body.dark-mode .taq-hero-time{color:#71717a}
    body.dark-mode .taq-selector label{color:#e4e4e7}
    body.dark-mode .taq-selector select{background:#374151;color:#e4e4e7;border-color:#4b5563}
    body.dark-mode .taq-loading{color:#9ca3af}
    body.dark-mode .taq-data-notice{background:#172554;border-color:#1e3a8a;color:#bfdbfe}
    body.dark-mode .taq-data-notice a{color:#bfdbfe}
    body.dark-mode .taq-data-notice--stale{background:#422006;border-color:#92400e;color:#fde68a}
    body.dark-mode .taq-data-notice--stale strong,
    body.dark-mode .taq-data-notice--stale a{color:#fcd34d}
    body.dark-mode .taq-stations-header p{color:#94a3b8}
    body.dark-mode .taq-table-scroll{border-color:#374151}
    body.dark-mode .taq-table{background:#1f2937;color:#d1d5db}
    body.dark-mode .taq-table th,
    body.dark-mode .taq-table td{border-color:#374151}
    body.dark-mode .taq-table thead th{background:#111827;color:#cbd5e1}
    body.dark-mode .taq-table tbody th{background:#1f2937;color:#e5e7eb}
    body.dark-mode .taq-table tbody tr:hover td,
    body.dark-mode .taq-table tbody tr:hover th{background:#273449}
    body.dark-mode .taq-station-time{color:#94a3b8}

    /* Dark mode grade colors */
    body.dark-mode .taq-hero-circle{opacity:.9}
    body.dark-mode .taq-badge{opacity:.9}
    body.dark-mode .taq-status{opacity:.9}

    /* Dark mode: Activity Card */
    body.dark-mode .taq-activity-card{background:#1f2937!important;border-color:#374151!important}
    body.dark-mode .taq-activity-desc{color:#9ca3af}

    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  6. Shortcode [nalkkul_airquality]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_airquality', 'nalkkul_aq_shortcode' );

function nalkkul_aq_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'sido' => '서울' ), $atts );
    $sido = sanitize_text_field( $atts['sido'] );
    $data = nalkkul_aq_fetch_data( $sido );

    ob_start();
    nalkkul_aq_styles();
    ?>
    <div class="taq-wrap" id="taq-wrap">
        <div class="taq-selector">
            <label for="taq-sido">지역 선택</label>
            <select id="taq-sido">
                <?php foreach ( nalkkul_aq_sido_list() as $s ) : ?>
                    <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $sido, $s ); ?>><?php echo esc_html( $s ); ?></option>
                <?php endforeach; ?>
            </select>
            <span class="taq-loading" id="taq-spinner" style="display:none;padding:0">불러오는 중...</span>
        </div>

        <div id="taq-content">
            <?php if ( is_wp_error( $data ) ) : ?>
                <div class="taq-error"><?php echo esc_html( $data->get_error_message() ); ?></div>
            <?php else : ?>
                <?php nalkkul_aq_render_content( $data ); ?>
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
            xhr.open('GET', '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>?action=nalkkul_aq_fetch&sido=' + encodeURIComponent(sido));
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
