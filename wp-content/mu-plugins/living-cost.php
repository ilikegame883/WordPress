<?php
/**
 * Plugin Name: Nalkkul Living Budget Comparison
 * Description: 사용자가 입력한 두 월 예산 비교. 지역별 통계나 자동 추정값을 제공하지 않습니다.
 * Version: 2.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'template_redirect', function () {
    if ( is_page( 783 ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
        nocache_headers();
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    }
}, 0 );

add_shortcode( 'nalkkul_living_cost', 'nalkkul_living_cost_shortcode' );
function nalkkul_living_cost_shortcode() {
    $categories = array( 'housing' => '주거비', 'food' => '식비', 'transport' => '교통비', 'utility' => '공과금', 'telecom' => '통신비', 'other' => '기타 지출' );
    ob_start();
    ?>
    <section class="nk-budget" id="nk-budget" aria-labelledby="nk-budget-title">
        <h2 id="nk-budget-title">생활비 예산 비교</h2>
        <p>직접 입력한 월 지출을 비교합니다. 지역별 공식 평균이나 자동 추정이 아닙니다. 모든 금액의 단위는 <strong>만원/월</strong>입니다.</p>
        <form id="nk-budget-form" novalidate>
            <div class="nk-budget-plans">
                <?php foreach ( array( 'a' => '예산 A', 'b' => '예산 B' ) as $key => $label ) : ?>
                <fieldset>
                    <legend><?php echo esc_html( $label ); ?></legend>
                    <?php foreach ( $categories as $category => $name ) : ?>
                    <label for="nk-budget-<?php echo esc_attr( "$key-$category" ); ?>"><?php echo esc_html( $name ); ?> (만원/월)</label>
                    <input id="nk-budget-<?php echo esc_attr( "$key-$category" ); ?>" type="number" min="0" max="100000000" step="0.01" inputmode="decimal" required>
                    <?php endforeach; ?>
                </fieldset>
                <?php endforeach; ?>
            </div>
            <p>두 예산의 6개 항목을 모두 입력하세요. 지출이 없는 항목은 0을 입력합니다. 한 항목에 같은 지출을 중복으로 넣지 마세요.</p>
            <button type="submit" disabled>입력한 예산 비교</button>
            <button type="reset">입력 초기화</button>
        </form>
        <noscript><p>계산하려면 JavaScript를 켜주세요. 입력한 금액을 서버에서 계산하는 대체 기능은 없습니다.</p></noscript>
        <p id="nk-budget-status" role="status" aria-live="polite"></p>
        <div id="nk-budget-result" hidden></div>
        <p>계산 방법: 각 예산의 6개 항목 합계와 B−A 차이를 계산합니다. 연간 차이는 같은 월 지출이 12개월 유지된다는 가정입니다. 이사비·보증금·대출비용 등 빠진 항목은 자동으로 추정하지 않습니다. 입력은 브라우저에서만 계산하며 저장·서버 전송 기능을 두지 않습니다.</p>
    </section>
    <style>
    .nk-budget{max-width:900px;margin:20px auto;padding:20px;border:1px solid #cbd5e1;border-radius:12px}
    .nk-budget *{box-sizing:border-box}.nk-budget-plans{display:grid;grid-template-columns:1fr 1fr;gap:20px}
    .nk-budget fieldset{min-width:0;margin:0;padding:16px;border:1px solid #94a3b8;border-radius:8px}
    .nk-budget legend{font-weight:700;padding:0 6px}.nk-budget label{display:block;margin:10px 0 4px}
    .nk-budget input{display:block;width:100%;min-width:0;font-size:16px}.nk-budget button{margin:8px 8px 0 0}
    .nk-budget [aria-invalid=true]{outline:2px solid #b91c1c}.nk-budget table{width:100%;margin-top:16px}
    .nk-budget td,.nk-budget th{padding:8px;text-align:right}.nk-budget th:first-child{text-align:left}
    .nk-budget-table{overflow-x:auto}.nk-budget [hidden]{display:none!important}
    @media(max-width:600px){.nk-budget{padding:12px}.nk-budget-plans{grid-template-columns:1fr}}
    </style>
    <script>
    (function(){
        'use strict';
        var root=document.getElementById('nk-budget');
        var form=root.querySelector('form'),status=root.querySelector('#nk-budget-status'),result=root.querySelector('#nk-budget-result');
        var fields=<?php echo wp_json_encode( $categories, JSON_UNESCAPED_UNICODE ); ?>;
        function clearResult(message){result.hidden=true;result.replaceChildren();status.textContent=message;}
        function amount(value){
            if(!/^\d+(?:\.\d{1,2})?$/.test(value))return null;
            var parts=value.split('.'),n=Number(parts[0])*100+Number((parts[1]||'').padEnd(2,'0'));
            return Number.isSafeInteger(n)&&n<=10000000000?n:null;
        }
        function format(value){return (value/100).toLocaleString('ko-KR',{maximumFractionDigits:2});}
        function cell(row,tag,text){var el=document.createElement(tag);el.textContent=text;if(tag==='th')el.scope='row';row.appendChild(el);}
        form.addEventListener('input',function(e){if(e.target.matches('input')){e.target.removeAttribute('aria-invalid');clearResult('입력이 바뀌었습니다. 비교 버튼을 눌러 다시 계산하세요.');}});
        form.addEventListener('reset',function(){form.querySelectorAll('input').forEach(function(el){el.removeAttribute('aria-invalid');});clearResult('입력을 초기화했습니다.');});
        form.addEventListener('submit',function(e){
            e.preventDefault();clearResult('');
            var values={a:{},b:{}},totals={a:0,b:0},invalid=null;
            ['a','b'].forEach(function(plan){Object.keys(fields).forEach(function(key){
                var input=root.querySelector('#nk-budget-'+plan+'-'+key),value=amount(input.value.trim());
                input.setAttribute('aria-invalid',value===null?'true':'false');
                if(value===null){if(!invalid)invalid=input;}else{values[plan][key]=value;totals[plan]+=value;}
            });});
            if(invalid){status.textContent='모든 항목에 0 이상 100,000,000 이하의 금액을 소수 둘째 자리까지 입력하세요. 빈 항목은 0으로 간주하지 않습니다.';invalid.focus();return;}
            var summary=document.createElement('p'),difference=totals.b-totals.a;
            summary.textContent='월 합계: A '+format(totals.a)+'만원 / B '+format(totals.b)+'만원. B−A: '+format(difference)+'만원/월. 같은 지출이 유지될 때 연간 차이: '+format(difference*12)+'만원.';
            result.appendChild(summary);
            var wrap=document.createElement('div');wrap.className='nk-budget-table';var table=document.createElement('table'),caption=document.createElement('caption');
            caption.textContent='입력한 항목별 월 지출 (만원)';table.appendChild(caption);
            var head=document.createElement('thead'),hr=document.createElement('tr');['항목','A','B','B−A'].forEach(function(text){var th=document.createElement('th');th.scope='col';th.textContent=text;hr.appendChild(th);});head.appendChild(hr);table.appendChild(head);
            var body=document.createElement('tbody');Object.keys(fields).forEach(function(key){var row=document.createElement('tr');cell(row,'th',fields[key]);cell(row,'td',format(values.a[key]));cell(row,'td',format(values.b[key]));cell(row,'td',format(values.b[key]-values.a[key]));body.appendChild(row);});table.appendChild(body);wrap.appendChild(table);result.appendChild(wrap);
            result.hidden=false;status.textContent='입력한 금액만으로 비교했습니다. 지역별 시세나 평균과 비교한 결과가 아닙니다.';
        });
        form.querySelector('button[type="submit"]').disabled=false;
    })();
    </script>
    <?php
    return ob_get_clean();
}
