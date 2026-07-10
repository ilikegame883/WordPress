<?php
/**
 * Plugin Name: Homepage Sections Shortcode
 * Description: Custom homepage layout for 무엇이든알아보자
 */

if (!defined('ABSPATH')) exit;

add_shortcode('nalkkul_homepage', 'nalkkul_homepage_render');

function nalkkul_homepage_render($atts) {
    ob_start();
    ?>
<style>
/* ===== GeneratePress Overrides ===== */
.page-id-506 .inside-article { padding: 0; }
.page-id-506 .entry-content { margin: 0; max-width: 100%; }
.page-id-506 .site-content { padding: 0; }
.page-id-506 .content-area { width: 100%; }
.page-id-506 .container.grid-container { max-width: 100%; padding: 0; }

/* ===== Reset & Base ===== */
.tg-home * { box-sizing: border-box; margin: 0; padding: 0; }
.tg-home { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans KR', sans-serif; color: #333; line-height: 1.6; overflow-x: hidden; }
.tg-home a { text-decoration: none; color: inherit; }
.tg-section { padding: 60px 20px; }
.tg-inner { max-width: 1200px; margin: 0 auto; }
.tg-section-title { font-size: 1.8rem; font-weight: 700; text-align: center; margin-bottom: 12px; }
.tg-section-sub { text-align: center; color: #666; margin-bottom: 40px; font-size: 1.05rem; }

/* ===== Hero ===== */
.tg-hero { background: linear-gradient(135deg, #3498db 0%, #8e44ad 100%); color: #fff; text-align: center; padding: 80px 20px 70px; }
.tg-hero h1 { font-size: 2.8rem; font-weight: 800; margin-bottom: 16px; text-shadow: 0 2px 8px rgba(0,0,0,.15); }
.tg-hero p { font-size: 1.2rem; opacity: .92; margin-bottom: 32px; max-width: 600px; margin-left: auto; margin-right: auto; }
.tg-search-wrap { max-width: 520px; margin: 0 auto; position: relative; }
.tg-search-wrap input { width: 100%; padding: 16px 54px 16px 22px; border: none; border-radius: 50px; font-size: 1rem; outline: none; box-shadow: 0 4px 20px rgba(0,0,0,.15); }
.tg-search-wrap button { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); background: #3498db; border: none; color: #fff; width: 42px; height: 42px; border-radius: 50%; font-size: 1.2rem; cursor: pointer; transition: background .2s; }
.tg-search-wrap button:hover { background: #2980b9; }

/* ===== Icon Grid (Popular Services) ===== */
.tg-popular { background: #fff; }
.tg-icon-row-label { font-size: 1rem; font-weight: 600; color: #888; margin-bottom: 16px; padding-left: 4px; }
.tg-icon-grid { display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 32px; }
.tg-icon-card { flex: 1 1 140px; max-width: 180px; background: #f8f9ff; border-radius: 16px; padding: 24px 12px; text-align: center; transition: transform .2s, box-shadow .2s; cursor: pointer; border: 1px solid #eef1f8; }
.tg-icon-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(52,152,219,.15); }
.tg-icon-card .icon { font-size: 2.4rem; margin-bottom: 10px; display: block; }
.tg-icon-card .label { font-size: .95rem; font-weight: 600; color: #444; }

/* ===== Tool Cards ===== */
.tg-tools { background: #f5f7fa; }
.tg-tool-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.tg-tool-card { background: #fff; border-radius: 14px; padding: 28px 20px; text-align: center; border: 1px solid #e8ecf1; transition: transform .2s, box-shadow .2s; }
.tg-tool-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.08); }
.tg-tool-card .icon { font-size: 2rem; margin-bottom: 10px; display: block; }
.tg-tool-card .label { font-size: 1rem; font-weight: 600; }
.tg-tool-card .desc { font-size: .85rem; color: #888; margin-top: 6px; }

/* ===== Daily Fortune ===== */
.tg-fortune { background: #fff; }
.tg-fortune-box { max-width: 700px; margin: 0 auto; background: linear-gradient(135deg, #fff9e6 0%, #fff0f5 100%); border-radius: 20px; padding: 40px 32px; text-align: center; border: 1px solid #f0e6d3; }
.tg-fortune-box .fortune-emoji { font-size: 3rem; margin-bottom: 12px; }
.tg-fortune-box .fortune-msg { font-size: 1.15rem; font-weight: 500; margin-bottom: 20px; color: #555; line-height: 1.7; }
.tg-fortune-info { display: flex; justify-content: center; gap: 24px; flex-wrap: wrap; margin-bottom: 24px; }
.tg-fortune-info .info-item { background: #fff; border-radius: 12px; padding: 12px 20px; font-size: .95rem; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
.tg-fortune-info .info-item span { font-weight: 700; }
.tg-fortune-btn { display: inline-block; background: linear-gradient(135deg, #3498db, #8e44ad); color: #fff; padding: 14px 32px; border-radius: 50px; font-size: 1rem; font-weight: 600; transition: opacity .2s; }
.tg-fortune-btn:hover { opacity: .88; color: #fff; }

/* ===== Recent Posts ===== */
.tg-posts { background: #f5f7fa; }
.tg-post-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 36px; }
.tg-post-card { background: #fff; border-radius: 14px; overflow: hidden; border: 1px solid #e8ecf1; transition: transform .2s, box-shadow .2s; }
.tg-post-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.08); }
.tg-post-card .post-body { padding: 20px; }
.tg-post-card .post-cat { display: inline-block; background: #e8f4fd; color: #3498db; font-size: .78rem; font-weight: 600; padding: 3px 10px; border-radius: 20px; margin-bottom: 10px; }
.tg-post-card .post-title { font-size: 1.05rem; font-weight: 700; margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.tg-post-card .post-excerpt { font-size: .88rem; color: #888; margin-bottom: 10px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.tg-post-card .post-date { font-size: .8rem; color: #aaa; }
.tg-more-btn { display: block; text-align: center; }
.tg-more-btn a { display: inline-block; background: #fff; border: 2px solid #3498db; color: #3498db; padding: 12px 32px; border-radius: 50px; font-weight: 600; transition: all .2s; }
.tg-more-btn a:hover { background: #3498db; color: #fff; }

/* ===== Category Browse ===== */
.tg-categories { background: #fff; }
.tg-cat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.tg-cat-card { border-radius: 14px; padding: 28px 20px; text-align: center; color: #fff; font-weight: 700; font-size: 1.1rem; transition: transform .2s, box-shadow .2s; cursor: pointer; }
.tg-cat-card:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0,0,0,.15); }
.tg-cat-card .cat-icon { font-size: 2rem; display: block; margin-bottom: 8px; }

/* ===== Footer CTA ===== */
.tg-footer-cta { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: #fff; text-align: center; padding: 60px 20px; }
.tg-footer-cta h2 { font-size: 1.8rem; margin-bottom: 14px; }
.tg-footer-cta p { opacity: .85; max-width: 500px; margin: 0 auto 24px; }
.tg-footer-links { display: flex; justify-content: center; gap: 24px; flex-wrap: wrap; }
.tg-footer-links a { color: rgba(255,255,255,.8); font-size: .9rem; transition: color .2s; }
.tg-footer-links a:hover { color: #fff; }

/* ===== Responsive ===== */
@media (max-width: 900px) {
    .tg-tool-grid, .tg-post-grid, .tg-cat-grid { grid-template-columns: repeat(2, 1fr); }
    .tg-hero h1 { font-size: 2.2rem; }
}
@media (max-width: 600px) {
    .tg-hero { padding: 50px 16px 40px; }
    .tg-hero h1 { font-size: 1.8rem; }
    .tg-hero p { font-size: 1rem; }
    .tg-section { padding: 40px 16px; }
    .tg-section-title { font-size: 1.4rem; }
    .tg-tool-grid { grid-template-columns: 1fr; }
    .tg-post-grid { grid-template-columns: 1fr; }
    .tg-cat-grid { grid-template-columns: repeat(2, 1fr); }
    .tg-icon-card { flex: 1 1 100px; max-width: 150px; padding: 18px 8px; }
    .tg-fortune-box { padding: 28px 18px; }
    .tg-fortune-info { gap: 12px; }
}
</style>

<div class="tg-home">

<!-- ===== Hero Banner ===== -->
<section class="tg-hero">
    <div class="tg-inner">
        <h1>무엇이든 알아보자!</h1>
        <p>실용 계산기, IT 정보, 공공데이터 도구까지 — 당신이 궁금한 모든 것</p>
        <form class="tg-search-wrap" action="<?php echo esc_url(home_url('/')); ?>" method="get">
            <input type="text" name="s" placeholder="궁금한 것을 검색해 보세요..." aria-label="검색">
            <button type="submit" aria-label="검색">🔍</button>
        </form>
    </div>
</section>

<!-- Entertainment sections are intentionally not part of the utility-focused homepage. -->
<?php if ( defined('NALKKUL_SHOW_ENTERTAINMENT') && NALKKUL_SHOW_ENTERTAINMENT ) : ?>
<section class="tg-section tg-popular">
    <div class="tg-inner">
        <h2 class="tg-section-title">오늘의 인기 서비스</h2>
        <p class="tg-section-sub">가장 많이 찾는 운세와 심리 테스트</p>

        <p class="tg-icon-row-label">🔮 운세 & 궁합</p>
        <div class="tg-icon-grid">
            <a href="/tarot/" class="tg-icon-card"><span class="icon">🔮</span><span class="label">타로</span></a>
            <a href="/saju/" class="tg-icon-card"><span class="icon">🏛️</span><span class="label">사주</span></a>
            <a href="/gunghap/" class="tg-icon-card"><span class="icon">💕</span><span class="label">궁합</span></a>
        </div>

        <p class="tg-icon-row-label">🧠 심리 테스트</p>
        <div class="tg-icon-grid">
            <a href="/mbti-test/" class="tg-icon-card"><span class="icon">🧠</span><span class="label">MBTI</span></a>
            <a href="/love-test/" class="tg-icon-card"><span class="icon">💝</span><span class="label">연애 스타일</span></a>
            <a href="/animal-test/" class="tg-icon-card"><span class="icon">🐾</span><span class="label">닮은 동물</span></a>
            <a href="/color-test/" class="tg-icon-card"><span class="icon">🌈</span><span class="label">색깔 성격</span></a>
            <a href="/past-life-test/" class="tg-icon-card"><span class="icon">🔮</span><span class="label">전생</span></a>
        </div>
    </div>
</section>

<section class="tg-section tg-popular">
    <div class="tg-inner">
        <h2 class="tg-section-title">🎮 게임</h2>
        <p class="tg-section-sub">간단하고 재미있는 게임을 즐겨보세요</p>
        <div class="tg-icon-grid">
            <a href="/number-baseball/" class="tg-icon-card"><span class="icon">⚾</span><span class="label">숫자 야구</span></a>
            <a href="/word-chain/" class="tg-icon-card"><span class="icon">💬</span><span class="label">끝말잇기</span></a>
            <a href="/reaction-test/" class="tg-icon-card"><span class="icon">⚡</span><span class="label">반응속도 테스트</span></a>
            <a href="/typing-test/" class="tg-icon-card"><span class="icon">⌨️</span><span class="label">타이핑 테스트</span></a>
            <a href="/lotto-generator/" class="tg-icon-card"><span class="icon">🎰</span><span class="label">로또 번호 생성기</span></a>
        </div>
    </div>
</section>

<section class="tg-section tg-popular" style="background:#f5f7fa;">
    <div class="tg-inner">
        <h2 class="tg-section-title">🔥 바이럴 콘텐츠</h2>
        <p class="tg-section-sub">친구들과 함께 즐기는 인기 콘텐츠</p>
        <div class="tg-icon-grid">
            <a href="/worldcup/" class="tg-icon-card"><span class="icon">🏆</span><span class="label">이상형 월드컵</span></a>
            <a href="/balance-game/" class="tg-icon-card"><span class="icon">⚖️</span><span class="label">밸런스 게임</span></a>
            <a href="/age-guess/" class="tg-icon-card"><span class="icon">🎂</span><span class="label">나이 맞추기</span></a>
        </div>
    </div>
</section>
<?php endif; // NALKKUL_SHOW_ENTERTAINMENT ?>

<!-- ===== 실용 도구 모음 ===== -->
<section class="tg-section tg-tools">
    <div class="tg-inner">
        <h2 class="tg-section-title">실용 도구 모음</h2>
        <p class="tg-section-sub">일상에서 바로 쓸 수 있는 편리한 계산기와 도구</p>
        <div class="tg-tool-grid">
            <?php
            $tools = [
                ['📈', '주식 분석', '기술적 지표와 시장 요약', '/stock-analysis/'],
                ['🏠', '서울 아파트 실거래가', '서울 25개 자치구 매매 데이터', '/real-estate/'],
                ['🏢', '기업개요 조회', '금융위원회 기업 기본정보', '/company-info/'],
                ['🔑', '전월세 실거래가', '전세·월세 거래 내역', '/rent-price/'],
                ['🌫️', '미세먼지', '실시간 대기질 정보', '/air-quality/'],
                ['🏥', '병원 찾기', '진료과목별 주변 병원', '/hospital/'],
                ['💊', '약국 찾기', '영업시간과 위치 확인', '/pharmacy/'],
                ['✅', '사업자 조회', '휴·폐업 상태 확인', '/biz-check/'],
            ];
            foreach ($tools as $t) {
                printf(
                    '<a href="%s" class="tg-tool-card"><span class="icon">%s</span><span class="label">%s</span><span class="desc">%s</span></a>',
                    esc_url($t[3]), $t[0], esc_html($t[1]), esc_html($t[2])
                );
            }
            ?>
        </div>
    </div>
</section>

<?php if ( defined('NALKKUL_SHOW_ENTERTAINMENT') && NALKKUL_SHOW_ENTERTAINMENT ) : ?>
<!-- ===== 오늘의 운세 ===== -->
<section class="tg-section tg-fortune">
    <div class="tg-inner">
        <h2 class="tg-section-title">오늘의 운세</h2>
        <p class="tg-section-sub">매일 바뀌는 오늘의 운세를 확인해 보세요</p>
        <div class="tg-fortune-box" id="tg-fortune-widget">
            <div class="fortune-emoji" id="fortune-zodiac"></div>
            <div class="fortune-msg" id="fortune-msg"></div>
            <div class="tg-fortune-info">
                <div class="info-item">🎨 행운의 색 <span id="fortune-color"></span></div>
                <div class="info-item">🔢 행운의 숫자 <span id="fortune-number"></span></div>
                <div class="info-item">🐾 올해의 띠 <span id="fortune-animal"></span></div>
            </div>
            <a href="/saju/" class="tg-fortune-btn">자세한 운세 보기 →</a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== 최신 인기 글 ===== -->
<section class="tg-section tg-posts">
    <div class="tg-inner">
        <h2 class="tg-section-title">최신 인기 글</h2>
        <p class="tg-section-sub">새로 올라온 유용한 정보를 확인하세요</p>
        <div class="tg-post-grid">
            <?php
            $recent = new WP_Query([
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 6,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'meta_query'     => [
                    'relation' => 'OR',
                    [
                        'key'     => '_yoast_wpseo_meta-robots-noindex',
                        'compare' => 'NOT EXISTS',
                    ],
                    [
                        'key'     => '_yoast_wpseo_meta-robots-noindex',
                        'value'   => '1',
                        'compare' => '!=',
                    ],
                ],
            ]);
            if ($recent->have_posts()) :
                while ($recent->have_posts()) : $recent->the_post();
                    $cats = get_the_category();
                    $cat_name = !empty($cats) ? $cats[0]->name : '일반';
                    $excerpt = mb_strimwidth(get_the_excerpt(), 0, 80, '…');
            ?>
            <a href="<?php the_permalink(); ?>" class="tg-post-card">
                <div class="post-body">
                    <span class="post-cat"><?php echo esc_html($cat_name); ?></span>
                    <h3 class="post-title"><?php the_title(); ?></h3>
                    <p class="post-excerpt"><?php echo esc_html($excerpt); ?></p>
                    <span class="post-date"><?php echo get_the_date('Y.m.d'); ?></span>
                </div>
            </a>
            <?php
                endwhile;
                wp_reset_postdata();
            endif;
            ?>
        </div>
        <div class="tg-more-btn">
            <a href="/blog/">더 많은 글 보기 →</a>
        </div>
    </div>
</section>

<!-- ===== 핵심 주제 바로가기 ===== -->
<section class="tg-section tg-categories">
    <div class="tg-inner">
        <h2 class="tg-section-title">핵심 주제 바로가기</h2>
        <p class="tg-section-sub">공공데이터 도구 중심으로 필요한 주제를 선택해 보세요</p>
        <div class="tg-cat-grid">
            <?php
            $cat_list = [
                ['📈', '투자·사업 확인', '#3498db', '/stock-analysis/'],
                ['🏠', '부동산 데이터', '#1abc9c', '/real-estate/'],
                ['🌫️', '대기질 확인', '#27ae60', '/air-quality/'],
                ['🏥', '병원·약국 찾기', '#e74c3c', '/hospital/'],
                ['✅', '사업자·기업 조회', '#8e44ad', '/biz-check/'],
                ['🧭', '전체 도구 모음', '#2c3e50', '/sitemap-page/'],
            ];
            foreach ($cat_list as $c) {
                printf(
                    '<a href="%s" class="tg-cat-card" style="background:%s"><span class="cat-icon">%s</span>%s</a>',
                    esc_url($c[3]), esc_attr($c[2]), $c[0], esc_html($c[1])
                );
            }
            ?>
        </div>
    </div>
</section>

<!-- ===== Footer CTA ===== -->
<section class="tg-footer-cta">
    <h2>매일 새로운 정보를 만나보세요!</h2>
    <p>무엇이든알아보자는 실용 계산기, IT 개발 정보, 공공데이터 도구 등 일상에서 필요한 모든 정보를 제공합니다.</p>
    <div class="tg-footer-links">
        <a href="/about/">소개</a>
        <a href="/%EA%B0%9C%EC%9D%B8%EC%A0%95%EB%B3%B4%EC%B2%98%EB%A6%AC%EB%B0%A9%EC%B9%A8/">개인정보처리방침</a>
        <a href="/%EC%9D%B4%EC%9A%A9%EC%95%BD%EA%B4%80/">이용약관</a>
    </div>
</section>

</div><!-- .tg-home -->

<?php if ( defined('NALKKUL_SHOW_ENTERTAINMENT') && NALKKUL_SHOW_ENTERTAINMENT ) : ?>
<script>
(function(){
    var now = new Date();
    var dayOfYear = Math.floor((now - new Date(now.getFullYear(),0,0)) / 86400000);
    var year = now.getFullYear();

    // 띠 (zodiac animals)
    var animals = ['🐒 원숭이','🐓 닭','🐕 개','🐖 돼지','🐀 쥐','🐂 소','🐅 호랑이','🐇 토끼','🐉 용','🐍 뱀','🐎 말','🐑 양'];
    var animalIdx = year % 12;
    document.getElementById('fortune-animal').textContent = animals[animalIdx];

    // 오늘의 운세 메시지
    var msgs = [
        '오늘은 새로운 기회가 찾아올 수 있는 날입니다. 열린 마음으로 주변을 살펴보세요.',
        '인간관계에서 좋은 소식이 기다리고 있습니다. 오래된 친구에게 연락해 보세요.',
        '금전적으로 안정된 하루입니다. 계획적인 소비가 행운을 가져옵니다.',
        '창의력이 빛나는 날입니다. 새로운 아이디어를 적극적으로 표현해 보세요.',
        '건강에 특별히 신경 쓰면 좋은 날입니다. 가벼운 운동이 기분 전환에 도움됩니다.',
        '주변 사람들의 도움으로 어려운 일이 풀릴 수 있습니다. 감사한 마음을 전하세요.',
        '오늘은 학습과 자기계발에 좋은 에너지가 흐릅니다. 새로운 것을 배워보세요.',
        '직장이나 학업에서 인정받을 수 있는 기회가 있습니다. 자신감을 가지세요.',
        '여행이나 외출이 행운을 가져다 줄 수 있습니다. 새로운 장소를 방문해 보세요.',
        '오늘은 결단력이 필요한 날입니다. 미루지 말고 중요한 결정을 내려보세요.',
        '예상치 못한 행운이 찾아올 수 있습니다. 긍정적인 마음을 유지하세요.',
        '가족과 함께하는 시간이 큰 행복을 가져다줄 하루입니다.',
        '작은 변화가 큰 행운을 불러올 수 있습니다. 일상에 변화를 줘보세요.',
        '오늘은 집중력이 높아지는 날입니다. 중요한 업무를 처리하기 좋습니다.',
        '마음의 여유를 갖는 것이 오늘의 핵심입니다. 차 한 잔의 여유를 즐기세요.',
        '새로운 만남이 인생에 긍정적인 영향을 줄 수 있는 날입니다.',
        '오늘은 재정적 결정에 신중해야 합니다. 큰 지출은 내일로 미루세요.',
        '숨은 재능을 발견할 수 있는 날입니다. 평소 안 하던 것에 도전해 보세요.',
        '오늘의 노력이 내일의 큰 성과로 이어집니다. 꾸준히 나아가세요.',
        '주변으로부터 좋은 소식을 들을 수 있는 날입니다. 연락을 기대해 보세요.'
    ];
    document.getElementById('fortune-msg').textContent = msgs[dayOfYear % msgs.length];

    // 행운의 색
    var colors = ['빨강','주황','노랑','초록','파랑','남색','보라','분홍','하늘색','금색','은색','연두'];
    document.getElementById('fortune-color').textContent = colors[dayOfYear % colors.length];

    // 행운의 숫자
    var luckyNum = ((dayOfYear * 7 + 13) % 45) + 1;
    var luckyNum2 = ((dayOfYear * 3 + 29) % 45) + 1;
    if(luckyNum2 === luckyNum) luckyNum2 = (luckyNum2 % 45) + 1;
    document.getElementById('fortune-number').textContent = luckyNum + ', ' + luckyNum2;

    // 띠 이모지 for hero
    var zodiacEmojis = ['🐒','🐓','🐕','🐖','🐀','🐂','🐅','🐇','🐉','🐍','🐎','🐑'];
    var fortuneEmojis = ['☀️','🌙','⭐','🌟','✨','🍀','🌸','🎋','🎑','🌺'];
    document.getElementById('fortune-zodiac').textContent = fortuneEmojis[dayOfYear % fortuneEmojis.length];
})();
</script>
<?php endif; ?>
    <?php
    return ob_get_clean();
}
