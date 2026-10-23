<?php
/** Rendered only by the home-buying shortcode; no direct web execution. */
if(!defined('ABSPATH')){http_response_code(404);exit;}
?>
<section id="nk-home-buying" aria-labelledby="nk-hbs-title">
<h2 id="nk-hbs-title">매입 부대비용·자금 부족액·상환표 대조</h2>
<p>매매가격뿐 아니라 세금·중개보수·수수료까지 넣어 취득 시점에 준비할 금액과 대출 이후의 원금·이자를 구분합니다. 모든 금액은 <strong>원 단위</strong>입니다. 예전 만원 값 대신 5억원은 500000000으로 입력하세요. 세액·대출 한도·승인·청약 당첨을 자동 판정하지 않습니다.</p>
<form data-calculator="purchase" novalidate autocomplete="off">
<h3>1. 매입 자금과 근거</h3>
<button type="button" data-example disabled>실제 거래가 아닌 가상 매입 예제 채우기</button>
<div class="nk-hbs-grid">
<?php
$select('금액 근거','basis',['unknown'=>'선택하세요','quote'=>'사용자가 확인한 자료','assumption'=>'사용자가 직접 정한 가정']);
$input('자료·가정 확인일 (현재 KST 날짜 이내)','asOf','date');
$select('매입 물건 — 세율 자동 결정 아님','property',['unknown'=>'선택하세요','house'=>'주택','officetel'=>'오피스텔']);
$input('매매가격 (원, 0 초과)','price');$input('취득 시 사용 가능한 자기자금 (원)','cash');$input('취득 시 실행할 대출 가정 (원, 없으면 0)','loan');
?>
</div>
<p>대출액은 가격−자기자금으로 임의 확정하지 않습니다. 직접 확인하거나 가정한 실행액을 넣고, 부대비용까지 합친 부족·초과 금액을 확인하세요. 대출 입력 한도는 매매가격 이하이며 실제 LTV·DTI·DSR·은행 승인 한도와 다릅니다. 전세·분양권·부분 지분·무상 취득·추가 신용대출은 지원하지 않습니다.</p>
<h3>2. 취득 세금 — 확인 금액 또는 명시적 가정</h3>
<?php $select('세금 입력 방식','taxMode',['amount'=>'세목별 확인 금액·금액 가정 입력','rates'=>'공통 과세표준과 세율을 직접 가정']); ?>
<div data-block="taxAmounts" class="nk-hbs-grid">
<?php $input('취득세 입력액 (원, 없으면 0)','acq');$input('지방교육세 입력액 (원, 없으면 0)','edu');$input('농어촌특별세 입력액 (원, 없으면 0)','farm'); ?>
</div>
<div data-block="taxRates" hidden class="nk-hbs-grid">
<?php $input('세율 가정의 공통 과세표준 (원, 0 초과)','taxBase');$input('취득세율 가정 (%)','acqRate','text',true);$input('지방교육세율 가정 (%)','eduRate','text',true);$input('농어촌특별세율 가정 (%)','farmRate','text',true); ?>
</div>
<p>이전의 주택 수·지역·면적만으로 적용 세율과 비과세를 단정하던 기능은 제공하지 않습니다. 중과·일시적 주택 수·감면·취득일·오피스텔 분류를 자동 판단하지 않으므로 <a href="https://www.wetax.go.kr/">위택스</a>·관할 세무부서에서 확인한 세액을 우선 사용하세요. 세율 방식은 같은 과세표준에 사용자가 정한 각 %를 곱하고 원 미만을 버리는 산술 가정일 뿐입니다. 과세표준이 세목별로 다르거나 감면·신고 절사가 있으면 금액 방식을 쓰세요. 0원은 확인한 금액 또는 가정이지 자동 비과세 판정이 아닙니다.</p>
<h3>3. 중개보수와 추가 일시비용</h3>
<?php $select('중개보수 입력 기준','brokerMode',['amount'=>'확인한 협의 금액·직접 정한 금액','seoul-house'=>'서울 주택 매매 상한을 비용 가정으로','office-qualified'=>'요건 확인한 오피스텔 매매 상한 가정','office-other'=>'위 요건 외 오피스텔 매매 상한 가정']); ?>
<div data-block="brokerAmount"><?php $input('부가세를 제외한 중개보수 입력액 (원)','broker'); ?></div>
<div data-block="brokerConfirm" hidden><label><input type="checkbox" data-key="brokerConfirmed"> 서울 주택 또는 해당 오피스텔의 매매 분류와 적용 요건을 별도로 확인했습니다. 상한이 실제 협의 보수는 아님을 이해합니다.</label></div>
<p>서울 주택 표를 전국 조례로 일반화하지 않습니다. 요건 오피스텔은 전용 85㎡ 이하와 전용 입식부엌·수세식 화장실·목욕시설 등 요건을 모두 확인해야 합니다. 주택/오피스텔 분류에 맞지 않는 상한표는 계산하지 않습니다. 상한의 원 미만은 올리지 않으며, 부가세는 아래에 별도로 입력하세요. 부가세 포함 견적은 본체와 세금을 나누어 중복을 피하세요.</p>
<div class="nk-hbs-grid"><?php $input('중개보수에 별도 더할 부가세 확인액·가정 (원)','vat');$input('등기·채권 실손·이사 등 추가 일시비용 (원)','other');$input('최초 별도 금융수수료 (원)','financeFee'); ?></div>
<h3>4. 대출 상환 가정</h3>
<div data-block="finance" class="nk-hbs-grid">
<?php $input('고정 연이율 (%, 0~100 / 소수 넷째 자리)','rate','text',true);$input('상환 기간 (정수)','period');$select('기간 단위','unit',['months'=>'개월 (1~600)','years'=>'년 (1~50)']);$select('상세 상환표 방식','method',['equal_payment'=>'원리금균등','equal_principal'=>'원금균등','bullet'=>'만기일시']); ?>
</div>
<p>세 방식을 같은 원금·고정 연이율·기간으로 비교합니다. 월이율은 연이율÷12, 월말 납부 가정이며 매월 이자를 원 단위 반올림합니다. 마지막에 원금 잔액을 정산합니다. 무이자 0%도 지원합니다. 대출 0원은 이 항목을 사용하지 않습니다. 금리·기간 한도는 계산 범위이지 법정 이자 한도나 상품 안내가 아닙니다.</p>
<label><input type="checkbox" data-key="confirmed"> 금액 근거와 중복 없음을 확인했습니다. 세율·대출 승인을 자동 판정하지 않으며 가정 비교임을 이해합니다.</label>
<button type="submit" disabled>자금 부족액·세 상환 방식 계산</button><button type="reset">매입 입력·결과 지우기</button>
<p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 계속 비활성 상태이면 아래 규칙과 예제를 참고하세요.</p>
</form><div data-output="purchase" hidden></div>
<details><summary>청약 일반 가점표 — 자격을 별도로 확인한 경우만</summary>
<p>매입 계산과 독립된 일반 민영주택 가점 표 합산입니다. 국민주택 순차제·특별공급(노부모 포함)·추첨·자격 미확인 조건은 이 폼에서 계산하지 마세요. 기간·부양가족 인정·주택 소유 및 과거 당첨 제한은 별도로 확인해야 합니다. 무주택 기간은 단순 나이나 독립 거주기간이 아닙니다. 본인 통장과 배우자 통장은 모집공고에서 인정하는 경과 개월만 입력하세요. 미성년 기간·전환 계좌 인정기간도 자동 산정하지 않습니다.</p>
<form data-calculator="score" novalidate autocomplete="off">
<button type="button" data-example disabled>자격 판정이 아닌 최대 점수 가상 예제</button>
<div class="nk-hbs-grid">
<?php
$h=['unknown'=>'선택하세요'];for($y=0;$y<=15;$y++)$h[(string)$y]=$y===0?'1년 미만':($y===15?'15년 이상':$y.'년 이상~'.($y+1).'년 미만');$select('인정 무주택기간 (만30세·혼인·소유이력 등 별도 확인)','homeless',$h);
$d=['unknown'=>'선택하세요'];for($n=0;$n<=6;$n++)$d[(string)$n]=$n===6?'6명 이상':$n.'명';$select('인정 부양가족 수 (본인 제외, 인정 요건 별도 확인)','dependents',$d);
$input('본인 인정 통장 가입기간 (완전히 지난 개월, 0~1200)','savingsMonths');$select('일반 가점제 배우자 합산 적용','spouseMode',['unknown'=>'선택하세요','none'=>'배우자 없음·미가입 등 추가 없음','add'=>'적용 요건을 확인한 배우자 통장 합산']);
?>
</div>
<div data-block="spouse" hidden><?php $input('배우자 인정 가입기간 (완전히 지난 개월, 0~1200)','spouseMonths'); ?></div>
<p>본인 기간 구간은 6개월 미만 1점, 6~12개월 미만 2점, 1년 이상부터 연차별 가점(최대 17점)입니다. 배우자 인정기간의 절반에 해당하는 구간 점수는 최대 3점, 합산은 최대 17점입니다. 자격을 인정받은 기간만 입력하며 모르는 기간을 0으로 넣지 마세요. 인정 개월 입력은 생일·혼인·공고일을 이용한 자격 판정을 대신하지 않습니다.</p>
<label><input type="checkbox" data-key="scopeConfirmed"> 일반 가점제 적용 대상이고 기간·가족·배우자 합산 요건을 모집공고·청약홈 등에서 별도로 확인했습니다.</label>
<button type="submit" disabled>조건부 가점 합산</button><button type="reset">청약 입력·결과 지우기</button>
<p role="status" aria-live="polite">계산 파일이 준비되면 버튼이 활성화됩니다. 자격은 이 도구가 확인하지 않습니다.</p>
</form><div data-output="score" hidden></div></details>
<noscript><p>이 도구에는 JavaScript가 필요합니다. 입력을 전송하는 대체 폼은 없습니다. 아래 자금 대조 예제와 공식 확인 경로를 이용하세요.</p></noscript>
<p>계산 규칙 확인일 2026-10-23. 실제 시세·정책·상품 금리를 자동 갱신하지 않습니다. 입력은 현재 브라우저 화면에서만 처리하며 서버 전송·저장·신청 기능은 없습니다. 기간/금액 한도와 원 단위 처리 규칙은 실제 은행·신고 결과와 다를 수 있습니다.</p>
</section>
<style>
#nk-home-buying{max-width:1000px;margin:24px auto;padding:20px;border:1px solid #94a3b8;border-radius:10px;overflow-wrap:anywhere}#nk-home-buying *{box-sizing:border-box}#nk-home-buying .nk-hbs-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr));gap:12px}#nk-home-buying label{display:block;margin:10px 0;font-weight:600}#nk-home-buying input:not([type=checkbox]),#nk-home-buying select{display:block;width:100%;min-width:0;margin-top:6px;padding:10px;font:inherit;font-size:16px;background:#fff;color:#111827;border:1px solid #94a3b8;border-radius:5px}#nk-home-buying input[type=checkbox]{width:18px;height:18px;vertical-align:middle}#nk-home-buying button{margin:8px 4px;padding:12px;cursor:pointer}#nk-home-buying button:disabled{opacity:.6;cursor:not-allowed}#nk-home-buying [hidden]{display:none!important}#nk-home-buying :focus-visible{outline:3px solid #2563eb;outline-offset:2px}#nk-home-buying summary{font-weight:600;padding:12px 0;cursor:pointer}#nk-home-buying .nk-hbs-scroll{overflow-x:auto;max-width:100%;margin:16px 0}#nk-home-buying table{border-collapse:collapse;width:100%;min-width:550px}#nk-home-buying th,#nk-home-buying td{padding:8px;border-bottom:1px solid #94a3b8;text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}#nk-home-buying th:first-child,#nk-home-buying caption{text-align:left}#nk-home-buying caption{font-weight:600;white-space:normal}#nk-home-buying .nk-hbs-bars span{display:block;max-width:100%;height:7px;background:#2563eb;margin:4px 0 10px}@media(max-width:600px){#nk-home-buying{padding:12px}#nk-home-buying th,#nk-home-buying td{font-size:14px;padding:6px}}
</style>
