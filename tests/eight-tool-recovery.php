<?php
/** wp eval-file tests/eight-tool-recovery.php — read-only deployed-object checks. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0;
$assert = function ( $condition, $message ) use ( &$checks ) {
    ++$checks;
    if ( ! $condition ) WP_CLI::error( $message );
};
foreach ( array( 564, 565, 566, 679, 681, 687 ) as $id ) {
    $post = get_post( $id );
    $assert( $post && 'draft' === $post->post_status, "Page $id preserved as draft." );
    $assert( '1' === get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), "Page $id remains noindex." );
    $assert( '' !== $post->post_content, "Page $id body retained, not deleted." );
}
foreach ( array( 669 => '669-stock-price.php', 673 => '673-zipcode.php' ) as $id => $file ) {
    $post = get_post( $id );
    $source = require dirname( __DIR__ ) . '/content/pages/' . $file;
    $assert( ( $id === 669 ? 'draft' : 'publish' ) === $post->post_status, "Page $id follows current owner disposition (669 withdrawn)." );
    $assert( $source === $post->post_content, "Page $id matches reviewed source." );
    $assert( '1' === get_post_meta( $id, '_yoast_wpseo_meta-robots-noindex', true ), "Page $id was not promoted into search." );
    preg_match_all( '/\[(nalkkul_[a-zA-Z0-9_]+)\b/', $source, $matches );
    $assert( 1 === count( $matches[1] ) && shortcode_exists( $matches[1][0] ), "Page $id has one registered tool." );
}
$article = get_post( 1092 );
$assert( 'publish' === $article->post_status, 'Owner article remains published.' );
$assert( str_contains( $article->post_content, 'href="https://www.0404.go.kr/">외교부 해외안전여행</a>' ), 'Travel reference points to official provider.' );
$assert( ! str_contains( $article->post_content, 'https://nalkkul.com/travel-safety/' ), 'Retired tool reference removed from owner article.' );
$missing = array();
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'numberposts' => -1, 'suppress_filters' => true ) ) as $post ) {
    preg_match_all( '/\[(nalkkul_[a-zA-Z0-9_]+)\b/', $post->post_content, $matches );
    foreach ( $matches[1] as $tag ) if ( ! shortcode_exists( $tag ) ) $missing[] = $post->ID;
}
$assert( array() === $missing, 'No unregistered project shortcode remains in published post/page bodies.' );
WP_CLI::success( "$checks assertions passed; no API requests or database writes." );
