<?php
/**
 * Plugin Name: Thisgun Compound Investment Simulator (적립식 투자 복리 시뮬레이터)
 * Description: 적립식 투자 복리 계산기 - 시나리오 비교, 배당 재투자, 세금 계산 (shortcode: [nalkkul_compound_invest])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode Registration
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_compound_invest', 'nalkkul_ci_render' );

function nalkkul_ci_render() {
    ob_start();
    nalkkul_ci_styles();
    nalkkul_ci_html();
    nalkkul_ci_scripts();
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  CSS Styles
 * ────────────────────────────────────────────── */
function nalkkul_ci_styles() {
?>
<style>
/* ── Reset & Container ── */
.tg-ci-wrap{max-width:1100px;margin:0 auto;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Noto Sans KR',sans-serif;color:#1e293b;line-height:1.6;-webkit-font-smoothing:antialiased}
.tg-ci-wrap *,.tg-ci-wrap *::before,.tg-ci-wrap *::after{box-sizing:border-box}

/* ── Dark Mode ── */
body.dark-mode .tg-ci-wrap{color:#e2e8f0}
body.dark-mode .tg-ci-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ci-input-group label{color:#cbd5e1}
body.dark-mode .tg-ci-input{background:#0f172a;color:#e2e8f0;border-color:#475569}
body.dark-mode .tg-ci-input:focus{border-color:#60a5fa;box-shadow:0 0 0 3px rgba(96,165,250,.2)}
body.dark-mode .tg-ci-select{background:#0f172a;color:#e2e8f0;border-color:#475569}
body.dark-mode .tg-ci-result-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ci-table th{background:#334155;color:#e2e8f0;border-color:#475569}
body.dark-mode .tg-ci-table td{border-color:#334155;color:#cbd5e1}
body.dark-mode .tg-ci-table tr:nth-child(even) td{background:#0f172a}
body.dark-mode .tg-ci-table tr:hover td{background:#334155}
body.dark-mode .tg-ci-seo-section{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ci-seo-section h3{color:#e2e8f0}
body.dark-mode .tg-ci-faq-q{background:#0f172a;color:#e2e8f0;border-color:#475569}
body.dark-mode .tg-ci-faq-a{background:#0f172a;border-color:#475569;color:#cbd5e1}
body.dark-mode .tg-ci-tip-box{background:#1e3a5f;border-color:#2563eb}
body.dark-mode .tg-ci-tip-box h4{color:#60a5fa}
body.dark-mode .tg-ci-scenario-tab{background:#334155;color:#cbd5e1;border-color:#475569}
body.dark-mode .tg-ci-scenario-tab.active{background:#2563eb;color:#fff;border-color:#2563eb}
body.dark-mode .tg-ci-header{background:linear-gradient(135deg,#1e3a5f 0%,#0f172a 100%)}
body.dark-mode .tg-ci-toggle-label{color:#cbd5e1}
body.dark-mode .tg-ci-bar-label{color:#cbd5e1}
body.dark-mode .tg-ci-rule72{background:#1e3a5f;border-color:#2563eb}
body.dark-mode .tg-ci-compare-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-ci-compare-card h4{color:#e2e8f0}

/* ── Header ── */
.tg-ci-header{background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 50%,#1e40af 100%);color:#fff;padding:32px;border-radius:16px;margin-bottom:24px;text-align:center;position:relative;overflow:hidden}
.tg-ci-header::before{content:'';position:absolute;top:-50%;right:-50%;width:100%;height:200%;background:radial-gradient(circle,rgba(255,255,255,.08) 0%,transparent 60%);pointer-events:none}
.tg-ci-header h2{margin:0 0 8px;font-size:28px;font-weight:800;letter-spacing:-.5px}
.tg-ci-header p{margin:0;opacity:.9;font-size:15px}

/* ── Cards ── */
.tg-ci-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:20px;transition:box-shadow .2s}
.tg-ci-card:hover{box-shadow:0 4px 12px rgba(0,0,0,.06)}
.tg-ci-card h3{margin:0 0 20px;font-size:18px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px}
body.dark-mode .tg-ci-card h3{color:#e2e8f0}

/* ── Input Groups ── */
.tg-ci-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.tg-ci-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.tg-ci-input-group{margin-bottom:16px}
.tg-ci-input-group label{display:block;font-size:13px;font-weight:600;color:#64748b;margin-bottom:6px}
.tg-ci-input-group .tg-ci-label-row{display:flex;justify-content:space-between;align-items:center}
.tg-ci-input-group .tg-ci-slider-val{font-size:16px;font-weight:700;color:#2563eb;min-width:60px;text-align:right}
body.dark-mode .tg-ci-input-group .tg-ci-slider-val{color:#60a5fa}
.tg-ci-input{width:100%;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:15px;transition:border-color .2s,box-shadow .2s;outline:none;background:#fff}
.tg-ci-input:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.tg-ci-input-suffix{position:relative}
.tg-ci-input-suffix .tg-ci-input{padding-right:50px}
.tg-ci-input-suffix::after{content:attr(data-suffix);position:absolute;right:14px;top:50%;transform:translateY(-50%);font-size:13px;color:#94a3b8;font-weight:600;pointer-events:none}
.tg-ci-select{width:100%;padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:15px;background:#fff;cursor:pointer;outline:none}
.tg-ci-select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.12)}

/* ── Sliders ── */
.tg-ci-slider{-webkit-appearance:none;appearance:none;width:100%;height:6px;border-radius:3px;background:#e2e8f0;outline:none;margin-top:4px;cursor:pointer}
.tg-ci-slider::-webkit-slider-thumb{-webkit-appearance:none;appearance:none;width:22px;height:22px;border-radius:50%;background:#2563eb;cursor:pointer;box-shadow:0 2px 6px rgba(37,99,235,.3);transition:transform .15s}
.tg-ci-slider::-webkit-slider-thumb:hover{transform:scale(1.15)}
.tg-ci-slider::-moz-range-thumb{width:22px;height:22px;border-radius:50%;background:#2563eb;cursor:pointer;border:none;box-shadow:0 2px 6px rgba(37,99,235,.3)}
body.dark-mode .tg-ci-slider{background:#475569}

/* ── Toggle Switch ── */
.tg-ci-toggle{display:flex;align-items:center;gap:10px;margin-top:4px}
.tg-ci-toggle input[type=checkbox]{display:none}
.tg-ci-toggle-switch{width:48px;height:26px;background:#cbd5e1;border-radius:13px;position:relative;cursor:pointer;transition:background .2s}
.tg-ci-toggle-switch::after{content:'';position:absolute;top:3px;left:3px;width:20px;height:20px;background:#fff;border-radius:50%;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.15)}
.tg-ci-toggle input:checked+.tg-ci-toggle-switch{background:#2563eb}
.tg-ci-toggle input:checked+.tg-ci-toggle-switch::after{transform:translateX(22px)}
.tg-ci-toggle-label{font-size:14px;color:#475569;font-weight:500}

/* ── Scenario Tabs ── */
.tg-ci-scenario-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
.tg-ci-scenario-tab{padding:10px 20px;border:2px solid #e2e8f0;border-radius:8px;background:#f8fafc;cursor:pointer;font-size:14px;font-weight:600;transition:all .2s;color:#64748b}
.tg-ci-scenario-tab.active{background:#2563eb;color:#fff;border-color:#2563eb}
.tg-ci-scenario-tab:hover:not(.active){background:#e2e8f0;color:#1e293b}
.tg-ci-scenario-panel{display:none}
.tg-ci-scenario-panel.active{display:block}

/* ── Calculate Button ── */
.tg-ci-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:14px 32px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer;transition:all .2s;width:100%;margin-top:8px}
.tg-ci-btn:hover{background:linear-gradient(135deg,#1d4ed8,#1e40af);transform:translateY(-1px);box-shadow:0 4px 12px rgba(37,99,235,.3)}
.tg-ci-btn:active{transform:translateY(0)}

/* ── Results ── */
.tg-ci-results{display:none}
.tg-ci-results.show{display:block;animation:tgCiFadeIn .4s ease}
@keyframes tgCiFadeIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}

.tg-ci-result-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:20px;text-align:center}
.tg-ci-result-card h3{margin:0 0 6px;font-size:15px;color:#64748b;font-weight:600}
body.dark-mode .tg-ci-result-card h3{color:#94a3b8}
.tg-ci-big-num{font-size:42px;font-weight:800;color:#2563eb;margin:8px 0;letter-spacing:-1px;font-variant-numeric:tabular-nums}
body.dark-mode .tg-ci-big-num{color:#60a5fa}
.tg-ci-sub-info{font-size:14px;color:#64748b;margin-top:4px}
body.dark-mode .tg-ci-sub-info{color:#94a3b8}
.tg-ci-profit-up{color:#16a34a}
.tg-ci-profit-down{color:#dc2626}
.tg-ci-result-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}

/* ── Donut Chart (CSS) ── */
.tg-ci-donut-wrap{display:flex;align-items:center;justify-content:center;gap:32px;flex-wrap:wrap;padding:20px 0}
.tg-ci-donut{width:180px;height:180px;border-radius:50%;position:relative;display:flex;align-items:center;justify-content:center}
.tg-ci-donut-inner{width:110px;height:110px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;z-index:1}
body.dark-mode .tg-ci-donut-inner{background:#1e293b}
.tg-ci-donut-pct{font-size:28px;font-weight:800;color:#2563eb}
body.dark-mode .tg-ci-donut-pct{color:#60a5fa}
.tg-ci-donut-label{font-size:11px;color:#94a3b8;margin-top:2px}
.tg-ci-donut-legend{display:flex;flex-direction:column;gap:10px}
.tg-ci-legend-item{display:flex;align-items:center;gap:8px;font-size:14px}
.tg-ci-legend-dot{width:12px;height:12px;border-radius:3px;flex-shrink:0}

/* ── Bar Chart (CSS) ── */
.tg-ci-bar-chart{padding:20px 0}
.tg-ci-bar-row{display:flex;align-items:center;gap:10px;margin-bottom:6px}
.tg-ci-bar-label{font-size:12px;min-width:40px;text-align:right;color:#64748b;flex-shrink:0}
.tg-ci-bar-track{flex:1;height:28px;background:#f1f5f9;border-radius:6px;overflow:hidden;position:relative;display:flex}
body.dark-mode .tg-ci-bar-track{background:#334155}
.tg-ci-bar-principal{height:100%;background:#93c5fd;transition:width .6s ease;border-radius:6px 0 0 6px}
.tg-ci-bar-profit{height:100%;background:#2563eb;transition:width .6s ease}
.tg-ci-bar-value{position:absolute;right:8px;top:50%;transform:translateY(-50%);font-size:11px;font-weight:600;color:#1e293b;white-space:nowrap}
body.dark-mode .tg-ci-bar-value{color:#e2e8f0}

/* ── Table ── */
.tg-ci-table-wrap{overflow-x:auto;margin-top:8px;border-radius:8px;border:1px solid #e2e8f0}
body.dark-mode .tg-ci-table-wrap{border-color:#334155}
.tg-ci-table{width:100%;border-collapse:collapse;font-size:13px}
.tg-ci-table th{background:#f8fafc;padding:10px 12px;text-align:right;font-weight:600;color:#475569;border-bottom:2px solid #e2e8f0;white-space:nowrap}
.tg-ci-table th:first-child{text-align:center}
.tg-ci-table td{padding:9px 12px;text-align:right;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.tg-ci-table td:first-child{text-align:center;font-weight:600;color:#2563eb}
body.dark-mode .tg-ci-table td:first-child{color:#60a5fa}
.tg-ci-table tr:nth-child(even) td{background:#fafbfc}
.tg-ci-table tr:hover td{background:#eff6ff}

/* ── Compare Cards ── */
.tg-ci-compare-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
.tg-ci-compare-card{background:#fff;border:2px solid #e2e8f0;border-radius:12px;padding:20px;text-align:center;transition:border-color .2s}
.tg-ci-compare-card.best{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
.tg-ci-compare-card h4{margin:0 0 12px;font-size:15px;font-weight:700;color:#1e293b}
.tg-ci-compare-card .tg-ci-big-num{font-size:28px}
.tg-ci-compare-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;background:#dbeafe;color:#2563eb;margin-top:8px}
body.dark-mode .tg-ci-compare-badge{background:#1e3a5f;color:#60a5fa}

/* ── Rule of 72 ── */
.tg-ci-rule72{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:16px 20px;margin:16px 0;display:flex;align-items:center;gap:12px;font-size:14px}
.tg-ci-rule72-icon{font-size:28px;flex-shrink:0}
.tg-ci-rule72 strong{color:#2563eb}
body.dark-mode .tg-ci-rule72 strong{color:#60a5fa}

/* ── Tip Box ── */
.tg-ci-tip-box{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:20px;margin-bottom:20px}
.tg-ci-tip-box h4{margin:0 0 12px;font-size:16px;font-weight:700;color:#2563eb}
.tg-ci-tip-list{list-style:none;padding:0;margin:0}
.tg-ci-tip-list li{padding:8px 0;border-bottom:1px solid rgba(37,99,235,.1);font-size:14px;display:flex;align-items:flex-start;gap:8px;line-height:1.5}
.tg-ci-tip-list li:last-child{border-bottom:none}
.tg-ci-tip-icon{flex-shrink:0;width:20px;text-align:center}

/* ── SEO Section ── */
.tg-ci-seo-section{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:28px;margin-top:32px}
.tg-ci-seo-section h3{font-size:20px;font-weight:700;margin:0 0 16px;color:#1e293b}
.tg-ci-seo-section p{font-size:15px;color:#475569;margin:0 0 14px;line-height:1.7}
body.dark-mode .tg-ci-seo-section p{color:#94a3b8}

/* ── FAQ ── */
.tg-ci-faq{margin-top:20px}
.tg-ci-faq-item{margin-bottom:8px}
.tg-ci-faq-q{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:15px;font-weight:600;color:#1e293b;transition:background .2s}
.tg-ci-faq-q:hover{background:#eff6ff}
.tg-ci-faq-q .tg-ci-faq-arrow{transition:transform .2s;font-size:12px;color:#94a3b8}
.tg-ci-faq-q.open .tg-ci-faq-arrow{transform:rotate(180deg)}
.tg-ci-faq-a{display:none;padding:14px 18px;background:#fff;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 8px 8px;font-size:14px;color:#475569;line-height:1.7}
.tg-ci-faq-a.open{display:block}

/* ── Responsive ── */
@media(max-width:768px){
    .tg-ci-header{padding:24px 16px}
    .tg-ci-header h2{font-size:22px}
    .tg-ci-card{padding:18px}
    .tg-ci-grid,.tg-ci-grid-3{grid-template-columns:1fr}
    .tg-ci-result-grid{grid-template-columns:1fr}
    .tg-ci-compare-grid{grid-template-columns:1fr}
    .tg-ci-big-num{font-size:32px}
    .tg-ci-donut-wrap{flex-direction:column;gap:16px}
    .tg-ci-scenario-tabs{gap:4px}
    .tg-ci-scenario-tab{padding:8px 14px;font-size:13px}
    .tg-ci-bar-label{min-width:30px;font-size:11px}
}
@media(max-width:480px){
    .tg-ci-header h2{font-size:19px}
    .tg-ci-big-num{font-size:26px}
    .tg-ci-compare-card .tg-ci-big-num{font-size:22px}
    .tg-ci-donut{width:150px;height:150px}
    .tg-ci-donut-inner{width:90px;height:90px}
    .tg-ci-donut-pct{font-size:22px}
}
</style>
<?php
}

/* ──────────────────────────────────────────────
 *  HTML Template
 * ────────────────────────────────────────────── */
function nalkkul_ci_html() {
?>
<div class="tg-ci-wrap" id="tgCiApp">

    <!-- Header -->
    <div class="tg-ci-header">
        <h2>적립식 투자 복리 시뮬레이터</h2>
        <p>매달 꾸준히 투자하면 복리의 마법이 일어납니다. 시나리오별 비교로 최적의 투자 전략을 찾아보세요.</p>
    </div>

    <!-- Input Card -->
    <div class="tg-ci-card">
        <h3>&#128200; 투자 조건 설정</h3>

        <div class="tg-ci-grid">
            <div class="tg-ci-input-group">
                <label for="tgCiInitial">초기 투자금</label>
                <div class="tg-ci-input-suffix" data-suffix="만원">
                    <input type="number" id="tgCiInitial" class="tg-ci-input" value="1000" min="0" max="1000000" step="100">
                </div>
            </div>
            <div class="tg-ci-input-group">
                <label for="tgCiMonthly">월 적립금</label>
                <div class="tg-ci-input-suffix" data-suffix="만원">
                    <input type="number" id="tgCiMonthly" class="tg-ci-input" value="50" min="0" max="10000" step="10">
                </div>
            </div>
        </div>

        <div class="tg-ci-grid">
            <div class="tg-ci-input-group">
                <div class="tg-ci-label-row">
                    <label for="tgCiRate">연 예상 수익률</label>
                    <span class="tg-ci-slider-val" id="tgCiRateVal">8%</span>
                </div>
                <input type="range" id="tgCiRate" class="tg-ci-slider" min="0" max="30" step="0.5" value="8">
            </div>
            <div class="tg-ci-input-group">
                <div class="tg-ci-label-row">
                    <label for="tgCiYears">투자 기간</label>
                    <span class="tg-ci-slider-val" id="tgCiYearsVal">20년</span>
                </div>
                <input type="range" id="tgCiYears" class="tg-ci-slider" min="1" max="40" step="1" value="20">
            </div>
        </div>

        <div class="tg-ci-grid">
            <div class="tg-ci-input-group">
                <div class="tg-ci-label-row">
                    <label for="tgCiDivRate">배당 수익률</label>
                    <span class="tg-ci-slider-val" id="tgCiDivRateVal">0%</span>
                </div>
                <input type="range" id="tgCiDivRate" class="tg-ci-slider" min="0" max="10" step="0.5" value="0">
            </div>
            <div class="tg-ci-input-group">
                <label>배당 재투자</label>
                <div class="tg-ci-toggle">
                    <input type="checkbox" id="tgCiDivReinvest" checked>
                    <label class="tg-ci-toggle-switch" for="tgCiDivReinvest"></label>
                    <span class="tg-ci-toggle-label" id="tgCiDivReinvestLabel">재투자 ON</span>
                </div>
            </div>
        </div>

        <div class="tg-ci-input-group">
            <label for="tgCiTax">세금 적용</label>
            <select id="tgCiTax" class="tg-ci-select">
                <option value="0.154">일반과세 (이자/배당소득세 15.4%)</option>
                <option value="0">비과세 (ISA/연금저축)</option>
                <option value="0.22">해외주식 양도세 (22%)</option>
            </select>
        </div>

        <button class="tg-ci-btn" id="tgCiCalcBtn" type="button">&#128640; 시뮬레이션 실행</button>
    </div>

    <!-- Comparison Mode -->
    <div class="tg-ci-card">
        <h3>&#128202; 시나리오 비교 모드</h3>
        <p style="font-size:14px;color:#64748b;margin:-12px 0 16px">동일한 투자 조건에서 수익률만 다른 3가지 시나리오를 비교합니다.</p>

        <div class="tg-ci-toggle" style="margin-bottom:16px">
            <input type="checkbox" id="tgCiCompareToggle">
            <label class="tg-ci-toggle-switch" for="tgCiCompareToggle"></label>
            <span class="tg-ci-toggle-label">비교 모드 활성화</span>
        </div>

        <div id="tgCiCompareSettings" style="display:none">
            <div class="tg-ci-grid-3">
                <div class="tg-ci-input-group">
                    <label>&#127970; 시나리오 A: 예금</label>
                    <div class="tg-ci-input-suffix" data-suffix="%">
                        <input type="number" id="tgCiCompA" class="tg-ci-input" value="3.5" min="0" max="30" step="0.1" readonly>
                    </div>
                    <span style="font-size:12px;color:#94a3b8">정기예금 고정금리</span>
                </div>
                <div class="tg-ci-input-group">
                    <label>&#128200; 시나리오 B: ETF 적립</label>
                    <div class="tg-ci-input-suffix" data-suffix="%">
                        <input type="number" id="tgCiCompB" class="tg-ci-input" value="8" min="0" max="30" step="0.1">
                    </div>
                    <span style="font-size:12px;color:#94a3b8">사용자 입력 수익률</span>
                </div>
                <div class="tg-ci-input-group">
                    <label>&#9881;&#65039; 시나리오 C: 자유 설정</label>
                    <div class="tg-ci-input-suffix" data-suffix="%">
                        <input type="number" id="tgCiCompC" class="tg-ci-input" value="12" min="0" max="30" step="0.1">
                    </div>
                    <span style="font-size:12px;color:#94a3b8">자유 수익률 입력</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Area -->
    <div class="tg-ci-results" id="tgCiResults">

        <!-- Single Result -->
        <div id="tgCiSingleResult">
            <div class="tg-ci-result-grid">
                <div class="tg-ci-result-card">
                    <h3>최종 자산</h3>
                    <div class="tg-ci-big-num" id="tgCiTotalAsset">0원</div>
                    <div class="tg-ci-sub-info" id="tgCiTotalAssetSub"></div>
                </div>
                <div class="tg-ci-result-card">
                    <h3>투자 원금 합계</h3>
                    <div class="tg-ci-big-num" id="tgCiTotalPrincipal" style="color:#64748b;font-size:32px">0원</div>
                    <div class="tg-ci-sub-info" id="tgCiTotalPrincipalSub"></div>
                </div>
                <div class="tg-ci-result-card">
                    <h3>총 수익금</h3>
                    <div class="tg-ci-big-num tg-ci-profit-up" id="tgCiTotalProfit" style="font-size:32px">0원</div>
                    <div class="tg-ci-sub-info" id="tgCiTotalProfitSub"></div>
                </div>
            </div>

            <!-- After Tax -->
            <div class="tg-ci-result-card">
                <h3>세후 실질 수익</h3>
                <div class="tg-ci-big-num" id="tgCiAfterTax" style="font-size:32px;color:#059669">0원</div>
                <div class="tg-ci-sub-info" id="tgCiAfterTaxSub"></div>
            </div>

            <!-- Rule of 72 -->
            <div class="tg-ci-rule72" id="tgCiRule72">
                <span class="tg-ci-rule72-icon">&#9200;</span>
                <div id="tgCiRule72Text">72의 법칙에 의하면, 연 8% 수익률일 때 자산이 2배가 되기까지 약 9년이 소요됩니다.</div>
            </div>

            <!-- Donut Chart -->
            <div class="tg-ci-card">
                <h3>&#127856; 원금 vs 수익 비율</h3>
                <div class="tg-ci-donut-wrap" id="tgCiDonut"></div>
            </div>

            <!-- Bar Chart -->
            <div class="tg-ci-card">
                <h3>&#128200; 연도별 자산 성장</h3>
                <div class="tg-ci-bar-chart" id="tgCiBarChart"></div>
            </div>

            <!-- Detail Table -->
            <div class="tg-ci-card">
                <h3>&#128203; 연도별 상세</h3>
                <div class="tg-ci-table-wrap">
                    <table class="tg-ci-table" id="tgCiTable">
                        <thead>
                            <tr>
                                <th>연차</th>
                                <th>투자원금 누계</th>
                                <th>수익금</th>
                                <th>총 자산</th>
                                <th>수익률</th>
                            </tr>
                        </thead>
                        <tbody id="tgCiTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Compare Result -->
        <div id="tgCiCompareResult" style="display:none">
            <div class="tg-ci-compare-grid" id="tgCiCompareGrid"></div>

            <!-- Compare Bar Chart -->
            <div class="tg-ci-card">
                <h3>&#128202; 시나리오 비교 - 연도별 자산 성장</h3>
                <div id="tgCiCompareBarChart"></div>
            </div>

            <!-- Compare Table -->
            <div class="tg-ci-card">
                <h3>&#128203; 시나리오 비교 상세 테이블</h3>
                <div class="tg-ci-table-wrap">
                    <table class="tg-ci-table" id="tgCiCompareTable">
                        <thead id="tgCiCompareTableHead"></thead>
                        <tbody id="tgCiCompareTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Tax Tips -->
    <div class="tg-ci-tip-box">
        <h4>&#128161; 절세 팁 - 세금을 줄여 실질 수익을 높이세요</h4>
        <ul class="tg-ci-tip-list">
            <li><span class="tg-ci-tip-icon">&#128176;</span><div><strong>ISA 계좌 활용</strong> - 일반형 비과세 한도 200만원, 서민형 400만원. 한도 초과분은 9.9% 분리과세로 일반과세(15.4%)보다 유리합니다.</div></li>
            <li><span class="tg-ci-tip-icon">&#128179;</span><div><strong>연금저축 세액공제</strong> - 연간 최대 600만원(IRP 합산 900만원) 납입 시 최대 148.5만원 세액공제. 55세 이후 연금 수령 시 3.3~5.5% 저율과세.</div></li>
            <li><span class="tg-ci-tip-icon">&#127758;</span><div><strong>해외주식 250만원 기본공제</strong> - 해외주식 양도차익 연 250만원까지 비과세. 부부 각각 적용 가능하므로 가족 계좌를 활용하면 공제 한도를 늘릴 수 있습니다.</div></li>
            <li><span class="tg-ci-tip-icon">&#128197;</span><div><strong>손익통산 활용</strong> - 같은 해 실현한 해외주식 이익과 손실을 합산하여 세금을 줄일 수 있습니다. 연말 전 손실 종목 정리를 고려하세요.</div></li>
        </ul>
    </div>

    <!-- SEO Content -->
    <div class="tg-ci-seo-section">
        <h3>복리의 힘 - 시간이 만들어내는 기적</h3>
        <p>아인슈타인이 "복리는 세계 8번째 불가사의"라고 했다는 이야기는 출처가 불분명하지만, 복리의 위력 자체는 수학적으로 명확합니다. 매달 50만원을 연 8% 수익률로 20년간 투자하면, 투자 원금 1억 2,000만원이 약 2억 9,000만원으로 불어납니다. 수익의 절반 이상이 후반 10년에 집중되는데, 이것이 바로 '복리의 눈덩이 효과'입니다.</p>

        <h3>적립식 투자(DCA)의 장점</h3>
        <p>적립식 투자, 즉 Dollar Cost Averaging(DCA)은 매월 일정 금액을 투자하는 전략입니다. 시장이 하락할 때는 더 많은 수량을, 상승할 때는 더 적은 수량을 매수하게 되어 자연스럽게 평균 매입 단가가 낮아지는 효과가 있습니다. 시장 타이밍을 맞추려는 스트레스 없이 꾸준히 자산을 쌓아갈 수 있어, 투자 초보자부터 전문가까지 널리 활용하는 방법입니다.</p>

        <h3>72의 법칙이란?</h3>
        <p>72의 법칙은 복리 투자 시 원금이 2배가 되는 기간을 간편하게 계산하는 방법입니다. 72를 연수익률로 나누면 원금이 2배가 되는 대략적인 기간(년)을 알 수 있습니다. 예를 들어 연 8% 수익률이면 72 / 8 = 9년, 연 12%면 72 / 12 = 6년이 소요됩니다. 반대로 목표 기간이 있다면 72를 기간으로 나누어 필요한 수익률을 역산할 수도 있습니다.</p>

        <!-- FAQ -->
        <div class="tg-ci-faq">
            <h3>자주 묻는 질문 (FAQ)</h3>

            <div class="tg-ci-faq-item">
                <div class="tg-ci-faq-q" onclick="this.classList.toggle('open');this.nextElementSibling.classList.toggle('open')">
                    <span>적립식 투자와 거치식 투자, 어떤 게 유리한가요?</span>
                    <span class="tg-ci-faq-arrow">&#9660;</span>
                </div>
                <div class="tg-ci-faq-a">
                    거치식 투자는 목돈을 한 번에 투자하는 방식으로, 장기적으로 우상향하는 시장에서는 거치식이 수학적으로 유리합니다. 하지만 대부분의 사람은 목돈이 없으므로 매달 적립하는 것이 현실적입니다. 또한 적립식은 시장 하락 시 저가 매수 효과가 있어 심리적 안정감이 큽니다. 목돈이 있다면 거치식+적립식 병행이 가장 효과적입니다.
                </div>
            </div>

            <div class="tg-ci-faq-item">
                <div class="tg-ci-faq-q" onclick="this.classList.toggle('open');this.nextElementSibling.classList.toggle('open')">
                    <span>연 8% 수익률이 현실적인가요?</span>
                    <span class="tg-ci-faq-arrow">&#9660;</span>
                </div>
                <div class="tg-ci-faq-a">
                    미국 S&P 500 지수의 역사적 연평균 수익률은 약 10~11%(인플레이션 제외)입니다. 인플레이션을 감안한 실질 수익률은 약 7~8% 수준입니다. 글로벌 분산 투자 ETF(예: VT)의 경우 약 7~9% 정도를 기대할 수 있으나, 과거 수익률이 미래를 보장하지는 않습니다. 보수적으로 5~7%, 낙관적으로 8~12%로 시뮬레이션해보는 것을 권장합니다.
                </div>
            </div>

            <div class="tg-ci-faq-item">
                <div class="tg-ci-faq-q" onclick="this.classList.toggle('open');this.nextElementSibling.classList.toggle('open')">
                    <span>배당 재투자는 왜 중요한가요?</span>
                    <span class="tg-ci-faq-arrow">&#9660;</span>
                </div>
                <div class="tg-ci-faq-a">
                    배당금을 재투자하면 복리 효과가 극대화됩니다. S&P 500의 장기 수익률 중 약 40%는 배당 재투자에서 발생했다는 연구 결과가 있습니다. 배당금을 생활비로 쓰는 대신 다시 투자하면, 보유 주식 수가 늘어나고 그에 따라 다음 배당금도 증가하는 선순환이 만들어집니다. 자산 형성기에는 배당 재투자를 적극 활용하세요.
                </div>
            </div>

            <div class="tg-ci-faq-item">
                <div class="tg-ci-faq-q" onclick="this.classList.toggle('open');this.nextElementSibling.classList.toggle('open')">
                    <span>ISA 계좌와 연금저축, 뭘 먼저 채워야 하나요?</span>
                    <span class="tg-ci-faq-arrow">&#9660;</span>
                </div>
                <div class="tg-ci-faq-a">
                    일반적으로 연금저축을 먼저 채우는 것이 유리합니다. 세액공제 혜택이 즉각적이기 때문입니다. 연금저축 600만원을 채운 후 여유가 있다면 ISA 계좌를 활용하세요. ISA는 3년 의무 보유 후 비과세/분리과세 혜택을 받을 수 있고, 만기 해지 시 연금 계좌로 이전하면 추가 세액공제도 받을 수 있습니다.
                </div>
            </div>
        </div>
    </div>

</div>
<?php
}

/* ──────────────────────────────────────────────
 *  JavaScript
 * ────────────────────────────────────────────── */
function nalkkul_ci_scripts() {
?>
<script>
(function(){
'use strict';

/* ── DOM References ── */
var $=function(s){return document.getElementById(s)};
var elInitial=$('tgCiInitial'),elMonthly=$('tgCiMonthly'),elRate=$('tgCiRate'),elYears=$('tgCiYears');
var elDivRate=$('tgCiDivRate'),elDivReinvest=$('tgCiDivReinvest'),elTax=$('tgCiTax');
var elCompareToggle=$('tgCiCompareToggle'),elCompSettings=$('tgCiCompareSettings');
var elCompA=$('tgCiCompA'),elCompB=$('tgCiCompB'),elCompC=$('tgCiCompC');
var elResults=$('tgCiResults'),elSingleResult=$('tgCiSingleResult'),elCompareResult=$('tgCiCompareResult');

/* ── Formatters ── */
function fmtNum(n){
    if(n>=100000000)return (n/100000000).toFixed(1).replace(/\.0$/,'')+'억';
    if(n>=10000)return (n/10000).toFixed(0)+'만';
    return n.toLocaleString('ko-KR');
}
function fmtWon(n){
    if(Math.abs(n)>=100000000){
        var eok=n/100000000;
        return eok.toFixed(1).replace(/\.0$/,'')+'억원';
    }
    if(Math.abs(n)>=10000){
        return (n/10000).toFixed(0)+'만원';
    }
    return Math.round(n).toLocaleString('ko-KR')+'원';
}
function fmtWonFull(n){
    var result='';
    var abs=Math.abs(n);
    if(abs>=100000000){
        var eok=Math.floor(abs/100000000);
        var man=Math.floor((abs%100000000)/10000);
        result=eok.toLocaleString('ko-KR')+'억';
        if(man>0)result+=' '+man.toLocaleString('ko-KR')+'만';
        result+='원';
    }else if(abs>=10000){
        result=Math.floor(abs/10000).toLocaleString('ko-KR')+'만원';
    }else{
        result=Math.round(abs).toLocaleString('ko-KR')+'원';
    }
    return n<0?'-'+result:result;
}
function fmtPct(n){return n.toFixed(1)+'%'}

/* ── Slider Real-time ── */
elRate.addEventListener('input',function(){$('tgCiRateVal').textContent=this.value+'%';autoCalc()});
elYears.addEventListener('input',function(){$('tgCiYearsVal').textContent=this.value+'년';autoCalc()});
elDivRate.addEventListener('input',function(){$('tgCiDivRateVal').textContent=this.value+'%';autoCalc()});
elDivReinvest.addEventListener('change',function(){
    $('tgCiDivReinvestLabel').textContent=this.checked?'재투자 ON':'재투자 OFF';
    autoCalc();
});
elInitial.addEventListener('input',autoCalc);
elMonthly.addEventListener('input',autoCalc);
elTax.addEventListener('change',autoCalc);

/* ── Compare Toggle ── */
elCompareToggle.addEventListener('change',function(){
    elCompSettings.style.display=this.checked?'block':'none';
    autoCalc();
});
elCompA.addEventListener('input',autoCalc);
elCompB.addEventListener('input',autoCalc);
elCompC.addEventListener('input',autoCalc);

/* ── Button ── */
$('tgCiCalcBtn').addEventListener('click',function(){runCalc(true)});

/* ── Auto Calculate ── */
var autoTimer=null;
function autoCalc(){
    clearTimeout(autoTimer);
    autoTimer=setTimeout(function(){runCalc(false)},150);
}

/* ── Core Calculation ── */
function calcCompound(pv,pmt,rateAnnual,years,divRate,divReinvest,taxRate){
    // pv, pmt in 만원 -> convert to 원 for internal calc, but keep in 만원
    var monthlyRate=rateAnnual/100/12;
    var totalMonths=years*12;
    var yearlyData=[];
    var balance=pv; // in 만원
    var totalInvested=pv;

    for(var y=1;y<=years;y++){
        // 12 months of compounding
        for(var m=0;m<12;m++){
            balance=balance*(1+monthlyRate)+pmt;
            totalInvested+=pmt;
        }

        // Dividend at year-end
        if(divRate>0){
            var dividend=balance*(divRate/100);
            if(divReinvest){
                balance+=dividend;
            }
            // if not reinvested, dividend is just income (not added)
        }

        var profit=balance-totalInvested;
        var profitRate=totalInvested>0?(profit/totalInvested*100):0;

        yearlyData.push({
            year:y,
            principal:totalInvested,
            profit:profit,
            total:balance,
            rate:profitRate
        });
    }

    // Tax calculation on total profit
    var finalProfit=balance-( pv + pmt*12*years );
    var taxAmount=finalProfit>0?finalProfit*taxRate:0;
    // For overseas stocks, 250만원 basic deduction
    if(taxRate===0.22&&finalProfit>250){
        taxAmount=(finalProfit-250)*taxRate;
        if(taxAmount<0)taxAmount=0;
    }
    var afterTaxTotal=balance-taxAmount;
    var afterTaxProfit=afterTaxTotal-(pv+pmt*12*years);

    return {
        yearlyData:yearlyData,
        totalAsset:balance,
        totalPrincipal:pv+pmt*12*years,
        totalProfit:finalProfit,
        taxAmount:taxAmount,
        afterTaxTotal:afterTaxTotal,
        afterTaxProfit:afterTaxProfit,
        rate:rateAnnual
    };
}

/* ── Run Calculation ── */
function runCalc(scrollToResult){
    var pv=parseFloat(elInitial.value)||0;
    var pmt=parseFloat(elMonthly.value)||0;
    var rate=parseFloat(elRate.value)||0;
    var years=parseInt(elYears.value)||1;
    var divRate=parseFloat(elDivRate.value)||0;
    var divReinvest=elDivReinvest.checked;
    var taxRate=parseFloat(elTax.value);
    var compareMode=elCompareToggle.checked;

    if(pv<=0&&pmt<=0)return;

    elResults.classList.add('show');

    if(compareMode){
        elSingleResult.style.display='none';
        elCompareResult.style.display='block';
        var rateA=parseFloat(elCompA.value)||3.5;
        var rateB=parseFloat(elCompB.value)||8;
        var rateC=parseFloat(elCompC.value)||12;
        var resA=calcCompound(pv,pmt,rateA,years,divRate,divReinvest,taxRate);
        var resB=calcCompound(pv,pmt,rateB,years,divRate,divReinvest,taxRate);
        var resC=calcCompound(pv,pmt,rateC,years,divRate,divReinvest,taxRate);
        renderCompare([
            {name:'예금 ('+rateA+'%)',result:resA,color:'#94a3b8'},
            {name:'ETF 적립 ('+rateB+'%)',result:resB,color:'#2563eb'},
            {name:'자유 설정 ('+rateC+'%)',result:resC,color:'#7c3aed'}
        ],years);
    }else{
        elSingleResult.style.display='block';
        elCompareResult.style.display='none';
        var result=calcCompound(pv,pmt,rate,years,divRate,divReinvest,taxRate);
        renderSingle(result,rate,years,taxRate);
    }

    if(scrollToResult){
        elResults.scrollIntoView({behavior:'smooth',block:'start'});
    }
}

/* ── Render Single Result ── */
function renderSingle(r,rate,years,taxRate){
    // Big numbers with animation
    animateCounter($('tgCiTotalAsset'),r.totalAsset,'원');
    $('tgCiTotalAssetSub').textContent='('+fmtWonFull(r.totalAsset*10000)+')';

    $('tgCiTotalPrincipal').textContent=fmtWon(r.totalPrincipal*10000);
    $('tgCiTotalPrincipalSub').textContent='초기 '+fmtWon(parseFloat(elInitial.value)*10000)+' + 월 '+fmtWon(parseFloat(elMonthly.value)*10000)+' x '+years+'년';

    $('tgCiTotalProfit').textContent='+'+fmtWon(r.totalProfit*10000);
    var profitRate=r.totalPrincipal>0?(r.totalProfit/r.totalPrincipal*100):0;
    $('tgCiTotalProfitSub').textContent='수익률 '+profitRate.toFixed(1)+'%';

    // After tax
    var taxLabel=taxRate===0?'비과세':(taxRate===0.154?'일반과세 15.4%':'해외주식 22%');
    $('tgCiAfterTax').textContent=fmtWon(r.afterTaxProfit*10000);
    $('tgCiAfterTaxSub').textContent=taxLabel+' 적용 | 세금: '+fmtWon(r.taxAmount*10000);

    // Rule of 72
    var rule72years=rate>0?Math.round(72/rate):0;
    if(rate>0){
        $('tgCiRule72Text').innerHTML='<strong>72의 법칙</strong>: 연 '+rate+'% 수익률에서 자산이 <strong>2배</strong>가 되기까지 약 <strong>'+rule72years+'년</strong>이 소요됩니다.';
    }else{
        $('tgCiRule72Text').innerHTML='<strong>72의 법칙</strong>: 수익률이 0%이면 자산은 2배가 되지 않습니다.';
    }

    // Donut Chart
    renderDonut(r.totalPrincipal,r.totalProfit);

    // Bar Chart
    renderBarChart(r.yearlyData);

    // Table
    renderTable(r.yearlyData);
}

/* ── Animated Counter ── */
function animateCounter(el,target,suffix){
    var start=0;
    var duration=800;
    var startTime=null;
    function step(timestamp){
        if(!startTime)startTime=timestamp;
        var progress=Math.min((timestamp-startTime)/duration,1);
        var eased=1-Math.pow(1-progress,3); // ease-out cubic
        var current=start+(target-start)*eased;
        el.textContent=fmtWon(current*10000);
        if(progress<1)requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
}

/* ── Donut Chart (CSS conic-gradient) ── */
function renderDonut(principal,profit){
    var total=principal+Math.max(profit,0);
    var pctPrincipal=total>0?(principal/total*100):100;
    var pctProfit=total>0?(Math.max(profit,0)/total*100):0;

    var html='<div class="tg-ci-donut" style="background:conic-gradient(#93c5fd 0% '+pctPrincipal.toFixed(1)+'%, #2563eb '+pctPrincipal.toFixed(1)+'% 100%)">';
    html+='<div class="tg-ci-donut-inner">';
    html+='<div class="tg-ci-donut-pct">'+pctProfit.toFixed(0)+'%</div>';
    html+='<div class="tg-ci-donut-label">수익 비율</div>';
    html+='</div></div>';
    html+='<div class="tg-ci-donut-legend">';
    html+='<div class="tg-ci-legend-item"><span class="tg-ci-legend-dot" style="background:#93c5fd"></span>투자 원금: '+fmtWon(principal*10000)+' ('+pctPrincipal.toFixed(1)+'%)</div>';
    html+='<div class="tg-ci-legend-item"><span class="tg-ci-legend-dot" style="background:#2563eb"></span>수익금: '+fmtWon(Math.max(profit,0)*10000)+' ('+pctProfit.toFixed(1)+'%)</div>';
    html+='</div>';

    $('tgCiDonut').innerHTML=html;
}

/* ── Bar Chart (CSS bars) ── */
function renderBarChart(data){
    var maxVal=0;
    for(var i=0;i<data.length;i++){if(data[i].total>maxVal)maxVal=data[i].total}
    if(maxVal===0)maxVal=1;

    // Show every year or skip if too many
    var step=data.length>20?Math.ceil(data.length/20):1;
    var html='';
    for(var i=0;i<data.length;i+=step){
        var d=data[i];
        var totalW=(d.total/maxVal*100).toFixed(1);
        var principalW=(d.principal/maxVal*100).toFixed(1);
        var profitW=Math.max(0,(d.total-d.principal)/maxVal*100).toFixed(1);
        html+='<div class="tg-ci-bar-row">';
        html+='<span class="tg-ci-bar-label">'+d.year+'년</span>';
        html+='<div class="tg-ci-bar-track">';
        html+='<div class="tg-ci-bar-principal" style="width:'+principalW+'%"></div>';
        html+='<div class="tg-ci-bar-profit" style="width:'+profitW+'%"></div>';
        html+='<span class="tg-ci-bar-value">'+fmtWon(d.total*10000)+'</span>';
        html+='</div></div>';
    }
    // Legend
    html+='<div style="display:flex;gap:16px;margin-top:12px;font-size:12px;color:#64748b">';
    html+='<span><span class="tg-ci-legend-dot" style="background:#93c5fd;display:inline-block;width:10px;height:10px;border-radius:2px;vertical-align:middle;margin-right:4px"></span>원금</span>';
    html+='<span><span class="tg-ci-legend-dot" style="background:#2563eb;display:inline-block;width:10px;height:10px;border-radius:2px;vertical-align:middle;margin-right:4px"></span>수익</span>';
    html+='</div>';

    $('tgCiBarChart').innerHTML=html;
}

/* ── Detail Table ── */
function renderTable(data){
    var html='';
    for(var i=0;i<data.length;i++){
        var d=data[i];
        html+='<tr>';
        html+='<td>'+d.year+'년차</td>';
        html+='<td>'+fmtWon(d.principal*10000)+'</td>';
        html+='<td class="'+(d.profit>=0?'tg-ci-profit-up':'tg-ci-profit-down')+'">'+(d.profit>=0?'+':'')+fmtWon(d.profit*10000)+'</td>';
        html+='<td>'+fmtWon(d.total*10000)+'</td>';
        html+='<td class="'+(d.rate>=0?'tg-ci-profit-up':'tg-ci-profit-down')+'">'+fmtPct(d.rate)+'</td>';
        html+='</tr>';
    }
    $('tgCiTableBody').innerHTML=html;
}

/* ── Compare Mode Render ── */
function renderCompare(scenarios,years){
    // Summary cards
    var maxTotal=0;
    var bestIdx=0;
    for(var i=0;i<scenarios.length;i++){
        if(scenarios[i].result.totalAsset>maxTotal){
            maxTotal=scenarios[i].result.totalAsset;
            bestIdx=i;
        }
    }

    var gridHtml='';
    for(var i=0;i<scenarios.length;i++){
        var s=scenarios[i];
        var r=s.result;
        var isBest=i===bestIdx;
        gridHtml+='<div class="tg-ci-compare-card'+(isBest?' best':'')+'">';
        gridHtml+='<h4>'+s.name+'</h4>';
        gridHtml+='<div class="tg-ci-big-num" style="color:'+s.color+'">'+fmtWon(r.totalAsset*10000)+'</div>';
        gridHtml+='<div class="tg-ci-sub-info">수익: +'+fmtWon(r.totalProfit*10000)+'</div>';
        gridHtml+='<div class="tg-ci-sub-info">세후: '+fmtWon(r.afterTaxProfit*10000)+'</div>';
        if(isBest)gridHtml+='<div class="tg-ci-compare-badge">BEST</div>';
        gridHtml+='</div>';
    }
    $('tgCiCompareGrid').innerHTML=gridHtml;

    // Compare bar chart
    var html='';
    var step=years>20?Math.ceil(years/15):1;
    for(var y=0;y<years;y+=step){
        html+='<div style="margin-bottom:8px">';
        html+='<div style="font-size:12px;font-weight:600;color:#64748b;margin-bottom:4px">'+(y+1)+'년차</div>';
        for(var i=0;i<scenarios.length;i++){
            var d=scenarios[i].result.yearlyData[y];
            var w=(d.total/maxTotal*100).toFixed(1);
            html+='<div style="display:flex;align-items:center;gap:6px;margin-bottom:3px">';
            html+='<span style="font-size:11px;min-width:70px;color:#94a3b8;text-align:right;flex-shrink:0">'+scenarios[i].name.split('(')[0].trim()+'</span>';
            html+='<div style="flex:1;height:20px;background:#f1f5f9;border-radius:4px;overflow:hidden;position:relative">';
            html+='<div style="height:100%;width:'+w+'%;background:'+scenarios[i].color+';border-radius:4px;transition:width .6s"></div>';
            html+='<span style="position:absolute;right:6px;top:50%;transform:translateY(-50%);font-size:10px;font-weight:600;color:#1e293b">'+fmtWon(d.total*10000)+'</span>';
            html+='</div></div>';
        }
        html+='</div>';
    }
    // Legend
    html+='<div style="display:flex;gap:16px;margin-top:12px;font-size:12px;color:#64748b">';
    for(var i=0;i<scenarios.length;i++){
        html+='<span><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:'+scenarios[i].color+';vertical-align:middle;margin-right:4px"></span>'+scenarios[i].name+'</span>';
    }
    html+='</div>';
    document.getElementById('tgCiCompareBarChart').innerHTML=html;

    // Compare table
    var thead='<tr><th>연차</th>';
    for(var i=0;i<scenarios.length;i++){
        thead+='<th>'+scenarios[i].name+'<br>총 자산</th>';
        thead+='<th>수익률</th>';
    }
    thead+='</tr>';
    $('tgCiCompareTableHead').innerHTML=thead;

    var tbody='';
    for(var y=0;y<years;y++){
        tbody+='<tr><td>'+(y+1)+'년차</td>';
        for(var i=0;i<scenarios.length;i++){
            var d=scenarios[i].result.yearlyData[y];
            tbody+='<td>'+fmtWon(d.total*10000)+'</td>';
            tbody+='<td class="'+(d.rate>=0?'tg-ci-profit-up':'tg-ci-profit-down')+'">'+fmtPct(d.rate)+'</td>';
        }
        tbody+='</tr>';
    }
    $('tgCiCompareTableBody').innerHTML=tbody;
}

/* ── Initial calculation on load ── */
setTimeout(function(){runCalc(false)},300);

})();
</script>
<?php
}
