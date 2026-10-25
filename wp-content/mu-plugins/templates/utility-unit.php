<?php if(!defined('ABSPATH')){exit;} ?>
<div class="tg-tool-wrap" id="tg-unit-converter">
  <div class="tg-card">
    <h3>단위 변환기</h3>
    <div class="tg-tabs" id="uc-tabs">
      <button type="button" class="tg-tab active" data-cat="length" aria-pressed="true">길이</button>
      <button type="button" class="tg-tab" data-cat="weight" aria-pressed="false">무게</button>
      <button type="button" class="tg-tab" data-cat="temperature" aria-pressed="false">온도</button>
      <button type="button" class="tg-tab" data-cat="area" aria-pressed="false">넓이</button>
      <button type="button" class="tg-tab" data-cat="volume" aria-pressed="false">부피</button>
      <button type="button" class="tg-tab" data-cat="speed" aria-pressed="false">속도</button>
      <button type="button" class="tg-tab" data-cat="data" aria-pressed="false">데이터</button>
    </div>
    <div class="tg-form-group">
      <label for="uc-value">변환할 값</label>
      <input type="number" id="uc-value" placeholder="숫자 입력" step="any">
    </div>
    <div class="tg-form-group">
      <label>변환 단위</label>
      <div style="display:flex;align-items:center;gap:10px">
        <select aria-label="원본 단위" id="uc-from" style="flex:1;padding:12px;border:2px solid #e0e0e0;border-radius:10px;font-size:1em"></select>
        <button type="button" class="tg-swap-btn" onclick="swapUnits()" title="단위 교체">&#8646;</button>
        <select aria-label="대상 단위" id="uc-to" style="flex:1;padding:12px;border:2px solid #e0e0e0;border-radius:10px;font-size:1em"></select>
      </div>
    </div>
    <button type="button" class="tg-btn" onclick="convertUnit()">변환하기</button>
  </div>
  <p id="uc-status" role="status" aria-live="polite">값과 단위를 선택하고 변환하기를 눌러 주세요.</p><noscript>단위 변환에는 JavaScript가 필요합니다.</noscript><div class="tg-result" id="uc-result">
    <div class="tg-card">
      <div class="tg-result-highlight">
        <div class="tg-label" id="uc-from-label"></div>
        <div class="tg-big-number" id="uc-result-value"></div>
        <div class="tg-label" id="uc-to-label"></div>
      </div>
      <div class="tg-table-wrap">
        <table class="tg-table">
          <thead><tr><th>단위</th><th>변환 결과</th></tr></thead>
          <tbody id="uc-all-results"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>
