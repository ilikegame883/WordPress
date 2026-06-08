<?php
/**
 * Plugin Name: Thisgun Parking Info
 * Description: 주차장 정보 조회 (국토교통부 API + 내장 데이터)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. 시도/시군구 데이터
 * ────────────────────────────────────────────── */
function nalkkul_parking_cities() {
    return array(
        '서울특별시' => array('강남구','강동구','강북구','강서구','관악구','광진구','구로구','금천구','노원구','도봉구','동대문구','동작구','마포구','서대문구','서초구','성동구','성북구','송파구','양천구','영등포구','용산구','은평구','종로구','중구','중랑구'),
        '부산광역시' => array('강서구','금정구','기장군','남구','동구','동래구','부산진구','북구','사상구','사하구','서구','수영구','연제구','영도구','중구','해운대구'),
        '대구광역시' => array('남구','달서구','달성군','동구','북구','서구','수성구','중구'),
        '인천광역시' => array('강화군','계양구','남동구','동구','미추홀구','부평구','서구','연수구','옹진군','중구'),
        '광주광역시' => array('광산구','남구','동구','북구','서구'),
        '대전광역시' => array('대덕구','동구','서구','유성구','중구'),
        '울산광역시' => array('남구','동구','북구','울주군','중구'),
        '세종특별자치시' => array('세종시'),
        '경기도' => array('수원시','성남시','고양시','용인시','부천시','안산시','안양시','남양주시','화성시','평택시'),
    );
}

/* ──────────────────────────────────────────────
 *  2. 내장 주차장 데이터 (API 실패 시 폴백)
 * ────────────────────────────────────────────── */
function nalkkul_parking_builtin_data() {
    return array(
        array('name'=>'종로구청 공영주차장','address'=>'서울특별시 종로구 종로1길 36','phone'=>'02-2148-2946','city'=>'서울특별시','district'=>'종로구','basic_time'=>30,'basic_fee'=>1000,'add_time'=>15,'add_fee'=>500,'capacity'=>200,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'광화문 공영주차장','address'=>'서울특별시 종로구 세종대로 172','phone'=>'02-723-6467','city'=>'서울특별시','district'=>'종로구','basic_time'=>30,'basic_fee'=>1200,'add_time'=>15,'add_fee'=>600,'capacity'=>830,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'서울역 환승주차장','address'=>'서울특별시 용산구 한강대로 405','phone'=>'02-2639-3960','city'=>'서울특별시','district'=>'용산구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>600,'type'=>'지하','category'=>'공영','hours'=>'05:00~01:00'),
        array('name'=>'코엑스 주차장','address'=>'서울특별시 강남구 영동대로 513','phone'=>'02-6000-0114','city'=>'서울특별시','district'=>'강남구','basic_time'=>30,'basic_fee'=>1500,'add_time'=>10,'add_fee'=>500,'capacity'=>4500,'type'=>'지하','category'=>'민영','hours'=>'24시간'),
        array('name'=>'잠실 공영주차장','address'=>'서울특별시 송파구 올림픽로 25','phone'=>'02-2147-2800','city'=>'서울특별시','district'=>'송파구','basic_time'=>30,'basic_fee'=>900,'add_time'=>15,'add_fee'=>450,'capacity'=>350,'type'=>'노외','category'=>'공영','hours'=>'24시간'),
        array('name'=>'여의도 환승주차장','address'=>'서울특별시 영등포구 의사당대로 1','phone'=>'02-6311-5800','city'=>'서울특별시','district'=>'영등포구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>500,'type'=>'지하','category'=>'공영','hours'=>'05:30~00:30'),
        array('name'=>'동대문 DDP 주차장','address'=>'서울특별시 중구 을지로 281','phone'=>'02-2153-0000','city'=>'서울특별시','district'=>'중구','basic_time'=>30,'basic_fee'=>1500,'add_time'=>15,'add_fee'=>750,'capacity'=>880,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'명동 공영주차장','address'=>'서울특별시 중구 퇴계로 100','phone'=>'02-2230-9750','city'=>'서울특별시','district'=>'중구','basic_time'=>30,'basic_fee'=>1500,'add_time'=>10,'add_fee'=>500,'capacity'=>250,'type'=>'지하','category'=>'공영','hours'=>'07:00~23:00'),
        array('name'=>'강남역 공영주차장','address'=>'서울특별시 강남구 강남대로 396','phone'=>'02-3423-6006','city'=>'서울특별시','district'=>'강남구','basic_time'=>30,'basic_fee'=>1200,'add_time'=>15,'add_fee'=>600,'capacity'=>320,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'노원역 환승주차장','address'=>'서울특별시 노원구 상계로 70','phone'=>'02-950-3672','city'=>'서울특별시','district'=>'노원구','basic_time'=>60,'basic_fee'=>500,'add_time'=>30,'add_fee'=>250,'capacity'=>280,'type'=>'노외','category'=>'공영','hours'=>'05:00~01:00'),
        array('name'=>'마포구청 공영주차장','address'=>'서울특별시 마포구 월드컵로 212','phone'=>'02-3153-9730','city'=>'서울특별시','district'=>'마포구','basic_time'=>30,'basic_fee'=>1000,'add_time'=>15,'add_fee'=>500,'capacity'=>200,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'홍대입구역 공영주차장','address'=>'서울특별시 마포구 양화로 160','phone'=>'02-332-7766','city'=>'서울특별시','district'=>'마포구','basic_time'=>30,'basic_fee'=>1200,'add_time'=>15,'add_fee'=>600,'capacity'=>180,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'서초구청 공영주차장','address'=>'서울특별시 서초구 남부순환로 2584','phone'=>'02-2155-6960','city'=>'서울특별시','district'=>'서초구','basic_time'=>30,'basic_fee'=>1000,'add_time'=>15,'add_fee'=>500,'capacity'=>300,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'양재역 환승주차장','address'=>'서울특별시 서초구 강남대로 201','phone'=>'02-575-5211','city'=>'서울특별시','district'=>'서초구','basic_time'=>60,'basic_fee'=>600,'add_time'=>30,'add_fee'=>300,'capacity'=>420,'type'=>'지하','category'=>'공영','hours'=>'05:30~00:30'),
        array('name'=>'구로디지털단지 주차장','address'=>'서울특별시 구로구 디지털로 300','phone'=>'02-2615-3651','city'=>'서울특별시','district'=>'구로구','basic_time'=>30,'basic_fee'=>1000,'add_time'=>15,'add_fee'=>500,'capacity'=>350,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'영등포 타임스퀘어 주차장','address'=>'서울특별시 영등포구 영중로 15','phone'=>'02-2638-2000','city'=>'서울특별시','district'=>'영등포구','basic_time'=>30,'basic_fee'=>1500,'add_time'=>10,'add_fee'=>500,'capacity'=>2800,'type'=>'지하','category'=>'민영','hours'=>'24시간'),
        array('name'=>'성동구청 공영주차장','address'=>'서울특별시 성동구 고산자로 270','phone'=>'02-2286-5114','city'=>'서울특별시','district'=>'성동구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>150,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'왕십리역 환승주차장','address'=>'서울특별시 성동구 왕십리로 206','phone'=>'02-2282-8360','city'=>'서울특별시','district'=>'성동구','basic_time'=>60,'basic_fee'=>600,'add_time'=>30,'add_fee'=>300,'capacity'=>320,'type'=>'지하','category'=>'공영','hours'=>'05:00~01:00'),
        array('name'=>'관악구청 공영주차장','address'=>'서울특별시 관악구 관악로 145','phone'=>'02-879-5114','city'=>'서울특별시','district'=>'관악구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>180,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'강동구청 공영주차장','address'=>'서울특별시 강동구 성내로 25','phone'=>'02-3425-5114','city'=>'서울특별시','district'=>'강동구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>220,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'잠실 롯데월드타워 주차장','address'=>'서울특별시 송파구 올림픽로 300','phone'=>'02-3213-5000','city'=>'서울특별시','district'=>'송파구','basic_time'=>30,'basic_fee'=>2000,'add_time'=>10,'add_fee'=>700,'capacity'=>4600,'type'=>'지하','category'=>'민영','hours'=>'24시간'),
        array('name'=>'은평구청 공영주차장','address'=>'서울특별시 은평구 은평로 195','phone'=>'02-351-6114','city'=>'서울특별시','district'=>'은평구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>170,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'도봉구청 공영주차장','address'=>'서울특별시 도봉구 마들로 656','phone'=>'02-2091-2114','city'=>'서울특별시','district'=>'도봉구','basic_time'=>30,'basic_fee'=>600,'add_time'=>15,'add_fee'=>300,'capacity'=>140,'type'=>'노외','category'=>'공영','hours'=>'24시간'),
        array('name'=>'강북구청 공영주차장','address'=>'서울특별시 강북구 도봉로 89길 39','phone'=>'02-901-6114','city'=>'서울특별시','district'=>'강북구','basic_time'=>30,'basic_fee'=>600,'add_time'=>15,'add_fee'=>300,'capacity'=>130,'type'=>'노외','category'=>'공영','hours'=>'24시간'),
        array('name'=>'광진구청 공영주차장','address'=>'서울특별시 광진구 자양로 117','phone'=>'02-450-7114','city'=>'서울특별시','district'=>'광진구','basic_time'=>30,'basic_fee'=>900,'add_time'=>15,'add_fee'=>450,'capacity'=>190,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'금천구청 공영주차장','address'=>'서울특별시 금천구 시흥대로 73길 70','phone'=>'02-2627-1114','city'=>'서울특별시','district'=>'금천구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>160,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'동작구청 공영주차장','address'=>'서울특별시 동작구 장승배기로 161','phone'=>'02-820-1114','city'=>'서울특별시','district'=>'동작구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>170,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'양천구청 공영주차장','address'=>'서울특별시 양천구 목동동로 105','phone'=>'02-2620-3114','city'=>'서울특별시','district'=>'양천구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>200,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'서대문구청 공영주차장','address'=>'서울특별시 서대문구 연희로 248','phone'=>'02-330-1114','city'=>'서울특별시','district'=>'서대문구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>160,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'중랑구청 공영주차장','address'=>'서울특별시 중랑구 봉화산로 1','phone'=>'02-2094-0114','city'=>'서울특별시','district'=>'중랑구','basic_time'=>30,'basic_fee'=>600,'add_time'=>15,'add_fee'=>300,'capacity'=>140,'type'=>'노외','category'=>'공영','hours'=>'24시간'),
        array('name'=>'강서구청 공영주차장','address'=>'서울특별시 강서구 화곡로 302','phone'=>'02-2600-6114','city'=>'서울특별시','district'=>'강서구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>200,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
        array('name'=>'성북구청 공영주차장','address'=>'서울특별시 성북구 보문로 168','phone'=>'02-2241-2114','city'=>'서울특별시','district'=>'성북구','basic_time'=>30,'basic_fee'=>800,'add_time'=>15,'add_fee'=>400,'capacity'=>160,'type'=>'지하','category'=>'공영','hours'=>'24시간'),
    );
}

/* ──────────────────────────────────────────────
 *  3. API 호출 함수
 * ────────────────────────────────────────────── */
function nalkkul_parking_fetch_api( $city, $district, $keyword = '' ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return false;
    }

    $cache_key = 'nalkkul_parking_' . md5( $city . '_' . $district . '_' . $keyword );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    // Try primary endpoint
    $endpoints = array(
        'http://apis.data.go.kr/B553881/Parking/getParkingInfo',
        'http://apis.data.go.kr/6300000/openapi/parkinfo/gethttpParkInfo',
    );

    foreach ( $endpoints as $endpoint ) {
        $params = array(
            'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
            'numOfRows'  => '30',
            'pageNo'     => '1',
            'type'       => 'json',
        );
        if ( ! empty( $keyword ) ) {
            $params['prkplceNm'] = $keyword;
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

        $response = wp_remote_get( $url, array( 'timeout' => 10 ) );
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

        $items = array();
        $raw = $body['response']['body']['items']['item'] ?? $body['items'] ?? $body['response']['body']['items'] ?? null;
        if ( ! $raw ) {
            continue;
        }

        if ( isset( $raw['prkplceNm'] ) ) {
            $raw = array( $raw );
        }

        foreach ( $raw as $item ) {
            $items[] = array(
                'name'       => trim( $item['prkplceNm'] ?? $item['parkingName'] ?? '' ),
                'address'    => trim( $item['rdnmadr'] ?? $item['lnmadr'] ?? $item['addr'] ?? '' ),
                'phone'      => trim( $item['phoneNumber'] ?? $item['tel'] ?? '' ),
                'basic_time' => (int)( $item['basicTime'] ?? $item['parkingchrgeInfo'] ?? 30 ),
                'basic_fee'  => (int)( $item['basicCharge'] ?? 0 ),
                'add_time'   => (int)( $item['addUnitTime'] ?? 15 ),
                'add_fee'    => (int)( $item['addUnitCharge'] ?? 0 ),
                'capacity'   => (int)( $item['prkcmprt'] ?? $item['cmprtCo'] ?? 0 ),
                'type'       => trim( $item['prkplceSe'] ?? '' ),
                'category'   => trim( $item['prkplceType'] ?? '공영' ),
                'hours'      => trim( $item['operDay'] ?? '' ),
                'city'       => $city,
                'district'   => $district,
            );
        }

        if ( ! empty( $items ) ) {
            $ttl = defined( 'NALKKUL_CACHE_PARKING' ) ? NALKKUL_CACHE_PARKING : 3600;
            set_transient( $cache_key, $items, $ttl );
            return $items;
        }
    }

    return false;
}

/* ──────────────────────────────────────────────
 *  4. 데이터 조회 (API 우선, 실패 시 내장 데이터)
 * ────────────────────────────────────────────── */
function nalkkul_parking_search( $city, $district, $keyword = '' ) {
    // Try API first
    $api_result = nalkkul_parking_fetch_api( $city, $district, $keyword );
    if ( ! empty( $api_result ) ) {
        return $api_result;
    }

    // Fallback to built-in data
    $data = nalkkul_parking_builtin_data();
    $filtered = array();

    foreach ( $data as $item ) {
        if ( ! empty( $city ) && $item['city'] !== $city ) {
            continue;
        }
        if ( ! empty( $district ) && $item['district'] !== $district ) {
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
function nalkkul_parking_ajax() {
    check_ajax_referer( 'nalkkul_parking_nonce', 'nonce' );

    // Rate limiting
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $rate_key = 'nalkkul_parking_rate_' . md5( $ip );
    $rate = (int) get_transient( $rate_key );
    if ( $rate > 30 ) {
        wp_send_json_error( array( 'message' => '요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' ) );
    }
    set_transient( $rate_key, $rate + 1, 60 );

    $city     = sanitize_text_field( $_POST['city'] ?? '' );
    $district = sanitize_text_field( $_POST['district'] ?? '' );
    $keyword  = sanitize_text_field( $_POST['keyword'] ?? '' );

    if ( empty( $city ) && empty( $keyword ) ) {
        wp_send_json_error( array( 'message' => '지역을 선택하거나 주차장명을 입력해주세요.' ) );
    }

    $data = nalkkul_parking_search( $city, $district, $keyword );

    if ( empty( $data ) ) {
        wp_send_json_success( array( 'items' => array(), 'message' => '검색 결과가 없습니다.', 'source' => 'none' ) );
    }

    // Determine source
    $source = 'builtin';
    if ( nalkkul_parking_fetch_api( $city, $district, $keyword ) !== false ) {
        $source = 'api';
    }

    wp_send_json_success( array(
        'items'   => $data,
        'count'   => count( $data ),
        'source'  => $source,
        'message' => '',
    ) );
}
add_action( 'wp_ajax_nalkkul_parking_search', 'nalkkul_parking_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_parking_search', 'nalkkul_parking_ajax' );

/* ──────────────────────────────────────────────
 *  6. 시군구 목록 AJAX
 * ────────────────────────────────────────────── */
function nalkkul_parking_districts_ajax() {
    check_ajax_referer( 'nalkkul_parking_nonce', 'nonce' );
    $city = sanitize_text_field( $_POST['city'] ?? '' );
    $cities = nalkkul_parking_cities();
    $districts = $cities[ $city ] ?? array();
    wp_send_json_success( array( 'districts' => $districts ) );
}
add_action( 'wp_ajax_nalkkul_parking_districts', 'nalkkul_parking_districts_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_parking_districts', 'nalkkul_parking_districts_ajax' );

/* ──────────────────────────────────────────────
 *  7. Shortcode: [nalkkul_parking]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_parking', function() {
    $cities = nalkkul_parking_cities();
    $nonce = wp_create_nonce( 'nalkkul_parking_nonce' );

    ob_start();
    ?>
    <style>
    .tg-pk{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-pk *{box-sizing:border-box}
    .tg-pk-hero{background:linear-gradient(135deg,#0077b6 0%,#00b4d8 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-pk-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-pk-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-pk-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-pk-controls select,.tg-pk-controls input,.tg-pk-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-pk-controls select,.tg-pk-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:130px;cursor:pointer;backdrop-filter:blur(4px)}
    .tg-pk-controls select option{color:#333;background:#fff}
    .tg-pk-controls input::placeholder{color:rgba(255,255,255,.6)}
    .tg-pk-controls button{background:#fff;color:#0077b6;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-pk-controls button:hover{background:#e0f7ff}
    .tg-pk-controls button:active{transform:scale(.97)}
    .tg-pk-controls button:disabled{opacity:.6;cursor:not-allowed}
    .tg-pk-divider{color:rgba(255,255,255,.5);align-self:center;font-size:12px;padding:0 4px}

    /* Calculator */
    .tg-pk-calc{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #e0f2fe;margin-bottom:20px}
    .tg-pk-calc h4{margin:0 0 12px;font-size:15px;font-weight:700;color:#0077b6}
    .tg-pk-calc-row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
    .tg-pk-calc-row label{font-size:13px;color:#555;min-width:80px}
    .tg-pk-calc-row input{padding:8px 12px;border:1px solid #ddd;border-radius:8px;font-size:14px;width:100px}
    .tg-pk-calc-row button{padding:8px 20px;border-radius:8px;border:none;background:#0077b6;color:#fff;font-weight:600;cursor:pointer;font-size:13px}
    .tg-pk-calc-row button:hover{background:#005f8f}
    .tg-pk-calc-result{margin-top:12px;padding:12px;background:#f0f9ff;border-radius:8px;font-size:15px;font-weight:700;color:#0077b6;display:none}

    /* Cards */
    .tg-pk-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;margin-bottom:20px}
    .tg-pk-card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;transition:transform .2s,box-shadow .2s}
    .tg-pk-card:hover{transform:translateY(-2px);box-shadow:0 4px 16px rgba(0,0,0,.1)}
    .tg-pk-card-head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px}
    .tg-pk-card-name{font-size:16px;font-weight:700;color:#1a1a1a;flex:1}
    .tg-pk-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;margin-left:8px;flex-shrink:0}
    .tg-pk-badge.pub{background:#e0f2fe;color:#0077b6}
    .tg-pk-badge.prv{background:#fef3c7;color:#d97706}
    .tg-pk-badge-type{display:inline-block;padding:2px 8px;border-radius:12px;font-size:10px;font-weight:500;background:#f0f0f0;color:#666;margin-left:6px}
    .tg-pk-card-addr{font-size:13px;color:#666;margin-bottom:8px;line-height:1.5}
    .tg-pk-card-info{display:grid;grid-template-columns:1fr 1fr;gap:6px;font-size:12px}
    .tg-pk-card-info dt{color:#888;font-weight:500}
    .tg-pk-card-info dd{color:#333;font-weight:600;margin:0}
    .tg-pk-card-fee{margin-top:10px;padding:10px;background:#f0f9ff;border-radius:8px}
    .tg-pk-card-fee-title{font-size:11px;color:#0077b6;font-weight:600;margin-bottom:4px}
    .tg-pk-card-fee-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px;font-size:12px}
    .tg-pk-card-fee-grid dt{color:#666}
    .tg-pk-card-fee-grid dd{color:#0077b6;font-weight:700;margin:0}
    .tg-pk-card-phone{margin-top:8px;font-size:12px;color:#0077b6}
    .tg-pk-card-phone a{color:#0077b6;text-decoration:none}

    /* Messages */
    .tg-pk-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-pk-msg.error{color:#d32f2f}
    .tg-pk-loading{display:none;text-align:center;padding:40px 20px}
    .tg-pk-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#0077b6;border-radius:50%;animation:tgPkSpin .7s linear infinite}
    @keyframes tgPkSpin{to{transform:rotate(360deg)}}
    .tg-pk-loading p{margin:12px 0 0;font-size:13px;color:#888}
    .tg-pk-count{font-size:13px;color:#888;margin-bottom:12px}

    /* SEO */
    .tg-pk-seo{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:24px;font-size:14px;line-height:1.8;color:#444}
    .tg-pk-seo h3{font-size:18px;font-weight:700;color:#0077b6;margin:0 0 16px}
    .tg-pk-seo h4{font-size:15px;font-weight:700;color:#333;margin:16px 0 8px}
    .tg-pk-seo ul{margin:8px 0;padding-left:20px}
    .tg-pk-seo li{margin-bottom:4px}

    /* Responsive */
    @media(max-width:600px){
        .tg-pk-hero{padding:24px 18px}
        .tg-pk-hero h2{font-size:20px}
        .tg-pk-controls{flex-direction:column}
        .tg-pk-controls select,.tg-pk-controls input,.tg-pk-controls button{width:100%}
        .tg-pk-grid{grid-template-columns:1fr}
        .tg-pk-calc-row{flex-direction:column;align-items:flex-start}
    }

    /* Dark mode */
    body.dark-mode .tg-pk-hero{background:linear-gradient(135deg,#003d5c 0%,#005a7a 100%)}
    body.dark-mode .tg-pk-calc{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-pk-calc h4{color:#67b7e0}
    body.dark-mode .tg-pk-calc-row label{color:#a1a1aa}
    body.dark-mode .tg-pk-calc-row input{background:#374151;border-color:#4b5563;color:#e4e4e7}
    body.dark-mode .tg-pk-calc-result{background:#1a3a4f;color:#67b7e0}
    body.dark-mode .tg-pk-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-pk-card-name{color:#e4e4e7}
    body.dark-mode .tg-pk-card-addr{color:#a1a1aa}
    body.dark-mode .tg-pk-card-info dt{color:#71717a}
    body.dark-mode .tg-pk-card-info dd{color:#d1d5db}
    body.dark-mode .tg-pk-card-fee{background:#1a3a4f}
    body.dark-mode .tg-pk-card-fee-title{color:#67b7e0}
    body.dark-mode .tg-pk-card-fee-grid dt{color:#a1a1aa}
    body.dark-mode .tg-pk-card-fee-grid dd{color:#67b7e0}
    body.dark-mode .tg-pk-card-phone a{color:#67b7e0}
    body.dark-mode .tg-pk-badge.pub{background:#0c4a6e;color:#7dd3fc}
    body.dark-mode .tg-pk-badge.prv{background:#78350f;color:#fcd34d}
    body.dark-mode .tg-pk-badge-type{background:#374151;color:#a1a1aa}
    body.dark-mode .tg-pk-seo{background:#1f2937;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-pk-seo h3{color:#67b7e0}
    body.dark-mode .tg-pk-seo h4{color:#e4e4e7}
    body.dark-mode .tg-pk-msg{color:#71717a}
    body.dark-mode .tg-pk-loading .spinner{border-color:#374151;border-top-color:#67b7e0}
    </style>

    <div class="tg-pk">
        <div class="tg-pk-hero">
            <h2>주차장 찾기</h2>
            <p>전국 공영/민영 주차장 정보를 한눈에 확인하세요</p>
            <div class="tg-pk-controls">
                <select id="tg-pk-city">
                    <option value="">시/도 선택</option>
                    <?php foreach ( array_keys( $cities ) as $c ) : ?>
                    <option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-pk-district" disabled>
                    <option value="">시/군/구 선택</option>
                </select>
                <span class="tg-pk-divider">또는</span>
                <input type="text" id="tg-pk-keyword" placeholder="주차장명 검색" maxlength="50">
                <button id="tg-pk-search" type="button">검색</button>
            </div>
        </div>

        <!-- 요금 계산기 -->
        <div class="tg-pk-calc">
            <h4>주차 요금 계산기</h4>
            <div class="tg-pk-calc-row">
                <label>기본시간(분)</label>
                <input type="number" id="tg-pk-calc-bt" value="30" min="1" max="120">
                <label>기본요금(원)</label>
                <input type="number" id="tg-pk-calc-bf" value="1000" min="0" step="100">
                <label>추가시간(분)</label>
                <input type="number" id="tg-pk-calc-at" value="15" min="1" max="60">
                <label>추가요금(원)</label>
                <input type="number" id="tg-pk-calc-af" value="500" min="0" step="100">
                <label>주차시간(분)</label>
                <input type="number" id="tg-pk-calc-dur" value="60" min="1" max="1440">
                <button type="button" id="tg-pk-calc-btn">계산</button>
            </div>
            <div class="tg-pk-calc-result" id="tg-pk-calc-result"></div>
        </div>

        <div class="tg-pk-loading" id="tg-pk-loading">
            <div class="spinner"></div>
            <p>주차장 정보를 검색하고 있습니다...</p>
        </div>

        <div id="tg-pk-results"></div>

        <div class="tg-pk-seo">
            <h3>주차장 이용 가이드 & 요금 절약 팁</h3>
            <p>자동차로 외출할 때 가장 신경 쓰이는 것 중 하나가 바로 주차입니다. 특히 서울을 비롯한 대도시에서는 주차 공간이 부족하고 요금도 만만치 않아, 사전에 주차장 위치와 요금 정보를 파악하는 것이 매우 중요합니다. 이 서비스에서는 전국 주요 공영주차장과 민영주차장의 위치, 운영시간, 요금 정보를 한눈에 확인할 수 있습니다.</p>

            <h4>공영주차장 vs 민영주차장</h4>
            <p>공영주차장은 지방자치단체에서 운영하는 주차장으로, 민영주차장에 비해 요금이 저렴한 것이 가장 큰 장점입니다. 서울시 공영주차장의 경우 기본 30분에 1,000원 내외이며, 민영주차장은 같은 시간에 1,500~3,000원까지 다양합니다. 또한 공영주차장은 장애인, 국가유공자, 다자녀 가구 등에 대한 요금 감면 혜택이 있습니다.</p>

            <h4>주차 요금 절약하는 방법</h4>
            <ul>
                <li><strong>환승주차장 이용</strong>: 지하철역 인근 환승주차장은 대중교통 이용 시 주차 요금이 대폭 할인됩니다. 보통 1일 최대 3,000~5,000원 수준입니다.</li>
                <li><strong>사전 예약 서비스</strong>: 모두의주차장, 아이파킹 등의 앱을 통해 사전에 주차장을 예약하면 할인 혜택을 받을 수 있습니다.</li>
                <li><strong>정기권 활용</strong>: 매일 같은 곳에 주차하는 경우, 월정기 주차권을 구매하면 건당 주차보다 30~50% 저렴합니다.</li>
                <li><strong>야간 할인</strong>: 많은 공영주차장이 야간(21시~09시) 요금 할인 또는 1일 최대 요금 제한을 적용합니다.</li>
                <li><strong>카드사 제휴 할인</strong>: 일부 신용카드는 주요 백화점, 마트 등의 주차 요금을 자동 할인해줍니다.</li>
            </ul>

            <h4>주차장 앱 비교</h4>
            <p>최근에는 모바일 앱을 통해 실시간 주차장 정보를 확인할 수 있습니다. 대표적인 앱으로는 <strong>모두의주차장</strong>(실시간 빈자리 확인, 사전예약), <strong>아이파킹</strong>(자동결제, 할인쿠폰), <strong>카카오맵/네이버지도</strong>(주변 주차장 검색, 실시간 만차 정보) 등이 있습니다. 이들 앱은 대부분 무료로 이용할 수 있으며, 주차 요금 사전 비교에 매우 유용합니다.</p>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl='<?php echo esc_js( admin_url("admin-ajax.php") ); ?>';
        var nonce='<?php echo esc_js( $nonce ); ?>';
        var selCity=document.getElementById('tg-pk-city');
        var selDist=document.getElementById('tg-pk-district');
        var inpKeyword=document.getElementById('tg-pk-keyword');
        var btnSearch=document.getElementById('tg-pk-search');
        var loading=document.getElementById('tg-pk-loading');
        var resultsDiv=document.getElementById('tg-pk-results');

        // City change -> load districts
        selCity.addEventListener('change',function(){
            var city=this.value;
            selDist.innerHTML='<option value="">시/군/구 선택</option>';
            if(!city){selDist.disabled=true;return;}
            var fd=new FormData();
            fd.append('action','nalkkul_parking_districts');
            fd.append('nonce',nonce);
            fd.append('city',city);
            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                if(res.success&&res.data.districts){
                    var ds=res.data.districts;
                    for(var i=0;i<ds.length;i++){
                        var o=document.createElement('option');
                        o.value=ds[i];o.textContent=ds[i];
                        selDist.appendChild(o);
                    }
                    selDist.disabled=false;
                }
            });
        });

        // Search
        btnSearch.addEventListener('click',doSearch);
        inpKeyword.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch();});

        function doSearch(){
            var city=selCity.value;
            var district=selDist.value;
            var keyword=inpKeyword.value.trim();
            if(!city&&!keyword){alert('지역을 선택하거나 주차장명을 입력해주세요.');return;}
            loading.style.display='block';
            resultsDiv.innerHTML='';
            btnSearch.disabled=true;
            var fd=new FormData();
            fd.append('action','nalkkul_parking_search');
            fd.append('nonce',nonce);
            fd.append('city',city);
            fd.append('district',district);
            fd.append('keyword',keyword);
            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-pk-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-pk-msg">'+(res.data.message||'검색 결과가 없습니다.')+'</div>';
                    return;
                }
                renderResults(res.data.items,res.data.count);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-pk-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderResults(items,count){
            var html='<div class="tg-pk-count">총 <strong>'+count+'</strong>개의 주차장을 찾았습니다.</div>';
            html+='<div class="tg-pk-grid">';
            for(var i=0;i<items.length;i++){
                var it=items[i];
                var catBadge=it.category==='민영'?'<span class="tg-pk-badge prv">민영</span>':'<span class="tg-pk-badge pub">공영</span>';
                var typeBadge=it.type?'<span class="tg-pk-badge-type">'+esc(it.type)+'</span>':'';
                html+='<div class="tg-pk-card">';
                html+='<div class="tg-pk-card-head"><span class="tg-pk-card-name">'+esc(it.name)+'</span>'+catBadge+typeBadge+'</div>';
                html+='<div class="tg-pk-card-addr">'+esc(it.address)+'</div>';
                html+='<div class="tg-pk-card-fee">';
                html+='<div class="tg-pk-card-fee-title">요금 정보</div>';
                html+='<dl class="tg-pk-card-fee-grid">';
                html+='<dt>기본</dt><dd>'+it.basic_time+'분 / '+comma(it.basic_fee)+'원</dd>';
                html+='<dt>추가</dt><dd>'+it.add_time+'분당 '+comma(it.add_fee)+'원</dd>';
                html+='</dl></div>';
                html+='<dl class="tg-pk-card-info">';
                if(it.capacity)html+='<dt>주차면수</dt><dd>'+comma(it.capacity)+'면</dd>';
                if(it.hours)html+='<dt>운영시간</dt><dd>'+esc(it.hours)+'</dd>';
                html+='</dl>';
                if(it.phone)html+='<div class="tg-pk-card-phone"><a href="tel:'+esc(it.phone)+'">'+esc(it.phone)+'</a></div>';
                // Set calc values on click
                html+='<button style="margin-top:10px;padding:6px 14px;border-radius:8px;border:1px solid #0077b6;background:transparent;color:#0077b6;font-size:12px;cursor:pointer" onclick="document.getElementById(\'tg-pk-calc-bt\').value='+it.basic_time+';document.getElementById(\'tg-pk-calc-bf\').value='+it.basic_fee+';document.getElementById(\'tg-pk-calc-at\').value='+it.add_time+';document.getElementById(\'tg-pk-calc-af\').value='+it.add_fee+';document.getElementById(\'tg-pk-calc-btn\').click();window.scrollTo({top:document.querySelector(\'.tg-pk-calc\').offsetTop-100,behavior:\'smooth\'})">요금 계산하기</button>';
                html+='</div>';
            }
            html+='</div>';
            resultsDiv.innerHTML=html;
        }

        // Calculator
        document.getElementById('tg-pk-calc-btn').addEventListener('click',function(){
            var bt=parseInt(document.getElementById('tg-pk-calc-bt').value)||30;
            var bf=parseInt(document.getElementById('tg-pk-calc-bf').value)||0;
            var at=parseInt(document.getElementById('tg-pk-calc-at').value)||15;
            var af=parseInt(document.getElementById('tg-pk-calc-af').value)||0;
            var dur=parseInt(document.getElementById('tg-pk-calc-dur').value)||0;
            if(dur<=0){alert('주차 시간을 입력해주세요.');return;}
            var fee=bf;
            var remaining=dur-bt;
            if(remaining>0&&at>0){
                fee+=Math.ceil(remaining/at)*af;
            }
            var el=document.getElementById('tg-pk-calc-result');
            el.style.display='block';
            el.innerHTML='예상 주차 요금: <strong>'+comma(fee)+'원</strong> ('+dur+'분 = '+(dur>=60?Math.floor(dur/60)+'시간 '+(dur%60?dur%60+'분':''):(dur+'분'))+')';
        });

        function comma(n){return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g,',');}
        function esc(s){if(!s)return'';var d=document.createElement('div');d.appendChild(document.createTextNode(s));return d.innerHTML;}
    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  8. 페이지 자동 생성 & 메뉴 등록
 * ────────────────────────────────────────────── */
function nalkkul_parking_setup_page() {
    if ( get_option( 'nalkkul_parking_page_created' ) ) {
        return;
    }

    $existing = get_page_by_path( 'parking' );
    if ( $existing ) {
        update_option( 'nalkkul_parking_page_created', true );
        return;
    }

    $page_id = wp_insert_post( array(
        'post_title'   => '주차장 찾기',
        'post_name'    => 'parking',
        'post_content' => '[nalkkul_parking]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );

    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_parking_page_created', true );

        // Add to menu under "도구"
        $menu_name = '%eb%a9%94%ec%9d%b8-%eb%a9%94%eb%89%b4';
        $locations = get_nav_menu_locations();
        $menu_id = 0;
        if ( isset( $locations['primary'] ) ) {
            $menu_id = $locations['primary'];
        }
        if ( ! $menu_id ) {
            $menu_obj = wp_get_nav_menu_object( urldecode( $menu_name ) );
            if ( $menu_obj ) {
                $menu_id = $menu_obj->term_id;
            }
        }
        if ( $menu_id ) {
            // Find "도구" parent
            $menu_items = wp_get_nav_menu_items( $menu_id );
            $parent_id = 0;
            if ( $menu_items ) {
                foreach ( $menu_items as $item ) {
                    if ( $item->title === '도구' ) {
                        $parent_id = $item->ID;
                        break;
                    }
                }
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => '주차장 찾기',
                'menu-item-url'       => home_url( '/parking/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_parking_setup_page' );
