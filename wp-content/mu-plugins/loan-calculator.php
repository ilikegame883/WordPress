<?php
/**
 * Plugin Name: Nalkkul Loan Repayment Projection
 * Description: 정수 원 상환표와 동일 조건 세 방식 비교. 실제 금융기관 상환표 아님.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){exit;}
add_action('plugins_loaded',function(){add_shortcode('nalkkul_loan_calc','nalkkul_loan_shortcode');},30);
add_action('template_redirect',function(){
 if(is_page(414)){
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
  nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);
 }
},0);
function nalkkul_loan_shortcode(){
 wp_enqueue_script('nalkkul-loan-projection',plugin_dir_url(__FILE__).'assets/loan-calculator.js',[],(string)filemtime(__DIR__.'/assets/loan-calculator.js'),true);
 ob_start(); ?>
 <section id="nk-loan" data-version="2.0.0" aria-labelledby="nk-loan-title">
 <h2 id="nk-loan-title">고정금리 월 상환액 비교</h2>
 <p>원리금균등·원금균등·만기일시를 같은 조건으로 계산합니다. 실제 상품 금리·대출 한도·승인 여부를 조회하지 않습니다.</p>
 <form novalidate><div class="nk-loan-fields">
 <label for="nk-loan-principal">대출 원금 (원)<input id="nk-loan-principal" type="text" inputmode="numeric" maxlength="17" placeholder="예: 10000000 또는 10,000,000" autocomplete="off" required></label>
 <label for="nk-loan-rate">고정 연이율 (%)<input id="nk-loan-rate" type="number" min="0" max="100" step="0.0001" inputmode="decimal" placeholder="예: 4.5 (무이자는 0)" required></label>
 <label for="nk-loan-period">대출 기간 (정수)<input id="nk-loan-period" type="number" min="1" max="600" step="1" inputmode="numeric" placeholder="예: 36" required></label>
 <label for="nk-loan-unit">기간 단위<select id="nk-loan-unit"><option value="months">개월 (1~600)</option><option value="years">년 (1~50)</option></select></label>
 <label for="nk-loan-method">상세 상환표로 볼 방식<select id="nk-loan-method"><option value="equal_payment">원리금균등</option><option value="equal_principal">원금균등</option><option value="bullet">만기일시</option></select></label>
 </div><p>원금은 숫자 또는 세 자리 쉼표 형식만 허용합니다. ‘2억 5천’처럼 단위를 섞지 마세요. 금리는 최대 소수 넷째 자리, 기간은 최대 600개월입니다. 소수 년은 개월로 바꿔 입력하세요.</p>
 <button type="submit" disabled>세 방식 계산·비교</button><button type="reset">초기화</button></form>
 <noscript><p>계산에는 JavaScript가 필요합니다. 입력을 서버로 보내 계산하는 대체 기능은 없습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하세요.</p>
 <div id="nk-loan-result" hidden></div>
 <p>입력은 이 브라우저 안에서만 계산하며 이 도구에 서버 전송·저장 기능을 두지 않았습니다. 결과는 원 단위 월 계산 모형이며 금융기관의 실제 청구·상환표가 아닙니다.</p>
 </section>
 <style>
 #nk-loan{max-width:900px;margin:24px auto;padding:20px;border:1px solid #cbd5e1;border-radius:12px}#nk-loan *{box-sizing:border-box}
 #nk-loan .nk-loan-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-loan label{display:block;font-weight:600}
 #nk-loan input,#nk-loan select{display:block;width:100%;min-width:0;padding:10px;margin:6px 0 12px;font-size:16px;border:1px solid #94a3b8;border-radius:6px;background:#fff;color:#111827}
 #nk-loan button{padding:10px 16px;margin:8px 10px 8px 0;cursor:pointer}#nk-loan button:disabled{opacity:.6;cursor:not-allowed}
 #nk-loan :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-loan [hidden]{display:none!important}
 #nk-loan .nk-loan-scroll{max-width:100%;overflow:auto;margin:16px 0}#nk-loan table{width:100%;min-width:620px;border-collapse:collapse;font-size:14px}
 #nk-loan th,#nk-loan td{border:1px solid #94a3b8;padding:8px;text-align:right;white-space:nowrap}#nk-loan th:first-child{text-align:left}
 #nk-loan summary{cursor:pointer;font-weight:600;padding:12px 0}
 @media(max-width:600px){#nk-loan{padding:12px}#nk-loan .nk-loan-fields{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
