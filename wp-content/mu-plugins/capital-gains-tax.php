<?php
/**
 * Plugin Name: Thisgun Capital Gains Tax Calculator (양도소득세 계산기)
 * Description: 부동산 및 해외주식 양도소득세 계산기 (shortcode: [nalkkul_capital_gains_tax])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_capital_gains_tax]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_capital_gains_tax', 'nalkkul_cgt_render' );

function nalkkul_cgt_render( $atts ) {
    ob_start();
    nalkkul_cgt_styles();
    nalkkul_cgt_html();
    nalkkul_cgt_scripts();
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  HTML
 * ────────────────────────────────────────────── */
function nalkkul_cgt_html() {
?>
<div class="tg-cgt-wrap">
    <div class="tg-cgt-header">
        <h2 class="tg-cgt-title">양도소득세 계산기</h2>
        <p class="tg-cgt-subtitle">부동산 · 해외주식 양도소득세를 간편하게 계산해보세요</p>
    </div>

    <!-- Tabs -->
    <div class="tg-cgt-tabs">
        <button class="tg-cgt-tab tg-cgt-tab--active" data-tab="realestate">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            부동산 양도소득세
        </button>
        <button class="tg-cgt-tab" data-tab="stock">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
            해외주식 양도소득세
        </button>
    </div>

    <!-- Tab 1: 부동산 -->
    <div class="tg-cgt-panel tg-cgt-panel--active" id="tg-cgt-panel-realestate">
        <div class="tg-cgt-card">
            <h3 class="tg-cgt-card-title">매매 정보</h3>
            <div class="tg-cgt-grid">
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-sell">양도가액 (매도 금액)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="text" id="tg-cgt-re-sell" placeholder="0" inputmode="numeric">
                        <span class="tg-cgt-unit">원</span>
                    </div>
                    <small class="tg-cgt-hint" id="tg-cgt-re-sell-hint"></small>
                </div>
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-buy">취득가액 (매수 금액)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="text" id="tg-cgt-re-buy" placeholder="0" inputmode="numeric">
                        <span class="tg-cgt-unit">원</span>
                    </div>
                    <small class="tg-cgt-hint" id="tg-cgt-re-buy-hint"></small>
                </div>
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-expense">필요경비 (취득세, 중개수수료 등)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="text" id="tg-cgt-re-expense" placeholder="0" inputmode="numeric">
                        <span class="tg-cgt-unit">원</span>
                    </div>
                    <small class="tg-cgt-hint" id="tg-cgt-re-expense-hint"></small>
                </div>
            </div>
        </div>

        <div class="tg-cgt-card">
            <h3 class="tg-cgt-card-title">보유 · 거주 정보</h3>
            <div class="tg-cgt-grid">
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-hold-years">보유기간 (년)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="number" id="tg-cgt-re-hold-years" placeholder="0" min="0" max="99">
                        <span class="tg-cgt-unit">년</span>
                    </div>
                </div>
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-hold-months">보유기간 (월)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="number" id="tg-cgt-re-hold-months" placeholder="0" min="0" max="11">
                        <span class="tg-cgt-unit">개월</span>
                    </div>
                </div>
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-live-years">거주기간 (년)</label>
                    <div class="tg-cgt-input-wrap">
                        <input type="number" id="tg-cgt-re-live-years" placeholder="0" min="0" max="99">
                        <span class="tg-cgt-unit">년</span>
                    </div>
                    <small class="tg-cgt-hint">1주택 비과세 판단 및 장기보유특별공제 적용</small>
                </div>
            </div>
        </div>

        <div class="tg-cgt-card">
            <h3 class="tg-cgt-card-title">주택 조건</h3>
            <div class="tg-cgt-grid">
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-house-count">보유 주택 수</label>
                    <select id="tg-cgt-re-house-count">
                        <option value="1">1주택</option>
                        <option value="2">2주택</option>
                        <option value="3">3주택 이상</option>
                    </select>
                </div>
                <div class="tg-cgt-field">
                    <label for="tg-cgt-re-regulated">조정대상지역 여부</label>
                    <select id="tg-cgt-re-regulated">
                        <option value="no">비조정지역</option>
                        <option value="yes">조정대상지역</option>
                    </select>
                </div>
            </div>
        </div>

        <button class="tg-cgt-btn" id="tg-cgt-re-calc">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
            계산하기
        </button>

        <div class="tg-cgt-result" id="tg-cgt-re-result" style="display:none;"></div>
    </div>

    <!-- Tab 2: 해외주식 -->
    <div class="tg-cgt-panel" id="tg-cgt-panel-stock">
        <div class="tg-cgt-card">
            <h3 class="tg-cgt-card-title">해외주식 매매 내역</h3>
            <p class="tg-cgt-card-desc">여러 종목을 합산하여 계산할 수 있습니다. 원화 기준 금액을 입력하세요.</p>
            <div id="tg-cgt-stock-rows">
                <div class="tg-cgt-stock-row" data-row="0">
                    <div class="tg-cgt-stock-row-header">
                        <span class="tg-cgt-stock-row-num">종목 1</span>
                        <button class="tg-cgt-stock-row-del" title="삭제" style="display:none;">&times;</button>
                    </div>
                    <div class="tg-cgt-grid tg-cgt-grid--3">
                        <div class="tg-cgt-field">
                            <label>매도 금액</label>
                            <div class="tg-cgt-input-wrap">
                                <input type="text" class="tg-cgt-st-sell" placeholder="0" inputmode="numeric">
                                <span class="tg-cgt-unit">원</span>
                            </div>
                        </div>
                        <div class="tg-cgt-field">
                            <label>매수 금액</label>
                            <div class="tg-cgt-input-wrap">
                                <input type="text" class="tg-cgt-st-buy" placeholder="0" inputmode="numeric">
                                <span class="tg-cgt-unit">원</span>
                            </div>
                        </div>
                        <div class="tg-cgt-field">
                            <label>매매 수수료</label>
                            <div class="tg-cgt-input-wrap">
                                <input type="text" class="tg-cgt-st-fee" placeholder="0" inputmode="numeric">
                                <span class="tg-cgt-unit">원</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button class="tg-cgt-btn tg-cgt-btn--outline" id="tg-cgt-stock-add">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                종목 추가
            </button>
        </div>

        <button class="tg-cgt-btn" id="tg-cgt-st-calc">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="10" y2="10"/><line x1="14" y1="10" x2="16" y2="10"/><line x1="8" y1="14" x2="10" y2="14"/><line x1="14" y1="14" x2="16" y2="14"/><line x1="8" y1="18" x2="16" y2="18"/></svg>
            계산하기
        </button>

        <div class="tg-cgt-result" id="tg-cgt-st-result" style="display:none;"></div>
    </div>

    <!-- SEO Text -->
    <div class="tg-cgt-seo">
        <h3>양도소득세란?</h3>
        <p>양도소득세는 부동산, 주식 등 자산을 양도(매도)하여 발생한 소득에 대해 부과되는 세금입니다. 양도차익(매도가 - 매수가 - 필요경비)에서 각종 공제를 적용한 후 과세표준에 세율을 곱하여 산출합니다.</p>

        <h4>부동산 양도소득세 핵심 포인트</h4>
        <ul>
            <li><strong>1세대 1주택 비과세:</strong> 양도가액 12억 원 이하이고, 2년 이상 보유 + 2년 이상 거주(조정대상지역) 시 비과세됩니다.</li>
            <li><strong>장기보유특별공제:</strong> 3년 이상 보유 시 연 2%(최대 30%)가 공제되며, 1세대 1주택은 보유·거주기간에 따라 최대 80%까지 공제됩니다.</li>
            <li><strong>다주택 중과:</strong> 조정대상지역 2주택은 기본세율+20%p, 3주택 이상은 기본세율+30%p가 적용됩니다.</li>
            <li><strong>단기 보유 중과:</strong> 1년 미만 보유 시 70%, 1~2년 보유 시 60%의 세율이 적용됩니다.</li>
        </ul>

        <h4>해외주식 양도소득세 핵심 포인트</h4>
        <ul>
            <li>연간 양도차익에서 기본공제 250만 원을 차감한 금액에 22%(소득세 20% + 지방소득세 2%)가 부과됩니다.</li>
            <li>여러 종목의 이익과 손실을 합산(손익통산)하여 계산합니다.</li>
            <li>매년 1월 1일~12월 31일 기준으로 다음 해 5월에 확정신고합니다.</li>
        </ul>

        <details class="tg-cgt-faq">
            <summary><strong>자주 묻는 질문 (FAQ)</strong></summary>
            <div class="tg-cgt-faq-content">
                <h4>Q. 1주택자인데 꼭 거주 2년을 채워야 비과세인가요?</h4>
                <p>A. 조정대상지역에서 취득한 주택은 2년 거주 요건이 필요합니다. 비조정지역 주택은 2년 보유만으로 비과세 가능합니다. 다만 이 계산기에서는 보수적으로 거주기간도 함께 고려합니다.</p>

                <h4>Q. 양도가액 12억 초과 1주택은 어떻게 계산하나요?</h4>
                <p>A. 12억 원까지는 비과세이고, 12억 초과분에 대해서만 양도차익을 안분하여 과세합니다. 계산식: 과세 양도차익 = 양도차익 × (양도가액 - 12억) / 양도가액</p>

                <h4>Q. 해외주식 손실은 다음 해로 이월되나요?</h4>
                <p>A. 아닙니다. 해외주식 양도소득세는 같은 연도 내 손익만 통산 가능하며, 손실의 이월공제는 인정되지 않습니다.</p>

                <h4>Q. 필요경비에는 어떤 것이 포함되나요?</h4>
                <p>A. 취득세, 법무사 비용, 중개수수료, 인테리어 비용(자본적 지출), 양도 시 중개수수료 등이 포함됩니다. 단, 도배·장판 교체 등 수익적 지출은 제외됩니다.</p>
            </div>
        </details>

        <p class="tg-cgt-disclaimer"><strong>면책 조항:</strong> 이 계산기는 참고용이며, 실제 세액은 개인 상황과 최신 세법에 따라 달라질 수 있습니다. 정확한 세금 계산은 세무사 상담을 권장합니다. 본 계산기의 결과에 대해 법적 책임을 지지 않습니다.</p>
    </div>
</div>
<?php
}

/* ──────────────────────────────────────────────
 *  CSS
 * ────────────────────────────────────────────── */
function nalkkul_cgt_styles() {
?>
<style>
/* ── Reset & Container ── */
.tg-cgt-wrap{max-width:900px;margin:0 auto;padding:20px 0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Noto Sans KR',sans-serif;color:#1e293b;line-height:1.6}
.tg-cgt-wrap *,.tg-cgt-wrap *::before,.tg-cgt-wrap *::after{box-sizing:border-box}

/* ── Header ── */
.tg-cgt-header{text-align:center;margin-bottom:28px}
.tg-cgt-title{font-size:1.75rem;font-weight:800;color:#0f172a;margin:0 0 6px}
.tg-cgt-subtitle{font-size:.95rem;color:#64748b;margin:0}

/* ── Tabs ── */
.tg-cgt-tabs{display:flex;gap:0;border-bottom:2px solid #e2e8f0;margin-bottom:24px}
.tg-cgt-tab{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;padding:14px 16px;background:none;border:none;border-bottom:3px solid transparent;margin-bottom:-2px;font-size:.95rem;font-weight:600;color:#64748b;cursor:pointer;transition:all .2s}
.tg-cgt-tab:hover{color:#0d9488;background:rgba(13,148,136,.04)}
.tg-cgt-tab--active{color:#0d9488;border-bottom-color:#0d9488}

/* ── Panels ── */
.tg-cgt-panel{display:none}
.tg-cgt-panel--active{display:block}

/* ── Cards ── */
.tg-cgt-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;margin-bottom:20px}
.tg-cgt-card-title{font-size:1.1rem;font-weight:700;color:#0f172a;margin:0 0 18px;padding-bottom:12px;border-bottom:1px solid #f1f5f9}
.tg-cgt-card-desc{font-size:.88rem;color:#64748b;margin:-10px 0 16px}

/* ── Grid ── */
.tg-cgt-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.tg-cgt-grid--3{grid-template-columns:1fr 1fr 1fr}

/* ── Fields ── */
.tg-cgt-field{display:flex;flex-direction:column;gap:6px}
.tg-cgt-field label{font-size:.85rem;font-weight:600;color:#334155}
.tg-cgt-input-wrap{display:flex;align-items:center;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;transition:border-color .2s}
.tg-cgt-input-wrap:focus-within{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.1)}
.tg-cgt-input-wrap input{flex:1;border:none;padding:10px 12px;font-size:.95rem;outline:none;background:transparent;color:#1e293b;min-width:0}
.tg-cgt-unit{padding:10px 12px;background:#f8fafc;color:#64748b;font-size:.85rem;font-weight:600;white-space:nowrap;border-left:1px solid #e2e8f0}
.tg-cgt-hint{font-size:.78rem;color:#94a3b8}
.tg-cgt-field select{padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:.95rem;color:#1e293b;background:#fff;outline:none;cursor:pointer;transition:border-color .2s}
.tg-cgt-field select:focus{border-color:#0d9488;box-shadow:0 0 0 3px rgba(13,148,136,.1)}

/* ── Buttons ── */
.tg-cgt-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px 24px;border:none;border-radius:10px;font-size:1rem;font-weight:700;cursor:pointer;transition:all .2s;background:linear-gradient(135deg,#0d9488,#0f766e);color:#fff;margin-bottom:24px}
.tg-cgt-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(13,148,136,.3)}
.tg-cgt-btn:active{transform:translateY(0)}
.tg-cgt-btn--outline{background:none;border:2px dashed #cbd5e1;color:#64748b;font-weight:600;font-size:.9rem;margin-top:12px;margin-bottom:0}
.tg-cgt-btn--outline:hover{border-color:#0d9488;color:#0d9488;background:rgba(13,148,136,.04);box-shadow:none;transform:none}

/* ── Stock Rows ── */
.tg-cgt-stock-row{border:1px solid #e2e8f0;border-radius:10px;padding:16px;margin-bottom:12px;background:#fafbfc;position:relative}
.tg-cgt-stock-row-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.tg-cgt-stock-row-num{font-size:.85rem;font-weight:700;color:#0d9488}
.tg-cgt-stock-row-del{background:none;border:none;font-size:1.4rem;color:#94a3b8;cursor:pointer;padding:0 4px;line-height:1}
.tg-cgt-stock-row-del:hover{color:#ef4444}

/* ── Results ── */
.tg-cgt-result{background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden}
.tg-cgt-result-header{padding:20px 24px;text-align:center}
.tg-cgt-result-header.tg-cgt-taxfree{background:linear-gradient(135deg,#ecfdf5,#d1fae5);border-bottom:1px solid #a7f3d0}
.tg-cgt-result-header.tg-cgt-taxable{background:linear-gradient(135deg,#fef2f2,#fee2e2);border-bottom:1px solid #fecaca}
.tg-cgt-result-badge{display:inline-block;padding:4px 16px;border-radius:20px;font-size:.85rem;font-weight:700;margin-bottom:8px}
.tg-cgt-result-badge.tg-cgt-taxfree{background:#10b981;color:#fff}
.tg-cgt-result-badge.tg-cgt-taxable{background:#ef4444;color:#fff}
.tg-cgt-result-amount{font-size:1.8rem;font-weight:800;margin:4px 0 0}
.tg-cgt-result-amount.tg-cgt-taxfree{color:#059669}
.tg-cgt-result-amount.tg-cgt-taxable{color:#dc2626}

.tg-cgt-result-body{padding:20px 24px}
.tg-cgt-result-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9}
.tg-cgt-result-row:last-child{border-bottom:none}
.tg-cgt-result-label{font-size:.9rem;color:#475569;font-weight:500}
.tg-cgt-result-value{font-size:.95rem;font-weight:700;color:#1e293b;text-align:right}
.tg-cgt-result-value.tg-cgt-positive{color:#dc2626}
.tg-cgt-result-value.tg-cgt-negative{color:#2563eb}
.tg-cgt-result-value.tg-cgt-highlight{color:#0d9488;font-size:1.05rem}

/* ── Detail toggle ── */
.tg-cgt-detail-toggle{width:100%;padding:12px 24px;background:#f8fafc;border:none;border-top:1px solid #e2e8f0;font-size:.88rem;font-weight:600;color:#64748b;cursor:pointer;text-align:center;transition:background .2s}
.tg-cgt-detail-toggle:hover{background:#f1f5f9;color:#0d9488}
.tg-cgt-detail-content{display:none;padding:16px 24px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:.85rem;color:#475569;line-height:1.8}
.tg-cgt-detail-content.tg-cgt-open{display:block}

/* ── Tax tips ── */
.tg-cgt-tips{margin:20px 0 0;padding:16px 20px;background:#f0fdfa;border:1px solid #99f6e4;border-radius:10px}
.tg-cgt-tips-title{font-size:.9rem;font-weight:700;color:#0d9488;margin:0 0 8px;display:flex;align-items:center;gap:6px}
.tg-cgt-tips ul{margin:0;padding:0 0 0 18px;font-size:.85rem;color:#334155}
.tg-cgt-tips li{margin-bottom:4px}

/* ── Effective rate bar ── */
.tg-cgt-erate{display:flex;align-items:center;gap:12px;margin-top:4px}
.tg-cgt-erate-bar{flex:1;height:8px;background:#e2e8f0;border-radius:4px;overflow:hidden}
.tg-cgt-erate-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,#0d9488,#0f766e);transition:width .5s ease}
.tg-cgt-erate-pct{font-size:.85rem;font-weight:700;color:#0d9488;min-width:48px;text-align:right}

/* ── SEO ── */
.tg-cgt-seo{margin-top:32px;padding:28px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;font-size:.88rem;color:#475569;line-height:1.8}
.tg-cgt-seo h3{font-size:1.15rem;font-weight:700;color:#0f172a;margin:0 0 12px}
.tg-cgt-seo h4{font-size:1rem;font-weight:700;color:#1e293b;margin:20px 0 8px}
.tg-cgt-seo ul{margin:0 0 12px;padding:0 0 0 20px}
.tg-cgt-seo li{margin-bottom:6px}
.tg-cgt-faq{margin-top:20px}
.tg-cgt-faq summary{padding:12px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:.95rem}
.tg-cgt-faq-content{padding:16px 0}
.tg-cgt-faq-content h4{color:#0d9488;font-size:.95rem}
.tg-cgt-faq-content p{margin:0 0 16px}
.tg-cgt-disclaimer{margin-top:20px;padding:14px 16px;background:#fefce8;border:1px solid #fde68a;border-radius:8px;font-size:.82rem;color:#92400e}

/* ── Responsive ── */
@media(max-width:640px){
    .tg-cgt-wrap{padding:12px 0}
    .tg-cgt-title{font-size:1.35rem}
    .tg-cgt-grid,.tg-cgt-grid--3{grid-template-columns:1fr}
    .tg-cgt-tab{font-size:.82rem;padding:12px 8px;gap:4px}
    .tg-cgt-tab svg{width:14px;height:14px}
    .tg-cgt-card{padding:16px}
    .tg-cgt-result-amount{font-size:1.4rem}
    .tg-cgt-result-body{padding:14px 16px}
    .tg-cgt-seo{padding:20px 16px}
}

/* ── Dark Mode ── */
body.dark-mode .tg-cgt-wrap{color:#e2e8f0}
body.dark-mode .tg-cgt-title{color:#f1f5f9}
body.dark-mode .tg-cgt-subtitle{color:#94a3b8}
body.dark-mode .tg-cgt-tabs{border-bottom-color:#334155}
body.dark-mode .tg-cgt-tab{color:#94a3b8}
body.dark-mode .tg-cgt-tab:hover{color:#2dd4bf;background:rgba(45,212,191,.06)}
body.dark-mode .tg-cgt-tab--active{color:#2dd4bf;border-bottom-color:#2dd4bf}
body.dark-mode .tg-cgt-card{background:#1e293b;border-color:#334155}
body.dark-mode .tg-cgt-card-title{color:#f1f5f9;border-bottom-color:#334155}
body.dark-mode .tg-cgt-field label{color:#cbd5e1}
body.dark-mode .tg-cgt-input-wrap{border-color:#475569;background:#0f172a}
body.dark-mode .tg-cgt-input-wrap:focus-within{border-color:#2dd4bf;box-shadow:0 0 0 3px rgba(45,212,191,.15)}
body.dark-mode .tg-cgt-input-wrap input{color:#f1f5f9}
body.dark-mode .tg-cgt-unit{background:#1e293b;color:#94a3b8;border-left-color:#475569}
body.dark-mode .tg-cgt-field select{background:#0f172a;color:#f1f5f9;border-color:#475569}
body.dark-mode .tg-cgt-field select:focus{border-color:#2dd4bf}
body.dark-mode .tg-cgt-btn{background:linear-gradient(135deg,#14b8a6,#0d9488)}
body.dark-mode .tg-cgt-btn--outline{background:none;border-color:#475569;color:#94a3b8}
body.dark-mode .tg-cgt-btn--outline:hover{border-color:#2dd4bf;color:#2dd4bf;background:rgba(45,212,191,.08)}
body.dark-mode .tg-cgt-stock-row{background:#0f172a;border-color:#334155}
body.dark-mode .tg-cgt-result{background:#1e293b;border-color:#334155}
body.dark-mode .tg-cgt-result-header.tg-cgt-taxfree{background:linear-gradient(135deg,#064e3b,#065f46);border-bottom-color:#047857}
body.dark-mode .tg-cgt-result-header.tg-cgt-taxable{background:linear-gradient(135deg,#450a0a,#7f1d1d);border-bottom-color:#991b1b}
body.dark-mode .tg-cgt-result-row{border-bottom-color:#334155}
body.dark-mode .tg-cgt-result-label{color:#94a3b8}
body.dark-mode .tg-cgt-result-value{color:#f1f5f9}
body.dark-mode .tg-cgt-detail-toggle{background:#0f172a;border-top-color:#334155;color:#94a3b8}
body.dark-mode .tg-cgt-detail-toggle:hover{background:#1e293b;color:#2dd4bf}
body.dark-mode .tg-cgt-detail-content{background:#0f172a;border-top-color:#334155;color:#94a3b8}
body.dark-mode .tg-cgt-tips{background:rgba(13,148,136,.1);border-color:rgba(13,148,136,.3)}
body.dark-mode .tg-cgt-tips-title{color:#2dd4bf}
body.dark-mode .tg-cgt-tips ul{color:#cbd5e1}
body.dark-mode .tg-cgt-erate-bar{background:#334155}
body.dark-mode .tg-cgt-seo{background:#1e293b;border-color:#334155;color:#94a3b8}
body.dark-mode .tg-cgt-seo h3,.dark-mode .tg-cgt-seo h4{color:#f1f5f9}
body.dark-mode .tg-cgt-faq summary{background:#0f172a;border-color:#334155;color:#f1f5f9}
body.dark-mode .tg-cgt-faq-content h4{color:#2dd4bf}
body.dark-mode .tg-cgt-disclaimer{background:rgba(234,179,8,.1);border-color:rgba(234,179,8,.25);color:#fbbf24}
</style>
<?php
}

/* ──────────────────────────────────────────────
 *  JavaScript
 * ────────────────────────────────────────────── */
function nalkkul_cgt_scripts() {
?>
<script>
(function(){
"use strict";

/* ── Helpers ── */
function $(sel, ctx){ return (ctx||document).querySelector(sel); }
function $$(sel, ctx){ return Array.from((ctx||document).querySelectorAll(sel)); }

function parseNum(v){
    if(!v) return 0;
    return parseInt(String(v).replace(/[^0-9]/g,''),10)||0;
}

function fmt(n){
    if(n===0) return '0';
    var abs=Math.abs(n);
    if(abs>=100000000){
        var eok=Math.floor(abs/100000000);
        var man=Math.floor((abs%100000000)/10000);
        var s=eok.toLocaleString()+'억';
        if(man>0) s+=' '+man.toLocaleString()+'만';
        return (n<0?'-':'')+s+'원';
    }
    if(abs>=10000){
        return (n<0?'-':'')+Math.floor(abs/10000).toLocaleString()+'만'+(abs%10000>0?' '+Math.floor(abs%10000).toLocaleString():'')+'원';
    }
    return n.toLocaleString()+'원';
}

function fmtFull(n){
    return n.toLocaleString()+'원';
}

function fmtPct(n){
    return (Math.round(n*100)/100)+'%';
}

function addCommaInput(input){
    input.addEventListener('input',function(){
        var v=this.value.replace(/[^0-9]/g,'');
        if(v) this.value=parseInt(v,10).toLocaleString();
        else this.value='';
        // update hint
        var hint=this.closest('.tg-cgt-field');
        if(hint){
            var h=hint.querySelector('.tg-cgt-hint');
            if(h && v) h.textContent=fmt(parseInt(v,10));
            else if(h) h.textContent='';
        }
    });
}

/* ── Tax Brackets (2024~) 기본 세율 ── */
var BRACKETS=[
    {limit:14000000,   rate:0.06, deduct:0},
    {limit:50000000,   rate:0.15, deduct:1260000},
    {limit:88000000,   rate:0.24, deduct:5760000},
    {limit:150000000,  rate:0.35, deduct:15440000},
    {limit:300000000,  rate:0.38, deduct:19940000},
    {limit:500000000,  rate:0.40, deduct:25940000},
    {limit:1000000000, rate:0.42, deduct:35940000},
    {limit:Infinity,   rate:0.45, deduct:65940000}
];

function calcBasicTax(taxable){
    if(taxable<=0) return {tax:0, rate:0, bracket:''};
    for(var i=0;i<BRACKETS.length;i++){
        if(taxable<=BRACKETS[i].limit){
            var tax=taxable*BRACKETS[i].rate - BRACKETS[i].deduct;
            return {tax:Math.floor(tax), rate:BRACKETS[i].rate*100, bracket:fmtPct(BRACKETS[i].rate*100)};
        }
    }
    return {tax:0, rate:0, bracket:''};
}

function getBracketDesc(taxable){
    if(taxable<=0) return '과세표준 없음';
    for(var i=0;i<BRACKETS.length;i++){
        if(taxable<=BRACKETS[i].limit){
            var lo = i===0 ? 0 : BRACKETS[i-1].limit;
            return fmt(lo)+'~'+( BRACKETS[i].limit===Infinity?'':'~'+fmt(BRACKETS[i].limit) )+' 구간 '+fmtPct(BRACKETS[i].rate*100);
        }
    }
    return '';
}

/* ── Tab switching ── */
$$('.tg-cgt-tab').forEach(function(tab){
    tab.addEventListener('click',function(){
        $$('.tg-cgt-tab').forEach(function(t){t.classList.remove('tg-cgt-tab--active');});
        $$('.tg-cgt-panel').forEach(function(p){p.classList.remove('tg-cgt-panel--active');});
        this.classList.add('tg-cgt-tab--active');
        var target=this.getAttribute('data-tab');
        var panel=$('#tg-cgt-panel-'+target);
        if(panel) panel.classList.add('tg-cgt-panel--active');
    });
});

/* ── Comma formatting on all money inputs ── */
$$('.tg-cgt-wrap input[inputmode="numeric"]').forEach(addCommaInput);

/* ── Stock row add/delete ── */
var stockRowIdx=1;
$('#tg-cgt-stock-add').addEventListener('click',function(){
    var container=$('#tg-cgt-stock-rows');
    var div=document.createElement('div');
    div.className='tg-cgt-stock-row';
    div.setAttribute('data-row',stockRowIdx);
    div.innerHTML='<div class="tg-cgt-stock-row-header"><span class="tg-cgt-stock-row-num">종목 '+(stockRowIdx+1)+'</span><button class="tg-cgt-stock-row-del" title="삭제">&times;</button></div><div class="tg-cgt-grid tg-cgt-grid--3"><div class="tg-cgt-field"><label>매도 금액</label><div class="tg-cgt-input-wrap"><input type="text" class="tg-cgt-st-sell" placeholder="0" inputmode="numeric"><span class="tg-cgt-unit">원</span></div></div><div class="tg-cgt-field"><label>매수 금액</label><div class="tg-cgt-input-wrap"><input type="text" class="tg-cgt-st-buy" placeholder="0" inputmode="numeric"><span class="tg-cgt-unit">원</span></div></div><div class="tg-cgt-field"><label>매매 수수료</label><div class="tg-cgt-input-wrap"><input type="text" class="tg-cgt-st-fee" placeholder="0" inputmode="numeric"><span class="tg-cgt-unit">원</span></div></div></div>';
    container.appendChild(div);
    $$('input[inputmode="numeric"]',div).forEach(addCommaInput);
    div.querySelector('.tg-cgt-stock-row-del').addEventListener('click',function(){
        div.remove();
        renumberStockRows();
        updateFirstDelBtn();
    });
    stockRowIdx++;
    updateFirstDelBtn();
});

function updateFirstDelBtn(){
    var rows=$$('.tg-cgt-stock-row');
    rows.forEach(function(r,i){
        var btn=r.querySelector('.tg-cgt-stock-row-del');
        if(btn) btn.style.display = rows.length>1?'':'none';
    });
}

function renumberStockRows(){
    $$('.tg-cgt-stock-row').forEach(function(r,i){
        r.querySelector('.tg-cgt-stock-row-num').textContent='종목 '+(i+1);
    });
}

/* ────────────────────────────────────────────
 *  부동산 양도소득세 계산
 * ──────────────────────────────────────────── */
$('#tg-cgt-re-calc').addEventListener('click',function(){
    var sell=parseNum($('#tg-cgt-re-sell').value);
    var buy=parseNum($('#tg-cgt-re-buy').value);
    var expense=parseNum($('#tg-cgt-re-expense').value);
    var holdYears=parseInt($('#tg-cgt-re-hold-years').value)||0;
    var holdMonths=parseInt($('#tg-cgt-re-hold-months').value)||0;
    var liveYears=parseInt($('#tg-cgt-re-live-years').value)||0;
    var houseCount=parseInt($('#tg-cgt-re-house-count').value);
    var regulated=$('#tg-cgt-re-regulated').value==='yes';

    if(sell<=0 || buy<=0){
        alert('양도가액과 취득가액을 입력해주세요.');
        return;
    }

    var totalHoldMonths = holdYears*12 + holdMonths;
    var totalHoldYears = holdYears + holdMonths/12;

    // 양도차익
    var gain = sell - buy - expense;
    if(gain<=0){
        showREResult({
            taxFree:true,
            reason:'양도차손 발생 (손실)',
            gain:gain,
            taxAmount:0,
            localTax:0,
            totalTax:0,
            steps:['양도가액: '+fmtFull(sell),'취득가액: '+fmtFull(buy),'필요경비: '+fmtFull(expense),'양도차익: '+fmtFull(gain)+' (손실)'],
            tips:['양도차손이 발생하여 납부할 세금이 없습니다.','부동산 양도차손은 다른 양도소득과 통산이 가능합니다.']
        });
        return;
    }

    // 1주택 비과세 판단
    var isTaxFree1House = false;
    var isPartialTax1House = false; // 12억 초과 1주택
    if(houseCount===1 && totalHoldMonths>=24 && liveYears>=2){
        if(sell<=1200000000){
            isTaxFree1House=true;
        } else {
            isPartialTax1House=true;
        }
    }

    if(isTaxFree1House){
        showREResult({
            taxFree:true,
            reason:'1세대 1주택 비과세 대상',
            gain:gain,
            taxAmount:0,
            localTax:0,
            totalTax:0,
            steps:[
                '양도가액: '+fmtFull(sell),
                '취득가액: '+fmtFull(buy),
                '필요경비: '+fmtFull(expense),
                '양도차익: '+fmtFull(gain),
                '',
                '비과세 조건 충족:',
                '- 1세대 1주택',
                '- 보유기간 2년 이상 ('+holdYears+'년 '+holdMonths+'개월)',
                '- 거주기간 2년 이상 ('+liveYears+'년)',
                '- 양도가액 12억원 이하'
            ],
            tips:['축하합니다! 비과세 요건을 모두 충족합니다.','비과세라도 양도소득세 신고는 해야 합니다.']
        });
        return;
    }

    // 12억 초과 1주택: 과세 양도차익 산정
    var taxableGain = gain;
    var overAmount = 0;
    if(isPartialTax1House){
        overAmount = sell - 1200000000;
        taxableGain = Math.floor(gain * overAmount / sell);
    }

    // 장기보유특별공제
    var lthdRate=0;
    var lthdHoldRate=0;
    var lthdLiveRate=0;
    var lthdExcluded=false;

    if(houseCount>=2 && regulated){
        // 다주택 조정지역: 공제 배제
        lthdExcluded=true;
    } else if(houseCount===1 && liveYears>=2 && totalHoldYears>=3){
        // 1주택(2년이상 거주): 보유 연4% + 거주 연4%, 각각 최대 40%
        lthdHoldRate = Math.min(Math.floor(totalHoldYears)*4, 40);
        lthdLiveRate = Math.min(liveYears*4, 40);
        lthdRate = lthdHoldRate + lthdLiveRate; // 최대 80%
    } else if(totalHoldYears>=3){
        // 일반: 연 2%, 최대 30% (15년)
        lthdRate = Math.min(Math.floor(totalHoldYears)*2, 30);
    }

    var lthdAmount = Math.floor(taxableGain * lthdRate / 100);
    var incomeAmount = taxableGain - lthdAmount;

    // 기본공제
    var basicDeduction = 2500000;
    var taxBase = Math.max(incomeAmount - basicDeduction, 0);

    // 세율 결정
    var taxResult;
    var rateNote='';
    var appliedRate=0;
    var additionalRate=0;

    if(totalHoldMonths<12){
        // 1년 미만: 70%
        var tax70=Math.floor(taxBase*0.70);
        taxResult={tax:tax70, rate:70, bracket:'70% (1년 미만 보유)'};
        rateNote='1년 미만 보유 단기양도: 70%';
        appliedRate=70;
    } else if(totalHoldMonths<24){
        // 1~2년: 60%
        var tax60=Math.floor(taxBase*0.60);
        taxResult={tax:tax60, rate:60, bracket:'60% (1~2년 보유)'};
        rateNote='1~2년 보유 단기양도: 60%';
        appliedRate=60;
    } else if(houseCount>=3 && regulated){
        // 3주택 조정지역: 기본세율 + 30%p
        taxResult=calcBasicTax(taxBase);
        additionalRate=30;
        var addTax=Math.floor(taxBase*0.30);
        taxResult.tax+=addTax;
        rateNote='기본세율('+taxResult.bracket+') + 30%p (3주택 조정지역 중과)';
        appliedRate=taxResult.rate+30;
    } else if(houseCount>=2 && regulated){
        // 2주택 조정지역: 기본세율 + 20%p
        taxResult=calcBasicTax(taxBase);
        additionalRate=20;
        var addTax2=Math.floor(taxBase*0.20);
        taxResult.tax+=addTax2;
        rateNote='기본세율('+taxResult.bracket+') + 20%p (2주택 조정지역 중과)';
        appliedRate=taxResult.rate+20;
    } else {
        taxResult=calcBasicTax(taxBase);
        rateNote='기본세율 '+taxResult.bracket;
        appliedRate=taxResult.rate;
    }

    var incomeTax=taxResult.tax;
    var localTax=Math.floor(incomeTax*0.10);
    var totalTax=incomeTax+localTax;
    var effectiveRate = gain>0 ? (totalTax/gain*100) : 0;

    // Steps
    var steps=[
        '양도가액: '+fmtFull(sell),
        '취득가액: '+fmtFull(buy),
        '필요경비: '+fmtFull(expense),
        '양도차익: '+fmtFull(gain),
    ];
    if(isPartialTax1House){
        steps.push('');
        steps.push('※ 1주택 12억 초과분만 과세');
        steps.push('초과금액: '+fmtFull(overAmount));
        steps.push('과세 양도차익: '+fmtFull(gain)+' × '+fmtFull(overAmount)+' / '+fmtFull(sell)+' = '+fmtFull(taxableGain));
    }
    steps.push('');
    if(lthdExcluded){
        steps.push('장기보유특별공제: 배제 (다주택 조정지역)');
    } else {
        steps.push('장기보유특별공제율: '+lthdRate+'%');
        if(houseCount===1 && liveYears>=2 && totalHoldYears>=3){
            steps.push('  - 보유기간: '+lthdHoldRate+'% ('+Math.floor(totalHoldYears)+'년 × 4%)');
            steps.push('  - 거주기간: '+lthdLiveRate+'% ('+liveYears+'년 × 4%)');
        }
        steps.push('장기보유특별공제액: '+fmtFull(lthdAmount));
    }
    steps.push('');
    steps.push('양도소득금액: '+fmtFull(incomeAmount));
    steps.push('기본공제: -'+fmtFull(basicDeduction));
    steps.push('과세표준: '+fmtFull(taxBase));
    steps.push('');
    steps.push('적용세율: '+rateNote);
    steps.push('산출세액: '+fmtFull(incomeTax));
    steps.push('지방소득세(10%): '+fmtFull(localTax));
    steps.push('총 납부세액: '+fmtFull(totalTax));

    // Tips
    var tips=[];
    if(totalHoldYears<3 && houseCount===1){
        tips.push('3년 이상 보유하면 장기보유특별공제를 받을 수 있습니다.');
    }
    if(houseCount===1 && liveYears<2){
        tips.push('2년 이상 거주 시 1주택 비과세(12억 이하) 또는 높은 장기보유특별공제율을 적용받을 수 있습니다.');
    }
    if(totalHoldMonths<24){
        tips.push('2년 이상 보유 후 양도하면 단기 중과세율(60~70%)을 피할 수 있습니다.');
    }
    if(houseCount>=2){
        tips.push('다주택자는 조정대상지역 해제 시점에 양도하면 중과세율을 피할 수 있습니다.');
        tips.push('부부 공동명의로 전환하면 양도소득세 부담을 줄일 수 있습니다.');
    }
    if(gain>0 && expense===0){
        tips.push('취득세, 중개수수료, 법무사비용 등 필요경비를 빠짐없이 입력하면 세액이 줄어듭니다.');
    }

    showREResult({
        taxFree:false,
        gain:gain,
        taxableGain:isPartialTax1House?taxableGain:gain,
        lthdRate:lthdRate,
        lthdAmount:lthdAmount,
        incomeAmount:incomeAmount,
        taxBase:taxBase,
        rateNote:rateNote,
        appliedRate:appliedRate,
        incomeTax:incomeTax,
        localTax:localTax,
        totalTax:totalTax,
        effectiveRate:effectiveRate,
        steps:steps,
        tips:tips,
        isPartial:isPartialTax1House
    });
});

function showREResult(data){
    var el=$('#tg-cgt-re-result');
    el.style.display='block';
    var html='';

    // Header
    if(data.taxFree){
        html+='<div class="tg-cgt-result-header tg-cgt-taxfree">';
        html+='<span class="tg-cgt-result-badge tg-cgt-taxfree">\uD83C\uDF89 비과세 대상</span>';
        html+='<div class="tg-cgt-result-amount tg-cgt-taxfree">납부세액: 0원</div>';
        if(data.reason) html+='<div style="font-size:.9rem;color:#059669;margin-top:4px">'+data.reason+'</div>';
        html+='</div>';
    } else {
        html+='<div class="tg-cgt-result-header tg-cgt-taxable">';
        html+='<span class="tg-cgt-result-badge tg-cgt-taxable">과세 대상</span>';
        html+='<div class="tg-cgt-result-amount tg-cgt-taxable">총 납부세액: '+fmtFull(data.totalTax)+'</div>';
        html+='<div style="font-size:.88rem;color:#dc2626;margin-top:2px">('+fmt(data.totalTax)+')</div>';
        html+='</div>';
    }

    // Body
    html+='<div class="tg-cgt-result-body">';

    html+=resultRow('양도차익', fmtFull(data.gain), data.gain>0?'tg-cgt-positive':'tg-cgt-negative');

    if(!data.taxFree){
        if(data.isPartial){
            html+=resultRow('과세 양도차익 (12억 초과분)', fmtFull(data.taxableGain), '');
        }
        html+=resultRow('장기보유특별공제', data.lthdRate+'% ('+fmtFull(data.lthdAmount)+')', 'tg-cgt-highlight');
        html+=resultRow('양도소득금액', fmtFull(data.incomeAmount), '');
        html+=resultRow('기본공제', '-2,500,000원', '');
        html+=resultRow('과세표준', fmtFull(data.taxBase), '');
        html+=resultRow('적용세율', data.rateNote, '');
        html+=resultRow('산출세액 (양도소득세)', fmtFull(data.incomeTax), 'tg-cgt-positive');
        html+=resultRow('지방소득세 (10%)', fmtFull(data.localTax), '');
        html+=resultRow('총 납부세액', fmtFull(data.totalTax), 'tg-cgt-positive');

        // 실효세율
        html+='<div style="padding:12px 0 4px">';
        html+='<div class="tg-cgt-result-label" style="margin-bottom:6px">실효세율 (총 세액 / 양도차익)</div>';
        html+='<div class="tg-cgt-erate"><div class="tg-cgt-erate-bar"><div class="tg-cgt-erate-fill" style="width:'+Math.min(data.effectiveRate,100)+'%"></div></div><div class="tg-cgt-erate-pct">'+fmtPct(data.effectiveRate)+'</div></div>';
        html+='</div>';
    }

    html+='</div>';

    // Detail toggle
    if(data.steps && data.steps.length){
        html+='<button class="tg-cgt-detail-toggle" onclick="this.nextElementSibling.classList.toggle(\'tg-cgt-open\');this.textContent=this.nextElementSibling.classList.contains(\'tg-cgt-open\')?\'\u25B2 계산 과정 접기\':\'\u25BC 계산 과정 상세보기\';">\u25BC 계산 과정 상세보기</button>';
        html+='<div class="tg-cgt-detail-content">';
        data.steps.forEach(function(s){
            if(s==='') html+='<br>';
            else html+='<div>'+s+'</div>';
        });
        html+='</div>';
    }

    // Tips
    if(data.tips && data.tips.length){
        html+='<div class="tg-cgt-tips"><div class="tg-cgt-tips-title">\uD83D\uDCA1 절세 팁</div><ul>';
        data.tips.forEach(function(t){ html+='<li>'+t+'</li>'; });
        html+='</ul></div>';
    }

    el.innerHTML=html;
    el.scrollIntoView({behavior:'smooth', block:'nearest'});
}

function resultRow(label,value,cls){
    return '<div class="tg-cgt-result-row"><span class="tg-cgt-result-label">'+label+'</span><span class="tg-cgt-result-value'+(cls?' '+cls:'')+'">'+value+'</span></div>';
}

/* ────────────────────────────────────────────
 *  해외주식 양도소득세 계산
 * ──────────────────────────────────────────── */
$('#tg-cgt-st-calc').addEventListener('click',function(){
    var rows=$$('.tg-cgt-stock-row');
    var totalSell=0, totalBuy=0, totalFee=0;
    var details=[];

    rows.forEach(function(row,i){
        var s=parseNum($('.tg-cgt-st-sell',row).value);
        var b=parseNum($('.tg-cgt-st-buy',row).value);
        var f=parseNum($('.tg-cgt-st-fee',row).value);
        totalSell+=s;
        totalBuy+=b;
        totalFee+=f;
        details.push({idx:i+1, sell:s, buy:b, fee:f, gain:s-b-f});
    });

    if(totalSell<=0 && totalBuy<=0){
        alert('매도 금액과 매수 금액을 입력해주세요.');
        return;
    }

    var gain = totalSell - totalBuy - totalFee;
    var basicDeduction = 2500000;
    var taxBase = Math.max(gain - basicDeduction, 0);
    var incomeTax = Math.floor(taxBase * 0.20);
    var localTax = Math.floor(taxBase * 0.02);
    var totalTax = incomeTax + localTax;
    var effectiveRate = gain>0 ? (totalTax / gain * 100) : 0;

    var el=$('#tg-cgt-st-result');
    el.style.display='block';
    var html='';

    if(gain<=basicDeduction){
        html+='<div class="tg-cgt-result-header tg-cgt-taxfree">';
        if(gain<=0){
            html+='<span class="tg-cgt-result-badge tg-cgt-taxfree">\uD83C\uDF89 비과세 (손실/손익 없음)</span>';
            html+='<div class="tg-cgt-result-amount tg-cgt-taxfree">납부세액: 0원</div>';
        } else {
            html+='<span class="tg-cgt-result-badge tg-cgt-taxfree">\uD83C\uDF89 비과세 (기본공제 이내)</span>';
            html+='<div class="tg-cgt-result-amount tg-cgt-taxfree">납부세액: 0원</div>';
            html+='<div style="font-size:.88rem;color:#059669;margin-top:4px">양도차익 '+fmtFull(gain)+' \u2264 기본공제 250만원</div>';
        }
        html+='</div>';
    } else {
        html+='<div class="tg-cgt-result-header tg-cgt-taxable">';
        html+='<span class="tg-cgt-result-badge tg-cgt-taxable">과세 대상</span>';
        html+='<div class="tg-cgt-result-amount tg-cgt-taxable">총 납부세액: '+fmtFull(totalTax)+'</div>';
        html+='<div style="font-size:.88rem;color:#dc2626;margin-top:2px">('+fmt(totalTax)+')</div>';
        html+='</div>';
    }

    html+='<div class="tg-cgt-result-body">';
    html+=resultRow('총 매도 금액', fmtFull(totalSell), '');
    html+=resultRow('총 매수 금액', fmtFull(totalBuy), '');
    html+=resultRow('총 수수료', fmtFull(totalFee), '');
    html+=resultRow('양도차익', fmtFull(gain), gain>0?'tg-cgt-positive':'tg-cgt-negative');
    html+=resultRow('기본공제', '-2,500,000원', '');
    html+=resultRow('과세표준', fmtFull(taxBase), '');
    html+=resultRow('양도소득세 (20%)', fmtFull(incomeTax), 'tg-cgt-positive');
    html+=resultRow('지방소득세 (2%)', fmtFull(localTax), '');
    html+=resultRow('총 납부세액 (22%)', fmtFull(totalTax), 'tg-cgt-positive');

    if(gain>basicDeduction){
        html+='<div style="padding:12px 0 4px">';
        html+='<div class="tg-cgt-result-label" style="margin-bottom:6px">실효세율 (총 세액 / 양도차익)</div>';
        html+='<div class="tg-cgt-erate"><div class="tg-cgt-erate-bar"><div class="tg-cgt-erate-fill" style="width:'+Math.min(effectiveRate,100)+'%"></div></div><div class="tg-cgt-erate-pct">'+fmtPct(effectiveRate)+'</div></div>';
        html+='</div>';
    }
    html+='</div>';

    // Detail
    var steps=[];
    if(details.length>1){
        steps.push('=== 종목별 내역 ===');
        details.forEach(function(d){
            steps.push('종목 '+d.idx+': 매도 '+fmtFull(d.sell)+' - 매수 '+fmtFull(d.buy)+' - 수수료 '+fmtFull(d.fee)+' = 차익 '+fmtFull(d.gain));
        });
        steps.push('');
    }
    steps.push('=== 계산 과정 ===');
    steps.push('총 매도 금액: '+fmtFull(totalSell));
    steps.push('총 매수 금액: '+fmtFull(totalBuy));
    steps.push('총 수수료: '+fmtFull(totalFee));
    steps.push('양도차익: '+fmtFull(totalSell)+' - '+fmtFull(totalBuy)+' - '+fmtFull(totalFee)+' = '+fmtFull(gain));
    steps.push('');
    steps.push('기본공제: 2,500,000원');
    steps.push('과세표준: '+fmtFull(gain)+' - 2,500,000원 = '+fmtFull(taxBase));
    steps.push('');
    steps.push('양도소득세: '+fmtFull(taxBase)+' × 20% = '+fmtFull(incomeTax));
    steps.push('지방소득세: '+fmtFull(taxBase)+' × 2% = '+fmtFull(localTax));
    steps.push('총 납부세액: '+fmtFull(incomeTax)+' + '+fmtFull(localTax)+' = '+fmtFull(totalTax));

    html+='<button class="tg-cgt-detail-toggle" onclick="this.nextElementSibling.classList.toggle(\'tg-cgt-open\');this.textContent=this.nextElementSibling.classList.contains(\'tg-cgt-open\')?\'\u25B2 계산 과정 접기\':\'\u25BC 계산 과정 상세보기\';">\u25BC 계산 과정 상세보기</button>';
    html+='<div class="tg-cgt-detail-content">';
    steps.forEach(function(s){
        if(s==='') html+='<br>';
        else html+='<div>'+s+'</div>';
    });
    html+='</div>';

    // Tips
    var tips=[];
    if(gain>basicDeduction){
        tips.push('해외주식은 손실 종목과 이익 종목을 같은 연도에 매도하면 손익통산으로 세금을 줄일 수 있습니다.');
        tips.push('기본공제 250만원을 활용하여 매년 분할 매도하면 절세 효과가 있습니다.');
    }
    if(gain>0 && gain<=basicDeduction){
        tips.push('양도차익이 기본공제(250만원) 이내이므로 납부할 세금이 없습니다.');
        tips.push('매년 250만원 이내로 이익을 실현하면 세금 없이 수익을 확보할 수 있습니다.');
    }
    tips.push('해외주식 양도소득세는 매년 5월 1일~31일에 확정신고해야 합니다.');
    tips.push('부부 각각 계좌를 운영하면 기본공제 250만원씩 총 500만원의 공제를 받을 수 있습니다.');

    html+='<div class="tg-cgt-tips"><div class="tg-cgt-tips-title">\uD83D\uDCA1 절세 팁</div><ul>';
    tips.forEach(function(t){ html+='<li>'+t+'</li>'; });
    html+='</ul></div>';

    el.innerHTML=html;
    el.scrollIntoView({behavior:'smooth', block:'nearest'});
});

})();
</script>
<?php
}
