<?php
if(!defined('ABSPATH')){http_response_code(404);exit;}
$manifest=nalkkul_pk_manifest();$catalog=[];if(!is_wp_error($manifest))foreach($manifest['cities']as$city=>$info)$catalog[$city]=['districts'=>$info['districts']];
?>
<section id="nk-parking" aria-label="주차장 기록 검색과 요금 가정 계산" data-endpoint="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_parking_nonce')); ?>">
<style>
#nk-parking{max-width:100%;margin:1rem 0}#nk-parking *{box-sizing:border-box}#nk-parking form{margin:1.2rem 0}#nk-parking .pk-fields,#nk-parking nav{display:flex;flex-wrap:wrap;gap:.8rem;align-items:end}#nk-parking label{display:flex;flex-direction:column;gap:.3rem;font-weight:600}#nk-parking input,#nk-parking select,#nk-parking button{font:inherit;max-width:100%;padding:.6rem;border:1px solid #888;border-radius:5px;background:var(--base-3,#fff);color:var(--contrast,#222)}#nk-parking button{cursor:pointer}#nk-parking button:disabled{opacity:.65;cursor:not-allowed}#nk-parking :focus-visible{outline:3px solid #08719a;outline-offset:3px}#nk-parking [hidden]{display:none!important}#nk-parking article{border:1px solid #999;border-radius:6px;padding:1rem;margin:1rem 0;overflow-wrap:anywhere}#nk-parking [role=status]{min-height:1.6em}#nk-parking .pk-warning{padding:.8rem;border-left:4px solid #8b5a00;background:#fff7df;color:#4b3400}#nk-parking .pk-ack{display:block;font-weight:400;margin:1rem 0}#nk-parking .pk-ack input{width:auto}#nk-parking [data-calculator]{border-top:2px solid #888;padding-top:1rem}#nk-parking [data-calculation]{overflow-wrap:anywhere}@media(max-width:600px){#nk-parking .pk-fields label{width:100%}#nk-parking .pk-fields input,#nk-parking .pk-fields select{width:100%}}
</style>
<h2>공식 저장자료에서 주차장 찾기</h2>
<p>공공데이터포털 전국주차장정보표준데이터의 공개 다운로드 자료를 검색합니다. 실시간 API·빈자리·현재 영업 조회가 아닙니다. 주소의 시/도·시군구 명칭은 저장된 원자료 기준이며 개편 전 명칭이 섞일 수 있습니다.</p>
<form data-search novalidate><div class="pk-fields">
<label for="pk-city">시/도 (필수)<select id="pk-city" required><option value="">선택하세요</option><?php foreach($catalog as$city=>$info): ?><option value="<?php echo esc_attr($city); ?>"><?php echo esc_html($city); ?></option><?php endforeach; ?></select></label>
<label for="pk-district">시/군/구<select id="pk-district" disabled><option value="">전체</option></select></label>
<label for="pk-keyword">이름·주소 검색어 (선택)<input id="pk-keyword" type="search" maxlength="50"></label>
<button type="submit" disabled>저장자료 검색</button><button type="reset">검색 초기화</button></div></form>
<p data-search-status role="status" aria-live="polite">JavaScript를 사용할 수 없으면 공식 자료 페이지에서 확인하세요.</p><div data-results hidden></div>
<h2>단일 방문 요금 가정 계산</h2>
<p>직접 확인한 요금표 또는 가정으로 계산합니다. 실제 청구액을 확인하는 서비스가 아닙니다. 기본시간 이후 추가 단위는 올림하며 주차시간 0분은 이 모델에서 0원입니다. 무료시간·주차권·감면·일 최대요금·여러 날짜의 과금 규칙은 자동 반영하지 않습니다.</p>
<form data-calculator novalidate><div class="pk-fields">
<label for="pk-mode">요금 가정<select id="pk-mode" data-key="mode"><option value="metered">기본료 + 반복 추가요금</option><option value="flat">1회 고정요금 가정</option><option value="free">해당 방문 전체 무료 가정</option></select></label>
<label for="pk-bt">기본시간 (분, 0–1440)<input id="pk-bt" data-key="basicTime" type="text" inputmode="numeric"></label>
<label for="pk-bf">기본·고정요금 (원)<input id="pk-bf" data-key="basicFee" type="text" inputmode="numeric"></label>
<label for="pk-at">추가 단위시간 (분, 1–1440)<input id="pk-at" data-key="extraTime" type="text" inputmode="numeric"></label>
<label for="pk-af">단위 추가요금 (원)<input id="pk-af" data-key="extraFee" type="text" inputmode="numeric"></label>
<label for="pk-duration">주차시간 (분, 0–1440)<input id="pk-duration" data-key="duration" type="text" inputmode="numeric"></label>
<label for="pk-basis">요금표 출처 또는 가정 근거<input id="pk-basis" data-key="basis" type="text" maxlength="200"></label>
</div><label class="pk-ack" for="pk-confirmed"><input id="pk-confirmed" data-key="confirmed" type="checkbox">이 방문에 적용할 요금표·가정을 확인했고, 미지원 규칙을 포함하지 않는 단일 방문 계산임을 이해했습니다.</label>
<button type="submit" disabled>가정 계산</button><button type="button" data-example disabled>가상 예제 입력</button><button type="reset">계산 초기화</button><p role="status" aria-live="polite">입력을 채워 계산하세요. 버튼이 계속 비활성 상태이면 스크립트 실행을 확인하세요.</p></form>
<div data-calculation hidden></div>
<noscript><p class="pk-warning">JavaScript가 꺼져 있어 검색·계산을 실행할 수 없습니다. <a href="https://www.data.go.kr/data/15012896/standard.do">공식 주차장 자료</a>를 이용하세요.</p></noscript>
<p>출처: <a href="https://www.data.go.kr/data/15012896/standard.do">공공데이터포털 전국주차장정보표준데이터</a> (제공: 각 지방자치단체). <a href="https://www.data.go.kr/ugs/selectPortalPolicyView.do">공공데이터 이용정책</a>. 내려받은 시각과 각 기록의 데이터 기준일은 다르며 현장 상태를 보증하지 않습니다.</p>
<script type="application/json" data-cities><?php echo wp_json_encode($catalog,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE); ?></script>
</section>
