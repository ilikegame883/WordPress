<?php
if (!defined('ABSPATH')) { http_response_code(404); exit; }
?>
<section id="nk-ev" data-endpoint="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_ev_nonce')); ?>" aria-label="충전소 조회 도구">
<style>
#nk-ev{max-width:100%;margin:1.5rem 0;color:inherit}#nk-ev *{box-sizing:border-box}#nk-ev form,#nk-ev .ev-filters,#nk-ev .ev-pagination{display:flex;gap:1rem;flex-wrap:wrap;align-items:end;margin:1rem 0}#nk-ev label{display:flex;flex-direction:column;gap:.35rem;font-weight:600}#nk-ev select,#nk-ev input,#nk-ev button{font:inherit;padding:.6rem;max-width:100%;border:1px solid #888;border-radius:5px;background:var(--base-3,#fff);color:var(--contrast,#222)}#nk-ev button{cursor:pointer}#nk-ev button:disabled{cursor:not-allowed;opacity:.6}#nk-ev :focus-visible{outline:3px solid #08719a;outline-offset:3px}#nk-ev [hidden]{display:none!important}#nk-ev .ev-scroll{max-width:100%;overflow-x:auto;border:1px solid #aaa}#nk-ev table{border-collapse:collapse;min-width:850px;width:100%;font-size:.9rem}#nk-ev th,#nk-ev td{padding:.65rem;text-align:left;border-bottom:1px solid #aaa;vertical-align:top;overflow-wrap:anywhere}#nk-ev caption{text-align:left;padding:.6rem;font-weight:600}#nk-ev .ev-warning{border-left:4px solid #996000;padding:.75rem;background:#fff8e4;color:#4d3400}#nk-ev .ev-help{font-size:.9rem}#nk-ev [role=status]{min-height:1.6em}#nk-ev td p{margin:.3rem 0}#nk-ev .ev-pagination span{align-self:center}@media(max-width:600px){#nk-ev form label{width:100%}#nk-ev select,#nk-ev input{width:100%}}
</style>
<p>지역을 좁혀 충전소 위치·출력·운영기관과 API 보고 상태를 비교하세요. 현재 입차·충전 가능 여부를 보장하는 서비스는 아닙니다.</p>
<form novalidate>
<label for="nk-ev-region">시/도 (필수)<select id="nk-ev-region" required><option value="">선택하세요</option><?php foreach(nalkkul_ev_sido_codes() as $code=>$label): ?><option value="<?php echo esc_attr((string)$code); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
<label for="nk-ev-district">시/군/구<select id="nk-ev-district" disabled><option value="">시/도 전체</option></select></label>
<button type="submit" disabled>충전소 조회</button><button type="reset">초기화</button>
</form>
<p class="ev-help">한 번에 공급자 최대 100행을 조회합니다. 이름·주소·출력 필터는 <strong>현재 조회한 페이지 안에서만</strong> 적용됩니다. 지역 전체를 이름으로 검색하는 기능이나 거리순·빈자리 예약 기능은 없습니다.</p>
<p data-message role="status" aria-live="polite">지역을 선택한 뒤 조회하세요. JavaScript가 필요합니다.</p>
<noscript><p class="ev-warning">JavaScript가 꺼져 있어 도구를 실행할 수 없습니다. <a href="https://ev.or.kr/nportal/monitor/evMap.do">무공해차 통합누리집 공식 지도</a>를 이용하세요.</p></noscript>
<div data-result hidden aria-busy="false">
<p data-coverage></p><p data-freshness></p><p data-warning class="ev-warning" hidden></p>
<div class="ev-filters"><label for="nk-ev-keyword">이 페이지의 이름·주소 필터<input id="nk-ev-keyword" type="search" maxlength="50" placeholder="예: 주민센터"></label><label for="nk-ev-output">이 페이지의 출력 필터<select id="nk-ev-output"><option value="all">모든 출력</option><option value="fast">50 kW 이상</option><option value="slow">50 kW 미만</option><option value="unknown">출력 미확인</option></select></label></div>
<p data-count></p><div data-table></div>
<nav class="ev-pagination" aria-label="공급자 결과 페이지"><button type="button" data-previous disabled>이전 100행</button><span data-page></span><button type="button" data-next disabled>다음 100행</button></nav>
</div>
<p class="ev-help">출처: <a href="https://www.data.go.kr/data/15076352/openapi.do">한국환경공단 전기자동차 충전소 정보</a> (공공누리 제1유형, 출처표시). 상태는 공급자 보고값이며 수신 후 60초가 지나거나 API 연결 실패 시 현 상태 미확인으로 표시합니다. 상태변경 시각은 마지막 변경·통신 복구 시각으로, 수신 시각이나 지속 관측 시각과 다릅니다. 방문 전 <a href="https://ev.or.kr/nportal/monitor/evMap.do">공식 지도</a>와 운영기관에서 이용 제한·현장 상태·요금을 확인하세요.</p>
<script type="application/json" data-districts><?php echo wp_json_encode(nalkkul_ev_districts(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?></script>
</section>
