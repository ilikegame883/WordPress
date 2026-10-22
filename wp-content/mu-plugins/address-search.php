<?php
/**
 * Plugin Name: Thisgun Address Search
 * Description: 우편번호/주소 검색 (Kakao 우편번호 서비스)
 * Author: Nalkkul
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_address]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_address', function () {
    ob_start();
    ?>
    <style>
    /* ── Address Search ── */
    .tg-addr{max-width:800px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-addr *{box-sizing:border-box}
    .tg-addr-hero{background:linear-gradient(135deg,#1565c0 0%,#42a5f5 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-addr-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-addr-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-addr-search-row{display:flex;gap:10px}
    .tg-addr-search-row button{padding:10px 20px;border-radius:10px;font-size:14px;border:none;outline:none;background:#fff;color:#1565c0;font-weight:700;cursor:pointer;min-width:120px;transition:background .2s,transform .1s}
    .tg-addr-search-row button:hover{background:#e3f2fd}
    .tg-addr-search-row button:active{transform:scale(.97)}
    .tg-addr-hint{font-size:12px;color:rgba(255,255,255,.55);margin-top:12px}
    .tg-addr-hint span{display:inline-block;background:rgba(255,255,255,.12);padding:2px 8px;border-radius:6px;margin:2px 4px 2px 0}

    /* Result area */
    .tg-addr-result{display:none}
    .tg-addr-result.active{display:block}
    .tg-addr-card{background:#fff;border-radius:14px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0}
    .tg-addr-card h3{margin:0 0 20px;font-size:18px;font-weight:700;color:#1565c0}
    .tg-addr-row{display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid #f0f0f0}
    .tg-addr-row:last-child{border-bottom:none}
    .tg-addr-label{font-size:13px;font-weight:600;color:#666;min-width:90px;flex-shrink:0}
    .tg-addr-value{font-size:15px;color:#222;flex:1;padding:0 12px;word-break:break-all}
    .tg-addr-copy{padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid #ddd;background:#fafafa;color:#555;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-addr-copy:hover{border-color:#1565c0;color:#1565c0;background:#e3f2fd}
    .tg-addr-copy.copied{border-color:#16a34a;color:#16a34a;background:#e8f5e9}

    /* Empty / initial */
    .tg-addr-empty{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-addr-empty-icon{font-size:48px;margin-bottom:12px;opacity:.4}

    /* Responsive */
    @media(max-width:600px){
        .tg-addr-hero{padding:24px 18px}
        .tg-addr-hero h2{font-size:20px}
        .tg-addr-row{flex-direction:column;align-items:flex-start;gap:8px}
        .tg-addr-label{min-width:auto}
        .tg-addr-value{padding:0}
        .tg-addr-copy{align-self:flex-end}
    }

    /* Dark mode */
    body.dark-mode .tg-addr-hero{background:linear-gradient(135deg,#0d3b7a 0%,#1565c0 100%)}
    body.dark-mode .tg-addr-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-addr-card h3{color:#60a5fa}
    body.dark-mode .tg-addr-row{border-bottom-color:#374151}
    body.dark-mode .tg-addr-label{color:#a1a1aa}
    body.dark-mode .tg-addr-value{color:#e4e4e7}
    body.dark-mode .tg-addr-copy{background:#374151;border-color:#4b5563;color:#d1d5db}
    body.dark-mode .tg-addr-copy:hover{border-color:#60a5fa;color:#60a5fa;background:#1e3a5f}
    body.dark-mode .tg-addr-copy.copied{border-color:#16a34a;color:#4ade80;background:#1b3d2f}
    body.dark-mode .tg-addr-empty{color:#71717a}
    </style>

    <div class="tg-addr">
        <!-- Hero -->
        <div class="tg-addr-hero">
            <h2>우편번호 검색</h2>
            <p>도로명주소, 지번주소, 우편번호를 빠르게 검색하세요</p>
            <div class="tg-addr-search-row">
                <button id="tg-addr-open" type="button">주소 검색하기</button>
            </div>
            <div class="tg-addr-hint">
                예시: <span>강남대로</span><span>테헤란로</span><span>세종대로</span><span>판교역</span>
            </div>
        </div>

        <!-- Result -->
        <p id="tg-addr-status" role="status" aria-live="polite"></p>
        <div class="tg-addr-result" id="tg-addr-result" aria-live="polite">
            <div class="tg-addr-card">
                <h3>검색 결과</h3>
                <div class="tg-addr-row">
                    <span class="tg-addr-label">우편번호</span>
                    <span class="tg-addr-value" id="tg-addr-zip"></span>
                    <button class="tg-addr-copy" data-target="tg-addr-zip" type="button">복사</button>
                </div>
                <div class="tg-addr-row">
                    <span class="tg-addr-label">도로명주소</span>
                    <span class="tg-addr-value" id="tg-addr-road"></span>
                    <button class="tg-addr-copy" data-target="tg-addr-road" type="button">복사</button>
                </div>
                <div class="tg-addr-row">
                    <span class="tg-addr-label">지번주소</span>
                    <span class="tg-addr-value" id="tg-addr-jibun"></span>
                    <button class="tg-addr-copy" data-target="tg-addr-jibun" type="button">복사</button>
                </div>
                <div class="tg-addr-row">
                    <span class="tg-addr-label">영문주소</span>
                    <span class="tg-addr-value" id="tg-addr-eng"></span>
                    <button class="tg-addr-copy" data-target="tg-addr-eng" type="button">복사</button>
                </div>
            </div>
        </div>

        <!-- Initial empty state -->
        <div class="tg-addr-empty" id="tg-addr-empty">
            <div class="tg-addr-empty-icon">&#x1F4ED;</div>
            위의 버튼을 눌러 주소를 검색하세요
        </div>
    </div>

    <script src="https://t1.kakaocdn.net/mapjsapi/bundle/postcode/prod/postcode.v2.js"></script>
    <script>
    (function(){
        var btnOpen    = document.getElementById('tg-addr-open');
        var resultDiv  = document.getElementById('tg-addr-result');
        var emptyDiv   = document.getElementById('tg-addr-empty');
        var elZip      = document.getElementById('tg-addr-zip');
        var elRoad     = document.getElementById('tg-addr-road');
        var elJibun    = document.getElementById('tg-addr-jibun');
        var elEng      = document.getElementById('tg-addr-eng');
        var statusEl   = document.getElementById('tg-addr-status');

        btnOpen.addEventListener('click', function(){
            var provider = window.kakao || window.daum;
            if (!provider || !provider.Postcode) {
                statusEl.textContent = '주소 검색 서비스를 불러오지 못했습니다. 연결을 확인하고 페이지를 새로고침해주세요.';
                return;
            }
            statusEl.textContent = '검색창에서 주소를 선택해주세요. 창이 보이지 않으면 팝업 차단 설정을 확인해주세요.';
            new provider.Postcode({
                oncomplete: function(data) {
                    /* data fields from Daum Postcode API:
                       zonecode, roadAddress, jibunAddress, autoRoadAddress,
                       autoJibunAddress, roadAddressEnglish, jibunAddressEnglish */
                    var zipcode = data.zonecode || '';
                    var road    = data.roadAddress || data.autoRoadAddress || '';
                    var jibun   = data.jibunAddress || data.autoJibunAddress || '';
                    var eng     = data.roadAddressEnglish || data.jibunAddressEnglish || '';

                    elZip.textContent   = zipcode;
                    elRoad.textContent  = road;
                    elJibun.textContent = jibun;
                    elEng.textContent   = eng;

                    resultDiv.classList.add('active');
                    emptyDiv.style.display = 'none';
                    statusEl.textContent = '선택한 주소를 표시했습니다. 상세 동·호수는 별도로 확인해주세요.';
                }
            }).open();
        });

        /* Copy buttons */
        document.querySelectorAll('.tg-addr-copy').forEach(function(btn){
            btn.addEventListener('click', function(){
                var targetId = this.getAttribute('data-target');
                var el = document.getElementById(targetId);
                if(!el || !el.textContent) return;

                var text = el.textContent;
                if(navigator.clipboard && navigator.clipboard.writeText){
                    navigator.clipboard.writeText(text).then(function(){
                        showCopied(btn);
                    }).catch(function(){
                        statusEl.textContent = '복사 권한이 없습니다. 표시된 주소를 직접 선택해 복사해주세요.';
                    });
                } else {
                    /* Fallback */
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.cssText = 'position:fixed;left:-9999px';
                    document.body.appendChild(ta);
                    ta.select();
                    var copied = document.execCommand('copy');
                    document.body.removeChild(ta);
                    if (copied) showCopied(btn);
                    else statusEl.textContent = '복사하지 못했습니다. 표시된 주소를 직접 선택해 복사해주세요.';
                }
            });
        });

        function showCopied(btn){
            var orig = btn.textContent;
            btn.textContent = '복사됨!';
            btn.classList.add('copied');
            setTimeout(function(){
                btn.textContent = orig;
                btn.classList.remove('copied');
            }, 1500);
        }
    })();
    </script>
    <?php
    return ob_get_clean();
} );
