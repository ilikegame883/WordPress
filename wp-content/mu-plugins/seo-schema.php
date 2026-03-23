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

add_action( 'wp_head', 'thisgun_interactive_schema_markup' );

function thisgun_interactive_schema_markup() {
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
    }

    if ( $schema ) {
        echo '<script type="application/ld+json">' . "\n";
        echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
        echo "\n" . '</script>' . "\n";
    }
}
