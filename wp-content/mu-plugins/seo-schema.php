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

    $schemas = array(
        693 => array(
            'name' => '주식 기술적 분석 대시보드',
            'description' => 'KOSPI, KOSDAQ 종목의 이동평균선, RSI, MACD, 볼린저밴드 등 기술적 지표를 실시간 분석합니다.',
            'url' => '/stock-analysis/',
            'category' => 'FinanceApplication',
        ),
        659 => array(
            'name' => '아파트 실거래가 조회',
            'description' => '국토교통부 공식 데이터 기반 전국 아파트 매매 실거래가를 지역별, 기간별로 조회합니다.',
            'url' => '/real-estate/',
            'category' => 'FinanceApplication',
        ),
        654 => array(
            'name' => '미세먼지 실시간 조회',
            'description' => '한국환경공단 에어코리아 데이터 기반 전국 PM10, PM2.5 실시간 대기질 정보를 제공합니다.',
            'url' => '/air-quality/',
            'category' => 'UtilitiesApplication',
        ),
        660 => array(
            'name' => '약국 찾기',
            'description' => '건강보험심사평가원 데이터 기반 전국 약국 위치, 영업시간, 연락처를 검색합니다.',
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
            'name' => '전월세 실거래가 조회',
            'description' => '국토교통부 전월세 신고 데이터 기반 전국 전세·월세 실거래 내역을 조회합니다.',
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
        841 => array(
            'name' => '부동산 종합 대시보드',
            'description' => '아파트 실거래가, 전월세, 공시지가, 전세가율 등 부동산 데이터를 종합 분석하는 대시보드.',
            'url' => '/real-estate-dashboard/',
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
            'description' => '환경부 데이터 기반 전국 전기차 충전소 위치, 충전기 종류, 이용 가능 여부를 확인합니다.',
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
