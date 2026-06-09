<?php
/**
 * Plugin Name: Thisgun Related Posts
 * Description: Shows related posts at the bottom of single blog posts
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function nalkkul_related_posts_indexable_meta_query() {
    return array(
        'relation' => 'OR',
        array(
            'key'     => '_yoast_wpseo_meta-robots-noindex',
            'compare' => 'NOT EXISTS',
        ),
        array(
            'key'     => '_yoast_wpseo_meta-robots-noindex',
            'value'   => '1',
            'compare' => '!=',
        ),
    );
}

function nalkkul_related_posts_content( $content ) {
    if ( ! is_single() || ! is_singular( 'post' ) || ! is_main_query() ) {
        return $content;
    }

    // Avoid infinite loops with nested the_content calls
    static $running = false;
    if ( $running ) {
        return $content;
    }
    $running = true;

    $post_id    = get_the_ID();
    $noindex    = get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );

    if ( '1' === (string) $noindex ) {
        $running = false;
        return $content;
    }

    $categories = get_the_category( $post_id );
    $cat_ids    = array();
    foreach ( $categories as $cat ) {
        $cat_ids[] = $cat->term_id;
    }

    $related = array();

    // Try same category posts first
    if ( ! empty( $cat_ids ) ) {
        $related = get_posts( array(
            'posts_per_page' => 3,
            'post_status'    => 'publish',
            'post_type'      => 'post',
            'category__in'   => $cat_ids,
            'post__not_in'   => array( $post_id ),
            'meta_query'     => nalkkul_related_posts_indexable_meta_query(),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
    }

    // Fall back to recent posts
    if ( count( $related ) < 3 ) {
        $exclude = array( $post_id );
        foreach ( $related as $r ) {
            $exclude[] = $r->ID;
        }
        $more = get_posts( array(
            'posts_per_page' => 3 - count( $related ),
            'post_status'    => 'publish',
            'post_type'      => 'post',
            'post__not_in'   => $exclude,
            'meta_query'     => nalkkul_related_posts_indexable_meta_query(),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
        $related = array_merge( $related, $more );
    }

    if ( empty( $related ) ) {
        $running = false;
        return $content;
    }

    ob_start();
    ?>
    <style>
        .nalkkul-related {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #e9ecef;
        }
        .nalkkul-related-title {
            font-size: 1.2em;
            font-weight: 700;
            margin-bottom: 16px;
            color: #333;
        }
        .nalkkul-related-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
        .nalkkul-related-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 18px 16px;
            transition: all 0.2s ease;
            border: 1px solid #e9ecef;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .nalkkul-related-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.1);
            border-color: #1e73be;
        }
        .nalkkul-related-card .trc-cat {
            display: inline-block;
            font-size: 0.7em;
            font-weight: 600;
            color: #1e73be;
            background: rgba(30,115,190,0.1);
            padding: 2px 8px;
            border-radius: 4px;
            margin-bottom: 8px;
        }
        .nalkkul-related-card .trc-title {
            font-size: 0.95em;
            font-weight: 600;
            line-height: 1.4;
            margin-bottom: 6px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            color: #333;
        }
        .nalkkul-related-card:hover .trc-title {
            color: #1e73be;
        }
        .nalkkul-related-card .trc-excerpt {
            font-size: 0.8em;
            color: #888;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        @media (max-width: 600px) {
            .nalkkul-related-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
    </style>
    <div class="nalkkul-related">
        <div class="nalkkul-related-title">📌 관련 글 추천</div>
        <div class="nalkkul-related-grid">
            <?php foreach ( $related as $rp ) :
                $cats    = get_the_category( $rp->ID );
                $cat     = ! empty( $cats ) ? $cats[0]->name : '';
                $excerpt = wp_strip_all_tags( $rp->post_excerpt ?: $rp->post_content );
                $excerpt = mb_strimwidth( $excerpt, 0, 40, '...' );
                ?>
                <a class="nalkkul-related-card" href="<?php echo esc_url( get_permalink( $rp ) ); ?>">
                    <?php if ( $cat ) : ?>
                        <span class="trc-cat"><?php echo esc_html( $cat ); ?></span>
                    <?php endif; ?>
                    <div class="trc-title"><?php echo esc_html( $rp->post_title ); ?></div>
                    <div class="trc-excerpt"><?php echo esc_html( $excerpt ); ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
    $html = ob_get_clean();

    $running = false;
    return $content . $html;
}
add_filter( 'the_content', 'nalkkul_related_posts_content', 20 );
