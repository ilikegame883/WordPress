<?php
/**
 * Plugin Name: Thisgun Hospital Finder
 * Description: 병원 찾기 (건강보험심사평가원 API)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  City / District data (same structure as pharmacy)
 * ────────────────────────────────────────────── */
function nalkkul_hosp_cities() {
    return array(
        '서울특별시' => array('강남구','강동구','강북구','강서구','관악구','광진구','구로구','금천구','노원구','도봉구','동대문구','동작구','마포구','서대문구','서초구','성동구','성북구','송파구','양천구','영등포구','용산구','은평구','종로구','중구','중랑구'),
        '부산광역시' => array('강서구','금정구','기장군','남구','동구','동래구','부산진구','북구','사상구','사하구','서구','수영구','연제구','영도구','중구','해운대구'),
        '대구광역시' => array('군위군','남구','달서구','달성군','동구','북구','서구','수성구','중구'),
        '인천광역시' => array('강화군','계양구','검단구','남동구','미추홀구','부평구','서해구','연수구','영종구','옹진군','제물포구'),
        '광주광역시' => array('광산구','남구','동구','북구','서구'),
        '대전광역시' => array('대덕구','동구','서구','유성구','중구'),
        '울산광역시' => array('남구','동구','북구','울주군','중구'),
        '세종특별자치시' => array('세종시'),
        '경기도' => array('수원시','성남시','고양시','용인시','부천시','안산시','안양시','남양주시','화성시','평택시','의정부시','시흥시','파주시','김포시','광명시','광주시','군포시','이천시','오산시','하남시','양주시','구리시','안성시','포천시','의왕시','여주시','양평군','동두천시','과천시','가평군','연천군'),
        '강원특별자치도' => array('춘천시','원주시','강릉시','동해시','태백시','속초시','삼척시'),
        '충청북도' => array('청주시','충주시','제천시','보은군','옥천군','영동군','증평군','진천군','괴산군','음성군','단양군'),
        '충청남도' => array('천안시','공주시','보령시','아산시','서산시','논산시','계룡시','당진시','금산군','부여군','서천군','청양군','홍성군','예산군','태안군'),
        '전북특별자치도' => array('전주시','군산시','익산시','정읍시','남원시','김제시','완주군','진안군','무주군','장수군','임실군','순창군','고창군','부안군'),
        '전라남도' => array('목포시','여수시','순천시','나주시','광양시','담양군','곡성군','구례군','고흥군','보성군','화순군','장흥군','강진군','해남군','영암군','무안군','함평군','영광군','장성군','완도군','진도군','신안군'),
        '경상북도' => array('포항시','경주시','김천시','안동시','구미시','영주시','영천시','상주시','문경시','경산시'),
        '경상남도' => array('창원시','진주시','통영시','사천시','김해시','밀양시','거제시','양산시','의령군','함안군','창녕군','고성군','남해군','하동군','산청군','함양군','거창군','합천군'),
        '제주특별자치도' => array('제주시','서귀포시'),
    );
}

/* ──────────────────────────────────────────────
 *  시도코드 매핑
 * ────────────────────────────────────────────── */
function nalkkul_hosp_sido_codes() {
    return array(
        '서울특별시'     => '110000',
        '부산광역시'     => '210000',
        '대구광역시'     => '230000',
        '인천광역시'     => '220000',
        '광주광역시'     => '240000',
        '대전광역시'     => '250000',
        '울산광역시'     => '260000',
        '세종특별자치시'  => '410000',
        '경기도'         => '310000',
        '강원특별자치도'  => '320000',
        '충청북도'       => '330000',
        '충청남도'       => '340000',
        '전북특별자치도'  => '350000',
        '전라남도'       => '360000',
        '경상북도'       => '370000',
        '경상남도'       => '380000',
        '제주특별자치도'  => '390000',
    );
}

/* ──────────────────────────────────────────────
 *  시군구코드 매핑
 *
 *  HIRA의 getHospBasisList는 시군구 이름(sgguCdNm)이 아니라
 *  시군구 코드(sgguCd)를 요청값으로 사용한다. 구가 있는 도시는
 *  사용자가 선택한 시 전체를 조회할 수 있도록 복수 코드를 지정한다.
 *  Source: 건강보험심사평가원 코드테이블_행정구역 및 병원정보서비스
 *  실응답(인천 2026-07-01 행정구역 개편 반영)
 * ────────────────────────────────────────────── */
function nalkkul_hosp_sggu_codes() {
    return array(
        '서울특별시' => array(
            '강남구' => '110001', '강동구' => '110002', '강북구' => '110024',
            '강서구' => '110003', '관악구' => '110004', '광진구' => '110023',
            '구로구' => '110005', '금천구' => '110025', '노원구' => '110022',
            '도봉구' => '110006', '동대문구' => '110007', '동작구' => '110008',
            '마포구' => '110009', '서대문구' => '110010', '서초구' => '110021',
            '성동구' => '110011', '성북구' => '110012', '송파구' => '110018',
            '양천구' => '110020', '영등포구' => '110013', '용산구' => '110014',
            '은평구' => '110015', '종로구' => '110016', '중구' => '110017',
            '중랑구' => '110019',
        ),
        '부산광역시' => array(
            '강서구' => '210012', '금정구' => '210011', '기장군' => '210100',
            '남구' => '210001', '동구' => '210002', '동래구' => '210003',
            '부산진구' => '210004', '북구' => '210005', '사상구' => '210015',
            '사하구' => '210010', '서구' => '210006', '수영구' => '210014',
            '연제구' => '210013', '영도구' => '210007', '중구' => '210008',
            '해운대구' => '210009',
        ),
        '대구광역시' => array(
            '군위군' => '230200', '남구' => '230001', '달서구' => '230007',
            '달성군' => '230100', '동구' => '230002', '북구' => '230003',
            '서구' => '230004', '수성구' => '230005', '중구' => '230006',
        ),
        '인천광역시' => array(
            '강화군' => '220100', '계양구' => '220008', '검단구' => '220012',
            '남동구' => '220006', '미추홀구' => '220001', '부평구' => '220003',
            '서해구' => '220011', '연수구' => '220007', '영종구' => '220009',
            '옹진군' => '220200', '제물포구' => '220010',
        ),
        '광주광역시' => array(
            '광산구' => '240004', '남구' => '240005', '동구' => '240001',
            '북구' => '240002', '서구' => '240003',
        ),
        '대전광역시' => array(
            '대덕구' => '250002', '동구' => '250004', '서구' => '250003',
            '유성구' => '250001', '중구' => '250005',
        ),
        '울산광역시' => array(
            '남구' => '260001', '동구' => '260002', '북구' => '260004',
            '울주군' => '260100', '중구' => '260003',
        ),
        '세종특별자치시' => array(
            '세종시' => '410000',
        ),
        '경기도' => array(
            '수원시' => array( '310601', '310602', '310603', '310604' ),
            '성남시' => array( '310401', '310402', '310403' ),
            '고양시' => array( '311901', '311902', '311903' ),
            '용인시' => array( '312001', '312002', '312003' ),
            '부천시' => array( '310301', '310302', '310303' ),
            '안산시' => array( '311101', '311102' ),
            '안양시' => array( '310701', '310702' ),
            '남양주시' => '311500', '화성시' => '312500', '평택시' => '311200',
            '의정부시' => '310800', '시흥시' => '311700', '파주시' => '312200',
            '김포시' => '312300', '광명시' => '310100', '광주시' => '312600',
            '군포시' => '311400', '이천시' => '312100', '오산시' => '311800',
            '하남시' => '311300', '양주시' => '312700', '구리시' => '311000',
            '안성시' => '312400', '포천시' => '312800', '의왕시' => '311600',
            '여주시' => '312900', '양평군' => '310009', '동두천시' => '310200',
            '과천시' => '310900', '가평군' => '310001', '연천군' => '310011',
        ),
        '강원특별자치도' => array(
            '춘천시' => '320500', '원주시' => '320400', '강릉시' => '320100',
            '동해시' => '320200', '태백시' => '320600', '속초시' => '320300',
            '삼척시' => '320700',
        ),
        '충청북도' => array(
            '청주시' => array( '330101', '330102', '330103', '330104' ),
            '충주시' => '330200', '제천시' => '330300', '보은군' => '330003',
            '옥천군' => '330005', '영동군' => '330004', '증평군' => '330011',
            '진천군' => '330009', '괴산군' => '330001', '음성군' => '330006',
            '단양군' => '330002',
        ),
        '충청남도' => array(
            '천안시' => array( '340201', '340202' ),
            '공주시' => '340300', '보령시' => '340400', '아산시' => '340500',
            '서산시' => '340600', '논산시' => '340700', '계룡시' => '340800',
            '당진시' => '340900', '금산군' => '340002', '부여군' => '340007',
            '서천군' => '340009', '청양군' => '340014', '홍성군' => '340015',
            '예산군' => '340012', '태안군' => '340016',
        ),
        '전북특별자치도' => array(
            '전주시' => array( '350401', '350402' ),
            '군산시' => '350100', '익산시' => '350300', '정읍시' => '350500',
            '남원시' => '350200', '김제시' => '350600', '완주군' => '350008',
            '진안군' => '350013', '무주군' => '350004', '장수군' => '350011',
            '임실군' => '350010', '순창군' => '350006', '고창군' => '350001',
            '부안군' => '350005',
        ),
        '전라남도' => array(
            '목포시' => '360300', '여수시' => '360500', '순천시' => '360400',
            '나주시' => '360200', '광양시' => '360700', '담양군' => '360008',
            '곡성군' => '360003', '구례군' => '360006', '고흥군' => '360002',
            '보성군' => '360010', '화순군' => '360022', '장흥군' => '360018',
            '강진군' => '360001', '해남군' => '360021', '영암군' => '360015',
            '무안군' => '360009', '함평군' => '360020', '영광군' => '360014',
            '장성군' => '360017', '완도군' => '360016', '진도군' => '360019',
            '신안군' => '360012',
        ),
        '경상북도' => array(
            '포항시' => array( '370701', '370702' ),
            '경주시' => '370100', '김천시' => '370300', '안동시' => '370400',
            '구미시' => '370200', '영주시' => '370500', '영천시' => '370600',
            '상주시' => '370900', '문경시' => '370800', '경산시' => '371000',
        ),
        '경상남도' => array(
            '창원시' => array( '380701', '380702', '380703', '380704', '380705' ),
            '진주시' => '380500', '통영시' => '380800', '사천시' => '380300',
            '김해시' => '380100', '밀양시' => '380900', '거제시' => '381000',
            '양산시' => '381100', '의령군' => '380011', '함안군' => '380017',
            '창녕군' => '380014', '고성군' => '380003', '남해군' => '380005',
            '하동군' => '380016', '산청군' => '380008', '함양군' => '380018',
            '거창군' => '380002', '합천군' => '380019',
        ),
        '제주특별자치도' => array(
            '제주시' => '390200', '서귀포시' => '390100',
        ),
    );
}

/* ──────────────────────────────────────────────
 *  Hospital type codes
 * ────────────────────────────────────────────── */
function nalkkul_hosp_types() {
    return array(
        ''    => '전체',
        '01'  => '상급종합병원',
        '11'  => '종합병원',
        '21'  => '병원',
        '28'  => '요양병원',
        '29'  => '정신병원',
        '31'  => '의원',
        '41'  => '치과병원',
        '51'  => '치과의원',
        '61'  => '조산원',
        '71'  => '한방병원',
        '81'  => '한의원',
        '91'  => '보건소',
        '92'  => '보건지소',
    );
}

/* ──────────────────────────────────────────────
 *  Fetch hospital data from API
 * ────────────────────────────────────────────── */
function nalkkul_hosp_fetch( $city, $district = '', $type = '', $name = '' ) {
    $cities = nalkkul_hosp_cities();
    if ( ! isset( $cities[ $city ] ) ) {
        return new WP_Error( 'bad_city', '유효하지 않은 시/도입니다.' );
    }
    if ( ! empty( $district ) && ! in_array( $district, $cities[ $city ], true ) ) {
        return new WP_Error( 'bad_district', '유효하지 않은 시/군/구입니다.' );
    }
    $types = nalkkul_hosp_types();
    if ( ! array_key_exists( $type, $types ) ) {
        return new WP_Error( 'bad_type', '유효하지 않은 병원 종류입니다.' );
    }
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '현재 공공데이터 조회 설정이 완료되지 않았습니다. 잠시 후 다시 이용해주세요.' );
    }

    // Cache key
    $cache_parts = array( $city, $district, $type, $name );
    $cache_key = 'nalkkul_hosp_v2_' . md5( implode( '_', $cache_parts ) );

    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $sido_codes = nalkkul_hosp_sido_codes();
    $sggu_codes = nalkkul_hosp_sggu_codes();
    $sido_cd = $sido_codes[ $city ] ?? '';

    if ( empty( $sido_cd ) ) {
        return new WP_Error( 'no_code', '시도 코드를 찾을 수 없습니다.' );
    }

    $district_codes = array();
    if ( ! empty( $district ) ) {
        if ( ! isset( $sggu_codes[ $city ][ $district ] ) ) {
            return new WP_Error( 'no_district_code', '선택한 지역의 시군구 코드를 찾을 수 없습니다.' );
        }
        $district_codes = (array) $sggu_codes[ $city ][ $district ];
    }

    // A city without a district needs one province-wide request. Cities that
    // contain wards use one request per HIRA district code, then de-duplicate.
    $request_codes = ! empty( $district_codes ) ? $district_codes : array( '' );
    $items = array();
    $seen = array();

    foreach ( $request_codes as $sggu_cd ) {
        $params = array(
            'serviceKey' => NALKKUL_DATA_GO_KR_KEY,
            'sidoCd'     => $sido_cd,
            'pageNo'     => '1',
            'numOfRows'  => '30',
            '_type'      => 'json',
        );
        if ( '' !== $sggu_cd ) {
            $params['sgguCd'] = $sggu_cd;
        }
        if ( ! empty( $type ) ) {
            $params['clCd'] = $type;
        }
        if ( ! empty( $name ) ) {
            $params['yadmNm'] = $name;
        }

        $url = 'https://apis.data.go.kr/B551182/hospInfoServicev2/getHospBasisList?';
        $query_parts = array();
        foreach ( $params as $key => $value ) {
            if ( 'serviceKey' === $key ) {
                $query_parts[] = 'serviceKey=' . rawurlencode( $value );
            } else {
                $query_parts[] = rawurlencode( $key ) . '=' . rawurlencode( $value );
            }
        }
        $url .= implode( '&', $query_parts );

        $response = wp_remote_get( $url, array(
            'timeout' => 20,
            'headers' => array( 'User-Agent' => 'nalkkul.com public-data utility' ),
        ) );

        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'api_fail', '공공데이터 제공기관에 연결할 수 없습니다. 잠시 후 다시 시도해주세요.' );
        }

        $http_code = wp_remote_retrieve_response_code( $response );
        if ( in_array( $http_code, array( 400, 401, 403 ), true ) ) {
            return new WP_Error( 'api_auth', '공공데이터 조회 권한을 확인하는 중입니다. 잠시 후 다시 이용해주세요.' );
        }
        if ( 200 !== $http_code ) {
            return new WP_Error( 'api_fail', '공공데이터 제공기관 응답이 원활하지 않습니다. 잠시 후 다시 시도해주세요.' );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( ! is_array( $body ) || ! isset( $body['response'] ) ) {
            return new WP_Error( 'parse_fail', '공공데이터 응답을 확인할 수 없습니다. 잠시 후 다시 시도해주세요.' );
        }

        $result_code = (string) ( $body['response']['header']['resultCode'] ?? '' );
        if ( ! in_array( $result_code, array( '00', '000' ), true ) ) {
            return new WP_Error( 'api_error', '공공데이터 제공기관에서 조회 오류를 반환했습니다. 잠시 후 다시 시도해주세요.' );
        }

        $raw = $body['response']['body']['items']['item'] ?? array();
        if ( isset( $raw['yadmNm'] ) ) {
            $raw = array( $raw );
        }
        if ( ! is_array( $raw ) ) {
            return new WP_Error( 'parse_fail', '공공데이터 응답 형식이 예상과 달라 조회할 수 없습니다.' );
        }

        foreach ( $raw as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }

            // Verify every response record because unsupported query parameters
            // are silently ignored by this API.
            if ( (string) ( $item['sidoCd'] ?? '' ) !== (string) $sido_cd ) {
                continue;
            }
            if ( ! empty( $district_codes ) && ! in_array( (string) ( $item['sgguCd'] ?? '' ), $district_codes, true ) ) {
                continue;
            }
            if ( ! empty( $type ) && (string) ( $item['clCd'] ?? '' ) !== (string) $type ) {
                continue;
            }
            if ( ! empty( $name ) && false === mb_stripos( (string) ( $item['yadmNm'] ?? '' ), $name ) ) {
                continue;
            }

            $identity = (string) ( $item['ykiho'] ?? '' );
            if ( '' === $identity ) {
                $identity = md5( (string) ( $item['yadmNm'] ?? '' ) . '|' . (string) ( $item['addr'] ?? '' ) );
            }
            if ( isset( $seen[ $identity ] ) ) {
                continue;
            }
            $seen[ $identity ] = true;

            $items[] = array(
                'name'     => $item['yadmNm'] ?? '',
                'type'     => $item['clCdNm'] ?? '',
                'address'  => $item['addr'] ?? '',
                'phone'    => $item['telno'] ?? '',
                'sido'     => $item['sidoCdNm'] ?? '',
                'sggu'     => $item['sgguCdNm'] ?? '',
                'emdong'   => $item['emdongNm'] ?? '',
                'zipcode'  => $item['postNo'] ?? '',
                'url'      => esc_url_raw( $item['hospUrl'] ?? '' ),
                'estDate'  => $item['estbDd'] ?? '',
                'xPos'     => $item['XPos'] ?? '',
                'yPos'     => $item['YPos'] ?? '',
            );
        }
    }

    $ttl = defined( 'NALKKUL_CACHE_HOSPITAL' ) ? NALKKUL_CACHE_HOSPITAL : 3600;
    set_transient( $cache_key, $items, $ttl );
    return $items;
}

/* ──────────────────────────────────────────────
 *  AJAX: get districts for selected city
 * ────────────────────────────────────────────── */
function nalkkul_hosp_ajax_districts() {
    check_ajax_referer( 'nalkkul_hosp_nonce', 'nonce' );

    $city   = sanitize_text_field( $_POST['city'] ?? '' );
    $cities = nalkkul_hosp_cities();

    if ( ! isset( $cities[ $city ] ) ) {
        wp_send_json_error( array( 'message' => '유효하지 않은 시/도입니다.' ) );
    }

    wp_send_json_success( array( 'districts' => $cities[ $city ] ) );
}
add_action( 'wp_ajax_nalkkul_hosp_districts', 'nalkkul_hosp_ajax_districts' );
add_action( 'wp_ajax_nopriv_nalkkul_hosp_districts', 'nalkkul_hosp_ajax_districts' );

/* ──────────────────────────────────────────────
 *  AJAX: search hospitals
 * ────────────────────────────────────────────── */
function nalkkul_hosp_ajax_search() {
    check_ajax_referer( 'nalkkul_hosp_nonce', 'nonce' );

    $city     = sanitize_text_field( $_POST['city'] ?? '' );
    $district = sanitize_text_field( $_POST['district'] ?? '' );
    $type     = sanitize_text_field( $_POST['hosp_type'] ?? '' );
    $name     = sanitize_text_field( $_POST['hosp_name'] ?? '' );

    $data = nalkkul_hosp_fetch( $city, $district, $type, $name );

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
add_action( 'wp_ajax_nalkkul_hosp_search', 'nalkkul_hosp_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_hosp_search', 'nalkkul_hosp_ajax_search' );

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_hospital]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_hospital', function () {
    $cities = nalkkul_hosp_cities();
    $types  = nalkkul_hosp_types();
    $nonce  = wp_create_nonce( 'nalkkul_hosp_nonce' );

    ob_start();
    ?>
    <style>
    /* ── Hospital Finder ── */
    .tg-hosp{max-width:800px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-hosp *{box-sizing:border-box}
    .tg-hosp-hero{background:linear-gradient(135deg,#c62828 0%,#ef5350 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-hosp-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-hosp-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-hosp-controls{display:flex;gap:10px;flex-wrap:wrap}
    .tg-hosp-controls select,.tg-hosp-controls input,.tg-hosp-controls button{padding:10px 14px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-hosp-controls select{background:rgba(255,255,255,.15);color:#fff;min-width:120px;cursor:pointer;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);flex:1}
    .tg-hosp-controls select option{color:#333;background:#fff}
    .tg-hosp-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1.5;min-width:130px;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-hosp-controls input::placeholder{color:rgba(255,255,255,.5)}
    .tg-hosp-controls button{background:#fff;color:#c62828;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-hosp-controls button:hover{background:#ffebee}
    .tg-hosp-controls button:active{transform:scale(.97)}
    .tg-hosp-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Results */
    .tg-hosp-count{font-size:13px;color:#666;margin-bottom:12px;padding-left:4px}
    .tg-hosp-list{display:flex;flex-direction:column;gap:12px}
    .tg-hosp-card{background:#fff;border-radius:14px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;transition:box-shadow .2s,transform .15s}
    .tg-hosp-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.1);transform:translateY(-1px)}
    .tg-hosp-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px}
    .tg-hosp-name-wrap{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .tg-hosp-name{font-size:17px;font-weight:700;color:#111}
    .tg-hosp-type-badge{display:inline-block;padding:3px 10px;border-radius:8px;font-size:11px;font-weight:600;white-space:nowrap}
    .tg-hosp-type-badge.type-general{background:#ffebee;color:#c62828}
    .tg-hosp-type-badge.type-hospital{background:#e3f2fd;color:#1565c0}
    .tg-hosp-type-badge.type-clinic{background:#e8f5e9;color:#2e7d32}
    .tg-hosp-type-badge.type-dental{background:#fff3e0;color:#e65100}
    .tg-hosp-type-badge.type-korean{background:#f3e5f5;color:#7b1fa2}
    .tg-hosp-type-badge.type-care{background:#fce4ec;color:#ad1457}
    .tg-hosp-type-badge.type-public{background:#e0f2f1;color:#00695c}
    .tg-hosp-phone-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:10px;background:#c62828;color:#fff;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap;transition:background .2s;flex-shrink:0}
    .tg-hosp-phone-btn:hover{background:#b71c1c;color:#fff;text-decoration:none}
    .tg-hosp-phone-btn svg{width:16px;height:16px;fill:currentColor}
    .tg-hosp-addr{font-size:13px;color:#555;margin-bottom:6px;line-height:1.5}
    .tg-hosp-meta{display:flex;gap:12px;flex-wrap:wrap;font-size:12px;color:#888}
    .tg-hosp-meta a{color:#1565c0;text-decoration:none}
    .tg-hosp-meta a:hover{text-decoration:underline}

    /* States */
    .tg-hosp-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-hosp-msg.error{color:#d32f2f}
    .tg-hosp-loading{display:none;text-align:center;padding:40px 20px}
    .tg-hosp-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#c62828;border-radius:50%;animation:tgHospSpin .7s linear infinite}
    @keyframes tgHospSpin{to{transform:rotate(360deg)}}
    .tg-hosp-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Responsive */
    @media(max-width:600px){
        .tg-hosp-hero{padding:24px 18px}
        .tg-hosp-hero h2{font-size:20px}
        .tg-hosp-controls{flex-direction:column}
        .tg-hosp-controls select,.tg-hosp-controls input,.tg-hosp-controls button{width:100%}
        .tg-hosp-card-top{flex-direction:column;gap:10px}
        .tg-hosp-phone-btn{align-self:flex-start}
    }

    /* Dark mode */
    body.dark-mode .tg-hosp-hero{background:linear-gradient(135deg,#7f1d1d 0%,#c62828 100%)}
    body.dark-mode .tg-hosp-count{color:#71717a}
    body.dark-mode .tg-hosp-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hosp-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.3)}
    body.dark-mode .tg-hosp-name{color:#e4e4e7}
    body.dark-mode .tg-hosp-addr{color:#a1a1aa}
    body.dark-mode .tg-hosp-meta{color:#71717a}
    body.dark-mode .tg-hosp-meta a{color:#60a5fa}
    body.dark-mode .tg-hosp-msg{color:#71717a}
    body.dark-mode .tg-hosp-loading .spinner{border-color:#374151;border-top-color:#c62828}
    body.dark-mode .tg-hosp-loading p{color:#71717a}
    body.dark-mode .tg-hosp-type-badge.type-general{background:#3e1a1a;color:#ef5350}
    body.dark-mode .tg-hosp-type-badge.type-hospital{background:#1e3a5f;color:#64b5f6}
    body.dark-mode .tg-hosp-type-badge.type-clinic{background:#1b3d2f;color:#66bb6a}
    body.dark-mode .tg-hosp-type-badge.type-dental{background:#3e2c1a;color:#ffa726}
    body.dark-mode .tg-hosp-type-badge.type-korean{background:#2e1a3e;color:#ab47bc}
    body.dark-mode .tg-hosp-type-badge.type-care{background:#3e1a2e;color:#ec407a}
    body.dark-mode .tg-hosp-type-badge.type-public{background:#1a3e3a;color:#26a69a}
    </style>

    <div class="tg-hosp">
        <!-- Hero -->
        <div class="tg-hosp-hero">
            <h2>병원 찾기</h2>
            <p>건강보험심사평가원 병원정보서비스</p>
            <div class="tg-hosp-controls">
                <select id="tg-hosp-city">
                    <option value="">시/도 선택</option>
                    <?php foreach ( $cities as $city_name => $districts ) : ?>
                    <option value="<?php echo esc_attr( $city_name ); ?>"><?php echo esc_html( $city_name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-hosp-district" disabled>
                    <option value="">시/군/구 선택</option>
                </select>
                <select id="tg-hosp-type">
                    <?php foreach ( $types as $code => $label ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $label ); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="tg-hosp-name" placeholder="병원명 (선택)" />
                <button id="tg-hosp-search" type="button">검색</button>
            </div>
        </div>

        <!-- Loading -->
        <div class="tg-hosp-loading" id="tg-hosp-loading">
            <div class="spinner"></div>
            <p>병원을 검색하고 있습니다...</p>
        </div>

        <!-- Results -->
        <div id="tg-hosp-results"></div>
    </div>

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
        var nonce   = '<?php echo esc_js( $nonce ); ?>';

        var allDistricts = <?php echo wp_json_encode( $cities ); ?>;

        var selCity     = document.getElementById('tg-hosp-city');
        var selDistrict = document.getElementById('tg-hosp-district');
        var selType     = document.getElementById('tg-hosp-type');
        var inputName   = document.getElementById('tg-hosp-name');
        var btnSearch   = document.getElementById('tg-hosp-search');
        var loading     = document.getElementById('tg-hosp-loading');
        var resultsDiv  = document.getElementById('tg-hosp-results');

        /* City change -> populate districts */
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
            var type = selType.value;
            var name = inputName.value.trim();

            if(!city){
                alert('시/도를 선택해주세요.');
                return;
            }

            loading.style.display = 'block';
            resultsDiv.innerHTML  = '';
            btnSearch.disabled    = true;

            var fd = new FormData();
            fd.append('action','nalkkul_hosp_search');
            fd.append('nonce', nonce);
            fd.append('city', city);
            fd.append('district', district);
            fd.append('hosp_type', type);
            if(name) fd.append('hosp_name', name);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-hosp-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-hosp-msg">'+(res.data.message||'검색 결과가 없습니다.')+'</div>';
                    return;
                }
                renderResults(res.data.items);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-hosp-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderResults(items){
            var html = '<div class="tg-hosp-count">검색 결과 <strong>'+items.length+'</strong>건</div>';
            html += '<div class="tg-hosp-list">';
            for(var i=0;i<items.length;i++){
                var h = items[i];
                var badgeClass = getTypeBadgeClass(h.type);
                html += '<div class="tg-hosp-card">';
                html += '<div class="tg-hosp-card-top">';
                html += '<div class="tg-hosp-name-wrap">';
                html += '<span class="tg-hosp-name">'+escHtml(h.name)+'</span>';
                if(h.type){
                    html += '<span class="tg-hosp-type-badge '+badgeClass+'">'+escHtml(h.type)+'</span>';
                }
                html += '</div>';
                if(h.phone){
                    html += '<a href="tel:'+escAttr(h.phone)+'" class="tg-hosp-phone-btn">';
                    html += '<svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.57 3.57.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1.02l-2.2 2.2z"/></svg>';
                    html += escHtml(h.phone);
                    html += '</a>';
                }
                html += '</div>';
                if(h.address){
                    html += '<div class="tg-hosp-addr">'+escHtml(h.address)+'</div>';
                }
                var meta = [];
                if(h.url){
                    var url = h.url;
                    if(url.indexOf('http')!==0) url = 'http://'+url;
                    meta.push('<a href="'+escAttr(url)+'" target="_blank" rel="noopener">홈페이지</a>');
                }
                if(h.estDate){
                    var d = String(h.estDate);
                    if(d.length===8){
                        meta.push('개설 '+d.substring(0,4)+'.'+d.substring(4,6)+'.'+d.substring(6,8));
                    }
                }
                if(h.zipcode){
                    meta.push('우편번호 '+escHtml(h.zipcode));
                }
                if(meta.length>0){
                    html += '<div class="tg-hosp-meta">'+meta.join(' &middot; ')+'</div>';
                }
                html += '</div>';
            }
            html += '</div>';
            resultsDiv.innerHTML = html;
        }

        function getTypeBadgeClass(type){
            if(!type) return 'type-general';
            if(type.indexOf('상급종합')>=0) return 'type-general';
            if(type.indexOf('종합병원')>=0) return 'type-hospital';
            if(type.indexOf('병원')>=0 && type.indexOf('한방')>=0) return 'type-korean';
            if(type.indexOf('요양')>=0 || type.indexOf('정신')>=0) return 'type-care';
            if(type.indexOf('병원')>=0) return 'type-hospital';
            if(type.indexOf('치과')>=0) return 'type-dental';
            if(type.indexOf('한의')>=0 || type.indexOf('한방')>=0) return 'type-korean';
            if(type.indexOf('의원')>=0) return 'type-clinic';
            if(type.indexOf('보건')>=0 || type.indexOf('조산')>=0) return 'type-public';
            return 'type-general';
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
