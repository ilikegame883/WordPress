<?php
/**
 * Plugin Name: Thisgun Year-End Tax Simulator (연말정산 환급액 시뮬레이터)
 * Description: 연말정산 환급액/추납액을 시뮬레이션하는 계산기 (2025년 기준 한국 세법, shortcode: [nalkkul_yearend_tax])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode Registration
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_yearend_tax', 'nalkkul_yet_render' );

function nalkkul_yet_render() {
    ob_start();
    ?>

<style>
/* ─── Reset & Container ─── */
.tg-yet-wrap{max-width:900px;margin:32px auto;font-family:inherit;color:#1e293b;line-height:1.6}
.tg-yet-wrap *,.tg-yet-wrap *::before,.tg-yet-wrap *::after{box-sizing:border-box}

/* ─── Progress Bar ─── */
.tg-yet-progress{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:32px;padding:0 16px}
.tg-yet-step-ind{display:flex;align-items:center;gap:0}
.tg-yet-step-dot{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:15px;border:3px solid #cbd5e1;color:#94a3b8;background:#fff;transition:all .3s;flex-shrink:0;cursor:pointer}
.tg-yet-step-dot.active{border-color:#6366f1;color:#fff;background:#6366f1}
.tg-yet-step-dot.done{border-color:#6366f1;color:#fff;background:#6366f1}
.tg-yet-step-line{width:60px;height:3px;background:#cbd5e1;transition:background .3s}
.tg-yet-step-line.active{background:#6366f1}
.tg-yet-step-label{font-size:12px;color:#94a3b8;margin-top:6px;text-align:center;white-space:nowrap}
.tg-yet-step-label.active{color:#6366f1;font-weight:600}
.tg-yet-step-group{display:flex;flex-direction:column;align-items:center;gap:0}

/* ─── Card ─── */
.tg-yet-card{background:#fff;border-radius:16px;box-shadow:0 1px 3px rgba(0,0,0,.08),0 4px 12px rgba(0,0,0,.04);padding:28px 24px;margin-bottom:24px}
.tg-yet-card h3{margin:0 0 20px;font-size:20px;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px}
.tg-yet-card h3 .tg-yet-icon{font-size:22px}

/* ─── Form Elements ─── */
.tg-yet-field{margin-bottom:18px}
.tg-yet-field label{display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:5px}
.tg-yet-field .tg-yet-hint{font-size:12px;color:#9ca3af;margin-bottom:4px;display:block}
.tg-yet-field input[type="number"]{width:100%;padding:10px 14px;border:1.5px solid #d1d5db;border-radius:10px;font-size:15px;color:#1e293b;background:#f9fafb;transition:border-color .2s,box-shadow .2s;-moz-appearance:textfield}
.tg-yet-field input[type="number"]::-webkit-inner-spin-button,.tg-yet-field input[type="number"]::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
.tg-yet-field input[type="number"]:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.15);background:#fff}
.tg-yet-field .tg-yet-unit{font-size:13px;color:#6b7280;margin-left:4px}
.tg-yet-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.tg-yet-row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}

/* ─── Auto-calc Badge ─── */
.tg-yet-auto{display:inline-block;font-size:10px;background:#ede9fe;color:#6366f1;padding:1px 7px;border-radius:6px;margin-left:6px;font-weight:600;vertical-align:middle}

/* ─── Buttons ─── */
.tg-yet-btns{display:flex;gap:12px;justify-content:flex-end;margin-top:24px}
.tg-yet-btn{padding:12px 28px;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;border:none;transition:all .2s}
.tg-yet-btn-primary{background:#6366f1;color:#fff}
.tg-yet-btn-primary:hover{background:#4f46e5}
.tg-yet-btn-secondary{background:#f1f5f9;color:#475569}
.tg-yet-btn-secondary:hover{background:#e2e8f0}
.tg-yet-btn-calc{background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;padding:14px 36px;font-size:16px}
.tg-yet-btn-calc:hover{background:linear-gradient(135deg,#4f46e5,#7c3aed);transform:translateY(-1px);box-shadow:0 4px 12px rgba(99,102,241,.3)}

/* ─── Step Panels ─── */
.tg-yet-panel{display:none}
.tg-yet-panel.active{display:block}

/* ─── Result Section ─── */
.tg-yet-result{text-align:center;padding:32px 24px}
.tg-yet-result-amount{font-size:42px;font-weight:800;margin:16px 0 8px;letter-spacing:-1px}
.tg-yet-result-amount.refund{color:#16a34a}
.tg-yet-result-amount.extra{color:#dc2626}
.tg-yet-result-label{font-size:16px;color:#6b7280;font-weight:500}
.tg-yet-result-badge{display:inline-block;padding:6px 18px;border-radius:20px;font-size:14px;font-weight:700;margin-top:8px}
.tg-yet-result-badge.refund{background:#dcfce7;color:#16a34a}
.tg-yet-result-badge.extra{background:#fee2e2;color:#dc2626}

/* ─── Breakdown Table ─── */
.tg-yet-breakdown{margin-top:28px;text-align:left}
.tg-yet-breakdown h4{font-size:16px;font-weight:700;margin:0 0 12px;color:#374151}
.tg-yet-breakdown table{width:100%;border-collapse:collapse}
.tg-yet-breakdown th,.tg-yet-breakdown td{padding:10px 12px;font-size:14px;border-bottom:1px solid #f1f5f9}
.tg-yet-breakdown th{text-align:left;color:#6b7280;font-weight:500;background:#f8fafc}
.tg-yet-breakdown td{text-align:right;font-weight:600;color:#1e293b}
.tg-yet-breakdown tr.tg-yet-highlight td{color:#6366f1;font-weight:700;font-size:15px}
.tg-yet-breakdown tr.tg-yet-highlight th{color:#6366f1;font-weight:700}
.tg-yet-breakdown tr.tg-yet-total{border-top:2px solid #6366f1}
.tg-yet-breakdown tr.tg-yet-total th,.tg-yet-breakdown tr.tg-yet-total td{font-weight:800;font-size:16px;padding-top:14px}
.tg-yet-breakdown tr.tg-yet-total.refund td{color:#16a34a}
.tg-yet-breakdown tr.tg-yet-total.extra td{color:#dc2626}

/* ─── Tips ─── */
.tg-yet-tips{margin-top:28px;text-align:left}
.tg-yet-tips h4{font-size:16px;font-weight:700;margin:0 0 12px;color:#374151}
.tg-yet-tip-item{display:flex;gap:10px;padding:10px 14px;background:#f0fdf4;border-radius:10px;margin-bottom:8px;font-size:13px;color:#166534;align-items:flex-start}
.tg-yet-tip-item .tip-icon{flex-shrink:0;font-size:16px;margin-top:1px}

/* ─── SEO Content ─── */
.tg-yet-seo{margin-top:40px;padding:28px 24px}
.tg-yet-seo h3{font-size:20px;font-weight:700;margin:0 0 16px;color:#1e293b}
.tg-yet-seo h4{font-size:16px;font-weight:700;margin:20px 0 8px;color:#374151}
.tg-yet-seo p{font-size:14px;color:#4b5563;margin:0 0 12px;line-height:1.8}
.tg-yet-seo ul{margin:0 0 12px;padding-left:20px}
.tg-yet-seo li{font-size:14px;color:#4b5563;margin-bottom:4px;line-height:1.7}
.tg-yet-disclaimer{margin-top:20px;padding:14px 18px;background:#fef3c7;border-radius:10px;font-size:13px;color:#92400e;line-height:1.7}

/* ─── Section Divider ─── */
.tg-yet-divider{border:none;border-top:1px solid #e5e7eb;margin:20px 0}

/* ─── Dark Mode ─── */
body.dark-mode .tg-yet-wrap{color:#e2e8f0}
body.dark-mode .tg-yet-card{background:#1e293b;box-shadow:0 1px 3px rgba(0,0,0,.3),0 4px 12px rgba(0,0,0,.2)}
body.dark-mode .tg-yet-card h3{color:#f1f5f9}
body.dark-mode .tg-yet-field label{color:#cbd5e1}
body.dark-mode .tg-yet-field .tg-yet-hint{color:#64748b}
body.dark-mode .tg-yet-field input[type="number"]{background:#0f172a;border-color:#334155;color:#f1f5f9}
body.dark-mode .tg-yet-field input[type="number"]:focus{border-color:#818cf8;box-shadow:0 0 0 3px rgba(129,140,248,.2);background:#1e293b}
body.dark-mode .tg-yet-step-dot{background:#1e293b;border-color:#475569;color:#64748b}
body.dark-mode .tg-yet-step-dot.active,.tg-yet-step-dot.done{border-color:#818cf8;background:#6366f1;color:#fff}
body.dark-mode .tg-yet-step-line{background:#475569}
body.dark-mode .tg-yet-step-line.active{background:#818cf8}
body.dark-mode .tg-yet-step-label{color:#64748b}
body.dark-mode .tg-yet-step-label.active{color:#818cf8}
body.dark-mode .tg-yet-btn-secondary{background:#334155;color:#cbd5e1}
body.dark-mode .tg-yet-btn-secondary:hover{background:#475569}
body.dark-mode .tg-yet-breakdown th{color:#94a3b8;background:#0f172a}
body.dark-mode .tg-yet-breakdown td{color:#f1f5f9}
body.dark-mode .tg-yet-breakdown th,.tg-yet-breakdown td{border-bottom-color:#334155}
body.dark-mode .tg-yet-result-label{color:#94a3b8}
body.dark-mode .tg-yet-auto{background:#312e81;color:#a5b4fc}
body.dark-mode .tg-yet-tip-item{background:#064e3b;color:#a7f3d0}
body.dark-mode .tg-yet-seo h3{color:#f1f5f9}
body.dark-mode .tg-yet-seo h4{color:#cbd5e1}
body.dark-mode .tg-yet-seo p,.tg-yet-seo li{color:#94a3b8}
body.dark-mode .tg-yet-disclaimer{background:#451a03;color:#fbbf24}
body.dark-mode .tg-yet-divider{border-top-color:#334155}
body.dark-mode .tg-yet-result-badge.refund{background:#064e3b;color:#4ade80}
body.dark-mode .tg-yet-result-badge.extra{background:#450a0a;color:#f87171}

/* ─── Responsive ─── */
@media(max-width:640px){
    .tg-yet-wrap{margin:16px auto}
    .tg-yet-card{padding:20px 16px;border-radius:12px}
    .tg-yet-row,.tg-yet-row3{grid-template-columns:1fr}
    .tg-yet-result-amount{font-size:32px}
    .tg-yet-btns{flex-direction:column}
    .tg-yet-btn{width:100%;text-align:center}
    .tg-yet-step-line{width:30px}
    .tg-yet-step-dot{width:34px;height:34px;font-size:13px}
    .tg-yet-step-label{font-size:11px}
    .tg-yet-breakdown th,.tg-yet-breakdown td{padding:8px 6px;font-size:13px}
}
</style>

<div class="tg-yet-wrap" id="tgYetApp">

    <!-- ─── Progress Indicator ─── -->
    <div class="tg-yet-progress">
        <div class="tg-yet-step-group">
            <div class="tg-yet-step-dot active" data-step="1" onclick="tgYetGoStep(1)">1</div>
            <div class="tg-yet-step-label active">기본 정보</div>
        </div>
        <div class="tg-yet-step-line" id="tgYetLine1"></div>
        <div class="tg-yet-step-group">
            <div class="tg-yet-step-dot" data-step="2" onclick="tgYetGoStep(2)">2</div>
            <div class="tg-yet-step-label">소득공제</div>
        </div>
        <div class="tg-yet-step-line" id="tgYetLine2"></div>
        <div class="tg-yet-step-group">
            <div class="tg-yet-step-dot" data-step="3" onclick="tgYetGoStep(3)">3</div>
            <div class="tg-yet-step-label">세액공제</div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         Step 1: 기본 정보
    ════════════════════════════════════════════ -->
    <div class="tg-yet-panel active" id="tgYetStep1">
        <div class="tg-yet-card">
            <h3><span class="tg-yet-icon">📋</span> 기본 정보 입력</h3>

            <div class="tg-yet-field">
                <label>총급여 (연봉)</label>
                <span class="tg-yet-hint">세전 연봉을 입력하세요 (비과세 제외 전 총액)</span>
                <input type="number" id="tgYetSalary" placeholder="예: 50000000" step="1000000">
                <span class="tg-yet-unit">원</span>
            </div>

            <div class="tg-yet-field">
                <label>기납부세액 <span class="tg-yet-auto">자동추정</span></label>
                <span class="tg-yet-hint">1년간 원천징수된 소득세 합계. 비워두면 간이세액표 기준 자동 추정합니다.</span>
                <input type="number" id="tgYetPrepaid" placeholder="자동 추정">
                <span class="tg-yet-unit">원</span>
            </div>

            <hr class="tg-yet-divider">

            <div class="tg-yet-row3">
                <div class="tg-yet-field">
                    <label>부양가족 수</label>
                    <span class="tg-yet-hint">본인 포함</span>
                    <input type="number" id="tgYetDependents" value="1" min="1" max="20">
                    <span class="tg-yet-unit">명</span>
                </div>
                <div class="tg-yet-field">
                    <label>20세 이하 자녀</label>
                    <span class="tg-yet-hint">자녀세액공제 대상</span>
                    <input type="number" id="tgYetChildren" value="0" min="0" max="10">
                    <span class="tg-yet-unit">명</span>
                </div>
                <div class="tg-yet-field">
                    <label>70세 이상 경로우대</label>
                    <span class="tg-yet-hint">경로우대 추가공제</span>
                    <input type="number" id="tgYetElderly" value="0" min="0" max="10">
                    <span class="tg-yet-unit">명</span>
                </div>
            </div>

            <div class="tg-yet-btns">
                <button class="tg-yet-btn tg-yet-btn-primary" onclick="tgYetGoStep(2)">다음 단계 &rarr;</button>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         Step 2: 소득공제
    ════════════════════════════════════════════ -->
    <div class="tg-yet-panel" id="tgYetStep2">
        <div class="tg-yet-card">
            <h3><span class="tg-yet-icon">🧾</span> 소득공제 입력</h3>

            <h4 style="font-size:15px;font-weight:700;color:#6366f1;margin:0 0 14px">4대 보험료 <span class="tg-yet-auto">자동계산</span></h4>
            <div class="tg-yet-row3">
                <div class="tg-yet-field">
                    <label>국민연금</label>
                    <span class="tg-yet-hint">급여의 약 4.5%</span>
                    <input type="number" id="tgYetNPS" placeholder="자동계산">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>건강보험</label>
                    <span class="tg-yet-hint">급여의 약 3.545%</span>
                    <input type="number" id="tgYetHealth" placeholder="자동계산">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>고용보험</label>
                    <span class="tg-yet-hint">급여의 약 0.9%</span>
                    <input type="number" id="tgYetEmploy" placeholder="자동계산">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>

            <hr class="tg-yet-divider">

            <h4 style="font-size:15px;font-weight:700;color:#6366f1;margin:0 0 14px">신용카드 등 사용금액 소득공제</h4>
            <div class="tg-yet-row">
                <div class="tg-yet-field">
                    <label>신용카드 사용액</label>
                    <span class="tg-yet-hint">공제율 15%</span>
                    <input type="number" id="tgYetCredit" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>체크카드/현금영수증</label>
                    <span class="tg-yet-hint">공제율 30%</span>
                    <input type="number" id="tgYetDebit" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>
            <div class="tg-yet-row">
                <div class="tg-yet-field">
                    <label>전통시장 사용액</label>
                    <span class="tg-yet-hint">공제율 40%</span>
                    <input type="number" id="tgYetMarket" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>대중교통 이용액</label>
                    <span class="tg-yet-hint">공제율 80%</span>
                    <input type="number" id="tgYetTransit" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>

            <hr class="tg-yet-divider">

            <div class="tg-yet-field">
                <label>주택자금 공제</label>
                <span class="tg-yet-hint">주택임차차입금 원리금상환액 또는 장기주택저당차입금 이자상환액</span>
                <input type="number" id="tgYetHousing" placeholder="0" value="0">
                <span class="tg-yet-unit">원</span>
            </div>

            <div class="tg-yet-btns">
                <button class="tg-yet-btn tg-yet-btn-secondary" onclick="tgYetGoStep(1)">&larr; 이전</button>
                <button class="tg-yet-btn tg-yet-btn-primary" onclick="tgYetGoStep(3)">다음 단계 &rarr;</button>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         Step 3: 세액공제
    ════════════════════════════════════════════ -->
    <div class="tg-yet-panel" id="tgYetStep3">
        <div class="tg-yet-card">
            <h3><span class="tg-yet-icon">💰</span> 세액공제 입력</h3>

            <h4 style="font-size:15px;font-weight:700;color:#6366f1;margin:0 0 14px">의료비</h4>
            <div class="tg-yet-row3">
                <div class="tg-yet-field">
                    <label>본인 의료비</label>
                    <span class="tg-yet-hint">한도 없음</span>
                    <input type="number" id="tgYetMedSelf" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>65세 이상 의료비</label>
                    <span class="tg-yet-hint">한도 없음</span>
                    <input type="number" id="tgYetMedEld" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>기타 의료비</label>
                    <span class="tg-yet-hint">연 700만원 한도</span>
                    <input type="number" id="tgYetMedOther" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>

            <hr class="tg-yet-divider">

            <h4 style="font-size:15px;font-weight:700;color:#6366f1;margin:0 0 14px">교육비</h4>
            <div class="tg-yet-row">
                <div class="tg-yet-field">
                    <label>본인 교육비</label>
                    <span class="tg-yet-hint">대학원 등 (한도 없음)</span>
                    <input type="number" id="tgYetEduSelf" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>자녀 교육비</label>
                    <span class="tg-yet-hint">초중고 300만/대학 900만 한도</span>
                    <input type="number" id="tgYetEduChild" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>

            <hr class="tg-yet-divider">

            <h4 style="font-size:15px;font-weight:700;color:#6366f1;margin:0 0 14px">기타 세액공제</h4>
            <div class="tg-yet-row">
                <div class="tg-yet-field">
                    <label>기부금</label>
                    <span class="tg-yet-hint">법정·정치자금·지정기부금</span>
                    <input type="number" id="tgYetDonation" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>보장성 보험료</label>
                    <span class="tg-yet-hint">연 100만원 한도, 공제율 12%</span>
                    <input type="number" id="tgYetInsurance" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>
            <div class="tg-yet-row">
                <div class="tg-yet-field">
                    <label>월세 세액공제</label>
                    <span class="tg-yet-hint">총급여 8천만원 이하, 연 1,000만원 한도</span>
                    <input type="number" id="tgYetRent" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
                <div class="tg-yet-field">
                    <label>연금저축/IRP</label>
                    <span class="tg-yet-hint">연금저축+IRP 합산 (연 900만원 한도)</span>
                    <input type="number" id="tgYetPension" placeholder="0" value="0">
                    <span class="tg-yet-unit">원</span>
                </div>
            </div>

            <div class="tg-yet-btns">
                <button class="tg-yet-btn tg-yet-btn-secondary" onclick="tgYetGoStep(2)">&larr; 이전</button>
                <button class="tg-yet-btn tg-yet-btn-calc" onclick="tgYetCalculate()">환급액 계산하기</button>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         Result Panel
    ════════════════════════════════════════════ -->
    <div class="tg-yet-panel" id="tgYetResult">
        <div class="tg-yet-card tg-yet-result" id="tgYetResultSummary">
            <!-- Filled by JS -->
        </div>

        <div class="tg-yet-card tg-yet-breakdown" id="tgYetBreakdown">
            <!-- Filled by JS -->
        </div>

        <div class="tg-yet-card tg-yet-tips" id="tgYetTips">
            <!-- Filled by JS -->
        </div>

        <div class="tg-yet-btns" style="justify-content:center;margin-top:12px">
            <button class="tg-yet-btn tg-yet-btn-secondary" onclick="tgYetReset()">다시 계산하기</button>
        </div>
    </div>

    <!-- ════════════════════════════════════════════
         SEO Content
    ════════════════════════════════════════════ -->
    <div class="tg-yet-card tg-yet-seo">
        <h3>연말정산 환급액 시뮬레이터 사용 안내</h3>
        <p>이 시뮬레이터는 <strong>2025년 귀속 연말정산</strong> 기준으로 예상 환급액 또는 추가납부세액을 간편하게 계산해볼 수 있는 도구입니다. 총급여(연봉)와 각종 공제 항목을 입력하면 단계별 계산 과정과 함께 예상 결과를 확인할 수 있습니다.</p>

        <h4>계산 기준</h4>
        <ul>
            <li><strong>근로소득공제</strong>: 총급여 구간별 차등 공제 (최대 2,000만원)</li>
            <li><strong>인적공제</strong>: 부양가족 1인당 150만원, 경로우대 1인당 100만원 추가</li>
            <li><strong>종합소득세율</strong>: 6%~45% 8단계 누진세율 적용</li>
            <li><strong>신용카드 소득공제</strong>: 총급여 25% 초과분에 대해 사용 유형별 공제율 적용</li>
            <li><strong>세액공제</strong>: 근로소득세액공제, 자녀세액공제, 의료비·교육비·기부금·보험료·연금·월세 세액공제</li>
        </ul>

        <h4>이용 시 참고사항</h4>
        <ul>
            <li>4대 보험료(국민연금·건강보험·고용보험)는 총급여 기준으로 자동 추정됩니다. 정확한 금액은 급여명세서를 확인하세요.</li>
            <li>기납부세액을 비워두면 간이세액표 기준으로 자동 추정합니다.</li>
            <li>국민연금 상한액, 건강보험 상한액 등 세부 한도는 단순화하여 적용하였습니다.</li>
            <li>비과세소득(식대, 차량유지비 등)은 총급여에서 미리 제외한 금액을 입력하세요.</li>
        </ul>

        <div class="tg-yet-disclaimer">
            <strong>면책 안내:</strong> 이 시뮬레이터의 계산 결과는 참고용이며, 실제 연말정산 결과와 차이가 있을 수 있습니다. 정확한 세액 계산은 국세청 홈택스 연말정산 간소화 서비스 또는 세무사 상담을 이용하시기 바랍니다. 세법 개정에 따라 적용 기준이 달라질 수 있습니다.
        </div>
    </div>

</div><!-- /.tg-yet-wrap -->

<script>
(function(){
    'use strict';

    /* ─── Utility ─── */
    var $ = function(id){ return document.getElementById(id); };
    var val = function(id){
        var el = $(id);
        if(!el) return 0;
        var v = parseFloat(el.value);
        return isNaN(v) ? 0 : v;
    };
    var fmt = function(n){
        if(n < 0) return '-' + fmt(-n);
        return Math.round(n).toLocaleString('ko-KR');
    };
    var fmtMan = function(n){
        var m = Math.round(n / 10000);
        return m.toLocaleString('ko-KR') + '만원';
    };

    /* ─── Step Navigation ─── */
    var currentStep = 1;

    window.tgYetGoStep = function(step){
        if(step < 1 || step > 3) return;
        currentStep = step;

        // Panels
        var panels = document.querySelectorAll('.tg-yet-panel');
        for(var i=0;i<panels.length;i++) panels[i].classList.remove('active');
        $('tgYetStep'+step).classList.add('active');

        // Dots
        var dots = document.querySelectorAll('.tg-yet-step-dot');
        var labels = document.querySelectorAll('.tg-yet-step-label');
        for(var i=0;i<dots.length;i++){
            var s = parseInt(dots[i].getAttribute('data-step'));
            dots[i].classList.remove('active','done');
            labels[i].classList.remove('active');
            if(s < step){ dots[i].classList.add('done'); }
            if(s === step){ dots[i].classList.add('active'); labels[i].classList.add('active'); }
        }

        // Lines
        $('tgYetLine1').classList.toggle('active', step >= 2);
        $('tgYetLine2').classList.toggle('active', step >= 3);

        // Auto-fill insurance when entering step 2
        if(step === 2) tgYetAutoFillInsurance();

        window.scrollTo({top: document.querySelector('.tg-yet-progress').offsetTop - 80, behavior:'smooth'});
    };

    /* ─── Auto-fill 4대 보험 ─── */
    function tgYetAutoFillInsurance(){
        var salary = val('tgYetSalary');
        if(salary <= 0) return;
        var nps = $('tgYetNPS');
        var health = $('tgYetHealth');
        var employ = $('tgYetEmploy');
        // Only auto-fill if empty
        if(!nps.value) nps.value = Math.round(salary * 0.045);
        if(!health.value) health.value = Math.round(salary * 0.03545);
        if(!employ.value) employ.value = Math.round(salary * 0.009);
    }

    /* ─── 근로소득공제 계산 ─── */
    function calcEarnedIncomeDeduction(salary){
        if(salary <= 5000000){
            return salary * 0.7;
        } else if(salary <= 15000000){
            return 3500000 + (salary - 5000000) * 0.4;
        } else if(salary <= 45000000){
            return 7500000 + (salary - 15000000) * 0.15;
        } else if(salary <= 100000000){
            return 12000000 + (salary - 45000000) * 0.05;
        } else {
            return 14750000 + (salary - 100000000) * 0.02;
        }
    }

    /* ─── 신용카드 소득공제 계산 ─── */
    function calcCardDeduction(salary, credit, debit, market, transit){
        var threshold = salary * 0.25;
        var totalSpend = credit + debit + market + transit;
        if(totalSpend <= threshold) return 0;

        // 최저사용액(25%) 초과분을 사용 순서대로 배분: 신용카드 → 체크카드 → 전통시장 → 대중교통
        var remaining = threshold;

        // 신용카드 먼저 차감
        var creditUsed = Math.min(credit, remaining);
        remaining -= creditUsed;
        var creditOver = credit - creditUsed;

        var debitUsed = Math.min(debit, remaining);
        remaining -= debitUsed;
        var debitOver = debit - debitUsed;

        var marketUsed = Math.min(market, remaining);
        remaining -= marketUsed;
        var marketOver = market - marketUsed;

        var transitUsed = Math.min(transit, remaining);
        remaining -= transitUsed;
        var transitOver = transit - transitUsed;

        // 공제액 계산
        var deduction = 0;
        deduction += creditOver * 0.15;
        deduction += debitOver * 0.30;
        deduction += marketOver * 0.40;
        deduction += transitOver * 0.80;

        // 기본 공제한도
        var limit = salary <= 70000000 ? 3000000 : 2500000;

        // 전통시장·대중교통 추가한도 (각 100만원)
        var baseDeduction = creditOver * 0.15 + debitOver * 0.30;
        var marketDeduction = marketOver * 0.40;
        var transitDeduction = transitOver * 0.80;

        var baseCapped = Math.min(baseDeduction, limit);
        var marketCapped = Math.min(marketDeduction, 1000000);
        var transitCapped = Math.min(transitDeduction, 1000000);

        return baseCapped + marketCapped + transitCapped;
    }

    /* ─── 산출세액 (종합소득세) ─── */
    function calcIncomeTax(taxBase){
        if(taxBase <= 0) return 0;
        if(taxBase <= 14000000) return taxBase * 0.06;
        if(taxBase <= 50000000) return 840000 + (taxBase - 14000000) * 0.15;
        if(taxBase <= 88000000) return 6240000 + (taxBase - 50000000) * 0.24;
        if(taxBase <= 150000000) return 15360000 + (taxBase - 88000000) * 0.35;
        if(taxBase <= 300000000) return 37060000 + (taxBase - 150000000) * 0.38;
        if(taxBase <= 500000000) return 94060000 + (taxBase - 300000000) * 0.40;
        if(taxBase <= 1000000000) return 174060000 + (taxBase - 500000000) * 0.42;
        return 384060000 + (taxBase - 1000000000) * 0.45;
    }

    /* ─── 근로소득세액공제 ─── */
    function calcEarnedIncomeTaxCredit(calculatedTax, totalSalary){
        if(calculatedTax <= 0) return 0;
        var credit;
        if(calculatedTax <= 1300000){
            credit = calculatedTax * 0.55;
        } else {
            credit = 715000 + (calculatedTax - 1300000) * 0.30;
        }
        // 한도
        var limit;
        if(totalSalary <= 33000000) limit = 740000;
        else if(totalSalary <= 70000000) limit = 660000;
        else limit = 500000;
        return Math.min(credit, limit);
    }

    /* ─── 기납부세액 자동추정 ─── */
    function estimatePrepaidTax(salary, dependents){
        // 간이세액표 근사: 산출세액에서 근로소득세액공제를 뺀 금액의 약 100%를 기납부
        var eid = calcEarnedIncomeDeduction(salary);
        var earnedIncome = salary - eid;
        var personalDeduction = dependents * 1500000;
        var insuranceDeduction = salary * 0.08945;
        var taxBase = earnedIncome - personalDeduction - insuranceDeduction;
        if(taxBase < 0) taxBase = 0;
        var tax = calcIncomeTax(taxBase);
        var eitc = calcEarnedIncomeTaxCredit(tax, salary);
        var estimated = tax - eitc;
        return Math.max(0, Math.round(estimated));
    }

    /* ─── Main Calculation ─── */
    window.tgYetCalculate = function(){
        var salary = val('tgYetSalary');
        if(salary <= 0){
            alert('총급여(연봉)를 입력해주세요.');
            tgYetGoStep(1);
            return;
        }

        var dependents = Math.max(1, val('tgYetDependents'));
        var children = val('tgYetChildren');
        var elderly = val('tgYetElderly');

        // Step 1: 근로소득금액
        var earnedIncomeDeduction = calcEarnedIncomeDeduction(salary);
        var earnedIncome = salary - earnedIncomeDeduction;

        // 인적공제
        var personalDeduction = dependents * 1500000;
        var elderlyDeduction = elderly * 1000000;
        var totalPersonalDeduction = personalDeduction + elderlyDeduction;

        // 4대 보험 소득공제
        var nps = val('tgYetNPS') || Math.round(salary * 0.045);
        var health = val('tgYetHealth') || Math.round(salary * 0.03545);
        var employ = val('tgYetEmploy') || Math.round(salary * 0.009);
        var insuranceDeduction = nps + health + employ;

        // 신용카드 소득공제
        var credit = val('tgYetCredit');
        var debit = val('tgYetDebit');
        var market = val('tgYetMarket');
        var transit = val('tgYetTransit');
        var cardDeduction = calcCardDeduction(salary, credit, debit, market, transit);

        // 주택자금 공제
        var housing = val('tgYetHousing');
        // 주택임차차입금 한도 400만원, 장기주택저당차입금은 최대 1800만원이나 단순화
        var housingDeduction = Math.min(housing * 0.4, 4000000);

        // 총 소득공제
        var totalIncomeDeduction = totalPersonalDeduction + insuranceDeduction + cardDeduction + housingDeduction;

        // Step 2: 과세표준
        var taxBase = earnedIncome - totalIncomeDeduction;
        if(taxBase < 0) taxBase = 0;

        // Step 3: 산출세액
        var calculatedTax = calcIncomeTax(taxBase);

        // Step 4: 세액공제
        // 근로소득세액공제
        var earnedIncomeTaxCredit = calcEarnedIncomeTaxCredit(calculatedTax, salary);

        // 자녀세액공제
        var childTaxCredit = 0;
        if(children >= 1) childTaxCredit = 150000;
        if(children >= 2) childTaxCredit = 350000;
        if(children >= 3) childTaxCredit = 350000 + (children - 2) * 300000;

        // 의료비 세액공제
        var medSelf = val('tgYetMedSelf');
        var medEld = val('tgYetMedEld');
        var medOther = val('tgYetMedOther');
        var medThreshold = salary * 0.03; // 총급여 3% 초과분
        var totalMed = medSelf + medEld + medOther;
        var medDeductible = totalMed - medThreshold;
        if(medDeductible < 0) medDeductible = 0;
        // 기타 의료비 한도 700만원 적용
        var medOtherCapped = Math.min(medOther, 7000000);
        var medUnlimited = medSelf + medEld; // 본인+65세 이상은 한도 없음
        var medDeductibleAdjusted = Math.max(0, medUnlimited + medOtherCapped - medThreshold);
        var medTaxCredit = medDeductibleAdjusted * 0.15;

        // 교육비 세액공제
        var eduSelf = val('tgYetEduSelf'); // 한도 없음
        var eduChild = Math.min(val('tgYetEduChild'), 9000000); // 단순화: 대학 900만원 한도
        var eduTaxCredit = (eduSelf + eduChild) * 0.15;

        // 기부금 세액공제 (1천만원 이하 15%, 초과 30%)
        var donation = val('tgYetDonation');
        var donationCredit = 0;
        if(donation > 0){
            if(donation <= 10000000){
                donationCredit = donation * 0.15;
            } else {
                donationCredit = 10000000 * 0.15 + (donation - 10000000) * 0.30;
            }
        }

        // 보장성 보험료 세액공제 (100만원 한도, 12%)
        var insurance = Math.min(val('tgYetInsurance'), 1000000);
        var insuranceTaxCredit = insurance * 0.12;

        // 월세 세액공제
        var rent = val('tgYetRent');
        var rentCredit = 0;
        if(salary <= 55000000){
            rentCredit = Math.min(rent, 10000000) * 0.17;
        } else if(salary <= 80000000){
            rentCredit = Math.min(rent, 10000000) * 0.15;
        }

        // 연금저축/IRP 세액공제
        var pension = Math.min(val('tgYetPension'), 9000000);
        var pensionRate = salary <= 55000000 ? 0.165 : 0.132;
        var pensionCredit = pension * pensionRate;

        // 표준세액공제 (항목별 세액공제를 받지 않는 경우 13만원)
        var itemizedTaxCredits = medTaxCredit + eduTaxCredit + donationCredit + insuranceTaxCredit + rentCredit + pensionCredit;
        var standardTaxCredit = 130000;
        // 항목별이 표준보다 적으면 표준세액공제 적용
        if(itemizedTaxCredits < standardTaxCredit && itemizedTaxCredits === 0){
            itemizedTaxCredits = standardTaxCredit;
        }

        var totalTaxCredit = earnedIncomeTaxCredit + childTaxCredit + itemizedTaxCredits;

        // Step 5: 결정세액
        var determinedTax = calculatedTax - totalTaxCredit;
        if(determinedTax < 0) determinedTax = 0;

        // 기납부세액
        var prepaid = val('tgYetPrepaid');
        if(prepaid <= 0){
            prepaid = estimatePrepaidTax(salary, dependents);
        }

        // 환급/추납
        var refund = prepaid - determinedTax;

        // ─── Render Results ─── */
        var isRefund = refund >= 0;
        var absRefund = Math.abs(refund);

        // Summary
        var summaryHtml = '';
        summaryHtml += '<div class="tg-yet-result-label">' + (isRefund ? '예상 환급액' : '예상 추가납부액') + '</div>';
        summaryHtml += '<div class="tg-yet-result-amount ' + (isRefund ? 'refund' : 'extra') + '">';
        summaryHtml += (isRefund ? '+' : '-') + ' ' + fmt(absRefund) + '원</div>';
        summaryHtml += '<div class="tg-yet-result-badge ' + (isRefund ? 'refund' : 'extra') + '">';
        summaryHtml += isRefund ? '환급 (돌려받는 금액)' : '추가납부 (더 내야 할 금액)';
        summaryHtml += '</div>';
        $('tgYetResultSummary').innerHTML = summaryHtml;

        // Breakdown
        var bHtml = '<h4>단계별 계산 과정</h4>';
        bHtml += '<table>';
        bHtml += '<tr><th>총급여 (연봉)</th><td>' + fmt(salary) + '원</td></tr>';
        bHtml += '<tr><th>&nbsp;&nbsp;- 근로소득공제</th><td>-' + fmt(earnedIncomeDeduction) + '원</td></tr>';
        bHtml += '<tr class="tg-yet-highlight"><th>근로소득금액</th><td>' + fmt(earnedIncome) + '원</td></tr>';
        bHtml += '<tr><th>&nbsp;&nbsp;- 인적공제 (' + dependents + '인 x 150만)</th><td>-' + fmt(personalDeduction) + '원</td></tr>';
        if(elderly > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 경로우대 (' + elderly + '인 x 100만)</th><td>-' + fmt(elderlyDeduction) + '원</td></tr>';
        }
        bHtml += '<tr><th>&nbsp;&nbsp;- 4대보험 공제</th><td>-' + fmt(insuranceDeduction) + '원</td></tr>';
        if(cardDeduction > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 신용카드등 공제</th><td>-' + fmt(cardDeduction) + '원</td></tr>';
        }
        if(housingDeduction > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 주택자금 공제</th><td>-' + fmt(housingDeduction) + '원</td></tr>';
        }
        bHtml += '<tr class="tg-yet-highlight"><th>과세표준</th><td>' + fmt(taxBase) + '원</td></tr>';
        // 적용 세율 표시
        var appliedRate = '';
        if(taxBase <= 14000000) appliedRate = '6%';
        else if(taxBase <= 50000000) appliedRate = '최고 15%';
        else if(taxBase <= 88000000) appliedRate = '최고 24%';
        else if(taxBase <= 150000000) appliedRate = '최고 35%';
        else if(taxBase <= 300000000) appliedRate = '최고 38%';
        else if(taxBase <= 500000000) appliedRate = '최고 40%';
        else if(taxBase <= 1000000000) appliedRate = '최고 42%';
        else appliedRate = '최고 45%';
        bHtml += '<tr class="tg-yet-highlight"><th>산출세액 (세율 ' + appliedRate + ')</th><td>' + fmt(calculatedTax) + '원</td></tr>';
        bHtml += '<tr><th>&nbsp;&nbsp;- 근로소득세액공제</th><td>-' + fmt(earnedIncomeTaxCredit) + '원</td></tr>';
        if(childTaxCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 자녀세액공제 (' + children + '명)</th><td>-' + fmt(childTaxCredit) + '원</td></tr>';
        }
        if(medTaxCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 의료비 세액공제</th><td>-' + fmt(medTaxCredit) + '원</td></tr>';
        }
        if(eduTaxCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 교육비 세액공제</th><td>-' + fmt(eduTaxCredit) + '원</td></tr>';
        }
        if(donationCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 기부금 세액공제</th><td>-' + fmt(donationCredit) + '원</td></tr>';
        }
        if(insuranceTaxCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 보험료 세액공제</th><td>-' + fmt(insuranceTaxCredit) + '원</td></tr>';
        }
        if(rentCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 월세 세액공제</th><td>-' + fmt(rentCredit) + '원</td></tr>';
        }
        if(pensionCredit > 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 연금저축/IRP 세액공제</th><td>-' + fmt(pensionCredit) + '원</td></tr>';
        }
        if(itemizedTaxCredits === standardTaxCredit && medTaxCredit === 0 && eduTaxCredit === 0 && donationCredit === 0 && insuranceTaxCredit === 0 && rentCredit === 0 && pensionCredit === 0){
            bHtml += '<tr><th>&nbsp;&nbsp;- 표준세액공제</th><td>-' + fmt(standardTaxCredit) + '원</td></tr>';
        }
        bHtml += '<tr class="tg-yet-highlight"><th>결정세액</th><td>' + fmt(determinedTax) + '원</td></tr>';
        bHtml += '<tr><th>기납부세액</th><td>' + fmt(prepaid) + '원</td></tr>';
        bHtml += '<tr class="tg-yet-total ' + (isRefund ? 'refund' : 'extra') + '"><th>' + (isRefund ? '예상 환급액' : '예상 추가납부액') + '</th><td>' + (isRefund ? '+' : '-') + ' ' + fmt(absRefund) + '원</td></tr>';
        bHtml += '</table>';
        $('tgYetBreakdown').innerHTML = bHtml;

        // Tips
        var tips = [];
        if(pension < 9000000 && pension < salary * 0.3){
            var maxPension = Math.min(9000000, salary * 0.3);
            var additionalSaving = maxPension - pension;
            var additionalCredit = additionalSaving * pensionRate;
            if(additionalCredit > 10000){
                tips.push('연금저축/IRP를 ' + fmtMan(additionalSaving) + ' 더 납입하면 약 ' + fmtMan(additionalCredit) + ' 추가 세액공제가 가능합니다.');
            }
        }
        if(credit > 0 && debit === 0){
            tips.push('체크카드나 현금영수증을 활용하면 공제율이 15% → 30%로 2배 높아집니다. 총급여 25% 초과분부터는 체크카드 사용을 권장합니다.');
        }
        var totalCard = credit + debit + market + transit;
        if(totalCard < salary * 0.25){
            tips.push('카드 사용 총액이 총급여의 25%(' + fmtMan(salary * 0.25) + ')에 미달하여 신용카드 공제가 발생하지 않았습니다. 소비를 더 늘리기보다 다른 공제 항목을 활용하세요.');
        }
        if(salary <= 80000000 && rent === 0){
            tips.push('월세를 내고 있다면 월세 세액공제(15~17%)를 받을 수 있습니다. 임대차계약서와 이체 내역을 준비하세요.');
        }
        if(insurance === 0){
            tips.push('보장성 보험에 가입되어 있다면 연 100만원 한도 내에서 12% 세액공제를 받을 수 있습니다.');
        }
        if(donation === 0){
            tips.push('기부금(법정·지정 기부금)이 있다면 1천만원 이하 15%, 초과 30% 세액공제를 받을 수 있습니다.');
        }
        if(market === 0 && transit === 0){
            tips.push('전통시장(40%)과 대중교통(80%)은 공제율이 매우 높습니다. 각각 추가 한도 100만원이 적용되므로 적극 활용하세요.');
        }
        if(children > 0 && val('tgYetEduChild') === 0){
            tips.push('자녀 교육비(학원비·교복구입비·초중고 수업료 등)가 있다면 15% 세액공제 대상입니다.');
        }
        if(!isRefund){
            tips.push('추가납부가 발생한 경우, 누락된 공제 항목이 없는지 확인하세요. 특히 기부금 영수증, 안경 구입비, 보청기, 장애인보장구 등 놓치기 쉬운 의료비를 확인하세요.');
        }

        var tHtml = '<h4>절세 팁</h4>';
        for(var i = 0; i < Math.min(tips.length, 5); i++){
            tHtml += '<div class="tg-yet-tip-item"><span class="tip-icon">&#x1F4A1;</span><span>' + tips[i] + '</span></div>';
        }
        $('tgYetTips').innerHTML = tHtml;

        // Show result
        var panels = document.querySelectorAll('.tg-yet-panel');
        for(var i=0;i<panels.length;i++) panels[i].classList.remove('active');
        $('tgYetResult').classList.add('active');

        // Update progress to show all done
        var dots = document.querySelectorAll('.tg-yet-step-dot');
        for(var i=0;i<dots.length;i++){
            dots[i].classList.remove('active');
            dots[i].classList.add('done');
        }
        $('tgYetLine1').classList.add('active');
        $('tgYetLine2').classList.add('active');

        window.scrollTo({top: document.querySelector('.tg-yet-progress').offsetTop - 80, behavior:'smooth'});
    };

    /* ─── Reset ─── */
    window.tgYetReset = function(){
        tgYetGoStep(1);
        // Reset step 1 dots
        var dots = document.querySelectorAll('.tg-yet-step-dot');
        var labels = document.querySelectorAll('.tg-yet-step-label');
        for(var i=0;i<dots.length;i++){
            dots[i].classList.remove('active','done');
            labels[i].classList.remove('active');
        }
        dots[0].classList.add('active');
        labels[0].classList.add('active');
        $('tgYetLine1').classList.remove('active');
        $('tgYetLine2').classList.remove('active');
    };

})();
</script>

    <?php
    return ob_get_clean();
}
