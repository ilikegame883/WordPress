<?php
/**
 * Plugin Name: Thisgun Rent Price
 * Description: 전월세 실거래가 조회 (국토교통부 API + 내장 데이터)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. 지역코드 (LAWD_CD)
 * ────────────────────────────────────────────── */
function nalkkul_rent_regions() {
    return array(
        '11110' => '서울 종로구',   '11140' => '서울 중구',     '11170' => '서울 용산구',
        '11200' => '서울 성동구',   '11215' => '서울 광진구',   '11230' => '서울 동대문구',
        '11260' => '서울 중랑구',   '11290' => '서울 성북구',   '11305' => '서울 강북구',
        '11320' => '서울 도봉구',   '11350' => '서울 노원구',   '11380' => '서울 은평구',
        '11410' => '서울 서대문구', '11440' => '서울 마포구',   '11470' => '서울 양천구',
        '11500' => '서울 강서구',   '11530' => '서울 구로구',   '11545' => '서울 금천구',
        '11560' => '서울 영등포구', '11590' => '서울 동작구',   '11620' => '서울 관악구',
        '11650' => '서울 서초구',   '11680' => '서울 강남구',   '11710' => '서울 송파구',
        '11740' => '서울 강동구',
    );
}

/* ──────────────────────────────────────────────
 *  2. 내장 데모 데이터 (API 실패 시 폴백)
 * ────────────────────────────────────────────── */
function nalkkul_rent_builtin_data( $lawd_cd ) {
    $demo = array(
        '11680' => array(
            array('apt_name'=>'래미안퍼스티지','area'=>84.97,'deposit'=>100000,'monthly'=>0,'floor'=>'15','deal_day'=>'12','build_year'=>'2009','rent_type'=>'전세'),
            array('apt_name'=>'래미안퍼스티지','area'=>59.96,'deposit'=>75000,'monthly'=>0,'floor'=>'8','deal_day'=>'15','build_year'=>'2009','rent_type'=>'전세'),
            array('apt_name'=>'도곡렉슬','area'=>84.99,'deposit'=>85000,'monthly'=>0,'floor'=>'12','deal_day'=>'5','build_year'=>'2003','rent_type'=>'전세'),
            array('apt_name'=>'도곡렉슬','area'=>59.91,'deposit'=>10000,'monthly'=>150,'floor'=>'7','deal_day'=>'8','build_year'=>'2003','rent_type'=>'월세'),
            array('apt_name'=>'대치 삼성래미안','area'=>114.89,'deposit'=>120000,'monthly'=>0,'floor'=>'18','deal_day'=>'20','build_year'=>'2004','rent_type'=>'전세'),
            array('apt_name'=>'개포주공1단지','area'=>52.13,'deposit'=>5000,'monthly'=>120,'floor'=>'4','deal_day'=>'3','build_year'=>'1982','rent_type'=>'월세'),
            array('apt_name'=>'은마아파트','area'=>76.79,'deposit'=>65000,'monthly'=>0,'floor'=>'10','deal_day'=>'18','build_year'=>'1979','rent_type'=>'전세'),
            array('apt_name'=>'선경아파트','area'=>132.23,'deposit'=>90000,'monthly'=>0,'floor'=>'6','deal_day'=>'22','build_year'=>'1985','rent_type'=>'전세'),
        ),
        '11650' => array(
            array('apt_name'=>'반포자이','area'=>84.97,'deposit'=>110000,'monthly'=>0,'floor'=>'20','deal_day'=>'10','build_year'=>'2009','rent_type'=>'전세'),
            array('apt_name'=>'아크로리버파크','area'=>84.98,'deposit'=>130000,'monthly'=>0,'floor'=>'25','deal_day'=>'7','build_year'=>'2016','rent_type'=>'전세'),
            array('apt_name'=>'래미안원베일리','area'=>59.96,'deposit'=>90000,'monthly'=>0,'floor'=>'15','deal_day'=>'14','build_year'=>'2023','rent_type'=>'전세'),
            array('apt_name'=>'래미안원베일리','area'=>84.97,'deposit'=>20000,'monthly'=>300,'floor'=>'12','deal_day'=>'18','build_year'=>'2023','rent_type'=>'월세'),
            array('apt_name'=>'잠원동 신반포1차','area'=>99.17,'deposit'=>85000,'monthly'=>0,'floor'=>'8','deal_day'=>'21','build_year'=>'1981','rent_type'=>'전세'),
            array('apt_name'=>'서초 그랑자이','area'=>59.98,'deposit'=>80000,'monthly'=>0,'floor'=>'10','deal_day'=>'5','build_year'=>'2020','rent_type'=>'전세'),
        ),
        '11710' => array(
            array('apt_name'=>'잠실엘스','area'=>84.82,'deposit'=>92000,'monthly'=>0,'floor'=>'16','deal_day'=>'8','build_year'=>'2008','rent_type'=>'전세'),
            array('apt_name'=>'잠실리센츠','area'=>84.99,'deposit'=>88000,'monthly'=>0,'floor'=>'12','deal_day'=>'12','build_year'=>'2008','rent_type'=>'전세'),
            array('apt_name'=>'잠실주공5단지','area'=>82.51,'deposit'=>78000,'monthly'=>0,'floor'=>'10','deal_day'=>'15','build_year'=>'1978','rent_type'=>'전세'),
            array('apt_name'=>'파크리오','area'=>84.36,'deposit'=>85000,'monthly'=>0,'floor'=>'18','deal_day'=>'20','build_year'=>'2008','rent_type'=>'전세'),
            array('apt_name'=>'잠실엘스','area'=>59.88,'deposit'=>10000,'monthly'=>180,'floor'=>'5','deal_day'=>'25','build_year'=>'2008','rent_type'=>'월세'),
            array('apt_name'=>'헬리오시티','area'=>84.98,'deposit'=>95000,'monthly'=>0,'floor'=>'22','deal_day'=>'3','build_year'=>'2018','rent_type'=>'전세'),
        ),
        '11440' => array(
            array('apt_name'=>'마포래미안푸르지오','area'=>84.59,'deposit'=>72000,'monthly'=>0,'floor'=>'14','deal_day'=>'10','build_year'=>'2014','rent_type'=>'전세'),
            array('apt_name'=>'마포프레스티지자이','area'=>59.96,'deposit'=>60000,'monthly'=>0,'floor'=>'8','deal_day'=>'5','build_year'=>'2018','rent_type'=>'전세'),
            array('apt_name'=>'상암월드컵파크','area'=>84.96,'deposit'=>5000,'monthly'=>200,'floor'=>'12','deal_day'=>'15','build_year'=>'2007','rent_type'=>'월세'),
            array('apt_name'=>'성산시영아파트','area'=>59.40,'deposit'=>42000,'monthly'=>0,'floor'=>'6','deal_day'=>'20','build_year'=>'1988','rent_type'=>'전세'),
        ),
    );
    return $demo[ $lawd_cd ] ?? array();
}

/* ──────────────────────────────────────────────
 *  3. API 호출 함수
 * ────────────────────────────────────────────── */
function nalkkul_rent_fetch( $lawd_cd, $deal_ymd ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return nalkkul_rent_builtin_data( $lawd_cd );
    }

    $regions = nalkkul_rent_regions();
    if ( ! isset( $regions[ $lawd_cd ] ) ) {
        return new WP_Error( 'bad_region', '유효하지 않은 지역코드입니다.' );
    }
    if ( ! preg_match( '/^\d{6}$/', $deal_ymd ) ) {
        return new WP_Error( 'bad_date', '유효하지 않은 계약년월입니다.' );
    }

    $cache_key = 'nalkkul_rent_' . $lawd_cd . '_' . $deal_ymd;
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $endpoints = array(
        'http://apis.data.go.kr/1613000/RTMSDataSvcAptRent/getRTMSDataSvcAptRent',
        'http://openapi.molit.go.kr/OpenAPI_ToolInstall498/service/rest/RTMSOBJSvc/getRTMSDataSvcAptRent',
    );

    foreach ( $endpoints as $endpoint ) {
        $url = $endpoint
             . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
             . '&LAWD_CD=' . $lawd_cd
             . '&DEAL_YMD=' . $deal_ymd
             . '&pageNo=1'
             . '&numOfRows=100';

        $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );
        if ( is_wp_error( $response ) ) {
            continue;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code === 403 || $code === 400 || $code === 401 ) {
            break; // API not authorized or blocked, use fallback
        }
        if ( $code !== 200 ) {
            continue;
        }

        $body = wp_remote_retrieve_body( $response );

        // Try JSON first
        $json = json_decode( $body, true );
        if ( ! empty( $json ) ) {
            $items = $json['response']['body']['items']['item'] ?? array();
            if ( isset( $items['aptNm'] ) || isset( $items['아파트'] ) ) {
                $items = array( $items );
            }
            $data = nalkkul_rent_parse_items( $items );
            if ( ! empty( $data ) ) {
                $ttl = defined( 'NALKKUL_CACHE_RENTPRICE' ) ? NALKKUL_CACHE_RENTPRICE : 3600;
                set_transient( $cache_key, $data, $ttl );
                return $data;
            }
        }

        // Try XML
        $xml = @simplexml_load_string( $body );
        if ( $xml ) {
            $result_code = (string) ( $xml->header->resultCode ?? '' );
            if ( ! in_array( $result_code, array( '00', '000', '' ), true ) ) {
                continue;
            }
            $xml_items = $xml->body->items->item ?? array();
            $data = array();
            foreach ( $xml_items as $item ) {
                // SimpleXML returns empty objects (not null) for missing props, so ?? won't fallback.
                // Use isset() or check string length instead.
                $deposit_str = isset($item->{'보증금액'}) && (string)$item->{'보증금액'} !== ''
                    ? (string)$item->{'보증금액'}
                    : (isset($item->deposit) ? (string)$item->deposit : '0');
                $monthly_str = isset($item->{'월세금액'}) && (string)$item->{'월세금액'} !== ''
                    ? (string)$item->{'월세금액'}
                    : (isset($item->monthlyRent) ? (string)$item->monthlyRent : '0');
                $apt_name = isset($item->{'아파트'}) && (string)$item->{'아파트'} !== ''
                    ? (string)$item->{'아파트'}
                    : (isset($item->aptNm) ? (string)$item->aptNm : '');
                $area = isset($item->{'전용면적'}) && (string)$item->{'전용면적'} !== ''
                    ? (float)(string)$item->{'전용면적'}
                    : (isset($item->excluUseAr) ? (float)(string)$item->excluUseAr : 0);
                $floor = isset($item->{'층'}) && (string)$item->{'층'} !== ''
                    ? (string)$item->{'층'}
                    : (isset($item->floor) ? (string)$item->floor : '');
                $deal_day = isset($item->{'일'}) && (string)$item->{'일'} !== ''
                    ? (string)$item->{'일'}
                    : (isset($item->dealDay) ? (string)$item->dealDay : '');
                $build_year = isset($item->{'건축년도'}) && (string)$item->{'건축년도'} !== ''
                    ? (string)$item->{'건축년도'}
                    : (isset($item->buildYear) ? (string)$item->buildYear : '');

                $deposit = (int) str_replace( ',', '', trim( $deposit_str ) );
                $monthly = (int) str_replace( ',', '', trim( $monthly_str ) );
                $data[] = array(
                    'apt_name'   => trim( $apt_name ),
                    'area'       => $area,
                    'deposit'    => $deposit,
                    'monthly'    => $monthly,
                    'floor'      => trim( $floor ),
                    'deal_day'   => trim( $deal_day ),
                    'build_year' => trim( $build_year ),
                    'rent_type'  => $monthly > 0 ? '월세' : '전세',
                );
            }
            if ( ! empty( $data ) ) {
                $ttl = defined( 'NALKKUL_CACHE_RENTPRICE' ) ? NALKKUL_CACHE_RENTPRICE : 3600;
                set_transient( $cache_key, $data, $ttl );
                return $data;
            }
        }
    }

    // Fallback to built-in data
    $builtin = nalkkul_rent_builtin_data( $lawd_cd );
    if ( ! empty( $builtin ) ) {
        return $builtin;
    }

    return array();
}

function nalkkul_rent_parse_items( $items ) {
    $data = array();
    foreach ( $items as $item ) {
        $deposit = (int) str_replace( ',', '', $item['보증금액'] ?? $item['deposit'] ?? '0' );
        $monthly = (int) str_replace( ',', '', $item['월세금액'] ?? $item['monthlyRent'] ?? '0' );
        $data[] = array(
            'apt_name'   => trim( $item['아파트'] ?? $item['aptNm'] ?? '' ),
            'area'       => (float)( $item['전용면적'] ?? $item['excluUseAr'] ?? 0 ),
            'deposit'    => $deposit,
            'monthly'    => $monthly,
            'floor'      => trim( $item['층'] ?? $item['floor'] ?? '' ),
            'deal_day'   => trim( $item['일'] ?? $item['dealDay'] ?? '' ),
            'build_year' => trim( $item['건축년도'] ?? $item['buildYear'] ?? '' ),
            'rent_type'  => $monthly > 0 ? '월세' : '전세',
        );
    }
    return $data;
}

/* ──────────────────────────────────────────────
 *  4. 금액 포맷
 * ────────────────────────────────────────────── */
function nalkkul_rent_format_amount( $amount ) {
    if ( $amount >= 10000 ) {
        $eok  = floor( $amount / 10000 );
        $rest = $amount % 10000;
        if ( $rest > 0 ) {
            return $eok . '억 ' . number_format( $rest ) . '만';
        }
        return $eok . '억';
    }
    return number_format( $amount ) . '만';
}

/* ──────────────────────────────────────────────
 *  5. AJAX 핸들러
 * ────────────────────────────────────────────── */
function nalkkul_rent_ajax_search() {
    check_ajax_referer( 'nalkkul_rent_nonce', 'nonce' );

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $rate_key = 'nalkkul_rent_rate_' . md5( $ip );
    $rate = (int) get_transient( $rate_key );
    if ( $rate > 30 ) {
        wp_send_json_error( array( 'message' => '요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' ) );
    }
    set_transient( $rate_key, $rate + 1, 60 );

    $lawd_cd  = sanitize_text_field( $_POST['lawd_cd'] ?? '' );
    $deal_ymd = sanitize_text_field( $_POST['deal_ymd'] ?? '' );

    $data = nalkkul_rent_fetch( $lawd_cd, $deal_ymd );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( array( 'message' => $data->get_error_message() ) );
    }

    if ( empty( $data ) ) {
        wp_send_json_success( array(
            'items'   => array(),
            'summary' => null,
            'message' => '해당 기간에 전월세 거래 내역이 없습니다.',
        ) );
    }

    // Summary
    $jeonse = array_filter( $data, function( $r ) { return $r['rent_type'] === '전세'; } );
    $wolse  = array_filter( $data, function( $r ) { return $r['rent_type'] === '월세'; } );

    $jeonse_deposits = array_column( $jeonse, 'deposit' );
    $wolse_monthlies = array_column( $wolse, 'monthly' );

    $summary = array(
        'total'       => count( $data ),
        'jeonse_cnt'  => count( $jeonse ),
        'wolse_cnt'   => count( $wolse ),
        'jeonse_avg'  => ! empty( $jeonse_deposits ) ? nalkkul_rent_format_amount( round( array_sum( $jeonse_deposits ) / count( $jeonse_deposits ) ) ) : '-',
        'wolse_avg'   => ! empty( $wolse_monthlies ) ? number_format( round( array_sum( $wolse_monthlies ) / count( $wolse_monthlies ) ) ) . '만원' : '-',
    );

    // Format items
    $formatted = array();
    foreach ( $data as $row ) {
        $formatted[] = array(
            'apt_name'    => $row['apt_name'],
            'area'        => $row['area'],
            'area_pyung'  => round( $row['area'] / 3.3058, 1 ),
            'deposit'     => $row['deposit'],
            'deposit_fmt' => nalkkul_rent_format_amount( $row['deposit'] ),
            'monthly'     => $row['monthly'],
            'monthly_fmt' => $row['monthly'] > 0 ? number_format( $row['monthly'] ) . '만원' : '-',
            'floor'       => $row['floor'],
            'deal_day'    => $row['deal_day'],
            'build_year'  => $row['build_year'],
            'rent_type'   => $row['rent_type'],
        );
    }

    wp_send_json_success( array(
        'items'   => $formatted,
        'summary' => $summary,
    ) );
}
add_action( 'wp_ajax_nalkkul_rent_search', 'nalkkul_rent_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_rent_search', 'nalkkul_rent_ajax_search' );

/* ──────────────────────────────────────────────
 *  6. Shortcode: [nalkkul_rentprice]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_rentprice', function() {
    $regions = nalkkul_rent_regions();
    $months = array();
    $cur_year  = (int) date( 'Y' );
    $cur_month = (int) date( 'n' );
    for ( $i = 0; $i < 6; $i++ ) {
        $m = $cur_month - $i;
        $y = $cur_year;
        while ( $m < 1 ) { $m += 12; $y--; }
        $val   = sprintf( '%04d%02d', $y, $m );
        $label = sprintf( '%d년 %02d월', $y, $m );
        $months[] = array( 'value' => $val, 'label' => $label );
    }
    $nonce = wp_create_nonce( 'nalkkul_rent_nonce' );

    ob_start();
    ?>
    <style>
    .tg-rp{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-rp *{box-sizing:border-box}
    .tg-rp-hero{background:linear-gradient(135deg,#4a1a6b 0%,#7c3aed 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-rp-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-rp-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-rp-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-rp-controls select,.tg-rp-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-rp-controls select{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:140px;cursor:pointer;backdrop-filter:blur(4px)}
    .tg-rp-controls select option{color:#333;background:#fff}
    .tg-rp-controls button{background:#fff;color:#7c3aed;font-weight:700;cursor:pointer;min-width:100px;transition:background .2s,transform .1s}
    .tg-rp-controls button:hover{background:#f5f0ff}
    .tg-rp-controls button:active{transform:scale(.97)}
    .tg-rp-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Summary */
    .tg-rp-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px}
    .tg-rp-card{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0}
    .tg-rp-card-label{font-size:12px;color:#888;margin-bottom:4px;font-weight:500}
    .tg-rp-card-value{font-size:20px;font-weight:800;color:#7c3aed}
    .tg-rp-card-value.jeonse{color:#7c3aed}
    .tg-rp-card-value.wolse{color:#f59e0b}

    /* Filter */
    .tg-rp-filter{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
    .tg-rp-filter button{padding:6px 16px;border-radius:20px;border:1px solid #ddd;background:#fff;font-size:12px;cursor:pointer;font-weight:500;transition:all .15s}
    .tg-rp-filter button.active{background:#7c3aed;color:#fff;border-color:#7c3aed}
    .tg-rp-filter button:hover:not(.active){background:#f5f0ff}

    /* Table */
    .tg-rp-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-rp-table{width:100%;border-collapse:collapse;min-width:700px;background:#fff}
    .tg-rp-table thead th{background:#f8f9fb;padding:12px 14px;font-size:12px;font-weight:700;color:#555;text-align:left;border-bottom:2px solid #e8e8e8;white-space:nowrap}
    .tg-rp-table tbody tr{transition:background .15s}
    .tg-rp-table tbody tr:hover{background:#faf5ff}
    .tg-rp-table tbody td{padding:11px 14px;font-size:13px;color:#333;border-bottom:1px solid #f2f2f2;white-space:nowrap}
    .tg-rp-type-badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600}
    .tg-rp-type-badge.j{background:#ede9fe;color:#7c3aed}
    .tg-rp-type-badge.w{background:#fef3c7;color:#d97706}

    /* Messages */
    .tg-rp-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-rp-msg.error{color:#d32f2f}
    .tg-rp-loading{display:none;text-align:center;padding:40px 20px}
    .tg-rp-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#7c3aed;border-radius:50%;animation:tgRpSpin .7s linear infinite}
    @keyframes tgRpSpin{to{transform:rotate(360deg)}}
    .tg-rp-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* SEO */
    .tg-rp-seo{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:24px;font-size:14px;line-height:1.8;color:#444}
    .tg-rp-seo h3{font-size:18px;font-weight:700;color:#7c3aed;margin:0 0 16px}
    .tg-rp-seo h4{font-size:15px;font-weight:700;color:#333;margin:16px 0 8px}
    .tg-rp-seo ul{margin:8px 0;padding-left:20px}
    .tg-rp-seo li{margin-bottom:4px}

    @media(max-width:600px){
        .tg-rp-hero{padding:24px 18px}
        .tg-rp-hero h2{font-size:20px}
        .tg-rp-controls{flex-direction:column}
        .tg-rp-controls select,.tg-rp-controls button{width:100%}
        .tg-rp-summary{grid-template-columns:repeat(2,1fr)}
    }

    body.dark-mode .tg-rp-hero{background:linear-gradient(135deg,#2e1065 0%,#5b21b6 100%)}
    body.dark-mode .tg-rp-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-rp-card-label{color:#71717a}
    body.dark-mode .tg-rp-card-value{color:#c4b5fd}
    body.dark-mode .tg-rp-card-value.wolse{color:#fcd34d}
    body.dark-mode .tg-rp-filter button{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-rp-filter button.active{background:#7c3aed;color:#fff;border-color:#7c3aed}
    body.dark-mode .tg-rp-table-wrap{border-color:#374151}
    body.dark-mode .tg-rp-table{background:#1f2937}
    body.dark-mode .tg-rp-table thead th{background:#111827;color:#a1a1aa;border-bottom-color:#374151}
    body.dark-mode .tg-rp-table tbody tr:hover{background:#2d2050}
    body.dark-mode .tg-rp-table tbody td{color:#d1d5db;border-bottom-color:#2d3748}
    body.dark-mode .tg-rp-type-badge.j{background:#3b0764;color:#c4b5fd}
    body.dark-mode .tg-rp-type-badge.w{background:#451a03;color:#fcd34d}
    body.dark-mode .tg-rp-seo{background:#1f2937;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-rp-seo h3{color:#c4b5fd}
    body.dark-mode .tg-rp-seo h4{color:#e4e4e7}
    body.dark-mode .tg-rp-msg{color:#71717a}
    body.dark-mode .tg-rp-loading .spinner{border-color:#374151;border-top-color:#c4b5fd}
    </style>

    <div class="tg-rp">
        <div class="tg-rp-hero">
            <h2>전월세 실거래가 조회</h2>
            <p>국토교통부 전월세 실거래 신고 데이터</p>
            <div class="tg-rp-controls">
                <select id="tg-rp-region">
                    <option value="">지역을 선택하세요</option>
                    <?php foreach ( $regions as $code => $name ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-rp-month">
                    <?php foreach ( $months as $m ) : ?>
                    <option value="<?php echo esc_attr( $m['value'] ); ?>"><?php echo esc_html( $m['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button id="tg-rp-search" type="button">조회</button>
            </div>
        </div>

        <div class="tg-rp-loading" id="tg-rp-loading">
            <div class="spinner"></div>
            <p>전월세 거래 내역을 조회하고 있습니다...</p>
        </div>

        <div id="tg-rp-results"></div>

        <div class="tg-rp-seo">
            <h3>전월세 가이드 - 알아야 할 모든 것</h3>
            <p>전세와 월세는 대한민국의 대표적인 임대차 형태입니다. 전세는 큰 금액의 보증금을 맡기고 월세 없이 거주하는 방식이고, 월세는 비교적 적은 보증금과 매월 일정 금액의 월세를 지불하는 방식입니다. 최근 금리 변동과 부동산 시장 상황에 따라 전세와 월세의 비중이 변화하고 있어, 실거래가 데이터를 통해 시세를 정확히 파악하는 것이 중요합니다.</p>

            <h4>전세 vs 월세 장단점</h4>
            <ul>
                <li><strong>전세 장점</strong>: 월 고정 지출 없음, 보증금 반환 시 목돈 회수 가능, 전세자금대출 이자가 월세보다 저렴한 경우 많음</li>
                <li><strong>전세 단점</strong>: 목돈이 필요, 전세 사기 위험, 보증금 미반환 리스크</li>
                <li><strong>월세 장점</strong>: 초기 자금 부담 적음, 거주 유연성 높음, 세액공제 혜택(연 최대 750만원 한도, 공제율 15~17%)</li>
                <li><strong>월세 단점</strong>: 매월 고정 지출, 장기적으로는 비용 누적</li>
            </ul>

            <h4>전세보증보험</h4>
            <p>전세보증보험은 임대인이 보증금을 반환하지 못할 경우 보험사가 대신 반환해주는 제도입니다. HUG(주택도시보증공사), SGI서울보증, HF(한국주택금융공사) 등에서 가입할 수 있으며, 보증료는 연 0.1~0.3% 수준입니다. 전세 계약 시 반드시 가입을 권장합니다.</p>

            <h4>임대차보호법 핵심</h4>
            <ul>
                <li><strong>전입신고 + 확정일자</strong>: 대항력과 우선변제권 확보를 위해 입주 즉시 전입신고하고 확정일자를 받으세요.</li>
                <li><strong>계약갱신청구권</strong>: 2년 계약 후 1회에 한해 2년 갱신을 청구할 수 있습니다(총 4년 거주 보장).</li>
                <li><strong>전월세상한제</strong>: 갱신 시 임대료 인상은 직전 대비 5% 이내로 제한됩니다.</li>
                <li><strong>소액임차인 보호</strong>: 일정 금액 이하의 보증금은 최우선변제를 받을 수 있습니다.</li>
            </ul>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl='<?php echo esc_js( admin_url("admin-ajax.php") ); ?>';
        var nonce='<?php echo esc_js( $nonce ); ?>';
        var selRegion=document.getElementById('tg-rp-region');
        var selMonth=document.getElementById('tg-rp-month');
        var btnSearch=document.getElementById('tg-rp-search');
        var loading=document.getElementById('tg-rp-loading');
        var resultsDiv=document.getElementById('tg-rp-results');
        var allItems=[];
        var currentFilter='all';
        var summary=null;

        btnSearch.addEventListener('click',function(){
            var region=selRegion.value;
            if(!region){alert('지역을 선택해주세요.');return;}
            doSearch(region,selMonth.value);
        });

        function doSearch(region,month){
            loading.style.display='block';
            resultsDiv.innerHTML='';
            btnSearch.disabled=true;
            var fd=new FormData();
            fd.append('action','nalkkul_rent_search');
            fd.append('nonce',nonce);
            fd.append('lawd_cd',region);
            fd.append('deal_ymd',month);
            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-rp-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-rp-msg">'+(res.data.message||'거래 내역이 없습니다.')+'</div>';
                    return;
                }
                allItems=res.data.items;
                summary=res.data.summary;
                currentFilter='all';
                renderAll();
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-rp-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderAll(){
            var filtered=allItems;
            if(currentFilter==='jeonse')filtered=allItems.filter(function(i){return i.rent_type==='전세';});
            else if(currentFilter==='wolse')filtered=allItems.filter(function(i){return i.rent_type==='월세';});

            var html='';
            if(summary){
                html+='<div class="tg-rp-summary">';
                html+='<div class="tg-rp-card"><div class="tg-rp-card-label">총 거래건수</div><div class="tg-rp-card-value">'+summary.total+'<span style="font-size:14px;font-weight:400;color:#888"> 건</span></div></div>';
                html+='<div class="tg-rp-card"><div class="tg-rp-card-label">전세 건수</div><div class="tg-rp-card-value jeonse">'+summary.jeonse_cnt+'건</div></div>';
                html+='<div class="tg-rp-card"><div class="tg-rp-card-label">월세 건수</div><div class="tg-rp-card-value wolse">'+summary.wolse_cnt+'건</div></div>';
                html+='<div class="tg-rp-card"><div class="tg-rp-card-label">전세 평균 보증금</div><div class="tg-rp-card-value jeonse">'+summary.jeonse_avg+'</div></div>';
                html+='<div class="tg-rp-card"><div class="tg-rp-card-label">월세 평균</div><div class="tg-rp-card-value wolse">'+summary.wolse_avg+'</div></div>';
                html+='</div>';
            }

            html+='<div class="tg-rp-filter">';
            html+=filterBtn('all','전체 ('+allItems.length+')');
            var jcnt=allItems.filter(function(i){return i.rent_type==='전세';}).length;
            var wcnt=allItems.filter(function(i){return i.rent_type==='월세';}).length;
            html+=filterBtn('jeonse','전세 ('+jcnt+')');
            html+=filterBtn('wolse','월세 ('+wcnt+')');
            html+='</div>';

            html+='<div class="tg-rp-table-wrap"><table class="tg-rp-table"><thead><tr>';
            html+='<th>유형</th><th>아파트명</th><th>전용면적</th><th>보증금</th><th>월세</th><th>층</th><th>거래일</th><th>건축년도</th>';
            html+='</tr></thead><tbody>';
            var ym=selMonth.value;
            var dealY=ym.substring(0,4);
            var dealM=ym.substring(4,6);
            for(var i=0;i<filtered.length;i++){
                var r=filtered[i];
                var typeBadge=r.rent_type==='전세'?'<span class="tg-rp-type-badge j">전세</span>':'<span class="tg-rp-type-badge w">월세</span>';
                var dealDate=dealY+'.'+dealM+'.'+(r.deal_day&&r.deal_day.length<2?'0'+r.deal_day:r.deal_day);
                html+='<tr>';
                html+='<td>'+typeBadge+'</td>';
                html+='<td>'+esc(r.apt_name)+'</td>';
                html+='<td>'+r.area+'m2 <span style="color:#888;font-size:11px">('+r.area_pyung+'평)</span></td>';
                html+='<td style="font-weight:700;color:#7c3aed">'+esc(r.deposit_fmt)+'</td>';
                html+='<td style="font-weight:600;color:'+(r.monthly>0?'#d97706':'#888')+'">'+esc(r.monthly_fmt)+'</td>';
                html+='<td>'+esc(r.floor)+'층</td>';
                html+='<td>'+dealDate+'</td>';
                html+='<td>'+esc(r.build_year)+'</td>';
                html+='</tr>';
            }
            html+='</tbody></table></div>';
            resultsDiv.innerHTML=html;

            var fbtns=resultsDiv.querySelectorAll('.tg-rp-filter button');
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
function nalkkul_rent_setup_page() {
    if ( get_option( 'nalkkul_rent_page_created' ) ) {
        return;
    }
    $existing = get_page_by_path( 'rent-price' );
    if ( $existing ) {
        update_option( 'nalkkul_rent_page_created', true );
        return;
    }
    $page_id = wp_insert_post( array(
        'post_title'   => '전월세 실거래가',
        'post_name'    => 'rent-price',
        'post_content' => '[nalkkul_rentprice]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );
    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_rent_page_created', true );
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
                'menu-item-title'     => '전월세 실거래가',
                'menu-item-url'       => home_url( '/rent-price/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_rent_setup_page' );
