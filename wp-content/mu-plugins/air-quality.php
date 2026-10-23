<?php
/**
 * Plugin Name: Thisgun Air Quality (미세먼지)
 * Description: 에어코리아 대기오염정보 실시간 조회 (shortcode: [nalkkul_airquality])
 * Author: Nalkkul
 * Version: 1.2.1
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
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#4b5563', 'bg' => '#f3f4f6', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 30 )  return array( 'label' => '좋음',     'color' => '#075985', 'bg' => '#e0f2fe', 'level' => 1 );
    if ( $v <= 80 )  return array( 'label' => '보통',     'color' => '#166534', 'bg' => '#dcfce7', 'level' => 2 );
    if ( $v <= 150 ) return array( 'label' => '나쁨',     'color' => '#9a3412', 'bg' => '#ffedd5', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#991b1b', 'bg' => '#fee2e2', 'level' => 4 );
}

function nalkkul_aq_pm25_grade( $val ) {
    if ( $val === null || $val === '' || $val === '-' ) return array( 'label' => '정보없음', 'color' => '#4b5563', 'bg' => '#f3f4f6', 'level' => 0 );
    $v = intval( $val );
    if ( $v <= 15 )  return array( 'label' => '좋음',     'color' => '#075985', 'bg' => '#e0f2fe', 'level' => 1 );
    if ( $v <= 35 )  return array( 'label' => '보통',     'color' => '#166534', 'bg' => '#dcfce7', 'level' => 2 );
    if ( $v <= 75 )  return array( 'label' => '나쁨',     'color' => '#9a3412', 'bg' => '#ffedd5', 'level' => 3 );
    return                 array( 'label' => '매우나쁨', 'color' => '#991b1b', 'bg' => '#fee2e2', 'level' => 4 );
}

function nalkkul_aq_overall_grade( $pm10_level, $pm25_level ) {
    $max = max( $pm10_level, $pm25_level );
    $map = array(
        0 => array( 'label' => '정보없음', 'color' => '#4b5563', 'bg' => '#f3f4f6' ),
        1 => array( 'label' => '좋음',     'color' => '#075985', 'bg' => '#e0f2fe' ),
        2 => array( 'label' => '보통',     'color' => '#166534', 'bg' => '#dcfce7' ),
        3 => array( 'label' => '나쁨',     'color' => '#9a3412', 'bg' => '#ffedd5' ),
        4 => array( 'label' => '매우나쁨', 'color' => '#991b1b', 'bg' => '#fee2e2' ),
    );
    return isset( $map[ $max ] ) ? $map[ $max ] : $map[0];
}

// API measurement times are Korean local time, independent of WordPress timezone.
function nalkkul_aq_measurement_timestamp( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2})$/D', $value, $parts ) ) {
        return 0;
    }
    // AirKorea can label the end of a day as24:00. Permit only that exact
    // boundary, not PHP's general overflow of invalid dates/hours/minutes.
    $hour = (int) $parts[4];
    $minute = (int) $parts[5];
    if ( ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) || $hour > 24 || $minute > 59 || ( 24 === $hour && 0 !== $minute ) ) {
        return 0;
    }
    $normalized = 24 === $hour ? substr( $value, 0, 10 ) . ' 00:00' : $value;
    $date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $normalized, new DateTimeZone( 'Asia/Seoul' ) );
    if ( ! $date || $date->format( 'Y-m-d H:i' ) !== $normalized ) {
        return 0;
    }
    return ( 24 === $hour ? $date->modify( '+1 day' ) : $date )->getTimestamp();
}

function nalkkul_aq_apply_data_status( $data, $is_stale = false, $stale_reason = '' ) {
    if ( ! is_array( $data ) ) {
        return $data;
    }

    // Re-evaluate age on cache hits too; a successful download can itself contain old data.
    $times = array();
    $unknown_time_count = 0;
    $day_end_count = 0;
    foreach ( $data['stations'] ?? array() as $station ) {
        $timestamp = nalkkul_aq_measurement_timestamp( $station['dataTime'] ?? '' );
        if ( $timestamp ) {
            $times[] = $timestamp;
            if ( '24:00' === substr( $station['dataTime'], -5 ) ) {
                $day_end_count++;
            }
        } else {
            $unknown_time_count++;
        }
    }
    $oldest = $times ? min( $times ) : 0;
    $newest = $times ? max( $times ) : 0;
    $derived_reasons = array(
        '일부 측정 시각을 확인할 수 없어 최신성을 보장할 수 없습니다.',
        '제공기관 측정 시각이 현재보다 미래로 표시되어 확인이 필요합니다.',
        '2시간이 지난 측정값이 포함되어 있습니다. 현재 상황과 다를 수 있습니다.',
    );
    $age_reason = '';
    if ( ! $oldest || $unknown_time_count ) {
        $age_reason = $derived_reasons[0];
    } elseif ( $newest > time() + 300 ) {
        $age_reason = $derived_reasons[1];
    } elseif ( time() - $oldest > 7200 ) {
        // Site warning threshold, not an official AirKorea freshness guarantee.
        $age_reason = $derived_reasons[2];
    }

    $data['measurement_at_ts'] = $oldest;
    $data['measurement_label'] = $oldest ? wp_date( 'Y-m-d H:i', $oldest, new DateTimeZone( 'Asia/Seoul' ) ) : '';
    if ( $newest > $oldest ) {
        $data['measurement_label'] .= ' ~ ' . wp_date( 'Y-m-d H:i', $newest, new DateTimeZone( 'Asia/Seoul' ) );
    }
    // Derived age/parser warnings must be recalculated on existing snapshots.
    // Preserve actual transport failures separately, including pre1.2.1 snapshots
    // whose warning isn't one of our three known derived messages.
    $legacy_failure = ! array_key_exists( 'is_fallback', $data ) && ! empty( $data['is_stale'] )
        && ! in_array( $data['stale_reason'] ?? '', $derived_reasons, true );
    $data['is_fallback'] = $is_stale || ! empty( $data['is_fallback'] ) || $legacy_failure;
    $data['is_stale'] = $data['is_fallback'] || '' !== $age_reason;
    $data['unknown_time_count'] = $unknown_time_count;
    $data['day_end_count'] = $day_end_count;
    $data['source_name'] = '한국환경공단 에어코리아 대기오염정보 API';
    $data['source_url']  = 'https://www.airkorea.or.kr/';

    if ( $data['is_stale'] ) {
        $data['stale_reason'] = $data['is_fallback']
            ? ( $stale_reason ?: ( $data['stale_reason'] ?? '현재 API에서 새 측정값을 확인하지 못했습니다.' ) )
            : $age_reason;
    } else {
        unset( $data['stale_reason'] );
    }

    return $data;
}

// Dynamic HTML must not outlive the 30-minute data cache or hide an outage notice.
add_action( 'template_redirect', 'nalkkul_aq_disable_page_cache', 0 );
function nalkkul_aq_disable_page_cache() {
    $post = get_queried_object();
    if ( ! is_singular() || ! $post || ! has_shortcode( $post->post_content ?? '', 'nalkkul_airquality' ) ) {
        return;
    }
    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
    nocache_headers();
    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
    header( 'X-Accel-Expires: 0' );
}

function nalkkul_aq_get_last_success( $sido, $stale_reason ) {
    $fallback = get_option( 'nalkkul_aq_fallback_' . md5( $sido ) );

    if ( ! is_array( $fallback ) || empty( $fallback['stations'] ) ) {
        return null;
    }

    return nalkkul_aq_apply_data_status( $fallback, true, $stale_reason );
}

function nalkkul_aq_unavailable( $sido, $code, $reason ) {
    // Back off for five minutes instead of waiting on the same failing API for every visitor.
    set_transient( 'nalkkul_aq_retry_' . md5( $sido ), $reason, 300 );
    $fallback = nalkkul_aq_get_last_success( $sido, $reason );
    return null !== $fallback ? $fallback : new WP_Error( $code, $reason . ' 현재 표시할 저장 자료가 없습니다. 잠시 후 다시 확인해 주세요.' );
}

/* ──────────────────────────────────────────────
 *  2. Fetch API data with caching
 * ────────────────────────────────────────────── */

function nalkkul_aq_fetch_data( $sido = '서울' ) {
    $valid = nalkkul_aq_sido_list();
    if ( ! in_array( $sido, $valid, true ) ) {
        $sido = '서울';
    }

    $cache_key = 'nalkkul_aq_' . md5( $sido );
    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) && ! empty( $cached['stations'] ) ) {
        return nalkkul_aq_apply_data_status( $cached );
    }

    $retry_key = 'nalkkul_aq_retry_' . md5( $sido );
    $retry_reason = get_transient( $retry_key );
    if ( is_string( $retry_reason ) && '' !== $retry_reason ) {
        $fallback = nalkkul_aq_get_last_success( $sido, $retry_reason );
        return null !== $fallback ? $fallback : new WP_Error( 'api_backoff', $retry_reason . ' 현재 표시할 저장 자료가 없습니다. 잠시 후 다시 확인해 주세요.' );
    }
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return nalkkul_aq_unavailable( $sido, 'no_key', '공공데이터 연결 설정을 확인 중입니다.' );
    }

    $url = 'https://apis.data.go.kr/B552584/ArpltnInforInqireSvc/getCtprvnRltmMesureDnsty'
         . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
         . '&returnType=json'
         . '&numOfRows=500'
         . '&pageNo=1'
         . '&sidoName=' . rawurlencode( $sido )
         . '&ver=1.0';

    // Brief in-flight guard also lets concurrent visitors use the labeled saved result.
    set_transient( $retry_key, '제공기관의 새 자료를 확인 중입니다.', 30 );
    $resp = wp_remote_get( $url, array( 'timeout' => 8, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) {
        return nalkkul_aq_unavailable( $sido, 'api_fail', '현재 공공데이터 API에 연결하지 못했습니다.' );
    }

    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    $result_code = isset( $body['response']['header']['resultCode'] ) ? (string) $body['response']['header']['resultCode'] : '';
    if ( '00' !== $result_code ) {
        return nalkkul_aq_unavailable( $sido, 'api_response', '현재 공공데이터 API가 정상 응답을 반환하지 않았습니다.' );
    }

    $items = $body['response']['body']['items'] ?? array();
    if ( ! is_array( $items ) || empty( $items ) ) {
        return nalkkul_aq_unavailable( $sido, 'no_data', '현재 공공데이터 API 응답에 측정값이 없습니다.' );
    }
    $total_count = isset( $body['response']['body']['totalCount'] ) ? intval( $body['response']['body']['totalCount'] ) : count( $items );

    // Parse stations
    $stations = array();
    $pm10_sum = 0;
    $pm25_sum = 0;
    $pm10_cnt = 0;
    $pm25_cnt = 0;

    foreach ( $items as $item ) {
        if ( ! is_array( $item ) || empty( $item['stationName'] ) || ! is_string( $item['stationName'] ) ) {
            continue;
        }
        $pm10 = isset( $item['pm10Value'] ) && is_numeric( $item['pm10Value'] ) && floatval( $item['pm10Value'] ) >= 0 ? intval( $item['pm10Value'] ) : null;
        $pm25 = isset( $item['pm25Value'] ) && is_numeric( $item['pm25Value'] ) && floatval( $item['pm25Value'] ) >= 0 ? intval( $item['pm25Value'] ) : null;
        $o3   = isset( $item['o3Value'] )   && is_numeric( $item['o3Value'] )   && floatval( $item['o3Value'] ) >= 0 ? floatval( $item['o3Value'] ) : null;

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

    if ( empty( $stations ) ) {
        return nalkkul_aq_unavailable( $sido, 'invalid_data', '현재 공공데이터 API의 측정소 자료를 해석할 수 없습니다.' );
    }

    $avg_pm10 = $pm10_cnt > 0 ? round( $pm10_sum / $pm10_cnt ) : null;
    $avg_pm25 = $pm25_cnt > 0 ? round( $pm25_sum / $pm25_cnt ) : null;

    $pm10_rows = array_values( array_filter( $stations, static fn( $station ) => null !== $station['pm10'] ) );
    $pm25_rows = array_values( array_filter( $stations, static fn( $station ) => null !== $station['pm25'] ) );

    usort( $pm10_rows, static fn( $a, $b ) => $a['pm10'] <=> $b['pm10'] );
    usort( $pm25_rows, static fn( $a, $b ) => $a['pm25'] <=> $b['pm25'] );

    $bad_station_count = 0;
    foreach ( $stations as $station ) {
        if ( $station['pm10_grade']['level'] >= 3 || $station['pm25_grade']['level'] >= 3 ) {
            $bad_station_count++;
        }
    }

    $stats = array(
        'valid_pm10'       => $pm10_cnt,
        'valid_pm25'       => $pm25_cnt,
        'missing_pm10'     => count( $stations ) - $pm10_cnt,
        'missing_pm25'     => count( $stations ) - $pm25_cnt,
        'bad_station_count'=> $bad_station_count,
        'pm10_min'         => ! empty( $pm10_rows ) ? array( 'station' => $pm10_rows[0]['name'], 'value' => $pm10_rows[0]['pm10'] ) : null,
        'pm10_max'         => ! empty( $pm10_rows ) ? array( 'station' => $pm10_rows[ count( $pm10_rows ) - 1 ]['name'], 'value' => $pm10_rows[ count( $pm10_rows ) - 1 ]['pm10'] ) : null,
        'pm25_min'         => ! empty( $pm25_rows ) ? array( 'station' => $pm25_rows[0]['name'], 'value' => $pm25_rows[0]['pm25'] ) : null,
        'pm25_max'         => ! empty( $pm25_rows ) ? array( 'station' => $pm25_rows[ count( $pm25_rows ) - 1 ]['name'], 'value' => $pm25_rows[ count( $pm25_rows ) - 1 ]['pm25'] ) : null,
    );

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
        'fetched_at' => current_time( 'mysql' ), // Retain legacy field for existing integrations.
        'fetched_at_ts' => time(),
        'count'      => count( $stations ),
        'total_count'=> $total_count,
        'stats'      => $stats,
    );

    $data = nalkkul_aq_apply_data_status( $data );

    $ttl = defined( 'NALKKUL_CACHE_AIR' ) ? max( 1, min( 1800, (int) NALKKUL_CACHE_AIR ) ) : 1800;
    set_transient( $cache_key, $data, $ttl );
    update_option( 'nalkkul_aq_fallback_' . md5( $sido ), $data, false );
    delete_transient( $retry_key );

    return $data;
}

/* ──────────────────────────────────────────────
 *  3. AJAX handler for city change
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_aq_fetch',        'nalkkul_aq_ajax_handler' );
add_action( 'wp_ajax_nopriv_nalkkul_aq_fetch',  'nalkkul_aq_ajax_handler' );

function nalkkul_aq_ajax_handler() {
    nocache_headers();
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
    $data = nalkkul_aq_apply_data_status( $data );
    $overall         = $data['overall'];
    $stats           = isset( $data['stats'] ) && is_array( $data['stats'] ) ? $data['stats'] : array();
    $is_stale       = ! empty( $data['is_stale'] );
    $measurement_at = $data['measurement_label'] ?? '';
    $fetched_at_ts = $data['fetched_at_ts'] ?? 0;
    if ( ! $fetched_at_ts && ! empty( $data['fetched_at'] ) ) {
        // Older snapshots used current_time('mysql'), i.e. the WordPress site timezone.
        try {
            $fetched_at_ts = ( new DateTimeImmutable( $data['fetched_at'], wp_timezone() ) )->getTimestamp();
        } catch ( Exception $e ) {
            $fetched_at_ts = 0;
        }
    }
    $fetched_at = $fetched_at_ts ? wp_date( 'Y-m-d H:i:s', $fetched_at_ts, new DateTimeZone( 'Asia/Seoul' ) ) : '';
    $source_name    = $data['source_name'] ?? '한국환경공단 에어코리아 대기오염정보 API';
    $source_url     = $data['source_url'] ?? 'https://www.airkorea.or.kr/';
    $table_title_id = wp_unique_id( 'taq-stations-title-' );
    $table_help_id  = wp_unique_id( 'taq-stations-help-' );
    $filter_id      = wp_unique_id( 'taq-station-filter-' );
    $status_id      = wp_unique_id( 'taq-tool-status-' );
    ?>
    <div class="taq-age-warning taq-data-notice taq-data-notice--stale" role="status" hidden data-measured-at="<?php echo esc_attr( $data['measurement_at_ts'] ); ?>">
        <strong>최신 데이터 아님</strong>
        <span>표시 중인 측정값이 2시간 이상 경과했습니다. 페이지를 다시 열어 갱신 여부를 확인해 주세요.</span>
    </div>
    <?php if ( $is_stale ) : ?>
    <div class="taq-data-notice taq-data-notice--stale" role="status">
        <strong>최신 데이터 아님</strong>
        <span><?php echo esc_html( $data['stale_reason'] ?? '현재 API에서 새 측정값을 확인하지 못했습니다.' ); ?> <?php echo ! empty( $data['is_fallback'] ) ? '마지막으로 정상 수집한 측정값을 표시합니다.' : '제공기관 응답의 측정값을 표시합니다.'; ?></span>
        <span>자료 출처: <a href="<?php echo esc_url( $source_url ); ?>"><?php echo esc_html( $source_name ); ?></a></span>
        <span>측정 시각 (한국시간 KST): <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?></span>
        <?php if ( $fetched_at ) : ?>
            <span>마지막 수집 시각 (한국시간 KST): <?php echo esc_html( $fetched_at ); ?></span>
        <?php endif; ?>
    </div>
    <?php else : ?>
    <div class="taq-data-notice">
        <span>자료 출처: <a href="<?php echo esc_url( $source_url ); ?>"><?php echo esc_html( $source_name ); ?></a></span>
        <span>측정 시각 (한국시간 KST): <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?></span>
        <span>API 측정소: <?php echo esc_html( $data['count'] ); ?>곳<?php if ( ! empty( $data['total_count'] ) && intval( $data['total_count'] ) !== intval( $data['count'] ) ) : ?> / 전체 <?php echo esc_html( $data['total_count'] ); ?>곳<?php endif; ?></span>
    </div>
    <?php endif; ?>
    <?php if ( $data['unknown_time_count'] ) : ?>
        <p class="taq-selector-help">측정 시각을 확인할 수 없는 측정소: <?php echo esc_html( $data['unknown_time_count'] ); ?>곳. 해당 행은 ‘기록 없음’, CSV는 빈칸으로 표시하며 다른 측정소의 시각으로 대체하지 않습니다.</p>
    <?php endif; ?>
    <?php if ( $data['day_end_count'] ) : ?>
        <p class="taq-selector-help">제공기관의 24:00은 다음 날 00:00(한국시간 KST)으로 해석하여 요약·표·CSV에 표시합니다. 원래 측정 시각 표기는 변경하지 않고 별도로 보존합니다.</p>
    <?php endif; ?>
    <p class="taq-selector-help">측정·수집 시각은 한국시간(KST)입니다. 조회 결과는 최대 30분간 재사용하며, 측정 후 2시간이 지난 값이 있으면 지연 자료로 표시합니다. 연결 실패 시 마지막 수집 자료를 표시하고 5분 뒤 다음 조회부터 재시도합니다.</p>

    <!-- Hero -->
    <div class="taq-hero">
        <div class="taq-hero-circle" style="background:<?php echo esc_attr( $overall['bg'] ); ?>;border:3px solid <?php echo esc_attr( $overall['color'] ); ?>">
            <span class="taq-hero-average">단순평균</span>
            <span class="taq-hero-grade" style="color:<?php echo esc_attr( $overall['color'] ); ?>"><?php echo esc_html( $overall['label'] ); ?></span>
        </div>
        <div class="taq-hero-info">
            <h2 class="taq-hero-city"><?php echo esc_html( $data['sido'] ); ?> 측정소 비교</h2>
            <div class="taq-hero-summary">
                <span class="taq-badge" style="background:<?php echo esc_attr( $data['pm10_grade']['bg'] ); ?>;color:<?php echo esc_attr( $data['pm10_grade']['color'] ); ?>">
                    PM10 측정소 평균 <?php echo $data['avg_pm10'] !== null ? esc_html( $data['avg_pm10'] ) . ' ㎍/㎥' : '정보없음'; ?>
                    <em>(<?php echo esc_html( $data['pm10_grade']['label'] ); ?>)</em>
                </span>
                <span class="taq-badge" style="background:<?php echo esc_attr( $data['pm25_grade']['bg'] ); ?>;color:<?php echo esc_attr( $data['pm25_grade']['color'] ); ?>">
                    PM2.5 측정소 평균 <?php echo $data['avg_pm25'] !== null ? esc_html( $data['avg_pm25'] ) . ' ㎍/㎥' : '정보없음'; ?>
                    <em>(<?php echo esc_html( $data['pm25_grade']['label'] ); ?>)</em>
                </span>
            </div>
            <p class="taq-hero-time"><?php echo $is_stale ? '마지막 측정 시각' : '측정 시각'; ?>: <?php echo $measurement_at ? esc_html( $measurement_at ) : '기록 없음'; ?> · 시·도 안의 유효 측정값을 단순평균</p>
        </div>
    </div>

    <section class="taq-stats" aria-label="측정값 요약">
        <div class="taq-stat-card">
            <span>PM2.5 범위</span>
            <strong><?php echo ! empty( $stats['pm25_min'] ) ? esc_html( $stats['pm25_min']['value'] ) : '-'; ?>~<?php echo ! empty( $stats['pm25_max'] ) ? esc_html( $stats['pm25_max']['value'] ) : '-'; ?> <small>㎍/㎥</small></strong>
            <em><?php echo ! empty( $stats['pm25_min'] ) && ! empty( $stats['pm25_max'] ) ? '최저 ' . esc_html( $stats['pm25_min']['station'] ) . ' · 최고 ' . esc_html( $stats['pm25_max']['station'] ) : '유효값 없음'; ?></em>
        </div>
        <div class="taq-stat-card">
            <span>PM10 범위</span>
            <strong><?php echo ! empty( $stats['pm10_min'] ) ? esc_html( $stats['pm10_min']['value'] ) : '-'; ?>~<?php echo ! empty( $stats['pm10_max'] ) ? esc_html( $stats['pm10_max']['value'] ) : '-'; ?> <small>㎍/㎥</small></strong>
            <em><?php echo ! empty( $stats['pm10_min'] ) && ! empty( $stats['pm10_max'] ) ? '최저 ' . esc_html( $stats['pm10_min']['station'] ) . ' · 최고 ' . esc_html( $stats['pm10_max']['station'] ) : '유효값 없음'; ?></em>
        </div>
        <div class="taq-stat-card">
            <span>나쁨 이상 측정소</span>
            <strong><?php echo esc_html( $stats['bad_station_count'] ?? 0 ); ?> <small>곳</small></strong>
            <em>PM10 또는 PM2.5 기준</em>
        </div>
        <div class="taq-stat-card">
            <span>유효 데이터</span>
            <strong><?php echo esc_html( $stats['valid_pm25'] ?? 0 ); ?>/<?php echo esc_html( $data['count'] ); ?> <small>곳</small></strong>
            <em>PM2.5 기준 · PM10 <?php echo esc_html( $stats['valid_pm10'] ?? 0 ); ?>곳</em>
        </div>
    </section>

    <div class="taq-interpretation">
        <strong>가까운 측정소를 기준으로 확인하세요.</strong>
        <p>위 평균은 이 시·도에서 응답한 측정소의 단순평균이며 개인의 위치별 노출량이나 예보가 아닙니다. 표에서 생활권과 가까운 측정소를 확인하고, 건강·외출 판단은 <a href="https://m.airkorea.or.kr/info/behaviorInfo1" target="_blank" rel="noopener noreferrer">에어코리아 공식 행동요령</a>을 함께 참고하세요.</p>
    </div>

    <!-- Complete station table -->
    <section class="taq-stations" aria-labelledby="<?php echo esc_attr( $table_title_id ); ?>">
        <div class="taq-stations-header">
            <h3 id="<?php echo esc_attr( $table_title_id ); ?>">측정소별 실제 측정값</h3>
            <p id="<?php echo esc_attr( $table_help_id ); ?>">전체 <?php echo esc_html( $data['count'] ); ?>개 측정소입니다. 표 안에서 위아래와 좌우로 이동할 수 있습니다.</p>
            <div class="taq-table-tools" aria-label="측정소 표 도구">
                <label for="<?php echo esc_attr( $filter_id ); ?>">측정소 찾기</label>
                <input id="<?php echo esc_attr( $filter_id ); ?>" class="taq-station-filter" type="search" placeholder="예: 종로구" autocomplete="off">
                <button type="button" class="taq-tool-button" data-taq-action="sort-pm25">PM2.5 높은 순</button>
                <button type="button" class="taq-tool-button" data-taq-action="sort-name">이름순</button>
                <button type="button" class="taq-tool-button" data-taq-action="download-csv">CSV 저장</button>
                <button type="button" class="taq-tool-button" data-taq-action="copy-link">지역 링크 복사</button>
            </div>
            <p class="taq-tool-status" id="<?php echo esc_attr( $status_id ); ?>" aria-live="polite"></p>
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
                        $station_ts = nalkkul_aq_measurement_timestamp( $st['dataTime'] ?? '' );
                        $station_time = $station_ts ? wp_date( 'Y-m-d H:i', $station_ts, new DateTimeZone( 'Asia/Seoul' ) ) : '';
                        $source_time = is_string( $st['dataTime'] ?? null ) ? $st['dataTime'] : '';
                    ?>
                    <tr data-station="<?php echo esc_attr( $st['name'] ); ?>" data-pm10="<?php echo null !== $st['pm10'] ? esc_attr( $st['pm10'] ) : ''; ?>" data-pm25="<?php echo null !== $st['pm25'] ? esc_attr( $st['pm25'] ) : ''; ?>" data-o3="<?php echo null !== $st['o3'] ? esc_attr( $st['o3'] ) : ''; ?>" data-time="<?php echo esc_attr( $station_time ); ?>" data-source-time="<?php echo esc_attr( $source_time ); ?>">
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
    .taq-selector{margin-bottom:16px;display:flex;align-items:center;gap:10px 12px;flex-wrap:wrap}
    .taq-selector label{font-size:15px;font-weight:600;color:#333}
    .taq-selector select{min-height:44px;padding:8px 14px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;background:#fff;color:#1f2937;cursor:pointer;min-width:120px}
    .taq-selector select:focus{outline:none;border-color:#1976d2;box-shadow:0 0 0 2px rgba(25,118,210,.15)}
    .taq-selector-help{flex-basis:100%;margin:0;color:#64748b;font-size:12px;line-height:1.55}
    .taq-loading{text-align:center;padding:40px;color:#64748b;font-size:14px}
    .taq-error{text-align:center;padding:40px;color:#d32f2f;font-size:14px}

    /* Data provenance and freshness */
    .taq-data-notice{display:flex;align-items:center;gap:6px 16px;flex-wrap:wrap;padding:12px 16px;margin-bottom:16px;border:1px solid #dbeafe;border-radius:10px;background:#eff6ff;color:#334155;font-size:12px;line-height:1.55}
    .taq-data-notice a{color:#1d4ed8;text-decoration:underline;text-underline-offset:2px}
    .taq-data-notice--stale{align-items:flex-start;border-color:#f59e0b;background:#fffbeb;color:#78350f}
    .taq-data-notice--stale strong{font-size:13px;color:#b45309}
    .taq-data-notice--stale a{color:#92400e}
    .taq-age-warning[hidden]{display:none}

    /* Hero */
    .taq-hero{display:flex;align-items:center;gap:24px;padding:28px 32px;background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.05);margin-bottom:16px}
    .taq-hero-circle{width:106px;height:106px;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0}
    .taq-hero-average{font-size:11px;font-weight:700;color:#475569;letter-spacing:.02em}
    .taq-hero-grade{font-size:20px;font-weight:800}
    .taq-hero-info{flex:1}
    .taq-hero-city{font-size:22px;font-weight:700;color:#222;margin:0 0 10px}
    .taq-hero-summary{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px}
    .taq-badge{display:inline-flex;align-items:center;gap:4px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600}
    .taq-badge em{font-style:normal;font-weight:600}
    .taq-hero-time{font-size:12px;color:#64748b;margin:0;line-height:1.55}

    /* Original comparison summary */
    .taq-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:0 0 16px}
    .taq-stat-card{padding:16px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;min-width:0}
    .taq-stat-card>span{display:block;color:#475569;font-size:12px;font-weight:700;margin-bottom:6px}
    .taq-stat-card>strong{display:block;color:#111827;font-size:20px;line-height:1.25}
    .taq-stat-card>strong small{font-size:11px;color:#475569}
    .taq-stat-card>em{display:block;margin-top:5px;color:#475569;font-size:11px;font-style:normal;line-height:1.45}
    .taq-interpretation{padding:15px 17px;margin-bottom:16px;border:1px solid #bfdbfe;border-radius:12px;background:#eff6ff;color:#1e3a5f}
    .taq-interpretation strong{display:block;margin-bottom:4px;color:#1e3a5f;font-size:14px}
    .taq-interpretation p{margin:0;font-size:12px;line-height:1.65}
    .taq-interpretation a{color:#1d4ed8;font-weight:700;text-decoration:underline;text-underline-offset:2px}

    /* Complete station table */
    .taq-stations{overflow:hidden;background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.05)}
    .taq-stations-header{padding:16px 18px 12px}
    .taq-stations-header h3{margin:0 0 4px;color:#222;font-size:17px;line-height:1.4}
    .taq-stations-header p{margin:0;color:#64748b;font-size:12px;line-height:1.5}
    .taq-table-tools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:13px}
    .taq-table-tools label{font-size:12px;font-weight:700;color:#334155}
    .taq-station-filter{min-width:150px;min-height:40px;padding:8px 11px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#111827;font-size:13px}
    .taq-station-filter:focus,.taq-tool-button:focus{outline:3px solid rgba(37,99,235,.25);outline-offset:1px;border-color:#2563eb}
    .taq-tool-button{min-height:40px;padding:8px 11px;border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;color:#1e293b;font-size:12px;font-weight:700;cursor:pointer}
    .taq-tool-button:hover{background:#e2e8f0;border-color:#94a3b8}
    .taq-tool-status{min-height:18px;margin-top:7px!important;color:#1e3a5f!important;font-weight:600}
    .taq-table-scroll{max-height:620px;overflow:auto;border-top:1px solid #e5e7eb;overscroll-behavior:contain;scrollbar-gutter:stable}
    .taq-table-scroll:focus{outline:3px solid rgba(25,118,210,.3);outline-offset:-3px}
    .taq-table{width:100%;min-width:700px;border:0;border-collapse:separate;border-spacing:0;margin:0;background:#fff;font-size:13px}
    .taq-table th,.taq-table td{padding:9px 12px;border:0;border-bottom:1px solid #eef2f7;text-align:left;vertical-align:middle;white-space:nowrap}
    .taq-table thead th{position:sticky;top:0;z-index:2;background:#f8fafc;color:#475569;font-size:11px;font-weight:700;letter-spacing:.01em}
    .taq-table thead th:first-child{left:0;z-index:4}
    .taq-table tbody th{position:sticky;left:0;z-index:1;min-width:105px;background:#fff;color:#1f2937;font-weight:700}
    .taq-table tbody tr:hover td,.taq-table tbody tr:hover th{background:#f8fafc}
    .taq-table tbody tr:last-child th,.taq-table tbody tr:last-child td{border-bottom:0}
    .taq-unit{display:block;color:#475569;font-size:10px;font-weight:600}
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
        .taq-hero-average{font-size:10px}
        .taq-data-notice{display:block;padding:11px 13px}
        .taq-data-notice span{display:block;margin-top:3px}
        .taq-data-notice strong+span{margin-top:5px}
        .taq-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
        .taq-stat-card{padding:13px}
        .taq-stat-card>strong{font-size:17px}
        .taq-table-tools{align-items:stretch}
        .taq-table-tools label{display:flex;align-items:center}
        .taq-station-filter{flex:1 1 150px}
        .taq-tool-button{flex:1 1 calc(50% - 8px)}
        .taq-table-scroll{max-height:520px}
        .taq-stations-header{padding:14px 15px 10px}
    }

    /* Dark mode */
    body.dark-mode .taq-hero,
    body.dark-mode .taq-stations,
    body.dark-mode .taq-stat-card{background:#1f2937;border-color:#374151;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .taq-hero-city,
    body.dark-mode .taq-stations-header h3{color:#e4e4e7}
    body.dark-mode .taq-hero-time{color:#cbd5e1}
    body.dark-mode .taq-hero-average{color:#cbd5e1}
    body.dark-mode .taq-stat-card>span,
    body.dark-mode .taq-stat-card>strong small,
    body.dark-mode .taq-stat-card>em{color:#cbd5e1}
    body.dark-mode .taq-stat-card>strong{color:#f8fafc}
    body.dark-mode .taq-interpretation{background:#172554;border-color:#1e3a8a;color:#bfdbfe}
    body.dark-mode .taq-interpretation strong{color:#dbeafe}
    body.dark-mode .taq-interpretation a{color:#bfdbfe}
    body.dark-mode .taq-selector label{color:#e4e4e7}
    body.dark-mode .taq-selector select{background:#374151;color:#e4e4e7;border-color:#4b5563}
    body.dark-mode .taq-loading{color:#9ca3af}
    body.dark-mode .taq-data-notice{background:#172554;border-color:#1e3a8a;color:#bfdbfe}
    body.dark-mode .taq-data-notice a{color:#bfdbfe}
    body.dark-mode .taq-data-notice--stale{background:#422006;border-color:#92400e;color:#fde68a}
    body.dark-mode .taq-data-notice--stale strong,
    body.dark-mode .taq-data-notice--stale a{color:#fcd34d}
    body.dark-mode .taq-stations-header p{color:#94a3b8}
    body.dark-mode .taq-table-tools label{color:#e2e8f0}
    body.dark-mode .taq-station-filter,
    body.dark-mode .taq-tool-button{background:#111827;border-color:#4b5563;color:#e5e7eb}
    body.dark-mode .taq-tool-button:hover{background:#273449}
    body.dark-mode .taq-tool-status{color:#bfdbfe!important}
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
    body.dark-mode .taq-hero-circle,
    body.dark-mode .taq-badge,
    body.dark-mode .taq-status{opacity:1}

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

    if ( isset( $_GET['sido'] ) ) {
        $requested_sido = sanitize_text_field( wp_unslash( $_GET['sido'] ) );
        if ( in_array( $requested_sido, nalkkul_aq_sido_list(), true ) ) {
            $sido = $requested_sido;
        }
    }

    if ( ! in_array( $sido, nalkkul_aq_sido_list(), true ) ) {
        $sido = '서울';
    }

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
            <p class="taq-selector-help">지역을 바꾸면 해당 시·도의 전체 측정소를 다시 불러옵니다. 결과 표에서 측정소를 검색하거나 CSV로 저장할 수 있습니다.</p>
        </div>

        <div id="taq-content" aria-busy="false">
            <?php if ( is_wp_error( $data ) ) : ?>
                <div class="taq-error"><?php echo esc_html( $data->get_error_message() ); ?></div>
            <?php else : ?>
                <?php nalkkul_aq_render_content( $data ); ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function(){
        var wrap = document.getElementById('taq-wrap');
        var sel = document.getElementById('taq-sido');
        var box = document.getElementById('taq-content');
        var spinner = document.getElementById('taq-spinner');
        if(!wrap||!sel||!box) return;
        var displayedSido = sel.value;

        // An open tab can outlive its data. Warn locally without auto-refreshing ads/API calls.
        function checkAge(){
            var notice = box.querySelector('.taq-age-warning');
            if(!notice) return;
            var measured = Number(notice.dataset.measuredAt);
            var alreadyStale = box.querySelector('.taq-data-notice--stale:not(.taq-age-warning)');
            notice.hidden = !!alreadyStale || !measured || Date.now()/1000 - measured <= 7200;
        }
        checkAge();
        setInterval(checkAge, 60000);
        document.addEventListener('visibilitychange', checkAge);

        function setStatus(message){
            var status = box.querySelector('.taq-tool-status');
            if(status) status.textContent = message || '';
        }

        function rows(){
            return Array.prototype.slice.call(box.querySelectorAll('.taq-table tbody tr'));
        }

        function applyFilter(value){
            var query = (value || '').trim().toLocaleLowerCase('ko-KR');
            var visible = 0;
            rows().forEach(function(row){
                var matches = !query || (row.dataset.station || '').toLocaleLowerCase('ko-KR').indexOf(query) !== -1;
                row.hidden = !matches;
                if(matches) visible++;
            });
            setStatus(query ? visible + '개 측정소가 표시됩니다.' : '');
        }

        function sortRows(mode){
            var tbody = box.querySelector('.taq-table tbody');
            if(!tbody) return;
            var sorted = rows().sort(function(a,b){
                if(mode === 'pm25'){
                    var av = a.dataset.pm25 === '' ? -1 : Number(a.dataset.pm25);
                    var bv = b.dataset.pm25 === '' ? -1 : Number(b.dataset.pm25);
                    if(bv !== av) return bv - av;
                }
                return (a.dataset.station || '').localeCompare(b.dataset.station || '', 'ko-KR');
            });
            sorted.forEach(function(row){ tbody.appendChild(row); });
            setStatus(mode === 'pm25' ? 'PM2.5가 높은 측정소 순으로 정렬했습니다.' : '측정소 이름순으로 정렬했습니다.');
        }

        function csvCell(value){
            var text = String(value == null ? '' : value);
            if(/^[=+\-@]/.test(text)) text = "'" + text;
            return '"' + text.replace(/"/g, '""') + '"';
        }

        function downloadCsv(){
            var lines = [ ['지역','측정소','PM10(㎍/㎥)','PM2.5(㎍/㎥)','오존(ppm)','측정 시각(KST)'].map(csvCell).join(',') ];
            rows().filter(function(row){ return !row.hidden; }).forEach(function(row){
                lines.push([sel.value,row.dataset.station,row.dataset.pm10,row.dataset.pm25,row.dataset.o3,row.dataset.time].map(csvCell).join(','));
            });
            var blob = new Blob(['\ufeff' + lines.join('\r\n')], {type:'text/csv;charset=utf-8'});
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'nalkkul-air-quality-' + sel.value + '.csv';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function(){ URL.revokeObjectURL(link.href); }, 0);
            setStatus('현재 표시 중인 측정소 데이터를 CSV로 저장했습니다.');
        }

        function currentRegionUrl(){
            var url = new URL(window.location.href);
            url.searchParams.set('sido', sel.value);
            return url;
        }

        function updateRegionUrl(){
            var url = currentRegionUrl();
            window.history.replaceState({}, '', url.pathname + url.search + url.hash);
        }

        function copyRegionUrl(){
            var url = currentRegionUrl().toString();
            if(navigator.clipboard && window.isSecureContext){
                navigator.clipboard.writeText(url).then(function(){ setStatus(sel.value + ' 지역 링크를 복사했습니다.'); }, function(){ setStatus('링크를 복사하지 못했습니다. 주소창의 URL을 복사해 주세요.'); });
            } else {
                var input = document.createElement('textarea');
                input.value = url;
                input.setAttribute('readonly', '');
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.appendChild(input);
                input.select();
                var copied = false;
                try { copied = document.execCommand('copy'); } catch(e) {}
                input.remove();
                setStatus(copied ? sel.value + ' 지역 링크를 복사했습니다.' : '주소창의 URL을 복사해 주세요.');
            }
        }

        wrap.addEventListener('input', function(event){
            if(event.target.classList.contains('taq-station-filter')) applyFilter(event.target.value);
        });

        wrap.addEventListener('click', function(event){
            var button = event.target.closest('[data-taq-action]');
            if(!button || !wrap.contains(button)) return;
            var action = button.getAttribute('data-taq-action');
            if(action === 'sort-pm25') sortRows('pm25');
            if(action === 'sort-name') sortRows('name');
            if(action === 'download-csv') downloadCsv();
            if(action === 'copy-link') copyRegionUrl();
        });

        sel.addEventListener('change', function(){
            var sido = sel.value;
            spinner.style.display = 'inline';
            box.style.opacity = '0.5';
            box.setAttribute('aria-busy', 'true');
            sel.disabled = true;

            var xhr = new XMLHttpRequest();
            xhr.open('GET', '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>?action=nalkkul_aq_fetch&sido=' + encodeURIComponent(sido));
            xhr.timeout = 15000;
            function finish(){
                spinner.style.display = 'none';
                box.style.opacity = '1';
                box.setAttribute('aria-busy', 'false');
                sel.disabled = false;
            }
            function showError(message){
                finish();
                // Keep the previous result, selector and CSV region consistent after a failed switch.
                sel.value = displayedSido;
                var oldError = box.querySelector('.taq-request-error');
                if(oldError) oldError.remove();
                var error = document.createElement('div');
                error.className = 'taq-error taq-request-error';
                error.setAttribute('role', 'alert');
                error.textContent = message + (box.querySelector('.taq-table') ? ' 이전 지역의 자료를 유지합니다.' : '');
                box.prepend(error);
                checkAge();
            }
            xhr.onload = function(){
                finish();
                try {
                    var res = JSON.parse(xhr.responseText);
                    if(xhr.status === 200 && res.success && res.data && res.data.html){
                        box.innerHTML = res.data.html;
                        displayedSido = sido;
                        updateRegionUrl();
                        checkAge();
                        setStatus(sido + ' 측정소 데이터를 불러왔습니다.');
                    } else {
                        showError(typeof res.data === 'string' ? res.data : '데이터를 불러올 수 없습니다.');
                    }
                } catch(e){
                    showError('응답을 처리하는 중 오류가 발생했습니다.');
                }
            };
            xhr.onerror = function(){
                showError('네트워크 오류가 발생했습니다.');
            };
            xhr.ontimeout = function(){
                showError('응답 대기 시간이 초과되었습니다. 잠시 후 다시 확인해 주세요.');
            };
            xhr.send();
        });
    })();
    </script>
    <?php
    return ob_get_clean();
}
