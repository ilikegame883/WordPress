<?php
/**
 * Plugin Name: Thisgun Trends Widget
 * Description: Google Trends 한국 RSS 스냅샷과 수집 시각·저장 자료 상태 표시
 * Version: 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Fetch trending data from Google Trends RSS
 * ────────────────────────────────────────────── */
function nalkkul_trends_ttl() {
    return min( 1800, max( 60, defined( 'NALKKUL_CACHE_TRENDS' ) ? (int) NALKKUL_CACHE_TRENDS : 1800 ) );
}

function nalkkul_trends_state( $snapshot, $failed = false ) {
    $items = array();
    foreach ( (array) ( $snapshot['items'] ?? array() ) as $item ) {
        if ( ! is_array( $item ) || ! isset( $item['keyword'] ) || ! is_string( $item['keyword'] ) || '' === trim( $item['keyword'] ) ) { continue; }
        $news = array();
        foreach ( (array) ( $item['news'] ?? array() ) as $entry ) {
            if ( is_array( $entry ) && isset( $entry['title'], $entry['url'] ) && is_string( $entry['title'] ) && is_string( $entry['url'] )
                && in_array( parse_url( $entry['url'], PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
                $news[] = array( 'title' => wp_strip_all_tags( $entry['title'] ), 'url' => $entry['url'] );
            }
        }
        $items[] = array(
            'rank' => count( $items ) + 1, 'keyword' => wp_strip_all_tags( $item['keyword'] ),
            'traffic' => isset( $item['traffic'] ) && is_scalar( $item['traffic'] ) ? (string) $item['traffic'] : '',
            'pubDate' => isset( $item['pubDate'] ) && is_string( $item['pubDate'] ) ? $item['pubDate'] : '',
            'news' => array_slice( $news, 0, 2 ),
        );
        if ( count( $items ) >= 20 ) { break; }
    }
    $fetched_at = (int) ( $snapshot['fetched_at'] ?? 0 );
    $age = time() - $fetched_at;
    $stale = $failed || ! $items || ! $fetched_at || $age < -300 || $age > nalkkul_trends_ttl();
    return array(
        'items' => array_slice( $items, 0, 20 ),
        'fetched_at' => $fetched_at,
        'is_stale' => $stale,
        'warning' => ! $items ? '현재 자료를 가져오지 못했습니다. 원본 Google Trends에서 확인해주세요.'
            : ( $stale ? '저장된 자료입니다. 현재의 급상승 검색어나 검색량 순위로 해석하지 마세요.' : '' ),
    );
}

function nalkkul_get_trends_snapshot() {
    $cached = get_transient( 'nalkkul_trends_v2' );
    if ( is_array( $cached ) && ! empty( $cached['items'] ) ) {
        return nalkkul_trends_state( $cached );
    }
    $saved = get_option( 'nalkkul_trends_backup_v2', array() );
    if ( ! is_array( $saved ) || empty( $saved['items'] ) ) {
        // Legacy rows have no collection timestamp; never stamp them with the current time.
        $legacy = get_option( 'nalkkul_trends_backup', array() );
        $saved = array( 'items' => is_array( $legacy ) ? $legacy : array(), 'fetched_at' => 0 );
    }
    if ( get_transient( 'nalkkul_trends_retry_v2' ) ) {
        return nalkkul_trends_state( $saved, true );
    }
    $response = wp_remote_get( 'https://trends.google.com/trending/rss?geo=KR', array(
        'timeout' => 8,
        'limit_response_size' => 1048576,
        'headers' => array( 'User-Agent' => 'nalkkul.com public-data utility' ),
    ) );
    $items = array();
    if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
        $body = wp_remote_retrieve_body( $response );
        $prior = libxml_use_internal_errors( true );
        $xml = '' !== trim( $body ) && ! str_contains( strtoupper( $body ), '<!DOCTYPE' )
            ? simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET ) : false;
        libxml_clear_errors();
        libxml_use_internal_errors( $prior );
        if ( $xml && isset( $xml->channel->item ) ) {
            foreach ( $xml->channel->item as $item ) {
                $title = trim( wp_strip_all_tags( (string) $item->title ) );
                if ( '' === $title ) { continue; }
                $ht = $item->children( 'ht', true );
                $news = array();
                if ( $ht && isset( $ht->news_item ) ) {
                    foreach ( $ht->news_item as $entry ) {
                        $url = (string) $entry->news_item_url;
                        if ( in_array( parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
                            $news[] = array( 'title' => wp_strip_all_tags( (string) $entry->news_item_title ), 'url' => $url );
                        }
                        if ( count( $news ) >= 2 ) { break; }
                    }
                }
                $items[] = array(
                    'rank' => count( $items ) + 1, 'keyword' => $title,
                    'traffic' => $ht ? (string) $ht->approx_traffic : '',
                    'pubDate' => (string) $item->pubDate, 'news' => $news,
                );
                if ( count( $items ) >= 20 ) { break; }
            }
        }
    }
    if ( ! $items ) {
        set_transient( 'nalkkul_trends_retry_v2', 1, 300 );
        return nalkkul_trends_state( $saved, true );
    }
    $snapshot = array( 'items' => $items, 'fetched_at' => time() );
    set_transient( 'nalkkul_trends_v2', $snapshot, nalkkul_trends_ttl() );
    update_option( 'nalkkul_trends_backup_v2', $snapshot, false );
    delete_transient( 'nalkkul_trends_retry_v2' );
    return nalkkul_trends_state( $snapshot );
}

function nalkkul_get_trends_data() {
    return nalkkul_get_trends_snapshot()['items'];
}

function nalkkul_trends_collection_label( $snapshot ) {
    return empty( $snapshot['fetched_at'] ) ? '수집 시각 미확인'
        : '사이트 수집: ' . wp_date( 'Y-m-d H:i:s', $snapshot['fetched_at'], new DateTimeZone( 'Asia/Seoul' ) ) . ' KST';
}

add_action( 'template_redirect', function () {
    if ( is_page( 652 ) ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) ) { define( 'DONOTCACHEPAGE', true ); }
        nocache_headers();
        header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true );
    }
}, 0 );

/* ──────────────────────────────────────────────
 *  2. Time-ago helper (Korean)
 * ────────────────────────────────────────────── */
function nalkkul_trends_time_ago( $pubDate ) {
    if ( empty( $pubDate ) ) {
        return '';
    }

    $timestamp = strtotime( $pubDate );
    if ( ! $timestamp ) {
        return '';
    }

    $diff = time() - $timestamp;

    if ( $diff < -300 ) {
        return '';
    } elseif ( $diff < 60 ) {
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
function nalkkul_trends_rank_class( $rank ) {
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
function nalkkul_trends_render_widget() {
    $snapshot = nalkkul_get_trends_snapshot();
    $trends = $snapshot['items'];

    ob_start();
    nalkkul_trends_styles();
    ?>
    <div class="tg-trends-widget">
        <div class="tg-trends-header">
            <span class="tg-trends-title">Google 급상승 검색어</span>
            <span class="tg-trends-update"><?php echo esc_html( nalkkul_trends_collection_label( $snapshot ) ); ?></span>
        </div>
        <p style="padding:8px 16px;margin:0;font-size:12px;">한국 RSS 스냅샷 · 아래 숫자는 RSS 표시 순서입니다. 현재 상태는 원본에서 확인하세요.</p>
        <?php if ( $snapshot['warning'] ) : ?><p role="status" style="padding:8px 16px;"><?php echo esc_html( $snapshot['warning'] ); ?></p><?php endif; ?>
        <?php if ( empty( $trends ) ) : ?>
            <p style="padding:8px 16px;"><a href="https://trends.google.com/trending?geo=KR">Google Trends 원본</a></p>
        <?php else : ?>
            <ul class="tg-trends-list">
                <?php
                $show = array_slice( $trends, 0, 10 );
                foreach ( $show as $item ) :
                    $search_url = 'https://www.google.com/search?q=' . rawurlencode( $item['keyword'] );
                    $rank_class = nalkkul_trends_rank_class( $item['rank'] );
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
function nalkkul_trends_render_full() {
    $snapshot = nalkkul_get_trends_snapshot();
    $trends = $snapshot['items'];

    ob_start();
    nalkkul_trends_page_styles();
    ?>
    <div class="tgtp-wrap">
        <div class="tgtp-hero">
            <div class="tgtp-hero-inner">
                <h2 class="tgtp-hero-title">Google 급상승 검색어 스냅샷</h2>
                <p class="tgtp-hero-sub">Google Trends 한국 RSS에서 가져온 최대 20개 항목 · 전국 검색량 순위 아님</p>
                <div class="tgtp-hero-meta">
                    <?php echo esc_html( nalkkul_trends_collection_label( $snapshot ) ); ?> · 요청 시 수집/캐시 재사용 · 자동 갱신 아님
                </div>
            </div>
        </div>

        <?php if ( empty( $trends ) ) : ?>
            <p class="tgtp-empty" role="status"><?php echo esc_html( $snapshot['warning'] ); ?> <a href="https://trends.google.com/trending?geo=KR">원본 확인</a></p>
        <?php else : ?>
            <?php if ( $snapshot['warning'] ) : ?><p role="status"><?php echo esc_html( $snapshot['warning'] ); ?></p><?php endif; ?>
            <div class="tgtp-grid">
                <?php foreach ( $trends as $item ) :
                    $search_url = 'https://www.google.com/search?q=' . rawurlencode( $item['keyword'] );
                    $rank = $item['rank'];
                    $item_time = ! empty( $item['pubDate'] ) ? strtotime( $item['pubDate'] ) : false;
                    $time_ago = $item_time ? wp_date( 'Y-m-d H:i', $item_time, new DateTimeZone( 'Asia/Seoul' ) ) . ' KST' : '';
                    $is_top3 = $rank <= 3;
                ?>
                <article class="tgtp-card <?php echo $is_top3 ? 'tgtp-card-top' : ''; ?>">
                    <div class="tgtp-card-rank <?php echo esc_attr( nalkkul_trends_rank_class( $rank ) ); ?>"><?php echo esc_html( $rank ); ?></div>
                    <div class="tgtp-card-body">
                        <a class="tgtp-card-keyword" href="<?php echo esc_url( $search_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $item['keyword'] ); ?></a>
                        <?php if ( ! empty( $item['news'] ) ) : ?>
                            <div class="tgtp-card-news">
                                <?php foreach ( $item['news'] as $news ) : ?>
                                    <a class="tgtp-news-item" href="<?php echo esc_url( $news['url'] ); ?>" target="_blank" rel="noopener noreferrer">
                                        <span class="tgtp-news-dot">&#8226;</span>
                                        <?php echo esc_html( mb_strimwidth( $news['title'], 0, 60, '...' ) ); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="tgtp-card-side">
                        <?php if ( ! empty( $item['traffic'] ) ) : ?>
                            <div class="tgtp-card-traffic"><?php echo esc_html( $item['traffic'] ); ?></div>
                        <?php endif; ?>
                        <?php if ( $time_ago ) : ?>
                            <div class="tgtp-card-time">RSS 항목 시각: <?php echo esc_html( $time_ago ); ?></div>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="tgtp-footer">
            <p>출처: <a href="https://trends.google.com/trending?geo=KR">Google Trends 한국</a>. 숫자는 RSS 순서, 검색량 표시는 제공자 추정치입니다. 사이트 방문자 수나 여러 포털 종합 순위가 아닙니다. 원본 자료 시각과 사이트 수집 시각은 다릅니다.</p>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function nalkkul_trends_page_styles() {
    static $page_printed = false;
    if ( $page_printed ) return;
    $page_printed = true;
    // Also print base styles for sidebar widget if on same page
    nalkkul_trends_styles();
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
function nalkkul_trends_styles() {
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
 *  7. Shortcode: [nalkkul_trends]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_trends', function () {
    return nalkkul_trends_render_full();
} );

/* ──────────────────────────────────────────────
 *  8. WP_Widget class
 * ────────────────────────────────────────────── */
class Thisgun_Trends_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'nalkkul_trends',
            'Google 급상승 검색어 스냅샷',
            array( 'description' => 'Google Trends 한국 RSS와 사이트 수집 시각 표시' )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        echo nalkkul_trends_render_widget();
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        ?>
        <p>Google Trends 한국 RSS의 첫 10개 항목을 표시합니다. 전체 검색량 순위가 아닙니다.</p>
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
    if ( get_option( 'nalkkul_trends_widget_installed' ) ) {
        return;
    }

    $sidebars = get_option( 'sidebars_widgets', array() );
    if ( ! is_array( $sidebars ) || empty( $sidebars['sidebar-1'] ) ) {
        return;
    }

    // Check if already in sidebar
    foreach ( $sidebars['sidebar-1'] as $widget_id ) {
        if ( strpos( $widget_id, 'nalkkul_trends' ) === 0 ) {
            update_option( 'nalkkul_trends_widget_installed', 1 );
            return;
        }
    }

    // Find next instance number
    $widget_settings = get_option( 'widget_nalkkul_trends', array() );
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
    update_option( 'widget_nalkkul_trends', $widget_settings );

    // Insert after stock widget (find its position)
    $widget_id  = 'nalkkul_trends-' . $instance_num;
    $insert_pos = false;

    foreach ( $sidebars['sidebar-1'] as $idx => $sid ) {
        if ( strpos( $sid, 'nalkkul_stock' ) === 0 ) {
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
    update_option( 'nalkkul_trends_widget_installed', 1 );
}, 20 );
