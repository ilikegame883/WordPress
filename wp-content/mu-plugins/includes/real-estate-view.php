<?php
/** Shortcode view only; never a standalone public PHP page. */
if ( ! defined( 'ABSPATH' ) ) { http_response_code( 404 ); exit; }
?>
<style>
.tg-re{margin:20px 0}.tg-re-hero{background:linear-gradient(135deg,#1e3a5f,#2d5a87);color:#fff;padding:24px;border-radius:14px}.tg-re-hero h2{color:inherit;margin:0 0 8px}.tg-re-controls{display:flex;gap:10px;flex-wrap:wrap;align-items:end}.tg-re label{display:block}.tg-re input,.tg-re select,.tg-re button{font:inherit;max-width:100%;padding:9px;border:1px solid #94a3b8;border-radius:6px}.tg-re-controls label{flex:1;min-width:170px}.tg-re button{cursor:pointer}.tg-re button:disabled{cursor:wait;opacity:.6}.tg-re-summary{display:flex;flex-wrap:wrap;gap:12px;margin:16px 0}.tg-re-card{padding:14px;border:1px solid #cbd5e1;border-radius:8px;flex:1;min-width:150px}.tg-re-card strong{display:block;font-size:1.25em}.tg-re-table-wrap{overflow:auto}.tg-re table{width:100%;white-space:nowrap;font-size:14px}.tg-re th,.tg-re td{padding:10px;border-bottom:1px solid #cbd5e1;text-align:left}.tg-re-filters{display:flex;flex-wrap:wrap;gap:10px;margin:16px 0}.tg-re-filters label{flex:1;min-width:160px}.tg-re-notice{padding:12px;border-left:4px solid #2d5a87;margin:12px 0}.tg-re :focus-visible{outline:3px solid #2563eb;outline-offset:3px}.tg-re [hidden]{display:none!important}.tg-re-hero p{margin:0 0 14px}@media(max-width:600px){.tg-re-controls{display:block}.tg-re-controls label{margin-bottom:10px}.tg-re-controls select{width:100%}.tg-re-hero{padding:18px}}
</style>
<div class="tg-re" data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'nalkkul_re_nonce' ) ); ?>" data-version="1.1.0">
 <noscript><p>이 조회 도구는 JavaScript가 필요합니다. 사용할 수 없으면 아래 출처·조회 안내와 국토교통부 공식 공개시스템을 이용하세요.</p></noscript>
 <div class="tg-re-hero"><h2>아파트 매매 신고 자료 조회</h2><p>서울 25개 자치구 · 계약월별 API 100건씩 · 현재 매물이나 가격 예측이 아닙니다.</p>
 <div class="tg-re-controls">
 <label>자치구<select id="tg-re-region"><option value="">지역을 선택하세요</option><?php foreach ( nalkkul_re_regions() as $code => $name ) : ?><option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option><?php endforeach; ?></select></label>
 <label>계약월<select id="tg-re-month"><?php foreach ( nalkkul_re_months() as $month ) : ?><option value="<?php echo esc_attr( $month ); ?>"><?php echo esc_html( substr( $month, 0, 4 ) . '년 ' . substr( $month, 4, 2 ) . '월' ); ?></option><?php endforeach; ?></select></label>
 <button id="tg-re-search" type="button">조회</button></div></div>
 <p id="tg-re-status" role="status" aria-live="polite">자치구와 계약월을 선택하세요.</p>
 <div id="tg-re-results" aria-busy="false" hidden>
 <p id="tg-re-query" class="tg-re-notice"></p>
 <p id="tg-re-coverage"></p><p id="tg-re-receipt"></p>
 <div class="tg-re-filters">
 <label>불러온 행에서 단지명 찾기<input id="tg-re-name" type="search" maxlength="100" autocomplete="off"></label>
 <label>전용면적 일치(㎡, 선택)<input id="tg-re-area" type="text" inputmode="decimal" placeholder="예: 84.5"></label>
 <label>정렬<select id="tg-re-sort"><option value="date_desc">계약일 최신순</option><option value="amount_desc">금액 높은순</option><option value="amount_asc">금액 낮은순</option><option value="area_desc">면적 넓은순</option></select></label></div>
 <p id="tg-re-filter-note"></p><div id="tg-re-summary" class="tg-re-summary"></div>
 <div class="tg-re-table-wrap" tabindex="0" aria-label="아파트 매매 신고 자료 표. 가로로 이동할 수 있습니다."><table class="tg-re-table"><thead><tr><th scope="col">단지·법정동</th><th scope="col">전용면적</th><th scope="col">층</th><th scope="col">거래금액</th><th scope="col">계약일</th><th scope="col">해제 관련 표식</th></tr></thead><tbody id="tg-re-rows"></tbody></table></div>
 <button id="tg-re-next" type="button" hidden>다음 100건 추가</button>
 </div>
 <p>단지명·면적 필터는 이미 불러온 행 안에서만 적용됩니다. 결과에 없다고 해당 단지의 거래가 없다는 뜻은 아닙니다. 자료가 부족하면 <a href="https://rt.molit.go.kr/" target="_blank" rel="noopener">국토교통부 공식 공개시스템</a>도 확인하세요.</p>
</div>
