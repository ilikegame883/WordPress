<?php
/**
 * Plugin Name: Nalkkul Annual Leave Period Reference
 * Description: 입사일 기준 일반 통상근로자의 현재 부여기간 연차 참고 계산.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){exit;}
add_action('plugins_loaded',function(){add_shortcode('nalkkul_annual_leave','nalkkul_annual_leave_shortcode');},30);
add_action('template_redirect',function(){
 if(is_page(539)){
  if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);
  nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);
 }
},0);
function nalkkul_annual_leave_shortcode(){
 wp_enqueue_script('nalkkul-annual-leave-reference',plugin_dir_url(__FILE__).'assets/annual-leave-calculator.js',[],(string)filemtime(__DIR__.'/assets/annual-leave-calculator.js'),true);
 ob_start(); ?>
 <section id="nk-leave" aria-labelledby="nk-leave-title">
 <h2 id="nk-leave-title">입사일 기준 현재 부여기간 참고 계산</h2>
 <p>기준일 당일에도 근로관계가 있는 일반 통상근로자용입니다. 회사의 실제 잔여 연차나 퇴직 정산액을 조회하지 않습니다.</p>
 <form novalidate><div class="nk-leave-fields">
 <label for="nk-leave-start">입사일<input id="nk-leave-start" type="date" min="1900-01-01" max="2100-12-31" required></label>
 <label for="nk-leave-asof">계산 기준일 (당일 재직 중)<input id="nk-leave-asof" type="date" min="2022-01-01" max="2100-12-31" value="<?php echo esc_attr(wp_date('Y-m-d',null,new DateTimeZone('Asia/Seoul'))); ?>" required></label>
 <label for="nk-leave-workplace">사업장 조건<select id="nk-leave-workplace"><option value="unknown">아직 확인하지 않음</option><option value="eligible">상시 근로자 5인 이상 확인</option><option value="other">5인 미만 또는 별도 검토 필요</option></select></label>
 <label for="nk-leave-schedule">근로시간 조건<select id="nk-leave-schedule"><option value="unknown">아직 확인하지 않음</option><option value="standard">주 40시간·1일 8시간의 일반 통상근로자</option><option value="other">단시간·변동 근로 등 다른 조건</option></select></label>
 <label for="nk-leave-method">산정·근로관계 조건<select id="nk-leave-method"><option value="unknown">아직 확인하지 않음</option><option value="hire">입사일 기준·계속근로·기준일 재직 확인</option><option value="other">회계연도 기준·퇴직·계속근로 판단 필요</option></select></label>
 </div>
 <p id="nk-leave-period" aria-live="polite">날짜를 입력하면 부여기간과 필요한 출근 자료가 표시됩니다.</p>
 <div class="nk-leave-fields">
 <label for="nk-leave-complete" hidden>완료된 월 구간 중 개근이 확인된 개수 (정수)<input id="nk-leave-complete" type="text" inputmode="numeric" maxlength="2" placeholder="없으면 0" autocomplete="off" disabled></label>
 <label for="nk-leave-attendance" hidden>표시된 직전 1년의 출근율<select id="nk-leave-attendance" disabled><option value="unknown">아직 확인하지 않음</option><option value="eligible">80% 이상 확인 (출근 간주 기간 포함 검토)</option><option value="other">80% 미만 또는 별도 판단 필요</option></select></label>
 <label for="nk-leave-used">표시된 현재 부여분에서 사용한 일수<input id="nk-leave-used" type="text" inputmode="decimal" maxlength="5" placeholder="예: 0 또는 2.5" autocomplete="off" required></label>
 </div>
 <p>입사 이래 사용분이나 전년도 사용분을 합쳐 입력하지 마세요. 사용 일수는 소수 둘째 자리까지, 개근 개수는 정수만 입력합니다. 실제 시간·일 단위 처리와 추가·이월·선사용 휴가는 회사 대장을 확인하세요.</p>
 <button type="submit" disabled>현재 부여분 참고 계산</button> <button type="reset">초기화</button></form>
 <noscript><p>계산에는 JavaScript가 필요합니다. 입력을 서버로 전송하는 대체 계산 기능은 없습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하세요.</p>
 <div id="nk-leave-result" hidden></div>
 <p>입력은 브라우저 안에서만 계산하며 이 도구에 서버 전송·저장 기능을 두지 않았습니다. 결과는 조건부 부여일수와 입력 사용분의 단순 차감입니다. 실제 사용 가능 잔여·이월·소멸·수당 청구권을 확정하지 않습니다.</p>
 </section>
 <style>
 #nk-leave{max-width:900px;margin:24px auto;padding:20px;border:1px solid #cbd5e1;border-radius:12px}#nk-leave *{box-sizing:border-box}#nk-leave .nk-leave-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
 #nk-leave label{display:block;font-weight:600}#nk-leave input,#nk-leave select{display:block;width:100%;min-width:0;padding:10px;margin:6px 0 12px;font-size:16px;border:1px solid #94a3b8;border-radius:6px;background:#fff;color:#111827}
 #nk-leave button{padding:10px 16px;margin:8px 10px 8px 0;cursor:pointer}#nk-leave button:disabled{opacity:.6;cursor:not-allowed}#nk-leave :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-leave [hidden]{display:none!important}
 #nk-leave-result{overflow-wrap:anywhere}#nk-leave-result dt{font-weight:600}#nk-leave-result dd{margin:0 0 12px}
 @media(max-width:600px){#nk-leave{padding:12px}#nk-leave .nk-leave-fields{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
