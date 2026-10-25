(function () {
    'use strict';
    var tool = document.getElementById('tg-unit-converter'); if (!tool) return;
    var core = NalkkulValues, current = 'length', input = document.getElementById('uc-value'), from = document.getElementById('uc-from'), to = document.getElementById('uc-to'), result = document.getElementById('uc-result'), status = document.getElementById('uc-status');
    function clear(message) { result.style.display = 'none'; document.getElementById('uc-result-value').textContent = ''; document.getElementById('uc-all-results').replaceChildren(); status.textContent = message; }
    function populate() {
        from.replaceChildren(); to.replaceChildren();
        Object.entries(core.units[current]).forEach(function (entry) { from.add(new Option(entry[1][0],entry[0])); to.add(new Option(entry[1][0],entry[0])); });
        to.selectedIndex = 1;
    }
    [input,from,to].forEach(function (field) { ['input','change'].forEach(function (event) { field.addEventListener(event, function () { clear('입력이나 단위가 변경되었습니다. 다시 변환해 주세요.'); }); }); });
    tool.querySelectorAll('#uc-tabs .tg-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            tool.querySelectorAll('#uc-tabs .tg-tab').forEach(function (x) { x.classList.remove('active'); x.setAttribute('aria-pressed','false'); });
            this.classList.add('active'); this.setAttribute('aria-pressed','true'); current = this.dataset.cat; populate(); clear('종류를 변경했습니다. 단위와 값을 확인하고 변환해 주세요.');
        });
    });
    window.swapUnits = function () { var old = from.value; from.value = to.value; to.value = old; clear('단위를 교체했습니다. 다시 변환해 주세요.'); };
    window.convertUnit = function () {
        clear('');
        try {
            var value = core.number(input.value), calculated = core.convert(value,from.value,to.value,current);
            var rows = Object.entries(core.units[current]).map(function (entry) { return [entry[1][0],core.format(core.convert(value,from.value,entry[0],current))]; });
            document.getElementById('uc-from-label').textContent = input.value + ' ' + core.units[current][from.value][0];
            document.getElementById('uc-result-value').textContent = core.format(calculated);
            document.getElementById('uc-to-label').textContent = core.units[current][to.value][0];
            rows.forEach(function (row) { var tr = document.createElement('tr'); row.forEach(function (text) { var td = document.createElement('td'); td.textContent = text; tr.appendChild(td); }); document.getElementById('uc-all-results').appendChild(tr); });
            result.style.display = 'block'; status.textContent = '변환했습니다. 결과는 최대 유효숫자10자리의 근삿값입니다.';
        } catch (e) { clear(e.message); }
    };
    input.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); window.convertUnit(); } });
    populate(); clear('값과 단위를 선택하고 변환하기를 눌러 주세요.');
})();
