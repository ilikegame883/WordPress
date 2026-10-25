<?php
if(!defined('ABSPATH')){http_response_code(404);exit;}
$instance=wp_unique_id('nalkkul-whois-');
?>
<section class="tg-whois-wrap" id="<?php echo esc_attr($instance); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('nalkkul_whois_nonce')); ?>" aria-label="도메인 등록정보·IPv4 할당정보 조회">
<style>
.tg-whois-wrap{max-width:800px;margin:24px auto;padding:24px;background:#0a0a1a;color:#e0e0e0;border-radius:12px;overflow-wrap:anywhere}
.tg-whois-wrap *{box-sizing:border-box}.tg-whois-wrap h2,.tg-whois-wrap h3,.tg-whois-wrap h4{color:#00ff88}.tg-whois-wrap a{color:#8cd7ff}
.tg-whois-wrap form{display:grid;gap:12px;margin:20px 0}.tg-whois-wrap label{display:block}.tg-whois-wrap input{display:block;width:100%;min-width:0;padding:12px;font:inherit;color:#e0e0e0;background:#17172e;border:1px solid #9eaec2;border-radius:6px}
.tg-whois-wrap input::placeholder{color:#b6bccb}.tg-whois-wrap button{padding:12px;font:inherit;cursor:pointer;background:#00ff88;color:#0a0a1a;border-radius:6px;border:0}.tg-whois-wrap button:disabled{opacity:.6;cursor:wait}
.tg-whois-wrap input:focus-visible,.tg-whois-wrap button:focus-visible{outline:3px solid #8cd7ff;outline-offset:3px}
.tg-whois-wrap .whois-error{color:#ffabab}.tg-whois-wrap dd{margin:0 0 12px;white-space:pre-line}.tg-whois-wrap dt{color:#b6bccb}.tg-whois-wrap [hidden]{display:none!important}
@media(max-width:600px){.tg-whois-wrap{padding:16px}}
</style>
<h2>도메인 등록정보·공인 IPv4 할당정보</h2>
<p>국가 도메인(.kr·.한국)과 공인 IPv4를 조회합니다. .com·.net·IPv6·AS번호·DNS 실시간 질의는 지원하지 않습니다. 개인 신원·실제 위치·사이트 안전성·도메인 구매 가능 여부는 판단하지 않습니다.</p>
<form data-kind="domain" novalidate>
<h3>도메인 조회</h3>
<label>도메인 (.kr·.한국)
<input name="query" type="text" maxlength="1000" placeholder="예: kisa.or.kr" autocomplete="off" autocapitalize="none" spellcheck="false" required>
</label>
<button type="submit">도메인 조회</button>
<div class="whois-status" role="status" aria-live="polite"></div>
<div class="whois-output" hidden></div>
</form>
<form data-kind="ip" novalidate>
<h3>공인 IPv4 조회</h3>
<label>IPv4 주소
<input name="query" type="text" maxlength="15" placeholder="예: 202.30.50.51" autocomplete="off" inputmode="decimal" spellcheck="false" required>
</label>
<button type="submit">IPv4 조회</button>
<div class="whois-status" role="status" aria-live="polite"></div>
<div class="whois-output" hidden></div>
</form>
<p>한국인터넷진흥원 WHOIS 원자료 중 기술·기관 정보만 표시합니다. 등록인·관리자의 이름·연락처는 표시하거나 새 캐시에 저장하지 않습니다. 기관 주소는 IP 할당 원자료의 주소이며 사용자의 위치가 아닙니다.</p>
<noscript><p>조회에는 JavaScript가 필요합니다. 아래 공식 WHOIS와 사용 안내를 이용할 수 있습니다.</p></noscript>
</section>
<script>
<?php echo file_get_contents(dirname(__DIR__).'/assets/whois.js'); // Local versioned source only. ?>
</script>
