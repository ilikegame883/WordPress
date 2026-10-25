(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var tool = document.getElementById('nalkkul-qrcode-tool');
        if (!tool) return;
        var $ = function (id) { return tool.querySelector('#tg-qr-' + id); };
        var preview = $('preview'), canvas = $('canvas'), status = $('status');
        var generation = 0, current = false, active = null, timer = null;
        function reset(message) {
            generation++; current = false; clearTimeout(timer);
            if (active) { active.onload = active.onerror = null; active.removeAttribute('src'); active = null; }
            canvas.width = canvas.height = 0; preview.replaceChildren();
            $('download').disabled = $('copy').disabled = true;
            preview.setAttribute('aria-busy', 'false'); status.textContent = message;
        }
        // Input never initiates a provider request; an in-flight request cannot be recalled.
        function invalidate() { reset('입력이 변경되었습니다. 외부 전송 안내를 확인하고 생성 버튼을 눌러 주세요.'); }
        ['text', 'size', 'fg-hex', 'bg-hex', 'allow'].forEach(function (id) { $(id).addEventListener('input', invalidate); $(id).addEventListener('change', invalidate); });
        ['fg', 'bg'].forEach(function (id) { $(id).addEventListener('input', function () { $(id + '-hex').value = this.value.toUpperCase(); invalidate(); }); });
        ['fg', 'bg'].forEach(function (id) { $(id + '-hex').addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(this.value)) $(id).value = this.value; }); });
        $('generate').addEventListener('click', function () {
            reset('');
            var text = $('text').value, size = $('size').value, fg = $('fg-hex').value, bg = $('bg-hex').value;
            if (!text.trim()) { status.textContent = '공개해도 되는 URL 또는 텍스트를 입력해 주세요.'; return; }
            try { encodeURIComponent(text); } catch (e) { status.textContent = '올바르지 않은 유니코드 문자가 있습니다. 입력을 다시 확인해 주세요.'; return; }
            if (typeof TextEncoder !== 'function') { status.textContent = '이 브라우저에서 UTF-8 입력 길이를 확인할 수 없어 전송하지 않았습니다.'; return; }
            if (new TextEncoder().encode(text).length > 500) { status.textContent = '이 도구는 UTF-8 500바이트 이하만 지원합니다. 더 짧게 입력해 주세요.'; return; }
            if (!/^(128|256|512)$/.test(size) || !/^#[0-9a-f]{6}$/i.test(fg) || !/^#[0-9a-f]{6}$/i.test(bg) || fg.toLowerCase() === bg.toLowerCase()) {
                status.textContent = '크기와 색상(#RRGGBB)을 확인해 주세요. 전경색과 배경색은 달라야 합니다.'; return;
            }
            if (!$('allow').checked) { status.textContent = '입력 내용의 외부 전송 안내를 확인하고 체크해 주세요.'; return; }
            var token = generation, image = new Image(); active = image;
            var url = new URL('https://api.qrserver.com/v1/create-qr-code/');
            Object.entries({size: size + 'x' + size, data: text, color: fg.slice(1), bgcolor: bg.slice(1), format: 'png', qzone: '4', 'charset-source': 'UTF-8', 'charset-target': 'UTF-8'}).forEach(function (entry) { url.searchParams.set(entry[0], entry[1]); });
            image.crossOrigin = 'anonymous'; image.referrerPolicy = 'no-referrer'; image.alt = '입력한 내용으로 생성한 QR 이미지';
            function failed() { if (token === generation) reset('이미지를 가져오거나 저장용으로 처리하지 못했습니다. 이전 결과는 사용할 수 없습니다.'); }
            image.onload = function () {
                if (token !== generation) return;
                try {
                    if (image.naturalWidth !== Number(size) || image.naturalHeight !== Number(size)) throw new Error('Unexpected image size');
                    canvas.width = canvas.height = Number(size);
                    var context = canvas.getContext('2d'); context.drawImage(image, 0, 0);
                    canvas.toDataURL('image/png'); // Verify CORS/readability before enabling download/copy.
                    clearTimeout(timer); active = null; current = true; preview.appendChild(image);
                    preview.setAttribute('aria-busy', 'false'); $('download').disabled = $('copy').disabled = false;
                    status.textContent = '생성했습니다. 다운로드한 이미지를 실제 기기에서 스캔해 내용과 주소를 확인하세요.';
                } catch (e) { failed(); }
            };
            image.onerror = failed; preview.setAttribute('aria-busy', 'true'); status.textContent = '입력 내용을 외부 제공자에 전송하여 생성 중입니다.';
            timer = setTimeout(failed, 15000); image.src = url.href;
        });
        $('download').addEventListener('click', function () {
            if (!current) return;
            try {
                var a = document.createElement('a'); a.download = 'qrcode.png'; a.href = canvas.toDataURL('image/png'); a.click();
                status.textContent = 'PNG 다운로드를 요청했습니다. 브라우저의 다운로드 목록을 확인하세요.';
            } catch (e) { reset('다운로드에 실패했습니다. 다시 생성해 주세요.'); }
        });
        $('copy').addEventListener('click', function () {
            if (!current) return;
            var token = generation;
            try {
                canvas.toBlob(async function (blob) {
                    if (token !== generation || !current) return;
                    try {
                        if (!blob || !window.ClipboardItem || !navigator.clipboard || !navigator.clipboard.write) throw new Error('Clipboard unavailable');
                        await navigator.clipboard.write([new ClipboardItem({'image/png': blob})]);
                        if (token === generation) status.textContent = '이미지를 복사했습니다.';
                    } catch (e) { if (token === generation) status.textContent = '이미지를 복사하지 못했습니다. PNG 다운로드를 이용해 주세요.'; }
                }, 'image/png');
            } catch (e) { status.textContent = '이미지를 복사하지 못했습니다. PNG 다운로드를 이용해 주세요.'; }
        });
        function legacyHistory() {
            var grid = $('history'); grid.replaceChildren();
            try {
                var raw = sessionStorage.getItem('tg_qr_history');
                if (raw === null) { $('history-note').textContent = '이 탭에 이전 QR 기록이 없습니다. 새 기록은 저장하지 않습니다.'; return; }
                var items = JSON.parse(raw);
                if (!Array.isArray(items) || items.length > 10 || items.some(function (x) { return !x || typeof x.text !== 'string' || x.text.length > 10000; })) throw new Error('Invalid history');
                $('history-note').textContent = '이전 버전의 탭 기록이 남아 있습니다. 텍스트만 표시하며 썸네일을 요청하지 않습니다. 새 기록은 저장하지 않습니다.';
                items.forEach(function (item) {
                    var button = document.createElement('button'); button.type = 'button'; button.className = 'btn btn-secondary'; button.textContent = item.text;
                    button.addEventListener('click', function () { $('text').value = item.text; $('allow').checked = false; invalidate(); });
                    grid.appendChild(button);
                });
            } catch (e) { $('history-note').textContent = '이전 기록을 읽지 못했습니다. 원본은 자동 삭제하거나 덮어쓰지 않았습니다.'; }
        }
        $('clear-history').addEventListener('click', function () {
            if (!window.confirm('이 탭의 이전 QR 기록(tg_qr_history)만 삭제할까요? 이미 전달된 요청과 서버 기록은 삭제되지 않습니다.')) return;
            try { sessionStorage.removeItem('tg_qr_history'); legacyHistory(); }
            catch (e) { $('history-note').textContent = '이전 기록을 지우지 못했습니다. 브라우저 저장소 설정을 확인해 주세요.'; }
        });
        reset('입력만으로는 전송하지 않습니다. 안내를 확인하고 생성 버튼을 눌러 주세요.'); legacyHistory();
    });
})();
