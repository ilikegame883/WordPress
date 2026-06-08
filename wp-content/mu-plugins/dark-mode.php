<?php
/**
 * Plugin Name: Dark Mode Toggle
 * Description: Floating dark mode toggle button with localStorage persistence and system preference detection.
 */

if (!defined('ABSPATH')) exit;

// Dark mode CSS via wp_head
add_action('wp_head', function () {
?>
<style>
/* Dark Mode CSS Variables */
body.dark-mode {
    --bg-primary: #1a1a2e;
    --bg-secondary: #16213e;
    --bg-card: #1f2937;
    --text-primary: #e4e4e7;
    --text-secondary: #a1a1aa;
    --border-color: #374151;
    --shadow-color: rgba(0,0,0,0.3);
}

/* Smooth transition */
body, body .site-header, body .main-navigation,
body .site-content, body article, body .inside-article,
body .sidebar .widget, body .site-footer,
body input, body textarea, body select,
body a {
    transition: background-color 0.3s ease, color 0.3s ease, border-color 0.3s ease;
}

/* Dark mode overrides for GeneratePress */
body.dark-mode {
    background-color: var(--bg-primary) !important;
    color: var(--text-primary) !important;
}
body.dark-mode .site-header,
body.dark-mode .main-navigation {
    background-color: var(--bg-secondary) !important;
}
body.dark-mode .site-content,
body.dark-mode article,
body.dark-mode .inside-article {
    background-color: var(--bg-card) !important;
    color: var(--text-primary) !important;
}
body.dark-mode .entry-title a,
body.dark-mode h1, body.dark-mode h2, body.dark-mode h3 {
    color: var(--text-primary) !important;
}
body.dark-mode .sidebar .widget {
    background-color: var(--bg-card) !important;
}
body.dark-mode input, body.dark-mode textarea, body.dark-mode select {
    background-color: var(--bg-secondary) !important;
    color: var(--text-primary) !important;
    border-color: var(--border-color) !important;
}
body.dark-mode .site-footer {
    background-color: var(--bg-secondary) !important;
    color: var(--text-secondary) !important;
}
/* Links */
body.dark-mode a { color: #60a5fa !important; }
body.dark-mode a:hover { color: #93c5fd !important; }
/* Cards and generic backgrounds */
body.dark-mode .tg-card,
body.dark-mode .tg-tool-wrap,
body.dark-mode [class*="tgq-wrap"] {
    background-color: var(--bg-card) !important;
    color: var(--text-primary) !important;
}

/* Toggle button */
#dark-mode-toggle {
    position: fixed;
    bottom: 20px;
    left: 20px;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: none;
    cursor: pointer;
    z-index: 9999;
    font-size: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    transition: transform 0.3s ease, background-color 0.3s ease;
    background-color: #1a1a2e;
    color: #fff;
    line-height: 1;
    padding: 0;
}
#dark-mode-toggle:hover {
    transform: scale(1.1);
}
body.dark-mode #dark-mode-toggle {
    background-color: #f0f0f0;
    color: #1a1a2e;
}
@media (max-width: 480px) {
    #dark-mode-toggle {
        display: none !important;
    }
}
</style>
<?php
}, 999);

// Toggle button and JS via wp_footer
add_action('wp_footer', function () {
?>
<button id="dark-mode-toggle" aria-label="다크 모드 전환">🌙</button>
<script>
(function() {
    var btn = document.getElementById('dark-mode-toggle');
    var body = document.body;

    function setDark(on) {
        if (on) {
            body.classList.add('dark-mode');
            btn.textContent = '☀️';
        } else {
            body.classList.remove('dark-mode');
            btn.textContent = '🌙';
        }
    }

    // Check saved preference or system preference
    var saved = localStorage.getItem('dark-mode');
    if (saved !== null) {
        setDark(saved === '1');
    } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        setDark(true);
    }

    btn.addEventListener('click', function() {
        var isDark = body.classList.contains('dark-mode');
        setDark(!isDark);
        localStorage.setItem('dark-mode', isDark ? '0' : '1');
    });
})();
</script>
<?php
}, 999);
