<?php
/**
 * Plugin Name: Thisgun Expense Tracker (가계부/지출 추적기)
 * Description: 클라이언트 사이드 가계부 도구 - 수입/지출 관리, 카테고리 분석, 월별 추이 (shortcode: [nalkkul_expense_tracker])
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode Registration
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_expense_tracker', 'nalkkul_expense_tracker_render' );

add_action('template_redirect', function () {
    if (is_page(844)) {
        if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
        nocache_headers();
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Accel-Expires: 0');
    }
}, 0);

function nalkkul_expense_tracker_render() {
    wp_enqueue_script('nalkkul-ledger-core', content_url('/mu-plugins/assets/expense-tracker-core.js'), array(), (string) filemtime(__DIR__.'/assets/expense-tracker-core.js'), true);
    wp_enqueue_script('nalkkul-ledger', content_url('/mu-plugins/assets/expense-tracker.js'), array('nalkkul-ledger-core'), (string) filemtime(__DIR__.'/assets/expense-tracker.js'), true);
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
.tg-et-wrap:not([data-ready]) .tg-et-panel{display:none}
.tg-et-wrap button:focus-visible,.tg-et-wrap input:focus-visible,.tg-et-wrap select:focus-visible,.tg-et-wrap textarea:focus-visible{outline:3px solid #2563eb;outline-offset:2px}
.tg-et-wrap .tg-et-tx-info{min-width:0}.tg-et-wrap .tg-et-tx-memo,.tg-et-wrap .tg-et-fixed-item .cat{overflow-wrap:anywhere}
.tg-et-wrap details input[type=file]{max-width:100%}.tg-et-wrap .tg-et-summary-item .value,.tg-et-wrap .tg-et-annual-item .value{font-size:clamp(14px,3vw,22px);overflow-wrap:anywhere}
</style>

<div class="tg-et-wrap" id="tgExpenseTracker">

    <!-- Header -->
    <div class="tg-et-header">
        <h2><span class="tg-et-icon">💰</span>가계부</h2>
        <p>회원가입 없이 사용하는 브라우저 저장형 가계부 · 계정 동기화·서버 백업 없음</p>
    </div>

    <p id="tgEtStatus" role="status" aria-live="polite" style="padding:12px 16px;overflow-wrap:anywhere">도구를 불러오는 중입니다. 이 문구가 계속 보이면 스크립트 로드가 완료되지 않아 기록을 저장할 수 없습니다.</p>
    <p style="padding:0 16px;font-size:14px">구버전 기록은 읽을 때 자동 변경하지 않습니다. 처음 저장한 뒤에도 구버전 원본은 별도로 남습니다. 개별 거래 삭제·JSON 복원은 현재 가계부만 바꾸며, 구버전 원본까지 지우려면 JSON을 별도 보관한 후 전체 초기화를 이용하세요.</p>
    <noscript><p>가계부 입력·저장·분석에는 JavaScript가 필요합니다. 아래 안내는 읽을 수 있으나 기록을 저장하지는 못합니다.</p></noscript>
    <div class="tg-et-actions">
        <button type="button" class="tg-et-btn" onclick="tgET.exportJSON()">전체 JSON 백업</button>
        <button type="button" class="tg-et-btn" onclick="tgET.reloadStored()">저장 자료 다시 읽기</button>
        <button type="button" class="tg-et-btn" onclick="tgET.exportRaw()">원본 구조 파일 보관</button>
    </div>
    <details class="tg-et-card">
        <summary>JSON 전체 복원 — 모든 월의 현재 자료를 교체합니다</summary>
        <p>2MiB 이하의 이 도구 JSON 백업만 지원합니다. CSV는 열람용으로 복원할 수 없습니다. 파일은 서버로 업로드하지 않습니다.</p>
        <label for="tgEtImportFile">복원할 JSON 파일</label>
        <input id="tgEtImportFile" type="file" accept=".json,application/json">
        <p id="tgEtImportPreview" role="status" aria-live="polite"></p>
        <label><input id="tgEtImportAck" type="checkbox">현재 자료를 별도 JSON으로 보관했고 전체 교체임을 확인했습니다.</label>
        <button type="button" class="tg-et-btn" id="tgEtRestore" disabled onclick="tgET.restoreJSON()">미리본 자료로 전체 복원</button>
        <button type="button" class="tg-et-btn" onclick="tgET.cancelImport()">복원 취소</button>
    </details>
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
                        <label for="tgEtDate">날짜</label>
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
                        <label for="tgEtAmount">금액 (원)</label>
                        <input type="text" id="tgEtAmount" placeholder="50,000" inputmode="numeric">
                    </div>
                    <div class="tg-et-field">
                        <label for="tgEtCategory">카테고리</label>
                        <select id="tgEtCategory"></select>
                    </div>
                </div>
                <div class="tg-et-field tg-et-form-full">
                    <label for="tgEtMemo">메모 (선택·최대 2,000자)</label>
                    <textarea id="tgEtMemo" maxlength="2000" placeholder="간단한 메모를 입력하세요"></textarea>
                </div>
                <button class="tg-et-btn-add" onclick="tgET.addTransaction()">➕ 추가하기</button>
            </div>
        </div>

        <!-- Actions -->
        <div class="tg-et-actions" style="padding:0">
            <button class="tg-et-btn" onclick="tgET.exportCSV()">📥 거래 열람용 CSV</button>
            <button class="tg-et-btn danger" onclick="tgET.resetData()">🗑️ 데이터 초기화</button>
        </div>

        <!-- Budget Setting -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🎯</span>월 예산 설정</h3>
            <div class="tg-et-budget-set">
                <input type="text" id="tgEtBudgetInput" aria-label="선택한 월 예산 (원)" placeholder="2,000,000" inputmode="numeric">
                <button onclick="tgET.setBudget()">설정</button>
                <span id="tgEtBudgetDisplay"></span>
            </div>
        </div>

        <!-- Fixed Expenses -->
        <div class="tg-et-card">
            <h3><span class="tg-et-emoji">🔄</span>고정 지출 관리</h3>
            <p style="font-size:13px;color:#64748b;margin:0 0 8px">설정만으로 거래가 추가되지는 않습니다. 선택한 월에 수동 적용하며 같은 항목은 중복 적용하지 않습니다. 실제 자동 이체 기능은 없습니다.</p>
            <div class="tg-et-fixed-add">
                <select id="tgEtFixedCat" aria-label="고정 지출 카테고리">
                    <option value="주거비">🏠 주거비</option>
                    <option value="통신비">📱 통신비</option>
                    <option value="보험">🛡️ 보험</option>
                    <option value="교통비">🚌 교통비</option>
                    <option value="교육">📚 교육</option>
                    <option value="저축/투자">💎 저축/투자</option>
                    <option value="기타지출">📦 기타지출</option>
                </select>
                <input type="text" id="tgEtFixedAmt" aria-label="고정 지출 금액 (원)" placeholder="금액" inputmode="numeric">
                <input type="text" id="tgEtFixedMemo" maxlength="1900" aria-label="고정 지출 메모" placeholder="메모">
                <button onclick="tgET.addFixed()">등록</button>
            </div>
            <div class="tg-et-fixed-list" id="tgEtFixedList"></div>
            <button class="tg-et-btn" style="margin-top:10px;font-size:12px" onclick="tgET.applyFixed()">📋 선택한 월에 고정지출 적용</button>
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
            <h3><span class="tg-et-emoji">💳</span>선택한 월 요약</h3>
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


    <?php
    return ob_get_clean();
}
