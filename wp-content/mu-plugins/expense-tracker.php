<?php
/**
 * Plugin Name: Thisgun Expense Tracker (가계부/지출 추적기)
 * Description: 클라이언트 사이드 가계부 도구 - 수입/지출 관리, 카테고리 분석, 월별 추이 (shortcode: [nalkkul_expense_tracker])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode Registration
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_expense_tracker', 'nalkkul_expense_tracker_render' );

function nalkkul_expense_tracker_render() {
    ob_start();
    ?>

<style>
/* ============================================
   EXPENSE TRACKER — CSS
   Prefix: tg-et
   ============================================ */

/* --- Reset & Container --- */
.tg-et-wrap { max-width:900px; margin:0 auto; padding:0 0 40px; font-family:-apple-system,'Pretendard','Noto Sans KR',sans-serif; color:#1e293b; line-height:1.6; }
.tg-et-wrap * { box-sizing:border-box; }

/* --- Header --- */
.tg-et-header { text-align:center; padding:32px 16px 24px; }
.tg-et-header h2 { font-size:28px; font-weight:800; margin:0 0 6px; }
.tg-et-header h2 .tg-et-icon { font-size:32px; margin-right:8px; }
.tg-et-header p { color:#64748b; font-size:14px; margin:0; }

/* --- Tabs --- */
.tg-et-tabs { display:flex; gap:4px; padding:0 16px; margin-bottom:20px; background:#f1f5f9; border-radius:12px; margin-left:16px; margin-right:16px; }
.tg-et-tab { flex:1; padding:12px 8px; text-align:center; font-size:14px; font-weight:600; cursor:pointer; border:none; background:none; color:#64748b; border-radius:10px; transition:all .25s; }
.tg-et-tab:hover { color:#1e293b; }
.tg-et-tab.active { background:#fff; color:#10b981; box-shadow:0 1px 4px rgba(0,0,0,.08); }

/* --- Tab Panels --- */
.tg-et-panel { display:none; padding:0 16px; animation:tgEtFade .3s ease; }
.tg-et-panel.active { display:block; }
@keyframes tgEtFade { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }

/* --- Cards --- */
.tg-et-card { background:#fff; border-radius:14px; padding:20px; margin-bottom:16px; box-shadow:0 1px 6px rgba(0,0,0,.06); border:1px solid #e2e8f0; }
.tg-et-card h3 { font-size:16px; font-weight:700; margin:0 0 16px; display:flex; align-items:center; gap:8px; }
.tg-et-card h3 .tg-et-emoji { font-size:20px; }

/* --- Month Nav --- */
.tg-et-month-nav { display:flex; align-items:center; justify-content:center; gap:12px; margin-bottom:20px; }
.tg-et-month-nav button { width:36px; height:36px; border-radius:50%; border:1px solid #e2e8f0; background:#fff; cursor:pointer; font-size:18px; display:flex; align-items:center; justify-content:center; transition:all .2s; color:#475569; }
.tg-et-month-nav button:hover { background:#f1f5f9; border-color:#10b981; color:#10b981; }
.tg-et-month-label { font-size:18px; font-weight:700; min-width:140px; text-align:center; }

/* --- Form --- */
.tg-et-form { display:grid; gap:12px; }
.tg-et-form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.tg-et-form-full { grid-column:1/-1; }
.tg-et-field label { display:block; font-size:12px; font-weight:600; color:#64748b; margin-bottom:4px; text-transform:uppercase; letter-spacing:.5px; }
.tg-et-field input,
.tg-et-field select,
.tg-et-field textarea { width:100%; padding:10px 12px; border:1.5px solid #e2e8f0; border-radius:10px; font-size:14px; transition:border-color .2s; background:#fff; color:#1e293b; font-family:inherit; }
.tg-et-field input:focus,
.tg-et-field select:focus,
.tg-et-field textarea:focus { outline:none; border-color:#10b981; box-shadow:0 0 0 3px rgba(16,185,129,.12); }
.tg-et-field textarea { resize:none; height:44px; }

/* Type toggle */
.tg-et-type-toggle { display:flex; border-radius:10px; overflow:hidden; border:1.5px solid #e2e8f0; }
.tg-et-type-btn { flex:1; padding:10px; text-align:center; font-size:14px; font-weight:600; cursor:pointer; border:none; background:#f8fafc; color:#94a3b8; transition:all .2s; }
.tg-et-type-btn.active-income { background:#3b82f6; color:#fff; }
.tg-et-type-btn.active-expense { background:#ef4444; color:#fff; }

/* Add button */
.tg-et-btn-add { width:100%; padding:12px; border:none; border-radius:10px; background:linear-gradient(135deg,#10b981,#059669); color:#fff; font-size:15px; font-weight:700; cursor:pointer; transition:all .2s; }
.tg-et-btn-add:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(16,185,129,.3); }

/* --- Transaction List --- */
.tg-et-tx-list { max-height:400px; overflow-y:auto; }
.tg-et-tx-item { display:flex; align-items:center; padding:12px 0; border-bottom:1px solid #f1f5f9; gap:10px; }
.tg-et-tx-item:last-child { border-bottom:none; }
.tg-et-tx-cat-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
.tg-et-tx-info { flex:1; min-width:0; }
.tg-et-tx-cat { font-size:13px; font-weight:600; }
.tg-et-tx-memo { font-size:12px; color:#94a3b8; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.tg-et-tx-date { font-size:11px; color:#94a3b8; }
.tg-et-tx-amount { font-size:14px; font-weight:700; white-space:nowrap; }
.tg-et-tx-amount.income { color:#3b82f6; }
.tg-et-tx-amount.expense { color:#ef4444; }
.tg-et-tx-del { width:28px; height:28px; border-radius:50%; border:none; background:#fee2e2; color:#ef4444; cursor:pointer; font-size:14px; display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:all .2s; }
.tg-et-tx-del:hover { background:#ef4444; color:#fff; }
.tg-et-tx-empty { text-align:center; padding:40px 0; color:#94a3b8; font-size:14px; }

/* --- Summary Cards --- */
.tg-et-summary-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-bottom:16px; }
.tg-et-summary-item { background:#f8fafc; border-radius:12px; padding:16px; text-align:center; }
.tg-et-summary-item .label { font-size:12px; color:#64748b; font-weight:600; margin-bottom:4px; }
.tg-et-summary-item .value { font-size:20px; font-weight:800; }
.tg-et-summary-item .value.income-c { color:#3b82f6; }
.tg-et-summary-item .value.expense-c { color:#ef4444; }
.tg-et-summary-item .value.savings-c { color:#10b981; }
.tg-et-summary-item .value.negative { color:#ef4444; }

/* --- Budget Warning --- */
.tg-et-budget-warn { background:#fef3c7; border:1px solid #fbbf24; border-radius:10px; padding:12px 16px; font-size:13px; font-weight:600; color:#92400e; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
.tg-et-budget-warn.danger { background:#fee2e2; border-color:#ef4444; color:#991b1b; }
.tg-et-budget-bar-wrap { background:#e2e8f0; border-radius:6px; height:8px; margin-top:8px; overflow:hidden; }
.tg-et-budget-bar { height:100%; border-radius:6px; transition:width .5s ease; }

/* --- Donut Chart --- */
.tg-et-donut-wrap { display:flex; align-items:center; gap:24px; flex-wrap:wrap; }
.tg-et-donut { width:160px; height:160px; border-radius:50%; position:relative; flex-shrink:0; margin:0 auto; }
.tg-et-donut-hole { position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); width:90px; height:90px; border-radius:50%; background:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.tg-et-donut-hole .total { font-size:14px; font-weight:800; color:#1e293b; }
.tg-et-donut-hole .sub { font-size:10px; color:#94a3b8; }
.tg-et-legend { flex:1; min-width:200px; }
.tg-et-legend-item { display:flex; align-items:center; gap:8px; padding:4px 0; font-size:13px; }
.tg-et-legend-dot { width:10px; height:10px; border-radius:3px; flex-shrink:0; }
.tg-et-legend-name { flex:1; }
.tg-et-legend-val { font-weight:700; }
.tg-et-legend-pct { color:#94a3b8; font-size:12px; width:44px; text-align:right; }

/* --- Bar Charts --- */
.tg-et-bars { display:flex; align-items:flex-end; gap:2px; height:140px; padding-top:10px; position:relative; }
.tg-et-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%; position:relative; }
.tg-et-bar { width:100%; min-width:4px; border-radius:3px 3px 0 0; transition:height .4s ease; cursor:pointer; position:relative; }
.tg-et-bar:hover { opacity:.85; }
.tg-et-bar-label { font-size:9px; color:#94a3b8; margin-top:4px; white-space:nowrap; }
.tg-et-bar-tooltip { display:none; position:absolute; bottom:100%; left:50%; transform:translateX(-50%); background:#1e293b; color:#fff; padding:4px 8px; border-radius:6px; font-size:11px; white-space:nowrap; z-index:10; margin-bottom:4px; }
.tg-et-bar:hover .tg-et-bar-tooltip { display:block; }

/* Average line */
.tg-et-avg-line { position:absolute; left:0; right:0; border-top:2px dashed #10b981; z-index:2; }
.tg-et-avg-label { position:absolute; right:0; top:-16px; font-size:10px; color:#10b981; font-weight:600; }

/* --- Dual Bar Chart (6-month) --- */
.tg-et-dual-bars { display:flex; align-items:flex-end; gap:8px; height:160px; padding-top:10px; }
.tg-et-dual-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; height:100%; justify-content:flex-end; }
.tg-et-dual-pair { display:flex; gap:2px; align-items:flex-end; width:100%; }
.tg-et-dual-pair .tg-et-bar { flex:1; }
.tg-et-dual-label { font-size:10px; color:#94a3b8; }
.tg-et-dual-balance { font-size:10px; font-weight:700; }

/* --- Comparison Table --- */
.tg-et-comp-table { width:100%; border-collapse:collapse; font-size:13px; }
.tg-et-comp-table th { text-align:left; padding:8px 6px; border-bottom:2px solid #e2e8f0; color:#64748b; font-size:12px; font-weight:600; }
.tg-et-comp-table td { padding:8px 6px; border-bottom:1px solid #f1f5f9; }
.tg-et-comp-table .up { color:#ef4444; font-weight:600; }
.tg-et-comp-table .down { color:#3b82f6; font-weight:600; }

/* --- Action Buttons --- */
.tg-et-actions { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
.tg-et-btn { padding:8px 16px; border-radius:8px; border:1.5px solid #e2e8f0; background:#fff; font-size:13px; font-weight:600; cursor:pointer; transition:all .2s; color:#475569; }
.tg-et-btn:hover { border-color:#10b981; color:#10b981; }
.tg-et-btn.danger { border-color:#fee2e2; color:#ef4444; }
.tg-et-btn.danger:hover { background:#fee2e2; }

/* --- Budget Settings --- */
.tg-et-budget-set { display:flex; align-items:center; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
.tg-et-budget-set input { width:160px; padding:8px 12px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:14px; }
.tg-et-budget-set input:focus { outline:none; border-color:#10b981; }
.tg-et-budget-set button { padding:8px 16px; border:none; border-radius:8px; background:#10b981; color:#fff; font-weight:600; cursor:pointer; font-size:13px; }
.tg-et-budget-set span { font-size:13px; color:#64748b; }

/* --- Fixed Expenses --- */
.tg-et-fixed-list { margin-top:12px; }
.tg-et-fixed-item { display:flex; align-items:center; gap:8px; padding:8px 0; border-bottom:1px solid #f1f5f9; font-size:13px; }
.tg-et-fixed-item .cat { font-weight:600; flex:1; }
.tg-et-fixed-item .amt { font-weight:700; color:#ef4444; }
.tg-et-fixed-add { display:flex; gap:8px; margin-top:8px; flex-wrap:wrap; }
.tg-et-fixed-add select,
.tg-et-fixed-add input { padding:8px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; }
.tg-et-fixed-add input { width:120px; }
.tg-et-fixed-add input:focus,
.tg-et-fixed-add select:focus { outline:none; border-color:#10b981; }
.tg-et-fixed-add button { padding:8px 14px; border:none; border-radius:8px; background:#10b981; color:#fff; font-weight:600; cursor:pointer; font-size:13px; }

/* --- Annual Summary --- */
.tg-et-annual { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
.tg-et-annual-item { text-align:center; padding:14px 8px; background:#f8fafc; border-radius:10px; }
.tg-et-annual-item .label { font-size:11px; color:#64748b; margin-bottom:2px; }
.tg-et-annual-item .value { font-size:16px; font-weight:800; }

/* --- Category Monthly Table --- */
.tg-et-cat-month-table { width:100%; border-collapse:collapse; font-size:12px; overflow-x:auto; display:block; }
.tg-et-cat-month-table th,
.tg-et-cat-month-table td { padding:6px 4px; text-align:right; white-space:nowrap; }
.tg-et-cat-month-table th:first-child,
.tg-et-cat-month-table td:first-child { text-align:left; position:sticky; left:0; background:inherit; }
.tg-et-cat-month-table th { border-bottom:2px solid #e2e8f0; color:#64748b; font-weight:600; background:#fff; }
.tg-et-cat-month-table td { border-bottom:1px solid #f1f5f9; }
.tg-et-cat-month-table tr:nth-child(even) { background:#f8fafc; }

/* --- SEO Section --- */
.tg-et-seo { margin-top:32px; padding:0 16px; }
.tg-et-seo h3 { font-size:18px; font-weight:700; margin:24px 0 12px; color:#1e293b; }
.tg-et-seo p, .tg-et-seo li { font-size:14px; color:#475569; line-height:1.8; }
.tg-et-seo ul { padding-left:20px; }
.tg-et-seo .tg-et-faq-q { font-weight:700; color:#1e293b; margin:16px 0 4px; font-size:14px; }
.tg-et-seo .tg-et-faq-a { color:#475569; margin:0 0 12px; font-size:14px; }
.tg-et-seo-tip { background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:16px 20px; margin:16px 0; }
.tg-et-seo-tip h4 { font-size:15px; font-weight:700; color:#166534; margin:0 0 8px; }
.tg-et-seo-rule { display:grid; grid-template-columns:80px 1fr; gap:8px; margin:8px 0; font-size:14px; }
.tg-et-seo-rule .pct { font-weight:800; color:#10b981; font-size:18px; }

/* --- Mobile --- */
@media (max-width:600px) {
    .tg-et-header h2 { font-size:22px; }
    .tg-et-tab { font-size:12px; padding:10px 4px; }
    .tg-et-form-row { grid-template-columns:1fr; }
    .tg-et-summary-grid { grid-template-columns:1fr 1fr; gap:8px; }
    .tg-et-summary-item .value { font-size:16px; }
    .tg-et-donut-wrap { flex-direction:column; }
    .tg-et-donut { width:140px; height:140px; }
    .tg-et-donut-hole { width:76px; height:76px; }
    .tg-et-dual-bars { gap:4px; }
    .tg-et-annual { grid-template-columns:1fr; }
    .tg-et-budget-set { flex-direction:column; align-items:stretch; }
    .tg-et-budget-set input { width:100%; }
    .tg-et-actions { flex-direction:column; }
    .tg-et-btn { text-align:center; }
    .tg-et-fixed-add { flex-direction:column; }
    .tg-et-fixed-add input,
    .tg-et-fixed-add select { width:100%; }
}

/* --- Dark Mode --- */
body.dark-mode .tg-et-wrap { color:#e2e8f0; }
body.dark-mode .tg-et-header p { color:#94a3b8; }
body.dark-mode .tg-et-tabs { background:#1e293b; }
body.dark-mode .tg-et-tab { color:#94a3b8; }
body.dark-mode .tg-et-tab.active { background:#334155; color:#34d399; }
body.dark-mode .tg-et-card { background:#1e293b; border-color:#334155; }
body.dark-mode .tg-et-card h3 { color:#e2e8f0; }
body.dark-mode .tg-et-field input,
body.dark-mode .tg-et-field select,
body.dark-mode .tg-et-field textarea { background:#0f172a; border-color:#334155; color:#e2e8f0; }
body.dark-mode .tg-et-type-btn { background:#0f172a; color:#64748b; }
body.dark-mode .tg-et-summary-item { background:#0f172a; }
body.dark-mode .tg-et-summary-item .label { color:#94a3b8; }
body.dark-mode .tg-et-tx-item { border-color:#334155; }
body.dark-mode .tg-et-tx-cat { color:#e2e8f0; }
body.dark-mode .tg-et-tx-del { background:#3b1c1c; }
body.dark-mode .tg-et-donut-hole { background:#1e293b; }
body.dark-mode .tg-et-donut-hole .total { color:#e2e8f0; }
body.dark-mode .tg-et-legend-item { color:#cbd5e1; }
body.dark-mode .tg-et-comp-table th { border-color:#334155; color:#94a3b8; }
body.dark-mode .tg-et-comp-table td { border-color:#1e293b; color:#cbd5e1; }
body.dark-mode .tg-et-bar-label { color:#64748b; }
body.dark-mode .tg-et-month-nav button { background:#334155; border-color:#475569; color:#cbd5e1; }
body.dark-mode .tg-et-month-label { color:#e2e8f0; }
body.dark-mode .tg-et-btn { background:#0f172a; border-color:#334155; color:#94a3b8; }
body.dark-mode .tg-et-btn:hover { color:#34d399; border-color:#34d399; }
body.dark-mode .tg-et-btn.danger { border-color:#7f1d1d; color:#ef4444; }
body.dark-mode .tg-et-budget-set input { background:#0f172a; border-color:#334155; color:#e2e8f0; }
body.dark-mode .tg-et-budget-warn { background:#422006; border-color:#92400e; color:#fbbf24; }
body.dark-mode .tg-et-budget-warn.danger { background:#450a0a; border-color:#991b1b; color:#fca5a5; }
body.dark-mode .tg-et-budget-bar-wrap { background:#334155; }
body.dark-mode .tg-et-fixed-item { border-color:#334155; color:#cbd5e1; }
body.dark-mode .tg-et-fixed-add select,
body.dark-mode .tg-et-fixed-add input { background:#0f172a; border-color:#334155; color:#e2e8f0; }
body.dark-mode .tg-et-annual-item { background:#0f172a; }
body.dark-mode .tg-et-annual-item .label { color:#94a3b8; }
body.dark-mode .tg-et-annual-item .value { color:#e2e8f0; }
body.dark-mode .tg-et-cat-month-table th { background:#1e293b; border-color:#334155; color:#94a3b8; }
body.dark-mode .tg-et-cat-month-table td { border-color:#334155; color:#cbd5e1; }
body.dark-mode .tg-et-cat-month-table td:first-child { background:#1e293b; }
body.dark-mode .tg-et-cat-month-table tr:nth-child(even) td { background:#0f172a; }
body.dark-mode .tg-et-cat-month-table tr:nth-child(even) td:first-child { background:#0f172a; }
body.dark-mode .tg-et-seo h3 { color:#e2e8f0; }
body.dark-mode .tg-et-seo p, body.dark-mode .tg-et-seo li { color:#94a3b8; }
body.dark-mode .tg-et-seo .tg-et-faq-q { color:#e2e8f0; }
body.dark-mode .tg-et-seo-tip { background:#052e16; border-color:#166534; }
body.dark-mode .tg-et-seo-tip h4 { color:#4ade80; }
body.dark-mode .tg-et-dual-label { color:#64748b; }
body.dark-mode .tg-et-dual-balance { color:#e2e8f0; }
</style>

<div class="tg-et-wrap" id="tgExpenseTracker">

    <!-- Header -->
    <div class="tg-et-header">
        <h2><span class="tg-et-icon">💰</span>가계부</h2>
        <p>나만의 스마트 지출 관리 도구 · 모든 데이터는 내 브라우저에만 저장됩니다</p>
    </div>

    <!-- Month Navigator -->
    <div class="tg-et-month-nav">
        <button onclick="tgET.changeMonth(-1)" title="이전 달">◀</button>
        <span class="tg-et-month-label" id="tgEtMonthLabel"></span>
        <button onclick="tgET.changeMonth(1)" title="다음 달">▶</button>
    </div>

    <!-- Budget Warning Banner -->
    <div id="tgEtBudgetWarn" style="display:none;margin:0 16px 16px"></div>

    <!-- Tabs -->
    <div class="tg-et-tabs">
        <button class="tg-et-tab active" data-tab="input" onclick="tgET.switchTab('input')">📝 입력</button>
        <button class="tg-et-tab" data-tab="analysis" onclick="tgET.switchTab('analysis')">📊 분석</button>
        <button class="tg-et-tab" data-tab="trends" onclick="tgET.switchTab('trends')">📈 추이</button>
    </div>

    <!-- ==================== TAB 1: INPUT ==================== -->
    <div class="tg-et-panel active" id="tgEtPanelInput">

        <!-- Quick Add Form -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">✏️</span>수입/지출 입력</h3>
            <div class="tg-et-form">
                <div class="tg-et-form-row">
                    <div class="tg-et-field">
                        <label>날짜</label>
                        <input type="date" id="tgEtDate">
                    </div>
                    <div class="tg-et-field">
                        <label>유형</label>
                        <div class="tg-et-type-toggle" id="tgEtTypeToggle">
                            <button class="tg-et-type-btn active-expense" data-type="expense" onclick="tgET.setType('expense')">지출</button>
                            <button class="tg-et-type-btn" data-type="income" onclick="tgET.setType('income')">수입</button>
                        </div>
                    </div>
                </div>
                <div class="tg-et-form-row">
                    <div class="tg-et-field">
                        <label>금액 (원)</label>
                        <input type="text" id="tgEtAmount" placeholder="50,000" inputmode="numeric">
                    </div>
                    <div class="tg-et-field">
                        <label>카테고리</label>
                        <select id="tgEtCategory"></select>
                    </div>
                </div>
                <div class="tg-et-field tg-et-form-full">
                    <label>메모 (선택)</label>
                    <textarea id="tgEtMemo" placeholder="간단한 메모를 입력하세요"></textarea>
                </div>
                <button class="tg-et-btn-add" onclick="tgET.addTransaction()">➕ 추가하기</button>
            </div>
        </div>

        <!-- Actions -->
        <div class="tg-et-actions" style="padding:0">
            <button class="tg-et-btn" onclick="tgET.exportCSV()">📥 CSV 내보내기</button>
            <button class="tg-et-btn danger" onclick="tgET.resetData()">🗑️ 데이터 초기화</button>
        </div>

        <!-- Budget Setting -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🎯</span>월 예산 설정</h3>
            <div class="tg-et-budget-set">
                <input type="text" id="tgEtBudgetInput" placeholder="2,000,000" inputmode="numeric">
                <button onclick="tgET.setBudget()">설정</button>
                <span id="tgEtBudgetDisplay"></span>
            </div>
        </div>

        <!-- Fixed Expenses -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🔄</span>고정 지출 관리</h3>
            <p style="font-size:13px;color:#64748b;margin:0 0 8px">매월 자동으로 추가되는 고정 지출 항목을 등록하세요.</p>
            <div class="tg-et-fixed-add">
                <select id="tgEtFixedCat">
                    <option value="주거비">🏠 주거비</option>
                    <option value="통신비">📱 통신비</option>
                    <option value="보험">🛡️ 보험</option>
                    <option value="교통비">🚌 교통비</option>
                    <option value="교육">📚 교육</option>
                    <option value="저축/투자">💎 저축/투자</option>
                    <option value="기타지출">📦 기타지출</option>
                </select>
                <input type="text" id="tgEtFixedAmt" placeholder="금액" inputmode="numeric">
                <input type="text" id="tgEtFixedMemo" placeholder="메모">
                <button onclick="tgET.addFixed()">등록</button>
            </div>
            <div class="tg-et-fixed-list" id="tgEtFixedList"></div>
            <button class="tg-et-btn" style="margin-top:10px;font-size:12px" onclick="tgET.applyFixed()">📋 이번 달에 고정지출 적용</button>
        </div>

        <!-- Transaction List -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">📋</span>거래 내역</h3>
            <div class="tg-et-tx-list" id="tgEtTxList"></div>
        </div>
    </div>

    <!-- ==================== TAB 2: ANALYSIS ==================== -->
    <div class="tg-et-panel" id="tgEtPanelAnalysis">

        <!-- Summary -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">💳</span>이번 달 요약</h3>
            <div class="tg-et-summary-grid" id="tgEtSummary"></div>
        </div>

        <!-- Category Donut -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🍩</span>카테고리별 지출</h3>
            <div class="tg-et-donut-wrap" id="tgEtDonut"></div>
        </div>

        <!-- Daily Bar Chart -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">📅</span>일별 지출 추이</h3>
            <div class="tg-et-bars" id="tgEtDailyBars"></div>
        </div>

        <!-- Month Comparison -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">⚖️</span>전월 대비</h3>
            <div id="tgEtComparison"></div>
        </div>
    </div>

    <!-- ==================== TAB 3: TRENDS ==================== -->
    <div class="tg-et-panel" id="tgEtPanelTrends">

        <!-- 6-Month Dual Bar -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">📊</span>최근 6개월 수입/지출 추이</h3>
            <div style="display:flex;gap:16px;margin-bottom:8px;font-size:12px;color:#94a3b8">
                <span>🔵 수입</span><span>🔴 지출</span>
            </div>
            <div class="tg-et-dual-bars" id="tgEtSixMonthBars"></div>
        </div>

        <!-- Category Monthly Trends -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">📈</span>카테고리별 월별 추이 (상위 5개)</h3>
            <div style="overflow-x:auto">
                <table class="tg-et-cat-month-table" id="tgEtCatMonthTable"></table>
            </div>
        </div>

        <!-- Annual Summary -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🏆</span>연간 요약 (<span id="tgEtYear"></span>)</h3>
            <div class="tg-et-annual" id="tgEtAnnual"></div>
            <div style="margin-top:16px" id="tgEtTopCats"></div>
        </div>
    </div>

</div>

<!-- ==================== SEO CONTENT ==================== -->
<div class="tg-et-seo" style="max-width:900px;margin:0 auto;">
    <h3>📖 가계부 작성법 — 제대로 쓰는 5가지 원칙</h3>
    <p>가계부는 단순히 지출을 기록하는 것이 아니라, <strong>소비 패턴을 인식하고 개선</strong>하기 위한 도구입니다. 매일 쓰는 것이 부담스럽다면, 최소한 주 1회라도 정리하는 습관을 만들어보세요.</p>
    <ul>
        <li><strong>즉시 기록</strong> — 결제 직후 바로 입력하면 누락이 줄어듭니다. 이 도구는 모바일에서도 바로 쓸 수 있도록 설계되었습니다.</li>
        <li><strong>카테고리 고정</strong> — 카테고리를 너무 세분화하면 분석이 어렵습니다. 12개 이내로 유지하세요.</li>
        <li><strong>고정비 vs 변동비 구분</strong> — 고정 지출(월세, 보험, 통신비)은 '고정 지출 관리' 기능으로 자동 등록하세요.</li>
        <li><strong>월 1회 리뷰</strong> — 분석 탭에서 카테고리별 비중을 확인하고, 불필요한 지출을 파악하세요.</li>
        <li><strong>예산 설정</strong> — 목표 금액을 설정하면, 지출이 80%를 넘길 때 경고가 표시됩니다.</li>
    </ul>

    <div class="tg-et-seo-tip">
        <h4>💡 50/30/20 법칙이란?</h4>
        <p style="margin:0 0 12px;font-size:14px;color:#475569">미국 상원의원 엘리자베스 워런이 제안한 예산 분배 법칙으로, 세후 소득을 3가지 카테고리로 나누는 방법입니다.</p>
        <div class="tg-et-seo-rule"><div><span class="pct">50%</span></div><div><strong>필수 지출</strong> — 주거비, 식비, 교통비, 통신비, 보험 등 생활에 반드시 필요한 항목</div></div>
        <div class="tg-et-seo-rule"><div><span class="pct">30%</span></div><div><strong>선택 지출</strong> — 문화/여가, 의류, 외식, 취미 등 삶의 질을 높이는 항목</div></div>
        <div class="tg-et-seo-rule"><div><span class="pct">20%</span></div><div><strong>저축·투자</strong> — 비상금, 적금, 펀드, 연금 등 미래를 위한 항목</div></div>
    </div>

    <h3>💡 절약 팁 — 지출을 줄이는 실전 방법</h3>
    <ul>
        <li><strong>구독 서비스 점검</strong> — 매월 자동결제되는 서비스 중 실제로 사용하지 않는 것을 해지하세요. 월 1~2만원이라도 연간으로는 12~24만원입니다.</li>
        <li><strong>식비 절약</strong> — 배달 1회를 줄이고 직접 요리하면, 월 10~15만원을 절약할 수 있습니다. 주간 식단을 미리 계획하면 충동 구매도 줄어듭니다.</li>
        <li><strong>커피값</strong> — 카페 커피(5,000원) 대신 텀블러를 활용하면, 주 5회 기준 월 약 10만원 절약 가능합니다.</li>
        <li><strong>교통비</strong> — 대중교통 정기권이나 자전거 출퇴근을 고려해보세요. K-패스 등 할인 카드도 활용하세요.</li>
        <li><strong>충동 구매 방지</strong> — "24시간 규칙"을 적용하세요. 사고 싶은 것이 있으면 24시간 뒤에 다시 생각해보고 결정합니다.</li>
    </ul>

    <h3>❓ 자주 묻는 질문 (FAQ)</h3>
    <p class="tg-et-faq-q">Q. 데이터가 서버에 저장되나요?</p>
    <p class="tg-et-faq-a">A. 아닙니다. 모든 데이터는 사용자의 브라우저(localStorage)에만 저장됩니다. 서버로 전송되지 않으므로, 개인정보 걱정 없이 사용할 수 있습니다. 다만 브라우저 데이터를 삭제하면 기록도 사라지므로, 중요한 데이터는 CSV로 백업해두세요.</p>
    <p class="tg-et-faq-q">Q. 다른 기기에서도 같은 데이터를 볼 수 있나요?</p>
    <p class="tg-et-faq-a">A. localStorage는 브라우저별로 독립적이므로, 다른 기기에서는 볼 수 없습니다. CSV 내보내기로 백업 후, 필요 시 스프레드시트에서 확인하세요.</p>
    <p class="tg-et-faq-q">Q. 수입과 지출 카테고리를 추가할 수 있나요?</p>
    <p class="tg-et-faq-a">A. 현재는 미리 설정된 카테고리를 사용합니다. 분류하기 어려운 항목은 "기타수입" 또는 "기타지출"에 메모와 함께 기록하세요.</p>
    <p class="tg-et-faq-q">Q. 예산 초과 경고는 어떻게 동작하나요?</p>
    <p class="tg-et-faq-a">A. 월 예산을 설정하면, 해당 월 지출이 예산의 80%를 넘길 때 노란색 경고가, 100%를 넘기면 빨간색 경고가 표시됩니다.</p>
    <p class="tg-et-faq-q">Q. 고정 지출은 매달 자동으로 추가되나요?</p>
    <p class="tg-et-faq-a">A. 고정 지출을 등록한 뒤 "이번 달에 고정지출 적용" 버튼을 누르면, 해당 월에 자동으로 항목이 추가됩니다. 매달 1일에 한 번 적용하는 것을 권장합니다.</p>
</div>

<script>
/* ============================================
   EXPENSE TRACKER — JavaScript
   ============================================ */
(function(){
'use strict';

const STORAGE_KEY = 'tg_expense_data';
const BUDGET_KEY  = 'tg_expense_budget';
const FIXED_KEY   = 'tg_expense_fixed';

const INCOME_CATS = [
    {name:'급여',     emoji:'💼'},
    {name:'부업',     emoji:'💻'},
    {name:'이자/배당', emoji:'🏦'},
    {name:'용돈',     emoji:'🎁'},
    {name:'기타수입',  emoji:'💵'}
];

const EXPENSE_CATS = [
    {name:'식비',     emoji:'🍚', color:'#ef4444'},
    {name:'교통비',   emoji:'🚌', color:'#f59e0b'},
    {name:'주거비',   emoji:'🏠', color:'#8b5cf6'},
    {name:'통신비',   emoji:'📱', color:'#06b6d4'},
    {name:'의류/미용', emoji:'👗', color:'#ec4899'},
    {name:'의료',     emoji:'🏥', color:'#14b8a6'},
    {name:'교육',     emoji:'📚', color:'#6366f1'},
    {name:'문화/여가', emoji:'🎬', color:'#f97316'},
    {name:'경조사',   emoji:'💐', color:'#a855f7'},
    {name:'보험',     emoji:'🛡️', color:'#64748b'},
    {name:'저축/투자', emoji:'💎', color:'#22c55e'},
    {name:'기타지출',  emoji:'📦', color:'#94a3b8'}
];

const ALL_CATS = [...INCOME_CATS.map(c=>({...c, type:'income', color:'#3b82f6'})), ...EXPENSE_CATS.map(c=>({...c, type:'expense'}))];

function getCatInfo(name) {
    return ALL_CATS.find(c => c.name === name) || {name, emoji:'📌', color:'#94a3b8', type:'expense'};
}

/* --- State --- */
let currentMonth = '';    // "2026-04"
let currentType = 'expense';

/* --- Helpers --- */
function uuid() {
    return 'xxxx-xxxx-xxxx'.replace(/x/g, () => ((Math.random()*16)|0).toString(16));
}

function today() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
}

function getMonthKey(date) {
    if (!date) return '';
    return date.substring(0, 7);
}

function fmt(n) {
    return Number(n).toLocaleString('ko-KR');
}

function fmtShort(n) {
    if (n >= 100000000) return (n / 100000000).toFixed(1) + '억';
    if (n >= 10000) return Math.round(n / 10000) + '만';
    return fmt(n);
}

function parseAmount(str) {
    if (!str) return 0;
    return parseInt(String(str).replace(/[^0-9]/g, ''), 10) || 0;
}

function prevMonth(key) {
    const [y, m] = key.split('-').map(Number);
    const nm = m - 1;
    if (nm < 1) return (y-1) + '-12';
    return y + '-' + String(nm).padStart(2, '0');
}

function nextMonth(key) {
    const [y, m] = key.split('-').map(Number);
    const nm = m + 1;
    if (nm > 12) return (y+1) + '-01';
    return y + '-' + String(nm).padStart(2, '0');
}

function daysInMonth(key) {
    const [y, m] = key.split('-').map(Number);
    return new Date(y, m, 0).getDate();
}

function monthLabel(key) {
    const [y, m] = key.split('-').map(Number);
    return y + '년 ' + m + '월';
}

function shortMonthLabel(key) {
    const [, m] = key.split('-').map(Number);
    return m + '월';
}

/* --- Storage --- */
function loadData() {
    try { return JSON.parse(localStorage.getItem(STORAGE_KEY)) || {}; } catch { return {}; }
}
function saveData(data) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
}
function loadBudget() {
    try { return JSON.parse(localStorage.getItem(BUDGET_KEY)) || {}; } catch { return {}; }
}
function saveBudget(b) {
    localStorage.setItem(BUDGET_KEY, JSON.stringify(b));
}
function loadFixed() {
    try { return JSON.parse(localStorage.getItem(FIXED_KEY)) || []; } catch { return []; }
}
function saveFixed(f) {
    localStorage.setItem(FIXED_KEY, JSON.stringify(f));
}

function getMonthTx(key) {
    const data = loadData();
    return data[key] || [];
}

function sumByType(txs, type) {
    return txs.filter(t => t.type === type).reduce((s, t) => s + t.amount, 0);
}

/* ============================================
 *  INIT
 * ============================================ */
function init() {
    currentMonth = getMonthKey(today());
    document.getElementById('tgEtDate').value = today();
    updateCategorySelect();
    render();

    // Comma formatting for amount inputs
    ['tgEtAmount', 'tgEtBudgetInput', 'tgEtFixedAmt'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function() {
            const v = parseAmount(this.value);
            if (v > 0) this.value = fmt(v);
            else this.value = '';
        });
    });
}

/* ============================================
 *  RENDER
 * ============================================ */
function render() {
    document.getElementById('tgEtMonthLabel').textContent = monthLabel(currentMonth);
    renderTxList();
    renderBudgetWarn();
    renderBudgetDisplay();
    renderFixedList();
    renderSummary();
    renderDonut();
    renderDailyBars();
    renderComparison();
    renderSixMonth();
    renderCatMonthTable();
    renderAnnual();
}

/* --- Category Select --- */
function updateCategorySelect() {
    const sel = document.getElementById('tgEtCategory');
    sel.innerHTML = '';
    const cats = currentType === 'income' ? INCOME_CATS : EXPENSE_CATS;
    cats.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.name;
        opt.textContent = c.emoji + ' ' + c.name;
        sel.appendChild(opt);
    });
}

/* --- Type Toggle --- */
function setType(type) {
    currentType = type;
    const btns = document.querySelectorAll('#tgEtTypeToggle .tg-et-type-btn');
    btns.forEach(b => {
        b.className = 'tg-et-type-btn';
        if (b.dataset.type === type) {
            b.classList.add(type === 'income' ? 'active-income' : 'active-expense');
        }
    });
    updateCategorySelect();
}

/* --- Add Transaction --- */
function addTransaction() {
    const dateVal = document.getElementById('tgEtDate').value;
    const amount = parseAmount(document.getElementById('tgEtAmount').value);
    const category = document.getElementById('tgEtCategory').value;
    const memo = document.getElementById('tgEtMemo').value.trim();

    if (!dateVal) { alert('날짜를 선택해주세요.'); return; }
    if (!amount || amount <= 0) { alert('금액을 입력해주세요.'); return; }

    const tx = { id: uuid(), date: dateVal, type: currentType, amount, category, memo };
    const key = getMonthKey(dateVal);
    const data = loadData();
    if (!data[key]) data[key] = [];
    data[key].push(tx);
    // Sort by date descending
    data[key].sort((a, b) => b.date.localeCompare(a.date));
    saveData(data);

    // Reset form
    document.getElementById('tgEtAmount').value = '';
    document.getElementById('tgEtMemo').value = '';

    render();
}

/* --- Delete Transaction --- */
function deleteTx(id) {
    const data = loadData();
    const txs = data[currentMonth] || [];
    data[currentMonth] = txs.filter(t => t.id !== id);
    if (data[currentMonth].length === 0) delete data[currentMonth];
    saveData(data);
    render();
}

/* --- Change Month --- */
function changeMonth(dir) {
    currentMonth = dir === -1 ? prevMonth(currentMonth) : nextMonth(currentMonth);
    render();
}

/* --- Switch Tab --- */
function switchTab(tab) {
    document.querySelectorAll('.tg-et-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tg-et-panel').forEach(p => p.classList.remove('active'));
    document.querySelector(`.tg-et-tab[data-tab="${tab}"]`).classList.add('active');
    const panelMap = { input:'tgEtPanelInput', analysis:'tgEtPanelAnalysis', trends:'tgEtPanelTrends' };
    document.getElementById(panelMap[tab]).classList.add('active');
    render();
}

/* ============================================
 *  TAB 1: TRANSACTION LIST
 * ============================================ */
function renderTxList() {
    const wrap = document.getElementById('tgEtTxList');
    const txs = getMonthTx(currentMonth);
    if (!txs.length) {
        wrap.innerHTML = '<div class="tg-et-tx-empty">📭 이번 달 거래 내역이 없습니다.<br>위 폼에서 수입/지출을 추가해보세요!</div>';
        return;
    }
    let html = '';
    txs.forEach(tx => {
        const ci = getCatInfo(tx.category);
        const bgColor = tx.type === 'income' ? '#eff6ff' : '#fef2f2';
        const sign = tx.type === 'income' ? '+' : '-';
        const cls = tx.type === 'income' ? 'income' : 'expense';
        const dateStr = tx.date.substring(5).replace('-', '/');
        html += `<div class="tg-et-tx-item">
            <div class="tg-et-tx-cat-icon" style="background:${bgColor}">${ci.emoji}</div>
            <div class="tg-et-tx-info">
                <div class="tg-et-tx-cat">${tx.category}</div>
                <div class="tg-et-tx-memo">${tx.memo || ''}</div>
            </div>
            <div class="tg-et-tx-date">${dateStr}</div>
            <div class="tg-et-tx-amount ${cls}">${sign}${fmt(tx.amount)}원</div>
            <button class="tg-et-tx-del" onclick="tgET.deleteTx('${tx.id}')" title="삭제">✕</button>
        </div>`;
    });
    wrap.innerHTML = html;
}

/* ============================================
 *  BUDGET WARNING
 * ============================================ */
function renderBudgetWarn() {
    const el = document.getElementById('tgEtBudgetWarn');
    const budget = loadBudget();
    const monthBudget = budget[currentMonth] || budget.default || 0;
    if (!monthBudget) { el.style.display = 'none'; return; }

    const txs = getMonthTx(currentMonth);
    const totalExpense = sumByType(txs, 'expense');
    const pct = (totalExpense / monthBudget * 100);

    if (pct < 80) { el.style.display = 'none'; return; }

    const isDanger = pct >= 100;
    el.style.display = 'block';
    el.className = 'tg-et-budget-warn' + (isDanger ? ' danger' : '');
    const barColor = isDanger ? '#ef4444' : '#f59e0b';
    el.innerHTML = `<div style="flex:1">
        ${isDanger ? '🚨' : '⚠️'} 이번 달 지출이 예산의 <strong>${pct.toFixed(0)}%</strong>에 도달했습니다! (${fmt(totalExpense)}원 / ${fmt(monthBudget)}원)
        <div class="tg-et-budget-bar-wrap"><div class="tg-et-budget-bar" style="width:${Math.min(pct,100)}%;background:${barColor}"></div></div>
    </div>`;
}

function renderBudgetDisplay() {
    const budget = loadBudget();
    const val = budget[currentMonth] || budget.default || 0;
    const el = document.getElementById('tgEtBudgetDisplay');
    el.textContent = val ? '현재 예산: ' + fmt(val) + '원' : '설정된 예산 없음';
}

/* --- Set Budget --- */
function setBudget() {
    const val = parseAmount(document.getElementById('tgEtBudgetInput').value);
    if (!val) { alert('예산 금액을 입력해주세요.'); return; }
    const b = loadBudget();
    b.default = val;
    b[currentMonth] = val;
    saveBudget(b);
    document.getElementById('tgEtBudgetInput').value = '';
    render();
}

/* ============================================
 *  FIXED EXPENSES
 * ============================================ */
function renderFixedList() {
    const list = loadFixed();
    const wrap = document.getElementById('tgEtFixedList');
    if (!list.length) { wrap.innerHTML = '<div style="padding:8px 0;color:#94a3b8;font-size:13px">등록된 고정 지출이 없습니다.</div>'; return; }
    let html = '';
    list.forEach((f, i) => {
        const ci = getCatInfo(f.category);
        html += `<div class="tg-et-fixed-item">
            <span>${ci.emoji}</span>
            <span class="cat">${f.category}${f.memo ? ' · ' + f.memo : ''}</span>
            <span class="amt">${fmt(f.amount)}원</span>
            <button class="tg-et-tx-del" onclick="tgET.deleteFixed(${i})" title="삭제">✕</button>
        </div>`;
    });
    wrap.innerHTML = html;
}

function addFixed() {
    const cat = document.getElementById('tgEtFixedCat').value;
    const amt = parseAmount(document.getElementById('tgEtFixedAmt').value);
    const memo = document.getElementById('tgEtFixedMemo').value.trim();
    if (!amt) { alert('금액을 입력해주세요.'); return; }
    const list = loadFixed();
    list.push({ category: cat, amount: amt, memo });
    saveFixed(list);
    document.getElementById('tgEtFixedAmt').value = '';
    document.getElementById('tgEtFixedMemo').value = '';
    renderFixedList();
}

function deleteFixed(idx) {
    const list = loadFixed();
    list.splice(idx, 1);
    saveFixed(list);
    renderFixedList();
}

function applyFixed() {
    const list = loadFixed();
    if (!list.length) { alert('등록된 고정 지출이 없습니다.'); return; }
    const data = loadData();
    if (!data[currentMonth]) data[currentMonth] = [];

    // Check if already applied this month
    const existing = data[currentMonth].filter(t => t.memo && t.memo.includes('[고정]'));
    if (existing.length > 0) {
        if (!confirm('이미 이번 달에 고정 지출이 적용되어 있습니다. 다시 적용하시겠습니까?')) return;
    }

    const [y, m] = currentMonth.split('-');
    list.forEach(f => {
        data[currentMonth].push({
            id: uuid(),
            date: `${y}-${m}-01`,
            type: 'expense',
            amount: f.amount,
            category: f.category,
            memo: '[고정] ' + (f.memo || f.category)
        });
    });
    data[currentMonth].sort((a, b) => b.date.localeCompare(a.date));
    saveData(data);
    render();
    alert('고정 지출 ' + list.length + '건이 적용되었습니다.');
}

/* ============================================
 *  TAB 2: ANALYSIS — SUMMARY
 * ============================================ */
function renderSummary() {
    const txs = getMonthTx(currentMonth);
    const income = sumByType(txs, 'income');
    const expense = sumByType(txs, 'expense');
    const balance = income - expense;
    const savingsRate = income > 0 ? ((income - expense) / income * 100) : 0;

    document.getElementById('tgEtSummary').innerHTML = `
        <div class="tg-et-summary-item"><div class="label">총 수입</div><div class="value income-c">${fmtShort(income)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">총 지출</div><div class="value expense-c">${fmtShort(expense)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">잔액</div><div class="value ${balance >= 0 ? 'savings-c' : 'negative'}">${balance >= 0 ? '+' : ''}${fmtShort(balance)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">저축률</div><div class="value ${savingsRate >= 0 ? 'savings-c' : 'negative'}">${savingsRate.toFixed(1)}%</div></div>
    `;
}

/* ============================================
 *  DONUT CHART (conic-gradient)
 * ============================================ */
function renderDonut() {
    const wrap = document.getElementById('tgEtDonut');
    const txs = getMonthTx(currentMonth).filter(t => t.type === 'expense');

    if (!txs.length) {
        wrap.innerHTML = '<div style="text-align:center;padding:30px 0;color:#94a3b8;width:100%">이번 달 지출 내역이 없습니다.</div>';
        return;
    }

    // Aggregate by category
    const catMap = {};
    txs.forEach(t => {
        catMap[t.category] = (catMap[t.category] || 0) + t.amount;
    });
    const total = txs.reduce((s, t) => s + t.amount, 0);
    const sorted = Object.entries(catMap).sort((a, b) => b[1] - a[1]);

    // Build conic-gradient
    let gradParts = [];
    let cum = 0;
    sorted.forEach(([cat, amt]) => {
        const ci = getCatInfo(cat);
        const pct = amt / total * 100;
        gradParts.push(`${ci.color} ${cum}% ${cum + pct}%`);
        cum += pct;
    });

    const donutStyle = `background:conic-gradient(${gradParts.join(',')});`;

    // Legend
    let legendHtml = '';
    sorted.forEach(([cat, amt]) => {
        const ci = getCatInfo(cat);
        const pct = (amt / total * 100).toFixed(1);
        legendHtml += `<div class="tg-et-legend-item">
            <div class="tg-et-legend-dot" style="background:${ci.color}"></div>
            <span class="tg-et-legend-name">${ci.emoji} ${cat}</span>
            <span class="tg-et-legend-val">${fmtShort(amt)}</span>
            <span class="tg-et-legend-pct">${pct}%</span>
        </div>`;
    });

    wrap.innerHTML = `
        <div class="tg-et-donut" style="${donutStyle}">
            <div class="tg-et-donut-hole">
                <div class="sub">총 지출</div>
                <div class="total">${fmtShort(total)}원</div>
            </div>
        </div>
        <div class="tg-et-legend">${legendHtml}</div>
    `;
}

/* ============================================
 *  DAILY BAR CHART
 * ============================================ */
function renderDailyBars() {
    const wrap = document.getElementById('tgEtDailyBars');
    const txs = getMonthTx(currentMonth).filter(t => t.type === 'expense');
    const days = daysInMonth(currentMonth);

    const daily = Array(days).fill(0);
    txs.forEach(t => {
        const d = parseInt(t.date.split('-')[2], 10);
        if (d >= 1 && d <= days) daily[d - 1] += t.amount;
    });

    const maxVal = Math.max(...daily, 1);
    const avg = daily.reduce((s, v) => s + v, 0) / days;
    const avgPct = (avg / maxVal * 100);

    let html = '';
    daily.forEach((val, i) => {
        const h = maxVal > 0 ? (val / maxVal * 100) : 0;
        const color = val > avg * 1.5 ? '#ef4444' : (val > 0 ? '#f59e0b' : '#e2e8f0');
        html += `<div class="tg-et-bar-col">
            <div class="tg-et-bar" style="height:${Math.max(h, 2)}%;background:${color}">
                <div class="tg-et-bar-tooltip">${i+1}일: ${fmt(val)}원</div>
            </div>
            ${(i+1) % 5 === 1 || i === days-1 ? `<span class="tg-et-bar-label">${i+1}</span>` : ''}
        </div>`;
    });

    // Average line
    if (avg > 0) {
        html += `<div class="tg-et-avg-line" style="bottom:${avgPct}%">
            <span class="tg-et-avg-label">평균 ${fmtShort(Math.round(avg))}원</span>
        </div>`;
    }

    wrap.innerHTML = html;
}

/* ============================================
 *  MONTH COMPARISON
 * ============================================ */
function renderComparison() {
    const wrap = document.getElementById('tgEtComparison');
    const prev = prevMonth(currentMonth);
    const curTxs = getMonthTx(currentMonth);
    const prevTxs = getMonthTx(prev);

    const curExpense = sumByType(curTxs, 'expense');
    const prevExpense = sumByType(prevTxs, 'expense');
    const diff = curExpense - prevExpense;

    let html = `<div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">${shortMonthLabel(prev)} 지출</div>
            <div class="value expense-c">${fmtShort(prevExpense)}원</div>
        </div>
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">${shortMonthLabel(currentMonth)} 지출</div>
            <div class="value expense-c">${fmtShort(curExpense)}원</div>
        </div>
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">증감</div>
            <div class="value ${diff > 0 ? 'negative' : 'savings-c'}">${diff > 0 ? '▲+' : '▼'}${fmtShort(Math.abs(diff))}원</div>
        </div>
    </div>`;

    // Category-level comparison
    const catSet = new Set();
    curTxs.filter(t => t.type === 'expense').forEach(t => catSet.add(t.category));
    prevTxs.filter(t => t.type === 'expense').forEach(t => catSet.add(t.category));

    if (catSet.size) {
        const catAgg = {};
        catSet.forEach(cat => {
            const c = curTxs.filter(t => t.type === 'expense' && t.category === cat).reduce((s,t) => s+t.amount, 0);
            const p = prevTxs.filter(t => t.type === 'expense' && t.category === cat).reduce((s,t) => s+t.amount, 0);
            catAgg[cat] = { cur: c, prev: p, diff: c - p };
        });

        const sorted = Object.entries(catAgg).sort((a, b) => Math.abs(b[1].diff) - Math.abs(a[1].diff));
        html += `<table class="tg-et-comp-table">
            <tr><th>카테고리</th><th>${shortMonthLabel(prev)}</th><th>${shortMonthLabel(currentMonth)}</th><th>증감</th></tr>`;
        sorted.forEach(([cat, v]) => {
            const ci = getCatInfo(cat);
            const cls = v.diff > 0 ? 'up' : (v.diff < 0 ? 'down' : '');
            const arrow = v.diff > 0 ? '▲' : (v.diff < 0 ? '▼' : '');
            html += `<tr>
                <td>${ci.emoji} ${cat}</td>
                <td>${fmtShort(v.prev)}</td>
                <td>${fmtShort(v.cur)}</td>
                <td class="${cls}">${arrow} ${fmtShort(Math.abs(v.diff))}</td>
            </tr>`;
        });
        html += '</table>';
    } else {
        html += '<div style="text-align:center;padding:20px;color:#94a3b8">비교할 데이터가 없습니다.</div>';
    }

    wrap.innerHTML = html;
}

/* ============================================
 *  TAB 3: SIX-MONTH BARS
 * ============================================ */
function renderSixMonth() {
    const wrap = document.getElementById('tgEtSixMonthBars');
    let months = [];
    let mk = currentMonth;
    for (let i = 0; i < 6; i++) {
        months.unshift(mk);
        mk = prevMonth(mk);
    }

    const data = loadData();
    let maxVal = 1;
    const monthData = months.map(m => {
        const txs = data[m] || [];
        const inc = sumByType(txs, 'income');
        const exp = sumByType(txs, 'expense');
        maxVal = Math.max(maxVal, inc, exp);
        return { month: m, income: inc, expense: exp, balance: inc - exp };
    });

    let html = '';
    monthData.forEach(d => {
        const incH = (d.income / maxVal * 100);
        const expH = (d.expense / maxVal * 100);
        const balColor = d.balance >= 0 ? '#10b981' : '#ef4444';
        html += `<div class="tg-et-dual-col">
            <div class="tg-et-dual-pair">
                <div class="tg-et-bar" style="height:${Math.max(incH, 2)}%;background:#3b82f6">
                    <div class="tg-et-bar-tooltip">수입 ${fmtShort(d.income)}원</div>
                </div>
                <div class="tg-et-bar" style="height:${Math.max(expH, 2)}%;background:#ef4444">
                    <div class="tg-et-bar-tooltip">지출 ${fmtShort(d.expense)}원</div>
                </div>
            </div>
            <div class="tg-et-dual-label">${shortMonthLabel(d.month)}</div>
            <div class="tg-et-dual-balance" style="color:${balColor}">${d.balance >= 0 ? '+' : ''}${fmtShort(d.balance)}</div>
        </div>`;
    });
    wrap.innerHTML = html;
}

/* ============================================
 *  CATEGORY MONTHLY TABLE
 * ============================================ */
function renderCatMonthTable() {
    const table = document.getElementById('tgEtCatMonthTable');
    let months = [];
    let mk = currentMonth;
    for (let i = 0; i < 6; i++) {
        months.unshift(mk);
        mk = prevMonth(mk);
    }

    const data = loadData();
    // Aggregate all expense categories across these months
    const catTotals = {};
    months.forEach(m => {
        (data[m] || []).filter(t => t.type === 'expense').forEach(t => {
            if (!catTotals[t.category]) catTotals[t.category] = {};
            catTotals[t.category][m] = (catTotals[t.category][m] || 0) + t.amount;
        });
    });

    // Top 5 by total
    const ranked = Object.entries(catTotals).map(([cat, mMap]) => {
        const total = Object.values(mMap).reduce((s, v) => s + v, 0);
        return { cat, mMap, total };
    }).sort((a, b) => b.total - a.total).slice(0, 5);

    if (!ranked.length) {
        table.innerHTML = '<tbody><tr><td style="padding:20px;text-align:center;color:#94a3b8">데이터가 없습니다.</td></tr></tbody>';
        return;
    }

    let html = '<thead><tr><th>카테고리</th>';
    months.forEach(m => html += `<th>${shortMonthLabel(m)}</th>`);
    html += '</tr></thead><tbody>';

    ranked.forEach(r => {
        const ci = getCatInfo(r.cat);
        html += `<tr><td>${ci.emoji} ${r.cat}</td>`;
        months.forEach(m => {
            const val = r.mMap[m] || 0;
            html += `<td>${val ? fmtShort(val) : '-'}</td>`;
        });
        html += '</tr>';
    });
    html += '</tbody>';
    table.innerHTML = html;
}

/* ============================================
 *  ANNUAL SUMMARY
 * ============================================ */
function renderAnnual() {
    const year = currentMonth.split('-')[0];
    document.getElementById('tgEtYear').textContent = year + '년';
    const data = loadData();

    let totalIncome = 0, totalExpense = 0;
    let monthCount = 0;
    const catAgg = {};

    for (let m = 1; m <= 12; m++) {
        const key = year + '-' + String(m).padStart(2, '0');
        const txs = data[key] || [];
        if (txs.length) monthCount++;
        totalIncome += sumByType(txs, 'income');
        totalExpense += sumByType(txs, 'expense');
        txs.filter(t => t.type === 'expense').forEach(t => {
            catAgg[t.category] = (catAgg[t.category] || 0) + t.amount;
        });
    }

    const balance = totalIncome - totalExpense;
    const avgExpense = monthCount > 0 ? Math.round(totalExpense / monthCount) : 0;

    document.getElementById('tgEtAnnual').innerHTML = `
        <div class="tg-et-annual-item"><div class="label">총 수입</div><div class="value" style="color:#3b82f6">${fmtShort(totalIncome)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">총 지출</div><div class="value" style="color:#ef4444">${fmtShort(totalExpense)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">총 잔액</div><div class="value" style="color:${balance >= 0 ? '#10b981' : '#ef4444'}">${balance >= 0 ? '+' : ''}${fmtShort(balance)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">월 평균 지출</div><div class="value" style="color:#f59e0b">${fmtShort(avgExpense)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">기록 월수</div><div class="value">${monthCount}개월</div></div>
        <div class="tg-et-annual-item"><div class="label">총 거래 건수</div><div class="value">${Object.values(data).flat().length}건</div></div>
    `;

    // Top 3 categories
    const topCats = Object.entries(catAgg).sort((a, b) => b[1] - a[1]).slice(0, 3);
    let topHtml = '';
    if (topCats.length) {
        topHtml = '<h4 style="font-size:14px;font-weight:700;margin:0 0 8px">🏅 가장 많이 쓴 카테고리 TOP 3</h4>';
        const medals = ['🥇', '🥈', '🥉'];
        topCats.forEach(([cat, amt], i) => {
            const ci = getCatInfo(cat);
            const pct = totalExpense > 0 ? (amt / totalExpense * 100).toFixed(1) : 0;
            topHtml += `<div style="display:flex;align-items:center;gap:8px;padding:6px 0;font-size:13px">
                <span>${medals[i]}</span>
                <span>${ci.emoji} ${cat}</span>
                <span style="margin-left:auto;font-weight:700;color:#ef4444">${fmtShort(amt)}원</span>
                <span style="color:#94a3b8;font-size:12px">(${pct}%)</span>
            </div>`;
        });
    }
    document.getElementById('tgEtTopCats').innerHTML = topHtml;
}

/* ============================================
 *  CSV EXPORT
 * ============================================ */
function exportCSV() {
    const data = loadData();
    let csv = '\uFEFF날짜,유형,카테고리,금액,메모\n';
    const allMonths = Object.keys(data).sort();
    let count = 0;
    allMonths.forEach(m => {
        (data[m] || []).forEach(tx => {
            const typeLabel = tx.type === 'income' ? '수입' : '지출';
            const memo = (tx.memo || '').replace(/"/g, '""');
            csv += `${tx.date},${typeLabel},${tx.category},${tx.amount},"${memo}"\n`;
            count++;
        });
    });

    if (!count) { alert('내보낼 데이터가 없습니다.'); return; }

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `가계부_${today()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
}

/* ============================================
 *  DATA RESET
 * ============================================ */
function resetData() {
    if (!confirm('정말로 모든 가계부 데이터를 삭제하시겠습니까?\n이 작업은 되돌릴 수 없습니다.')) return;
    if (!confirm('마지막 확인입니다. 모든 수입/지출 기록, 예산 설정, 고정 지출이 삭제됩니다.')) return;
    localStorage.removeItem(STORAGE_KEY);
    localStorage.removeItem(BUDGET_KEY);
    localStorage.removeItem(FIXED_KEY);
    render();
    alert('모든 데이터가 삭제되었습니다.');
}

/* ============================================
 *  PUBLIC API
 * ============================================ */
window.tgET = {
    changeMonth, switchTab, setType, addTransaction, deleteTx,
    setBudget, addFixed, deleteFixed, applyFixed,
    exportCSV, resetData
};

/* --- Boot --- */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

})();
</script>

    <?php
    return ob_get_clean();
}
