<?php
/**
 * Plugin Name: Nalkkul Capital Gains Conditional Scenarios
 * Description: 확인한 과세유형의 등록주택·일반 국외상장주식 시나리오.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
add_shortcode('nalkkul_capital_gains_tax','nalkkul_cgt_render');
add_action('template_redirect',function(){if(is_page(778)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
function nalkkul_cgt_render($atts=[]){
 wp_enqueue_script('nalkkul-capital-gains',plugin_dir_url(__FILE__).'assets/capital-gains-tax.js',[],(string)filemtime(__DIR__.'/assets/capital-gains-tax.js'),true);
 $select=function($label,$key,$options){echo '<label>'.esc_html($label).'<select data-field="'.esc_attr($key).'">';foreach($options as$value=>$text)echo '<option value="'.esc_attr($value).'">'.esc_html($text).'</option>';echo '</select></label>';};
 $input=function($label,$key,$type='text',$disabled=false){echo '<label>'.esc_html($label).'<input data-field="'.esc_attr($key).'" type="'.esc_attr($type).'" '.($type==='date'?'min="1900-01-01" max="2026-10-23"':'inputmode="numeric" maxlength="17"').' value="" autocomplete="off" required'.($disabled?' disabled':'').'></label>';};
 ob_start(); ?>
 <section id="nk-cgt" aria-labelledby="nk-cgt-title">
 <h2 id="nk-cgt-title">확인한 과세유형으로 계산하는 양도소득세 시나리오</h2>
 <p>이 도구는 비과세·중과 여부를 자동으로 결정하지 않습니다. 공식 자료로 확인한 과세유형을 넣어 양도차익·공제·세율 계산을 비교합니다. 계산 근거 대조일은 2026-10-23이며 미래의 거래·세법 변경을 예측하지 않습니다.</p>
 <p><a href="https://www.hometax.go.kr/">홈택스의 양도소득세 모의계산·중과 자가진단</a> 또는 세무전문가에게 과세유형을 먼저 확인하세요. 체크 표시 자체가 법적 요건의 증빙은 아닙니다.</p>
 <details open><summary>등록주택 조건부 계산</summary><section aria-labelledby="nk-cgt-home-title">
 <h3 id="nk-cgt-home-title">등록주택 한 건의 산식 비교</h3>
 <p>2023-01-01~2026-10-23 양도, 일반 매매로 취득한 국내 등록주택, 단독 전체 지분, 같은 해 동일 자산군의 다른 양도 없음만 지원합니다. 토지·상가·겸용주택·미등기·분양권·입주권·증여/상속·지분·특수 취득/기간·감면은 지원하지 않습니다. 자동으로 주소·세대·권리를 조회하지 않습니다.</p>
 <form data-calculator="housing" novalidate autocomplete="off"><div class="nk-cgt-grid">
 <?php
 $select('자산 유형','asset',['unknown'=>'아직 확인하지 않음','housing'=>'일반 국내 등록주택','other'=>'토지·상가·권리 등 다른 자산']);
 $select('지원 범위','scope',['unknown'=>'아직 확인하지 않음','eligible'=>'위 일반 매매·단독 전체 지분 조건 확인','other'=>'특수 취득·지분·감면 등 별도 검토 필요']);
 $select('같은 연도의 다른 동일군 거래','annual',['unknown'=>'아직 확인하지 않음','single'=>'다른 동일군 양도 없음을 확인','other'=>'다른 거래 있음 — 연간 합산 필요']);
 $select('공식 확인한 과세유형 (자동 판정 아님)','regime',['unknown'=>'아직 확인하지 않음','general'=>'일반과세·중과배제 확인 가정','one'=>'일반 1세대1주택 요건 확인 가정','surcharge2'=>'조정지역 2주택 중과 적용 확인 가정','surcharge3'=>'조정지역 3주택 이상 중과 적용 확인 가정']);
 $select('세대 기준 주택 수 (권리 등 별도 검토)','houses',['unknown'=>'아직 확인하지 않음','1'=>'1주택','2'=>'2주택','3'=>'3주택 이상']);
 $select('취득 당시 조정지역 여부','acquiredRegulated',['unknown'=>'아직 확인하지 않음','no'=>'아님을 확인','yes'=>'해당함을 확인']);
 $select('양도 당시 조정지역 여부','transferRegulated',['unknown'=>'아직 확인하지 않음','no'=>'아님을 확인','yes'=>'해당함을 확인']);
 $input('법적 취득시기를 확인한 날짜','acquired','date');$input('양도 매매계약일','contract','date');$input('법적 양도시기를 확인한 날짜','sold','date');
 $select('보유기간 안의 거주 이력','residence',['unknown'=>'아직 확인하지 않음','none'=>'거주기간 없음','period'=>'단일 연속 거주기간 확인','multiple'=>'여러 구간·특수 기간 — 별도 확인 필요']);
 $input('거주 시작일 (단일 구간)','residenceStart','date',true);$input('거주 종료일 (단일 구간)','residenceEnd','date',true);
 $input('양도가액 — 전체 지분 원화 금액','sell');$input('확인한 취득가액 — 원화 금액','buy');$input('확인한 적격 필요경비 — 없으면 0','expense');
 ?>
 </div>
 <p>취득일·양도일은 단순 계약일이 아니라 잔금·등기 및 예외 규정을 확인한 법적 시기를 입력합니다. 취득일 ≤ 매매계약일 ≤ 양도일이어야 하며 거주는 보유기간 안의 단일 구간만 지원합니다. 2월 29일 기산의 보유·거주기간이나 합산·특수 기산은 별도 확인이 필요합니다.</p>
 <p>취득 당시 조정지역과 양도 당시 조정지역은 다른 정보입니다. 1주택 선택도 세대·권리·계약·거주·부수토지 등 모든 요건의 자동 확인이 아닙니다. 일반 1세대1주택 가정은 2년 이상 보유를 요구하며 2017-08-03 이후 조정지역 취득은 2년 거주도 검증합니다. 이 조건의 예외 특례는 이 모델 밖입니다.</p>
 <p>중과유예·계약·토지거래허가 경과조치는 자동 판정하지 않습니다. 보유 2년 이상 주택을 2026-05-09까지 양도하는 일반 경우에는 중과 선택을 차단합니다. 그 이후에도 날짜만으로 무조건 중과로 바꾸지 않으며, 적용 과세유형을 공식 자가진단으로 먼저 확인해야 합니다.</p>
 <label class="nk-cgt-check"><input type="checkbox" data-field="confirmed"> 세대·권리·자산·지역·계약 및 경과조치, 연간 다른 거래 없음과 선택한 과세유형을 별도로 확인했습니다. 이 결과가 법적 비과세 판정이 아님을 이해합니다.</label>
 <button type="submit" disabled>주택 시나리오 계산</button> <button type="reset">주택 입력·결과 지우기</button></form>
 <noscript><p>JavaScript가 필요합니다. 입력을 전송하는 대체 폼은 없습니다. <a href="https://www.hometax.go.kr/">홈택스 공식 계산</a>을 이용하세요.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 공식 계산을 이용하세요.</p><div data-result hidden></div>
 </section></details>
 <details><summary>일반 해외상장주식 같은 연도 합산</summary><section aria-labelledby="nk-cgt-stock-title">
 <h3 id="nk-cgt-stock-title">연도별 원화 자료 합산</h3>
 <p>국내에 계속 5년 이상 주소·거소를 둔 거주자, 일반 국세 20% 대상 국외상장주식, 확인한 원화 환산 자료만 지원합니다. 국내 과세주식 등 다른 공유공제 거래·다른 세율·특정주식/파생상품·증여 취득·외국납부세액 등이 있으면 공식 계산을 이용하세요. 모든 종목·증권사의 적격 양도자료를 같은 연도로 맞추고 중복을 제거한 뒤 입력합니다.</p>
 <form data-calculator="stocks" novalidate autocomplete="off"><div class="nk-cgt-grid">
 <?php
 $select('과세연도','year',['unknown'=>'연도 선택','2023'=>'2023년','2024'=>'2024년','2025'=>'2025년','2026'=>'2026년 — 대조일까지 스냅샷']);
 $select('자료 집계 범위','coverage',['unknown'=>'아직 확인하지 않음','complete'=>'지난 연도 전체 양도자료 확인','sofar'=>'2026-10-23까지 입력자료 스냅샷']);
 $select('납세자·종목 범위','scope',['unknown'=>'아직 확인하지 않음','eligible'=>'계속 국내 거주 5년 이상·일반 국외상장주식 20% 확인','other'=>'다른 범위·세율·특례·외국납부세액 있음']);
 $select('같은 연도 국내 과세주식 등 다른 공유공제 거래','otherDomestic',['unknown'=>'아직 확인하지 않음','none'=>'선택한 집계 범위에 다른 공유공제 거래 없음','other'=>'있음 — 통산·공유공제 별도 계산 필요']);
 ?>
 </div><div data-rows></div><button type="button" data-add>집계 행 추가 (최대 20개)</button>
 <p>원화 자료는 각 거래의 세법상 환산·취득가액 산정이 끝난 자료여야 합니다. 달러를 원으로 간주하거나 현재 환율로 연간 거래를 일괄 환산하지 않습니다. 종목별 또는 증권사별 집계를 넣을 때 같은 거래를 두 행에 중복하지 마세요. 주식 한도는 행별이 아니라 선택 연도 전체 합산 후 한 번 적용합니다.</p>
 <label class="nk-cgt-check"><input type="checkbox" data-field="confirmed"> 실현한 양도자료만 같은 연도·적격 원화 금액으로 중복 없이 모았고, 국내 과세주식 등 다른 공유공제 거래와 미지원 항목이 없음을 확인했습니다.</label>
 <button type="submit" disabled>해외주식 합산 시나리오 계산</button> <button type="reset">주식 입력·결과 지우기</button></form>
 <noscript><p>JavaScript가 필요합니다. <a href="https://www.hometax.go.kr/">홈택스 공식 계산</a>을 이용하세요. 입력은 전송되지 않습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 공식 계산을 이용하세요.</p><div data-result hidden></div>
 </section></details>
 <template><fieldset><legend>집계</legend><div class="nk-cgt-grid"><label>원화 매도금액 — 양수<input type="text" inputmode="numeric" maxlength="17" data-amount="sell" required autocomplete="off"></label><label>확인한 원화 취득금액<input type="text" inputmode="numeric" maxlength="17" data-amount="buy" required autocomplete="off"></label><label>확인한 원화 비용 — 없으면 0<input type="text" inputmode="numeric" maxlength="17" data-amount="fee" required autocomplete="off"></label></div><button type="button" data-remove>이 집계 삭제</button></fieldset></template>
 <p>금액은 원 단위 정수이며 각 칸 최대 1조원입니다. 입력 한도이지 법적 한도는 아닙니다. 빈값·음수·소수·지수·잘못된 쉼표를 다른 숫자로 고치지 않고 거절합니다. 입력 변경·행 추가/삭제는 이전 결과와 조건 확인을 무효화합니다. 이 도구는 입력의 서버 전송·저장·파일 업로드 기능을 두지 않았습니다.</p>
 </section>
 <style>
 #nk-cgt{max-width:960px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-cgt *{box-sizing:border-box}#nk-cgt .nk-cgt-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-cgt label{display:block;font-weight:600}#nk-cgt input:not([type=checkbox]),#nk-cgt select{display:block;width:100%;min-width:0;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-cgt .nk-cgt-check{margin:16px 0}#nk-cgt details{margin:16px 0}#nk-cgt summary{cursor:pointer;font-weight:700}#nk-cgt fieldset{min-width:0;margin:16px 0;border:1px solid #94a3b8;padding:12px}#nk-cgt button{padding:12px;margin:8px;cursor:pointer}#nk-cgt button:disabled{opacity:.6;cursor:not-allowed}#nk-cgt :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-cgt [hidden]{display:none!important}#nk-cgt table{width:100%;margin:18px 0;border-collapse:collapse}#nk-cgt th,#nk-cgt td{padding:8px;border-bottom:1px solid #94a3b8;vertical-align:top;text-align:left}#nk-cgt td{text-align:right;font-variant-numeric:tabular-nums}#nk-cgt caption{text-align:left;font-weight:700}@media(max-width:600px){#nk-cgt{padding:12px}#nk-cgt .nk-cgt-grid{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
