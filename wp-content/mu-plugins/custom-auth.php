<?php
/**
 * Plugin Name: Custom Auth System
 * Description: 커스텀 로그인/회원가입/프로필 시스템
 * Author: ThisGun
 * Version: 1.0.0
 */

if (!defined('ABSPATH')) exit;

class ThisGun_Custom_Auth {

    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Shortcodes
        add_shortcode('thisgun_login', [$this, 'render_login']);
        add_shortcode('thisgun_register', [$this, 'render_register']);
        add_shortcode('thisgun_reset_password', [$this, 'render_reset_password']);
        add_shortcode('thisgun_profile', [$this, 'render_profile']);

        // AJAX handlers
        add_action('wp_ajax_nopriv_thisgun_login', [$this, 'ajax_login']);
        add_action('wp_ajax_nopriv_thisgun_register', [$this, 'ajax_register']);
        add_action('wp_ajax_nopriv_thisgun_reset_password', [$this, 'ajax_reset_password']);
        add_action('wp_ajax_nopriv_thisgun_reset_password_confirm', [$this, 'ajax_reset_password_confirm']);
        add_action('wp_ajax_thisgun_update_profile', [$this, 'ajax_update_profile']);
        add_action('wp_ajax_thisgun_change_password', [$this, 'ajax_change_password']);

        // Redirects
        add_action('init', [$this, 'handle_redirects']);
        add_filter('login_url', [$this, 'custom_login_url'], 10, 3);
        add_filter('register_url', [$this, 'custom_register_url']);
        add_filter('logout_redirect', [$this, 'custom_logout_redirect'], 10, 3);
        add_filter('lostpassword_url', [$this, 'custom_lostpassword_url'], 10, 2);

        // Header buttons (disabled - using sidebar widget instead)
        // add_action('wp_head', [$this, 'output_header_styles']);
        // add_action('wp_footer', [$this, 'output_header_buttons']);

        // Handle password reset link from email
        add_action('init', [$this, 'handle_password_reset_link']);

        // 한글 사용자명 허용
        add_filter('sanitize_user', [$this, 'allow_korean_username'], 10, 3);
    }

    public function allow_korean_username($username, $raw_username, $strict) {
        if ($strict) {
            // 영문, 숫자, 한글만 허용
            $username = preg_replace('/[^a-zA-Z0-9\x{AC00}-\x{D7A3}]/u', '', $raw_username);
        }
        return $username;
    }

    // ─────────────────────────────────────────────────
    // CSS Styles (shared)
    // ─────────────────────────────────────────────────

    private function get_auth_styles() {
        return '
<style>
/* Auth Card Container */
.tg-auth-wrap {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    min-height: 60vh;
    padding: 40px 20px;
    background: #f5f7fa;
}
.tg-auth-card {
    width: 100%;
    max-width: 450px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    padding: 40px 36px;
    animation: tgFadeIn 0.4s ease;
}
@keyframes tgFadeIn {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
.tg-auth-card h2 {
    text-align: center;
    font-size: 24px;
    font-weight: 700;
    color: #222;
    margin: 0 0 8px;
}
.tg-auth-card .tg-subtitle {
    text-align: center;
    color: #888;
    font-size: 14px;
    margin: 0 0 28px;
}

/* Form Groups */
.tg-form-group {
    margin-bottom: 18px;
    position: relative;
}
.tg-form-group label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #444;
    margin-bottom: 6px;
}
.tg-input-wrap {
    position: relative;
}
.tg-input-wrap .tg-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 16px;
    pointer-events: none;
    z-index: 1;
}
.tg-input-wrap input[type="text"],
.tg-input-wrap input[type="email"],
.tg-input-wrap input[type="password"] {
    width: 100%;
    padding: 12px 14px 12px 42px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-size: 15px;
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
    background: #fafafa;
    box-sizing: border-box;
}
.tg-input-wrap input:focus {
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52,152,219,0.12);
    background: #fff;
}
.tg-input-wrap input.tg-error {
    border-color: #e74c3c;
    box-shadow: 0 0 0 3px rgba(231,76,60,0.1);
}
.tg-input-wrap input.tg-success {
    border-color: #2ecc71;
}
.tg-field-msg {
    font-size: 12px;
    margin-top: 4px;
    min-height: 16px;
}
.tg-field-msg.error { color: #e74c3c; }
.tg-field-msg.success { color: #2ecc71; }

/* Password toggle */
.tg-pw-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    font-size: 18px;
    color: #999;
    padding: 0;
    line-height: 1;
    z-index: 2;
}
.tg-pw-toggle:hover { color: #555; }

/* Password strength */
.tg-pw-strength {
    margin-top: 6px;
    height: 4px;
    border-radius: 2px;
    background: #eee;
    overflow: hidden;
}
.tg-pw-strength-bar {
    height: 100%;
    width: 0;
    border-radius: 2px;
    transition: width 0.3s, background 0.3s;
}
.tg-pw-strength-text {
    font-size: 11px;
    margin-top: 3px;
    color: #999;
}

/* Checkbox */
.tg-checkbox-group {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 12px;
}
.tg-checkbox-group input[type="checkbox"] {
    margin-top: 3px;
    accent-color: #3498db;
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}
.tg-checkbox-group label {
    font-size: 13px;
    color: #555;
    margin-bottom: 0;
    font-weight: 400;
    cursor: pointer;
}
.tg-checkbox-group a {
    color: #3498db;
    text-decoration: underline;
}

/* Submit Button */
.tg-submit-btn {
    width: 100%;
    padding: 14px;
    background: #3498db;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
    margin-top: 8px;
}
.tg-submit-btn:hover { background: #2980b9; }
.tg-submit-btn:active { transform: scale(0.98); }
.tg-submit-btn:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
}
.tg-submit-btn .tg-spinner {
    display: inline-block;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: #fff;
    border-radius: 50%;
    animation: tgSpin 0.6s linear infinite;
    vertical-align: middle;
    margin-right: 8px;
}
@keyframes tgSpin {
    to { transform: rotate(360deg); }
}

/* Divider */
.tg-divider {
    display: flex;
    align-items: center;
    margin: 24px 0;
    color: #bbb;
    font-size: 13px;
}
.tg-divider::before,
.tg-divider::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #e0e0e0;
}
.tg-divider span {
    padding: 0 14px;
}

/* Social Buttons */
.tg-social-btns {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.tg-social-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 12px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: 2px solid transparent;
    transition: opacity 0.2s, transform 0.1s;
}
.tg-social-btn:hover { opacity: 0.9; }
.tg-social-btn:active { transform: scale(0.98); }
.tg-social-btn .tg-social-icon {
    width: 24px;
    height: 24px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 14px;
    flex-shrink: 0;
}
.tg-social-kakao {
    background: #FEE500;
    color: #3C1E1E;
}
.tg-social-kakao .tg-social-icon {
    background: #3C1E1E;
    color: #FEE500;
}
.tg-social-naver {
    background: #03C75A;
    color: #fff;
}
.tg-social-naver .tg-social-icon {
    background: rgba(255,255,255,0.25);
    color: #fff;
}
.tg-social-google {
    background: #fff;
    color: #444;
    border-color: #ddd;
}
.tg-social-google .tg-social-icon {
    background: transparent;
    font-weight: 900;
    font-size: 16px;
}
.tg-social-google .tg-g-r { color: #EA4335; }
.tg-social-google .tg-g-b { color: #4285F4; }
.tg-social-google .tg-g-y { color: #FBBC05; }
.tg-social-google .tg-g-g { color: #34A853; }

/* Bottom Links */
.tg-auth-links {
    text-align: center;
    margin-top: 22px;
    font-size: 14px;
    color: #888;
}
.tg-auth-links a {
    color: #3498db;
    font-weight: 600;
    text-decoration: none;
}
.tg-auth-links a:hover { text-decoration: underline; }

/* Alert Messages */
.tg-alert {
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 18px;
    display: none;
}
.tg-alert.show { display: block; animation: tgFadeIn 0.3s ease; }
.tg-alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.tg-alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.tg-alert-info {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

/* Modal */
.tg-modal-overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 99999;
    animation: tgFadeIn 0.2s ease;
}
.tg-modal-box {
    background: #fff;
    border-radius: 16px;
    padding: 32px;
    max-width: 360px;
    width: 90%;
    text-align: center;
    box-shadow: 0 8px 32px rgba(0,0,0,0.15);
}
.tg-modal-box .tg-modal-icon {
    font-size: 48px;
    margin-bottom: 12px;
}
.tg-modal-box p {
    font-size: 15px;
    color: #444;
    margin: 0 0 20px;
    line-height: 1.6;
}
.tg-modal-close {
    padding: 10px 32px;
    background: #3498db;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

/* Profile Page */
.tg-profile-wrap {
    display: flex;
    justify-content: center;
    padding: 40px 20px;
    background: #f5f7fa;
}
.tg-profile-card {
    width: 100%;
    max-width: 600px;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    padding: 40px 36px;
    animation: tgFadeIn 0.4s ease;
}
.tg-profile-header {
    text-align: center;
    margin-bottom: 32px;
}
.tg-profile-avatar {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    border: 4px solid #3498db;
    margin: 0 auto 16px;
    display: block;
}
.tg-profile-name {
    font-size: 22px;
    font-weight: 700;
    color: #222;
    margin: 0 0 4px;
}
.tg-profile-email {
    color: #888;
    font-size: 14px;
}
.tg-profile-meta {
    font-size: 13px;
    color: #aaa;
    margin-top: 4px;
}
.tg-profile-section {
    margin-bottom: 28px;
}
.tg-profile-section h3 {
    font-size: 16px;
    font-weight: 700;
    color: #333;
    margin: 0 0 16px;
    padding-bottom: 8px;
    border-bottom: 2px solid #f0f0f0;
}
.tg-profile-section .tg-form-group label {
    font-weight: 600;
}
.tg-profile-btn {
    padding: 10px 24px;
    background: #3498db;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
}
.tg-profile-btn:hover { background: #2980b9; }
.tg-profile-btn:disabled { background: #bdc3c7; cursor: not-allowed; }
.tg-profile-btn.tg-btn-danger {
    background: #e74c3c;
}
.tg-profile-btn.tg-btn-danger:hover { background: #c0392b; }

/* History Table */
.tg-history-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.tg-history-table th {
    background: #f8f9fa;
    padding: 10px 12px;
    text-align: left;
    font-weight: 600;
    color: #555;
    border-bottom: 2px solid #e0e0e0;
}
.tg-history-table td {
    padding: 10px 12px;
    border-bottom: 1px solid #f0f0f0;
    color: #444;
}
.tg-history-table tr:hover td { background: #f8f9fa; }
.tg-history-empty {
    text-align: center;
    color: #aaa;
    padding: 24px;
    font-size: 14px;
}
.tg-history-badge {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}
.tg-badge-tarot { background: #e8daef; color: #6c3483; }
.tg-badge-saju { background: #d5f5e3; color: #1e8449; }
.tg-badge-gunghap { background: #fadbd8; color: #c0392b; }

/* Responsive */
@media (max-width: 520px) {
    .tg-auth-card, .tg-profile-card {
        padding: 28px 20px;
        border-radius: 12px;
    }
    .tg-auth-card h2 { font-size: 20px; }
    .tg-history-table { font-size: 12px; }
    .tg-history-table th, .tg-history-table td {
        padding: 8px 6px;
    }
}

/* Password reset steps */
.tg-step { display: none; }
.tg-step.active { display: block; }
</style>';
    }

    // ─────────────────────────────────────────────────
    // Social Login Buttons HTML (shared)
    // ─────────────────────────────────────────────────

    private function get_social_buttons_html() {
        return '
<div class="tg-divider"><span>또는</span></div>
<div class="tg-social-btns">
    <button type="button" class="tg-social-btn tg-social-kakao" onclick="tgSocialNotReady()">
        <span class="tg-social-icon">K</span> 카카오로 계속하기
    </button>
    <button type="button" class="tg-social-btn tg-social-naver" onclick="tgSocialNotReady()">
        <span class="tg-social-icon">N</span> 네이버로 계속하기
    </button>
    <button type="button" class="tg-social-btn tg-social-google" onclick="tgSocialNotReady()">
        <span class="tg-social-icon"><span class="tg-g-b">G</span></span> Google로 계속하기
    </button>
</div>';
    }

    // ─────────────────────────────────────────────────
    // Shared JS Utilities
    // ─────────────────────────────────────────────────

    private function get_shared_js() {
        $ajax_url = admin_url('admin-ajax.php');
        return '
<script>
var tgAjaxUrl = "' . esc_url($ajax_url) . '";

function tgSocialNotReady() {
    var overlay = document.createElement("div");
    overlay.className = "tg-modal-overlay";
    overlay.innerHTML = \'<div class="tg-modal-box">\' +
        \'<div class="tg-modal-icon">\xF0\x9F\x9A\xA7</div>\' +
        \'<p>소셜 로그인은 준비 중입니다.<br>이메일로 가입해 주세요!</p>\' +
        \'<button class="tg-modal-close" onclick="this.closest(\\\'.tg-modal-overlay\\\').remove()">확인</button>\' +
        \'</div>\';
    document.body.appendChild(overlay);
    overlay.addEventListener("click", function(e) {
        if (e.target === overlay) overlay.remove();
    });
}

function tgShowAlert(containerId, type, msg) {
    var el = document.getElementById(containerId);
    if (!el) return;
    el.className = "tg-alert tg-alert-" + type + " show";
    el.textContent = msg;
}
function tgHideAlert(containerId) {
    var el = document.getElementById(containerId);
    if (el) { el.className = "tg-alert"; el.textContent = ""; }
}

function tgTogglePassword(btn) {
    var input = btn.parentElement.querySelector("input");
    if (input.type === "password") {
        input.type = "text";
        btn.textContent = "\xF0\x9F\x99\x88";
    } else {
        input.type = "password";
        btn.textContent = "\xF0\x9F\x91\x81";
    }
}

function tgCheckPwStrength(val) {
    var score = 0;
    if (val.length >= 8) score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var pct, color, text;
    if (score <= 2) { pct = 25; color = "#e74c3c"; text = "약함"; }
    else if (score <= 3) { pct = 50; color = "#f39c12"; text = "보통"; }
    else if (score <= 4) { pct = 75; color = "#f1c40f"; text = "양호"; }
    else { pct = 100; color = "#2ecc71"; text = "강함"; }

    return { pct: pct, color: color, text: text, score: score };
}
</script>';
    }

    // ─────────────────────────────────────────────────
    // [thisgun_login] Shortcode
    // ─────────────────────────────────────────────────

    public function render_login() {
        if (is_user_logged_in()) {
            return '<div class="tg-auth-wrap"><div class="tg-auth-card" style="text-align:center;">
                <h2>이미 로그인되어 있습니다</h2>
                <p style="color:#888;margin:16px 0;">
                    <a href="' . esc_url(home_url('/my-profile/')) . '" style="color:#3498db;font-weight:600;">내 프로필</a>로 이동하거나
                    <a href="' . esc_url(wp_logout_url(home_url('/login/'))) . '" style="color:#e74c3c;font-weight:600;">로그아웃</a> 하세요.
                </p>
            </div></div>';
        }

        $nonce = wp_create_nonce('thisgun_login_nonce');
        $register_url = home_url('/register/');
        $reset_url = home_url('/reset-password/');

        ob_start();
        echo $this->get_auth_styles();
        ?>
<div class="tg-auth-wrap">
<div class="tg-auth-card">
    <h2>로그인</h2>
    <p class="tg-subtitle">무엇이든알아보자에 오신 것을 환영합니다</p>

    <div id="tg-login-alert" class="tg-alert"></div>

    <form id="tg-login-form" autocomplete="on">
        <div class="tg-form-group">
            <label for="tg-login-user">아이디 또는 이메일</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">👤</span>
                <input type="text" id="tg-login-user" name="user_login" required autocomplete="username" placeholder="아이디 또는 이메일을 입력하세요">
            </div>
        </div>

        <div class="tg-form-group">
            <label for="tg-login-pass">비밀번호</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">🔒</span>
                <input type="password" id="tg-login-pass" name="user_pass" required autocomplete="current-password" placeholder="비밀번호를 입력하세요">
                <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
            </div>
        </div>

        <div class="tg-checkbox-group">
            <input type="checkbox" id="tg-login-remember" name="remember" value="1">
            <label for="tg-login-remember">로그인 상태 유지</label>
        </div>

        <button type="submit" class="tg-submit-btn" id="tg-login-submit">로그인</button>
    </form>

    <?php echo $this->get_social_buttons_html(); ?>

    <div class="tg-auth-links">
        <a href="<?php echo esc_url($reset_url); ?>">비밀번호를 잊으셨나요?</a>
        <br><br>
        계정이 없으신가요? <a href="<?php echo esc_url($register_url); ?>">회원가입</a>
    </div>
</div>
</div>

<?php echo $this->get_shared_js(); ?>
<script>
(function(){
    var form = document.getElementById("tg-login-form");
    if (!form) return;

    form.addEventListener("submit", function(e) {
        e.preventDefault();
        tgHideAlert("tg-login-alert");

        var btn = document.getElementById("tg-login-submit");
        var origText = btn.textContent;
        btn.disabled = true;
        btn.innerHTML = '<span class="tg-spinner"></span> 로그인 중...';

        var fd = new FormData();
        fd.append("action", "thisgun_login");
        fd.append("nonce", "<?php echo $nonce; ?>");
        fd.append("user_login", document.getElementById("tg-login-user").value.trim());
        fd.append("user_pass", document.getElementById("tg-login-pass").value);
        fd.append("remember", document.getElementById("tg-login-remember").checked ? "1" : "0");

        fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (data.success) {
                tgShowAlert("tg-login-alert", "success", data.data.message);
                setTimeout(function(){
                    var params = new URLSearchParams(window.location.search);
                    var redirect = params.get("redirect_to") || "<?php echo esc_url(home_url('/')); ?>";
                    window.location.href = redirect;
                }, 800);
            } else {
                tgShowAlert("tg-login-alert", "error", data.data.message);
                btn.disabled = false;
                btn.textContent = origText;
            }
        })
        .catch(function(){
            tgShowAlert("tg-login-alert", "error", "네트워크 오류가 발생했습니다. 다시 시도해주세요.");
            btn.disabled = false;
            btn.textContent = origText;
        });
    });
})();
</script>
        <?php
        return ob_get_clean();
    }

    // ─────────────────────────────────────────────────
    // [thisgun_register] Shortcode
    // ─────────────────────────────────────────────────

    public function render_register() {
        if (is_user_logged_in()) {
            return '<div class="tg-auth-wrap"><div class="tg-auth-card" style="text-align:center;">
                <h2>이미 로그인되어 있습니다</h2>
                <p style="color:#888;margin:16px 0;">
                    <a href="' . esc_url(home_url('/')) . '" style="color:#3498db;font-weight:600;">홈으로 이동</a>
                </p>
            </div></div>';
        }

        $nonce = wp_create_nonce('thisgun_register_nonce');
        $login_url = home_url('/login/');
        $terms_url = home_url('/이용약관/');
        $privacy_url = home_url('/개인정보처리방침/');
        $captcha_enabled = defined('THISGUN_RECAPTCHA_SITE_KEY') && THISGUN_RECAPTCHA_SITE_KEY;

        ob_start();
        if ($captcha_enabled) {
            echo '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
        }
        echo $this->get_auth_styles();
        ?>
<div class="tg-auth-wrap">
<div class="tg-auth-card">
    <h2>회원가입</h2>
    <p class="tg-subtitle">무엇이든알아보자 회원이 되어보세요</p>

    <div id="tg-reg-alert" class="tg-alert"></div>

    <form id="tg-reg-form" autocomplete="on">
        <div class="tg-form-group">
            <label for="tg-reg-username">사용자명</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">👤</span>
                <input type="text" id="tg-reg-username" name="username" required autocomplete="username" placeholder="3~20자, 영문/한글/숫자">
            </div>
            <div class="tg-field-msg" id="tg-reg-username-msg"></div>
        </div>

        <div class="tg-form-group">
            <label for="tg-reg-email">이메일</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">📧</span>
                <input type="email" id="tg-reg-email" name="email" required autocomplete="email" placeholder="example@email.com">
            </div>
            <div class="tg-field-msg" id="tg-reg-email-msg"></div>
        </div>

        <div class="tg-form-group">
            <label for="tg-reg-password">비밀번호</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">🔒</span>
                <input type="password" id="tg-reg-password" name="password" required autocomplete="new-password" placeholder="8자 이상">
                <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
            </div>
            <div class="tg-pw-strength"><div class="tg-pw-strength-bar" id="tg-reg-pw-bar"></div></div>
            <div class="tg-pw-strength-text" id="tg-reg-pw-text"></div>
        </div>

        <div class="tg-form-group">
            <label for="tg-reg-password2">비밀번호 확인</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">🔒</span>
                <input type="password" id="tg-reg-password2" name="password2" required autocomplete="new-password" placeholder="비밀번호를 다시 입력하세요">
                <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
            </div>
            <div class="tg-field-msg" id="tg-reg-pw2-msg"></div>
        </div>

        <div class="tg-form-group">
            <label for="tg-reg-nickname">닉네임</label>
            <div class="tg-input-wrap">
                <span class="tg-icon">✏️</span>
                <input type="text" id="tg-reg-nickname" name="nickname" required placeholder="사이트에서 표시될 이름">
            </div>
        </div>

        <div class="tg-checkbox-group">
            <input type="checkbox" id="tg-reg-terms" required>
            <label for="tg-reg-terms"><a href="<?php echo esc_url($terms_url); ?>" target="_blank">이용약관</a>에 동의합니다 (필수)</label>
        </div>
        <div class="tg-checkbox-group">
            <input type="checkbox" id="tg-reg-privacy" required>
            <label for="tg-reg-privacy"><a href="<?php echo esc_url($privacy_url); ?>" target="_blank">개인정보처리방침</a>에 동의합니다 (필수)</label>
        </div>

        <?php if ( defined('THISGUN_RECAPTCHA_SITE_KEY') && THISGUN_RECAPTCHA_SITE_KEY ) : ?>
        <div class="tg-form-group tg-captcha-group">
            <label>보안 인증</label>
            <div class="g-recaptcha" id="tg-recaptcha" data-sitekey="<?php echo esc_attr(THISGUN_RECAPTCHA_SITE_KEY); ?>"></div>
            <div class="tg-field-msg" id="tg-captcha-msg"></div>
        </div>
        <?php endif; ?>

        <button type="submit" class="tg-submit-btn" id="tg-reg-submit">회원가입</button>
    </form>

    <?php echo $this->get_social_buttons_html(); ?>

    <div class="tg-auth-links">
        이미 회원이신가요? <a href="<?php echo esc_url($login_url); ?>">로그인</a>
    </div>
</div>
</div>

<?php echo $this->get_shared_js(); ?>
<script>
(function(){
    // Password strength meter
    var pwInput = document.getElementById("tg-reg-password");
    var pwBar = document.getElementById("tg-reg-pw-bar");
    var pwText = document.getElementById("tg-reg-pw-text");
    if (pwInput) {
        pwInput.addEventListener("input", function(){
            var val = this.value;
            if (!val) { pwBar.style.width="0"; pwText.textContent=""; return; }
            var s = tgCheckPwStrength(val);
            pwBar.style.width = s.pct + "%";
            pwBar.style.background = s.color;
            pwText.textContent = "비밀번호 강도: " + s.text;
            pwText.style.color = s.color;
        });
    }

    // Password match check
    var pw2Input = document.getElementById("tg-reg-password2");
    var pw2Msg = document.getElementById("tg-reg-pw2-msg");
    if (pw2Input) {
        pw2Input.addEventListener("input", function(){
            if (!this.value) { pw2Msg.textContent=""; pw2Input.classList.remove("tg-error","tg-success"); return; }
            if (this.value === pwInput.value) {
                pw2Msg.textContent = "비밀번호가 일치합니다";
                pw2Msg.className = "tg-field-msg success";
                pw2Input.classList.remove("tg-error");
                pw2Input.classList.add("tg-success");
            } else {
                pw2Msg.textContent = "비밀번호가 일치하지 않습니다";
                pw2Msg.className = "tg-field-msg error";
                pw2Input.classList.remove("tg-success");
                pw2Input.classList.add("tg-error");
            }
        });
    }

    // Username validation
    var unInput = document.getElementById("tg-reg-username");
    var unMsg = document.getElementById("tg-reg-username-msg");
    if (unInput) {
        unInput.addEventListener("input", function(){
            var v = this.value.trim();
            if (!v) { unMsg.textContent=""; unInput.classList.remove("tg-error","tg-success"); return; }
            var re = /^[a-zA-Z0-9\uAC00-\uD7A3]{3,20}$/;
            if (!re.test(v)) {
                unMsg.textContent = "3~20자, 영문/한글/숫자만 가능합니다";
                unMsg.className = "tg-field-msg error";
                unInput.classList.add("tg-error");
                unInput.classList.remove("tg-success");
            } else {
                unMsg.textContent = "";
                unInput.classList.remove("tg-error");
                unInput.classList.add("tg-success");
            }
        });
    }

    // Email validation
    var emInput = document.getElementById("tg-reg-email");
    var emMsg = document.getElementById("tg-reg-email-msg");
    if (emInput) {
        emInput.addEventListener("input", function(){
            var v = this.value.trim();
            if (!v) { emMsg.textContent=""; emInput.classList.remove("tg-error","tg-success"); return; }
            var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!re.test(v)) {
                emMsg.textContent = "올바른 이메일 형식이 아닙니다";
                emMsg.className = "tg-field-msg error";
                emInput.classList.add("tg-error");
                emInput.classList.remove("tg-success");
            } else {
                emMsg.textContent = "";
                emInput.classList.remove("tg-error");
                emInput.classList.add("tg-success");
            }
        });
    }

    // Form submit
    var form = document.getElementById("tg-reg-form");
    if (!form) return;

    form.addEventListener("submit", function(e) {
        e.preventDefault();
        tgHideAlert("tg-reg-alert");

        var username = document.getElementById("tg-reg-username").value.trim();
        var email = document.getElementById("tg-reg-email").value.trim();
        var password = document.getElementById("tg-reg-password").value;
        var password2 = document.getElementById("tg-reg-password2").value;
        var nickname = document.getElementById("tg-reg-nickname").value.trim();
        var terms = document.getElementById("tg-reg-terms").checked;
        var privacy = document.getElementById("tg-reg-privacy").checked;

        // Client-side validation
        var unRe = /^[a-zA-Z0-9\uAC00-\uD7A3]{3,20}$/;
        if (!unRe.test(username)) {
            tgShowAlert("tg-reg-alert", "error", "사용자명은 3~20자, 영문/한글/숫자만 가능합니다.");
            return;
        }
        var emRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emRe.test(email)) {
            tgShowAlert("tg-reg-alert", "error", "올바른 이메일 주소를 입력해주세요.");
            return;
        }
        if (password.length < 8) {
            tgShowAlert("tg-reg-alert", "error", "비밀번호는 최소 8자 이상이어야 합니다.");
            return;
        }
        if (password !== password2) {
            tgShowAlert("tg-reg-alert", "error", "비밀번호가 일치하지 않습니다.");
            return;
        }
        if (!nickname) {
            tgShowAlert("tg-reg-alert", "error", "닉네임을 입력해주세요.");
            return;
        }
        if (!terms) {
            tgShowAlert("tg-reg-alert", "error", "이용약관에 동의해주세요.");
            return;
        }
        if (!privacy) {
            tgShowAlert("tg-reg-alert", "error", "개인정보처리방침에 동의해주세요.");
            return;
        }

        // reCAPTCHA 검증
        var captchaResponse = "";
        <?php if ($captcha_enabled) : ?>
        if (typeof grecaptcha !== "undefined") {
            captchaResponse = grecaptcha.getResponse();
            if (!captchaResponse) {
                tgShowAlert("tg-reg-alert", "error", "보안 인증(reCAPTCHA)을 완료해주세요.");
                return;
            }
        }
        <?php endif; ?>

        var btn = document.getElementById("tg-reg-submit");
        var origText = btn.textContent;
        btn.disabled = true;
        btn.innerHTML = '<span class="tg-spinner"></span> 가입 중...';

        var fd = new FormData();
        fd.append("action", "thisgun_register");
        fd.append("nonce", "<?php echo $nonce; ?>");
        fd.append("username", username);
        fd.append("email", email);
        fd.append("password", password);
        fd.append("password2", password2);
        fd.append("nickname", nickname);
        if (captchaResponse) fd.append("g-recaptcha-response", captchaResponse);

        fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (data.success) {
                tgShowAlert("tg-reg-alert", "success", data.data.message);
                setTimeout(function(){
                    window.location.href = "<?php echo esc_url(home_url('/')); ?>";
                }, 1200);
            } else {
                tgShowAlert("tg-reg-alert", "error", data.data.message);
                btn.disabled = false;
                btn.textContent = origText;
                if (typeof grecaptcha !== "undefined") grecaptcha.reset();
            }
        })
        .catch(function(){
            tgShowAlert("tg-reg-alert", "error", "네트워크 오류가 발생했습니다. 다시 시도해주세요.");
            btn.disabled = false;
            btn.textContent = origText;
            if (typeof grecaptcha !== "undefined") grecaptcha.reset();
        });
    });
})();
</script>
        <?php
        return ob_get_clean();
    }

    // ─────────────────────────────────────────────────
    // [thisgun_reset_password] Shortcode
    // ─────────────────────────────────────────────────

    public function render_reset_password() {
        if (is_user_logged_in()) {
            return '<div class="tg-auth-wrap"><div class="tg-auth-card" style="text-align:center;">
                <h2>이미 로그인되어 있습니다</h2>
                <p style="color:#888;margin:16px 0;">
                    <a href="' . esc_url(home_url('/my-profile/')) . '" style="color:#3498db;font-weight:600;">내 프로필</a>에서 비밀번호를 변경하세요.
                </p>
            </div></div>';
        }

        $nonce = wp_create_nonce('thisgun_reset_nonce');
        $login_url = home_url('/login/');

        // Check if this is step 2 (reset link from email)
        $reset_key = isset($_GET['key']) ? sanitize_text_field($_GET['key']) : '';
        $reset_login = isset($_GET['login']) ? sanitize_text_field($_GET['login']) : '';
        $is_step2 = !empty($reset_key) && !empty($reset_login);

        ob_start();
        echo $this->get_auth_styles();
        ?>
<div class="tg-auth-wrap">
<div class="tg-auth-card">
    <h2>비밀번호 재설정</h2>

    <!-- Step 1: Request reset email -->
    <div id="tg-reset-step1" class="tg-step <?php echo !$is_step2 ? 'active' : ''; ?>">
        <p class="tg-subtitle">가입 시 사용한 이메일을 입력하시면 비밀번호 재설정 링크를 보내드립니다.</p>
        <div id="tg-reset-alert" class="tg-alert"></div>
        <form id="tg-reset-form">
            <div class="tg-form-group">
                <label for="tg-reset-email">이메일</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">📧</span>
                    <input type="email" id="tg-reset-email" name="email" required placeholder="가입한 이메일 주소">
                </div>
            </div>
            <button type="submit" class="tg-submit-btn" id="tg-reset-submit">재설정 링크 보내기</button>
        </form>
    </div>

    <!-- Step 2: Set new password (from email link) -->
    <div id="tg-reset-step2" class="tg-step <?php echo $is_step2 ? 'active' : ''; ?>">
        <p class="tg-subtitle">새로운 비밀번호를 입력해주세요.</p>
        <div id="tg-reset2-alert" class="tg-alert"></div>
        <form id="tg-reset2-form">
            <input type="hidden" id="tg-reset-key" value="<?php echo esc_attr($reset_key); ?>">
            <input type="hidden" id="tg-reset-login" value="<?php echo esc_attr($reset_login); ?>">
            <div class="tg-form-group">
                <label for="tg-reset-newpw">새 비밀번호</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">🔒</span>
                    <input type="password" id="tg-reset-newpw" name="new_password" required placeholder="8자 이상의 새 비밀번호">
                    <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
                </div>
                <div class="tg-pw-strength"><div class="tg-pw-strength-bar" id="tg-reset-pw-bar"></div></div>
                <div class="tg-pw-strength-text" id="tg-reset-pw-text"></div>
            </div>
            <div class="tg-form-group">
                <label for="tg-reset-newpw2">새 비밀번호 확인</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">🔒</span>
                    <input type="password" id="tg-reset-newpw2" name="new_password2" required placeholder="새 비밀번호를 다시 입력">
                    <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
                </div>
                <div class="tg-field-msg" id="tg-reset-pw2-msg"></div>
            </div>
            <button type="submit" class="tg-submit-btn" id="tg-reset2-submit">비밀번호 변경</button>
        </form>
    </div>

    <div class="tg-auth-links">
        <a href="<?php echo esc_url($login_url); ?>">로그인으로 돌아가기</a>
    </div>
</div>
</div>

<?php echo $this->get_shared_js(); ?>
<script>
(function(){
    // Step 2 password strength
    var pw2Input = document.getElementById("tg-reset-newpw");
    var pw2Bar = document.getElementById("tg-reset-pw-bar");
    var pw2Text = document.getElementById("tg-reset-pw-text");
    if (pw2Input) {
        pw2Input.addEventListener("input", function(){
            var val = this.value;
            if (!val) { pw2Bar.style.width="0"; pw2Text.textContent=""; return; }
            var s = tgCheckPwStrength(val);
            pw2Bar.style.width = s.pct + "%";
            pw2Bar.style.background = s.color;
            pw2Text.textContent = "비밀번호 강도: " + s.text;
            pw2Text.style.color = s.color;
        });
    }

    // Step 2 password match
    var pw2Confirm = document.getElementById("tg-reset-newpw2");
    var pw2Msg = document.getElementById("tg-reset-pw2-msg");
    if (pw2Confirm) {
        pw2Confirm.addEventListener("input", function(){
            if (!this.value) { pw2Msg.textContent=""; return; }
            if (this.value === pw2Input.value) {
                pw2Msg.textContent = "비밀번호가 일치합니다";
                pw2Msg.className = "tg-field-msg success";
            } else {
                pw2Msg.textContent = "비밀번호가 일치하지 않습니다";
                pw2Msg.className = "tg-field-msg error";
            }
        });
    }

    // Step 1: Send reset email
    var form1 = document.getElementById("tg-reset-form");
    if (form1) {
        form1.addEventListener("submit", function(e){
            e.preventDefault();
            tgHideAlert("tg-reset-alert");

            var btn = document.getElementById("tg-reset-submit");
            var origText = btn.textContent;
            btn.disabled = true;
            btn.innerHTML = '<span class="tg-spinner"></span> 전송 중...';

            var fd = new FormData();
            fd.append("action", "thisgun_reset_password");
            fd.append("nonce", "<?php echo $nonce; ?>");
            fd.append("email", document.getElementById("tg-reset-email").value.trim());

            fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.success) {
                    tgShowAlert("tg-reset-alert", "success", data.data.message);
                    btn.disabled = true;
                    btn.textContent = "전송 완료";
                } else {
                    tgShowAlert("tg-reset-alert", "error", data.data.message);
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            })
            .catch(function(){
                tgShowAlert("tg-reset-alert", "error", "네트워크 오류가 발생했습니다.");
                btn.disabled = false;
                btn.textContent = origText;
            });
        });
    }

    // Step 2: Set new password
    var form2 = document.getElementById("tg-reset2-form");
    if (form2) {
        form2.addEventListener("submit", function(e){
            e.preventDefault();
            tgHideAlert("tg-reset2-alert");

            var newPw = document.getElementById("tg-reset-newpw").value;
            var newPw2 = document.getElementById("tg-reset-newpw2").value;

            if (newPw.length < 8) {
                tgShowAlert("tg-reset2-alert", "error", "비밀번호는 최소 8자 이상이어야 합니다.");
                return;
            }
            if (newPw !== newPw2) {
                tgShowAlert("tg-reset2-alert", "error", "비밀번호가 일치하지 않습니다.");
                return;
            }

            var btn = document.getElementById("tg-reset2-submit");
            var origText = btn.textContent;
            btn.disabled = true;
            btn.innerHTML = '<span class="tg-spinner"></span> 변경 중...';

            var fd = new FormData();
            fd.append("action", "thisgun_reset_password_confirm");
            fd.append("nonce", "<?php echo $nonce; ?>");
            fd.append("key", document.getElementById("tg-reset-key").value);
            fd.append("login", document.getElementById("tg-reset-login").value);
            fd.append("password", newPw);
            fd.append("password2", newPw2);

            fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.success) {
                    tgShowAlert("tg-reset2-alert", "success", data.data.message);
                    setTimeout(function(){
                        window.location.href = "<?php echo esc_url($login_url); ?>";
                    }, 1500);
                } else {
                    tgShowAlert("tg-reset2-alert", "error", data.data.message);
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            })
            .catch(function(){
                tgShowAlert("tg-reset2-alert", "error", "네트워크 오류가 발생했습니다.");
                btn.disabled = false;
                btn.textContent = origText;
            });
        });
    }
})();
</script>
        <?php
        return ob_get_clean();
    }

    // ─────────────────────────────────────────────────
    // [thisgun_profile] Shortcode
    // ─────────────────────────────────────────────────

    public function render_profile() {
        if (!is_user_logged_in()) {
            if (!defined('WP_CLI') && !defined('DOING_CRON')) {
                wp_redirect(home_url('/login/?redirect_to=' . urlencode(home_url('/my-profile/'))));
                exit;
            }
            return '<div class="tg-auth-wrap"><div class="tg-auth-card" style="text-align:center;">
                <h2>로그인이 필요합니다</h2>
                <p style="color:#888;margin:16px 0;">
                    <a href="' . esc_url(home_url('/login/?redirect_to=' . urlencode(home_url('/my-profile/')))) . '" style="color:#3498db;font-weight:600;">로그인</a> 후 이용해주세요.
                </p>
            </div></div>';
        }

        $user = wp_get_current_user();
        $nonce = wp_create_nonce('thisgun_profile_nonce');
        $avatar_url = get_avatar_url($user->ID, ['size' => 192]);
        $registered = date_i18n('Y년 n월 j일', strtotime($user->user_registered));

        // Fetch history
        global $wpdb;
        $tarot_history = $wpdb->get_results($wpdb->prepare(
            "SELECT spread_type, reading_date FROM {$wpdb->prefix}tarot_history WHERE user_id = %d ORDER BY reading_date DESC LIMIT 10",
            $user->ID
        ));
        $saju_history = $wpdb->get_results($wpdb->prepare(
            "SELECT name, birth_date, created_at FROM {$wpdb->prefix}saju_history WHERE user_id = %d ORDER BY created_at DESC LIMIT 10",
            $user->ID
        ));
        $gunghap_history = $wpdb->get_results($wpdb->prepare(
            "SELECT person1_name, person2_name, score, created_at FROM {$wpdb->prefix}gunghap_history WHERE user_id = %d ORDER BY created_at DESC LIMIT 10",
            $user->ID
        ));

        ob_start();
        echo $this->get_auth_styles();
        ?>
<div class="tg-profile-wrap">
<div class="tg-profile-card">
    <div class="tg-profile-header">
        <img src="<?php echo esc_url($avatar_url); ?>" alt="프로필" class="tg-profile-avatar">
        <div class="tg-profile-name"><?php echo esc_html($user->display_name); ?></div>
        <div class="tg-profile-email"><?php echo esc_html($user->user_email); ?></div>
        <div class="tg-profile-meta">가입일: <?php echo esc_html($registered); ?></div>
    </div>

    <!-- Edit Nickname -->
    <div class="tg-profile-section">
        <h3>📝 닉네임 변경</h3>
        <div id="tg-profile-alert" class="tg-alert"></div>
        <form id="tg-profile-form">
            <div class="tg-form-group">
                <label for="tg-prof-nickname">닉네임</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">✏️</span>
                    <input type="text" id="tg-prof-nickname" value="<?php echo esc_attr($user->display_name); ?>" placeholder="새 닉네임">
                </div>
            </div>
            <div class="tg-form-group">
                <label for="tg-prof-email">이메일</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">📧</span>
                    <input type="email" id="tg-prof-email" value="<?php echo esc_attr($user->user_email); ?>" placeholder="새 이메일">
                </div>
            </div>
            <button type="submit" class="tg-profile-btn" id="tg-profile-save">저장</button>
        </form>
    </div>

    <!-- Change Password -->
    <div class="tg-profile-section">
        <h3>🔒 비밀번호 변경</h3>
        <div id="tg-pw-alert" class="tg-alert"></div>
        <form id="tg-pw-form">
            <div class="tg-form-group">
                <label for="tg-prof-curpw">현재 비밀번호</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">🔑</span>
                    <input type="password" id="tg-prof-curpw" required placeholder="현재 비밀번호">
                    <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
                </div>
            </div>
            <div class="tg-form-group">
                <label for="tg-prof-newpw">새 비밀번호</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">🔒</span>
                    <input type="password" id="tg-prof-newpw" required placeholder="8자 이상의 새 비밀번호">
                    <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
                </div>
                <div class="tg-pw-strength"><div class="tg-pw-strength-bar" id="tg-prof-pw-bar"></div></div>
                <div class="tg-pw-strength-text" id="tg-prof-pw-text"></div>
            </div>
            <div class="tg-form-group">
                <label for="tg-prof-newpw2">새 비밀번호 확인</label>
                <div class="tg-input-wrap">
                    <span class="tg-icon">🔒</span>
                    <input type="password" id="tg-prof-newpw2" required placeholder="새 비밀번호 다시 입력">
                    <button type="button" class="tg-pw-toggle" onclick="tgTogglePassword(this)">👁</button>
                </div>
                <div class="tg-field-msg" id="tg-prof-pw2-msg"></div>
            </div>
            <button type="submit" class="tg-profile-btn" id="tg-pw-save">비밀번호 변경</button>
        </form>
    </div>

    <!-- Usage History -->
    <div class="tg-profile-section">
        <h3>📊 이용 기록</h3>

        <?php if (empty($tarot_history) && empty($saju_history) && empty($gunghap_history)): ?>
            <div class="tg-history-empty">아직 이용 기록이 없습니다.</div>
        <?php else: ?>

            <?php if (!empty($tarot_history)): ?>
            <p style="font-weight:600;color:#6c3483;margin:16px 0 8px;">🃏 타로 리딩</p>
            <table class="tg-history-table">
                <thead><tr><th>스프레드</th><th>날짜</th></tr></thead>
                <tbody>
                <?php foreach ($tarot_history as $row): ?>
                    <tr>
                        <td><span class="tg-history-badge tg-badge-tarot"><?php echo esc_html($row->spread_type); ?></span></td>
                        <td><?php echo esc_html(date_i18n('Y.m.d H:i', strtotime($row->reading_date))); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <?php if (!empty($saju_history)): ?>
            <p style="font-weight:600;color:#1e8449;margin:16px 0 8px;">🔮 사주 분석</p>
            <table class="tg-history-table">
                <thead><tr><th>이름</th><th>생년월일</th><th>날짜</th></tr></thead>
                <tbody>
                <?php foreach ($saju_history as $row): ?>
                    <tr>
                        <td><?php echo esc_html($row->name); ?></td>
                        <td><?php echo esc_html($row->birth_date); ?></td>
                        <td><?php echo esc_html(date_i18n('Y.m.d H:i', strtotime($row->created_at))); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <?php if (!empty($gunghap_history)): ?>
            <p style="font-weight:600;color:#c0392b;margin:16px 0 8px;">💕 궁합</p>
            <table class="tg-history-table">
                <thead><tr><th>이름1</th><th>이름2</th><th>점수</th><th>날짜</th></tr></thead>
                <tbody>
                <?php foreach ($gunghap_history as $row): ?>
                    <tr>
                        <td><?php echo esc_html($row->person1_name); ?></td>
                        <td><?php echo esc_html($row->person2_name); ?></td>
                        <td><strong><?php echo esc_html($row->score); ?>점</strong></td>
                        <td><?php echo esc_html(date_i18n('Y.m.d H:i', strtotime($row->created_at))); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <!-- Logout -->
    <div style="text-align:center;margin-top:24px;">
        <a href="<?php echo esc_url(wp_logout_url(home_url('/login/'))); ?>" class="tg-profile-btn tg-btn-danger" style="display:inline-block;text-decoration:none;">로그아웃</a>
    </div>
</div>
</div>

<?php echo $this->get_shared_js(); ?>
<script>
(function(){
    // Password strength for profile
    var pwInput = document.getElementById("tg-prof-newpw");
    var pwBar = document.getElementById("tg-prof-pw-bar");
    var pwText = document.getElementById("tg-prof-pw-text");
    if (pwInput) {
        pwInput.addEventListener("input", function(){
            var val = this.value;
            if (!val) { pwBar.style.width="0"; pwText.textContent=""; return; }
            var s = tgCheckPwStrength(val);
            pwBar.style.width = s.pct + "%";
            pwBar.style.background = s.color;
            pwText.textContent = "비밀번호 강도: " + s.text;
            pwText.style.color = s.color;
        });
    }

    // Password match
    var pw2Input = document.getElementById("tg-prof-newpw2");
    var pw2Msg = document.getElementById("tg-prof-pw2-msg");
    if (pw2Input) {
        pw2Input.addEventListener("input", function(){
            if (!this.value) { pw2Msg.textContent=""; return; }
            if (this.value === pwInput.value) {
                pw2Msg.textContent = "비밀번호가 일치합니다";
                pw2Msg.className = "tg-field-msg success";
            } else {
                pw2Msg.textContent = "비밀번호가 일치하지 않습니다";
                pw2Msg.className = "tg-field-msg error";
            }
        });
    }

    // Profile update
    var profForm = document.getElementById("tg-profile-form");
    if (profForm) {
        profForm.addEventListener("submit", function(e){
            e.preventDefault();
            tgHideAlert("tg-profile-alert");
            var btn = document.getElementById("tg-profile-save");
            btn.disabled = true;
            btn.textContent = "저장 중...";

            var fd = new FormData();
            fd.append("action", "thisgun_update_profile");
            fd.append("nonce", "<?php echo $nonce; ?>");
            fd.append("nickname", document.getElementById("tg-prof-nickname").value.trim());
            fd.append("email", document.getElementById("tg-prof-email").value.trim());

            fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.success) {
                    tgShowAlert("tg-profile-alert", "success", data.data.message);
                    setTimeout(function(){ location.reload(); }, 1000);
                } else {
                    tgShowAlert("tg-profile-alert", "error", data.data.message);
                }
                btn.disabled = false;
                btn.textContent = "저장";
            })
            .catch(function(){
                tgShowAlert("tg-profile-alert", "error", "네트워크 오류가 발생했습니다.");
                btn.disabled = false;
                btn.textContent = "저장";
            });
        });
    }

    // Password change
    var pwForm = document.getElementById("tg-pw-form");
    if (pwForm) {
        pwForm.addEventListener("submit", function(e){
            e.preventDefault();
            tgHideAlert("tg-pw-alert");

            var curPw = document.getElementById("tg-prof-curpw").value;
            var newPw = document.getElementById("tg-prof-newpw").value;
            var newPw2 = document.getElementById("tg-prof-newpw2").value;

            if (newPw.length < 8) {
                tgShowAlert("tg-pw-alert", "error", "새 비밀번호는 최소 8자 이상이어야 합니다.");
                return;
            }
            if (newPw !== newPw2) {
                tgShowAlert("tg-pw-alert", "error", "새 비밀번호가 일치하지 않습니다.");
                return;
            }

            var btn = document.getElementById("tg-pw-save");
            btn.disabled = true;
            btn.textContent = "변경 중...";

            var fd = new FormData();
            fd.append("action", "thisgun_change_password");
            fd.append("nonce", "<?php echo $nonce; ?>");
            fd.append("current_password", curPw);
            fd.append("new_password", newPw);
            fd.append("new_password2", newPw2);

            fetch(tgAjaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
            .then(function(r){ return r.json(); })
            .then(function(data){
                if (data.success) {
                    tgShowAlert("tg-pw-alert", "success", data.data.message);
                    document.getElementById("tg-prof-curpw").value = "";
                    document.getElementById("tg-prof-newpw").value = "";
                    document.getElementById("tg-prof-newpw2").value = "";
                } else {
                    tgShowAlert("tg-pw-alert", "error", data.data.message);
                }
                btn.disabled = false;
                btn.textContent = "비밀번호 변경";
            })
            .catch(function(){
                tgShowAlert("tg-pw-alert", "error", "네트워크 오류가 발생했습니다.");
                btn.disabled = false;
                btn.textContent = "비밀번호 변경";
            });
        });
    }
})();
</script>
        <?php
        return ob_get_clean();
    }

    // ─────────────────────────────────────────────────
    // AJAX: Login
    // ─────────────────────────────────────────────────

    public function ajax_login() {
        if (!check_ajax_referer('thisgun_login_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다. 페이지를 새로고침 후 다시 시도해주세요.']);
        }

        $user_login = sanitize_text_field($_POST['user_login'] ?? '');
        $user_pass = $_POST['user_pass'] ?? '';
        $remember = ($_POST['remember'] ?? '0') === '1';

        if (empty($user_login) || empty($user_pass)) {
            wp_send_json_error(['message' => '아이디와 비밀번호를 모두 입력해주세요.']);
        }

        $creds = [
            'user_login'    => $user_login,
            'user_password' => $user_pass,
            'remember'      => $remember,
        ];

        $user = wp_signon($creds, is_ssl());

        if (is_wp_error($user)) {
            $code = $user->get_error_code();
            if ($code === 'invalid_username' || $code === 'invalid_email') {
                wp_send_json_error(['message' => '등록되지 않은 아이디 또는 이메일입니다.']);
            } elseif ($code === 'incorrect_password') {
                wp_send_json_error(['message' => '비밀번호가 올바르지 않습니다.']);
            } else {
                wp_send_json_error(['message' => '로그인에 실패했습니다. 다시 시도해주세요.']);
            }
        }

        wp_send_json_success(['message' => '환영합니다, ' . esc_html($user->display_name) . '님!']);
    }

    // ─────────────────────────────────────────────────
    // AJAX: Register
    // ─────────────────────────────────────────────────

    public function ajax_register() {
        if (!check_ajax_referer('thisgun_register_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다. 페이지를 새로고침 후 다시 시도해주세요.']);
        }

        // Rate limiting: 5 registrations per IP per hour
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $transient_key = 'tg_reg_limit_' . md5($ip);
        $attempts = (int) get_transient($transient_key);
        if ($attempts >= 5) {
            wp_send_json_error(['message' => '너무 많은 가입 시도가 감지되었습니다. 1시간 후에 다시 시도해주세요.']);
        }

        // reCAPTCHA 서버 검증
        if ( defined('THISGUN_RECAPTCHA_SITE_KEY') && THISGUN_RECAPTCHA_SITE_KEY
          && defined('THISGUN_RECAPTCHA_SECRET_KEY') && THISGUN_RECAPTCHA_SECRET_KEY ) {
            $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
            if (empty($recaptcha_response)) {
                wp_send_json_error(['message' => '보안 인증(reCAPTCHA)을 완료해주세요.']);
            }
            $verify = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
                'body' => [
                    'secret'   => THISGUN_RECAPTCHA_SECRET_KEY,
                    'response' => $recaptcha_response,
                    'remoteip' => $ip,
                ],
            ]);
            $verify_body = json_decode(wp_remote_retrieve_body($verify), true);
            if (empty($verify_body['success'])) {
                wp_send_json_error(['message' => '보안 인증에 실패했습니다. 다시 시도해주세요.']);
            }
        }

        $raw_username = trim($_POST['username'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';
        $nickname = sanitize_text_field($_POST['nickname'] ?? '');

        // Validate username: 3-20 chars, alphanumeric + Korean
        if (!preg_match('/^[a-zA-Z0-9\x{AC00}-\x{D7A3}]{3,20}$/u', $raw_username)) {
            wp_send_json_error(['message' => '사용자명은 3~20자의 영문, 한글, 숫자만 사용할 수 있습니다.']);
        }
        // sanitize_user는 한글을 제거하므로, 검증 통과 후 직접 사용
        $username = $raw_username;

        // Validate email
        if (!is_email($email)) {
            wp_send_json_error(['message' => '올바른 이메일 주소를 입력해주세요.']);
        }

        // Check existing
        if (username_exists($username)) {
            wp_send_json_error(['message' => '이미 사용 중인 사용자명입니다.']);
        }
        if (email_exists($email)) {
            wp_send_json_error(['message' => '이미 등록된 이메일 주소입니다.']);
        }

        // Validate password
        if (strlen($password) < 8) {
            wp_send_json_error(['message' => '비밀번호는 최소 8자 이상이어야 합니다.']);
        }
        if ($password !== $password2) {
            wp_send_json_error(['message' => '비밀번호가 일치하지 않습니다.']);
        }

        // Validate nickname
        if (empty($nickname)) {
            wp_send_json_error(['message' => '닉네임을 입력해주세요.']);
        }

        // Create user
        $user_id = wp_create_user($username, $password, $email);
        if (is_wp_error($user_id)) {
            wp_send_json_error(['message' => '회원가입에 실패했습니다: ' . $user_id->get_error_message()]);
        }

        // Set nickname / display_name
        wp_update_user([
            'ID'           => $user_id,
            'display_name' => $nickname,
            'nickname'     => $nickname,
        ]);

        // Increment rate limit
        set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);

        // Auto login
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);

        wp_send_json_success(['message' => '🎉 회원가입이 완료되었습니다! 환영합니다, ' . esc_html($nickname) . '님!']);
    }

    // ─────────────────────────────────────────────────
    // AJAX: Reset Password (Step 1 - Send email)
    // ─────────────────────────────────────────────────

    public function ajax_reset_password() {
        if (!check_ajax_referer('thisgun_reset_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다.']);
        }

        $email = sanitize_email($_POST['email'] ?? '');
        if (!is_email($email)) {
            wp_send_json_error(['message' => '올바른 이메일 주소를 입력해주세요.']);
        }

        $user = get_user_by('email', $email);
        if (!$user) {
            // Don't reveal whether email exists (security)
            wp_send_json_success(['message' => '입력하신 이메일로 비밀번호 재설정 링크를 보내드렸습니다. 이메일을 확인해주세요.']);
            return;
        }

        // Generate reset key
        $key = get_password_reset_key($user);
        if (is_wp_error($key)) {
            wp_send_json_error(['message' => '비밀번호 재설정 링크 생성에 실패했습니다. 잠시 후 다시 시도해주세요.']);
        }

        // Build reset URL
        $reset_url = home_url('/reset-password/?key=' . rawurlencode($key) . '&login=' . rawurlencode($user->user_login));

        // Send email
        $site_name = '무엇이든알아보자';
        $subject = '[' . $site_name . '] 비밀번호 재설정';
        $message = $user->display_name . "님, 안녕하세요.\n\n";
        $message .= "비밀번호 재설정을 요청하셨습니다.\n";
        $message .= "아래 링크를 클릭하여 새 비밀번호를 설정해주세요:\n\n";
        $message .= $reset_url . "\n\n";
        $message .= "본인이 요청하지 않았다면 이 이메일을 무시하세요.\n\n";
        $message .= "감사합니다.\n" . $site_name;

        $headers = ['Content-Type: text/plain; charset=UTF-8'];
        wp_mail($user->user_email, $subject, $message, $headers);

        wp_send_json_success(['message' => '입력하신 이메일로 비밀번호 재설정 링크를 보내드렸습니다. 이메일을 확인해주세요.']);
    }

    // ─────────────────────────────────────────────────
    // AJAX: Reset Password (Step 2 - Set new password)
    // ─────────────────────────────────────────────────

    public function ajax_reset_password_confirm() {
        if (!check_ajax_referer('thisgun_reset_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다.']);
        }

        $key = sanitize_text_field($_POST['key'] ?? '');
        $login = sanitize_text_field($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if (empty($key) || empty($login)) {
            wp_send_json_error(['message' => '유효하지 않은 재설정 링크입니다.']);
        }

        if (strlen($password) < 8) {
            wp_send_json_error(['message' => '비밀번호는 최소 8자 이상이어야 합니다.']);
        }

        if ($password !== $password2) {
            wp_send_json_error(['message' => '비밀번호가 일치하지 않습니다.']);
        }

        // Verify the key
        $user = check_password_reset_key($key, $login);
        if (is_wp_error($user)) {
            wp_send_json_error(['message' => '비밀번호 재설정 링크가 만료되었거나 유효하지 않습니다. 다시 요청해주세요.']);
        }

        // Reset password
        reset_password($user, $password);

        wp_send_json_success(['message' => '비밀번호가 성공적으로 변경되었습니다! 새 비밀번호로 로그인해주세요.']);
    }

    // ─────────────────────────────────────────────────
    // AJAX: Update Profile
    // ─────────────────────────────────────────────────

    public function ajax_update_profile() {
        if (!check_ajax_referer('thisgun_profile_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다.']);
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => '로그인이 필요합니다.']);
        }

        $user = wp_get_current_user();
        $nickname = sanitize_text_field($_POST['nickname'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');

        if (empty($nickname)) {
            wp_send_json_error(['message' => '닉네임을 입력해주세요.']);
        }

        if (!is_email($email)) {
            wp_send_json_error(['message' => '올바른 이메일 주소를 입력해주세요.']);
        }

        // Check if email is taken by another user
        $existing = email_exists($email);
        if ($existing && $existing !== $user->ID) {
            wp_send_json_error(['message' => '이미 다른 계정에서 사용 중인 이메일입니다.']);
        }

        $result = wp_update_user([
            'ID'           => $user->ID,
            'display_name' => $nickname,
            'nickname'     => $nickname,
            'user_email'   => $email,
        ]);

        if (is_wp_error($result)) {
            wp_send_json_error(['message' => '프로필 업데이트에 실패했습니다: ' . $result->get_error_message()]);
        }

        wp_send_json_success(['message' => '프로필이 성공적으로 업데이트되었습니다!']);
    }

    // ─────────────────────────────────────────────────
    // AJAX: Change Password
    // ─────────────────────────────────────────────────

    public function ajax_change_password() {
        if (!check_ajax_referer('thisgun_profile_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => '보안 검증에 실패했습니다.']);
        }

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => '로그인이 필요합니다.']);
        }

        $user = wp_get_current_user();
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $new_password2 = $_POST['new_password2'] ?? '';

        if (empty($current_password)) {
            wp_send_json_error(['message' => '현재 비밀번호를 입력해주세요.']);
        }

        // Verify current password
        if (!wp_check_password($current_password, $user->user_pass, $user->ID)) {
            wp_send_json_error(['message' => '현재 비밀번호가 올바르지 않습니다.']);
        }

        if (strlen($new_password) < 8) {
            wp_send_json_error(['message' => '새 비밀번호는 최소 8자 이상이어야 합니다.']);
        }

        if ($new_password !== $new_password2) {
            wp_send_json_error(['message' => '새 비밀번호가 일치하지 않습니다.']);
        }

        wp_set_password($new_password, $user->ID);

        // Re-login after password change
        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, true);

        wp_send_json_success(['message' => '비밀번호가 성공적으로 변경되었습니다!']);
    }

    // ─────────────────────────────────────────────────
    // Redirect wp-login.php to custom pages
    // ─────────────────────────────────────────────────

    public function handle_redirects() {
        if (!isset($_SERVER['REQUEST_URI'])) return;

        $uri = $_SERVER['REQUEST_URI'];

        // Don't redirect AJAX requests or POST to wp-login.php (admin needs it)
        if (defined('DOING_AJAX') && DOING_AJAX) return;
        if (defined('DOING_CRON') && DOING_CRON) return;
        if (defined('WP_CLI') && WP_CLI) return;

        // Allow admin users to access wp-login.php
        if (is_user_logged_in() && current_user_can('manage_options')) return;

        // Don't redirect POST requests to wp-login.php (password reset, etc.)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($uri, 'wp-login.php') !== false) return;

        // Only redirect GET requests to wp-login.php
        if (strpos($uri, 'wp-login.php') !== false && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $action = $_GET['action'] ?? '';

            if ($action === 'register') {
                wp_redirect(home_url('/register/'));
                exit;
            } elseif ($action === 'lostpassword' || $action === 'retrievepassword') {
                wp_redirect(home_url('/reset-password/'));
                exit;
            } elseif ($action === 'rp' || $action === 'resetpass') {
                // Password reset link from email - forward key and login params
                $key = $_GET['key'] ?? '';
                $login = $_GET['login'] ?? '';
                wp_redirect(home_url('/reset-password/?key=' . rawurlencode($key) . '&login=' . rawurlencode($login)));
                exit;
            } elseif (empty($action) || $action === 'login') {
                $redirect_to = $_GET['redirect_to'] ?? '';
                $url = home_url('/login/');
                if (!empty($redirect_to)) {
                    $url .= '?redirect_to=' . urlencode($redirect_to);
                }
                wp_redirect($url);
                exit;
            }
        }
    }

    public function custom_login_url($login_url, $redirect = '', $force_reauth = false) {
        $url = home_url('/login/');
        if (!empty($redirect)) {
            $url = add_query_arg('redirect_to', urlencode($redirect), $url);
        }
        return $url;
    }

    public function custom_register_url($register_url) {
        return home_url('/register/');
    }

    public function custom_logout_redirect($redirect_to, $requested_redirect_to, $user) {
        return home_url('/login/');
    }

    public function custom_lostpassword_url($lostpassword_url, $redirect = '') {
        return home_url('/reset-password/');
    }

    public function handle_password_reset_link() {
        // Handle WP password reset links that go to wp-login.php?action=rp
        // Already handled in handle_redirects()
    }

    // ─────────────────────────────────────────────────
    // Header Login/Register Buttons
    // ─────────────────────────────────────────────────

    public function output_header_styles() {
        if (is_page(array('login', 'register', 'reset-password'))) return;
        ?>
<style>
/* Side Auth Buttons - 오른쪽 사이드 고정 */
.tg-header-auth {
    position: fixed;
    top: 50%;
    right: 0;
    transform: translateY(-50%);
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}
.tg-header-auth a.tg-hdr-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    writing-mode: vertical-rl;
    text-orientation: mixed;
    padding: 16px 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.3s;
    white-space: nowrap;
    letter-spacing: 2px;
    border-radius: 12px 0 0 12px;
    min-height: 50px;
}
.tg-hdr-login {
    background: #3498db;
    color: #fff !important;
    border-radius: 12px 0 0 0 !important;
    box-shadow: -2px 0 10px rgba(52,152,219,0.3);
}
.tg-hdr-login:hover {
    background: #2980b9;
    padding-right: 16px;
}
.tg-hdr-register {
    background: #e74c3c;
    color: #fff !important;
    border-radius: 0 0 0 12px !important;
    box-shadow: -2px 0 10px rgba(231,76,60,0.3);
}
.tg-hdr-register:hover {
    background: #c0392b;
    padding-right: 16px;
}

/* User Side Button - 로그인 후 */
.tg-header-user {
    position: relative;
}
.tg-header-user .tg-user-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 8px;
    padding: 14px 10px;
    font-size: 12px;
    font-weight: 600;
    background: #3498db;
    color: #fff;
    border: none;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s;
    white-space: nowrap;
    border-radius: 12px 0 0 12px;
    box-shadow: -2px 0 10px rgba(52,152,219,0.3);
}
.tg-header-user .tg-user-toggle:hover {
    background: #2980b9;
    padding-left: 16px;
}
.tg-header-user .tg-user-toggle .tg-user-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.5);
}
.tg-header-user .tg-user-toggle .tg-user-name {
    writing-mode: vertical-rl;
    text-orientation: mixed;
    font-size: 12px;
    letter-spacing: 1px;
}
.tg-user-dropdown {
    display: none;
    position: absolute;
    top: 0;
    right: calc(100% + 8px);
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    min-width: 160px;
    overflow: hidden;
    z-index: 10000;
    animation: tgSlideIn 0.2s ease;
}
@keyframes tgSlideIn {
    from { opacity: 0; transform: translateX(10px); }
    to { opacity: 1; transform: translateX(0); }
}
.tg-user-dropdown.show { display: block; }
.tg-user-dropdown a {
    display: block;
    padding: 12px 18px;
    font-size: 14px;
    color: #444;
    text-decoration: none;
    transition: background 0.15s;
}
.tg-user-dropdown a:hover { background: #f5f7fa; }
.tg-user-dropdown a.tg-dropdown-logout {
    color: #e74c3c;
    border-top: 1px solid #f0f0f0;
}

/* Admin bar offset */
body.admin-bar .tg-header-auth {
    /* no change needed for side position */
}
@media (max-width: 768px) {
    .tg-header-auth a.tg-hdr-btn {
        padding: 12px 8px;
        font-size: 11px;
        min-height: 40px;
    }
    .tg-header-user .tg-user-toggle {
        padding: 10px 8px;
    }
    .tg-header-user .tg-user-toggle .tg-user-avatar {
        width: 24px;
        height: 24px;
    }
}
</style>
        <?php
    }

    public function output_header_buttons() {
        // Don't show on wp-admin or login/register pages
        if (is_admin()) return;
        if (is_page(array('login', 'register', 'reset-password'))) return;

        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $avatar_url = get_avatar_url($user->ID, ['size' => 44]);
            $display = mb_strlen($user->display_name) > 8 ? mb_substr($user->display_name, 0, 8) . '...' : $user->display_name;
            ?>
<div class="tg-header-auth">
    <div class="tg-header-user">
        <a href="javascript:void(0)" class="tg-user-toggle" id="tg-user-toggle" onclick="document.getElementById('tg-user-dd').classList.toggle('show')">
            <img src="<?php echo esc_url($avatar_url); ?>" alt="" class="tg-user-avatar">
            <span class="tg-user-name"><?php echo esc_html($display); ?>님</span>
        </a>
        <div class="tg-user-dropdown" id="tg-user-dd">
            <a href="<?php echo esc_url(home_url('/my-profile/')); ?>">👤 내 프로필</a>
            <a href="<?php echo esc_url(wp_logout_url(home_url('/login/'))); ?>" class="tg-dropdown-logout">🚪 로그아웃</a>
        </div>
    </div>
</div>
<script>
document.addEventListener("click", function(e){
    var dd = document.getElementById("tg-user-dd");
    var toggle = document.getElementById("tg-user-toggle");
    if (dd && toggle && !toggle.contains(e.target) && !dd.contains(e.target)) {
        dd.classList.remove("show");
    }
});
</script>
            <?php
        } else {
            ?>
<div class="tg-header-auth">
    <a href="<?php echo esc_url(home_url('/login/')); ?>" class="tg-hdr-btn tg-hdr-login">로그인</a>
    <a href="<?php echo esc_url(home_url('/register/')); ?>" class="tg-hdr-btn tg-hdr-register">회원가입</a>
</div>
            <?php
        }
    }
}

// Initialize
ThisGun_Custom_Auth::instance();
