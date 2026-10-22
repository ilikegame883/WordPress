<?php
/**
 * Plugin Name: Nalkkul Salary Projection
 * Description: 공식 간이세액표와 2026년 월별 보험 기준을 사용하는 근로자 급여 추정.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){exit;}

// The old ignored multi-tool plugin registers at plugins_loaded/10. Override this tool only.
add_action('plugins_loaded',function(){add_shortcode('nalkkul_salary_calc','nalkkul_salary_shortcode');},30);
add_action('template_redirect',function(){
 if(is_page(413)){
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
  nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);
 }
},0);
function nalkkul_salary_shortcode(){
 $base=plugin_dir_url(__FILE__).'assets/';
 wp_enqueue_script('nalkkul-salary-tax-table',$base.'salary-tax-table.js',[],(string)filemtime(__DIR__.'/assets/salary-tax-table.js'),true);
 wp_enqueue_script('nalkkul-salary-projection',$base.'salary-calculator.js',['nalkkul-salary-tax-table'],(string)filemtime(__DIR__.'/assets/salary-calculator.js'),true);
 ob_start();
 ?>
 <section id="nk-salary" data-version="2.0.0" aria-labelledby="nk-salary-title">
 <h2 id="nk-salary-title">2026년 월별 급여 추정</h2>
 <p>연봉을 12개월로 나누는 일반 근로자 가정입니다. 상여금·퇴직금·연말정산 환급·추가 공제는 자동 반영하지 않습니다. 보험료는 아래 가정 추정 또는 명세서 입력 중 선택하세요.</p>
 <form novalidate>
  <div class="nk-salary-fields">
   <label>세전 연봉 (만원)<input id="nk-salary-annual" type="number" min="0.01" max="1200000" step="0.01" inputmode="decimal" placeholder="예: 4200" required></label>
   <label>적용월 (2026년만 지원)<select id="nk-salary-month"><?php for($m=1;$m<=12;$m++): ?><option value="<?php echo esc_attr($m); ?>" <?php selected($m,10); ?>>2026년 <?php echo esc_html($m); ?>월</option><?php endfor; ?></select></label>
   <label>월 비과세·학자금 등 세액표 제외액 (원)<input id="nk-salary-excluded" type="number" min="0" step="1" inputmode="numeric" value="0" required></label>
   <label>공제대상 가족 수 (본인 포함)<select id="nk-salary-family"><?php for($n=1;$n<=11;$n++): ?><option value="<?php echo esc_attr($n); ?>"><?php echo esc_html($n); ?>명</option><?php endfor; ?></select></label>
   <label>공제대상 가족 중 8~20세 자녀 수<select id="nk-salary-children"><?php for($n=0;$n<=10;$n++): ?><option value="<?php echo esc_attr($n); ?>"><?php echo esc_html($n); ?>명</option><?php endfor; ?></select></label>
   <label>원천징수 비율<select id="nk-salary-percent"><option value="80">80%</option><option value="100" selected>100%</option><option value="120">120%</option></select></label>
  </div>
  <p>연봉은 퇴직금·별도 상여를 제외하고, 세액표 제외액은 연봉에 이미 포함된 금액만 입력합니다. 보험료 자동 추정에서도 같은 제외액을 빼는 단순 가정입니다. 실제 보험별 보수 기준과 다르면 명세서 입력을 선택하세요. 가족·자녀 수는 세법상 공제대상 요건을 충족한 인원이어야 하며 자녀 수는 가족 수보다 작아야 합니다.</p>
  <label>보험료 반영 방식<select id="nk-salary-mode"><option value="estimate">2026년 일반 가입자 가정 추정</option><option value="actual">명세서 근로자 부담액 직접 입력</option></select></label>
  <fieldset id="nk-salary-actual" hidden><legend>월 보험료 4개를 모두 입력 (없으면 0, 단위: 원)</legend>
   <?php foreach(['pension'=>'국민연금','health'=>'건강보험','care'=>'장기요양보험','employment'=>'고용보험']as$key=>$label): ?>
   <label><?php echo esc_html($label); ?><input id="nk-salary-<?php echo esc_attr($key); ?>" type="number" min="0" step="1" inputmode="numeric" required disabled></label>
   <?php endforeach; ?>
  </fieldset>
  <button type="submit" disabled>입력 조건으로 계산</button><button type="reset">초기화</button>
 </form>
 <noscript><p>계산에는 JavaScript가 필요합니다. 입력을 서버에서 계산하는 대체 기능은 없습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하거나 아래 공식 조회 경로를 이용하세요.</p><div id="nk-salary-result" hidden></div>
 <details><summary>자동 추정의 보험료 계산 가정</summary>
  <ul><li>일반 사업장 근로자의 국민연금·건강보험·고용보험 가입을 가정합니다. 가입 제외·경감·지원금·휴직·정산은 반영하지 않습니다. 산재보험은 근로자 공제에 넣지 않습니다.</li>
  <li>국민연금: 천 원 미만을 버린 가정 보수에 기준소득월액 범위를 적용한 뒤 근로자 부담 4.75%. 1~6월 40만~637만원, 7~12월 41만~659만원입니다.</li>
  <li>건강보험: 가정 보수의 3.595%, 근로자 부담 하한 10,080원·상한 4,591,740원. 장기요양: 계산한 건강보험료에 0.9448÷7.19를 곱합니다. 고용보험: 가정 보수의 0.9%.</li>
  <li>이 추정기는 각 보험 항목의 10원 미만을 버립니다. 실제 고지·근로자/사업주 배분·사업장 끝수 처리와 다를 수 있으므로 정확한 명세서 비교에는 직접 입력을 쓰세요.</li></ul>
 </details>
 <p>계산 입력을 전송하거나 저장하는 기능을 두지 않았습니다. 외부 기관에 실시간 조회하지 않으며 확인일 2026-10-22의 공식 표를 사이트에 포함해 계산합니다.</p>
 </section>
 <style>
 #nk-salary{max-width:900px;margin:24px auto;padding:20px;border:1px solid #cbd5e1;border-radius:12px;color:inherit}
 #nk-salary *{box-sizing:border-box}#nk-salary .nk-salary-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
 #nk-salary label{display:block;font-weight:600}#nk-salary input,#nk-salary select{display:block;width:100%;min-width:0;padding:10px;margin:6px 0 12px;font-size:16px;border:1px solid #94a3b8;border-radius:6px;color:#111827;background:#fff}
 #nk-salary button{margin:12px 10px 12px 0;padding:10px 16px;cursor:pointer}#nk-salary button:disabled{cursor:not-allowed;opacity:.6}
 #nk-salary :focus-visible{outline:3px solid #2563eb;outline-offset:3px}#nk-salary fieldset{margin-top:16px}
 #nk-salary table{width:100%;border-collapse:collapse;font-size:14px}#nk-salary th,#nk-salary td{text-align:left;border:1px solid #94a3b8;padding:8px;overflow-wrap:anywhere}
 #nk-salary td{text-align:right;white-space:nowrap}#nk-salary [hidden]{display:none!important}
 @media(max-width:600px){#nk-salary{padding:12px}#nk-salary .nk-salary-fields{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
