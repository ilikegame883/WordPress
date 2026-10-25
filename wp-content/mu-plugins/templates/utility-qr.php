<?php if (!defined('ABSPATH')) { exit; } ?>
<div class="nalkkul-tool nk-safe-utility" id="nalkkul-qrcode-tool">
    <p id="tg-qr-disclosure"><strong>외부 전송 도구입니다.</strong> 생성 버튼을 누르면 입력 내용 전체가 HTTPS 요청 URL에 담겨 브라우저에서 <code>api.qrserver.com</code>(goQR.me / Foundata GmbH, 독일)으로 직접 전달됩니다. 제공자는 IP 등 접속 정보를 받을 수 있습니다. 비밀번호·인증 토큰·개인정보·비공개 주소는 입력하지 마세요. <a href="https://goqr.me/privacy-safety-security/" target="_blank" rel="noopener noreferrer">제공자의 처리 안내</a> · <a href="/개인정보처리방침/">사이트 개인정보처리방침</a></p>
    <div class="grid-2"><div class="tool-card">
        <div class="field-group"><label for="tg-qr-text">공개해도 되는 텍스트 또는 URL</label><input type="text" id="tg-qr-text" placeholder="https://example.com/" autocomplete="off" spellcheck="false" aria-describedby="tg-qr-disclosure tg-qr-limit"><p id="tg-qr-limit">이 도구의 입력 한도는 UTF-8 500바이트입니다. 앞뒤 공백도 그대로 담습니다.</p></div>
        <div class="field-group"><label for="tg-qr-size">PNG 크기</label><select id="tg-qr-size"><option value="128">128px</option><option value="256" selected>256px</option><option value="512">512px</option></select></div>
        <div class="field-group"><label for="tg-qr-fg">전경색</label><div class="inline-group"><input type="color" id="tg-qr-fg" value="#000000" aria-label="전경색 선택"><input type="text" id="tg-qr-fg-hex" value="#000000" aria-label="전경색 HEX" maxlength="7"></div></div>
        <div class="field-group"><label for="tg-qr-bg">배경색</label><div class="inline-group"><input type="color" id="tg-qr-bg" value="#FFFFFF" aria-label="배경색 선택"><input type="text" id="tg-qr-bg-hex" value="#FFFFFF" aria-label="배경색 HEX" maxlength="7"></div></div>
        <p>어두운 전경과 밝은 배경을 사용하세요. 색상·크기·문자량에 따라 스캔이 안 될 수 있습니다.</p>
        <label class="checkbox-label"><input type="checkbox" id="tg-qr-allow">입력 전체가 외부 제공자에게 전달되는 것을 확인했습니다.</label>
        <div class="btn-group"><button type="button" class="btn btn-primary" id="tg-qr-generate">외부 전송하여 QR 생성</button><button type="button" class="btn btn-secondary" id="tg-qr-download" disabled>PNG 다운로드</button><button type="button" class="btn btn-copy" id="tg-qr-copy" disabled>이미지 복사</button></div>
    </div><div class="tool-card"><h2>미리보기</h2><div class="qr-preview" id="tg-qr-preview" aria-busy="false"></div><canvas id="tg-qr-canvas" hidden></canvas></div></div>
    <p id="tg-qr-status" role="status" aria-live="polite">입력만으로는 전송하지 않습니다. 생성 버튼을 눌러 주세요.</p>
    <div class="tool-card" id="tg-qr-history-card"><h2>이전 버전의 탭 기록</h2><p id="tg-qr-history-note">이전 기록은 자동 삭제하지 않으며 새 기록은 저장하지 않습니다.</p><div id="tg-qr-history"></div><button type="button" class="btn btn-secondary" id="tg-qr-clear-history">이 탭의 이전 QR 기록 지우기</button><p>탭을 닫아도 브라우저 세션 복원으로 남을 수 있습니다. 이 버튼은 서버·제공자·브라우저 캐시나 다른 탭 기록을 지우지 않습니다.</p></div>
    <noscript>QR 생성에는 JavaScript와 외부 이미지 제공자의 정상 응답이 필요합니다. JavaScript가 꺼져 있으면 입력을 전송하지 않습니다.</noscript>
</div>
