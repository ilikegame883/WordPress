<?php
/**
 * Plugin Name: Global Footer Policy Links
 * Description: Adds Privacy Policy / Terms / About / Contact links to the site footer for AdSense and navigation compliance.
 * Author: nalkkul
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('generate_credits', function () {
    $links = [
        ['url' => home_url('/about/'),   'label' => '소개'],
        ['url' => home_url('/contact/'), 'label' => '문의하기'],
        ['url' => home_url('/' . rawurlencode('개인정보처리방침') . '/'), 'label' => '개인정보처리방침'],
        ['url' => home_url('/' . rawurlencode('이용약관') . '/'),         'label' => '이용약관'],
        ['url' => home_url('/sitemap-page/'), 'label' => '사이트맵'],
    ];
    ?>
    <style>
        .tg-global-footer-links {
            text-align: center;
            padding: 18px 16px 8px;
            font-size: 0.9rem;
            line-height: 1.8;
        }
        .tg-global-footer-links a {
            margin: 0 12px;
            color: var(--contrast-2, #575760);
            text-decoration: none;
            white-space: nowrap;
        }
        .tg-global-footer-links a:hover {
            color: var(--accent, #1e73be);
            text-decoration: underline;
        }
        .tg-global-footer-sep {
            color: #c9c9d0;
        }
        @media (max-width: 600px) {
            .tg-global-footer-links a { margin: 0 8px; font-size: 0.85rem; }
        }
    </style>
    <nav class="tg-global-footer-links" aria-label="사이트 정책 및 안내">
        <?php
        $count = count($links);
        foreach ($links as $i => $link) {
            echo '<a href="' . esc_url($link['url']) . '">' . esc_html($link['label']) . '</a>';
            if ($i < $count - 1) {
                echo '<span class="tg-global-footer-sep">|</span>';
            }
        }
        ?>
    </nav>
    <?php
}, 5); // priority 5 = before the default copyright text

add_filter('generate_copyright', function () {
    return sprintf(
        '<span class="copyright">&copy; %s %s</span> &bull; <span class="tg-footer-identity">%s</span>',
        esc_html(date('Y')),
        esc_html(get_bloginfo('name')),
        esc_html('공공데이터 기반 무료 생활 도구')
    );
}, 20);
