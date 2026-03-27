<?php
/**
 * Plugin Name: Thisgun Trends Widget
 * Description: Google Trends RSS 기반 실시간 인기 검색어 위젯
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Fetch trending data from Google Trends RSS
 * ────────────────────────────────────────────── */
function thisgun_get_trends_data() {
    $cached = get_transient( 'thisgun_trends_data' );
    if ( false !== $cached ) {
        return $cached;
    }

    $url      = 'https://trends.google.com/trending/rss?geo=KR';
    $response = wp_remote_get( $url, array(
        'timeout' => 15,
        'headers' => array(
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ),
    ) );

    if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
        $fallback = get_option( 'thisgun_trends_backup' );
        return $fallback ?: array();
    }

    $body = wp_remote_retrieve_body( $response );
    if ( empty( $body ) ) {
        $fallback = get_option( 'thisgun_trends_backup' );
        return $fallback ?: array();
    }

    // Suppress XML warnings
    libxml_use_internal_errors( true );
    $xml = simplexml_load_string( $body );
    libxml_clear_errors();

    if ( ! $xml || ! isset( $xml->channel->item ) ) {
        $fallback = get_option( 'thisgun_trends_backup' );
        return $fallback ?: array();
    }

    $trends = array();
    $count  = 0;

    foreach ( $xml->channel->item as $item ) {
        if ( $count >= 20 ) {
            break;
        }

        $title   = (string) $item->title;
        $traffic = '';
        $link    = (string) $item->link;
        $pubDate = (string) $item->pubDate;

        // Try to get traffic number from ht namespace
        $ht = $item->children( 'ht', true );
        if ( $ht && isset( $ht->approx_traffic ) ) {
            $traffic = (string) $ht->approx_traffic;
        }

        // Try to get news item titles
        $newsItems = array();
        if ( $ht && isset( $ht->news_item ) ) {
            foreach ( $ht->news_item as $news ) {
                $newsTitle = (string) $news->news_item_title;
                $newsUrl   = (string) $news->news_item_url;
                if ( $newsTitle ) {
                    $newsItems[] = array(
                        'title' => $newsTitle,
                        'url'   => $newsUrl,
                    );
                }
            }
        }

        $trends[] = array(
            'rank'    => $count + 1,
            'keyword' => $title,
            'traffic' => $traffic,
            'link'    => $link,
            'pubDate' => $pubDate,
            'news'    => array_slice( $newsItems, 0, 2 ),
        );
        $count++;
    }

    if ( ! empty( $trends ) ) {
        $ttl = defined('THISGUN_CACHE_TRENDS') ? THISGUN_CACHE_TRENDS : 1800; set_transient( 'thisgun_trends_data', $trends, $ttl ); // 30 min cache
        update_option( 'thisgun_trends_backup', $trends, false );
    }

    return $trends;
}

/* ──────────────────────────────────────────────
 *  2. Time-ago helper (Korean)
 * ────────────────────────────────────────────── */
function thisgun_trends_time_ago( $pubDate ) {
    if ( empty( $pubDate ) ) {
        return '';
    }

    $timestamp = strtotime( $pubDate );
    if ( ! $timestamp ) {
        return '';
    }

    $diff = time() - $timestamp;

    if ( $diff < 60 ) {
        return '방금 전';
    } elseif ( $diff < 3600 ) {
        return intval( $diff / 60 ) . '분 전';
    } elseif ( $diff < 86400 ) {
        return intval( $diff / 3600 ) . '시간 전';
    } else {
        return intval( $diff / 86400 ) . '일 전';
    }
}

/* ──────────────────────────────────────────────
 *  3. Rank badge CSS class
 * ────────────────────────────────────────────── */
function thisgun_trends_rank_class( $rank ) {
    if ( $rank === 1 ) {
        return 'tg-rank-1';
    } elseif ( $rank === 2 ) {
        return 'tg-rank-2';
    } elseif ( $rank === 3 ) {
        return 'tg-rank-3';
    } elseif ( $rank <= 7 ) {
        return 'tg-rank-mid';
    } else {
        return 'tg-rank-low';
    }
}

/* ──────────────────────────────────────────────
 *  4. Render sidebar (compact) version — top 10
 * ────────────────────────────────────────────── */
function thisgun_trends_render_widget() {
    $trends = thisgun_get_trends_data();

    ob_start();
    thisgun_trends_styles();
    ?>
    <div class="tg-trends-widget">
        <div class="tg-trends-header">
            <span class="tg-trends-title">&#x1F525; &#xC2E4;&#xC2DC;&#xAC04; &#xC778;&#xAE30; &#xAC80;&#xC0C9;&#xC5B4;</span>
            <span class="tg-trends-update"><?php echo esc_html( gmdate( 'H:i', time() + 9 * 3600 ) ); ?> &#xAE30;&#xC900;</span>
        </div>
        <?php if ( empty( $trends ) ) : ?>
            <div style="padding:24px 20px;text-align:center;color:#999;font-size:14px;">&#xC778;&#xAE30; &#xAC80;&#xC0C9;&#xC5B4;&#xB97C; &#xBD88;&#xB7EC;&#xC624;&#xB294; &#xC911;...</div>
        <?php else : ?>
            <ul class="tg-trends-list">
                <?php
                $show = array_slice( $trends, 0, 10 );
                foreach ( $show as $item ) :
                    $search_url = 'https://www.google.com/search?q=' . rawurlencode( $item['keyword'] );
                    $rank_class = thisgun_trends_rank_class( $item['rank'] );
                ?>
                <li>
                    <a class="tg-trends-item" href="<?php echo esc_url( $search_url ); ?>" target="_blank" rel="noopener noreferrer">
                        <span class="tg-trends-rank <?php echo esc_attr( $rank_class ); ?>"><?php echo esc_html( $item['rank'] ); ?></span>
                        <span class="tg-trends-keyword"><?php echo esc_html( $item['keyword'] ); ?></span>
                        <?php if ( ! empty( $item['traffic'] ) ) : ?>
                            <span class="tg-trends-traffic"><?php echo esc_html( $item['traffic'] ); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <a class="tg-trends-more" href="<?php echo esc_url( home_url( '/trends/' ) ); ?>">&#xB354;&#xBCF4;&#xAE30; &rarr;</a>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  5. Render full page version — all 20 with news
 * ────────────────────────────────────────────── */
function thisgun_trends_render_full() {
    $trends = thisgun_get_trends_data();
    $update_time = gmdate( 'H:i', time() + 9 * 3600 );

    ob_start();
    thisgun_trends_page_styles();
    ?>
    <div class="tgtp-wrap">
        <div class="tgtp-hero">
            <div class="tgtp-hero-inner">
                <h2 class="tgtp-hero-title">실시간 인기 검색어</h2>
                <p class="tgtp-hero-sub">대한민국에서 지금 가장 많이 검색하는 키워드</p>
                <div class="tgtp-hero-meta">
                    <span class="tgtp-live-dot"></span> 실시간 &middot; <?php echo esc_html( $update_time ); ?> 기준 &middot; 30분마다 업데이트
                </div>
            </div>
        </div>

        <?php if ( empty( $trends ) ) : ?>
            <div class="tgtp-empty">인기 검색어를 불러오는 중...</div>
        <?php else : ?>
            <div class="tgtp-grid">
                <?php foreach ( $trends as $item ) :
                    $search_url = 'https://www.google.com/search?q=' . rawurlencode( $item['keyword'] );
                    $rank = $item['rank'];
                    $time_ago = thisgun_trends_time_ago( $item['pubDate'] );
                    $is_top3 = $rank <= 3;
                ?>
                <a class="tgtp-card <?php echo $is_top3 ? 'tgtp-card-top' : ''; ?>" href="<?php echo esc_url( $search_url ); ?>" target="_blank" rel="noopener noreferrer">
                    <div class="tgtp-card-rank <?php echo esc_attr( thisgun_trends_rank_class( $rank ) ); ?>"><?php echo esc_html( $rank ); ?></div>
                    <div class="tgtp-card-body">
                        <div class="tgtp-card-keyword"><?php echo esc_html( $item['keyword'] ); ?></div>
                        <?php if ( ! empty( $item['news'] ) ) : ?>
                            <div class="tgtp-card-news">
                                <?php foreach ( $item['news'] as $news ) : ?>
                                    <div class="tgtp-news-item" onclick="event.preventDefault();event.stopPropagation();window.open('<?php echo esc_url( $news['url'] ); ?>','_blank');">
                                        <span class="tgtp-news-dot">&#8226;</span>
                                        <?php echo esc_html( mb_strimwidth( $news['title'], 0, 60, '...' ) ); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="tgtp-card-side">
                        <?php if ( ! empty( $item['traffic'] ) ) : ?>
                            <div class="tgtp-card-traffic"><?php echo esc_html( $item['traffic'] ); ?></div>
                        <?php endif; ?>
                        <?php if ( $time_ago ) : ?>
                            <div class="tgtp-card-time"><?php echo esc_html( $time_ago ); ?></div>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="tgtp-footer">
            <p>데이터 출처: Google Trends (대한민국)</p>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function thisgun_trends_page_styles() {
    static $page_printed = false;
    if ( $page_printed ) return;
    $page_printed = true;
    // Also print base styles for sidebar widget if on same page
    thisgun_trends_styles();
    ?>
    <style>
    .tgtp-wrap { max-width: 900px; margin: 0 auto; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }

    /* Hero */
    .tgtp-hero { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 20px; padding: 40px 32px; margin-bottom: 28px; text-align: center; position: relative; overflow: hidden; }
    .tgtp-hero::before { content: ''; position: absolute; top: -50%; right: -20%; width: 300px; height: 300px; background: rgba(255,255,255,0.08); border-radius: 50%; }
    .tgtp-hero::after { content: ''; position: absolute; bottom: -40%; left: -10%; width: 250px; height: 250px; background: rgba(255,255,255,0.05); border-radius: 50%; }
    .tgtp-hero-inner { position: relative; z-index: 1; }
    .tgtp-hero-title { font-size: 28px; font-weight: 800; color: #fff; margin: 0 0 8px; }
    .tgtp-hero-sub { font-size: 15px; color: rgba(255,255,255,0.85); margin: 0 0 16px; }
    .tgtp-hero-meta { font-size: 13px; color: rgba(255,255,255,0.7); display: flex; align-items: center; justify-content: center; gap: 6px; }
    .tgtp-live-dot { width: 8px; height: 8px; background: #4ade80; border-radius: 50%; display: inline-block; animation: tgtp-pulse 1.5s infinite; }
    @keyframes tgtp-pulse { 0%,100% { opacity: 1; } 50% { opacity: 0.4; } }

    /* Grid */
    .tgtp-grid { display: flex; flex-direction: column; gap: 12px; }

    /* Card */
    .tgtp-card { display: flex; align-items: center; background: #fff; border-radius: 14px; padding: 18px 22px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-decoration: none; color: inherit; transition: all 0.25s ease; border: 1px solid #f0f0f0; }
    .tgtp-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); border-color: #667eea; }
    .tgtp-card-top { border-left: 4px solid; }
    .tgtp-card-top:nth-child(1) { border-left-color: #ff4444; }
    .tgtp-card-top:nth-child(2) { border-left-color: #ff6b35; }
    .tgtp-card-top:nth-child(3) { border-left-color: #ff8c42; }

    /* Rank */
    .tgtp-card-rank { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; flex-shrink: 0; margin-right: 18px; }

    /* Body */
    .tgtp-card-body { flex: 1; min-width: 0; }
    .tgtp-card-keyword { font-size: 17px; font-weight: 700; color: #1a1a2e; line-height: 1.3; }
    .tgtp-card-news { margin-top: 8px; }
    .tgtp-news-item { font-size: 13px; color: #777; line-height: 1.6; display: flex; align-items: baseline; gap: 6px; cursor: pointer; }
    .tgtp-news-item:hover { color: #667eea; }
    .tgtp-news-dot { color: #ccc; font-size: 10px; flex-shrink: 0; }

    /* Side */
    .tgtp-card-side { flex-shrink: 0; text-align: right; margin-left: 16px; }
    .tgtp-card-traffic { font-size: 13px; font-weight: 700; color: #667eea; background: #f0f0ff; padding: 4px 10px; border-radius: 20px; display: inline-block; margin-bottom: 4px; }
    .tgtp-card-time { font-size: 11px; color: #bbb; }

    /* Footer */
    .tgtp-footer { text-align: center; padding: 20px; font-size: 12px; color: #ccc; }

    /* Empty */
    .tgtp-empty { text-align: center; padding: 60px 20px; font-size: 15px; color: #999; }

    /* Dark Mode */
    body.dark-mode .tgtp-hero { background: linear-gradient(135deg, #4338ca 0%, #581c87 100%); }
    body.dark-mode .tgtp-card { background: #1f2937; border-color: #374151; }
    body.dark-mode .tgtp-card:hover { border-color: #818cf8; box-shadow: 0 6px 20px rgba(0,0,0,0.3); }
    body.dark-mode .tgtp-card-keyword { color: #e4e4e7; }
    body.dark-mode .tgtp-news-item { color: #a1a1aa; }
    body.dark-mode .tgtp-news-item:hover { color: #818cf8; }
    body.dark-mode .tgtp-card-traffic { background: #312e81; color: #a5b4fc; }
    body.dark-mode .tgtp-card-time { color: #52525b; }
    body.dark-mode .tgtp-footer { color: #52525b; }

    /* Mobile */
    @media (max-width: 600px) {
        .tgtp-hero { padding: 28px 20px; border-radius: 16px; margin-bottom: 20px; }
        .tgtp-hero-title { font-size: 22px; }
        .tgtp-hero-sub { font-size: 13px; }
        .tgtp-grid { gap: 8px; }
        .tgtp-card { padding: 14px 16px; border-radius: 12px; }
        .tgtp-card-rank { width: 32px; height: 32px; font-size: 13px; margin-right: 12px; border-radius: 10px; }
        .tgtp-card-keyword { font-size: 15px; }
        .tgtp-card-news { margin-top: 6px; }
        .tgtp-news-item { font-size: 12px; }
        .tgtp-card-traffic { font-size: 11px; padding: 3px 8px; }
    }
    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  6. CSS styles (output once per page)
 * ────────────────────────────────────────────── */
function thisgun_trends_styles() {
    static $printed = false;
    if ( $printed ) {
        return;
    }
    $printed = true;
    ?>
    <style>
    /* ── Trends Widget Base ── */
    .tg-trends-widget{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:480px;margin:0 auto}
    .tg-trends-header{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #f0f0f0}
    .tg-trends-title{font-size:16px;font-weight:700;color:#333}
    .tg-trends-update{font-size:11px;color:#bbb}
    .tg-trends-list{list-style:none;margin:0;padding:0}
    .tg-trends-item{display:flex;align-items:center;padding:10px 20px;border-bottom:1px solid #f8f8f8;transition:background .2s;cursor:pointer;text-decoration:none;color:inherit}
    .tg-trends-item:hover{background:#f5f7ff}
    .tg-trends-item:last-child{border-bottom:none}
    li:last-child .tg-trends-item{border-bottom:none}
    .tg-trends-rank{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;margin-right:14px;flex-shrink:0}
    .tg-rank-1{background:#ff4444;color:#fff}
    .tg-rank-2{background:#ff6b35;color:#fff}
    .tg-rank-3{background:#ff8c42;color:#fff}
    .tg-rank-mid{background:#ffd166;color:#333}
    .tg-rank-low{background:#f0f0f0;color:#666}
    .tg-trends-keyword{font-size:14px;font-weight:600;color:#333;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .tg-trends-traffic{font-size:11px;color:#999;flex-shrink:0;margin-left:8px}
    .tg-trends-more{display:block;text-align:center;padding:12px;font-size:13px;color:#3498db;text-decoration:none;border-top:1px solid #f0f0f0;font-weight:600}
    .tg-trends-more:hover{background:#f8f9ff}

    /* ── Full Page Version ── */
    .tg-trends-page{max-width:800px}
    .tg-trends-page .tg-trends-item{padding:14px 24px}
    .tg-trends-page .tg-trends-keyword{font-size:16px}
    .tg-trends-content{flex:1;min-width:0}
    .tg-trends-content .tg-trends-keyword{display:block}
    .tg-trends-news{margin-top:4px;font-size:12px;color:#888;line-height:1.6}
    .tg-trends-news a{color:#666;text-decoration:none}
    .tg-trends-news a:hover{color:#3498db;text-decoration:underline}
    .tg-trends-meta{flex-shrink:0;text-align:right;margin-left:12px;display:flex;flex-direction:column;align-items:flex-end;gap:2px}
    .tg-trends-time{font-size:11px;color:#bbb}

    /* ── Dark Mode ── */
    body.dark-mode .tg-trends-widget{background:#1f2937;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .tg-trends-header{border-bottom-color:#374151}
    body.dark-mode .tg-trends-title{color:#e4e4e7}
    body.dark-mode .tg-trends-update{color:#71717a}
    body.dark-mode .tg-trends-item{border-bottom-color:#2d3748}
    body.dark-mode .tg-trends-item:hover{background:#2d3748}
    body.dark-mode .tg-trends-keyword{color:#e4e4e7}
    body.dark-mode .tg-trends-traffic{color:#71717a}
    body.dark-mode .tg-trends-time{color:#52525b}
    body.dark-mode .tg-rank-low{background:#374151;color:#a1a1aa}
    body.dark-mode .tg-trends-more{border-top-color:#374151;color:#60a5fa}
    body.dark-mode .tg-trends-more:hover{background:#2d3748}
    body.dark-mode .tg-trends-news a{color:#a1a1aa}
    body.dark-mode .tg-trends-news a:hover{color:#60a5fa}

    /* ── Mobile Responsive ── */
    @media (max-width: 600px) {
        .tg-trends-widget{border-radius:12px}
        .tg-trends-header{padding:12px 16px}
        .tg-trends-title{font-size:14px}
        .tg-trends-item{padding:8px 16px}
        .tg-trends-rank{width:24px;height:24px;font-size:11px;margin-right:10px}
        .tg-trends-keyword{font-size:13px}
        .tg-trends-page .tg-trends-item{padding:10px 16px}
        .tg-trends-page .tg-trends-keyword{font-size:14px}
        .tg-trends-news{font-size:11px}
        .tg-trends-meta{margin-left:8px}
    }
    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  7. Shortcode: [thisgun_trends]
 * ────────────────────────────────────────────── */
add_shortcode( 'thisgun_trends', function () {
    return thisgun_trends_render_full();
} );

/* ──────────────────────────────────────────────
 *  8. WP_Widget class
 * ────────────────────────────────────────────── */
class Thisgun_Trends_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'thisgun_trends',
            "\xEC\x8B\xA4\xEC\x8B\x9C\xEA\xB0\x84 \xEC\x9D\xB8\xEA\xB8\xB0 \xEA\xB2\x80\xEC\x83\x89\xEC\x96\xB4",
            array( 'description' => 'Google Trends RSS \xEA\xB8\xB0\xEB\xB0\x98 \xEC\x8B\xA4\xEC\x8B\x9C\xEA\xB0\x84 \xEC\x9D\xB8\xEA\xB8\xB0 \xEA\xB2\x80\xEC\x83\x89\xEC\x96\xB4 \xEC\x9C\x84\xEC\xA0\xAF' )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        echo thisgun_trends_render_widget();
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        ?>
        <p>Google Trends RSS&#xB97C; &#xD1B5;&#xD574; &#xD55C;&#xAD6D; &#xC2E4;&#xC2DC;&#xAC04; &#xC778;&#xAE30; &#xAC80;&#xC0C9;&#xC5B4; &#xC0C1;&#xC704; 10&#xAC1C;&#xB97C; &#xD45C;&#xC2DC;&#xD569;&#xB2C8;&#xB2E4;.</p>
        <p><small>API &#xD0A4;&#xAC00; &#xD544;&#xC694;&#xD558;&#xC9C0; &#xC54A;&#xC2B5;&#xB2C8;&#xB2E4;. 30&#xBD84; &#xCE90;&#xC2DC;.</small></p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        return $new_instance;
    }
}

/* ──────────────────────────────────────────────
 *  9. Register widget
 * ────────────────────────────────────────────── */
add_action( 'widgets_init', function () {
    register_widget( 'Thisgun_Trends_Widget' );
} );

/* ──────────────────────────────────────────────
 *  10. Auto-add to sidebar-1 after stock widget (once)
 * ────────────────────────────────────────────── */
add_action( 'init', function () {
    // Only run once
    if ( get_option( 'thisgun_trends_widget_installed' ) ) {
        return;
    }

    $sidebars = get_option( 'sidebars_widgets', array() );
    if ( ! is_array( $sidebars ) || empty( $sidebars['sidebar-1'] ) ) {
        return;
    }

    // Check if already in sidebar
    foreach ( $sidebars['sidebar-1'] as $widget_id ) {
        if ( strpos( $widget_id, 'thisgun_trends' ) === 0 ) {
            update_option( 'thisgun_trends_widget_installed', 1 );
            return;
        }
    }

    // Find next instance number
    $widget_settings = get_option( 'widget_thisgun_trends', array() );
    if ( ! is_array( $widget_settings ) ) {
        $widget_settings = array();
    }

    $instance_num = 1;
    if ( ! empty( $widget_settings ) ) {
        $keys = array_filter( array_keys( $widget_settings ), 'is_int' );
        if ( ! empty( $keys ) ) {
            $instance_num = max( $keys ) + 1;
        }
    }

    // Create widget instance
    $widget_settings[ $instance_num ] = array();
    $widget_settings['_multiwidget']  = 1;
    update_option( 'widget_thisgun_trends', $widget_settings );

    // Insert after stock widget (find its position)
    $widget_id  = 'thisgun_trends-' . $instance_num;
    $insert_pos = false;

    foreach ( $sidebars['sidebar-1'] as $idx => $sid ) {
        if ( strpos( $sid, 'thisgun_stock' ) === 0 ) {
            $insert_pos = $idx + 1;
            break;
        }
    }

    if ( false !== $insert_pos ) {
        array_splice( $sidebars['sidebar-1'], $insert_pos, 0, array( $widget_id ) );
    } else {
        // Stock widget not found; append at end
        $sidebars['sidebar-1'][] = $widget_id;
    }

    update_option( 'sidebars_widgets', $sidebars );
    update_option( 'thisgun_trends_widget_installed', 1 );
}, 20 );
