<?php
/**
 * Plugin Name: Thisgun Jeonse Safety Diagnosis (전세 안전진단)
 * Description: 전세 보증금 안전진단 계산기 — 전세가율, 깡통전세 위험도, 보증보험 가입 가능 여부 판단
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_jeonse_safety]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_jeonse_safety', function() {
    ob_start();
    ?>
    <style>
    /* ── Reset ── */
    .tg-js{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif;color:#1f2937}
    .tg-js *{box-sizing:border-box}

    /* ── Hero ── */
    .tg-js-hero{background:linear-gradient(135deg,#991b1b 0%,#dc2626 50%,#ef4444 100%);border-radius:16px;padding:36px 28px;margin-bottom:28px;color:#fff;position:relative;overflow:hidden}
    .tg-js-hero::before{content:"";position:absolute;top:-40px;right:-40px;width:160px;height:160px;background:rgba(255,255,255,.08);border-radius:50%}
    .tg-js-hero::after{content:"";position:absolute;bottom:-60px;left:-30px;width:200px;height:200px;background:rgba(255,255,255,.05);border-radius:50%}
    .tg-js-hero h2{margin:0 0 6px;font-size:26px;font-weight:800;color:#fff;position:relative;z-index:1}
    .tg-js-hero p{margin:0;font-size:14px;color:rgba(255,255,255,.75);position:relative;z-index:1;line-height:1.6}

    /* ── Form Section ── */
    .tg-js-form{background:#fff;border-radius:14px;padding:28px;box-shadow:0 2px 12px rgba(0,0,0,.06);border:1px solid #fee2e2;margin-bottom:24px}
    .tg-js-form-title{display:flex;align-items:center;gap:10px;margin:0 0 20px;font-size:17px;font-weight:700;color:#991b1b}
    .tg-js-form-title .tg-js-icon{width:32px;height:32px;background:#fef2f2;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
    .tg-js-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:16px}
    .tg-js-field{display:flex;flex-direction:column;gap:5px}
    .tg-js-field label{font-size:13px;font-weight:600;color:#555}
    .tg-js-field label .tg-js-unit{font-weight:400;color:#999;font-size:11px;margin-left:4px}
    .tg-js-field input[type="number"],.tg-js-field select{padding:10px 14px;border:1px solid #ddd;border-radius:8px;font-size:14px;transition:border-color .2s;background:#fff;-moz-appearance:textfield;appearance:textfield}
    .tg-js-field input[type="number"]::-webkit-inner-spin-button,.tg-js-field input[type="number"]::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
    .tg-js-field input:focus,.tg-js-field select:focus{outline:none;border-color:#dc2626;box-shadow:0 0 0 3px rgba(220,38,38,.1)}
    .tg-js-toggle-row{display:flex;gap:20px;flex-wrap:wrap;margin-bottom:8px}
    .tg-js-toggle{display:flex;align-items:center;gap:8px;font-size:13px;color:#555;cursor:pointer;user-select:none}
    .tg-js-toggle input[type="checkbox"]{width:18px;height:18px;accent-color:#dc2626;cursor:pointer}
    .tg-js-sep{border:none;border-top:1px dashed #e5e7eb;margin:20px 0}

    /* ── Button ── */
    .tg-js-btn{display:inline-flex;align-items:center;gap:8px;padding:14px 36px;border-radius:10px;border:none;background:linear-gradient(135deg,#dc2626,#b91c1c);color:#fff;font-size:16px;font-weight:700;cursor:pointer;transition:all .2s;box-shadow:0 4px 14px rgba(220,38,38,.3)}
    .tg-js-btn:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(220,38,38,.4)}
    .tg-js-btn:active{transform:translateY(0)}

    /* ── Results Area ── */
    .tg-js-results{display:none}

    /* Risk Card */
    .tg-js-risk-card{border-radius:16px;padding:32px;text-align:center;margin-bottom:24px;position:relative;overflow:hidden}
    .tg-js-risk-card .tg-js-risk-emoji{font-size:48px;margin-bottom:8px}
    .tg-js-risk-card .tg-js-risk-score{font-size:56px;font-weight:900;margin-bottom:4px}
    .tg-js-risk-card .tg-js-risk-label{font-size:14px;font-weight:600;opacity:.8}
    .tg-js-risk-card .tg-js-risk-msg{font-size:18px;font-weight:700;margin-top:8px}
    .tg-js-risk-safe{background:linear-gradient(135deg,#dcfce7,#bbf7d0);color:#166534}
    .tg-js-risk-normal{background:linear-gradient(135deg,#fef9c3,#fef08a);color:#854d0e}
    .tg-js-risk-caution{background:linear-gradient(135deg,#ffedd5,#fed7aa);color:#9a3412}
    .tg-js-risk-danger{background:linear-gradient(135deg,#fee2e2,#fecaca);color:#991b1b}

    /* Gauge Bar */
    .tg-js-gauge{margin-bottom:28px}
    .tg-js-gauge-labels{display:flex;justify-content:space-between;font-size:11px;color:#999;margin-bottom:6px}
    .tg-js-gauge-bar{width:100%;height:20px;border-radius:10px;background:linear-gradient(90deg,#16a34a 0%,#84cc16 25%,#eab308 45%,#f97316 65%,#dc2626 85%,#991b1b 100%);position:relative;overflow:visible}
    .tg-js-gauge-needle{position:absolute;top:-6px;width:4px;height:32px;background:#1f2937;border-radius:2px;transition:left .6s cubic-bezier(.34,1.56,.64,1);box-shadow:0 2px 6px rgba(0,0,0,.3)}
    .tg-js-gauge-val{position:absolute;top:-28px;transform:translateX(-50%);background:#1f2937;color:#fff;font-size:11px;font-weight:700;padding:3px 8px;border-radius:4px;white-space:nowrap;transition:left .6s cubic-bezier(.34,1.56,.64,1)}
    .tg-js-gauge-val::after{content:"";position:absolute;bottom:-4px;left:50%;transform:translateX(-50%);border-left:4px solid transparent;border-right:4px solid transparent;border-top:4px solid #1f2937}

    /* Metrics Grid */
    .tg-js-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px}
    .tg-js-metric{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;text-align:center}
    .tg-js-metric dt{font-size:12px;color:#888;margin-bottom:6px;font-weight:500}
    .tg-js-metric dd{font-size:28px;font-weight:800;margin:0}
    .tg-js-metric .tg-js-sub{font-size:11px;color:#999;margin-top:4px}
    .tg-js-metric-safe dd{color:#16a34a}
    .tg-js-metric-warn dd{color:#f59e0b}
    .tg-js-metric-danger dd{color:#dc2626}

    /* Checklist */
    .tg-js-checklist{background:#fff;border-radius:14px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:24px}
    .tg-js-checklist h3{margin:0 0 16px;font-size:17px;font-weight:700;color:#1f2937}
    .tg-js-check-item{display:flex;align-items:flex-start;gap:10px;padding:10px 0;border-bottom:1px solid #f5f5f5;font-size:14px;line-height:1.5}
    .tg-js-check-item:last-child{border-bottom:none}
    .tg-js-check-icon{flex-shrink:0;width:24px;height:24px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700}
    .tg-js-check-warn .tg-js-check-icon{background:#fef3c7;color:#d97706}
    .tg-js-check-ok .tg-js-check-icon{background:#dcfce7;color:#16a34a}
    .tg-js-check-danger .tg-js-check-icon{background:#fee2e2;color:#dc2626}

    /* Action Guide */
    .tg-js-actions{background:#fff;border-radius:14px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #dbeafe;margin-bottom:24px}
    .tg-js-actions h3{margin:0 0 16px;font-size:17px;font-weight:700;color:#1e40af}
    .tg-js-action-item{display:flex;gap:12px;margin-bottom:14px;align-items:flex-start}
    .tg-js-action-item:last-child{margin-bottom:0}
    .tg-js-action-num{flex-shrink:0;width:28px;height:28px;background:#dbeafe;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#1e40af}
    .tg-js-action-text{font-size:14px;color:#333;line-height:1.6}
    .tg-js-action-text strong{color:#1e40af}

    /* SEO Block */
    .tg-js-seo{background:#fff;border-radius:14px;padding:28px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:28px;font-size:14px;line-height:1.8;color:#444}
    .tg-js-seo h3{font-size:18px;font-weight:700;color:#991b1b;margin:0 0 16px}
    .tg-js-seo h4{font-size:15px;font-weight:700;color:#333;margin:20px 0 8px}
    .tg-js-seo p{margin:0 0 12px}
    .tg-js-seo ul{margin:8px 0 12px;padding-left:20px}
    .tg-js-seo li{margin-bottom:4px}
    .tg-js-seo .tg-js-faq{margin-top:20px}
    .tg-js-seo .tg-js-faq dt{font-weight:700;color:#991b1b;margin-bottom:4px;font-size:14px}
    .tg-js-seo .tg-js-faq dd{margin:0 0 16px;padding-left:0}
    .tg-js-disclaimer{margin-top:24px;padding:16px;background:#fef2f2;border-radius:10px;border:1px solid #fee2e2;font-size:12px;color:#991b1b;line-height:1.6}

    /* ── Responsive ── */
    @media(max-width:600px){
        .tg-js-hero{padding:24px 18px}
        .tg-js-hero h2{font-size:20px}
        .tg-js-form{padding:20px 16px}
        .tg-js-grid{grid-template-columns:1fr}
        .tg-js-risk-card{padding:24px 16px}
        .tg-js-risk-card .tg-js-risk-score{font-size:42px}
        .tg-js-metrics{grid-template-columns:1fr 1fr}
        .tg-js-metric dd{font-size:22px}
        .tg-js-toggle-row{flex-direction:column;gap:12px}
        .tg-js-btn{width:100%;justify-content:center}
    }
    @media(max-width:400px){
        .tg-js-metrics{grid-template-columns:1fr}
    }

    /* ── Dark Mode ── */
    body.dark-mode .tg-js{color:#e5e7eb}
    body.dark-mode .tg-js-hero{background:linear-gradient(135deg,#450a0a 0%,#991b1b 50%,#b91c1c 100%)}
    body.dark-mode .tg-js-form{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-js-form-title{color:#fca5a5}
    body.dark-mode .tg-js-field label{color:#a1a1aa}
    body.dark-mode .tg-js-field input,.tg-js-field select{background:#111827;border-color:#374151;color:#e5e7eb}
    body.dark-mode .tg-js-field select{background:#111827;border-color:#374151;color:#e5e7eb}
    body.dark-mode .tg-js-toggle{color:#a1a1aa}
    body.dark-mode .tg-js-risk-safe{background:linear-gradient(135deg,#052e16,#14532d);color:#86efac}
    body.dark-mode .tg-js-risk-normal{background:linear-gradient(135deg,#422006,#713f12);color:#fde68a}
    body.dark-mode .tg-js-risk-caution{background:linear-gradient(135deg,#431407,#7c2d12);color:#fed7aa}
    body.dark-mode .tg-js-risk-danger{background:linear-gradient(135deg,#450a0a,#7f1d1d);color:#fecaca}
    body.dark-mode .tg-js-metric{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-js-metric dt{color:#9ca3af}
    body.dark-mode .tg-js-metric .tg-js-sub{color:#6b7280}
    body.dark-mode .tg-js-checklist{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-js-checklist h3{color:#e5e7eb}
    body.dark-mode .tg-js-check-item{border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-js-actions{background:#1f2937;border-color:#1e3a5f}
    body.dark-mode .tg-js-actions h3{color:#93c5fd}
    body.dark-mode .tg-js-action-num{background:#1e3a5f;color:#93c5fd}
    body.dark-mode .tg-js-action-text{color:#d1d5db}
    body.dark-mode .tg-js-action-text strong{color:#93c5fd}
    body.dark-mode .tg-js-seo{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-js-seo h3{color:#fca5a5}
    body.dark-mode .tg-js-seo h4{color:#e5e7eb}
    body.dark-mode .tg-js-seo .tg-js-faq dt{color:#fca5a5}
    body.dark-mode .tg-js-disclaimer{background:#1c1917;border-color:#44403c;color:#fca5a5}
    body.dark-mode .tg-js-gauge-needle{background:#e5e7eb}
    body.dark-mode .tg-js-gauge-val{background:#e5e7eb;color:#1f2937}
    body.dark-mode .tg-js-gauge-val::after{border-top-color:#e5e7eb}
    </style>

    <div class="tg-js">
        <!-- Hero -->
        <div class="tg-js-hero">
            <h2>🏠 전세 안전진단</h2>
            <p>전세보증금의 안전성을 종합적으로 분석합니다. 전세가율, 깡통전세 위험도, 보증보험 가입 가능 여부까지 한번에 확인하세요.</p>
        </div>

        <!-- Input Form -->
        <div class="tg-js-form">
            <div class="tg-js-form-title">
                <span class="tg-js-icon">📋</span>
                기본 정보 입력
            </div>

            <div class="tg-js-grid">
                <div class="tg-js-field">
                    <label>전세 보증금<span class="tg-js-unit">(만원)</span></label>
                    <input type="number" id="tg-js-deposit" placeholder="예: 30000" min="0">
                </div>
                <div class="tg-js-field">
                    <label>매매 시세<span class="tg-js-unit">(만원)</span></label>
                    <input type="number" id="tg-js-market" placeholder="예: 50000" min="0">
                </div>
                <div class="tg-js-field">
                    <label>선순위 근저당 설정액<span class="tg-js-unit">(만원)</span></label>
                    <input type="number" id="tg-js-mortgage" placeholder="예: 10000" min="0" value="0">
                </div>
            </div>

            <div class="tg-js-grid">
                <div class="tg-js-field">
                    <label>선순위 전세 보증금<span class="tg-js-unit">(만원)</span></label>
                    <input type="number" id="tg-js-prior-deposit" placeholder="예: 5000" min="0" value="0">
                </div>
                <div class="tg-js-field">
                    <label>기타 선순위 채권<span class="tg-js-unit">(만원)</span></label>
                    <input type="number" id="tg-js-other-debt" placeholder="예: 0" min="0" value="0">
                </div>
            </div>

            <hr class="tg-js-sep">

            <div class="tg-js-grid">
                <div class="tg-js-field">
                    <label>주택 유형</label>
                    <select id="tg-js-housing-type">
                        <option value="apt">아파트</option>
                        <option value="villa">빌라 (다세대)</option>
                        <option value="officetel">오피스텔</option>
                        <option value="house">단독주택</option>
                    </select>
                </div>
                <div class="tg-js-field">
                    <label>소재지</label>
                    <select id="tg-js-location">
                        <option value="seoul">수도권</option>
                        <option value="metro">광역시</option>
                        <option value="other">기타 지방</option>
                    </select>
                </div>
            </div>

            <hr class="tg-js-sep">

            <div class="tg-js-form-title">
                <span class="tg-js-icon">🛡️</span>
                보증보험 관련
            </div>

            <div class="tg-js-toggle-row">
                <label class="tg-js-toggle">
                    <input type="checkbox" id="tg-js-insurance"> 전세보증보험 가입 예정
                </label>
                <label class="tg-js-toggle">
                    <input type="checkbox" id="tg-js-movein" checked> 전입신고 + 확정일자 받을 예정
                </label>
            </div>
        </div>

        <!-- Analyze Button -->
        <div style="text-align:center;margin-bottom:32px">
            <button class="tg-js-btn" onclick="tgJsAnalyze()">🔍 안전진단 시작</button>
        </div>

        <!-- Results -->
        <div class="tg-js-results" id="tg-js-results">
            <!-- Risk Card -->
            <div class="tg-js-risk-card" id="tg-js-risk-card">
                <div class="tg-js-risk-emoji" id="tg-js-risk-emoji"></div>
                <div class="tg-js-risk-score" id="tg-js-risk-score"></div>
                <div class="tg-js-risk-label">위험도 점수 (100점 만점)</div>
                <div class="tg-js-risk-msg" id="tg-js-risk-msg"></div>
            </div>

            <!-- Gauge -->
            <div class="tg-js-gauge">
                <div class="tg-js-gauge-labels">
                    <span>안전 (0)</span>
                    <span>보통</span>
                    <span>주의</span>
                    <span>위험 (100)</span>
                </div>
                <div class="tg-js-gauge-bar">
                    <div class="tg-js-gauge-val" id="tg-js-gauge-val">0점</div>
                    <div class="tg-js-gauge-needle" id="tg-js-gauge-needle"></div>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="tg-js-metrics" id="tg-js-metrics"></div>

            <!-- Risk Checklist -->
            <div class="tg-js-checklist" id="tg-js-checklist">
                <h3>📋 위험 요소 체크리스트</h3>
                <div id="tg-js-check-list"></div>
            </div>

            <!-- Action Guide -->
            <div class="tg-js-actions" id="tg-js-action-guide">
                <h3>🛡️ 대응 방안 안내</h3>
                <div id="tg-js-action-list"></div>
            </div>
        </div>

        <!-- SEO Content -->
        <div class="tg-js-seo">
            <h3>전세사기 예방 가이드</h3>
            <p>전세사기 피해가 급증하면서 전세 계약 시 안전성 확인이 필수가 되었습니다. 이 도구는 전세보증금, 매매 시세, 근저당 설정액 등을 종합적으로 분석하여 전세 계약의 위험도를 진단합니다.</p>

            <h4>전세가율이란?</h4>
            <p>전세가율은 매매가 대비 전세가의 비율을 의미합니다. 예를 들어 매매가 5억 원인 주택의 전세가 3억 원이면 전세가율은 60%입니다. 일반적으로 전세가율이 70% 이하면 비교적 안전하고, 80%를 넘으면 주의가 필요합니다.</p>

            <h4>깡통전세란?</h4>
            <p>깡통전세란 전세보증금과 주택담보대출(근저당) 합계가 매매가를 초과하는 상태를 말합니다. 이 경우 집주인이 파산하거나 경매에 넘어가면 보증금을 돌려받기 어렵습니다. 실질 전세가율이 100%를 넘으면 깡통전세에 해당합니다.</p>

            <h4>전세보증보험이란?</h4>
            <p>주택도시보증공사(HUG), 한국주택금융공사(HF), SGI서울보증 등에서 제공하는 보증보험에 가입하면 집주인이 보증금을 반환하지 못할 경우 보증기관이 대신 지급합니다. 전세 계약 시 반드시 가입을 검토하세요.</p>
            <ul>
                <li><strong>HUG 전세보증보험</strong> — 가장 보편적, 아파트 전세가율 150% 이하 등 가입 조건 확인 필요</li>
                <li><strong>HF 전세자금보증</strong> — 전세자금대출과 연계하여 가입</li>
                <li><strong>SGI 전세보증보험</strong> — 민간보증, 조건이 상대적으로 유연</li>
            </ul>

            <h4>등기부등본 확인 방법</h4>
            <ul>
                <li>인터넷등기소(iros.go.kr)에서 열람 가능 (수수료 700원~1,000원)</li>
                <li>갑구: 소유권 관련 사항 (압류, 가처분 등 확인)</li>
                <li>을구: 근저당권, 전세권 등 확인</li>
                <li>계약 직전에 반드시 한 번 더 열람하여 변동 사항 확인</li>
            </ul>

            <h4>임대인 세금체납 확인 방법</h4>
            <ul>
                <li>2023년 4월부터 임차인은 임대인의 미납 국세 열람 가능</li>
                <li>가까운 세무서 방문 또는 홈택스에서 신청</li>
                <li>전입일 이전에 확인해야 대항력 확보에 유리</li>
            </ul>

            <div class="tg-js-faq">
                <h4>자주 묻는 질문 (FAQ)</h4>
                <dl>
                    <dt>Q. 전세가율이 몇 퍼센트 이하면 안전한가요?</dt>
                    <dd>일반적으로 60% 이하면 안전, 70% 이하면 양호로 봅니다. 다만 빌라나 다세대주택은 가격 변동이 크므로 아파트보다 더 낮은 전세가율을 권장합니다.</dd>

                    <dt>Q. 깡통전세를 피하려면 어떻게 해야 하나요?</dt>
                    <dd>등기부등본에서 근저당 설정액을 확인하고, (근저당 + 전세보증금) 합계가 매매 시세의 80% 이하인 물건을 선택하세요. 전세보증보험 가입도 필수입니다.</dd>

                    <dt>Q. 전세보증보험에 가입하면 100% 안전한가요?</dt>
                    <dd>보증보험은 집주인이 보증금을 반환하지 못할 때 보증기관이 대신 지급해주지만, 가입 조건(전세가율, 보증금 한도 등)을 충족해야 하며 가입 자체가 거절될 수도 있습니다. 보증보험 가입 가능 여부 자체가 안전성의 중요한 지표입니다.</dd>

                    <dt>Q. 빌라(다세대)가 아파트보다 위험한 이유는?</dt>
                    <dd>빌라는 시세 파악이 어렵고 가격 변동이 크며, 전세사기의 대부분이 빌라에서 발생합니다. 또한 전세보증보험 가입 조건도 더 까다롭습니다. 빌라 전세 계약 시에는 더욱 신중해야 합니다.</dd>

                    <dt>Q. 전입신고와 확정일자는 왜 중요한가요?</dt>
                    <dd>전입신고는 대항력(제3자에게 임차권을 주장할 수 있는 권리), 확정일자는 우선변제권(경매 시 보증금을 우선 돌려받을 수 있는 권리)을 확보하는 데 필수입니다. 반드시 입주 당일에 전입신고하고 확정일자를 받으세요.</dd>
                </dl>
            </div>

            <div class="tg-js-disclaimer">
                <strong>⚠️ 면책 조항</strong><br>
                이 도구는 전세 안전성에 대한 참고용 분석 결과를 제공하며, 법률적/재무적 조언을 대체하지 않습니다. 실제 전세 계약 시에는 반드시 공인중개사, 변호사 등 전문가의 조언을 받으시기 바랍니다. 본 분석 결과로 인한 손실에 대해 책임지지 않습니다. HUG 전세보증보험 가입 가능 여부는 간이 판단이며, 실제 가입 조건은 HUG에 직접 문의하시기 바랍니다.
            </div>
        </div>
    </div>

    <script>
    function tgJsAnalyze() {
        /* ── 입력값 파싱 ── */
        var deposit   = parseFloat(document.getElementById('tg-js-deposit').value) || 0;
        var market    = parseFloat(document.getElementById('tg-js-market').value) || 0;
        var mortgage  = parseFloat(document.getElementById('tg-js-mortgage').value) || 0;
        var priorDep  = parseFloat(document.getElementById('tg-js-prior-deposit').value) || 0;
        var otherDebt = parseFloat(document.getElementById('tg-js-other-debt').value) || 0;
        var hType     = document.getElementById('tg-js-housing-type').value;
        var location  = document.getElementById('tg-js-location').value;
        var insurance = document.getElementById('tg-js-insurance').checked;
        var moveIn    = document.getElementById('tg-js-movein').checked;

        /* ── 유효성 검사 ── */
        if (deposit <= 0) { alert('전세 보증금을 입력해주세요.'); return; }
        if (market <= 0)  { alert('매매 시세를 입력해주세요.'); return; }
        if (deposit > market * 3) { alert('전세 보증금이 매매 시세에 비해 비정상적으로 높습니다. 입력값을 확인해주세요.'); return; }

        /* ── 1. 전세가율 ── */
        var jeonseRate = (deposit / market) * 100;

        /* ── 2. 실질 전세가율 ── */
        var totalBurden = deposit + mortgage + priorDep + otherDebt;
        var realRate = (totalBurden / market) * 100;

        /* ── 3. 보증금 회수 가능액 ── */
        var auctionCost = market * 0.05;
        var mortgagePriority = mortgage * 1.2;
        var recoverable = market - mortgagePriority - priorDep - otherDebt - auctionCost;
        if (recoverable < 0) recoverable = 0;
        var recoveryRate = deposit > 0 ? (recoverable / deposit) * 100 : 0;
        if (recoveryRate > 100) recoveryRate = 100;

        /* ── 4. HUG 전세보증보험 가입 가능 여부 ── */
        var hugEligible = false;
        var hugReason = '';
        if (hType === 'apt') {
            var hugRateLimit = 150;
            var hugDepositLimit = (location === 'seoul') ? 70000 : 50000;
            if (jeonseRate <= hugRateLimit && deposit <= hugDepositLimit) {
                hugEligible = true;
                hugReason = '아파트 전세가율 ' + jeonseRate.toFixed(1) + '% (한도 ' + hugRateLimit + '% 이하), 보증금 ' + formatMan(deposit) + ' (한도 ' + formatMan(hugDepositLimit) + ' 이하)';
            } else {
                var reasons = [];
                if (jeonseRate > hugRateLimit) reasons.push('전세가율 초과 (' + jeonseRate.toFixed(1) + '% > ' + hugRateLimit + '%)');
                if (deposit > hugDepositLimit) reasons.push('보증금 한도 초과 (' + formatMan(deposit) + ' > ' + formatMan(hugDepositLimit) + ')');
                hugReason = reasons.join(', ');
            }
        } else if (hType === 'villa' || hType === 'officetel') {
            var hugRateLimitNonApt = 100;
            if (jeonseRate <= hugRateLimitNonApt) {
                hugEligible = true;
                hugReason = '전세가율 ' + jeonseRate.toFixed(1) + '% (한도 ' + hugRateLimitNonApt + '% 이하)';
            } else {
                hugEligible = false;
                hugReason = '전세가율 초과 (' + jeonseRate.toFixed(1) + '% > ' + hugRateLimitNonApt + '%)';
            }
        } else {
            hugReason = '단독주택은 보증보험 가입이 어려울 수 있습니다 (개별 심사 필요)';
        }

        /* ── 5. 위험도 점수 계산 ── */
        var score = 0;

        /* 전세가율 점수 (0~30) */
        if (jeonseRate <= 60) score += 0;
        else if (jeonseRate <= 70) score += 10;
        else if (jeonseRate <= 80) score += 20;
        else score += 30;

        /* 실질 전세가율 점수 (0~30) */
        if (realRate <= 80) score += 0;
        else if (realRate <= 100) score += 15;
        else score += 30;

        /* 회수율 기반 (0~15) */
        if (recoveryRate >= 100) score += 0;
        else if (recoveryRate >= 80) score += 5;
        else if (recoveryRate >= 50) score += 10;
        else score += 15;

        /* 주택 유형 (0~10) */
        if (hType === 'villa') score += 10;
        else if (hType === 'officetel') score += 7;
        else if (hType === 'house') score += 5;
        /* apt: +0 */

        /* 보증보험 미가입 (+5) */
        if (!insurance) score += 5;

        /* 전입신고 미예정 (+10) */
        if (!moveIn) score += 10;

        /* 클램핑 */
        if (score > 100) score = 100;
        if (score < 0)   score = 0;

        /* ── 등급 판정 ── */
        var grade, gradeClass, emoji, msg;
        if (score <= 30) {
            grade = '안전'; gradeClass = 'tg-js-risk-safe'; emoji = '😊'; msg = '비교적 안전한 전세입니다';
        } else if (score <= 50) {
            grade = '보통'; gradeClass = 'tg-js-risk-normal'; emoji = '😐'; msg = '몇 가지 주의사항을 확인하세요';
        } else if (score <= 70) {
            grade = '주의'; gradeClass = 'tg-js-risk-caution'; emoji = '😟'; msg = '주의가 필요한 전세입니다';
        } else {
            grade = '위험'; gradeClass = 'tg-js-risk-danger'; emoji = '🚨'; msg = '전세사기 위험이 높습니다';
        }

        /* ── 결과 렌더링 ── */
        var results = document.getElementById('tg-js-results');
        results.style.display = 'block';

        /* Risk Card */
        var card = document.getElementById('tg-js-risk-card');
        card.className = 'tg-js-risk-card ' + gradeClass;
        document.getElementById('tg-js-risk-emoji').textContent = emoji;
        document.getElementById('tg-js-risk-score').textContent = score + '점';
        document.getElementById('tg-js-risk-msg').textContent = msg;

        /* Gauge */
        var pct = Math.min(score, 100);
        var needle = document.getElementById('tg-js-gauge-needle');
        var gaugeVal = document.getElementById('tg-js-gauge-val');
        needle.style.left = 'calc(' + pct + '% - 2px)';
        gaugeVal.style.left = pct + '%';
        gaugeVal.textContent = score + '점';

        /* Metrics */
        var jrClass = jeonseRate <= 60 ? 'tg-js-metric-safe' : (jeonseRate <= 80 ? 'tg-js-metric-warn' : 'tg-js-metric-danger');
        var rrClass = realRate <= 80 ? 'tg-js-metric-safe' : (realRate <= 100 ? 'tg-js-metric-warn' : 'tg-js-metric-danger');
        var rcClass = recoveryRate >= 80 ? 'tg-js-metric-safe' : (recoveryRate >= 50 ? 'tg-js-metric-warn' : 'tg-js-metric-danger');
        var hugClass = hugEligible ? 'tg-js-metric-safe' : 'tg-js-metric-danger';

        var jrLabel = jeonseRate <= 60 ? '안전' : (jeonseRate <= 70 ? '보통' : (jeonseRate <= 80 ? '주의' : '위험'));
        var rrLabel = realRate <= 80 ? '안전' : (realRate <= 100 ? '주의' : '매우 위험');

        document.getElementById('tg-js-metrics').innerHTML =
            '<div class="tg-js-metric ' + jrClass + '">' +
                '<dt>전세가율</dt>' +
                '<dd>' + jeonseRate.toFixed(1) + '%</dd>' +
                '<div class="tg-js-sub">' + jrLabel + ' · 매매가 대비 전세가 비율</div>' +
            '</div>' +
            '<div class="tg-js-metric ' + rrClass + '">' +
                '<dt>실질 전세가율</dt>' +
                '<dd>' + realRate.toFixed(1) + '%</dd>' +
                '<div class="tg-js-sub">' + rrLabel + ' · (보증금+근저당+선순위) / 매매가</div>' +
            '</div>' +
            '<div class="tg-js-metric ' + rcClass + '">' +
                '<dt>예상 보증금 회수율</dt>' +
                '<dd>' + recoveryRate.toFixed(1) + '%</dd>' +
                '<div class="tg-js-sub">경매 시 예상 회수 비율</div>' +
            '</div>' +
            '<div class="tg-js-metric ' + hugClass + '">' +
                '<dt>전세보증보험 (HUG)</dt>' +
                '<dd>' + (hugEligible ? '가능' : '불가') + '</dd>' +
                '<div class="tg-js-sub">' + hugReason + '</div>' +
            '</div>';

        /* ── 체크리스트 ── */
        var checks = [];

        /* 전세가율 80% 이상 */
        if (jeonseRate >= 80) {
            checks.push({ type: 'danger', icon: '⚠️', text: '전세가율 ' + jeonseRate.toFixed(1) + '%로 80% 이상입니다 — 매매가 하락 시 보증금 회수 불가 위험' });
        } else if (jeonseRate >= 70) {
            checks.push({ type: 'warn', icon: '⚠️', text: '전세가율 ' + jeonseRate.toFixed(1) + '%로 다소 높은 편입니다' });
        } else {
            checks.push({ type: 'ok', icon: '✅', text: '전세가율 ' + jeonseRate.toFixed(1) + '%로 안정적인 수준입니다' });
        }

        /* 깡통전세 */
        if (realRate >= 100) {
            checks.push({ type: 'danger', icon: '🚨', text: '깡통전세 위험! 실질 전세가율 ' + realRate.toFixed(1) + '% — 채권 합계가 매매가를 초과합니다' });
        } else if (realRate >= 80) {
            checks.push({ type: 'warn', icon: '⚠️', text: '실질 전세가율 ' + realRate.toFixed(1) + '% — 주의가 필요합니다' });
        } else {
            checks.push({ type: 'ok', icon: '✅', text: '실질 전세가율 ' + realRate.toFixed(1) + '%로 양호합니다' });
        }

        /* 주택 유형 */
        if (hType === 'villa') {
            checks.push({ type: 'danger', icon: '⚠️', text: '빌라(다세대)는 전세사기 고위험 유형입니다 — 시세 파악이 어렵고 가격 변동이 큽니다' });
        } else if (hType === 'officetel') {
            checks.push({ type: 'warn', icon: '⚠️', text: '오피스텔은 주거용/업무용 구분에 따라 보증보험 조건이 달라집니다' });
        } else if (hType === 'apt') {
            checks.push({ type: 'ok', icon: '✅', text: '아파트는 시세 파악이 용이하여 상대적으로 안전합니다' });
        } else {
            checks.push({ type: 'warn', icon: '⚠️', text: '단독주택은 개별 감정이 필요하며 보증보험 가입이 까다로울 수 있습니다' });
        }

        /* 근저당 */
        if (mortgage > 0 && (mortgage / market * 100) >= 60) {
            checks.push({ type: 'danger', icon: '⚠️', text: '근저당 설정액이 매매가의 ' + (mortgage / market * 100).toFixed(1) + '% — 60% 이상으로 높습니다' });
        } else if (mortgage > 0) {
            checks.push({ type: 'ok', icon: '✅', text: '근저당 설정액 ' + formatMan(mortgage) + ' (' + (mortgage / market * 100).toFixed(1) + '%)' });
        }

        /* 전입신고 */
        if (!moveIn) {
            checks.push({ type: 'danger', icon: '⚠️', text: '전입신고 + 확정일자 미예정 — 대항력과 우선변제권을 확보할 수 없습니다' });
        } else {
            checks.push({ type: 'ok', icon: '✅', text: '전입신고 + 확정일자 예정 — 대항력과 우선변제권 확보 가능' });
        }

        /* 보증보험 */
        if (insurance) {
            checks.push({ type: 'ok', icon: '✅', text: '전세보증보험 가입 예정 — 보증금 반환 보장 가능' });
        } else {
            checks.push({ type: 'warn', icon: '⚠️', text: '전세보증보험 미가입 — 보증금 미반환 시 보호 장치 없음' });
        }

        var checkHtml = '';
        for (var i = 0; i < checks.length; i++) {
            var c = checks[i];
            var itemClass = c.type === 'danger' ? 'tg-js-check-danger' : (c.type === 'warn' ? 'tg-js-check-warn' : 'tg-js-check-ok');
            checkHtml += '<div class="tg-js-check-item ' + itemClass + '">' +
                '<span class="tg-js-check-icon">' + c.icon + '</span>' +
                '<span>' + c.text + '</span>' +
            '</div>';
        }
        document.getElementById('tg-js-check-list').innerHTML = checkHtml;

        /* ── 대응 방안 ── */
        var actions = [];

        actions.push({
            title: '전입신고 + 확정일자 필수',
            text: '입주 당일 주민센터에서 <strong>전입신고</strong>하고, 임대차계약서에 <strong>확정일자</strong>를 받으세요. 이 두 가지가 있어야 대항력(제3자 대항)과 우선변제권(경매 시 우선 배당)을 확보할 수 있습니다.'
        });

        if (!insurance || !hugEligible) {
            actions.push({
                title: '전세보증보험 가입 강력 권고',
                text: '<strong>HUG(주택도시보증공사)</strong> 또는 <strong>SGI서울보증</strong> 전세보증보험에 반드시 가입하세요. HUG는 전세가율, 보증금 한도 등 조건이 있으므로 사전에 가입 가능 여부를 확인하세요. 보험료는 연 보증금의 0.1~0.15% 수준으로 저렴합니다.'
            });
        } else {
            actions.push({
                title: '전세보증보험 가입 확정',
                text: '전세보증보험 가입이 가능한 조건입니다. <strong>계약 후 3개월 이내</strong>에 가입 신청하세요. HUG 홈페이지(khug.or.kr) 또는 주거래 은행에서 신청 가능합니다.'
            });
        }

        actions.push({
            title: '등기부등본 재확인',
            text: '계약 직전에 <strong>인터넷등기소(iros.go.kr)</strong>에서 등기부등본을 다시 열람하세요. 갑구(소유권·압류·가처분)와 을구(근저당권·전세권)를 꼼꼼히 확인하고, 잔금일 당일에도 한 번 더 확인하는 것이 안전합니다.'
        });

        actions.push({
            title: '임대인 세금체납 조회',
            text: '가까운 <strong>세무서</strong> 또는 <strong>홈택스</strong>에서 임대인의 미납 국세를 열람할 수 있습니다(2023년 4월~). 세금체납이 있으면 임차보증금보다 국세가 우선할 수 있으므로 반드시 확인하세요.'
        });

        if (score >= 50) {
            actions.push({
                title: '계약 재검토 권고',
                text: '현재 위험도가 높은 편입니다. 가능하다면 <strong>보증금을 낮추거나</strong>, 근저당 설정액이 적은 다른 물건을 알아보는 것을 권장합니다. 빌라의 경우 특히 신중하게 판단하세요.'
            });
        }

        var actHtml = '';
        for (var j = 0; j < actions.length; j++) {
            actHtml += '<div class="tg-js-action-item">' +
                '<span class="tg-js-action-num">' + (j + 1) + '</span>' +
                '<div class="tg-js-action-text">' + actions[j].text + '</div>' +
            '</div>';
        }
        document.getElementById('tg-js-action-list').innerHTML = actHtml;

        /* 스크롤 */
        results.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    /* ── Helper: 만원 단위 포맷 ── */
    function formatMan(val) {
        if (val >= 10000) {
            var eok = Math.floor(val / 10000);
            var rem = val % 10000;
            return rem > 0 ? eok + '억 ' + rem.toLocaleString() + '만원' : eok + '억원';
        }
        return val.toLocaleString() + '만원';
    }
    </script>
    <?php
    return ob_get_clean();
});
