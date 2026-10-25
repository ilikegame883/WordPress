(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var tool = document.getElementById('nalkkul-password-tool');
        if (!tool) return;
        var $ = function (id) { return tool.querySelector('#tg-pw-' + id); };
        var results = $('results'), status = $('status'), version = 0;
        var sets = {upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', lower: 'abcdefghijklmnopqrstuvwxyz', digits: '0123456789', special: '!@#$%^&*()_+-=[]{}|;:,.<>?'};
        function clear(message) {
            version++; results.replaceChildren(); status.textContent = message;
        }
        tool.querySelectorAll('input,select').forEach(function (input) {
            input.addEventListener('input', function () {
                $('len-val').textContent = $('length').value;
                clear('설정이 변경되었습니다. 생성 버튼을 눌러 주세요.');
            });
            input.addEventListener('change', function () { clear('설정이 변경되었습니다. 생성 버튼을 눌러 주세요.'); });
        });
        $('generate').addEventListener('click', function () {
            clear('');
            var length = Number($('length').value), count = Number($('count').value), charset = '';
            Object.keys(sets).forEach(function (key) { if ($(key).checked) charset += sets[key]; });
            if ($('exclude-similar').checked) charset = charset.replace(/[0OoIl1]/g, '');
            if (!charset) { status.textContent = '문자 종류를 하나 이상 선택해 주세요. 결과를 생성하지 않았습니다.'; return; }
            if (!Number.isInteger(length) || length < 8 || length > 64 || [1, 3, 5, 10].indexOf(count) < 0) {
                status.textContent = '길이(8~64)와 생성 개수 설정을 확인해 주세요.'; return;
            }
            if (!window.crypto || typeof window.crypto.getRandomValues !== 'function') {
                status.textContent = '이 브라우저에서 안전한 난수를 사용할 수 없어 생성하지 않았습니다.'; return;
            }
            try {
                // Discard the remainder instead of mapping every byte with biased modulo.
                var limit = 256 - (256 % charset.length), passwords = [];
                for (var c = 0; c < count; c++) {
                    var password = '', rounds = 0;
                    while (password.length < length) {
                        if (++rounds > 128) throw new Error('Random source did not produce usable bytes');
                        var bytes = new Uint8Array(128);
                        window.crypto.getRandomValues(bytes);
                        for (var i = 0; i < bytes.length && password.length < length; i++) {
                            if (bytes[i] < limit) password += charset[bytes[i] % charset.length];
                        }
                    }
                    passwords.push(password);
                }
                passwords.forEach(function (password) {
                    var card = document.createElement('div'), text = document.createElement('span'), button = document.createElement('button');
                    card.className = 'result-box'; text.className = 'pw-text'; text.textContent = password;
                    button.type = 'button'; button.className = 'btn btn-copy'; button.textContent = '복사';
                    button.addEventListener('click', async function () {
                        var copiedVersion = version;
                        try {
                            if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') throw new Error('Clipboard unavailable');
                            await navigator.clipboard.writeText(password);
                            if (version === copiedVersion) status.textContent = '복사했습니다. 공용 기기와 클립보드 기록에 주의하세요.';
                        } catch (e) {
                            if (version === copiedVersion) status.textContent = '복사하지 못했습니다. 결과를 직접 선택해 복사해 주세요.';
                        }
                    });
                    card.append(text, button); results.appendChild(card);
                });
                status.textContent = count + '개를 생성했습니다. 선택한 문자 집합에서 뽑으며 종류별 필수 포함은 보장하지 않습니다.';
            } catch (e) {
                clear('안전한 난수 생성에 실패해 결과를 표시하지 않았습니다. 다른 난수 방식으로 대체하지 않습니다.');
            }
        });
        // No automatic generation, storage, upload or strength/cracking-time promise.
    });
})();
