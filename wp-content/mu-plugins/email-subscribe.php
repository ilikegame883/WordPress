<?php
/**
 * Plugin Name: Thisgun Email Subscribe
 * Description: Email subscription banner and subscriber management
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Create the subscribers table on first load
 */
function nalkkul_email_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'email_subscribers';

    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
        return;
    }

    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL UNIQUE,
        name VARCHAR(100) DEFAULT '',
        subscribed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) DEFAULT 1
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
add_action( 'init', 'nalkkul_email_create_table' );

/* ─────────────────────────────────────────────
 * FRONTEND: Bottom slide-up banner
 * ───────────────────────────────────────────── */
function nalkkul_email_banner() {
    if ( ! is_single() ) {
        return;
    }
    // Skip tool/service pages (pages, not posts)
    if ( ! is_singular( 'post' ) ) {
        return;
    }

    $nonce = wp_create_nonce( 'nalkkul_email_subscribe' );
    ?>
    <style>
        #nalkkul-subscribe-bar {
            position: fixed;
            bottom: -200px;
            left: 0;
            right: 0;
            z-index: 99999;
            background: linear-gradient(135deg, #1e73be, #1557a0);
            color: #fff;
            padding: 14px 20px;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
            transition: bottom 0.5s cubic-bezier(0.22, 0.61, 0.36, 1);
            max-height: 80px;
            box-sizing: border-box;
        }
        #nalkkul-subscribe-bar.is-visible {
            bottom: 0;
        }
        #nalkkul-subscribe-bar .tsb-inner {
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        #nalkkul-subscribe-bar .tsb-text {
            font-size: 0.95em;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }
        #nalkkul-subscribe-bar .tsb-form {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 0;
        }
        #nalkkul-subscribe-bar .tsb-form input[type="email"] {
            flex: 1;
            min-width: 0;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            font-size: 0.9em;
            outline: none;
        }
        #nalkkul-subscribe-bar .tsb-form button {
            flex-shrink: 0;
            padding: 8px 18px;
            background: #fff;
            color: #1e73be;
            border: none;
            border-radius: 6px;
            font-size: 0.9em;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        #nalkkul-subscribe-bar .tsb-form button:hover {
            background: #e8f0fe;
        }
        #nalkkul-subscribe-bar .tsb-close {
            flex-shrink: 0;
            background: none;
            border: none;
            color: rgba(255,255,255,0.7);
            font-size: 1.3em;
            cursor: pointer;
            padding: 0 4px;
            line-height: 1;
        }
        #nalkkul-subscribe-bar .tsb-close:hover {
            color: #fff;
        }
        #nalkkul-subscribe-bar .tsb-msg {
            font-size: 0.9em;
            font-weight: 500;
        }
        @media (max-width: 600px) {
            #nalkkul-subscribe-bar {
                max-height: none;
                padding: 12px 14px;
            }
            #nalkkul-subscribe-bar .tsb-inner {
                flex-wrap: wrap;
                gap: 8px;
            }
            #nalkkul-subscribe-bar .tsb-text {
                flex: 1 1 100%;
                font-size: 0.85em;
            }
            #nalkkul-subscribe-bar .tsb-form {
                flex: 1 1 100%;
            }
            #nalkkul-subscribe-bar .tsb-close {
                position: absolute;
                top: 8px;
                right: 10px;
            }
        }
    </style>

    <div id="nalkkul-subscribe-bar" role="complementary" aria-label="이메일 구독">
        <div class="tsb-inner">
            <span class="tsb-text">매일 유용한 정보를 받아보세요!</span>
            <form class="tsb-form" id="nalkkul-subscribe-form" onsubmit="return false;">
                <input type="email" name="email" placeholder="이메일 주소" required autocomplete="email">
                <button type="submit">구독하기</button>
            </form>
            <button class="tsb-close" id="nalkkul-subscribe-close" aria-label="닫기">&times;</button>
        </div>
    </div>

    <script>
    (function(){
        var STORAGE_KEY = 'nalkkul_sub_dismiss';
        var bar = document.getElementById('nalkkul-subscribe-bar');
        var form = document.getElementById('nalkkul-subscribe-form');
        var closeBtn = document.getElementById('nalkkul-subscribe-close');

        // Check localStorage
        var dismissed = localStorage.getItem(STORAGE_KEY);
        if (dismissed) {
            var ts = parseInt(dismissed, 10);
            if (Date.now() - ts < 7 * 24 * 60 * 60 * 1000) {
                bar.remove();
                return;
            } else {
                localStorage.removeItem(STORAGE_KEY);
            }
        }

        var shown = false;
        function showBar() {
            if (shown) return;
            shown = true;
            bar.classList.add('is-visible');
        }

        // Show after 30s or 50% scroll
        var timer = setTimeout(showBar, 30000);
        window.addEventListener('scroll', function scrollCheck() {
            var scrollPct = window.scrollY / (document.documentElement.scrollHeight - window.innerHeight);
            if (scrollPct >= 0.5) {
                clearTimeout(timer);
                showBar();
                window.removeEventListener('scroll', scrollCheck);
            }
        });

        // Dismiss
        function dismiss() {
            bar.classList.remove('is-visible');
            localStorage.setItem(STORAGE_KEY, Date.now().toString());
            setTimeout(function(){ bar.remove(); }, 600);
        }
        closeBtn.addEventListener('click', dismiss);

        // Submit
        form.addEventListener('submit', function(){
            var emailInput = form.querySelector('input[type="email"]');
            var email = emailInput.value.trim();
            if (!email) return;

            var btn = form.querySelector('button');
            btn.disabled = true;
            btn.textContent = '...';

            var xhr = new XMLHttpRequest();
            xhr.open('POST', '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>');
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                try {
                    var res = JSON.parse(xhr.responseText);
                    var inner = bar.querySelector('.tsb-inner');
                    var msg = res.data || (res.success ? '구독 완료!' : '오류가 발생했습니다.');
                    inner.innerHTML = '<span class="tsb-msg">' + msg + '</span><button class="tsb-close" aria-label="닫기" onclick="this.closest(\'#nalkkul-subscribe-bar\').remove()">&times;</button>';
                    localStorage.setItem(STORAGE_KEY, Date.now().toString());
                    setTimeout(function(){
                        bar.classList.remove('is-visible');
                        setTimeout(function(){ bar.remove(); }, 600);
                    }, 3000);
                } catch(e) {
                    btn.disabled = false;
                    btn.textContent = '구독하기';
                }
            };
            xhr.onerror = function(){
                btn.disabled = false;
                btn.textContent = '구독하기';
            };
            xhr.send('action=nalkkul_subscribe&email=' + encodeURIComponent(email) + '&nonce=<?php echo $nonce; ?>');
        });
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'nalkkul_email_banner' );

/* ─────────────────────────────────────────────
 * AJAX handler
 * ───────────────────────────────────────────── */
function nalkkul_subscribe_ajax() {
    check_ajax_referer( 'nalkkul_email_subscribe', 'nonce' );

    $email = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';

    if ( ! is_email( $email ) ) {
        wp_send_json_error( '올바른 이메일 주소를 입력해주세요.' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'email_subscribers';

    // Check duplicate
    $exists = $wpdb->get_var( $wpdb->prepare(
        "SELECT id FROM {$table} WHERE email = %s",
        $email
    ) );

    if ( $exists ) {
        wp_send_json_success( '이미 구독 중입니다. 감사합니다! 😊' );
    }

    $result = $wpdb->insert( $table, array(
        'email'         => $email,
        'subscribed_at' => current_time( 'mysql' ),
        'is_active'     => 1,
    ), array( '%s', '%s', '%d' ) );

    if ( false === $result ) {
        wp_send_json_error( '오류가 발생했습니다. 다시 시도해주세요.' );
    }

    wp_send_json_success( '구독 완료! 유용한 정보를 보내드리겠습니다. 🎉' );
}
add_action( 'wp_ajax_nalkkul_subscribe', 'nalkkul_subscribe_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_subscribe', 'nalkkul_subscribe_ajax' );

/* ─────────────────────────────────────────────
 * ADMIN: Settings → 이메일 구독자
 * ───────────────────────────────────────────── */
function nalkkul_email_admin_menu() {
    add_options_page(
        '이메일 구독자',
        '이메일 구독자',
        'manage_options',
        'nalkkul-email-subscribers',
        'nalkkul_email_admin_page'
    );
}
add_action( 'admin_menu', 'nalkkul_email_admin_menu' );

function nalkkul_email_admin_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'email_subscribers';

    // Handle CSV export
    if ( isset( $_GET['nalkkul_export_csv'] ) && wp_verify_nonce( $_GET['_wpnonce'], 'nalkkul_export_csv' ) ) {
        nalkkul_export_csv();
        return;
    }

    // Handle delete
    if ( isset( $_POST['nalkkul_delete_sub'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'nalkkul_delete_sub' ) ) {
        $del_id = absint( $_POST['nalkkul_delete_sub'] );
        $wpdb->delete( $table, array( 'id' => $del_id ), array( '%d' ) );
        echo '<div class="notice notice-success"><p>삭제되었습니다.</p></div>';
    }

    $total  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE is_active = 1" );
    $page   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
    $per    = 30;
    $offset = ( $page - 1 ) * $per;
    $subs   = $wpdb->get_results( $wpdb->prepare(
        "SELECT * FROM {$table} ORDER BY subscribed_at DESC LIMIT %d OFFSET %d",
        $per, $offset
    ) );
    $total_all = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    $pages     = ceil( $total_all / $per );

    $export_url = wp_nonce_url(
        admin_url( 'options-general.php?page=nalkkul-email-subscribers&nalkkul_export_csv=1' ),
        'nalkkul_export_csv'
    );
    ?>
    <div class="wrap">
        <h1>이메일 구독자</h1>

        <div style="display:flex;gap:20px;margin:20px 0;">
            <div style="background:#fff;padding:20px 30px;border-radius:8px;border-left:4px solid #1e73be;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:2em;font-weight:700;color:#1e73be;"><?php echo number_format( $total ); ?></div>
                <div style="color:#666;font-size:0.9em;">활성 구독자</div>
            </div>
            <div style="background:#fff;padding:20px 30px;border-radius:8px;border-left:4px solid #999;box-shadow:0 1px 3px rgba(0,0,0,.1);">
                <div style="font-size:2em;font-weight:700;color:#333;"><?php echo number_format( $total_all ); ?></div>
                <div style="color:#666;font-size:0.9em;">전체 구독자</div>
            </div>
        </div>

        <p>
            <a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary">CSV 내보내기</a>
        </p>

        <table class="widefat striped" style="max-width:800px;">
            <thead>
                <tr>
                    <th>#</th>
                    <th>이메일</th>
                    <th>이름</th>
                    <th>구독일</th>
                    <th>상태</th>
                    <th>작업</th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $subs ) ) : ?>
                    <tr><td colspan="6" style="text-align:center;padding:20px;">구독자가 없습니다.</td></tr>
                <?php else : ?>
                    <?php foreach ( $subs as $idx => $sub ) : ?>
                        <tr>
                            <td><?php echo $offset + $idx + 1; ?></td>
                            <td><?php echo esc_html( $sub->email ); ?></td>
                            <td><?php echo esc_html( $sub->name ); ?></td>
                            <td><?php echo esc_html( $sub->subscribed_at ); ?></td>
                            <td><?php echo $sub->is_active ? '<span style="color:green;">활성</span>' : '<span style="color:#999;">비활성</span>'; ?></td>
                            <td>
                                <form method="post" style="display:inline;">
                                    <?php wp_nonce_field( 'nalkkul_delete_sub' ); ?>
                                    <button type="submit" name="nalkkul_delete_sub" value="<?php echo esc_attr( $sub->id ); ?>"
                                            class="button button-small" onclick="return confirm('정말 삭제하시겠습니까?');">삭제</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ( $pages > 1 ) : ?>
            <div class="tablenav" style="margin-top:10px;">
                <div class="tablenav-pages">
                    <?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
                        <?php if ( $i === $page ) : ?>
                            <span class="tablenav-pages-navspan button disabled"><?php echo $i; ?></span>
                        <?php else : ?>
                            <a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $i ) ); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function nalkkul_export_csv() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( '권한이 없습니다.' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'email_subscribers';
    $subs  = $wpdb->get_results( "SELECT email, name, subscribed_at, is_active FROM {$table} ORDER BY subscribed_at DESC" );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=email-subscribers-' . date( 'Y-m-d' ) . '.csv' );

    $output = fopen( 'php://output', 'w' );
    // UTF-8 BOM for Excel
    fprintf( $output, chr(0xEF) . chr(0xBB) . chr(0xBF) );
    fputcsv( $output, array( '이메일', '이름', '구독일', '상태' ) );

    foreach ( $subs as $sub ) {
        fputcsv( $output, array(
            $sub->email,
            $sub->name,
            $sub->subscribed_at,
            $sub->is_active ? '활성' : '비활성',
        ) );
    }

    fclose( $output );
    exit;
}
