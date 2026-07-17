<?php
/**
 * Plugin Name: Thisgun Weather Widget
 * Description: Real-time weather widget using OpenWeatherMap API (Korean / Naver style)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Weather icon mapping
 * ────────────────────────────────────────────── */
function nalkkul_weather_icon( $code ) {
    $map = array(
        '01d' => '☀️',   '01n' => '🌙',
        '02d' => '⛅',    '02n' => '🌤️',
        '03d' => '☁️',   '03n' => '☁️',
        '04d' => '☁️',   '04n' => '☁️',
        '09d' => '🌧️',  '09n' => '🌧️',
        '10d' => '🌦️',  '10n' => '🌧️',
        '11d' => '⛈️',   '11n' => '⛈️',
        '13d' => '❄️',   '13n' => '❄️',
        '50d' => '🌫️',  '50n' => '🌫️',
    );
    return isset( $map[ $code ] ) ? $map[ $code ] : '🌡️';
}

/* ──────────────────────────────────────────────
 *  2. Air Quality Index mapping
 * ────────────────────────────────────────────── */
function nalkkul_aqi_info( $aqi ) {
    $map = array(
        1 => array( 'label' => '좋음',     'class' => 'tg-air-good' ),
        2 => array( 'label' => '보통',     'class' => 'tg-air-moderate' ),
        3 => array( 'label' => '나쁨',     'class' => 'tg-air-bad' ),
        4 => array( 'label' => '매우나쁨', 'class' => 'tg-air-very-bad' ),
        5 => array( 'label' => '위험',     'class' => 'tg-air-hazardous' ),
    );
    return isset( $map[ $aqi ] ) ? $map[ $aqi ] : array( 'label' => '정보없음', 'class' => 'tg-air-moderate' );
}

/* ──────────────────────────────────────────────
 *  3. Server-side API data fetch + transient cache
 * ────────────────────────────────────────────── */
function nalkkul_get_weather_data() {
    // Check API key
    if ( ! defined( 'NALKKUL_OPENWEATHER_API_KEY' ) || empty( NALKKUL_OPENWEATHER_API_KEY ) ) {
        return new WP_Error( 'no_api_key', '날씨 API 키를 설정해주세요' );
    }

    $transient_key = 'nalkkul_weather_data_v2';
    $cached = get_transient( $transient_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $key = NALKKUL_OPENWEATHER_API_KEY;
    $lat = 37.5665;
    $lon = 126.978;

    $urls = array(
        'current'  => "https://api.openweathermap.org/data/2.5/weather?lat={$lat}&lon={$lon}&appid={$key}&units=metric&lang=kr",
        'forecast' => "https://api.openweathermap.org/data/2.5/forecast?lat={$lat}&lon={$lon}&appid={$key}&units=metric&lang=kr",
        'air'      => "https://api.openweathermap.org/data/2.5/air_pollution?lat={$lat}&lon={$lon}&appid={$key}",
    );

    $responses = array();
    foreach ( $urls as $name => $url ) {
        $resp = wp_remote_get( $url, array( 'timeout' => 10 ) );
        if ( is_wp_error( $resp ) || wp_remote_retrieve_response_code( $resp ) !== 200 ) {
            // Try to return old cached data if available
            $old = get_option( 'nalkkul_weather_fallback' );
            if ( $old ) {
                return $old;
            }
            return new WP_Error( 'api_fail', '날씨 정보를 불러올 수 없습니다' );
        }
        $responses[ $name ] = json_decode( wp_remote_retrieve_body( $resp ), true );
    }

    $current  = $responses['current'];
    $forecast = $responses['forecast'];
    $air      = $responses['air'];

    // Parse current weather
    $data = array(
        'temp'        => round( $current['main']['temp'], 1 ),
        'temp_min'    => round( $current['main']['temp_min'] ),
        'temp_max'    => round( $current['main']['temp_max'] ),
        'description' => $current['weather'][0]['description'],
        'icon'        => $current['weather'][0]['icon'],
        'location'    => '서울특별시',
    );

    // Air quality
    if ( ! empty( $air['list'][0]['main']['aqi'] ) ) {
        $aqi = intval( $air['list'][0]['main']['aqi'] );
        $data['aqi'] = $aqi;
        // PM2.5 and PM10 from components
        $comp = $air['list'][0]['components'];
        $data['pm25'] = isset( $comp['pm2_5'] ) ? round( $comp['pm2_5'] ) : null;
        $data['pm10'] = isset( $comp['pm10'] ) ? round( $comp['pm10'] ) : null;

        // Determine fine dust levels based on Korean standards
        // PM10 (미세먼지): good <=30, moderate <=80, bad <=150, very bad >150
        if ( $data['pm10'] !== null ) {
            if ( $data['pm10'] <= 30 ) {
                $data['pm10_level'] = 1;
            } elseif ( $data['pm10'] <= 80 ) {
                $data['pm10_level'] = 2;
            } elseif ( $data['pm10'] <= 150 ) {
                $data['pm10_level'] = 3;
            } else {
                $data['pm10_level'] = 4;
            }
        }
        // PM2.5 (초미세먼지): good <=15, moderate <=35, bad <=75, very bad >75
        if ( $data['pm25'] !== null ) {
            if ( $data['pm25'] <= 15 ) {
                $data['pm25_level'] = 1;
            } elseif ( $data['pm25'] <= 35 ) {
                $data['pm25_level'] = 2;
            } elseif ( $data['pm25'] <= 75 ) {
                $data['pm25_level'] = 3;
            } else {
                $data['pm25_level'] = 4;
            }
        }
    }

    // Hourly forecast (next 8 slots from 3-hour forecast)
    $data['hourly'] = array();
    $now_ts = current_time( 'timestamp' );
    $today_date = date( 'Y-m-d', $now_ts );
    $count = 0;
    if ( ! empty( $forecast['list'] ) ) {
        foreach ( $forecast['list'] as $item ) {
            if ( $count >= 8 ) {
                break;
            }
            $ts = $item['dt'];
            // Only show future slots
            if ( $ts <= time() - 1800 ) {
                continue;
            }
            $local_ts = $ts + ( 9 * 3600 ); // KST = UTC+9
            $hour = intval( gmdate( 'G', $local_ts ) );
            $item_date = gmdate( 'Y-m-d', $local_ts );

            // Format time label
            if ( $item_date !== $today_date && $hour < 12 ) {
                $time_label = '내일 ' . $hour . '시';
            } else {
                $time_label = $hour . '시';
            }

            $data['hourly'][] = array(
                'time' => $time_label,
                'icon' => $item['weather'][0]['icon'],
                'temp' => round( $item['main']['temp'] ),
            );
            $count++;
        }
    }

    // Also try to get better min/max from today's forecast entries
    $today_min = $data['temp'];
    $today_max = $data['temp'];
    if ( ! empty( $forecast['list'] ) ) {
        foreach ( $forecast['list'] as $item ) {
            $local_ts = $item['dt'] + ( 9 * 3600 );
            $item_date = gmdate( 'Y-m-d', $local_ts );
            if ( $item_date === $today_date ) {
                $t = $item['main']['temp'];
                if ( $t < $today_min ) {
                    $today_min = $t;
                }
                if ( $t > $today_max ) {
                    $today_max = $t;
                }
            }
        }
    }
    $data['temp_min'] = round( $today_min );
    $data['temp_max'] = round( $today_max );

    // Store in transient (30 min) and fallback option
    $ttl = defined('NALKKUL_CACHE_WEATHER') ? NALKKUL_CACHE_WEATHER : 1800; set_transient( $transient_key, $data, $ttl );
    update_option( 'nalkkul_weather_fallback', $data, false );

    return $data;
}

/* ──────────────────────────────────────────────
 *  4. Render HTML
 * ────────────────────────────────────────────── */
function nalkkul_weather_render() {
    $data = nalkkul_get_weather_data();

    ob_start();
    ?>
    <style>
    .tg-weather{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;max-width:480px;margin:0 auto}
    .tg-weather-header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px 0}
    .tg-weather-title{font-size:16px;font-weight:700;color:#333}
    .tg-weather-location{font-size:13px;color:#666}
    .tg-weather-main{display:flex;align-items:center;padding:12px 20px;gap:16px}
    .tg-weather-icon{font-size:48px;line-height:1}
    .tg-weather-temp-wrap{display:flex;flex-direction:column}
    .tg-weather-temp{font-size:42px;font-weight:300;color:#333;line-height:1.1}
    .tg-weather-temp .degree{font-size:24px;vertical-align:top}
    .tg-weather-minmax{font-size:13px;color:#475569;margin-top:4px}
    .tg-weather-info{flex:1;text-align:right}
    .tg-weather-desc{font-size:14px;color:#555;margin-bottom:4px}
    .tg-weather-air{padding:8px 20px 12px;display:flex;gap:12px;font-size:12px;flex-wrap:wrap}
    .tg-weather-air-badge{padding:3px 10px;border-radius:12px;font-weight:600;white-space:nowrap}
    .tg-air-good{background:#e3f2fd;color:#1976d2}
    .tg-air-moderate{background:#dcfce7;color:#166534}
    .tg-air-bad{background:#ffedd5;color:#9a3412}
    .tg-air-very-bad{background:#fbe9e7;color:#d32f2f}
    .tg-air-hazardous{background:#f3e5f5;color:#7b1fa2}
    .tg-weather-forecast{border-top:1px solid #f0f0f0;display:flex;overflow-x:auto;padding:12px 10px;gap:0;scrollbar-width:none}
    .tg-weather-forecast::-webkit-scrollbar{display:none}
    .tg-weather-hour{flex:0 0 auto;text-align:center;padding:4px 12px;min-width:56px}
    .tg-weather-hour-time{font-size:12px;color:#475569;margin-bottom:6px}
    .tg-weather-hour-icon{font-size:24px;margin-bottom:4px}
    .tg-weather-hour-temp{font-size:14px;font-weight:600;color:#333}
    .tg-weather-error{padding:24px 20px;text-align:center;color:#475569;font-size:14px}
    /* Dark mode */
    body.dark-mode .tg-weather{background:#1f2937;box-shadow:0 2px 12px rgba(0,0,0,.3)}
    body.dark-mode .tg-weather-title,body.dark-mode .tg-weather-temp,body.dark-mode .tg-weather-hour-temp{color:#e4e4e7}
    body.dark-mode .tg-weather-desc{color:#a1a1aa}
    body.dark-mode .tg-weather-minmax,body.dark-mode .tg-weather-location,body.dark-mode .tg-weather-hour-time{color:#cbd5e1}
    body.dark-mode .tg-weather-forecast{border-top-color:#374151}
    body.dark-mode .tg-weather-error{color:#71717a}
    body.dark-mode .tg-air-good{background:#1e3a5f;color:#64b5f6}
    body.dark-mode .tg-air-moderate{background:#14532d;color:#bbf7d0}
    body.dark-mode .tg-air-bad{background:#7c2d12;color:#fed7aa}
    body.dark-mode .tg-air-very-bad{background:#3e1a1a;color:#ef5350}
    body.dark-mode .tg-air-hazardous{background:#2e1a3e;color:#ab47bc}
    </style>
    <div class="tg-weather">
    <?php if ( is_wp_error( $data ) ) : ?>
        <div class="tg-weather-error"><?php echo esc_html( $data->get_error_message() ); ?></div>
    <?php else : ?>
        <div class="tg-weather-header">
            <span class="tg-weather-title">날씨</span>
            <span class="tg-weather-location"><?php echo esc_html( $data['location'] ); ?></span>
        </div>
        <div class="tg-weather-main">
            <span class="tg-weather-icon"><?php echo nalkkul_weather_icon( $data['icon'] ); ?></span>
            <div class="tg-weather-temp-wrap">
                <span class="tg-weather-temp"><?php echo esc_html( $data['temp'] ); ?><span class="degree">°</span></span>
                <span class="tg-weather-minmax"><?php echo esc_html( $data['temp_min'] ); ?>° / <?php echo esc_html( $data['temp_max'] ); ?>°</span>
            </div>
            <div class="tg-weather-info">
                <div class="tg-weather-desc"><?php echo esc_html( $data['description'] ); ?></div>
            </div>
        </div>
        <?php if ( ! empty( $data['pm10'] ) || ! empty( $data['pm25'] ) ) : ?>
        <div class="tg-weather-air">
            <?php if ( ! empty( $data['pm10_level'] ) ) :
                $pm10_info = nalkkul_aqi_info( $data['pm10_level'] );
            ?>
                <span class="tg-weather-air-badge <?php echo esc_attr( $pm10_info['class'] ); ?>">미세 <?php echo esc_html( $pm10_info['label'] ); ?></span>
            <?php endif; ?>
            <?php if ( ! empty( $data['pm25_level'] ) ) :
                $pm25_info = nalkkul_aqi_info( $data['pm25_level'] );
            ?>
                <span class="tg-weather-air-badge <?php echo esc_attr( $pm25_info['class'] ); ?>">초미세 <?php echo esc_html( $pm25_info['label'] ); ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ( ! empty( $data['hourly'] ) ) : ?>
        <div class="tg-weather-forecast">
            <?php foreach ( $data['hourly'] as $hour ) : ?>
            <div class="tg-weather-hour">
                <div class="tg-weather-hour-time"><?php echo esc_html( $hour['time'] ); ?></div>
                <div class="tg-weather-hour-icon"><?php echo nalkkul_weather_icon( $hour['icon'] ); ?></div>
                <div class="tg-weather-hour-temp"><?php echo esc_html( $hour['temp'] ); ?>°</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  5. Shortcode: [nalkkul_weather]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_weather', function () {
    return nalkkul_weather_render();
} );

/* ──────────────────────────────────────────────
 *  6. WP_Widget class
 * ────────────────────────────────────────────── */
class Thisgun_Weather_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'nalkkul_weather',
            '날씨',
            array( 'description' => '실시간 날씨 위젯 (서울, OpenWeatherMap)' )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        echo nalkkul_weather_render();
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        $has_key = defined( 'NALKKUL_OPENWEATHER_API_KEY' ) && ! empty( NALKKUL_OPENWEATHER_API_KEY );
        ?>
        <p>서울 날씨를 표시합니다.</p>
        <p>API 키: <?php echo $has_key ? '<span style="color:green">설정됨 ✓</span>' : '<span style="color:red">미설정</span>'; ?></p>
        <p><small>wp-config.php에 <code>NALKKUL_OPENWEATHER_API_KEY</code> 상수를 정의하세요.</small></p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        return $new_instance;
    }
}

/* ──────────────────────────────────────────────
 *  7. Register widget
 * ────────────────────────────────────────────── */
add_action( 'widgets_init', function () {
    register_widget( 'Thisgun_Weather_Widget' );
} );

/* ──────────────────────────────────────────────
 *  8. Auto-add to sidebar-1 at position 1 (once)
 * ────────────────────────────────────────────── */
add_action( 'init', function () {
    // Only run once
    if ( get_option( 'nalkkul_weather_widget_installed' ) ) {
        return;
    }

    $sidebars = get_option( 'sidebars_widgets', array() );
    if ( ! is_array( $sidebars ) || empty( $sidebars['sidebar-1'] ) ) {
        return;
    }

    // Check if already in sidebar
    foreach ( $sidebars['sidebar-1'] as $widget_id ) {
        if ( strpos( $widget_id, 'nalkkul_weather' ) === 0 ) {
            update_option( 'nalkkul_weather_widget_installed', 1 );
            return;
        }
    }

    // Find next instance number
    $widget_settings = get_option( 'widget_nalkkul_weather', array() );
    if ( ! is_array( $widget_settings ) ) {
        $widget_settings = array();
    }

    // Get the max existing key or start at 1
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
    update_option( 'widget_nalkkul_weather', $widget_settings );

    // Insert at position 0 (top of sidebar, before auth widget)
    $widget_id = 'nalkkul_weather-' . $instance_num;
    array_unshift( $sidebars['sidebar-1'], $widget_id );
    update_option( 'sidebars_widgets', $sidebars );

    update_option( 'nalkkul_weather_widget_installed', 1 );
}, 20 );
