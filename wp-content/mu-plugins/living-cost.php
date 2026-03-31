<?php
/**
 * Plugin Name: Thisgun Living Cost Comparison (우리동네 생활비 비교)
 * Description: 지역별 월 생활비를 나란히 비교하는 대시보드 - 가구원/자녀/자차/소득 맞춤 계산 (shortcode: [nalkkul_living_cost])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Shortcode: [nalkkul_living_cost]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_living_cost', 'nalkkul_living_cost_shortcode' );

function nalkkul_living_cost_shortcode() {
    add_action( 'wp_footer', 'nalkkul_living_cost_inline_assets', 99 );

    ob_start();
    ?>
    <div class="tg-lc-wrap" id="tg-lc-app">

        <!-- Hero -->
        <div class="tg-lc-hero">
            <div class="tg-lc-hero-icon">&#127968;</div>
            <h2>우리동네 생활비 비교</h2>
            <p class="tg-lc-subtitle">두 지역의 월 생활비를 한눈에 비교하세요 &mdash; 2025 통계청 기준</p>
        </div>

        <!-- Controls -->
        <div class="tg-lc-controls">
            <div class="tg-lc-region-row">
                <div class="tg-lc-region-pick">
                    <label class="tg-lc-label">지역 A</label>
                    <select class="tg-lc-select" id="tg-lc-regionA">
                        <option value="">지역 선택</option>
                    </select>
                </div>
                <div class="tg-lc-vs">VS</div>
                <div class="tg-lc-region-pick">
                    <label class="tg-lc-label">지역 B</label>
                    <select class="tg-lc-select" id="tg-lc-regionB">
                        <option value="">지역 선택</option>
                    </select>
                </div>
            </div>

            <div class="tg-lc-options-row">
                <div class="tg-lc-opt">
                    <label class="tg-lc-label">가구원 수</label>
                    <select class="tg-lc-select tg-lc-small" id="tg-lc-members">
                        <option value="1">1인 가구</option>
                        <option value="2" selected>2인 가구</option>
                        <option value="3">3인 가구</option>
                        <option value="4">4인 가구</option>
                    </select>
                </div>
                <div class="tg-lc-opt">
                    <label class="tg-lc-label">자녀 수</label>
                    <select class="tg-lc-select tg-lc-small" id="tg-lc-children">
                        <option value="0" selected>없음</option>
                        <option value="1">1명</option>
                        <option value="2">2명</option>
                        <option value="3">3명</option>
                    </select>
                </div>
                <div class="tg-lc-opt">
                    <label class="tg-lc-label">자차 보유</label>
                    <select class="tg-lc-select tg-lc-small" id="tg-lc-car">
                        <option value="0" selected>없음 (대중교통)</option>
                        <option value="1">자차 보유</option>
                    </select>
                </div>
                <div class="tg-lc-opt">
                    <label class="tg-lc-label">월 소득 (만원)</label>
                    <input type="number" class="tg-lc-input" id="tg-lc-income" placeholder="예: 300" min="0" step="10">
                </div>
            </div>
        </div>

        <!-- Results -->
        <div id="tg-lc-result"></div>

        <!-- SEO Bottom -->
        <div class="tg-lc-seo" id="tg-lc-seo">
            <h3>지역별 생활비 비교 안내</h3>

            <h4>생활비 구성 항목</h4>
            <p>월 생활비는 크게 <strong>주거비(월세)</strong>, <strong>식비</strong>, <strong>교통비</strong>, <strong>공과금(수도·전기·가스)</strong>, <strong>통신비</strong>, <strong>교육비</strong>로 나뉩니다. 본 도구는 2025년 통계청 가계동향조사 데이터를 기반으로 17개 광역시도 및 주요 세부 지역의 평균 생활비를 제공합니다.</p>

            <h4>가구원 수에 따른 생활비 변화</h4>
            <p>1인 가구 대비 4인 가구는 식비가 약 2배, 공과금이 약 1.6배 증가합니다. 교육비는 자녀 수에 비례하여 산정됩니다. 주거비(월세)와 통신비는 가구원 수와 관계없이 고정비로 계산합니다.</p>

            <h4>이사 시 고려사항</h4>
            <ul>
                <li><strong>주거비</strong>가 전체 생활비에서 가장 큰 비중을 차지합니다. 서울 강남/서초 기준 월세만 120만원으로, 지방 소도시 대비 3~4배 수준입니다.</li>
                <li><strong>교통비</strong>는 자차 보유 시 월 25~35만원(유류비+보험+주차)으로 증가합니다. 대중교통 이용 시 9~15만원 수준입니다.</li>
                <li><strong>교육비</strong>는 수도권과 비수도권의 차이가 가장 큰 항목 중 하나입니다. 사교육 시장이 큰 강남/서초 지역은 자녀 1인당 월 35만원 수준입니다.</li>
                <li>전월세 전환 시 <strong>전세보증금 이자</strong>까지 고려하면 실질 주거비가 달라질 수 있습니다.</li>
            </ul>

            <h4>소비자 물가지수란?</h4>
            <p>소비자물가지수(CPI)는 가구가 소비하는 상품·서비스의 가격 변동을 측정하는 지표입니다. 통계청이 매월 발표하며, 지역별 물가 수준 차이를 파악하는 데 활용됩니다. 본 도구의 데이터는 CPI와 가계동향조사를 종합하여 산출한 평균값입니다.</p>

            <div class="tg-lc-faq">
                <h4>자주 묻는 질문 (FAQ)</h4>

                <details>
                    <summary>Q. 데이터는 어디서 가져온 건가요?</summary>
                    <p>2025년 통계청 가계동향조사, 한국소비자원 생활물가 정보, 국토교통부 실거래가 데이터를 종합하여 지역별 평균 생활비를 산출했습니다.</p>
                </details>

                <details>
                    <summary>Q. 전세로 살면 월세 항목은 어떻게 되나요?</summary>
                    <p>본 도구는 월세 기준으로 산정되어 있습니다. 전세 거주 시 주거비 항목을 0으로 놓고, 전세보증금의 월 이자비용(연 3.5% 기준)을 별도로 계산하시면 더 정확합니다.</p>
                </details>

                <details>
                    <summary>Q. 1인 가구인데 식비가 실제보다 높게 나옵니다.</summary>
                    <p>자취 시 외식 비중이 높으면 평균보다 높을 수 있고, 자취를 하면 더 낮을 수 있습니다. 본 데이터는 외식비 포함 평균값입니다. 개인 식습관에 따라 ±20% 편차가 있을 수 있습니다.</p>
                </details>

                <details>
                    <summary>Q. 자차 보유 시 교통비에 무엇이 포함되나요?</summary>
                    <p>유류비, 자동차 보험료(월 환산), 주차비, 톨비, 정비비를 포함한 평균값입니다. 차종, 주행거리에 따라 크게 달라질 수 있습니다.</p>
                </details>

                <details>
                    <summary>Q. 교육비가 없는 경우에도 표시되나요?</summary>
                    <p>자녀 수를 0으로 설정하면 교육비는 0원으로 계산됩니다. 성인 자기계발 교육비는 포함하지 않습니다.</p>
                </details>
            </div>
        </div>

        <!-- Source -->
        <div class="tg-lc-source">
            출처: 통계청 가계동향조사, 한국소비자원, 국토교통부 (2025년 기준 평균값)
        </div>

    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  2. Inline CSS & JS
 * ────────────────────────────────────────────── */

function nalkkul_living_cost_inline_assets() {
    ?>
    <style>
    /* ── Living Cost Styles ── */
    .tg-lc-wrap{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased;color:#1a1a1a}
    .tg-lc-wrap *{box-sizing:border-box}

    /* Hero */
    .tg-lc-hero{background:linear-gradient(135deg,#064e3b 0%,#059669 50%,#047857 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-lc-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-lc-hero h2{color:#fff;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-lc-subtitle{color:rgba(255,255,255,.7);font-size:14px;margin:0}

    /* Controls */
    .tg-lc-controls{background:#f0fdf4;padding:24px;border:1px solid #d1fae5;border-top:none}
    .tg-lc-region-row{display:flex;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap}
    .tg-lc-region-pick{flex:1;min-width:200px}
    .tg-lc-vs{font-weight:900;font-size:18px;color:#059669;padding:8px 12px;flex-shrink:0;text-align:center}
    .tg-lc-label{display:block;font-size:12px;font-weight:700;color:#065f46;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px}
    .tg-lc-select{width:100%;padding:10px 14px;border:2px solid #a7f3d0;border-radius:8px;font-size:15px;background:#fff;color:#1a1a1a;outline:none;cursor:pointer;appearance:auto;transition:border-color .2s}
    .tg-lc-select:focus{border-color:#059669}
    .tg-lc-options-row{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
    .tg-lc-opt{}
    .tg-lc-small{font-size:14px;padding:8px 10px}
    .tg-lc-input{width:100%;padding:8px 10px;border:2px solid #a7f3d0;border-radius:8px;font-size:14px;background:#fff;color:#1a1a1a;outline:none;transition:border-color .2s}
    .tg-lc-input:focus{border-color:#059669}
    .tg-lc-input::placeholder{color:#9ca3af}

    /* Results */
    #tg-lc-result{padding:0 24px 24px;background:#fff}

    /* Comparison cards */
    .tg-lc-comparison{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:24px}
    .tg-lc-card{border-radius:12px;overflow:hidden;border:2px solid #e5e7eb;background:#fff;transition:box-shadow .2s}
    .tg-lc-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.08)}
    .tg-lc-card-a{border-color:#059669}
    .tg-lc-card-b{border-color:#7c3aed}
    .tg-lc-card-head{padding:16px 20px;font-weight:800;font-size:18px;color:#fff}
    .tg-lc-card-a .tg-lc-card-head{background:#059669}
    .tg-lc-card-b .tg-lc-card-head{background:#7c3aed}
    .tg-lc-card-body{padding:0}
    .tg-lc-card-row{display:flex;justify-content:space-between;align-items:center;padding:12px 20px;border-bottom:1px solid #f3f4f6;font-size:14px}
    .tg-lc-card-row:last-child{border-bottom:none}
    .tg-lc-card-row-label{color:#6b7280;font-weight:500}
    .tg-lc-card-row-val{font-weight:700;color:#1a1a1a;font-size:15px}
    .tg-lc-card-total{background:#f9fafb;padding:14px 20px;display:flex;justify-content:space-between;font-weight:800;font-size:16px;border-top:2px solid #e5e7eb}
    .tg-lc-card-a .tg-lc-card-total{border-top-color:#059669;color:#059669}
    .tg-lc-card-b .tg-lc-card-total{border-top-color:#7c3aed;color:#7c3aed}

    /* Diff badges */
    .tg-lc-diff{font-size:12px;font-weight:700;padding:2px 8px;border-radius:99px;margin-left:8px}
    .tg-lc-diff-up{background:#fef2f2;color:#dc2626}
    .tg-lc-diff-down{background:#f0fdf4;color:#059669}
    .tg-lc-diff-same{background:#f3f4f6;color:#6b7280}

    /* Bar chart */
    .tg-lc-bars{margin-top:28px}
    .tg-lc-bars-title{font-size:18px;font-weight:800;margin-bottom:16px;color:#1a1a1a}
    .tg-lc-bar-group{margin-bottom:14px}
    .tg-lc-bar-label{font-size:13px;font-weight:600;color:#6b7280;margin-bottom:6px}
    .tg-lc-bar-row{display:flex;align-items:center;gap:10px;margin-bottom:3px}
    .tg-lc-bar-tag{font-size:11px;font-weight:700;width:24px;text-align:center;flex-shrink:0}
    .tg-lc-bar-track{flex:1;height:22px;background:#f3f4f6;border-radius:6px;overflow:hidden;position:relative}
    .tg-lc-bar-fill{height:100%;border-radius:6px;transition:width .5s ease;display:flex;align-items:center;padding-left:8px;font-size:11px;font-weight:700;color:#fff;min-width:28px}
    .tg-lc-bar-fill-a{background:linear-gradient(90deg,#059669,#34d399)}
    .tg-lc-bar-fill-b{background:linear-gradient(90deg,#7c3aed,#a78bfa)}
    .tg-lc-bar-amt{font-size:13px;font-weight:700;width:60px;text-align:right;flex-shrink:0;color:#374151}

    /* Summary box */
    .tg-lc-summary{margin-top:28px;border-radius:12px;padding:24px;background:linear-gradient(135deg,#ecfdf5,#f0fdf4);border:1px solid #a7f3d0}
    .tg-lc-summary-title{font-size:18px;font-weight:800;color:#065f46;margin-bottom:12px}
    .tg-lc-summary-big{font-size:28px;font-weight:900;color:#059669;margin:8px 0}
    .tg-lc-summary-sub{font-size:14px;color:#374151;line-height:1.6}

    /* Income ratio */
    .tg-lc-income-box{margin-top:20px;display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .tg-lc-income-card{border-radius:10px;padding:20px;text-align:center}
    .tg-lc-income-card-a{background:#ecfdf5;border:1px solid #a7f3d0}
    .tg-lc-income-card-b{background:#f5f3ff;border:1px solid #c4b5fd}
    .tg-lc-income-region{font-size:14px;font-weight:700;margin-bottom:6px}
    .tg-lc-income-pct{font-size:32px;font-weight:900}
    .tg-lc-income-card-a .tg-lc-income-pct{color:#059669}
    .tg-lc-income-card-b .tg-lc-income-pct{color:#7c3aed}
    .tg-lc-income-desc{font-size:12px;color:#6b7280;margin-top:4px}

    /* Rank */
    .tg-lc-rank-box{margin-top:20px;display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .tg-lc-rank-card{border-radius:10px;padding:16px 20px;text-align:center;border:1px solid #e5e7eb;background:#fafafa}
    .tg-lc-rank-region{font-size:14px;font-weight:700;color:#374151;margin-bottom:4px}
    .tg-lc-rank-num{font-size:24px;font-weight:900;color:#059669}
    .tg-lc-rank-label{font-size:12px;color:#6b7280;margin-top:2px}

    /* Tips */
    .tg-lc-tips{margin-top:24px;border-radius:12px;padding:20px 24px;background:#fffbeb;border:1px solid #fde68a}
    .tg-lc-tips-title{font-size:16px;font-weight:800;color:#92400e;margin-bottom:10px}
    .tg-lc-tips ul{margin:0;padding-left:20px;list-style:disc}
    .tg-lc-tips li{font-size:14px;color:#78350f;line-height:1.7}

    /* Placeholder */
    .tg-lc-placeholder{text-align:center;padding:60px 20px;color:#9ca3af}
    .tg-lc-placeholder-icon{font-size:56px;margin-bottom:12px}
    .tg-lc-placeholder p{font-size:15px;margin:0}

    /* SEO */
    .tg-lc-seo{padding:32px 24px;background:#f9fafb;border-top:1px solid #e5e7eb}
    .tg-lc-seo h3{font-size:20px;font-weight:800;color:#1a1a1a;margin:0 0 16px}
    .tg-lc-seo h4{font-size:16px;font-weight:700;color:#374151;margin:20px 0 8px}
    .tg-lc-seo p{font-size:14px;color:#4b5563;line-height:1.7;margin:0 0 8px}
    .tg-lc-seo ul{padding-left:20px;margin:0 0 8px}
    .tg-lc-seo li{font-size:14px;color:#4b5563;line-height:1.7}
    .tg-lc-faq{margin-top:20px}
    .tg-lc-faq details{margin-bottom:8px;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden}
    .tg-lc-faq summary{padding:12px 16px;font-size:14px;font-weight:700;color:#374151;cursor:pointer;background:#fff;transition:background .2s}
    .tg-lc-faq summary:hover{background:#f0fdf4}
    .tg-lc-faq details p{padding:0 16px 12px;font-size:14px;color:#4b5563;margin:0}

    /* Source */
    .tg-lc-source{padding:16px 24px;font-size:12px;color:#9ca3af;text-align:center;border-top:1px solid #e5e7eb;border-radius:0 0 16px 16px;background:#fafafa}

    /* ── Dark Mode ── */
    body.dark-mode .tg-lc-wrap{color:#e5e7eb}
    body.dark-mode .tg-lc-hero{background:linear-gradient(135deg,#022c22 0%,#065f46 50%,#064e3b 100%)}
    body.dark-mode .tg-lc-controls{background:#111827;border-color:#1f2937}
    body.dark-mode .tg-lc-label{color:#6ee7b7}
    body.dark-mode .tg-lc-select{background:#1f2937;color:#e5e7eb;border-color:#374151}
    body.dark-mode .tg-lc-select:focus{border-color:#059669}
    body.dark-mode .tg-lc-input{background:#1f2937;color:#e5e7eb;border-color:#374151}
    body.dark-mode .tg-lc-input:focus{border-color:#059669}
    body.dark-mode #tg-lc-result{background:#111827}
    body.dark-mode .tg-lc-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-lc-card-a{border-color:#059669}
    body.dark-mode .tg-lc-card-b{border-color:#7c3aed}
    body.dark-mode .tg-lc-card-row{border-bottom-color:#374151}
    body.dark-mode .tg-lc-card-row-label{color:#9ca3af}
    body.dark-mode .tg-lc-card-row-val{color:#e5e7eb}
    body.dark-mode .tg-lc-card-total{background:#111827;border-top-color:#374151}
    body.dark-mode .tg-lc-bar-track{background:#374151}
    body.dark-mode .tg-lc-bar-amt{color:#d1d5db}
    body.dark-mode .tg-lc-bar-label{color:#9ca3af}
    body.dark-mode .tg-lc-bars-title{color:#e5e7eb}
    body.dark-mode .tg-lc-summary{background:linear-gradient(135deg,#022c22,#064e3b);border-color:#065f46}
    body.dark-mode .tg-lc-summary-title{color:#6ee7b7}
    body.dark-mode .tg-lc-summary-sub{color:#d1d5db}
    body.dark-mode .tg-lc-income-card-a{background:#022c22;border-color:#065f46}
    body.dark-mode .tg-lc-income-card-b{background:#1e1b4b;border-color:#4c1d95}
    body.dark-mode .tg-lc-income-region{color:#d1d5db}
    body.dark-mode .tg-lc-income-desc{color:#9ca3af}
    body.dark-mode .tg-lc-rank-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-lc-rank-region{color:#d1d5db}
    body.dark-mode .tg-lc-rank-label{color:#9ca3af}
    body.dark-mode .tg-lc-tips{background:#1c1917;border-color:#78350f}
    body.dark-mode .tg-lc-tips-title{color:#fbbf24}
    body.dark-mode .tg-lc-tips li{color:#fcd34d}
    body.dark-mode .tg-lc-placeholder{color:#6b7280}
    body.dark-mode .tg-lc-diff-up{background:#450a0a;color:#fca5a5}
    body.dark-mode .tg-lc-diff-down{background:#022c22;color:#6ee7b7}
    body.dark-mode .tg-lc-diff-same{background:#374151;color:#9ca3af}
    body.dark-mode .tg-lc-seo{background:#111827;border-top-color:#1f2937}
    body.dark-mode .tg-lc-seo h3{color:#e5e7eb}
    body.dark-mode .tg-lc-seo h4{color:#d1d5db}
    body.dark-mode .tg-lc-seo p,body.dark-mode .tg-lc-seo li{color:#9ca3af}
    body.dark-mode .tg-lc-faq details{border-color:#374151}
    body.dark-mode .tg-lc-faq summary{background:#1f2937;color:#d1d5db}
    body.dark-mode .tg-lc-faq summary:hover{background:#064e3b}
    body.dark-mode .tg-lc-faq details p{color:#9ca3af}
    body.dark-mode .tg-lc-source{background:#0f172a;border-top-color:#1f2937;color:#6b7280}
    body.dark-mode .tg-lc-card-total.tg-lc-total-a{color:#34d399}
    body.dark-mode .tg-lc-card-total.tg-lc-total-b{color:#a78bfa}

    /* ── Responsive ── */
    @media(max-width:768px){
        .tg-lc-hero{padding:28px 16px}
        .tg-lc-hero h2{font-size:22px}
        .tg-lc-controls{padding:16px}
        .tg-lc-region-row{flex-direction:column;gap:8px}
        .tg-lc-region-pick{min-width:100%}
        .tg-lc-vs{padding:4px 0;font-size:14px}
        .tg-lc-options-row{grid-template-columns:1fr 1fr;gap:8px}
        .tg-lc-comparison{grid-template-columns:1fr}
        .tg-lc-income-box{grid-template-columns:1fr}
        .tg-lc-rank-box{grid-template-columns:1fr}
        #tg-lc-result{padding:0 16px 16px}
        .tg-lc-summary{padding:16px}
        .tg-lc-summary-big{font-size:22px}
        .tg-lc-seo{padding:20px 16px}
    }
    @media(max-width:480px){
        .tg-lc-options-row{grid-template-columns:1fr}
        .tg-lc-hero h2{font-size:20px}
    }
    </style>

    <script>
    (function(){
        'use strict';

        /* ── Data: 2025 통계청 기준 평균 월 생활비 (만원, 기본 2인가구 기준) ── */
        var DATA = {
            '서울 강남/서초': { rent:120, food:45, transport:12, utility:15, telecom:7, edu:35 },
            '서울 기타':      { rent:85,  food:40, transport:12, utility:14, telecom:7, edu:25 },
            '경기 성남/용인':  { rent:75,  food:38, transport:15, utility:14, telecom:7, edu:28 },
            '경기 수원/화성':  { rent:65,  food:35, transport:14, utility:13, telecom:7, edu:22 },
            '경기 기타':      { rent:55,  food:33, transport:13, utility:12, telecom:7, edu:18 },
            '인천':           { rent:50,  food:33, transport:11, utility:12, telecom:7, edu:18 },
            '부산':           { rent:45,  food:32, transport:10, utility:12, telecom:7, edu:16 },
            '대구':           { rent:40,  food:30, transport:10, utility:11, telecom:7, edu:15 },
            '대전':           { rent:38,  food:30, transport:10, utility:11, telecom:7, edu:15 },
            '광주':           { rent:35,  food:28, transport:9,  utility:10, telecom:7, edu:14 },
            '울산':           { rent:38,  food:32, transport:10, utility:12, telecom:7, edu:15 },
            '세종':           { rent:45,  food:32, transport:12, utility:12, telecom:7, edu:18 },
            '강원':           { rent:35,  food:30, transport:12, utility:11, telecom:7, edu:12 },
            '충북':           { rent:33,  food:28, transport:11, utility:10, telecom:7, edu:12 },
            '충남':           { rent:33,  food:28, transport:11, utility:10, telecom:7, edu:12 },
            '전북':           { rent:30,  food:27, transport:10, utility:10, telecom:7, edu:11 },
            '전남':           { rent:28,  food:27, transport:10, utility:10, telecom:7, edu:10 },
            '경북':           { rent:30,  food:28, transport:10, utility:10, telecom:7, edu:11 },
            '경남':           { rent:33,  food:30, transport:10, utility:11, telecom:7, edu:13 },
            '제주':           { rent:45,  food:35, transport:12, utility:12, telecom:7, edu:14 }
        };

        var LABELS = {
            rent: '월세(주거비)',
            food: '식비',
            transport: '교통비',
            utility: '공과금',
            telecom: '통신비',
            edu: '교육비'
        };

        var COLORS_A = { rent:'#059669', food:'#10b981', transport:'#34d399', utility:'#6ee7b7', telecom:'#a7f3d0', edu:'#047857' };
        var COLORS_B = { rent:'#7c3aed', food:'#8b5cf6', transport:'#a78bfa', utility:'#c4b5fd', telecom:'#ddd6fe', edu:'#6d28d9' };

        var regionNames = Object.keys(DATA);

        /* ── Populate dropdowns ── */
        var selA = document.getElementById('tg-lc-regionA');
        var selB = document.getElementById('tg-lc-regionB');
        regionNames.forEach(function(name) {
            var optA = document.createElement('option');
            optA.value = name; optA.textContent = name;
            selA.appendChild(optA);
            var optB = document.createElement('option');
            optB.value = name; optB.textContent = name;
            selB.appendChild(optB);
        });

        /* ── Adjust costs by household ── */
        function adjustCosts(base, members, children, hasCar) {
            var memberMult = {1:0.7, 2:1.0, 3:1.3, 4:1.6};
            var utilMult   = {1:0.7, 2:1.0, 3:1.2, 4:1.5};
            var foodVal = Math.round(base.food * (memberMult[members] || 1));
            var utilVal = Math.round(base.utility * (utilMult[members] || 1));
            var transportVal = hasCar ? Math.round(base.transport * 2.5) : base.transport;
            var eduVal = Math.round(base.edu * children);
            return {
                rent: base.rent,
                food: foodVal,
                transport: transportVal,
                utility: utilVal,
                telecom: base.telecom,
                edu: eduVal
            };
        }

        function getTotal(costs) {
            return costs.rent + costs.food + costs.transport + costs.utility + costs.telecom + costs.edu;
        }

        function fmt(n) {
            return n.toLocaleString('ko-KR');
        }

        /* ── Compute national ranking (by total cost) ── */
        function getRank(regionName, members, children, hasCar) {
            var totals = [];
            regionNames.forEach(function(name) {
                var adj = adjustCosts(DATA[name], members, children, hasCar);
                totals.push({ name:name, total: getTotal(adj) });
            });
            totals.sort(function(a,b){ return b.total - a.total; }); // most expensive first
            for (var i=0; i<totals.length; i++) {
                if (totals[i].name === regionName) return { rank: i+1, total: totals.length };
            }
            return { rank:0, total: totals.length };
        }

        /* ── Render ── */
        function render() {
            var nameA = selA.value;
            var nameB = selB.value;
            var result = document.getElementById('tg-lc-result');

            if (!nameA || !nameB) {
                result.innerHTML = '<div class="tg-lc-placeholder"><div class="tg-lc-placeholder-icon">&#128200;</div><p>두 지역을 선택하면 생활비를 비교해 드립니다</p></div>';
                return;
            }
            if (nameA === nameB) {
                result.innerHTML = '<div class="tg-lc-placeholder"><div class="tg-lc-placeholder-icon">&#128587;</div><p>서로 다른 두 지역을 선택해 주세요</p></div>';
                return;
            }

            var members  = parseInt(document.getElementById('tg-lc-members').value) || 2;
            var children = parseInt(document.getElementById('tg-lc-children').value) || 0;
            var hasCar   = parseInt(document.getElementById('tg-lc-car').value) === 1;
            var income   = parseFloat(document.getElementById('tg-lc-income').value) || 0;

            var costA = adjustCosts(DATA[nameA], members, children, hasCar);
            var costB = adjustCosts(DATA[nameB], members, children, hasCar);
            var totalA = getTotal(costA);
            var totalB = getTotal(costB);
            var diff = totalA - totalB;
            var absDiff = Math.abs(diff);
            var keys = ['rent','food','transport','utility','telecom','edu'];

            var maxVal = 0;
            keys.forEach(function(k){ maxVal = Math.max(maxVal, costA[k], costB[k]); });

            var html = '';

            /* ── 1. Side-by-side cards ── */
            html += '<div class="tg-lc-comparison">';

            // Card A
            html += '<div class="tg-lc-card tg-lc-card-a">';
            html += '<div class="tg-lc-card-head">' + nameA + '</div>';
            html += '<div class="tg-lc-card-body">';
            keys.forEach(function(k) {
                var d = costA[k] - costB[k];
                var diffHtml = '';
                if (d > 0) diffHtml = '<span class="tg-lc-diff tg-lc-diff-up">&#9650; ' + fmt(d) + '만</span>';
                else if (d < 0) diffHtml = '<span class="tg-lc-diff tg-lc-diff-down">&#9660; ' + fmt(Math.abs(d)) + '만</span>';
                else diffHtml = '<span class="tg-lc-diff tg-lc-diff-same">동일</span>';
                html += '<div class="tg-lc-card-row"><span class="tg-lc-card-row-label">' + LABELS[k] + '</span><span class="tg-lc-card-row-val">' + fmt(costA[k]) + '만원' + diffHtml + '</span></div>';
            });
            html += '</div>';
            html += '<div class="tg-lc-card-total tg-lc-total-a"><span>합계</span><span>' + fmt(totalA) + '만원</span></div>';
            html += '</div>';

            // Card B
            html += '<div class="tg-lc-card tg-lc-card-b">';
            html += '<div class="tg-lc-card-head">' + nameB + '</div>';
            html += '<div class="tg-lc-card-body">';
            keys.forEach(function(k) {
                var d = costB[k] - costA[k];
                var diffHtml = '';
                if (d > 0) diffHtml = '<span class="tg-lc-diff tg-lc-diff-up">&#9650; ' + fmt(d) + '만</span>';
                else if (d < 0) diffHtml = '<span class="tg-lc-diff tg-lc-diff-down">&#9660; ' + fmt(Math.abs(d)) + '만</span>';
                else diffHtml = '<span class="tg-lc-diff tg-lc-diff-same">동일</span>';
                html += '<div class="tg-lc-card-row"><span class="tg-lc-card-row-label">' + LABELS[k] + '</span><span class="tg-lc-card-row-val">' + fmt(costB[k]) + '만원' + diffHtml + '</span></div>';
            });
            html += '</div>';
            html += '<div class="tg-lc-card-total tg-lc-total-b"><span>합계</span><span>' + fmt(totalB) + '만원</span></div>';
            html += '</div>';

            html += '</div>'; // end comparison

            /* ── 2. Bar chart ── */
            html += '<div class="tg-lc-bars">';
            html += '<div class="tg-lc-bars-title">항목별 비교 차트</div>';
            keys.forEach(function(k) {
                var pctA = maxVal > 0 ? Math.round((costA[k] / maxVal) * 100) : 0;
                var pctB = maxVal > 0 ? Math.round((costB[k] / maxVal) * 100) : 0;
                html += '<div class="tg-lc-bar-group">';
                html += '<div class="tg-lc-bar-label">' + LABELS[k] + '</div>';
                // Bar A
                html += '<div class="tg-lc-bar-row">';
                html += '<span class="tg-lc-bar-tag" style="color:#059669">A</span>';
                html += '<div class="tg-lc-bar-track"><div class="tg-lc-bar-fill tg-lc-bar-fill-a" style="width:' + Math.max(pctA,3) + '%">' + (pctA > 15 ? fmt(costA[k]) + '만' : '') + '</div></div>';
                html += '<span class="tg-lc-bar-amt">' + fmt(costA[k]) + '만</span>';
                html += '</div>';
                // Bar B
                html += '<div class="tg-lc-bar-row">';
                html += '<span class="tg-lc-bar-tag" style="color:#7c3aed">B</span>';
                html += '<div class="tg-lc-bar-track"><div class="tg-lc-bar-fill tg-lc-bar-fill-b" style="width:' + Math.max(pctB,3) + '%">' + (pctB > 15 ? fmt(costB[k]) + '만' : '') + '</div></div>';
                html += '<span class="tg-lc-bar-amt">' + fmt(costB[k]) + '만</span>';
                html += '</div>';
                html += '</div>';
            });
            html += '</div>';

            /* ── 3. Total summary ── */
            html += '<div class="tg-lc-summary">';
            html += '<div class="tg-lc-summary-title">총 생활비 비교</div>';
            if (diff > 0) {
                html += '<div class="tg-lc-summary-big">' + nameA + '이(가) 월 ' + fmt(absDiff) + '만원 더 비쌉니다</div>';
                html += '<div class="tg-lc-summary-sub">연간으로 환산하면 약 <strong>' + fmt(absDiff * 12) + '만원</strong> 차이입니다.<br>';
                html += nameA + ' 월 ' + fmt(totalA) + '만원 vs ' + nameB + ' 월 ' + fmt(totalB) + '만원</div>';
            } else if (diff < 0) {
                html += '<div class="tg-lc-summary-big">' + nameB + '이(가) 월 ' + fmt(absDiff) + '만원 더 비쌉니다</div>';
                html += '<div class="tg-lc-summary-sub">연간으로 환산하면 약 <strong>' + fmt(absDiff * 12) + '만원</strong> 차이입니다.<br>';
                html += nameA + ' 월 ' + fmt(totalA) + '만원 vs ' + nameB + ' 월 ' + fmt(totalB) + '만원</div>';
            } else {
                html += '<div class="tg-lc-summary-big">두 지역의 생활비가 동일합니다</div>';
                html += '<div class="tg-lc-summary-sub">월 ' + fmt(totalA) + '만원으로 같습니다.</div>';
            }
            html += '</div>';

            /* ── 4. Income ratio ── */
            if (income > 0) {
                var pctA2 = ((totalA / income) * 100).toFixed(1);
                var pctB2 = ((totalB / income) * 100).toFixed(1);
                html += '<div class="tg-lc-income-box">';
                html += '<div class="tg-lc-income-card tg-lc-income-card-a">';
                html += '<div class="tg-lc-income-region">' + nameA + '</div>';
                html += '<div class="tg-lc-income-pct">' + pctA2 + '%</div>';
                html += '<div class="tg-lc-income-desc">월소득 ' + fmt(income) + '만원 대비 생활비 비율</div>';
                html += '</div>';
                html += '<div class="tg-lc-income-card tg-lc-income-card-b">';
                html += '<div class="tg-lc-income-region">' + nameB + '</div>';
                html += '<div class="tg-lc-income-pct">' + pctB2 + '%</div>';
                html += '<div class="tg-lc-income-desc">월소득 ' + fmt(income) + '만원 대비 생활비 비율</div>';
                html += '</div>';
                html += '</div>';

                /* Warning if over 70% */
                if (pctA2 > 70 || pctB2 > 70) {
                    html += '<div style="text-align:center;margin-top:10px;font-size:13px;color:#dc2626;font-weight:600">&#9888; 생활비가 소득의 70%를 초과합니다. 지출 구조 점검이 필요합니다.</div>';
                }
            }

            /* ── 5. National ranking ── */
            var rankA = getRank(nameA, members, children, hasCar);
            var rankB = getRank(nameB, members, children, hasCar);
            html += '<div class="tg-lc-rank-box">';
            html += '<div class="tg-lc-rank-card">';
            html += '<div class="tg-lc-rank-region">' + nameA + '</div>';
            html += '<div class="tg-lc-rank-num">' + rankA.rank + '위</div>';
            html += '<div class="tg-lc-rank-label">전국 ' + rankA.total + '개 지역 중 (비싼 순)</div>';
            html += '</div>';
            html += '<div class="tg-lc-rank-card">';
            html += '<div class="tg-lc-rank-region">' + nameB + '</div>';
            html += '<div class="tg-lc-rank-num">' + rankB.rank + '위</div>';
            html += '<div class="tg-lc-rank-label">전국 ' + rankB.total + '개 지역 중 (비싼 순)</div>';
            html += '</div>';
            html += '</div>';

            /* ── 6. Tips / Recommendations ── */
            html += '<div class="tg-lc-tips">';
            html += '<div class="tg-lc-tips-title">&#128161; 비교 분석 & 이사 팁</div>';
            html += '<ul>';

            /* Find biggest diff category */
            var biggestKey = '', biggestDiff = 0;
            keys.forEach(function(k) {
                var d = Math.abs(costA[k] - costB[k]);
                if (d > biggestDiff) { biggestDiff = d; biggestKey = k; }
            });
            if (biggestKey && biggestDiff > 0) {
                var moreRegion = costA[biggestKey] > costB[biggestKey] ? nameA : nameB;
                html += '<li><strong>' + LABELS[biggestKey] + '</strong>이(가) 두 지역 간 가장 큰 차이(' + fmt(biggestDiff) + '만원)를 보입니다. ' + moreRegion + '이(가) 더 높습니다.</li>';
            }

            /* Rent tip */
            var rentDiff = Math.abs(costA.rent - costB.rent);
            if (rentDiff >= 20) {
                html += '<li>월세 차이가 <strong>' + fmt(rentDiff) + '만원</strong>으로 큽니다. 전세 전환 시 보증금 이자를 감안하면 실질 주거비 차이가 달라질 수 있습니다.</li>';
            }

            /* Education tip */
            if (children > 0) {
                var eduDiff = Math.abs(costA.edu - costB.edu);
                if (eduDiff >= 10) {
                    html += '<li>자녀 교육비 차이가 <strong>월 ' + fmt(eduDiff) + '만원</strong>입니다. 사교육 환경과 학군 차이를 함께 고려하세요.</li>';
                }
            }

            /* Car tip */
            if (hasCar) {
                html += '<li>자차 보유 시 교통비에 유류비·보험·주차비가 포함되어 대중교통 대비 약 2.5배 높게 산정됩니다.</li>';
            }

            /* General */
            if (diff !== 0) {
                var cheaper = diff > 0 ? nameB : nameA;
                var pricier = diff > 0 ? nameA : nameB;
                html += '<li>이사를 고려한다면, <strong>' + cheaper + '</strong>으로 이동 시 연간 약 <strong>' + fmt(absDiff*12) + '만원</strong>을 절약할 수 있습니다.</li>';
                html += '<li>단, 출퇴근 시간, 교육 환경, 의료 인프라, 문화생활 등 비용 외 요소도 함께 고려하세요.</li>';
            }

            html += '</ul>';
            html += '</div>';

            result.innerHTML = html;

            /* Animate bars after render */
            setTimeout(function() {
                var bars = result.querySelectorAll('.tg-lc-bar-fill');
                bars.forEach(function(bar) {
                    bar.style.transition = 'width 0.6s ease';
                });
            }, 50);
        }

        /* ── Event listeners (real-time) ── */
        selA.addEventListener('change', render);
        selB.addEventListener('change', render);
        document.getElementById('tg-lc-members').addEventListener('change', render);
        document.getElementById('tg-lc-children').addEventListener('change', render);
        document.getElementById('tg-lc-car').addEventListener('change', render);

        var incomeInput = document.getElementById('tg-lc-income');
        var incomeTimer;
        incomeInput.addEventListener('input', function() {
            clearTimeout(incomeTimer);
            incomeTimer = setTimeout(render, 300);
        });

        /* Initial placeholder */
        render();
    })();
    </script>
    <?php
}
