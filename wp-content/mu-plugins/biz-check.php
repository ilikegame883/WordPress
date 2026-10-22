<?php
/**
 * Plugin Name: Thisgun Biz Check (사업자등록 상태조회)
 * Description: 국세청 사업자등록정보 상태조회 및 진위확인 (shortcode: [nalkkul_bizcheck])
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

define( 'NALKKUL_BIZ_API_STATUS_URL', 'https://api.odcloud.kr/api/nts-businessman/v1/status' );
define( 'NALKKUL_BIZ_API_VALIDATE_URL', 'https://api.odcloud.kr/api/nts-businessman/v1/validate' );
if ( ! defined( 'NALKKUL_CACHE_BIZ' ) ) { define( 'NALKKUL_CACHE_BIZ', 600 ); }
define( 'NALKKUL_BIZ_RATE_LIMIT', 30 );

add_action( 'template_redirect', function () {
    if ( is_page( 665 ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
        nocache_headers();
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    }
}, 0 );

function nalkkul_biz_stt_map() {
    return array(
        '01' => array( 'label' => '계속사업자', 'desc' => '등록 상태이며 실제 영업·신용 보증 아님', 'color' => '#16a34a', 'bg' => '#dcfce7', 'icon' => '&#10003;' ),
        '02' => array( 'label' => '휴업자',     'desc' => '휴업 상태',    'color' => '#ea580c', 'bg' => '#fff7ed', 'icon' => '&#9888;' ),
        '03' => array( 'label' => '폐업자',     'desc' => '폐업 상태',    'color' => '#dc2626', 'bg' => '#fef2f2', 'icon' => '&#10007;' ),
    );
}

function nalkkul_biz_tax_type_map() {
    return array(
        '01' => '부가가치세 일반과세자',
        '02' => '부가가치세 간이과세자',
        '03' => '부가가치세 과세특례자',
        '04' => '부가가치세 면세사업자',
        '05' => '수익사업을 영위하지 않는 비영리법인',
        '06' => '고유번호가 부여된 단체',
        '07' => '부가가치세 간이과세자(세금계산서 발급사업자)',
    );
}

/**
 * Sanitize business number to 10 digits only.
 */
function nalkkul_biz_sanitize_bno( $input ) {
    if ( ! is_string( $input ) ) { return ''; }
    $input = trim( $input );
    return preg_match( '/^(?:[0-9]{10}|[0-9]{3}-[0-9]{2}-[0-9]{5})$/D', $input ) ? str_replace( '-', '', $input ) : '';
}

function nalkkul_biz_valid_date( $date ) {
    return is_string( $date ) && preg_match( '/^[0-9]{8}$/D', $date )
        && checkdate( (int) substr( $date, 4, 2 ), (int) substr( $date, 6, 2 ), (int) substr( $date, 0, 4 ) );
}

/** Reject the whole input on an invalid fragment; never silently drop it. */
function nalkkul_biz_parse_bnos( $raw ) {
    if ( ! is_string( $raw ) || strlen( $raw ) > 200 || '' === trim( $raw ) ) {
        return new WP_Error( 'bad_input', '사업자등록번호를 입력해주세요. (최대 5개)' );
    }
    $parts = preg_split( '/[\s,]+/', trim( $raw ), -1, PREG_SPLIT_NO_EMPTY );
    if ( count( $parts ) > 5 ) { return new WP_Error( 'bad_input', '한 번에 최대 5개까지 조회할 수 있습니다.' ); }
    $b_nos = array();
    foreach ( $parts as $part ) {
        $digits = nalkkul_biz_sanitize_bno( $part );
        if ( '' === $digits ) { return new WP_Error( 'bad_input', '입력한 모든 번호를 확인해주세요. 숫자 10자리 또는 000-00-00000 형식만 가능합니다.' ); }
        $b_nos[] = $digits;
    }
    return array_values( array_unique( $b_nos ) );
}

/** Validate the provider envelope before interpreting or caching any row. No raw errors/echoed personal fields. */
function nalkkul_biz_read_response( $resp, $b_nos, $validate = false ) {
    if ( is_wp_error( $resp ) ) {
        return new WP_Error( 'api_fail', '국세청 조회 서비스에 연결하지 못했습니다. 잠시 후 다시 시도해주세요.' );
    }
    $code = wp_remote_retrieve_response_code( $resp );
    if ( 200 !== $code ) {
        return new WP_Error( 'api_fail', '국세청 조회 서비스 응답 오류 (HTTP ' . (int) $code . '). 조회 결과 없음이나 진위 불일치가 아닙니다.' );
    }
    $body = json_decode( wp_remote_retrieve_body( $resp ), true );
    if ( ! is_array( $body ) || 'OK' !== ( $body['status_code'] ?? null ) ) {
        return new WP_Error( 'api_error', '국세청 조회 서비스에서 정상 응답을 받지 못했습니다. 조회 결과 없음이나 진위 불일치가 아닙니다.' );
    }
    $data = $body['data'] ?? null;
    if ( ! is_array( $data ) || ! array_is_list( $data ) || count( $data ) !== count( $b_nos ) ) {
        return new WP_Error( 'bad_response', '국세청 응답 건수와 요청이 일치하지 않아 결과를 확인할 수 없습니다.' );
    }
    foreach ( array( 'request_cnt', $validate ? 'valid_cnt' : 'match_cnt' ) as $field ) {
        if ( isset( $body[ $field ] ) && ( ! is_int( $body[ $field ] ) || $body[ $field ] < 0 || $body[ $field ] > count( $b_nos ) ) ) {
            return new WP_Error( 'bad_response', '국세청 응답의 건수 형식을 확인할 수 없습니다.' );
        }
    }
    if ( isset( $body['request_cnt'] ) && $body['request_cnt'] !== count( $b_nos ) ) {
        return new WP_Error( 'bad_response', '국세청 응답의 요청 건수가 일치하지 않습니다.' );
    }
    $rows = array();
    foreach ( $data as $row ) {
        $bno = $row['b_no'] ?? null;
        if ( ! is_array( $row ) || ! is_string( $bno ) || ! in_array( $bno, $b_nos, true ) || isset( $rows[ $bno ] ) ) {
            return new WP_Error( 'bad_response', '국세청 응답의 사업자번호가 요청과 일치하지 않습니다.' );
        }
        $fields = $validate ? array( 'b_no', 'valid', 'valid_msg' )
            : array( 'b_no', 'b_stt', 'b_stt_cd', 'tax_type', 'tax_type_cd', 'end_dt', 'utcc_yn' );
        $clean = array();
        foreach ( $fields as $field ) {
            if ( isset( $row[ $field ] ) && ! is_string( $row[ $field ] ) ) {
                return new WP_Error( 'bad_response', '국세청 응답 항목의 형식이 올바르지 않습니다.' );
            }
            $clean[ $field ] = $row[ $field ] ?? '';
        }
        if ( $validate ) {
            if ( '' === $clean['valid'] || ( '01' === $clean['valid'] && ( $row['status']['b_no'] ?? null ) !== $bno ) ) {
                return new WP_Error( 'bad_response', '국세청 진위 응답의 필수 항목을 확인할 수 없습니다.' );
            }
        } elseif ( ! isset( $row['b_stt_cd'], $row['tax_type'] ) || ( '' === $clean['b_stt_cd'] && '' === trim( $clean['tax_type'] ) ) ) {
            return new WP_Error( 'bad_response', '국세청 상태 응답의 필수 항목을 확인할 수 없습니다.' );
        }
        // Only validated, allowlisted fields leave this helper; request_param is deliberately discarded.
        $clean['_nalkkul_fetched_at'] = gmdate( 'Y-m-d H:i:s', time() + 9 * 3600 ) . ' KST';
        $rows[ $bno ] = $clean;
    }
    if ( $validate && isset( $body['valid_cnt'] ) && $body['valid_cnt'] !== count( array_filter( $rows, fn( $row ) => '01' === $row['valid'] ) ) ) {
        return new WP_Error( 'bad_response', '국세청 진위 응답의 확인 건수가 일치하지 않습니다.' );
    }
    return array_map( fn( $bno ) => $rows[ $bno ], $b_nos );
}

/**
 * Format business number as XXX-XX-XXXXX.
 */
function nalkkul_biz_format_bno( $digits ) {
    if ( strlen( $digits ) !== 10 ) {
        return $digits;
    }
    return substr( $digits, 0, 3 ) . '-' . substr( $digits, 3, 2 ) . '-' . substr( $digits, 5, 5 );
}

/**
 * Rate limiting per IP (using transients).
 */
function nalkkul_biz_check_rate_limit() {
    $ip   = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key  = 'nalkkul_biz_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_BIZ_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/* ──────────────────────────────────────────────
 *  2. API Call: Status Check (상태조회)
 * ────────────────────────────────────────────── */

function nalkkul_biz_fetch_status( $b_nos ) {
    if ( ! is_array( $b_nos ) || ! array_is_list( $b_nos ) || ! $b_nos || count( $b_nos ) > 5
        || count( array_unique( $b_nos, SORT_REGULAR ) ) !== count( $b_nos ) ) {
        return new WP_Error( 'bad_input', '중복 없는 사업자번호를 1~5개 입력해주세요.' );
    }
    foreach ( $b_nos as $bno ) {
        if ( ! is_string( $bno ) || ! preg_match( '/^[0-9]{10}$/D', $bno ) ) { return new WP_Error( 'bad_input', '사업자번호는 숫자 10자리여야 합니다.' ); }
    }
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    // Check cache for single queries
    if ( count( $b_nos ) === 1 ) {
        $cache_key = 'nalkkul_biz_st_v2_' . md5( $b_nos[0] );
        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            return $cached;
        }
    }

    $url = NALKKUL_BIZ_API_STATUS_URL . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY );

    $resp = wp_remote_post( $url, array(
        'timeout' => 15,
        'redirection' => 0,
        'limit_response_size' => 1048576,
        'headers' => array( 'Content-Type' => 'application/json' ),
        'body'    => wp_json_encode( array( 'b_no' => $b_nos ) ),
    ) );

    $data = nalkkul_biz_read_response( $resp, $b_nos );
    if ( is_wp_error( $data ) ) { return $data; }

    // Cache individual results
    foreach ( $data as $item ) {
        $bno = $item['b_no'] ?? '';
        set_transient( 'nalkkul_biz_st_v2_' . md5( $bno ), array( $item ), NALKKUL_CACHE_BIZ );
    }

    return $data;
}

/* ──────────────────────────────────────────────
 *  3. API Call: Authenticity Verification (진위확인)
 * ────────────────────────────────────────────── */

function nalkkul_biz_fetch_validate( $businesses ) {
    if ( ! is_array( $businesses ) || ! array_is_list( $businesses ) || 1 !== count( $businesses ) ) {
        return new WP_Error( 'bad_input', '진위확인은 한 번에 한 사업자만 지원합니다.' );
    }
    $input = $businesses[0];
    if ( ! is_array( $input ) || ! is_string( $input['b_no'] ?? null ) || ! preg_match( '/^[0-9]{10}$/D', $input['b_no'] )
        || ! nalkkul_biz_valid_date( $input['start_dt'] ?? null ) || ! is_string( $input['p_nm'] ?? null )
        || '' === trim( $input['p_nm'] ) || mb_strlen( $input['p_nm'] ) > 100 ) {
        return new WP_Error( 'bad_input', '사업자번호, 달력상 유효한 개업일자, 대표자 성명을 확인해주세요.' );
    }
    // The UI supports only the three required fields; unused optional filters are omitted.
    $businesses = array( array_intersect_key( $input, array_flip( array( 'b_no', 'start_dt', 'p_nm' ) ) ) );
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    $url = NALKKUL_BIZ_API_VALIDATE_URL . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY );

    $resp = wp_remote_post( $url, array(
        'timeout' => 15,
        'redirection' => 0,
        'limit_response_size' => 1048576,
        'headers' => array( 'Content-Type' => 'application/json' ),
        'body'    => wp_json_encode( array( 'businesses' => $businesses ) ),
    ) );

    return nalkkul_biz_read_response( $resp, array( $input['b_no'] ), true );
}

/* ──────────────────────────────────────────────
 *  4. AJAX Handlers
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_biz_status',        'nalkkul_biz_ajax_status' );
add_action( 'wp_ajax_nopriv_nalkkul_biz_status',  'nalkkul_biz_ajax_status' );

function nalkkul_biz_ajax_status() {
    if ( ! check_ajax_referer( 'nalkkul_biz_nonce', 'nonce', false ) ) {
        wp_send_json_error( '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.', 403 );
    }

    if ( ! nalkkul_biz_check_rate_limit() ) {
        wp_send_json_error( '요청 한도를 초과했습니다. 잠시 후 다시 시도해주세요. (시간당 최대 ' . NALKKUL_BIZ_RATE_LIMIT . '회)' );
    }

    $raw = isset( $_POST['b_nos'] ) && is_string( $_POST['b_nos'] ) ? wp_unslash( $_POST['b_nos'] ) : '';
    $b_nos = nalkkul_biz_parse_bnos( $raw );
    if ( is_wp_error( $b_nos ) ) { wp_send_json_error( $b_nos->get_error_message() ); }

    $data = nalkkul_biz_fetch_status( $b_nos );
    if ( is_wp_error( $data ) ) {
        wp_send_json_error( $data->get_error_message() );
    }

    // Build result HTML
    ob_start();
    nalkkul_biz_render_status_results( $data );
    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html, 'data' => $data ) );
}

add_action( 'wp_ajax_nalkkul_biz_validate',        'nalkkul_biz_ajax_validate' );
add_action( 'wp_ajax_nopriv_nalkkul_biz_validate',  'nalkkul_biz_ajax_validate' );

function nalkkul_biz_ajax_validate() {
    if ( ! check_ajax_referer( 'nalkkul_biz_nonce', 'nonce', false ) ) {
        wp_send_json_error( '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.', 403 );
    }

    if ( ! nalkkul_biz_check_rate_limit() ) {
        wp_send_json_error( '요청 한도를 초과했습니다. 잠시 후 다시 시도해주세요. (시간당 최대 ' . NALKKUL_BIZ_RATE_LIMIT . '회)' );
    }

    $b_no = nalkkul_biz_sanitize_bno( isset( $_POST['b_no'] ) && is_string( $_POST['b_no'] ) ? wp_unslash( $_POST['b_no'] ) : '' );
    $start_dt = isset( $_POST['start_dt'] ) && is_string( $_POST['start_dt'] ) ? trim( wp_unslash( $_POST['start_dt'] ) ) : '';
    if ( preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $start_dt ) ) { $start_dt = str_replace( '-', '', $start_dt ); }
    $p_nm = isset( $_POST['p_nm'] ) && is_string( $_POST['p_nm'] ) ? sanitize_text_field( wp_unslash( $_POST['p_nm'] ) ) : '';

    if ( strlen( $b_no ) !== 10 ) {
        wp_send_json_error( '유효한 사업자등록번호를 입력해주세요. (10자리 숫자)' );
    }
    if ( ! nalkkul_biz_valid_date( $start_dt ) ) {
        wp_send_json_error( '개업일자를 올바르게 입력해주세요. (예: 2020-01-01)' );
    }
    if ( '' === $p_nm || mb_strlen( $p_nm ) > 100 ) {
        wp_send_json_error( '대표자 성명을 1~100글자로 입력해주세요.' );
    }

    $businesses = array(
        array(
            'b_no'     => $b_no,
            'start_dt' => $start_dt,
            'p_nm'     => $p_nm,
        ),
    );

    $data = nalkkul_biz_fetch_validate( $businesses );
    if ( is_wp_error( $data ) ) {
        wp_send_json_error( $data->get_error_message() );
    }

    ob_start();
    nalkkul_biz_render_validate_results( $data, $b_no, $p_nm );
    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html ) );
}

/* ──────────────────────────────────────────────
 *  5. Render Helpers
 * ────────────────────────────────────────────── */

function nalkkul_biz_render_status_results( $items ) {
    $stt_map = nalkkul_biz_stt_map();
    $tax_map = nalkkul_biz_tax_type_map();

    if ( empty( $items ) ) {
        echo '<div class="tgbiz-no-result">조회 결과가 없습니다.</div>';
        return;
    }

    $multiple = count( $items ) > 1;

    foreach ( $items as $item ) {
        $b_no     = $item['b_no'] ?? '';
        $b_stt_cd = $item['b_stt_cd'] ?? '';
        $b_stt    = $item['b_stt'] ?? '알 수 없음';
        $tax_type = $item['tax_type'] ?? '';
        $tax_cd   = $item['tax_type_cd'] ?? '';
        $end_dt   = $item['end_dt'] ?? '';
        $utcc_yn  = $item['utcc_yn'] ?? '';

        $stt_info = $stt_map[ $b_stt_cd ] ?? array( 'label' => '등록 상태 미확인', 'desc' => '', 'color' => '#6b7280', 'bg' => '#f3f4f6', 'icon' => '?' );

        $formatted_bno = nalkkul_biz_format_bno( $b_no );
        $formatted_end = '';
        if ( nalkkul_biz_valid_date( $end_dt ) ) {
            $formatted_end = substr( $end_dt, 0, 4 ) . '-' . substr( $end_dt, 4, 2 ) . '-' . substr( $end_dt, 6, 2 );
        }

        echo '<div class="tgbiz-result-card">';
        echo '<div class="tgbiz-result-header">';
        echo '<span class="tgbiz-bno">' . esc_html( $formatted_bno ) . '</span>';
        echo '<span class="tgbiz-badge" style="background:' . esc_attr( $stt_info['bg'] ) . ';color:' . esc_attr( $stt_info['color'] ) . ';">';
        echo '<span class="tgbiz-badge-icon">' . $stt_info['icon'] . '</span> ';
        echo esc_html( $stt_info['label'] );
        echo '</span>';
        echo '</div>';

        echo '<div class="tgbiz-result-body">';
        echo '<div class="tgbiz-result-row"><span class="tgbiz-label">사업자 상태</span><span class="tgbiz-value" style="color:' . esc_attr( $stt_info['color'] ) . ';font-weight:700;">' . esc_html( $b_stt ?: $stt_info['label'] ) . '</span></div>';

        if ( ! empty( $tax_type ) ) {
            echo '<div class="tgbiz-result-row"><span class="tgbiz-label">과세 유형</span><span class="tgbiz-value">' . esc_html( $tax_type ) . '</span></div>';
        }

        if ( $b_stt_cd === '03' && ! empty( $formatted_end ) ) {
            echo '<div class="tgbiz-result-row"><span class="tgbiz-label">폐업일</span><span class="tgbiz-value" style="color:#dc2626;">' . esc_html( $formatted_end ) . '</span></div>';
        }

        if ( $utcc_yn === 'Y' ) {
            echo '<div class="tgbiz-result-row"><span class="tgbiz-label">단위과세전환</span><span class="tgbiz-value">Y</span></div>';
        }
        echo '<p>사이트 응답 수신: ' . esc_html( $item['_nalkkul_fetched_at'] ?? '시각 미확인' ) . ' · 국세청 갱신 시각이나 현재 영업 여부가 아닙니다. 결과는 최대 ' . esc_html( (string) NALKKUL_CACHE_BIZ ) . '초 재사용됩니다.</p>';

        echo '</div>';
        echo '</div>';
    }
}

function nalkkul_biz_render_validate_results( $items, $b_no, $p_nm ) {
    if ( empty( $items ) ) {
        echo '<div class="tgbiz-no-result">조회 결과가 없습니다.</div>';
        return;
    }

    $item   = $items[0];
    $valid  = $item['valid'] ?? '';
    // Use fixed explanations, not an arbitrary provider message/echo.
    $formatted_bno = nalkkul_biz_format_bno( $b_no );

    $is_match = ( $valid === '01' );
    $known_no_match = ( $valid === '02' );
    $label = $is_match ? '일치 (확인됨)' : ( $known_no_match ? '입력 정보 일치 확인 불가 (02)' : '진위 결과 미확인' );
    $color = $is_match ? '#16a34a' : '#475569';

    echo '<div class="tgbiz-result-card">';
    echo '<div class="tgbiz-result-header">';
    echo '<span class="tgbiz-bno">' . esc_html( $formatted_bno ) . '</span>';

    if ( $is_match ) {
        echo '<span class="tgbiz-badge" style="background:#dcfce7;color:#16a34a;"><span class="tgbiz-badge-icon">&#10003;</span> 일치</span>';
    } else {
        echo '<span class="tgbiz-badge" style="background:#f1f5f9;color:#475569;">확인 불가</span>';
    }

    echo '</div>';
    echo '<div class="tgbiz-result-body">';
    echo '<div class="tgbiz-result-row"><span class="tgbiz-label">대표자</span><span class="tgbiz-value">' . esc_html( $p_nm ) . '</span></div>';
    echo '<div class="tgbiz-result-row"><span class="tgbiz-label">진위확인 결과</span><span class="tgbiz-value" style="font-weight:700;color:' . $color . ';">' . esc_html( $label ) . '</span></div>';
    echo '<p>' . esc_html( $is_match ? '보낸 세 항목의 일치 확인입니다. 거래 안전성이나 현재 영업 여부의 보증은 아닙니다.' : ( $known_no_match ? '국세청 응답은 ‘확인할 수 없습니다’입니다. 입력 오류·미반영·삭제 등 원인을 이 결과만으로 구분할 수 없으며 사기나 허위 사업자라는 뜻이 아닙니다.' : '알려진 진위 결과 코드가 아닙니다. 일치나 불일치로 판정하지 않았습니다.' ) ) . '</p>';
    echo '<p>사이트 응답 수신: ' . esc_html( $item['_nalkkul_fetched_at'] ?? '시각 미확인' ) . ' · 진위 결과는 서버에 캐시하지 않습니다.</p>';

    echo '</div>';
    echo '</div>';
}

/* ──────────────────────────────────────────────
 *  6. Shortcode
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_bizcheck', 'nalkkul_biz_shortcode' );

function nalkkul_biz_shortcode() {
    ob_start();
    nalkkul_biz_render_page();
    return ob_get_clean();
}

function nalkkul_biz_render_page() {
    $nonce = wp_create_nonce( 'nalkkul_biz_nonce' );
    ?>
    <div id="tgbiz-app" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">

        <!-- Hero -->
        <div class="tgbiz-hero">
            <div class="tgbiz-hero-badge">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4"/><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20z"/></svg>
            </div>
            <h2 class="tgbiz-hero-title">사업자등록 상태조회</h2>
            <p class="tgbiz-hero-desc">국세청 등록 상태 및 입력 정보의 일치 여부를 확인합니다</p>
        </div>

        <!-- Tabs -->
        <div class="tgbiz-tabs">
            <button class="tgbiz-tab active" data-tab="status">상태조회</button>
            <button class="tgbiz-tab" data-tab="validate">진위확인</button>
        </div>

        <!-- Tab 1: 상태조회 -->
        <div class="tgbiz-panel active" id="tgbiz-panel-status">
            <div class="tgbiz-form-group">
                <label class="tgbiz-form-label" for="tgbiz-bno-input">사업자등록번호</label>
                <div class="tgbiz-input-wrap">
                    <input type="text" id="tgbiz-bno-input" class="tgbiz-input" placeholder="000-00-00000" maxlength="12" autocomplete="off">
                    <button type="button" id="tgbiz-add-more" class="tgbiz-btn-add" title="번호 추가">+</button>
                </div>
                <div id="tgbiz-extra-inputs" class="tgbiz-extra-inputs"></div>
                <p class="tgbiz-help">최대 5개까지 동시 조회 가능 (하이픈 자동 입력)</p>
            </div>
            <button type="button" id="tgbiz-btn-status" class="tgbiz-btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                조회
            </button>
        </div>

        <!-- Tab 2: 진위확인 -->
        <div class="tgbiz-panel" id="tgbiz-panel-validate">
            <div class="tgbiz-form-group">
                <label class="tgbiz-form-label" for="tgbiz-v-bno">사업자등록번호</label>
                <input type="text" id="tgbiz-v-bno" class="tgbiz-input" placeholder="000-00-00000" maxlength="12" autocomplete="off">
            </div>
            <div class="tgbiz-form-group">
                <label class="tgbiz-form-label" for="tgbiz-v-date">개업일자</label>
                <input type="date" id="tgbiz-v-date" class="tgbiz-input" placeholder="2020-01-01">
            </div>
            <div class="tgbiz-form-group">
                <label class="tgbiz-form-label" for="tgbiz-v-name">대표자 성명</label>
                <input type="text" id="tgbiz-v-name" class="tgbiz-input" placeholder="대표자 성명" maxlength="100" autocomplete="off">
            </div>
            <button type="button" id="tgbiz-btn-validate" class="tgbiz-btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4"/><rect x="3" y="3" width="18" height="18" rx="3"/></svg>
                진위확인
            </button>
        </div>

        <!-- Loading -->
        <div id="tgbiz-loading" class="tgbiz-loading" style="display:none;">
            <div class="tgbiz-spinner"></div>
            <span>조회 중...</span>
        </div>

        <!-- Results -->
        <div id="tgbiz-results" class="tgbiz-results" role="status" aria-live="polite"></div>

        <!-- Recent Queries -->
        <div id="tgbiz-recent" class="tgbiz-recent" style="display:none;">
            <h4 class="tgbiz-recent-title">최근 조회</h4>
            <div id="tgbiz-recent-list" class="tgbiz-recent-list"></div>
            <button type="button" id="tgbiz-clear-recent">이 탭의 조회 기록 지우기</button>
        </div>

        <!-- Info -->
        <div class="tgbiz-info">
            <h4>안내</h4>
            <ul>
                <li>국세청 사업자등록정보 진위확인 및 상태조회 서비스를 이용합니다.</li>
                <li>제공기관 갱신과 신규 등록 반영에 지연이 있습니다. 상태 결과는 서버에서 최대 <?php echo esc_html( (string) NALKKUL_CACHE_BIZ ); ?>초 재사용하므로 ‘실시간’ 결과가 아닙니다.</li>
                <li>번호, 진위확인의 개업일자·대표자명은 사이트 서버를 거쳐 국세청 API에 전달됩니다. 진위 결과·대표자명·개업일자를 이 도구가 서버 캐시나 최근 목록에 저장하지는 않습니다.</li>
                <li>상태조회 번호·응답은 위 시간 동안 서버 캐시에, 최근 조회 번호 최대 10개는 이 탭의 sessionStorage에 남습니다. 기록 지우기는 브라우저 목록만 지우며 서버 캐시는 지우지 않습니다. 탭을 닫으면 보통 사라지지만 브라우저의 세션 복원으로 복구될 수 있으니 공용 기기에서는 직접 지우세요.</li>
                <li>진위확인은 사업자등록증의 세 필수 항목만 지원합니다. 선택 항목을 추가 검증하거나 서류를 발급하지 않습니다. <a href="/개인정보처리방침/">정보 처리 안내</a></li>
            </ul>
        </div>
    </div>

    <style>
    /* ── Base / Reset ── */
    #tgbiz-app{max-width:680px;margin:0 auto;padding:24px 16px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Noto Sans KR',sans-serif;color:#1e293b;line-height:1.6}
    #tgbiz-app *{box-sizing:border-box}

    /* ── Hero ── */
    .tgbiz-hero{text-align:center;padding:32px 20px 24px;background:linear-gradient(135deg,#1a56db 0%,#1e40af 100%);border-radius:16px;color:#fff;margin-bottom:24px}
    .tgbiz-hero-badge{display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;background:rgba(255,255,255,.15);border-radius:50%;margin-bottom:12px}
    .tgbiz-hero-badge svg{color:#fff}
    .tgbiz-hero-title{font-size:1.6em;font-weight:800;margin:0 0 6px}
    .tgbiz-hero-desc{font-size:.95em;opacity:.85;margin:0}

    /* ── Tabs ── */
    .tgbiz-tabs{display:flex;gap:4px;background:#f1f5f9;border-radius:12px;padding:4px;margin-bottom:20px}
    .tgbiz-tab{flex:1;padding:10px 16px;border:none;background:transparent;border-radius:8px;font-size:.95em;font-weight:600;color:#64748b;cursor:pointer;transition:all .2s}
    .tgbiz-tab.active{background:#fff;color:#1a56db;box-shadow:0 1px 3px rgba(0,0,0,.1)}
    .tgbiz-tab:hover:not(.active){color:#1a56db;background:rgba(255,255,255,.5)}

    /* ── Panels ── */
    .tgbiz-panel{display:none;background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #e2e8f0}
    .tgbiz-panel.active{display:block}

    /* ── Form ── */
    .tgbiz-form-group{margin-bottom:16px}
    .tgbiz-form-label{display:block;font-size:.88em;font-weight:600;color:#475569;margin-bottom:6px}
    .tgbiz-input-wrap{display:flex;gap:8px}
    .tgbiz-input{width:100%;padding:12px 16px;border:2px solid #e2e8f0;border-radius:8px;font-size:1.05em;color:#1e293b;background:#f8fafc;transition:border-color .2s,box-shadow .2s}
    .tgbiz-input:focus{outline:none;border-color:#1a56db;box-shadow:0 0 0 3px rgba(26,86,219,.12);background:#fff}
    .tgbiz-input::placeholder{color:#94a3b8}
    .tgbiz-btn-add{width:44px;height:44px;flex-shrink:0;border:2px dashed #cbd5e1;border-radius:8px;background:transparent;font-size:1.4em;color:#64748b;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s}
    .tgbiz-btn-add:hover{border-color:#1a56db;color:#1a56db;background:#eff6ff}
    .tgbiz-extra-inputs{display:flex;flex-direction:column;gap:8px;margin-top:8px}
    .tgbiz-extra-row{display:flex;gap:8px}
    .tgbiz-extra-row .tgbiz-input{flex:1}
    .tgbiz-btn-remove{width:44px;height:44px;flex-shrink:0;border:1px solid #fecaca;border-radius:8px;background:#fef2f2;font-size:1.1em;color:#dc2626;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .2s}
    .tgbiz-btn-remove:hover{background:#fee2e2;border-color:#f87171}
    .tgbiz-help{font-size:.82em;color:#94a3b8;margin:6px 0 0}

    /* ── Primary Button ── */
    .tgbiz-btn-primary{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px;border:none;border-radius:10px;background:linear-gradient(135deg,#1a56db,#1e40af);color:#fff;font-size:1.05em;font-weight:700;cursor:pointer;margin-top:8px;transition:all .2s;box-shadow:0 2px 8px rgba(26,86,219,.25)}
    .tgbiz-btn-primary:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(26,86,219,.35)}
    .tgbiz-btn-primary:active{transform:translateY(0)}
    .tgbiz-btn-primary:disabled{opacity:.6;cursor:not-allowed;transform:none}

    /* ── Loading ── */
    .tgbiz-loading{display:flex;align-items:center;justify-content:center;gap:10px;padding:24px;color:#64748b;font-size:.95em}
    .tgbiz-spinner{width:24px;height:24px;border:3px solid #e2e8f0;border-top-color:#1a56db;border-radius:50%;animation:tgbiz-spin .7s linear infinite}
    @keyframes tgbiz-spin{to{transform:rotate(360deg)}}

    /* ── Results ── */
    .tgbiz-results{margin-top:20px}
    .tgbiz-result-card{background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;margin-bottom:12px;box-shadow:0 1px 3px rgba(0,0,0,.06)}
    .tgbiz-result-header{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:#f8fafc;border-bottom:1px solid #e2e8f0;flex-wrap:wrap;gap:8px}
    .tgbiz-bno{font-size:1.1em;font-weight:700;color:#1e293b;font-variant-numeric:tabular-nums;letter-spacing:.5px}
    .tgbiz-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:.9em;font-weight:700}
    .tgbiz-badge-icon{font-size:1.1em}
    .tgbiz-result-body{padding:16px 20px}
    .tgbiz-result-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f1f5f9}
    .tgbiz-result-row:last-child{border-bottom:none}
    .tgbiz-label{font-size:.88em;color:#64748b;font-weight:500}
    .tgbiz-value{font-size:.95em;color:#1e293b;text-align:right}
    .tgbiz-no-result{text-align:center;padding:24px;color:#94a3b8;font-size:.95em}
    .tgbiz-error{background:#fef2f2;color:#dc2626;padding:14px 18px;border-radius:10px;font-size:.92em;margin-top:16px;border:1px solid #fecaca}

    /* ── Recent Queries ── */
    .tgbiz-recent{margin-top:24px;padding:16px 20px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0}
    .tgbiz-recent-title{font-size:.9em;font-weight:600;color:#64748b;margin:0 0 10px;text-transform:uppercase;letter-spacing:.5px}
    .tgbiz-recent-list{display:flex;flex-wrap:wrap;gap:8px}
    .tgbiz-recent-item{padding:6px 12px;background:#fff;border:1px solid #e2e8f0;border-radius:6px;font-size:.85em;color:#475569;cursor:pointer;transition:all .15s;font-variant-numeric:tabular-nums}
    .tgbiz-recent-item:hover{border-color:#1a56db;color:#1a56db;background:#eff6ff}

    /* ── Info box ── */
    .tgbiz-info{margin-top:24px;padding:16px 20px;background:#eff6ff;border-radius:12px;border:1px solid #bfdbfe;font-size:.85em;color:#1e40af}
    .tgbiz-info h4{margin:0 0 8px;font-size:.92em}
    .tgbiz-info ul{margin:0;padding-left:18px}
    .tgbiz-info li{margin-bottom:4px}

    /* ── Responsive ── */
    @media(max-width:600px){
        #tgbiz-app{padding:12px 8px}
        .tgbiz-hero{padding:24px 16px 20px}
        .tgbiz-hero-title{font-size:1.35em}
        .tgbiz-panel{padding:16px}
        .tgbiz-result-header{padding:12px 16px}
        .tgbiz-result-body{padding:12px 16px}
        .tgbiz-badge{font-size:.82em;padding:5px 10px}
    }

    /* ── Dark mode ── */
    @media(prefers-color-scheme:dark){
        .tgbiz-dark-compat #tgbiz-app,
        body.dark-mode #tgbiz-app,
        [data-theme="dark"] #tgbiz-app{color:#e2e8f0}

        body.dark-mode .tgbiz-hero,
        [data-theme="dark"] .tgbiz-hero{background:linear-gradient(135deg,#1e3a8a 0%,#1e40af 100%)}

        body.dark-mode .tgbiz-tabs,
        [data-theme="dark"] .tgbiz-tabs{background:#1e293b}
        body.dark-mode .tgbiz-tab,
        [data-theme="dark"] .tgbiz-tab{color:#94a3b8}
        body.dark-mode .tgbiz-tab.active,
        [data-theme="dark"] .tgbiz-tab.active{background:#334155;color:#93c5fd;box-shadow:none}

        body.dark-mode .tgbiz-panel,
        [data-theme="dark"] .tgbiz-panel{background:#1e293b;border-color:#334155}
        body.dark-mode .tgbiz-input,
        [data-theme="dark"] .tgbiz-input{background:#0f172a;border-color:#334155;color:#e2e8f0}
        body.dark-mode .tgbiz-input:focus,
        [data-theme="dark"] .tgbiz-input:focus{border-color:#3b82f6;background:#1e293b}
        body.dark-mode .tgbiz-input::placeholder,
        [data-theme="dark"] .tgbiz-input::placeholder{color:#64748b}

        body.dark-mode .tgbiz-btn-add,
        [data-theme="dark"] .tgbiz-btn-add{border-color:#475569;color:#94a3b8}
        body.dark-mode .tgbiz-btn-add:hover,
        [data-theme="dark"] .tgbiz-btn-add:hover{border-color:#3b82f6;color:#3b82f6;background:#1e3a5f}

        body.dark-mode .tgbiz-result-card,
        [data-theme="dark"] .tgbiz-result-card{background:#1e293b;border-color:#334155}
        body.dark-mode .tgbiz-result-header,
        [data-theme="dark"] .tgbiz-result-header{background:#0f172a;border-color:#334155}
        body.dark-mode .tgbiz-bno,
        [data-theme="dark"] .tgbiz-bno{color:#e2e8f0}
        body.dark-mode .tgbiz-result-row,
        [data-theme="dark"] .tgbiz-result-row{border-color:#334155}
        body.dark-mode .tgbiz-value,
        [data-theme="dark"] .tgbiz-value{color:#e2e8f0}

        body.dark-mode .tgbiz-recent,
        [data-theme="dark"] .tgbiz-recent{background:#0f172a;border-color:#334155}
        body.dark-mode .tgbiz-recent-item,
        [data-theme="dark"] .tgbiz-recent-item{background:#1e293b;border-color:#334155;color:#94a3b8}
        body.dark-mode .tgbiz-recent-item:hover,
        [data-theme="dark"] .tgbiz-recent-item:hover{border-color:#3b82f6;color:#3b82f6;background:#1e3a5f}

        body.dark-mode .tgbiz-info,
        [data-theme="dark"] .tgbiz-info{background:#1e293b;border-color:#334155;color:#93c5fd}

        body.dark-mode .tgbiz-error,
        [data-theme="dark"] .tgbiz-error{background:#450a0a;border-color:#7f1d1d;color:#fca5a5}

        body.dark-mode .tgbiz-help,
        [data-theme="dark"] .tgbiz-help{color:#64748b}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app      = document.getElementById('tgbiz-app');
        if (!app) return;

        var nonce    = app.dataset.nonce;
        var ajaxUrl  = app.dataset.ajax;
        var loading  = document.getElementById('tgbiz-loading');
        var results  = document.getElementById('tgbiz-results');
        var extraBox = document.getElementById('tgbiz-extra-inputs');
        var extraCount = 0;
        var MAX_EXTRA  = 4;

        /* ── Tab switching ── */
        var tabs   = app.querySelectorAll('.tgbiz-tab');
        var panels = app.querySelectorAll('.tgbiz-panel');
        tabs.forEach(function(tab){
            tab.addEventListener('click', function(){
                tabs.forEach(function(t){ t.classList.remove('active'); });
                panels.forEach(function(p){ p.classList.remove('active'); });
                tab.classList.add('active');
                var panel = document.getElementById('tgbiz-panel-' + tab.dataset.tab);
                if (panel) panel.classList.add('active');
                results.innerHTML = '';
            });
        });

        /* ── Auto-dash formatting ── */
        function autoDash(input){
            input.addEventListener('input', function(e){
                if (/[^0-9-]/.test(this.value)) return;
                var v = this.value.replace(/[^0-9]/g, '');
                if (v.length > 10) v = v.substring(0, 10);
                if (v.length > 5) {
                    v = v.substring(0,3) + '-' + v.substring(3,5) + '-' + v.substring(5);
                } else if (v.length > 3) {
                    v = v.substring(0,3) + '-' + v.substring(3);
                }
                this.value = v;
            });
        }

        var mainInput = document.getElementById('tgbiz-bno-input');
        autoDash(mainInput);
        autoDash(document.getElementById('tgbiz-v-bno'));

        /* ── Add more inputs ── */
        document.getElementById('tgbiz-add-more').addEventListener('click', function(){
            if (extraCount >= MAX_EXTRA) return;
            extraCount++;
            var row = document.createElement('div');
            row.className = 'tgbiz-extra-row';
            var inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'tgbiz-input';
            inp.placeholder = '000-00-00000';
            inp.maxLength = 12;
            inp.autocomplete = 'off';
            autoDash(inp);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'tgbiz-btn-remove';
            btn.innerHTML = '&times;';
            btn.addEventListener('click', function(){
                row.remove();
                extraCount--;
            });
            row.appendChild(inp);
            row.appendChild(btn);
            extraBox.appendChild(row);
            inp.focus();
        });

        /* ── Collect all business numbers ── */
        function collectBnos(){
            var nums = [];
            var inputs = [mainInput].concat(Array.from(extraBox.querySelectorAll('.tgbiz-input')));
            var invalid = false;
            inputs.forEach(function(inp){
                if (!inp.value.trim()) return;
                if (!/^(?:[0-9]{10}|[0-9]{3}-[0-9]{2}-[0-9]{5})$/.test(inp.value.trim())) { invalid = true; return; }
                var d = inp.value.replace(/[^0-9]/g, '');
                if (d.length !== 10) invalid = true;
                else if (nums.indexOf(d) === -1) nums.push(d);
            });
            return invalid ? null : nums;
        }

        /* ── Session storage for recent queries ── */
        var STORAGE_KEY = 'tgbiz_recent';
        function getRecent(){
            try {
                var list = JSON.parse(sessionStorage.getItem(STORAGE_KEY));
                return Array.isArray(list) ? list.filter(function(n){return typeof n==='string' && /^[0-9]{10}$/.test(n);}).slice(0,10) : [];
            } catch(e){ return []; }
        }
        function addRecent(bno){
            var list = getRecent();
            list = list.filter(function(x){ return x !== bno; });
            list.unshift(bno);
            if (list.length > 10) list = list.slice(0, 10);
            try { sessionStorage.setItem(STORAGE_KEY, JSON.stringify(list)); } catch(e){}
            renderRecent();
        }
        function renderRecent(){
            var list = getRecent();
            var wrap = document.getElementById('tgbiz-recent');
            var box  = document.getElementById('tgbiz-recent-list');
            if (!list.length) { wrap.style.display = 'none'; return; }
            wrap.style.display = 'block';
            box.innerHTML = '';
            list.forEach(function(bno){
                var el = document.createElement('button');
                el.type = 'button';
                el.className = 'tgbiz-recent-item';
                el.textContent = bno.replace(/(\d{3})(\d{2})(\d{5})/, '$1-$2-$3');
                el.addEventListener('click', function(){
                    mainInput.value = bno.replace(/(\d{3})(\d{2})(\d{5})/, '$1-$2-$3');
                    // Activate status tab
                    tabs[0].click();
                });
                box.appendChild(el);
            });
        }
        renderRecent();
        document.getElementById('tgbiz-clear-recent').addEventListener('click', function(){
            try { sessionStorage.removeItem(STORAGE_KEY); } catch(e){}
            renderRecent();
        });

        /* ── Show error ── */
        function showError(msg){
            results.innerHTML = '<div class="tgbiz-error">' + escapeHtml(msg) + '</div>';
        }
        function setBusy(busy){
            document.getElementById('tgbiz-btn-status').disabled = busy;
            document.getElementById('tgbiz-btn-validate').disabled = busy;
            results.setAttribute('aria-busy', busy ? 'true' : 'false');
        }
        function escapeHtml(s){
            var d = document.createElement('div');
            d.textContent = s;
            return d.innerHTML;
        }

        /* ── Status query ── */
        document.getElementById('tgbiz-btn-status').addEventListener('click', function(){
            var nums = collectBnos();
            if (nums === null) { showError('입력한 모든 번호를 확인해주세요. 일부 번호를 생략하고 조회하지 않습니다.'); return; }
            if (!nums.length) { showError('유효한 사업자등록번호를 입력해주세요. (10자리 숫자)'); return; }
            if (nums.length > 5) { showError('한 번에 최대 5개까지 조회할 수 있습니다.'); return; }

            loading.style.display = 'flex';
            results.innerHTML = '';
            setBusy(true);

            var fd = new FormData();
            fd.append('action', 'nalkkul_biz_status');
            fd.append('nonce', nonce);
            fd.append('b_nos', nums.join(','));

            fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(resp){
                    loading.style.display = 'none';
                    setBusy(false);
                    if (resp.success) {
                        results.innerHTML = resp.data.html;
                        nums.forEach(function(n){ addRecent(n); });
                    } else {
                        showError(resp.data || '조회에 실패했습니다.');
                    }
                })
                .catch(function(){
                    loading.style.display = 'none';
                    setBusy(false);
                    showError('네트워크 오류가 발생했습니다.');
                });
        });

        /* ── Enter key for status ── */
        mainInput.addEventListener('keydown', function(e){
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('tgbiz-btn-status').click();
            }
        });

        /* ── Validate query ── */
        document.getElementById('tgbiz-btn-validate').addEventListener('click', function(){
            var bno    = document.getElementById('tgbiz-v-bno').value.replace(/[^0-9]/g, '');
            if (!/^(?:[0-9]{10}|[0-9]{3}-[0-9]{2}-[0-9]{5})$/.test(document.getElementById('tgbiz-v-bno').value.trim())) { showError('사업자등록번호 형식을 확인해주세요.'); return; }
            var dateEl = document.getElementById('tgbiz-v-date');
            var nameEl = document.getElementById('tgbiz-v-name');

            if (bno.length !== 10) { showError('유효한 사업자등록번호를 입력해주세요. (10자리 숫자)'); return; }
            if (!dateEl.value || !dateEl.checkValidity()) { showError('달력상 유효한 개업일자를 선택해주세요.'); return; }
            if (!nameEl.value.trim()) { showError('대표자 성명을 입력해주세요.'); return; }

            var startDt = dateEl.value.replace(/-/g, '');
            if (startDt.length !== 8) { showError('개업일자를 올바르게 입력해주세요.'); return; }

            loading.style.display = 'flex';
            results.innerHTML = '';
            setBusy(true);

            var fd = new FormData();
            fd.append('action', 'nalkkul_biz_validate');
            fd.append('nonce', nonce);
            fd.append('b_no', bno);
            fd.append('start_dt', startDt);
            fd.append('p_nm', nameEl.value.trim());

            fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(resp){
                    loading.style.display = 'none';
                    setBusy(false);
                    if (resp.success) {
                        results.innerHTML = resp.data.html;
                        addRecent(bno);
                    } else {
                        showError(resp.data || '조회에 실패했습니다.');
                    }
                })
                .catch(function(){
                    loading.style.display = 'none';
                    setBusy(false);
                    showError('네트워크 오류가 발생했습니다.');
                });
        });

        /* ── Enter key for validate (on name field) ── */
        document.getElementById('tgbiz-v-name').addEventListener('keydown', function(e){
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('tgbiz-btn-validate').click();
            }
        });

    })();
    </script>
    <?php
}
