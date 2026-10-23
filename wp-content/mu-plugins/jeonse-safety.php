<?php
/**
 * Plugin Name: Nalkkul Jeonse Amount Comparison
 * Description: 확인 금액과 두 처분가 가정의 산술 비교. 보증 심사·위험 등급 아님.
 * Version: 2.0.0
 */
if(!defined('ABSPATH'))exit;
add_action('template_redirect',function(){if(is_page(784)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
add_shortcode('nalkkul_jeonse_safety',function(){
 wp_enqueue_script('nalkkul-jeonse-comparison',plugin_dir_url(__FILE__).'assets/jeonse-comparison.js',[],(string)filemtime(__DIR__.'/assets/jeonse-comparison.js'),true);
 $input=function($label,$key,$type='text'){echo '<label>'.esc_html($label).'<input data-field="'.esc_attr($key).'" type="'.esc_attr($type).'" '.($type==='date'?'min="1900-01-01" max="2026-10-23"':'inputmode="numeric" maxlength="17"').' value="" autocomplete="off" required></label>';};
 $select=function($label,$key,$options){echo '<label>'.esc_html($label).'<select data-field="'.esc_attr($key).'">';foreach($options as$v=>$text)echo '<option value="'.esc_attr($v).'">'.esc_html($text).'</option>';echo '</select></label>';};
 ob_start(); ?>
 <section id="nk-jeonse" aria-labelledby="nk-jeonse-title">
 <h2 id="nk-jeonse-title">전세 보증금·선순위 금액 시나리오 비교</h2>
 <p>안전점수나 사기 확률을 매기지 않습니다. 확인한 금액에 두 처분가 가정을 넣어 차감 후 잔여금과 보증금 미충당액이 어떻게 달라지는지 비교합니다. 실제 배당·회수 예상·보증 가입 심사나 임대인 체납 조회가 아닙니다.</p>
 <p>금액 단위는 모두 <strong>원</strong>입니다. 이전 도구의 만원 칸을 그대로 옮겨 적지 마세요. 예: 3억원은 300000000 또는 300,000,000입니다. 모든 금액은 직접 확인하거나 명시적으로 정한 가정이며 모르는 값은 0이 아닙니다.</p>
 <form novalidate autocomplete="off"><div class="nk-jeonse-grid">
 <?php
 $select('비교 범위','scope',['unknown'=>'아직 확인하지 않음','single'=>'개별 등기 한 주택·동일 담보 범위의 금액 확인','other'=>'다가구 전체·공동담보·범위 불일치·미확인']);
 $input('자료를 확인한 날짜','asOf','date');
 $input('본인 전세 보증금 (원)','deposit');
 $input('같은 주택 범위의 참고 매매가격 (원)','reference');
 $select('근저당 금액의 기준','lienBasis',['unknown'=>'아직 확인하지 않음','registered'=>'등기상 선순위 근저당 채권최고액 확인','balance'=>'대출원금만 알고 있음·그 밖의 기준']);
 $input('선순위 근저당 채권최고액 — 없음을 확인했으면 0','mortgage');
 $input('다른 선순위 임차보증금 — 없음을 확인했으면 0','otherDeposits');
 $input('기타 선순위로 가정한 금액 — 없음을 확인했으면 0','otherPrior');
 $input('두 경우에 동일하게 차감할 비용 가정 — 0도 명시','cost');
 $input('처분가 가정 A — 사용자가 직접 정한 금액','saleA');
 $input('처분가 가정 B — 사용자가 직접 정한 금액','saleB');
 ?>
 </div>
 <p>보증금·가격·선순위는 같은 주택·같은 담보 범위여야 합니다. 근저당은 대출원금에 일괄 배율을 곱해 만들지 않고 확인한 채권최고액을 그대로 사용합니다. 선순위 항목에 본인 보증금을 다시 넣거나 한 권리를 두 항목에 중복 입력하지 마세요. 실제 채무·권리의 범위·순위가 다투어지거나 세입자 전체 현황이 미확인이면 계산을 중단하고 별도 확인이 필요합니다.</p>
 <p>처분가 A·B와 비용은 전망치나 법원 비용률이 아니라 입력한 가정입니다. 참고가격보다 큰 처분가나 채권 합계가 참고가격을 초과하는 시나리오도 숫자 그대로 비교합니다. 미충당액은 반환 확률이 아닙니다. 다가구 전체·공동담보·토지와 건물 권리 분리·복잡한 배당은 지원하지 않습니다.</p>
 <label class="nk-jeonse-check"><input type="checkbox" data-field="confirmed"> 같은 담보 범위의 자료·날짜·선순위 금액과 중복 없음을 확인했고, 두 처분가와 비용을 직접 가정했습니다. 실제 경매배당·회수율·보증 가입·계약 안전을 판단하는 도구가 아님을 이해합니다.</label>
 <button type="submit" disabled>두 가정 비교</button><button type="reset">입력·가정·결과 지우기</button></form>
 <noscript><p>JavaScript가 필요합니다. 입력을 전송하는 대체 폼은 없습니다. <a href="https://www.hf.go.kr/ko/sub02/sub02_05_06.do">보증기관 공식 확인</a>을 이용하세요.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 공식 안내를 확인하세요.</p><div data-result hidden></div>
 <h3>숫자와 별도로 확인할 항목</h3>
 <ul>
 <li>같은 주택의 소유·신탁·압류·근저당 등 현재 등기와 건축물·임대차 자료: <a href="https://www.iros.go.kr/">인터넷등기소</a> 및 관련 공적 자료에서 확인하세요. 이 도구는 자료를 자동 조회하지 않습니다.</li>
 <li>보증 대상 주택·기관 인정 가격·선순위·임대인 제한·계약 기간·신청 시점 등: <a href="https://www.khug.or.kr/">HUG 공식 안내</a>, <a href="https://www.hf.go.kr/ko/sub02/sub02_05_06.do">HF 전세지킴보증 확인</a>에서 심사 조건을 별도 확인하세요. 가입 예정은 발급·효력 확인이 아닙니다.</li>
 <li>주택 인도·주민등록·확정일자와 권리 취득/유지 시점: <a href="https://corp.hf.go.kr/ko/sub02/sub02_05_01.do">HF 반환보증 요건</a> 및 법률 안내를 확인하세요. 받을 예정이라는 체크로 권리를 취득했다고 표시하지 않습니다.</li>
 <li>다른 임차인·조세·최우선변제·배당요구·분쟁과 실제 반환보증 이행 범위: 해당 기관·법률 전문가에게 확인하세요. 계산에 안 넣은 항목이 없다는 보장은 없습니다.</li>
 </ul>
 <p>설명 대조일 2026-10-23. 기관별 조건·기한·평가기준을 자동 갱신하거나 심사하지 않으며, 이 계산의 비율을 공식 보증 기준선으로 사용하지 마세요. 입력은 현재 화면에서만 계산하고 이 도구의 서버 전송·저장·파일 업로드 기능은 없습니다. 각 칸 최대 1조원의 원 단위 정수이며 입력 한도이지 법적 한도는 아닙니다.</p>
 </section>
 <style>
 #nk-jeonse{max-width:960px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-jeonse *{box-sizing:border-box}#nk-jeonse .nk-jeonse-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}#nk-jeonse label{display:block;font-weight:600}#nk-jeonse input:not([type=checkbox]),#nk-jeonse select{display:block;width:100%;min-width:0;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-jeonse .nk-jeonse-check{margin:16px 0}#nk-jeonse button{padding:12px;margin:8px;cursor:pointer}#nk-jeonse button:disabled{opacity:.6;cursor:not-allowed}#nk-jeonse :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-jeonse [hidden]{display:none!important}#nk-jeonse table{width:100%;margin:18px 0;border-collapse:collapse;table-layout:fixed}#nk-jeonse th,#nk-jeonse td{padding:8px;border-bottom:1px solid #94a3b8;vertical-align:top;text-align:left;overflow-wrap:anywhere}#nk-jeonse td{text-align:right;font-variant-numeric:tabular-nums}#nk-jeonse caption{text-align:left;font-weight:700}@media(max-width:600px){#nk-jeonse{padding:12px}#nk-jeonse .nk-jeonse-grid{grid-template-columns:1fr}#nk-jeonse th,#nk-jeonse td{padding:6px;font-size:14px}}
 </style>
 <?php return ob_get_clean();
});
