<?php
/**
 * Plugin Name: SEO Schema - Tool Pages
 * Description: Adds WebApplication Schema.org structured data to tool/calculator pages.
 * Version: 2.0
 * Author: nalkkul
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_head', 'nalkkul_tool_schema_markup' );

function nalkkul_tool_schema_markup() {
    if ( ! is_singular( 'page' ) ) {
        return;
    }

    $page_id  = get_the_ID();
    $site_url = home_url();

    if ( '1' === (string) get_post_meta( $page_id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
        return;
    }

    $schemas = array(
        693 => array(
            'name' => '주식 기술적 분석 대시보드',
            'description' => '금융위원회 주식시세정보의 일별 데이터를 바탕으로 KOSPI, KOSDAQ 종목의 이동평균선, RSI, MACD, 볼린저밴드 등을 계산합니다.',
            'url' => '/stock-analysis/',
            'category' => 'FinanceApplication',
        ),
        659 => array(
            'name' => '서울 아파트 실거래가 조회',
            'description' => '국토교통부 공식 데이터 기반 서울 25개 자치구의 아파트 매매 실거래가를 지역별, 기간별로 조회합니다.',
            'url' => '/real-estate/',
            'category' => 'FinanceApplication',
        ),
        654 => array(
            'name' => '전국 측정소 미세먼지 비교',
            'description' => '한국환경공단 에어코리아 실측 데이터로 전국 시도별 PM10, PM2.5 측정소 범위, 평균, 결측 현황을 비교하고 CSV로 저장합니다.',
            'url' => '/air-quality/',
            'category' => 'UtilitiesApplication',
        ),
        660 => array(
            'name' => '서울·부산·경기 일부 지역 약국 찾기',
            'description' => '건강보험심사평가원 데이터로 서울, 부산, 경기도 10개 도시의 약국 주소와 연락처를 검색합니다.',
            'url' => '/pharmacy/',
            'category' => 'HealthApplication',
        ),
        675 => array(
            'name' => '병원 찾기',
            'description' => '건강보험심사평가원 데이터 기반 전국 병·의원 정보를 진료과목별로 검색합니다.',
            'url' => '/hospital/',
            'category' => 'HealthApplication',
        ),
        774 => array(
            'name' => '서울 아파트 전월세 실거래가 조회',
            'description' => '국토교통부 전월세 신고 데이터 기반 서울 25개 자치구의 아파트 전세·월세 실거래 내역을 조회합니다.',
            'url' => '/rent-price/',
            'category' => 'FinanceApplication',
        ),
        777 => array(
            'name' => '연말정산 환급액 시뮬레이터',
            'description' => '연봉, 공제 항목을 입력하면 연말정산 예상 환급액을 계산합니다. 절세 팁까지 제공.',
            'url' => '/?page_id=777',
            'category' => 'FinanceApplication',
        ),
        778 => array(
            'name' => '양도소득세 계산기',
            'description' => '부동산 양도소득세를 자동 계산합니다. 장기보유특별공제, 비과세 판단을 제공합니다.',
            'url' => '/?page_id=778',
            'category' => 'FinanceApplication',
        ),
        779 => array(
            'name' => '증여세·상속세 계산기',
            'description' => '증여세와 상속세를 정확하게 계산합니다. 공제 항목, 세율, 절세 전략을 안내합니다.',
            'url' => '/?page_id=779',
            'category' => 'FinanceApplication',
        ),
        780 => array(
            'name' => '내집마련 종합 시뮬레이터',
            'description' => '취득세, 중개수수료, 대출 상환액을 한눈에 계산하는 내집마련 자금 시뮬레이터.',
            'url' => '/?page_id=780',
            'category' => 'FinanceApplication',
        ),
        781 => array(
            'name' => '적립식 투자 복리 시뮬레이터',
            'description' => '적립식 투자의 복리 효과를 시뮬레이션합니다. 예금 vs ETF 비교 기능 포함.',
            'url' => '/?page_id=781',
            'category' => 'FinanceApplication',
        ),
        782 => array(
            'name' => '자동차 총비용 비교 계산기',
            'description' => '가솔린, 디젤, 하이브리드, 전기차의 5년 총 비용을 유류비, 세금, 감가상각까지 비교.',
            'url' => '/?page_id=782',
            'category' => 'UtilitiesApplication',
        ),
        784 => array(
            'name' => '전세 안전진단',
            'description' => '전세가율, 깡통전세 위험도를 진단합니다. 전세사기 예방 필수 도구.',
            'url' => '/?page_id=784',
            'category' => 'FinanceApplication',
        ),
        764 => array(
            'name' => '주유소 가격 비교',
            'description' => '한국석유공사 오피넷 데이터 기반 전국 주유소 휘발유·경유 가격을 비교합니다.',
            'url' => '/gas-price/',
            'category' => 'UtilitiesApplication',
        ),
        766 => array(
            'name' => '전기차 충전소 찾기',
            'description' => '한국환경공단 데이터로 지역·페이지별 충전기 위치·출력·보고 상태와 수신 시각을 대조합니다. 실제 충전 가능 여부는 보장하지 않습니다.',
            'url' => '/ev-charger/',
            'category' => 'UtilitiesApplication',
        ),
        415 => array(
            'name' => '퇴직금 계산기',
            'description' => '근속기간과 평균임금을 입력하면 퇴직금을 자동 계산합니다.',
            'url' => '/retirement-calculator/',
            'category' => 'FinanceApplication',
        ),
    );

    if ( ! isset( $schemas[ $page_id ] ) ) {
        return;
    }

    $info = $schemas[ $page_id ];
    $schema = array(
        '@context'            => 'https://schema.org',
        '@type'               => 'WebApplication',
        'name'                => $info['name'],
        'description'         => $info['description'],
        'url'                 => $site_url . $info['url'],
        'applicationCategory' => $info['category'],
        'operatingSystem'     => 'All',
        'offers'              => array(
            '@type'         => 'Offer',
            'price'         => '0',
            'priceCurrency' => 'KRW',
        ),
        'inLanguage'          => 'ko',
        'browserRequirements' => 'Requires JavaScript',
    );

    echo '<script type="application/ld+json">' . "\n";
    echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
    echo "\n" . '</script>' . "\n";
}
