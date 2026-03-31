<?php
/**
 * Plugin Name: SEO Schema - Interactive Pages
 * Description: Adds WebApplication Schema.org structured data to interactive pages (타로, 사주, 궁합).
 * Version: 1.0
 * Author: thisgun
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_head', 'nalkkul_interactive_schema_markup' );

function nalkkul_interactive_schema_markup() {
    if ( ! is_singular( 'page' ) ) {
        return;
    }

    $page_id = get_the_ID();
    $site_url = home_url();
    $schema   = null;

    switch ( $page_id ) {
        case 299: // 타로
            $schema = array(
                '@context'           => 'https://schema.org',
                '@type'              => 'WebApplication',
                'name'               => '무료 타로 카드 운세 보기',
                'description'        => '무료 온라인 타로 카드 리딩으로 오늘의 운세를 확인하세요. 연애운, 재물운, 건강운을 타로 카드가 알려드립니다.',
                'url'                => $site_url . '/tarot/',
                'applicationCategory' => 'EntertainmentApplication',
                'operatingSystem'    => 'All',
                'offers'             => array(
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'KRW',
                ),
                'inLanguage'         => 'ko',
                'browserRequirements' => 'Requires JavaScript',
            );
            break;

        case 300: // 사주
            $schema = array(
                '@context'           => 'https://schema.org',
                '@type'              => 'WebApplication',
                'name'               => '무료 사주팔자 풀이',
                'description'        => '생년월일과 태어난 시간으로 사주팔자를 분석합니다. 오행 분석, 십신, 대운까지 상세한 사주 결과를 확인하세요.',
                'url'                => $site_url . '/saju/',
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem'    => 'All',
                'offers'             => array(
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'KRW',
                ),
                'inLanguage'         => 'ko',
                'browserRequirements' => 'Requires JavaScript',
            );
            break;

        case 306: // 궁합
            $schema = array(
                '@context'           => 'https://schema.org',
                '@type'              => 'WebApplication',
                'name'               => '무료 사주 궁합 보기',
                'description'        => '두 사람의 생년월일로 띠 궁합, 오행 궁합, 일간 궁합을 분석합니다. 종합 궁합 점수와 연애 조언까지 확인하세요.',
                'url'                => $site_url . '/gunghap/',
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem'    => 'All',
                'offers'             => array(
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'KRW',
                ),
                'inLanguage'         => 'ko',
                'browserRequirements' => 'Requires JavaScript',
            );
            break;

        case 777: // 연말정산
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '연말정산 환급액 시뮬레이터', 'description' => '2025년 기준 연말정산 예상 환급액을 계산합니다. 소득공제, 세액공제, 절세 팁까지 한번에 확인하세요.',
                'url' => $site_url . '/?page_id=777', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 778: // 양도소득세
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '양도소득세 계산기', 'description' => '부동산·해외주식 양도소득세를 자동 계산합니다. 장기보유특별공제, 비과세 판단, 절세 팁을 제공합니다.',
                'url' => $site_url . '/?page_id=778', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 779: // 증여세·상속세
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '증여세·상속세 계산기', 'description' => '증여세와 상속세를 정확하게 계산합니다. 공제 항목, 세율, 절세 전략까지 안내합니다.',
                'url' => $site_url . '/?page_id=779', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 780: // 내집마련
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '내집마련 종합 시뮬레이터', 'description' => '취득세, 중개수수료, 대출 상환액을 한눈에 계산합니다. 청약 가점 계산기도 포함되어 있습니다.',
                'url' => $site_url . '/?page_id=780', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 781: // 복리 시뮬레이터
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '적립식 투자 복리 시뮬레이터', 'description' => '적립식 투자의 복리 효과를 시각적으로 시뮬레이션합니다. 예금 vs ETF vs 자유 설정 비교 기능을 제공합니다.',
                'url' => $site_url . '/?page_id=781', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 782: // 자동차 총비용
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '자동차 총비용 비교 계산기', 'description' => '가솔린, 디젤, 하이브리드, 전기차의 5년 총 비용을 비교합니다. 유류비, 세금, 보험, 감가상각까지 종합 계산.',
                'url' => $site_url . '/?page_id=782', 'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 783: // 생활비 비교
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '우리동네 생활비 비교', 'description' => '전국 20개 지역의 월세, 식비, 교통비, 교육비 등 생활비를 비교합니다. 이사·취업 시 참고하세요.',
                'url' => $site_url . '/?page_id=783', 'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;

        case 784: // 전세 안전진단
            $schema = array(
                '@context' => 'https://schema.org', '@type' => 'WebApplication',
                'name' => '전세 안전진단', 'description' => '전세가율, 깡통전세 위험도, 보증보험 가입 가능 여부를 진단합니다. 전세사기 예방을 위한 필수 도구.',
                'url' => $site_url . '/?page_id=784', 'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'All', 'offers' => array('@type'=>'Offer','price'=>'0','priceCurrency'=>'KRW'), 'inLanguage' => 'ko',
            );
            break;
    }

    if ( $schema ) {
        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
        echo "\n" . '</script>' . "\n";
    }
}
