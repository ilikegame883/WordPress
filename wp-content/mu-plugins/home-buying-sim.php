<?php
/**
 * Plugin Name: Thisgun Home Buying Simulator
 * Description: 내집마련 종합 시뮬레이터 (취득세 + 중개수수료 + 대출상환 + 청약가점)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_home_buying]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_home_buying', function() {
    ob_start();
    ?>
    <style>
    /* ── Reset & Container ── */
    .tg-hbs{max-width:900px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif;color:#1f2937}
    .tg-hbs *{box-sizing:border-box}
    .tg-hbs input[type=number]{-moz-appearance:textfield}
    .tg-hbs input[type=number]::-webkit-outer-spin-button,
    .tg-hbs input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}

    /* ── Hero ── */
    .tg-hbs-hero{background:linear-gradient(135deg,#9a3412 0%,#ea580c 100%);border-radius:16px;padding:36px 28px;margin-bottom:28px;color:#fff;position:relative;overflow:hidden}
    .tg-hbs-hero::after{content:'🏠';position:absolute;right:20px;top:50%;transform:translateY(-50%);font-size:64px;opacity:.15}
    .tg-hbs-hero h2{margin:0 0 6px;font-size:26px;font-weight:800;color:#fff}
    .tg-hbs-hero p{margin:0;font-size:14px;color:rgba(255,255,255,.75)}

    /* ── Section Card ── */
    .tg-hbs-card{background:#fff;border-radius:14px;padding:24px;margin-bottom:20px;box-shadow:0 1px 10px rgba(0,0,0,.06);border:1px solid #f0f0f0}
    .tg-hbs-card h3{margin:0 0 18px;font-size:17px;font-weight:700;color:#9a3412;display:flex;align-items:center;gap:8px}
    .tg-hbs-card h3 .tg-hbs-icon{width:28px;height:28px;border-radius:8px;background:#fff7ed;display:flex;align-items:center;justify-content:center;font-size:15px}

    /* ── Form Grid ── */
    .tg-hbs-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px}
    .tg-hbs-field{display:flex;flex-direction:column;gap:5px}
    .tg-hbs-field label{font-size:13px;font-weight:600;color:#555}
    .tg-hbs-field label .tg-hbs-hint{font-weight:400;color:#999;font-size:11px;margin-left:4px}
    .tg-hbs-field input,.tg-hbs-field select{padding:10px 14px;border:1px solid #d4d4d8;border-radius:8px;font-size:14px;background:#fff;color:#1f2937;transition:border-color .2s}
    .tg-hbs-field input:focus,.tg-hbs-field select:focus{outline:none;border-color:#ea580c;box-shadow:0 0 0 3px rgba(234,88,12,.1)}
    .tg-hbs-field-full{grid-column:1/-1}

    /* ── Slider ── */
    .tg-hbs-slider-wrap{display:flex;align-items:center;gap:12px}
    .tg-hbs-slider-wrap input[type=range]{flex:1;-webkit-appearance:none;height:6px;border-radius:3px;background:#e5e7eb;outline:none}
    .tg-hbs-slider-wrap input[type=range]::-webkit-slider-thumb{-webkit-appearance:none;width:20px;height:20px;border-radius:50%;background:#ea580c;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,.2)}
    .tg-hbs-slider-wrap input[type=range]::-moz-range-thumb{width:20px;height:20px;border-radius:50%;background:#ea580c;cursor:pointer;border:none}
    .tg-hbs-slider-val{min-width:70px;text-align:right;font-size:14px;font-weight:700;color:#ea580c}

    /* ── Radio group ── */
    .tg-hbs-radio-group{display:flex;flex-wrap:wrap;gap:8px}
    .tg-hbs-radio-group label{padding:8px 16px;border-radius:8px;border:1px solid #d4d4d8;font-size:13px;cursor:pointer;transition:all .2s;font-weight:500;color:#555}
    .tg-hbs-radio-group label:hover{border-color:#ea580c;color:#ea580c}
    .tg-hbs-radio-group input{display:none}
    .tg-hbs-radio-group input:checked+span{color:#fff}
    .tg-hbs-radio-group label:has(input:checked){background:#ea580c;border-color:#ea580c;color:#fff}

    /* ── Checkbox toggle ── */
    .tg-hbs-toggle{display:flex;align-items:center;gap:10px;cursor:pointer;font-size:14px;color:#555;padding:6px 0}
    .tg-hbs-toggle-track{width:44px;height:24px;border-radius:12px;background:#d4d4d8;position:relative;transition:background .2s;flex-shrink:0}
    .tg-hbs-toggle-track::after{content:'';position:absolute;left:2px;top:2px;width:20px;height:20px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,.15)}
    .tg-hbs-toggle input{display:none}
    .tg-hbs-toggle input:checked~.tg-hbs-toggle-track{background:#ea580c}
    .tg-hbs-toggle input:checked~.tg-hbs-toggle-track::after{transform:translateX(20px)}

    /* ── Collapsible ── */
    .tg-hbs-collapse-btn{background:none;border:1px solid #d4d4d8;border-radius:10px;padding:10px 18px;font-size:14px;font-weight:600;color:#555;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all .2s;width:100%}
    .tg-hbs-collapse-btn:hover{border-color:#ea580c;color:#ea580c}
    .tg-hbs-collapse-btn .tg-hbs-arrow{transition:transform .3s;display:inline-block}
    .tg-hbs-collapse-btn.active .tg-hbs-arrow{transform:rotate(180deg)}
    .tg-hbs-collapse-body{max-height:0;overflow:hidden;transition:max-height .4s ease}
    .tg-hbs-collapse-body.open{max-height:600px}

    /* ── Calculate Button ── */
    .tg-hbs-calc-btn{width:100%;padding:16px;border:none;border-radius:12px;background:linear-gradient(135deg,#ea580c,#f97316);color:#fff;font-size:17px;font-weight:800;cursor:pointer;transition:transform .15s,box-shadow .15s;margin:8px 0 24px}
    .tg-hbs-calc-btn:hover{transform:translateY(-1px);box-shadow:0 4px 16px rgba(234,88,12,.35)}
    .tg-hbs-calc-btn:active{transform:translateY(0)}

    /* ── Results ── */
    .tg-hbs-results{display:none}

    /* Total card */
    .tg-hbs-total{background:linear-gradient(135deg,#9a3412,#ea580c);border-radius:16px;padding:28px;color:#fff;margin-bottom:20px;text-align:center}
    .tg-hbs-total-label{font-size:14px;color:rgba(255,255,255,.7);margin-bottom:4px}
    .tg-hbs-total-amount{font-size:36px;font-weight:900;margin:0}
    .tg-hbs-total-sub{font-size:13px;color:rgba(255,255,255,.6);margin-top:6px}

    /* Summary grid */
    .tg-hbs-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px}
    .tg-hbs-summary-item{background:#fff;border-radius:12px;padding:16px;border:1px solid #f0f0f0;box-shadow:0 1px 6px rgba(0,0,0,.04)}
    .tg-hbs-summary-item dt{font-size:12px;color:#888;margin-bottom:4px;font-weight:500}
    .tg-hbs-summary-item dd{font-size:18px;font-weight:800;color:#1f2937;margin:0}
    .tg-hbs-summary-item dd .tg-hbs-unit{font-size:12px;font-weight:500;color:#888;margin-left:2px}
    .tg-hbs-summary-item.highlight{border-color:#fed7aa;background:#fff7ed}
    .tg-hbs-summary-item.highlight dd{color:#ea580c}

    /* Bar chart */
    .tg-hbs-chart{background:#fff;border-radius:14px;padding:24px;margin-bottom:20px;border:1px solid #f0f0f0;box-shadow:0 1px 6px rgba(0,0,0,.04)}
    .tg-hbs-chart h3{margin:0 0 16px;font-size:16px;font-weight:700;color:#333}
    .tg-hbs-bar-row{display:flex;align-items:center;gap:12px;margin-bottom:10px}
    .tg-hbs-bar-label{min-width:80px;font-size:12px;font-weight:600;color:#555;text-align:right}
    .tg-hbs-bar-track{flex:1;background:#f3f4f6;border-radius:6px;height:28px;overflow:hidden;position:relative}
    .tg-hbs-bar-fill{height:100%;border-radius:6px;display:flex;align-items:center;justify-content:flex-end;padding:0 8px;font-size:11px;font-weight:700;color:#fff;transition:width .6s ease;min-width:2%}
    .tg-hbs-bar-fill.c1{background:linear-gradient(90deg,#ea580c,#f97316)}
    .tg-hbs-bar-fill.c2{background:linear-gradient(90deg,#0284c7,#38bdf8)}
    .tg-hbs-bar-fill.c3{background:linear-gradient(90deg,#059669,#34d399)}
    .tg-hbs-bar-fill.c4{background:linear-gradient(90deg,#7c3aed,#a78bfa)}

    /* Schedule table */
    .tg-hbs-schedule{background:#fff;border-radius:14px;padding:24px;margin-bottom:20px;border:1px solid #f0f0f0;box-shadow:0 1px 6px rgba(0,0,0,.04);overflow-x:auto}
    .tg-hbs-schedule h3{margin:0 0 16px;font-size:16px;font-weight:700;color:#333}
    .tg-hbs-schedule table{width:100%;border-collapse:collapse;min-width:500px}
    .tg-hbs-schedule th{background:#fff7ed;padding:10px 12px;font-size:12px;font-weight:600;color:#9a3412;text-align:right;border-bottom:2px solid #fed7aa;white-space:nowrap}
    .tg-hbs-schedule th:first-child{text-align:center;width:50px}
    .tg-hbs-schedule td{padding:10px 12px;font-size:13px;color:#333;text-align:right;border-bottom:1px solid #f3f4f6}
    .tg-hbs-schedule td:first-child{text-align:center;color:#888;font-weight:600}
    .tg-hbs-schedule tr:hover td{background:#fffbeb}
    .tg-hbs-more-btn{display:block;width:100%;padding:12px;border:1px solid #d4d4d8;border-radius:10px;background:none;font-size:14px;font-weight:600;color:#555;cursor:pointer;margin-top:12px;transition:all .2s}
    .tg-hbs-more-btn:hover{border-color:#ea580c;color:#ea580c}

    /* Cheongnyak */
    .tg-hbs-cheong{background:#fff;border-radius:14px;padding:24px;margin-bottom:20px;border:1px solid #f0f0f0;box-shadow:0 1px 6px rgba(0,0,0,.04);display:none}
    .tg-hbs-cheong h3{margin:0 0 16px;font-size:16px;font-weight:700;color:#333}
    .tg-hbs-cheong-score{text-align:center;margin-bottom:16px}
    .tg-hbs-cheong-big{font-size:48px;font-weight:900;color:#ea580c}
    .tg-hbs-cheong-max{font-size:20px;font-weight:500;color:#888}
    .tg-hbs-cheong-grade{display:inline-block;margin-top:8px;padding:6px 18px;border-radius:20px;font-size:14px;font-weight:700;color:#fff}
    .tg-hbs-cheong-breakdown{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
    .tg-hbs-cheong-cat{text-align:center;padding:12px;border-radius:10px;background:#f9fafb}
    .tg-hbs-cheong-cat dt{font-size:12px;color:#888;margin-bottom:4px}
    .tg-hbs-cheong-cat dd{font-size:20px;font-weight:800;color:#333;margin:0}

    /* Monthly detail */
    .tg-hbs-monthly{background:#fff7ed;border-radius:14px;padding:20px;margin-bottom:20px;border:1px solid #fed7aa;text-align:center}
    .tg-hbs-monthly-label{font-size:13px;color:#9a3412;font-weight:600;margin-bottom:4px}
    .tg-hbs-monthly-amount{font-size:32px;font-weight:900;color:#ea580c}
    .tg-hbs-monthly-detail{display:flex;justify-content:center;gap:24px;margin-top:8px;font-size:13px;color:#555}

    /* SEO */
    .tg-hbs-seo{background:#fff;border-radius:14px;padding:28px;margin-top:24px;border:1px solid #f0f0f0;box-shadow:0 1px 6px rgba(0,0,0,.04);font-size:14px;line-height:1.9;color:#444}
    .tg-hbs-seo h3{font-size:19px;font-weight:800;color:#9a3412;margin:0 0 16px}
    .tg-hbs-seo h4{font-size:15px;font-weight:700;color:#333;margin:20px 0 8px}
    .tg-hbs-seo ul{margin:8px 0;padding-left:20px}
    .tg-hbs-seo li{margin-bottom:4px}
    .tg-hbs-seo details{margin:12px 0;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden}
    .tg-hbs-seo details summary{padding:12px 16px;font-weight:600;cursor:pointer;background:#f9fafb;font-size:14px}
    .tg-hbs-seo details[open] summary{border-bottom:1px solid #e5e7eb}
    .tg-hbs-seo details .tg-hbs-faq-body{padding:14px 16px;font-size:14px;line-height:1.8}

    /* ── Mobile ── */
    @media(max-width:640px){
        .tg-hbs-hero{padding:24px 18px}
        .tg-hbs-hero h2{font-size:20px}
        .tg-hbs-hero::after{font-size:40px;right:12px}
        .tg-hbs-card{padding:18px}
        .tg-hbs-grid{grid-template-columns:1fr}
        .tg-hbs-total-amount{font-size:26px}
        .tg-hbs-summary{grid-template-columns:repeat(2,1fr)}
        .tg-hbs-cheong-breakdown{grid-template-columns:1fr}
        .tg-hbs-bar-label{min-width:60px;font-size:11px}
        .tg-hbs-monthly-amount{font-size:24px}
    }

    /* ── Dark Mode ── */
    body.dark-mode .tg-hbs{color:#e5e7eb}
    body.dark-mode .tg-hbs-hero{background:linear-gradient(135deg,#431407 0%,#9a3412 100%)}
    body.dark-mode .tg-hbs-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hbs-card h3{color:#fb923c}
    body.dark-mode .tg-hbs-card h3 .tg-hbs-icon{background:#292524}
    body.dark-mode .tg-hbs-field label{color:#a1a1aa}
    body.dark-mode .tg-hbs-field input,
    body.dark-mode .tg-hbs-field select{background:#111827;border-color:#374151;color:#e5e7eb}
    body.dark-mode .tg-hbs-radio-group label{border-color:#4b5563;color:#a1a1aa}
    body.dark-mode .tg-hbs-radio-group label:has(input:checked){background:#ea580c;border-color:#ea580c;color:#fff}
    body.dark-mode .tg-hbs-toggle-track{background:#4b5563}
    body.dark-mode .tg-hbs-collapse-btn{border-color:#4b5563;color:#a1a1aa}
    body.dark-mode .tg-hbs-slider-wrap input[type=range]{background:#374151}
    body.dark-mode .tg-hbs-calc-btn{background:linear-gradient(135deg,#c2410c,#ea580c)}
    body.dark-mode .tg-hbs-total{background:linear-gradient(135deg,#431407,#9a3412)}
    body.dark-mode .tg-hbs-summary-item{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hbs-summary-item dt{color:#71717a}
    body.dark-mode .tg-hbs-summary-item dd{color:#e5e7eb}
    body.dark-mode .tg-hbs-summary-item.highlight{background:#292524;border-color:#9a3412}
    body.dark-mode .tg-hbs-summary-item.highlight dd{color:#fb923c}
    body.dark-mode .tg-hbs-chart{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hbs-chart h3{color:#e5e7eb}
    body.dark-mode .tg-hbs-bar-label{color:#a1a1aa}
    body.dark-mode .tg-hbs-bar-track{background:#374151}
    body.dark-mode .tg-hbs-schedule{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hbs-schedule h3{color:#e5e7eb}
    body.dark-mode .tg-hbs-schedule th{background:#292524;color:#fb923c;border-color:#9a3412}
    body.dark-mode .tg-hbs-schedule td{color:#d4d4d8;border-color:#374151}
    body.dark-mode .tg-hbs-schedule tr:hover td{background:#292524}
    body.dark-mode .tg-hbs-more-btn{border-color:#4b5563;color:#a1a1aa}
    body.dark-mode .tg-hbs-cheong{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hbs-cheong h3{color:#e5e7eb}
    body.dark-mode .tg-hbs-cheong-cat{background:#292524}
    body.dark-mode .tg-hbs-cheong-cat dd{color:#e5e7eb}
    body.dark-mode .tg-hbs-monthly{background:#292524;border-color:#9a3412}
    body.dark-mode .tg-hbs-monthly-label{color:#fb923c}
    body.dark-mode .tg-hbs-monthly-detail{color:#a1a1aa}
    body.dark-mode .tg-hbs-seo{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-hbs-seo h3{color:#fb923c}
    body.dark-mode .tg-hbs-seo h4{color:#e5e7eb}
    body.dark-mode .tg-hbs-seo details{border-color:#374151}
    body.dark-mode .tg-hbs-seo details summary{background:#292524;color:#e5e7eb}
    body.dark-mode .tg-hbs-seo details[open] summary{border-color:#374151}
    body.dark-mode .tg-hbs-seo details .tg-hbs-faq-body{color:#a1a1aa}
    </style>

    <div class="tg-hbs">

        <!-- Hero -->
        <div class="tg-hbs-hero">
            <h2>내집마련 종합 시뮬레이터</h2>
            <p>매매가 입력 한 번으로 취득세, 중개수수료, 대출이자, 월 상환액까지 한눈에 확인하세요.</p>
        </div>

        <!-- Section 1: 매매 정보 -->
        <div class="tg-hbs-card">
            <h3><span class="tg-hbs-icon">🏠</span> 매매 정보</h3>
            <div class="tg-hbs-grid">
                <div class="tg-hbs-field">
                    <label>매매가격 <span class="tg-hbs-hint">(만원)</span></label>
                    <input type="number" id="hbs-price" placeholder="예: 50000" value="">
                </div>
                <div class="tg-hbs-field">
                    <label>주택 유형</label>
                    <select id="hbs-type">
                        <option value="apt">아파트</option>
                        <option value="multi">다세대</option>
                        <option value="officetel">오피스텔</option>
                        <option value="detached">단독주택</option>
                    </select>
                </div>
                <div class="tg-hbs-field">
                    <label>주택 수 <span class="tg-hbs-hint">(취득세율 결정)</span></label>
                    <div class="tg-hbs-radio-group">
                        <label><input type="radio" name="hbs-count" value="1" checked><span>1주택</span></label>
                        <label><input type="radio" name="hbs-count" value="2"><span>2주택</span></label>
                        <label><input type="radio" name="hbs-count" value="3"><span>3주택 이상</span></label>
                    </div>
                </div>
                <div class="tg-hbs-field">
                    <label>전용면적 <span class="tg-hbs-hint">(㎡)</span></label>
                    <input type="number" id="hbs-area" placeholder="예: 84" value="84">
                </div>
                <div class="tg-hbs-field">
                    <label>조정대상지역 여부</label>
                    <label class="tg-hbs-toggle">
                        <input type="checkbox" id="hbs-regulated">
                        <span class="tg-hbs-toggle-track"></span>
                        <span>조정대상지역</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Section 2: 자금 계획 -->
        <div class="tg-hbs-card">
            <h3><span class="tg-hbs-icon">💰</span> 자금 계획</h3>
            <div class="tg-hbs-grid">
                <div class="tg-hbs-field">
                    <label>자기자금 <span class="tg-hbs-hint">(만원)</span></label>
                    <input type="number" id="hbs-cash" placeholder="예: 20000" value="">
                </div>
                <div class="tg-hbs-field">
                    <label>대출 금액 <span class="tg-hbs-hint">(자동 계산, 만원)</span></label>
                    <input type="number" id="hbs-loan" placeholder="매매가 - 자기자금" readonly style="background:#f9fafb;cursor:not-allowed">
                </div>
                <div class="tg-hbs-field tg-hbs-field-full">
                    <label>대출 금리 <span class="tg-hbs-hint">(%)</span></label>
                    <div class="tg-hbs-slider-wrap">
                        <input type="range" id="hbs-rate-slider" min="1" max="10" step="0.1" value="3.5">
                        <span class="tg-hbs-slider-val" id="hbs-rate-val">3.5%</span>
                    </div>
                </div>
                <div class="tg-hbs-field tg-hbs-field-full">
                    <label>대출 기간 <span class="tg-hbs-hint">(년)</span></label>
                    <div class="tg-hbs-slider-wrap">
                        <input type="range" id="hbs-term-slider" min="5" max="40" step="1" value="30">
                        <span class="tg-hbs-slider-val" id="hbs-term-val">30년</span>
                    </div>
                </div>
                <div class="tg-hbs-field">
                    <label>상환 방식</label>
                    <div class="tg-hbs-radio-group">
                        <label><input type="radio" name="hbs-repay" value="equal_payment" checked><span>원리금균등</span></label>
                        <label><input type="radio" name="hbs-repay" value="equal_principal"><span>원금균등</span></label>
                        <label><input type="radio" name="hbs-repay" value="bullet"><span>만기일시</span></label>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: 청약 가점 (collapsible) -->
        <div class="tg-hbs-card">
            <button type="button" class="tg-hbs-collapse-btn" id="hbs-cheong-toggle">
                <span class="tg-hbs-icon">📋</span> 청약 가점 계산 (선택)
                <span class="tg-hbs-arrow" style="margin-left:auto">▼</span>
            </button>
            <div class="tg-hbs-collapse-body" id="hbs-cheong-body">
                <div style="padding-top:18px">
                    <div class="tg-hbs-grid">
                        <div class="tg-hbs-field">
                            <label>무주택기간 <span class="tg-hbs-hint">(년, 0~15)</span></label>
                            <select id="hbs-homeless">
                                <option value="-1">선택 안 함</option>
                                <option value="0">1년 미만</option>
                                <option value="1">1년</option>
                                <option value="2">2년</option>
                                <option value="3">3년</option>
                                <option value="4">4년</option>
                                <option value="5">5년</option>
                                <option value="6">6년</option>
                                <option value="7">7년</option>
                                <option value="8">8년</option>
                                <option value="9">9년</option>
                                <option value="10">10년</option>
                                <option value="11">11년</option>
                                <option value="12">12년</option>
                                <option value="13">13년</option>
                                <option value="14">14년</option>
                                <option value="15">15년 이상</option>
                            </select>
                        </div>
                        <div class="tg-hbs-field">
                            <label>부양가족 수 <span class="tg-hbs-hint">(0~6명 이상)</span></label>
                            <select id="hbs-dependents">
                                <option value="-1">선택 안 함</option>
                                <option value="0">0명 (본인만)</option>
                                <option value="1">1명</option>
                                <option value="2">2명</option>
                                <option value="3">3명</option>
                                <option value="4">4명</option>
                                <option value="5">5명</option>
                                <option value="6">6명 이상</option>
                            </select>
                        </div>
                        <div class="tg-hbs-field">
                            <label>청약통장 가입기간 <span class="tg-hbs-hint">(년, 0~15)</span></label>
                            <select id="hbs-savings">
                                <option value="-1">선택 안 함</option>
                                <option value="0">6개월 미만</option>
                                <option value="0.5">6~12개월</option>
                                <option value="1">1년</option>
                                <option value="2">2년</option>
                                <option value="3">3년</option>
                                <option value="4">4년</option>
                                <option value="5">5년</option>
                                <option value="6">6년</option>
                                <option value="7">7년</option>
                                <option value="8">8년</option>
                                <option value="9">9년</option>
                                <option value="10">10년</option>
                                <option value="11">11년</option>
                                <option value="12">12년</option>
                                <option value="13">13년</option>
                                <option value="14">14년</option>
                                <option value="15">15년 이상</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calculate -->
        <button type="button" class="tg-hbs-calc-btn" id="hbs-calculate">계산하기</button>

        <!-- Results -->
        <div class="tg-hbs-results" id="hbs-results">

            <!-- Total -->
            <div class="tg-hbs-total">
                <div class="tg-hbs-total-label">총 필요자금 (매매가 + 부대비용)</div>
                <p class="tg-hbs-total-amount" id="hbs-total-amount">0원</p>
                <div class="tg-hbs-total-sub" id="hbs-total-sub"></div>
            </div>

            <!-- Monthly -->
            <div class="tg-hbs-monthly">
                <div class="tg-hbs-monthly-label">월 상환액</div>
                <div class="tg-hbs-monthly-amount" id="hbs-monthly-amount">0원</div>
                <div class="tg-hbs-monthly-detail" id="hbs-monthly-detail"></div>
            </div>

            <!-- Summary -->
            <div class="tg-hbs-summary" id="hbs-summary"></div>

            <!-- Bar chart -->
            <div class="tg-hbs-chart">
                <h3>비용 구성 비교</h3>
                <div id="hbs-bars"></div>
            </div>

            <!-- Schedule -->
            <div class="tg-hbs-schedule">
                <h3>월별 상환 스케줄</h3>
                <table>
                    <thead>
                        <tr>
                            <th>회차</th>
                            <th>월 상환액</th>
                            <th>원금</th>
                            <th>이자</th>
                            <th>잔액</th>
                        </tr>
                    </thead>
                    <tbody id="hbs-schedule-body"></tbody>
                </table>
                <button type="button" class="tg-hbs-more-btn" id="hbs-more-btn" style="display:none">전체 상환 스케줄 보기 ▼</button>
            </div>

            <!-- Cheongnyak result -->
            <div class="tg-hbs-cheong" id="hbs-cheong-result">
                <h3>청약 가점 결과</h3>
                <div class="tg-hbs-cheong-score">
                    <span class="tg-hbs-cheong-big" id="hbs-cheong-score">0</span>
                    <span class="tg-hbs-cheong-max"> / 84점</span>
                    <br>
                    <span class="tg-hbs-cheong-grade" id="hbs-cheong-grade"></span>
                </div>
                <div class="tg-hbs-cheong-breakdown" id="hbs-cheong-breakdown"></div>
            </div>
        </div>

        <!-- SEO content -->
        <div class="tg-hbs-seo">
            <h3>내집마련 가이드</h3>
            <p>내 집을 마련할 때는 매매가격 외에도 여러 부대비용이 발생합니다. 취득세, 중개수수료, 대출이자 등을 미리 계산해두지 않으면 예산 초과로 낭패를 볼 수 있습니다. 이 시뮬레이터는 한 번의 입력으로 모든 비용을 통합 계산하여 실질적인 내집마련 비용을 파악할 수 있도록 도와줍니다.</p>

            <h4>취득세란?</h4>
            <p>취득세는 부동산을 취득할 때 납부하는 지방세입니다. 주택 수, 매매가격, 조정대상지역 여부에 따라 세율이 달라집니다. 1주택자의 경우 6억 이하 1%, 6~9억 구간은 점진적으로, 9억 초과 시 3%가 적용됩니다. 다주택자는 조정대상지역에서 8~12%까지 중과될 수 있으므로 반드시 사전에 확인해야 합니다.</p>

            <h4>중개수수료 (복비)</h4>
            <p>부동산 중개수수료는 거래금액에 따라 요율과 한도가 정해져 있습니다. 매매가 2억~9억 구간은 0.4%, 9억~12억은 0.5%, 15억 이상은 0.7%가 적용됩니다. 중개수수료는 협의가 가능하지만, 법정 상한 요율을 초과할 수 없습니다.</p>

            <h4>대출 상환 방식 비교</h4>
            <ul>
                <li><strong>원리금균등상환</strong>: 매달 동일한 금액을 납부합니다. 초기에는 이자 비중이 높고, 갈수록 원금 비중이 높아집니다. 매달 같은 금액이므로 가계 계획이 수월합니다.</li>
                <li><strong>원금균등상환</strong>: 매달 동일한 원금에 잔액에 대한 이자를 더합니다. 초기 상환 부담이 크지만, 총 이자 부담은 원리금균등보다 적습니다.</li>
                <li><strong>만기일시상환</strong>: 대출 기간 동안 이자만 납부하고 만기에 원금을 한꺼번에 상환합니다. 월 부담은 적지만 총 이자가 가장 많습니다.</li>
            </ul>

            <h4>자주 묻는 질문 (FAQ)</h4>
            <details>
                <summary>취득세 감면은 어떤 경우에 받나요?</summary>
                <div class="tg-hbs-faq-body">생애 최초 주택 구입 시 최대 200만원 한도에서 취득세 감면을 받을 수 있습니다. 전용 85㎡ 이하 주택은 농어촌특별세가 비과세됩니다. 신혼부부, 다자녀 가구 등 추가 감면 제도도 있으니 해당 지자체에 확인해보세요.</div>
            </details>
            <details>
                <summary>조정대상지역이란 무엇인가요?</summary>
                <div class="tg-hbs-faq-body">정부가 부동산 과열을 억제하기 위해 지정하는 지역으로, 주택담보대출 규제, 다주택자 취득세 중과, 양도세 중과 등이 적용됩니다. 지정 여부는 국토교통부 고시를 통해 확인할 수 있으며, 수시로 변경될 수 있습니다.</div>
            </details>
            <details>
                <summary>청약 가점이 높으면 무조건 당첨되나요?</summary>
                <div class="tg-hbs-faq-body">청약 가점은 무주택기간(최대 32점), 부양가족 수(최대 35점), 청약통장 가입기간(최대 17점)으로 84점 만점입니다. 인기 지역 아파트는 보통 60점 이상이어야 당첨 가능성이 있으며, 70점 이상이면 경쟁력이 높다고 볼 수 있습니다. 다만 가점은 1순위 청약에서만 적용되고, 특별공급이나 추첨제 물량은 별도입니다.</div>
            </details>
            <details>
                <summary>LTV, DTI, DSR은 무엇인가요?</summary>
                <div class="tg-hbs-faq-body">LTV(담보인정비율)는 주택 가격 대비 대출 가능 비율, DTI(총부채상환비율)는 연소득 대비 연간 원리금 상환액 비율, DSR(총부채원리금상환비율)은 모든 대출의 원리금을 포함한 비율입니다. 규제지역에서는 LTV 40~50%, DSR 40% 등의 제한이 있어 소득에 따라 대출 한도가 결정됩니다.</div>
            </details>
        </div>

    </div><!-- /.tg-hbs -->

    <script>
    (function(){
        /* ── DOM refs ── */
        const $ = id => document.getElementById(id);
        const priceEl   = $('hbs-price');
        const cashEl    = $('hbs-cash');
        const loanEl    = $('hbs-loan');
        const areaEl    = $('hbs-area');
        const regEl     = $('hbs-regulated');
        const rateSlider= $('hbs-rate-slider');
        const rateVal   = $('hbs-rate-val');
        const termSlider= $('hbs-term-slider');
        const termVal   = $('hbs-term-val');

        /* ── Auto-calc loan ── */
        function updateLoan(){
            const p = parseFloat(priceEl.value)||0;
            const c = parseFloat(cashEl.value)||0;
            loanEl.value = Math.max(0, p - c);
        }
        priceEl.addEventListener('input', updateLoan);
        cashEl.addEventListener('input', updateLoan);

        /* ── Sliders ── */
        rateSlider.addEventListener('input', function(){
            rateVal.textContent = this.value + '%';
        });
        termSlider.addEventListener('input', function(){
            termVal.textContent = this.value + '년';
        });

        /* ── Collapse toggle ── */
        const cheongToggle = $('hbs-cheong-toggle');
        const cheongBody   = $('hbs-cheong-body');
        cheongToggle.addEventListener('click', function(){
            this.classList.toggle('active');
            cheongBody.classList.toggle('open');
        });

        /* ── Formatters ── */
        function fmtMan(v){
            v = Math.round(v);
            if(v >= 10000) return (v/10000).toFixed(v%10000===0?0:1) + '억';
            return v.toLocaleString('ko-KR');
        }
        function fmtWon(v){
            v = Math.round(v);
            return v.toLocaleString('ko-KR') + '만원';
        }
        function fmtFullWon(v){
            v = Math.round(v);
            if(v >= 10000){
                const uk = Math.floor(v/10000);
                const rest = v % 10000;
                if(rest === 0) return uk.toLocaleString('ko-KR') + '억원';
                return uk.toLocaleString('ko-KR') + '억 ' + rest.toLocaleString('ko-KR') + '만원';
            }
            return v.toLocaleString('ko-KR') + '만원';
        }

        /* ── 취득세 계산 ── */
        function calcAcqTax(priceMan, houseCount, regulated){
            const price = priceMan; /* 만원 단위 */
            let rate = 0;
            if(houseCount === 1){
                if(price <= 60000) rate = 0.01;
                else if(price <= 90000){
                    rate = (price * 2 / 30000 - 3) / 100;
                    rate = Math.min(Math.max(rate, 0.01), 0.03);
                }
                else rate = 0.03;
            } else if(houseCount === 2){
                if(regulated) rate = 0.08;
                else {
                    if(price <= 60000) rate = 0.01;
                    else if(price <= 90000) rate = 0.02;
                    else rate = 0.03;
                }
            } else {
                if(regulated) rate = 0.12;
                else rate = 0.08;
            }
            return { tax: Math.round(price * rate), rate: rate };
        }

        /* ── 중개수수료 계산 ── */
        function calcBrokerage(priceMan){
            const p = priceMan;
            if(p < 5000)       return Math.min(Math.round(p * 0.006), 25);
            if(p < 20000)      return Math.min(Math.round(p * 0.005), 80);
            if(p < 90000)      return Math.round(p * 0.004);
            if(p < 120000)     return Math.round(p * 0.005);
            if(p < 150000)     return Math.round(p * 0.006);
            return Math.round(p * 0.007);
        }

        /* ── 대출 상환 계산 ── */
        function calcLoan(loanMan, annualRate, years, method){
            const P = loanMan;
            const r = annualRate / 100 / 12;
            const n = years * 12;
            let schedule = [];
            let totalInterest = 0;
            let monthlyFirst = 0;

            if(method === 'equal_payment' && r > 0){
                const M = P * r * Math.pow(1+r, n) / (Math.pow(1+r, n) - 1);
                monthlyFirst = M;
                let balance = P;
                for(let i=1; i<=n; i++){
                    const interest = balance * r;
                    const principal = M - interest;
                    balance -= principal;
                    if(balance < 0) balance = 0;
                    totalInterest += interest;
                    schedule.push({
                        month: i,
                        payment: M,
                        principal: principal,
                        interest: interest,
                        balance: balance
                    });
                }
            } else if(method === 'equal_principal' && r > 0){
                const monthlyPrincipal = P / n;
                let balance = P;
                for(let i=1; i<=n; i++){
                    const interest = balance * r;
                    const payment = monthlyPrincipal + interest;
                    balance -= monthlyPrincipal;
                    if(balance < 0) balance = 0;
                    totalInterest += interest;
                    schedule.push({
                        month: i,
                        payment: payment,
                        principal: monthlyPrincipal,
                        interest: interest,
                        balance: balance
                    });
                }
                monthlyFirst = schedule[0].payment;
            } else if(method === 'bullet'){
                const monthlyInterest = P * r;
                monthlyFirst = monthlyInterest;
                for(let i=1; i<=n; i++){
                    const principal = (i === n) ? P : 0;
                    totalInterest += monthlyInterest;
                    schedule.push({
                        month: i,
                        payment: monthlyInterest + principal,
                        principal: principal,
                        interest: monthlyInterest,
                        balance: (i === n) ? 0 : P
                    });
                }
            } else {
                /* 0% rate */
                const M = P / n;
                monthlyFirst = M;
                let balance = P;
                for(let i=1; i<=n; i++){
                    balance -= M;
                    if(balance < 0) balance = 0;
                    schedule.push({
                        month: i,
                        payment: M,
                        principal: M,
                        interest: 0,
                        balance: balance
                    });
                }
            }
            return { schedule, totalInterest: Math.round(totalInterest), monthlyFirst };
        }

        /* ── 청약 가점 계산 ── */
        function calcCheongScore(){
            const homeless = parseInt($('hbs-homeless').value);
            const dependents = parseInt($('hbs-dependents').value);
            const savings = parseFloat($('hbs-savings').value);

            if(homeless < 0 && dependents < 0 && savings < 0) return null;

            /* 무주택기간 점수 (최대 32점) */
            const homelessScores = [2,2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32];
            const hScore = homeless >= 0 ? (homelessScores[homeless] || 0) : 0;

            /* 부양가족 점수 (최대 35점): 0명=5, 1명=10, 2명=15, 3명=20, 4명=25, 5명=30, 6명이상=35 */
            const depScores = [5,10,15,20,25,30,35];
            const dScore = dependents >= 0 ? (depScores[dependents] || 0) : 0;

            /* 청약통장 가입기간 점수 (최대 17점) */
            let sScore = 0;
            if(savings >= 0){
                if(savings < 0.5) sScore = 0;
                else if(savings < 1) sScore = 1;
                else if(savings < 2) sScore = 2;
                else sScore = Math.min(2 + Math.floor(savings - 1), 17);
            }

            const total = hScore + dScore + sScore;
            return { total, hScore, dScore, sScore };
        }

        /* ── More button state ── */
        let fullSchedule = [];
        let showAll = false;

        $('hbs-more-btn').addEventListener('click', function(){
            showAll = !showAll;
            renderSchedule();
            this.textContent = showAll ? '간단히 보기 ▲' : '전체 상환 스케줄 보기 ▼';
        });

        function renderSchedule(){
            const tbody = $('hbs-schedule-body');
            const rows = showAll ? fullSchedule : fullSchedule.slice(0, 12);
            tbody.innerHTML = rows.map(s =>
                '<tr>' +
                '<td>' + s.month + '</td>' +
                '<td>' + fmtWon(Math.round(s.payment)) + '</td>' +
                '<td>' + fmtWon(Math.round(s.principal)) + '</td>' +
                '<td>' + fmtWon(Math.round(s.interest)) + '</td>' +
                '<td>' + fmtWon(Math.round(s.balance)) + '</td>' +
                '</tr>'
            ).join('');
        }

        /* ── Main Calculate ── */
        $('hbs-calculate').addEventListener('click', function(){
            const price = parseFloat(priceEl.value) || 0;
            if(price <= 0){
                alert('매매가격을 입력해주세요.');
                priceEl.focus();
                return;
            }
            const cash = parseFloat(cashEl.value) || 0;
            const loan = Math.max(0, price - cash);
            loanEl.value = loan;
            const area = parseFloat(areaEl.value) || 84;
            const regulated = regEl.checked;
            const houseCount = parseInt(document.querySelector('input[name="hbs-count"]:checked').value);
            const repayMethod = document.querySelector('input[name="hbs-repay"]:checked').value;
            const rate = parseFloat(rateSlider.value);
            const term = parseInt(termSlider.value);

            /* 취득세 */
            const acq = calcAcqTax(price, houseCount, regulated);
            const eduTax = Math.round(acq.tax * 0.1);
            let farmTax = 0;
            if(area > 85){
                farmTax = Math.round(acq.tax * 0.2);
            }
            const totalAcqTax = acq.tax + eduTax + farmTax;

            /* 중개수수료 */
            const brokerage = calcBrokerage(price);

            /* 대출 */
            let loanResult = { schedule:[], totalInterest:0, monthlyFirst:0 };
            if(loan > 0){
                loanResult = calcLoan(loan, rate, term, repayMethod);
            }
            fullSchedule = loanResult.schedule;
            showAll = false;

            /* 총 비용 */
            const totalCost = price + totalAcqTax + brokerage + loanResult.totalInterest;
            const totalUpfront = price + totalAcqTax + brokerage;

            /* ── Render Results ── */
            const results = $('hbs-results');
            results.style.display = 'block';

            /* Total */
            $('hbs-total-amount').textContent = fmtFullWon(totalCost);
            $('hbs-total-sub').textContent = '매매가 + 부대비용 ' + fmtFullWon(totalAcqTax + brokerage) + ' + 대출이자 총 ' + fmtFullWon(loanResult.totalInterest);

            /* Monthly */
            if(loan > 0){
                const mFirst = loanResult.monthlyFirst;
                $('hbs-monthly-amount').textContent = fmtFullWon(Math.round(mFirst));
                const firstRow = fullSchedule[0] || {};
                if(repayMethod === 'equal_payment'){
                    $('hbs-monthly-detail').innerHTML =
                        '<span>원금 ' + fmtWon(Math.round(firstRow.principal||0)) + '</span>' +
                        '<span>이자 ' + fmtWon(Math.round(firstRow.interest||0)) + '</span>';
                } else if(repayMethod === 'equal_principal'){
                    $('hbs-monthly-detail').innerHTML =
                        '<span>첫달 기준 (매월 감소)</span>';
                } else {
                    $('hbs-monthly-detail').innerHTML =
                        '<span>이자만 납부, 만기 원금 일시상환</span>';
                }
            } else {
                $('hbs-monthly-amount').textContent = '대출 없음';
                $('hbs-monthly-detail').innerHTML = '';
            }

            /* Summary */
            const summaryData = [
                { label:'매매가', value: fmtFullWon(price), hl: false },
                { label:'취득세', value: fmtFullWon(acq.tax), sub: '세율 ' + (acq.rate*100).toFixed(1) + '%', hl: true },
                { label:'지방교육세', value: fmtFullWon(eduTax), hl: false },
                { label:'농어촌특별세', value: area <= 85 ? '비과세' : fmtFullWon(farmTax), hl: false },
                { label:'중개수수료', value: fmtFullWon(brokerage), hl: true },
                { label:'대출이자 (총)', value: fmtFullWon(loanResult.totalInterest), hl: true },
            ];
            $('hbs-summary').innerHTML = summaryData.map(d =>
                '<dl class="tg-hbs-summary-item' + (d.hl?' highlight':'') + '">' +
                '<dt>' + d.label + '</dt>' +
                '<dd>' + d.value + (d.sub ? '<br><span class="tg-hbs-unit">' + d.sub + '</span>' : '') + '</dd></dl>'
            ).join('');

            /* Bar chart */
            const maxVal = Math.max(price, totalAcqTax, brokerage, loanResult.totalInterest, 1);
            const bars = [
                { label:'매매가', value:price, cls:'c1' },
                { label:'취득세 등', value:totalAcqTax, cls:'c2' },
                { label:'중개수수료', value:brokerage, cls:'c3' },
                { label:'대출이자', value:loanResult.totalInterest, cls:'c4' },
            ];
            $('hbs-bars').innerHTML = bars.map(b => {
                const pct = Math.max((b.value / maxVal) * 100, 2);
                return '<div class="tg-hbs-bar-row">' +
                    '<span class="tg-hbs-bar-label">' + b.label + '</span>' +
                    '<div class="tg-hbs-bar-track"><div class="tg-hbs-bar-fill ' + b.cls + '" style="width:' + pct + '%">' + fmtFullWon(b.value) + '</div></div>' +
                    '</div>';
            }).join('');

            /* Schedule */
            renderSchedule();
            $('hbs-more-btn').style.display = fullSchedule.length > 12 ? 'block' : 'none';
            $('hbs-more-btn').textContent = '전체 상환 스케줄 보기 ▼';

            /* 청약 가점 */
            const cheong = calcCheongScore();
            const cheongResult = $('hbs-cheong-result');
            if(cheong){
                cheongResult.style.display = 'block';
                $('hbs-cheong-score').textContent = cheong.total;
                const gradeEl = $('hbs-cheong-grade');
                let gradeText = '';
                let gradeBg = '';
                if(cheong.total >= 70){ gradeText = '매우 높음'; gradeBg = '#16a34a'; }
                else if(cheong.total >= 55){ gradeText = '높음'; gradeBg = '#2563eb'; }
                else if(cheong.total >= 40){ gradeText = '보통'; gradeBg = '#ea580c'; }
                else { gradeText = '낮음'; gradeBg = '#dc2626'; }
                gradeEl.textContent = gradeText;
                gradeEl.style.background = gradeBg;

                $('hbs-cheong-breakdown').innerHTML =
                    '<dl class="tg-hbs-cheong-cat"><dt>무주택기간</dt><dd>' + cheong.hScore + '<span class="tg-hbs-unit"> /32</span></dd></dl>' +
                    '<dl class="tg-hbs-cheong-cat"><dt>부양가족</dt><dd>' + cheong.dScore + '<span class="tg-hbs-unit"> /35</span></dd></dl>' +
                    '<dl class="tg-hbs-cheong-cat"><dt>청약통장</dt><dd>' + cheong.sScore + '<span class="tg-hbs-unit"> /17</span></dd></dl>';
            } else {
                cheongResult.style.display = 'none';
            }

            /* Scroll to results */
            results.scrollIntoView({ behavior:'smooth', block:'start' });
        });

    })();
    </script>
    <?php
    return ob_get_clean();
});
