<?php
/**
 * Plugin Name: PWA Support
 * Description: Progressive Web App support with manifest, service worker, and meta tags.
 */

if (!defined('ABSPATH')) exit;

// Favicon meta tags (항상 출력)
add_action('wp_head', function () {
?>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
<link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
<?php
    if ( defined('NALKKUL_PWA_ENABLED') && NALKKUL_PWA_ENABLED ) :
?>
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#1e73be">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<?php
    endif;
}, 1);

// Service worker: register or unregister based on config
add_action('wp_footer', function () {
?>
<script>
if ('serviceWorker' in navigator) {
<?php if ( defined('NALKKUL_PWA_ENABLED') && NALKKUL_PWA_ENABLED ) : ?>
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js')
            .then(function(reg) { console.log('SW registered:', reg.scope); })
            .catch(function(err) { console.log('SW registration failed:', err); });
    });
<?php else : ?>
    navigator.serviceWorker.getRegistrations().then(function(regs) {
        regs.forEach(function(reg) { reg.unregister(); });
    });
    caches.keys().then(function(names) {
        names.forEach(function(name) { caches.delete(name); });
    });
<?php endif; ?>
}
</script>
<?php
}, 998);
