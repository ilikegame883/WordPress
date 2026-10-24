<?php
/**
 * Plugin Name: Thisgun Stock Widget
 * Description: Real-time Korean stock market & exchange rate widget (Yahoo Finance)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Withdraw the separate unofficial quote widget too; preserve its implementation and settings.
if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return; }

/* ──────────────────────────────────────────────
 *  1. Fetch stock/exchange data from Yahoo Finance
 * ────────────────────────────────────────────── */
function nalkkul_get_stock_data() {
    if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) {
        return new WP_Error( 'service_retired', '주식 시세·분석 서비스는 현재 제공하지 않습니다.' );
    }
    $cached = get_transient( 'nalkkul_stock_data' );
    if ( false !== $cached ) {
        return $cached;
    }

    $symbols = rawurlencode( '^KS11,^KQ11,KRW=X,EURKRW=X,JPYKRW=X' );

    // Try multiple Yahoo Finance endpoints
    $urls = array(
        "https://query1.finance.yahoo.com/v7/finance/quote?symbols={$symbols}",
        "https://query2.finance.yahoo.com/v7/finance/quote?symbols={$symbols}",
    );

    $body = null;
    foreach ( $urls as $url ) {
        $response = wp_remote_get( $url, array(
            'timeout' => 10,
            'headers' => array(
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ),
        ) );

        if ( ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200 ) {
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( ! empty( $body['quoteResponse']['result'] ) ) {
                break;
            }
        }
        $body = null;
    }

    // If all endpoints fail, try v8 chart API per symbol as last resort
    if ( empty( $body ) ) {
        $chart_symbols = array(
            '%5EKS11'     => '^KS11',
            '%5EKQ11'     => '^KQ11',
            'KRW%3DX'     => 'KRW=X',
            'EURKRW%3DX'  => 'EURKRW=X',
            'JPYKRW%3DX'  => 'JPYKRW=X',
        );

        $data = array();
        foreach ( $chart_symbols as $encoded => $symbol ) {
            $chart_url = "https://query1.finance.yahoo.com/v8/finance/chart/{$encoded}?interval=1d&range=1d";
            $resp = wp_remote_get( $chart_url, array(
                'timeout' => 10,
                'headers' => array(
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ),
            ) );

            if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) {
                continue;
            }

            $chart = json_decode( wp_remote_retrieve_body( $resp ), true );
            $result = $chart['chart']['result'][0] ?? null;
            if ( ! $result ) {
                continue;
            }

            $meta          = $result['meta'] ?? array();
            $price         = $meta['regularMarketPrice'] ?? 0;
            $previousClose = $meta['chartPreviousClose'] ?? $meta['previousClose'] ?? 0;
            $change        = $price - $previousClose;
            $changePct     = $previousClose > 0 ? ( $change / $previousClose ) * 100 : 0;

            // Determine marketState from currentTradingPeriod if not provided
            $market_state = $meta['marketState'] ?? '';
            if ( empty( $market_state ) ) {
                $now = time();
                $trading = $meta['currentTradingPeriod'] ?? array();
                $pre_start     = $trading['pre']['start'] ?? 0;
                $pre_end       = $trading['pre']['end'] ?? 0;
                $regular_start = $trading['regular']['start'] ?? 0;
                $regular_end   = $trading['regular']['end'] ?? 0;
                $post_start    = $trading['post']['start'] ?? 0;
                $post_end      = $trading['post']['end'] ?? 0;

                if ( $now >= $regular_start && $now < $regular_end ) {
                    $market_state = 'REGULAR';
                } elseif ( $now >= $pre_start && $now < $pre_end ) {
                    $market_state = 'PRE';
                } elseif ( $now >= $post_start && $now < $post_end ) {
                    $market_state = 'POST';
                } else {
                    $market_state = 'CLOSED';
                }
            }

            $data[ $symbol ] = array(
                'name'          => $symbol,
                'price'         => $price,
                'change'        => $change,
                'changePercent' => $changePct,
                'previousClose' => $previousClose,
                'marketState'   => $market_state,
                'time'          => $meta['regularMarketTime'] ?? time(),
            );
        }

        if ( ! empty( $data ) ) {
            $cache_time = nalkkul_stock_cache_duration();
            set_transient( 'nalkkul_stock_data', $data, $cache_time );
            update_option( 'nalkkul_stock_data_backup', $data, false );
            return $data;
        }

        // Complete failure: return backup or null
        $fallback = get_option( 'nalkkul_stock_data_backup' );
        return $fallback ?: null;
    }

    // Parse v7 quote response
    $quotes = $body['quoteResponse']['result'] ?? array();
    $data   = array();

    foreach ( $quotes as $q ) {
        $symbol          = $q['symbol'];
        $data[ $symbol ] = array(
            'name'          => $q['shortName'] ?? $symbol,
            'price'         => $q['regularMarketPrice'] ?? 0,
            'change'        => $q['regularMarketChange'] ?? 0,
            'changePercent' => $q['regularMarketChangePercent'] ?? 0,
            'previousClose' => $q['regularMarketPreviousClose'] ?? 0,
            'marketState'   => $q['marketState'] ?? 'CLOSED',
            'time'          => $q['regularMarketTime'] ?? time(),
        );
    }

    if ( empty( $data ) ) {
        $fallback = get_option( 'nalkkul_stock_data_backup' );
        return $fallback ?: null;
    }

    $cache_time = nalkkul_stock_cache_duration();
    set_transient( 'nalkkul_stock_data', $data, $cache_time );
    update_option( 'nalkkul_stock_data_backup', $data, false );

    return $data;
}

/* ──────────────────────────────────────────────
 *  2. Determine cache duration based on market hours
 * ────────────────────────────────────────────── */
function nalkkul_stock_cache_duration() {
    $kst_time = time() + ( 9 * 3600 ); // UTC+9
    $kst_hour = (int) gmdate( 'G', $kst_time );
    $kst_day  = (int) gmdate( 'N', $kst_time ); // 1=Mon, 7=Sun

    // Market hours: Mon-Fri 9:00-15:30 KST
    $is_market_hours = ( $kst_day <= 5 && $kst_hour >= 9 && $kst_hour < 16 );
    return $is_market_hours ? 600 : 1800; // 10 min vs 30 min
}

/* ──────────────────────────────────────────────
 *  3. Number formatting helpers
 * ────────────────────────────────────────────── */
function nalkkul_stock_format_price( $price ) {
    return number_format( (float) $price, 2, '.', ',' );
}

function nalkkul_stock_format_change( $change ) {
    $sign = $change > 0 ? '+' : '';
    return $sign . number_format( (float) $change, 2, '.', ',' );
}

function nalkkul_stock_format_percent( $percent ) {
    $sign = $percent > 0 ? '+' : '';
    return $sign . number_format( (float) $percent, 2 ) . '%';
}

/* ──────────────────────────────────────────────
 *  4. Determine direction class and arrow
 * ────────────────────────────────────────────── */
function nalkkul_stock_direction( $change ) {
    if ( $change > 0 ) {
        return array( 'class' => 'tg-stock-up', 'arrow' => "\xE2\x96\xB2" ); // ▲
    } elseif ( $change < 0 ) {
        return array( 'class' => 'tg-stock-down', 'arrow' => "\xE2\x96\xBC" ); // ▼
    }
    return array( 'class' => 'tg-stock-flat', 'arrow' => '-' );
}

/* ──────────────────────────────────────────────
 *  5. Market status badge
 * ────────────────────────────────────────────── */
function nalkkul_stock_market_status( $state ) {
    switch ( strtoupper( $state ) ) {
        case 'REGULAR':
            return array( 'label' => '장중', 'class' => 'open' );
        case 'PRE':
            return array( 'label' => '장전', 'class' => 'pre' );
        case 'POST':
        case 'POSTPOST':
            return array( 'label' => '장후', 'class' => 'pre' );
        default:
            return array( 'label' => '장마감', 'class' => 'closed' );
    }
}

/* ──────────────────────────────────────────────
 *  6. Render HTML
 * ────────────────────────────────────────────── */
function nalkkul_stock_render() {
    if ( defined( 'NALKKUL_STOCK_SERVICE_WITHDRAWN' ) && NALKKUL_STOCK_SERVICE_WITHDRAWN ) { return ''; }
    $data = nalkkul_get_stock_data();

    // Symbol display config
    $indices = array(
        '^KS11' => array( 'name' => '코스피', 'type' => 'index' ),
        '^KQ11' => array( 'name' => '코스닥', 'type' => 'index' ),
    );
    $currencies = array(
        'KRW=X'     => array( 'name' => '달러/원',     'type' => 'currency', 'multiply' => 1 ),
        'EURKRW=X'  => array( 'name' => '유로/원',     'type' => 'currency', 'multiply' => 1 ),
        'JPYKRW=X'  => array( 'name' => '엔(100)/원',  'type' => 'currency', 'multiply' => 100 ),
    );

    // Determine market status from first available data
    $market_state = 'CLOSED';
    $update_time  = time();
    if ( is_array( $data ) ) {
        foreach ( $data as $item ) {
            if ( ! empty( $item['marketState'] ) ) {
                $market_state = $item['marketState'];
            }
            if ( ! empty( $item['time'] ) ) {
                $update_time = $item['time'];
            }
            break;
        }
    }

    $status     = nalkkul_stock_market_status( $market_state );
    $kst_update = gmdate( 'n/j H:i', $update_time + ( 9 * 3600 ) );

    ob_start();
    ?>
    <style>
    .tg-stock{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:480px;margin:0 auto}
    .tg-stock-header{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid #f0f0f0}
    .tg-stock-title{font-size:16px;font-weight:700;color:#333}
    .tg-stock-status{font-size:11px;padding:3px 8px;border-radius:10px;font-weight:600}
    .tg-stock-status.open{background:#dcfce7;color:#166534}
    .tg-stock-status.pre{background:#fef3c7;color:#854d0e}
    .tg-stock-status.closed{background:#f1f5f9;color:#475569}
    .tg-stock-item{padding:12px 20px;border-bottom:1px solid #f8f8f8;display:flex;justify-content:space-between;align-items:center}
    .tg-stock-item:last-child{border-bottom:none}
    .tg-stock-name{font-size:14px;font-weight:600;color:#333}
    .tg-stock-right{text-align:right}
    .tg-stock-price{font-size:16px;font-weight:700}
    .tg-stock-change{font-size:12px;margin-top:2px}
    .tg-stock-up .tg-stock-price,.tg-stock-up .tg-stock-change{color:#d32f2f}
    .tg-stock-down .tg-stock-price,.tg-stock-down .tg-stock-change{color:#1565c0}
    .tg-stock-flat .tg-stock-price,.tg-stock-flat .tg-stock-change{color:#757575}
    .tg-stock-section{padding:8px 20px 4px;font-size:12px;font-weight:700;color:#475569;background:#fafafa}
    .tg-stock-footer{padding:8px 20px;font-size:11px;color:#475569;text-align:center;border-top:1px solid #f0f0f0}
    .tg-stock-loading{padding:32px 20px;text-align:center;color:#475569;font-size:14px}
    /* Dark mode */
    body.dark-mode .tg-stock{background:#1f2937;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .tg-stock-header{border-bottom-color:#374151}
    body.dark-mode .tg-stock-title,body.dark-mode .tg-stock-name{color:#e4e4e7}
    body.dark-mode .tg-stock-item{border-bottom-color:#2d3748}
    body.dark-mode .tg-stock-section{background:#16213e;color:#cbd5e1}
    body.dark-mode .tg-stock-footer{color:#cbd5e1;border-top-color:#374151}
    body.dark-mode .tg-stock-flat .tg-stock-price,body.dark-mode .tg-stock-flat .tg-stock-change{color:#a1a1aa}
    body.dark-mode .tg-stock-status.open{background:#14532d;color:#bbf7d0}
    body.dark-mode .tg-stock-status.pre{background:#713f12;color:#fde68a}
    body.dark-mode .tg-stock-status.closed{background:#334155;color:#e2e8f0}
    body.dark-mode .tg-stock-loading{color:#71717a}
    </style>
    <div class="tg-stock">
    <?php if ( empty( $data ) || ! is_array( $data ) ) : ?>
        <div class="tg-stock-header">
            <span class="tg-stock-title">증시</span>
            <span class="tg-stock-status closed">장마감</span>
        </div>
        <div class="tg-stock-loading">증시 정보를 불러오는 중...</div>
    <?php else : ?>
        <div class="tg-stock-header">
            <span class="tg-stock-title">증시</span>
            <span class="tg-stock-status <?php echo esc_attr( $status['class'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
        </div>

        <?php // Stock indices
        foreach ( $indices as $symbol => $config ) :
            if ( ! isset( $data[ $symbol ] ) ) continue;
            $item = $data[ $symbol ];
            $dir  = nalkkul_stock_direction( $item['change'] );
        ?>
        <div class="tg-stock-item <?php echo esc_attr( $dir['class'] ); ?>">
            <span class="tg-stock-name"><?php echo esc_html( $config['name'] ); ?></span>
            <div class="tg-stock-right">
                <div class="tg-stock-price"><?php echo esc_html( nalkkul_stock_format_price( $item['price'] ) ); ?></div>
                <div class="tg-stock-change"><?php echo esc_html( $dir['arrow'] . ' ' . number_format( abs( $item['change'] ), 2, '.', ',' ) . ' (' . nalkkul_stock_format_percent( $item['changePercent'] ) . ')' ); ?></div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="tg-stock-section">환율</div>

        <?php // Exchange rates
        foreach ( $currencies as $symbol => $config ) :
            if ( ! isset( $data[ $symbol ] ) ) continue;
            $item     = $data[ $symbol ];
            $multiply = $config['multiply'];
            $price    = $item['price'] * $multiply;
            $change   = $item['change'] * $multiply;
            $dir      = nalkkul_stock_direction( $change );
        ?>
        <div class="tg-stock-item <?php echo esc_attr( $dir['class'] ); ?>">
            <span class="tg-stock-name"><?php echo esc_html( $config['name'] ); ?></span>
            <div class="tg-stock-right">
                <div class="tg-stock-price"><?php echo esc_html( nalkkul_stock_format_price( $price ) ); ?></div>
                <div class="tg-stock-change"><?php echo esc_html( $dir['arrow'] . ' ' . number_format( abs( $change ), 2, '.', ',' ) ); ?></div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="tg-stock-footer">15분 지연 &middot; <?php echo esc_html( $kst_update ); ?> 업데이트</div>
    <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  7. Shortcode: [nalkkul_stock]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_stock', function () {
    return nalkkul_stock_render();
} );

/* ──────────────────────────────────────────────
 *  8. WP_Widget class
 * ────────────────────────────────────────────── */
class Thisgun_Stock_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'nalkkul_stock',
            '증시',
            array( 'description' => '실시간 증시/환율 위젯 (코스피, 코스닥, 환율)' )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        echo nalkkul_stock_render();
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        ?>
        <p>코스피, 코스닥, 환율(USD/EUR/JPY) 정보를 표시합니다.</p>
        <p><small>Yahoo Finance 비공식 API를 사용합니다. API 키가 필요하지 않습니다.</small></p>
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
    register_widget( 'Thisgun_Stock_Widget' );
} );

/* ──────────────────────────────────────────────
 *  10. Auto-add to sidebar-1 after weather widget (once)
 * ────────────────────────────────────────────── */
add_action( 'init', function () {
    // Only run once
    if ( get_option( 'nalkkul_stock_widget_installed' ) ) {
        return;
    }

    $sidebars = get_option( 'sidebars_widgets', array() );
    if ( ! is_array( $sidebars ) || empty( $sidebars['sidebar-1'] ) ) {
        return;
    }

    // Check if already in sidebar
    foreach ( $sidebars['sidebar-1'] as $widget_id ) {
        if ( strpos( $widget_id, 'nalkkul_stock' ) === 0 ) {
            update_option( 'nalkkul_stock_widget_installed', 1 );
            return;
        }
    }

    // Find next instance number
    $widget_settings = get_option( 'widget_nalkkul_stock', array() );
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
    $widget_settings['_multiwidget'] = 1;
    update_option( 'widget_nalkkul_stock', $widget_settings );

    // Insert after weather widget (find its position)
    $widget_id     = 'nalkkul_stock-' . $instance_num;
    $insert_pos    = false;
    $sidebar_items = $sidebars['sidebar-1'];

    foreach ( $sidebar_items as $idx => $sid ) {
        if ( strpos( $sid, 'nalkkul_weather' ) === 0 ) {
            $insert_pos = $idx + 1;
            break;
        }
    }

    if ( false !== $insert_pos ) {
        // Insert after weather widget
        array_splice( $sidebars['sidebar-1'], $insert_pos, 0, array( $widget_id ) );
    } else {
        // Weather widget not found; insert at position 1 (after first item)
        if ( count( $sidebars['sidebar-1'] ) > 0 ) {
            array_splice( $sidebars['sidebar-1'], 1, 0, array( $widget_id ) );
        } else {
            $sidebars['sidebar-1'][] = $widget_id;
        }
    }

    update_option( 'sidebars_widgets', $sidebars );
    update_option( 'nalkkul_stock_widget_installed', 1 );
}, 20 );
