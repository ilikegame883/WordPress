<?php
/**
 * Plugin Name: Thisgun Land Price
 * Description: 공식 공시지가 조회처 안내와 사용자 입력 면적·단가의 단순 합계.
 * Author: Nalkkul
 * Version: 1.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_shortcode( 'nalkkul_landprice', function () {
    $id = wp_unique_id( 'nalkkul-land-' );
    ob_start();
    ?>
    <section class="tg-lp" id="<?php echo esc_attr( $id ); ?>" aria-label="공시지가 단순 합계 계산기">
        <style>
        .tg-lp{max-width:960px;margin:24px auto;padding:24px;border:1px solid #ddd;border-radius:12px}
        .tg-lp form{display:grid;gap:16px}.tg-lp label{display:block;font-weight:600}
        .tg-lp input{display:block;width:100%;padding:12px;font:inherit;border:1px solid #888;border-radius:6px}
        .tg-lp button{padding:12px;font:inherit;cursor:pointer}.tg-lp input:focus-visible,.tg-lp button:focus-visible{outline:3px solid #b45309;outline-offset:3px}
        .tg-lp [hidden]{display:none!important}.tg-lp dd{margin:0 0 12px;overflow-wrap:anywhere}.tg-lp dt{font-weight:600}
        .tg-lp [role=alert]{color:#a01818}.dark-mode .tg-lp [role=alert]{color:#ffabab}
        @media(max-width:600px){.tg-lp{padding:16px}}
        </style>
        <h2>공시지가 단순 합계 계산기</h2>
        <p>공식 조회처에서 확인한 개별공시지가 단가와 토지 면적을 직접 입력하세요. 주소 검색이나 공시지가 API 조회 기능은 없습니다. 시가·세액을 추정하지 않습니다.</p>
        <form novalidate>
            <label>토지 면적 (㎡, 소수 둘째 자리까지)
                <input name="area" type="text" inputmode="decimal" autocomplete="off" placeholder="예: 330" aria-describedby="<?php echo esc_attr( $id ); ?>-limits" required>
            </label>
            <label>개별공시지가 단가 (원/㎡, 정수)
                <input name="price" type="text" inputmode="numeric" autocomplete="off" placeholder="예: 500000" required>
            </label>
            <label>입력 단가의 기준일자 (공식 조회 결과에서 확인)
                <input name="date" type="date" min="1900-01-01" max="2099-12-31" required>
            </label>
            <p id="<?php echo esc_attr( $id ); ?>-limits">면적은 0 초과 100,000,000㎡ 이하, 단가는 0 초과 1,000,000,000,000원/㎡ 이하입니다. 입력값의 쉼표·지수 표기는 지원하지 않습니다. 기준일은 직접 적은 값이며 공식 자료와 자동 대조하지 않습니다.</p>
            <button type="submit">단순 합계 계산</button>
            <p role="alert" hidden></p>
        </form>
        <div class="tg-lp-result" aria-live="polite" hidden>
            <h3>입력값 기준 계산 결과</h3>
            <dl>
                <dt>입력한 기준일자 (공식 검증 아님)</dt><dd data-result="date"></dd>
                <dt>토지 면적</dt><dd data-result="area"></dd>
                <dt>개별공시지가 단가</dt><dd data-result="price"></dd>
                <dt>면적 × 단가의 단순 합계 (원 미만 반올림)</dt><dd data-result="total"></dd>
            </dl>
            <p>이 합계는 시가·실거래가·감정평가액·과세표준·납부세액이나 증명서가 아닙니다. 입력한 필지·면적·단가·기준일이 일치하는지 원문에서 확인하세요.</p>
        </div>
        <noscript><p>계산에는 JavaScript가 필요합니다. 공식 조회처와 사용 안내는 JavaScript 없이도 읽을 수 있습니다.</p></noscript>
    </section>
    <script>
    (function(){
        'use strict';
        const root=document.getElementById(<?php echo wp_json_encode( $id ); ?>);
        const form=root.querySelector('form'), result=root.querySelector('.tg-lp-result'), error=form.querySelector('[role=alert]');
        function clear(){result.hidden=true;for(const node of result.querySelectorAll('[data-result]'))node.textContent='';error.hidden=true;error.textContent='';}
        form.addEventListener('input',clear);
        form.addEventListener('change',clear);
        form.addEventListener('submit',function(event){
            event.preventDefault();clear();
            const area=form.elements.area.value.trim(),price=form.elements.price.value.trim(),date=form.elements.date.value;
            let bad=null,message='';
            if(!/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/.test(area)||Number(area)<=0||Number(area)>100000000){bad=form.elements.area;message='면적을 0 초과 100,000,000㎡ 이하로, 소수 둘째 자리까지 입력하세요.';}
            else if(!/^[1-9]\d*$/.test(price)||Number(price)>1000000000000){bad=form.elements.price;message='단가를 0 초과 1,000,000,000,000원/㎡ 이하의 정수로 입력하세요.';}
            else if(!form.elements.date.validity.valid||!/^\d{4}-\d{2}-\d{2}$/.test(date)){bad=form.elements.date;message='공식 조회 결과의 기준일자를 1900~2099년 범위에서 입력하세요.';}
            if(bad){error.textContent=message;error.hidden=false;bad.focus();return;}
            // Decimal area becomes hundredths before multiplication, avoiding binary-float monetary rounding.
            const parts=area.split('.'),area100=BigInt(parts[0])*100n+BigInt(((parts[1]||'')+'00').slice(0,2));
            const unit=BigInt(price),total=(area100*unit+50n)/100n;
            const set=(name,value)=>{result.querySelector('[data-result="'+name+'"]').textContent=value;};
            set('date',date);set('area',area+'㎡');set('price',unit.toLocaleString('ko-KR')+'원/㎡');set('total',total.toLocaleString('ko-KR')+'원');
            result.hidden=false;
        });
    })();
    </script>
    <?php
    return ob_get_clean();
} );

// Existing770/page flag/menu remain. Loading a shortcode must not publish pages or create navigation.
