<?php if(!defined('ABSPATH')){exit;} ?>
<div class="tg-tool-wrap" id="tg-char-counter">
 <div class="tg-card"><label for="cc-text">분석할 텍스트</label><textarea id="cc-text" rows="10" aria-describedby="cc-status" placeholder="텍스트를 입력하거나 붙여넣으세요"></textarea>
 <div class="tg-counter-grid">
 <?php foreach(array('chars'=>'코드포인트 (공백 포함)','chars-ns'=>'코드포인트 (공백 제외)','bytes'=>'UTF-8 바이트','words'=>'공백 구분 어절','sentences'=>'문장 (단순 추정)','paragraphs'=>'빈 줄 구분 문단')as$id=>$label): ?>
 <div class="tg-counter-box"><div class="counter-val" id="cc-<?php echo esc_attr($id); ?>">0</div><div class="counter-lbl"><?php echo esc_html($label); ?></div></div>
 <?php endforeach; ?></div><p id="cc-status" role="status" aria-live="polite">코드포인트 수와 UTF-8 바이트를 구분합니다.</p></div>
 <div class="tg-card"><h2>원고지 단순 환산</h2><p>공백 포함 코드포인트 수를200 또는400으로 나누어 올림한 값입니다. 실제 칸 배치·들여쓰기·문장부호 규칙을 반영하지 않습니다.</p><p>200자: <span id="cc-ms200">0매</span> · 400자: <span id="cc-ms400">0매</span></p></div>
 <noscript>실시간 계산에는 JavaScript가 필요합니다. 위의0은 계산 결과가 아닙니다.</noscript>
</div>
