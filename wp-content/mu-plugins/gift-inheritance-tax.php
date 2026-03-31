<?php
/**
 * Plugin Name: Thisgun Gift & Inheritance Tax Calculator (증여세·상속세 계산기)
 * Description: 증여세·상속세 계산기 - 순수 클라이언트 사이드 계산 (shortcode: [nalkkul_gift_tax])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_gift_tax]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_gift_tax', 'nalkkul_gift_tax_render' );

function nalkkul_gift_tax_render( $atts ) {
    ob_start();
    ?>

    <style>
    /* ── Reset & Container ── */
    .tg-git-wrap{max-width:900px;margin:30px auto;font-family:'Pretendard','Apple SD Gothic Neo','Malgun Gothic',sans-serif;color:#1e1e2f}
    .tg-git-wrap *,.tg-git-wrap *::before,.tg-git-wrap *::after{box-sizing:border-box}
    .tg-git-card{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(124,58,237,.08);padding:32px;margin-bottom:24px;border:1px solid #f0ecf9}

    /* ── Tabs ── */
    .tg-git-tabs{display:flex;gap:0;margin-bottom:0;border-radius:12px;overflow:hidden;border:2px solid #7c3aed;background:#f8f5ff}
    .tg-git-tab{flex:1;padding:14px 20px;text-align:center;font-size:15px;font-weight:700;cursor:pointer;border:none;background:transparent;color:#7c3aed;transition:all .25s;position:relative}
    .tg-git-tab.active{background:#7c3aed;color:#fff}
    .tg-git-tab:hover:not(.active){background:rgba(124,58,237,.1)}
    .tg-git-panel{display:none;animation:tgGitFadeIn .35s ease}
    .tg-git-panel.active{display:block}
    @keyframes tgGitFadeIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

    /* ── Header ── */
    .tg-git-header{text-align:center;margin-bottom:28px}
    .tg-git-header h2{font-size:26px;font-weight:800;color:#7c3aed;margin:0 0 6px}
    .tg-git-header p{color:#6b7280;font-size:14px;margin:0}
    .tg-git-icon{font-size:42px;margin-bottom:8px;display:block}

    /* ── Form ── */
    .tg-git-form-group{margin-bottom:20px}
    .tg-git-label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:6px}
    .tg-git-helper{display:block;font-size:12px;color:#9ca3af;margin-top:3px}
    .tg-git-input,.tg-git-select{width:100%;padding:12px 16px;border:2px solid #e5e7eb;border-radius:10px;font-size:15px;transition:border-color .2s,box-shadow .2s;background:#fff;color:#1e1e2f;outline:none}
    .tg-git-input:focus,.tg-git-select:focus{border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124,58,237,.12)}
    .tg-git-input::placeholder{color:#c4c9d2}
    .tg-git-input-suffix{position:relative}
    .tg-git-input-suffix .tg-git-input{padding-right:40px}
    .tg-git-input-suffix::after{content:'원';position:absolute;right:16px;top:50%;transform:translateY(-50%);font-size:14px;color:#9ca3af;pointer-events:none}
    .tg-git-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    @media(max-width:640px){.tg-git-row{grid-template-columns:1fr}}

    /* ── Checkbox ── */
    .tg-git-check{display:flex;align-items:center;gap:10px;padding:12px 16px;border:2px solid #e5e7eb;border-radius:10px;cursor:pointer;transition:all .2s}
    .tg-git-check:hover{border-color:#7c3aed;background:#faf8ff}
    .tg-git-check input[type=checkbox]{width:18px;height:18px;accent-color:#7c3aed;cursor:pointer}
    .tg-git-check span{font-size:14px;font-weight:600;color:#374151}

    /* ── Button ── */
    .tg-git-btn{width:100%;padding:16px;border:none;border-radius:12px;font-size:16px;font-weight:800;cursor:pointer;transition:all .25s;background:linear-gradient(135deg,#7c3aed,#a855f7);color:#fff;box-shadow:0 4px 16px rgba(124,58,237,.3);margin-top:8px}
    .tg-git-btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(124,58,237,.4)}
    .tg-git-btn:active{transform:translateY(0)}

    /* ── Results ── */
    .tg-git-result{display:none;animation:tgGitFadeIn .5s ease}
    .tg-git-result.show{display:block}
    .tg-git-result-hero{text-align:center;padding:32px 24px;background:linear-gradient(135deg,#7c3aed,#6d28d9);border-radius:16px;color:#fff;margin-bottom:24px}
    .tg-git-result-hero .label{font-size:14px;font-weight:600;opacity:.85;margin-bottom:4px}
    .tg-git-result-hero .amount{font-size:36px;font-weight:900;letter-spacing:-.5px}
    .tg-git-result-hero .sub{font-size:14px;opacity:.8;margin-top:8px}
    @media(max-width:640px){.tg-git-result-hero .amount{font-size:26px}}

    .tg-git-steps{border:1px solid #f0ecf9;border-radius:12px;overflow:hidden}
    .tg-git-step{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #f5f3ff;font-size:14px}
    .tg-git-step:last-child{border-bottom:none}
    .tg-git-step .step-label{color:#6b7280;font-weight:500}
    .tg-git-step .step-val{font-weight:700;color:#1e1e2f;text-align:right}
    .tg-git-step.highlight{background:#faf8ff}
    .tg-git-step.highlight .step-label,.tg-git-step.highlight .step-val{color:#7c3aed;font-weight:800}
    .tg-git-step .step-sub{font-size:12px;color:#9ca3af;margin-top:2px}

    /* ── Rate badge ── */
    .tg-git-rate-badge{display:inline-flex;align-items:center;gap:6px;background:#faf8ff;border:1px solid #e9e0ff;border-radius:8px;padding:6px 14px;font-size:13px;font-weight:700;color:#7c3aed;margin-top:8px}

    /* ── Tips ── */
    .tg-git-tips{margin-top:24px}
    .tg-git-tips h4{font-size:16px;font-weight:800;color:#7c3aed;margin:0 0 12px;display:flex;align-items:center;gap:6px}
    .tg-git-tip-item{display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f5f3ff;font-size:13px;line-height:1.6;color:#4b5563}
    .tg-git-tip-item:last-child{border-bottom:none}
    .tg-git-tip-icon{flex-shrink:0;width:24px;height:24px;border-radius:50%;background:#f0ecf9;display:flex;align-items:center;justify-content:center;font-size:12px;margin-top:2px}

    /* ── SEO text ── */
    .tg-git-seo{margin-top:32px;padding:24px;background:#faf8ff;border-radius:12px;border:1px solid #f0ecf9}
    .tg-git-seo h3{font-size:18px;font-weight:800;color:#1e1e2f;margin:0 0 12px}
    .tg-git-seo h4{font-size:15px;font-weight:700;color:#374151;margin:20px 0 8px}
    .tg-git-seo p,.tg-git-seo li{font-size:13px;line-height:1.8;color:#4b5563}
    .tg-git-seo ul{padding-left:18px;margin:8px 0}
    .tg-git-faq-q{font-weight:700;color:#7c3aed;margin-top:16px;font-size:14px}
    .tg-git-faq-a{font-size:13px;color:#4b5563;line-height:1.7;margin-top:4px}
    .tg-git-disclaimer{margin-top:20px;padding:14px;background:#fef3c7;border-radius:8px;font-size:12px;color:#92400e;line-height:1.6}

    /* ── Dark Mode ── */
    body.dark-mode .tg-git-wrap{color:#e5e7eb}
    body.dark-mode .tg-git-card{background:#1f2937;border-color:#374151;box-shadow:0 4px 24px rgba(0,0,0,.3)}
    body.dark-mode .tg-git-tabs{background:#111827;border-color:#7c3aed}
    body.dark-mode .tg-git-tab{color:#a78bfa}
    body.dark-mode .tg-git-tab.active{background:#7c3aed;color:#fff}
    body.dark-mode .tg-git-tab:hover:not(.active){background:rgba(124,58,237,.2)}
    body.dark-mode .tg-git-label{color:#d1d5db}
    body.dark-mode .tg-git-input,body.dark-mode .tg-git-select{background:#111827;border-color:#374151;color:#e5e7eb}
    body.dark-mode .tg-git-input::placeholder{color:#6b7280}
    body.dark-mode .tg-git-input-suffix::after{color:#6b7280}
    body.dark-mode .tg-git-check{border-color:#374151}
    body.dark-mode .tg-git-check:hover{border-color:#7c3aed;background:rgba(124,58,237,.1)}
    body.dark-mode .tg-git-check span{color:#d1d5db}
    body.dark-mode .tg-git-steps{border-color:#374151}
    body.dark-mode .tg-git-step{border-bottom-color:#1f2937;color:#e5e7eb}
    body.dark-mode .tg-git-step .step-label{color:#9ca3af}
    body.dark-mode .tg-git-step .step-val{color:#e5e7eb}
    body.dark-mode .tg-git-step.highlight{background:rgba(124,58,237,.1)}
    body.dark-mode .tg-git-step.highlight .step-label,body.dark-mode .tg-git-step.highlight .step-val{color:#a78bfa}
    body.dark-mode .tg-git-rate-badge{background:rgba(124,58,237,.15);border-color:#4c1d95;color:#a78bfa}
    body.dark-mode .tg-git-tips h4{color:#a78bfa}
    body.dark-mode .tg-git-tip-item{border-bottom-color:#1f2937;color:#9ca3af}
    body.dark-mode .tg-git-tip-icon{background:rgba(124,58,237,.2)}
    body.dark-mode .tg-git-seo{background:#111827;border-color:#374151}
    body.dark-mode .tg-git-seo h3{color:#e5e7eb}
    body.dark-mode .tg-git-seo h4{color:#d1d5db}
    body.dark-mode .tg-git-seo p,body.dark-mode .tg-git-seo li{color:#9ca3af}
    body.dark-mode .tg-git-faq-q{color:#a78bfa}
    body.dark-mode .tg-git-faq-a{color:#9ca3af}
    body.dark-mode .tg-git-disclaimer{background:#451a03;color:#fbbf24}
    body.dark-mode .tg-git-helper{color:#6b7280}
    </style>

    <div class="tg-git-wrap">

        <!-- ── Tabs ── -->
        <div class="tg-git-card" style="padding-bottom:0">
            <div class="tg-git-tabs">
                <button class="tg-git-tab active" data-tab="gift" type="button">증여세 계산기</button>
                <button class="tg-git-tab" data-tab="inherit" type="button">상속세 계산기</button>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════
             TAB 1: 증여세 계산기
        ═══════════════════════════════════════════ -->
        <div class="tg-git-panel active" id="tg-git-panel-gift">
            <div class="tg-git-card">
                <div class="tg-git-header">
                    <span class="tg-git-icon">🎁</span>
                    <h2>증여세 계산기</h2>
                    <p>증여재산가액과 관계를 입력하면 예상 증여세를 자동 계산합니다</p>
                </div>

                <div class="tg-git-form-group">
                    <label class="tg-git-label">증여재산가액</label>
                    <div class="tg-git-input-suffix">
                        <input type="text" id="tg-git-gift-amount" class="tg-git-input" placeholder="예: 500,000,000" inputmode="numeric">
                    </div>
                    <span class="tg-git-helper">증여받는 재산의 시가 또는 평가액을 입력하세요</span>
                </div>

                <div class="tg-git-form-group">
                    <label class="tg-git-label">증여자와의 관계</label>
                    <select id="tg-git-relation" class="tg-git-select">
                        <option value="spouse">배우자</option>
                        <option value="lineal_asc_adult" selected>직계존속 (성년 자녀가 부모로부터)</option>
                        <option value="lineal_asc_minor">직계존속 (미성년 자녀가 부모로부터)</option>
                        <option value="lineal_desc">직계비속 (부모가 자녀로부터)</option>
                        <option value="relative">기타친족 (6촌 이내 혈족, 4촌 이내 인척)</option>
                        <option value="other">기타</option>
                    </select>
                </div>

                <div class="tg-git-row">
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">이전 10년 이내 증여받은 금액</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-prev-gift" class="tg-git-input" placeholder="0" inputmode="numeric">
                        </div>
                        <span class="tg-git-helper">같은 증여자로부터 10년 내 받은 총액</span>
                    </div>
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">채무인수액 (부담부증여)</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-debt" class="tg-git-input" placeholder="0" inputmode="numeric">
                        </div>
                        <span class="tg-git-helper">증여재산에 담보된 채무를 인수하는 경우</span>
                    </div>
                </div>

                <div class="tg-git-row">
                    <label class="tg-git-check">
                        <input type="checkbox" id="tg-git-gen-skip">
                        <span>세대생략 증여 (조부모 → 손자녀)</span>
                    </label>
                    <label class="tg-git-check">
                        <input type="checkbox" id="tg-git-self-report" checked>
                        <span>자진신고 (3% 세액공제)</span>
                    </label>
                </div>

                <button type="button" class="tg-git-btn" id="tg-git-calc-gift">증여세 계산하기</button>
            </div>

            <!-- Gift Result -->
            <div class="tg-git-result" id="tg-git-result-gift">
                <div class="tg-git-card">
                    <div class="tg-git-result-hero" id="tg-git-gift-hero">
                        <div class="label">예상 증여세 납부세액</div>
                        <div class="amount" id="tg-git-gift-final">0원</div>
                        <div class="sub" id="tg-git-gift-rate-text"></div>
                    </div>

                    <div class="tg-git-steps" id="tg-git-gift-steps"></div>

                    <div class="tg-git-tips" id="tg-git-gift-tips"></div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════
             TAB 2: 상속세 계산기
        ═══════════════════════════════════════════ -->
        <div class="tg-git-panel" id="tg-git-panel-inherit">
            <div class="tg-git-card">
                <div class="tg-git-header">
                    <span class="tg-git-icon">🏛️</span>
                    <h2>상속세 계산기</h2>
                    <p>상속재산과 공제 항목을 입력하면 예상 상속세를 계산합니다</p>
                </div>

                <div class="tg-git-form-group">
                    <label class="tg-git-label">총 상속재산가액</label>
                    <div class="tg-git-input-suffix">
                        <input type="text" id="tg-git-inh-total" class="tg-git-input" placeholder="예: 1,000,000,000" inputmode="numeric">
                    </div>
                    <span class="tg-git-helper">피상속인이 남긴 모든 재산의 시가 합계</span>
                </div>

                <div class="tg-git-row">
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">채무 (피상속인의 부채)</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-inh-debt" class="tg-git-input" placeholder="0" inputmode="numeric">
                        </div>
                    </div>
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">장례비용</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-inh-funeral" class="tg-git-input" placeholder="10,000,000" inputmode="numeric">
                        </div>
                        <span class="tg-git-helper">공제범위: 최소 500만원 ~ 최대 1,500만원</span>
                    </div>
                </div>

                <div class="tg-git-row">
                    <label class="tg-git-check">
                        <input type="checkbox" id="tg-git-inh-has-spouse" checked>
                        <span>배우자 생존</span>
                    </label>
                    <div class="tg-git-form-group" id="tg-git-inh-spouse-wrap">
                        <label class="tg-git-label">배우자 실제 상속액</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-inh-spouse-amt" class="tg-git-input" placeholder="0" inputmode="numeric">
                        </div>
                        <span class="tg-git-helper">배우자공제: 최소 5억 ~ 최대 30억 (법정상속분 한도)</span>
                    </div>
                </div>

                <div class="tg-git-row">
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">자녀 수</label>
                        <select id="tg-git-inh-children" class="tg-git-select">
                            <option value="0">0명</option>
                            <option value="1" selected>1명</option>
                            <option value="2">2명</option>
                            <option value="3">3명</option>
                            <option value="4">4명</option>
                            <option value="5">5명 이상</option>
                        </select>
                    </div>
                    <div class="tg-git-form-group">
                        <label class="tg-git-label">금융재산 (순금융재산)</label>
                        <div class="tg-git-input-suffix">
                            <input type="text" id="tg-git-inh-finance" class="tg-git-input" placeholder="0" inputmode="numeric">
                        </div>
                        <span class="tg-git-helper">예금·주식·보험 등에서 금융부채를 뺀 순액</span>
                    </div>
                </div>

                <div class="tg-git-row">
                    <label class="tg-git-check">
                        <input type="checkbox" id="tg-git-inh-cohab">
                        <span>동거주택공제 (10년 이상 동거, 무주택 상속인)</span>
                    </label>
                    <label class="tg-git-check">
                        <input type="checkbox" id="tg-git-inh-self-report" checked>
                        <span>자진신고 (3% 세액공제)</span>
                    </label>
                </div>

                <button type="button" class="tg-git-btn" id="tg-git-calc-inherit">상속세 계산하기</button>
            </div>

            <!-- Inherit Result -->
            <div class="tg-git-result" id="tg-git-result-inherit">
                <div class="tg-git-card">
                    <div class="tg-git-result-hero" id="tg-git-inh-hero">
                        <div class="label">예상 상속세 납부세액</div>
                        <div class="amount" id="tg-git-inh-final">0원</div>
                        <div class="sub" id="tg-git-inh-rate-text"></div>
                    </div>

                    <div class="tg-git-steps" id="tg-git-inh-steps"></div>

                    <div class="tg-git-tips" id="tg-git-inh-tips"></div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════
             SEO TEXT
        ═══════════════════════════════════════════ -->
        <div class="tg-git-seo">
            <h3>증여세·상속세 안내</h3>
            <p>증여세와 상속세는 무상으로 재산을 이전받을 때 부과되는 세금입니다. 증여세는 살아있는 사람으로부터 재산을 무상으로 받을 때, 상속세는 사망으로 인해 재산을 물려받을 때 각각 부과됩니다. 두 세금 모두 동일한 세율 구조(10%~50%)를 적용하며, 다양한 공제 제도를 통해 세 부담을 줄일 수 있습니다.</p>

            <h4>증여세 핵심 정리</h4>
            <ul>
                <li><strong>증여공제 한도</strong>: 배우자 6억원, 성년 자녀(직계존속) 5천만원, 미성년 자녀 2천만원, 직계비속 5천만원, 기타친족 1천만원 (10년간 합산)</li>
                <li><strong>세율</strong>: 1억 이하 10%, 1~5억 20%, 5~10억 30%, 10~30억 40%, 30억 초과 50%</li>
                <li><strong>세대생략 할증</strong>: 조부모가 손자녀에게 직접 증여 시 산출세액의 30% 할증 (미성년 수증자가 20억 초과 시 40%)</li>
                <li><strong>자진신고 공제</strong>: 신고기한 내 자진신고 시 산출세액의 3% 공제</li>
            </ul>

            <h4>상속세 핵심 정리</h4>
            <ul>
                <li><strong>기초공제</strong>: 2억원 (모든 상속에 기본 적용)</li>
                <li><strong>일괄공제</strong>: 5억원 (기초공제+인적공제 합산 대신 선택 가능)</li>
                <li><strong>배우자공제</strong>: 최소 5억원 ~ 최대 30억원 (법정상속분 한도 내)</li>
                <li><strong>금융재산공제</strong>: 순금융재산의 20% (최대 2억원, 2천만원 이하 전액, 2천만~1억은 2천만원)</li>
                <li><strong>동거주택공제</strong>: 피상속인과 10년 이상 동거한 무주택 상속인에게 최대 6억원</li>
            </ul>

            <h4>자주 묻는 질문 (FAQ)</h4>

            <p class="tg-git-faq-q">Q. 증여공제는 증여자 1인당인가요, 수증자 1인당인가요?</p>
            <p class="tg-git-faq-a">A. 증여공제는 <strong>수증자(받는 사람) 기준</strong>으로 10년간 합산하여 적용됩니다. 예를 들어 아버지와 어머니가 각각 5천만원씩 성년 자녀에게 증여하면, 직계존속 공제 한도 5천만원을 초과하는 5천만원에 대해 증여세가 발생합니다.</p>

            <p class="tg-git-faq-q">Q. 부담부증여란 무엇인가요?</p>
            <p class="tg-git-faq-a">A. 재산과 함께 해당 재산에 담보된 채무(대출 등)를 수증자가 인수하는 형태의 증여입니다. 채무 인수액만큼 증여세 과세가액에서 차감되지만, 해당 부분은 증여자에게 양도소득세가 부과될 수 있습니다.</p>

            <p class="tg-git-faq-q">Q. 상속세 일괄공제와 기초공제+인적공제 중 어떤 것이 유리한가요?</p>
            <p class="tg-git-faq-a">A. 기초공제(2억) + 인적공제(자녀 1인당 5천만원 등)의 합계가 5억원 미만이면 일괄공제(5억원)가 유리합니다. 자녀가 많거나 미성년·장애인 공제 대상이 있는 경우에는 개별 공제 합산이 더 클 수 있으니 비교가 필요합니다. 이 계산기에서는 자동으로 유리한 방식을 선택합니다.</p>

            <p class="tg-git-faq-q">Q. 증여 후 10년 이내 증여자가 사망하면 어떻게 되나요?</p>
            <p class="tg-git-faq-a">A. 상속개시일(사망일) 전 10년 이내에 상속인에게 증여한 재산은 상속재산에 합산되어 상속세가 과세됩니다. 다만, 이미 납부한 증여세는 상속세에서 공제(기납부세액공제)됩니다.</p>

            <div class="tg-git-disclaimer">
                <strong>면책조항:</strong> 이 계산기는 참고용이며, 실제 세금은 개별 상황에 따라 달라질 수 있습니다. 정확한 세액 산출은 세무사, 회계사 등 전문가와 상담하시기 바랍니다. 본 계산기의 세율과 공제 기준은 2024년 세법 기준이며, 법률 개정 시 변경될 수 있습니다.
            </div>
        </div>

    </div><!-- /.tg-git-wrap -->

    <script>
    (function(){
        'use strict';

        /* ── Helpers ── */
        function parseNum(str){
            if(!str) return 0;
            return parseInt(String(str).replace(/[^0-9]/g,''),10) || 0;
        }
        function fmtWon(n){
            if(n<0) n=0;
            if(n===0) return '0원';
            var parts=[];
            var jo=Math.floor(n/1000000000000);
            var eok=Math.floor((n%1000000000000)/100000000);
            var man=Math.floor((n%100000000)/10000);
            var rest=n%10000;
            if(jo>0) parts.push(jo.toLocaleString()+'조');
            if(eok>0) parts.push(eok.toLocaleString()+'억');
            if(man>0) parts.push(man.toLocaleString()+'만');
            if(rest>0 && n<100000000) parts.push(rest.toLocaleString());
            if(parts.length===0) return '0원';
            return parts.join(' ')+'원';
        }
        function fmtNum(n){
            return Math.max(0,Math.round(n)).toLocaleString()+'원';
        }
        function fmtInput(el){
            var v=el.value.replace(/[^0-9]/g,'');
            if(v===''){el.value='';return;}
            el.value=parseInt(v,10).toLocaleString();
        }

        /* ── Auto-format inputs ── */
        var inputs=document.querySelectorAll('.tg-git-input');
        inputs.forEach(function(inp){
            inp.addEventListener('input',function(){fmtInput(this);});
        });

        /* ── Tabs ── */
        var tabs=document.querySelectorAll('.tg-git-tab');
        var panels=document.querySelectorAll('.tg-git-panel');
        tabs.forEach(function(tab){
            tab.addEventListener('click',function(){
                tabs.forEach(function(t){t.classList.remove('active');});
                panels.forEach(function(p){p.classList.remove('active');});
                tab.classList.add('active');
                var target=tab.getAttribute('data-tab');
                document.getElementById('tg-git-panel-'+target).classList.add('active');
            });
        });

        /* ── Spouse toggle ── */
        var spouseChk=document.getElementById('tg-git-inh-has-spouse');
        var spouseWrap=document.getElementById('tg-git-inh-spouse-wrap');
        function toggleSpouse(){
            spouseWrap.style.display=spouseChk.checked?'block':'none';
        }
        spouseChk.addEventListener('change',toggleSpouse);
        toggleSpouse();

        /* ── Tax Rate Calc (common) ── */
        function calcTax(taxBase){
            if(taxBase<=0) return {tax:0,rate:0,bracket:''};
            var tax,rate,bracket;
            if(taxBase<=100000000){
                tax=taxBase*0.10;
                rate=10;
                bracket='1억 이하 (10%)';
            } else if(taxBase<=500000000){
                tax=10000000+(taxBase-100000000)*0.20;
                rate=20;
                bracket='1억~5억 (20%)';
            } else if(taxBase<=1000000000){
                tax=90000000+(taxBase-500000000)*0.30;
                rate=30;
                bracket='5억~10억 (30%)';
            } else if(taxBase<=3000000000){
                tax=240000000+(taxBase-1000000000)*0.40;
                rate=40;
                bracket='10억~30억 (40%)';
            } else {
                tax=1040000000+(taxBase-3000000000)*0.50;
                rate=50;
                bracket='30억 초과 (50%)';
            }
            return {tax:Math.round(tax),rate:rate,bracket:bracket};
        }

        /* ── Deduction by relation ── */
        function getDeduction(relation){
            switch(relation){
                case 'spouse': return 600000000;
                case 'lineal_asc_adult': return 50000000;
                case 'lineal_asc_minor': return 20000000;
                case 'lineal_desc': return 50000000;
                case 'relative': return 10000000;
                default: return 0;
            }
        }
        function getRelationLabel(relation){
            switch(relation){
                case 'spouse': return '배우자 공제 (6억원)';
                case 'lineal_asc_adult': return '직계존속 공제 - 성년 (5천만원)';
                case 'lineal_asc_minor': return '직계존속 공제 - 미성년 (2천만원)';
                case 'lineal_desc': return '직계비속 공제 (5천만원)';
                case 'relative': return '기타친족 공제 (1천만원)';
                default: return '공제 없음';
            }
        }

        /* ── Build Steps HTML ── */
        function buildSteps(steps){
            var html='';
            steps.forEach(function(s){
                var cls=s.highlight?'tg-git-step highlight':'tg-git-step';
                html+='<div class="'+cls+'">';
                html+='<div><span class="step-label">'+s.label+'</span>';
                if(s.sub) html+='<div class="step-sub">'+s.sub+'</div>';
                html+='</div>';
                html+='<span class="step-val">'+s.value+'</span>';
                html+='</div>';
            });
            return html;
        }

        /* ── Build Tips HTML ── */
        function buildTips(tips){
            var html='<h4>💡 절세 팁</h4>';
            tips.forEach(function(tip){
                html+='<div class="tg-git-tip-item">';
                html+='<div class="tg-git-tip-icon">✓</div>';
                html+='<div>'+tip+'</div>';
                html+='</div>';
            });
            return html;
        }

        /* ═══════════════════════════════════════════
         *  GIFT TAX CALCULATION
         * ═══════════════════════════════════════════ */
        document.getElementById('tg-git-calc-gift').addEventListener('click',function(){
            var giftAmt=parseNum(document.getElementById('tg-git-gift-amount').value);
            var relation=document.getElementById('tg-git-relation').value;
            var prevGift=parseNum(document.getElementById('tg-git-prev-gift').value);
            var debt=parseNum(document.getElementById('tg-git-debt').value);
            var genSkip=document.getElementById('tg-git-gen-skip').checked;
            var selfReport=document.getElementById('tg-git-self-report').checked;

            if(giftAmt<=0){alert('증여재산가액을 입력해주세요.');return;}

            // 1. 과세가액
            var taxableValue=giftAmt-debt;
            if(taxableValue<0) taxableValue=0;

            // 2. 증여공제
            var deductionMax=getDeduction(relation);
            var deductionUsed=Math.max(0,deductionMax-prevGift);
            if(deductionUsed<0) deductionUsed=0;

            // 3. 과세표준
            var taxBase=taxableValue-deductionUsed;
            if(taxBase<0) taxBase=0;

            // 4. 산출세액
            var result=calcTax(taxBase);
            var calcedTax=result.tax;

            // 5. 세대생략 할증
            var genSkipAmt=0;
            if(genSkip && calcedTax>0){
                // 미성년 수증자 20억 초과 시 40%, 그 외 30%
                var isMinorOver20=relation==='lineal_asc_minor' && taxBase>2000000000;
                var skipRate=isMinorOver20?0.40:0.30;
                genSkipAmt=Math.round(calcedTax*skipRate);
            }

            var taxAfterSkip=calcedTax+genSkipAmt;

            // 6. 신고세액공제
            var reportDiscount=0;
            if(selfReport && taxAfterSkip>0){
                reportDiscount=Math.round(taxAfterSkip*0.03);
            }

            // 7. 최종 납부세액
            var finalTax=taxAfterSkip-reportDiscount;
            if(finalTax<0) finalTax=0;

            // 실효세율
            var effectiveRate=giftAmt>0?(finalTax/giftAmt*100):0;

            // Build steps
            var steps=[
                {label:'증여재산가액',value:fmtNum(giftAmt)},
                {label:'채무인수액 (차감)',value:debt>0?'- '+fmtNum(debt):'-',sub:debt>0?'부담부증여로 인한 차감':''},
                {label:'증여세 과세가액',value:fmtNum(taxableValue),highlight:true},
                {label:'증여공제',value:'- '+fmtNum(deductionUsed),sub:getRelationLabel(relation)+(prevGift>0?' (이전 증여분 '+fmtNum(prevGift)+' 차감)':'')},
                {label:'과세표준',value:fmtNum(taxBase),highlight:true},
                {label:'적용세율',value:result.bracket||'-',sub:'누진세율 적용'},
                {label:'산출세액',value:fmtNum(calcedTax)}
            ];
            if(genSkip){
                steps.push({label:'세대생략 할증',value:'+ '+fmtNum(genSkipAmt),sub:genSkipAmt>0?((relation==='lineal_asc_minor'&&taxBase>2000000000)?'40% 할증 (미성년, 20억 초과)':'30% 할증'):'해당 없음'});
            }
            if(selfReport){
                steps.push({label:'신고세액공제 (3%)',value:'- '+fmtNum(reportDiscount)});
            }
            steps.push({label:'최종 납부세액',value:fmtNum(finalTax),highlight:true});

            // Tips
            var tips=[];
            if(relation==='lineal_asc_adult'||relation==='lineal_asc_minor'){
                tips.push('10년 주기를 활용하세요. 증여공제는 10년마다 새로 적용됩니다. 20세에 5천만원, 30세에 5천만원을 증여하면 각각 비과세됩니다.');
            }
            if(giftAmt>500000000){
                tips.push('고액 증여 시 분할증여를 고려하세요. 10년 단위로 나누어 증여하면 낮은 세율 구간을 반복 활용할 수 있습니다.');
            }
            if(relation==='spouse'){
                tips.push('배우자 간 증여 후 양도하면 양도소득세를 절감할 수 있습니다. 단, 증여 후 10년 이내 양도 시 취득가액 이월 규정에 주의하세요.');
            }
            if(genSkip){
                tips.push('세대생략 증여는 30% 할증이 붙지만, 2세대에 걸친 이중과세를 피할 수 있어 총 세 부담이 줄어들 수 있습니다.');
            }
            tips.push('자진신고는 필수! 신고기한(증여일이 속하는 달의 말일로부터 3개월) 내에 신고하면 3%를 공제받을 수 있습니다.');
            tips.push('현금보다 부동산을 증여하면 시가 대비 낮은 기준시가로 평가될 수 있어 절세 효과가 있을 수 있습니다. 단, 최근 시가 인정 범위가 확대되고 있으니 주의하세요.');

            // Render
            document.getElementById('tg-git-gift-final').textContent=fmtWon(finalTax);
            document.getElementById('tg-git-gift-rate-text').textContent='실효세율 '+effectiveRate.toFixed(2)+'% | 적용 최고세율 '+result.rate+'%';
            document.getElementById('tg-git-gift-steps').innerHTML=buildSteps(steps);
            document.getElementById('tg-git-gift-tips').innerHTML=buildTips(tips);

            var resultEl=document.getElementById('tg-git-result-gift');
            resultEl.classList.add('show');
            resultEl.scrollIntoView({behavior:'smooth',block:'start'});
        });

        /* ═══════════════════════════════════════════
         *  INHERITANCE TAX CALCULATION
         * ═══════════════════════════════════════════ */
        document.getElementById('tg-git-calc-inherit').addEventListener('click',function(){
            var totalEstate=parseNum(document.getElementById('tg-git-inh-total').value);
            var debt=parseNum(document.getElementById('tg-git-inh-debt').value);
            var funeralInput=parseNum(document.getElementById('tg-git-inh-funeral').value);
            var hasSpouse=document.getElementById('tg-git-inh-has-spouse').checked;
            var spouseAmt=parseNum(document.getElementById('tg-git-inh-spouse-amt').value);
            var children=parseInt(document.getElementById('tg-git-inh-children').value,10)||0;
            var finance=parseNum(document.getElementById('tg-git-inh-finance').value);
            var cohab=document.getElementById('tg-git-inh-cohab').checked;
            var selfReport=document.getElementById('tg-git-inh-self-report').checked;

            if(totalEstate<=0){alert('총 상속재산가액을 입력해주세요.');return;}

            // 1. 장례비 공제 (500만~1500만)
            var funeral=funeralInput;
            if(funeral<5000000) funeral=5000000;
            if(funeral>15000000) funeral=15000000;

            // 2. 과세가액
            var taxableValue=totalEstate-debt-funeral;
            if(taxableValue<0) taxableValue=0;

            // 3. 상속공제 계산
            // 기초공제
            var basicDeduction=200000000;

            // 인적공제 (자녀 1인당 5천만원)
            var personalDeduction=children*50000000;

            // 기초 + 인적 vs 일괄(5억) 비교
            var basicPlusPersonal=basicDeduction+personalDeduction;
            var useBlock=false;
            var generalDeduction;
            if(basicPlusPersonal>=500000000){
                generalDeduction=basicPlusPersonal;
            } else {
                generalDeduction=500000000;
                useBlock=true;
            }

            // 배우자공제
            var spouseDeduction=0;
            var spouseDeductionNote='';
            if(hasSpouse){
                if(spouseAmt<=0){
                    // 배우자가 있지만 상속액을 입력하지 않은 경우 최소 5억
                    spouseDeduction=500000000;
                    spouseDeductionNote='최소 공제 5억원 적용';
                } else {
                    // 법정상속분 한도 내에서 실제 상속액 (최소 5억, 최대 30억)
                    spouseDeduction=spouseAmt;
                    if(spouseDeduction<500000000) spouseDeduction=500000000;
                    if(spouseDeduction>3000000000) spouseDeduction=3000000000;

                    // 법정상속분 한도 체크 (배우자 법정상속분 = 과세가액 * 배우자비율)
                    // 배우자 1.5 : 자녀 각1 → 배우자 비율 = 1.5/(1.5+자녀수)
                    var spouseRatio=children>0?1.5/(1.5+children):1;
                    var legalShare=Math.round(taxableValue*spouseRatio);
                    if(spouseDeduction>legalShare && legalShare>=500000000){
                        spouseDeduction=legalShare;
                    }
                    if(spouseDeduction<500000000) spouseDeduction=500000000;
                    if(spouseDeduction>3000000000) spouseDeduction=3000000000;
                    spouseDeductionNote='실제 상속액 기준 (법정상속분 한도 적용)';
                }
            }

            // 금융재산공제
            var financeDeduction=0;
            var financeNote='';
            if(finance>0){
                if(finance<=20000000){
                    financeDeduction=finance;
                    financeNote='2천만원 이하 전액 공제';
                } else if(finance<=100000000){
                    financeDeduction=20000000;
                    financeNote='2천만원~1억: 2천만원 공제';
                } else {
                    financeDeduction=Math.round(finance*0.20);
                    if(financeDeduction>200000000) financeDeduction=200000000;
                    financeNote='순금융재산의 20% (최대 2억원)';
                }
            }

            // 동거주택공제
            var cohabDeduction=0;
            if(cohab){
                // 동거주택 상속가액의 100%, 최대 6억
                // 간이 계산으로 최대 6억 적용
                cohabDeduction=600000000;
                // 실제로는 동거주택가액 한도이므로 상속재산 초과 불가
                if(cohabDeduction>taxableValue) cohabDeduction=taxableValue;
            }

            // 4. 총 공제
            var totalDeduction=generalDeduction+spouseDeduction+financeDeduction+cohabDeduction;

            // 과세가액 초과 방지
            if(totalDeduction>taxableValue) totalDeduction=taxableValue;

            // 5. 과세표준
            var taxBase=taxableValue-totalDeduction;
            if(taxBase<0) taxBase=0;

            // 6. 산출세액
            var result=calcTax(taxBase);
            var calcedTax=result.tax;

            // 7. 신고세액공제
            var reportDiscount=0;
            if(selfReport && calcedTax>0){
                reportDiscount=Math.round(calcedTax*0.03);
            }

            // 8. 최종 납부세액
            var finalTax=calcedTax-reportDiscount;
            if(finalTax<0) finalTax=0;

            // 실효세율
            var effectiveRate=totalEstate>0?(finalTax/totalEstate*100):0;

            // Build steps
            var steps=[
                {label:'총 상속재산가액',value:fmtNum(totalEstate)},
                {label:'채무 (차감)',value:debt>0?'- '+fmtNum(debt):'-'},
                {label:'장례비용 (차감)',value:'- '+fmtNum(funeral),sub:funeral!==funeralInput?'공제한도 적용 (500만~1,500만원)':''},
                {label:'상속세 과세가액',value:fmtNum(taxableValue),highlight:true}
            ];

            // 공제 내역
            if(useBlock){
                steps.push({label:'일괄공제',value:'- '+fmtNum(500000000),sub:'기초(2억)+인적('+fmtNum(personalDeduction)+') = '+fmtNum(basicPlusPersonal)+' < 5억이므로 일괄공제 적용'});
            } else {
                steps.push({label:'기초공제 + 인적공제',value:'- '+fmtNum(basicPlusPersonal),sub:'기초 2억 + 자녀 '+children+'인 × 5천만 = '+fmtNum(basicPlusPersonal)});
            }

            if(hasSpouse){
                steps.push({label:'배우자공제',value:'- '+fmtNum(spouseDeduction),sub:spouseDeductionNote});
            }
            if(financeDeduction>0){
                steps.push({label:'금융재산공제',value:'- '+fmtNum(financeDeduction),sub:financeNote});
            }
            if(cohabDeduction>0){
                steps.push({label:'동거주택공제',value:'- '+fmtNum(cohabDeduction),sub:'최대 6억원'});
            }

            steps.push({label:'총 상속공제',value:'- '+fmtNum(totalDeduction)});
            steps.push({label:'과세표준',value:fmtNum(taxBase),highlight:true});
            steps.push({label:'적용세율',value:result.bracket||'-',sub:'누진세율 적용'});
            steps.push({label:'산출세액',value:fmtNum(calcedTax)});

            if(selfReport){
                steps.push({label:'신고세액공제 (3%)',value:'- '+fmtNum(reportDiscount)});
            }
            steps.push({label:'최종 납부세액',value:fmtNum(finalTax),highlight:true});

            // Tips
            var tips=[];
            if(hasSpouse){
                tips.push('배우자 상속공제를 최대한 활용하세요. 배우자가 법정상속분만큼 실제 상속받으면 최대 30억원까지 공제됩니다.');
            }
            if(!cohab){
                tips.push('동거주택공제 요건(10년 이상 동거, 무주택 상속인)을 충족하면 최대 6억원을 추가 공제받을 수 있습니다.');
            }
            tips.push('사전증여를 활용한 상속세 절세: 10년 이상 전에 미리 증여해두면 상속재산에 합산되지 않아 상속세를 줄일 수 있습니다.');
            tips.push('상속세 신고기한은 상속개시일(사망일)이 속하는 달의 말일로부터 6개월입니다. 기한 내 자진신고 시 3% 공제를 받을 수 있습니다.');
            if(finance>0){
                tips.push('금융재산은 사전에 부동산 등으로 전환하면 평가액이 달라질 수 있지만, 상속 직전 재산 변동은 세무당국의 검증 대상이 될 수 있으니 전문가 상담이 필요합니다.');
            }
            tips.push('가업상속공제(최대 600억), 영농상속공제(최대 30억) 등 특수 공제도 요건 충족 시 활용할 수 있습니다.');

            // Render
            document.getElementById('tg-git-inh-final').textContent=fmtWon(finalTax);
            document.getElementById('tg-git-inh-rate-text').textContent='실효세율 '+effectiveRate.toFixed(2)+'% | 적용 최고세율 '+result.rate+'%';
            document.getElementById('tg-git-inh-steps').innerHTML=buildSteps(steps);
            document.getElementById('tg-git-inh-tips').innerHTML=buildTips(tips);

            var resultEl=document.getElementById('tg-git-result-inherit');
            resultEl.classList.add('show');
            resultEl.scrollIntoView({behavior:'smooth',block:'start'});
        });

    })();
    </script>

    <?php
    return ob_get_clean();
}
