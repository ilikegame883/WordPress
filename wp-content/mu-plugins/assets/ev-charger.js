(function () {
    'use strict';
    const app = document.getElementById('nk-ev');
    if (!app) return;
    const form = app.querySelector('form'), region = app.querySelector('#nk-ev-region'), district = app.querySelector('#nk-ev-district');
    const message = app.querySelector('[data-message]'), result = app.querySelector('[data-result]'), submit = form.querySelector('[type=submit]');
    const keyword = app.querySelector('#nk-ev-keyword'), output = app.querySelector('#nk-ev-output');
    const previous = app.querySelector('[data-previous]'), next = app.querySelector('[data-next]');
    const districts = JSON.parse(app.querySelector('[data-districts]').textContent);
    let data = null, sequence = 0, controller = null, received = 0, pending = false;
    function text(selector, value) { app.querySelector(selector).textContent = value; }
    function clear() {
        sequence++; if (controller) controller.abort(); controller = null; pending = false; data = null;
        result.hidden = true; result.setAttribute('aria-busy', 'false'); submit.disabled = false; previous.disabled = next.disabled = true;
        app.querySelector('[data-table]').replaceChildren();
        text('[data-message]', '지역 조건이 바뀌었습니다. 조회 버튼을 눌러주세요.');
    }
    region.addEventListener('change', function () {
        clear(); district.replaceChildren(new Option('시/도 전체', ''));
        for (const [code, label] of Object.entries(districts[region.value] || {})) district.add(new Option(label, code));
        district.disabled = !region.value;
    });
    district.addEventListener('change', clear);
    form.addEventListener('reset', function () {
        clear(); district.replaceChildren(new Option('시/도 전체', '')); district.disabled = true;
        keyword.value = ''; output.value = 'all'; text('[data-message]', '지역을 선택한 뒤 조회하세요.');
    });
    form.addEventListener('submit', function (event) { event.preventDefault(); load(1); });
    previous.addEventListener('click', () => { if (data) load(data.query.page - 1); });
    next.addEventListener('click', () => { if (data) load(data.query.page + 1); });
    keyword.addEventListener('input', render); output.addEventListener('change', render);
    async function load(page) {
        if (!region.value) { clear(); text('[data-message]', '시/도를 선택하세요.'); region.focus(); return; }
        const query = {region: region.value, district: district.value, page};
        clear(); const ticket = sequence; controller = new AbortController(); pending = true; submit.disabled = true;
        text('[data-message]', '충전소 정보를 조회하고 있습니다.'); result.setAttribute('aria-busy', 'true');
        const body = new FormData();
        body.append('action', 'nalkkul_ev_search'); body.append('nonce', app.dataset.nonce);
        body.append('region', query.region); body.append('district', query.district); body.append('page', String(page));
        try {
            const response = await fetch(app.dataset.endpoint, {method: 'POST', body, signal: controller.signal, credentials: 'same-origin', cache: 'no-store'});
            if (!response.ok) throw new Error('조회 요청을 확인하지 못했습니다. 페이지를 새로고침한 뒤 다시 시도하세요.');
            const json = await response.json();
            if (ticket !== sequence) return;
            if (!json.success) throw new Error(json.data && typeof json.data.message === 'string' ? json.data.message : '조회에 실패했습니다.');
            const value = json.data;
            if (!value || value.schema !== 2 || !value.query || value.query.region !== query.region || value.query.district !== query.district || value.query.page !== page || !Array.isArray(value.items)) throw new Error('조건과 일치하는 응답을 확인하지 못했습니다.');
            data = value; received = performance.now(); result.hidden = false;
            text('[data-message]', '조회가 완료되었습니다. 필터와 페이지 범위를 확인하세요.');
        } catch (error) {
            if (ticket !== sequence) return;
            text('[data-message]', error.name === 'AbortError' ? '요청을 취소했습니다.' : (error.message || '네트워크 오류가 발생했습니다.'));
        } finally {
            if (ticket === sequence) { pending = false; submit.disabled = false; result.setAttribute('aria-busy', 'false'); render(); }
        }
    }
    function element(tag, value) { const node = document.createElement(tag); if (value !== undefined) node.textContent = String(value); return node; }
    function render() {
        if (!data || pending) return;
        const age = data.age_seconds + (performance.now() - received) / 1000;
        const stale = data.stale || age > 60;
        const q = data.query, regionName = region.options[region.selectedIndex].text;
        const districtName = q.district ? district.options[district.selectedIndex].text : '시/도 전체';
        text('[data-coverage]', `${regionName} · ${districtName} | 공급자 전체 ${data.total.toLocaleString()}행 중 ${data.raw_count ? data.offset + 1 : 0}–${data.offset + data.raw_count}행 수신 (페이지 ${q.page}, 최대 100행). 전체 건수에는 삭제·제외 행이 포함될 수 있습니다.`);
        text('[data-freshness]', `API 수신: ${data.received_kst} KST · ${stale ? '저장자료 / 현 상태 미확인' : '수신 후 60초 이내 / 공급자 보고 상태'}`);
        const warnings = [];
        if (stale) warnings.push(data.api_failed ? '현재 API 조회에 실패하여 같은 조건의 마지막 성공 자료를 표시합니다. 현재 충전 가능 여부가 아닙니다.' : '수신 후 60초가 지나 현 상태를 미확인으로 표시합니다. 필요할 때 다시 조회하세요.');
        if (data.deleted_count || data.invalid_count || data.duplicate_count) warnings.push(`이 페이지에서 삭제 ${data.deleted_count}행, 필수정보·지역 불일치 ${data.invalid_count}행, 중복 ${data.duplicate_count}행을 제외했습니다.`);
        if (data.raw_count < Math.min(100, data.total - data.offset)) warnings.push('공급자 응답이 요청 페이지보다 짧습니다. 지역 전체를 수집한 결과가 아닙니다.');
        text('[data-warning]', warnings.join(' ')); app.querySelector('[data-warning]').hidden = !warnings.length;
        const term = keyword.value.trim().toLocaleLowerCase();
        const items = data.items.filter(item => (!term || (item.name + ' ' + item.address).toLocaleLowerCase().includes(term)) && (output.value === 'all' || item.speed === output.value));
        text('[data-count]', `이 페이지의 검증된 ${data.items.length}기 중 필터 결과: 충전소 ${new Set(items.map(item => item.station_key)).size}곳 · 충전기 ${items.length}기. 다른 페이지의 검색 결과를 포함하지 않습니다.`);
        const box = app.querySelector('[data-table]'); box.replaceChildren();
        if (!items.length) {
            box.append(element('p', data.raw_count === 0 ? (stale ? '저장자료에 행이 없습니다. 현재 조회 결과가 비어 있다는 뜻은 아닙니다.' : '선택 조건으로 공급자가 반환한 행이 없습니다.') : '이 페이지에서 조건에 맞는 검증된 충전기를 찾지 못했습니다. 다른 페이지도 확인하세요.'));
        } else {
            const scroll = element('div'); scroll.className = 'ev-scroll'; scroll.tabIndex = 0; scroll.setAttribute('role', 'region'); scroll.setAttribute('aria-label', '충전기 정보 표: 가로로 스크롤할 수 있습니다');
            const table = element('table'); table.append(element('caption', `공급자 ${q.page}페이지 충전기 정보`));
            const head = element('thead'), heading = element('tr');
            for (const label of ['충전소 / 충전기 ID', '위치', '종류 / 출력', '보고 상태 / 변경 시각 (KST)', '이용 제한', '운영 정보 / 주의사항']) { const th = element('th', label); th.scope = 'col'; heading.append(th); }
            head.append(heading); table.append(head); const tbody = element('tbody');
            for (const item of items) {
                const row = element('tr');
                const cell = (...lines) => { const td = element('td'); for (const line of lines) td.append(element('p', line)); row.append(td); };
                cell(item.name, `충전소 ${item.station_id} / 충전기 ${item.charger_id}`);
                cell(item.address, item.detail || '상세 위치 미확인');
                cell(item.type, item.output === null ? '출력 미확인' : item.output + ' kW');
                cell(stale ? '현 상태 미확인' : item.status_label, `상태변경: ${item.changed_kst}`);
                cell(item.limit === 'Y' ? '이용 제한 있음' : item.limit === 'N' ? '제한 없음 보고' : '제한 여부 미확인', item.limit_detail || '세부 조건은 현장 확인');
                cell(item.operator || '운영기관 미확인', item.hours || '이용시간 미확인', item.parking_free === 'Y' ? '주차료 무료 보고' : item.parking_free === 'N' ? '주차료 유료 보고' : '주차료 미확인', item.note || '현장 안내를 확인하세요.');
                tbody.append(row);
            }
            table.append(tbody); scroll.append(table); box.append(scroll);
        }
        previous.disabled = q.page <= 1; next.disabled = !data.has_next;
        text('[data-page]', `${q.page} / ${Math.max(1, Math.ceil(data.total / 100))}페이지`);
    }
    // No network polling, storage, or ad refresh. Expired screen status becomes unknown.
    setInterval(function () { if (data && !pending && !data.stale && data.age_seconds + (performance.now() - received) / 1000 > 60) { data.stale = true; render(); } }, 5000);
    submit.disabled = false; text('[data-message]', '지역을 선택한 뒤 조회하세요.');
})();
