(function (root, factory) {
 'use strict'; const api = factory();
 if (typeof module === 'object' && module.exports) module.exports = api;
 else { root.NalkkulCompoundInvest = api; api.mount(); }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
 'use strict';
 const MODEL_DATE = '2026-10-23', MAX = 1000000000000n;
 function fail(field, message) { const aliases = { '초기 투자금': 'initial', '월 적립금': 'monthly', '배당률': 'dividendRate', '배당 차감률': 'dividendTaxRate', '최종 매도차익 차감률': 'gainTaxRate', '최종 매도차익 공제 가정': 'deduction', '가격변동률': 'growth', '가격변동률 A': 'growthA', '가격변동률 B': 'growthB', '가격변동률 C': 'growthC' }; const e = Error(message); e.field = aliases[field] || field; throw e; }
 function money(v, field = '금액') {
  if (typeof v !== 'string' || v.trim().length > 17 || !/^(?:0|[1-9][0-9]*|[1-9][0-9]{0,2}(?:,[0-9]{3})+)$/.test(v.trim())) fail(field, field + ': 빈칸이 아닌 0 이상의 원 단위 정수를 입력하세요. 소수·음수·지수·잘못된 쉼표는 허용하지 않습니다.');
  const n = BigInt(v.trim().replaceAll(',', '')); if (n > MAX) fail(field, field + ': 입력 한도는 각 칸 1조원입니다.'); return n;
 }
 function rate(v, field, min, max) {
  if (typeof v !== 'string' || v.trim().length > 8 || !/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/.test(v.trim())) fail(field, field + ': % 단위 숫자를 소수 둘째 자리까지 입력하세요. 빈칸·지수·쉼표는 허용하지 않습니다.');
  const s = v.trim(), negative = s.startsWith('-'), parts = s.replace('-', '').split('.'), n = (Number(parts[0]) * 100 + Number((parts[1] || '').padEnd(2, '0'))) * (negative ? -1 : 1);
  if (n < min || n > max) fail(field, field + ': 허용 범위는 ' + (min / 100) + '%~' + (max / 100) + '%입니다.'); return n;
 }
 function round(n, denominator) { return n < 0n ? -((-n + denominator / 2n) / denominator) : (n + denominator / 2n) / denominator; }
 const positive = n => n > 0n ? n : 0n, serial = r => JSON.parse(JSON.stringify(r, (_, v) => typeof v === 'bigint' ? v.toString() : v));
 function calculate(x) {
  if (!x || typeof x !== 'object') throw Error('입력 조건을 확인하세요.');
  const initial = money(x.initial, '초기 투자금'), monthly = money(x.monthly, '월 적립금');
  if (typeof x.years !== 'string' || !/^(?:[1-9]|[1-3][0-9]|40)$/.test(x.years)) fail('years', '투자 기간: 1~40년의 정수를 입력하세요.');
  const years = Number(x.years), dividendBps = rate(x.dividendRate, '배당률', 0, 1000);
  if (typeof x.reinvest !== 'boolean' || typeof x.compare !== 'boolean') throw Error('배당·비교 선택 상태를 확인하세요.');
  if (!['start', 'end'].includes(x.timing)) fail('timing', '매월 적립 시점은 월초 또는 월말을 선택하세요.');
  if (!['before', 'custom'].includes(x.taxMode)) fail('taxMode', '세전 또는 직접 정한 차감 가정을 선택하세요.');
  let dividendTaxBps = 0, gainTaxBps = 0, deduction = 0n;
  if (x.taxMode === 'custom') {
   if (x.taxConfirmed !== true) fail('taxConfirmed', '직접 입력한 차감률·공제 가정과 지원하지 않는 세금 범위를 확인하세요.');
   dividendTaxBps = rate(x.dividendTaxRate, '배당 차감률', 0, 10000); gainTaxBps = rate(x.gainTaxRate, '최종 매도차익 차감률', 0, 10000); deduction = money(x.deduction, '최종 매도차익 공제 가정');
  }
  const prices = x.compare ? ['A', 'B', 'C'].map(name => ({ name, growthBps: rate(x['growth' + name], '가격변동률 ' + name, -9900, 3000) })) : [{ name: '단일', growthBps: rate(x.growth, '가격변동률', -9900, 3000) }];
  const scenarios = prices.map(({ name, growthBps }) => {
   let portfolio = initial, principal = initial, cash = 0n, grossDividend = 0n, dividendTax = 0n, reinvested = 0n, priceChange = 0n;
   const rows = [];
   for (let year = 1; year <= years; year++) {
    for (let month = 0; month < 12; month++) {
     if (x.timing === 'start') portfolio += monthly;
     const change = round(portfolio * BigInt(growthBps), 120000n); portfolio += change; priceChange += change;
     if (x.timing === 'end') portfolio += monthly;
     principal += monthly;
    }
    const dividend = round(portfolio * BigInt(dividendBps), 10000n), withheld = round(dividend * BigInt(dividendTaxBps), 10000n), net = dividend - withheld;
    grossDividend += dividend; dividendTax += withheld;
    if (x.reinvest) { portfolio += net; reinvested += net; } else cash += net;
    const costBasis = principal + reinvested, wealthBeforeSale = portfolio + cash;
    const taxableGain = x.taxMode === 'custom' ? positive(portfolio - costBasis - deduction) : 0n;
    const terminalTax = round(taxableGain * BigInt(gainTaxBps), 10000n), wealthAfterSale = wealthBeforeSale - terminalTax;
    rows.push({ year, principal, portfolio, cash, grossDividend, dividendTax, reinvested, priceChange, costBasis, wealthBeforeSale, taxableGain, terminalTax, wealthAfterSale, profit: wealthAfterSale - principal, totalDeductions: dividendTax + terminalTax });
   }
   return { name, growthBps, rows, final: rows[rows.length - 1] };
  });
  return serial({ modelDate: MODEL_DATE, initial, monthly, years, dividendBps, reinvest: x.reinvest, timing: x.timing, taxMode: x.taxMode, dividendTaxBps, gainTaxBps, deduction, compare: x.compare, scenarios });
 }
 function mount() {
  if (typeof document === 'undefined') return; const app = document.getElementById('nk-compound'); if (!app) return;
  const form = app.querySelector('form'), out = app.querySelector('[data-result]'), status = app.querySelector('[role=status]'), f = key => form.querySelector('[data-field="' + key + '"]');
  const element = (tag, text) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; return n; };
  const won = value => BigInt(value).toLocaleString('ko-KR') + '원', pct = bps => (bps / 100).toFixed(2).replace(/\.00$/, '') + '%';
  function clear(message) { out.replaceChildren(); out.hidden = true; status.textContent = message; }
  function sync() {
   const custom = f('taxMode').value === 'custom', compare = f('compare').checked;
   form.querySelector('[data-custom-tax]').hidden = !custom; form.querySelector('[data-custom-tax]').disabled = !custom;
   form.querySelector('[data-compare-rates]').hidden = !compare; form.querySelector('[data-compare-rates]').disabled = !compare;
   f('growth').disabled = compare; f('growth').required = !compare;
  }
  function edit(e) { if (e.target !== f('taxConfirmed')) f('taxConfirmed').checked = false; sync(); clear('입력이 바뀌었습니다. 조건을 확인한 뒤 다시 계산하세요.'); }
  form.addEventListener('input', edit); form.addEventListener('change', edit);
  form.addEventListener('reset', e => {
   e.preventDefault(); for (const n of form.querySelectorAll('[data-field]')) { if (n.type === 'checkbox') n.checked = n.dataset.field === 'reinvest'; else n.value = n.tagName === 'SELECT' ? (n.dataset.field === 'timing' ? 'end' : 'before') : ''; }
   sync(); clear('입력·가정·결과를 초기화했습니다. 0원도 직접 입력하세요.');
  });
  app.querySelector('[data-example]').addEventListener('click', () => {
   form.reset(); const values = { initial: '10000000', monthly: '0', years: '2', growth: '0', dividendRate: '10', timing: 'end', taxMode: 'before' };
   for (const [k, v] of Object.entries(values)) f(k).value = v; f('reinvest').checked = false; sync(); clear('가상 예제를 채웠습니다. 실제 투자나 예측이 아닙니다. 계산 버튼을 누르세요.');
  });
  function scrollTable(table, label) { const wrap = element('div'); wrap.className = 'nk-ci-scroll'; wrap.tabIndex = 0; wrap.setAttribute('role', 'region'); wrap.setAttribute('aria-label', label + ' — 가로 스크롤 가능'); wrap.append(table); return wrap; }
  function header(table, labels) { const thead = element('thead'), tr = element('tr'); for (const label of labels) { const th = element('th', label); th.scope = 'col'; tr.append(th); } thead.append(tr); table.append(thead); }
  function render(r) {
   out.append(element('h3', r.compare ? '가격변동 가정 A·B·C 비교' : '고정 가정의 적립·배당 계산 결과'));
   out.append(element('p', '입력 금액: 초기 ' + won(r.initial) + ', 월 ' + won(r.monthly) + ' × ' + (r.years * 12) + '회 · ' + r.years + '년 · ' + (r.timing === 'end' ? '월말' : '월초') + ' 적립 · 연말 배당률 ' + pct(r.dividendBps) + ' · ' + (r.reinvest ? '차감 후 배당 재투자' : '차감 후 배당을 무이자 현금으로 보유') + ' · 계산 규칙 ' + r.modelDate));
   out.append(element('p', r.taxMode === 'before' ? '세전 모드: 모든 차감률을 0으로 두었을 뿐, 비과세 자격을 인정한 결과가 아닙니다.' : '직접 정한 가정: 배당 차감률 ' + pct(r.dividendTaxBps) + ', 마지막 매도차익 차감률 ' + pct(r.gainTaxBps) + ', 마지막 매도차익 공제 가정 ' + won(r.deduction) + '. 실제 세금·자격·신고액이 아닙니다.'));
   const summary = element('table'); summary.append(element('caption', '시나리오별 원 단위 금액 — 공제는 마지막 매도차익에 한 번만 적용'));
   header(summary, ['항목', ...r.scenarios.map(s => s.name + ' (가격변동 가정 ' + pct(s.growthBps) + ')')]); const tbody = element('tbody'); summary.append(tbody);
   for (const [label, key] of [['입력 원금 합계', 'principal'], ['매도 전 투자 잔액', 'portfolio'], ['별도 보유 배당 현금', 'cash'], ['누적 배당 총액 (차감 전)', 'grossDividend'], ['누적 배당 차감액', 'dividendTax'], ['재투자한 순배당 누계', 'reinvested'], ['모형상 취득원가', 'costBasis'], ['누적 가격변동 손익', 'priceChange'], ['투자 잔액 + 보유 현금', 'wealthBeforeSale'], ['공제 후 양의 매도차익 가정', 'taxableGain'], ['마지막 매도 시 차감 가정액', 'terminalTax'], ['차감 후 합계 (현금 포함)', 'wealthAfterSale'], ['차감 후 합계 − 입력 원금', 'profit']]) {
    const tr = element('tr'), th = element('th', label); th.scope = 'row'; tr.append(th); for (const s of r.scenarios) { const td = element('td', won(s.final[key])); td.dataset.metric = key; td.dataset.scenario = s.name; tr.append(td); } tbody.append(tr);
   }
   out.append(scrollTable(summary, '시나리오 금액 비교'));
   if (r.compare) out.append(element('p', '차감 후 합계 차이: B−A ' + won(BigInt(r.scenarios[1].final.wealthAfterSale) - BigInt(r.scenarios[0].final.wealthAfterSale)) + ', C−A ' + won(BigInt(r.scenarios[2].final.wealthAfterSale) - BigInt(r.scenarios[0].final.wealthAfterSale)) + '. 높게 입력한 수익률을 좋은 상품이나 투자 추천으로 판정하지 않습니다.'));
   for (const s of r.scenarios) {
    const section = element('section'); section.append(element('h4', s.name + ': 연도별 잔액과 배당 (가격변동 가정 ' + pct(s.growthBps) + ')'));
    const max = s.rows.reduce((v, row) => BigInt(row.wealthAfterSale) > v ? BigInt(row.wealthAfterSale) : v, 0n), chart = element('div'); chart.className = 'nk-ci-chart'; chart.setAttribute('aria-hidden', 'true');
    for (const row of s.rows) { const bar = element('div'), fill = element('span'), width = max > 0n ? Number(BigInt(row.wealthAfterSale) * 10000n / max) / 100 : 0; bar.append(element('span', row.year + '년')); fill.style.width = width + '%'; fill.className = 'nk-ci-bar'; bar.append(fill); chart.append(bar); } section.append(chart);
    const details = element('details'), title = element('summary', s.name + ' 연도별 상세 금액 보기'); details.append(title); const table = element('table'); table.append(element('caption', '매년 말에 끝낸다고 가정한 비교입니다. 중간 매도차감액을 다음 해 잔액에서 빼지는 않습니다.'));
    header(table, ['연차', '입력 원금 누계', '투자 잔액', '보유 현금', '배당 총액 누계', '배당 차감 누계', '가정 매도 차감', '차감 후 합계', '원금 대비 손익']); const body = element('tbody'); table.append(body);
    for (const row of s.rows) { const tr = element('tr'), th = element('th', row.year + '년'); th.scope = 'row'; tr.append(th); for (const key of ['principal', 'portfolio', 'cash', 'grossDividend', 'dividendTax', 'terminalTax', 'wealthAfterSale', 'profit']) tr.append(element('td', won(row[key]))); body.append(tr); } details.append(scrollTable(table, s.name + ' 연도별 금액')); section.append(details); out.append(section);
   }
   out.append(element('p', '가격변동률은 12로 나눠 매월 적용합니다. 표시 수익률은 확정 금리·실제 상품 수익률이 아닙니다. 배당 현금은 소비하거나 이자를 붙이지 않았습니다. 인플레이션·수수료·환율·배당락·불규칙 수익률·실제 세법상 취득원가·계좌별 요건은 반영하지 않습니다.'));
   out.hidden = false;
  }
  form.addEventListener('submit', e => {
   e.preventDefault(); clear('계산 중입니다.'); try {
    const input = {}; for (const n of form.querySelectorAll('[data-field]')) input[n.dataset.field] = n.type === 'checkbox' ? n.checked : n.value;
    render(calculate(input)); status.textContent = '계산 완료. 현금 포함 합계와 입력한 가정을 확인하세요. 예측·투자 추천·세금 신고액이 아닙니다.';
   } catch (err) { clear(err.message); const field = f(err.field); if (field && !field.disabled) field.focus(); }
  });
  sync(); app.querySelector('[data-example]').disabled = false; form.querySelector('[type=submit]').disabled = false; status.textContent = '0원과 0%도 직접 입력한 뒤 계산하세요. 배당 현금과 투자 잔액을 나누어 표시합니다.';
 }
 return { MODEL_DATE, money, rate, round, calculate, mount };
});
