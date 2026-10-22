<?php
/**
 * Plugin Name: Nalkkul 2025 Year-End Income Tax Scenarios
 * Description: 2025년 귀속 일반 근로소득의 지원 항목별 소득세 시뮬레이션.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
add_shortcode('nalkkul_yearend_tax','nalkkul_yet_render');
add_action('template_redirect',function(){if(is_page(777)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
function nalkkul_yet_render(){
 wp_enqueue_script('nalkkul-yearend-2025',plugin_dir_url(__FILE__).'assets/year-end-tax.js',[],(string)filemtime(__DIR__.'/assets/year-end-tax.js'),true);
 $groups=[
  '연간 소득과 인원'=>[
   'salary'=>['총급여 — 비과세 제외 (필수)','', '예: 50000000'],
   'prepaid'=>['실제 기납부 소득세 — 지방세 제외 (필수)','', '모르면 계산하지 말고 확인; 실제 0이면 0'],
   'dependents'=>['기본공제 요건 확인 인원 (본인 포함)','1','정수 1~20'],
   'elderly'=>['위 기본공제 인원 중 70세 이상 경로우대','0','정수; 본인 포함 가능'],
   'children'=>['위 기본공제 인원 중 2025년 8~20세 적격 자녀·손자녀','0','출생·입양 공제는 이 항목이 아님'],
  ],
  '실제 납부 보험료'=>[
   'nps'=>['국민연금 본인 공제대상 납부액','0','회사 부담·추정 급여 비율 제외'],
   'health'=>['건강보험·장기요양보험 본인 공제대상 납부액','0','회사 부담 제외'],
   'employ'=>['고용보험 본인 공제대상 납부액','0','회사 부담 제외'],
  ],
  '중복 없이 구분한 적격 카드 사용액'=>[
   'credit'=>['일반 신용카드 사용액','0','시장·교통·적격 문화체육 금액 제외'],
   'debit'=>['일반 체크카드·현금영수증 등','0','시장·교통·적격 문화체육 금액 제외'],
   'market'=>['전통시장 사용액','0','다른 카드 칸과 중복 금지'],
   'transit'=>['대중교통 사용액','0','2025년 공제율 40%; 택시·항공 등 제외'],
   'culture'=>['총급여 7천만원 이하 적격 문화체육 사용액','0','체육시설은 2025-07-01 이후 적격 시설이용료만'],
  ],
  '지원하는 적격 지출만 입력'=>[
   'lease'=>['금융기관의 적격 주택임차차입금 원리금 상환액','0','주택저당 이자·개인 간 차입·주택마련저축 제외'],
   'medGeneral'=>['일반 공제대상 의료비 — 아래 무한도 대상 제외','0','실손·환급·지원금 등 보전액 제외 후'],
   'medUnlimited'=>['본인·6세 이하·65세 이상 공제대상 의료비','0','일반 의료비와 중복 금지; 난임·미숙아 등 별도율 제외'],
   'eduSelf'=>['본인 공제대상 교육비','0','장학금·지원금·비적격 비용 제외'],
   'donation'=>['2025년 당해 일반기부금 — 비종교단체','0','정치·고향사랑·특례·종교·이월 기부금 제외'],
   'insurance'=>['일반 보장성보험료 공제대상 납입액','0','장애인전용보험 제외'],
   'rent'=>['모든 요건을 확인한 월세 지출액','0','무주택·계약·주소·주택·명의·총급여 요건 확인; 관리비 제외'],
   'savings'=>['연금저축 본인 공제대상 납입액','0','계약이전·퇴직금·ISA 전환·인출 등 제외'],
   'irp'=>['IRP·DC 본인 추가 공제대상 납입액','0','회사 부담·퇴직금·계약이전·ISA 전환 등 제외'],
  ],
 ];
 ob_start(); ?>
 <section id="nk-yearend" aria-labelledby="nk-yearend-title">
 <h2 id="nk-yearend-title">2025년 귀속 연봉·지출별 소득세 시뮬레이션</h2>
 <p>연봉·적격 지출을 바꿔 표준공제와 항목별 공제 선택을 비교합니다. 확인된 결정세액을 입력해 빼기만 하는 도구가 아닙니다. 지방소득세·농어촌특별세와 신고용 단수처리·소액부징수는 계산하지 않습니다.</p>
 <details><summary>먼저 지원 범위와 제외 조건 확인</summary>
 <p>2025년 내내 한 근무지에서 일반 근로소득만 받은 국내 거주자, 비과세 제외 총급여, 확인된 인적공제 및 아래 적격 지출의 시나리오만 지원합니다. 부양가족 나이·소득·생계·중복공제 요건은 사용자가 공식 자료로 확인해야 합니다. 자녀 수는 2025년 8~20세 기본공제 대상 자녀·손자녀만 입력합니다. 장애인 연령 특례는 이 모델 밖입니다.</p>
 <p>다른 귀속연도, 중도 입퇴사·복수 근무지·다른 소득·비거주자·외국인 단일세율, 장애인·한부모·부녀자 추가공제, 출생·입양·혼인 공제, 중소기업 등 감면, 외국납부세액, 주택저당·주택마련저축·개인 간 임차차입, 난임·미숙아·장애인·건강보험 산정특례 의료/보험 특례, 다른 유형 또는 이월 기부금, ISA 전환 등 추가 연금한도와 화면 밖 공제·감면은 지원하지 않습니다. 이런 조건이 있으면 결과를 전체 정산으로 해석하지 말고 홈택스에서 계산하세요.</p>
 <p>카드는 적격금액을 결제수단·사용처별로 나눠 중복 없이 입력합니다. 총급여 7천만원 초과자의 문화체육 지출은 특별 문화체육란이 아니라 실제 일반 결제수단별로 구분합니다. 교육비는 지원금 등을 제외한 적격 비용을 1인별로 구분합니다. 의료비는 보전받은 금액과 비적격 비용을 제외합니다. 안경·산후조리·교복 등 세부 품목별 한도와 적격 여부는 자동 판정하지 않으므로 먼저 공식 기준을 적용한 금액만 입력하세요.</p>
 </details>
 <form novalidate autocomplete="off">
 <div class="nk-yet-grid">
 <label>귀속연도<select data-field="year"><option value="2025">2025년 귀속 (고정)</option><option value="other">다른 귀속연도 — 지원 안 함</option></select></label>
 <label>지원 조건<select data-field="scope"><option value="unknown">아직 확인하지 않음</option><option value="eligible">위 지원 범위에 해당함을 확인</option><option value="other">다른 소득·기간·특례·화면 밖 공제 있음</option></select></label>
 </div>
 <?php foreach($groups as$title=>$items): ?>
 <fieldset><legend><?php echo esc_html($title); ?></legend><div class="nk-yet-grid">
 <?php foreach($items as$key=>$field): ?>
 <label for="nk-yet-<?php echo esc_attr($key); ?>"><?php echo esc_html($field[0]); ?><input id="nk-yet-<?php echo esc_attr($key); ?>" data-field="<?php echo esc_attr($key); ?>" type="text" inputmode="numeric" maxlength="17" value="<?php echo esc_attr($field[1]); ?>" placeholder="<?php echo esc_attr($field[2]); ?>" required><small><?php echo esc_html($field[2]); ?><?php if(!in_array($key,['dependents','elderly','children'],true))echo ' · 원'; ?></small></label>
 <?php endforeach; ?>
 </div></fieldset>
 <?php endforeach; ?>
 <fieldset><legend>교육비 — 1인별 한도 계산</legend><div class="nk-yet-grid">
 <label for="nk-yet-school">취학 전·초중고 적격 교육비 (1명당 한 줄)<textarea id="nk-yet-school" data-field="eduSchool" rows="3" maxlength="360" required>0</textarea><small>예: 첫 줄 4000000, 둘째 줄 2000000. 1인별 300만원 한도. 없으면 0.</small></label>
 <label for="nk-yet-college">대학생 적격 교육비 (1명당 한 줄)<textarea id="nk-yet-college" data-field="eduCollege" rows="3" maxlength="360" required>0</textarea><small>1인별 900만원 한도. 부양가족 대학원 제외. 없으면 0. 각 최대 20명.</small></label>
 </div></fieldset>
 <p>주택임차차입금·월세는 무주택·차입/임대차·전입·주택규모/가액·명의 등 해당 공제의 요건을 확인한 적격 금액만 입력하세요. 이 화면은 요건 충족 여부를 자동 판정하지 않습니다. 적격 여부를 모르면 0으로 숨겨 전체 결과를 얻지 말고 공식 자료를 확인하세요.</p>
 <label class="nk-yet-check"><input type="checkbox" data-field="peopleConfirmed"> 인적공제의 소득·나이·생계·중복 여부와 자녀·경로우대 수, 제외 특례가 없음을 확인했습니다.</label>
 <label class="nk-yet-check"><input type="checkbox" data-field="expensesConfirmed"> 적격 지출·계좌 유형·중복/보전액 제외와 지원 범위를 확인했습니다. 지출 없는 칸의 0은 실제 없음이며, 모르는 값은 0으로 넣지 않았습니다.</label>
 <button type="submit" disabled>2025년 소득세 시뮬레이션</button> <button type="reset">입력·결과 모두 지우기</button>
 </form>
 <noscript><p>계산에는 JavaScript가 필요합니다. <a href="https://nts.go.kr/nts/cm/cntnts/cntntsView.do?cntntsId=238938&amp;mi=6645">국세청 2025년 귀속 안내</a>를 이용하세요. 입력을 전송하는 대체 폼은 없습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 새로고침하거나 국세청 안내를 이용하세요.</p>
 <div id="nk-yearend-result" hidden></div>
 <p>원 단위 정수만 입력하며 각 금액은 최대 1조원, 인원은 최대 20명으로 제한합니다. 도구 입력 한도이지 법적 공제한도가 아닙니다. 빈 기납부세액을 간이세액표로 추정하지 않으며 실제 0원은 그대로 반영합니다. 입력은 이 화면에서만 계산하며 서버 전송·브라우저 저장·파일 업로드 기능이 없습니다.</p>
 </section>
 <style>
 #nk-yearend{max-width:960px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-yearend *{box-sizing:border-box}#nk-yearend .nk-yet-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-yearend fieldset{min-width:0;margin:18px 0;padding:14px;border:1px solid #94a3b8}#nk-yearend legend{font-weight:700}#nk-yearend label{display:block;font-weight:600}#nk-yearend small{display:block;font-weight:400}#nk-yearend input[type=text],#nk-yearend textarea,#nk-yearend select{display:block;min-width:0;width:100%;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-yearend .nk-yet-check{margin:12px 0}#nk-yearend button{padding:12px;margin:8px;cursor:pointer}#nk-yearend button:disabled{opacity:.6;cursor:not-allowed}#nk-yearend :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-yearend [hidden]{display:none!important}#nk-yearend table{width:100%;margin:18px 0;border-collapse:collapse}#nk-yearend th,#nk-yearend td{padding:8px;border-bottom:1px solid #94a3b8;text-align:left;vertical-align:top}#nk-yearend td{text-align:right;font-variant-numeric:tabular-nums}#nk-yearend caption{font-weight:700;text-align:left}#nk-yearend details{margin:16px 0}#nk-yearend summary{cursor:pointer;font-weight:600}@media(max-width:600px){#nk-yearend{padding:12px}#nk-yearend .nk-yet-grid{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
