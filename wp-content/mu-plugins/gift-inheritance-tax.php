<?php
/**
 * Plugin Name: Nalkkul Gift and Inheritance Scenarios
 * Description: 확인한 일반 증여·상속 조건의 국세 모형.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
add_shortcode('nalkkul_gift_tax','nalkkul_gift_tax_render');
add_action('template_redirect',function(){if(is_page(779)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
function nalkkul_gift_tax_render($atts=[]){
 wp_enqueue_script('nalkkul-gift-inheritance',plugin_dir_url(__FILE__).'assets/gift-inheritance-tax.js',[],(string)filemtime(__DIR__.'/assets/gift-inheritance-tax.js'),true);
 $select=function($label,$key,$options){echo '<label>'.esc_html($label).'<select data-field="'.esc_attr($key).'">';foreach($options as$v=>$text)echo '<option value="'.esc_attr($v).'">'.esc_html($text).'</option>';echo '</select></label>';};
 $input=function($label,$key,$value='',$type='text'){echo '<label>'.esc_html($label).'<input data-field="'.esc_attr($key).'" type="'.esc_attr($type).'" '.($type==='date'?'min="2016-01-01" max="2026-10-23"':'inputmode="numeric" maxlength="17"').' value="'.esc_attr($value).'" autocomplete="off"'.($key==='priorDate'?'':' required').'></label>';};
 $scope=function($text)use($select){$select('지원 범위','scope',['unknown'=>'아직 확인하지 않음','eligible'=>$text,'other'=>'다른 조건·특례·미확인 — 공식 계산 필요']);};
 $report=function()use($select){$select('신고공제 비교 조건','report',['unknown'=>'아직 확인하지 않음','apply'=>'적격 기한 내 신고공제 3% 적용 가정','none'=>'신고공제 제외 비교 (기한 후 신고 모형 아님)']);};
 ob_start(); ?>
 <section id="nk-gift-inheritance" aria-labelledby="nk-gi-title">
 <h2 id="nk-gi-title">확인한 일반 조건의 증여세·상속세 계산</h2>
 <p>2026-01-02~2026-10-23 발생분, 대조일 2026-10-23의 제한된 국세 모형입니다. 재산을 평가하거나 공제 자격·거주자·가족관계·기한을 자동 판정하지 않습니다. 모르는 값은 0으로 바꾸지 마세요.</p>
 <p><a href="https://www.hometax.go.kr/">홈택스 증여세·상속세 모의계산</a> 또는 세무전문가에게 평가가액·지원 범위·요건을 먼저 확인하세요. 체크 표시가 법적 증빙은 아닙니다.</p>
 <details open><summary>일반 증여와 종전 1회 합산</summary><section aria-labelledby="nk-gi-gift-title">
 <h3 id="nk-gi-gift-title">증여세 산식 비교</h3>
 <p>거주자인 수증자, 확인한 일반 평가가액·인정 채무만 지원합니다. 혼인·출산 추가공제, 감정평가수수료·감면·특례·외국납부·명의신탁·비과세 재산 등은 제외합니다. 이전 10년의 이력은 없음 또는 아래의 일반 현금 1회뿐이며 다른 증여자·공제그룹 이력은 없어야 합니다.</p>
 <form data-kind="gift" novalidate autocomplete="off"><div class="nk-gi-grid">
 <?php
 $scope('위 일반 거주자·평가·제외사항 확인');
 $input('확인한 현재 증여일','date','','date');
 $select('증여자와 확인한 관계','relation',['unknown'=>'아직 확인하지 않음','spouse'=>'법률상 배우자','asc'=>'직계존속 (부모·조부모 등)','desc'=>'직계비속','relative'=>'기타친족 — 4촌 혈족·3촌 인척 이내','other'=>'그 외 관계 (일반 관계 공제 없음)']);
 $select('수증자 나이 구분','age',['unknown'=>'아직 확인하지 않음','adult'=>'발생일 현재 만 19세 이상 확인','minor'=>'발생일 현재 만 19세 미만 확인']);
 $input('현재 증여재산 평가가액 (원)','amount');
 $select('현재 부담부증여','burden',['unknown'=>'아직 확인하지 않음','none'=>'부담부증여 아님 — 채무 0 확인','verified'=>'적격 담보채무 인수·평가 확인']);
 $input('확인한 인정 채무 — 없으면 0','debt');
 $select('이전 10년 관계그룹 증여 이력','history',['unknown'=>'아직 확인하지 않음','none'=>'관련 종전 증여 없음','one'=>'동일인 일반 현금 1회만 있음','other'=>'여러 번·다른 증여자·특례·미확인']);
 $input('종전 증여일 — 없음이면 빈칸','priorDate','','date');
 $input('종전 일반 현금 증여 — 없음이면 0','previous','0');
 $select('종전 증여 당시 수증자 나이 구분','priorAge',['unknown'=>'아직 확인하지 않음','none'=>'종전 증여 없음 — 해당 없음','adult'=>'당시 만 19세 이상 확인','minor'=>'당시 만 19세 미만 확인']);
 $select('세대생략 여부','generation',['unknown'=>'아직 확인하지 않음','none'=>'세대생략 아님을 확인','skip'=>'직계존속의 세대생략·중간세대 생존 확인','exception'=>'중간세대 사망의 대습 예외를 별도 확인']);
 $report();
 ?>
 </div>
 <p>종전 1회는 같은 증여자(직계존속이면 그 배우자 포함), 채무·특례·다른 공제·세대생략 없는 일반 현금 증여여야 합니다. 과거와 현재의 성년/미성년 구간·공제 한도가 같고 다른 직계존속 등 관계그룹의 공제 사용도 없어야 합니다. 종전 신고서의 산출세액과 이 모형을 대조하세요. 10년 경계일·동시 증여, 기타친족의 2026-01-02 이전 이력, 세대생략과 종전 이력의 결합은 지원하지 않습니다.</p>
 <label class="nk-gi-check"><input type="checkbox" data-field="confirmed"> 평가·거주자·관계·나이·채무·현재/종전 이력·공제그룹·기한 및 제외사항을 별도로 확인했습니다. 종전 이력은 위 1회뿐이고 종전 세액 모형이 신고서와 같으며, 법적 비과세 자동 판정이 아님을 이해합니다.</label>
 <button type="submit" disabled>증여 시나리오 계산</button><button type="reset">증여 입력·결과 지우기</button></form>
 <noscript><p>JavaScript가 필요합니다. 입력 전송 대체 폼은 없습니다. <a href="https://www.hometax.go.kr/">홈택스 공식 계산</a>을 이용하세요.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 공식 계산을 이용하세요.</p><div data-result hidden></div>
 </section></details>
 <details><summary>일반 상속과 재산별 공제</summary><section aria-labelledby="nk-gi-inherit-title">
 <h3 id="nk-gi-inherit-title">상속세 산식 비교</h3>
 <p>거주자인 피상속인, 배우자·성년 자녀만의 일반 상속, 기한 내 신고·필요한 적법 분할, 평가가 끝난 일반 재산을 지원합니다. 다른 상속인·사전증여·추정재산·포기·비상속인 유증·대습·세대생략·추가 인적공제·감면·특례·다른 세액공제·평가수수료·비과세/불산입이 있으면 지원하지 않습니다. 전체 유산 국세 모형이며 상속인별 분담액은 아닙니다.</p>
 <form data-kind="inheritance" novalidate autocomplete="off"><div class="nk-gi-grid">
 <?php
 $scope('위 일반 거주자·가족·평가·기한 조건 확인');
 $input('확인한 상속개시일','date','','date');
 $select('상속인 구성 — 다른 상속인 없음 확인','family',['unknown'=>'아직 확인하지 않음','children'=>'성년 자녀만 (배우자 없음)','spouseChildren'=>'배우자와 성년 자녀만','spouseOnly'=>'배우자 단독 — 전체 순재산 상속']);
 $input('실제 성년 자녀 수 — 0~20 정수','children');
 $select('사전증여·추정재산·공제한도 조정','history',['unknown'=>'아직 확인하지 않음','none'=>'위 조정사항이 모두 없음을 확인','other'=>'있음·미확인 — 공식 계산 필요']);
 $input('확인한 상속재산 전체 평가가액','estate');
 $input('재산에 포함된 전체 인정 채무 — 없으면 0','debt');
 $input('확인한 인정 공과금 — 없으면 0','publicDues');
 $input('일반 장례비 — 시설 비용 제외, 없으면 0','funeral');
 $input('봉안시설·자연장지 실제 비용 — 없으면 0','facility');
 $input('배우자 실제 순상속액 — 배우자 없으면 0','spouseActual');
 $input('전체 재산에 포함된 적격 금융재산 — 없으면 0','finance');
 $input('전체 채무에 포함된 금융채무 — 없으면 0','financeDebt');
 $select('동거주택 공제 대상','cohab',['unknown'=>'아직 확인하지 않음','none'=>'공제 대상 없음 — 아래 두 금액 0','verified'=>'거주자·10년 동거/1세대1주택·상속인 등 적격 확인']);
 $input('자녀가 상속받는 적격 주택 지분가액','home','0');
 $input('위 지분에 대응하는 담보채무 (전체 채무에 포함)','homeDebt','0');
 $report();
 ?>
 </div>
 <p>상속인에 미성년·연로·장애 공제 대상이 있거나 자녀 외 다른 친족이 있으면 공식 계산을 이용하세요. 배우자 순상속액은 승계 채무·공과금 등을 제외한 확인 금액입니다. 배우자 단독은 전체 순재산을 받는 경우만 지원합니다. 법정상속분 기준에 장례비를 잘못 차감하지 않습니다. 적법 분할·신고 조건과 기간은 별도 확인하며 자동 마감일을 제시하지 않습니다.</p>
 <p>금융재산은 공제 대상 여부(최대주주 주식·미신고 차명 등 제외)를 먼저 확인합니다. 주택 지분·금융재산과 해당 채무는 전체 재산·채무의 구성요소이지 다시 더하는 금액이 아닙니다. 같은 채무가 금융채무와 주택 담보채무에 모두 해당할 수 있으나 전체 인정 채무에서는 한 번만 차감합니다. 동거주택 자격은 확인 선택으로 대신 판정하지 않으며, 지원하는 적격 주택 순가액에 6억원 한도를 적용합니다.</p>
 <label class="nk-gi-check"><input type="checkbox" data-field="confirmed"> 거주자·가족 구성·성년 자녀 수·평가·채무·기한 내 신고/적법 분할·금융/동거주택 적격과 제외사항을 별도로 확인했고, 다른 인적공제·사전증여·공제한도 조정·세액공제·미지원 항목이 없음을 확인했습니다.</label>
 <button type="submit" disabled>상속 시나리오 계산</button><button type="reset">상속 입력·결과 지우기</button></form>
 <noscript><p>JavaScript가 필요합니다. <a href="https://www.hometax.go.kr/">홈택스 공식 계산</a>을 이용하세요. 입력은 전송되지 않습니다.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 공식 계산을 이용하세요.</p><div data-result hidden></div>
 </section></details>
 <p>각 금액 최대 1조원, 원 단위 정수입니다. 빈칸과 확인한 0은 다릅니다. 입력 변경은 이전 결과와 확인 표시를 무효화합니다. 입력의 서버 전송·저장·파일 업로드 기능은 없습니다. 0원도 법적 비과세 확정이나 신고 불필요 안내가 아닙니다.</p>
 </section>
 <style>
 #nk-gift-inheritance{max-width:960px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-gift-inheritance *{box-sizing:border-box}#nk-gift-inheritance .nk-gi-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-gift-inheritance label{display:block;font-weight:600}#nk-gift-inheritance input:not([type=checkbox]),#nk-gift-inheritance select{display:block;width:100%;min-width:0;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-gift-inheritance .nk-gi-check{margin:16px 0}#nk-gift-inheritance details{margin:16px 0}#nk-gift-inheritance summary{cursor:pointer;font-weight:700}#nk-gift-inheritance button{padding:12px;margin:8px;cursor:pointer}#nk-gift-inheritance button:disabled{opacity:.6;cursor:not-allowed}#nk-gift-inheritance :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-gift-inheritance [hidden]{display:none!important}#nk-gift-inheritance table{width:100%;margin:18px 0;border-collapse:collapse}#nk-gift-inheritance th,#nk-gift-inheritance td{padding:8px;border-bottom:1px solid #94a3b8;vertical-align:top;text-align:left}#nk-gift-inheritance td{text-align:right;font-variant-numeric:tabular-nums}#nk-gift-inheritance caption{text-align:left;font-weight:700}@media(max-width:600px){#nk-gift-inheritance{padding:12px}#nk-gift-inheritance .nk-gi-grid{grid-template-columns:1fr}}
 </style>
 <?php return ob_get_clean();
}
