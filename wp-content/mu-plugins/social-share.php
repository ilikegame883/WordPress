<?php
/**
 * Plugin Name: Social Share Buttons
 * Description: Adds social sharing buttons at the bottom of single posts
 * Version: 1.0
 */

if (!defined('ABSPATH')) exit;

add_filter('the_content', 'ssb_add_share_buttons', 99);

function ssb_add_share_buttons($content) {
    if (!is_single() || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    $url = esc_url(get_permalink());
    $encoded_url = rawurlencode(get_permalink());
    $title = rawurlencode(get_the_title());

    $kakao_url = "https://story.kakao.com/share?url={$encoded_url}";
    $twitter_url = "https://twitter.com/intent/tweet?url={$encoded_url}&text={$title}";
    $facebook_url = "https://www.facebook.com/sharer/sharer.php?u={$encoded_url}";
    $naver_url = "https://share.naver.com/web/shareView?url={$encoded_url}&title={$title}";

    $html = ssb_get_styles();
    $html .= '<div class="ssb-share-wrap">';
    $html .= '<p class="ssb-label">이 글이 도움이 되셨다면 공유해주세요!</p>';
    $html .= '<div class="ssb-buttons">';

    // Kakao
    $html .= '<a href="' . esc_url($kakao_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-btn ssb-kakao" title="카카오톡 공유"><span class="ssb-icon">💬</span><span class="ssb-text">카카오톡</span></a>';

    // Twitter/X
    $html .= '<a href="' . esc_url($twitter_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-btn ssb-twitter" title="X(트위터) 공유"><span class="ssb-icon">𝕏</span><span class="ssb-text">X</span></a>';

    // Facebook
    $html .= '<a href="' . esc_url($facebook_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-btn ssb-facebook" title="페이스북 공유"><span class="ssb-icon">f</span><span class="ssb-text">페이스북</span></a>';

    // Naver
    $html .= '<a href="' . esc_url($naver_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-btn ssb-naver" title="네이버 블로그 공유"><span class="ssb-icon">N</span><span class="ssb-text">네이버</span></a>';

    // Copy URL
    $html .= '<button class="ssb-btn ssb-copy" onclick="ssbCopyUrl()" title="URL 복사"><span class="ssb-icon">🔗</span><span class="ssb-text">URL 복사</span><span class="ssb-tooltip">복사됨!</span></button>';

    $html .= '</div></div>';

    // Mobile sticky bar
    $html .= '<div class="ssb-mobile-bar">';
    $html .= '<a href="' . esc_url($kakao_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-m-btn ssb-kakao" title="카카오톡">💬</a>';
    $html .= '<a href="' . esc_url($twitter_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-m-btn ssb-twitter" title="X">𝕏</a>';
    $html .= '<a href="' . esc_url($facebook_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-m-btn ssb-facebook" title="페이스북">f</a>';
    $html .= '<a href="' . esc_url($naver_url) . '" target="_blank" rel="noopener noreferrer" class="ssb-m-btn ssb-naver" title="네이버">N</a>';
    $html .= '<button class="ssb-m-btn ssb-copy" onclick="ssbCopyUrl()" title="URL 복사">🔗</button>';
    $html .= '</div>';

    $html .= ssb_get_script($url);

    return $content . $html;
}

function ssb_get_styles() {
    return '<style>
.ssb-share-wrap{margin:2.5rem 0 1rem;padding:1.5rem;border-top:2px solid #eee;text-align:center}
.ssb-label{font-size:.95rem;color:#666;margin-bottom:1rem}
.ssb-buttons{display:flex;justify-content:center;gap:12px;flex-wrap:wrap}
.ssb-btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:50px;text-decoration:none;color:#fff;font-size:.9rem;font-weight:600;border:none;cursor:pointer;transition:transform .15s,box-shadow .15s;position:relative}
.ssb-btn:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.15)}
.ssb-icon{font-size:1.1rem;line-height:1}
.ssb-kakao{background:#FEE500;color:#3C1E1E}
.ssb-twitter{background:#000}
.ssb-facebook{background:#1877F2}
.ssb-naver{background:#03C75A}
.ssb-copy{background:#6B7280}
.ssb-tooltip{position:absolute;top:-32px;left:50%;transform:translateX(-50%) scale(0);background:#333;color:#fff;padding:4px 10px;border-radius:4px;font-size:.75rem;white-space:nowrap;transition:transform .2s;pointer-events:none}
.ssb-tooltip.show{transform:translateX(-50%) scale(1)}

/* Mobile sticky bar */
.ssb-mobile-bar{display:none}
@media(max-width:768px){
  .ssb-mobile-bar{display:flex;position:fixed;bottom:0;left:0;right:0;z-index:9999;background:#fff;border-top:1px solid #e0e0e0;justify-content:space-around;padding:8px 4px;box-shadow:0 -2px 10px rgba(0,0,0,.08)}
  .ssb-m-btn{width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.1rem;text-decoration:none;color:#fff;border:none;cursor:pointer;font-weight:700}
  .ssb-m-btn.ssb-kakao{background:#FEE500;color:#3C1E1E}
  .ssb-m-btn.ssb-twitter{background:#000}
  .ssb-m-btn.ssb-facebook{background:#1877F2}
  .ssb-m-btn.ssb-naver{background:#03C75A}
  .ssb-m-btn.ssb-copy{background:#6B7280}
  body.single-post{padding-bottom:60px}
}
@media(min-width:769px){.ssb-mobile-bar{display:none!important}}
</style>';
}

function ssb_get_script($url) {
    return '<script>
function ssbCopyUrl(){
    navigator.clipboard.writeText("' . esc_js($url) . '").then(function(){
        document.querySelectorAll(".ssb-tooltip").forEach(function(t){
            t.classList.add("show");
            setTimeout(function(){t.classList.remove("show")},1500);
        });
    });
}
</script>';
}
