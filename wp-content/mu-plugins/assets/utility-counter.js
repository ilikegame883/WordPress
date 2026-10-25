(function () {
    'use strict';
    var textarea = document.getElementById('cc-text'); if (!textarea) return;
    function update() {
        var result = NalkkulValues.count(textarea.value);
        Object.entries({'chars':'chars','chars-ns':'charsNS','bytes':'bytes','words':'words','sentences':'sentences','paragraphs':'paragraphs','ms200':'ms200','ms400':'ms400'}).forEach(function (pair) {
            var value = result[pair[1]];
            document.getElementById('cc-' + pair[0]).textContent = value === null ? '계산 불가' : value.toLocaleString('ko-KR') + (pair[0].startsWith('ms') ? '매(단순)' : '');
        });
        document.getElementById('cc-status').textContent = result.bytes === null ? '이 브라우저에서 UTF-8 바이트 계산을 지원하지 않습니다.' : '코드포인트 수와 UTF-8 바이트입니다. 제출처의 글자 제한과 다를 수 있습니다.';
    }
    textarea.addEventListener('input', update); update();
})();
