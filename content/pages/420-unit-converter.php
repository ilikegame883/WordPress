<?php
return <<<'HTML'
<p>길이·질량·온도·넓이·부피·속도·이진 데이터 크기를 환산합니다. 종류와 값을 입력하고 원본·대상 단위를 선택한 뒤 <strong>변환하기</strong> 또는 입력창의Enter를 누르세요. 값·단위·종류를 바꾸거나 단위를 교체하면 이전 결과를 지우며 다시 계산해야 합니다.</p>

[nalkkul_unit_converter]

<h2>재현할 수 있는 예시</h2>
<ul><li>길이: <code>1m → cm</code>는100입니다. 값을2로 고치면 이전100은 지워지고 다시 변환하면200입니다.</li><li>온도: <code>32°F → °C</code>는0입니다. 섭씨는 <code>(화씨−32)×5÷9</code>, 켈빈은 <code>섭씨+273.15</code>로 계산합니다. 온도 차이가 아닌 온도값 환산이며 절대영도보다 낮은 값은 거절합니다.</li><li>데이터: <code>1KiB → B</code>는1024입니다. <code>1MiB → KiB</code>도1024입니다.</li></ul>

<h2>어떤 단위를 사용하나</h2>
<p>인치는0.0254m, 국제마일은1609.344m, 상용파운드는453.59237g을 사용합니다. 온스는 상용파운드의1/16이며 금 거래의 트로이온스가 아닙니다. 톤은1000kg의 미터톤입니다. 평은 기존의 <strong>1평≈3.305785㎡</strong> 근사 계수를 사용하며 공급면적·전용면적이나 부동산 권리 판단 기능이 아닙니다.</p>
<p>부피는 <strong>미국 관습 단위</strong>입니다. 미국 액량갤런 약3785.411784mL, 미국 컵 약236.5882365mL, 큰술 약14.78676478125mL, 작은술 약4.92892159375mL로 계산합니다. 영국식 갤런·한국의200mL컵·영양표시용240mL컵과 다릅니다. 액량과 질량은 직접 변환하지 않으며 재료의 밀도도 계산하지 않습니다.</p>
<p>데이터는1024배의 <strong>KiB·MiB·GiB·TiB</strong>만 제공합니다.1000배의kB·MB·GB·TB와 비트·통신속도는 지원하지 않습니다. 이전 화면의KB·MB 표시는1024배 계산을 뜻했지만 새 화면에서는 혼동을 줄이기 위해 이진 접두어로 명시합니다.</p>

<h2>계산과 결과의 한계</h2>
<p>온도 외 항목은 ‘입력×원본 기준계수÷대상 기준계수’로 환산합니다. 부호 있는 수와 소수·지수 표기를 받을 수 있지만 숫자 뒤 문자·쉼표 포함 값·무한대·수치 범위를 벗어난 값은 받지 않습니다. 음수의 수학적 환산을 현실의 음수 질량·부피가 가능하다는 판단으로 해석하지 마세요.</p>
<p>브라우저 부동소수점으로 계산하고 결과는 최대 유효숫자10자리로 반올림합니다. 작은 값은 지수 표기로 표시할 수 있으며 무제한 정밀도 계산기나 거래·계량 인증이 아닙니다. 원본 단위가 같아도 사용하는 국가·규격이 다르면 결과가 달라질 수 있으므로 용도를 먼저 확인하세요.</p>
<p>기준 대조: <a href="https://www.nist.gov/pml/special-publication-811/nist-guide-si-appendix-b-conversion-factors/nist-guide-si-appendix-b8" target="_blank" rel="noopener noreferrer">NIST 환산계수표</a> · <a href="https://www.nist.gov/pml/special-publication-811/nist-guide-si-footnotes" target="_blank" rel="noopener noreferrer">정의·주석</a> · <a href="https://physics.nist.gov/cuu/Units/binary.html" target="_blank" rel="noopener noreferrer">이진 접두어</a>. 평은 위에 밝힌 별도 근사 계수입니다.</p>
<p>변환 코드에는 입력 전송·저장 기능이 없습니다. 사이트 일반 통계·쿠키는 별도입니다. <a href="/sitemap-page/">생활 도구 모음</a> · <a href="/char-counter/">글자수·UTF-8 계산</a> · <a href="/contact/">오류 문의</a></p>
HTML;
