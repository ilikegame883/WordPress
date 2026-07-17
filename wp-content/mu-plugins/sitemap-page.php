<?php
/**
 * Plugin Name: Sitemap Page Shortcode
 * Description: Public-data tool hub cards for nalkkul.com.
 * Version: 2.1.0
 */

if (!defined('ABSPATH')) exit;

add_shortcode('nalkkul_sitemap', 'nalkkul_sitemap_render');

function nalkkul_sitemap_render($atts) {
    $sections = array(
        array(
            'title' => '대표 도구와 검증 기록',
            'class' => 'tg-sm-h-data',
            'items' => array(
                array( '🌫️', '전국 미세먼지 측정소 비교', '평균·범위·누락률·CSV를 한 화면에서 확인', '/air-quality/' ),
                array( '📊', '2026-07-17 수도권 비교', '서울·인천·경기 측정소의 실제 조회 기록', '/today-air-quality-pm10-pm25-check/' ),
                array( '😷', '에어코리아 행동요령', '고농도 때 환기·마스크 공식 안내 정리', '/bad-air-quality-ventilation-mask-guide/' ),
                array( '🧩', '미세먼지 도구 제작기', '전체 건수·결측값·캐시 처리 구현 기록', get_permalink( 737 ) ),
            ),
        ),
        array(
            'title' => '검증한 추가 도구',
            'class' => 'tg-sm-h-life',
            'items' => array(
                array( '🏢', '서울 아파트 매매 실거래', '서울 25개 자치구·거래월 기준 조회', '/real-estate/' ),
                array( '🔑', '서울 아파트 전월세 실거래', '보증금·월세 신고 거래 비교', '/rent-price/' ),
                array( '🏥', '병원 찾기', '지역·진료과목별 기본정보 검색', '/hospital/' ),
                array( '💊', '약국 찾기', '지역별 약국 기본정보와 연락처 검색', '/pharmacy/' ),
                array( '✅', '사업자등록 상태조회', '국세청 공개데이터로 상태 확인', '/biz-check/' ),
                array( '🏛️', '기업개요 조회', '금융위원회 기업 기본정보 확인', '/company-info/' ),
                array( '📈', '주식 분석 대시보드', '국내 주식 기술 지표 참고 도구', '/stock-analysis/' ),
            ),
        ),
        array(
            'title' => '상황별 사용 가이드',
            'class' => 'tg-sm-h-blog',
            'items' => array(
                array( '🏥', '주말 병원·약국 찾기', '공휴일 방문 전 전화 확인 체크리스트', '/weekend-holiday-hospital-pharmacy-guide/' ),
                array( '🏠', '매매가와 전월세 같이 보기', '신고 실거래를 비교하는 계약 전 순서', '/jeonse-monthly-rent-real-price-guide/' ),
                array( '🩺', '병원·약국 도구 제작기', 'HIRA 데이터와 지역코드 처리 기록', get_permalink( 738 ) ),
                array( '🏢', '기업·사업자 도구 제작기', '기업정보·사업자 상태 API 구현 기록', get_permalink( 739 ) ),
            ),
        ),
        array(
            'title' => '사이트 안내',
            'class' => 'tg-sm-h-util',
            'items' => array(
                array( 'ℹ️', '소개', '날꿀닷컴의 목적과 운영 방향', '/about/' ),
                array( '✉️', '문의하기', '오류 제보와 문의 접수', '/contact/' ),
                array( '🔒', '개인정보처리방침', '개인정보 처리 기준 안내', '/개인정보처리방침/' ),
                array( '📄', '이용약관', '서비스 이용 기준 안내', '/이용약관/' ),
            ),
        ),
    );

    ob_start();
    ?>
<style>
.tg-sitemap * { box-sizing: border-box; margin: 0; padding: 0; }
.tg-sitemap { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans KR', sans-serif; color: #333; line-height: 1.6; max-width: 1200px; margin: 0 auto; padding: 40px 20px; }
.tg-sitemap a { text-decoration: none; color: inherit; }
.tg-sm-section { margin-bottom: 48px; }
.tg-sm-header { padding: 16px 24px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 12px; }
.tg-sm-header h2 { font-size: 1.4rem; font-weight: 700; color: #fff; }
.tg-sm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
.tg-sm-card { background: #fff; border: 1px solid #e8ecf1; border-radius: 12px; padding: 20px; text-align: center; transition: transform .2s, box-shadow .2s; cursor: pointer; }
.tg-sm-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.1); }
.tg-sm-card .sm-icon { font-size: 2rem; display: block; margin-bottom: 8px; }
.tg-sm-card .sm-title { font-size: 1rem; font-weight: 600; margin-bottom: 4px; }
.tg-sm-card .sm-desc { font-size: .82rem; color: #475569; }

.tg-sm-h-data { background: linear-gradient(135deg, #2980b9, #3498db); }
.tg-sm-h-finance { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.tg-sm-h-realestate { background: linear-gradient(135deg, #e67e22, #f39c12); }
.tg-sm-h-life { background: linear-gradient(135deg, #8e44ad, #9b59b6); }
.tg-sm-h-calc { background: linear-gradient(135deg, #16a085, #1abc9c); }
.tg-sm-h-util { background: linear-gradient(135deg, #34495e, #7f8c8d); }
.tg-sm-h-blog { background: linear-gradient(135deg, #3498db, #1abc9c); }

@media (max-width: 600px) {
    .tg-sitemap { padding: 24px 12px; }
    .tg-sm-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .tg-sm-card { padding: 14px 10px; }
    .tg-sm-header h2 { font-size: 1.15rem; }
}
</style>

<div class="tg-sitemap">

<?php foreach ( $sections as $section ) : ?>
    <div class="tg-sm-section">
        <div class="tg-sm-header <?php echo esc_attr( $section['class'] ); ?>">
            <h2><?php echo esc_html( $section['title'] ); ?></h2>
        </div>
        <div class="tg-sm-grid">
            <?php foreach ( $section['items'] as $item ) : ?>
                <?php $item_url = str_starts_with( $item[3], 'http' ) ? $item[3] : home_url( $item[3] ); ?>
                <a href="<?php echo esc_url( $item_url ); ?>" class="tg-sm-card">
                    <span class="sm-icon" aria-hidden="true"><?php echo esc_html( $item[0] ); ?></span>
                    <span class="sm-title"><?php echo esc_html( $item[1] ); ?></span>
                    <span class="sm-desc"><?php echo esc_html( $item[2] ); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>

</div><!-- .tg-sitemap -->
    <?php
    return ob_get_clean();
}
