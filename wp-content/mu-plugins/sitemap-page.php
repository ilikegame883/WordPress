<?php
/**
 * Plugin Name: Sitemap Page Shortcode
 * Description: Custom sitemap page for 무엇이든알아보자
 * Version: 2.0
 */

if (!defined('ABSPATH')) exit;

add_shortcode('nalkkul_sitemap', 'nalkkul_sitemap_render');

function nalkkul_sitemap_render($atts) {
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

<!-- 공공데이터 도구 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-data"><h2>📊 공공데이터 도구</h2></div>
    <div class="tg-sm-grid">
        <a href="/stock-analysis/" class="tg-sm-card"><span class="sm-icon">📈</span><span class="sm-title">주식 분석 대시보드</span><span class="sm-desc">기술적 지표 + AI 분석</span></a>
        <a href="/stock-price/" class="tg-sm-card"><span class="sm-icon">💹</span><span class="sm-title">주식시세 조회</span><span class="sm-desc">KOSPI/KOSDAQ 현재가</span></a>
        <a href="/air-quality/" class="tg-sm-card"><span class="sm-icon">🌫️</span><span class="sm-title">미세먼지 실시간</span><span class="sm-desc">PM10/PM2.5 대기질</span></a>
        <a href="/holidays/" class="tg-sm-card"><span class="sm-icon">📅</span><span class="sm-title">공휴일 달력</span><span class="sm-desc">2026년 법정 공휴일</span></a>
        <a href="/trends/" class="tg-sm-card"><span class="sm-icon">🔥</span><span class="sm-title">실시간 인기 검색어</span><span class="sm-desc">지금 뜨는 키워드</span></a>
        <a href="/company-info/" class="tg-sm-card"><span class="sm-icon">🏢</span><span class="sm-title">기업정보 조회</span><span class="sm-desc">DART 전자공시 데이터</span></a>
        <a href="/biz-check/" class="tg-sm-card"><span class="sm-icon">✅</span><span class="sm-title">사업자등록 상태조회</span><span class="sm-desc">휴·폐업 여부 확인</span></a>
        <a href="/car-recall/" class="tg-sm-card"><span class="sm-icon">🚗</span><span class="sm-title">자동차 리콜 조회</span><span class="sm-desc">리콜 현황 검색</span></a>
        <a href="/certifications/" class="tg-sm-card"><span class="sm-icon">📜</span><span class="sm-title">자격증 정보</span><span class="sm-desc">국가자격 시험 일정</span></a>
        <a href="/whois/" class="tg-sm-card"><span class="sm-icon">🌐</span><span class="sm-title">도메인/IP 조회</span><span class="sm-desc">WHOIS 정보 검색</span></a>
        <a href="/travel-safety/" class="tg-sm-card"><span class="sm-icon">✈️</span><span class="sm-title">해외여행 안전정보</span><span class="sm-desc">국가별 여행경보</span></a>
        <a href="/safety/" class="tg-sm-card"><span class="sm-icon">🛡️</span><span class="sm-title">지역 안전도 조회</span><span class="sm-desc">범죄 통계 비교</span></a>
    </div>
</div>

<!-- 부동산 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-realestate"><h2>🏠 부동산</h2></div>
    <div class="tg-sm-grid">
        <a href="/real-estate-dashboard/" class="tg-sm-card"><span class="sm-icon">📊</span><span class="sm-title">부동산 종합 대시보드</span><span class="sm-desc">시세/전세가율 종합 분석</span></a>
        <a href="/real-estate/" class="tg-sm-card"><span class="sm-icon">🏢</span><span class="sm-title">아파트 실거래가</span><span class="sm-desc">국토부 공식 데이터</span></a>
        <a href="/rent-price/" class="tg-sm-card"><span class="sm-icon">🔑</span><span class="sm-title">전월세 실거래가</span><span class="sm-desc">전세·월세 거래 내역</span></a>
        <a href="/land-price/" class="tg-sm-card"><span class="sm-icon">🗺️</span><span class="sm-title">공시지가 조회</span><span class="sm-desc">표준지 공시지가</span></a>
        <a href="/?page_id=784" class="tg-sm-card"><span class="sm-icon">🔍</span><span class="sm-title">전세 안전진단</span><span class="sm-desc">깡통전세 위험 체크</span></a>
        <a href="/?page_id=780" class="tg-sm-card"><span class="sm-icon">🏡</span><span class="sm-title">내집마련 시뮬레이터</span><span class="sm-desc">자금 계획 시뮬레이션</span></a>
    </div>
</div>

<!-- 금융/세금 계산기 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-finance"><h2>💰 금융·세금 계산기</h2></div>
    <div class="tg-sm-grid">
        <a href="#adsense-review" aria-disabled="true" class="tg-sm-card"><span class="sm-icon">💰</span><span class="sm-title">연봉 실수령액</span><span class="sm-desc">4대보험·세금 공제 후</span></a>
        <a href="#adsense-review" aria-disabled="true" class="tg-sm-card"><span class="sm-icon">🏦</span><span class="sm-title">대출 이자 계산기</span><span class="sm-desc">월 상환액 계산</span></a>
        <a href="/retirement-calculator/" class="tg-sm-card"><span class="sm-icon">💼</span><span class="sm-title">퇴직금 계산기</span><span class="sm-desc">예상 퇴직금 확인</span></a>
        <a href="/?page_id=777" class="tg-sm-card"><span class="sm-icon">🧾</span><span class="sm-title">연말정산 시뮬레이터</span><span class="sm-desc">환급액 미리 계산</span></a>
        <a href="/?page_id=778" class="tg-sm-card"><span class="sm-icon">🏘️</span><span class="sm-title">양도소득세 계산기</span><span class="sm-desc">부동산 양도세 산출</span></a>
        <a href="/?page_id=779" class="tg-sm-card"><span class="sm-icon">🎁</span><span class="sm-title">증여세·상속세</span><span class="sm-desc">세금 자동 계산</span></a>
        <a href="/?page_id=781" class="tg-sm-card"><span class="sm-icon">📈</span><span class="sm-title">복리 시뮬레이터</span><span class="sm-desc">적립식 투자 복리 효과</span></a>
        <a href="#adsense-review" aria-disabled="true" class="tg-sm-card"><span class="sm-icon">💱</span><span class="sm-title">환율 계산기</span><span class="sm-desc">실시간 환율 변환</span></a>
        <a href="/annual-leave-calculator/" class="tg-sm-card"><span class="sm-icon">📋</span><span class="sm-title">연차 계산기</span><span class="sm-desc">남은 연차 확인</span></a>
    </div>
</div>

<!-- 생활 서비스 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-life"><h2>🏥 생활 서비스</h2></div>
    <div class="tg-sm-grid">
        <a href="/pharmacy/" class="tg-sm-card"><span class="sm-icon">💊</span><span class="sm-title">약국 찾기</span><span class="sm-desc">주변 약국 영업시간</span></a>
        <a href="/hospital/" class="tg-sm-card"><span class="sm-icon">🏥</span><span class="sm-title">병원 찾기</span><span class="sm-desc">진료과목별 검색</span></a>
        <a href="/medicine/" class="tg-sm-card"><span class="sm-icon">💉</span><span class="sm-title">의약품 정보</span><span class="sm-desc">약품 효능·주의사항</span></a>
        <a href="/nutrition/" class="tg-sm-card"><span class="sm-icon">🍎</span><span class="sm-title">식품 영양정보</span><span class="sm-desc">칼로리·영양성분 검색</span></a>
        <a href="/bus-arrival/" class="tg-sm-card"><span class="sm-icon">🚌</span><span class="sm-title">버스 도착정보</span><span class="sm-desc">실시간 도착 예정</span></a>
        <a href="/highway/" class="tg-sm-card"><span class="sm-icon">🛣️</span><span class="sm-title">고속도로 교통정보</span><span class="sm-desc">구간별 소요시간</span></a>
        <a href="/parking/" class="tg-sm-card"><span class="sm-icon">🅿️</span><span class="sm-title">주차장 찾기</span><span class="sm-desc">주변 주차장 검색</span></a>
        <a href="/gas-price/" class="tg-sm-card"><span class="sm-icon">⛽</span><span class="sm-title">주유소 가격 비교</span><span class="sm-desc">최저가 주유소 찾기</span></a>
        <a href="/ev-charger/" class="tg-sm-card"><span class="sm-icon">🔌</span><span class="sm-title">전기차 충전소</span><span class="sm-desc">급속/완속 충전소 위치</span></a>
        <a href="/zipcode/" class="tg-sm-card"><span class="sm-icon">📮</span><span class="sm-title">우편번호 검색</span><span class="sm-desc">도로명 주소 검색</span></a>
        <a href="/?page_id=782" class="tg-sm-card"><span class="sm-icon">🚘</span><span class="sm-title">자동차 총비용 비교</span><span class="sm-desc">내연기관 vs 전기차</span></a>
        <a href="/?page_id=783" class="tg-sm-card"><span class="sm-icon">🏘️</span><span class="sm-title">생활비 비교</span><span class="sm-desc">지역별 생활비 차이</span></a>
    </div>
</div>

<!-- 실용 도구 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-util"><h2>🔧 실용 도구</h2></div>
    <div class="tg-sm-grid">
        <a href="#adsense-review" aria-disabled="true" class="tg-sm-card"><span class="sm-icon">📱</span><span class="sm-title">QR코드 생성기</span><span class="sm-desc">QR코드 즉시 생성</span></a>
        <a href="#adsense-review" aria-disabled="true" class="tg-sm-card"><span class="sm-icon">🔑</span><span class="sm-title">비밀번호 생성기</span><span class="sm-desc">안전한 비밀번호 생성</span></a>
        <a href="/color-converter/" class="tg-sm-card"><span class="sm-icon">🎨</span><span class="sm-title">색상 변환기</span><span class="sm-desc">HEX/RGB/HSL 변환</span></a>
        <a href="/bmi-calculator/" class="tg-sm-card"><span class="sm-icon">⚖️</span><span class="sm-title">BMI 계산기</span><span class="sm-desc">체질량지수 확인</span></a>
        <a href="/dday-calculator/" class="tg-sm-card"><span class="sm-icon">📅</span><span class="sm-title">D-day 계산기</span><span class="sm-desc">중요한 날까지 며칠?</span></a>
        <a href="/char-counter/" class="tg-sm-card"><span class="sm-icon">✏️</span><span class="sm-title">글자수 세기</span><span class="sm-desc">글자수/바이트 확인</span></a>
        <a href="/unit-converter/" class="tg-sm-card"><span class="sm-icon">📐</span><span class="sm-title">단위 변환기</span><span class="sm-desc">길이/무게/온도 변환</span></a>
        <a href="/gpa-calculator/" class="tg-sm-card"><span class="sm-icon">📊</span><span class="sm-title">학점 계산기</span><span class="sm-desc">평균 학점 계산</span></a>
    </div>
</div>

<!-- 블로그 카테고리 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-blog"><h2>📝 블로그</h2></div>
    <div class="tg-sm-grid">
        <?php
        $categories = get_categories([
            'orderby'    => 'count',
            'order'      => 'DESC',
            'hide_empty' => true,
        ]);
        if (!empty($categories)) {
            $cat_emojis = [
                'it-tech' => '💻', 'finance' => '💰', 'health' => '❤️',
                'self-improvement' => '📚', 'travel' => '✈️', 'living-economy' => '🏠',
            ];
            foreach ($categories as $cat) {
                if ($cat->slug === 'uncategorized') continue;
                $emoji = isset($cat_emojis[$cat->slug]) ? $cat_emojis[$cat->slug] : '📂';
                $link = get_category_link($cat->term_id);
                printf(
                    '<a href="%s" class="tg-sm-card"><span class="sm-icon">%s</span><span class="sm-title">%s</span><span class="tg-sm-cat-count">%d개의 글</span></a>',
                    esc_url($link),
                    $emoji,
                    esc_html($cat->name),
                    (int) $cat->count
                );
            }
        }
        ?>
    </div>
</div>

</div><!-- .tg-sitemap -->
    <?php
    return ob_get_clean();
}
