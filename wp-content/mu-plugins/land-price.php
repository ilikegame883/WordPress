<?php
/**
 * Plugin Name: Thisgun Land Price
 * Description: 공시지가 조회 안내 및 계산기
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_landprice]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_landprice', function() {
    $nonce = wp_create_nonce( 'nalkkul_lp_nonce' );

    ob_start();
    ?>
    <style>
    .tg-lp{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-lp *{box-sizing:border-box}
    .tg-lp-hero{background:linear-gradient(135deg,#92400e 0%,#d97706 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-lp-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-lp-hero p{margin:0;font-size:14px;color:rgba(255,255,255,.7)}

    /* Guide cards */
    .tg-lp-guide{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-bottom:24px}
    .tg-lp-guide-card{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;transition:transform .2s}
    .tg-lp-guide-card:hover{transform:translateY(-2px)}
    .tg-lp-guide-card h3{margin:0 0 8px;font-size:16px;font-weight:700;color:#92400e}
    .tg-lp-guide-card p{font-size:13px;color:#555;line-height:1.6;margin:0 0 12px}
    .tg-lp-guide-card a.tg-lp-link{display:inline-block;padding:8px 20px;border-radius:8px;background:#d97706;color:#fff;text-decoration:none;font-size:13px;font-weight:600;transition:background .2s}
    .tg-lp-guide-card a.tg-lp-link:hover{background:#b45309}

    /* Calculator */
    .tg-lp-calc{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #fef3c7;margin-bottom:24px}
    .tg-lp-calc h3{margin:0 0 16px;font-size:18px;font-weight:700;color:#92400e}
    .tg-lp-calc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:16px}
    .tg-lp-calc-field{display:flex;flex-direction:column;gap:6px}
    .tg-lp-calc-field label{font-size:13px;font-weight:600;color:#555}
    .tg-lp-calc-field input,.tg-lp-calc-field select{padding:10px 14px;border:1px solid #ddd;border-radius:8px;font-size:14px}
    .tg-lp-calc-btn{padding:12px 32px;border-radius:10px;border:none;background:#d97706;color:#fff;font-size:15px;font-weight:700;cursor:pointer;transition:background .2s}
    .tg-lp-calc-btn:hover{background:#b45309}
    .tg-lp-calc-result{margin-top:16px;padding:20px;background:#fffbeb;border-radius:10px;border:1px solid #fef3c7;display:none}
    .tg-lp-calc-result h4{margin:0 0 12px;font-size:15px;font-weight:700;color:#92400e}
    .tg-lp-calc-result-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
    .tg-lp-calc-result-item{padding:12px;background:#fff;border-radius:8px;border:1px solid #fde68a}
    .tg-lp-calc-result-item dt{font-size:11px;color:#888;margin-bottom:4px}
    .tg-lp-calc-result-item dd{font-size:18px;font-weight:800;color:#92400e;margin:0}

    /* Info table */
    .tg-lp-info{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:24px}
    .tg-lp-info h3{margin:0 0 16px;font-size:16px;font-weight:700;color:#333}
    .tg-lp-info table{width:100%;border-collapse:collapse}
    .tg-lp-info table th{background:#fffbeb;padding:10px 14px;font-size:13px;font-weight:600;color:#555;text-align:left;border-bottom:2px solid #fde68a}
    .tg-lp-info table td{padding:10px 14px;font-size:13px;color:#333;border-bottom:1px solid #f0f0f0}

    /* SEO */
    .tg-lp-seo{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:24px;font-size:14px;line-height:1.8;color:#444}
    .tg-lp-seo h3{font-size:18px;font-weight:700;color:#92400e;margin:0 0 16px}
    .tg-lp-seo h4{font-size:15px;font-weight:700;color:#333;margin:16px 0 8px}
    .tg-lp-seo ul{margin:8px 0;padding-left:20px}
    .tg-lp-seo li{margin-bottom:4px}

    @media(max-width:600px){
        .tg-lp-hero{padding:24px 18px}
        .tg-lp-hero h2{font-size:20px}
        .tg-lp-guide{grid-template-columns:1fr}
        .tg-lp-calc-grid{grid-template-columns:1fr}
    }

    body.dark-mode .tg-lp-hero{background:linear-gradient(135deg,#451a03 0%,#92400e 100%)}
    body.dark-mode .tg-lp-guide-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-lp-guide-card h3{color:#fbbf24}
    body.dark-mode .tg-lp-guide-card p{color:#a1a1aa}
    body.dark-mode .tg-lp-calc{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-lp-calc h3{color:#fbbf24}
    body.dark-mode .tg-lp-calc-field label{color:#a1a1aa}
    body.dark-mode .tg-lp-calc-field input,.tg-lp-calc-field select{background:#374151;border-color:#4b5563;color:#e4e4e7}
    body.dark-mode .tg-lp-calc-result{background:#292524;border-color:#44403c}
    body.dark-mode .tg-lp-calc-result h4{color:#fbbf24}
    body.dark-mode .tg-lp-calc-result-item{background:#1f2937;border-color:#44403c}
    body.dark-mode .tg-lp-calc-result-item dt{color:#71717a}
    body.dark-mode .tg-lp-calc-result-item dd{color:#fbbf24}
    body.dark-mode .tg-lp-info{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-lp-info h3{color:#e4e4e7}
    body.dark-mode .tg-lp-info table th{background:#292524;color:#a1a1aa;border-bottom-color:#44403c}
    body.dark-mode .tg-lp-info table td{color:#d1d5db;border-bottom-color:#374151}
    body.dark-mode .tg-lp-seo{background:#1f2937;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-lp-seo h3{color:#fbbf24}
    body.dark-mode .tg-lp-seo h4{color:#e4e4e7}
    </style>

    <div class="tg-lp">
        <div class="tg-lp-hero">
            <h2>공시지가 조회</h2>
            <p>개별공시지가 조회 방법 안내 및 토지 가치 예상 계산기</p>
        </div>

        <!-- 조회 안내 카드 -->
        <div class="tg-lp-guide">
            <div class="tg-lp-guide-card">
                <h3>일사편리 (부동산종합정보)</h3>
                <p>국토교통부에서 운영하는 부동산 종합정보 포털입니다. 개별공시지가, 개별주택가격, 공동주택가격 등을 한 번에 조회할 수 있습니다.</p>
                <a href="https://kras.go.kr" target="_blank" rel="noopener noreferrer" class="tg-lp-link">일사편리 바로가기</a>
            </div>
            <div class="tg-lp-guide-card">
                <h3>부동산공시가격 알리미</h3>
                <p>한국부동산원에서 운영하는 공시가격 조회 서비스입니다. 표준지공시지가, 개별공시지가, 공동주택 공시가격을 확인할 수 있습니다.</p>
                <a href="https://www.realtyprice.kr" target="_blank" rel="noopener noreferrer" class="tg-lp-link">공시가격 알리미 바로가기</a>
            </div>
            <div class="tg-lp-guide-card">
                <h3>정부24 (민원 신청)</h3>
                <p>개별공시지가 확인원을 온라인으로 발급받을 수 있습니다. 토지 관련 민원 서류가 필요할 때 이용하세요.</p>
                <a href="https://www.gov.kr" target="_blank" rel="noopener noreferrer" class="tg-lp-link">정부24 바로가기</a>
            </div>
        </div>

        <!-- 예상 시가 계산기 -->
        <div class="tg-lp-calc">
            <h3>토지 예상 시가 계산기</h3>
            <div class="tg-lp-calc-grid">
                <div class="tg-lp-calc-field">
                    <label>토지 면적 (m2)</label>
                    <input type="number" id="tg-lp-area" placeholder="예: 330" min="1" step="0.01">
                </div>
                <div class="tg-lp-calc-field">
                    <label>공시지가 (원/m2)</label>
                    <input type="number" id="tg-lp-price" placeholder="예: 500000" min="0" step="1000">
                </div>
                <div class="tg-lp-calc-field">
                    <label>현실화율 (%)</label>
                    <select id="tg-lp-rate">
                        <option value="65">65% (일반 토지)</option>
                        <option value="70" selected>70% (평균)</option>
                        <option value="75">75% (도심지)</option>
                        <option value="80">80% (주요 상업지)</option>
                        <option value="85">85% (고가 토지)</option>
                    </select>
                </div>
            </div>
            <button type="button" class="tg-lp-calc-btn" id="tg-lp-calc-btn">계산하기</button>
            <div class="tg-lp-calc-result" id="tg-lp-calc-result">
                <h4>계산 결과</h4>
                <div class="tg-lp-calc-result-grid">
                    <dl class="tg-lp-calc-result-item">
                        <dt>공시지가 총액</dt>
                        <dd id="tg-lp-r-total">-</dd>
                    </dl>
                    <dl class="tg-lp-calc-result-item">
                        <dt>예상 시가 (시장가)</dt>
                        <dd id="tg-lp-r-market">-</dd>
                    </dl>
                    <dl class="tg-lp-calc-result-item">
                        <dt>면적 (평)</dt>
                        <dd id="tg-lp-r-pyung">-</dd>
                    </dl>
                    <dl class="tg-lp-calc-result-item">
                        <dt>평당 예상 시가</dt>
                        <dd id="tg-lp-r-perpyung">-</dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- 공시지가 현실화율 참고 표 -->
        <div class="tg-lp-info">
            <h3>2024년 공시지가 현실화율 참고</h3>
            <table>
                <thead>
                    <tr><th>구분</th><th>현실화율</th><th>설명</th></tr>
                </thead>
                <tbody>
                    <tr><td>표준지 공시지가</td><td>65.5%</td><td>전국 대표 50만 필지 기준</td></tr>
                    <tr><td>개별 공시지가</td><td>약 65~70%</td><td>시군구에서 산정, 표준지 기반</td></tr>
                    <tr><td>공동주택 공시가격</td><td>약 69%</td><td>아파트, 다세대 등</td></tr>
                    <tr><td>개별주택 공시가격</td><td>약 53.6%</td><td>단독, 다가구 주택</td></tr>
                </tbody>
            </table>
        </div>

        <!-- SEO -->
        <div class="tg-lp-seo">
            <h3>공시지가 완전 가이드</h3>
            <p>공시지가는 국토교통부 장관이 조사 및 평가하여 공시하는 토지의 단위면적당(m2) 가격을 의미합니다. 매년 1월 1일 기준으로 평가되며, 재산세, 종합부동산세, 양도소득세, 상속세, 증여세 등 각종 세금의 과세 기준으로 활용됩니다. 또한 건강보험료 산정, 기초연금 수급 자격 판단, 국민연금 등 사회보장 제도에서도 중요한 기준이 됩니다.</p>

            <h4>개별공시지가 vs 표준공시지가</h4>
            <ul>
                <li><strong>표준공시지가</strong>: 국토교통부가 전국 약 50만 필지를 대상으로 감정평가사를 통해 직접 조사 및 평가합니다. 매년 1월 1일 기준으로 산정되며, 개별공시지가 산정의 기초 자료로 활용됩니다.</li>
                <li><strong>개별공시지가</strong>: 시장/군수/구청장이 표준공시지가를 기준으로 관할 구역 내 모든 토지에 대해 산정합니다. 표준지와의 토지 특성을 비교하여 가격을 결정하며, 각종 세금과 부담금의 직접적인 기준이 됩니다.</li>
            </ul>

            <h4>공시지가와 세금의 관계</h4>
            <p>공시지가는 재산세와 종합부동산세 산정의 핵심 기준입니다. 재산세는 공시지가에 공정시장가액비율(현재 토지 70%)을 곱한 과세표준에 세율을 적용합니다. 종합부동산세는 전국의 토지 공시지가 합산액이 기준금액(5억원 또는 80억원)을 초과하면 부과됩니다. 양도소득세에서는 취득 당시와 양도 당시의 공시지가를 기준으로 양도차익을 계산하기도 합니다.</p>

            <h4>공시지가 이의신청</h4>
            <p>공시지가가 부당하다고 판단되면, 공시일로부터 30일 이내에 시군구청에 이의신청을 할 수 있습니다. 이의신청 결과에 불복하면 행정심판이나 행정소송도 가능합니다. 이의신청 시에는 인근 유사 토지의 공시지가, 실거래가, 감정평가서 등 구체적인 자료를 준비하면 유리합니다.</p>
        </div>
    </div>

    <script>
    (function(){
        document.getElementById('tg-lp-calc-btn').addEventListener('click',function(){
            var area=parseFloat(document.getElementById('tg-lp-area').value)||0;
            var price=parseFloat(document.getElementById('tg-lp-price').value)||0;
            var rate=parseFloat(document.getElementById('tg-lp-rate').value)||70;

            if(area<=0||price<=0){alert('토지 면적과 공시지가를 입력해주세요.');return;}

            var total=area*price;
            var market=total/(rate/100);
            var pyung=area/3.3058;
            var perPyung=market/pyung;

            document.getElementById('tg-lp-r-total').textContent=formatWon(total);
            document.getElementById('tg-lp-r-market').textContent=formatWon(market);
            document.getElementById('tg-lp-r-pyung').textContent=pyung.toFixed(1)+'평';
            document.getElementById('tg-lp-r-perpyung').textContent=formatWon(perPyung);
            document.getElementById('tg-lp-calc-result').style.display='block';
        });

        function formatWon(n){
            if(n>=100000000){
                var eok=Math.floor(n/100000000);
                var rest=n%100000000;
                if(rest>=10000){
                    return eok+'억 '+Math.round(rest/10000).toLocaleString()+'만원';
                }
                return eok+'억원';
            }
            if(n>=10000){
                return Math.round(n/10000).toLocaleString()+'만원';
            }
            return Math.round(n).toLocaleString()+'원';
        }
    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  페이지 자동 생성 & 메뉴 등록
 * ────────────────────────────────────────────── */
function nalkkul_lp_setup_page() {
    if ( get_option( 'nalkkul_lp_page_created' ) ) {
        return;
    }
    $existing = get_page_by_path( 'land-price' );
    if ( $existing ) {
        update_option( 'nalkkul_lp_page_created', true );
        return;
    }
    $page_id = wp_insert_post( array(
        'post_title'   => '공시지가 조회',
        'post_name'    => 'land-price',
        'post_content' => '[nalkkul_landprice]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );
    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_lp_page_created', true );
        $locations = get_nav_menu_locations();
        $menu_id = $locations['primary'] ?? 0;
        if ( ! $menu_id ) {
            $menu_obj = wp_get_nav_menu_object( urldecode( '%eb%a9%94%ec%9d%b8-%eb%a9%94%eb%89%b4' ) );
            if ( $menu_obj ) $menu_id = $menu_obj->term_id;
        }
        if ( $menu_id ) {
            $menu_items = wp_get_nav_menu_items( $menu_id );
            $parent_id = 0;
            if ( $menu_items ) {
                foreach ( $menu_items as $item ) {
                    if ( $item->title === '도구' ) { $parent_id = $item->ID; break; }
                }
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => '공시지가 조회',
                'menu-item-url'       => home_url( '/land-price/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_lp_setup_page' );
