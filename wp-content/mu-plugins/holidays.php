<?php
/**
 * Plugin Name: Thisgun Public Holidays (공휴일)
 * Description: 한국천문연구원 특일정보 API를 활용한 공휴일 조회 (shortcode: [thisgun_holidays])
 * Author: ThisGun
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Built-in Korean holiday data
 * ────────────────────────────────────────────── */

function thisgun_hol_builtin_data( $year ) {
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

function thisgun_hol_fetch_year( $year ) {
    $cache_key = 'thisgun_holidays_' . intval( $year );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $holidays = null;

    // Try API first if key is available
    if ( defined( 'THISGUN_DATA_GO_KR_KEY' ) && ! empty( THISGUN_DATA_GO_KR_KEY ) ) {
        $url = 'http://apis.data.go.kr/B090041/openapi/service/SpcdeInfoService/getRestDeInfo'
             . '?serviceKey=' . rawurlencode( THISGUN_DATA_GO_KR_KEY )
             . '&solYear=' . intval( $year )
             . '&numOfRows=50'
             . '&_type=json';

        $resp = wp_remote_get( $url, array( 'timeout' => 15 ) );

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
        $fallback = get_option( 'thisgun_hol_fallback_' . intval( $year ) );
        if ( $fallback ) {
            $holidays = $fallback;
        }
    }

    // Fallback to built-in data
    if ( empty( $holidays ) ) {
        $builtin = thisgun_hol_builtin_data( intval( $year ) );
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

    $ttl = defined('THISGUN_CACHE_HOLIDAYS') ? THISGUN_CACHE_HOLIDAYS : 86400; set_transient( $cache_key, $holidays, $ttl );
    update_option( 'thisgun_hol_fallback_' . intval( $year ), $holidays, false );

    return $holidays;
}

/* ──────────────────────────────────────────────
 *  2. Helper functions
 * ────────────────────────────────────────────── */

function thisgun_hol_day_of_week( $date_str ) {
    $days = array( '일', '월', '화', '수', '목', '금', '토' );
    $ts = strtotime( $date_str );
    $dow = intval( date( 'w', $ts ) );
    return $days[ $dow ];
}

function thisgun_hol_is_weekend( $date_str ) {
    $dow = intval( date( 'w', strtotime( $date_str ) ) );
    return $dow === 0 || $dow === 6;
}

function thisgun_hol_dday( $date_str ) {
    $today = new DateTime( date( 'Y-m-d' ) );
    $target = new DateTime( $date_str );
    $diff = intval( $today->diff( $target )->format( '%r%a' ) );
    return $diff;
}

function thisgun_hol_format_date( $date_str ) {
    $ts = strtotime( $date_str );
    $y = date( 'Y', $ts );
    $m = intval( date( 'n', $ts ) );
    $d = intval( date( 'j', $ts ) );
    $dow = thisgun_hol_day_of_week( $date_str );
    return $y . '년 ' . $m . '월 ' . $d . '일 (' . $dow . ')';
}

function thisgun_hol_is_substitute( $name ) {
    return strpos( $name, '대체' ) !== false;
}

/**
 * Detect long weekends (연휴): 3+ consecutive days off including weekends
 */
function thisgun_hol_detect_long_weekends( $holidays ) {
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
            if ( isset( $hol_dates[ $ds ] ) || thisgun_hol_is_weekend( $ds ) ) {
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
            if ( isset( $hol_dates[ $ds ] ) || thisgun_hol_is_weekend( $ds ) ) {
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

function thisgun_hol_styles() {
    ?>
    <style>
    .thol-wrap{max-width:900px;margin:0 auto;padding:20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}

    /* Hero */
    .thol-hero{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);border-radius:16px;padding:32px;color:#fff;text-align:center;margin-bottom:28px;box-shadow:0 4px 20px rgba(102,126,234,.3)}
    .thol-hero h1{font-size:28px;font-weight:800;margin:0 0 12px}
    .thol-hero-stats{display:flex;justify-content:center;gap:24px;flex-wrap:wrap}
    .thol-hero-stat{font-size:14px;opacity:.9}
    .thol-hero-stat strong{font-size:24px;font-weight:700;display:block;opacity:1}

    /* Long weekend banner */
    .thol-lw-section{margin-bottom:24px}
    .thol-lw-title{font-size:16px;font-weight:700;color:#333;margin-bottom:12px}
    .thol-lw-list{display:flex;gap:12px;flex-wrap:wrap}
    .thol-lw-card{background:#fff;border-radius:10px;padding:12px 18px;box-shadow:0 1px 6px rgba(0,0,0,.06);border-left:4px solid #667eea;font-size:13px}
    .thol-lw-card strong{color:#333;display:block;margin-bottom:4px;font-size:14px}
    .thol-lw-card span{color:#888}

    /* Month section */
    .thol-month{margin-bottom:28px}
    .thol-month-title{font-size:18px;font-weight:700;color:#333;margin-bottom:12px;padding-bottom:6px;border-bottom:2px solid #eee}

    /* Holiday card */
    .thol-card{display:flex;align-items:center;gap:16px;padding:16px;background:#fff;border-radius:12px;box-shadow:0 1px 6px rgba(0,0,0,.05);margin-bottom:10px;transition:transform .2s,box-shadow .2s;position:relative}
    .thol-card:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(0,0,0,.1)}
    .thol-card--upcoming{border:2px solid #667eea;background:linear-gradient(135deg,#f5f3ff,#ede9fe)}
    .thol-card--past{opacity:.55}
    .thol-card--weekend .thol-card-name{color:#999}

    .thol-card-date-box{flex-shrink:0;width:64px;height:64px;border-radius:12px;background:#f3f4f6;display:flex;flex-direction:column;align-items:center;justify-content:center}
    .thol-card--upcoming .thol-card-date-box{background:#667eea}
    .thol-card--upcoming .thol-card-day,
    .thol-card--upcoming .thol-card-dow{color:#fff!important}
    .thol-card-day{font-size:24px;font-weight:800;color:#333;line-height:1.1}
    .thol-card-dow{font-size:11px;color:#888;font-weight:500}
    .thol-card-dow--sun{color:#e53e3e}
    .thol-card-dow--sat{color:#3182ce}

    .thol-card-info{flex:1}
    .thol-card-name{font-size:16px;font-weight:700;color:#222;margin-bottom:4px}
    .thol-card-fulldate{font-size:13px;color:#888}

    .thol-card-badges{display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0}
    .thol-dday{font-size:13px;font-weight:700;padding:4px 10px;border-radius:16px;white-space:nowrap}
    .thol-dday--today{background:#667eea;color:#fff}
    .thol-dday--future{background:#e8eaf6;color:#3f51b5}
    .thol-dday--past{background:#f5f5f5;color:#999}
    .thol-tag{font-size:11px;padding:2px 8px;border-radius:8px;font-weight:500;white-space:nowrap}
    .thol-tag--weekend{background:#fff3e0;color:#f57c00}
    .thol-tag--substitute{background:#e8f5e9;color:#388e3c}
    .thol-tag--longweekend{background:#ede9fe;color:#7c3aed}
    .thol-tag--upcoming-label{background:#667eea;color:#fff;font-weight:600}

    /* Responsive */
    @media (max-width:600px){
        .thol-hero h1{font-size:22px}
        .thol-hero{padding:24px 16px}
        .thol-card{gap:12px;padding:12px}
        .thol-card-date-box{width:52px;height:52px}
        .thol-card-day{font-size:20px}
        .thol-card-name{font-size:14px}
        .thol-card-badges{gap:3px}
    }

    /* Dark mode */
    body.dark-mode .thol-hero{background:linear-gradient(135deg,#4338ca 0%,#6d28d9 100%);box-shadow:0 4px 20px rgba(67,56,202,.3)}
    body.dark-mode .thol-month-title{color:#e4e4e7;border-bottom-color:#374151}
    body.dark-mode .thol-card{background:#1f2937;box-shadow:0 1px 6px rgba(0,0,0,.3)}
    body.dark-mode .thol-card--upcoming{background:linear-gradient(135deg,#1e1b4b,#2e1065);border-color:#6366f1}
    body.dark-mode .thol-card-date-box{background:#374151}
    body.dark-mode .thol-card-day,
    body.dark-mode .thol-card-name{color:#e4e4e7}
    body.dark-mode .thol-card-fulldate{color:#9ca3af}
    body.dark-mode .thol-card-dow{color:#9ca3af}
    body.dark-mode .thol-dday--future{background:#312e81;color:#a5b4fc}
    body.dark-mode .thol-dday--past{background:#374151;color:#6b7280}
    body.dark-mode .thol-tag--weekend{background:#451a03;color:#fb923c}
    body.dark-mode .thol-tag--substitute{background:#052e16;color:#4ade80}
    body.dark-mode .thol-tag--longweekend{background:#2e1065;color:#c4b5fd}
    body.dark-mode .thol-lw-title{color:#e4e4e7}
    body.dark-mode .thol-lw-card{background:#1f2937;box-shadow:0 1px 6px rgba(0,0,0,.3);border-left-color:#6366f1}
    body.dark-mode .thol-lw-card strong{color:#e4e4e7}
    body.dark-mode .thol-lw-card span{color:#9ca3af}
    </style>
    <?php
}

/* ──────────────────────────────────────────────
 *  4. Shortcode [thisgun_holidays]
 * ────────────────────────────────────────────── */

add_shortcode( 'thisgun_holidays', 'thisgun_hol_shortcode' );

function thisgun_hol_shortcode() {
    $current_year = intval( date( 'Y' ) );
    $current_month = intval( date( 'n' ) );

    // Fetch current year
    $holidays = thisgun_hol_fetch_year( $current_year );
    if ( is_wp_error( $holidays ) ) {
        ob_start();
        thisgun_hol_styles();
        echo '<div class="thol-wrap"><div class="thol-error" style="text-align:center;padding:40px;color:#d32f2f">';
        echo esc_html( $holidays->get_error_message() );
        echo '</div></div>';
        return ob_get_clean();
    }

    // If November or December, also fetch next year
    $next_year_holidays = array();
    if ( $current_month >= 11 ) {
        $next = thisgun_hol_fetch_year( $current_year + 1 );
        if ( ! is_wp_error( $next ) ) {
            $next_year_holidays = $next;
        }
    }

    // Detect long weekends
    $lw_data = thisgun_hol_detect_long_weekends( $holidays );
    $long_weekends = $lw_data['weekends'];
    $lw_date_map = $lw_data['date_map'];

    // Count stats
    $today = date( 'Y-m-d' );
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

    // Group by month
    $by_month = array();
    foreach ( $holidays as $h ) {
        $by_month[ $h['month'] ][] = $h;
    }

    ob_start();
    thisgun_hol_styles();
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
                        $dd = thisgun_hol_dday( $next_upcoming['date'] );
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

        <!-- Long Weekends -->
        <?php if ( ! empty( $long_weekends ) ) : ?>
        <div class="thol-lw-section">
            <div class="thol-lw-title">연휴 안내 (3일 이상 연속 휴일)</div>
            <div class="thol-lw-list">
                <?php foreach ( $long_weekends as $lw ) : ?>
                <div class="thol-lw-card">
                    <strong><?php echo esc_html( $lw['days'] ); ?>일 연휴</strong>
                    <span><?php echo esc_html( thisgun_hol_format_date( $lw['start'] ) ); ?> ~ <?php echo esc_html( thisgun_hol_format_date( $lw['end'] ) ); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Monthly Sections -->
        <?php foreach ( $by_month as $month => $month_holidays ) : ?>
        <div class="thol-month">
            <div class="thol-month-title"><?php echo esc_html( $month ); ?>월</div>
            <?php foreach ( $month_holidays as $h ) :
                $dday = thisgun_hol_dday( $h['date'] );
                $is_past = $dday < 0;
                $is_today = $dday === 0;
                $is_upcoming = ( $next_upcoming && $h['date'] === $next_upcoming['date'] );
                $is_weekend = thisgun_hol_is_weekend( $h['date'] );
                $is_sub = thisgun_hol_is_substitute( $h['name'] );
                $dow_str = thisgun_hol_day_of_week( $h['date'] );
                $dow_num = intval( date( 'w', strtotime( $h['date'] ) ) );
                $in_lw = isset( $lw_date_map[ $h['date'] ] );

                $card_class = 'thol-card';
                if ( $is_upcoming ) $card_class .= ' thol-card--upcoming';
                elseif ( $is_past ) $card_class .= ' thol-card--past';
                if ( $is_weekend ) $card_class .= ' thol-card--weekend';
            ?>
            <div class="<?php echo esc_attr( $card_class ); ?>">
                <div class="thol-card-date-box">
                    <span class="thol-card-day"><?php echo esc_html( $h['day'] ); ?></span>
                    <span class="thol-card-dow <?php echo $dow_num === 0 ? 'thol-card-dow--sun' : ( $dow_num === 6 ? 'thol-card-dow--sat' : '' ); ?>">
                        <?php echo esc_html( $dow_str ); ?>
                    </span>
                </div>
                <div class="thol-card-info">
                    <div class="thol-card-name"><?php echo esc_html( $h['name'] ); ?></div>
                    <div class="thol-card-fulldate"><?php echo esc_html( thisgun_hol_format_date( $h['date'] ) ); ?></div>
                </div>
                <div class="thol-card-badges">
                    <?php if ( $is_upcoming ) : ?>
                        <span class="thol-tag thol-tag--upcoming-label">다음 공휴일</span>
                    <?php endif; ?>

                    <?php if ( $is_today ) : ?>
                        <span class="thol-dday thol-dday--today">오늘!</span>
                    <?php elseif ( $is_past ) : ?>
                        <span class="thol-dday thol-dday--past"><?php echo esc_html( abs( $dday ) ); ?>일 지남</span>
                    <?php else : ?>
                        <span class="thol-dday thol-dday--future">D-<?php echo esc_html( $dday ); ?></span>
                    <?php endif; ?>

                    <?php if ( $is_weekend ) : ?>
                        <span class="thol-tag thol-tag--weekend">주말</span>
                    <?php endif; ?>

                    <?php if ( $is_sub ) : ?>
                        <span class="thol-tag thol-tag--substitute">대체공휴일</span>
                    <?php endif; ?>

                    <?php if ( $in_lw ) : ?>
                        <span class="thol-tag thol-tag--longweekend">연휴</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>

        <?php
        // Next year section if applicable
        if ( ! empty( $next_year_holidays ) ) :
            $ny = $current_year + 1;
            $ny_by_month = array();
            foreach ( $next_year_holidays as $h ) {
                $ny_by_month[ $h['month'] ][] = $h;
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

        <?php foreach ( $ny_by_month as $month => $month_holidays ) : ?>
        <div class="thol-month">
            <div class="thol-month-title"><?php echo esc_html( $ny . '년 ' . $month ); ?>월</div>
            <?php foreach ( $month_holidays as $h ) :
                $dow_str = thisgun_hol_day_of_week( $h['date'] );
                $dow_num = intval( date( 'w', strtotime( $h['date'] ) ) );
                $dday = thisgun_hol_dday( $h['date'] );
                $is_weekend = thisgun_hol_is_weekend( $h['date'] );
                $is_sub = thisgun_hol_is_substitute( $h['name'] );
            ?>
            <div class="thol-card">
                <div class="thol-card-date-box">
                    <span class="thol-card-day"><?php echo esc_html( $h['day'] ); ?></span>
                    <span class="thol-card-dow <?php echo $dow_num === 0 ? 'thol-card-dow--sun' : ( $dow_num === 6 ? 'thol-card-dow--sat' : '' ); ?>">
                        <?php echo esc_html( $dow_str ); ?>
                    </span>
                </div>
                <div class="thol-card-info">
                    <div class="thol-card-name"><?php echo esc_html( $h['name'] ); ?></div>
                    <div class="thol-card-fulldate"><?php echo esc_html( thisgun_hol_format_date( $h['date'] ) ); ?></div>
                </div>
                <div class="thol-card-badges">
                    <span class="thol-dday thol-dday--future">D-<?php echo esc_html( $dday ); ?></span>
                    <?php if ( $is_weekend ) : ?>
                        <span class="thol-tag thol-tag--weekend">주말</span>
                    <?php endif; ?>
                    <?php if ( $is_sub ) : ?>
                        <span class="thol-tag thol-tag--substitute">대체공휴일</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
