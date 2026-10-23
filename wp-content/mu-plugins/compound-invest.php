<?php
/**
 * Plugin Name: Nalkkul Compound Cash-flow Simulator
 * Description: 적립·배당 재투자/현금 보유와 명시적 차감 가정의 시나리오 비교.
 * Version: 2.0.0
 */
if (!defined('ABSPATH')) { http_response_code(404); exit; }
add_action('template_redirect', function () {
 if (is_page(781)) {
  if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
  nocache_headers(); header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
 }
}, 0);
add_shortcode('nalkkul_compound_invest', function () {
 wp_enqueue_script('nalkkul-compound-invest', plugin_dir_url(__FILE__) . 'assets/compound-invest.js', [], (string) filemtime(__DIR__ . '/assets/compound-invest.js'), true);
 $input = function ($label, $key, $decimal = false) {
  echo '<label>' . esc_html($label) . '<input type="text" data-field="' . esc_attr($key) . '" inputmode="' . ($decimal ? 'decimal' : 'numeric') . '" value="" maxlength="17" autocomplete="off" required></label>';
 };
 ob_start();
 ?>
 <section id="nk-compound" aria-labelledby="nk-compound-title">
 <h2 id="nk-compound-title">적립·배당 현금흐름 시뮬레이터</h2>
 <p>고정한 가격변동·적립·배당 가정으로 투자 잔액과 별도로 보유한 배당 현금을 함께 비교합니다. 실제 상품 조회·수익 예측·투자 추천·세금 신고 계산은 아닙니다. 모든 금액은 <strong>원</strong>입니다. 이전 만원 입력값을 그대로 옮기지 마세요. 1천만원은 10000000입니다.</p>
 <button type="button" data-example disabled>배당 현금 수령 가상 예제 채우기</button>
 <form novalidate autocomplete="off">
 <div class="nk-ci-grid">
 <?php
 $input('초기 투자금 (원, 없으면 0)', 'initial');
 $input('매월 추가 적립금 (원, 없으면 0)', 'monthly');
 $input('투자 기간 (1~40년 정수)', 'years');
 ?>
 <label>매월 적립 시점<select data-field="timing"><option value="end">월말 — 그 달 가격변동 후 적립</option><option value="start">월초 — 그 달 가격변동 전 적립</option></select></label>
 <?php
 $input('연 명목 가격변동 가정 (%, −99~30, 배당 제외)', 'growth', true);
 $input('연말 배당률 가정 (%, 0~10, 없으면 0)', 'dividendRate', true);
 ?>
 </div>
 <p>가격변동률은 연 명목률을 12로 나눠 매월 적용합니다. 예를 들어 12%는 매월 1%이며, 연 실효수익률 12%와 다릅니다. 음수는 가격 하락 가정입니다. 이미 배당을 포함한 총수익률을 넣고 배당을 다시 더하지 마세요.</p>
 <label class="nk-ci-check"><input type="checkbox" data-field="reinvest" checked> 차감 후 연말 배당을 재투자합니다. 해제하면 별도 무이자 현금으로 계속 보유합니다.</label>
 <p>배당은 각 연말 적립까지 마친 투자 잔액에 연말 배당률을 한 번 적용합니다. 배당 차감 후 금액만 재투자하거나 현금으로 남깁니다. 배당락을 별도 차감하지 않으므로 가격변동 가정은 배당의 가격 영향을 반영한 배당 제외 순가격변동이어야 합니다. 실제 분기/월 배당·주가 흐름을 재현하지 않습니다.</p>
 <label class="nk-ci-check"><input type="checkbox" data-field="compare"> 동일 조건에서 가격변동 가정 A·B·C를 비교합니다.</label>
 <fieldset data-compare-rates hidden disabled><legend>가상 가격변동률 — 실제 예금·ETF 상품이나 추천 순위가 아닙니다</legend><div class="nk-ci-grid">
 <?php foreach (['A','B','C'] as $name) $input('가격변동률 ' . $name . ' (%, −99~30)', 'growth' . $name, true); ?>
 </div></fieldset>
 <label>차감 가정<select data-field="taxMode"><option value="before">세전 — 차감 없음, 비과세 판정 아님</option><option value="custom">직접 정한 배당·마지막 매도 차감 가정</option></select></label>
 <fieldset data-custom-tax hidden disabled><legend>사용자가 직접 확인한 차감 가정 — 실제 세액 자동 계산 아님</legend>
 <div class="nk-ci-grid">
 <?php
 $input('매년 배당 차감률 가정 (%, 0~100)', 'dividendTaxRate', true);
 $input('마지막 매도차익 차감률 가정 (%, 0~100)', 'gainTaxRate', true);
 $input('마지막 매도차익 공제 가정 (원, 없으면 0)', 'deduction');
 ?>
 </div>
 <p>배당 차감액 = 각 연말 배당 × 입력 배당 차감률입니다. 순배당 재투자분을 모형상 취득원가에 더하여 같은 배당을 다시 매도차익으로 세지 않습니다. 마지막 매도 차감액 = max(투자 잔액 − 모형상 취득원가 − 공제 가정, 0) × 입력 차감률입니다. 공제는 마지막 한 번만 사용하며 보유 연수만큼 반복하지 않습니다.</p>
 <p>실제 세법의 과세 대상·배당 원천징수·양도 손익통산·공제 잔액·환율·외국납부세액·금융소득종합과세·ISA·연금계좌를 자동 판정하지 않습니다. 미실현이익은 실제 납부세금이 아닙니다. 이 모형의 차감액은 실제 신고·납부액으로 사용할 수 없습니다.</p>
 <label class="nk-ci-check"><input type="checkbox" data-field="taxConfirmed"> 차감률과 공제액을 직접 정했으며, 마지막 전량 매도 가정의 단순 비교이고 실제 세금·계좌 자격 판정이 아님을 확인했습니다.</label>
 </fieldset>
 <button type="submit" disabled>가정으로 계산</button><button type="reset">입력·가정·결과 지우기</button>
 </form>
 <noscript><p>JavaScript가 필요합니다. 입력을 전송하는 대체 폼은 없습니다. 아래 계산 규칙과 예제를 확인하거나 <a href="https://www.investor.gov/financial-tools-calculators/calculators/compound-interest-calculator">SEC 복리 계산 도구</a>를 이용하세요. 외부 도구의 계산·세금 범위는 다릅니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태라면 파일을 불러오지 못한 것입니다. 아래 규칙·가상 예제를 확인하세요.</p>
 <div data-result hidden></div>
 <details><summary>이 도구가 계산하는 것과 제외한 것</summary>
 <p>각 월의 가격변동액, 각 연말의 배당·배당 차감액, 마지막 매도 차감액을 각각 원 단위로 반올림합니다. 음수 가격변동의 정확히 반원도 절댓값을 올리는 대칭 반올림입니다. 입력 원금 + 누적 가격변동 손익 + 누적 배당 총액 − 누적 배당 차감액 = 투자 잔액 + 보유 배당 현금입니다. 마지막 매도 차감액은 그 합계에서 별도로 뺍니다.</p>
 <p>현금 배당을 소비하거나 이자를 붙이지 않으며, 수수료·물가·환율·실제 가격·배당락·불규칙 납입·손실 이월·연도별 세율 변경을 반영하지 않습니다. 음수 월 적립(인출), 투자 이전 보유분, 중간 매도·재매수·다른 자산 손익은 지원하지 않습니다. 투자 잔액과 원금은 다를 수 있고 손익은 음수가 될 수 있습니다. 세전은 차감 0 가정이지 세금 면제라는 뜻이 아닙니다.</p>
 <p>각 금액 최대 1조원, 기간 1~40년, 가격변동 −99~30%, 연말 배당률 0~10%, 차감률 0~100%, 비율 소수 둘째 자리까지는 계산 입력 범위이지 시장 전망이나 법정 한도·세율이 아닙니다. 설명 대조일 2026-10-23이며 금리·가격·세법을 자동 갱신한 시각이 아닙니다. 입력은 현재 화면에서만 계산하며 이 도구 자체의 서버 전송·저장·파일 업로드는 없습니다.</p>
 </details>
 </section>
 <style>
 #nk-compound{max-width:960px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-compound *{box-sizing:border-box}#nk-compound .nk-ci-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-compound label{display:block;font-weight:600}#nk-compound input:not([type=checkbox]),#nk-compound select{display:block;width:100%;min-width:0;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-compound .nk-ci-check{margin:16px 0}#nk-compound input[type=checkbox]{width:18px;height:18px;vertical-align:middle}#nk-compound fieldset{min-width:0;border:1px solid #94a3b8;margin:16px 0;padding:12px}#nk-compound button{padding:12px;margin:8px;cursor:pointer}#nk-compound button:disabled{opacity:.6;cursor:not-allowed}#nk-compound :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-compound [hidden]{display:none!important}#nk-compound .nk-ci-scroll{overflow-x:auto;max-width:100%;margin:18px 0}#nk-compound table{border-collapse:collapse;width:100%;min-width:600px}#nk-compound th,#nk-compound td{padding:8px;border-bottom:1px solid #94a3b8;vertical-align:top;text-align:left;white-space:nowrap}#nk-compound td{text-align:right;font-variant-numeric:tabular-nums}#nk-compound caption{text-align:left;font-weight:600;white-space:normal}#nk-compound summary{cursor:pointer;padding:10px 0;font-weight:600}#nk-compound .nk-ci-chart{margin:16px 0}#nk-compound .nk-ci-chart>div{display:flex;gap:8px;align-items:center;margin:3px 0;font-size:12px}#nk-compound .nk-ci-chart>div>span:first-child{min-width:32px}#nk-compound .nk-ci-bar{display:block;max-width:calc(100% - 40px);height:8px;background:#2563eb}@media(max-width:600px){#nk-compound{padding:12px}#nk-compound .nk-ci-grid{grid-template-columns:1fr}#nk-compound th,#nk-compound td{padding:6px;font-size:14px}}
 </style>
 <?php return ob_get_clean();
});
