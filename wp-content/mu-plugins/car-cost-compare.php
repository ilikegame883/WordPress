<?php
/**
 * Plugin Name: Nalkkul Car Ownership Cost Comparison
 * Description: 직접 확인한 비용·주행·매각 가정으로 1~3대의 연도별 소유비용을 비교합니다.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){http_response_code(404);exit;}
add_action('template_redirect',function(){if(is_page(782)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
add_shortcode('nalkkul_car_cost',function(){
 wp_enqueue_script('nalkkul-car-cost',plugin_dir_url(__FILE__).'assets/car-cost-compare.js',[],(string)filemtime(__DIR__.'/assets/car-cost-compare.js'),true);
 $input=function($label,$key,$decimal=false,$type='text'){echo '<label>'.esc_html($label).'<input data-key="'.esc_attr($key).'" type="'.esc_attr($type).'" '.($type==='date'?'min="1900-01-01" max="'.esc_attr(wp_date('Y-m-d',null,new DateTimeZone('Asia/Seoul'))).'"':'inputmode="'.($decimal?'decimal':'numeric').'" maxlength="17"').' value="" autocomplete="off" required></label>';};
 $select=function($label,$key,$options,$default){echo '<label>'.esc_html($label).'<select data-key="'.esc_attr($key).'" data-default="'.esc_attr($default).'">';foreach($options as$v=>$t)echo '<option value="'.esc_attr($v).'" '.selected($v,$default,false).'>'.esc_html($t).'</option>';echo '</select></label>';};
 $series=function($label,$key){for($y=1;$y<=10;$y++)echo '<label data-year-row="'.$y.'" hidden>'.$y.'년 '.$label.' (원)<input type="text" inputmode="numeric" data-series="'.esc_attr($key).'" value="" maxlength="17" autocomplete="off" required disabled></label>';};
 ob_start(); ?>
 <section id="nk-car-cost" aria-labelledby="nk-car-title">
 <h2 id="nk-car-title">구매·보유·매각 가정으로 비교하는 자동차 총비용</h2>
 <p>같은 기간에 차량대금·일시비용·유지비·금융비용을 합산하고 각 연말 매각가를 뺀 비용을 비교합니다. 실제 차량 가격·연비·세금·보조금·중고차 시세를 자동 조회하지 않습니다. 모든 금액은 <strong>원</strong>이며 이전 만원 입력값을 그대로 쓰지 마세요. 1천만원은 10000000입니다.</p>
 <button type="button" data-example disabled>실제 차종이 아닌 가상 A·B 예제 채우기</button>
 <form novalidate autocomplete="off">
 <label>같은 보유 기간 (1~10년 정수)<input data-global="years" type="text" inputmode="numeric" maxlength="2" value="" required></label>
 <p>금액은 원 단위 정수, 효율·단가·감가율은 소수 둘째 자리까지 입력하세요. 0원·0km와 모르는 값은 다릅니다. 비교하지 않을 차량은 선택을 해제하세요. 연도별 금액은 보유 기간을 입력하면 해당 연차만 표시됩니다.</p>
 <div class="nk-car-cards">
 <?php foreach(['A','B','C']as$i=>$id): ?>
 <section data-car="<?php echo esc_attr($id); ?>">
 <label class="nk-car-check"><input type="checkbox" data-key="enabled" data-default="<?php echo $i===0?'true':'false'; ?>" <?php checked($i,0); ?>> 차량 <?php echo esc_html($id); ?> 비교에 포함</label>
 <fieldset data-car-body <?php echo $i===0?'':'hidden disabled'; ?>><legend>차량 <?php echo esc_html($id); ?>의 같은 기간 가정</legend>
 <label>비교 이름 (선택, 40자 이내)<input type="text" data-key="name" value="" maxlength="40" autocomplete="off"></label>
 <?php
 $select('입력 근거','basis',['unknown'=>'아직 정하지 않음','assumption'=>'사용자가 직접 정한 가정','quote'=>'사용자가 확인한 견적·자료를 정리'],'unknown');
 $input('자료·가정 확인일','asOf',false,'date');
 $select('연료 유형 — 세금 자동 결정 아님','kind',['unknown'=>'선택하세요','gasoline'=>'가솔린','diesel'=>'디젤','hybrid'=>'일반 하이브리드 (단일 연료)','electric'=>'전기','lpg'=>'LPG','mixed'=>'플러그인·복합연료 (지원하지 않음)'],'unknown');
 $input('차량 가격 (원, 대금 원금만)','price');
 $input('차량대금에서 차감할 보조금 (원, 없으면 0)','subsidy');
 $input('취득 관련 세금 입력액 (원, 없으면 0)','acquisition');
 $input('등록·채권 실손·충전기 등 추가 일시비용 (원)','oneTime');
 $input('연간 주행거리 (km, 주행 없음은 0)','distance');
 ?>
 <p data-unit>연비 km/L · 주유 단가 원/L (유형을 선택하세요)</p>
 <p>한 종류의 에너지를 쓰는 가정만 지원합니다. 플러그인 하이브리드·연료와 전기를 함께 청구하는 복합 소비는 지원하지 않습니다.</p>
 <?php
 $input('실효 연비·전비 (km/L 또는 km/kWh, 0 초과)','efficiency',true);
 $input('주유·청구 에너지 단가 (원/L 또는 원/kWh)','energyPrice',true);
 $input('매년 보험료 가정 (원, 없으면 0)','insurance');
 $input('매년 정비비 가정 (원, 없으면 0)','maintenance');
 $input('매년 기타비용 가정 — 주차·통행 등 (원)','other');
 $select('자동차세 금액 입력 방식','taxMode',['fixed'=>'매년 같은 금액을 직접 가정','series'=>'연차별로 직접 입력'],'fixed');
 ?>
 <div data-block="taxFixed"><?php $input('매년 자동차세·지방교육세 합계 가정 (원)','annualTax'); ?></div>
 <div data-block="taxSeries" hidden><?php $series('자동차세·지방교육세 합계','taxYears'); ?></div>
 <p>자동차세·취득세·보조금은 직접 확인한 금액이나 명시적 가정입니다. 연료 유형만 바꿔 자동 금액·차령 할인·지원 자격을 채우지 않습니다. 중고차의 실제 차령·일할 계산·감면도 자동 판정하지 않습니다.</p>
 <?php $select('금융비용 범위','financeMode',['cash'=>'일시불 가정 — 별도 금융비용 없음','quote'=>'할부·대출 견적의 이자·수수료만 입력'],'cash'); ?>
 <div data-block="finance" hidden>
 <?php $input('최초 별도 금융 수수료 (원, 없으면 0)','financeFee'); $series('이자·수수료 합계 — 상환원금 제외','financeYears'); ?>
 <p>차량대금 원금은 위 차량 가격에 한 번 들어갑니다. 원리금 납입액 전체를 여기 다시 넣으면 중복됩니다. 잔액·APR·중도상환·리스·렌트·세무처리를 계산하지 않습니다. 끝난 연차는 0으로 입력하세요.</p>
 </div>
 <?php $select('연말 매각가 입력 방식','resaleMode',['rates'=>'직접 정한 감가율로 연말 가정','values'=>'연차별 매각가를 직접 입력'],'rates'); ?>
 <div data-block="resaleRates">
 <?php $input('첫해 가격 감가율 가정 (%, 0~100)','firstRate',true); $input('이후 매년 감가율 가정 (%, 0~100)','laterRate',true); ?>
 <p>첫해는 차량 가격에, 이후는 직전 연말 가정가에 적용합니다. 업계 평균이나 실제 중고차 가격이 아닙니다. 상승 가정은 연차별 금액 방식으로 입력하세요.</p>
 </div>
 <div data-block="resaleValues" hidden><?php $series('말 매각가 가정','resaleYears'); ?></div>
 </fieldset></section>
 <?php endforeach; ?>
 </div>
 <label class="nk-car-check"><input type="checkbox" data-global="confirmed" data-default="false"> 같은 보유 기간과 각 금액의 근거·날짜·가정을 확인했고, 차량대금·취득비·금융원금·지원금의 중복 반영이 없습니다. 실제 세액·승인 보조금·매각 가능성·투자/구매 추천이 아닌 가정 비교임을 이해합니다.</label>
 <button type="submit" disabled>연도별 비용 비교</button><button type="reset">입력·가정·결과 지우기</button>
 </form>
 <noscript><p>JavaScript가 필요합니다. 입력을 전송하는 대체 폼은 없습니다. 아래 계산 규칙과 가상 예제를 확인하고, 세금은 <a href="https://www.wetax.go.kr/">위택스</a> 등에서 별도로 확인하세요.</p></noscript>
 <p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 아래 규칙과 예제를 확인하세요.</p>
 <div data-result hidden></div>
 <details><summary>이 계산에서 말하는 비용과 확인할 자료</summary>
 <p>처음 합산할 비용 = 차량 가격 − 입력 보조금 + 입력 취득 관련 세금 + 추가 일시비용 + 최초 금융수수료입니다. 연간 에너지 비용 = 연 주행거리 ÷ 실효 효율 × 에너지 단가이며, 계산한 연간 금액을 원 단위 반올림합니다. 0km는 에너지 비용 0원이며 효율·단가는 사용하지 않습니다. 양수 주행은 양수 효율과 명시적 단가가 필요합니다. 단가 0원은 사용자가 정한 가정이지 실제 무료 충전 판정이 아닙니다.</p>
 <p>매각 전 합계 = 처음 비용 + 유지비 누계 + 이자·수수료 누계입니다. 매각 후 총비용 = 매각 전 합계 − 해당 연말 매각가입니다. 원금은 한 번, 매각가는 마지막에 한 번만 반영합니다. 금융비용을 넣어도 차량대금 전액을 처음 합산하므로 실제 대출 실행·월 납입 현금흐름표가 아닙니다. 월평균 유지비와 매각 포함 월평균 총비용을 구분하며 둘 다 월 할부 납입액이 아닙니다.</p>
 <p>초기 보조금은 즉시 차량대금에서 차감한다고 가정합니다. 지급 지연·환수·의무 보유기간·세무·기회비용·물가·사고·충전 손실은 별도 모델링하지 않습니다. 효율·단가는 같은 주유/청구 기준으로 직접 확인하세요. 등록비·세금 등이 차량 가격에 이미 포함됐다면 별도 칸에 중복 입력하지 마세요.</p>
 <p>각 연말 표본의 엄격한 비용 우위와 동률·우위 전환을 표시합니다. 첫 우위가 이후 계속 유지된다고 보장하지 않으며 연중 정확한 손익분기 날짜·선택 범위 밖은 계산하지 않습니다. 확인일은 사용자 입력이고 계산 규칙 대조일 2026-10-23은 실제 금리·정책·시세 갱신일이 아닙니다. 금액 각 칸 최대 1조원·연 주행 최대 100만km·기간 1~10년은 입력 한도이지 법정 기준이나 시장 전망이 아닙니다. 입력은 현재 화면에서만 계산하며 서버 전송·저장·업로드 기능은 없습니다.</p>
 </details>
 </section>
 <style>
 #nk-car-cost{max-width:1100px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:12px;overflow-wrap:anywhere}#nk-car-cost *{box-sizing:border-box}#nk-car-cost .nk-car-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:16px}#nk-car-cost label{display:block;font-weight:600;margin:10px 0}#nk-car-cost input:not([type=checkbox]),#nk-car-cost select{display:block;width:100%;min-width:0;margin:6px 0;padding:10px;font:inherit;font-size:16px;color:#111827;background:#fff;border:1px solid #94a3b8;border-radius:5px}#nk-car-cost fieldset{min-width:0;margin:0;padding:12px;border:1px solid #94a3b8}#nk-car-cost input[type=checkbox]{width:18px;height:18px;vertical-align:middle}#nk-car-cost button{padding:12px;margin:8px;cursor:pointer}#nk-car-cost button:disabled{opacity:.6;cursor:not-allowed}#nk-car-cost :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-car-cost [hidden]{display:none!important}#nk-car-cost .nk-car-scroll{overflow-x:auto;max-width:100%;margin:18px 0}#nk-car-cost table{border-collapse:collapse;width:100%;min-width:650px}#nk-car-cost th,#nk-car-cost td{padding:8px;border-bottom:1px solid #94a3b8;vertical-align:top;text-align:left;white-space:nowrap}#nk-car-cost td{text-align:right;font-variant-numeric:tabular-nums}#nk-car-cost caption{text-align:left;font-weight:600;white-space:normal}#nk-car-cost summary{padding:10px 0;font-weight:600;cursor:pointer}#nk-car-cost .nk-car-chart>div{display:flex;align-items:center;gap:8px;margin:3px 0;font-size:12px}#nk-car-cost .nk-car-chart>div>span:first-child{min-width:32px}#nk-car-cost .nk-car-bar{display:block;max-width:calc(100% - 40px);height:8px;background:#2563eb}@media(max-width:600px){#nk-car-cost{padding:12px}#nk-car-cost th,#nk-car-cost td{padding:6px;font-size:14px}}
 </style>
 <?php return ob_get_clean();
});
