<?php
/**
 * Plugin Name: Thisgun Stock Technical Analysis (주식 기술적 분석)
 * Description: 주식 기술적 분석 대시보드 - 캔들스틱 차트, 이동평균선, RSI, 볼린저 밴드 (shortcode: [nalkkul_stock_analysis])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Helpers
 * ────────────────────────────────────────────── */

define( 'NALKKUL_SA_API_URL', 'https://apis.data.go.kr/1160100/service/GetStockSecuritiesInfoService/getStockPriceInfo' );
define( 'NALKKUL_SA_RATE_LIMIT', 20 );

function nalkkul_sa_check_rate_limit() {
    $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key = 'nalkkul_sa_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }
    if ( $data['count'] >= NALKKUL_SA_RATE_LIMIT ) {
        return false;
    }
    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

function nalkkul_sa_fmt_price( $val ) {
    $val = trim( (string) $val );
    return is_numeric( $val ) ? number_format( (int) $val ) : $val;
}

function nalkkul_sa_fmt_change( $val ) {
    $num = (int) $val;
    if ( $num > 0 ) return '▲ ' . number_format( $num );
    if ( $num < 0 ) return '▼ ' . number_format( abs( $num ) );
    return '0';
}

function nalkkul_sa_fmt_pct( $val ) {
    $num  = (float) $val;
    $sign = $num > 0 ? '+' : '';
    return $sign . number_format( $num, 2 ) . '%';
}

function nalkkul_sa_fmt_volume( $val ) {
    $num = (float) $val;
    if ( $num >= 100000000 ) {
        return number_format( $num / 100000000, 1 ) . '억';
    } elseif ( $num >= 10000 ) {
        return number_format( $num / 10000, 0 ) . '만';
    }
    return number_format( $num );
}

function nalkkul_sa_fmt_large( $val ) {
    $num = (float) $val;
    if ( $num <= 0 ) return '0';
    $jo  = floor( $num / 1000000000000 );
    $eok = floor( ( $num - $jo * 1000000000000 ) / 100000000 );
    if ( $jo > 0 && $eok > 0 ) return number_format( $jo ) . '조 ' . number_format( $eok ) . '억';
    if ( $jo > 0 ) return number_format( $jo ) . '조';
    if ( $eok > 0 ) return number_format( $eok ) . '억';
    return number_format( $num );
}

function nalkkul_sa_fmt_date( $raw ) {
    $raw = trim( (string) $raw );
    if ( strlen( $raw ) < 8 ) return $raw;
    $formatted = substr( $raw, 0, 4 ) . '.' . substr( $raw, 4, 2 ) . '.' . substr( $raw, 6, 2 );

    // 오늘/어제/n일 전 표시
    $data_date = substr( $raw, 0, 4 ) . '-' . substr( $raw, 4, 2 ) . '-' . substr( $raw, 6, 2 );
    $today = current_time( 'Y-m-d' );
    $diff = (int) ( ( strtotime( $today ) - strtotime( $data_date ) ) / 86400 );

    if ( $diff === 0 ) {
        $formatted .= ' (오늘)';
    } elseif ( $diff === 1 ) {
        $formatted .= ' (어제)';
    } elseif ( $diff >= 2 && $diff <= 7 ) {
        $formatted .= ' (' . $diff . '일 전)';
    }

    return $formatted;
}

/* ──────────────────────────────────────────────
 *  2. API Fetch Functions
 * ────────────────────────────────────────────── */

/**
 * Fetch stock price data from data.go.kr API.
 * Returns array of items sorted by date ascending.
 */
function nalkkul_sa_fetch_stock( $params = array() ) {
    if ( ! defined( 'NALKKUL_DATA_GO_KR_KEY' ) || empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', '공공데이터 API 키가 설정되지 않았습니다.' );
    }

    $defaults = array(
        'numOfRows'  => 60,
        'pageNo'     => 1,
        'resultType' => 'json',
    );
    $params = wp_parse_args( $params, $defaults );

    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;
    $cache_key = 'nalkkul_sa_' . md5( wp_json_encode( $params ) );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $url = NALKKUL_SA_API_URL . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY );
    foreach ( $params as $k => $v ) {
        if ( $v !== '' ) {
            $url .= '&' . $k . '=' . rawurlencode( $v );
        }
    }

    $resp = wp_remote_get( $url, array(
        'timeout' => 20,
        'headers' => array( 'Accept' => 'application/json' ),
    ) );

    if ( is_wp_error( $resp ) ) {
        return new WP_Error( 'api_fail', 'API 요청 실패: ' . $resp->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $resp );
    $raw  = wp_remote_retrieve_body( $resp );

    if ( $code === 403 || $code === 401 ) {
        return new WP_Error( 'not_approved', '서비스 준비 중입니다. data.go.kr에서 API 활용 신청 후 이용 가능합니다.' );
    }
    if ( $code !== 200 ) {
        return new WP_Error( 'api_fail', 'API 응답 오류 (HTTP ' . $code . ')' );
    }

    $body = json_decode( $raw, true );

    if ( isset( $body['response']['header']['resultCode'] ) ) {
        $rc = $body['response']['header']['resultCode'];
        if ( $rc === 'SERVICE_ACCESS_DENIED' || $rc === '30' ) {
            return new WP_Error( 'not_approved', '서비스 준비 중입니다. data.go.kr에서 API 활용 신청 후 이용 가능합니다.' );
        }
    }

    $items = array();
    if ( isset( $body['response']['body']['items']['item'] ) ) {
        $items = $body['response']['body']['items']['item'];
        if ( isset( $items['basDt'] ) ) {
            $items = array( $items );
        }
    }

    $total = $body['response']['body']['totalCount'] ?? 0;

    $result = array(
        'totalCount' => (int) $total,
        'items'      => $items,
    );

    set_transient( $cache_key, $result, $ttl );
    return $result;
}

/* ──────────────────────────────────────────────
 *  3. Technical Analysis Calculations (PHP)
 * ────────────────────────────────────────────── */

/**
 * Calculate all technical indicators from price data.
 * $items: array sorted date ascending, each with clpr, mkp, hipr, lopr, trqu, vs, fltRt
 */
function nalkkul_sa_calculate_indicators( $items ) {
    if ( empty( $items ) ) {
        return null;
    }

    $closes  = array_map( function( $i ) { return (float) $i['clpr']; }, $items );
    $volumes = array_map( function( $i ) { return (float) $i['trqu']; }, $items );
    $count   = count( $closes );

    $latest = $items[0]; // Most recent day (index 0 after API returns desc, then reversed)

    $indicators = array();

    // --- Moving Averages ---
    $ma5  = nalkkul_sa_calc_ma( $closes, 5 );
    $ma20 = nalkkul_sa_calc_ma( $closes, 20 );
    $ma60 = nalkkul_sa_calc_ma( $closes, 60 );

    $indicators['ma'] = array(
        'ma5'       => $ma5,
        'ma20'      => $ma20,
        'ma60'      => $ma60,
        'signal'    => nalkkul_sa_detect_cross( $closes, 5, 20 ),
    );

    // --- RSI (14-day) ---
    $indicators['rsi'] = nalkkul_sa_calc_rsi( $closes, 14 );

    // --- Volume Analysis ---
    $vol_5avg = $count >= 6 ? array_sum( array_slice( $volumes, 1, 5 ) ) / 5 : 0;
    $vol_today = $volumes[0];
    $indicators['volume'] = array(
        'today'     => $vol_today,
        'avg5'      => $vol_5avg,
        'ratio'     => $vol_5avg > 0 ? round( $vol_today / $vol_5avg, 2 ) : 0,
        'surge'     => $vol_5avg > 0 && $vol_today >= $vol_5avg * 2,
    );

    // --- Bollinger Bands (20-day, 2 std) ---
    $indicators['bollinger'] = nalkkul_sa_calc_bollinger( $closes, 20, 2 );

    // --- MACD (12, 26, 9) ---
    $indicators['macd'] = nalkkul_sa_calc_macd( $closes );

    // --- Stochastic Oscillator (14, 3) ---
    $indicators['stochastic'] = nalkkul_sa_calc_stochastic( $items );

    // --- Latest price data (for AI summary) ---
    $indicators['latest'] = array(
        'clpr'  => (int) $latest['clpr'],
        'vs'    => (int) $latest['vs'],
        'fltRt' => $latest['fltRt'],
        'trqu'  => (int) $latest['trqu'],
        'basDt' => $latest['basDt'],
    );

    return $indicators;
}

function nalkkul_sa_calc_ma( $closes, $period ) {
    if ( count( $closes ) < $period ) {
        return null;
    }
    $sum = 0;
    for ( $i = 0; $i < $period; $i++ ) {
        $sum += $closes[ $i ];
    }
    return round( $sum / $period, 0 );
}

function nalkkul_sa_detect_cross( $closes, $short_p, $long_p ) {
    $n = count( $closes );
    if ( $n < $long_p + 1 ) return 'none';

    // Current MAs
    $short_now = array_sum( array_slice( $closes, 0, $short_p ) ) / $short_p;
    $long_now  = array_sum( array_slice( $closes, 0, $long_p ) ) / $long_p;

    // Previous day MAs
    $short_prev = array_sum( array_slice( $closes, 1, $short_p ) ) / $short_p;
    $long_prev  = array_sum( array_slice( $closes, 1, $long_p ) ) / $long_p;

    if ( $short_prev <= $long_prev && $short_now > $long_now ) {
        return 'golden'; // Golden cross
    }
    if ( $short_prev >= $long_prev && $short_now < $long_now ) {
        return 'dead'; // Dead cross
    }
    if ( $short_now > $long_now ) {
        return 'above'; // Short above long (bullish)
    }
    return 'below'; // Short below long (bearish)
}

function nalkkul_sa_calc_rsi( $closes, $period = 14 ) {
    $n = count( $closes );
    if ( $n < $period + 1 ) return null;

    // Calculate price changes (closes are newest first)
    $gains = array();
    $losses = array();
    for ( $i = 0; $i < $n - 1; $i++ ) {
        $change = $closes[ $i ] - $closes[ $i + 1 ]; // newer - older
        if ( $change > 0 ) {
            $gains[] = $change;
            $losses[] = 0;
        } else {
            $gains[] = 0;
            $losses[] = abs( $change );
        }
    }

    // Use first $period changes (most recent)
    $avg_gain = array_sum( array_slice( $gains, 0, $period ) ) / $period;
    $avg_loss = array_sum( array_slice( $losses, 0, $period ) ) / $period;

    if ( $avg_loss == 0 ) return 100;

    $rs  = $avg_gain / $avg_loss;
    $rsi = 100 - ( 100 / ( 1 + $rs ) );

    return round( $rsi, 1 );
}

function nalkkul_sa_calc_bollinger( $closes, $period = 20, $mult = 2 ) {
    if ( count( $closes ) < $period ) return null;

    $slice = array_slice( $closes, 0, $period );
    $mean  = array_sum( $slice ) / $period;

    $variance = 0;
    foreach ( $slice as $v ) {
        $variance += pow( $v - $mean, 2 );
    }
    $std = sqrt( $variance / $period );

    $upper  = round( $mean + $mult * $std, 0 );
    $middle = round( $mean, 0 );
    $lower  = round( $mean - $mult * $std, 0 );
    $current = $closes[0];

    $position = 'middle';
    if ( $current >= $upper ) $position = 'above_upper';
    elseif ( $current <= $lower ) $position = 'below_lower';
    elseif ( $current > $middle ) $position = 'upper_half';
    elseif ( $current < $middle ) $position = 'lower_half';

    $width = $upper > 0 ? round( ( $upper - $lower ) / $middle * 100, 2 ) : 0;

    return array(
        'upper'    => $upper,
        'middle'   => $middle,
        'lower'    => $lower,
        'position' => $position,
        'width'    => $width,
        'pct'      => ( $upper - $lower ) > 0 ? round( ( $current - $lower ) / ( $upper - $lower ) * 100, 1 ) : 50,
    );
}

/**
 * Calculate MACD (12, 26, 9)
 * $closes: array sorted newest first
 * Returns: array with macd_line, signal_line, histogram, signal, series data
 */
function nalkkul_sa_calc_macd( $closes, $fast = 12, $slow = 26, $signal_period = 9 ) {
    $n = count( $closes );
    if ( $n < $slow + $signal_period ) return null;

    // Reverse to oldest-first for EMA calculation
    $prices = array_reverse( $closes );
    $count = count( $prices );

    // Calculate EMA helper
    $calc_ema = function( $data, $period ) {
        $k = 2.0 / ( $period + 1 );
        $ema = array();
        // Seed with SMA of first $period values
        $sma = array_sum( array_slice( $data, 0, $period ) ) / $period;
        $ema[] = $sma;
        for ( $i = $period; $i < count( $data ); $i++ ) {
            $ema[] = ( $data[ $i ] * $k ) + ( end( $ema ) * ( 1 - $k ) );
        }
        return $ema;
    };

    // EMA12 and EMA26
    $ema_fast = $calc_ema( $prices, $fast );
    $ema_slow = $calc_ema( $prices, $slow );

    // MACD Line = EMA12 - EMA26 (align arrays)
    // ema_fast starts at index $fast, ema_slow starts at index $slow
    // We need to align them: ema_slow has fewer elements
    $offset = $slow - $fast; // ema_fast entries to skip to align with ema_slow start
    $macd_line = array();
    for ( $i = 0; $i < count( $ema_slow ); $i++ ) {
        $macd_line[] = $ema_fast[ $i + $offset ] - $ema_slow[ $i ];
    }

    if ( count( $macd_line ) < $signal_period ) return null;

    // Signal Line = EMA9 of MACD Line
    $signal_line_arr = $calc_ema( $macd_line, $signal_period );

    // Histogram
    $hist_offset = $signal_period; // signal_line starts $signal_period into macd_line
    $histogram = array();
    for ( $i = 0; $i < count( $signal_line_arr ); $i++ ) {
        $histogram[] = $macd_line[ $i + $signal_period - 1 + ( count( $macd_line ) - $signal_period - count( $signal_line_arr ) + 1 ) ] - $signal_line_arr[ $i ];
    }

    // Simplify: just use last values
    $macd_val    = round( end( $macd_line ), 2 );
    $signal_val  = round( end( $signal_line_arr ), 2 );
    $hist_val    = round( $macd_val - $signal_val, 2 );

    // Determine signal
    // Check previous MACD and signal for crossover
    $prev_macd   = count( $macd_line ) >= 2 ? $macd_line[ count( $macd_line ) - 2 ] : $macd_val;
    $prev_signal = count( $signal_line_arr ) >= 2 ? $signal_line_arr[ count( $signal_line_arr ) - 2 ] : $signal_val;

    $signal = 'bearish';
    if ( $prev_macd <= $prev_signal && $macd_val > $signal_val ) {
        $signal = 'bullish_cross';
    } elseif ( $prev_macd >= $prev_signal && $macd_val < $signal_val ) {
        $signal = 'bearish_cross';
    } elseif ( $macd_val > $signal_val ) {
        $signal = 'bullish';
    }

    // Build series data for charts (oldest first, aligned with price dates)
    // MACD line starts at index ($slow - 1) from the price array
    // Signal line starts at index ($slow - 1 + $signal_period - 1)
    $macd_series = array();
    $signal_series = array();
    $histogram_series = array();

    $macd_start_idx = $slow - 1; // index in $prices where MACD line starts
    for ( $i = 0; $i < count( $macd_line ); $i++ ) {
        $price_idx = $macd_start_idx + $i;
        if ( $price_idx < $count ) {
            $macd_series[] = array(
                'index' => $price_idx,
                'value' => round( $macd_line[ $i ], 2 ),
            );
        }
    }

    $sig_start_idx = $macd_start_idx + $signal_period - 1;
    for ( $i = 0; $i < count( $signal_line_arr ); $i++ ) {
        $price_idx = $sig_start_idx + $i;
        if ( $price_idx < $count ) {
            $m_idx = $signal_period - 1 + $i;
            $m_val = $m_idx < count( $macd_line ) ? $macd_line[ $m_idx ] : 0;
            $s_val = $signal_line_arr[ $i ];
            $signal_series[] = array(
                'index' => $price_idx,
                'value' => round( $s_val, 2 ),
            );
            $histogram_series[] = array(
                'index' => $price_idx,
                'value' => round( $m_val - $s_val, 2 ),
            );
        }
    }

    return array(
        'macd_line'        => $macd_val,
        'signal_line'      => $signal_val,
        'histogram'        => $hist_val,
        'signal'           => $signal,
        'macd_series'      => $macd_series,
        'signal_series'    => $signal_series,
        'histogram_series' => $histogram_series,
    );
}

/**
 * Calculate Stochastic Oscillator (%K, %D)
 * $items: array sorted newest first, each with hipr, lopr, clpr
 * Returns: k_value, d_value, signal
 */
function nalkkul_sa_calc_stochastic( $items, $period = 14, $smooth = 3 ) {
    $n = count( $items );
    if ( $n < $period + $smooth - 1 ) return null;

    // Calculate raw %K values for each day (newest first)
    $k_values = array();
    for ( $i = 0; $i <= $n - $period; $i++ ) {
        $slice = array_slice( $items, $i, $period );
        $highs = array_map( function( $it ) { return (float) $it['hipr']; }, $slice );
        $lows  = array_map( function( $it ) { return (float) $it['lopr']; }, $slice );
        $close = (float) $slice[0]['clpr']; // newest in slice

        $highest = max( $highs );
        $lowest  = min( $lows );
        $range   = $highest - $lowest;

        $k_values[] = $range > 0 ? ( $close - $lowest ) / $range * 100 : 50;
    }

    // %K = SMA of raw %K over $smooth periods (Slow Stochastic)
    if ( count( $k_values ) < $smooth ) return null;

    $k_smoothed = array();
    for ( $i = 0; $i <= count( $k_values ) - $smooth; $i++ ) {
        $k_smoothed[] = array_sum( array_slice( $k_values, $i, $smooth ) ) / $smooth;
    }

    // %D = SMA of smoothed %K over $smooth periods
    $d_values = array();
    for ( $i = 0; $i <= count( $k_smoothed ) - $smooth; $i++ ) {
        $d_values[] = array_sum( array_slice( $k_smoothed, $i, $smooth ) ) / $smooth;
    }

    $k_val = round( $k_smoothed[0], 1 ); // current %K
    $d_val = count( $d_values ) > 0 ? round( $d_values[0], 1 ) : $k_val;

    // Previous values for cross detection
    $k_prev = count( $k_smoothed ) >= 2 ? $k_smoothed[1] : $k_val;
    $d_prev = count( $d_values ) >= 2 ? $d_values[1] : $d_val;

    // Signal detection
    $signal = 'neutral';
    if ( $k_val < 20 ) {
        $signal = 'oversold';
    } elseif ( $k_val > 80 ) {
        $signal = 'overbought';
    }

    // Cross detection (more specific overrides zone)
    if ( $k_prev <= $d_prev && $k_val > $d_val ) {
        $signal = $k_val < 30 ? 'golden_cross_oversold' : 'golden_cross';
    } elseif ( $k_prev >= $d_prev && $k_val < $d_val ) {
        $signal = $k_val > 70 ? 'dead_cross_overbought' : 'dead_cross';
    }

    // Build series data for charts (we store newest-first indices mapped to oldest-first)
    $k_series = array();
    $d_series = array();
    $items_reversed_count = count( $items );

    // k_smoothed[0] corresponds to most recent, k_smoothed[n] to oldest
    for ( $i = 0; $i < count( $k_smoothed ); $i++ ) {
        // index in oldest-first array
        $idx = $items_reversed_count - 1 - $i;
        $k_series[] = array( 'index' => $idx, 'value' => round( $k_smoothed[ $i ], 2 ) );
    }
    for ( $i = 0; $i < count( $d_values ); $i++ ) {
        $idx = $items_reversed_count - 1 - $i;
        $d_series[] = array( 'index' => $idx, 'value' => round( $d_values[ $i ], 2 ) );
    }

    // Reverse so they are oldest-first for chart rendering
    $k_series = array_reverse( $k_series );
    $d_series = array_reverse( $d_series );

    return array(
        'k_value'  => $k_val,
        'd_value'  => $d_val,
        'signal'   => $signal,
        'k_series' => $k_series,
        'd_series' => $d_series,
    );
}

/**
 * Detect multi-candle patterns from items array.
 * $items: sorted newest first.
 * Returns array of detected pattern signals.
 */
function nalkkul_sa_detect_patterns( $items ) {
    $patterns = array();
    $n = count( $items );
    if ( $n < 3 ) return $patterns;

    $today     = $items[0];
    $yesterday = $items[1];

    $t_open  = (float) $today['mkp'];
    $t_close = (float) $today['clpr'];
    $t_high  = (float) $today['hipr'];
    $t_low   = (float) $today['lopr'];

    $y_open  = (float) $yesterday['mkp'];
    $y_close = (float) $yesterday['clpr'];
    $y_high  = (float) $yesterday['hipr'];
    $y_low   = (float) $yesterday['lopr'];

    // Doji: body < 10% of range
    $t_range = $t_high - $t_low;
    $t_body  = abs( $t_close - $t_open );
    if ( $t_range > 0 && $t_body / $t_range < 0.1 ) {
        $patterns[] = array( 'text' => '도지', 'color' => '#9b59b6' );
    }

    // Engulfing (장악형)
    $y_body_top = max( $y_open, $y_close );
    $y_body_bot = min( $y_open, $y_close );
    $t_body_top = max( $t_open, $t_close );
    $t_body_bot = min( $t_open, $t_close );

    if ( $t_close > $t_open && $y_close < $y_open ) {
        // Bullish engulfing: today bullish covers yesterday bearish
        if ( $t_body_top > $y_body_top && $t_body_bot < $y_body_bot ) {
            $patterns[] = array( 'text' => '상승장악형', 'color' => '#27ae60' );
        }
    }
    if ( $t_close < $t_open && $y_close > $y_open ) {
        // Bearish engulfing
        if ( $t_body_top > $y_body_top && $t_body_bot < $y_body_bot ) {
            $patterns[] = array( 'text' => '하락장악형', 'color' => '#e74c3c' );
        }
    }

    // Gap Up / Gap Down (갭상승/갭하락)
    if ( $t_low > $y_high ) {
        $patterns[] = array( 'text' => '갭상승', 'color' => '#e74c3c' );
    }
    if ( $t_high < $y_low ) {
        $patterns[] = array( 'text' => '갭하락', 'color' => '#3498db' );
    }

    // Double Bottom detection (simplified: check last 20 days)
    if ( $n >= 10 ) {
        $lows_arr = array();
        $check_range = min( 20, $n );
        for ( $i = 0; $i < $check_range; $i++ ) {
            $lows_arr[] = (float) $items[ $i ]['lopr'];
        }
        // Find two local minimums
        $min1_idx = 0; $min1_val = $lows_arr[0];
        for ( $i = 1; $i < $check_range; $i++ ) {
            if ( $lows_arr[ $i ] < $min1_val ) {
                $min1_val = $lows_arr[ $i ];
                $min1_idx = $i;
            }
        }
        // Find second minimum at least 3 days apart
        $min2_idx = -1; $min2_val = PHP_FLOAT_MAX;
        for ( $i = 0; $i < $check_range; $i++ ) {
            if ( abs( $i - $min1_idx ) >= 3 && $lows_arr[ $i ] < $min2_val ) {
                $min2_val = $lows_arr[ $i ];
                $min2_idx = $i;
            }
        }
        if ( $min2_idx >= 0 ) {
            $diff_pct = abs( $min1_val - $min2_val ) / max( $min1_val, 1 ) * 100;
            if ( $diff_pct < 3 ) { // Two lows within 3%
                // Check for a peak between them
                $start = min( $min1_idx, $min2_idx ) + 1;
                $end   = max( $min1_idx, $min2_idx );
                $peak  = 0;
                for ( $i = $start; $i < $end; $i++ ) {
                    if ( (float) $items[ $i ]['hipr'] > $peak ) {
                        $peak = (float) $items[ $i ]['hipr'];
                    }
                }
                if ( $peak > $min1_val * 1.02 ) { // Peak at least 2% above lows
                    $patterns[] = array( 'text' => '이중바닥', 'color' => '#27ae60' );
                }
            }
        }
    }

    return $patterns;
}

/**
 * Estimate institutional activity from volume and price data.
 * Returns array of signal tags.
 */
function nalkkul_sa_detect_institutional( $items ) {
    $signals = array();
    $n = count( $items );
    if ( $n < 6 ) return $signals;

    $today   = $items[0];
    $cur_vol = (float) $today['trqu'];
    $fltRt   = abs( (float) $today['fltRt'] );

    // Calculate average volume over past 5 days
    $avg_vol = 0;
    for ( $i = 1; $i <= min( 5, $n - 1 ); $i++ ) {
        $avg_vol += (float) $items[ $i ]['trqu'];
    }
    $avg_vol = $avg_vol / min( 5, $n - 1 );

    if ( $avg_vol <= 0 ) return $signals;

    $vol_ratio = $cur_vol / $avg_vol;

    // High volume + small price change = possible accumulation
    if ( $vol_ratio >= 1.5 && $fltRt < 1.5 ) {
        $signals[] = array( 'text' => '기관매집 의심', 'color' => '#8e44ad' );
    }

    // Very high volume (3x+) + price increase = institutional buying
    if ( $vol_ratio >= 3.0 && (float) $today['fltRt'] > 0 ) {
        $signals[] = array( 'text' => '대량거래 주의', 'color' => '#c0392b' );
    }

    return $signals;
}

/**
 * Detect 60-day high/low within available data.
 * $items: sorted newest first.
 * Returns array of signal tags.
 */
function nalkkul_sa_detect_60day_highlow( $items ) {
    $signals = array();
    $n = count( $items );
    if ( $n < 5 ) return $signals;

    $cur_close = (float) $items[0]['clpr'];
    $max_high  = 0;
    $min_low   = PHP_FLOAT_MAX;

    for ( $i = 0; $i < $n; $i++ ) {
        $h = (float) $items[ $i ]['hipr'];
        $l = (float) $items[ $i ]['lopr'];
        if ( $h > $max_high ) $max_high = $h;
        if ( $l < $min_low )  $min_low  = $l;
    }

    if ( $cur_close >= $max_high ) {
        $signals[] = array( 'text' => '60일 신고가', 'color' => '#e74c3c' );
    }
    if ( $cur_close <= $min_low ) {
        $signals[] = array( 'text' => '60일 신저가', 'color' => '#2980b9' );
    }

    return $signals;
}

/* ──────────────────────────────────────────────
 *  4. Build HTML for Technical Analysis (server-side)
 * ────────────────────────────────────────────── */

function nalkkul_sa_build_analysis_html( $items, $indicators ) {
    if ( empty( $items ) || empty( $indicators ) ) {
        return '<div class="tg-sa-empty">분석 데이터가 부족합니다.</div>';
    }

    $latest = $items[0];
    $close  = (int) $latest['clpr'];
    $vs     = (int) $latest['vs'];
    $fltRt  = (float) $latest['fltRt'];
    $volume = (float) $latest['trqu'];
    $dir    = $vs > 0 ? 'up' : ( $vs < 0 ? 'down' : 'flat' );

    ob_start();
    ?>
    <!-- Stock Info Card -->
    <div class="tg-sa-card tg-sa-info-card">
        <div class="tg-sa-info-header">
            <div>
                <div class="tg-sa-stock-name"><?php echo esc_html( $latest['itmsNm'] ); ?></div>
                <div class="tg-sa-stock-code"><?php echo esc_html( $latest['srtnCd'] ?? '' ); ?> · <?php echo esc_html( $latest['mrktCls'] ?? '' ); ?></div>
            </div>
            <div class="tg-sa-price-block tg-sa-<?php echo $dir; ?>">
                <div class="tg-sa-cur-price"><?php echo nalkkul_sa_fmt_price( $close ); ?>원</div>
                <div class="tg-sa-cur-change"><?php echo nalkkul_sa_fmt_change( $vs ); ?> (<?php echo nalkkul_sa_fmt_pct( $fltRt ); ?>)</div>
            </div>
        </div>
        <div class="tg-sa-info-grid">
            <div class="tg-sa-info-item"><span>시가</span><strong><?php echo nalkkul_sa_fmt_price( $latest['mkp'] ); ?></strong></div>
            <div class="tg-sa-info-item"><span>고가</span><strong class="tg-sa-c-up"><?php echo nalkkul_sa_fmt_price( $latest['hipr'] ); ?></strong></div>
            <div class="tg-sa-info-item"><span>저가</span><strong class="tg-sa-c-down"><?php echo nalkkul_sa_fmt_price( $latest['lopr'] ); ?></strong></div>
            <div class="tg-sa-info-item"><span>거래량</span><strong><?php echo nalkkul_sa_fmt_volume( $volume ); ?></strong></div>
            <div class="tg-sa-info-item"><span>기준일</span><strong><?php echo nalkkul_sa_fmt_date( $latest['basDt'] ); ?></strong></div>
            <div class="tg-sa-info-item"><span>시가총액</span><strong><?php echo nalkkul_sa_fmt_large( $latest['mrktTotAmt'] ?? 0 ); ?></strong></div>
        </div>
    </div>

    <?php if ( ! empty( $indicators['extra_signals'] ) ) : ?>
    <!-- Pattern & Signal Tags -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">🏷️ 감지된 패턴 / 시그널</div>
        <div style="padding:16px 24px;display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ( $indicators['extra_signals'] as $sig ) : ?>
                <span class="tg-sa-scr-signal-tag" style="background:<?php echo esc_attr( $sig['color'] ); ?>;font-size:13px;padding:5px 14px;"><?php echo esc_html( $sig['text'] ); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Candlestick Chart -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📊 캔들스틱 차트 (최근 <?php echo count( $items ); ?>거래일)</div>
        <div class="tg-sa-candle-wrap">
            <?php echo nalkkul_sa_build_candlestick( $items ); ?>
        </div>
    </div>

    <!-- Moving Averages -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📈 이동평균선 분석</div>
        <?php echo nalkkul_sa_build_ma_html( $indicators['ma'], $close ); ?>
    </div>

    <!-- RSI -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">⚡ RSI (상대강도지수)</div>
        <?php echo nalkkul_sa_build_rsi_html( $indicators['rsi'] ); ?>
    </div>

    <!-- Volume Analysis -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📊 거래량 분석</div>
        <?php echo nalkkul_sa_build_volume_html( $indicators['volume'] ); ?>
    </div>

    <!-- Bollinger Bands -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">🎯 볼린저 밴드 (20일, 2σ)</div>
        <?php echo nalkkul_sa_build_bollinger_html( $indicators['bollinger'], $close ); ?>
    </div>

    <!-- MACD -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📉 MACD (12, 26, 9)</div>
        <?php echo nalkkul_sa_build_macd_html( $indicators['macd'] ?? null ); ?>
    </div>

    <!-- Stochastic -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">🔄 스토캐스틱 오실레이터 (14, 3)</div>
        <?php echo nalkkul_sa_build_stochastic_html( $indicators['stochastic'] ?? null ); ?>
    </div>

    <!-- Lightweight Charts Section -->
    <input type="hidden" id="tg-sa-searched-code" value="<?php echo esc_attr( $latest['srtnCd'] ?? '' ); ?>">
    <div class="tg-sa-card tg-sa-lw-section">
        <div class="tg-sa-card-title">📊 캔들스틱 차트 (Lightweight Charts)</div>
        <div id="tradingview_tab1_chart" style="width:100%;"></div>
    </div>
    <?php
    return ob_get_clean();
}

function nalkkul_sa_build_candlestick( $items ) {
    $reversed = array_reverse( $items ); // oldest first for chart
    $all_highs = array_map( function($i){ return (float)$i['hipr']; }, $reversed );
    $all_lows  = array_map( function($i){ return (float)$i['lopr']; }, $reversed );

    $max_price = max( $all_highs );
    $min_price = min( $all_lows );
    $range     = $max_price - $min_price;
    if ( $range <= 0 ) $range = 1;

    $chart_h = 220; // px

    $html = '<div class="tg-sa-candle-chart">';
    // Y-axis labels
    $html .= '<div class="tg-sa-candle-yaxis">';
    $html .= '<span>' . nalkkul_sa_fmt_price( $max_price ) . '</span>';
    $html .= '<span>' . nalkkul_sa_fmt_price( round( $min_price + $range * 0.75 ) ) . '</span>';
    $html .= '<span>' . nalkkul_sa_fmt_price( round( $min_price + $range * 0.5 ) ) . '</span>';
    $html .= '<span>' . nalkkul_sa_fmt_price( round( $min_price + $range * 0.25 ) ) . '</span>';
    $html .= '<span>' . nalkkul_sa_fmt_price( $min_price ) . '</span>';
    $html .= '</div>';

    $html .= '<div class="tg-sa-candle-area">';
    // Grid lines
    $html .= '<div class="tg-sa-candle-grid">';
    for ( $g = 0; $g < 5; $g++ ) {
        $html .= '<div class="tg-sa-grid-line" style="top:' . ( $g * 25 ) . '%;"></div>';
    }
    $html .= '</div>';

    $html .= '<div class="tg-sa-candle-container">';
    foreach ( $reversed as $idx => $item ) {
        $open  = (float) $item['mkp'];
        $high  = (float) $item['hipr'];
        $low   = (float) $item['lopr'];
        $close = (float) $item['clpr'];

        $is_up = $close >= $open;
        $body_top    = $is_up ? $close : $open;
        $body_bottom = $is_up ? $open : $close;
        $body_h      = max( ( $body_top - $body_bottom ) / $range * $chart_h, 1 );
        $wick_top_h  = ( $high - $body_top ) / $range * $chart_h;
        $wick_bot_h  = ( $body_bottom - $low ) / $range * $chart_h;
        $candle_bot  = ( $low - $min_price ) / $range * $chart_h;

        $cls    = $is_up ? 'tg-sa-candle-up' : 'tg-sa-candle-down';
        $date   = nalkkul_sa_fmt_date( $item['basDt'] );
        $title  = $date . ' | 시:' . nalkkul_sa_fmt_price($open) . ' 고:' . nalkkul_sa_fmt_price($high) . ' 저:' . nalkkul_sa_fmt_price($low) . ' 종:' . nalkkul_sa_fmt_price($close);

        $html .= '<div class="tg-sa-candle ' . $cls . '" title="' . esc_attr($title) . '" style="bottom:' . round($candle_bot,1) . 'px;">';
        $html .= '<div class="tg-sa-wick-top" style="height:' . round($wick_top_h,1) . 'px;"></div>';
        $html .= '<div class="tg-sa-candle-body" style="height:' . round($body_h,1) . 'px;"></div>';
        $html .= '<div class="tg-sa-wick-bot" style="height:' . round($wick_bot_h,1) . 'px;"></div>';
        $html .= '</div>';
    }
    $html .= '</div></div>';

    // X-axis date labels (show every 10th)
    $html .= '<div class="tg-sa-candle-xaxis">';
    $total = count($reversed);
    for ( $i = 0; $i < $total; $i++ ) {
        if ( $i === 0 || $i === $total - 1 || $i % 10 === 0 ) {
            $d = $reversed[$i]['basDt'];
            $label = substr($d,4,2) . '/' . substr($d,6,2);
            $left = $total > 1 ? round( $i / ($total - 1) * 100, 1 ) : 0;
            $html .= '<span style="left:' . $left . '%;">' . $label . '</span>';
        }
    }
    $html .= '</div>';

    $html .= '</div>';
    return $html;
}

function nalkkul_sa_build_ma_html( $ma, $current_price ) {
    $html = '<div class="tg-sa-ma-grid">';

    $ma_items = array(
        array( 'label' => '5일 (단기)', 'value' => $ma['ma5'], 'color' => '#ef4444' ),
        array( 'label' => '20일 (중기)', 'value' => $ma['ma20'], 'color' => '#f59e0b' ),
        array( 'label' => '60일 (장기)', 'value' => $ma['ma60'], 'color' => '#3b82f6' ),
    );

    foreach ( $ma_items as $m ) {
        $val = $m['value'];
        $html .= '<div class="tg-sa-ma-item">';
        $html .= '<div class="tg-sa-ma-dot" style="background:' . $m['color'] . ';"></div>';
        $html .= '<div class="tg-sa-ma-label">' . $m['label'] . '</div>';
        if ( $val !== null ) {
            $diff = $current_price - $val;
            $diff_pct = $val > 0 ? round( $diff / $val * 100, 2 ) : 0;
            $dir_cls = $diff > 0 ? 'tg-sa-c-up' : ( $diff < 0 ? 'tg-sa-c-down' : '' );
            $html .= '<div class="tg-sa-ma-val">' . nalkkul_sa_fmt_price( $val ) . '원</div>';
            $html .= '<div class="tg-sa-ma-diff ' . $dir_cls . '">';
            $html .= '현재가 대비 ' . ( $diff > 0 ? '+' : '' ) . nalkkul_sa_fmt_pct( $diff_pct );
            $html .= '</div>';
        } else {
            $html .= '<div class="tg-sa-ma-val">데이터 부족</div>';
        }
        $html .= '</div>';
    }
    $html .= '</div>';

    // Cross signal
    $signal = $ma['signal'];
    $signal_map = array(
        'golden' => array( '🔥 골든크로스 발생!', '단기 이동평균선이 중기선을 상향 돌파했습니다. 매수 신호로 해석됩니다.', 'tg-sa-signal-bull' ),
        'dead'   => array( '💀 데드크로스 발생!', '단기 이동평균선이 중기선을 하향 돌파했습니다. 매도 신호로 해석됩니다.', 'tg-sa-signal-bear' ),
        'above'  => array( '📈 정배열 (단기 > 중기)', '단기선이 중기선 위에 위치합니다. 상승 추세가 유지되고 있습니다.', 'tg-sa-signal-bull' ),
        'below'  => array( '📉 역배열 (단기 < 중기)', '단기선이 중기선 아래에 위치합니다. 하락 추세가 유지되고 있습니다.', 'tg-sa-signal-bear' ),
        'none'   => array( '— 판단 불가', '데이터가 부족하여 크로스 신호를 판단할 수 없습니다.', 'tg-sa-signal-neutral' ),
    );
    $sig = $signal_map[ $signal ] ?? $signal_map['none'];

    $html .= '<div class="tg-sa-signal ' . $sig[2] . '">';
    $html .= '<div class="tg-sa-signal-title">' . $sig[0] . '</div>';
    $html .= '<div class="tg-sa-signal-desc">' . $sig[1] . '</div>';
    $html .= '</div>';

    return $html;
}

function nalkkul_sa_build_rsi_html( $rsi ) {
    if ( $rsi === null ) {
        return '<div class="tg-sa-empty-indicator">RSI 계산에 충분한 데이터가 없습니다 (최소 15일 필요)</div>';
    }

    $zone = 'neutral';
    $zone_text = '중립 구간';
    $zone_color = '#6b7280';
    if ( $rsi <= 30 ) {
        $zone = 'oversold';
        $zone_text = '과매도 (매수 관심 구간)';
        $zone_color = '#2563eb';
    } elseif ( $rsi >= 70 ) {
        $zone = 'overbought';
        $zone_text = '과매수 (매도 관심 구간)';
        $zone_color = '#dc2626';
    }

    $html = '<div class="tg-sa-rsi-wrap">';
    $html .= '<div class="tg-sa-rsi-value" style="color:' . $zone_color . ';">RSI ' . $rsi . '</div>';
    $html .= '<div class="tg-sa-rsi-bar">';
    $html .= '<div class="tg-sa-rsi-zone tg-sa-rsi-oversold"></div>';
    $html .= '<div class="tg-sa-rsi-zone tg-sa-rsi-neutral"></div>';
    $html .= '<div class="tg-sa-rsi-zone tg-sa-rsi-overbought"></div>';
    $html .= '<div class="tg-sa-rsi-marker" style="left:' . min( max( $rsi, 0 ), 100 ) . '%;"></div>';
    $html .= '<div class="tg-sa-rsi-labels"><span>0</span><span>30</span><span>50</span><span>70</span><span>100</span></div>';
    $html .= '</div>';
    $html .= '<div class="tg-sa-rsi-text" style="color:' . $zone_color . ';">' . $zone_text . '</div>';
    $html .= '</div>';

    return $html;
}

function nalkkul_sa_build_volume_html( $vol ) {
    $ratio = $vol['ratio'];
    $bar_w = min( $ratio * 50, 100 );
    $ref_w = 50; // 50% = 1x average

    $html = '<div class="tg-sa-vol-wrap">';
    $html .= '<div class="tg-sa-vol-grid">';
    $html .= '<div class="tg-sa-vol-item"><span>오늘 거래량</span><strong>' . nalkkul_sa_fmt_volume( $vol['today'] ) . '</strong></div>';
    $html .= '<div class="tg-sa-vol-item"><span>5일 평균</span><strong>' . nalkkul_sa_fmt_volume( $vol['avg5'] ) . '</strong></div>';
    $html .= '<div class="tg-sa-vol-item"><span>배율</span><strong>' . number_format( $ratio, 2 ) . '배</strong></div>';
    $html .= '</div>';

    $html .= '<div class="tg-sa-vol-bar-wrap">';
    $html .= '<div class="tg-sa-vol-bar-label">5일 평균 대비</div>';
    $html .= '<div class="tg-sa-vol-bar-bg">';
    $html .= '<div class="tg-sa-vol-bar-ref" style="width:' . $ref_w . '%;"></div>';
    $surge_cls = $vol['surge'] ? 'tg-sa-vol-surge' : '';
    $html .= '<div class="tg-sa-vol-bar-fill ' . $surge_cls . '" style="width:' . round($bar_w,1) . '%;"></div>';
    $html .= '</div>';
    $html .= '</div>';

    if ( $vol['surge'] ) {
        $html .= '<div class="tg-sa-vol-alert">⚠️ 거래량 급증! 평소 대비 ' . number_format( $ratio, 1 ) . '배 거래되고 있습니다.</div>';
    }
    $html .= '</div>';

    return $html;
}

function nalkkul_sa_build_bollinger_html( $bb, $current ) {
    if ( $bb === null ) {
        return '<div class="tg-sa-empty-indicator">볼린저 밴드 계산에 충분한 데이터가 없습니다 (최소 20일 필요)</div>';
    }

    $pos_map = array(
        'above_upper' => array( '상단밴드 돌파 (과매수 가능)', '#dc2626' ),
        'below_lower' => array( '하단밴드 이탈 (과매도 가능)', '#2563eb' ),
        'upper_half'  => array( '중심선 상단 (상승 우위)', '#f59e0b' ),
        'lower_half'  => array( '중심선 하단 (하락 우위)', '#6b7280' ),
        'middle'      => array( '중심선 부근 (중립)', '#6b7280' ),
    );
    $pos_info = $pos_map[ $bb['position'] ] ?? $pos_map['middle'];

    $html = '<div class="tg-sa-bb-wrap">';
    $html .= '<div class="tg-sa-bb-grid">';
    $html .= '<div class="tg-sa-bb-item tg-sa-bb-upper"><span>상단밴드</span><strong>' . nalkkul_sa_fmt_price( $bb['upper'] ) . '</strong></div>';
    $html .= '<div class="tg-sa-bb-item tg-sa-bb-middle"><span>중심선 (MA20)</span><strong>' . nalkkul_sa_fmt_price( $bb['middle'] ) . '</strong></div>';
    $html .= '<div class="tg-sa-bb-item tg-sa-bb-lower"><span>하단밴드</span><strong>' . nalkkul_sa_fmt_price( $bb['lower'] ) . '</strong></div>';
    $html .= '</div>';

    // Position bar
    $html .= '<div class="tg-sa-bb-bar">';
    $html .= '<div class="tg-sa-bb-bar-bg">';
    $html .= '<div class="tg-sa-bb-bar-marker" style="left:' . min(max($bb['pct'],0),100) . '%;"></div>';
    $html .= '</div>';
    $html .= '<div class="tg-sa-bb-bar-labels"><span>하단</span><span>중심</span><span>상단</span></div>';
    $html .= '</div>';

    $html .= '<div class="tg-sa-bb-position" style="color:' . $pos_info[1] . ';">';
    $html .= '현재 위치: ' . $pos_info[0];
    $html .= '</div>';
    $html .= '<div class="tg-sa-bb-width">밴드 폭: ' . $bb['width'] . '% (';
    $html .= $bb['width'] < 5 ? '수렴 — 큰 변동 예상' : ( $bb['width'] > 15 ? '확대 — 변동성 높음' : '보통' );
    $html .= ')</div>';
    $html .= '</div>';

    return $html;
}

function nalkkul_sa_build_macd_html( $macd ) {
    if ( $macd === null ) {
        return '<div class="tg-sa-empty-indicator">MACD 계산에 충분한 데이터가 없습니다 (최소 35일 필요)</div>';
    }

    $signal_map = array(
        'bullish_cross'  => array( '🔥 매수 시그널 (골든크로스)', 'MACD선이 시그널선을 상향 돌파했습니다.', 'tg-sa-signal-bull' ),
        'bearish_cross'  => array( '💀 매도 시그널 (데드크로스)', 'MACD선이 시그널선을 하향 돌파했습니다.', 'tg-sa-signal-bear' ),
        'bullish'        => array( '📈 상승 추세', 'MACD선이 시그널선 위에 위치합니다.', 'tg-sa-signal-bull' ),
        'bearish'        => array( '📉 하락 추세', 'MACD선이 시그널선 아래에 위치합니다.', 'tg-sa-signal-bear' ),
    );
    $sig = $signal_map[ $macd['signal'] ] ?? $signal_map['bearish'];

    $macd_color = $macd['macd_line'] >= 0 ? '#d32f2f' : '#1565c0';
    $hist_color = $macd['histogram'] >= 0 ? '#22c55e' : '#ef4444';

    $html = '<div class="tg-sa-macd-wrap">';
    $html .= '<div class="tg-sa-macd-grid">';
    $html .= '<div class="tg-sa-macd-item"><span>MACD선</span><strong style="color:' . $macd_color . ';">' . $macd['macd_line'] . '</strong></div>';
    $html .= '<div class="tg-sa-macd-item"><span>시그널선</span><strong>' . $macd['signal_line'] . '</strong></div>';
    $html .= '<div class="tg-sa-macd-item"><span>히스토그램</span><strong style="color:' . $hist_color . ';">' . ( $macd['histogram'] > 0 ? '+' : '' ) . $macd['histogram'] . '</strong></div>';
    $html .= '</div>';

    // MACD bar visualization
    $max_abs = max( abs( $macd['macd_line'] ), abs( $macd['signal_line'] ), 1 );
    $macd_pct = 50 + ( $macd['macd_line'] / $max_abs * 40 );
    $sig_pct  = 50 + ( $macd['signal_line'] / $max_abs * 40 );

    $html .= '<div class="tg-sa-macd-bar-wrap">';
    $html .= '<div class="tg-sa-macd-bar-bg">';
    $html .= '<div class="tg-sa-macd-bar-zero"></div>';
    $html .= '<div class="tg-sa-macd-bar-macd" style="left:' . round( min( $macd_pct, $sig_pct ), 1 ) . '%;width:' . round( abs( $macd_pct - $sig_pct ), 1 ) . '%;background:' . $hist_color . ';opacity:0.3;"></div>';
    $html .= '<div class="tg-sa-macd-marker tg-sa-macd-marker-macd" style="left:' . round( $macd_pct, 1 ) . '%;"></div>';
    $html .= '<div class="tg-sa-macd-marker tg-sa-macd-marker-signal" style="left:' . round( $sig_pct, 1 ) . '%;"></div>';
    $html .= '</div>';
    $html .= '<div class="tg-sa-macd-bar-labels"><span>MACD</span><span>0</span><span>Signal</span></div>';
    $html .= '</div>';

    $html .= '<div class="tg-sa-signal ' . $sig[2] . '">';
    $html .= '<div class="tg-sa-signal-title">' . $sig[0] . '</div>';
    $html .= '<div class="tg-sa-signal-desc">' . $sig[1] . '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

function nalkkul_sa_build_stochastic_html( $stoch ) {
    if ( $stoch === null ) {
        return '<div class="tg-sa-empty-indicator">스토캐스틱 계산에 충분한 데이터가 없습니다 (최소 16일 필요)</div>';
    }

    $k = $stoch['k_value'];
    $d = $stoch['d_value'];

    $zone_text  = '중립 구간';
    $zone_color = '#6b7280';
    if ( $k > 80 ) {
        $zone_text  = '과매수 구간 (80 초과)';
        $zone_color = '#dc2626';
    } elseif ( $k < 20 ) {
        $zone_text  = '과매도 구간 (20 미만)';
        $zone_color = '#2563eb';
    }

    $signal_map = array(
        'golden_cross_oversold' => array( '🔥 골든크로스 (과매도 영역)', '%K가 과매도 구간에서 %D를 상향 돌파 → 강한 매수 신호', 'tg-sa-signal-bull' ),
        'golden_cross'          => array( '📈 골든크로스', '%K가 %D를 상향 돌파했습니다. 매수 관심 구간', 'tg-sa-signal-bull' ),
        'dead_cross_overbought' => array( '💀 데드크로스 (과매수 영역)', '%K가 과매수 구간에서 %D를 하향 돌파 → 강한 매도 신호', 'tg-sa-signal-bear' ),
        'dead_cross'            => array( '📉 데드크로스', '%K가 %D를 하향 돌파했습니다. 매도 관심 구간', 'tg-sa-signal-bear' ),
        'overbought'            => array( '🔴 과매수 구간', '%K가 80 이상에 위치합니다. 단기 조정 가능성', 'tg-sa-signal-bear' ),
        'oversold'              => array( '🔵 과매도 구간', '%K가 20 미만에 위치합니다. 반등 가능성', 'tg-sa-signal-bull' ),
        'neutral'               => array( '⚪ 중립', '뚜렷한 방향성이 없습니다.', 'tg-sa-signal-neutral' ),
    );
    $sig = $signal_map[ $stoch['signal'] ] ?? $signal_map['neutral'];

    $html = '<div class="tg-sa-stoch-wrap">';
    $html .= '<div class="tg-sa-stoch-values">';
    $html .= '<div class="tg-sa-stoch-val"><span class="tg-sa-stoch-label">%K</span><span class="tg-sa-stoch-num" style="color:#3b82f6;">' . $k . '</span></div>';
    $html .= '<div class="tg-sa-stoch-val"><span class="tg-sa-stoch-label">%D</span><span class="tg-sa-stoch-num" style="color:#ef4444;">' . $d . '</span></div>';
    $html .= '</div>';

    // Stochastic bar
    $html .= '<div class="tg-sa-stoch-bar">';
    $html .= '<div class="tg-sa-stoch-bar-bg">';
    $html .= '<div class="tg-sa-stoch-zone-over" style="width:20%;"></div>';
    $html .= '<div class="tg-sa-stoch-zone-mid" style="width:60%;"></div>';
    $html .= '<div class="tg-sa-stoch-zone-over" style="width:20%;"></div>';
    $html .= '<div class="tg-sa-stoch-marker-k" style="left:' . min( max( $k, 0 ), 100 ) . '%;"></div>';
    $html .= '<div class="tg-sa-stoch-marker-d" style="left:' . min( max( $d, 0 ), 100 ) . '%;"></div>';
    $html .= '</div>';
    $html .= '<div class="tg-sa-stoch-bar-labels"><span>0</span><span>20</span><span>50</span><span>80</span><span>100</span></div>';
    $html .= '</div>';

    $html .= '<div class="tg-sa-stoch-zone-text" style="color:' . $zone_color . ';">' . $zone_text . '</div>';

    $html .= '<div class="tg-sa-signal ' . $sig[2] . '">';
    $html .= '<div class="tg-sa-signal-title">' . $sig[0] . '</div>';
    $html .= '<div class="tg-sa-signal-desc">' . $sig[1] . '</div>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

/* ──────────────────────────────────────────────
 *  5. AJAX Handlers
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_sa_search', 'nalkkul_sa_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_sa_search', 'nalkkul_sa_ajax_search' );

function nalkkul_sa_ajax_search() {
    if ( ! check_ajax_referer( 'nalkkul_sa_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.' ), 403 );
    }

    $itms_nm = isset( $_POST['itms_nm'] ) ? sanitize_text_field( wp_unslash( $_POST['itms_nm'] ) ) : '';
    if ( empty( $itms_nm ) || mb_strlen( $itms_nm ) < 2 ) {
        wp_send_json_error( array( 'message' => '종목명을 2글자 이상 입력해주세요.' ) );
    }

    // 캐시 확인 (캐시 히트 시 rate limit 카운트 안 함)
    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;
    $search_cache_key = 'nalkkul_sa_search_' . md5( $itms_nm );
    $cached_result = get_transient( $search_cache_key );
    if ( false !== $cached_result ) {
        wp_send_json_success( $cached_result );
        return;
    }

    // 캐시 미스일 때만 rate limit 체크
    if ( ! nalkkul_sa_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '요청 한도를 초과했습니다 (시간당 20회). 잠시 후 다시 시도해주세요.' ), 429 );
    }

    // 한글 → 영문 종목명 매핑 (API에 영문으로 등록된 종목들)
    $name_map = array(
        '네이버' => 'NAVER', '카카오' => '카카오', '삼성전자' => '삼성전자',
        'LG에너지솔루션' => 'LG에너지솔루션', 'SK하이닉스' => 'SK하이닉스',
        '현대차' => '현대차', '현대자동차' => '현대차',
        '셀트리온' => '셀트리온', '기아' => '기아',
        'KB금융' => 'KB금융', '신한지주' => '신한지주',
        'LG전자' => 'LG전자', 'SK텔레콤' => 'SK텔레콤',
        '포스코홀딩스' => 'POSCO홀딩스',
    );

    // 1차: 입력 그대로 검색
    $result = nalkkul_sa_fetch_stock( array(
        'itmsNm'    => $itms_nm,
        'numOfRows' => 60,
        'pageNo'    => 1,
    ) );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    // 2차: 결과 없으면 매핑 테이블로 재시도
    if ( empty( $result['items'] ) && isset( $name_map[ $itms_nm ] ) ) {
        $result = nalkkul_sa_fetch_stock( array(
            'itmsNm'    => $name_map[ $itms_nm ],
            'numOfRows' => 60,
            'pageNo'    => 1,
        ) );
    }

    // 3차: 대문자로 재시도
    if ( empty( $result['items'] ) ) {
        $upper = mb_strtoupper( $itms_nm );
        if ( $upper !== $itms_nm ) {
            $result = nalkkul_sa_fetch_stock( array(
                'itmsNm'    => $upper,
                'numOfRows' => 60,
                'pageNo'    => 1,
            ) );
        }
    }

    if ( empty( $result['items'] ) ) {
        wp_send_json_error( array( 'message' => '"' . esc_html( $itms_nm ) . '" 검색 결과가 없습니다. 영문 종목명(예: NAVER)으로도 시도해보세요.' ) );
    }

    // Items from API are in descending date order (newest first)
    $items = $result['items'];

    // Calculate indicators
    $indicators = nalkkul_sa_calculate_indicators( $items );

    // Detect multi-candle patterns, institutional activity, and 60-day high/low
    $extra_signals = array();
    $extra_signals = array_merge( $extra_signals, nalkkul_sa_detect_patterns( $items ) );
    $extra_signals = array_merge( $extra_signals, nalkkul_sa_detect_institutional( $items ) );
    $extra_signals = array_merge( $extra_signals, nalkkul_sa_detect_60day_highlow( $items ) );
    $indicators['extra_signals'] = $extra_signals;

    // Build HTML server-side
    $html = nalkkul_sa_build_analysis_html( $items, $indicators );

    $response_data = array(
        'html'       => $html,
        'stock_name' => $items[0]['itmsNm'],
        'stock_code' => $items[0]['srtnCd'] ?? '',
        'count'      => count( $items ),
        'indicators' => $indicators,
    );

    // 결과 캐시 저장
    set_transient( $search_cache_key, $response_data, $ttl );

    wp_send_json_success( $response_data );
}

// AI 분석 AJAX
add_action( 'wp_ajax_nalkkul_sa_ai', 'nalkkul_sa_ajax_ai' );
add_action( 'wp_ajax_nopriv_nalkkul_sa_ai', 'nalkkul_sa_ajax_ai' );

function nalkkul_sa_ajax_ai() {
    if ( ! check_ajax_referer( 'nalkkul_sa_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다.' ), 403 );
    }
    if ( ! nalkkul_sa_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '요청 한도를 초과했습니다.' ), 429 );
    }

    $stock_name = sanitize_text_field( $_POST['stock_name'] ?? '' );
    $indicators_json = stripslashes( $_POST['indicators'] ?? '{}' );
    $indicators = json_decode( $indicators_json, true );

    if ( empty( $stock_name ) || empty( $indicators ) ) {
        wp_send_json_error( array( 'message' => '분석할 데이터가 없습니다. 먼저 종목을 검색해주세요.' ) );
    }

    // 캐시 확인 (같은 종목 + 같은 날 = 같은 분석)
    $cache_key = 'nalkkul_sa_ai_' . md5( $stock_name . date('Ymd') );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( array( 'analysis' => $cached ) );
    }

    // 1차: Gemini API 호출
    $gemini_key = defined( 'NALKKUL_GEMINI_API_KEY' ) ? NALKKUL_GEMINI_API_KEY : '';
    $reply = '';

    if ( ! empty( $gemini_key ) ) {
        $reply = nalkkul_sa_gemini_analysis( $stock_name, $indicators, $gemini_key );
    }

    // 2차: Gemini 실패 시 Groq 백업
    if ( empty( $reply ) ) {
        $groq_key = defined( 'NALKKUL_GROQ_API_KEY' ) ? NALKKUL_GROQ_API_KEY : '';
        if ( ! empty( $groq_key ) ) {
            $reply = nalkkul_sa_groq_analysis( $stock_name, $indicators, $groq_key );
        }
    }

    // 3차: 둘 다 실패 시 규칙 기반 폴백
    if ( empty( $reply ) ) {
        $reply = nalkkul_sa_generate_analysis( $stock_name, $indicators );
    } else {
        // AI 성공 시 6시간 캐시
        set_transient( $cache_key, $reply, 6 * HOUR_IN_SECONDS );
    }

    wp_send_json_success( array( 'analysis' => $reply ) );
}

function nalkkul_sa_gemini_analysis( $name, $ind, $api_key ) {
    // 지표 요약 텍스트 생성
    $summary = nalkkul_sa_build_indicator_summary( $name, $ind );

    $prompt = "당신은 한국 주식시장 기술적 분석 전문가입니다. 아래 기술적 지표 데이터를 분석하여 개인 투자자에게 도움이 되는 인사이트를 제공하세요.

## 분석 대상: {$name}

## 기술적 지표 데이터:
{$summary}

## 작성 규칙:
1. 한국어로 작성 (존댓말)
2. 이모지를 적절히 활용
3. 5~8개 핵심 포인트로 구조화
4. 각 지표(이동평균, RSI, MACD, 스토캐스틱, 볼린저밴드, 거래량)를 종합 분석
5. 단기(1~5일), 중기(1~4주) 관점 구분
6. 매수/매도/관망 중 하나의 관점 제시 (근거와 함께)
7. 주요 지지선/저항선 언급
8. 마지막에 반드시 투자 면책 문구 포함
9. 총 400~600자 내외로 간결하게

## 중요: 종목 추천이 아닌 기술적 지표 해석임을 명시하세요.";

    $body = array(
        'contents' => array(
            array(
                'parts' => array(
                    array( 'text' => $prompt )
                )
            )
        ),
        'generationConfig' => array(
            'temperature'     => 0.7,
            'maxOutputTokens' => 1024,
        ),
    );

    $response = wp_remote_post(
        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-lite:generateContent?key=' . $api_key,
        array(
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 30,
        )
    );

    if ( is_wp_error( $response ) ) {
        return '';
    }

    $status = wp_remote_retrieve_response_code( $response );
    if ( $status !== 200 ) {
        return '';
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

    return $text;
}

function nalkkul_sa_groq_analysis( $name, $ind, $api_key ) {
    $summary = nalkkul_sa_build_indicator_summary( $name, $ind );

    $prompt = "당신은 한국 주식시장 기술적 분석 전문가입니다. 아래 기술적 지표 데이터를 분석하여 개인 투자자에게 도움이 되는 인사이트를 제공하세요.

## 분석 대상: {$name}

## 기술적 지표 데이터:
{$summary}

## 작성 규칙:
1. 한국어로 작성 (존댓말)
2. 이모지를 적절히 활용
3. 5~8개 핵심 포인트로 구조화
4. 각 지표(이동평균, RSI, MACD, 스토캐스틱, 볼린저밴드, 거래량)를 종합 분석
5. 단기(1~5일), 중기(1~4주) 관점 구분
6. 매수/매도/관망 중 하나의 관점 제시 (근거와 함께)
7. 주요 지지선/저항선 언급
8. 마지막에 반드시 투자 면책 문구 포함
9. 총 400~600자 내외로 간결하게

## 중요: 종목 추천이 아닌 기술적 지표 해석임을 명시하세요.";

    $body = array(
        'model'    => 'qwen/qwen3-32b',
        'messages' => array(
            array( 'role' => 'user', 'content' => $prompt ),
        ),
        'temperature'      => 0.7,
        'max_tokens'       => 1024,
    );

    $response = wp_remote_post(
        'https://api.groq.com/openai/v1/chat/completions',
        array(
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $api_key,
            ),
            'body'    => wp_json_encode( $body ),
            'timeout' => 30,
        )
    );

    if ( is_wp_error( $response ) ) {
        return '';
    }

    $status = wp_remote_retrieve_response_code( $response );
    if ( $status !== 200 ) {
        return '';
    }

    $data = json_decode( wp_remote_retrieve_body( $response ), true );
    $text = $data['choices'][0]['message']['content'] ?? '';

    return $text;
}

function nalkkul_sa_generate_analysis( $name, $ind ) {
    $lines = [];
    $bullish = 0; // 강세 신호 카운트
    $bearish = 0; // 약세 신호 카운트

    // 1. 현재가 분석
    if ( isset( $ind['latest'] ) ) {
        $l = $ind['latest'];
        $price = number_format( $l['clpr'] );
        $vs = (int) $l['vs'];
        $rate = floatval( $l['fltRt'] );
        $dir = $vs >= 0 ? '상승' : '하락';
        $lines[] = "📊 {$name} 현재가 {$price}원, 전일 대비 {$dir} ({$l['fltRt']}%)";
        if ( $rate > 2 ) $bullish += 2;
        elseif ( $rate > 0 ) $bullish++;
        elseif ( $rate < -2 ) $bearish += 2;
        elseif ( $rate < 0 ) $bearish++;
    }

    // 2. 이동평균선 분석
    if ( isset( $ind['ma'] ) ) {
        $ma = $ind['ma'];
        $price = $ind['latest']['clpr'] ?? 0;

        if ( $ma['ma5'] && $ma['ma20'] ) {
            if ( $price > $ma['ma5'] && $price > $ma['ma20'] ) {
                $lines[] = "📈 이동평균선: 현재가가 5일선(" . number_format($ma['ma5']) . ")과 20일선(" . number_format($ma['ma20']) . ") 위에 위치 → 단기·중기 상승 추세";
                $bullish += 2;
            } elseif ( $price < $ma['ma5'] && $price < $ma['ma20'] ) {
                $lines[] = "📉 이동평균선: 현재가가 5일선(" . number_format($ma['ma5']) . ")과 20일선(" . number_format($ma['ma20']) . ") 아래에 위치 → 단기·중기 하락 추세";
                $bearish += 2;
            } elseif ( $price > $ma['ma5'] && $price < $ma['ma20'] ) {
                $lines[] = "↔️ 이동평균선: 5일선(" . number_format($ma['ma5']) . ") 위, 20일선(" . number_format($ma['ma20']) . ") 아래 → 단기 반등 시도 중";
                $bullish++;
            } else {
                $lines[] = "↔️ 이동평균선: 5일선(" . number_format($ma['ma5']) . ") 아래, 20일선(" . number_format($ma['ma20']) . ") 위 → 단기 조정 구간";
                $bearish++;
            }
        }

        if ( ! empty( $ma['signal'] ) ) {
            if ( $ma['signal'] === 'golden' ) {
                $lines[] = "⭐ 골든크로스 발생! 5일선이 20일선을 상향 돌파 → 매수 관심 구간";
                $bullish += 3;
            } elseif ( $ma['signal'] === 'dead' ) {
                $lines[] = "⚠️ 데드크로스 발생! 5일선이 20일선을 하향 돌파 → 하락 주의";
                $bearish += 3;
            }
        }

        if ( $ma['ma60'] ) {
            if ( $price > $ma['ma60'] ) {
                $lines[] = "60일 장기 이동평균(" . number_format($ma['ma60']) . ") 위에 위치 → 장기 상승 추세 유지";
                $bullish++;
            } else {
                $lines[] = "60일 장기 이동평균(" . number_format($ma['ma60']) . ") 아래에 위치 → 장기 하락 추세";
                $bearish++;
            }
        }
    }

    // 3. RSI 분석
    if ( isset( $ind['rsi'] ) && isset( $ind['rsi']['value'] ) ) {
        $rsi = round( $ind['rsi']['value'], 1 );
        if ( $rsi <= 30 ) {
            $lines[] = "🔵 RSI {$rsi} → 과매도 구간 (30 이하). 반등 가능성이 높아지는 영역";
            $bullish += 2;
        } elseif ( $rsi >= 70 ) {
            $lines[] = "🔴 RSI {$rsi} → 과매수 구간 (70 이상). 단기 조정 가능성 있는 영역";
            $bearish += 2;
        } elseif ( $rsi >= 50 ) {
            $lines[] = "⚪ RSI {$rsi} → 중립 상단 (매수세 우위)";
            $bullish++;
        } else {
            $lines[] = "⚪ RSI {$rsi} → 중립 하단 (매도세 우위)";
            $bearish++;
        }
    }

    // 4. 볼린저 밴드 분석
    if ( isset( $ind['bollinger'] ) && isset( $ind['bollinger']['upper'] ) ) {
        $b = $ind['bollinger'];
        $price = $ind['latest']['clpr'] ?? 0;
        $upper = $b['upper'];
        $lower = $b['lower'];
        $middle = $b['middle'];

        if ( $price >= $upper ) {
            $lines[] = "📍 볼린저 밴드: 상단 밴드(" . number_format($upper) . ") 돌파 → 과열 구간, 되돌림 주의";
            $bearish++;
        } elseif ( $price <= $lower ) {
            $lines[] = "📍 볼린저 밴드: 하단 밴드(" . number_format($lower) . ") 이탈 → 과매도 구간, 반등 관심";
            $bullish++;
        } elseif ( $price > $middle ) {
            $lines[] = "📍 볼린저 밴드: 중간선(" . number_format($middle) . ") 위 → 상단 밴드(" . number_format($upper) . ") 방향";
        } else {
            $lines[] = "📍 볼린저 밴드: 중간선(" . number_format($middle) . ") 아래 → 하단 밴드(" . number_format($lower) . ") 방향";
        }
    }

    // 5. 거래량 분석
    if ( isset( $ind['volume'] ) ) {
        $v = $ind['volume'];
        $ratio = round( $v['ratio'], 1 );
        if ( $v['surge'] ) {
            $lines[] = "🔥 거래량 급증! 5일 평균 대비 {$ratio}배 → 시장 관심 집중 (변동성 확대 주의)";
        } elseif ( $ratio >= 1.5 ) {
            $lines[] = "📊 거래량 5일 평균 대비 {$ratio}배 → 평소보다 활발한 거래";
        } elseif ( $ratio <= 0.5 ) {
            $lines[] = "📊 거래량 5일 평균 대비 {$ratio}배 → 거래 위축 (관망세)";
        } else {
            $lines[] = "📊 거래량 5일 평균 대비 {$ratio}배 → 평균 수준";
        }
    }

    // 6. MACD 분석
    if ( isset( $ind['macd'] ) && is_array( $ind['macd'] ) ) {
        $m = $ind['macd'];
        $macd_val = $m['macd_line'] ?? 0;
        $sig_val  = $m['signal_line'] ?? 0;
        $hist_val = $m['histogram'] ?? 0;
        $m_signal = $m['signal'] ?? '';

        if ( $m_signal === 'bullish_cross' ) {
            $lines[] = "📉 MACD: 골든크로스 발생! MACD선({$macd_val})이 시그널선({$sig_val})을 상향 돌파 → 매수 신호";
            $bullish += 3;
        } elseif ( $m_signal === 'bearish_cross' ) {
            $lines[] = "📉 MACD: 데드크로스 발생! MACD선({$macd_val})이 시그널선({$sig_val})을 하향 돌파 → 매도 신호";
            $bearish += 3;
        } elseif ( $m_signal === 'bullish' ) {
            $lines[] = "📉 MACD: MACD선({$macd_val})이 시그널선({$sig_val}) 위에 위치 → 상승 추세 유지";
            $bullish++;
        } else {
            $lines[] = "📉 MACD: MACD선({$macd_val})이 시그널선({$sig_val}) 아래에 위치 → 하락 추세 유지";
            $bearish++;
        }

        if ( $hist_val > 0 ) {
            $lines[] = "   히스토그램 양수({$hist_val}) → 상승 모멘텀";
        } else {
            $lines[] = "   히스토그램 음수({$hist_val}) → 하락 모멘텀";
        }
    }

    // 7. 스토캐스틱 분석
    if ( isset( $ind['stochastic'] ) && is_array( $ind['stochastic'] ) ) {
        $s = $ind['stochastic'];
        $k_val    = $s['k_value'] ?? 50;
        $d_val    = $s['d_value'] ?? 50;
        $s_signal = $s['signal'] ?? 'neutral';

        if ( $s_signal === 'golden_cross_oversold' ) {
            $lines[] = "🔄 스토캐스틱: 과매도 영역에서 골든크로스! %K({$k_val}) > %D({$d_val}) → 강한 반등 신호";
            $bullish += 3;
        } elseif ( $s_signal === 'golden_cross' ) {
            $lines[] = "🔄 스토캐스틱: 골든크로스 발생 %K({$k_val}) > %D({$d_val}) → 매수 관심";
            $bullish += 2;
        } elseif ( $s_signal === 'dead_cross_overbought' ) {
            $lines[] = "🔄 스토캐스틱: 과매수 영역에서 데드크로스! %K({$k_val}) < %D({$d_val}) → 강한 하락 신호";
            $bearish += 3;
        } elseif ( $s_signal === 'dead_cross' ) {
            $lines[] = "🔄 스토캐스틱: 데드크로스 발생 %K({$k_val}) < %D({$d_val}) → 매도 관심";
            $bearish += 2;
        } elseif ( $s_signal === 'oversold' ) {
            $lines[] = "🔄 스토캐스틱: %K({$k_val})이 과매도 구간(20 미만) → 반등 가능성";
            $bullish++;
        } elseif ( $s_signal === 'overbought' ) {
            $lines[] = "🔄 스토캐스틱: %K({$k_val})이 과매수 구간(80 초과) → 조정 가능성";
            $bearish++;
        } else {
            $lines[] = "🔄 스토캐스틱: %K({$k_val}), %D({$d_val}) → 중립 구간";
        }
    }

    // 8. 종합 판단
    $lines[] = "";
    $total = $bullish + $bearish;
    if ( $total === 0 ) {
        $lines[] = "🔍 종합: 뚜렷한 방향성 없이 중립적인 상태";
    } elseif ( $bullish > $bearish * 2 ) {
        $lines[] = "🔍 종합: 기술적 지표 대부분이 강세 신호 (강세 {$bullish} vs 약세 {$bearish})";
    } elseif ( $bullish > $bearish ) {
        $lines[] = "🔍 종합: 강세 신호가 우세하나 일부 약세 신호도 존재 (강세 {$bullish} vs 약세 {$bearish})";
    } elseif ( $bearish > $bullish * 2 ) {
        $lines[] = "🔍 종합: 기술적 지표 대부분이 약세 신호 (강세 {$bullish} vs 약세 {$bearish})";
    } elseif ( $bearish > $bullish ) {
        $lines[] = "🔍 종합: 약세 신호가 우세하나 일부 강세 신호도 존재 (강세 {$bullish} vs 약세 {$bearish})";
    } else {
        $lines[] = "🔍 종합: 강세와 약세 신호가 혼재 (강세 {$bullish} vs 약세 {$bearish})";
    }

    $lines[] = "";
    $lines[] = "⚠️ 본 분석은 기술적 지표에 기반한 참고 정보이며, 투자 판단은 본인의 책임입니다.";

    return implode( "\n", $lines );
}

function nalkkul_sa_build_indicator_summary( $name, $ind ) {
    $lines = array();
    $lines[] = "종목: {$name}";

    if ( isset( $ind['latest'] ) ) {
        $l = $ind['latest'];
        $lines[] = "현재가: " . number_format( $l['clpr'] ) . "원, 전일대비: " . number_format( $l['vs'] ) . "원 (" . $l['fltRt'] . "%)";
        $lines[] = "거래량: " . number_format( $l['trqu'] );
    }

    if ( isset( $ind['ma'] ) ) {
        $ma = $ind['ma'];
        if ( isset( $ma['ma5'] ) ) $lines[] = "5일 이동평균: " . number_format( $ma['ma5'] );
        if ( isset( $ma['ma20'] ) ) $lines[] = "20일 이동평균: " . number_format( $ma['ma20'] );
        if ( isset( $ma['ma60'] ) ) $lines[] = "60일 이동평균: " . number_format( $ma['ma60'] );
        if ( ! empty( $ma['signal'] ) ) $lines[] = "이동평균 신호: " . $ma['signal'];
    }

    if ( isset( $ind['rsi'] ) ) {
        $lines[] = "RSI(14일): " . round( $ind['rsi']['value'], 1 ) . " (" . $ind['rsi']['zone'] . ")";
    }

    if ( isset( $ind['bollinger'] ) ) {
        $b = $ind['bollinger'];
        $lines[] = "볼린저밴드 - 상단: " . number_format( $b['upper'] ) . ", 중간: " . number_format( $b['middle'] ) . ", 하단: " . number_format( $b['lower'] );
        if ( ! empty( $b['position'] ) ) $lines[] = "볼린저 위치: " . $b['position'];
    }

    if ( isset( $ind['volume'] ) ) {
        $v = $ind['volume'];
        $lines[] = "거래량 5일평균 대비: " . round( $v['ratio'], 1 ) . "배";
        if ( ! empty( $v['surge'] ) ) $lines[] = "거래량 상태: 급증";
    }

    if ( isset( $ind['macd'] ) && is_array( $ind['macd'] ) ) {
        $m = $ind['macd'];
        $lines[] = "MACD선: " . $m['macd_line'] . ", 시그널선: " . $m['signal_line'] . ", 히스토그램: " . $m['histogram'];
        $lines[] = "MACD 신호: " . $m['signal'];
    }

    if ( isset( $ind['stochastic'] ) && is_array( $ind['stochastic'] ) ) {
        $s = $ind['stochastic'];
        $lines[] = "스토캐스틱 %K: " . $s['k_value'] . ", %D: " . $s['d_value'];
        $lines[] = "스토캐스틱 신호: " . $s['signal'];
    }

    return implode( "\n", $lines );
}

// Tab 2: Market Overview AJAX
add_action( 'wp_ajax_nalkkul_sa_market', 'nalkkul_sa_ajax_market' );
add_action( 'wp_ajax_nopriv_nalkkul_sa_market', 'nalkkul_sa_ajax_market' );

function nalkkul_sa_ajax_market() {
    if ( ! check_ajax_referer( 'nalkkul_sa_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다.' ), 403 );
    }

    $cache_key = 'nalkkul_sa_market_' . date('Ymd');
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( array( 'html' => $cached ) );
    }

    // Try today, then go back up to 5 days to find trading day
    $html = '';
    $target_date = '';
    for ( $d = 0; $d <= 5; $d++ ) {
        $try_date = date( 'Ymd', strtotime( "-{$d} days" ) );
        $result = nalkkul_sa_fetch_stock( array(
            'basDt'     => $try_date,
            'numOfRows' => 100,
            'pageNo'    => 1,
        ) );
        if ( ! is_wp_error( $result ) && ! empty( $result['items'] ) ) {
            $target_date = $try_date;
            break;
        }
    }

    if ( empty( $target_date ) || is_wp_error( $result ) || empty( $result['items'] ) ) {
        wp_send_json_error( array( 'message' => '시장 데이터를 가져올 수 없습니다. 잠시 후 다시 시도해주세요.' ) );
    }

    $items = $result['items'];

    // Build market overview HTML
    $html = nalkkul_sa_build_market_html( $items, $target_date );

    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;
    set_transient( $cache_key, $html, $ttl );

    wp_send_json_success( array( 'html' => $html ) );
}

function nalkkul_sa_build_market_html( $items, $date_str ) {
    ob_start();
    $date_fmt = nalkkul_sa_fmt_date( $date_str );

    // Sort by volume desc for top traded
    $by_volume = $items;
    usort( $by_volume, function( $a, $b ) {
        return (float) $b['trqu'] - (float) $a['trqu'];
    } );

    // Sort by fltRt for gainers/losers
    $by_change = $items;
    usort( $by_change, function( $a, $b ) {
        return (float) $b['fltRt'] - (float) $a['fltRt'];
    } );

    // Sort by market cap
    $by_cap = $items;
    usort( $by_cap, function( $a, $b ) {
        return (float) ( $b['mrktTotAmt'] ?? 0 ) - (float) ( $a['mrktTotAmt'] ?? 0 );
    } );

    $top_gainers = array_slice( $by_change, 0, 10 );
    $top_losers  = array_slice( array_reverse( $by_change ), 0, 10 );
    $top_volume  = array_slice( $by_volume, 0, 10 );
    $top_cap     = array_slice( $by_cap, 0, 10 );
    ?>

    <div class="tg-sa-market-date">📅 기준일: <?php echo esc_html( $date_fmt ); ?></div>

    <!-- Volume Top 10 -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">🔥 거래량 상위 TOP 10</div>
        <div class="tg-sa-table-wrap">
            <table class="tg-sa-table">
                <thead><tr><th>#</th><th>종목명</th><th>현재가</th><th>전일대비</th><th>등락률</th><th>거래량</th></tr></thead>
                <tbody>
                <?php foreach ( $top_volume as $i => $stk ) :
                    $vs = (int)$stk['vs'];
                    $cls = $vs > 0 ? 'tg-sa-row-up' : ( $vs < 0 ? 'tg-sa-row-down' : '' );
                    $td_cls = $vs > 0 ? 'tg-sa-td-up' : ( $vs < 0 ? 'tg-sa-td-down' : 'tg-sa-td-flat' );
                ?>
                <tr class="<?php echo $cls; ?>">
                    <td><?php echo $i + 1; ?></td>
                    <td class="tg-sa-td-name tg-sa-stock-link" data-code="<?php echo esc_attr($stk['srtnCd'] ?? ''); ?>"><?php echo esc_html($stk['itmsNm']); ?></td>
                    <td class="tg-sa-td-price"><?php echo nalkkul_sa_fmt_price($stk['clpr']); ?></td>
                    <td class="<?php echo $td_cls; ?>"><?php echo nalkkul_sa_fmt_change($vs); ?></td>
                    <td class="<?php echo $td_cls; ?>"><?php echo nalkkul_sa_fmt_pct($stk['fltRt']); ?></td>
                    <td><?php echo nalkkul_sa_fmt_volume($stk['trqu']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Gainers -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📈 상승률 TOP 10</div>
        <div class="tg-sa-stock-grid">
        <?php foreach ( $top_gainers as $stk ) :
            $flt = (float)$stk['fltRt'];
            if ( $flt <= 0 ) continue;
        ?>
            <div class="tg-sa-stock-card tg-sa-stock-up">
                <div class="tg-sa-sc-name tg-sa-stock-link" data-code="<?php echo esc_attr($stk['srtnCd'] ?? ''); ?>"><?php echo esc_html($stk['itmsNm']); ?></div>
                <div class="tg-sa-sc-price"><?php echo nalkkul_sa_fmt_price($stk['clpr']); ?>원</div>
                <div class="tg-sa-sc-change tg-sa-c-up"><?php echo nalkkul_sa_fmt_pct($flt); ?></div>
                <div class="tg-sa-sc-vol">거래량 <?php echo nalkkul_sa_fmt_volume($stk['trqu']); ?></div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Top Losers -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📉 하락률 TOP 10</div>
        <div class="tg-sa-stock-grid">
        <?php foreach ( $top_losers as $stk ) :
            $flt = (float)$stk['fltRt'];
            if ( $flt >= 0 ) continue;
        ?>
            <div class="tg-sa-stock-card tg-sa-stock-down">
                <div class="tg-sa-sc-name tg-sa-stock-link" data-code="<?php echo esc_attr($stk['srtnCd'] ?? ''); ?>"><?php echo esc_html($stk['itmsNm']); ?></div>
                <div class="tg-sa-sc-price"><?php echo nalkkul_sa_fmt_price($stk['clpr']); ?>원</div>
                <div class="tg-sa-sc-change tg-sa-c-down"><?php echo nalkkul_sa_fmt_pct($flt); ?></div>
                <div class="tg-sa-sc-vol">거래량 <?php echo nalkkul_sa_fmt_volume($stk['trqu']); ?></div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Market Cap Top 10 -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">🏢 시가총액 상위 TOP 10</div>
        <div class="tg-sa-table-wrap">
            <table class="tg-sa-table">
                <thead><tr><th>#</th><th>종목명</th><th>현재가</th><th>등락률</th><th>시가총액</th><th>거래량</th></tr></thead>
                <tbody>
                <?php foreach ( $top_cap as $i => $stk ) :
                    $vs = (int)$stk['vs'];
                    $td_cls = $vs > 0 ? 'tg-sa-td-up' : ( $vs < 0 ? 'tg-sa-td-down' : 'tg-sa-td-flat' );
                ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td class="tg-sa-td-name tg-sa-stock-link" data-code="<?php echo esc_attr($stk['srtnCd'] ?? ''); ?>"><?php echo esc_html($stk['itmsNm']); ?></td>
                    <td class="tg-sa-td-price"><?php echo nalkkul_sa_fmt_price($stk['clpr']); ?></td>
                    <td class="<?php echo $td_cls; ?>"><?php echo nalkkul_sa_fmt_pct($stk['fltRt']); ?></td>
                    <td><?php echo nalkkul_sa_fmt_large($stk['mrktTotAmt'] ?? 0); ?></td>
                    <td><?php echo nalkkul_sa_fmt_volume($stk['trqu']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  5b. Stock Screener AJAX Handler
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_sa_screening', 'nalkkul_sa_ajax_screening' );
add_action( 'wp_ajax_nopriv_nalkkul_sa_screening', 'nalkkul_sa_ajax_screening' );

function nalkkul_sa_score_stock( $stock, $extra = array() ) {
    $score = 50; // Base score

    $fltRt = floatval( $stock['fltRt'] ?? 0 );
    $vs    = intval( $stock['vs'] ?? 0 );
    $clpr  = intval( $stock['clpr'] ?? 0 );
    $mkp   = intval( $stock['mkp'] ?? 0 );
    $hipr  = intval( $stock['hipr'] ?? 0 );
    $lopr  = intval( $stock['lopr'] ?? 0 );
    $trqu  = intval( $stock['trqu'] ?? 0 );

    // 1. 등락률 점수 (-5~+5 → -10~+10점)
    $score += min( 10, max( -10, $fltRt * 2 ) );

    // 2. 양봉/음봉 (종가 > 시가 = 양봉)
    if ( $clpr > $mkp ) {
        $score += 5;
    } elseif ( $clpr < $mkp ) {
        $score -= 5;
    }

    // 3. 윗꼬리/아랫꼬리 비율
    $body         = abs( $clpr - $mkp );
    $upper_shadow = $hipr - max( $clpr, $mkp );
    $lower_shadow = min( $clpr, $mkp ) - $lopr;
    if ( $body > 0 ) {
        if ( $lower_shadow > $body * 2 ) {
            $score += 5; // 긴 아래꼬리 (매수세)
        }
        if ( $upper_shadow > $body * 2 ) {
            $score -= 5; // 긴 윗꼬리 (매도 압력)
        }
    }

    // 4. 종가 위치 (고가-저가 범위에서 종가 위치)
    $range = $hipr - $lopr;
    if ( $range > 0 ) {
        $position = ( $clpr - $lopr ) / $range; // 0=저가, 1=고가
        $score += ( $position - 0.5 ) * 10; // -5 ~ +5
    }

    // 5. MACD bonus (when available from extra data)
    if ( isset( $extra['macd'] ) && is_array( $extra['macd'] ) ) {
        $m_sig = $extra['macd']['signal'] ?? '';
        if ( $m_sig === 'bullish_cross' ) $score += 5;
        elseif ( $m_sig === 'bearish_cross' ) $score -= 5;
        elseif ( $m_sig === 'bullish' ) $score += 2;
        elseif ( $m_sig === 'bearish' ) $score -= 2;
    }

    // 6. Stochastic bonus (when available from extra data)
    if ( isset( $extra['stochastic'] ) && is_array( $extra['stochastic'] ) ) {
        $s_sig = $extra['stochastic']['signal'] ?? '';
        if ( $s_sig === 'golden_cross_oversold' ) $score += 5;
        elseif ( $s_sig === 'golden_cross' ) $score += 3;
        elseif ( $s_sig === 'dead_cross_overbought' ) $score -= 5;
        elseif ( $s_sig === 'dead_cross' ) $score -= 3;
        elseif ( $s_sig === 'oversold' ) $score += 3;
        elseif ( $s_sig === 'overbought' ) $score -= 3;
    }

    // 7. Volume analysis bonus (when available)
    if ( isset( $extra['vol_ratio'] ) ) {
        $vr = (float) $extra['vol_ratio'];
        if ( $vr >= 3.0 && $fltRt > 0 ) $score += 3; // High vol + up = bullish
        elseif ( $vr >= 3.0 && $fltRt < 0 ) $score -= 3; // High vol + down = bearish
        elseif ( $vr >= 1.5 && abs( $fltRt ) < 1.5 ) $score += 2; // Accumulation pattern
    }

    // Clamp 0-100
    return max( 0, min( 100, round( $score ) ) );
}

function nalkkul_sa_get_signals( $stock, $extra_signals = array() ) {
    $signals = array();
    $fltRt = floatval( $stock['fltRt'] ?? 0 );
    $clpr  = intval( $stock['clpr'] ?? 0 );
    $mkp   = intval( $stock['mkp'] ?? 0 );
    $hipr  = intval( $stock['hipr'] ?? 0 );
    $lopr  = intval( $stock['lopr'] ?? 0 );

    if ( $fltRt > 3 ) {
        $signals[] = array( 'text' => '급등', 'color' => '#e74c3c' );
    }
    if ( $fltRt > 0 && $clpr > $mkp ) {
        $signals[] = array( 'text' => '양봉', 'color' => '#27ae60' );
    }
    if ( $fltRt < -3 ) {
        $signals[] = array( 'text' => '급락', 'color' => '#3498db' );
    }
    if ( $fltRt < 0 && $clpr < $mkp ) {
        $signals[] = array( 'text' => '음봉', 'color' => '#e67e22' );
    }
    if ( $clpr == $hipr && $hipr > 0 ) {
        $signals[] = array( 'text' => '고가마감', 'color' => '#e74c3c' );
    }
    if ( $clpr == $lopr && $lopr > 0 ) {
        $signals[] = array( 'text' => '저가마감', 'color' => '#3498db' );
    }

    // 캔들 패턴
    $body         = abs( $clpr - $mkp );
    $upper_shadow = $hipr - max( $clpr, $mkp );
    $lower_shadow = min( $clpr, $mkp ) - $lopr;
    if ( $body > 0 && $lower_shadow > $body * 2 ) {
        $signals[] = array( 'text' => '망치형', 'color' => '#27ae60' );
    }
    if ( $body > 0 && $upper_shadow > $body * 2 ) {
        $signals[] = array( 'text' => '유성형', 'color' => '#e67e22' );
    }

    // 도지 (단일 캔들)
    $range = $hipr - $lopr;
    if ( $range > 0 && $body / $range < 0.1 ) {
        $signals[] = array( 'text' => '도지', 'color' => '#9b59b6' );
    }

    if ( $range > 0 ) {
        $pos = ( $clpr - $lopr ) / $range;
        if ( $pos > 0.8 ) {
            $signals[] = array( 'text' => '상승세', 'color' => '#d32f2f' );
        } elseif ( $pos < 0.2 ) {
            $signals[] = array( 'text' => '하락세', 'color' => '#1565c0' );
        }
    }

    // Merge extra signals (patterns, institutional, 60-day high/low)
    if ( ! empty( $extra_signals ) ) {
        $signals = array_merge( $signals, $extra_signals );
    }

    return $signals;
}

function nalkkul_sa_ajax_screening() {
    if ( ! check_ajax_referer( 'nalkkul_sa_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.' ), 403 );
    }

    // Check cache first
    $cache_key = 'nalkkul_sa_screening_' . date( 'Ymd' );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( array( 'html' => $cached ) );
    }

    // Fetch 100 stocks for the most recent trading day
    $items       = array();
    $target_date = '';
    for ( $d = 0; $d <= 5; $d++ ) {
        $try_date = date( 'Ymd', strtotime( "-{$d} days" ) );
        $result   = nalkkul_sa_fetch_stock( array(
            'basDt'     => $try_date,
            'numOfRows' => 100,
            'pageNo'    => 1,
        ) );
        if ( ! is_wp_error( $result ) && ! empty( $result['items'] ) ) {
            $items       = $result['items'];
            $target_date = $try_date;
            break;
        }
    }

    if ( empty( $items ) ) {
        wp_send_json_error( array( 'message' => '시장 데이터를 가져올 수 없습니다. 잠시 후 다시 시도해주세요.' ) );
    }

    // Filter out foreign stocks (900xxx codes)
    $items = array_filter( $items, function( $s ) {
        $code = $s['srtnCd'] ?? '';
        return ! preg_match( '/^9/', $code );
    } );
    $items = array_values( $items );

    // Build volume ratio map from old_items (when available later)
    // For now, score with single-day data; old_items are fetched below
    // Score all stocks
    $scored = array();
    foreach ( $items as $stk ) {
        $score   = nalkkul_sa_score_stock( $stk );
        $signals = nalkkul_sa_get_signals( $stk );
        $scored[] = array(
            'stock'   => $stk,
            'score'   => $score,
            'signals' => $signals,
        );
    }

    // Sort by score desc
    usort( $scored, function( $a, $b ) {
        return $b['score'] - $a['score'];
    } );

    // ── Box Range + Volume Increase Detection ──
    $box_stocks = array();
    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;

    // Try to find a trading day ~5 days ago
    $dates_to_try = array();
    $today_ts = strtotime( $target_date );
    for ( $i = 3; $i <= 7; $i++ ) {
        $d = date( 'Ymd', $today_ts - ( $i * 86400 ) );
        $dates_to_try[] = $d;
    }

    $old_items = null;
    $old_date_used = '';
    foreach ( $dates_to_try as $old_date ) {
        $old_cache = 'nalkkul_sa_box_' . $old_date;
        $old_cached = get_transient( $old_cache );
        if ( false !== $old_cached ) {
            $old_items = $old_cached;
            $old_date_used = $old_date;
            break;
        }

        $old_result = nalkkul_sa_fetch_stock( array(
            'basDt'     => $old_date,
            'numOfRows' => 100,
            'pageNo'    => 1,
        ) );
        if ( ! is_wp_error( $old_result ) && ! empty( $old_result['items'] ) ) {
            $old_items = $old_result['items'];
            $old_date_used = $old_date;
            set_transient( $old_cache, $old_items, $ttl );
            break;
        }
    }

    if ( $old_items ) {
        // Index old items by stock code
        $old_map = array();
        foreach ( $old_items as $oi ) {
            $old_map[ $oi['srtnCd'] ] = $oi;
        }

        foreach ( $items as $stock ) {
            $code = $stock['srtnCd'];
            if ( ! isset( $old_map[ $code ] ) ) continue;

            $old       = $old_map[ $code ];
            $cur_price = (int) $stock['clpr'];
            $old_price = (int) $old['clpr'];
            $cur_vol   = (int) $stock['trqu'];
            $old_vol   = (int) $old['trqu'];

            if ( $old_price == 0 || $old_vol == 0 ) continue;

            $price_change_pct = abs( ( $cur_price - $old_price ) / $old_price * 100 );
            $vol_change_ratio = $cur_vol / $old_vol;

            // Box range: price within +/-3%, Volume increase: 1.3x+
            if ( $price_change_pct <= 3 && $vol_change_ratio >= 1.3 ) {
                $box_stocks[] = array(
                    'stock'            => $stock,
                    'old_price'        => $old_price,
                    'price_change_pct' => round( $price_change_pct, 2 ),
                    'price_direction'  => $cur_price >= $old_price ? '+' : '-',
                    'vol_ratio'        => round( $vol_change_ratio, 1 ),
                    'old_vol'          => $old_vol,
                );
            }
        }

        // Sort by volume ratio desc (most volume increase first)
        usort( $box_stocks, function( $a, $b ) {
            return $b['vol_ratio'] <=> $a['vol_ratio'];
        } );

        // Top 15
        $box_stocks = array_slice( $box_stocks, 0, 15 );

        // Enhance scored items with volume-based signals from old_items comparison
        foreach ( $scored as &$scored_item ) {
            $code = $scored_item['stock']['srtnCd'];
            if ( ! isset( $old_map[ $code ] ) ) continue;
            $old = $old_map[ $code ];
            $cur_vol  = (int) $scored_item['stock']['trqu'];
            $old_vol  = (int) $old['trqu'];
            $fltRt    = abs( floatval( $scored_item['stock']['fltRt'] ?? 0 ) );

            if ( $old_vol > 0 ) {
                $vr = $cur_vol / $old_vol;
                // Add institutional/volume signals
                if ( $vr >= 1.5 && $fltRt < 1.5 ) {
                    $scored_item['signals'][] = array( 'text' => '기관매집 의심', 'color' => '#8e44ad' );
                }
                if ( $vr >= 3.0 && floatval( $scored_item['stock']['fltRt'] ?? 0 ) > 0 ) {
                    $scored_item['signals'][] = array( 'text' => '대량거래 주의', 'color' => '#c0392b' );
                }
                // Re-score with volume bonus
                $scored_item['score'] = nalkkul_sa_score_stock( $scored_item['stock'], array( 'vol_ratio' => $vr ) );
            }
        }
        unset( $scored_item );

        // Re-sort by updated scores
        usort( $scored, function( $a, $b ) {
            return $b['score'] - $a['score'];
        } );
    }

    // Build HTML
    $html = nalkkul_sa_build_screening_html( $scored, $target_date, $box_stocks, $old_date_used );

    $ttl = defined( 'NALKKUL_CACHE_STOCKPRICE' ) ? NALKKUL_CACHE_STOCKPRICE : 1800;
    set_transient( $cache_key, $html, $ttl );

    wp_send_json_success( array( 'html' => $html ) );
}

/* ──────────────────────────────────────────────
 *  Chart Data AJAX (for box range modal)
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_sa_chart_data', 'nalkkul_sa_ajax_chart_data' );
add_action( 'wp_ajax_nopriv_nalkkul_sa_chart_data', 'nalkkul_sa_ajax_chart_data' );

function nalkkul_sa_ajax_chart_data() {
    if ( ! check_ajax_referer( 'nalkkul_sa_nonce', 'nonce', false ) ) {
        wp_send_json_error( array( 'message' => '보안 검증에 실패했습니다. 페이지를 새로고침해주세요.' ), 403 );
    }

    $name = sanitize_text_field( $_POST['code'] ?? '' );
    if ( empty( $name ) ) {
        wp_send_json_error( array( 'message' => '종목명이 필요합니다.' ) );
    }

    // Check cache
    $cache_key = 'nalkkul_sa_chart_' . md5( $name );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // Fetch 30 days of data by itmsNm (종목명)
    $result = nalkkul_sa_fetch_stock( array(
        'itmsNm'     => $name,
        'numOfRows'  => 30,
        'pageNo'     => 1,
        'resultType' => 'json',
    ) );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( array( 'message' => $result->get_error_message() ) );
    }

    if ( empty( $result['items'] ) ) {
        wp_send_json_error( array( 'message' => '해당 종목의 데이터를 찾을 수 없습니다.' ) );
    }

    $raw_items = $result['items'];

    // API returns newest first; reverse to oldest first
    $sorted = array_reverse( $raw_items );

    $items = array();
    $closes = array();
    foreach ( $sorted as $row ) {
        $open   = (int) ( $row['mkp']  ?? 0 );
        $high   = (int) ( $row['hipr'] ?? 0 );
        $low    = (int) ( $row['lopr'] ?? 0 );
        $close  = (int) ( $row['clpr'] ?? 0 );
        $volume = (int) ( $row['trqu'] ?? 0 );
        $date_raw = $row['basDt'] ?? '';
        $date_fmt = strlen( $date_raw ) >= 8
            ? substr( $date_raw, 0, 4 ) . '-' . substr( $date_raw, 4, 2 ) . '-' . substr( $date_raw, 6, 2 )
            : $date_raw;

        $items[] = array(
            'date'   => $date_fmt,
            'open'   => $open,
            'high'   => $high,
            'low'    => $low,
            'close'  => $close,
            'volume' => $volume,
        );
        $closes[] = $close;
    }

    $count = count( $closes );

    // Calculate 5-day MA (from latest 5 closes)
    $ma5 = null;
    if ( $count >= 5 ) {
        $ma5 = round( array_sum( array_slice( $closes, $count - 5, 5 ) ) / 5 );
    }

    // Calculate 20-day MA (from latest 20 closes)
    $ma20 = null;
    if ( $count >= 20 ) {
        $ma20 = round( array_sum( array_slice( $closes, $count - 20, 20 ) ) / 20 );
    }

    $stock_name = $raw_items[0]['itmsNm'] ?? '';
    $stock_code = $raw_items[0]['srtnCd'] ?? '';

    // Calculate MA5 series (for each day that has 5+ prior days)
    $ma5_series = array();
    for ( $i = 4; $i < $count; $i++ ) {
        $sum = 0;
        for ( $j = $i - 4; $j <= $i; $j++ ) {
            $sum += $items[$j]['close'];
        }
        $ma5_series[] = array( 'time' => $items[$i]['date'], 'value' => round( $sum / 5 ) );
    }

    // Calculate MA20 series
    $ma20_series = array();
    for ( $i = 19; $i < $count; $i++ ) {
        $sum = 0;
        for ( $j = $i - 19; $j <= $i; $j++ ) {
            $sum += $items[$j]['close'];
        }
        $ma20_series[] = array( 'time' => $items[$i]['date'], 'value' => round( $sum / 20 ) );
    }

    // Rename 'date' to 'time' for Lightweight Charts compatibility
    foreach ( $items as &$it ) {
        $it['time'] = $it['date'];
        unset( $it['date'] );
    }
    unset( $it );

    // Calculate MACD series for chart
    $macd_chart_series   = array();
    $signal_chart_series = array();
    $hist_chart_series   = array();
    $macd_data = nalkkul_sa_calc_macd( array_reverse( $closes ) ); // needs newest-first
    if ( $macd_data && ! empty( $macd_data['macd_series'] ) ) {
        foreach ( $macd_data['macd_series'] as $pt ) {
            if ( isset( $items[ $pt['index'] ] ) ) {
                $macd_chart_series[] = array( 'time' => $items[ $pt['index'] ]['time'], 'value' => $pt['value'] );
            }
        }
        foreach ( $macd_data['signal_series'] as $pt ) {
            if ( isset( $items[ $pt['index'] ] ) ) {
                $signal_chart_series[] = array( 'time' => $items[ $pt['index'] ]['time'], 'value' => $pt['value'] );
            }
        }
        foreach ( $macd_data['histogram_series'] as $pt ) {
            if ( isset( $items[ $pt['index'] ] ) ) {
                $hist_chart_series[] = array( 'time' => $items[ $pt['index'] ]['time'], 'value' => $pt['value'] );
            }
        }
    }

    // Calculate Stochastic series for chart
    $stoch_k_chart_series = array();
    $stoch_d_chart_series = array();
    $reversed_items = array_reverse( $raw_items ); // reverse back to newest-first for stochastic
    // Actually raw_items is newest first already
    $stoch_data = nalkkul_sa_calc_stochastic( $raw_items );
    if ( $stoch_data && ! empty( $stoch_data['k_series'] ) ) {
        foreach ( $stoch_data['k_series'] as $pt ) {
            if ( isset( $items[ $pt['index'] ] ) ) {
                $stoch_k_chart_series[] = array( 'time' => $items[ $pt['index'] ]['time'], 'value' => $pt['value'] );
            }
        }
        foreach ( $stoch_data['d_series'] as $pt ) {
            if ( isset( $items[ $pt['index'] ] ) ) {
                $stoch_d_chart_series[] = array( 'time' => $items[ $pt['index'] ]['time'], 'value' => $pt['value'] );
            }
        }
    }

    $data = array(
        'items'               => $items,
        'ma5'                 => $ma5,
        'ma20'                => $ma20,
        'ma5_series'          => $ma5_series,
        'ma20_series'         => $ma20_series,
        'macd_series'         => $macd_chart_series,
        'signal_series'       => $signal_chart_series,
        'histogram_series'    => $hist_chart_series,
        'stochastic_k_series' => $stoch_k_chart_series,
        'stochastic_d_series' => $stoch_d_chart_series,
        'stockName'           => $stock_name,
        'stockCode'           => $stock_code,
    );

    set_transient( $cache_key, $data, 1800 ); // 30 min cache

    wp_send_json_success( $data );
}

function nalkkul_sa_build_screening_html( $scored, $date_str, $box_stocks = array(), $old_date_str = '' ) {
    $date_fmt = nalkkul_sa_fmt_date( $date_str );

    // 날짜 레이블
    $data_date = substr( $date_str, 0, 4 ) . '-' . substr( $date_str, 4, 2 ) . '-' . substr( $date_str, 6, 2 );
    $diff = (int) ( ( strtotime( current_time( 'Y-m-d' ) ) - strtotime( $data_date ) ) / 86400 );
    $day_label = $diff === 0 ? '오늘의' : ( $diff === 1 ? '어제의' : substr( $date_str, 4, 2 ) . '/' . substr( $date_str, 6, 2 ) );

    // Separate bullish and bearish
    $bullish = array_filter( $scored, function( $s ) { return $s['score'] >= 70; } );
    $bearish = array_filter( $scored, function( $s ) { return $s['score'] <= 30; } );
    $top_bull = array_slice( $bullish, 0, 10 );
    $top_bear = array_slice( array_values( $bearish ), 0, 10 );

    // 비교 기준일 레이블
    $old_date_label = '';
    if ( ! empty( $old_date_str ) ) {
        $old_diff = (int) ( ( strtotime( $data_date ) - strtotime( substr( $old_date_str, 0, 4 ) . '-' . substr( $old_date_str, 4, 2 ) . '-' . substr( $old_date_str, 6, 2 ) ) ) / 86400 );
        $old_date_label = $old_diff . '거래일';
    }

    ob_start();
    ?>
    <div class="tg-sa-market-date">📅 기준일: <?php echo esc_html( $date_fmt ); ?> · 분석 대상: <?php echo count( $scored ); ?>종목</div>

    <!-- Section Box: 박스권 + 거래량 증가 종목 -->
    <div class="tg-sa-card tg-sa-scr-section-box">
        <div class="tg-sa-card-title">📦 박스권 + 거래량 증가 종목</div>
        <div class="tg-sa-box-subtitle">최근 <?php echo esc_html( $old_date_label ?: '5거래일' ); ?>간 가격 변동 3% 이내이면서 거래량이 1.3배 이상 증가한 종목</div>
        <?php if ( empty( $box_stocks ) ) : ?>
            <div class="tg-sa-empty">현재 박스권 + 거래량 증가 조건을 충족하는 종목이 없습니다.</div>
        <?php else : ?>
            <div class="tg-sa-box-cards">
            <?php foreach ( $box_stocks as $rank => $bitem ) :
                $bstk       = $bitem['stock'];
                $vol_ratio  = $bitem['vol_ratio'];
                $prc_chg    = $bitem['price_change_pct'];
                $prc_dir    = $bitem['price_direction'];
                $old_price  = $bitem['old_price'];
                $old_vol    = $bitem['old_vol'];
                $cur_price  = (int) $bstk['clpr'];
                $cur_vol    = (int) $bstk['trqu'];
                $fltRt      = floatval( $bstk['fltRt'] ?? 0 );
                $vs         = intval( $bstk['vs'] ?? 0 );
                $mrkt       = esc_html( $bstk['mrktCls'] ?? '' );

                // Volume badge
                if ( $vol_ratio >= 2.0 ) {
                    $vol_badge_cls  = 'tg-sa-box-vol-explode';
                    $vol_badge_text = '거래량 폭증';
                    $vol_badge_icon = '🔥🔥';
                } elseif ( $vol_ratio >= 1.5 ) {
                    $vol_badge_cls  = 'tg-sa-box-vol-surge';
                    $vol_badge_text = '거래량 급증';
                    $vol_badge_icon = '🔥';
                } else {
                    $vol_badge_cls  = 'tg-sa-box-vol-up';
                    $vol_badge_text = '거래량 증가';
                    $vol_badge_icon = '📈';
                }
            ?>
                <div class="tg-sa-box-card">
                    <div class="tg-sa-box-card-rank"><?php echo $rank + 1; ?></div>
                    <div class="tg-sa-box-card-header">
                        <div class="tg-sa-box-card-name tg-sa-stock-link" data-code="<?php echo esc_attr( $bstk['srtnCd'] ?? '' ); ?>"><?php echo esc_html( $bstk['itmsNm'] ); ?></div>
                        <?php if ( $mrkt ) : ?>
                            <span class="tg-sa-box-market-badge"><?php echo $mrkt; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tg-sa-box-card-price <?php echo $vs >= 0 ? 'tg-sa-c-up' : 'tg-sa-c-down'; ?>">
                        <?php echo nalkkul_sa_fmt_price( $cur_price ); ?>원
                        <span class="tg-sa-box-card-daily">(<?php echo nalkkul_sa_fmt_pct( $fltRt ); ?>)</span>
                        <span class="tg-sa-box-badge-box">📊 박스권</span>
                    </div>
                    <div class="tg-sa-box-card-compare">
                        <?php echo esc_html( $old_date_label ?: '5거래일' ); ?> 전 대비 가격변동: <strong><?php echo $prc_dir . $prc_chg; ?>%</strong>
                    </div>
                    <div class="tg-sa-box-card-vol">
                        거래량 변화: <strong><?php echo $vol_ratio; ?>배 증가</strong> <?php echo $vol_badge_icon; ?>
                        <span class="tg-sa-box-vol-detail">(<?php echo nalkkul_sa_fmt_volume( $old_vol ); ?> → <?php echo nalkkul_sa_fmt_volume( $cur_vol ); ?>)</span>
                    </div>
                    <div class="tg-sa-box-tags">
                        <span class="tg-sa-box-tag tg-sa-box-tag-box">박스권</span>
                        <span class="tg-sa-box-tag <?php echo $vol_badge_cls; ?>"><?php echo $vol_badge_text; ?></span>
                        <span class="tg-sa-box-tag tg-sa-box-tag-supply">수급관심</span>
                        <?php if ( $vol_ratio >= 2.0 ) : ?>
                            <span class="tg-sa-box-tag tg-sa-box-tag-breakout">횡보돌파 가능</span>
                        <?php endif; ?>
                    </div>
                    <button class="tg-sa-box-chart-btn" data-code="<?php echo esc_attr( $bstk['srtnCd'] ); ?>" data-name="<?php echo esc_attr( $bstk['itmsNm'] ); ?>">📊 차트 보기</button>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="tg-sa-box-footer">
            <div class="tg-sa-box-footer-tip">💡 박스권에서 거래량이 증가하는 것은 수급 변화(매집)의 간접적 신호일 수 있습니다.</div>
            <div class="tg-sa-box-footer-warn">⚠️ 본 정보는 참고용이며, 투자 판단은 본인의 책임입니다.</div>
        </div>
    </div>

    <!-- Section A: 관심 종목 (강세 TOP 10) -->
    <div class="tg-sa-card tg-sa-scr-section-bull">
        <div class="tg-sa-card-title">🔥 <?php echo $day_label; ?> 관심 종목 (기술적 강세 TOP 10)</div>
        <?php if ( empty( $top_bull ) ) : ?>
            <div class="tg-sa-empty">오늘 기술적 강세 조건(70점+)을 충족하는 종목이 없습니다.</div>
        <?php else : ?>
            <div class="tg-sa-scr-cards">
            <?php foreach ( $top_bull as $rank => $item ) :
                $stk   = $item['stock'];
                $score = $item['score'];
                $sigs  = $item['signals'];
                $fltRt = floatval( $stk['fltRt'] ?? 0 );
                $vs    = intval( $stk['vs'] ?? 0 );
                $stars = $score >= 90 ? 5 : ( $score >= 80 ? 4 : 3 );
                $star_str = str_repeat( '⭐', $stars );
                $mrkt  = esc_html( $stk['mrktCls'] ?? '' );
            ?>
                <div class="tg-sa-scr-card tg-sa-scr-card-bull">
                    <div class="tg-sa-scr-card-rank"><?php echo $rank + 1; ?></div>
                    <div class="tg-sa-scr-card-header">
                        <div class="tg-sa-scr-card-name tg-sa-stock-link" data-code="<?php echo esc_attr( $stk['srtnCd'] ?? '' ); ?>"><?php echo esc_html( $stk['itmsNm'] ); ?></div>
                        <?php if ( $mrkt ) : ?>
                            <span class="tg-sa-scr-market-badge"><?php echo $mrkt; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tg-sa-scr-card-price <?php echo $vs >= 0 ? 'tg-sa-c-up' : 'tg-sa-c-down'; ?>"><?php echo nalkkul_sa_fmt_price( $stk['clpr'] ); ?>원</div>
                    <div class="tg-sa-scr-card-change <?php echo $vs >= 0 ? 'tg-sa-c-up' : 'tg-sa-c-down'; ?>"><?php echo nalkkul_sa_fmt_change( $vs ); ?> (<?php echo nalkkul_sa_fmt_pct( $fltRt ); ?>)</div>
                    <div class="tg-sa-scr-score-wrap">
                        <div class="tg-sa-scr-score-bar">
                            <div class="tg-sa-scr-score-fill tg-sa-scr-score-high" style="width:<?php echo $score; ?>%;"></div>
                        </div>
                        <span class="tg-sa-scr-score-num tg-sa-scr-score-num-high"><?php echo $score; ?>점</span>
                    </div>
                    <div class="tg-sa-scr-stars"><?php echo $star_str; ?></div>
                    <?php if ( ! empty( $sigs ) ) : ?>
                        <div class="tg-sa-scr-signals">
                            <?php foreach ( array_slice( $sigs, 0, 4 ) as $sig ) : ?>
                                <span class="tg-sa-scr-signal-tag" style="background:<?php echo esc_attr( $sig['color'] ); ?>;"><?php echo esc_html( $sig['text'] ); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section B: 주의 종목 (약세 TOP 10) -->
    <div class="tg-sa-card tg-sa-scr-section-bear">
        <div class="tg-sa-card-title">⚠️ <?php echo $day_label; ?> 주의 종목 (기술적 약세 TOP 10)</div>
        <?php if ( empty( $top_bear ) ) : ?>
            <div class="tg-sa-empty">오늘 기술적 약세 조건(30점-)을 충족하는 종목이 없습니다.</div>
        <?php else : ?>
            <div class="tg-sa-scr-cards">
            <?php foreach ( $top_bear as $rank => $item ) :
                $stk   = $item['stock'];
                $score = $item['score'];
                $sigs  = $item['signals'];
                $fltRt = floatval( $stk['fltRt'] ?? 0 );
                $vs    = intval( $stk['vs'] ?? 0 );
                $stars = $score <= 10 ? 1 : ( $score <= 20 ? 1 : 2 );
                $star_str = str_repeat( '⭐', $stars );
                $mrkt  = esc_html( $stk['mrktCls'] ?? '' );
            ?>
                <div class="tg-sa-scr-card tg-sa-scr-card-bear">
                    <div class="tg-sa-scr-card-rank"><?php echo $rank + 1; ?></div>
                    <div class="tg-sa-scr-card-header">
                        <div class="tg-sa-scr-card-name tg-sa-stock-link" data-code="<?php echo esc_attr( $stk['srtnCd'] ?? '' ); ?>"><?php echo esc_html( $stk['itmsNm'] ); ?></div>
                        <?php if ( $mrkt ) : ?>
                            <span class="tg-sa-scr-market-badge tg-sa-scr-market-badge-bear"><?php echo $mrkt; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="tg-sa-scr-card-price <?php echo $vs >= 0 ? 'tg-sa-c-up' : 'tg-sa-c-down'; ?>"><?php echo nalkkul_sa_fmt_price( $stk['clpr'] ); ?>원</div>
                    <div class="tg-sa-scr-card-change <?php echo $vs >= 0 ? 'tg-sa-c-up' : 'tg-sa-c-down'; ?>"><?php echo nalkkul_sa_fmt_change( $vs ); ?> (<?php echo nalkkul_sa_fmt_pct( $fltRt ); ?>)</div>
                    <div class="tg-sa-scr-score-wrap">
                        <div class="tg-sa-scr-score-bar">
                            <div class="tg-sa-scr-score-fill tg-sa-scr-score-low" style="width:<?php echo $score; ?>%;"></div>
                        </div>
                        <span class="tg-sa-scr-score-num tg-sa-scr-score-num-low"><?php echo $score; ?>점</span>
                    </div>
                    <div class="tg-sa-scr-stars"><?php echo $star_str; ?></div>
                    <?php if ( ! empty( $sigs ) ) : ?>
                        <div class="tg-sa-scr-signals">
                            <?php foreach ( array_slice( $sigs, 0, 4 ) as $sig ) : ?>
                                <span class="tg-sa-scr-signal-tag" style="background:<?php echo esc_attr( $sig['color'] ); ?>;"><?php echo esc_html( $sig['text'] ); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Section C: 전체 스크리닝 결과 -->
    <div class="tg-sa-card">
        <div class="tg-sa-card-title">📊 전체 스크리닝 결과 (<?php echo count( $scored ); ?>종목)</div>
        <div class="tg-sa-table-wrap">
            <table class="tg-sa-table tg-sa-scr-table" id="tg-sa-scr-table">
                <thead>
                    <tr>
                        <th data-sort="rank" class="tg-sa-sortable">순위</th>
                        <th data-sort="name" class="tg-sa-sortable">종목명</th>
                        <th data-sort="market">시장</th>
                        <th data-sort="price" class="tg-sa-sortable">현재가</th>
                        <th data-sort="change" class="tg-sa-sortable">등락률</th>
                        <th data-sort="volume" class="tg-sa-sortable">거래량</th>
                        <th data-sort="score" class="tg-sa-sortable tg-sa-sort-active">점수 ▼</th>
                        <th>신호</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $scored as $rank => $item ) :
                    $stk   = $item['stock'];
                    $score = $item['score'];
                    $sigs  = $item['signals'];
                    $fltRt = floatval( $stk['fltRt'] ?? 0 );
                    $vs    = intval( $stk['vs'] ?? 0 );
                    $td_cls = $vs > 0 ? 'tg-sa-td-up' : ( $vs < 0 ? 'tg-sa-td-down' : 'tg-sa-td-flat' );
                    $score_cls = $score >= 70 ? 'tg-sa-scr-badge-high' : ( $score <= 30 ? 'tg-sa-scr-badge-low' : 'tg-sa-scr-badge-mid' );
                ?>
                    <tr data-rank="<?php echo $rank + 1; ?>" data-name="<?php echo esc_attr( $stk['itmsNm'] ); ?>" data-price="<?php echo intval( $stk['clpr'] ); ?>" data-change="<?php echo $fltRt; ?>" data-volume="<?php echo intval( $stk['trqu'] ); ?>" data-score="<?php echo $score; ?>">
                        <td><?php echo $rank + 1; ?></td>
                        <td class="tg-sa-td-name tg-sa-stock-link" data-code="<?php echo esc_attr( $stk['srtnCd'] ?? '' ); ?>"><?php echo esc_html( $stk['itmsNm'] ); ?></td>
                        <td><span class="tg-sa-scr-market-sm"><?php echo esc_html( $stk['mrktCls'] ?? '' ); ?></span></td>
                        <td class="tg-sa-td-price"><?php echo nalkkul_sa_fmt_price( $stk['clpr'] ); ?></td>
                        <td class="<?php echo $td_cls; ?>"><?php echo nalkkul_sa_fmt_pct( $fltRt ); ?></td>
                        <td><?php echo nalkkul_sa_fmt_volume( $stk['trqu'] ); ?></td>
                        <td><span class="tg-sa-scr-badge <?php echo $score_cls; ?>"><?php echo $score; ?></span></td>
                        <td class="tg-sa-scr-signals-cell">
                            <?php foreach ( array_slice( $sigs, 0, 3 ) as $sig ) : ?>
                                <span class="tg-sa-scr-signal-sm" style="background:<?php echo esc_attr( $sig['color'] ); ?>;"><?php echo esc_html( $sig['text'] ); ?></span>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 면책 문구 -->
    <div class="tg-sa-disclaimer" style="margin-top:8px;">
        <span class="tg-sa-disclaimer-icon">⚠️</span>
        <div>본 스크리닝은 당일 기술적 지표(가격, 거래량, 캔들 패턴)에 기반한 자동 분류이며, 종목 추천이 아닙니다. 투자 판단은 본인의 책임입니다.</div>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  6. Shortcode: [nalkkul_stock_analysis]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_stock_analysis', function() {
    ob_start();

    $nonce    = wp_create_nonce( 'nalkkul_sa_nonce' );
    $ajax_url = admin_url( 'admin-ajax.php' );
    $has_key  = defined( 'NALKKUL_DATA_GO_KR_KEY' ) && ! empty( NALKKUL_DATA_GO_KR_KEY );
    ?>
    <style>
    /* ── Stock Analysis Dashboard ── */
    .tg-sa-wrap{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}

    /* Disclaimer */
    .tg-sa-disclaimer{background:linear-gradient(135deg,#fef3c7,#fde68a);border:1px solid #f59e0b;border-radius:12px;padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;gap:10px;font-size:13px;color:#92400e;line-height:1.5}
    .tg-sa-disclaimer-icon{font-size:20px;flex-shrink:0}

    /* Hero */
    .tg-sa-hero{background:linear-gradient(135deg,#1a237e 0%,#283593 100%);border-radius:20px;padding:48px 32px 40px;text-align:center;margin-bottom:32px;position:relative;overflow:hidden}
    .tg-sa-hero::before{content:'';position:absolute;top:-50%;right:-30%;width:60%;height:200%;background:radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%);pointer-events:none}
    .tg-sa-hero-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-sa-hero h2{color:#fff;font-size:28px;font-weight:800;margin:0 0 8px;letter-spacing:-.5px}
    .tg-sa-hero p{color:rgba(255,255,255,.75);font-size:15px;margin:0 0 28px}

    /* Tabs */
    .tg-sa-tabs{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-bottom:28px}
    .tg-sa-tab{padding:10px 24px;border-radius:25px;border:2px solid rgba(255,255,255,.25);background:transparent;color:rgba(255,255,255,.8);font-size:14px;font-weight:600;cursor:pointer;transition:all .2s}
    .tg-sa-tab:hover{background:rgba(255,255,255,.1);color:#fff}
    .tg-sa-tab.active{background:#fff;color:#1a237e;border-color:#fff}

    /* Search */
    .tg-sa-search-box{display:flex;gap:10px;max-width:560px;margin:0 auto 20px;position:relative}
    .tg-sa-search-box input{flex:1;padding:14px 20px;border:none;border-radius:12px;font-size:16px;background:#fff;color:#1e293b;box-shadow:0 4px 20px rgba(0,0,0,.15);outline:none;transition:box-shadow .2s}
    .tg-sa-search-box input::placeholder{color:#94a3b8}
    .tg-sa-search-box input:focus{box-shadow:0 4px 24px rgba(26,35,126,.3)}
    .tg-sa-search-box button{padding:14px 28px;border:none;border-radius:12px;background:#fff;color:#1a237e;font-size:15px;font-weight:700;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-sa-search-box button:hover{background:#e8eaf6;transform:translateY(-1px)}
    .tg-sa-search-box button:disabled{opacity:.6;cursor:not-allowed;transform:none}

    /* Popular tags */
    .tg-sa-tags{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
    .tg-sa-tag{padding:6px 16px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.2);border-radius:20px;color:rgba(255,255,255,.9);font-size:13px;cursor:pointer;transition:all .2s;text-decoration:none}
    .tg-sa-tag:hover{background:rgba(255,255,255,.25);color:#fff;transform:translateY(-1px)}

    /* Tab Content Areas */
    .tg-sa-tab-content{display:none}
    .tg-sa-tab-content.active{display:block}

    /* Loading */
    .tg-sa-loading{text-align:center;padding:48px 20px;display:none}
    .tg-sa-spinner{display:inline-block;width:40px;height:40px;border:3px solid #e2e8f0;border-top-color:#1a237e;border-radius:50%;animation:tgSaSpin 0.8s linear infinite}
    @keyframes tgSaSpin{to{transform:rotate(360deg)}}
    .tg-sa-loading-text{color:#64748b;font-size:14px;margin-top:12px}

    /* Message */
    .tg-sa-message{text-align:center;padding:48px 20px;display:none}
    .tg-sa-message-icon{font-size:48px;margin-bottom:12px;display:block}
    .tg-sa-message-text{color:#64748b;font-size:15px;line-height:1.6}

    /* Cards */
    .tg-sa-card{background:#fff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;margin-bottom:24px;box-shadow:0 2px 12px rgba(0,0,0,.06)}
    .tg-sa-card-title{padding:20px 24px;font-size:17px;font-weight:700;color:#1e293b;border-bottom:1px solid #f1f5f9}

    /* Info Card */
    .tg-sa-info-card .tg-sa-info-header{display:flex;justify-content:space-between;align-items:center;padding:24px;border-bottom:1px solid #f1f5f9;flex-wrap:wrap;gap:16px}
    .tg-sa-stock-name{font-size:22px;font-weight:800;color:#1e293b}
    .tg-sa-stock-code{font-size:13px;color:#94a3b8;margin-top:2px}
    .tg-sa-price-block{text-align:right}
    .tg-sa-cur-price{font-size:28px;font-weight:800;letter-spacing:-.5px}
    .tg-sa-cur-change{font-size:15px;font-weight:600;margin-top:2px}
    .tg-sa-up .tg-sa-cur-price,.tg-sa-up .tg-sa-cur-change{color:#d32f2f}
    .tg-sa-down .tg-sa-cur-price,.tg-sa-down .tg-sa-cur-change{color:#1565c0}
    .tg-sa-flat .tg-sa-cur-price,.tg-sa-flat .tg-sa-cur-change{color:#757575}
    .tg-sa-c-up{color:#d32f2f!important}
    .tg-sa-c-down{color:#1565c0!important}
    .tg-sa-info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0}
    .tg-sa-info-item{padding:14px 16px;text-align:center;border-right:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9}
    .tg-sa-info-item:nth-child(3n){border-right:none}
    .tg-sa-info-item:nth-last-child(-n+3){border-bottom:none}
    .tg-sa-info-item span{font-size:12px;color:#94a3b8;display:block;margin-bottom:4px}
    .tg-sa-info-item strong{font-size:15px;color:#1e293b}

    /* Candlestick Chart */
    .tg-sa-candle-wrap{padding:20px 24px 16px}
    .tg-sa-candle-chart{position:relative;display:flex;gap:0}
    .tg-sa-candle-yaxis{display:flex;flex-direction:column;justify-content:space-between;width:72px;flex-shrink:0;padding:0 8px 0 0;height:220px}
    .tg-sa-candle-yaxis span{font-size:10px;color:#94a3b8;text-align:right;white-space:nowrap}
    .tg-sa-candle-area{flex:1;height:220px;position:relative;overflow-x:auto;overflow-y:hidden}
    .tg-sa-candle-grid{position:absolute;inset:0;pointer-events:none}
    .tg-sa-grid-line{position:absolute;left:0;right:0;height:1px;background:#f1f5f9}
    .tg-sa-candle-container{display:flex;align-items:flex-end;gap:2px;height:100%;min-width:max-content;padding:0 4px}
    .tg-sa-candle{display:flex;flex-direction:column;align-items:center;width:10px;position:absolute;cursor:crosshair}
    .tg-sa-candle{position:relative;display:inline-flex;flex-direction:column;align-items:center}
    .tg-sa-wick-top,.tg-sa-wick-bot{width:1px;background:#9ca3af}
    .tg-sa-candle-body{width:8px;min-height:1px;border-radius:1px}
    .tg-sa-candle-up .tg-sa-wick-top,.tg-sa-candle-up .tg-sa-wick-bot{background:#d32f2f}
    .tg-sa-candle-up .tg-sa-candle-body{background:#d32f2f}
    .tg-sa-candle-down .tg-sa-wick-top,.tg-sa-candle-down .tg-sa-wick-bot{background:#1565c0}
    .tg-sa-candle-down .tg-sa-candle-body{background:#1565c0}
    .tg-sa-candle-xaxis{display:flex;justify-content:space-between;position:relative;height:24px;margin-top:8px;margin-left:72px}
    .tg-sa-candle-xaxis span{font-size:10px;color:#94a3b8;position:absolute;transform:translateX(-50%);white-space:nowrap}

    /* Moving Averages */
    .tg-sa-ma-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-bottom:1px solid #f1f5f9}
    .tg-sa-ma-item{padding:20px;text-align:center;border-right:1px solid #f1f5f9}
    .tg-sa-ma-item:last-child{border-right:none}
    .tg-sa-ma-dot{width:10px;height:10px;border-radius:50%;margin:0 auto 8px}
    .tg-sa-ma-label{font-size:12px;color:#94a3b8;margin-bottom:6px}
    .tg-sa-ma-val{font-size:18px;font-weight:700;color:#1e293b;margin-bottom:4px}
    .tg-sa-ma-diff{font-size:13px;font-weight:600}
    .tg-sa-signal{padding:16px 24px;display:flex;align-items:center;gap:12px}
    .tg-sa-signal-bull{background:#fef2f2}
    .tg-sa-signal-bear{background:#eff6ff}
    .tg-sa-signal-neutral{background:#f9fafb}
    .tg-sa-signal-title{font-size:15px;font-weight:700;white-space:nowrap}
    .tg-sa-signal-desc{font-size:13px;color:#64748b;line-height:1.5}
    .tg-sa-signal-bull .tg-sa-signal-title{color:#dc2626}
    .tg-sa-signal-bear .tg-sa-signal-title{color:#2563eb}

    /* RSI */
    .tg-sa-rsi-wrap{padding:24px}
    .tg-sa-rsi-value{font-size:32px;font-weight:800;text-align:center;margin-bottom:16px}
    .tg-sa-rsi-bar{position:relative;margin-bottom:12px}
    .tg-sa-rsi-bar{display:flex;height:24px;border-radius:12px;overflow:hidden;position:relative}
    .tg-sa-rsi-zone{height:100%}
    .tg-sa-rsi-oversold{width:30%;background:linear-gradient(90deg,#dbeafe,#93c5fd)}
    .tg-sa-rsi-neutral{width:40%;background:linear-gradient(90deg,#f3f4f6,#e5e7eb,#f3f4f6)}
    .tg-sa-rsi-overbought{width:30%;background:linear-gradient(90deg,#fca5a5,#fecaca)}
    .tg-sa-rsi-marker{position:absolute;top:-4px;width:4px;height:32px;background:#1e293b;border-radius:2px;transform:translateX(-50%);box-shadow:0 0 6px rgba(0,0,0,.3)}
    .tg-sa-rsi-labels{display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:#94a3b8}
    .tg-sa-rsi-text{text-align:center;font-size:15px;font-weight:700;margin-top:8px}
    .tg-sa-empty-indicator{padding:24px;text-align:center;color:#94a3b8;font-size:14px}

    /* Volume */
    .tg-sa-vol-wrap{padding:24px}
    .tg-sa-vol-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
    .tg-sa-vol-item{text-align:center}
    .tg-sa-vol-item span{display:block;font-size:12px;color:#94a3b8;margin-bottom:4px}
    .tg-sa-vol-item strong{font-size:18px;color:#1e293b}
    .tg-sa-vol-bar-wrap{margin-bottom:12px}
    .tg-sa-vol-bar-label{font-size:12px;color:#94a3b8;margin-bottom:6px}
    .tg-sa-vol-bar-bg{height:20px;background:#f1f5f9;border-radius:10px;position:relative;overflow:hidden}
    .tg-sa-vol-bar-ref{position:absolute;height:100%;background:rgba(59,130,246,.15);border-right:2px dashed #3b82f6}
    .tg-sa-vol-bar-fill{position:absolute;height:100%;background:linear-gradient(90deg,#3b82f6,#60a5fa);border-radius:10px;transition:width .5s}
    .tg-sa-vol-surge{background:linear-gradient(90deg,#dc2626,#ef4444)!important}
    .tg-sa-vol-alert{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;color:#dc2626;font-weight:600;font-size:14px;text-align:center}

    /* Bollinger */
    .tg-sa-bb-wrap{padding:24px}
    .tg-sa-bb-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
    .tg-sa-bb-item{text-align:center;padding:16px;border-radius:12px}
    .tg-sa-bb-item span{display:block;font-size:12px;color:#94a3b8;margin-bottom:4px}
    .tg-sa-bb-item strong{font-size:18px;color:#1e293b}
    .tg-sa-bb-upper{background:#fef2f2}
    .tg-sa-bb-upper strong{color:#dc2626}
    .tg-sa-bb-middle{background:#f9fafb}
    .tg-sa-bb-lower{background:#eff6ff}
    .tg-sa-bb-lower strong{color:#2563eb}
    .tg-sa-bb-bar{margin-bottom:16px}
    .tg-sa-bb-bar-bg{height:16px;background:linear-gradient(90deg,#dbeafe,#f3f4f6,#fecaca);border-radius:8px;position:relative}
    .tg-sa-bb-bar-marker{position:absolute;top:-4px;width:6px;height:24px;background:#1e293b;border-radius:3px;transform:translateX(-50%);box-shadow:0 0 6px rgba(0,0,0,.3)}
    .tg-sa-bb-bar-labels{display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:#94a3b8}
    .tg-sa-bb-position{text-align:center;font-size:15px;font-weight:700;margin-bottom:8px}
    .tg-sa-bb-width{text-align:center;font-size:13px;color:#64748b}

    /* Market Overview (Tab2) */
    .tg-sa-market-date{text-align:center;font-size:14px;color:#64748b;margin-bottom:20px;font-weight:600}

    /* Tables */
    .tg-sa-table-wrap{overflow-x:auto}
    .tg-sa-table{width:100%;border-collapse:collapse;font-size:14px}
    .tg-sa-table thead{background:#f8fafc}
    .tg-sa-table th{padding:12px 14px;text-align:center;font-weight:600;color:#64748b;font-size:13px;border-bottom:2px solid #e2e8f0;white-space:nowrap}
    .tg-sa-table td{padding:10px 14px;text-align:center;border-bottom:1px solid #f1f5f9;white-space:nowrap}
    .tg-sa-table tbody tr:last-child td{border-bottom:none}
    .tg-sa-table tbody tr:hover{background:#f8fafc}
    .tg-sa-td-name{font-weight:600;color:#1e293b;text-align:left!important}
    .tg-sa-stock-link{cursor:pointer;transition:color .15s}.tg-sa-stock-link:hover{color:#0d6efd;text-decoration:underline}
    .tg-sa-td-price{font-weight:700;color:#1e293b}
    .tg-sa-td-up{color:#d32f2f;font-weight:600}
    .tg-sa-td-down{color:#1565c0;font-weight:600}
    .tg-sa-td-flat{color:#757575}
    .tg-sa-row-up{background:rgba(211,47,47,.03)}
    .tg-sa-row-down{background:rgba(21,101,192,.03)}
    .tg-sa-row-up:hover{background:rgba(211,47,47,.07)!important}
    .tg-sa-row-down:hover{background:rgba(21,101,192,.07)!important}

    /* Stock cards grid (gainers/losers) */
    .tg-sa-stock-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;padding:20px 24px}
    .tg-sa-stock-card{padding:16px;border-radius:12px;border:1px solid #e2e8f0;text-align:center;transition:transform .2s,box-shadow .2s}
    .tg-sa-stock-card:hover{transform:translateY(-2px);box-shadow:0 4px 16px rgba(0,0,0,.1)}
    .tg-sa-stock-up{background:#fff5f5;border-color:#fecaca}
    .tg-sa-stock-down{background:#eff6ff;border-color:#bfdbfe}
    .tg-sa-sc-name{font-size:14px;font-weight:700;color:#1e293b;margin-bottom:4px}
    .tg-sa-sc-price{font-size:16px;font-weight:800;color:#1e293b;margin-bottom:2px}
    .tg-sa-sc-change{font-size:14px;font-weight:700;margin-bottom:4px}
    .tg-sa-sc-vol{font-size:11px;color:#94a3b8}

    /* Tab 3: Links */
    .tg-sa-links-section{margin-bottom:24px}
    .tg-sa-links-title{font-size:17px;font-weight:700;color:#1e293b;margin-bottom:12px;padding-left:4px}
    .tg-sa-links-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
    .tg-sa-link-card{display:flex;align-items:center;gap:14px;padding:18px 20px;background:#fff;border-radius:14px;border:1px solid #e2e8f0;text-decoration:none;color:inherit;transition:all .2s}
    .tg-sa-link-card:hover{transform:translateY(-2px);box-shadow:0 4px 20px rgba(0,0,0,.08);border-color:#c7d2fe}
    .tg-sa-link-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .tg-sa-link-info{flex:1;min-width:0}
    .tg-sa-link-name{font-size:15px;font-weight:700;color:#1e293b;margin-bottom:2px}
    .tg-sa-link-desc{font-size:12px;color:#94a3b8;line-height:1.4}
    .tg-sa-link-arrow{color:#c7d2fe;font-size:18px;flex-shrink:0;transition:color .2s}
    .tg-sa-link-card:hover .tg-sa-link-arrow{color:#6366f1}

    /* Empty state */
    .tg-sa-empty{text-align:center;padding:40px 20px;color:#94a3b8;font-size:14px}

    /* ── Screening Tab (Tab 4) ── */
    .tg-sa-scr-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;padding:20px 24px}
    .tg-sa-scr-card{position:relative;padding:20px 18px 16px;border-radius:14px;border:1px solid rgba(255,255,255,.15);transition:transform .2s,box-shadow .2s}
    .tg-sa-scr-card:hover{transform:translateY(-3px);box-shadow:0 6px 24px rgba(0,0,0,.12)}
    .tg-sa-scr-card-bull{background:linear-gradient(135deg,#f0fdf4,#dcfce7);border-color:#86efac}
    .tg-sa-scr-card-bear{background:linear-gradient(135deg,#fff7ed,#ffedd5);border-color:#fdba74}
    .tg-sa-scr-card-rank{position:absolute;top:10px;right:14px;width:28px;height:28px;border-radius:50%;background:rgba(0,0,0,.08);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#64748b}
    .tg-sa-scr-card-bull .tg-sa-scr-card-rank{background:rgba(34,197,94,.15);color:#166534}
    .tg-sa-scr-card-bear .tg-sa-scr-card-rank{background:rgba(249,115,22,.15);color:#9a3412}
    .tg-sa-scr-card-header{display:flex;align-items:center;gap:8px;margin-bottom:6px}
    .tg-sa-scr-card-name{font-size:15px;font-weight:800;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px}
    .tg-sa-scr-market-badge{display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;background:rgba(99,102,241,.12);color:#4f46e5}
    .tg-sa-scr-market-badge-bear{background:rgba(249,115,22,.12);color:#c2410c}
    .tg-sa-scr-card-price{font-size:20px;font-weight:800;margin-bottom:2px}
    .tg-sa-scr-card-change{font-size:13px;font-weight:600;margin-bottom:10px}
    .tg-sa-scr-score-wrap{display:flex;align-items:center;gap:10px;margin-bottom:6px}
    .tg-sa-scr-score-bar{flex:1;height:8px;border-radius:4px;background:#e2e8f0;overflow:hidden}
    .tg-sa-scr-score-fill{height:100%;border-radius:4px;transition:width .4s}
    .tg-sa-scr-score-high{background:linear-gradient(90deg,#22c55e,#16a34a)}
    .tg-sa-scr-score-low{background:linear-gradient(90deg,#f97316,#dc2626)}
    .tg-sa-scr-score-mid{background:linear-gradient(90deg,#facc15,#eab308)}
    .tg-sa-scr-score-num{font-size:14px;font-weight:800;white-space:nowrap}
    .tg-sa-scr-score-num-high{color:#16a34a}
    .tg-sa-scr-score-num-low{color:#dc2626}
    .tg-sa-scr-score-num-mid{color:#ca8a04}
    .tg-sa-scr-stars{font-size:14px;margin-bottom:8px}
    .tg-sa-scr-signals{display:flex;flex-wrap:wrap;gap:5px}
    .tg-sa-scr-signal-tag{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700;color:#fff;line-height:1.3}
    .tg-sa-scr-signal-sm{display:inline-block;padding:2px 7px;border-radius:8px;font-size:10px;font-weight:600;color:#fff;line-height:1.2}
    .tg-sa-scr-signals-cell{text-align:left!important;white-space:normal!important}
    .tg-sa-scr-badge{display:inline-block;min-width:36px;text-align:center;padding:4px 10px;border-radius:8px;font-size:13px;font-weight:800;color:#fff}
    .tg-sa-scr-badge-high{background:linear-gradient(135deg,#22c55e,#16a34a)}
    .tg-sa-scr-badge-low{background:linear-gradient(135deg,#f97316,#dc2626)}
    .tg-sa-scr-badge-mid{background:linear-gradient(135deg,#facc15,#eab308);color:#422006}
    .tg-sa-scr-market-sm{display:inline-block;padding:2px 6px;border-radius:4px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b}
    .tg-sa-sortable{cursor:pointer;user-select:none;position:relative}
    .tg-sa-sortable:hover{background:#eef2ff}
    .tg-sa-sort-active{background:#eef2ff;color:#4f46e5!important}
    .tg-sa-scr-section-bull .tg-sa-card-title{background:linear-gradient(90deg,#f0fdf4,#fff);color:#166534}
    .tg-sa-scr-section-bear .tg-sa-card-title{background:linear-gradient(90deg,#fff7ed,#fff);color:#9a3412}

    /* ── Box Range + Volume Section ── */
    .tg-sa-scr-section-box .tg-sa-card-title{background:linear-gradient(90deg,#f5f0ff,#fff);color:#6b21a8;font-size:18px}
    .tg-sa-box-subtitle{padding:0 24px 16px;font-size:13px;color:#7c3aed;line-height:1.5;margin-top:-4px}
    .tg-sa-box-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px;padding:0 24px 20px}
    .tg-sa-box-card{position:relative;padding:20px 18px 16px;border-radius:14px;background:linear-gradient(135deg,#f5f0ff,#ede7ff);border:1px solid #d8b4fe;border-left:4px solid #8e44ad;transition:transform .2s,box-shadow .2s}
    .tg-sa-box-card:hover{transform:translateY(-3px);box-shadow:0 6px 24px rgba(142,68,173,.15)}
    .tg-sa-box-card-rank{position:absolute;top:10px;right:14px;width:28px;height:28px;border-radius:50%;background:rgba(142,68,173,.12);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:#7c3aed}
    .tg-sa-box-card-header{display:flex;align-items:center;gap:8px;margin-bottom:6px}
    .tg-sa-box-card-name{font-size:15px;font-weight:800;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:180px}
    .tg-sa-box-market-badge{display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;background:rgba(142,68,173,.12);color:#7c3aed}
    .tg-sa-box-card-price{font-size:18px;font-weight:800;margin-bottom:4px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .tg-sa-box-card-daily{font-size:13px;font-weight:600}
    .tg-sa-box-badge-box{display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;background:rgba(34,197,94,.12);color:#16a34a}
    .tg-sa-box-card-compare{font-size:13px;color:#64748b;margin-bottom:4px;line-height:1.5}
    .tg-sa-box-card-compare strong{color:#1e293b}
    .tg-sa-box-card-vol{font-size:13px;color:#64748b;margin-bottom:10px;line-height:1.5}
    .tg-sa-box-card-vol strong{color:#8e44ad}
    .tg-sa-box-vol-detail{font-size:11px;color:#94a3b8;margin-left:4px}
    .tg-sa-box-tags{display:flex;flex-wrap:wrap;gap:5px}
    .tg-sa-box-tag{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700;color:#fff;line-height:1.3}
    .tg-sa-box-tag-box{background:#22c55e}
    .tg-sa-box-vol-explode{background:#dc2626}
    .tg-sa-box-vol-surge{background:#f97316}
    .tg-sa-box-vol-up{background:#3b82f6}
    .tg-sa-box-tag-supply{background:#8b5cf6}
    .tg-sa-box-tag-breakout{background:#ec4899}
    .tg-sa-box-footer{padding:16px 24px;border-top:1px solid #e9d5ff}
    .tg-sa-box-footer-tip{font-size:13px;color:#7c3aed;line-height:1.6;margin-bottom:4px}
    .tg-sa-box-footer-warn{font-size:12px;color:#94a3b8;line-height:1.5}

    /* Mobile */
    @media(max-width:640px){
        .tg-sa-hero{padding:36px 20px 32px;border-radius:16px}
        .tg-sa-hero h2{font-size:22px}
        .tg-sa-hero p{font-size:13px}
        .tg-sa-search-box{flex-direction:column}
        .tg-sa-search-box button{padding:12px}
        .tg-sa-tabs{gap:6px}
        .tg-sa-tab{padding:8px 16px;font-size:13px}
        .tg-sa-info-card .tg-sa-info-header{flex-direction:column;align-items:flex-start}
        .tg-sa-price-block{text-align:left}
        .tg-sa-cur-price{font-size:24px}
        .tg-sa-info-grid{grid-template-columns:repeat(2,1fr)}
        .tg-sa-info-item:nth-child(3n){border-right:1px solid #f1f5f9}
        .tg-sa-info-item:nth-child(2n){border-right:none}
        .tg-sa-ma-grid{grid-template-columns:1fr}
        .tg-sa-ma-item{border-right:none!important;border-bottom:1px solid #f1f5f9}
        .tg-sa-ma-item:last-child{border-bottom:none}
        .tg-sa-vol-grid{grid-template-columns:1fr}
        .tg-sa-bb-grid{grid-template-columns:1fr}
        .tg-sa-stock-grid{grid-template-columns:repeat(2,1fr);padding:12px}
        .tg-sa-stock-card{padding:12px}
        .tg-sa-links-grid{grid-template-columns:1fr}
        .tg-sa-candle-yaxis{width:56px}
        .tg-sa-candle-xaxis{margin-left:56px}
        .tg-sa-scr-cards{grid-template-columns:repeat(2,1fr);padding:12px;gap:10px}
        .tg-sa-scr-card{padding:14px 12px 12px}
        .tg-sa-scr-card-name{font-size:13px;max-width:100px}
        .tg-sa-scr-card-price{font-size:16px}
        .tg-sa-scr-table{font-size:12px}
        .tg-sa-scr-table th,.tg-sa-scr-table td{padding:8px 6px}
        .tg-sa-box-cards{grid-template-columns:1fr;padding:0 12px 12px;gap:10px}
        .tg-sa-box-card{padding:14px 12px 12px}
        .tg-sa-box-card-name{font-size:13px;max-width:140px}
        .tg-sa-box-card-price{font-size:16px}
        .tg-sa-box-subtitle{padding:0 12px 12px;font-size:12px}
        .tg-sa-box-footer{padding:12px}
    }

    /* Dark mode */
    body.dark-mode .tg-sa-disclaimer{background:linear-gradient(135deg,#422006,#78350f);border-color:#92400e;color:#fde68a}
    body.dark-mode .tg-sa-card{background:#1f2937;border-color:#374151;box-shadow:0 2px 12px rgba(0,0,0,.2)}
    body.dark-mode .tg-sa-card-title{color:#e4e4e7;border-bottom-color:#374151}
    body.dark-mode .tg-sa-stock-name,body.dark-mode .tg-sa-td-name,body.dark-mode .tg-sa-td-price{color:#e4e4e7}
    body.dark-mode .tg-sa-stock-code{color:#71717a}
    body.dark-mode .tg-sa-info-item{border-color:#374151}
    body.dark-mode .tg-sa-info-item span{color:#71717a}
    body.dark-mode .tg-sa-info-item strong{color:#e4e4e7}
    body.dark-mode .tg-sa-info-card .tg-sa-info-header{border-bottom-color:#374151}
    body.dark-mode .tg-sa-ma-item{border-color:#374151!important}
    body.dark-mode .tg-sa-ma-label{color:#71717a}
    body.dark-mode .tg-sa-ma-val{color:#e4e4e7}
    body.dark-mode .tg-sa-signal-bull{background:#451a1a}
    body.dark-mode .tg-sa-signal-bear{background:#172554}
    body.dark-mode .tg-sa-signal-neutral{background:#111827}
    body.dark-mode .tg-sa-signal-desc{color:#9ca3af}
    body.dark-mode .tg-sa-rsi-marker{background:#e4e4e7}
    body.dark-mode .tg-sa-rsi-labels span{color:#71717a}
    body.dark-mode .tg-sa-vol-item span{color:#71717a}
    body.dark-mode .tg-sa-vol-item strong{color:#e4e4e7}
    body.dark-mode .tg-sa-vol-bar-bg{background:#374151}
    body.dark-mode .tg-sa-vol-alert{background:#451a1a;border-color:#7f1d1d;color:#fca5a5}
    body.dark-mode .tg-sa-bb-item strong{color:#e4e4e7}
    body.dark-mode .tg-sa-bb-upper{background:#451a1a}
    body.dark-mode .tg-sa-bb-upper strong{color:#fca5a5}
    body.dark-mode .tg-sa-bb-middle{background:#111827}
    body.dark-mode .tg-sa-bb-lower{background:#172554}
    body.dark-mode .tg-sa-bb-lower strong{color:#93c5fd}
    body.dark-mode .tg-sa-bb-bar-bg{background:linear-gradient(90deg,#1e3a5f,#374151,#7f1d1d)}
    body.dark-mode .tg-sa-bb-bar-marker{background:#e4e4e7}
    body.dark-mode .tg-sa-bb-bar-labels span{color:#71717a}
    body.dark-mode .tg-sa-bb-width{color:#9ca3af}
    body.dark-mode .tg-sa-table thead{background:#111827}
    body.dark-mode .tg-sa-table th{color:#9ca3af;border-bottom-color:#374151}
    body.dark-mode .tg-sa-table td{border-bottom-color:#374151}
    body.dark-mode .tg-sa-table tbody tr:hover{background:#111827}
    body.dark-mode .tg-sa-row-up{background:rgba(211,47,47,.08)}
    body.dark-mode .tg-sa-row-down{background:rgba(21,101,192,.08)}
    body.dark-mode .tg-sa-stock-card{border-color:#374151}
    body.dark-mode .tg-sa-stock-up{background:#451a1a;border-color:#7f1d1d}
    body.dark-mode .tg-sa-stock-down{background:#172554;border-color:#1e3a5f}
    body.dark-mode .tg-sa-sc-name{color:#e4e4e7}
    body.dark-mode .tg-sa-sc-price{color:#e4e4e7}
    body.dark-mode .tg-sa-sc-vol{color:#71717a}
    body.dark-mode .tg-sa-market-date{color:#9ca3af}
    body.dark-mode .tg-sa-link-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-sa-link-card:hover{border-color:#4f46e5;box-shadow:0 4px 20px rgba(0,0,0,.3)}
    body.dark-mode .tg-sa-link-name{color:#e4e4e7}
    body.dark-mode .tg-sa-link-desc{color:#71717a}
    body.dark-mode .tg-sa-link-arrow{color:#4f46e5}
    body.dark-mode .tg-sa-links-title{color:#e4e4e7}
    body.dark-mode .tg-sa-loading-text{color:#71717a}
    body.dark-mode .tg-sa-message-text{color:#71717a}
    body.dark-mode .tg-sa-empty{color:#71717a}
    body.dark-mode .tg-sa-empty-indicator{color:#71717a}
    body.dark-mode .tg-sa-grid-line{background:#374151}
    body.dark-mode .tg-sa-candle-yaxis span{color:#71717a}
    body.dark-mode .tg-sa-candle-xaxis span{color:#71717a}
    body.dark-mode .tg-sa-wick-top,body.dark-mode .tg-sa-wick-bot{background:#6b7280}
    body.dark-mode .tg-sa-vol-bar-label{color:#71717a}
    body.dark-mode .tg-sa-bb-item span{color:#71717a}
    /* Dark mode: Screening */
    body.dark-mode .tg-sa-scr-card-bull{background:linear-gradient(135deg,#052e16,#14532d);border-color:#166534}
    body.dark-mode .tg-sa-scr-card-bear{background:linear-gradient(135deg,#431407,#7c2d12);border-color:#9a3412}
    body.dark-mode .tg-sa-scr-card-name{color:#e4e4e7}
    body.dark-mode .tg-sa-scr-card-rank{color:#9ca3af}
    body.dark-mode .tg-sa-scr-card-bull .tg-sa-scr-card-rank{background:rgba(34,197,94,.2);color:#4ade80}
    body.dark-mode .tg-sa-scr-card-bear .tg-sa-scr-card-rank{background:rgba(249,115,22,.2);color:#fb923c}
    body.dark-mode .tg-sa-scr-market-badge{background:rgba(99,102,241,.2);color:#a5b4fc}
    body.dark-mode .tg-sa-scr-market-badge-bear{background:rgba(249,115,22,.2);color:#fdba74}
    body.dark-mode .tg-sa-scr-score-bar{background:#374151}
    body.dark-mode .tg-sa-scr-market-sm{background:#374151;color:#9ca3af}
    body.dark-mode .tg-sa-sortable:hover{background:#1e293b}
    body.dark-mode .tg-sa-sort-active{background:#1e293b;color:#a5b4fc!important}
    body.dark-mode .tg-sa-scr-section-bull .tg-sa-card-title{background:linear-gradient(90deg,#052e16,#1f2937);color:#4ade80}
    body.dark-mode .tg-sa-scr-section-bear .tg-sa-card-title{background:linear-gradient(90deg,#431407,#1f2937);color:#fb923c}
    body.dark-mode .tg-sa-scr-badge-mid{color:#fef3c7}

    /* Dark mode: Box Range Section */
    body.dark-mode .tg-sa-scr-section-box .tg-sa-card-title{background:linear-gradient(90deg,#2d1b4e,#1f2937);color:#c084fc}
    body.dark-mode .tg-sa-box-subtitle{color:#a78bfa}
    body.dark-mode .tg-sa-box-card{background:linear-gradient(135deg,#2d1b4e,#1e1338);border-color:#6b21a8;border-left-color:#8e44ad}
    body.dark-mode .tg-sa-box-card:hover{box-shadow:0 6px 24px rgba(142,68,173,.3)}
    body.dark-mode .tg-sa-box-card-rank{background:rgba(142,68,173,.25);color:#c084fc}
    body.dark-mode .tg-sa-box-card-name{color:#e4e4e7}
    body.dark-mode .tg-sa-box-market-badge{background:rgba(142,68,173,.25);color:#c084fc}
    body.dark-mode .tg-sa-box-badge-box{background:rgba(34,197,94,.2);color:#4ade80}
    body.dark-mode .tg-sa-box-card-compare{color:#9ca3af}
    body.dark-mode .tg-sa-box-card-compare strong{color:#e4e4e7}
    body.dark-mode .tg-sa-box-card-vol{color:#9ca3af}
    body.dark-mode .tg-sa-box-card-vol strong{color:#c084fc}
    body.dark-mode .tg-sa-box-vol-detail{color:#71717a}
    body.dark-mode .tg-sa-box-footer{border-top-color:#4c1d95}
    body.dark-mode .tg-sa-box-footer-tip{color:#a78bfa}
    body.dark-mode .tg-sa-box-footer-warn{color:#71717a}

    /* ── Chart Modal ── */
    .tg-sa-chart-backdrop{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:10000}
    .tg-sa-chart-dialog{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;border-radius:16px;width:95%;max-width:1000px;max-height:90vh;overflow-y:auto;z-index:10001;box-shadow:0 20px 60px rgba(0,0,0,0.3)}
    .tg-sa-chart-header{display:flex;justify-content:space-between;align-items:center;padding:16px 24px;border-bottom:1px solid #eee}
    .tg-sa-chart-header h3{margin:0;font-size:18px}
    .tg-sa-chart-close{background:none;border:none;font-size:24px;cursor:pointer;color:#999;padding:4px 8px}
    .tg-sa-chart-close:hover{color:#333}
    #tg-sa-chart-body{padding:20px 24px}
    .tg-sa-chart-loading{text-align:center;padding:40px 20px;color:#888;font-size:15px}

    /* Candle chart in modal */
    .tg-sa-mchart{display:flex;align-items:flex-end;gap:3px;height:250px;position:relative;border-bottom:1px solid #ddd;padding-bottom:4px;overflow-x:auto}
    .tg-sa-mcandle{display:flex;flex-direction:column;align-items:center;flex:0 0 16px;position:relative;height:100%;justify-content:flex-start}
    .tg-sa-mwick{width:1px;background:#888}
    .tg-sa-mbody{width:10px;min-height:1px;border-radius:1px}
    .tg-sa-mcandle.up .tg-sa-mbody{background:#d32f2f}
    .tg-sa-mcandle.down .tg-sa-mbody{background:#1565c0}
    .tg-sa-mcandle.up .tg-sa-mwick{background:#d32f2f}
    .tg-sa-mcandle.down .tg-sa-mwick{background:#1565c0}

    /* Volume bars */
    .tg-sa-mvol-wrap{display:flex;gap:3px;height:60px;align-items:flex-end;margin-top:8px;border-bottom:1px solid #ddd;padding-bottom:4px}
    .tg-sa-mvol{flex:0 0 16px;border-radius:2px 2px 0 0}
    .tg-sa-mvol.up{background:rgba(211,47,47,0.4)}
    .tg-sa-mvol.down{background:rgba(21,101,192,0.4)}

    /* Date labels */
    .tg-sa-mdate-row{display:flex;gap:3px;margin-top:4px}
    .tg-sa-mdate{flex:0 0 16px;font-size:9px;color:#999;text-align:center;writing-mode:vertical-lr;height:40px}

    /* Summary grid */
    .tg-sa-msummary{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px}
    .tg-sa-msum-item{background:#f8f9fa;padding:12px;border-radius:8px}
    .tg-sa-msum-label{font-size:12px;color:#888;margin-bottom:4px}
    .tg-sa-msum-value{font-size:16px;font-weight:700}

    /* MA info */
    .tg-sa-mma{display:flex;gap:16px;margin-top:12px;flex-wrap:wrap}
    .tg-sa-mma-item{padding:8px 16px;border-radius:8px;background:#f0f4ff;font-size:13px}

    /* Button on card */
    .tg-sa-box-chart-btn{background:#8e44ad;color:#fff;border:none;padding:6px 14px;border-radius:20px;font-size:12px;cursor:pointer;font-weight:600;margin-top:8px;transition:all 0.2s}
    .tg-sa-box-chart-btn:hover{background:#7d3c98;transform:translateY(-1px)}

    /* Dark mode - Chart Modal */
    body.dark-mode .tg-sa-chart-dialog{background:#1a1a2e;color:#e4e4e7}
    body.dark-mode .tg-sa-chart-header{border-bottom-color:#333}
    body.dark-mode .tg-sa-chart-close{color:#888}
    body.dark-mode .tg-sa-chart-close:hover{color:#ccc}
    body.dark-mode .tg-sa-msum-item{background:#16213e}
    body.dark-mode .tg-sa-mma-item{background:#16213e}
    body.dark-mode .tg-sa-mdate{color:#666}
    body.dark-mode #tg-sa-chart-body{color:#e4e4e7}
    body.dark-mode .tg-sa-mchart{border-bottom-color:#333}
    body.dark-mode .tg-sa-mvol-wrap{border-bottom-color:#333}

    /* Mobile - Chart Modal */
    @media (max-width:640px){
        .tg-sa-chart-dialog{width:95%;max-height:90vh}
        .tg-sa-msummary{grid-template-columns:1fr}
        .tg-sa-mcandle,.tg-sa-mvol,.tg-sa-mdate{flex:0 0 12px}
        .tg-sa-mbody{width:8px}
    }

    /* ── Watchlist (관심종목) ── */
    .tg-sa-wl-title-bar{display:flex;justify-content:space-between;align-items:center}
    .tg-sa-wl-clear-btn{background:#fee2e2;color:#dc2626;border:1px solid #fecaca;border-radius:8px;padding:6px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s}
    .tg-sa-wl-clear-btn:hover{background:#fecaca}
    .tg-sa-wl-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;padding:20px 24px}
    .tg-sa-wl-empty{grid-column:1/-1;text-align:center;padding:48px 20px;color:#94a3b8;font-size:15px}
    .tg-sa-wl-card{position:relative;padding:20px 18px 16px;border-radius:14px;border:1px solid #e2e8f0;background:#fff;transition:transform .2s,box-shadow .2s}
    .tg-sa-wl-card:hover{transform:translateY(-2px);box-shadow:0 6px 24px rgba(0,0,0,.1)}
    .tg-sa-wl-card-header{display:flex;align-items:center;gap:8px;margin-bottom:10px}
    .tg-sa-wl-card-name{font-size:16px;font-weight:800;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .tg-sa-wl-card-code{font-size:12px;color:#94a3b8;font-weight:500}
    .tg-sa-wl-card-date{font-size:11px;color:#c0c5cc;margin-bottom:12px}
    .tg-sa-wl-card-actions{display:flex;gap:8px;flex-wrap:wrap}
    .tg-sa-wl-btn{padding:7px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;border:none;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
    .tg-sa-wl-btn-chart{background:#eef2ff;color:#4f46e5}.tg-sa-wl-btn-chart:hover{background:#e0e7ff}
    .tg-sa-wl-btn-naver{background:#f0fdf4;color:#16a34a}.tg-sa-wl-btn-naver:hover{background:#dcfce7}
    .tg-sa-wl-btn-del{background:#fef2f2;color:#dc2626}.tg-sa-wl-btn-del:hover{background:#fee2e2}

    /* Star toggle button */
    .tg-sa-star-btn{display:inline-block;cursor:pointer;font-size:18px;line-height:1;vertical-align:middle;margin-left:4px;transition:transform .15s;user-select:none}
    .tg-sa-star-btn:hover{transform:scale(1.2)}
    .tg-sa-star-btn.active{color:#f59e0b}

    /* Dark mode: Watchlist */
    body.dark-mode .tg-sa-wl-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-sa-wl-card:hover{box-shadow:0 6px 24px rgba(0,0,0,.3)}
    body.dark-mode .tg-sa-wl-card-name{color:#e4e4e7}
    body.dark-mode .tg-sa-wl-card-code{color:#71717a}
    body.dark-mode .tg-sa-wl-card-date{color:#52525b}
    body.dark-mode .tg-sa-wl-empty{color:#71717a}
    body.dark-mode .tg-sa-wl-clear-btn{background:#451a1a;border-color:#7f1d1d;color:#fca5a5}
    body.dark-mode .tg-sa-wl-btn-chart{background:#1e293b;color:#a5b4fc}
    body.dark-mode .tg-sa-wl-btn-naver{background:#052e16;color:#4ade80}
    body.dark-mode .tg-sa-wl-btn-del{background:#451a1a;color:#fca5a5}

    @media(max-width:640px){
        .tg-sa-wl-grid{grid-template-columns:1fr;padding:12px}
        .tg-sa-wl-card{padding:14px 12px 12px}
    }

    /* ── MACD ── */
    .tg-sa-macd-wrap{padding:24px}
    .tg-sa-macd-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:20px}
    .tg-sa-macd-item{text-align:center;padding:16px;border-radius:12px;background:#f9fafb}
    .tg-sa-macd-item span{display:block;font-size:12px;color:#94a3b8;margin-bottom:4px}
    .tg-sa-macd-item strong{font-size:20px;font-weight:800}
    .tg-sa-macd-bar-wrap{margin-bottom:16px}
    .tg-sa-macd-bar-bg{height:20px;background:#f1f5f9;border-radius:10px;position:relative;overflow:visible}
    .tg-sa-macd-bar-zero{position:absolute;left:50%;top:0;bottom:0;width:2px;background:#94a3b8;transform:translateX(-50%)}
    .tg-sa-macd-bar-macd{position:absolute;height:100%;border-radius:4px}
    .tg-sa-macd-marker{position:absolute;top:-4px;width:6px;height:28px;border-radius:3px;transform:translateX(-50%);box-shadow:0 0 6px rgba(0,0,0,.2)}
    .tg-sa-macd-marker-macd{background:#3b82f6}
    .tg-sa-macd-marker-signal{background:#f97316}
    .tg-sa-macd-bar-labels{display:flex;justify-content:space-between;margin-top:8px;font-size:11px;color:#94a3b8}

    /* ── Stochastic ── */
    .tg-sa-stoch-wrap{padding:24px}
    .tg-sa-stoch-values{display:flex;justify-content:center;gap:40px;margin-bottom:20px}
    .tg-sa-stoch-val{text-align:center}
    .tg-sa-stoch-label{display:block;font-size:13px;color:#94a3b8;margin-bottom:4px;font-weight:600}
    .tg-sa-stoch-num{font-size:36px;font-weight:800;display:block}
    .tg-sa-stoch-bar{margin-bottom:16px}
    .tg-sa-stoch-bar-bg{display:flex;height:24px;border-radius:12px;overflow:visible;position:relative}
    .tg-sa-stoch-zone-over{background:linear-gradient(90deg,#e0e7ff,#c7d2fe);height:100%}
    .tg-sa-stoch-zone-mid{background:#f3f4f6;height:100%}
    .tg-sa-stoch-marker-k{position:absolute;top:-4px;width:6px;height:32px;background:#3b82f6;border-radius:3px;transform:translateX(-50%);box-shadow:0 0 6px rgba(59,130,246,.4);z-index:2}
    .tg-sa-stoch-marker-d{position:absolute;top:-4px;width:6px;height:32px;background:#ef4444;border-radius:3px;transform:translateX(-50%);box-shadow:0 0 6px rgba(239,68,68,.4);z-index:1}
    .tg-sa-stoch-bar-labels{display:flex;justify-content:space-between;margin-top:6px;font-size:11px;color:#94a3b8}
    .tg-sa-stoch-zone-text{text-align:center;font-size:15px;font-weight:700;margin-bottom:12px}

    /* Dark mode: MACD */
    body.dark-mode .tg-sa-macd-item{background:#111827}
    body.dark-mode .tg-sa-macd-item span{color:#71717a}
    body.dark-mode .tg-sa-macd-bar-bg{background:#374151}
    body.dark-mode .tg-sa-macd-bar-zero{background:#6b7280}

    /* Dark mode: Stochastic */
    body.dark-mode .tg-sa-stoch-label{color:#71717a}
    body.dark-mode .tg-sa-stoch-zone-over{background:linear-gradient(90deg,#1e293b,#334155)}
    body.dark-mode .tg-sa-stoch-zone-mid{background:#1f2937}

    /* MACD/Stochastic mobile */
    @media(max-width:640px){
        .tg-sa-macd-grid{grid-template-columns:1fr}
        .tg-sa-stoch-values{gap:24px}
        .tg-sa-stoch-num{font-size:28px}
    }
    </style>

    <div class="tg-sa-wrap">
        <!-- Disclaimer -->
        <div class="tg-sa-disclaimer">
            <span class="tg-sa-disclaimer-icon">⚠️</span>
            <div>본 정보는 투자 참고용이며, 투자 판단은 본인의 책임입니다. 본 사이트는 투자자문업을 영위하지 않습니다.</div>
        </div>

        <!-- Hero -->
        <div class="tg-sa-hero">
            <span class="tg-sa-hero-icon">📊</span>
            <h2>주식 기술적 분석 대시보드</h2>
            <p>캔들스틱 차트, 이동평균선, RSI, 볼린저 밴드 등 기술적 지표 분석</p>

            <!-- Tabs -->
            <div class="tg-sa-tabs">
                <button class="tg-sa-tab active" data-tab="analysis" onclick="tgSaTab('analysis')">📈 기술적 분석</button>
                <button class="tg-sa-tab" data-tab="market" onclick="tgSaTab('market')">🌐 시장 동향</button>
                <button class="tg-sa-tab" data-tab="news" onclick="tgSaTab('news')">📰 공시/뉴스</button>
                <button class="tg-sa-tab" data-tab="screening" onclick="tgSaTab('screening')">📊 스크리닝</button>
                <button class="tg-sa-tab" data-tab="watchlist" onclick="tgSaTab('watchlist')">⭐ 관심종목</button>
            </div>

            <?php if ( ! $has_key ) : ?>
                <div style="background:rgba(255,255,255,.1);border-radius:12px;padding:16px;color:rgba(255,255,255,.9);font-size:14px;">
                    API 키가 설정되지 않았습니다.
                </div>
            <?php else : ?>
                <!-- Search (Tab 1 only) -->
                <div id="tg-sa-search-area">
                    <div class="tg-sa-search-box">
                        <input type="text" id="tg-sa-input" placeholder="종목명을 입력하세요 (예: 삼성전자)" maxlength="50" autocomplete="off">
                        <button type="button" id="tg-sa-btn" onclick="tgSaSearch()">분석</button>
                    </div>
                    <div class="tg-sa-tags">
                        <a class="tg-sa-tag" onclick="tgSaQuick('삼성전자')">삼성전자</a>
                        <a class="tg-sa-tag" onclick="tgSaQuick('SK하이닉스')">SK하이닉스</a>
                        <a class="tg-sa-tag" onclick="tgSaQuick('네이버')">네이버</a>
                        <a class="tg-sa-tag" onclick="tgSaQuick('카카오')">카카오</a>
                        <a class="tg-sa-tag" onclick="tgSaQuick('현대차')">현대차</a>
                        <a class="tg-sa-tag" onclick="tgSaQuick('LG에너지솔루션')">LG에너지솔루션</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab 1: Analysis -->
        <div class="tg-sa-tab-content active" id="tg-sa-tab-analysis">
            <div class="tg-sa-loading" id="tg-sa-loading">
                <div class="tg-sa-spinner"></div>
                <div class="tg-sa-loading-text">60일 기술적 분석 데이터를 계산하고 있습니다...</div>
            </div>
            <div class="tg-sa-message" id="tg-sa-message">
                <span class="tg-sa-message-icon" id="tg-sa-msg-icon">🔍</span>
                <div class="tg-sa-message-text" id="tg-sa-msg-text"></div>
            </div>
            <div id="tg-sa-results"></div>
            <div id="tg-sa-ai-wrap" style="display:none;margin-top:20px;">
                <button id="tg-sa-ai-btn" style="width:100%;padding:16px;background:linear-gradient(135deg,#8e44ad,#3498db);color:#fff;border:none;border-radius:10px;font-size:16px;font-weight:700;cursor:pointer;transition:all 0.2s;">🤖 AI 기술적 분석 요청</button>
                <div id="tg-sa-ai-result" style="display:none;margin-top:16px;background:#f8f9ff;border:1px solid #d5d8dc;border-radius:10px;padding:20px;line-height:1.8;font-size:14px;color:#333;"></div>
            </div>
        </div>

        <!-- Tab 2: Market Overview -->
        <div class="tg-sa-tab-content" id="tg-sa-tab-market">
            <div class="tg-sa-loading" id="tg-sa-market-loading">
                <div class="tg-sa-spinner"></div>
                <div class="tg-sa-loading-text">시장 동향을 불러오고 있습니다...</div>
            </div>
            <div class="tg-sa-message" id="tg-sa-market-message">
                <span class="tg-sa-message-icon" id="tg-sa-market-msg-icon">📊</span>
                <div class="tg-sa-message-text" id="tg-sa-market-msg-text"></div>
            </div>
            <div id="tg-sa-market-results"></div>
        </div>

        <!-- Tab 3: News & Disclosure Links -->
        <div class="tg-sa-tab-content" id="tg-sa-tab-news">
            <?php echo nalkkul_sa_render_news_tab(); ?>
        </div>

        <!-- Tab 4: Stock Screening -->
        <div class="tg-sa-tab-content" id="tg-sa-tab-screening">
            <div class="tg-sa-loading" id="tg-sa-screening-loading">
                <div class="tg-sa-spinner"></div>
                <div class="tg-sa-loading-text">종목 스크리닝 데이터를 분석하고 있습니다...</div>
            </div>
            <div class="tg-sa-message" id="tg-sa-screening-message">
                <span class="tg-sa-message-icon" id="tg-sa-screening-msg-icon">📊</span>
                <div class="tg-sa-message-text" id="tg-sa-screening-msg-text"></div>
            </div>
            <div id="tg-sa-screening-results"></div>
        </div>

        <!-- Tab 5: Watchlist (관심종목) -->
        <div class="tg-sa-tab-content" id="tg-sa-tab-watchlist">
            <div class="tg-sa-card">
                <div class="tg-sa-card-title tg-sa-wl-title-bar">
                    <span>⭐ 관심종목 (<span id="tg-sa-wl-count">0</span>/20)</span>
                    <button type="button" class="tg-sa-wl-clear-btn" id="tg-sa-wl-clear" style="display:none;">전체 삭제</button>
                </div>
                <div id="tg-sa-wl-list" class="tg-sa-wl-grid">
                    <div class="tg-sa-wl-empty" id="tg-sa-wl-empty">
                        <span style="font-size:48px;display:block;margin-bottom:12px;">☆</span>
                        <div>관심종목이 없습니다.</div>
                        <div style="font-size:13px;color:#94a3b8;margin-top:6px;">검색 결과나 스크리닝 결과에서 ☆ 버튼을 눌러 추가하세요.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Modal -->
    <div id="tg-sa-chart-modal" style="display:none;">
        <div class="tg-sa-chart-backdrop"></div>
        <div class="tg-sa-chart-dialog">
            <div class="tg-sa-chart-header">
                <h3 id="tg-sa-chart-title">종목명</h3>
                <button class="tg-sa-chart-close">&times;</button>
            </div>
            <div id="tg-sa-chart-body">
                <div class="tg-sa-chart-loading">차트 데이터 로딩 중...</div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
        var nonce   = <?php echo wp_json_encode( $nonce ); ?>;
        var isSearching = false;
        var marketLoaded = false;
        var screeningLoaded = false;

        /* Tab switching */
        window.tgSaTab = function(tab) {
            document.querySelectorAll('.tg-sa-tab').forEach(function(t){ t.classList.remove('active'); });
            document.querySelectorAll('.tg-sa-tab-content').forEach(function(c){ c.classList.remove('active'); });
            document.querySelector('.tg-sa-tab[data-tab="'+tab+'"]').classList.add('active');
            document.getElementById('tg-sa-tab-'+tab).classList.add('active');

            var searchArea = document.getElementById('tg-sa-search-area');
            if (searchArea) {
                searchArea.style.display = tab === 'analysis' ? '' : 'none';
            }

            if (tab === 'market' && !marketLoaded) {
                loadMarket();
            }
            if (tab === 'screening' && !screeningLoaded) {
                loadScreening();
            }
        };

        /* Search */
        var input = document.getElementById('tg-sa-input');
        if (input) {
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') { e.preventDefault(); tgSaSearch(); }
            });
        }

        /* 이전 검색 결과 복원 (localStorage) */
        try {
            var last = JSON.parse(localStorage.getItem('tg_sa_last'));
            if (last && last.html && last.name) {
                // 30분(1800초) 이내 데이터만 복원
                if (Date.now() - last.time < 1800000) {
                    if (input) input.value = last.name;
                    document.getElementById('tg-sa-results').innerHTML = last.html;
                    window._saStockName = last.stock_name || '';
                    window._saStockCode = last.stock_code || '';
                    window._saIndicators = last.indicators || {};
                    document.getElementById('tg-sa-ai-wrap').style.display = 'block';

                    // Restore Lightweight Charts from cache
                    var cachedName = last.stock_name || last.name || '';
                    if (cachedName) {
                        var fd_restore = new FormData();
                        fd_restore.append('action', 'nalkkul_sa_chart_data');
                        fd_restore.append('nonce', nonce);
                        fd_restore.append('code', cachedName);
                        fetch(ajaxUrl, {method:'POST', body:fd_restore, credentials:'same-origin'})
                            .then(function(r){ return r.json(); })
                            .then(function(res){
                                if (res.success) { renderLWChart(res.data, 'tab1'); }
                            });
                    }
                }
            }
        } catch(e) {}

        window.tgSaQuick = function(name) {
            var inp = document.getElementById('tg-sa-input');
            if (inp) { inp.value = name; }
            tgSaSearch();
        };

        window.tgSaSearch = function() {
            var inp = document.getElementById('tg-sa-input');
            if (!inp) return;
            var val = inp.value.trim();
            if (val.length < 2) {
                showMsg('analysis', '✏️', '종목명을 2글자 이상 입력해주세요.');
                return;
            }
            if (isSearching) return;
            isSearching = true;

            var btn = document.getElementById('tg-sa-btn');
            if (btn) btn.disabled = true;

            showLoading('analysis', true);
            hideMsg('analysis');
            document.getElementById('tg-sa-results').innerHTML = '';

            var fd = new FormData();
            fd.append('action', 'nalkkul_sa_search');
            fd.append('nonce', nonce);
            fd.append('itms_nm', val);

            fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    showLoading('analysis', false);
                    if (res.success && res.data.html) {
                        document.getElementById('tg-sa-results').innerHTML = res.data.html;
                        window._saStockName = res.data.stock_name || '';
                        window._saStockCode = res.data.stock_code || '';
                        window._saIndicators = res.data.indicators || {};
                        document.getElementById('tg-sa-ai-wrap').style.display = 'block';
                        document.getElementById('tg-sa-ai-result').style.display = 'none';
                        document.getElementById('tg-sa-ai-btn').click();

                        // Embed Lightweight Charts in Tab 1
                        var stockNameForChart = res.data.stock_name || val;
                        if (stockNameForChart) {
                            var fd_tab1 = new FormData();
                            fd_tab1.append('action', 'nalkkul_sa_chart_data');
                            fd_tab1.append('nonce', nonce);
                            fd_tab1.append('code', stockNameForChart);
                            fetch(ajaxUrl, {method:'POST', body:fd_tab1, credentials:'same-origin'})
                                .then(function(r){ return r.json(); })
                                .then(function(chartRes){
                                    if (chartRes.success) { renderLWChart(chartRes.data, 'tab1'); }
                                });
                        }

                        // localStorage에 저장 (페이지 이동 후에도 유지)
                        try {
                            localStorage.setItem('tg_sa_last', JSON.stringify({
                                name: val,
                                stock_name: res.data.stock_name,
                                stock_code: res.data.stock_code,
                                html: res.data.html,
                                indicators: res.data.indicators,
                                time: Date.now()
                            }));
                        } catch(e) {}
                    } else {
                        showMsg('analysis', '😔', res.data && res.data.message ? res.data.message : '검색 결과가 없습니다.');
                        document.getElementById('tg-sa-ai-wrap').style.display = 'none';
                    }
                })
                .catch(function(err){
                    showLoading('analysis', false);
                    showMsg('analysis', '❌', '요청 중 오류가 발생했습니다.');
                })
                .finally(function(){
                    isSearching = false;
                    if (btn) btn.disabled = false;
                });
        };

        /* AI 분석 요청 */
        document.getElementById('tg-sa-ai-btn').addEventListener('click', function(){
            var aiBtn = this;
            var aiResult = document.getElementById('tg-sa-ai-result');
            if (!window._saStockName || !window._saIndicators) return;

            aiBtn.disabled = true;
            aiBtn.textContent = '🤖 AI 분석 중... (10~30초 소요)';
            aiResult.style.display = 'block';
            aiResult.innerHTML = '<div style="text-align:center;color:#888;padding:20px;">⏳ AI가 기술적 지표를 분석하고 있습니다...</div>';

            var startTime = Date.now();
            var fd = new FormData();
            fd.append('action', 'nalkkul_sa_ai');
            fd.append('nonce', nonce);
            fd.append('stock_name', window._saStockName);
            fd.append('indicators', JSON.stringify(window._saIndicators));

            fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    var elapsed = ((Date.now() - startTime) / 1000).toFixed(1);
                    if (res.success && res.data.analysis) {
                        var text = res.data.analysis.replace(/\n/g, '<br>');
                        aiResult.innerHTML = '<div style="font-weight:700;color:#8e44ad;margin-bottom:10px;">🤖 AI 기술적 분석 - ' + window._saStockName + '</div>'
                            + '<div>' + text + '</div>'
                            + '<div style="margin-top:12px;font-size:12px;color:#999;">⏱️ ' + elapsed + '초</div>';
                    } else {
                        aiResult.innerHTML = '<div style="color:#e74c3c;">' + (res.data && res.data.message ? res.data.message : 'AI 분석에 실패했습니다.') + '</div>';
                    }
                })
                .catch(function(){
                    aiResult.innerHTML = '<div style="color:#e74c3c;">네트워크 오류가 발생했습니다.</div>';
                })
                .finally(function(){
                    aiBtn.disabled = false;
                    aiBtn.textContent = '🤖 AI 기술적 분석 요청';
                });
        });

        /* Market load */
        function loadMarket() {
            showLoading('market', true);
            hideMsg('market');
            document.getElementById('tg-sa-market-results').innerHTML = '';

            var fd = new FormData();
            fd.append('action', 'nalkkul_sa_market');
            fd.append('nonce', nonce);

            fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    showLoading('market', false);
                    if (res.success && res.data.html) {
                        document.getElementById('tg-sa-market-results').innerHTML = res.data.html;
                        marketLoaded = true;
                    } else {
                        showMsg('market', '😔', res.data && res.data.message ? res.data.message : '시장 데이터를 불러올 수 없습니다.');
                    }
                })
                .catch(function(){
                    showLoading('market', false);
                    showMsg('market', '❌', '시장 데이터 요청 중 오류가 발생했습니다.');
                });
        }

        /* Screening load */
        function loadScreening() {
            showLoading('screening', true);
            hideMsg('screening');
            document.getElementById('tg-sa-screening-results').innerHTML = '';

            var fd = new FormData();
            fd.append('action', 'nalkkul_sa_screening');
            fd.append('nonce', nonce);

            fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    showLoading('screening', false);
                    if (res.success && res.data.html) {
                        document.getElementById('tg-sa-screening-results').innerHTML = res.data.html;
                        screeningLoaded = true;
                        initScrTableSort();
                    } else {
                        showMsg('screening', '😔', res.data && res.data.message ? res.data.message : '스크리닝 데이터를 불러올 수 없습니다.');
                    }
                })
                .catch(function(){
                    showLoading('screening', false);
                    showMsg('screening', '❌', '스크리닝 요청 중 오류가 발생했습니다.');
                });
        }

        /* Table sort for screening */
        function initScrTableSort() {
            var table = document.getElementById('tg-sa-scr-table');
            if (!table) return;
            var headers = table.querySelectorAll('th.tg-sa-sortable');
            var currentSort = 'score';
            var currentDir = 'desc';

            headers.forEach(function(th) {
                th.addEventListener('click', function() {
                    var sortKey = th.getAttribute('data-sort');
                    if (currentSort === sortKey) {
                        currentDir = currentDir === 'desc' ? 'asc' : 'desc';
                    } else {
                        currentSort = sortKey;
                        currentDir = 'desc';
                    }

                    headers.forEach(function(h) {
                        h.classList.remove('tg-sa-sort-active');
                        h.textContent = h.textContent.replace(/ [▼▲]$/, '');
                    });
                    th.classList.add('tg-sa-sort-active');
                    th.textContent += currentDir === 'desc' ? ' ▼' : ' ▲';

                    var tbody = table.querySelector('tbody');
                    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

                    rows.sort(function(a, b) {
                        var aVal, bVal;
                        if (sortKey === 'name') {
                            aVal = a.getAttribute('data-name');
                            bVal = b.getAttribute('data-name');
                            return currentDir === 'desc' ? bVal.localeCompare(aVal, 'ko') : aVal.localeCompare(bVal, 'ko');
                        }
                        aVal = parseFloat(a.getAttribute('data-' + sortKey)) || 0;
                        bVal = parseFloat(b.getAttribute('data-' + sortKey)) || 0;
                        return currentDir === 'desc' ? bVal - aVal : aVal - bVal;
                    });

                    // Update rank display
                    rows.forEach(function(row, idx) {
                        row.querySelector('td:first-child').textContent = idx + 1;
                        tbody.appendChild(row);
                    });
                });
            });
        }

        /* UI helpers */
        function showLoading(tab, show) {
            var idMap = {analysis:'tg-sa-loading', market:'tg-sa-market-loading', screening:'tg-sa-screening-loading'};
            var el = document.getElementById(idMap[tab] || idMap.analysis);
            if (el) el.style.display = show ? 'block' : 'none';
        }
        function showMsg(tab, icon, text) {
            var prefixMap = {analysis:'tg-sa', market:'tg-sa-market', screening:'tg-sa-screening'};
            var prefix = prefixMap[tab] || prefixMap.analysis;
            var wrap = document.getElementById(prefix + '-message');
            var iEl = document.getElementById(prefix + '-msg-icon');
            var tEl = document.getElementById(prefix + '-msg-text');
            if (wrap) wrap.style.display = 'block';
            if (iEl) iEl.textContent = icon;
            if (tEl) tEl.textContent = text;
        }
        function hideMsg(tab) {
            var prefixMap = {analysis:'tg-sa', market:'tg-sa-market', screening:'tg-sa-screening'};
            var prefix = prefixMap[tab] || prefixMap.analysis;
            var wrap = document.getElementById(prefix + '-message');
            if (wrap) wrap.style.display = 'none';
        }

        /* ── Naver Finance link ── */
        document.addEventListener('click', function(e) {
            var link = e.target.closest('.tg-sa-stock-link');
            if (link) {
                var code = link.getAttribute('data-code');
                if (code) {
                    window.open('https://finance.naver.com/item/main.naver?code=' + code, '_blank');
                }
                return;
            }
            if (e.target.classList.contains('tg-sa-box-chart-btn')) {
                var code = e.target.getAttribute('data-code');
                var name = e.target.getAttribute('data-name');
                openChartModal(code, name);
            }
            if (e.target.classList.contains('tg-sa-chart-close') || e.target.classList.contains('tg-sa-chart-backdrop')) {
                closeChartModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                var modal = document.getElementById('tg-sa-chart-modal');
                if (modal && modal.style.display !== 'none') {
                    closeChartModal();
                }
            }
        });

        function openChartModal(code, name) {
            document.getElementById('tg-sa-chart-title').textContent = name + ' 차트';
            document.getElementById('tg-sa-chart-body').innerHTML = '<div style="text-align:center;padding:40px;color:#888;">📊 차트 로딩 중...</div>';
            document.getElementById('tg-sa-chart-modal').style.display = 'block';
            document.body.style.overflow = 'hidden';

            // Fetch data from our API (pass stock name since API filters by itmsNm)
            var fd = new FormData();
            fd.append('action', 'nalkkul_sa_chart_data');
            fd.append('nonce', nonce);
            fd.append('code', name);

            fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if (res.success) {
                        renderLWChart(res.data, 'modal');
                    } else {
                        document.getElementById('tg-sa-chart-body').innerHTML = '<p style="text-align:center;color:#e74c3c;">' + (res.data && res.data.message ? res.data.message : '데이터를 불러올 수 없습니다.') + '</p>';
                    }
                })
                .catch(function(err){
                    document.getElementById('tg-sa-chart-body').innerHTML = '<p style="text-align:center;color:#e74c3c;">네트워크 오류가 발생했습니다.</p>';
                });
        }

        function renderLWChart(data, target) {
            var containerId = target === 'modal' ? 'tg-sa-chart-body' : 'tradingview_tab1_chart';
            var container = document.getElementById(containerId);
            if (!container) return;

            container.innerHTML = '';

            var isDark = document.body.classList.contains('dark-mode');
            var chartHeight = target === 'modal' ? 400 : 350;

            // Create chart container divs
            var priceDiv = document.createElement('div');
            priceDiv.id = 'lw-price-' + target;
            priceDiv.style.height = chartHeight + 'px';
            container.appendChild(priceDiv);

            var volDiv = document.createElement('div');
            volDiv.id = 'lw-vol-' + target;
            volDiv.style.height = '100px';
            volDiv.style.marginTop = '8px';
            container.appendChild(volDiv);

            // MACD sub-chart container
            var macdDiv = null;
            if (data.macd_series && data.macd_series.length > 0) {
                var macdLabel = document.createElement('div');
                macdLabel.style.cssText = 'font-size:13px;font-weight:700;color:' + (isDark?'#d1d4dc':'#333') + ';margin-top:12px;margin-bottom:4px;';
                macdLabel.textContent = 'MACD (12, 26, 9)';
                container.appendChild(macdLabel);
                macdDiv = document.createElement('div');
                macdDiv.id = 'lw-macd-' + target;
                macdDiv.style.height = '120px';
                container.appendChild(macdDiv);
            }

            // Stochastic sub-chart container
            var stochDiv = null;
            if (data.stochastic_k_series && data.stochastic_k_series.length > 0) {
                var stochLabel = document.createElement('div');
                stochLabel.style.cssText = 'font-size:13px;font-weight:700;color:' + (isDark?'#d1d4dc':'#333') + ';margin-top:12px;margin-bottom:4px;';
                stochLabel.textContent = 'Stochastic (14, 3)';
                container.appendChild(stochLabel);
                stochDiv = document.createElement('div');
                stochDiv.id = 'lw-stoch-' + target;
                stochDiv.style.height = '120px';
                container.appendChild(stochDiv);
            }

            // Summary info
            var items = data.items;
            var latest = items[items.length - 1];
            var oldest = items[0];
            var maxP = Math.max.apply(null, items.map(function(d){ return d.high; }));
            var minP = Math.min.apply(null, items.map(function(d){ return d.low; }));
            var avgVol = items.reduce(function(s,d){ return s + d.volume; }, 0) / items.length;

            // MA info
            var summaryHtml = '<div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:12px;">';
            if (data.ma5 !== null) {
                var ma5diff = ((latest.close - data.ma5) / data.ma5 * 100).toFixed(2);
                summaryHtml += '<div style="padding:8px 16px;border-radius:8px;background:' + (isDark?'#16213e':'#f0f4ff') + ';font-size:13px;">5일 MA: <strong>' + Math.round(data.ma5).toLocaleString() + '</strong> (' + (ma5diff>0?'+':'') + ma5diff + '%)</div>';
            }
            if (data.ma20 !== null) {
                var ma20diff = ((latest.close - data.ma20) / data.ma20 * 100).toFixed(2);
                summaryHtml += '<div style="padding:8px 16px;border-radius:8px;background:' + (isDark?'#16213e':'#f0f4ff') + ';font-size:13px;">20일 MA: <strong>' + Math.round(data.ma20).toLocaleString() + '</strong> (' + (ma20diff>0?'+':'') + ma20diff + '%)</div>';
            }
            summaryHtml += '</div>';

            // Summary grid
            summaryHtml += '<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:12px;">';
            summaryHtml += '<div style="padding:10px;border-radius:8px;background:' + (isDark?'#16213e':'#f8f9fa') + ';"><div style="font-size:11px;color:#888;">30일 최고</div><div style="font-size:15px;font-weight:700;color:#d32f2f;">' + maxP.toLocaleString() + '</div></div>';
            summaryHtml += '<div style="padding:10px;border-radius:8px;background:' + (isDark?'#16213e':'#f8f9fa') + ';"><div style="font-size:11px;color:#888;">30일 최저</div><div style="font-size:15px;font-weight:700;color:#1565c0;">' + minP.toLocaleString() + '</div></div>';
            summaryHtml += '<div style="padding:10px;border-radius:8px;background:' + (isDark?'#16213e':'#f8f9fa') + ';"><div style="font-size:11px;color:#888;">평균 거래량</div><div style="font-size:15px;font-weight:700;">' + Math.round(avgVol).toLocaleString() + '</div></div>';
            summaryHtml += '</div>';

            summaryHtml += '<p style="text-align:center;font-size:11px;color:#999;margin-top:12px;">본 차트는 참고용이며, 투자 판단은 본인의 책임입니다.</p>';

            var sumDiv = document.createElement('div');
            sumDiv.innerHTML = summaryHtml;
            container.appendChild(sumDiv);

            // Load Lightweight Charts and render
            loadLWCharts(function() {
                // Price chart (candlestick)
                var priceChart = LightweightCharts.createChart(priceDiv, {
                    width: priceDiv.clientWidth,
                    height: chartHeight,
                    layout: {
                        background: { type: 'solid', color: isDark ? '#1a1a2e' : '#ffffff' },
                        textColor: isDark ? '#d1d4dc' : '#333',
                    },
                    grid: {
                        vertLines: { color: isDark ? '#2B2B43' : '#f0f0f0' },
                        horzLines: { color: isDark ? '#2B2B43' : '#f0f0f0' },
                    },
                    crosshair: { mode: LightweightCharts.CrosshairMode.Normal },
                    rightPriceScale: { borderColor: isDark ? '#2B2B43' : '#ddd' },
                    timeScale: {
                        borderColor: isDark ? '#2B2B43' : '#ddd',
                        timeVisible: false,
                    },
                    localization: {
                        priceFormatter: function(price) { return price.toLocaleString() + '원'; },
                    },
                });

                // Candlestick series
                var candleSeries = priceChart.addCandlestickSeries({
                    upColor: '#d32f2f',
                    downColor: '#1565c0',
                    borderUpColor: '#d32f2f',
                    borderDownColor: '#1565c0',
                    wickUpColor: '#d32f2f',
                    wickDownColor: '#1565c0',
                });

                var candleData = items.map(function(d) {
                    return { time: d.time, open: d.open, high: d.high, low: d.low, close: d.close };
                });
                candleSeries.setData(candleData);

                // MA5 line
                if (data.ma5_series && data.ma5_series.length > 0) {
                    var ma5Series = priceChart.addLineSeries({
                        color: '#ff9800',
                        lineWidth: 1,
                        title: '5일',
                    });
                    ma5Series.setData(data.ma5_series);
                }

                // MA20 line
                if (data.ma20_series && data.ma20_series.length > 0) {
                    var ma20Series = priceChart.addLineSeries({
                        color: '#2196f3',
                        lineWidth: 1,
                        title: '20일',
                    });
                    ma20Series.setData(data.ma20_series);
                }

                priceChart.timeScale().fitContent();

                // Volume chart
                var volChart = LightweightCharts.createChart(volDiv, {
                    width: volDiv.clientWidth,
                    height: 100,
                    layout: {
                        background: { type: 'solid', color: isDark ? '#1a1a2e' : '#ffffff' },
                        textColor: isDark ? '#d1d4dc' : '#333',
                    },
                    grid: {
                        vertLines: { visible: false },
                        horzLines: { color: isDark ? '#2B2B43' : '#f0f0f0' },
                    },
                    rightPriceScale: { borderColor: isDark ? '#2B2B43' : '#ddd' },
                    timeScale: { visible: false },
                });

                var volSeries = volChart.addHistogramSeries({
                    priceFormat: { type: 'volume' },
                });

                var volData = items.map(function(d) {
                    return {
                        time: d.time,
                        value: d.volume,
                        color: d.close >= d.open ? 'rgba(211,47,47,0.5)' : 'rgba(21,101,192,0.5)',
                    };
                });
                volSeries.setData(volData);

                volChart.timeScale().fitContent();

                // Track all charts for sync/resize
                var allCharts = [priceChart, volChart];

                // MACD sub-chart
                var macdChart = null;
                if (macdDiv && data.macd_series && data.macd_series.length > 0) {
                    macdChart = LightweightCharts.createChart(macdDiv, {
                        width: macdDiv.clientWidth,
                        height: 120,
                        layout: {
                            background: { type: 'solid', color: isDark ? '#1a1a2e' : '#ffffff' },
                            textColor: isDark ? '#d1d4dc' : '#333',
                        },
                        grid: {
                            vertLines: { visible: false },
                            horzLines: { color: isDark ? '#2B2B43' : '#f0f0f0' },
                        },
                        rightPriceScale: { borderColor: isDark ? '#2B2B43' : '#ddd' },
                        timeScale: { visible: false },
                    });

                    // MACD line (blue)
                    var macdLineSeries = macdChart.addLineSeries({
                        color: '#3b82f6',
                        lineWidth: 2,
                        title: 'MACD',
                    });
                    macdLineSeries.setData(data.macd_series);

                    // Signal line (orange)
                    if (data.signal_series && data.signal_series.length > 0) {
                        var signalLineSeries = macdChart.addLineSeries({
                            color: '#f97316',
                            lineWidth: 2,
                            title: 'Signal',
                        });
                        signalLineSeries.setData(data.signal_series);
                    }

                    // Histogram (green/red bars)
                    if (data.histogram_series && data.histogram_series.length > 0) {
                        var histSeries = macdChart.addHistogramSeries({
                            priceFormat: { type: 'price', precision: 2, minMove: 0.01 },
                        });
                        var histData = data.histogram_series.map(function(d) {
                            return {
                                time: d.time,
                                value: d.value,
                                color: d.value >= 0 ? 'rgba(34,197,94,0.6)' : 'rgba(239,68,68,0.6)',
                            };
                        });
                        histSeries.setData(histData);
                    }

                    macdChart.timeScale().fitContent();
                    allCharts.push(macdChart);
                }

                // Stochastic sub-chart
                var stochChart = null;
                if (stochDiv && data.stochastic_k_series && data.stochastic_k_series.length > 0) {
                    stochChart = LightweightCharts.createChart(stochDiv, {
                        width: stochDiv.clientWidth,
                        height: 120,
                        layout: {
                            background: { type: 'solid', color: isDark ? '#1a1a2e' : '#ffffff' },
                            textColor: isDark ? '#d1d4dc' : '#333',
                        },
                        grid: {
                            vertLines: { visible: false },
                            horzLines: { color: isDark ? '#2B2B43' : '#f0f0f0' },
                        },
                        rightPriceScale: {
                            borderColor: isDark ? '#2B2B43' : '#ddd',
                            scaleMargins: { top: 0.05, bottom: 0.05 },
                        },
                        timeScale: { visible: false },
                    });

                    // %K line (blue)
                    var kSeries = stochChart.addLineSeries({
                        color: '#3b82f6',
                        lineWidth: 2,
                        title: '%K',
                    });
                    kSeries.setData(data.stochastic_k_series);

                    // %D line (red)
                    if (data.stochastic_d_series && data.stochastic_d_series.length > 0) {
                        var dSeries = stochChart.addLineSeries({
                            color: '#ef4444',
                            lineWidth: 2,
                            title: '%D',
                        });
                        dSeries.setData(data.stochastic_d_series);
                    }

                    // Horizontal lines at 20 and 80
                    // Use baseline series as horizontal reference lines
                    if (data.stochastic_k_series.length >= 2) {
                        var firstTime = data.stochastic_k_series[0].time;
                        var lastTime = data.stochastic_k_series[data.stochastic_k_series.length - 1].time;

                        var line80 = stochChart.addLineSeries({
                            color: isDark ? 'rgba(239,68,68,0.3)' : 'rgba(239,68,68,0.4)',
                            lineWidth: 1,
                            lineStyle: 2, // dashed
                            title: '',
                            priceLineVisible: false,
                            lastValueVisible: false,
                        });
                        line80.setData([{time: firstTime, value: 80}, {time: lastTime, value: 80}]);

                        var line20 = stochChart.addLineSeries({
                            color: isDark ? 'rgba(59,130,246,0.3)' : 'rgba(59,130,246,0.4)',
                            lineWidth: 1,
                            lineStyle: 2, // dashed
                            title: '',
                            priceLineVisible: false,
                            lastValueVisible: false,
                        });
                        line20.setData([{time: firstTime, value: 20}, {time: lastTime, value: 20}]);
                    }

                    stochChart.timeScale().fitContent();
                    allCharts.push(stochChart);
                }

                // Sync time scales across all charts
                var isSyncing = false;
                allCharts.forEach(function(chart, idx) {
                    chart.timeScale().subscribeVisibleLogicalRangeChange(function(range) {
                        if (isSyncing || !range) return;
                        isSyncing = true;
                        allCharts.forEach(function(other, otherIdx) {
                            if (otherIdx !== idx) {
                                other.timeScale().setVisibleLogicalRange(range);
                            }
                        });
                        isSyncing = false;
                    });
                });

                // Resize handler
                if (typeof ResizeObserver !== 'undefined') {
                    var resizeObserver = new ResizeObserver(function() {
                        priceChart.applyOptions({ width: priceDiv.clientWidth });
                        volChart.applyOptions({ width: volDiv.clientWidth });
                        if (macdChart && macdDiv) macdChart.applyOptions({ width: macdDiv.clientWidth });
                        if (stochChart && stochDiv) stochChart.applyOptions({ width: stochDiv.clientWidth });
                    });
                    resizeObserver.observe(priceDiv);
                }
            });
        }

        function loadLWCharts(callback) {
            if (typeof LightweightCharts !== 'undefined') {
                callback();
                return;
            }
            var script = document.createElement('script');
            script.src = 'https://unpkg.com/lightweight-charts@4/dist/lightweight-charts.standalone.production.js';
            script.onload = callback;
            document.head.appendChild(script);
        }

        function closeChartModal() {
            document.getElementById('tg-sa-chart-modal').style.display = 'none';
            document.body.style.overflow = '';
            document.getElementById('tg-sa-chart-body').innerHTML = '';
        }

        /* ── Watchlist (관심종목) - localStorage ── */
        var WL_KEY = 'tg_sa_watchlist';
        var WL_MAX = 20;

        function wlGet() {
            try {
                var data = JSON.parse(localStorage.getItem(WL_KEY));
                return Array.isArray(data) ? data : [];
            } catch(e) { return []; }
        }

        function wlSave(list) {
            try { localStorage.setItem(WL_KEY, JSON.stringify(list)); } catch(e) {}
        }

        function wlHas(code) {
            return wlGet().some(function(s) { return s.code === code; });
        }

        function wlAdd(name, code) {
            var list = wlGet();
            if (list.length >= WL_MAX) {
                alert('관심종목은 최대 ' + WL_MAX + '개까지 저장할 수 있습니다.');
                return false;
            }
            if (wlHas(code)) return false;
            list.push({ name: name, code: code, addedDate: new Date().toISOString().slice(0,10) });
            wlSave(list);
            wlRender();
            wlUpdateStars();
            return true;
        }

        function wlRemove(code) {
            var list = wlGet().filter(function(s) { return s.code !== code; });
            wlSave(list);
            wlRender();
            wlUpdateStars();
        }

        function wlClearAll() {
            if (!confirm('관심종목을 모두 삭제하시겠습니까?')) return;
            wlSave([]);
            wlRender();
            wlUpdateStars();
        }

        function wlRender() {
            var list = wlGet();
            var container = document.getElementById('tg-sa-wl-list');
            var countEl = document.getElementById('tg-sa-wl-count');
            var emptyEl = document.getElementById('tg-sa-wl-empty');
            var clearBtn = document.getElementById('tg-sa-wl-clear');
            if (!container) return;

            countEl.textContent = list.length;
            clearBtn.style.display = list.length > 0 ? '' : 'none';

            // Remove existing cards (keep empty element)
            var oldCards = container.querySelectorAll('.tg-sa-wl-card');
            oldCards.forEach(function(c) { c.remove(); });

            if (list.length === 0) {
                if (emptyEl) emptyEl.style.display = '';
                return;
            }
            if (emptyEl) emptyEl.style.display = 'none';

            list.forEach(function(stock) {
                var card = document.createElement('div');
                card.className = 'tg-sa-wl-card';
                card.innerHTML =
                    '<div class="tg-sa-wl-card-header">' +
                        '<span class="tg-sa-wl-card-name">' + escHtml(stock.name) + '</span>' +
                        '<span class="tg-sa-wl-card-code">' + escHtml(stock.code) + '</span>' +
                    '</div>' +
                    '<div class="tg-sa-wl-card-date">추가일: ' + escHtml(stock.addedDate || '-') + '</div>' +
                    '<div class="tg-sa-wl-card-actions">' +
                        '<button class="tg-sa-wl-btn tg-sa-wl-btn-chart" data-code="' + escAttr(stock.code) + '" data-name="' + escAttr(stock.name) + '">📊 차트 보기</button>' +
                        '<a class="tg-sa-wl-btn tg-sa-wl-btn-naver" href="https://finance.naver.com/item/main.naver?code=' + encodeURIComponent(stock.code) + '" target="_blank" rel="noopener noreferrer">💹 네이버 증권</a>' +
                        '<button class="tg-sa-wl-btn tg-sa-wl-btn-del" data-code="' + escAttr(stock.code) + '">✕ 삭제</button>' +
                    '</div>';
                container.appendChild(card);
            });
        }

        function escHtml(str) {
            var div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
        function escAttr(str) {
            return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/'/g,'&#39;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }

        // Update all star buttons on the page
        function wlUpdateStars() {
            document.querySelectorAll('.tg-sa-star-btn').forEach(function(star) {
                var code = star.getAttribute('data-code');
                if (wlHas(code)) {
                    star.textContent = '\u2B50';
                    star.classList.add('active');
                    star.title = '관심종목에서 제거';
                } else {
                    star.textContent = '\u2606';
                    star.classList.remove('active');
                    star.title = '관심종목에 추가';
                }
            });
        }

        // Inject star buttons into stock name elements after search results load
        function injectStarButtons() {
            // For analysis tab: stock info header
            var nameEl = document.querySelector('.tg-sa-stock-name');
            if (nameEl && !nameEl.querySelector('.tg-sa-star-btn')) {
                var codeEl = document.querySelector('.tg-sa-stock-code');
                var stockCode = '';
                var stockName = nameEl.textContent.trim();
                if (codeEl) {
                    var codeParts = codeEl.textContent.split('·');
                    stockCode = (codeParts[0] || '').trim();
                }
                if (stockCode) {
                    var star = document.createElement('span');
                    star.className = 'tg-sa-star-btn';
                    star.setAttribute('data-code', stockCode);
                    star.setAttribute('data-name', stockName);
                    star.textContent = wlHas(stockCode) ? '\u2B50' : '\u2606';
                    if (wlHas(stockCode)) star.classList.add('active');
                    star.title = wlHas(stockCode) ? '관심종목에서 제거' : '관심종목에 추가';
                    nameEl.appendChild(star);
                }
            }

            // For screening cards: add star to name cells
            document.querySelectorAll('.tg-sa-scr-card-name, .tg-sa-box-card-name').forEach(function(el) {
                if (el.querySelector('.tg-sa-star-btn')) return;
                var code = el.getAttribute('data-code') || '';
                var name = el.textContent.trim();
                if (!code) {
                    var cardEl = el.closest('.tg-sa-scr-card, .tg-sa-box-card');
                    var chartBtn = cardEl ? cardEl.querySelector('.tg-sa-box-chart-btn') : null;
                    if (chartBtn) code = chartBtn.getAttribute('data-code') || '';
                }
                if (!code) return;
                var star = document.createElement('span');
                star.className = 'tg-sa-star-btn';
                star.setAttribute('data-code', code);
                star.setAttribute('data-name', name);
                star.textContent = wlHas(code) ? '\u2B50' : '\u2606';
                if (wlHas(code)) star.classList.add('active');
                star.title = wlHas(code) ? '관심종목에서 제거' : '관심종목에 추가';
                el.appendChild(star);
            });

            // For screening table rows (td.tg-sa-td-name has data-code directly)
            document.querySelectorAll('#tg-sa-scr-table tbody tr').forEach(function(row) {
                var nameCell = row.querySelector('.tg-sa-td-name');
                if (!nameCell || nameCell.querySelector('.tg-sa-star-btn')) return;
                var code = nameCell.getAttribute('data-code') || '';
                var name = nameCell.textContent.trim();
                if (!code) return;
                var star = document.createElement('span');
                star.className = 'tg-sa-star-btn';
                star.setAttribute('data-code', code);
                star.setAttribute('data-name', name);
                star.textContent = wlHas(code) ? '\u2B50' : '\u2606';
                if (wlHas(code)) star.classList.add('active');
                star.title = wlHas(code) ? '관심종목에서 제거' : '관심종목에 추가';
                nameCell.appendChild(star);
            });
        }

        // Delegated click handlers for watchlist
        document.addEventListener('click', function(e) {
            // Star button toggle
            if (e.target.classList.contains('tg-sa-star-btn')) {
                e.stopPropagation();
                var code = e.target.getAttribute('data-code');
                var name = e.target.getAttribute('data-name');
                if (wlHas(code)) {
                    wlRemove(code);
                } else {
                    wlAdd(name, code);
                }
                return;
            }
            // Watchlist card chart button
            if (e.target.classList.contains('tg-sa-wl-btn-chart')) {
                var code = e.target.getAttribute('data-code');
                var name = e.target.getAttribute('data-name');
                if (code && name) openChartModal(code, name);
                return;
            }
            // Watchlist card delete button
            if (e.target.classList.contains('tg-sa-wl-btn-del')) {
                var code = e.target.getAttribute('data-code');
                if (code) wlRemove(code);
                return;
            }
        });

        // Clear all button
        var clearBtn = document.getElementById('tg-sa-wl-clear');
        if (clearBtn) {
            clearBtn.addEventListener('click', wlClearAll);
        }

        // Render watchlist on page load
        wlRender();

        // Override search success to inject stars after results load
        var origSearch = window.tgSaSearch;
        window.tgSaSearch = function() {
            origSearch();
            // Inject stars after a brief delay so DOM is updated
            setTimeout(function() { injectStarButtons(); }, 1500);
        };

        // MutationObserver to inject stars when screening/market results load
        var observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                if (m.addedNodes.length > 0) {
                    setTimeout(injectStarButtons, 100);
                }
            });
        });
        var scrResults = document.getElementById('tg-sa-screening-results');
        var mktResults = document.getElementById('tg-sa-market-results');
        var anaResults = document.getElementById('tg-sa-results');
        if (scrResults) observer.observe(scrResults, {childList:true});
        if (mktResults) observer.observe(mktResults, {childList:true});
        if (anaResults) observer.observe(anaResults, {childList:true});

        // Also render watchlist when tab switches to it
        var origTab = window.tgSaTab;
        window.tgSaTab = function(tab) {
            origTab(tab);
            if (tab === 'watchlist') {
                wlRender();
            }
        };
    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  7. Tab 3: News & Disclosure Links (static)
 * ────────────────────────────────────────────── */

function nalkkul_sa_render_news_tab() {
    $sections = array(
        array(
            'title' => '📋 실시간 공시 바로가기',
            'links' => array(
                array( 'icon' => '🏛️', 'bg' => '#eff6ff', 'name' => 'DART 전자공시시스템', 'desc' => '금융감독원 기업 공시 정보 검색', 'url' => 'https://dart.fss.or.kr' ),
                array( 'icon' => '📊', 'bg' => '#f0fdf4', 'name' => 'KRX 공시정보 (KIND)', 'desc' => '한국거래소 상장법인 공시 조회', 'url' => 'https://kind.krx.co.kr' ),
                array( 'icon' => '📈', 'bg' => '#fefce8', 'name' => '한국거래소 시장정보', 'desc' => 'KRX 시장 데이터, 통계 정보', 'url' => 'https://data.krx.co.kr' ),
            ),
        ),
        array(
            'title' => '📰 주요 경제 뉴스 사이트',
            'links' => array(
                array( 'icon' => '📰', 'bg' => '#fef2f2', 'name' => '한국경제', 'desc' => '실시간 경제 뉴스, 증권 분석', 'url' => 'https://www.hankyung.com' ),
                array( 'icon' => '📰', 'bg' => '#eff6ff', 'name' => '매일경제', 'desc' => '경제, 산업, 금융 뉴스', 'url' => 'https://www.mk.co.kr' ),
                array( 'icon' => '📡', 'bg' => '#f0fdf4', 'name' => '연합인포맥스', 'desc' => '금융 시장 전문 뉴스, 실시간 시세', 'url' => 'https://news.einfomax.co.kr' ),
                array( 'icon' => '📰', 'bg' => '#fefce8', 'name' => '이데일리', 'desc' => '경제 뉴스, 증권 시세, 부동산', 'url' => 'https://www.edaily.co.kr' ),
            ),
        ),
        array(
            'title' => '🔍 투자 참고 사이트',
            'links' => array(
                array( 'icon' => '💹', 'bg' => '#f0fdf4', 'name' => '네이버 금융', 'desc' => '국내/해외 증시, 종목 분석, 시세', 'url' => 'https://finance.naver.com' ),
                array( 'icon' => '💰', 'bg' => '#fefce8', 'name' => '카카오페이 증권', 'desc' => '주식 매매, 종목 정보, 투자 커뮤니티', 'url' => 'https://stock.kakaopay.com' ),
                array( 'icon' => '🌍', 'bg' => '#eff6ff', 'name' => '인베스팅닷컴', 'desc' => '글로벌 금융 시장, 기술적 분석, 경제 캘린더', 'url' => 'https://kr.investing.com' ),
            ),
        ),
    );

    ob_start();
    foreach ( $sections as $section ) :
    ?>
        <div class="tg-sa-links-section">
            <div class="tg-sa-links-title"><?php echo $section['title']; ?></div>
            <div class="tg-sa-links-grid">
                <?php foreach ( $section['links'] as $link ) : ?>
                    <a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="tg-sa-link-card">
                        <div class="tg-sa-link-icon" style="background:<?php echo esc_attr($link['bg']); ?>;"><?php echo $link['icon']; ?></div>
                        <div class="tg-sa-link-info">
                            <div class="tg-sa-link-name"><?php echo esc_html( $link['name'] ); ?></div>
                            <div class="tg-sa-link-desc"><?php echo esc_html( $link['desc'] ); ?></div>
                        </div>
                        <span class="tg-sa-link-arrow">→</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php
    endforeach;
    return ob_get_clean();
}
