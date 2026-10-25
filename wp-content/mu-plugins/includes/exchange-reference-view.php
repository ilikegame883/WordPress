<?php
if(!defined('ABSPATH')){http_response_code(404);exit;}
$ec_id=wp_unique_id('nalkkul-exchange-');
$ec_names=array('KRW'=>'원','USD'=>'미국 달러','EUR'=>'유로','JPY'=>'일본 엔','CNY'=>'중국 위안','GBP'=>'영국 파운드','THB'=>'태국 바트','PHP'=>'필리핀 페소');
?>
<section class="tg-tool-wrap tg-exchange-reference" id="<?php echo esc_attr($ec_id); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_ecb_reference')); ?>" aria-label="ECB 기준환율 참고 계산기">
<style>
.tg-exchange-reference [hidden]{display:none!important}.tg-exchange-reference .ec-output,.tg-exchange-reference dd{overflow-wrap:anywhere}
.tg-exchange-reference{max-width:700px;margin:24px auto;line-height:1.7}.tg-exchange-reference *{box-sizing:border-box}
.tg-exchange-reference .tg-card{padding:24px;border:1px solid #ddd;border-radius:12px}.tg-exchange-reference .tg-form-row{display:flex;gap:16px;flex-wrap:wrap}
.tg-exchange-reference .tg-form-group{flex:1;min-width:140px;margin:16px 0}.tg-exchange-reference label{display:block;font-weight:600}
.tg-exchange-reference input,.tg-exchange-reference select{width:100%;padding:12px;font:inherit;border:1px solid #888;border-radius:6px}
.tg-exchange-reference .tg-btn{padding:12px 18px;border:0;border-radius:8px;background:#21628e;color:#fff;font:inherit;cursor:pointer}
.tg-exchange-reference .tg-table-wrap{overflow-x:auto}.tg-exchange-reference .tg-table{width:100%;border-collapse:collapse}.tg-exchange-reference th,.tg-exchange-reference td{padding:10px;border-bottom:1px solid #ddd;text-align:left}
@media(max-width:600px){.tg-exchange-reference .tg-card{padding:16px}.tg-exchange-reference .tg-form-row{display:block}}
.tg-exchange-reference [role=alert]{color:#a01818}.tg-exchange-reference .ec-source{padding:14px;border:1px solid #888;border-radius:8px;margin-bottom:16px}
.tg-exchange-reference button:disabled{opacity:.6;cursor:wait}.tg-exchange-reference :focus-visible{outline:3px solid #21628e;outline-offset:3px}
</style>
<div class="tg-card">
<h2>ECB 기준환율 참고 계산기</h2>
<p>실시간 체결가·은행 고시환율·환전 견적이 아닙니다. ECB의 같은 기준일 EUR 자료를 날꿀닷컴이 교차환산합니다. JPY는 100엔이 아닌 <strong>1엔</strong> 단위로 계산합니다.</p>
<div class="ec-source" role="status" aria-live="polite">기준환율 자료를 확인하는 중입니다.</div>
<button type="button" class="tg-btn tg-btn-sm tg-btn-secondary ec-refresh">환율 자료 다시 확인</button>
<form novalidate>
<div class="tg-form-row">
<?php foreach(array('from'=>'입력 통화','to'=>'변환 통화') as $field=>$label): ?>
<div class="tg-form-group">
<label for="<?php echo esc_attr($ec_id.'-'.$field); ?>"><?php echo esc_html($label); ?></label>
<select id="<?php echo esc_attr($ec_id.'-'.$field); ?>" name="<?php echo esc_attr($field); ?>">
<?php foreach($ec_names as $currency=>$name): ?>
<option value="<?php echo esc_attr($currency); ?>" <?php selected($currency,$field==='from'?'USD':'KRW'); ?>><?php echo esc_html($currency.' ('.$name.')'); ?></option>
<?php endforeach; ?>
</select>
</div>
<?php endforeach; ?>
</div>
<button type="button" class="tg-btn tg-btn-sm tg-btn-secondary ec-swap">통화 바꾸기 (입력 금액 유지)</button>
<div class="tg-form-group">
<label for="<?php echo esc_attr($ec_id.'-amount'); ?>">입력 통화의 금액 (0 초과, 최대 1조, 소수 6자리)</label>
<input id="<?php echo esc_attr($ec_id.'-amount'); ?>" type="text" name="amount" inputmode="decimal" autocomplete="off" placeholder="예: 100 또는 1,000.50" value="100" required aria-describedby="<?php echo esc_attr($ec_id.'-input-note'); ?>">
<p id="<?php echo esc_attr($ec_id.'-input-note'); ?>">‘만원’·통화명·지수 표기는 지원하지 않습니다. 올바르게 세 자리씩 구분한 쉼표만 허용합니다.</p>
</div>
<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px">
<?php foreach(array(100,1000,10000,100000) as $amount): ?>
<button type="button" class="tg-btn tg-btn-sm tg-btn-secondary" data-quick="<?php echo esc_attr($amount); ?>"><?php echo esc_html(number_format($amount)); ?></button>
<?php endforeach; ?>
</div>
<button type="submit" class="tg-btn" disabled>참고 환산</button>
<p class="ec-error" role="alert" hidden></p>
</form>
<div class="ec-output" aria-live="polite" hidden></div>
<details><summary>계산에 사용한 ECB 원문 기준값 (각 통화 단위/EUR)</summary><dl class="ec-quotes"></dl></details>
<p>Source: <a href="https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.en.html" target="_blank" rel="noopener noreferrer">European Central Bank의 무료 공개 기준환율 (새 창)</a>. ECB는 정보 참고용으로 공표하며 거래 목적으로 쓰는 것을 권하지 않습니다. 아래 계산 결과는 ECB가 직접 고시한 통화쌍별 거래가격이 아닙니다.</p>
<noscript><p>계산에는 JavaScript가 필요합니다. 공식 ECB 자료와 사용 안내는 JavaScript 없이도 확인할 수 있습니다.</p></noscript>
</div>
</section>
