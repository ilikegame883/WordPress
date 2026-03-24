<?php
/**
 * Plugin Name: Sitemap Page Shortcode
 * Description: Custom sitemap page for 무엇이든알아보자
 */

if (!defined('ABSPATH')) exit;

add_shortcode('thisgun_sitemap', 'thisgun_sitemap_render');

function thisgun_sitemap_render($atts) {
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

/* Section header colors */
.tg-sm-h-fortune { background: linear-gradient(135deg, #8e44ad, #9b59b6); }
.tg-sm-h-psych { background: linear-gradient(135deg, #2980b9, #3498db); }
.tg-sm-h-game { background: linear-gradient(135deg, #e74c3c, #e67e22); }
.tg-sm-h-viral { background: linear-gradient(135deg, #f39c12, #f1c40f); }
.tg-sm-h-calc { background: linear-gradient(135deg, #27ae60, #2ecc71); }
.tg-sm-h-util { background: linear-gradient(135deg, #34495e, #7f8c8d); }
.tg-sm-h-blog { background: linear-gradient(135deg, #3498db, #1abc9c); }

/* Blog category cards */
.tg-sm-cat-count { font-size: .78rem; color: #aaa; margin-top: 4px; }

@media (max-width: 600px) {
    .tg-sitemap { padding: 24px 12px; }
    .tg-sm-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .tg-sm-card { padding: 14px 10px; }
    .tg-sm-header h2 { font-size: 1.15rem; }
}
</style>

<div class="tg-sitemap">

<!-- 운세 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-fortune"><h2>🔮 운세</h2></div>
    <div class="tg-sm-grid">
        <a href="/tarot/" class="tg-sm-card"><span class="sm-icon">🔮</span><span class="sm-title">타로</span><span class="sm-desc">오늘의 타로 카드 운세</span></a>
        <a href="/saju/" class="tg-sm-card"><span class="sm-icon">🏛️</span><span class="sm-title">사주</span><span class="sm-desc">사주팔자로 보는 운세</span></a>
        <a href="/gunghap/" class="tg-sm-card"><span class="sm-icon">💕</span><span class="sm-title">궁합</span><span class="sm-desc">이름으로 보는 궁합</span></a>
    </div>
</div>

<!-- 심리 테스트 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-psych"><h2>🧠 심리 테스트</h2></div>
    <div class="tg-sm-grid">
        <a href="/mbti-test/" class="tg-sm-card"><span class="sm-icon">🧠</span><span class="sm-title">MBTI 테스트</span><span class="sm-desc">나의 성격 유형 알아보기</span></a>
        <a href="/love-test/" class="tg-sm-card"><span class="sm-icon">💝</span><span class="sm-title">연애 스타일</span><span class="sm-desc">나의 연애 유형 분석</span></a>
        <a href="/past-life-test/" class="tg-sm-card"><span class="sm-icon">🔮</span><span class="sm-title">전생 테스트</span><span class="sm-desc">나의 전생은 무엇이었을까</span></a>
        <a href="/color-test/" class="tg-sm-card"><span class="sm-icon">🌈</span><span class="sm-title">색깔 성격</span><span class="sm-desc">색깔로 보는 나의 성격</span></a>
        <a href="/animal-test/" class="tg-sm-card"><span class="sm-icon">🐾</span><span class="sm-title">닮은 동물</span><span class="sm-desc">나와 닮은 동물 찾기</span></a>
    </div>
</div>

<!-- 게임 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-game"><h2>🎮 게임</h2></div>
    <div class="tg-sm-grid">
        <a href="/number-baseball/" class="tg-sm-card"><span class="sm-icon">⚾</span><span class="sm-title">숫자 야구</span><span class="sm-desc">숫자를 맞추는 두뇌 게임</span></a>
        <a href="/word-chain/" class="tg-sm-card"><span class="sm-icon">💬</span><span class="sm-title">끝말잇기</span><span class="sm-desc">AI와 끝말잇기 대결</span></a>
        <a href="/reaction-test/" class="tg-sm-card"><span class="sm-icon">⚡</span><span class="sm-title">반응속도 테스트</span><span class="sm-desc">나의 반응속도 측정</span></a>
        <a href="/typing-test/" class="tg-sm-card"><span class="sm-icon">⌨️</span><span class="sm-title">타이핑 테스트</span><span class="sm-desc">타자 속도 측정</span></a>
        <a href="/lotto-generator/" class="tg-sm-card"><span class="sm-icon">🎰</span><span class="sm-title">로또 번호 생성기</span><span class="sm-desc">행운의 번호 추첨</span></a>
    </div>
</div>

<!-- 즐길거리 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-viral"><h2>🔥 즐길거리</h2></div>
    <div class="tg-sm-grid">
        <a href="/worldcup/" class="tg-sm-card"><span class="sm-icon">🏆</span><span class="sm-title">이상형 월드컵</span><span class="sm-desc">나의 이상형 찾기</span></a>
        <a href="/balance-game/" class="tg-sm-card"><span class="sm-icon">⚖️</span><span class="sm-title">밸런스 게임</span><span class="sm-desc">양자택일 선택 게임</span></a>
        <a href="/age-guess/" class="tg-sm-card"><span class="sm-icon">🎂</span><span class="sm-title">나이 맞추기</span><span class="sm-desc">사진으로 나이 추측</span></a>
    </div>
</div>

<!-- 계산기 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-calc"><h2>🧮 계산기</h2></div>
    <div class="tg-sm-grid">
        <a href="/salary-calculator/" class="tg-sm-card"><span class="sm-icon">💰</span><span class="sm-title">연봉 계산기</span><span class="sm-desc">실수령액 바로 확인</span></a>
        <a href="/loan-calculator/" class="tg-sm-card"><span class="sm-icon">🏦</span><span class="sm-title">대출 이자 계산기</span><span class="sm-desc">월 상환액 간편 계산</span></a>
        <a href="/retirement-calculator/" class="tg-sm-card"><span class="sm-icon">💼</span><span class="sm-title">퇴직금 계산기</span><span class="sm-desc">예상 퇴직금 확인</span></a>
        <a href="/bmi-calculator/" class="tg-sm-card"><span class="sm-icon">⚖️</span><span class="sm-title">BMI 계산기</span><span class="sm-desc">체질량지수 확인</span></a>
        <a href="/dday-calculator/" class="tg-sm-card"><span class="sm-icon">📅</span><span class="sm-title">D-day 계산기</span><span class="sm-desc">중요한 날까지 며칠?</span></a>
        <a href="/gpa-calculator/" class="tg-sm-card"><span class="sm-icon">📊</span><span class="sm-title">학점 계산기</span><span class="sm-desc">평균 학점 계산</span></a>
        <a href="/char-counter/" class="tg-sm-card"><span class="sm-icon">✏️</span><span class="sm-title">글자수 세기</span><span class="sm-desc">글자수/바이트 확인</span></a>
        <a href="/unit-converter/" class="tg-sm-card"><span class="sm-icon">📐</span><span class="sm-title">단위 변환기</span><span class="sm-desc">길이/무게/온도 변환</span></a>
        <a href="/exchange-calculator/" class="tg-sm-card"><span class="sm-icon">💱</span><span class="sm-title">환율 계산기</span><span class="sm-desc">실시간 환율 변환</span></a>
        <a href="/annual-leave-calculator/" class="tg-sm-card"><span class="sm-icon">📋</span><span class="sm-title">연차 계산기</span><span class="sm-desc">남은 연차 일수 확인</span></a>
    </div>
</div>

<!-- 유틸리티 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-util"><h2>🔧 유틸리티</h2></div>
    <div class="tg-sm-grid">
        <a href="/qr-generator/" class="tg-sm-card"><span class="sm-icon">📱</span><span class="sm-title">QR코드 생성기</span><span class="sm-desc">QR코드 즉시 생성</span></a>
        <a href="/password-generator/" class="tg-sm-card"><span class="sm-icon">🔑</span><span class="sm-title">비밀번호 생성기</span><span class="sm-desc">안전한 비밀번호 생성</span></a>
        <a href="/color-converter/" class="tg-sm-card"><span class="sm-icon">🎨</span><span class="sm-title">색상 변환기</span><span class="sm-desc">HEX/RGB/HSL 변환</span></a>
    </div>
</div>

<!-- 블로그 카테고리 -->
<div class="tg-sm-section">
    <div class="tg-sm-header tg-sm-h-blog"><h2>📝 블로그 카테고리</h2></div>
    <div class="tg-sm-grid">
        <?php
        $categories = get_categories([
            'orderby'    => 'count',
            'order'      => 'DESC',
            'hide_empty' => false,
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
