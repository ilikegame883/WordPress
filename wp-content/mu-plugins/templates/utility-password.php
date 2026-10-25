<?php if (!defined('ABSPATH')) { exit; } ?>
<div class="nalkkul-tool nk-safe-utility" id="nalkkul-password-tool">
    <p>브라우저의 <code>crypto.getRandomValues</code>로 생성합니다. 안전한 난수를 사용할 수 없으면 중단하며 해독 시간이나 계정 안전을 보장하지 않습니다.</p>
    <div class="tool-card">
        <div class="field-group"><label for="tg-pw-length">비밀번호 길이: <span id="tg-pw-len-val">16</span></label><input type="range" id="tg-pw-length" min="8" max="64" value="16"></div>
        <fieldset><legend>사용할 문자 집합 (최소 하나 선택)</legend>
            <label class="checkbox-label"><input type="checkbox" id="tg-pw-upper" checked>대문자 (ABC)</label>
            <label class="checkbox-label"><input type="checkbox" id="tg-pw-lower" checked>소문자 (abc)</label>
            <label class="checkbox-label"><input type="checkbox" id="tg-pw-digits" checked>숫자 (123)</label>
            <label class="checkbox-label"><input type="checkbox" id="tg-pw-special" checked>특수문자 (!@# 등)</label>
            <label class="checkbox-label"><input type="checkbox" id="tg-pw-exclude-similar">유사문자 제외 (0OoIl1)</label>
        </fieldset>
        <div class="field-group"><label for="tg-pw-count">생성 개수</label><select id="tg-pw-count"><option value="1">1개</option><option value="3">3개</option><option value="5" selected>5개</option><option value="10">10개</option></select></div>
        <button type="button" class="btn btn-primary" id="tg-pw-generate">비밀번호 생성</button>
        <p>선택한 집합에서 문자를 뽑습니다. 선택한 종류가 매번 하나씩 포함되는 방식은 아니므로 사용처의 필수 조건을 확인하세요.</p>
    </div>
    <p id="tg-pw-status" role="status" aria-live="polite">생성 버튼을 눌러 주세요. 자동 생성하거나 기록을 저장하지 않습니다.</p>
    <div id="tg-pw-results"></div>
    <p>이 도구의 생성 코드는 결과를 서버로 보내거나 브라우저 저장소에 보관하지 않습니다. 화면·클립보드·확장 프로그램·공용 기기에는 노출될 수 있습니다. 사이트의 일반 쿠키·방문 통계는 별개입니다.</p>
    <noscript>비밀번호 생성에는 JavaScript와 안전한 난수 기능이 필요합니다.</noscript>
</div>
