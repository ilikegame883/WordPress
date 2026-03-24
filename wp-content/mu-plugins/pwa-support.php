<?php
/**
 * Plugin Name: PWA Support
 * Description: Progressive Web App support with manifest, service worker, and meta tags.
 */

if (!defined('ABSPATH')) exit;

// PWA meta tags via wp_head
add_action('wp_head', function () {
?>
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#3498db">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="/wp-content/pwa-icons/icon-192.png">
<?php
}, 1);

// Service worker registration via wp_footer
add_action('wp_footer', function () {
?>
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
            .then(function(reg) {
                console.log('SW registered:', reg.scope);
            })
            .catch(function(err) {
                console.log('SW registration failed:', err);
            });
    });
}
</script>
<?php
}, 998);
