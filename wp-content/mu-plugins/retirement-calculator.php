<?php
/**
 * Plugin Name: Nalkkul Retirement Wage Reference
 * Description: 실제 역일수·임금 합계로 계산하는 일반 퇴직금 참고 도구.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){exit;}
add_action('plugins_loaded',function(){add_shortcode('nalkkul_retirement_calc','nalkkul_retirement_shortcode');},30);
add_action('template_redirect',function(){
 if(is_page(415)){
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
  nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);
 }
},0);
function nalkkul_retirement_shortcode(){
 wp_enqueue_script('nalkkul-retirement-reference',plugin_dir_url(__FILE__).'assets/retirement-calculator.js',[],(string)filemtime(__DIR__.'/assets/retirement-calculator.js'),true);
 ob_start(); ?>
 <section id="nk-retirement" aria-labelledby="nk-retirement-title">
 <h2 id="nk-retirement-title">일반 퇴직금 세전 참고 계산</h2>
 <p>퇴직금제도의 일반 사례용입니다. DC형 적립금·퇴직소득세·실수령액·개별 수급권을 계산하지 않습니다.</p>
 <form novalidate>
 <div class="nk-retirement-fields">
 <label for="nk-retirement-start">입사일<input type="date" id="nk-retirement-start" min="1900-01-01" max="2100-12-31" required></label>
 <label for="nk-retirement-end">퇴직일 (마지막 근무일의 다음 날)<input type="date" id="nk-retirement-end" min="1900-01-01" max="2100-12-31" required></label>
 </div>
 <p id="nk-retirement-period" aria-live="polite">날짜를 입력하면 임금 자료를 준비할 산정기간이 표시됩니다.</p>
 <div class="nk-retirement-fields">
 <label for="nk-retirement-hours">소정근로시간 조건<select id="nk-retirement-hours"><option value="unknown">아직 확인하지 않음</option><option value="eligible">재직기간 내 4주 평균 주 15시간 이상 조건 확인</option><option value="other">15시간 미만 또는 변동·판단 필요</option></select></label>
 <label for="nk-retirement-scope">기간 조정 여부<select id="nk-retirement-scope"><option value="unknown">아직 확인하지 않음</option><option value="normal">평균임금 제외기간·근속 제외·중간정산 없음 확인</option><option value="other">휴직·단축근무·중간정산 등 조정 필요</option></select></label>
 <label for="nk-retirement-wages">표시된 3개월 기본급·수당 합계 (세전 원)<input type="text" id="nk-retirement-wages" inputmode="numeric" maxlength="17" placeholder="예: 7080000" required autocomplete="off"></label>
 <label for="nk-retirement-bonus">추가 산입할 상여금의 3개월 배분액 (원)<input type="text" id="nk-retirement-bonus" inputmode="numeric" maxlength="17" placeholder="없으면 0, 연간 총액 아님" required autocomplete="off"></label>
 <label for="nk-retirement-leave">추가 산입할 연차수당의 3개월 배분액 (원)<input type="text" id="nk-retirement-leave" inputmode="numeric" maxlength="17" placeholder="없으면 0, 지급 총액 아님" required autocomplete="off"></label>
 <label for="nk-retirement-ordinary-mode">1일 통상임금 확인 여부<select id="nk-retirement-ordinary-mode"><option value="unknown">모름 — 평균임금만 적용한 참고액</option><option value="known">확인한 1일 통상임금 입력</option></select></label>
 <label for="nk-retirement-ordinary" hidden>확인한 1일 통상임금 (원, 소수 둘째 자리까지)<input type="text" id="nk-retirement-ordinary" inputmode="decimal" maxlength="16" placeholder="예: 100000.50" autocomplete="off" disabled></label>
 </div>
 <p>금액은 숫자 또는 올바른 세 자리 쉼표만 입력하세요. 각 임금 합계는 최대 1조 원, 1일 통상임금은 최대 1억 원입니다(도구 입력 한도, 법정 한도 아님). 상여·연차 항목에는 이미 배분된 추가 산입액을 넣습니다. 기본급·수당 합계에 넣은 금액을 다시 더하지 마세요. 산입 여부가 불명확하면 급여 담당자에게 먼저 확인하세요.</p>
 <button type="submit" disabled>참고액 계산</button> <button type="reset">초기화</button>
 </form>
 <noscript><p>계산에는 JavaScript가 필요합니다. 입력을 서버로 전송하는 대체 계산 기능은 없습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하세요.</p>
 <div id="nk-retirement-result" hidden></div>
 <p>입력은 브라우저 안에서만 계산하며 이 도구에 서버 전송·저장 기능을 두지 않았습니다. 결과를 근로관계·임금 항목의 법적 판단이나 확정 지급액으로 사용하지 마세요.</p>
 </section>
 <style>
 #nk-retirement{max-width:900px;margin:24px auto;padding:20px;border:1px solid #cbd5e1;border-radius:12px}#nk-retirement *{box-sizing:border-box}
 #nk-retirement .nk-retirement-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-retirement label{display:block;font-weight:600}
 #nk-retirement input,#nk-retirement select{display:block;width:100%;min-width:0;padding:10px;margin:6px 0 12px;font-size:16px;border:1px solid #94a3b8;border-radius:6px;background:#fff;color:#111827}
 #nk-retirement button{padding:10px 16px;margin:8px 10px 8px 0;cursor:pointer}#nk-retirement button:disabled{opacity:.6;cursor:not-allowed}
 #nk-retirement :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-retirement [hidden]{display:none!important}#nk-retirement-result{overflow-wrap:anywhere}
 #nk-retirement-result dt{font-weight:600}#nk-retirement-result dd{margin:0 0 12px}
 @media(max-width:600px){#nk-retirement{padding:12px}#nk-retirement .nk-retirement-fields{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
