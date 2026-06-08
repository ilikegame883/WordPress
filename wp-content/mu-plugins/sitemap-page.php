<?php
/**
 * Plugin Name: Sitemap Page Shortcode
 * Description: Custom sitemap page for 무엇이든알아보자
 * Version: 2.0
 */

if (!defined('ABSPATH')) exit;

add_shortcode('nalkkul_sitemap', 'nalkkul_sitemap_render');

function nalkkul_sitemap_render($atts) {
    $sections = array(
        array(
            'title' => '핵심 공공데이터 도구',
            'class' => 'tg-sm-h-data',
            'items' => array(
                array( '📈', '주식 분석 대시보드', '기술적 지표와 시장 데이터 요약', '/stock-analysis/' ),
                array( '🌫️', '미세먼지 실시간 조회', 'PM10·PM2.5 지역별 대기질 확인', '/air-quality/' ),
                array( '🏢', '아파트 실거래가 조회', '국토교통부 매매 실거래가 확인', '/real-estate/' ),
                array( '🔑', '전월세 실거래가 조회', '전세·월세 신고 거래 비교', '/rent-price/' ),
                array( '🏥', '병원 찾기', '지역과 진료과목으로 병원 검색', '/hospital/' ),
                array( '💊', '약국 찾기', '약국 위치와 방문 전 확인 정보', '/pharmacy/' ),
                array( '✅', '사업자등록 상태조회', '휴업·폐업 여부 확인', '/biz-check/' ),
                array( '🏛️', '기업정보 조회', '공공데이터 기반 기업 기본정보', '/company-info/' ),
                array( '🛡️', '지역 안전도 조회', '지역별 안전 지표 참고', '/safety/' ),
                array( '🏠', '부동산 종합 대시보드', '실거래가와 주거 데이터를 함께 보기', '/real-estate-dashboard/' ),
            ),
        ),
        array(
            'title' => '상황별 사용 가이드',
            'class' => 'tg-sm-h-life',
            'items' => array(
                array( '🌫️', '오늘 미세먼지 확인 방법', '서울·인천·경기 PM10·PM2.5 조회 예시', '/today-air-quality-pm10-pm25-check/' ),
                array( '😷', '미세먼지 나쁨 행동요령', '환기·마스크·외출 판단 기준', '/bad-air-quality-ventilation-mask-guide/' ),
                array( '🏥', '주말 병원·약국 찾는 방법', '공휴일·야간 방문 전 체크리스트', '/weekend-holiday-hospital-pharmacy-guide/' ),
                array( '🏠', '아파트 매매가와 전월세 실거래가 같이 보는 방법', '매매가·전월세·전세가율 비교 순서', '/jeonse-monthly-rent-real-price-guide/' ),
            ),
        ),
        array(
            'title' => '도구 제작 기록',
            'class' => 'tg-sm-h-blog',
            'items' => array(
                array( '🔌', '공공데이터 API 기초', '비개발자도 이해하는 API 설명', '/api란-비개발자를-위한-쉬운-설명/' ),
                array( '🌫️', '미세먼지 도구 제작기', '에어코리아 API 연동 경험', '/워드프레스에서-공공데이터-api-활용하기-1-미세먼/' ),
                array( '🏥', '약국·병원 도구 제작기', 'HIRA 데이터 연동과 지역코드 처리', '/워드프레스에서-공공데이터-api-활용하기-2-약국-병/' ),
                array( '🏢', '기업·사업자 도구 제작기', '기업정보와 사업자 상태 API 구성', '/워드프레스에서-공공데이터-api-활용하기-3-기업정/' ),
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
.tg-sm-card .sm-desc { font-size: .82rem; color: #888; }

.tg-sm-h-data { background: linear-gradient(135deg, #2980b9, #3498db); }
.tg-sm-h-finance { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.tg-sm-h-realestate { background: linear-gradient(135deg, #e67e22, #f39c12); }
.tg-sm-h-life { background: linear-gradient(135deg, #8e44ad, #9b59b6); }
.tg-sm-h-calc { background: linear-gradient(135deg, #16a085, #1abc9c); }
.tg-sm-h-util { background: linear-gradient(135deg, #34495e, #7f8c8d); }
.tg-sm-h-blog { background: linear-gradient(135deg, #3498db, #1abc9c); }

.tg-sm-cat-count { font-size: .78rem; color: #aaa; margin-top: 4px; }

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
                <a href="<?php echo esc_url( home_url( $item[3] ) ); ?>" class="tg-sm-card">
                    <span class="sm-icon"><?php echo esc_html( $item[0] ); ?></span>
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
