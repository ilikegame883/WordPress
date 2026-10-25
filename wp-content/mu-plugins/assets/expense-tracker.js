/* ============================================
   EXPENSE TRACKER — JavaScript
   ============================================ */
(function(){
'use strict';

const core = window.NalkkulLedger;
let store, pendingImport = null, blocked = false, writing = false;
const esc = core.escape;
const status = message => { document.getElementById('tgEtStatus').textContent = message; };
const revision = () => crypto.randomUUID();

const INCOME_CATS = [
    {name:'급여',     emoji:'💼'},
    {name:'부업',     emoji:'💻'},
    {name:'이자/배당', emoji:'🏦'},
    {name:'용돈',     emoji:'🎁'},
    {name:'기타수입',  emoji:'💵'}
];

const EXPENSE_CATS = [
    {name:'식비',     emoji:'🍚', color:'#ef4444'},
    {name:'교통비',   emoji:'🚌', color:'#f59e0b'},
    {name:'주거비',   emoji:'🏠', color:'#8b5cf6'},
    {name:'통신비',   emoji:'📱', color:'#06b6d4'},
    {name:'의류/미용', emoji:'👗', color:'#ec4899'},
    {name:'의료',     emoji:'🏥', color:'#14b8a6'},
    {name:'교육',     emoji:'📚', color:'#6366f1'},
    {name:'문화/여가', emoji:'🎬', color:'#f97316'},
    {name:'경조사',   emoji:'💐', color:'#a855f7'},
    {name:'보험',     emoji:'🛡️', color:'#64748b'},
    {name:'저축/투자', emoji:'💎', color:'#22c55e'},
    {name:'기타지출',  emoji:'📦', color:'#94a3b8'}
];

const ALL_CATS = [...INCOME_CATS.map(c=>({...c, type:'income', color:'#3b82f6'})), ...EXPENSE_CATS.map(c=>({...c, type:'expense'}))];

function getCatInfo(name) {
    return ALL_CATS.find(c => c.name === name) || {name, emoji:'📌', color:'#94a3b8', type:'expense'};
}

/* --- State --- */
let currentMonth = '';    // "2026-04"
let currentType = 'expense';

/* --- Helpers --- */
function uuid() {
    return crypto.randomUUID();
}

function today() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
}

function getMonthKey(date) {
    if (!date) return '';
    return date.substring(0, 7);
}

function fmt(n) {
    return Number(n).toLocaleString('ko-KR');
}

function fmtShort(n) {
    return fmt(n); // Exact won, not rounded ten-thousands.
}

function parseAmount(str) {
    return core.amount(str);
}

function prevMonth(key) {
    const [y, m] = key.split('-').map(Number);
    const nm = m - 1;
    if (nm < 1) return String(y-1).padStart(4, '0') + '-12';
    return String(y).padStart(4, '0') + '-' + String(nm).padStart(2, '0');
}

function nextMonth(key) {
    const [y, m] = key.split('-').map(Number);
    const nm = m + 1;
    if (nm > 12) return String(y+1).padStart(4, '0') + '-01';
    return String(y).padStart(4, '0') + '-' + String(nm).padStart(2, '0');
}

function daysInMonth(key) {
    const [y, m] = key.split('-').map(Number);
    return core.days(y, m);
}

function monthLabel(key) {
    const [y, m] = key.split('-').map(Number);
    return y + '년 ' + m + '월';
}

function shortMonthLabel(key) {
    const [, m] = key.split('-').map(Number);
    return m + '월';
}

/* --- Storage --- */
function loadData() { return store.snapshot().data; }
function loadBudget() { return store.snapshot().budget; }
function loadFixed() { return store.snapshot().fixed; }
function savePart(part, value) {
    const state = store.snapshot(); state[part] = value; store.commit(state, revision());
    if (pendingImport) cancelImport(); // An earlier preview/backup acknowledgement is no longer current.
}
function saveData(value) { savePart('data', value); }
function saveBudget(value) { savePart('budget', value); }
function saveFixed(value) { savePart('fixed', value); }
function displayBlocked(message) {
    blocked = true; status(message);
    document.querySelectorAll('.tg-et-panel').forEach(e => e.style.display = 'none');
}
function reloadStored() {
    try {
        store.read(); blocked = false; pendingImport = null;
        document.getElementById('tgEtImportPreview').textContent = '';
        document.getElementById('tgEtRestore').disabled = true;
        document.querySelectorAll('.tg-et-panel').forEach(e => e.style.display = '');
        render(); document.getElementById('tgExpenseTracker').setAttribute('data-ready', 'true');
        status('저장 자료를 읽었습니다. 이 브라우저 프로필에만 보관되며 계정·다른 기기와 동기화되지 않습니다.');
    } catch (_) { displayBlocked('저장 자료를 읽지 못했습니다. 자료 손상 또는 브라우저 저장 제한일 수 있습니다. 자동 초기화하지 않았습니다. 원본 구조 파일을 보관하세요.'); }
}
async function write(action) {
    if (blocked || writing) { status('저장이 중단됐습니다. 원본을 보관한 뒤 저장 자료 다시 읽기를 이용하세요.'); return; }
    if (!navigator.locks || !navigator.locks.request) { status('이 브라우저는 동시 저장 보호를 지원하지 않아 변경을 저장하지 않습니다. 최신 브라우저에서 JSON을 복원하거나 현재 자료를 내보내세요.'); return; }
    writing = true;
    try {
        await navigator.locks.request('nalkkul-ledger-write-v2', () => { action(); });
    } catch (e) {
        status(e.name === 'QuotaExceededError' || e.name === 'SecurityError'
            ? '저장 공간 부족 또는 브라우저 저장 제한으로 저장하지 못했습니다. 기존 기록과 입력은 지우지 않았습니다. JSON을 내보낸 뒤 저장 설정을 확인하세요.'
            : (e.message || '저장하지 못했습니다. 기존 자료를 보관하세요.'));
    } finally { writing = false; }
}

function getMonthTx(key) {
    const data = loadData();
    return data[key] || [];
}

function sumByType(txs, type) {
    return txs.filter(t => t.type === type).reduce((s, t) => s + t.amount, 0);
}

/* ============================================
 *  INIT
 * ============================================ */
function init() {
    currentMonth = getMonthKey(today());
    document.getElementById('tgEtDate').value = today();
    updateCategorySelect();
    try { store = core.createStore(window.localStorage); reloadStored(); }
    catch (_) { displayBlocked('브라우저 저장 공간에 접근할 수 없습니다. 입력은 저장되지 않습니다. 저장 허용 설정을 확인하세요.'); }
    document.getElementById('tgEtImportFile').addEventListener('change', previewImport);
    document.getElementById('tgEtImportAck').addEventListener('change', () => {
        document.getElementById('tgEtRestore').disabled = !pendingImport || !document.getElementById('tgEtImportAck').checked;
    });
    window.addEventListener('storage', e => {
        if ([core.KEY, ...core.LEGACY, null].includes(e.key)) displayBlocked('다른 탭에서 저장 자료가 변경됐습니다. 열린 구버전 탭을 닫고 현재 입력을 보관한 뒤 저장 자료 다시 읽기를 누르세요.');
    });
    if (!navigator.locks || !navigator.locks.request) status('동시 저장 보호 미지원: 읽기·내보내기만 가능합니다. 최신 브라우저를 사용하세요.');

    // Preserve invalid input for explicit validation; never turn negatives/decimals into other amounts.

}

/* ============================================
 *  RENDER
 * ============================================ */
function render() {
    document.getElementById('tgEtMonthLabel').textContent = monthLabel(currentMonth);
    renderTxList();
    renderBudgetWarn();
    renderBudgetDisplay();
    renderFixedList();
    renderSummary();
    renderDonut();
    renderDailyBars();
    renderComparison();
    renderSixMonth();
    renderCatMonthTable();
    renderAnnual();
}

/* --- Category Select --- */
function updateCategorySelect() {
    const sel = document.getElementById('tgEtCategory');
    sel.innerHTML = '';
    const cats = currentType === 'income' ? INCOME_CATS : EXPENSE_CATS;
    cats.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.name;
        opt.textContent = c.emoji + ' ' + c.name;
        sel.appendChild(opt);
    });
}

/* --- Type Toggle --- */
function setType(type) {
    currentType = type;
    const btns = document.querySelectorAll('#tgEtTypeToggle .tg-et-type-btn');
    btns.forEach(b => {
        b.className = 'tg-et-type-btn';
        if (b.dataset.type === type) {
            b.classList.add(type === 'income' ? 'active-income' : 'active-expense');
        }
    });
    updateCategorySelect();
}

/* --- Add Transaction --- */
function addTransaction() {
    const dateVal = document.getElementById('tgEtDate').value;
    const amount = parseAmount(document.getElementById('tgEtAmount').value);
    const category = document.getElementById('tgEtCategory').value;
    const memo = document.getElementById('tgEtMemo').value.trim();

    if (!core.date(dateVal)) throw Error('올바른 날짜를 선택하세요.');
    if (memo.length > 2000) throw Error('메모는 최대 2,000자입니다.');
    if (!amount || amount <= 0) { alert('금액을 입력해주세요.'); return; }

    const tx = { id: uuid(), date: dateVal, type: currentType, amount, category, memo };
    const key = getMonthKey(dateVal);
    const data = loadData();
    if (!data[key]) data[key] = [];
    data[key].push(tx);
    // Sort by date descending
    data[key].sort((a, b) => b.date.localeCompare(a.date));
    saveData(data);
    currentMonth = key;
    status('거래 1건을 이 브라우저에 저장했습니다.');

    // Reset form
    document.getElementById('tgEtAmount').value = '';
    document.getElementById('tgEtMemo').value = '';

    render();
}

/* --- Delete Transaction --- */
function deleteTx(id) {
    if (!confirm('현재 가계부의 선택한 거래 1건을 삭제할까요? 먼저 JSON 백업을 보관하세요. 구버전 보관 원본은 별도로 남습니다.')) return;
    const data = loadData();
    const txs = data[currentMonth] || [];
    data[currentMonth] = txs.filter(t => t.id !== id);
    if (data[currentMonth].length === 0) delete data[currentMonth];
    saveData(data);
    render();
    status('선택한 거래 1건을 삭제했습니다.');
}

/* --- Change Month --- */
function changeMonth(dir) {
    const next = dir === -1 ? prevMonth(currentMonth) : nextMonth(currentMonth);
    if (!core.month(next)) return;
    currentMonth = next;
    render();
}

/* --- Switch Tab --- */
function switchTab(tab) {
    document.querySelectorAll('.tg-et-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tg-et-panel').forEach(p => p.classList.remove('active'));
    document.querySelector(`.tg-et-tab[data-tab="${tab}"]`).classList.add('active');
    const panelMap = { input:'tgEtPanelInput', analysis:'tgEtPanelAnalysis', trends:'tgEtPanelTrends' };
    document.getElementById(panelMap[tab]).classList.add('active');
    render();
}

/* ============================================
 *  TAB 1: TRANSACTION LIST
 * ============================================ */
function renderTxList() {
    const wrap = document.getElementById('tgEtTxList');
    const txs = getMonthTx(currentMonth);
    if (!txs.length) {
        wrap.innerHTML = '<div class="tg-et-tx-empty">📭 이번 달 거래 내역이 없습니다.<br>위 폼에서 수입/지출을 추가해보세요!</div>';
        return;
    }
    let html = '';
    txs.forEach(tx => {
        const ci = getCatInfo(tx.category);
        const bgColor = tx.type === 'income' ? '#eff6ff' : '#fef2f2';
        const sign = tx.type === 'income' ? '+' : '-';
        const cls = tx.type === 'income' ? 'income' : 'expense';
        const dateStr = tx.date.substring(5).replace('-', '/');
        html += `<div class="tg-et-tx-item">
            <div class="tg-et-tx-cat-icon" style="background:${bgColor}">${ci.emoji}</div>
            <div class="tg-et-tx-info">
                <div class="tg-et-tx-cat">${esc(tx.category)}</div>
                <div class="tg-et-tx-memo">${esc(tx.memo || '')}</div>
            </div>
            <div class="tg-et-tx-date">${dateStr}</div>
            <div class="tg-et-tx-amount ${cls}">${sign}${fmt(tx.amount)}원</div>
            <button class="tg-et-tx-del" onclick="tgET.deleteTx('${esc(tx.id)}')" title="삭제">✕</button>
        </div>`;
    });
    wrap.innerHTML = html;
}

/* ============================================
 *  BUDGET WARNING
 * ============================================ */
function renderBudgetWarn() {
    const el = document.getElementById('tgEtBudgetWarn');
    const budget = loadBudget();
    const monthBudget = Object.prototype.hasOwnProperty.call(budget, currentMonth) ? budget[currentMonth] : (budget.default || 0);
    if (!monthBudget) { el.style.display = 'none'; return; }

    const txs = getMonthTx(currentMonth);
    const totalExpense = sumByType(txs, 'expense');
    const pct = (totalExpense / monthBudget * 100);

    if (pct < 80) { el.style.display = 'none'; return; }

    const isDanger = pct >= 100;
    el.style.display = 'block';
    el.className = 'tg-et-budget-warn' + (isDanger ? ' danger' : '');
    const barColor = isDanger ? '#ef4444' : '#f59e0b';
    el.innerHTML = `<div style="flex:1">
        ${isDanger ? '🚨' : '⚠️'} 선택한 월 지출이 예산의 <strong>${pct.toFixed(1)}%</strong>에 도달했습니다! (${fmt(totalExpense)}원 / ${fmt(monthBudget)}원)
        <div class="tg-et-budget-bar-wrap"><div class="tg-et-budget-bar" style="width:${Math.min(pct,100)}%;background:${barColor}"></div></div>
    </div>`;
}

function renderBudgetDisplay() {
    const budget = loadBudget();
    const val = Object.prototype.hasOwnProperty.call(budget, currentMonth) ? budget[currentMonth] : (budget.default || 0);
    const el = document.getElementById('tgEtBudgetDisplay');
    el.textContent = val ? '선택 월 예산: ' + fmt(val) + '원' + (!Object.prototype.hasOwnProperty.call(budget, currentMonth) ? ' (구버전 공통 예산 적용)' : '') : '선택 월 예산 없음';
}

/* --- Set Budget --- */
function setBudget() {
    const val = core.amount(document.getElementById('tgEtBudgetInput').value, true);
    const b = loadBudget();
    b[currentMonth] = val; // Only the selected month, never rewrite other month defaults.
    saveBudget(b);
    document.getElementById('tgEtBudgetInput').value = '';
    render();
    status('선택한 월의 예산만 저장했습니다.');
}

/* ============================================
 *  FIXED EXPENSES
 * ============================================ */
function renderFixedList() {
    const list = loadFixed();
    const wrap = document.getElementById('tgEtFixedList');
    if (!list.length) { wrap.innerHTML = '<div style="padding:8px 0;color:#94a3b8;font-size:13px">등록된 고정 지출이 없습니다.</div>'; return; }
    let html = '';
    list.forEach((f, i) => {
        const ci = getCatInfo(f.category);
        html += `<div class="tg-et-fixed-item">
            <span>${ci.emoji}</span>
            <span class="cat">${esc(f.category)}${f.memo ? ' · ' + esc(f.memo) : ''}</span>
            <span class="amt">${fmt(f.amount)}원</span>
            <button class="tg-et-tx-del" onclick="tgET.deleteFixed(${i})" title="삭제">✕</button>
        </div>`;
    });
    wrap.innerHTML = html;
}

function addFixed() {
    const cat = document.getElementById('tgEtFixedCat').value;
    const amt = parseAmount(document.getElementById('tgEtFixedAmt').value);
    const memo = document.getElementById('tgEtFixedMemo').value.trim();
    if (!amt) { alert('금액을 입력해주세요.'); return; }
    const list = loadFixed();
    if (memo.length > 2000) throw Error('메모는 최대 2,000자입니다.');
    list.push({ id: uuid(), category: cat, amount: amt, memo });
    saveFixed(list);
    document.getElementById('tgEtFixedAmt').value = '';
    document.getElementById('tgEtFixedMemo').value = '';
    renderFixedList();
    status('고정 지출 설정을 저장했습니다. 거래 기록은 수동 적용해야 합니다.');
}

function deleteFixed(idx) {
    if (!confirm('이 고정 지출 설정을 삭제할까요? 이미 기록된 거래는 남습니다.')) return;
    const list = loadFixed();
    list.splice(idx, 1);
    saveFixed(list);
    renderFixedList();
    status('선택한 고정 지출 설정만 삭제했습니다. 기존 거래는 남아 있습니다.');
}

function applyFixed() {
    const list = loadFixed();
    if (!list.length) { alert('등록된 고정 지출이 없습니다.'); return; }
    const data = loadData();
    if (!data[currentMonth]) data[currentMonth] = [];

    const [y, m] = currentMonth.split('-');
    let count = 0;
    list.forEach(f => {
        const marker = '[고정] ' + (f.memo || f.category);
        // Preserve legacy manually-applied rows; do not apply the same setting twice.
        const existing = data[currentMonth].some(t => (f.id && t.fixedRef === f.id) || (t.type === 'expense' && t.category === f.category && t.amount === f.amount && t.memo === marker));
        if (existing) return;
        data[currentMonth].push({
            id: uuid(), date: `${y}-${m}-01`, type: 'expense',
            amount: f.amount, category: f.category, memo: marker,
            ...(f.id ? {fixedRef: f.id} : {})
        });
        count++;
    });
    if (!count) { status('같은 고정 지출은 이미 선택 월에 적용되어 중복 추가하지 않았습니다.'); return; }
    data[currentMonth].sort((a, b) => b.date.localeCompare(a.date));
    saveData(data);
    render();
    status('선택 월에 고정 지출 ' + count + '건을 기록했습니다. 실제 결제·자동 이체가 아닙니다.');
}

/* ============================================
 *  TAB 2: ANALYSIS — SUMMARY
 * ============================================ */
function renderSummary() {
    const txs = getMonthTx(currentMonth);
    const income = sumByType(txs, 'income');
    const expense = sumByType(txs, 'expense');
    const balance = income - expense;
    const savingsRate = income > 0 ? ((income - expense) / income * 100) : 0;

    document.getElementById('tgEtSummary').innerHTML = `
        <div class="tg-et-summary-item"><div class="label">총 수입</div><div class="value income-c">${fmtShort(income)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">총 지출</div><div class="value expense-c">${fmtShort(expense)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">잔액</div><div class="value ${balance >= 0 ? 'savings-c' : 'negative'}">${balance >= 0 ? '+' : ''}${fmtShort(balance)}원</div></div>
        <div class="tg-et-summary-item"><div class="label">수입 대비 잔액률</div><div class="value ${savingsRate >= 0 ? 'savings-c' : 'negative'}">${income > 0 ? savingsRate.toFixed(1) + '%' : '계산 안 함'}</div></div>
    `;
}

/* ============================================
 *  DONUT CHART (conic-gradient)
 * ============================================ */
function renderDonut() {
    const wrap = document.getElementById('tgEtDonut');
    const txs = getMonthTx(currentMonth).filter(t => t.type === 'expense');

    if (!txs.length) {
        wrap.innerHTML = '<div style="text-align:center;padding:30px 0;color:#94a3b8;width:100%">이번 달 지출 내역이 없습니다.</div>';
        return;
    }

    // Aggregate by category
    const catMap = Object.create(null);
    txs.forEach(t => {
        catMap[t.category] = (catMap[t.category] || 0) + t.amount;
    });
    const total = txs.reduce((s, t) => s + t.amount, 0);
    const sorted = Object.entries(catMap).sort((a, b) => b[1] - a[1]);

    // Build conic-gradient
    let gradParts = [];
    let cum = 0;
    sorted.forEach(([cat, amt]) => {
        const ci = getCatInfo(cat);
        const pct = amt / total * 100;
        gradParts.push(`${ci.color} ${cum}% ${cum + pct}%`);
        cum += pct;
    });

    const donutStyle = `background:conic-gradient(${gradParts.join(',')});`;

    // Legend
    let legendHtml = '';
    sorted.forEach(([cat, amt]) => {
        const ci = getCatInfo(cat);
        const pct = (amt / total * 100).toFixed(1);
        legendHtml += `<div class="tg-et-legend-item">
            <div class="tg-et-legend-dot" style="background:${ci.color}"></div>
            <span class="tg-et-legend-name">${ci.emoji} ${esc(cat)}</span>
            <span class="tg-et-legend-val">${fmtShort(amt)}</span>
            <span class="tg-et-legend-pct">${pct}%</span>
        </div>`;
    });

    wrap.innerHTML = `
        <div class="tg-et-donut" style="${donutStyle}">
            <div class="tg-et-donut-hole">
                <div class="sub">총 지출</div>
                <div class="total">${fmtShort(total)}원</div>
            </div>
        </div>
        <div class="tg-et-legend">${legendHtml}</div>
    `;
}

/* ============================================
 *  DAILY BAR CHART
 * ============================================ */
function renderDailyBars() {
    const wrap = document.getElementById('tgEtDailyBars');
    const txs = getMonthTx(currentMonth).filter(t => t.type === 'expense');
    const days = daysInMonth(currentMonth);

    const daily = Array(days).fill(0);
    txs.forEach(t => {
        const d = parseInt(t.date.split('-')[2], 10);
        if (d >= 1 && d <= days) daily[d - 1] += t.amount;
    });

    const maxVal = Math.max(...daily, 1);
    const avg = daily.reduce((s, v) => s + v, 0) / days;
    const avgPct = (avg / maxVal * 100);

    let html = '';
    daily.forEach((val, i) => {
        const h = maxVal > 0 ? (val / maxVal * 100) : 0;
        const color = val > avg * 1.5 ? '#ef4444' : (val > 0 ? '#f59e0b' : '#e2e8f0');
        html += `<div class="tg-et-bar-col">
            <div class="tg-et-bar" style="height:${Math.max(h, 2)}%;background:${color}">
                <div class="tg-et-bar-tooltip">${i+1}일: ${fmt(val)}원</div>
            </div>
            ${(i+1) % 5 === 1 || i === days-1 ? `<span class="tg-et-bar-label">${i+1}</span>` : ''}
        </div>`;
    });

    // Average line
    if (avg > 0) {
        html += `<div class="tg-et-avg-line" style="bottom:${avgPct}%">
            <span class="tg-et-avg-label">평균 ${fmtShort(Math.round(avg))}원</span>
        </div>`;
    }

    wrap.innerHTML = html;
}

/* ============================================
 *  MONTH COMPARISON
 * ============================================ */
function renderComparison() {
    const wrap = document.getElementById('tgEtComparison');
    const prev = prevMonth(currentMonth);
    const curTxs = getMonthTx(currentMonth);
    const prevTxs = getMonthTx(prev);

    const curExpense = sumByType(curTxs, 'expense');
    const prevExpense = sumByType(prevTxs, 'expense');
    const diff = curExpense - prevExpense;

    let html = `<div style="display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap">
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">${shortMonthLabel(prev)} 지출</div>
            <div class="value expense-c">${fmtShort(prevExpense)}원</div>
        </div>
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">${shortMonthLabel(currentMonth)} 지출</div>
            <div class="value expense-c">${fmtShort(curExpense)}원</div>
        </div>
        <div class="tg-et-summary-item" style="flex:1;min-width:120px">
            <div class="label">증감</div>
            <div class="value ${diff > 0 ? 'negative' : 'savings-c'}">${diff > 0 ? '▲+' : '▼'}${fmtShort(Math.abs(diff))}원</div>
        </div>
    </div>`;

    // Category-level comparison
    const catSet = new Set();
    curTxs.filter(t => t.type === 'expense').forEach(t => catSet.add(t.category));
    prevTxs.filter(t => t.type === 'expense').forEach(t => catSet.add(t.category));

    if (catSet.size) {
        const catAgg = Object.create(null);
        catSet.forEach(cat => {
            const c = curTxs.filter(t => t.type === 'expense' && t.category === cat).reduce((s,t) => s+t.amount, 0);
            const p = prevTxs.filter(t => t.type === 'expense' && t.category === cat).reduce((s,t) => s+t.amount, 0);
            catAgg[cat] = { cur: c, prev: p, diff: c - p };
        });

        const sorted = Object.entries(catAgg).sort((a, b) => Math.abs(b[1].diff) - Math.abs(a[1].diff));
        html += `<table class="tg-et-comp-table">
            <tr><th>카테고리</th><th>${shortMonthLabel(prev)}</th><th>${shortMonthLabel(currentMonth)}</th><th>증감</th></tr>`;
        sorted.forEach(([cat, v]) => {
            const ci = getCatInfo(cat);
            const cls = v.diff > 0 ? 'up' : (v.diff < 0 ? 'down' : '');
            const arrow = v.diff > 0 ? '▲' : (v.diff < 0 ? '▼' : '');
            html += `<tr>
                <td>${ci.emoji} ${esc(cat)}</td>
                <td>${fmtShort(v.prev)}</td>
                <td>${fmtShort(v.cur)}</td>
                <td class="${cls}">${arrow} ${fmtShort(Math.abs(v.diff))}</td>
            </tr>`;
        });
        html += '</table>';
    } else {
        html += '<div style="text-align:center;padding:20px;color:#94a3b8">비교할 데이터가 없습니다.</div>';
    }

    wrap.innerHTML = html;
}

/* ============================================
 *  TAB 3: SIX-MONTH BARS
 * ============================================ */
function renderSixMonth() {
    const wrap = document.getElementById('tgEtSixMonthBars');
    let months = [];
    let mk = currentMonth;
    for (let i = 0; i < 6; i++) {
        months.unshift(mk);
        mk = prevMonth(mk);
    }

    const data = loadData();
    let maxVal = 1;
    const monthData = months.map(m => {
        const txs = data[m] || [];
        const inc = sumByType(txs, 'income');
        const exp = sumByType(txs, 'expense');
        maxVal = Math.max(maxVal, inc, exp);
        return { month: m, income: inc, expense: exp, balance: inc - exp };
    });

    let html = '';
    monthData.forEach(d => {
        const incH = (d.income / maxVal * 100);
        const expH = (d.expense / maxVal * 100);
        const balColor = d.balance >= 0 ? '#10b981' : '#ef4444';
        html += `<div class="tg-et-dual-col">
            <div class="tg-et-dual-pair">
                <div class="tg-et-bar" style="height:${Math.max(incH, 2)}%;background:#3b82f6">
                    <div class="tg-et-bar-tooltip">수입 ${fmtShort(d.income)}원</div>
                </div>
                <div class="tg-et-bar" style="height:${Math.max(expH, 2)}%;background:#ef4444">
                    <div class="tg-et-bar-tooltip">지출 ${fmtShort(d.expense)}원</div>
                </div>
            </div>
            <div class="tg-et-dual-label">${shortMonthLabel(d.month)}</div>
            <div class="tg-et-dual-balance" style="color:${balColor}">${d.balance >= 0 ? '+' : ''}${fmtShort(d.balance)}</div>
        </div>`;
    });
    wrap.innerHTML = html;
}

/* ============================================
 *  CATEGORY MONTHLY TABLE
 * ============================================ */
function renderCatMonthTable() {
    const table = document.getElementById('tgEtCatMonthTable');
    let months = [];
    let mk = currentMonth;
    for (let i = 0; i < 6; i++) {
        months.unshift(mk);
        mk = prevMonth(mk);
    }

    const data = loadData();
    // Aggregate all expense categories across these months
    const catTotals = Object.create(null);
    months.forEach(m => {
        (data[m] || []).filter(t => t.type === 'expense').forEach(t => {
            if (!catTotals[t.category]) catTotals[t.category] = {};
            catTotals[t.category][m] = (catTotals[t.category][m] || 0) + t.amount;
        });
    });

    // Top 5 by total
    const ranked = Object.entries(catTotals).map(([cat, mMap]) => {
        const total = Object.values(mMap).reduce((s, v) => s + v, 0);
        return { cat, mMap, total };
    }).sort((a, b) => b.total - a.total).slice(0, 5);

    if (!ranked.length) {
        table.innerHTML = '<tbody><tr><td style="padding:20px;text-align:center;color:#94a3b8">데이터가 없습니다.</td></tr></tbody>';
        return;
    }

    let html = '<thead><tr><th>카테고리</th>';
    months.forEach(m => html += `<th>${shortMonthLabel(m)}</th>`);
    html += '</tr></thead><tbody>';

    ranked.forEach(r => {
        const ci = getCatInfo(r.cat);
        html += `<tr><td>${ci.emoji} ${esc(r.cat)}</td>`;
        months.forEach(m => {
            const val = r.mMap[m] || 0;
            html += `<td>${val ? fmtShort(val) : '-'}</td>`;
        });
        html += '</tr>';
    });
    html += '</tbody>';
    table.innerHTML = html;
}

/* ============================================
 *  ANNUAL SUMMARY
 * ============================================ */
function renderAnnual() {
    const year = currentMonth.split('-')[0];
    document.getElementById('tgEtYear').textContent = year + '년';
    const data = loadData();

    let totalIncome = 0, totalExpense = 0;
    let monthCount = 0, transactionCount = 0;
    const catAgg = Object.create(null);

    for (let m = 1; m <= 12; m++) {
        const key = year + '-' + String(m).padStart(2, '0');
        const txs = data[key] || [];
        if (txs.length) monthCount++;
        transactionCount += txs.length;
        totalIncome += sumByType(txs, 'income');
        totalExpense += sumByType(txs, 'expense');
        txs.filter(t => t.type === 'expense').forEach(t => {
            catAgg[t.category] = (catAgg[t.category] || 0) + t.amount;
        });
    }

    const balance = totalIncome - totalExpense;
    const avgExpense = monthCount > 0 ? Math.round(totalExpense / monthCount) : 0;

    document.getElementById('tgEtAnnual').innerHTML = `
        <div class="tg-et-annual-item"><div class="label">총 수입</div><div class="value" style="color:#3b82f6">${fmtShort(totalIncome)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">총 지출</div><div class="value" style="color:#ef4444">${fmtShort(totalExpense)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">총 잔액</div><div class="value" style="color:${balance >= 0 ? '#10b981' : '#ef4444'}">${balance >= 0 ? '+' : ''}${fmtShort(balance)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">기록 있는 월 평균 지출</div><div class="value" style="color:#f59e0b">${fmtShort(avgExpense)}원</div></div>
        <div class="tg-et-annual-item"><div class="label">기록 월수</div><div class="value">${monthCount}개월</div></div>
        <div class="tg-et-annual-item"><div class="label">총 거래 건수</div><div class="value">${transactionCount}건</div></div>
    `;

    // Top 3 categories
    const topCats = Object.entries(catAgg).sort((a, b) => b[1] - a[1]).slice(0, 3);
    let topHtml = '';
    if (topCats.length) {
        topHtml = '<h4 style="font-size:14px;font-weight:700;margin:0 0 8px">🏅 가장 많이 쓴 카테고리 TOP 3</h4>';
        const medals = ['🥇', '🥈', '🥉'];
        topCats.forEach(([cat, amt], i) => {
            const ci = getCatInfo(cat);
            const pct = totalExpense > 0 ? (amt / totalExpense * 100).toFixed(1) : 0;
            topHtml += `<div style="display:flex;align-items:center;gap:8px;padding:6px 0;font-size:13px">
                <span>${medals[i]}</span>
                <span>${ci.emoji} ${esc(cat)}</span>
                <span style="margin-left:auto;font-weight:700;color:#ef4444">${fmtShort(amt)}원</span>
                <span style="color:#94a3b8;font-size:12px">(${pct}%)</span>
            </div>`;
        });
    }
    document.getElementById('tgEtTopCats').innerHTML = topHtml;
}

/* ============================================
 *  CSV EXPORT
 * ============================================ */
function download(text, filename, type) {
    const blob = new Blob([text], {type}), url = URL.createObjectURL(blob);
    const a = document.createElement('a'); a.href = url; a.download = filename;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 10000);
    status('다운로드를 요청했습니다. 실제 파일 저장 여부와 내용을 직접 확인하세요. 백업 파일도 암호화되지 않습니다.');
}
function checkedSnapshot() { if (blocked) throw Error('먼저 저장 자료를 정상적으로 다시 읽어주세요. 읽을 수 없으면 원본 구조 파일을 보관하세요.'); store.read(); return store.snapshot(); }
function exportCSV() { download(core.csv(checkedSnapshot()), '가계부_거래열람_' + today() + '.csv', 'text/csv;charset=utf-8'); }
function exportJSON() { download(core.backup(checkedSnapshot(), new Date().toISOString()), '가계부_전체백업_' + today() + '.json', 'application/json;charset=utf-8'); }
function exportRaw() {
    // Rescue malformed/unknown legacy data without treating it as an empty valid ledger.
    const raw = core.createStore(window.localStorage).raw();
    download(JSON.stringify({format:'nalkkul-expense-rescue', createdAt:new Date().toISOString(), raw}, null, 2), '가계부_원본구조_' + today() + '.json', 'application/json;charset=utf-8');
}
let importSequence = 0;
async function previewImport() {
    const sequence = ++importSequence, file = document.getElementById('tgEtImportFile').files[0], preview = document.getElementById('tgEtImportPreview');
    pendingImport = null; document.getElementById('tgEtRestore').disabled = true;
    document.getElementById('tgEtImportAck').checked = false;
    if (!file) { preview.textContent = ''; return; }
    try {
        if (blocked) throw Error('현재 자료를 먼저 정상적으로 읽어주세요. 읽을 수 없는 원본을 자동 덮어쓰지 않습니다.');
        if (file.size > core.MAX_BYTES) throw Error('JSON 파일은 최대 2MiB입니다.');
        const text = await file.text(); if (sequence !== importSequence) return;
        const candidate = core.parseBackup(text), current = store.snapshot();
        pendingImport = candidate;
        const n = s => Object.values(s.data).reduce((v, rows) => v + rows.length, 0);
        preview.textContent = '복원 미리보기: 거래 ' + n(candidate) + '건 / 예산 ' + Object.keys(candidate.budget).length + '개 / 고정 지출 ' + candidate.fixed.length + '개. 현재 거래 ' + n(current) + '건을 포함한 모든 월·예산·고정 지출을 교체합니다. 합치기가 아니며 아직 저장하지 않았습니다.';
    } catch (e) { if (sequence === importSequence) preview.textContent = e.message; }
}
function cancelImport() {
    importSequence++; pendingImport = null; document.getElementById('tgEtImportFile').value = '';
    document.getElementById('tgEtImportAck').checked = false; document.getElementById('tgEtRestore').disabled = true;
    document.getElementById('tgEtImportPreview').textContent = '복원을 취소했습니다. 저장 자료는 바뀌지 않았습니다.';
}
function restoreJSON() {
    if (!pendingImport || !document.getElementById('tgEtImportAck').checked) throw Error('복원 미리보기와 백업 보관 확인이 필요합니다.');
    if (!confirm('모든 월의 거래·예산·고정 지출을 선택한 JSON으로 교체할까요? 현재 자료를 별도 백업하지 않았다면 취소하세요.')) return;
    store.commit(pendingImport, revision()); cancelImport(); render(); status('JSON 전체 자료를 이 브라우저에 복원했습니다. 원본 파일은 별도로 보관하세요.');
}
function resetData() {
    if (!confirm('이 브라우저의 모든 월 거래·예산·고정 지출과 구버전 가계부 자료를 삭제할까요? 먼저 JSON을 별도 보관하세요. 계정이나 서버에서 복구되지 않습니다.')) return;
    if (!confirm('마지막 확인: 가계부 저장 자료를 비웁니다. 이 작업은 되돌릴 수 없습니다.')) return;
    store.commit({data:{},budget:{},fixed:[]}, revision());
    try { store.removeLegacy(); } catch (_) { render(); status('현재 자료를 비웠으나 구버전 보관 자료 삭제는 실패했습니다. 브라우저 사이트 데이터 설정을 확인하세요.'); return; }
    cancelImport(); render(); status('현재 브라우저의 가계부 자료만 삭제했습니다. 다른 사이트 설정과 다운로드 파일은 삭제하지 않았습니다.');
}
const readOnly = action => { try { action(); } catch (e) { status(e.message || '자료를 읽지 못했습니다. 저장 설정을 확인하세요.'); } };
window.tgET = {
    changeMonth: d => readOnly(() => { if (!blocked) changeMonth(d); }),
    switchTab: t => readOnly(() => { if (!blocked) switchTab(t); }), setType,
    addTransaction: () => write(addTransaction), deleteTx: id => write(() => deleteTx(id)),
    setBudget: () => write(setBudget), addFixed: () => write(addFixed),
    deleteFixed: i => write(() => deleteFixed(i)), applyFixed: () => write(applyFixed),
    exportCSV: () => readOnly(exportCSV), exportJSON: () => readOnly(exportJSON),
    exportRaw: () => readOnly(exportRaw), reloadStored,
    restoreJSON: () => write(restoreJSON), cancelImport, resetData: () => write(resetData)
};

/* --- Boot --- */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

})();
