<?php
/**
 * Plugin Name: Thisgun Food Nutrition
 * Description: 식품 영양정보 검색 서비스 (식품의약품안전처 API)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Daily recommended values (Korean standards)
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_daily_values() {
    return array(
        'calories'    => 2000,
        'carbs'       => 324,
        'protein'     => 55,
        'fat'         => 54,
        'sugar'       => 100,
        'sodium'      => 2000,
        'cholesterol' => 300,
    );
}

/* ──────────────────────────────────────────────
 *  2. API fetch with transient cache
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_fetch( $keyword, $page = 1 ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_api_key', 'API 키가 설정되지 않았습니다.' );
    }

    $cache_key = 'nalkkul_nutrition_' . md5( $keyword . '_' . $page );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $url = add_query_arg( array(
        'serviceKey' => rawurlencode( NALKKUL_DATA_GO_KR_KEY ),
        'desc_kor'   => rawurlencode( $keyword ),
        'numOfRows'  => 20,
        'pageNo'     => intval( $page ),
        'type'       => 'json',
    ), 'http://apis.data.go.kr/1471000/FoodNtrIrdntInfoService1/getFoodNtrItdntList1' );

    $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $response ) ) {
        $fallback = get_option( 'nalkkul_nutrition_fallback_' . md5( $keyword ) );
        if ( $fallback ) {
            return $fallback;
        }
        return new WP_Error( 'api_fail', '영양정보를 불러올 수 없습니다.' );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        $fallback = get_option( 'nalkkul_nutrition_fallback_' . md5( $keyword ) );
        if ( $fallback ) {
            return $fallback;
        }
        // API 실패 시 내장 데이터에서 검색
        $builtin = nalkkul_nutrition_builtin_search( $keyword );
        if ( $builtin ) {
            return $builtin;
        }
        return new WP_Error( 'api_fail', 'API 서비스가 일시적으로 사용할 수 없습니다. 잠시 후 다시 시도해주세요.' );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    $items = $body['body']['items'] ?? array();
    $total = $body['body']['totalCount'] ?? 0;

    $result = array(
        'items' => array(),
        'total' => intval( $total ),
        'page'  => intval( $page ),
    );

    if ( ! empty( $items ) ) {
        foreach ( $items as $item ) {
            $result['items'][] = array(
                'name'         => $item['DESC_KOR'] ?? '',
                'serving'      => $item['SERVING_WT'] ?? '',
                'calories'     => floatval( $item['NUTR_CONT1'] ?? 0 ),
                'carbs'        => floatval( $item['NUTR_CONT2'] ?? 0 ),
                'protein'      => floatval( $item['NUTR_CONT3'] ?? 0 ),
                'fat'          => floatval( $item['NUTR_CONT4'] ?? 0 ),
                'sugar'        => floatval( $item['NUTR_CONT5'] ?? 0 ),
                'sodium'       => floatval( $item['NUTR_CONT6'] ?? 0 ),
                'cholesterol'  => floatval( $item['NUTR_CONT7'] ?? 0 ),
                'saturated_fat'=> floatval( $item['NUTR_CONT8'] ?? 0 ),
                'trans_fat'    => floatval( $item['NUTR_CONT9'] ?? 0 ),
            );
        }
    }

    $ttl = defined('NALKKUL_CACHE_NUTRITION') ? NALKKUL_CACHE_NUTRITION : 3600; set_transient( $cache_key, $result, $ttl );
    update_option( 'nalkkul_nutrition_fallback_' . md5( $keyword ), $result, false );

    return $result;
}

/* ──────────────────────────────────────────────
 *  2-b. Built-in nutrition database (fallback)
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_builtin_db() {
    return array(
        array('name'=>'흰쌀밥','serving'=>'210g (1공기)','calories'=>300,'carbs'=>68.3,'protein'=>5.3,'fat'=>0.4,'sugar'=>0,'sodium'=>5,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
        array('name'=>'현미밥','serving'=>'210g','calories'=>280,'carbs'=>62.4,'protein'=>6.1,'fat'=>1.8,'sugar'=>0,'sodium'=>3,'cholesterol'=>0,'saturated_fat'=>0.4,'trans_fat'=>0),
        array('name'=>'김치찌개','serving'=>'300g (1인분)','calories'=>150,'carbs'=>8.2,'protein'=>12.5,'fat'=>7.8,'sugar'=>2.1,'sodium'=>1850,'cholesterol'=>35,'saturated_fat'=>2.5,'trans_fat'=>0),
        array('name'=>'된장찌개','serving'=>'300g','calories'=>130,'carbs'=>10.5,'protein'=>9.8,'fat'=>5.4,'sugar'=>1.8,'sodium'=>1620,'cholesterol'=>15,'saturated_fat'=>1.2,'trans_fat'=>0),
        array('name'=>'순두부찌개','serving'=>'300g','calories'=>200,'carbs'=>9.0,'protein'=>14.2,'fat'=>12.5,'sugar'=>2.5,'sodium'=>1750,'cholesterol'=>45,'saturated_fat'=>3.8,'trans_fat'=>0),
        array('name'=>'미역국','serving'=>'250g','calories'=>80,'carbs'=>4.5,'protein'=>6.8,'fat'=>3.2,'sugar'=>0.5,'sodium'=>1200,'cholesterol'=>20,'saturated_fat'=>1.0,'trans_fat'=>0),
        array('name'=>'삼겹살 (구이)','serving'=>'200g','calories'=>580,'carbs'=>0,'protein'=>28.4,'fat'=>52.0,'sugar'=>0,'sodium'=>80,'cholesterol'=>95,'saturated_fat'=>19.5,'trans_fat'=>0.3),
        array('name'=>'소고기 (등심구이)','serving'=>'200g','calories'=>440,'carbs'=>0,'protein'=>42.0,'fat'=>29.0,'sugar'=>0,'sodium'=>120,'cholesterol'=>90,'saturated_fat'=>12.0,'trans_fat'=>0.5),
        array('name'=>'치킨 (후라이드 1조각)','serving'=>'100g','calories'=>240,'carbs'=>8.5,'protein'=>22.0,'fat'=>13.5,'sugar'=>0.5,'sodium'=>420,'cholesterol'=>85,'saturated_fat'=>3.5,'trans_fat'=>0.2),
        array('name'=>'치킨 (양념 1조각)','serving'=>'100g','calories'=>265,'carbs'=>14.0,'protein'=>20.5,'fat'=>14.0,'sugar'=>8.0,'sodium'=>480,'cholesterol'=>80,'saturated_fat'=>3.8,'trans_fat'=>0.2),
        array('name'=>'라면 (1봉지)','serving'=>'120g','calories'=>500,'carbs'=>74.0,'protein'=>10.5,'fat'=>18.0,'sugar'=>4.0,'sodium'=>1790,'cholesterol'=>0,'saturated_fat'=>8.0,'trans_fat'=>0),
        array('name'=>'짜장면','serving'=>'1인분','calories'=>650,'carbs'=>92.0,'protein'=>15.0,'fat'=>23.0,'sugar'=>8.5,'sodium'=>1350,'cholesterol'=>25,'saturated_fat'=>5.0,'trans_fat'=>0.3),
        array('name'=>'짬뽕','serving'=>'1인분','calories'=>450,'carbs'=>55.0,'protein'=>20.0,'fat'=>16.0,'sugar'=>5.0,'sodium'=>2100,'cholesterol'=>45,'saturated_fat'=>3.5,'trans_fat'=>0),
        array('name'=>'냉면','serving'=>'1인분','calories'=>450,'carbs'=>85.0,'protein'=>12.0,'fat'=>5.0,'sugar'=>8.0,'sodium'=>1800,'cholesterol'=>30,'saturated_fat'=>1.5,'trans_fat'=>0),
        array('name'=>'파스타 (토마토)','serving'=>'1인분','calories'=>580,'carbs'=>78.0,'protein'=>18.0,'fat'=>20.0,'sugar'=>10.0,'sodium'=>850,'cholesterol'=>15,'saturated_fat'=>4.5,'trans_fat'=>0),
        array('name'=>'김밥 (1줄)','serving'=>'250g','calories'=>320,'carbs'=>52.0,'protein'=>10.5,'fat'=>7.5,'sugar'=>5.0,'sodium'=>820,'cholesterol'=>35,'saturated_fat'=>1.8,'trans_fat'=>0),
        array('name'=>'비빔밥','serving'=>'1인분','calories'=>550,'carbs'=>82.0,'protein'=>18.0,'fat'=>15.0,'sugar'=>6.0,'sodium'=>1100,'cholesterol'=>200,'saturated_fat'=>3.5,'trans_fat'=>0),
        array('name'=>'볶음밥','serving'=>'1인분','calories'=>450,'carbs'=>68.0,'protein'=>12.0,'fat'=>14.0,'sugar'=>3.0,'sodium'=>950,'cholesterol'=>180,'saturated_fat'=>3.0,'trans_fat'=>0),
        array('name'=>'떡볶이','serving'=>'1인분','calories'=>450,'carbs'=>82.0,'protein'=>8.5,'fat'=>8.0,'sugar'=>18.0,'sodium'=>1250,'cholesterol'=>15,'saturated_fat'=>2.0,'trans_fat'=>0),
        array('name'=>'순대','serving'=>'150g','calories'=>250,'carbs'=>28.0,'protein'=>14.0,'fat'=>9.5,'sugar'=>1.0,'sodium'=>680,'cholesterol'=>95,'saturated_fat'=>3.2,'trans_fat'=>0),
        array('name'=>'불고기','serving'=>'200g','calories'=>380,'carbs'=>16.0,'protein'=>34.0,'fat'=>20.0,'sugar'=>12.0,'sodium'=>780,'cholesterol'=>75,'saturated_fat'=>8.0,'trans_fat'=>0.3),
        array('name'=>'돈까스','serving'=>'1인분','calories'=>520,'carbs'=>40.0,'protein'=>25.0,'fat'=>28.0,'sugar'=>4.0,'sodium'=>850,'cholesterol'=>85,'saturated_fat'=>6.5,'trans_fat'=>0.5),
        array('name'=>'김치','serving'=>'100g','calories'=>18,'carbs'=>2.4,'protein'=>2.0,'fat'=>0.5,'sugar'=>1.1,'sodium'=>750,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
        array('name'=>'계란 (삶은)','serving'=>'60g (1개)','calories'=>85,'carbs'=>0.6,'protein'=>6.5,'fat'=>5.8,'sugar'=>0.5,'sodium'=>70,'cholesterol'=>210,'saturated_fat'=>1.6,'trans_fat'=>0),
        array('name'=>'계란프라이','serving'=>'60g','calories'=>110,'carbs'=>0.8,'protein'=>6.2,'fat'=>8.5,'sugar'=>0.4,'sodium'=>190,'cholesterol'=>215,'saturated_fat'=>2.5,'trans_fat'=>0),
        array('name'=>'두부 (반모)','serving'=>'150g','calories'=>120,'carbs'=>3.5,'protein'=>12.0,'fat'=>6.5,'sugar'=>0,'sodium'=>10,'cholesterol'=>0,'saturated_fat'=>1.0,'trans_fat'=>0),
        array('name'=>'족발','serving'=>'200g','calories'=>380,'carbs'=>2.0,'protein'=>42.0,'fat'=>22.0,'sugar'=>0,'sodium'=>550,'cholesterol'=>120,'saturated_fat'=>8.0,'trans_fat'=>0),
        array('name'=>'보쌈','serving'=>'200g','calories'=>360,'carbs'=>1.5,'protein'=>38.0,'fat'=>22.0,'sugar'=>0,'sodium'=>520,'cholesterol'=>110,'saturated_fat'=>7.5,'trans_fat'=>0),
        array('name'=>'피자 (1조각)','serving'=>'120g','calories'=>280,'carbs'=>32.0,'protein'=>12.0,'fat'=>11.5,'sugar'=>4.0,'sodium'=>620,'cholesterol'=>25,'saturated_fat'=>5.0,'trans_fat'=>0.3),
        array('name'=>'햄버거 (빅맥)','serving'=>'200g','calories'=>550,'carbs'=>45.0,'protein'=>25.0,'fat'=>30.0,'sugar'=>9.0,'sodium'=>1010,'cholesterol'=>80,'saturated_fat'=>11.0,'trans_fat'=>1.0),
        array('name'=>'감자튀김 (M)','serving'=>'117g','calories'=>340,'carbs'=>44.0,'protein'=>4.0,'fat'=>16.0,'sugar'=>0,'sodium'=>230,'cholesterol'=>0,'saturated_fat'=>2.5,'trans_fat'=>0),
        array('name'=>'콜라 (1캔)','serving'=>'355ml','calories'=>140,'carbs'=>39.0,'protein'=>0,'fat'=>0,'sugar'=>39.0,'sodium'=>45,'cholesterol'=>0,'saturated_fat'=>0,'trans_fat'=>0),
        array('name'=>'아메리카노','serving'=>'355ml','calories'=>5,'carbs'=>1.0,'protein'=>0.3,'fat'=>0,'sugar'=>0,'sodium'=>5,'cholesterol'=>0,'saturated_fat'=>0,'trans_fat'=>0),
        array('name'=>'카페라떼','serving'=>'355ml','calories'=>150,'carbs'=>13.0,'protein'=>8.0,'fat'=>7.5,'sugar'=>12.0,'sodium'=>120,'cholesterol'=>25,'saturated_fat'=>4.5,'trans_fat'=>0),
        array('name'=>'소주 (1잔)','serving'=>'50ml','calories'=>65,'carbs'=>0,'protein'=>0,'fat'=>0,'sugar'=>0,'sodium'=>0,'cholesterol'=>0,'saturated_fat'=>0,'trans_fat'=>0),
        array('name'=>'맥주 (1캔)','serving'=>'355ml','calories'=>150,'carbs'=>13.0,'protein'=>1.5,'fat'=>0,'sugar'=>0,'sodium'=>15,'cholesterol'=>0,'saturated_fat'=>0,'trans_fat'=>0),
        array('name'=>'식빵 (1장)','serving'=>'30g','calories'=>80,'carbs'=>14.5,'protein'=>2.8,'fat'=>1.2,'sugar'=>1.5,'sodium'=>130,'cholesterol'=>0,'saturated_fat'=>0.3,'trans_fat'=>0),
        array('name'=>'도넛','serving'=>'70g','calories'=>250,'carbs'=>30.0,'protein'=>3.5,'fat'=>13.0,'sugar'=>12.0,'sodium'=>210,'cholesterol'=>15,'saturated_fat'=>5.0,'trans_fat'=>1.0),
        array('name'=>'바나나','serving'=>'120g (1개)','calories'=>105,'carbs'=>27.0,'protein'=>1.3,'fat'=>0.4,'sugar'=>14.0,'sodium'=>1,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
        array('name'=>'사과','serving'=>'200g (1개)','calories'=>95,'carbs'=>25.0,'protein'=>0.5,'fat'=>0.3,'sugar'=>19.0,'sodium'=>2,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
        array('name'=>'고구마 (찐)','serving'=>'150g','calories'=>180,'carbs'=>42.0,'protein'=>2.5,'fat'=>0.2,'sugar'=>12.0,'sodium'=>35,'cholesterol'=>0,'saturated_fat'=>0,'trans_fat'=>0),
        array('name'=>'우유','serving'=>'200ml','calories'=>130,'carbs'=>10.0,'protein'=>6.5,'fat'=>7.5,'sugar'=>10.0,'sodium'=>100,'cholesterol'=>25,'saturated_fat'=>4.5,'trans_fat'=>0),
        array('name'=>'요거트 (플레인)','serving'=>'150g','calories'=>90,'carbs'=>12.0,'protein'=>5.0,'fat'=>2.5,'sugar'=>10.0,'sodium'=>70,'cholesterol'=>10,'saturated_fat'=>1.5,'trans_fat'=>0),
        array('name'=>'핫도그','serving'=>'1개','calories'=>350,'carbs'=>35.0,'protein'=>11.0,'fat'=>18.0,'sugar'=>5.0,'sodium'=>850,'cholesterol'=>40,'saturated_fat'=>6.0,'trans_fat'=>0.5),
        array('name'=>'만두 (찐, 5개)','serving'=>'150g','calories'=>280,'carbs'=>32.0,'protein'=>12.0,'fat'=>11.0,'sugar'=>2.0,'sodium'=>620,'cholesterol'=>30,'saturated_fat'=>3.5,'trans_fat'=>0.2),
        array('name'=>'만두국','serving'=>'1인분','calories'=>320,'carbs'=>35.0,'protein'=>15.0,'fat'=>13.0,'sugar'=>2.5,'sodium'=>1400,'cholesterol'=>35,'saturated_fat'=>4.0,'trans_fat'=>0.2),
        array('name'=>'제육볶음','serving'=>'200g','calories'=>350,'carbs'=>12.0,'protein'=>28.0,'fat'=>21.0,'sugar'=>8.0,'sodium'=>920,'cholesterol'=>70,'saturated_fat'=>7.0,'trans_fat'=>0.2),
        array('name'=>'잡채','serving'=>'200g','calories'=>280,'carbs'=>42.0,'protein'=>8.0,'fat'=>9.0,'sugar'=>10.0,'sodium'=>680,'cholesterol'=>15,'saturated_fat'=>2.0,'trans_fat'=>0),
        array('name'=>'된장','serving'=>'20g (1큰술)','calories'=>30,'carbs'=>3.5,'protein'=>2.5,'fat'=>0.8,'sugar'=>1.0,'sodium'=>850,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
        array('name'=>'고추장','serving'=>'20g (1큰술)','calories'=>40,'carbs'=>8.0,'protein'=>1.5,'fat'=>0.5,'sugar'=>5.0,'sodium'=>700,'cholesterol'=>0,'saturated_fat'=>0.1,'trans_fat'=>0),
    );
}

function nalkkul_nutrition_builtin_search( $keyword ) {
    $db = nalkkul_nutrition_builtin_db();
    $results = array();
    $kw = mb_strtolower( $keyword );
    foreach ( $db as $item ) {
        if ( mb_strpos( mb_strtolower( $item['name'] ), $kw ) !== false ) {
            $results[] = $item;
        }
    }
    if ( empty( $results ) ) {
        return null;
    }
    return array(
        'items' => $results,
        'total' => count( $results ),
        'page'  => 1,
        'source' => 'builtin',
    );
}

/* ──────────────────────────────────────────────
 *  3. AJAX handler
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_ajax_search() {
    check_ajax_referer( 'nalkkul_nutrition_nonce', 'nonce' );

    $keyword = sanitize_text_field( wp_unslash( $_GET['keyword'] ?? '' ) );
    $page    = intval( $_GET['page'] ?? 1 );

    if ( empty( $keyword ) ) {
        wp_send_json_error( array( 'message' => '검색어를 입력해주세요.' ) );
    }

    $data = nalkkul_nutrition_fetch( $keyword, $page );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( array( 'message' => $data->get_error_message() ) );
    }

    $daily = nalkkul_nutrition_daily_values();
    $data['daily'] = $daily;

    wp_send_json_success( $data );
}
add_action( 'wp_ajax_nalkkul_nutrition_search', 'nalkkul_nutrition_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_nutrition_search', 'nalkkul_nutrition_ajax_search' );

/* ──────────────────────────────────────────────
 *  4. Shortcode
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_shortcode() {
    ob_start();
    ?>
    <div id="tg-nutrition-app" class="tg-nutrition-wrap">

        <!-- Hero Section -->
        <div class="tg-nut-hero">
            <h1 class="tg-nut-title">식품 영양정보 검색</h1>
            <p class="tg-nut-subtitle">식품의약품안전처 공공데이터 기반 영양성분 정보</p>
            <div class="tg-nut-search-box">
                <span class="tg-nut-search-icon">&#128269;</span>
                <input type="text" id="tg-nut-search-input" placeholder="음식 이름을 입력하세요 (예: 김치, 라면)" autocomplete="off">
                <button id="tg-nut-search-btn" type="button">검색</button>
            </div>
            <div class="tg-nut-popular">
                <span class="tg-nut-popular-label">인기 검색:</span>
                <button class="tg-nut-tag" data-keyword="김치">김치</button>
                <button class="tg-nut-tag" data-keyword="라면">라면</button>
                <button class="tg-nut-tag" data-keyword="삼겹살">삼겹살</button>
                <button class="tg-nut-tag" data-keyword="치킨">치킨</button>
                <button class="tg-nut-tag" data-keyword="밥">밥</button>
                <button class="tg-nut-tag" data-keyword="떡볶이">떡볶이</button>
            </div>
        </div>

        <!-- Loading -->
        <div id="tg-nut-loading" class="tg-nut-loading" style="display:none;">
            <div class="tg-nut-spinner"></div>
            <span>영양정보를 검색하고 있습니다...</span>
        </div>

        <!-- Error -->
        <div id="tg-nut-error" class="tg-nut-error" style="display:none;"></div>

        <!-- Results -->
        <div id="tg-nut-results" class="tg-nut-results" style="display:none;">
            <div class="tg-nut-results-header">
                <h2 id="tg-nut-results-title"></h2>
                <span id="tg-nut-results-count"></span>
            </div>
            <div id="tg-nut-cards" class="tg-nut-cards"></div>
            <div id="tg-nut-pagination" class="tg-nut-pagination"></div>
        </div>

        <!-- Detail Modal -->
        <div id="tg-nut-modal" class="tg-nut-modal" style="display:none;">
            <div class="tg-nut-modal-overlay"></div>
            <div class="tg-nut-modal-content">
                <button class="tg-nut-modal-close">&times;</button>
                <div id="tg-nut-modal-body"></div>
            </div>
        </div>

        <!-- Daily Tracker (fixed bottom) -->
        <div id="tg-nut-tracker" class="tg-nut-tracker">
            <div class="tg-nut-tracker-header" id="tg-nut-tracker-toggle">
                <span class="tg-nut-tracker-icon">&#127860;</span>
                <span class="tg-nut-tracker-title">오늘의 식단</span>
                <span id="tg-nut-tracker-cal-badge" class="tg-nut-tracker-cal-badge">0 kcal</span>
                <span class="tg-nut-tracker-arrow" id="tg-nut-tracker-arrow">&#9650;</span>
            </div>
            <div class="tg-nut-tracker-body" id="tg-nut-tracker-body" style="display:none;">
                <div id="tg-nut-tracker-items" class="tg-nut-tracker-items"></div>
                <div class="tg-nut-tracker-totals">
                    <h3>총 영양 섭취량</h3>
                    <div id="tg-nut-tracker-bars"></div>
                </div>
                <button id="tg-nut-tracker-reset" class="tg-nut-tracker-reset">초기화</button>
            </div>
        </div>

    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'nalkkul_nutrition', 'nalkkul_nutrition_shortcode' );

/* ──────────────────────────────────────────────
 *  5. Enqueue scripts & styles
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_enqueue() {
    global $post;
    if ( ! is_a( $post, 'WP_Post' ) || ! has_shortcode( $post->post_content, 'nalkkul_nutrition' ) ) {
        return;
    }

    // Inline CSS
    wp_register_style( 'nalkkul-nutrition-style', false );
    wp_enqueue_style( 'nalkkul-nutrition-style' );
    wp_add_inline_style( 'nalkkul-nutrition-style', nalkkul_nutrition_css() );

    // Inline JS
    wp_register_script( 'nalkkul-nutrition-script', false, array(), false, true );
    wp_enqueue_script( 'nalkkul-nutrition-script' );
    wp_add_inline_script( 'nalkkul-nutrition-script', nalkkul_nutrition_js() );

    wp_localize_script( 'nalkkul-nutrition-script', 'tgNutrition', array(
        'ajaxurl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'nalkkul_nutrition_nonce' ),
        'daily'   => nalkkul_nutrition_daily_values(),
    ) );
}
add_action( 'wp_enqueue_scripts', 'nalkkul_nutrition_enqueue' );

/* ──────────────────────────────────────────────
 *  6. CSS
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_css() {
    return '
/* ── Variables ── */
:root {
    --tgn-primary: #27ae60;
    --tgn-primary-dark: #1e8449;
    --tgn-primary-light: #2ecc71;
    --tgn-bg: #f0faf4;
    --tgn-card-bg: #ffffff;
    --tgn-text: #2c3e50;
    --tgn-text-light: #7f8c8d;
    --tgn-calorie: #e67e22;
    --tgn-carbs: #3498db;
    --tgn-protein: #e74c3c;
    --tgn-fat: #f39c12;
    --tgn-sugar: #9b59b6;
    --tgn-sodium: #1abc9c;
    --tgn-cholesterol: #e91e63;
    --tgn-border: #e0e0e0;
    --tgn-shadow: 0 2px 12px rgba(0,0,0,0.08);
    --tgn-radius: 12px;
}

/* ── Dark mode ── */
@media (prefers-color-scheme: dark) {
    :root {
        --tgn-bg: #1a2e23;
        --tgn-card-bg: #243830;
        --tgn-text: #ecf0f1;
        --tgn-text-light: #bdc3c7;
        --tgn-border: #3a5a4a;
        --tgn-shadow: 0 2px 12px rgba(0,0,0,0.3);
    }
}
body.dark-mode {
    --tgn-bg: #1a2e23;
    --tgn-card-bg: #243830;
    --tgn-text: #ecf0f1;
    --tgn-text-light: #bdc3c7;
    --tgn-border: #3a5a4a;
    --tgn-shadow: 0 2px 12px rgba(0,0,0,0.3);
}

/* ── Wrap ── */
.tg-nutrition-wrap {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Noto Sans KR", sans-serif;
    color: var(--tgn-text);
    max-width: 960px;
    margin: 0 auto;
    padding: 0 16px 100px;
}

/* ── Hero ── */
.tg-nut-hero {
    text-align: center;
    padding: 48px 20px 36px;
    background: linear-gradient(135deg, var(--tgn-primary) 0%, var(--tgn-primary-light) 100%);
    border-radius: var(--tgn-radius);
    margin-bottom: 32px;
    color: #fff;
}
.tg-nut-title {
    font-size: 2rem;
    font-weight: 800;
    margin: 0 0 8px;
    color: #fff;
}
.tg-nut-subtitle {
    font-size: 0.95rem;
    opacity: 0.9;
    margin: 0 0 28px;
}
.tg-nut-search-box {
    display: flex;
    align-items: center;
    max-width: 560px;
    margin: 0 auto 20px;
    background: #fff;
    border-radius: 50px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
}
.tg-nut-search-icon {
    padding: 0 4px 0 18px;
    font-size: 1.2rem;
    color: #999;
}
.tg-nut-search-box input {
    flex: 1;
    border: none;
    outline: none;
    padding: 14px 12px;
    font-size: 1rem;
    background: transparent;
    color: #333;
}
.tg-nut-search-box input::placeholder {
    color: #aaa;
}
#tg-nut-search-btn {
    background: var(--tgn-primary);
    color: #fff;
    border: none;
    padding: 14px 28px;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
#tg-nut-search-btn:hover {
    background: var(--tgn-primary-dark);
}
.tg-nut-popular {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    align-items: center;
}
.tg-nut-popular-label {
    font-size: 0.85rem;
    opacity: 0.85;
}
.tg-nut-tag {
    background: rgba(255,255,255,0.25);
    color: #fff;
    border: 1px solid rgba(255,255,255,0.4);
    border-radius: 20px;
    padding: 6px 16px;
    font-size: 0.85rem;
    cursor: pointer;
    transition: all 0.2s;
}
.tg-nut-tag:hover {
    background: rgba(255,255,255,0.45);
}

/* ── Loading ── */
.tg-nut-loading {
    text-align: center;
    padding: 40px;
    color: var(--tgn-text-light);
}
.tg-nut-spinner {
    width: 36px;
    height: 36px;
    border: 4px solid var(--tgn-border);
    border-top-color: var(--tgn-primary);
    border-radius: 50%;
    animation: tgn-spin 0.8s linear infinite;
    margin: 0 auto 12px;
}
@keyframes tgn-spin {
    to { transform: rotate(360deg); }
}

/* ── Error ── */
.tg-nut-error {
    text-align: center;
    padding: 24px;
    background: #fdeaea;
    color: #c0392b;
    border-radius: var(--tgn-radius);
    margin-bottom: 20px;
}
body.dark-mode .tg-nut-error,
@media (prefers-color-scheme: dark) {
    .tg-nut-error {
        background: #3a2020;
        color: #e74c3c;
    }
}

/* ── Results ── */
.tg-nut-results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}
.tg-nut-results-header h2 {
    font-size: 1.3rem;
    font-weight: 700;
    margin: 0;
    color: var(--tgn-text);
}
#tg-nut-results-count {
    color: var(--tgn-text-light);
    font-size: 0.9rem;
}

/* ── Card Grid ── */
.tg-nut-cards {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}
@media (max-width: 640px) {
    .tg-nut-cards {
        grid-template-columns: 1fr;
    }
}
.tg-nut-card {
    background: var(--tgn-card-bg);
    border: 1px solid var(--tgn-border);
    border-radius: var(--tgn-radius);
    padding: 20px;
    box-shadow: var(--tgn-shadow);
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
}
.tg-nut-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 24px rgba(0,0,0,0.12);
}
.tg-nut-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}
.tg-nut-card-name {
    font-size: 1rem;
    font-weight: 700;
    flex: 1;
    margin-right: 12px;
    line-height: 1.3;
    word-break: keep-all;
}
.tg-nut-card-serving {
    font-size: 0.8rem;
    color: var(--tgn-text-light);
    margin-top: 2px;
}
.tg-nut-calorie-badge {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    width: 64px;
    height: 64px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--tgn-calorie), #d35400);
    color: #fff;
    flex-shrink: 0;
}
.tg-nut-calorie-badge .tg-nut-cal-num {
    font-size: 1.1rem;
    font-weight: 800;
    line-height: 1;
}
.tg-nut-calorie-badge .tg-nut-cal-unit {
    font-size: 0.6rem;
    opacity: 0.9;
    margin-top: 2px;
}
.tg-nut-macro-bars {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 14px;
}
.tg-nut-macro-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
}
.tg-nut-macro-label {
    width: 48px;
    font-weight: 600;
    flex-shrink: 0;
}
.tg-nut-macro-bar-bg {
    flex: 1;
    height: 10px;
    background: var(--tgn-border);
    border-radius: 5px;
    overflow: hidden;
}
.tg-nut-macro-bar-fill {
    height: 100%;
    border-radius: 5px;
    transition: width 0.6s ease;
}
.tg-nut-macro-bar-fill.carbs { background: var(--tgn-carbs); }
.tg-nut-macro-bar-fill.protein { background: var(--tgn-protein); }
.tg-nut-macro-bar-fill.fat { background: var(--tgn-fat); }
.tg-nut-macro-val {
    width: 42px;
    text-align: right;
    color: var(--tgn-text-light);
    font-size: 0.75rem;
}
.tg-nut-card-actions {
    display: flex;
    gap: 8px;
}
.tg-nut-btn {
    flex: 1;
    padding: 8px 12px;
    border: none;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.tg-nut-btn-detail {
    background: #f0faf4;
    color: var(--tgn-primary);
    border: 1px solid var(--tgn-primary);
}
.tg-nut-btn-detail:hover {
    background: var(--tgn-primary);
    color: #fff;
}
.tg-nut-btn-add {
    background: var(--tgn-primary);
    color: #fff;
}
.tg-nut-btn-add:hover {
    background: var(--tgn-primary-dark);
}
.tg-nut-btn-add.added {
    background: #95a5a6;
    cursor: default;
}
body.dark-mode .tg-nut-btn-detail {
    background: #1a2e23;
}

/* ── Pagination ── */
.tg-nut-pagination {
    display: flex;
    justify-content: center;
    gap: 6px;
    margin-top: 24px;
}
.tg-nut-page-btn {
    padding: 8px 14px;
    border: 1px solid var(--tgn-border);
    border-radius: 8px;
    background: var(--tgn-card-bg);
    color: var(--tgn-text);
    cursor: pointer;
    font-size: 0.85rem;
    transition: all 0.2s;
}
.tg-nut-page-btn:hover,
.tg-nut-page-btn.active {
    background: var(--tgn-primary);
    color: #fff;
    border-color: var(--tgn-primary);
}

/* ── Modal ── */
.tg-nut-modal {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
}
.tg-nut-modal-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(4px);
}
.tg-nut-modal-content {
    position: relative;
    background: var(--tgn-card-bg);
    border-radius: var(--tgn-radius);
    max-width: 520px;
    width: 90%;
    max-height: 85vh;
    overflow-y: auto;
    padding: 32px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: tgn-modal-in 0.3s ease;
}
@keyframes tgn-modal-in {
    from { opacity: 0; transform: translateY(20px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.tg-nut-modal-close {
    position: absolute;
    top: 12px;
    right: 16px;
    font-size: 1.8rem;
    background: none;
    border: none;
    color: var(--tgn-text-light);
    cursor: pointer;
    line-height: 1;
}
.tg-nut-modal-close:hover {
    color: var(--tgn-text);
}

/* Modal detail styles */
.tg-nut-detail-title {
    font-size: 1.4rem;
    font-weight: 800;
    margin: 0 0 4px;
}
.tg-nut-detail-serving {
    color: var(--tgn-text-light);
    font-size: 0.9rem;
    margin-bottom: 20px;
}
.tg-nut-detail-cal-row {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding: 16px;
    background: linear-gradient(135deg, #fff5eb, #ffecd2);
    border-radius: var(--tgn-radius);
}
body.dark-mode .tg-nut-detail-cal-row {
    background: linear-gradient(135deg, #3d2e1f, #4a3520);
}
.tg-nut-detail-cal-big {
    font-size: 2.4rem;
    font-weight: 900;
    color: var(--tgn-calorie);
}
.tg-nut-detail-cal-label {
    font-size: 0.85rem;
    color: var(--tgn-text-light);
}
.tg-nut-detail-cal-pct {
    font-size: 0.85rem;
    color: var(--tgn-calorie);
    font-weight: 600;
}

/* Macro pie display */
.tg-nut-pie-wrap {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 24px;
}
.tg-nut-pie {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    flex-shrink: 0;
}
.tg-nut-pie-legend {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.tg-nut-pie-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
}
.tg-nut-pie-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* Nutrition table */
.tg-nut-detail-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}
.tg-nut-detail-table th,
.tg-nut-detail-table td {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid var(--tgn-border);
    font-size: 0.88rem;
}
.tg-nut-detail-table th {
    font-weight: 600;
    color: var(--tgn-text);
    width: 40%;
}
.tg-nut-detail-table td {
    color: var(--tgn-text-light);
}
.tg-nut-detail-pct-bar {
    display: flex;
    align-items: center;
    gap: 8px;
}
.tg-nut-detail-pct-bg {
    flex: 1;
    height: 8px;
    background: var(--tgn-border);
    border-radius: 4px;
    overflow: hidden;
}
.tg-nut-detail-pct-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.5s ease;
}
.tg-nut-detail-pct-text {
    font-size: 0.75rem;
    width: 36px;
    text-align: right;
    color: var(--tgn-text-light);
}
.tg-nut-detail-add-btn {
    width: 100%;
    padding: 14px;
    background: var(--tgn-primary);
    color: #fff;
    border: none;
    border-radius: var(--tgn-radius);
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}
.tg-nut-detail-add-btn:hover {
    background: var(--tgn-primary-dark);
}

/* ── Tracker ── */
.tg-nut-tracker {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: var(--tgn-card-bg);
    border-top: 2px solid var(--tgn-primary);
    box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
    z-index: 99990;
    max-width: 100%;
}
.tg-nut-tracker-header {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    cursor: pointer;
    gap: 8px;
    user-select: none;
}
.tg-nut-tracker-icon {
    font-size: 1.3rem;
}
.tg-nut-tracker-title {
    font-weight: 700;
    font-size: 0.95rem;
    flex: 1;
}
.tg-nut-tracker-cal-badge {
    background: var(--tgn-calorie);
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
}
.tg-nut-tracker-arrow {
    font-size: 0.8rem;
    color: var(--tgn-text-light);
    transition: transform 0.3s;
}
.tg-nut-tracker-arrow.open {
    transform: rotate(180deg);
}
.tg-nut-tracker-body {
    max-height: 50vh;
    overflow-y: auto;
    padding: 0 20px 16px;
}
.tg-nut-tracker-items {
    margin-bottom: 16px;
}
.tg-nut-tracker-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid var(--tgn-border);
    font-size: 0.85rem;
}
.tg-nut-tracker-item-name {
    flex: 1;
    font-weight: 600;
}
.tg-nut-tracker-item-cal {
    color: var(--tgn-calorie);
    font-weight: 700;
    margin: 0 12px;
}
.tg-nut-tracker-item-remove {
    background: none;
    border: none;
    color: #e74c3c;
    cursor: pointer;
    font-size: 1.1rem;
    padding: 0 4px;
}
.tg-nut-tracker-totals h3 {
    font-size: 0.95rem;
    font-weight: 700;
    margin: 0 0 12px;
    color: var(--tgn-text);
}
.tg-nut-tracker-bar-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    font-size: 0.82rem;
}
.tg-nut-tracker-bar-label {
    width: 56px;
    font-weight: 600;
    flex-shrink: 0;
}
.tg-nut-tracker-bar-bg {
    flex: 1;
    height: 14px;
    background: var(--tgn-border);
    border-radius: 7px;
    overflow: hidden;
    position: relative;
}
.tg-nut-tracker-bar-fill {
    height: 100%;
    border-radius: 7px;
    transition: width 0.4s ease;
}
.tg-nut-tracker-bar-fill.ok { background: var(--tgn-primary); }
.tg-nut-tracker-bar-fill.over { background: #e74c3c; }
.tg-nut-tracker-bar-val {
    width: 80px;
    text-align: right;
    font-size: 0.78rem;
    color: var(--tgn-text-light);
    flex-shrink: 0;
}
.tg-nut-tracker-reset {
    width: 100%;
    padding: 10px;
    background: #ecf0f1;
    color: #7f8c8d;
    border: none;
    border-radius: 8px;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: all 0.2s;
}
.tg-nut-tracker-reset:hover {
    background: #e74c3c;
    color: #fff;
}
body.dark-mode .tg-nut-tracker-reset {
    background: #3a4a43;
    color: #bdc3c7;
}
body.dark-mode .tg-nut-tracker-reset:hover {
    background: #e74c3c;
    color: #fff;
}

/* ── Empty state ── */
.tg-nut-empty {
    text-align: center;
    padding: 40px 20px;
    color: var(--tgn-text-light);
}
.tg-nut-empty-icon {
    font-size: 3rem;
    margin-bottom: 12px;
}
';
}

/* ──────────────────────────────────────────────
 *  7. JavaScript
 * ────────────────────────────────────────────── */
function nalkkul_nutrition_js() {
    return "
(function(){
'use strict';

var DAILY = tgNutrition.daily;
var debounceTimer = null;
var currentKeyword = '';
var currentPage = 1;

/* ── Helpers ── */
function $(sel) { return document.querySelector(sel); }
function $$(sel) { return document.querySelectorAll(sel); }
function show(el) { if(el) el.style.display = ''; }
function hide(el) { if(el) el.style.display = 'none'; }
function num(v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; }
function round1(v) { return Math.round(v * 10) / 10; }

/* ── Session storage for daily tracker ── */
function getMealItems() {
    try {
        var d = sessionStorage.getItem('tgn_meal_items');
        return d ? JSON.parse(d) : [];
    } catch(e) { return []; }
}
function saveMealItems(items) {
    sessionStorage.setItem('tgn_meal_items', JSON.stringify(items));
}

/* ── Search ── */
function doSearch(keyword, page) {
    if (!keyword || keyword.trim() === '') return;
    keyword = keyword.trim();
    currentKeyword = keyword;
    currentPage = page || 1;

    hide($('#tg-nut-results'));
    hide($('#tg-nut-error'));
    show($('#tg-nut-loading'));

    var xhr = new XMLHttpRequest();
    var params = 'action=nalkkul_nutrition_search&nonce=' + encodeURIComponent(tgNutrition.nonce) +
                 '&keyword=' + encodeURIComponent(keyword) +
                 '&page=' + currentPage;
    xhr.open('GET', tgNutrition.ajaxurl + '?' + params, true);
    xhr.onload = function() {
        hide($('#tg-nut-loading'));
        try {
            var resp = JSON.parse(xhr.responseText);
            if (resp.success && resp.data && resp.data.items) {
                renderResults(resp.data, keyword);
            } else {
                showError(resp.data && resp.data.message ? resp.data.message : '검색 결과가 없습니다.');
            }
        } catch(e) {
            showError('응답을 처리할 수 없습니다.');
        }
    };
    xhr.onerror = function() {
        hide($('#tg-nut-loading'));
        showError('네트워크 오류가 발생했습니다.');
    };
    xhr.send();
}

function showError(msg) {
    var el = $('#tg-nut-error');
    el.textContent = msg;
    show(el);
}

/* ── Render results ── */
function renderResults(data, keyword) {
    var items = data.items;
    var total = data.total;

    $('#tg-nut-results-title').textContent = '\"' + keyword + '\" 검색 결과';
    $('#tg-nut-results-count').textContent = '총 ' + total + '건';

    var container = $('#tg-nut-cards');
    container.innerHTML = '';

    if (items.length === 0) {
        container.innerHTML = '<div class=\"tg-nut-empty\"><div class=\"tg-nut-empty-icon\">&#128373;</div><p>검색 결과가 없습니다.</p><p>다른 음식 이름으로 검색해보세요.</p></div>';
        show($('#tg-nut-results'));
        return;
    }

    items.forEach(function(item, idx) {
        var card = document.createElement('div');
        card.className = 'tg-nut-card';
        card.setAttribute('data-index', idx);

        var carbsPct = DAILY.carbs > 0 ? Math.min((item.carbs / DAILY.carbs) * 100, 100) : 0;
        var proteinPct = DAILY.protein > 0 ? Math.min((item.protein / DAILY.protein) * 100, 100) : 0;
        var fatPct = DAILY.fat > 0 ? Math.min((item.fat / DAILY.fat) * 100, 100) : 0;

        card.innerHTML = '<div class=\"tg-nut-card-header\">' +
            '<div><div class=\"tg-nut-card-name\">' + escHtml(item.name) + '</div>' +
            '<div class=\"tg-nut-card-serving\">1회 제공량: ' + escHtml(item.serving || '-') + 'g</div></div>' +
            '<div class=\"tg-nut-calorie-badge\"><span class=\"tg-nut-cal-num\">' + round1(item.calories) + '</span><span class=\"tg-nut-cal-unit\">kcal</span></div>' +
            '</div>' +
            '<div class=\"tg-nut-macro-bars\">' +
            macroRow('탄수화물', 'carbs', item.carbs, carbsPct) +
            macroRow('단백질', 'protein', item.protein, proteinPct) +
            macroRow('지방', 'fat', item.fat, fatPct) +
            '</div>' +
            '<div class=\"tg-nut-card-actions\">' +
            '<button class=\"tg-nut-btn tg-nut-btn-detail\" data-idx=\"' + idx + '\">상세보기</button>' +
            '<button class=\"tg-nut-btn tg-nut-btn-add\" data-idx=\"' + idx + '\">식단 추가</button>' +
            '</div>';

        container.appendChild(card);
    });

    // Store items for detail view
    window._tgn_current_items = items;

    // Pagination
    renderPagination(total);

    show($('#tg-nut-results'));

    // Bind card events
    $$('.tg-nut-btn-detail').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var i = parseInt(this.getAttribute('data-idx'));
            showDetail(window._tgn_current_items[i]);
        });
    });
    $$('.tg-nut-btn-add').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var i = parseInt(this.getAttribute('data-idx'));
            addToMeal(window._tgn_current_items[i]);
            this.textContent = '추가됨';
            this.classList.add('added');
        });
    });
    $$('.tg-nut-card').forEach(function(card) {
        card.addEventListener('click', function() {
            var i = parseInt(this.getAttribute('data-index'));
            showDetail(window._tgn_current_items[i]);
        });
    });
}

function macroRow(label, cls, val, pct) {
    return '<div class=\"tg-nut-macro-row\">' +
        '<span class=\"tg-nut-macro-label\">' + label + '</span>' +
        '<div class=\"tg-nut-macro-bar-bg\"><div class=\"tg-nut-macro-bar-fill ' + cls + '\" style=\"width:' + round1(pct) + '%\"></div></div>' +
        '<span class=\"tg-nut-macro-val\">' + round1(val) + 'g</span>' +
        '</div>';
}

function renderPagination(total) {
    var container = $('#tg-nut-pagination');
    container.innerHTML = '';
    var totalPages = Math.ceil(total / 20);
    if (totalPages <= 1) return;

    var startPage = Math.max(1, currentPage - 2);
    var endPage = Math.min(totalPages, startPage + 4);
    if (endPage - startPage < 4) startPage = Math.max(1, endPage - 4);

    if (currentPage > 1) {
        var prev = document.createElement('button');
        prev.className = 'tg-nut-page-btn';
        prev.textContent = '< 이전';
        prev.addEventListener('click', function() { doSearch(currentKeyword, currentPage - 1); });
        container.appendChild(prev);
    }

    for (var p = startPage; p <= endPage; p++) {
        var btn = document.createElement('button');
        btn.className = 'tg-nut-page-btn' + (p === currentPage ? ' active' : '');
        btn.textContent = p;
        btn.setAttribute('data-page', p);
        btn.addEventListener('click', function() { doSearch(currentKeyword, parseInt(this.getAttribute('data-page'))); });
        container.appendChild(btn);
    }

    if (currentPage < totalPages) {
        var next = document.createElement('button');
        next.className = 'tg-nut-page-btn';
        next.textContent = '다음 >';
        next.addEventListener('click', function() { doSearch(currentKeyword, currentPage + 1); });
        container.appendChild(next);
    }
}

/* ── Detail modal ── */
function showDetail(item) {
    var body = $('#tg-nut-modal-body');
    var calPct = round1((item.calories / DAILY.calories) * 100);
    var total_macro = item.carbs + item.protein + item.fat;
    var carbsDeg = total_macro > 0 ? (item.carbs / total_macro) * 360 : 120;
    var proteinDeg = total_macro > 0 ? (item.protein / total_macro) * 360 : 120;
    var fatDeg = total_macro > 0 ? (item.fat / total_macro) * 360 : 120;

    var carbsPctMacro = total_macro > 0 ? round1((item.carbs / total_macro) * 100) : 33;
    var proteinPctMacro = total_macro > 0 ? round1((item.protein / total_macro) * 100) : 33;
    var fatPctMacro = total_macro > 0 ? round1((item.fat / total_macro) * 100) : 34;

    var pieGradient = 'conic-gradient(#3498db 0deg ' + carbsDeg + 'deg, #e74c3c ' + carbsDeg + 'deg ' + (carbsDeg + proteinDeg) + 'deg, #f39c12 ' + (carbsDeg + proteinDeg) + 'deg 360deg)';

    var nutrients = [
        { name: '열량', val: round1(item.calories), unit: 'kcal', daily: DAILY.calories, color: '#e67e22' },
        { name: '탄수화물', val: round1(item.carbs), unit: 'g', daily: DAILY.carbs, color: '#3498db' },
        { name: '단백질', val: round1(item.protein), unit: 'g', daily: DAILY.protein, color: '#e74c3c' },
        { name: '지방', val: round1(item.fat), unit: 'g', daily: DAILY.fat, color: '#f39c12' },
        { name: '당류', val: round1(item.sugar), unit: 'g', daily: DAILY.sugar, color: '#9b59b6' },
        { name: '나트륨', val: round1(item.sodium), unit: 'mg', daily: DAILY.sodium, color: '#1abc9c' },
        { name: '콜레스테롤', val: round1(item.cholesterol), unit: 'mg', daily: DAILY.cholesterol, color: '#e91e63' },
        { name: '포화지방산', val: round1(item.saturated_fat), unit: 'g', daily: null, color: '#95a5a6' },
        { name: '트랜스지방', val: round1(item.trans_fat), unit: 'g', daily: null, color: '#95a5a6' },
    ];

    var tableRows = '';
    nutrients.forEach(function(n) {
        var pctHtml = '';
        if (n.daily && n.daily > 0) {
            var pct = round1((n.val / n.daily) * 100);
            var w = Math.min(pct, 100);
            pctHtml = '<div class=\"tg-nut-detail-pct-bar\">' +
                '<div class=\"tg-nut-detail-pct-bg\"><div class=\"tg-nut-detail-pct-fill\" style=\"width:' + w + '%;background:' + n.color + '\"></div></div>' +
                '<span class=\"tg-nut-detail-pct-text\">' + pct + '%</span></div>';
        }
        tableRows += '<tr><th>' + n.name + '</th><td>' + n.val + ' ' + n.unit + '</td><td>' + pctHtml + '</td></tr>';
    });

    body.innerHTML = '<h2 class=\"tg-nut-detail-title\">' + escHtml(item.name) + '</h2>' +
        '<div class=\"tg-nut-detail-serving\">1회 제공량: ' + escHtml(item.serving || '-') + 'g</div>' +
        '<div class=\"tg-nut-detail-cal-row\">' +
        '<div><div class=\"tg-nut-detail-cal-big\">' + round1(item.calories) + '</div><div class=\"tg-nut-detail-cal-label\">칼로리 (kcal)</div></div>' +
        '<div class=\"tg-nut-detail-cal-pct\">일일 권장량의 ' + calPct + '%</div>' +
        '</div>' +
        '<div class=\"tg-nut-pie-wrap\">' +
        '<div class=\"tg-nut-pie\" style=\"background:' + pieGradient + '\"></div>' +
        '<div class=\"tg-nut-pie-legend\">' +
        '<div class=\"tg-nut-pie-item\"><span class=\"tg-nut-pie-dot\" style=\"background:#3498db\"></span>탄수화물 ' + carbsPctMacro + '% (' + round1(item.carbs) + 'g)</div>' +
        '<div class=\"tg-nut-pie-item\"><span class=\"tg-nut-pie-dot\" style=\"background:#e74c3c\"></span>단백질 ' + proteinPctMacro + '% (' + round1(item.protein) + 'g)</div>' +
        '<div class=\"tg-nut-pie-item\"><span class=\"tg-nut-pie-dot\" style=\"background:#f39c12\"></span>지방 ' + fatPctMacro + '% (' + round1(item.fat) + 'g)</div>' +
        '</div></div>' +
        '<table class=\"tg-nut-detail-table\"><thead><tr><th>영양소</th><th>함량</th><th>일일 권장 %</th></tr></thead><tbody>' + tableRows + '</tbody></table>' +
        '<button class=\"tg-nut-detail-add-btn\" id=\"tg-nut-detail-add\">내 식단에 추가</button>';

    show($('#tg-nut-modal'));
    document.body.style.overflow = 'hidden';

    $('#tg-nut-detail-add').addEventListener('click', function() {
        addToMeal(item);
        this.textContent = '추가되었습니다!';
        this.style.background = '#95a5a6';
        setTimeout(function() { closeModal(); }, 600);
    });
}

function closeModal() {
    hide($('#tg-nut-modal'));
    document.body.style.overflow = '';
}

/* ── Meal tracker ── */
function addToMeal(item) {
    var items = getMealItems();
    items.push({
        name: item.name,
        calories: item.calories,
        carbs: item.carbs,
        protein: item.protein,
        fat: item.fat,
        sugar: item.sugar,
        sodium: item.sodium,
        cholesterol: item.cholesterol,
    });
    saveMealItems(items);
    renderTracker();
}

function removeFromMeal(index) {
    var items = getMealItems();
    items.splice(index, 1);
    saveMealItems(items);
    renderTracker();
}

function renderTracker() {
    var items = getMealItems();
    var totals = { calories: 0, carbs: 0, protein: 0, fat: 0, sugar: 0, sodium: 0, cholesterol: 0 };

    items.forEach(function(item) {
        totals.calories += num(item.calories);
        totals.carbs += num(item.carbs);
        totals.protein += num(item.protein);
        totals.fat += num(item.fat);
        totals.sugar += num(item.sugar);
        totals.sodium += num(item.sodium);
        totals.cholesterol += num(item.cholesterol);
    });

    // Badge
    $('#tg-nut-tracker-cal-badge').textContent = round1(totals.calories) + ' kcal';

    // Items list
    var itemsEl = $('#tg-nut-tracker-items');
    if (items.length === 0) {
        itemsEl.innerHTML = '<div style=\"text-align:center;padding:16px;color:var(--tgn-text-light);font-size:0.85rem;\">아직 추가된 음식이 없습니다.</div>';
    } else {
        var html = '';
        items.forEach(function(item, idx) {
            html += '<div class=\"tg-nut-tracker-item\">' +
                '<span class=\"tg-nut-tracker-item-name\">' + escHtml(item.name) + '</span>' +
                '<span class=\"tg-nut-tracker-item-cal\">' + round1(item.calories) + ' kcal</span>' +
                '<button class=\"tg-nut-tracker-item-remove\" data-remove=\"' + idx + '\">&times;</button>' +
                '</div>';
        });
        itemsEl.innerHTML = html;

        itemsEl.querySelectorAll('.tg-nut-tracker-item-remove').forEach(function(btn) {
            btn.addEventListener('click', function() {
                removeFromMeal(parseInt(this.getAttribute('data-remove')));
            });
        });
    }

    // Progress bars
    var bars = [
        { label: '열량', key: 'calories', daily: DAILY.calories, unit: 'kcal', color: '#e67e22' },
        { label: '탄수화물', key: 'carbs', daily: DAILY.carbs, unit: 'g', color: '#3498db' },
        { label: '단백질', key: 'protein', daily: DAILY.protein, unit: 'g', color: '#e74c3c' },
        { label: '지방', key: 'fat', daily: DAILY.fat, unit: 'g', color: '#f39c12' },
        { label: '당류', key: 'sugar', daily: DAILY.sugar, unit: 'g', color: '#9b59b6' },
        { label: '나트륨', key: 'sodium', daily: DAILY.sodium, unit: 'mg', color: '#1abc9c' },
    ];

    var barsHtml = '';
    bars.forEach(function(b) {
        var val = round1(totals[b.key]);
        var pct = b.daily > 0 ? round1((val / b.daily) * 100) : 0;
        var width = Math.min(pct, 100);
        var cls = pct > 100 ? 'over' : 'ok';
        barsHtml += '<div class=\"tg-nut-tracker-bar-row\">' +
            '<span class=\"tg-nut-tracker-bar-label\">' + b.label + '</span>' +
            '<div class=\"tg-nut-tracker-bar-bg\"><div class=\"tg-nut-tracker-bar-fill ' + cls + '\" style=\"width:' + width + '%;background:' + (pct > 100 ? '#e74c3c' : b.color) + '\"></div></div>' +
            '<span class=\"tg-nut-tracker-bar-val\">' + val + ' / ' + b.daily + b.unit + '</span>' +
            '</div>';
    });
    $('#tg-nut-tracker-bars').innerHTML = barsHtml;
}

function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
}

/* ── Event bindings ── */
function init() {
    // Search input
    var input = $('#tg-nut-search-input');
    if (!input) return;

    input.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        var val = this.value;
        debounceTimer = setTimeout(function() {
            if (val.trim().length >= 1) {
                doSearch(val, 1);
            }
        }, 300);
    });

    input.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            clearTimeout(debounceTimer);
            doSearch(this.value, 1);
        }
    });

    // Search button
    $('#tg-nut-search-btn').addEventListener('click', function() {
        clearTimeout(debounceTimer);
        doSearch(input.value, 1);
    });

    // Popular tags
    $$('.tg-nut-tag').forEach(function(tag) {
        tag.addEventListener('click', function() {
            var kw = this.getAttribute('data-keyword');
            input.value = kw;
            doSearch(kw, 1);
        });
    });

    // Modal close
    $('.tg-nut-modal-overlay').addEventListener('click', closeModal);
    $('.tg-nut-modal-close').addEventListener('click', closeModal);
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });

    // Tracker toggle
    $('#tg-nut-tracker-toggle').addEventListener('click', function() {
        var body = $('#tg-nut-tracker-body');
        var arrow = $('#tg-nut-tracker-arrow');
        if (body.style.display === 'none') {
            show(body);
            arrow.classList.add('open');
        } else {
            hide(body);
            arrow.classList.remove('open');
        }
    });

    // Reset tracker
    $('#tg-nut-tracker-reset').addEventListener('click', function() {
        if (confirm('오늘의 식단을 초기화하시겠습니까?')) {
            saveMealItems([]);
            renderTracker();
        }
    });

    // Initial tracker render
    renderTracker();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

})();
";
}
