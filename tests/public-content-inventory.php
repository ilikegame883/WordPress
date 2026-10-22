<?php
/** Isolated parser checks: php tests/public-content-inventory.php */
if ( PHP_SAPI !== 'cli' ) {
    http_response_code( 404 );
    exit;
}
define( 'WP_CLI', true );
define( 'NALKKUL_INVENTORY_LIBRARY_ONLY', true );
require dirname( __DIR__ ) . '/scripts/audit-public-content.php';

$checks = 0;
function inventory_assert( bool $value, string $message ): void {
    global $checks;
    ++$checks;
    if ( ! $value ) {
        throw new RuntimeException( $message );
    }
}
$sample = nalkkul_inventory_html( '<html><head><meta content="noindex, follow" name="ROBOTS"><link href="https://nalkkul.com/tool/" rel="canonical"></head><body><h1>도구</h1><p>[nalkkul_missing]</p><p>[i] [sshd]</p></body></html>' );
inventory_assert( 'noindex, follow' === $sample['robots'], 'Case-insensitive robots name, independent attribute order.' );
inventory_assert( 'https://nalkkul.com/tool/' === $sample['canonical'], 'Canonical extracted.' );
inventory_assert( 1 === $sample['h1_count'], 'H1 counted.' );
inventory_assert( array( 'nalkkul_missing' ) === $sample['visible_shortcode_candidates'], 'Only project namespace is a shortcode candidate.' );
$empty = nalkkul_inventory_html( '' );
inventory_assert( null === $empty['robots'], 'Missing robots is unknown, not automatically indexable.' );
inventory_assert( null === $empty['canonical'], 'Missing canonical retained as unknown.' );
inventory_assert( 0 === $empty['h1_count'], 'Empty response has no heading.' );
$encoded = nalkkul_inventory_html( '<p>&#91;nalkkul_zipcode&#93; [nalkkul_zipcode]</p>' );
inventory_assert( array( 'nalkkul_zipcode' ) === $encoded['visible_shortcode_candidates'], 'Entity-encoded brackets decoded and candidates deduplicated.' );
$hidden = nalkkul_inventory_html( '<h1>Title</h1><div hidden><h1>Hidden</h1></div>' );
inventory_assert( 2 === $hidden['h1_count'], 'Raw DOM count explicitly includes hidden headings; not a visible-UX verdict.' );
$incomplete = nalkkul_inventory_html( '<h1>Incomplete' );
inventory_assert( 1 === $incomplete['h1_count'], 'Malformed HTML does not stop inventory.' );
inventory_assert( ! function_exists( 'get_posts' ), 'Test did not bootstrap WordPress or run the inventory entry point.' );
echo "Public content inventory: {$checks} assertions passed.\n";
