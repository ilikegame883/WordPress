<?php
/**
 * Plugin Name: Thisgun Public Holidays (공휴일)
 * Description: 한국천문연구원 특일정보 API를 활용한 공휴일 조회 (shortcode: [nalkkul_holidays])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Built-in Korean holiday data
 * ────────────────────────────────────────────── */

function nalkkul_hol_builtin_data( $year ) {
    $data = array(
        2025 => array(
            array( '2025-01-01', '신정' ),
            array( '2025-01-28', '설날 전날' ),
            array( '2025-01-29', '설날' ),
            array( '2025-01-30', '설날 다음날' ),
            array( '2025-03-01', '삼일절' ),
            array( '2025-05-05', '어린이날' ),
            array( '2025-05-06', '대체공휴일(부처님오신날)' ),
            array( '2025-06-06', '현충일' ),
            array( '2025-08-15', '광복절' ),
            array( '2025-10-05', '추석 전날' ),
            array( '2025-10-06', '추석' ),
            array( '2025-10-07', '추석 다음날' ),
            array( '2025-10-08', '대체공휴일(추석)' ),
            array( '2025-10-03', '개천절' ),
            array( '2025-10-09', '한글날' ),
            array( '2025-12-25', '기독탄신일' ),
        ),
        2026 => array(
            array( '2026-01-01', '신정' ),
            array( '2026-02-16', '설날 전날' ),
            array( '2026-02-17', '설날' ),
            array( '2026-02-18', '설날 다음날' ),
            array( '2026-03-01', '삼일절' ),
            array( '2026-03-02', '대체공휴일(삼일절)' ),
            array( '2026-05-05', '어린이날' ),
            array( '2026-05-24', '부처님오신날' ),
            array( '2026-05-25', '대체공휴일(부처님오신날)' ),
            array( '2026-06-06', '현충일' ),
            array( '2026-08-15', '광복절' ),
            array( '2026-08-17', '대체공휴일(광복절)' ),
            array( '2026-09-24', '추석 전날' ),
            array( '2026-09-25', '추석' ),
            array( '2026-09-26', '추석 다음날' ),
            array( '2026-10-03', '개천절' ),
            array( '2026-10-05', '대체공휴일(개천절)' ),
            array( '2026-10-09', '한글날' ),
            array( '2026-12-25', '기독탄신일' ),
        ),
        2027 => array(
            array( '2027-01-01', '신정' ),
            array( '2027-02-05', '설날 전날' ),
            array( '2027-02-06', '설날' ),
            array( '2027-02-07', '설날 다음날' ),
            array( '2027-02-08', '대체공휴일(설날)' ),
            array( '2027-03-01', '삼일절' ),
            array( '2027-05-05', '어린이날' ),
            array( '2027-05-13', '부처님오신날' ),
            array( '2027-06-06', '현충일' ),
            array( '2027-06-07', '대체공휴일(현충일)' ),
            array( '2027-08-15', '광복절' ),
            array( '2027-08-16', '대체공휴일(광복절)' ),
            array( '2027-10-03', '개천절' ),
            array( '2027-10-04', '대체공휴일(개천절)' ),
            array( '2027-10-09', '한글날' ),
            array( '2027-10-14', '추석 전날' ),
            array( '2027-10-15', '추석' ),
            array( '2027-10-16', '추석 다음날' ),
            array( '2027-12-25', '기독탄신일' ),
        ),
    );

    return isset( $data[ $year ] ) ? $data[ $year ] : array();
}

/* ──────────────────────────────────────────────
 *  2. Fetch holiday data from API with built-in fallback
 * ────────────────────────────────────────────── */

function nalkkul_hol_fetch_year( $year ) {
    $cache_key = 'nalkkul_holidays_' . intval( $year );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $holidays = null;

    // Try API first if key is available
    if ( defined( 'NALKKUL_DATA_GO_KR_KEY' ) && ! empty( NALKKUL_DATA_GO_KR_KEY ) ) {
        $url = 'http://apis.data.go.kr/B090041/openapi/service/SpcdeInfoService/getRestDeInfo'
             . '?serviceKey=' . rawurlencode( NALKKUL_DATA_GO_KR_KEY )
             . '&solYear=' . intval( $year )
             . '&numOfRows=50'
             . '&_type=json';

        $resp = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

        if ( ! is_wp_error( $resp ) && wp_remote_retrieve_response_code( $resp ) === 200 ) {
            $body = json_decode( wp_remote_retrieve_body( $resp ), true );
            $items = $body['response']['body']['items']['item'] ?? array();

            if ( ! empty( $items ) ) {
                // If single item, wrap in array
                if ( isset( $items['locdate'] ) ) {
                    $items = array( $items );
                }

                $holidays = array();
                foreach ( $items as $item ) {
                    $locdate = strval( $item['locdate'] );
                    $y = substr( $locdate, 0, 4 );
                    $m = substr( $locdate, 4, 2 );
                    $d = substr( $locdate, 6, 2 );
                    $date_str = $y . '-' . $m . '-' . $d;

                    $holidays[] = array(
                        'date'      => $date_str,
                        'name'      => $item['dateName'] ?? '',
                        'isHoliday' => ( $item['isHoliday'] ?? 'Y' ) === 'Y',
                        'year'      => intval( $y ),
                        'month'     => intval( $m ),
                        'day'       => intval( $d ),
                    );
                }
            }
        }
    }

    // Fallback to stored option data
    if ( empty( $holidays ) ) {
        $fallback = get_option( 'nalkkul_hol_fallback_' . intval( $year ) );
        if ( $fallback ) {
            $holidays = $fallback;
        }
    }

    // Fallback to built-in data
    if ( empty( $holidays ) ) {
        $builtin = nalkkul_hol_builtin_data( intval( $year ) );
        if ( ! empty( $builtin ) ) {
            $holidays = array();
            foreach ( $builtin as $entry ) {
                $parts = explode( '-', $entry[0] );
                $holidays[] = array(
                    'date'      => $entry[0],
                    'name'      => $entry[1],
                    'isHoliday' => true,
                    'year'      => intval( $parts[0] ),
                    'month'     => intval( $parts[1] ),
                    'day'       => intval( $parts[2] ),
                );
            }
        }
    }

    if ( empty( $holidays ) ) {
        return new WP_Error( 'no_data', '해당 연도의 공휴일 데이터가 없습니다.' );
    }

    // Sort by date
    usort( $holidays, function( $a, $b ) {
        return strcmp( $a['date'], $b['date'] );
    } );

    $ttl = defined('NALKKUL_CACHE_HOLIDAYS') ? NALKKUL_CACHE_HOLIDAYS : 86400; set_transient( $cache_key, $holidays, $ttl );
    update_option( 'nalkkul_hol_fallback_' . intval( $year ), $holidays, false );

    return $holidays;
}

/* ──────────────────────────────────────────────
 *  2. Helper functions
 * ────────────────────────────────────────────── */

function nalkkul_hol_day_of_week( $date_str ) {
    $days = array( '일', '월', '화', '수', '목', '금', '토' );
    $ts = strtotime( $date_str );
    $dow = intval( date( 'w', $ts ) );
    return $days[ $dow ];
}

function nalkkul_hol_is_weekend( $date_str ) {
    $dow = intval( date( 'w', strtotime( $date_str ) ) );
    return $dow === 0 || $dow === 6;
}

function nalkkul_hol_dday( $date_str ) {
    $today = new DateTime( date( 'Y-m-d' ) );
    $target = new DateTime( $date_str );
    $diff = intval( $today->diff( $target )->format( '%r%a' ) );
    return $diff;
}

function nalkkul_hol_format_date( $date_str ) {
    $ts = strtotime( $date_str );
    $y = date( 'Y', $ts );
    $m = intval( date( 'n', $ts ) );
    $d = intval( date( 'j', $ts ) );
    $dow = nalkkul_hol_day_of_week( $date_str );
    return $y . '년 ' . $m . '월 ' . $d . '일 (' . $dow . ')';
}

function nalkkul_hol_is_substitute( $name ) {
    return strpos( $name, '대체' ) !== false;
}

/**
 * Detect long weekends (연휴): 3+ consecutive days off including weekends
 */
function nalkkul_hol_detect_long_weekends( $holidays ) {
    // Build a set of holiday dates
    $hol_dates = array();
    foreach ( $holidays as $h ) {
        $hol_dates[ $h['date'] ] = $h['name'];
    }

    // Check each holiday to see if it's part of a long weekend
    $long_weekends = array();
    $processed = array();

    foreach ( $holidays as $h ) {
        if ( isset( $processed[ $h['date'] ] ) ) continue;

        // Expand from this date in both directions
        $off_days = array();
        $current = new DateTime( $h['date'] );

        // Go back
        $check = clone $current;
        $check->modify( '-1 day' );
        while ( true ) {
            $ds = $check->format( 'Y-m-d' );
            if ( isset( $hol_dates[ $ds ] ) || nalkkul_hol_is_weekend( $ds ) ) {
                $off_days[] = $ds;
                $check->modify( '-1 day' );
            } else {
                break;
            }
        }

        // Add current
        $off_days[] = $h['date'];

        // Go forward
        $check = clone $current;
        $check->modify( '+1 day' );
        while ( true ) {
            $ds = $check->format( 'Y-m-d' );
            if ( isset( $hol_dates[ $ds ] ) || nalkkul_hol_is_weekend( $ds ) ) {
                $off_days[] = $ds;
                $check->modify( '+1 day' );
            } else {
                break;
            }
        }

        sort( $off_days );
        $off_days = array_unique( $off_days );

        if ( count( $off_days ) >= 3 ) {
            $key = $off_days[0] . '~' . end( $off_days );
            if ( ! isset( $long_weekends[ $key ] ) ) {
                $long_weekends[ $key ] = array(
                    'start' => $off_days[0],
                    'end'   => end( $off_days ),
                    'days'  => count( $off_days ),
                    'dates' => $off_days,
                );
            }
            foreach ( $off_days as $od ) {
                $processed[ $od ] = $key;
            }
        }
    }

    return array(
        'weekends'  => $long_weekends,
        'date_map'  => $processed,
    );
}

/* ──────────────────────────────────────────────
 *  3. CSS
 * ────────────────────────────────────────────── */

function nalkkul_hol_styles() {
    ?>
    <style>
    .thol-wrap{max-width:1100px;margin:0 auto;padding:20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}

    /* Hero */
    .thol-hero{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);border-radius:16px;padding:32px;color:#fff;text-align:center;margin-bottom:28px;box-shadow:0 4px 20px rgba(102,126,234,.3)}
    .thol-hero h1{font-size:28px;font-weight:800;margin:0 0 12px}
    .thol-hero-stats{display:flex;justify-content:center;gap:24px;flex-wrap:wrap}
    .thol-hero-stat{font-size:14px;opacity:.9}
    .thol-hero-stat strong{font-size:24px;font-weight:700;display:block;opacity:1}

    /* Next holiday banner */
    .thol-next-holiday{background:#fff;border-radius:14px;padding:18px 24px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,.06);display:flex;align-items:center;gap:16px;border-left:5px solid #667eea}
    .thol-next-holiday-icon{font-size:28px;flex-shrink:0}
    .thol-next-holiday-text{flex:1;font-size:15px;color:#333;font-weight:600}
    .thol-next-holiday-text span{color:#667eea;font-weight:800}
    .thol-next-holiday-dday{font-size:20px;font-weight:800;color:#667eea;flex-shrink:0;background:#ede9fe;padding:6px 14px;border-radius:10px}

    /* Long weekend banner */
    .thol-lw-section{margin-bottom:24px}
    .thol-lw-title{font-size:16px;font-weight:700;color:#333;margin-bottom:12px}
    .thol-lw-list{display:flex;gap:12px;flex-wrap:wrap}
    .thol-lw-card{background:#fff;border-radius:10px;padding:12px 18px;box-shadow:0 1px 6px rgba(0,0,0,.06);border-left:4px solid #667eea;font-size:13px}
    .thol-lw-card strong{color:#333;display:block;margin-bottom:4px;font-size:14px}
    .thol-lw-card span{color:#888}

    /* Calendar Grid Layout */
    .thol-calendar-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:32px}
    .thol-cal-month{background:#fff;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.06);overflow:hidden;transition:transform .2s,box-shadow .2s}
    .thol-cal-month:hover{transform:translateY(-2px);box-shadow:0 4px 16px rgba(0,0,0,.1)}
    .thol-cal-month-header{background:#f8f9fa;padding:12px 16px;text-align:center;font-size:16px;font-weight:700;color:#333;border-bottom:1px solid #eee}
    .thol-cal-month-header--current{background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
    .thol-cal-weekdays{display:grid;grid-template-columns:repeat(7,1fr);text-align:center;padding:8px 8px 4px;gap:2px}
    .thol-cal-wd{font-size:11px;font-weight:600;color:#999;padding:4px 0}
    .thol-cal-wd:first-child{color:#e53e3e}
    .thol-cal-wd:last-child{color:#3182ce}
    .thol-cal-days{display:grid;grid-template-columns:repeat(7,1fr);padding:4px 8px 10px;gap:2px}
    .thol-cal-day{position:relative;text-align:center;padding:4px 2px;font-size:13px;border-radius:8px;cursor:default;min-height:28px;display:flex;align-items:center;justify-content:center;line-height:1}
    .thol-cal-day--empty{visibility:hidden}
    .thol-cal-day--weekend-sat{background:#f0f4ff;color:#3182ce}
    .thol-cal-day--weekend-sun{background:#fff5f5;color:#e53e3e}
    .thol-cal-day--holiday{background:#e53e3e;color:#fff!important;font-weight:700;border-radius:50%;cursor:pointer;position:relative}
    .thol-cal-day--holiday:hover{transform:scale(1.15);box-shadow:0 2px 8px rgba(229,62,62,.4)}
    .thol-cal-day--today{box-shadow:0 0 0 2px #3b82f6 inset;font-weight:700;color:#3b82f6}
    .thol-cal-day--today.thol-cal-day--holiday{box-shadow:0 0 0 2px #3b82f6,0 0 0 4px rgba(59,130,246,.3);color:#fff!important}

    /* Tooltip */
    .thol-cal-day--holiday .thol-cal-tooltip{display:none;position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:#333;color:#fff;padding:5px 10px;border-radius:6px;font-size:11px;white-space:nowrap;z-index:100;font-weight:500;pointer-events:none;box-shadow:0 2px 8px rgba(0,0,0,.2)}
    .thol-cal-day--holiday .thol-cal-tooltip::after{content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);border:5px solid transparent;border-top-color:#333}
    .thol-cal-day--holiday:hover .thol-cal-tooltip{display:block}

    /* Holiday list below calendar */
    .thol-cal-holiday-list{margin-top:24px}
    .thol-cal-holiday-list-title{font-size:18px;font-weight:700;color:#333;margin-bottom:16px;padding-bottom:8px;border-bottom:2px solid #eee}
    .thol-cal-hitem{display:flex;align-items:center;gap:12px;padding:12px 16px;background:#fff;border-radius:10px;margin-bottom:8px;box-shadow:0 1px 4px rgba(0,0,0,.04);transition:transform .2s}
    .thol-cal-hitem:hover{transform:translateX(4px)}
    .thol-cal-hitem--past{opacity:.5}
    .thol-cal-hdate{font-size:14px;font-weight:700;color:#667eea;min-width:110px}
    .thol-cal-hname{font-size:14px;font-weight:600;color:#333;flex:1}
    .thol-cal-hdday{font-size:12px;font-weight:600;padding:3px 10px;border-radius:12px;white-space:nowrap}
    .thol-cal-hdday--today{background:#667eea;color:#fff}
    .thol-cal-hdday--future{background:#e8eaf6;color:#3f51b5}
    .thol-cal-hdday--past{background:#f5f5f5;color:#999}
    .thol-cal-htag{font-size:11px;padding:2px 8px;border-radius:8px;font-weight:500}
    .thol-cal-htag--sub{background:#e8f5e9;color:#388e3c}
    .thol-cal-htag--lw{background:#ede9fe;color:#7c3aed}

    /* Responsive */
    @media (max-width:900px){
        .thol-calendar-grid{grid-template-columns:repeat(2,1fr)}
    }
    @media (max-width:600px){
        .thol-calendar-grid{grid-template-columns:1fr}
        .thol-hero h1{font-size:22px}
        .thol-hero{padding:24px 16px}
        .thol-next-holiday{flex-direction:column;text-align:center;gap:10px}
        .thol-cal-hitem{flex-wrap:wrap;gap:8px}
        .thol-cal-hdate{min-width:auto}
    }

    /* Dark mode */
    body.dark-mode .thol-hero{background:linear-gradient(135deg,#4338ca 0%,#6d28d9 100%);box-shadow:0 4px 20px rgba(67,56,202,.3)}
    body.dark-mode .thol-next-holiday{background:#1f2937;box-shadow:0 2px 10px rgba(0,0,0,.3);border-left-color:#6366f1}
    body.dark-mode .thol-next-holiday-text{color:#e4e4e7}
    body.dark-mode .thol-next-holiday-text span{color:#a5b4fc}
    body.dark-mode .thol-next-holiday-dday{background:#312e81;color:#a5b4fc}
    body.dark-mode .thol-lw-title{color:#e4e4e7}
    body.dark-mode .thol-lw-card{background:#1f2937;box-shadow:0 1px 6px rgba(0,0,0,.3);border-left-color:#6366f1}
    body.dark-mode .thol-lw-card strong{color:#e4e4e7}
    body.dark-mode .thol-lw-card span{color:#9ca3af}
    body.dark-mode .thol-cal-month{background:#1f2937;box-shadow:0 1px 8px rgba(0,0,0,.3)}
    body.dark-mode .thol-cal-month-header{background:#111827;color:#e4e4e7;border-bottom-color:#374151}
    body.dark-mode .thol-cal-month-header--current{background:linear-gradient(135deg,#4338ca,#6d28d9);color:#fff}
    body.dark-mode .thol-cal-wd{color:#6b7280}
    body.dark-mode .thol-cal-wd:first-child{color:#f87171}
    body.dark-mode .thol-cal-wd:last-child{color:#60a5fa}
    body.dark-mode .thol-cal-day{color:#d1d5db}
    body.dark-mode .thol-cal-day--weekend-sat{background:#1e3a5f;color:#60a5fa}
    body.dark-mode .thol-cal-day--weekend-sun{background:#3b1c1c;color:#f87171}
    body.dark-mode .thol-cal-day--holiday{background:#dc2626;color:#fff!important}
    body.dark-mode .thol-cal-day--today{box-shadow:0 0 0 2px #60a5fa inset;color:#60a5fa}
    body.dark-mode .thol-cal-day--today.thol-cal-day--holiday{box-shadow:0 0 0 2px #60a5fa,0 0 0 4px rgba(96,165,250,.3);color:#fff!important}
    body.dark-mode .thol-cal-tooltip{background:#e4e4e7;color:#111827}
    body.dark-mode .thol-cal-tooltip::after{border-top-color:#e4e4e7}
    body.dark-mode .thol-cal-holiday-list-title{color:#e4e4e7;border-bottom-color:#374151}
    body.dark-mode .thol-cal-hitem{background:#1f2937;box-shadow:0 1px 4px rgba(0,0,0,.3)}
    body.dark-mode .thol-cal-hdate{color:#a5b4fc}
    body.dark-mode .thol-cal-hname{color:#e4e4e7}
    body.dark-mode .thol-cal-hdday--future{background:#312e81;color:#a5b4fc}
    body.dark-mode .thol-cal-hdday--past{background:#374151;color:#6b7280}
    body.dark-mode .thol-cal-htag--sub{background:#052e16;color:#4ade80}
    body.dark-mode .thol-cal-htag--lw{background:#2e1065;color:#c4b5fd}
    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  4. Shortcode [nalkkul_holidays]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_holidays', 'nalkkul_hol_shortcode' );

function nalkkul_hol_shortcode() {
    $current_year = intval( date( 'Y' ) );
    $current_month = intval( date( 'n' ) );

    // Fetch current year
    $holidays = nalkkul_hol_fetch_year( $current_year );
    if ( is_wp_error( $holidays ) ) {
        ob_start();
        nalkkul_hol_styles();
        echo '<div class="thol-wrap"><div class="thol-error" style="text-align:center;padding:40px;color:#d32f2f">';
        echo esc_html( $holidays->get_error_message() );
        echo '</div></div>';
        return ob_get_clean();
    }

    // If November or December, also fetch next year
    $next_year_holidays = array();
    if ( $current_month >= 11 ) {
        $next = nalkkul_hol_fetch_year( $current_year + 1 );
        if ( ! is_wp_error( $next ) ) {
            $next_year_holidays = $next;
        }
    }

    // Detect long weekends
    $lw_data = nalkkul_hol_detect_long_weekends( $holidays );
    $long_weekends = $lw_data['weekends'];
    $lw_date_map = $lw_data['date_map'];

    // Count stats
    $today = date( 'Y-m-d' );
    $today_day = intval( date( 'j' ) );
    $today_month = intval( date( 'n' ) );
    $today_year = intval( date( 'Y' ) );
    $total = count( $holidays );
    $remaining = 0;
    $next_upcoming = null;

    foreach ( $holidays as $h ) {
        if ( $h['date'] >= $today ) {
            $remaining++;
            if ( $next_upcoming === null ) {
                $next_upcoming = $h;
            }
        }
    }

    // Build holiday lookup: 'M-D' => array of names
    $hol_lookup = array();
    foreach ( $holidays as $h ) {
        $key = $h['month'] . '-' . $h['day'];
        $hol_lookup[ $key ] = $h['name'];
    }

    ob_start();
    nalkkul_hol_styles();
    ?>
    <div class="thol-wrap">
        <!-- Hero -->
        <div class="thol-hero">
            <h1><?php echo esc_html( $current_year ); ?>년 공휴일</h1>
            <div class="thol-hero-stats">
                <div class="thol-hero-stat">
                    <strong><?php echo esc_html( $total ); ?>일</strong>
                    총 공휴일
                </div>
                <div class="thol-hero-stat">
                    <strong><?php echo esc_html( $remaining ); ?>일</strong>
                    남은 공휴일
                </div>
                <?php if ( $next_upcoming ) : ?>
                <div class="thol-hero-stat">
                    <strong><?php echo esc_html( $next_upcoming['name'] ); ?></strong>
                    다음 공휴일 (<?php
                        $dd = nalkkul_hol_dday( $next_upcoming['date'] );
                        if ( $dd === 0 ) {
                            echo '오늘!';
                        } else {
                            echo 'D-' . esc_html( $dd );
                        }
                    ?>)
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Next Holiday Banner -->
        <?php if ( $next_upcoming ) :
            $next_dd = nalkkul_hol_dday( $next_upcoming['date'] );
        ?>
        <div class="thol-next-holiday">
            <div class="thol-next-holiday-icon">&#x1F389;</div>
            <div class="thol-next-holiday-text">
                다음 공휴일: <span><?php echo esc_html( $next_upcoming['month'] ); ?>월 <?php echo esc_html( $next_upcoming['day'] ); ?>일 <?php echo esc_html( $next_upcoming['name'] ); ?></span>
            </div>
            <div class="thol-next-holiday-dday">
                <?php if ( $next_dd === 0 ) : ?>
                    오늘!
                <?php else : ?>
                    D-<?php echo esc_html( $next_dd ); ?>일
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Long Weekends -->
        <?php if ( ! empty( $long_weekends ) ) : ?>
        <div class="thol-lw-section">
            <div class="thol-lw-title">연휴 안내 (3일 이상 연속 휴일)</div>
            <div class="thol-lw-list">
                <?php foreach ( $long_weekends as $lw ) : ?>
                <div class="thol-lw-card">
                    <strong><?php echo esc_html( $lw['days'] ); ?>일 연휴</strong>
                    <span><?php echo esc_html( nalkkul_hol_format_date( $lw['start'] ) ); ?> ~ <?php echo esc_html( nalkkul_hol_format_date( $lw['end'] ) ); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Calendar Grid: 12 months -->
        <div class="thol-calendar-grid">
            <?php for ( $m = 1; $m <= 12; $m++ ) :
                $first_day_ts = mktime( 0, 0, 0, $m, 1, $current_year );
                $days_in_month = intval( date( 't', $first_day_ts ) );
                $start_dow = intval( date( 'w', $first_day_ts ) ); // 0=Sun
                $is_current_month = ( $m === $today_month && $current_year === $today_year );
            ?>
            <div class="thol-cal-month">
                <div class="thol-cal-month-header <?php echo $is_current_month ? 'thol-cal-month-header--current' : ''; ?>">
                    <?php echo esc_html( $m ); ?>월
                </div>
                <div class="thol-cal-weekdays">
                    <div class="thol-cal-wd">일</div>
                    <div class="thol-cal-wd">월</div>
                    <div class="thol-cal-wd">화</div>
                    <div class="thol-cal-wd">수</div>
                    <div class="thol-cal-wd">목</div>
                    <div class="thol-cal-wd">금</div>
                    <div class="thol-cal-wd">토</div>
                </div>
                <div class="thol-cal-days">
                    <?php
                    // Empty cells before 1st
                    for ( $e = 0; $e < $start_dow; $e++ ) :
                    ?>
                        <div class="thol-cal-day thol-cal-day--empty"></div>
                    <?php endfor; ?>

                    <?php for ( $d = 1; $d <= $days_in_month; $d++ ) :
                        $dow = ( $start_dow + $d - 1 ) % 7;
                        $hol_key = $m . '-' . $d;
                        $is_holiday = isset( $hol_lookup[ $hol_key ] );
                        $is_today_cell = ( $is_current_month && $d === $today_day );
                        $is_sat = ( $dow === 6 );
                        $is_sun = ( $dow === 0 );

                        $day_class = 'thol-cal-day';
                        if ( $is_holiday ) $day_class .= ' thol-cal-day--holiday';
                        elseif ( $is_sun ) $day_class .= ' thol-cal-day--weekend-sun';
                        elseif ( $is_sat ) $day_class .= ' thol-cal-day--weekend-sat';
                        if ( $is_today_cell ) $day_class .= ' thol-cal-day--today';
                    ?>
                    <div class="<?php echo esc_attr( $day_class ); ?>">
                        <?php echo esc_html( $d ); ?>
                        <?php if ( $is_holiday ) : ?>
                            <span class="thol-cal-tooltip"><?php echo esc_html( $hol_lookup[ $hol_key ] ); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>

        <!-- Holiday List below calendar -->
        <div class="thol-cal-holiday-list">
            <div class="thol-cal-holiday-list-title"><?php echo esc_html( $current_year ); ?>년 공휴일 목록</div>
            <?php foreach ( $holidays as $h ) :
                $dday = nalkkul_hol_dday( $h['date'] );
                $is_past = $dday < 0;
                $is_today_h = $dday === 0;
                $is_sub = nalkkul_hol_is_substitute( $h['name'] );
                $in_lw = isset( $lw_date_map[ $h['date'] ] );
                $dow_str = nalkkul_hol_day_of_week( $h['date'] );
            ?>
            <div class="thol-cal-hitem <?php echo $is_past ? 'thol-cal-hitem--past' : ''; ?>">
                <div class="thol-cal-hdate"><?php echo esc_html( $h['month'] ); ?>월 <?php echo esc_html( $h['day'] ); ?>일 (<?php echo esc_html( $dow_str ); ?>)</div>
                <div class="thol-cal-hname"><?php echo esc_html( $h['name'] ); ?></div>
                <?php if ( $is_sub ) : ?>
                    <span class="thol-cal-htag thol-cal-htag--sub">대체공휴일</span>
                <?php endif; ?>
                <?php if ( $in_lw ) : ?>
                    <span class="thol-cal-htag thol-cal-htag--lw">연휴</span>
                <?php endif; ?>
                <?php if ( $is_today_h ) : ?>
                    <span class="thol-cal-hdday thol-cal-hdday--today">오늘!</span>
                <?php elseif ( $is_past ) : ?>
                    <span class="thol-cal-hdday thol-cal-hdday--past"><?php echo esc_html( abs( $dday ) ); ?>일 전</span>
                <?php else : ?>
                    <span class="thol-cal-hdday thol-cal-hdday--future">D-<?php echo esc_html( $dday ); ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <?php
        // Next year section if applicable (Nov/Dec)
        if ( ! empty( $next_year_holidays ) ) :
            $ny = $current_year + 1;
            $ny_hol_lookup = array();
            foreach ( $next_year_holidays as $h ) {
                $ny_hol_lookup[ $h['month'] . '-' . $h['day'] ] = $h['name'];
            }
        ?>
        <div class="thol-hero" style="margin-top:32px">
            <h1><?php echo esc_html( $ny ); ?>년 공휴일 미리보기</h1>
            <div class="thol-hero-stats">
                <div class="thol-hero-stat">
                    <strong><?php echo esc_html( count( $next_year_holidays ) ); ?>일</strong>
                    총 공휴일
                </div>
            </div>
        </div>

        <div class="thol-calendar-grid">
            <?php for ( $m = 1; $m <= 12; $m++ ) :
                $first_day_ts = mktime( 0, 0, 0, $m, 1, $ny );
                $days_in_month = intval( date( 't', $first_day_ts ) );
                $start_dow = intval( date( 'w', $first_day_ts ) );
            ?>
            <div class="thol-cal-month">
                <div class="thol-cal-month-header"><?php echo esc_html( $m ); ?>월</div>
                <div class="thol-cal-weekdays">
                    <div class="thol-cal-wd">일</div>
                    <div class="thol-cal-wd">월</div>
                    <div class="thol-cal-wd">화</div>
                    <div class="thol-cal-wd">수</div>
                    <div class="thol-cal-wd">목</div>
                    <div class="thol-cal-wd">금</div>
                    <div class="thol-cal-wd">토</div>
                </div>
                <div class="thol-cal-days">
                    <?php for ( $e = 0; $e < $start_dow; $e++ ) : ?>
                        <div class="thol-cal-day thol-cal-day--empty"></div>
                    <?php endfor; ?>
                    <?php for ( $d = 1; $d <= $days_in_month; $d++ ) :
                        $dow = ( $start_dow + $d - 1 ) % 7;
                        $hol_key = $m . '-' . $d;
                        $is_holiday = isset( $ny_hol_lookup[ $hol_key ] );
                        $is_sat = ( $dow === 6 );
                        $is_sun = ( $dow === 0 );
                        $day_class = 'thol-cal-day';
                        if ( $is_holiday ) $day_class .= ' thol-cal-day--holiday';
                        elseif ( $is_sun ) $day_class .= ' thol-cal-day--weekend-sun';
                        elseif ( $is_sat ) $day_class .= ' thol-cal-day--weekend-sat';
                    ?>
                    <div class="<?php echo esc_attr( $day_class ); ?>">
                        <?php echo esc_html( $d ); ?>
                        <?php if ( $is_holiday ) : ?>
                            <span class="thol-cal-tooltip"><?php echo esc_html( $ny_hol_lookup[ $hol_key ] ); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
