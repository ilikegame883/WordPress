<?php
/**
 * Plugin Name: Thisgun Stock Advanced Features (주식 분석 고급 기능)
 * Description: 주식 분석 대시보드 고급 기능 - 종목 비교, 포트폴리오 시뮬레이터, 업종별 히트맵, 가격 알림, 다중 필터
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Do not inject the retired dashboard's UI or browser requests.
if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return; }

add_action( 'wp_footer', function() {
    global $post;
    if ( ! $post || ! has_shortcode( $post->post_content, 'nalkkul_stock_analysis' ) ) {
        return;
    }

    $ajax_url = admin_url( 'admin-ajax.php' );
    $nonce    = wp_create_nonce( 'nalkkul_sa_nonce' );
    ?>
    <style>
    /* ══════════════════════════════════════════════
     *  Stock Advanced Features - CSS
     * ══════════════════════════════════════════════ */

    /* ── Feature 1: Stock Comparison ── */
    .tg-sa-cmp-search{display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap}
    .tg-sa-cmp-search input{flex:1;min-width:180px;padding:10px 16px;border:1px solid #e2e8f0;border-radius:10px;font-size:14px;outline:none;background:#fff;color:#1e293b;transition:border-color .2s}
    .tg-sa-cmp-search input:focus{border-color:#4f46e5}
    .tg-sa-cmp-search button{padding:10px 20px;border:none;border-radius:10px;background:#4f46e5;color:#fff;font-size:14px;font-weight:600;cursor:pointer;transition:background .2s;white-space:nowrap}
    .tg-sa-cmp-search button:hover{background:#4338ca}
    .tg-sa-cmp-search button:disabled{opacity:.5;cursor:not-allowed}
    .tg-sa-cmp-stocks{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
    .tg-sa-cmp-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600;color:#fff}
    .tg-sa-cmp-chip button{background:none;border:none;color:rgba(255,255,255,.8);cursor:pointer;font-size:14px;padding:0 2px;line-height:1}
    .tg-sa-cmp-chip button:hover{color:#fff}
    .tg-sa-cmp-chart-wrap{width:100%;height:350px;margin-bottom:16px;border-radius:8px;overflow:hidden}
    .tg-sa-cmp-table-wrap{overflow-x:auto}
    .tg-sa-cmp-table{width:100%;border-collapse:collapse;font-size:13px}
    .tg-sa-cmp-table thead{background:#f8fafc}
    .tg-sa-cmp-table th{padding:10px 12px;text-align:center;font-weight:600;color:#64748b;font-size:12px;border-bottom:2px solid #e2e8f0;white-space:nowrap}
    .tg-sa-cmp-table td{padding:10px 12px;text-align:center;border-bottom:1px solid #f1f5f9;white-space:nowrap}
    .tg-sa-cmp-table tbody tr:hover{background:#f8fafc}
    .tg-sa-cmp-conclusion{margin-top:16px;padding:16px 20px;background:linear-gradient(135deg,#f0f9ff,#e0f2fe);border:1px solid #bae6fd;border-radius:12px;font-size:14px;color:#0c4a6e;line-height:1.7}
    .tg-sa-cmp-empty{text-align:center;padding:48px 20px;color:#94a3b8;font-size:14px}

    /* ── Feature 2: Portfolio Simulator ── */
    .tg-sa-pf-form{display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:8px;margin-bottom:16px;align-items:end}
    .tg-sa-pf-form label{display:block;font-size:11px;color:#64748b;margin-bottom:4px;font-weight:600}
    .tg-sa-pf-form input{padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;width:100%;background:#fff;color:#1e293b;transition:border-color .2s}
    .tg-sa-pf-form input:focus{border-color:#4f46e5}
    .tg-sa-pf-form button{padding:9px 16px;border:none;border-radius:8px;background:#16a34a;color:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:background .2s;white-space:nowrap;align-self:end}
    .tg-sa-pf-form button:hover{background:#15803d}
    .tg-sa-pf-summary{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px}
    .tg-sa-pf-sum-card{padding:16px;border-radius:12px;text-align:center;border:1px solid #e2e8f0;background:#fff}
    .tg-sa-pf-sum-label{font-size:12px;color:#64748b;margin-bottom:4px}
    .tg-sa-pf-sum-value{font-size:20px;font-weight:800;color:#1e293b}
    .tg-sa-pf-pie-wrap{display:flex;gap:20px;align-items:center;justify-content:center;margin-bottom:20px;flex-wrap:wrap}
    .tg-sa-pf-pie{width:160px;height:160px;border-radius:50%;flex-shrink:0}
    .tg-sa-pf-pie-legend{display:flex;flex-direction:column;gap:6px}
    .tg-sa-pf-pie-legend-item{display:flex;align-items:center;gap:8px;font-size:13px}
    .tg-sa-pf-pie-legend-dot{width:12px;height:12px;border-radius:3px;flex-shrink:0}
    .tg-sa-pf-table-wrap{overflow-x:auto}
    .tg-sa-pf-table{width:100%;border-collapse:collapse;font-size:13px}
    .tg-sa-pf-table thead{background:#f8fafc}
    .tg-sa-pf-table th{padding:10px 10px;text-align:center;font-weight:600;color:#64748b;font-size:12px;border-bottom:2px solid #e2e8f0;white-space:nowrap}
    .tg-sa-pf-table td{padding:10px 10px;text-align:center;border-bottom:1px solid #f1f5f9;white-space:nowrap}
    .tg-sa-pf-table tbody tr:hover{background:#f8fafc}
    .tg-sa-pf-actions button{background:none;border:none;cursor:pointer;font-size:14px;padding:2px 6px;transition:transform .15s}
    .tg-sa-pf-actions button:hover{transform:scale(1.2)}
    .tg-sa-pf-empty{text-align:center;padding:40px 20px;color:#94a3b8;font-size:14px}
    .tg-sa-pf-profit{color:#d32f2f;font-weight:700}
    .tg-sa-pf-loss{color:#1565c0;font-weight:700}

    /* ── Feature 3: Sector Heatmap ── */
    .tg-sa-heatmap-wrap{margin-top:20px}
    .tg-sa-heatmap-grid{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
    .tg-sa-hm-tile{padding:10px 8px;border-radius:8px;text-align:center;cursor:default;transition:transform .15s;min-width:80px;flex:1 1 auto;max-width:160px;position:relative;overflow:hidden}
    .tg-sa-hm-tile:hover{transform:scale(1.04);z-index:1}
    .tg-sa-hm-name{font-size:12px;font-weight:700;color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .tg-sa-hm-change{font-size:11px;font-weight:600;color:rgba(255,255,255,.9)}
    .tg-sa-hm-score{font-size:10px;color:rgba(255,255,255,.7)}
    .tg-sa-hm-legend{display:flex;gap:16px;margin-top:12px;justify-content:center;flex-wrap:wrap}
    .tg-sa-hm-legend-item{display:flex;align-items:center;gap:6px;font-size:12px;color:#64748b}
    .tg-sa-hm-legend-color{width:16px;height:16px;border-radius:4px}

    /* ── Feature 4: Price Alerts ── */
    .tg-sa-alert-banner{margin-bottom:16px;padding:14px 20px;border-radius:12px;background:linear-gradient(135deg,#fef3c7,#fde68a);border:1px solid #f59e0b;font-size:14px;color:#92400e;display:flex;align-items:center;gap:10px}
    .tg-sa-alert-banner-icon{font-size:20px;flex-shrink:0}
    .tg-sa-alert-banner-close{background:none;border:none;font-size:18px;cursor:pointer;color:#92400e;margin-left:auto;padding:0 4px}
    .tg-sa-alert-setup{margin-top:10px;padding:12px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px}
    .tg-sa-alert-setup-title{font-size:13px;font-weight:700;color:#1e293b;margin-bottom:8px}
    .tg-sa-alert-inputs{display:flex;gap:8px;flex-wrap:wrap;align-items:end}
    .tg-sa-alert-inputs label{font-size:11px;color:#64748b;display:block;margin-bottom:3px}
    .tg-sa-alert-inputs input{padding:7px 10px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;width:110px;outline:none;background:#fff;color:#1e293b}
    .tg-sa-alert-inputs input:focus{border-color:#f59e0b}
    .tg-sa-alert-inputs button{padding:7px 14px;border:none;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;transition:background .2s}
    .tg-sa-alert-save{background:#f59e0b;color:#fff}.tg-sa-alert-save:hover{background:#d97706}
    .tg-sa-alert-del{background:#fee2e2;color:#dc2626}.tg-sa-alert-del:hover{background:#fecaca}
    .tg-sa-alert-tag{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;background:#fef3c7;color:#92400e;margin-top:6px}

    /* ── Feature 5: Advanced Screener Filters ── */
    .tg-sa-filter-bar{display:flex;flex-wrap:wrap;gap:8px;padding:16px 20px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:16px;align-items:end}
    .tg-sa-filter-bar label{display:block;font-size:11px;color:#64748b;margin-bottom:3px;font-weight:600}
    .tg-sa-filter-bar select{padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;background:#fff;color:#1e293b;cursor:pointer;min-width:100px}
    .tg-sa-filter-bar select:focus{border-color:#4f46e5}
    .tg-sa-filter-bar input[type="text"]{padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;background:#fff;color:#1e293b;min-width:120px}
    .tg-sa-filter-bar input[type="text"]:focus{border-color:#4f46e5}
    .tg-sa-filter-count{font-size:13px;color:#4f46e5;font-weight:700;padding:8px 0;white-space:nowrap}
    .tg-sa-filter-reset{padding:8px 14px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;color:#64748b;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-sa-filter-reset:hover{background:#f1f5f9;color:#1e293b}

    /* ── SEO text sections ── */
    .tg-sa-adv-seo{padding:20px 24px;font-size:14px;color:#64748b;line-height:1.8;border-top:1px solid #f1f5f9}
    .tg-sa-adv-seo h4{font-size:16px;font-weight:700;color:#1e293b;margin:0 0 8px}

    /* ── Mobile responsive ── */
    @media(max-width:640px){
        .tg-sa-cmp-search{flex-direction:column}
        .tg-sa-cmp-chart-wrap{height:250px}
        .tg-sa-pf-form{grid-template-columns:1fr 1fr;gap:6px}
        .tg-sa-pf-form button{grid-column:1/-1}
        .tg-sa-pf-summary{grid-template-columns:repeat(2,1fr);gap:8px}
        .tg-sa-pf-sum-value{font-size:16px}
        .tg-sa-pf-pie-wrap{flex-direction:column;align-items:center}
        .tg-sa-hm-tile{min-width:70px;padding:8px 6px}
        .tg-sa-hm-name{font-size:11px}
        .tg-sa-filter-bar{flex-direction:column}
        .tg-sa-filter-bar select,.tg-sa-filter-bar input[type="text"]{width:100%}
        .tg-sa-alert-inputs{flex-direction:column}
        .tg-sa-alert-inputs input{width:100%}
    }

    /* ── Dark mode ── */
    body.dark-mode .tg-sa-cmp-search input{background:#1f2937;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-cmp-table thead{background:#111827}
    body.dark-mode .tg-sa-cmp-table th{color:#9ca3af;border-bottom-color:#374151}
    body.dark-mode .tg-sa-cmp-table td{border-bottom-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-cmp-table tbody tr:hover{background:#111827}
    body.dark-mode .tg-sa-cmp-conclusion{background:linear-gradient(135deg,#0c4a6e,#164e63);border-color:#155e75;color:#bae6fd}
    body.dark-mode .tg-sa-cmp-empty{color:#71717a}

    body.dark-mode .tg-sa-pf-form input{background:#1f2937;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-pf-sum-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-sa-pf-sum-label{color:#71717a}
    body.dark-mode .tg-sa-pf-sum-value{color:#e4e4e7}
    body.dark-mode .tg-sa-pf-table thead{background:#111827}
    body.dark-mode .tg-sa-pf-table th{color:#9ca3af;border-bottom-color:#374151}
    body.dark-mode .tg-sa-pf-table td{border-bottom-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-pf-table tbody tr:hover{background:#111827}
    body.dark-mode .tg-sa-pf-empty{color:#71717a}
    body.dark-mode .tg-sa-pf-pie-legend-item{color:#9ca3af}

    body.dark-mode .tg-sa-hm-legend-item{color:#9ca3af}

    body.dark-mode .tg-sa-alert-banner{background:linear-gradient(135deg,#422006,#78350f);border-color:#92400e;color:#fde68a}
    body.dark-mode .tg-sa-alert-setup{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-sa-alert-setup-title{color:#e4e4e7}
    body.dark-mode .tg-sa-alert-inputs input{background:#111827;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-alert-tag{background:#422006;color:#fde68a}

    body.dark-mode .tg-sa-filter-bar{background:#111827;border-color:#374151}
    body.dark-mode .tg-sa-filter-bar select{background:#1f2937;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-filter-bar input[type="text"]{background:#1f2937;border-color:#374151;color:#e4e4e7}
    body.dark-mode .tg-sa-filter-count{color:#a5b4fc}
    body.dark-mode .tg-sa-filter-reset{background:#1f2937;border-color:#374151;color:#9ca3af}
    body.dark-mode .tg-sa-filter-reset:hover{background:#374151;color:#e4e4e7}

    body.dark-mode .tg-sa-adv-seo{border-top-color:#374151;color:#9ca3af}
    body.dark-mode .tg-sa-adv-seo h4{color:#e4e4e7}
    </style>

    <script>
    (function(){
        'use strict';

        var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
        var nonce   = <?php echo wp_json_encode( $nonce ); ?>;

        /* ── Utilities ── */
        function escHtml(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
        function escAttr(s){return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
        function fmtNum(n){return Number(n).toLocaleString('ko-KR');}
        function fmtPct(n){var v=parseFloat(n);return (v>0?'+':'')+v.toFixed(2)+'%';}

        var CMP_COLORS = ['#4f46e5','#16a34a','#dc2626'];
        var CMP_BG_COLORS = ['rgba(79,70,229,.1)','rgba(22,163,74,.1)','rgba(220,38,38,.1)'];

        /* ── Wait for the page to be ready ── */
        function waitForElement(sel, cb, maxWait) {
            maxWait = maxWait || 10000;
            var el = document.querySelector(sel);
            if (el) { cb(el); return; }
            var t0 = Date.now();
            var iv = setInterval(function(){
                el = document.querySelector(sel);
                if (el || Date.now() - t0 > maxWait) {
                    clearInterval(iv);
                    if (el) cb(el);
                }
            }, 200);
        }

        waitForElement('.tg-sa-wrap', function(wrap) {
            initAdvancedFeatures(wrap);
        });

        function initAdvancedFeatures(wrap) {
            var tabBar = wrap.querySelector('.tg-sa-tabs');
            if (!tabBar) return;

            /* ═══════════════════════════════════════════════
             *  INJECT TABS
             * ═══════════════════════════════════════════════ */

            // Tab: 종목비교
            var cmpTab = document.createElement('button');
            cmpTab.className = 'tg-sa-tab';
            cmpTab.setAttribute('data-tab', 'compare');
            cmpTab.textContent = '\uD83D\uDCCA \uC885\uBAA9\uBE44\uAD50';
            cmpTab.onclick = function(){ tgSaTab('compare'); };
            tabBar.appendChild(cmpTab);

            // Tab: 포트폴리오
            var pfTab = document.createElement('button');
            pfTab.className = 'tg-sa-tab';
            pfTab.setAttribute('data-tab', 'portfolio');
            pfTab.textContent = '\uD83D\uDCBC \uD3EC\uD2B8\uD3F4\uB9AC\uC624';
            pfTab.onclick = function(){ tgSaTab('portfolio'); };
            tabBar.appendChild(pfTab);

            /* ═══════════════════════════════════════════════
             *  TAB CONTENT: 종목비교
             * ═══════════════════════════════════════════════ */
            var cmpContent = document.createElement('div');
            cmpContent.id = 'tg-sa-tab-compare';
            cmpContent.className = 'tg-sa-tab-content';
            cmpContent.innerHTML =
                '<div class="tg-sa-card">' +
                    '<div class="tg-sa-card-title">\uD83D\uDCCA \uC885\uBAA9 \uBE44\uAD50 \uBD84\uC11D</div>' +
                    '<div style="padding:20px 24px;">' +
                        '<div class="tg-sa-cmp-search">' +
                            '<input type="text" id="tg-sa-cmp-input" placeholder="\uC885\uBAA9\uBA85\uC744 \uC785\uB825\uD558\uC138\uC694 (\uCD5C\uB300 3\uC885\uBAA9)" maxlength="50">' +
                            '<button type="button" id="tg-sa-cmp-add">\uCD94\uAC00</button>' +
                        '</div>' +
                        '<div class="tg-sa-cmp-stocks" id="tg-sa-cmp-chips"></div>' +
                        '<div id="tg-sa-cmp-chart-area"></div>' +
                        '<div id="tg-sa-cmp-table-area"></div>' +
                        '<div id="tg-sa-cmp-conclusion-area"></div>' +
                    '</div>' +
                    '<div class="tg-sa-adv-seo">' +
                        '<h4>\uC885\uBAA9 \uBE44\uAD50 \uBD84\uC11D\uC774\uB780?</h4>' +
                        '<p>\uC5EC\uB7EC \uC885\uBAA9\uC758 \uAC00\uACA9 \uCD94\uC774\uB97C \uAE30\uC900\uAC00 100\uC73C\uB85C \uC815\uADDC\uD654\uD558\uC5EC \uB3D9\uC77C \uCC28\uD2B8\uC5D0\uC11C \uBE44\uAD50\uD569\uB2C8\uB2E4. \uAC01 \uC885\uBAA9\uC758 \uC0C1\uB300\uC801 \uC218\uC775\uB960\uC744 \uD55C\uB208\uC5D0 \uD30C\uC545\uD560 \uC218 \uC788\uC5B4 \uD22C\uC790 \uD310\uB2E8\uC5D0 \uB3C4\uC6C0\uC774 \uB429\uB2C8\uB2E4. \uCD5C\uB300 3\uAC1C \uC885\uBAA9\uC744 \uB3D9\uC2DC\uC5D0 \uBE44\uAD50\uD560 \uC218 \uC788\uC73C\uBA70, \uD604\uC7AC\uAC00, \uB4F1\uB77D\uB960, \uAC70\uB798\uB7C9, 30\uC77C \uC218\uC775\uB960 \uB4F1\uC744 \uD14C\uC774\uBE14\uB85C \uC815\uB9AC\uD574 \uBCF4\uC5EC\uC90D\uB2C8\uB2E4.</p>' +
                    '</div>' +
                '</div>';
            wrap.appendChild(cmpContent);

            /* ═══════════════════════════════════════════════
             *  TAB CONTENT: 포트폴리오
             * ═══════════════════════════════════════════════ */
            var pfContent = document.createElement('div');
            pfContent.id = 'tg-sa-tab-portfolio';
            pfContent.className = 'tg-sa-tab-content';
            pfContent.innerHTML =
                '<div class="tg-sa-card">' +
                    '<div class="tg-sa-card-title">\uD83D\uDCBC \uD3EC\uD2B8\uD3F4\uB9AC\uC624 \uC2DC\uBBAC\uB808\uC774\uD130</div>' +
                    '<div style="padding:20px 24px;">' +
                        '<div class="tg-sa-pf-form" id="tg-sa-pf-form">' +
                            '<div><label>\uC885\uBAA9\uBA85</label><input type="text" id="tg-sa-pf-name" placeholder="\uC0BC\uC131\uC804\uC790" maxlength="50"></div>' +
                            '<div><label>\uB9E4\uC218\uAC00 (\uC6D0)</label><input type="number" id="tg-sa-pf-buy" placeholder="70000" min="1"></div>' +
                            '<div><label>\uC218\uB7C9 (\uC8FC)</label><input type="number" id="tg-sa-pf-qty" placeholder="10" min="1" max="999999"></div>' +
                            '<div><label>\uB9E4\uC218\uC77C</label><input type="date" id="tg-sa-pf-date"></div>' +
                            '<button type="button" id="tg-sa-pf-add">\uCD94\uAC00</button>' +
                        '</div>' +
                        '<div id="tg-sa-pf-summary-area"></div>' +
                        '<div id="tg-sa-pf-pie-area"></div>' +
                        '<div id="tg-sa-pf-table-area"></div>' +
                    '</div>' +
                    '<div class="tg-sa-adv-seo">' +
                        '<h4>\uD3EC\uD2B8\uD3F4\uB9AC\uC624 \uC2DC\uBBAC\uB808\uC774\uD130 \uC0AC\uC6A9\uBC95</h4>' +
                        '<p>\uBCF4\uC720 \uC911\uC778 \uC8FC\uC2DD\uC758 \uC885\uBAA9\uBA85, \uB9E4\uC218\uAC00, \uC218\uB7C9, \uB9E4\uC218\uC77C\uC744 \uC785\uB825\uD558\uBA74 \uD604\uC7AC \uC2DC\uC138\uB97C \uC790\uB3D9\uC73C\uB85C \uC870\uD68C\uD558\uC5EC \uD3EC\uD2B8\uD3F4\uB9AC\uC624 \uC190\uC775 \uD604\uD669\uC744 \uBCF4\uC5EC\uC90D\uB2C8\uB2E4. \uCD1D \uD22C\uC790\uAE08, \uCD1D \uD3C9\uAC00\uAE08, \uCD1D \uC190\uC775, \uCD1D \uC218\uC775\uB960\uC744 \uD55C\uB208\uC5D0 \uD30C\uC545\uD560 \uC218 \uC788\uC73C\uBA70, \uD30C\uC774 \uCC28\uD2B8\uB85C \uD3EC\uD2B8\uD3F4\uB9AC\uC624 \uAD6C\uC131 \uBE44\uC728\uB3C4 \uD655\uC778\uD560 \uC218 \uC788\uC2B5\uB2C8\uB2E4. \uB370\uC774\uD130\uB294 \uBE0C\uB77C\uC6B0\uC800\uC5D0 \uC800\uC7A5\uB418\uC5B4 \uB2E4\uC74C \uBC29\uBB38 \uC2DC\uC5D0\uB3C4 \uC720\uC9C0\uB429\uB2C8\uB2E4. \uCD5C\uB300 20\uAC1C \uC885\uBAA9\uAE4C\uC9C0 \uB4F1\uB85D \uAC00\uB2A5\uD569\uB2C8\uB2E4.</p>' +
                    '</div>' +
                '</div>';
            wrap.appendChild(pfContent);


            /* ═══════════════════════════════════════════════
             *  FEATURE 1: Stock Comparison Logic
             * ═══════════════════════════════════════════════ */
            var CMP_KEY = 'tg_sa_compare';
            var cmpData = {}; // { name: { items: [...], stockName: '', stockCode: '' } }
            var cmpList = [];

            function cmpLoad() {
                try {
                    var saved = JSON.parse(localStorage.getItem(CMP_KEY));
                    if (Array.isArray(saved)) cmpList = saved.slice(0,3);
                } catch(e) {}
            }
            function cmpSave() {
                try { localStorage.setItem(CMP_KEY, JSON.stringify(cmpList)); } catch(e) {}
            }

            cmpLoad();

            var cmpInput = document.getElementById('tg-sa-cmp-input');
            var cmpAddBtn = document.getElementById('tg-sa-cmp-add');

            if (cmpInput) {
                cmpInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') { e.preventDefault(); cmpAddStock(); }
                });
            }
            if (cmpAddBtn) {
                cmpAddBtn.addEventListener('click', cmpAddStock);
            }

            function cmpAddStock() {
                var val = cmpInput.value.trim();
                if (!val || val.length < 2) return;
                if (cmpList.length >= 3) {
                    alert('\uCD5C\uB300 3\uAC1C \uC885\uBAA9\uAE4C\uC9C0 \uBE44\uAD50\uD560 \uC218 \uC788\uC2B5\uB2C8\uB2E4.');
                    return;
                }
                if (cmpList.indexOf(val) !== -1) {
                    alert('\uC774\uBBF8 \uCD94\uAC00\uB41C \uC885\uBAA9\uC785\uB2C8\uB2E4.');
                    return;
                }
                cmpAddBtn.disabled = true;
                cmpAddBtn.textContent = '\uB85C\uB529...';

                var fd = new FormData();
                fd.append('action', 'nalkkul_sa_chart_data');
                fd.append('nonce', nonce);
                fd.append('code', val);

                fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        if (res.success && res.data && res.data.items && res.data.items.length > 0) {
                            var name = res.data.stockName || val;
                            cmpList.push(name);
                            cmpData[name] = res.data;
                            cmpSave();
                            cmpInput.value = '';
                            cmpRender();
                        } else {
                            alert(res.data && res.data.message ? res.data.message : '\uC885\uBAA9\uC744 \uCC3E\uC744 \uC218 \uC5C6\uC2B5\uB2C8\uB2E4.');
                        }
                    })
                    .catch(function(){ alert('\uB124\uD2B8\uC6CC\uD06C \uC624\uB958\uAC00 \uBC1C\uC0DD\uD588\uC2B5\uB2C8\uB2E4.'); })
                    .finally(function(){
                        cmpAddBtn.disabled = false;
                        cmpAddBtn.textContent = '\uCD94\uAC00';
                    });
            }

            function cmpRemove(name) {
                cmpList = cmpList.filter(function(n){ return n !== name; });
                delete cmpData[name];
                cmpSave();
                cmpRender();
            }

            function cmpRender() {
                // Chips
                var chipsEl = document.getElementById('tg-sa-cmp-chips');
                chipsEl.innerHTML = '';
                cmpList.forEach(function(name, i) {
                    var chip = document.createElement('span');
                    chip.className = 'tg-sa-cmp-chip';
                    chip.style.background = CMP_COLORS[i];
                    chip.innerHTML = escHtml(name) + ' <button type="button" title="\uC81C\uAC70">&times;</button>';
                    chip.querySelector('button').addEventListener('click', function(){ cmpRemove(name); });
                    chipsEl.appendChild(chip);
                });

                var chartArea = document.getElementById('tg-sa-cmp-chart-area');
                var tableArea = document.getElementById('tg-sa-cmp-table-area');
                var conclusionArea = document.getElementById('tg-sa-cmp-conclusion-area');

                if (cmpList.length === 0) {
                    chartArea.innerHTML = '<div class="tg-sa-cmp-empty">\uBE44\uAD50\uD560 \uC885\uBAA9\uC744 \uCD94\uAC00\uD574\uC8FC\uC138\uC694. (\uCD5C\uB300 3\uC885\uBAA9)</div>';
                    tableArea.innerHTML = '';
                    conclusionArea.innerHTML = '';
                    return;
                }

                // Check if all data is loaded
                var ready = true;
                cmpList.forEach(function(name) {
                    if (!cmpData[name]) ready = false;
                });

                if (!ready) {
                    // Fetch missing data
                    var toFetch = cmpList.filter(function(n){ return !cmpData[n]; });
                    var promises = toFetch.map(function(name){
                        var fd = new FormData();
                        fd.append('action', 'nalkkul_sa_chart_data');
                        fd.append('nonce', nonce);
                        fd.append('code', name);
                        return fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                            .then(function(r){ return r.json(); })
                            .then(function(res){
                                if (res.success && res.data) {
                                    cmpData[res.data.stockName || name] = res.data;
                                }
                            });
                    });
                    Promise.all(promises).then(function(){ cmpRenderChartAndTable(); });
                    chartArea.innerHTML = '<div style="text-align:center;padding:40px;color:#888;">\uB370\uC774\uD130 \uB85C\uB529 \uC911...</div>';
                    tableArea.innerHTML = '';
                    conclusionArea.innerHTML = '';
                    return;
                }

                cmpRenderChartAndTable();
            }

            function cmpRenderChartAndTable() {
                var chartArea = document.getElementById('tg-sa-cmp-chart-area');
                var tableArea = document.getElementById('tg-sa-cmp-table-area');
                var conclusionArea = document.getElementById('tg-sa-cmp-conclusion-area');

                // Build normalized chart
                chartArea.innerHTML = '<div class="tg-sa-cmp-chart-wrap" id="tg-sa-cmp-lw-chart"></div>';

                var isDark = document.body.classList.contains('dark-mode');
                var chartDiv = document.getElementById('tg-sa-cmp-lw-chart');

                function doChart() {
                    if (typeof LightweightCharts === 'undefined') return;

                    var chart = LightweightCharts.createChart(chartDiv, {
                        width: chartDiv.clientWidth,
                        height: 350,
                        layout: {
                            background: {type:'solid', color: isDark ? '#1f2937' : '#ffffff'},
                            textColor: isDark ? '#d1d4dc' : '#333',
                        },
                        grid: {
                            vertLines: {color: isDark ? '#2B2B43' : '#f0f0f0'},
                            horzLines: {color: isDark ? '#2B2B43' : '#f0f0f0'},
                        },
                        rightPriceScale: {borderColor: isDark ? '#2B2B43' : '#ddd'},
                        timeScale: {borderColor: isDark ? '#2B2B43' : '#ddd', timeVisible: false},
                        crosshair: {mode: LightweightCharts.CrosshairMode.Normal},
                    });

                    cmpList.forEach(function(name, idx) {
                        var data = cmpData[name];
                        if (!data || !data.items || data.items.length === 0) return;

                        var baseClose = data.items[0].close;
                        if (baseClose === 0) baseClose = 1;

                        var lineData = data.items.map(function(item) {
                            return {
                                time: item.time,
                                value: (item.close / baseClose) * 100
                            };
                        });

                        var series = chart.addLineSeries({
                            color: CMP_COLORS[idx],
                            lineWidth: 2,
                            title: name,
                        });
                        series.setData(lineData);
                    });

                    chart.timeScale().fitContent();

                    if (typeof ResizeObserver !== 'undefined') {
                        new ResizeObserver(function(){
                            chart.applyOptions({width: chartDiv.clientWidth});
                        }).observe(chartDiv);
                    }
                }

                if (typeof LightweightCharts !== 'undefined') {
                    doChart();
                } else {
                    var sc = document.createElement('script');
                    sc.src = 'https://unpkg.com/lightweight-charts@4/dist/lightweight-charts.standalone.production.js';
                    sc.onload = doChart;
                    document.head.appendChild(sc);
                }

                // Build comparison table
                var rows = '';
                var bestReturn = -Infinity;
                var bestName = '';
                cmpList.forEach(function(name, idx) {
                    var data = cmpData[name];
                    if (!data || !data.items || data.items.length === 0) return;
                    var items = data.items;
                    var latest = items[items.length - 1];
                    var oldest = items[0];
                    var curPrice = latest.close;
                    var change = latest.close - latest.open;
                    var changePct = latest.open > 0 ? ((latest.close - latest.open) / latest.open * 100) : 0;
                    var ret30 = oldest.close > 0 ? ((latest.close - oldest.close) / oldest.close * 100) : 0;
                    var vol = latest.volume;
                    var chgCls = changePct >= 0 ? 'tg-sa-pf-profit' : 'tg-sa-pf-loss';
                    var retCls = ret30 >= 0 ? 'tg-sa-pf-profit' : 'tg-sa-pf-loss';

                    if (ret30 > bestReturn) {
                        bestReturn = ret30;
                        bestName = name;
                    }

                    rows += '<tr>' +
                        '<td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:'+CMP_COLORS[idx]+';margin-right:6px;vertical-align:middle;"></span>' + escHtml(name) + '</td>' +
                        '<td>' + fmtNum(curPrice) + '\uC6D0</td>' +
                        '<td class="'+chgCls+'">' + fmtPct(changePct) + '</td>' +
                        '<td>' + fmtNum(vol) + '</td>' +
                        '<td class="'+retCls+'">' + fmtPct(ret30) + '</td>' +
                    '</tr>';
                });

                tableArea.innerHTML =
                    '<div class="tg-sa-cmp-table-wrap">' +
                        '<table class="tg-sa-cmp-table">' +
                            '<thead><tr><th>\uC885\uBAA9\uBA85</th><th>\uD604\uC7AC\uAC00</th><th>\uB4F1\uB77D\uB960</th><th>\uAC70\uB798\uB7C9</th><th>30\uC77C \uC218\uC775\uB960</th></tr></thead>' +
                            '<tbody>' + rows + '</tbody>' +
                        '</table>' +
                    '</div>';

                // Conclusion
                if (cmpList.length >= 2 && bestName) {
                    conclusionArea.innerHTML =
                        '<div class="tg-sa-cmp-conclusion">' +
                            '\uD83D\uDCDD <strong>\uBE44\uAD50 \uACB0\uACFC:</strong> \uCD5C\uADFC 30\uC77C \uAE30\uC900\uC73C\uB85C <strong>' + escHtml(bestName) + '</strong>\uC774(\uAC00) ' + fmtPct(bestReturn) + '\uB85C \uAC00\uC7A5 \uB192\uC740 \uC218\uC775\uB960\uC744 \uAE30\uB85D\uD588\uC2B5\uB2C8\uB2E4. ' +
                            '\uB2E8, \uACFC\uAC70 \uC218\uC775\uB960\uC774 \uBBF8\uB798 \uC218\uC775\uC744 \uBCF4\uC7A5\uD558\uC9C0 \uC54A\uC2B5\uB2C8\uB2E4.' +
                        '</div>';
                } else {
                    conclusionArea.innerHTML = '';
                }
            }

            // Restore comparison on page load
            if (cmpList.length > 0) {
                var toFetch = cmpList.slice();
                var fetched = 0;
                toFetch.forEach(function(name){
                    var fd = new FormData();
                    fd.append('action', 'nalkkul_sa_chart_data');
                    fd.append('nonce', nonce);
                    fd.append('code', name);
                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            if (res.success && res.data) {
                                cmpData[res.data.stockName || name] = res.data;
                                // Update cmpList with API name
                                var apiName = res.data.stockName || name;
                                var idx = cmpList.indexOf(name);
                                if (idx !== -1 && apiName !== name) {
                                    cmpList[idx] = apiName;
                                }
                            }
                        })
                        .finally(function(){
                            fetched++;
                            if (fetched === toFetch.length) cmpRender();
                        });
                });
            }


            /* ═══════════════════════════════════════════════
             *  FEATURE 2: Portfolio Simulator Logic
             * ═══════════════════════════════════════════════ */
            var PF_KEY = 'tg_sa_portfolio';
            var PF_MAX = 20;
            var PF_COLORS = [
                '#4f46e5','#16a34a','#dc2626','#f59e0b','#8b5cf6',
                '#06b6d4','#ec4899','#84cc16','#f97316','#14b8a6',
                '#6366f1','#22c55e','#ef4444','#eab308','#a855f7',
                '#0891b2','#db2777','#65a30d','#ea580c','#0d9488'
            ];

            function pfGet() {
                try {
                    var d = JSON.parse(localStorage.getItem(PF_KEY));
                    return Array.isArray(d) ? d : [];
                } catch(e) { return []; }
            }
            function pfSave(list) {
                try { localStorage.setItem(PF_KEY, JSON.stringify(list)); } catch(e) {}
            }

            var pfAddBtn = document.getElementById('tg-sa-pf-add');
            if (pfAddBtn) {
                pfAddBtn.addEventListener('click', pfAddHolding);
            }

            function pfAddHolding() {
                var nameInput = document.getElementById('tg-sa-pf-name');
                var buyInput = document.getElementById('tg-sa-pf-buy');
                var qtyInput = document.getElementById('tg-sa-pf-qty');
                var dateInput = document.getElementById('tg-sa-pf-date');

                var name = nameInput.value.trim();
                var buy = parseInt(buyInput.value, 10);
                var qty = parseInt(qtyInput.value, 10);
                var date = dateInput.value || '';

                if (!name || name.length < 2) {
                    alert('\uC885\uBAA9\uBA85\uC744 2\uAE00\uC790 \uC774\uC0C1 \uC785\uB825\uD574\uC8FC\uC138\uC694.');
                    return;
                }
                if (!buy || buy <= 0) {
                    alert('\uB9E4\uC218\uAC00\uB97C \uC785\uB825\uD574\uC8FC\uC138\uC694.');
                    return;
                }
                if (!qty || qty <= 0) {
                    alert('\uC218\uB7C9\uC744 \uC785\uB825\uD574\uC8FC\uC138\uC694.');
                    return;
                }

                var list = pfGet();
                if (list.length >= PF_MAX) {
                    alert('\uD3EC\uD2B8\uD3F4\uB9AC\uC624\uB294 \uCD5C\uB300 ' + PF_MAX + '\uAC1C\uAE4C\uC9C0 \uB4F1\uB85D \uAC00\uB2A5\uD569\uB2C8\uB2E4.');
                    return;
                }

                var holding = {
                    id: Date.now().toString(36) + Math.random().toString(36).substr(2,4),
                    name: name,
                    buyPrice: buy,
                    qty: qty,
                    buyDate: date,
                    curPrice: null
                };

                list.push(holding);
                pfSave(list);
                nameInput.value = '';
                buyInput.value = '';
                qtyInput.value = '';
                dateInput.value = '';

                pfFetchAndRender();
            }

            function pfRemove(id) {
                var list = pfGet().filter(function(h){ return h.id !== id; });
                pfSave(list);
                pfFetchAndRender();
            }

            function pfEditPrompt(id) {
                var list = pfGet();
                var item = list.find(function(h){ return h.id === id; });
                if (!item) return;

                var newBuy = prompt('\uB9E4\uC218\uAC00 \uC218\uC815 (' + item.name + '):', item.buyPrice);
                if (newBuy === null) return;
                newBuy = parseInt(newBuy, 10);
                if (!newBuy || newBuy <= 0) return;

                var newQty = prompt('\uC218\uB7C9 \uC218\uC815:', item.qty);
                if (newQty === null) return;
                newQty = parseInt(newQty, 10);
                if (!newQty || newQty <= 0) return;

                item.buyPrice = newBuy;
                item.qty = newQty;
                pfSave(list);
                pfFetchAndRender();
            }

            function pfFetchAndRender() {
                var list = pfGet();
                if (list.length === 0) {
                    pfRenderEmpty();
                    return;
                }

                var summaryArea = document.getElementById('tg-sa-pf-summary-area');
                var tableArea = document.getElementById('tg-sa-pf-table-area');
                summaryArea.innerHTML = '<div style="text-align:center;padding:20px;color:#888;">\uD604\uC7AC\uAC00 \uC870\uD68C \uC911...</div>';

                // Fetch current prices for all holdings
                var uniqueNames = [];
                list.forEach(function(h) {
                    if (uniqueNames.indexOf(h.name) === -1) uniqueNames.push(h.name);
                });

                var priceMap = {};
                var fetched = 0;
                uniqueNames.forEach(function(name) {
                    var fd = new FormData();
                    fd.append('action', 'nalkkul_sa_chart_data');
                    fd.append('nonce', nonce);
                    fd.append('code', name);
                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            if (res.success && res.data && res.data.items && res.data.items.length > 0) {
                                var latestItem = res.data.items[res.data.items.length - 1];
                                priceMap[name] = latestItem.close;
                                // Also map by API name
                                if (res.data.stockName && res.data.stockName !== name) {
                                    priceMap[res.data.stockName] = latestItem.close;
                                }
                            }
                        })
                        .finally(function(){
                            fetched++;
                            if (fetched === uniqueNames.length) {
                                // Update holdings with current prices
                                list.forEach(function(h) {
                                    h.curPrice = priceMap[h.name] || null;
                                });
                                pfRenderFull(list);
                            }
                        });
                });
            }

            function pfRenderEmpty() {
                var summaryArea = document.getElementById('tg-sa-pf-summary-area');
                var pieArea = document.getElementById('tg-sa-pf-pie-area');
                var tableArea = document.getElementById('tg-sa-pf-table-area');
                summaryArea.innerHTML = '';
                pieArea.innerHTML = '';
                tableArea.innerHTML = '<div class="tg-sa-pf-empty"><span style="font-size:48px;display:block;margin-bottom:12px;">\uD83D\uDCBC</span>\uD3EC\uD2B8\uD3F4\uB9AC\uC624\uAC00 \uBE44\uC5B4\uC788\uC2B5\uB2C8\uB2E4.<br><span style="font-size:13px;color:#94a3b8;">\uC704 \uD3FC\uC5D0\uC11C \uBCF4\uC720 \uC885\uBAA9\uC744 \uCD94\uAC00\uD574\uC8FC\uC138\uC694.</span></div>';
            }

            function pfRenderFull(list) {
                var summaryArea = document.getElementById('tg-sa-pf-summary-area');
                var pieArea = document.getElementById('tg-sa-pf-pie-area');
                var tableArea = document.getElementById('tg-sa-pf-table-area');

                // Calculate totals
                var totalInvest = 0, totalValue = 0;
                list.forEach(function(h) {
                    var invest = h.buyPrice * h.qty;
                    var cur = (h.curPrice || h.buyPrice) * h.qty;
                    totalInvest += invest;
                    totalValue += cur;
                });
                var totalPL = totalValue - totalInvest;
                var totalPct = totalInvest > 0 ? (totalPL / totalInvest * 100) : 0;
                var plCls = totalPL >= 0 ? 'tg-sa-pf-profit' : 'tg-sa-pf-loss';

                // Summary cards
                summaryArea.innerHTML =
                    '<div class="tg-sa-pf-summary">' +
                        '<div class="tg-sa-pf-sum-card"><div class="tg-sa-pf-sum-label">\uCD1D \uD22C\uC790\uAE08</div><div class="tg-sa-pf-sum-value">' + fmtNum(totalInvest) + '\uC6D0</div></div>' +
                        '<div class="tg-sa-pf-sum-card"><div class="tg-sa-pf-sum-label">\uCD1D \uD3C9\uAC00\uAE08</div><div class="tg-sa-pf-sum-value">' + fmtNum(totalValue) + '\uC6D0</div></div>' +
                        '<div class="tg-sa-pf-sum-card"><div class="tg-sa-pf-sum-label">\uCD1D \uC190\uC775</div><div class="tg-sa-pf-sum-value ' + plCls + '">' + (totalPL>=0?'+':'') + fmtNum(totalPL) + '\uC6D0</div></div>' +
                        '<div class="tg-sa-pf-sum-card"><div class="tg-sa-pf-sum-label">\uCD1D \uC218\uC775\uB960</div><div class="tg-sa-pf-sum-value ' + plCls + '">' + fmtPct(totalPct) + '</div></div>' +
                    '</div>';

                // Pie chart (CSS conic-gradient)
                if (list.length > 0 && totalValue > 0) {
                    var gradientParts = [];
                    var accum = 0;
                    var legendHtml = '';
                    list.forEach(function(h, i) {
                        var val = (h.curPrice || h.buyPrice) * h.qty;
                        var pct = val / totalValue * 100;
                        var start = accum;
                        accum += pct;
                        var color = PF_COLORS[i % PF_COLORS.length];
                        gradientParts.push(color + ' ' + start.toFixed(2) + '% ' + accum.toFixed(2) + '%');
                        legendHtml += '<div class="tg-sa-pf-pie-legend-item"><span class="tg-sa-pf-pie-legend-dot" style="background:'+color+';"></span>' + escHtml(h.name) + ' (' + pct.toFixed(1) + '%)</div>';
                    });

                    pieArea.innerHTML =
                        '<div class="tg-sa-pf-pie-wrap">' +
                            '<div class="tg-sa-pf-pie" style="background:conic-gradient('+gradientParts.join(',')+');"></div>' +
                            '<div class="tg-sa-pf-pie-legend">' + legendHtml + '</div>' +
                        '</div>';
                } else {
                    pieArea.innerHTML = '';
                }

                // Holdings table
                var rows = '';
                list.forEach(function(h, i) {
                    var invest = h.buyPrice * h.qty;
                    var cur = (h.curPrice || h.buyPrice) * h.qty;
                    var pl = cur - invest;
                    var pct = invest > 0 ? (pl / invest * 100) : 0;
                    var cls = pl >= 0 ? 'tg-sa-pf-profit' : 'tg-sa-pf-loss';

                    rows += '<tr>' +
                        '<td><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:'+PF_COLORS[i%PF_COLORS.length]+';margin-right:4px;vertical-align:middle;"></span>' + escHtml(h.name) + '</td>' +
                        '<td>' + fmtNum(h.buyPrice) + '</td>' +
                        '<td>' + (h.curPrice ? fmtNum(h.curPrice) : '-') + '</td>' +
                        '<td>' + fmtNum(h.qty) + '</td>' +
                        '<td>' + fmtNum(invest) + '</td>' +
                        '<td>' + fmtNum(cur) + '</td>' +
                        '<td class="'+cls+'">' + (pl>=0?'+':'') + fmtNum(pl) + '</td>' +
                        '<td class="'+cls+'">' + fmtPct(pct) + '</td>' +
                        '<td class="tg-sa-pf-actions">' +
                            '<button type="button" title="\uC218\uC815" data-pf-edit="'+escAttr(h.id)+'">&#9998;</button>' +
                            '<button type="button" title="\uC0AD\uC81C" data-pf-del="'+escAttr(h.id)+'">&#10005;</button>' +
                        '</td>' +
                    '</tr>';
                });

                tableArea.innerHTML =
                    '<div class="tg-sa-pf-table-wrap">' +
                        '<table class="tg-sa-pf-table">' +
                            '<thead><tr><th>\uC885\uBAA9\uBA85</th><th>\uB9E4\uC218\uAC00</th><th>\uD604\uC7AC\uAC00</th><th>\uC218\uB7C9</th><th>\uD22C\uC790\uAE08</th><th>\uD3C9\uAC00\uAE08</th><th>\uC190\uC775</th><th>\uC218\uC775\uB960</th><th></th></tr></thead>' +
                            '<tbody>' + rows + '</tbody>' +
                        '</table>' +
                    '</div>';
            }

            // Delegated events for portfolio
            document.addEventListener('click', function(e) {
                if (e.target.hasAttribute('data-pf-del')) {
                    pfRemove(e.target.getAttribute('data-pf-del'));
                }
                if (e.target.hasAttribute('data-pf-edit')) {
                    pfEditPrompt(e.target.getAttribute('data-pf-edit'));
                }
            });

            // Load portfolio on page load
            if (pfGet().length > 0) {
                pfFetchAndRender();
            } else {
                pfRenderEmpty();
            }


            /* ═══════════════════════════════════════════════
             *  FEATURE 3: Sector Heatmap (Score-based)
             * ═══════════════════════════════════════════════ */
            function buildHeatmap(scrResults) {
                // Check if heatmap already exists
                if (scrResults.querySelector('.tg-sa-heatmap-wrap')) return;

                var table = scrResults.querySelector('#tg-sa-scr-table');
                if (!table) return;

                var rows = table.querySelectorAll('tbody tr');
                if (rows.length === 0) return;

                // Parse data from table rows
                var stocks = [];
                rows.forEach(function(row) {
                    var name = row.getAttribute('data-name') || '';
                    var change = parseFloat(row.getAttribute('data-change')) || 0;
                    var score = parseInt(row.getAttribute('data-score'), 10) || 0;
                    var volume = parseInt(row.getAttribute('data-volume'), 10) || 0;
                    if (name) {
                        stocks.push({name: name, change: change, score: score, volume: volume});
                    }
                });

                if (stocks.length === 0) return;

                // Group by score range
                var groups = {
                    strong: {label: '\uAC15\uC138 (70\uC810+)', stocks: [], color: '#16a34a'},
                    normal: {label: '\uBCF4\uD1B5 (40-69\uC810)', stocks: [], color: '#6b7280'},
                    weak:   {label: '\uC57D\uC138 (39\uC810-)', stocks: [], color: '#dc2626'}
                };

                stocks.forEach(function(s) {
                    if (s.score >= 70) groups.strong.stocks.push(s);
                    else if (s.score >= 40) groups.normal.stocks.push(s);
                    else groups.weak.stocks.push(s);
                });

                // Calculate max volume for tile sizing
                var maxVol = Math.max.apply(null, stocks.map(function(s){ return s.volume; }));
                if (maxVol === 0) maxVol = 1;

                // Build heatmap HTML
                var html = '<div class="tg-sa-heatmap-wrap">' +
                    '<div class="tg-sa-card">' +
                        '<div class="tg-sa-card-title">\uD83D\uDDFA\uFE0F \uC2A4\uCF54\uC5B4\uBCC4 \uD788\uD2B8\uB9F5</div>' +
                        '<div style="padding:16px 24px;">';

                ['strong','normal','weak'].forEach(function(key) {
                    var group = groups[key];
                    if (group.stocks.length === 0) return;

                    html += '<div style="margin-bottom:16px;">' +
                        '<div style="font-size:14px;font-weight:700;color:'+(key==='strong'?'#16a34a':(key==='weak'?'#dc2626':'#6b7280'))+';margin-bottom:8px;">' + group.label + ' (' + group.stocks.length + '\uC885\uBAA9)</div>' +
                        '<div class="tg-sa-heatmap-grid">';

                    group.stocks.forEach(function(s) {
                        // Tile size based on volume
                        var sizeRatio = Math.max(0.6, Math.min(1.5, s.volume / maxVol * 3));
                        var minW = Math.round(80 * sizeRatio);
                        var padV = Math.round(10 * sizeRatio);

                        var bgColor;
                        if (key === 'strong') {
                            var intensity = Math.min(1, (s.score - 70) / 30);
                            bgColor = 'rgba(22,163,74,' + (0.5 + intensity * 0.5).toFixed(2) + ')';
                        } else if (key === 'weak') {
                            var intensity = Math.min(1, (40 - s.score) / 40);
                            bgColor = 'rgba(220,38,38,' + (0.4 + intensity * 0.5).toFixed(2) + ')';
                        } else {
                            bgColor = 'rgba(107,114,128,0.5)';
                        }

                        html += '<div class="tg-sa-hm-tile" style="background:'+bgColor+';min-width:'+minW+'px;padding:'+padV+'px 8px;" title="'+escAttr(s.name)+' | \uB4F1\uB77D\uB960:'+s.change.toFixed(2)+'% | \uC810\uC218:'+s.score+'">' +
                            '<div class="tg-sa-hm-name">' + escHtml(s.name) + '</div>' +
                            '<div class="tg-sa-hm-change">' + fmtPct(s.change) + '</div>' +
                            '<div class="tg-sa-hm-score">' + s.score + '\uC810</div>' +
                        '</div>';
                    });

                    html += '</div></div>';
                });

                html += '<div class="tg-sa-hm-legend">' +
                    '<div class="tg-sa-hm-legend-item"><span class="tg-sa-hm-legend-color" style="background:rgba(22,163,74,.7);"></span>\uAC15\uC138</div>' +
                    '<div class="tg-sa-hm-legend-item"><span class="tg-sa-hm-legend-color" style="background:rgba(107,114,128,.5);"></span>\uBCF4\uD1B5</div>' +
                    '<div class="tg-sa-hm-legend-item"><span class="tg-sa-hm-legend-color" style="background:rgba(220,38,38,.6);"></span>\uC57D\uC138</div>' +
                    '<div class="tg-sa-hm-legend-item" style="font-size:11px;color:#94a3b8;">\u25A0 \uD0C0\uC77C \uD06C\uAE30 = \uAC70\uB798\uB7C9 \uBE44\uB840</div>' +
                '</div>';

                html += '<div class="tg-sa-adv-seo" style="margin-top:16px;">' +
                    '<h4>\uC2A4\uCF54\uC5B4\uBCC4 \uD788\uD2B8\uB9F5 \uC0AC\uC6A9\uBC95</h4>' +
                    '<p>\uC2A4\uD06C\uB9AC\uB2DD \uACB0\uACFC\uB97C \uAE30\uC220\uC801 \uC810\uC218 \uAD6C\uAC04\uBCC4\uB85C \uC2DC\uAC01\uD654\uD55C \uD788\uD2B8\uB9F5\uC785\uB2C8\uB2E4. \uAC15\uC138(\uCD08\uB85D), \uBCF4\uD1B5(\uD68C\uC0C9), \uC57D\uC138(\uBE68\uAC15) 3\uAC00\uC9C0 \uAD6C\uAC04\uC73C\uB85C \uB098\uB204\uC5B4 \uD55C\uB208\uC5D0 \uC2DC\uC7A5 \uBD84\uC704\uAE30\uB97C \uD30C\uC545\uD560 \uC218 \uC788\uC2B5\uB2C8\uB2E4. \uD0C0\uC77C \uD06C\uAE30\uB294 \uAC70\uB798\uB7C9\uC5D0 \uBE44\uB840\uD558\uC5EC, \uC2DC\uC7A5\uC758 \uAD00\uC2EC\uC774 \uC9D1\uC911\uB41C \uC885\uBAA9\uC77C\uC218\uB85D \uB354 \uD06C\uAC8C \uD45C\uC2DC\uB429\uB2C8\uB2E4.</p>' +
                '</div>';

                html += '</div></div></div>';

                // Insert after the screening table card
                var lastCard = scrResults.querySelector('.tg-sa-card:last-child');
                if (lastCard) {
                    lastCard.insertAdjacentHTML('afterend', html);
                } else {
                    scrResults.insertAdjacentHTML('beforeend', html);
                }
            }


            /* ═══════════════════════════════════════════════
             *  FEATURE 4: Price Alerts
             * ═══════════════════════════════════════════════ */
            var ALERT_KEY = 'tg_sa_alerts';

            function alertGet() {
                try {
                    var d = JSON.parse(localStorage.getItem(ALERT_KEY));
                    return (d && typeof d === 'object' && !Array.isArray(d)) ? d : {};
                } catch(e) { return {}; }
            }
            function alertSave(data) {
                try { localStorage.setItem(ALERT_KEY, JSON.stringify(data)); } catch(e) {}
            }

            function alertInjectButtons() {
                var wlCards = document.querySelectorAll('.tg-sa-wl-card');
                wlCards.forEach(function(card) {
                    if (card.querySelector('.tg-sa-alert-setup')) return;
                    var actions = card.querySelector('.tg-sa-wl-card-actions');
                    if (!actions) return;

                    var nameEl = card.querySelector('.tg-sa-wl-card-name');
                    var codeEl = card.querySelector('.tg-sa-wl-card-code');
                    if (!nameEl) return;
                    var stockName = nameEl.textContent.trim();
                    var stockCode = codeEl ? codeEl.textContent.trim() : '';

                    // Add alert button
                    var alertBtn = document.createElement('button');
                    alertBtn.className = 'tg-sa-wl-btn';
                    alertBtn.style.background = '#fef3c7';
                    alertBtn.style.color = '#92400e';
                    alertBtn.textContent = '\uD83D\uDD14 \uC54C\uB9BC \uC124\uC815';
                    alertBtn.addEventListener('click', function() {
                        var existing = card.querySelector('.tg-sa-alert-setup');
                        if (existing) {
                            existing.style.display = existing.style.display === 'none' ? '' : 'none';
                            return;
                        }
                        var alerts = alertGet();
                        var cur = alerts[stockCode] || {};

                        var setupDiv = document.createElement('div');
                        setupDiv.className = 'tg-sa-alert-setup';
                        setupDiv.innerHTML =
                            '<div class="tg-sa-alert-setup-title">\uD83D\uDD14 ' + escHtml(stockName) + ' \uAC00\uACA9 \uC54C\uB9BC</div>' +
                            '<div class="tg-sa-alert-inputs">' +
                                '<div><label>\uBAA9\uD45C\uAC00 (\uC0C1\uD55C)</label><input type="number" class="tg-sa-alert-upper" placeholder="\uC608: 80000" value="'+(cur.upper||'')+'" min="1"></div>' +
                                '<div><label>\uBAA9\uD45C\uAC00 (\uD558\uD55C)</label><input type="number" class="tg-sa-alert-lower" placeholder="\uC608: 60000" value="'+(cur.lower||'')+'" min="1"></div>' +
                                '<button type="button" class="tg-sa-alert-save">\uC800\uC7A5</button>' +
                                (cur.upper || cur.lower ? '<button type="button" class="tg-sa-alert-del">\uC0AD\uC81C</button>' : '') +
                            '</div>';

                        if (cur.upper || cur.lower) {
                            var tagText = '';
                            if (cur.upper) tagText += '\uC0C1\uD55C: ' + fmtNum(cur.upper) + '\uC6D0';
                            if (cur.upper && cur.lower) tagText += ' / ';
                            if (cur.lower) tagText += '\uD558\uD55C: ' + fmtNum(cur.lower) + '\uC6D0';
                            setupDiv.innerHTML += '<div class="tg-sa-alert-tag">\uD83D\uDD14 ' + tagText + '</div>';
                        }

                        card.appendChild(setupDiv);

                        setupDiv.querySelector('.tg-sa-alert-save').addEventListener('click', function() {
                            var upper = parseInt(setupDiv.querySelector('.tg-sa-alert-upper').value, 10) || 0;
                            var lower = parseInt(setupDiv.querySelector('.tg-sa-alert-lower').value, 10) || 0;
                            if (!upper && !lower) {
                                alert('\uBAA9\uD45C\uAC00\uB97C \uD558\uB098 \uC774\uC0C1 \uC785\uB825\uD574\uC8FC\uC138\uC694.');
                                return;
                            }
                            var alerts = alertGet();
                            alerts[stockCode] = {name: stockName, code: stockCode, upper: upper, lower: lower};
                            alertSave(alerts);

                            // Request notification permission
                            if ('Notification' in window && Notification.permission === 'default') {
                                Notification.requestPermission();
                            }

                            setupDiv.remove();
                            // Re-trigger to show updated data
                            alertBtn.click();
                        });

                        var delBtn = setupDiv.querySelector('.tg-sa-alert-del');
                        if (delBtn) {
                            delBtn.addEventListener('click', function() {
                                var alerts = alertGet();
                                delete alerts[stockCode];
                                alertSave(alerts);
                                setupDiv.remove();
                            });
                        }
                    });

                    actions.appendChild(alertBtn);

                    // Show existing alert tag
                    var alerts = alertGet();
                    if (alerts[stockCode]) {
                        var cur = alerts[stockCode];
                        var tagText = '';
                        if (cur.upper) tagText += '\uC0C1\uD55C: ' + fmtNum(cur.upper) + '\uC6D0';
                        if (cur.upper && cur.lower) tagText += ' / ';
                        if (cur.lower) tagText += '\uD558\uD55C: ' + fmtNum(cur.lower) + '\uC6D0';
                        var tag = document.createElement('div');
                        tag.className = 'tg-sa-alert-tag';
                        tag.innerHTML = '\uD83D\uDD14 ' + tagText;
                        card.appendChild(tag);
                    }
                });
            }

            // Check price alerts on page load
            function alertCheckPrices() {
                var alerts = alertGet();
                var codes = Object.keys(alerts);
                if (codes.length === 0) return;

                var alertBannerArea = document.getElementById('tg-sa-tab-watchlist');
                if (!alertBannerArea) return;

                codes.forEach(function(code) {
                    var alert_item = alerts[code];
                    if (!alert_item || !alert_item.name) return;

                    var fd = new FormData();
                    fd.append('action', 'nalkkul_sa_chart_data');
                    fd.append('nonce', nonce);
                    fd.append('code', alert_item.name);

                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            if (!res.success || !res.data || !res.data.items || res.data.items.length === 0) return;
                            var latestItem = res.data.items[res.data.items.length - 1];
                            var curPrice = latestItem.close;
                            var triggered = false;
                            var msg = '';

                            if (alert_item.upper && curPrice >= alert_item.upper) {
                                triggered = true;
                                msg = alert_item.name + '\uC774(\uAC00) \uBAA9\uD45C\uAC00 \uC0C1\uD55C ' + fmtNum(alert_item.upper) + '\uC6D0\uC5D0 \uB3C4\uB2EC\uD588\uC2B5\uB2C8\uB2E4! (\uD604\uC7AC\uAC00: ' + fmtNum(curPrice) + '\uC6D0)';
                            } else if (alert_item.lower && curPrice <= alert_item.lower) {
                                triggered = true;
                                msg = alert_item.name + '\uC774(\uAC00) \uBAA9\uD45C\uAC00 \uD558\uD55C ' + fmtNum(alert_item.lower) + '\uC6D0\uC5D0 \uB3C4\uB2EC\uD588\uC2B5\uB2C8\uB2E4! (\uD604\uC7AC\uAC00: ' + fmtNum(curPrice) + '\uC6D0)';
                            }

                            if (triggered) {
                                // Show banner
                                var banner = document.createElement('div');
                                banner.className = 'tg-sa-alert-banner';
                                banner.innerHTML = '<span class="tg-sa-alert-banner-icon">\uD83D\uDD14</span><div>' + escHtml(msg) + '</div><button class="tg-sa-alert-banner-close" type="button">&times;</button>';
                                banner.querySelector('.tg-sa-alert-banner-close').addEventListener('click', function(){ banner.remove(); });
                                var firstChild = alertBannerArea.firstChild;
                                alertBannerArea.insertBefore(banner, firstChild);

                                // Browser notification
                                if ('Notification' in window && Notification.permission === 'granted') {
                                    new Notification('\uD83D\uDD14 \uAC00\uACA9 \uC54C\uB9BC', {body: msg, icon: '/icon-192.png'});
                                }
                            }
                        });
                });
            }

            // Run alert check
            alertCheckPrices();


            /* ═══════════════════════════════════════════════
             *  FEATURE 5: Advanced Screener Filters
             * ═══════════════════════════════════════════════ */
            function buildFilterBar(scrResults) {
                if (scrResults.querySelector('.tg-sa-filter-bar')) return;
                var table = scrResults.querySelector('#tg-sa-scr-table');
                if (!table) return;
                var tableCard = table.closest('.tg-sa-card');
                if (!tableCard) return;

                var filterBar = document.createElement('div');
                filterBar.className = 'tg-sa-filter-bar';
                filterBar.innerHTML =
                    '<div>' +
                        '<label>\uC2DC\uC7A5</label>' +
                        '<select id="tg-sa-f-market"><option value="">\uC804\uCCB4</option><option value="KOSPI">KOSPI</option><option value="KOSDAQ">KOSDAQ</option></select>' +
                    '</div>' +
                    '<div>' +
                        '<label>\uB4F1\uB77D\uB960</label>' +
                        '<select id="tg-sa-f-change"><option value="">\uC804\uCCB4</option><option value="up">\uC0C1\uC2B9\uB9CC</option><option value="down">\uD558\uB77D\uB9CC</option><option value="up3">3% \uC774\uC0C1</option><option value="down3">-3% \uC774\uD558</option></select>' +
                    '</div>' +
                    '<div>' +
                        '<label>\uAC70\uB798\uB7C9</label>' +
                        '<select id="tg-sa-f-volume"><option value="">\uC804\uCCB4</option><option value="above">\uD3C9\uADE0 \uC774\uC0C1</option><option value="surge">\uAE09\uC99D(2\uBC30+)</option></select>' +
                    '</div>' +
                    '<div>' +
                        '<label>\uC810\uC218</label>' +
                        '<select id="tg-sa-f-score"><option value="">\uC804\uCCB4</option><option value="strong">\uAC15\uC138(70+)</option><option value="normal">\uBCF4\uD1B5(40-69)</option><option value="weak">\uC57D\uC138(30-)</option></select>' +
                    '</div>' +
                    '<div>' +
                        '<label>\uC885\uBAA9\uBA85 \uAC80\uC0C9</label>' +
                        '<input type="text" id="tg-sa-f-search" placeholder="\uC885\uBAA9\uBA85...">' +
                    '</div>' +
                    '<div class="tg-sa-filter-count" id="tg-sa-filter-count"></div>' +
                    '<button type="button" class="tg-sa-filter-reset" id="tg-sa-filter-reset">\uCD08\uAE30\uD654</button>';

                // Insert before the table card
                tableCard.parentNode.insertBefore(filterBar, tableCard);

                // Calculate average volume for filtering
                var rows = table.querySelectorAll('tbody tr');
                var totalVol = 0;
                rows.forEach(function(r){ totalVol += parseInt(r.getAttribute('data-volume'),10) || 0; });
                var avgVol = rows.length > 0 ? totalVol / rows.length : 0;

                function applyFilters() {
                    var fMarket = document.getElementById('tg-sa-f-market').value;
                    var fChange = document.getElementById('tg-sa-f-change').value;
                    var fVolume = document.getElementById('tg-sa-f-volume').value;
                    var fScore  = document.getElementById('tg-sa-f-score').value;
                    var fSearch = document.getElementById('tg-sa-f-search').value.trim().toLowerCase();

                    var total = rows.length;
                    var visible = 0;

                    rows.forEach(function(row) {
                        var name   = (row.getAttribute('data-name') || '').toLowerCase();
                        var change = parseFloat(row.getAttribute('data-change')) || 0;
                        var volume = parseInt(row.getAttribute('data-volume'), 10) || 0;
                        var score  = parseInt(row.getAttribute('data-score'), 10) || 0;

                        // Market filter: check the market cell text
                        var marketCell = row.querySelector('.tg-sa-scr-market-sm');
                        var market = marketCell ? marketCell.textContent.trim() : '';

                        var show = true;

                        // Market
                        if (fMarket && market !== fMarket) show = false;

                        // Change
                        if (fChange === 'up' && change < 0) show = false;
                        if (fChange === 'down' && change >= 0) show = false;
                        if (fChange === 'up3' && change < 3) show = false;
                        if (fChange === 'down3' && change > -3) show = false;

                        // Volume
                        if (fVolume === 'above' && volume < avgVol) show = false;
                        if (fVolume === 'surge' && volume < avgVol * 2) show = false;

                        // Score
                        if (fScore === 'strong' && score < 70) show = false;
                        if (fScore === 'normal' && (score < 40 || score >= 70)) show = false;
                        if (fScore === 'weak' && score > 30) show = false;

                        // Name search
                        if (fSearch && name.indexOf(fSearch) === -1) show = false;

                        row.style.display = show ? '' : 'none';
                        if (show) visible++;
                    });

                    document.getElementById('tg-sa-filter-count').textContent = '\uD544\uD130 \uACB0\uACFC: ' + visible + '\uC885\uBAA9 / \uC804\uCCB4 ' + total + '\uC885\uBAA9';
                }

                // Event listeners for all filter controls
                ['tg-sa-f-market','tg-sa-f-change','tg-sa-f-volume','tg-sa-f-score'].forEach(function(id) {
                    document.getElementById(id).addEventListener('change', applyFilters);
                });
                document.getElementById('tg-sa-f-search').addEventListener('input', applyFilters);
                document.getElementById('tg-sa-filter-reset').addEventListener('click', function() {
                    document.getElementById('tg-sa-f-market').value = '';
                    document.getElementById('tg-sa-f-change').value = '';
                    document.getElementById('tg-sa-f-volume').value = '';
                    document.getElementById('tg-sa-f-score').value = '';
                    document.getElementById('tg-sa-f-search').value = '';
                    applyFilters();
                });

                // Initial count
                applyFilters();
            }


            /* ═══════════════════════════════════════════════
             *  MUTATION OBSERVERS
             * ═══════════════════════════════════════════════ */

            // Watch screening results for both heatmap and filter bar injection
            var scrResults = document.getElementById('tg-sa-screening-results');
            if (scrResults) {
                var scrObserver = new MutationObserver(function(mutations) {
                    mutations.forEach(function(m) {
                        if (m.addedNodes.length > 0) {
                            setTimeout(function() {
                                buildFilterBar(scrResults);
                                buildHeatmap(scrResults);
                            }, 200);
                        }
                    });
                });
                scrObserver.observe(scrResults, {childList: true});

                // Also check if already loaded
                if (scrResults.querySelector('#tg-sa-scr-table')) {
                    setTimeout(function() {
                        buildFilterBar(scrResults);
                        buildHeatmap(scrResults);
                    }, 200);
                }
            }

            // Watch watchlist for alert button injection
            var wlList = document.getElementById('tg-sa-wl-list');
            if (wlList) {
                var wlObserver = new MutationObserver(function(mutations) {
                    mutations.forEach(function(m) {
                        if (m.addedNodes.length > 0) {
                            setTimeout(alertInjectButtons, 200);
                        }
                    });
                });
                wlObserver.observe(wlList, {childList: true});

                // Also inject if already rendered
                if (wlList.querySelectorAll('.tg-sa-wl-card').length > 0) {
                    setTimeout(alertInjectButtons, 500);
                }
            }

            /* ═══════════════════════════════════════════════
             *  TAB SWITCHING HOOK
             * ═══════════════════════════════════════════════ */
            var _origTgSaTab = window.tgSaTab;
            window.tgSaTab = function(tab) {
                _origTgSaTab(tab);

                // Ensure new tab contents are shown/hidden correctly
                var cmpEl = document.getElementById('tg-sa-tab-compare');
                var pfEl  = document.getElementById('tg-sa-tab-portfolio');
                if (cmpEl) cmpEl.classList.toggle('active', tab === 'compare');
                if (pfEl)  pfEl.classList.toggle('active', tab === 'portfolio');

                // Hide search area for new tabs too
                var searchArea = document.getElementById('tg-sa-search-area');
                if (searchArea && (tab === 'compare' || tab === 'portfolio')) {
                    searchArea.style.display = 'none';
                }

                // Re-render when switching to portfolio
                if (tab === 'portfolio' && pfGet().length > 0) {
                    pfFetchAndRender();
                }

                // Inject alert buttons when switching to watchlist
                if (tab === 'watchlist') {
                    setTimeout(alertInjectButtons, 500);
                }

                // Re-render comparison chart when switching to compare tab
                if (tab === 'compare' && cmpList.length > 0) {
                    setTimeout(function(){ cmpRender(); }, 100);
                }
            };

        } // end initAdvancedFeatures

    })();
    </script>
    <?php
}, 20 ); // priority 20 to load after the main plugin (default 10)
