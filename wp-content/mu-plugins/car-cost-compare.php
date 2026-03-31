<?php
/**
 * Plugin Name: Thisgun Car Cost Comparison (자동차 총비용 비교 계산기)
 * Description: 자동차 총비용 비교 계산기 - 최대 3대 차량 비교, 연료비·세금·감가상각 통합 분석 (shortcode: [nalkkul_car_cost])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode registration
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_car_cost', 'nalkkul_car_cost_render' );

function nalkkul_car_cost_render() {
    ob_start();
    nalkkul_car_cost_styles();
    nalkkul_car_cost_html();
    nalkkul_car_cost_scripts();
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  CSS
 * ────────────────────────────────────────────── */
function nalkkul_car_cost_styles() {
?>
<style>
/* ── Reset & Container ── */
.tg-ccc *,.tg-ccc *::before,.tg-ccc *::after{box-sizing:border-box}
.tg-ccc{max-width:1200px;margin:0 auto;padding:20px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1e293b;line-height:1.6}
.tg-ccc input,.tg-ccc select,.tg-ccc button{font-family:inherit}

/* ── Header ── */
.tg-ccc-header{text-align:center;margin-bottom:32px}
.tg-ccc-header h2{font-size:1.75rem;font-weight:800;color:#0891b2;margin:0 0 8px}
.tg-ccc-header p{color:#64748b;font-size:.95rem;margin:0}

/* ── Preset bar ── */
.tg-ccc-presets{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-bottom:28px}
.tg-ccc-preset-btn{padding:8px 16px;border:2px solid #e2e8f0;border-radius:24px;background:#fff;cursor:pointer;font-size:.85rem;font-weight:600;transition:all .2s;white-space:nowrap}
.tg-ccc-preset-btn:hover{border-color:#0891b2;color:#0891b2;background:#ecfeff}
.tg-ccc-preset-btn[data-type="gasoline"]{color:#ef4444}
.tg-ccc-preset-btn[data-type="diesel"]{color:#6b7280}
.tg-ccc-preset-btn[data-type="electric"]{color:#3b82f6}
.tg-ccc-preset-btn[data-type="hybrid"]{color:#22c55e}
.tg-ccc-preset-btn[data-type="lpg"]{color:#f97316}

/* ── Controls top ── */
.tg-ccc-controls{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:center;margin-bottom:24px}
.tg-ccc-controls label{font-weight:600;font-size:.9rem;color:#475569}
.tg-ccc-slider-wrap{display:flex;align-items:center;gap:10px}
.tg-ccc-slider-wrap input[type=range]{width:200px;accent-color:#0891b2}
.tg-ccc-slider-val{font-weight:700;color:#0891b2;min-width:40px;text-align:center}

/* ── Vehicle panel grid ── */
.tg-ccc-vehicles{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:28px}
@media(max-width:900px){.tg-ccc-vehicles{grid-template-columns:1fr}}

/* ── Vehicle panel ── */
.tg-ccc-vehicle{border:2px solid #e2e8f0;border-radius:16px;overflow:hidden;background:#fff;transition:border-color .2s}
.tg-ccc-vehicle:hover{border-color:#0891b2}
.tg-ccc-vehicle-head{padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:8px}
.tg-ccc-vehicle-head input{flex:1;border:none;font-size:1rem;font-weight:700;background:transparent;outline:none;color:#1e293b}
.tg-ccc-vehicle-head input::placeholder{color:#94a3b8}
.tg-ccc-vehicle-num{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.85rem;color:#fff;flex-shrink:0}
.tg-ccc-vehicle[data-idx="0"] .tg-ccc-vehicle-num{background:#0891b2}
.tg-ccc-vehicle[data-idx="1"] .tg-ccc-vehicle-num{background:#8b5cf6}
.tg-ccc-vehicle[data-idx="2"] .tg-ccc-vehicle-num{background:#f59e0b}

.tg-ccc-vehicle-body{padding:0 16px 16px}
.tg-ccc-section{margin-bottom:14px}
.tg-ccc-section-title{font-size:.8rem;font-weight:700;color:#0891b2;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;padding-bottom:4px;border-bottom:1px solid #e2e8f0}
.tg-ccc-row{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.tg-ccc-row label{font-size:.82rem;color:#475569;min-width:72px;flex-shrink:0}
.tg-ccc-row input[type=number],.tg-ccc-row select{flex:1;padding:7px 10px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.85rem;background:#f8fafc;transition:border-color .2s;min-width:0}
.tg-ccc-row input[type=number]:focus,.tg-ccc-row select:focus{border-color:#0891b2;outline:none;background:#fff}
.tg-ccc-row .tg-ccc-unit{font-size:.75rem;color:#94a3b8;flex-shrink:0;min-width:30px}
.tg-ccc-row input[type=number]{-moz-appearance:textfield}
.tg-ccc-row input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none}

.tg-ccc-subsidy-row{display:none}
.tg-ccc-subsidy-row.tg-ccc-show{display:flex}

/* ── Action buttons ── */
.tg-ccc-actions{display:flex;gap:12px;justify-content:center;margin-bottom:32px;flex-wrap:wrap}
.tg-ccc-btn{padding:12px 32px;border:none;border-radius:12px;font-size:1rem;font-weight:700;cursor:pointer;transition:all .2s}
.tg-ccc-btn-primary{background:linear-gradient(135deg,#0891b2,#06b6d4);color:#fff;box-shadow:0 4px 14px rgba(8,145,178,.3)}
.tg-ccc-btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(8,145,178,.4)}
.tg-ccc-btn-secondary{background:#f1f5f9;color:#475569;border:1.5px solid #e2e8f0}
.tg-ccc-btn-secondary:hover{background:#e2e8f0}

/* ── Results ── */
.tg-ccc-results{display:none}

/* ── Summary cards ── */
.tg-ccc-summary-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:32px}
@media(max-width:900px){.tg-ccc-summary-grid{grid-template-columns:1fr}}
.tg-ccc-summary-card{border-radius:16px;padding:20px;background:#fff;border:2px solid #e2e8f0;position:relative;overflow:hidden}
.tg-ccc-summary-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px}
.tg-ccc-summary-card[data-cidx="0"]::before{background:#0891b2}
.tg-ccc-summary-card[data-cidx="1"]::before{background:#8b5cf6}
.tg-ccc-summary-card[data-cidx="2"]::before{background:#f59e0b}
.tg-ccc-summary-card h4{font-size:1.1rem;margin:0 0 4px;color:#1e293b}
.tg-ccc-summary-card .tg-ccc-type-badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:.72rem;font-weight:700;margin-bottom:12px}
.tg-ccc-type-gasoline{background:#fef2f2;color:#ef4444}
.tg-ccc-type-diesel{background:#f3f4f6;color:#6b7280}
.tg-ccc-type-hybrid{background:#f0fdf4;color:#22c55e}
.tg-ccc-type-electric{background:#eff6ff;color:#3b82f6}
.tg-ccc-type-lpg{background:#fff7ed;color:#f97316}
.tg-ccc-cost-table{width:100%;border-collapse:collapse}
.tg-ccc-cost-table tr{border-bottom:1px solid #f1f5f9}
.tg-ccc-cost-table td{padding:6px 0;font-size:.85rem}
.tg-ccc-cost-table td:first-child{color:#64748b}
.tg-ccc-cost-table td:last-child{text-align:right;font-weight:600;color:#1e293b}
.tg-ccc-cost-table tr.tg-ccc-total-row{border-top:2px solid #0891b2;border-bottom:none}
.tg-ccc-cost-table tr.tg-ccc-total-row td{padding-top:10px;font-size:1rem;font-weight:800;color:#0891b2}
.tg-ccc-cost-table tr.tg-ccc-residual td{color:#22c55e}
.tg-ccc-cost-table tr.tg-ccc-residual td:last-child{color:#22c55e}

/* ── Winner badge ── */
.tg-ccc-winner{position:absolute;top:12px;right:12px;background:linear-gradient(135deg,#f59e0b,#eab308);color:#fff;font-size:.7rem;font-weight:800;padding:3px 10px;border-radius:12px;letter-spacing:.5px}

/* ── Stacked bar chart ── */
.tg-ccc-chart-section{margin-bottom:32px}
.tg-ccc-chart-section h3{font-size:1.15rem;font-weight:700;margin:0 0 16px;color:#1e293b}
.tg-ccc-stacked-chart{display:flex;flex-direction:column;gap:14px}
.tg-ccc-stacked-row{display:flex;align-items:center;gap:12px}
.tg-ccc-stacked-label{min-width:100px;font-size:.85rem;font-weight:600;color:#475569;text-align:right}
@media(max-width:600px){.tg-ccc-stacked-label{min-width:60px;font-size:.75rem}}
.tg-ccc-stacked-bar-wrap{flex:1;height:36px;background:#f1f5f9;border-radius:8px;overflow:hidden;display:flex;position:relative}
.tg-ccc-stacked-seg{height:100%;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:700;color:#fff;transition:width .5s ease;min-width:0;overflow:hidden;white-space:nowrap}
.tg-ccc-stacked-total{font-size:.85rem;font-weight:700;color:#1e293b;min-width:80px;text-align:right}

.tg-ccc-legend{display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;justify-content:center}
.tg-ccc-legend-item{display:flex;align-items:center;gap:5px;font-size:.78rem;color:#475569}
.tg-ccc-legend-swatch{width:14px;height:14px;border-radius:3px}

/* chart colors */
.tg-ccc-c-purchase{background:#0891b2}
.tg-ccc-c-fuel{background:#ef4444}
.tg-ccc-c-tax{background:#8b5cf6}
.tg-ccc-c-insurance{background:#f59e0b}
.tg-ccc-c-maint{background:#22c55e}
.tg-ccc-c-other{background:#6366f1}

/* ── Year-by-year chart ── */
.tg-ccc-yearly-chart{display:flex;align-items:flex-end;gap:6px;height:260px;padding:20px 0 0;position:relative;border-bottom:2px solid #e2e8f0}
.tg-ccc-yearly-group{flex:1;display:flex;gap:3px;align-items:flex-end;position:relative;height:100%}
.tg-ccc-yearly-bar{border-radius:4px 4px 0 0;min-width:12px;transition:height .5s ease;position:relative}
.tg-ccc-yearly-bar:hover{opacity:.85}
.tg-ccc-yearly-bar[data-cidx="0"]{background:#0891b2}
.tg-ccc-yearly-bar[data-cidx="1"]{background:#8b5cf6}
.tg-ccc-yearly-bar[data-cidx="2"]{background:#f59e0b}
.tg-ccc-yearly-bar .tg-ccc-bar-tip{position:absolute;top:-22px;left:50%;transform:translateX(-50%);font-size:.65rem;font-weight:700;color:#475569;white-space:nowrap}
.tg-ccc-year-labels{display:flex;gap:6px;margin-top:6px}
.tg-ccc-year-labels span{flex:1;text-align:center;font-size:.75rem;color:#94a3b8;font-weight:600}

/* ── Conclusion card ── */
.tg-ccc-conclusion{background:linear-gradient(135deg,#ecfeff,#f0f9ff);border:2px solid #0891b2;border-radius:16px;padding:24px;margin-bottom:32px}
.tg-ccc-conclusion h3{font-size:1.1rem;font-weight:800;color:#0891b2;margin:0 0 14px}
.tg-ccc-conclusion-item{padding:8px 0;font-size:.92rem;color:#334155;border-bottom:1px solid #cffafe}
.tg-ccc-conclusion-item:last-child{border-bottom:none}
.tg-ccc-conclusion-item strong{color:#0891b2}

/* ── Monthly cost ── */
.tg-ccc-monthly{margin-bottom:32px}
.tg-ccc-monthly h3{font-size:1.15rem;font-weight:700;margin:0 0 16px;color:#1e293b}
.tg-ccc-monthly-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
@media(max-width:900px){.tg-ccc-monthly-grid{grid-template-columns:1fr}}
.tg-ccc-monthly-card{text-align:center;padding:20px;border-radius:12px;background:#f8fafc;border:1.5px solid #e2e8f0}
.tg-ccc-monthly-card h5{margin:0 0 4px;font-size:.85rem;color:#64748b;font-weight:600}
.tg-ccc-monthly-card .tg-ccc-monthly-val{font-size:1.6rem;font-weight:800;color:#0891b2}
.tg-ccc-monthly-card .tg-ccc-monthly-sub{font-size:.78rem;color:#94a3b8;margin-top:2px}

/* ── SEO / FAQ ── */
.tg-ccc-seo{margin-top:40px;padding:24px;background:#f8fafc;border-radius:16px;border:1px solid #e2e8f0}
.tg-ccc-seo h3{font-size:1.1rem;font-weight:700;color:#1e293b;margin:0 0 16px}
.tg-ccc-seo p{font-size:.9rem;color:#475569;line-height:1.7;margin:0 0 14px}
.tg-ccc-faq{margin-top:20px}
.tg-ccc-faq details{margin-bottom:8px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden}
.tg-ccc-faq summary{padding:12px 16px;font-weight:600;font-size:.9rem;cursor:pointer;background:#fff;color:#1e293b;list-style:none}
.tg-ccc-faq summary::-webkit-details-marker{display:none}
.tg-ccc-faq summary::before{content:'▸ ';color:#0891b2}
.tg-ccc-faq details[open] summary::before{content:'▾ '}
.tg-ccc-faq details[open] summary{background:#ecfeff}
.tg-ccc-faq .tg-ccc-faq-body{padding:12px 16px;font-size:.87rem;color:#475569;background:#fff;line-height:1.7}

/* ── Dark mode ── */
body.dark-mode .tg-ccc{color:#e2e8f0}
body.dark-mode .tg-ccc-header h2{color:#22d3ee}
body.dark-mode .tg-ccc-header p{color:#94a3b8}
body.dark-mode .tg-ccc-preset-btn{background:#1e293b;border-color:#334155;color:#cbd5e1}
body.dark-mode .tg-ccc-preset-btn:hover{border-color:#22d3ee;color:#22d3ee;background:#0f172a}
body.dark-mode .tg-ccc-vehicle{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ccc-vehicle:hover{border-color:#22d3ee}
body.dark-mode .tg-ccc-vehicle-head input{color:#e2e8f0}
body.dark-mode .tg-ccc-vehicle-head input::placeholder{color:#64748b}
body.dark-mode .tg-ccc-section-title{color:#22d3ee;border-color:#334155}
body.dark-mode .tg-ccc-row label{color:#94a3b8}
body.dark-mode .tg-ccc-row input[type=number],body.dark-mode .tg-ccc-row select{background:#0f172a;border-color:#334155;color:#e2e8f0}
body.dark-mode .tg-ccc-row input[type=number]:focus,body.dark-mode .tg-ccc-row select:focus{border-color:#22d3ee;background:#1e293b}
body.dark-mode .tg-ccc-row .tg-ccc-unit{color:#64748b}
body.dark-mode .tg-ccc-controls label{color:#94a3b8}
body.dark-mode .tg-ccc-slider-val{color:#22d3ee}
body.dark-mode .tg-ccc-btn-secondary{background:#334155;color:#cbd5e1;border-color:#475569}
body.dark-mode .tg-ccc-btn-secondary:hover{background:#475569}
body.dark-mode .tg-ccc-summary-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ccc-summary-card h4{color:#e2e8f0}
body.dark-mode .tg-ccc-cost-table td:first-child{color:#94a3b8}
body.dark-mode .tg-ccc-cost-table td:last-child{color:#e2e8f0}
body.dark-mode .tg-ccc-cost-table tr.tg-ccc-total-row td{color:#22d3ee}
body.dark-mode .tg-ccc-cost-table tr{border-color:#334155}
body.dark-mode .tg-ccc-cost-table tr.tg-ccc-total-row{border-color:#22d3ee}
body.dark-mode .tg-ccc-stacked-bar-wrap{background:#334155}
body.dark-mode .tg-ccc-stacked-total{color:#e2e8f0}
body.dark-mode .tg-ccc-stacked-label{color:#94a3b8}
body.dark-mode .tg-ccc-legend-item{color:#94a3b8}
body.dark-mode .tg-ccc-chart-section h3,.tg-ccc-monthly h3{color:#e2e8f0}
body.dark-mode .tg-ccc-yearly-chart{border-color:#334155}
body.dark-mode .tg-ccc-yearly-bar .tg-ccc-bar-tip{color:#94a3b8}
body.dark-mode .tg-ccc-year-labels span{color:#64748b}
body.dark-mode .tg-ccc-conclusion{background:linear-gradient(135deg,#0f172a,#1e293b);border-color:#22d3ee}
body.dark-mode .tg-ccc-conclusion h3{color:#22d3ee}
body.dark-mode .tg-ccc-conclusion-item{color:#cbd5e1;border-color:#334155}
body.dark-mode .tg-ccc-conclusion-item strong{color:#22d3ee}
body.dark-mode .tg-ccc-monthly-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ccc-monthly-card h5{color:#94a3b8}
body.dark-mode .tg-ccc-monthly-card .tg-ccc-monthly-val{color:#22d3ee}
body.dark-mode .tg-ccc-monthly-card .tg-ccc-monthly-sub{color:#64748b}
body.dark-mode .tg-ccc-seo{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ccc-seo h3{color:#e2e8f0}
body.dark-mode .tg-ccc-seo p{color:#94a3b8}
body.dark-mode .tg-ccc-faq details{border-color:#334155}
body.dark-mode .tg-ccc-faq summary{background:#0f172a;color:#e2e8f0}
body.dark-mode .tg-ccc-faq details[open] summary{background:#1e293b}
body.dark-mode .tg-ccc-faq .tg-ccc-faq-body{background:#0f172a;color:#94a3b8}
</style>
<?php
}

/* ──────────────────────────────────────────────
 *  HTML
 * ────────────────────────────────────────────── */
function nalkkul_car_cost_html() {
?>
<div class="tg-ccc" id="tgCcc">

    <!-- Header -->
    <div class="tg-ccc-header">
        <h2>자동차 총비용 비교 계산기</h2>
        <p>최대 3대의 차량을 비교하여 구매가·유지비·감가상각까지 총비용을 한눈에 확인하세요</p>
    </div>

    <!-- Preset vehicles -->
    <div class="tg-ccc-presets" id="tgCccPresets">
        <span style="font-size:.85rem;color:#64748b;font-weight:600;line-height:36px">빠른 선택:</span>
        <button type="button" class="tg-ccc-preset-btn" data-type="gasoline" data-preset="avante">아반떼 1.6 가솔린</button>
        <button type="button" class="tg-ccc-preset-btn" data-type="diesel" data-preset="tucson">투싼 2.0 디젤</button>
        <button type="button" class="tg-ccc-preset-btn" data-type="electric" data-preset="ioniq5">아이오닉5 전기차</button>
        <button type="button" class="tg-ccc-preset-btn" data-type="hybrid" data-preset="grandeur">그랜저 하이브리드</button>
        <button type="button" class="tg-ccc-preset-btn" data-type="lpg" data-preset="morning">모닝 1.0 LPG</button>
    </div>

    <!-- Global controls -->
    <div class="tg-ccc-controls">
        <label>보유기간</label>
        <div class="tg-ccc-slider-wrap">
            <input type="range" id="tgCccYears" min="1" max="10" value="5">
            <span class="tg-ccc-slider-val" id="tgCccYearsVal">5년</span>
        </div>
    </div>

    <!-- Vehicle panels -->
    <div class="tg-ccc-vehicles" id="tgCccVehicles">
        <!-- Panels generated by JS -->
    </div>

    <!-- Actions -->
    <div class="tg-ccc-actions">
        <button type="button" class="tg-ccc-btn tg-ccc-btn-primary" id="tgCccCalcBtn">비용 비교 계산하기</button>
        <button type="button" class="tg-ccc-btn tg-ccc-btn-secondary" id="tgCccResetBtn">초기화</button>
    </div>

    <!-- Results container -->
    <div class="tg-ccc-results" id="tgCccResults">
        <!-- Summary cards -->
        <div class="tg-ccc-chart-section">
            <h3>총비용 비교</h3>
        </div>
        <div class="tg-ccc-summary-grid" id="tgCccSummary"></div>

        <!-- Stacked bar chart -->
        <div class="tg-ccc-chart-section">
            <h3>비용 항목별 구성 비교</h3>
            <div class="tg-ccc-stacked-chart" id="tgCccStacked"></div>
            <div class="tg-ccc-legend">
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-purchase"></span>구매가</div>
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-fuel"></span>연료비</div>
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-tax"></span>자동차세</div>
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-insurance"></span>보험료</div>
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-maint"></span>정비비</div>
                <div class="tg-ccc-legend-item"><span class="tg-ccc-legend-swatch tg-ccc-c-other"></span>기타비용</div>
            </div>
        </div>

        <!-- Yearly chart -->
        <div class="tg-ccc-chart-section">
            <h3>연도별 누적 비용</h3>
            <div class="tg-ccc-yearly-chart" id="tgCccYearly"></div>
            <div class="tg-ccc-year-labels" id="tgCccYearLabels"></div>
        </div>

        <!-- Conclusion -->
        <div class="tg-ccc-conclusion" id="tgCccConclusion"></div>

        <!-- Monthly average -->
        <div class="tg-ccc-monthly">
            <h3>월 평균 유지비 비교</h3>
            <div class="tg-ccc-monthly-grid" id="tgCccMonthly"></div>
        </div>
    </div>

    <!-- SEO / FAQ -->
    <div class="tg-ccc-seo">
        <h3>자동차 총비용 비교 안내</h3>
        <p>자동차를 구매할 때 차량 가격만 비교하면 실제 비용을 정확히 알 수 없습니다. 연료비, 자동차세, 보험료, 정비비, 감가상각까지 모두 포함한 <strong>총 소유 비용(TCO, Total Cost of Ownership)</strong>을 비교해야 합리적인 선택이 가능합니다. 특히 전기차와 내연기관 차량은 구매가 차이가 크지만, 연료비와 정비비에서 장기적으로 역전되는 경우가 많습니다.</p>
        <p>본 계산기는 최대 3대의 차량을 동시에 비교하여 보유 기간에 따른 총비용, 손익분기점, 월 평균 유지비를 한눈에 파악할 수 있도록 설계되었습니다. 가솔린, 디젤, 하이브리드, 전기차, LPG 등 모든 연료 유형을 지원합니다.</p>

        <div class="tg-ccc-faq">
            <details>
                <summary>전기차가 내연기관보다 정말 저렴한가요?</summary>
                <div class="tg-ccc-faq-body">전기차는 초기 구매가가 높지만, 연료비(전기 요금)가 가솔린 대비 약 1/3~1/5 수준이며, 엔진오일 교환 등 정비 항목이 적어 유지비가 낮습니다. 보조금을 포함하면 보통 4~6년 시점에서 총비용이 역전됩니다. 연간 주행거리가 많을수록 전기차의 비용 이점이 커집니다.</div>
            </details>
            <details>
                <summary>자동차세는 어떻게 계산되나요?</summary>
                <div class="tg-ccc-faq-body">비영업용 승용차 기준으로 배기량에 따라 부과됩니다. 1,000cc 이하는 cc당 80원, 1,600cc 이하는 cc당 140원, 1,600cc 초과는 cc당 200원입니다. 전기차는 배기량이 없으므로 연 13만원(고정)이 부과됩니다. 차량 등록 후 3년차부터는 매년 5%씩 경감되며, 최대 50%까지 할인됩니다.</div>
            </details>
            <details>
                <summary>감가상각률은 어떤 기준인가요?</summary>
                <div class="tg-ccc-faq-body">본 계산기는 국내 중고차 시장의 일반적인 감가 패턴을 반영합니다. 1년차 20%, 2년차 15%, 3년차 12%, 4년차 10%, 5년차 이후 8%씩 감가합니다. 실제 감가율은 차종, 인기도, 상태에 따라 달라질 수 있습니다.</div>
            </details>
            <details>
                <summary>하이브리드 보조금은 왜 0원인가요?</summary>
                <div class="tg-ccc-faq-body">2024년부터 하이브리드 차량에 대한 국비 구매 보조금이 폐지되었습니다. 다만 개별소비세 감면(최대 100만원) 혜택은 일부 유지되고 있으므로, 차량 가격에 이를 반영하여 입력하시면 됩니다.</div>
            </details>
            <details>
                <summary>연비와 전비의 차이는 무엇인가요?</summary>
                <div class="tg-ccc-faq-body">연비(km/L)는 내연기관 차량이 연료 1리터로 주행할 수 있는 거리입니다. 전비(km/kWh)는 전기차가 전력 1킬로와트시로 주행할 수 있는 거리입니다. 전기차 선택 시 자동으로 전비(km/kWh) 입력으로 전환됩니다.</div>
            </details>
        </div>
    </div>

</div>
<?php
}

/* ──────────────────────────────────────────────
 *  JavaScript
 * ────────────────────────────────────────────── */
function nalkkul_car_cost_scripts() {
?>
<script>
(function(){
'use strict';

/* ── Presets ── */
var PRESETS = {
    avante:   { name:'아반떼 1.6 가솔린', type:'gasoline', price:2200, cc:1598, efficiency:15.2, subsidy:0, insurance:75, maint:50, other:30, fuelPrice:1650 },
    tucson:   { name:'투싼 2.0 디젤',     type:'diesel',   price:3200, cc:1995, efficiency:14.5, subsidy:0, insurance:90, maint:55, other:35, fuelPrice:1500 },
    ioniq5:   { name:'아이오닉5 전기차',  type:'electric', price:5200, cc:0,    efficiency:5.1,  subsidy:680, insurance:95, maint:20, other:35, fuelPrice:292 },
    grandeur: { name:'그랜저 하이브리드',  type:'hybrid',   price:4300, cc:1999, efficiency:18.2, subsidy:0, insurance:100, maint:40, other:40, fuelPrice:1650 },
    morning:  { name:'모닝 1.0 LPG',      type:'lpg',      price:1350, cc:998,  efficiency:12.8, subsidy:0, insurance:55, maint:45, other:25, fuelPrice:1000 }
};

var FUEL_DEFAULTS = {
    gasoline: { fuelPrice:1650, maint:50 },
    diesel:   { fuelPrice:1500, maint:50 },
    hybrid:   { fuelPrice:1650, maint:40 },
    electric: { fuelPrice:292,  maint:20 },
    lpg:      { fuelPrice:1000, maint:45 }
};

var DEPRECIATION = [0.20, 0.15, 0.12, 0.10, 0.08];

var COLORS_IDX = ['#0891b2','#8b5cf6','#f59e0b'];
var COST_COLORS = {purchase:'#0891b2',fuel:'#ef4444',tax:'#8b5cf6',insurance:'#f59e0b',maint:'#22c55e',other:'#6366f1'};

var nextPresetSlot = 0;

/* ── Format helpers ── */
function fmt(n){ return Math.round(n).toLocaleString('ko-KR'); }
function fmtMan(n){ return fmt(n)+'만원'; }

/* ── Build vehicle panels ── */
function buildPanels(){
    var wrap = document.getElementById('tgCccVehicles');
    wrap.innerHTML = '';
    for(var i=0;i<3;i++){
        var html = '<div class="tg-ccc-vehicle" data-idx="'+i+'">';
        html += '<div class="tg-ccc-vehicle-head">';
        html += '<span class="tg-ccc-vehicle-num">'+(i+1)+'</span>';
        html += '<input type="text" id="ccc_name_'+i+'" placeholder="차량명 입력 (예: 테슬라 모델3)">';
        html += '</div>';
        html += '<div class="tg-ccc-vehicle-body">';

        // 기본 정보
        html += '<div class="tg-ccc-section"><div class="tg-ccc-section-title">기본 정보</div>';
        html += row('유형','<select id="ccc_type_'+i+'" onchange="window._cccTypeChange('+i+')"><option value="gasoline">가솔린</option><option value="diesel">디젤</option><option value="hybrid">하이브리드</option><option value="electric">전기차</option><option value="lpg">LPG</option></select>');
        html += row('차량가격','<input type="number" id="ccc_price_'+i+'" value="" placeholder="3000">','만원');
        html += '<div class="tg-ccc-row tg-ccc-subsidy-row" id="ccc_subsidy_wrap_'+i+'">';
        html += '<label>보조금</label><input type="number" id="ccc_subsidy_'+i+'" value="0"><span class="tg-ccc-unit">만원</span></div>';
        html += '</div>';

        // 연비/효율
        html += '<div class="tg-ccc-section"><div class="tg-ccc-section-title">연비/효율</div>';
        html += row('<span id="ccc_eff_label_'+i+'">연비</span>','<input type="number" id="ccc_eff_'+i+'" value="" placeholder="15" step="0.1">','<span id="ccc_eff_unit_'+i+'">km/L</span>');
        html += row('주행거리','<input type="number" id="ccc_dist_'+i+'" value="15000" placeholder="15000">','km/년');
        html += row('연료단가','<input type="number" id="ccc_fprice_'+i+'" value="1650" placeholder="1650">','<span id="ccc_fprice_unit_'+i+'">원/L</span>');
        html += '</div>';

        // 유지비
        html += '<div class="tg-ccc-section"><div class="tg-ccc-section-title">유지비</div>';
        html += row('배기량','<input type="number" id="ccc_cc_'+i+'" value="" placeholder="1600">','cc');
        html += row('보험료','<input type="number" id="ccc_ins_'+i+'" value="80" placeholder="80">','만원/년');
        html += row('정비비','<input type="number" id="ccc_maint_'+i+'" value="50" placeholder="50">','만원/년');
        html += row('기타비용','<input type="number" id="ccc_other_'+i+'" value="30" placeholder="30">','만원/년');
        html += '</div>';

        html += '</div></div>';
        wrap.insertAdjacentHTML('beforeend', html);
    }
}

function row(label, input, unit){
    return '<div class="tg-ccc-row"><label>'+label+'</label>'+input+(unit?'<span class="tg-ccc-unit">'+unit+'</span>':'')+'</div>';
}

/* ── Type change handler ── */
window._cccTypeChange = function(i){
    var type = gv('ccc_type_'+i);
    var defaults = FUEL_DEFAULTS[type] || FUEL_DEFAULTS.gasoline;
    sv('ccc_fprice_'+i, defaults.fuelPrice);
    sv('ccc_maint_'+i, defaults.maint);

    // subsidy
    var subWrap = document.getElementById('ccc_subsidy_wrap_'+i);
    if(type==='electric'){
        subWrap.classList.add('tg-ccc-show');
        sv('ccc_subsidy_'+i, 680);
    } else if(type==='hybrid'){
        subWrap.classList.add('tg-ccc-show');
        sv('ccc_subsidy_'+i, 0);
    } else {
        subWrap.classList.remove('tg-ccc-show');
        sv('ccc_subsidy_'+i, 0);
    }

    // efficiency label
    var effLabel = document.getElementById('ccc_eff_label_'+i);
    var effUnit = document.getElementById('ccc_eff_unit_'+i);
    var fpriceUnit = document.getElementById('ccc_fprice_unit_'+i);
    if(type==='electric'){
        effLabel.textContent='전비';
        effUnit.textContent='km/kWh';
        fpriceUnit.textContent='원/kWh';
    } else {
        effLabel.textContent='연비';
        effUnit.textContent='km/L';
        fpriceUnit.textContent='원/L';
    }

    // cc field visibility
    var ccInput = document.getElementById('ccc_cc_'+i);
    if(type==='electric'){
        ccInput.value = '0';
        ccInput.disabled = true;
        ccInput.style.opacity = '0.5';
    } else {
        ccInput.disabled = false;
        ccInput.style.opacity = '1';
    }
};

function gv(id){ var el=document.getElementById(id); return el? (el.tagName==='SELECT'? el.value : el.value) : ''; }
function gn(id){ return parseFloat(gv(id))||0; }
function sv(id,v){ var el=document.getElementById(id); if(el) el.value=v; }

/* ── Preset click ── */
function applyPreset(key){
    var p = PRESETS[key];
    if(!p) return;
    var i = nextPresetSlot % 3;
    sv('ccc_name_'+i, p.name);
    document.getElementById('ccc_type_'+i).value = p.type;
    window._cccTypeChange(i);
    sv('ccc_price_'+i, p.price);
    sv('ccc_subsidy_'+i, p.subsidy);
    sv('ccc_eff_'+i, p.efficiency);
    sv('ccc_cc_'+i, p.cc);
    sv('ccc_ins_'+i, p.insurance);
    sv('ccc_maint_'+i, p.maint);
    sv('ccc_other_'+i, p.other);
    sv('ccc_fprice_'+i, p.fuelPrice);
    nextPresetSlot++;
}

/* ── Tax calculator ── */
function calcTax(type, cc, year){
    var baseTax = 0;
    if(type==='electric'){
        baseTax = 13; // 만원
    } else {
        // cc 기반 계산 (원 단위 → 만원)
        if(cc <= 1000){
            baseTax = (cc * 80) / 10000;
        } else if(cc <= 1600){
            baseTax = (cc * 140) / 10000;
        } else {
            baseTax = (cc * 200) / 10000;
        }
        // 교육세 30% 가산
        baseTax = baseTax * 1.3;
    }
    // 3년차부터 5%씩 경감, 최대 50%
    if(year >= 3){
        var reduction = Math.min((year - 2) * 0.05, 0.50);
        baseTax = baseTax * (1 - reduction);
    }
    return baseTax;
}

/* ── Depreciation ── */
function calcResidual(price, years){
    var remaining = price;
    for(var y=0; y<years; y++){
        var rate = y < DEPRECIATION.length ? DEPRECIATION[y] : DEPRECIATION[DEPRECIATION.length-1];
        remaining = remaining * (1 - rate);
    }
    return remaining;
}

/* ── Main calculation ── */
function calculate(){
    var years = parseInt(document.getElementById('tgCccYears').value) || 5;
    var vehicles = [];

    for(var i=0; i<3; i++){
        var name = gv('ccc_name_'+i).trim();
        if(!name && !gn('ccc_price_'+i)) continue;
        if(!name) name = '차량 '+(i+1);

        var type = gv('ccc_type_'+i);
        var price = gn('ccc_price_'+i);
        var subsidy = gn('ccc_subsidy_'+i);
        var eff = gn('ccc_eff_'+i);
        var dist = gn('ccc_dist_'+i) || 15000;
        var fuelPrice = gn('ccc_fprice_'+i);
        var cc = gn('ccc_cc_'+i);
        var ins = gn('ccc_ins_'+i);
        var maint = gn('ccc_maint_'+i);
        var other = gn('ccc_other_'+i);

        var netPrice = price - subsidy;
        if(netPrice < 0) netPrice = 0;

        // Annual fuel cost (만원)
        var annualFuel = 0;
        if(eff > 0){
            if(type === 'electric'){
                // dist(km) / eff(km/kWh) * fuelPrice(원/kWh) / 10000(만원)
                annualFuel = (dist / eff) * fuelPrice / 10000;
            } else {
                // dist(km) / eff(km/L) * fuelPrice(원/L) / 10000(만원)
                annualFuel = (dist / eff) * fuelPrice / 10000;
            }
        }

        // Yearly breakdown
        var totalFuel = 0, totalTax = 0, totalIns = 0, totalMaint = 0, totalOther = 0;
        var yearlyCumulative = [];
        var cumulative = netPrice;

        for(var y=1; y<=years; y++){
            var yearTax = calcTax(type, cc, y);
            totalFuel += annualFuel;
            totalTax += yearTax;
            totalIns += ins;
            totalMaint += maint;
            totalOther += other;
            cumulative += annualFuel + yearTax + ins + maint + other;
            yearlyCumulative.push(cumulative);
        }

        var residual = calcResidual(price, years);
        var totalCost = netPrice + totalFuel + totalTax + totalIns + totalMaint + totalOther - residual;

        // Monthly maintenance (excluding purchase & depreciation)
        var monthlyMaint = (totalFuel + totalTax + totalIns + totalMaint + totalOther) / (years * 12);

        vehicles.push({
            idx: i,
            name: name,
            type: type,
            price: price,
            netPrice: netPrice,
            subsidy: subsidy,
            totalFuel: totalFuel,
            totalTax: totalTax,
            totalIns: totalIns,
            totalMaint: totalMaint,
            totalOther: totalOther,
            residual: residual,
            totalCost: totalCost,
            monthlyMaint: monthlyMaint,
            yearlyCumulative: yearlyCumulative,
            annualFuel: annualFuel,
            annualIns: ins,
            annualMaint: maint,
            annualOther: other,
            cc: cc,
            eff: eff,
            dist: dist,
            fuelPrice: fuelPrice
        });
    }

    if(vehicles.length === 0){
        alert('최소 1대 이상의 차량 정보를 입력해주세요.');
        return;
    }

    renderResults(vehicles, years);
}

/* ── Render results ── */
function renderResults(vehicles, years){
    var results = document.getElementById('tgCccResults');
    results.style.display = 'block';

    // Find cheapest
    var minCost = Infinity, winnerIdx = 0;
    vehicles.forEach(function(v,i){ if(v.totalCost < minCost){ minCost=v.totalCost; winnerIdx=i; }});

    // ── Summary cards ──
    var sumHTML = '';
    vehicles.forEach(function(v,vi){
        var typeClass = 'tg-ccc-type-'+v.type;
        var typeLabel = {gasoline:'가솔린',diesel:'디젤',hybrid:'하이브리드',electric:'전기차',lpg:'LPG'}[v.type]||v.type;
        sumHTML += '<div class="tg-ccc-summary-card" data-cidx="'+v.idx+'">';
        if(vehicles.length > 1 && vi === winnerIdx) sumHTML += '<span class="tg-ccc-winner">최저 비용</span>';
        sumHTML += '<h4>'+esc(v.name)+'</h4>';
        sumHTML += '<span class="tg-ccc-type-badge '+typeClass+'">'+typeLabel+'</span>';
        sumHTML += '<table class="tg-ccc-cost-table">';
        sumHTML += costRow('구매가 (보조금 차감)', v.netPrice);
        sumHTML += costRow('연료비 ('+years+'년)', v.totalFuel);
        sumHTML += costRow('자동차세 ('+years+'년)', v.totalTax);
        sumHTML += costRow('보험료 ('+years+'년)', v.totalIns);
        sumHTML += costRow('정비비 ('+years+'년)', v.totalMaint);
        sumHTML += costRow('기타비용 ('+years+'년)', v.totalOther);
        sumHTML += '<tr class="tg-ccc-residual">'+costRowInner('잔존가치 (감가상각 후)', v.residual, '-')+'</tr>';
        sumHTML += '<tr class="tg-ccc-total-row">'+costRowInner('총 비용', v.totalCost)+'</tr>';
        sumHTML += '</table></div>';
    });
    document.getElementById('tgCccSummary').innerHTML = sumHTML;

    // ── Stacked bar chart ──
    var maxTotal = 0;
    vehicles.forEach(function(v){
        var tot = v.netPrice + v.totalFuel + v.totalTax + v.totalIns + v.totalMaint + v.totalOther;
        if(tot > maxTotal) maxTotal = tot;
    });

    var stackHTML = '';
    vehicles.forEach(function(v){
        var parts = [
            {val:v.netPrice, cls:'tg-ccc-c-purchase'},
            {val:v.totalFuel, cls:'tg-ccc-c-fuel'},
            {val:v.totalTax, cls:'tg-ccc-c-tax'},
            {val:v.totalIns, cls:'tg-ccc-c-insurance'},
            {val:v.totalMaint, cls:'tg-ccc-c-maint'},
            {val:v.totalOther, cls:'tg-ccc-c-other'}
        ];
        var sum = v.netPrice + v.totalFuel + v.totalTax + v.totalIns + v.totalMaint + v.totalOther;
        stackHTML += '<div class="tg-ccc-stacked-row">';
        stackHTML += '<span class="tg-ccc-stacked-label">'+esc(v.name)+'</span>';
        stackHTML += '<div class="tg-ccc-stacked-bar-wrap">';
        parts.forEach(function(p){
            var pct = maxTotal > 0 ? (p.val / maxTotal * 100) : 0;
            var label = pct > 6 ? fmt(Math.round(p.val)) : '';
            stackHTML += '<div class="tg-ccc-stacked-seg '+p.cls+'" style="width:'+pct.toFixed(1)+'%">'+label+'</div>';
        });
        stackHTML += '</div>';
        stackHTML += '<span class="tg-ccc-stacked-total">'+fmtMan(sum)+'</span>';
        stackHTML += '</div>';
    });
    document.getElementById('tgCccStacked').innerHTML = stackHTML;

    // ── Yearly cumulative chart ──
    var maxCum = 0;
    vehicles.forEach(function(v){
        v.yearlyCumulative.forEach(function(c){ if(c > maxCum) maxCum = c; });
    });

    var yearlyHTML = '';
    var labelsHTML = '';
    for(var y=0; y<years; y++){
        yearlyHTML += '<div class="tg-ccc-yearly-group">';
        vehicles.forEach(function(v){
            var val = v.yearlyCumulative[y];
            var hPct = maxCum > 0 ? (val / maxCum * 100) : 0;
            yearlyHTML += '<div class="tg-ccc-yearly-bar" data-cidx="'+v.idx+'" style="height:'+hPct.toFixed(1)+'%">';
            yearlyHTML += '<span class="tg-ccc-bar-tip">'+fmt(Math.round(val))+'</span>';
            yearlyHTML += '</div>';
        });
        yearlyHTML += '</div>';
        labelsHTML += '<span>'+(y+1)+'년</span>';
    }
    document.getElementById('tgCccYearly').innerHTML = yearlyHTML;
    document.getElementById('tgCccYearLabels').innerHTML = labelsHTML;

    // ── Conclusion ──
    var concHTML = '<h3>분석 결과</h3>';
    if(vehicles.length >= 2){
        // Sort by total cost
        var sorted = vehicles.slice().sort(function(a,b){ return a.totalCost - b.totalCost; });
        var cheapest = sorted[0];
        for(var si=1; si<sorted.length; si++){
            var diff = Math.round(sorted[si].totalCost - cheapest.totalCost);
            concHTML += '<div class="tg-ccc-conclusion-item"><strong>'+esc(cheapest.name)+'</strong>이(가) <strong>'+esc(sorted[si].name)+'</strong>보다 <strong>'+fmt(diff)+'만원</strong> 저렴합니다 ('+years+'년 기준)</div>';
        }

        // Break-even point between EV and ICE
        var evCar = null, iceCar = null;
        vehicles.forEach(function(v){
            if(v.type === 'electric') evCar = v;
            else if(!iceCar || v.type === 'gasoline') iceCar = v;
        });
        if(evCar && iceCar){
            // Recalculate year by year up to 10 years to find crossover
            var bep = findBreakEven(evCar, iceCar);
            if(bep > 0 && bep <= 10){
                concHTML += '<div class="tg-ccc-conclusion-item">손익분기점: <strong>'+esc(evCar.name)+'</strong>이(가) <strong>'+esc(iceCar.name)+'</strong>보다 저렴해지는 시점은 <strong>'+bep+'년차</strong>입니다</div>';
            } else if(bep <= 0){
                concHTML += '<div class="tg-ccc-conclusion-item"><strong>'+esc(evCar.name)+'</strong>이(가) 처음부터 <strong>'+esc(iceCar.name)+'</strong>보다 총비용이 저렴합니다</div>';
            } else {
                concHTML += '<div class="tg-ccc-conclusion-item"><strong>'+esc(evCar.name)+'</strong>이(가) 10년 내에 <strong>'+esc(iceCar.name)+'</strong>보다 저렴해지지 않습니다</div>';
            }
        }
    } else {
        var v = vehicles[0];
        concHTML += '<div class="tg-ccc-conclusion-item"><strong>'+esc(v.name)+'</strong>의 '+years+'년간 총 소유 비용은 <strong>'+fmtMan(Math.round(v.totalCost))+'</strong>입니다</div>';
        concHTML += '<div class="tg-ccc-conclusion-item">월 평균 유지비: <strong>'+fmtMan(Math.round(v.monthlyMaint))+'</strong></div>';
    }
    document.getElementById('tgCccConclusion').innerHTML = concHTML;

    // ── Monthly cards ──
    var monHTML = '';
    vehicles.forEach(function(v){
        monHTML += '<div class="tg-ccc-monthly-card">';
        monHTML += '<h5>'+esc(v.name)+'</h5>';
        monHTML += '<div class="tg-ccc-monthly-val">'+fmtMan(Math.round(v.monthlyMaint))+'</div>';
        monHTML += '<div class="tg-ccc-monthly-sub">월 평균 유지비 (연료+세금+보험+정비+기타)</div>';
        monHTML += '</div>';
    });
    document.getElementById('tgCccMonthly').innerHTML = monHTML;

    // Scroll to results
    results.scrollIntoView({behavior:'smooth', block:'start'});
}

function findBreakEven(evCar, iceCar){
    var evCum = evCar.netPrice;
    var iceCum = iceCar.netPrice;

    for(var y=1; y<=10; y++){
        var evTax = calcTax(evCar.type, evCar.cc, y);
        var iceTax = calcTax(iceCar.type, iceCar.cc, y);

        evCum += evCar.annualFuel + evTax + evCar.annualIns + evCar.annualMaint + evCar.annualOther;
        iceCum += iceCar.annualFuel + iceTax + iceCar.annualIns + iceCar.annualMaint + iceCar.annualOther;

        var evTotal = evCum - calcResidual(evCar.price, y);
        var iceTotal = iceCum - calcResidual(iceCar.price, y);

        if(evTotal <= iceTotal) return y;
    }
    return 11;
}

function costRow(label, val){
    return '<tr>'+costRowInner(label, val)+'</tr>';
}
function costRowInner(label, val, prefix){
    prefix = prefix || '';
    return '<td>'+label+'</td><td>'+prefix+fmtMan(Math.round(val))+'</td>';
}

function esc(s){
    var d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

/* ── Event bindings ── */
function init(){
    buildPanels();

    // Year slider
    var slider = document.getElementById('tgCccYears');
    var sliderVal = document.getElementById('tgCccYearsVal');
    slider.addEventListener('input', function(){ sliderVal.textContent = this.value+'년'; });

    // Presets
    document.getElementById('tgCccPresets').addEventListener('click', function(e){
        var btn = e.target.closest('.tg-ccc-preset-btn');
        if(btn) applyPreset(btn.dataset.preset);
    });

    // Calculate button
    document.getElementById('tgCccCalcBtn').addEventListener('click', calculate);

    // Reset button
    document.getElementById('tgCccResetBtn').addEventListener('click', function(){
        nextPresetSlot = 0;
        buildPanels();
        document.getElementById('tgCccResults').style.display = 'none';
        document.getElementById('tgCccYears').value = 5;
        document.getElementById('tgCccYearsVal').textContent = '5년';
    });
}

if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

})();
</script>
<?php
}
