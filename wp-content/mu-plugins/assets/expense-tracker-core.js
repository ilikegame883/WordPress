/* Browser-local ledger validation and one-key persistence. No network or automatic migration. */
(function (root, factory) {
    'use strict';
    const api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.NalkkulLedger = api;
})(typeof globalThis === 'object' ? globalThis : this, function () {
    'use strict';
    const KEY = 'tg_expense_state_v2', LEGACY = ['tg_expense_data', 'tg_expense_budget', 'tg_expense_fixed'];
    const MAX_BYTES = 2 * 1024 * 1024, MAX_AMOUNT = 1000000000000;
    const own = (o, k) => Object.prototype.hasOwnProperty.call(o, k);
    const record = v => v !== null && typeof v === 'object' && !Array.isArray(v) && Object.getPrototypeOf(v) === Object.prototype;
    const fail = message => { throw Error(message); };
    const clone = v => JSON.parse(JSON.stringify(v));
    function month(v) { return typeof v === 'string' && /^(?!0000)\d{4}-(0[1-9]|1[0-2])$/.test(v); }
    function days(y, m) { return [31, y % 4 === 0 && (y % 100 !== 0 || y % 400 === 0) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1]; }
    function date(v) { if (typeof v !== 'string' || !/^(?!0000)\d{4}-(0[1-9]|1[0-2])-\d{2}$/.test(v)) return false; const [y, m, d] = v.split('-').map(Number); return d >= 1 && d <= days(y, m); }
    function money(v, zero = false) { return Number.isSafeInteger(v) && v >= (zero ? 0 : 1) && v <= MAX_AMOUNT; }
    function amount(v, zero = false) {
        if (typeof v !== 'string' || !/^(?:0|[1-9]\d*|[1-9]\d{0,2}(?:,\d{3})+)$/.test(v.trim())) fail('금액은 원 단위 정수로 입력하세요. 음수·소수·지수·단위 문자는 지원하지 않습니다.');
        const n = Number(v.trim().replace(/,/g, ''));
        if (!money(n, zero)) fail((zero ? '0' : '1') + '원부터 1조 원까지 입력하세요.');
        return n;
    }
    function text(v, max, empty = true) { return typeof v === 'string' && v.length <= max && (empty || v.trim().length > 0); }
    function id(v) { return typeof v === 'string' && /^[A-Za-z0-9_-]{1,100}$/.test(v); }
    function validate(s) {
        if (!record(s) || !record(s.data) || !record(s.budget) || !Array.isArray(s.fixed)) fail('가계부 자료 구조가 올바르지 않습니다. 원본을 덮어쓰지 않았습니다.');
        let count = 0, total = 0; const ids = new Set();
        for (const [m, rows] of Object.entries(s.data)) {
            if (!month(m) || !Array.isArray(rows)) fail('거래 월 형식이 올바르지 않습니다.');
            for (const t of rows) {
                if (!record(t) || !id(t.id) || ids.has(t.id) || !date(t.date) || t.date.slice(0, 7) !== m || !['income', 'expense'].includes(t.type) || !money(t.amount) || !text(t.category, 100, false) || !text(t.memo, 2000) || (own(t, 'fixedRef') && !id(t.fixedRef))) fail('거래의 날짜·금액·분류·메모·고유번호를 확인하세요. 중복 번호는 허용하지 않습니다.');
                ids.add(t.id); count++; total += t.amount;
                if (count > 20000 || !Number.isSafeInteger(total)) fail('거래 수 또는 합계가 지원 범위를 초과합니다. 원본은 유지됩니다.');
            }
        }
        for (const [m, v] of Object.entries(s.budget)) if ((m !== 'default' && !month(m)) || !money(v, true)) fail('예산 월·금액이 올바르지 않습니다.');
        if (s.fixed.length > 2000) fail('고정 지출은 최대 2,000건까지 지원합니다.');
        const fixedIds = new Set();
        for (const f of s.fixed) {
            if (!record(f) || !money(f.amount) || !text(f.category, 100, false) || !text(f.memo, 2000) || (own(f, 'id') && (!id(f.id) || fixedIds.has(f.id)))) fail('고정 지출 형식이 올바르지 않습니다.');
            if (f.id) fixedIds.add(f.id);
        }
        return clone(s);
    }
    function parseJSON(raw) { try { return JSON.parse(raw); } catch (_) { fail('저장 자료를 읽지 못했습니다. 빈 자료로 대체하거나 자동 덮어쓰지 않습니다. 원본 구조 파일을 보관하세요.'); } }
    function createStore(storage) {
        let state, fingerprint;
        function raws() { return [KEY, ...LEGACY].map(k => storage.getItem(k)); }
        function read() {
            const raw = raws(); let s;
            if (raw[0] !== null) {
                const e = parseJSON(raw[0]);
                if (!record(e) || e.schema !== 2 || !id(e.revision)) fail('지원하지 않는 저장 버전입니다. 원본은 유지됩니다.');
                s = e.state;
            } else s = {data: raw[1] === null ? {} : parseJSON(raw[1]), budget: raw[2] === null ? {} : parseJSON(raw[2]), fixed: raw[3] === null ? [] : parseJSON(raw[3])};
            state = validate(s); fingerprint = JSON.stringify(raw); return clone(state);
        }
        function commit(s, revision) {
            if (!state) fail('먼저 기존 자료를 정상적으로 읽어야 저장할 수 있습니다.');
            const next = validate(s);
            if (JSON.stringify(raws()) !== fingerprint) fail('다른 탭에서 자료가 변경됐습니다. 현재 입력을 보관하고 저장 자료 다시 읽기를 누르세요.');
            if (!id(revision)) fail('저장 번호를 생성하지 못했습니다.');
            const serialized = JSON.stringify({schema: 2, revision, state: next});
            if (new TextEncoder().encode(serialized).length > MAX_BYTES || new TextEncoder().encode(backup(next, new Date().toISOString())).length > MAX_BYTES) fail('저장·복원 자료가 2MiB 한도를 넘었습니다. 기존 자료는 유지됩니다.');
            storage.setItem(KEY, serialized); // One write: no partially replaced data/budget/fixed groups.
            state = next; fingerprint = JSON.stringify(raws()); return clone(state);
        }
        return {read, snapshot: () => clone(state || fail('자료를 먼저 읽어주세요.')), commit,
            raw: () => Object.fromEntries([KEY, ...LEGACY].map(k => [k, storage.getItem(k)])),
            removeLegacy: () => { LEGACY.forEach(k => storage.removeItem(k)); fingerprint = JSON.stringify(raws()); }};
    }
    function backup(s, createdAt) {
        const serialized = JSON.stringify({format: 'nalkkul-expense-backup', version: 1, createdAt, state: validate(s)});
        if (new TextEncoder().encode(serialized).length > MAX_BYTES) fail('JSON 복원 한도 2MiB를 넘습니다. 원본 구조 파일을 보관하고 별도 점검하세요. 기존 자료는 유지됩니다.');
        return serialized;
    }
    function parseBackup(raw) {
        if (typeof raw !== 'string' || new TextEncoder().encode(raw).length > MAX_BYTES) fail('JSON 파일은 최대 2MiB입니다.');
        const b = parseJSON(raw.replace(/^\uFEFF/, ''));
        if (!record(b) || b.format !== 'nalkkul-expense-backup' || b.version !== 1 || typeof b.createdAt !== 'string' || !Number.isFinite(Date.parse(b.createdAt))) fail('이 도구의 지원되는 JSON 백업 파일이 아닙니다. CSV·원본 구조 파일은 복원 파일이 아닙니다.');
        return validate(b.state);
    }
    function csvCell(v) {
        let s = String(v);
        if (/^[\s\uFEFF]*[=+\-@＝＋－＠]/u.test(s) || /^[\t\r\n]/.test(s)) s = "'" + s;
        return '"' + s.replace(/"/g, '""') + '"';
    }
    function csv(s) { const v = validate(s), rows = [['날짜','유형','카테고리','금액','메모']]; for (const m of Object.keys(v.data).sort()) for (const t of v.data[m]) rows.push([t.date, t.type === 'income' ? '수입' : '지출', t.category, t.amount, t.memo]); return '\uFEFF' + rows.map(r => r.map(csvCell).join(',')).join('\r\n') + '\r\n'; }
    function escape(v) { return String(v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
    return {KEY, LEGACY, MAX_BYTES, MAX_AMOUNT, validate, amount, date, month, days, createStore, backup, parseBackup, csv, csvCell, escape};
});
