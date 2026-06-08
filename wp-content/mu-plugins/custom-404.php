<?php
/**
 * Plugin Name: Custom 404 Page
 * Description: Custom-designed 404 error page with search, popular links, and recent posts
 * Version: 1.0
 */

if (!defined('ABSPATH')) exit;

add_filter('404_template', 'custom_404_template');

function custom_404_template($template) {
    $home_url = esc_url(home_url('/'));
    $search_action = esc_url(home_url('/'));

    // Build recommended public-data pages HTML.
    $recommended_pages = [
        ['url' => home_url('/stock-analysis/'), 'label' => '주식 분석 대시보드'],
        ['url' => home_url('/real-estate/'), 'label' => '아파트 실거래가 조회'],
        ['url' => home_url('/air-quality/'), 'label' => '미세먼지 실시간 조회'],
        ['url' => home_url('/hospital/'), 'label' => '병원 찾기'],
        ['url' => home_url('/biz-check/'), 'label' => '사업자등록 상태조회'],
    ];

    $recent_html = '';
    foreach ($recommended_pages as $page) {
        $link = esc_url($page['url']);
        $title = esc_html($page['label']);
        $recent_html .= "<li><a href=\"{$link}\">{$title}</a></li>";
    }

    // Popular tool pages.
    $tools = [
        ['url' => home_url('/sitemap-page/'), 'label' => '도구 모음', 'icon' => ''],
        ['url' => home_url('/real-estate-dashboard/'), 'label' => '부동산 대시보드', 'icon' => ''],
        ['url' => home_url('/pharmacy/'), 'label' => '약국 찾기', 'icon' => ''],
        ['url' => home_url('/loan-calculator/'), 'label' => '대출 이자 계산기', 'icon' => ''],
    ];

    $tools_html = '';
    foreach ($tools as $tool) {
        $url = esc_url($tool['url']);
        $label = esc_html(trim($tool['icon'] . ' ' . $tool['label']));
        $tools_html .= "<a href=\"{$url}\" class=\"c404-tool\">{$label}</a>";
    }

    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/html; charset=utf-8');

    $site_name = esc_html(get_bloginfo('name'));

    echo <<<HTML
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>페이지를 찾을 수 없습니다 - {$site_name}</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI','Noto Sans KR',sans-serif;background:#f8f9fa;color:#333;min-height:100vh;display:flex;align-items:center;justify-content:center}
.c404-wrap{max-width:640px;width:90%;padding:3rem 2rem;text-align:center}
.c404-code{font-size:7rem;font-weight:800;color:#e0e0e0;line-height:1;margin-bottom:.5rem}
.c404-msg{font-size:1.5rem;font-weight:600;margin-bottom:.5rem}
.c404-sub{color:#888;margin-bottom:2rem;font-size:1rem;line-height:1.6}
.c404-search{position:relative;max-width:400px;margin:0 auto 2.5rem}
.c404-search input{width:100%;padding:14px 50px 14px 20px;border:2px solid #ddd;border-radius:50px;font-size:1rem;outline:none;transition:border-color .2s}
.c404-search input:focus{border-color:#4A90D9}
.c404-search button{position:absolute;right:6px;top:50%;transform:translateY(-50%);background:#4A90D9;color:#fff;border:none;width:38px;height:38px;border-radius:50%;cursor:pointer;font-size:1.1rem}
.c404-section{margin-bottom:2rem}
.c404-section h3{font-size:1.05rem;color:#555;margin-bottom:1rem;font-weight:600}
.c404-tools{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-bottom:2rem}
.c404-tool{display:inline-block;padding:10px 20px;background:#fff;border:1px solid #e0e0e0;border-radius:50px;text-decoration:none;color:#333;font-size:.9rem;transition:all .15s}
.c404-tool:hover{border-color:#4A90D9;color:#4A90D9;box-shadow:0 2px 8px rgba(74,144,217,.15)}
.c404-recent ul{list-style:none;text-align:left;max-width:400px;margin:0 auto}
.c404-recent li{padding:10px 0;border-bottom:1px solid #eee}
.c404-recent li:last-child{border-bottom:none}
.c404-recent a{text-decoration:none;color:#333;font-size:.95rem;transition:color .15s}
.c404-recent a:hover{color:#4A90D9}
.c404-home{display:inline-block;margin-top:1.5rem;padding:12px 32px;background:#4A90D9;color:#fff;text-decoration:none;border-radius:50px;font-weight:600;transition:background .15s}
.c404-home:hover{background:#3a7bc8}
</style>
</head>
<body>
<div class="c404-wrap">
    <div class="c404-code">404</div>
    <p class="c404-msg">페이지를 찾을 수 없습니다</p>
    <p class="c404-sub">요청하신 페이지가 이동되었거나 삭제되었을 수 있습니다.<br>아래 검색창이나 핵심 도구 링크를 이용해 주세요.</p>

    <form class="c404-search" action="{$search_action}" method="get">
        <input type="text" name="s" placeholder="검색어를 입력하세요..." aria-label="검색">
        <button type="submit">검색</button>
    </form>

    <div class="c404-section">
        <h3>핵심 도구</h3>
        <div class="c404-tools">{$tools_html}</div>
    </div>

    <div class="c404-section c404-recent">
        <h3>추천 공공데이터 도구</h3>
        <ul>{$recent_html}</ul>
    </div>

    <a href="{$home_url}" class="c404-home">홈으로 돌아가기</a>
</div>
</body>
</html>
HTML;
    exit;
}
