<?php
/**
 * Plugin Name: Thisgun Sidebar Widgets
 * Description: Popular tools quick links and popular posts widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Popular Tools Widget
 */
class Thisgun_Tools_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'thisgun_tools',
            '인기 도구 바로가기',
            array( 'description' => '인기 도구/서비스 바로가기 링크 그리드' )
        );
    }

    public function widget( $args, $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '🔥 인기 도구';

        $tools = array(
            array( 'icon' => '🔮', 'label' => '타로',        'url' => '/tarot/' ),
            array( 'icon' => '🏛️', 'label' => '사주',        'url' => '/saju/' ),
            array( 'icon' => '💕', 'label' => '궁합',        'url' => '/gunghap/' ),
            array( 'icon' => '🧠', 'label' => 'MBTI',       'url' => '/mbti-test/' ),
            array( 'icon' => '💰', 'label' => '연봉 계산기', 'url' => '/salary-calculator/' ),
            array( 'icon' => '📱', 'label' => 'QR코드',     'url' => '/qr-generator/' ),
        );

        echo $args['before_widget'];
        ?>
        <style>
            .thisgun-tools-title {
                font-size: 1.1em;
                font-weight: 700;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 2px solid #1e73be;
            }
            .thisgun-tools-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
            }
            .thisgun-tools-grid a {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 12px 6px;
                background: #f8f9fa;
                border-radius: 8px;
                text-decoration: none;
                color: #333;
                font-size: 0.85em;
                font-weight: 500;
                transition: all 0.2s ease;
                border: 1px solid #e9ecef;
            }
            .thisgun-tools-grid a:hover {
                background: #1e73be;
                color: #fff;
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(30,115,190,0.25);
                border-color: #1e73be;
            }
            .thisgun-tools-grid a .ttg-icon {
                font-size: 1.5em;
                margin-bottom: 4px;
                line-height: 1;
            }
            .thisgun-tools-grid a .ttg-label {
                line-height: 1.2;
                text-align: center;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }
        </style>
        <div class="thisgun-tools-title"><?php echo esc_html( $title ); ?></div>
        <div class="thisgun-tools-grid">
            <?php foreach ( $tools as $tool ) : ?>
                <a href="<?php echo esc_url( $tool['url'] ); ?>">
                    <span class="ttg-icon"><?php echo $tool['icon']; ?></span>
                    <span class="ttg-label"><?php echo esc_html( $tool['label'] ); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '🔥 인기 도구';
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">제목:</label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
                   type="text" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        $instance          = array();
        $instance['title'] = sanitize_text_field( $new_instance['title'] );
        return $instance;
    }
}

/**
 * Popular Posts Widget
 */
class Thisgun_Popular_Posts_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'thisgun_popular',
            '인기 글',
            array( 'description' => '최근 인기 글 목록 (댓글 수 기준)' )
        );
    }

    public function widget( $args, $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '📈 인기 글';
        $count = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 5;

        // Try comment_count first, fall back to recent
        $posts = get_posts( array(
            'posts_per_page' => $count,
            'orderby'        => 'comment_count',
            'order'          => 'DESC',
            'post_status'    => 'publish',
            'post_type'      => 'post',
        ) );

        // If all have 0 comments, show recent instead
        $has_comments = false;
        foreach ( $posts as $p ) {
            if ( $p->comment_count > 0 ) {
                $has_comments = true;
                break;
            }
        }
        if ( ! $has_comments ) {
            $posts = get_posts( array(
                'posts_per_page' => $count,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'post_status'    => 'publish',
                'post_type'      => 'post',
            ) );
        }

        if ( empty( $posts ) ) {
            return;
        }

        echo $args['before_widget'];
        ?>
        <style>
            .thisgun-popular-title {
                font-size: 1.1em;
                font-weight: 700;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 2px solid #1e73be;
            }
            .thisgun-popular-list {
                list-style: none;
                margin: 0;
                padding: 0;
            }
            .thisgun-popular-list li {
                margin-bottom: 10px;
                padding-bottom: 10px;
                border-bottom: 1px solid #eee;
            }
            .thisgun-popular-list li:last-child {
                margin-bottom: 0;
                padding-bottom: 0;
                border-bottom: none;
            }
            .thisgun-popular-list li a {
                display: flex;
                align-items: flex-start;
                gap: 10px;
                text-decoration: none;
                color: #333;
                transition: color 0.2s;
            }
            .thisgun-popular-list li a:hover {
                color: #1e73be;
            }
            .thisgun-popular-list .tpl-num {
                flex-shrink: 0;
                width: 24px;
                height: 24px;
                background: #1e73be;
                color: #fff;
                border-radius: 50%;
                font-size: 0.75em;
                font-weight: 700;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-top: 2px;
            }
            .thisgun-popular-list .tpl-content {
                flex: 1;
                min-width: 0;
            }
            .thisgun-popular-list .tpl-title {
                font-size: 0.9em;
                font-weight: 500;
                line-height: 1.4;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            .thisgun-popular-list .tpl-meta {
                font-size: 0.75em;
                color: #999;
                margin-top: 2px;
            }
        </style>
        <div class="thisgun-popular-title"><?php echo esc_html( $title ); ?></div>
        <ul class="thisgun-popular-list">
            <?php
            $i = 0;
            foreach ( $posts as $p ) :
                $i++;
                $date = get_the_date( 'n/j', $p );
                $cats  = get_the_category( $p->ID );
                $cat   = ! empty( $cats ) ? $cats[0]->name : '';
                ?>
                <li>
                    <a href="<?php echo esc_url( get_permalink( $p ) ); ?>">
                        <span class="tpl-num"><?php echo $i; ?></span>
                        <span class="tpl-content">
                            <span class="tpl-title"><?php echo esc_html( $p->post_title ); ?></span>
                            <span class="tpl-meta"><?php echo esc_html( $date ); ?><?php echo $cat ? ' · ' . esc_html( $cat ) : ''; ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
        echo $args['after_widget'];
    }

    public function form( $instance ) {
        $title = ! empty( $instance['title'] ) ? $instance['title'] : '📈 인기 글';
        $count = ! empty( $instance['count'] ) ? absint( $instance['count'] ) : 5;
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">제목:</label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
                   type="text" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>">표시할 글 수:</label>
            <input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"
                   name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>"
                   type="number" min="1" max="10" value="<?php echo esc_attr( $count ); ?>">
        </p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        $instance          = array();
        $instance['title'] = sanitize_text_field( $new_instance['title'] );
        $instance['count'] = absint( $new_instance['count'] );
        return $instance;
    }
}

/**
 * Auth Widget - 로그인/회원가입 or 프로필
 */
class Thisgun_Auth_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'thisgun_auth',
            '로그인/회원가입',
            array( 'description' => '로그인/회원가입 버튼 또는 사용자 프로필' )
        );
    }

    public function widget( $args, $instance ) {
        echo $args['before_widget'];
        ?>
        <style>
            .tg-auth-widget { padding: 20px; text-align: center; }
            .tg-auth-widget .tg-aw-title { font-size: 1em; font-weight: 700; margin-bottom: 14px; color: #333; }
            .tg-auth-widget .tg-aw-btns { display: flex; gap: 10px; }
            .tg-auth-widget .tg-aw-btn {
                flex: 1; display: block; padding: 12px 0; border-radius: 8px;
                font-size: 14px; font-weight: 700; text-decoration: none;
                text-align: center; transition: all 0.2s;
            }
            .tg-auth-widget .tg-aw-login {
                background: #3498db; color: #fff !important;
            }
            .tg-auth-widget .tg-aw-login:hover { background: #2980b9; }
            .tg-auth-widget .tg-aw-register {
                background: #e74c3c; color: #fff !important;
            }
            .tg-auth-widget .tg-aw-register:hover { background: #c0392b; }
            .tg-auth-widget .tg-aw-desc {
                font-size: 12px; color: #999; margin-top: 10px;
            }
            /* 로그인 후 프로필 */
            .tg-auth-widget .tg-aw-profile { display: flex; align-items: center; gap: 12px; text-align: left; }
            .tg-auth-widget .tg-aw-avatar {
                width: 48px; height: 48px; border-radius: 50%;
                border: 2px solid #3498db; flex-shrink: 0;
            }
            .tg-auth-widget .tg-aw-info { flex: 1; min-width: 0; }
            .tg-auth-widget .tg-aw-name {
                font-weight: 700; font-size: 14px; color: #333;
                white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }
            .tg-auth-widget .tg-aw-email {
                font-size: 11px; color: #999; margin-top: 2px;
                white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            }
            .tg-auth-widget .tg-aw-links {
                display: flex; gap: 8px; margin-top: 12px;
            }
            .tg-auth-widget .tg-aw-link {
                flex: 1; display: block; padding: 8px 0; border-radius: 6px;
                font-size: 12px; font-weight: 600; text-decoration: none;
                text-align: center; transition: all 0.2s;
            }
            .tg-auth-widget .tg-aw-profile-link {
                background: #f0f4f8; color: #3498db !important;
            }
            .tg-auth-widget .tg-aw-profile-link:hover { background: #3498db; color: #fff !important; }
            .tg-auth-widget .tg-aw-logout-link {
                background: #fdf2f2; color: #e74c3c !important;
            }
            .tg-auth-widget .tg-aw-logout-link:hover { background: #e74c3c; color: #fff !important; }
        </style>
        <div class="tg-auth-widget">
        <?php if ( is_user_logged_in() ) :
            $user = wp_get_current_user();
            $avatar = get_avatar_url( $user->ID, array( 'size' => 96 ) );
        ?>
            <div class="tg-aw-profile">
                <img src="<?php echo esc_url( $avatar ); ?>" alt="" class="tg-aw-avatar">
                <div class="tg-aw-info">
                    <div class="tg-aw-name"><?php echo esc_html( $user->display_name ); ?>님</div>
                    <div class="tg-aw-email"><?php echo esc_html( $user->user_email ); ?></div>
                </div>
            </div>
            <div class="tg-aw-links">
                <a href="<?php echo esc_url( home_url( '/my-profile/' ) ); ?>" class="tg-aw-link tg-aw-profile-link">👤 내 프로필</a>
                <a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="tg-aw-link tg-aw-logout-link">🚪 로그아웃</a>
            </div>
        <?php else : ?>
            <div class="tg-aw-title">👋 환영합니다!</div>
            <div class="tg-aw-btns">
                <a href="<?php echo esc_url( home_url( '/login/' ) ); ?>" class="tg-aw-btn tg-aw-login">로그인</a>
                <a href="<?php echo esc_url( home_url( '/register/' ) ); ?>" class="tg-aw-btn tg-aw-register">회원가입</a>
            </div>
            <div class="tg-aw-desc">회원가입하면 기록이 저장됩니다</div>
        <?php endif; ?>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form( $instance ) {}
    public function update( $new_instance, $old_instance ) { return $new_instance; }
}

/**
 * Register widgets
 */
add_action( 'widgets_init', function () {
    register_widget( 'Thisgun_Tools_Widget' );
    register_widget( 'Thisgun_Popular_Posts_Widget' );
    register_widget( 'Thisgun_Auth_Widget' );
} );
