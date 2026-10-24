<?php
/** wp eval-file tests/post-1068-retirement.php; no live financial API or mutation. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$checks = 0; $ok = static function ( $v, $message ) use ( &$checks ) { $checks++; if ( ! $v ) { WP_CLI::error( $message ); } };
$p = get_post( 1068 );
$ok( $p && $p->post_status === 'draft', '1068 no longer publicly published' );
$ok( $p->post_title === '4월 14일 KOSPI 2.74% 급등 — 삼성전자·SK하이닉스 기술적 분석과 향후 전망', 'Original title retained' );
$ok( rawurldecode( $p->post_name ) === '4월-14일-kospi-2-74-급등-삼성전자·sk하이닉스-기술적-분석과', 'Original slug retained' );
$ok( hash( 'sha256', $p->post_content ) === '9914a1318487016af72180f3a2abf53704444c290b3871fbc588bb8e94764098', 'Original data/narrative retained privately, not rewritten as verified' );
$ok( get_post_meta( 1068, '_yoast_wpseo_meta-robots-noindex', true ) === '1', 'Existing noindex retained, not the unpublishing mechanism' );
$doc = new DOMDocument(); @$doc->loadHTML( '<?xml encoding="UTF-8">' . $p->post_content ); $x = new DOMXPath( $doc );
$rows = $x->query( '(//table)[2]/tbody/tr' ); $prices = array();
foreach ( $rows as $row ) { $cells = $row->getElementsByTagName( 'td' ); $prices[ trim( $cells[0]->textContent ) ] = (int) preg_replace( '/[^0-9]/', '', $cells[1]->textContent ); }
$ok( str_contains( $p->post_content, '이후 이틀 연속 조정을' ), 'Actual disputed consecutive-decline statement retained in original' );
$ok( $prices['4/9'] < $prices['4/8'] && $prices['4/10'] > $prices['4/9'], 'Original table contradicts claimed two consecutive declines after4/8' );
$ok( round( ( $prices['4/13'] / $prices['4/7'] - 1 ) * 100, 2 ) === 2.29, 'Some original arithmetic is internally consistent; do not label all prices fake' );
foreach ( array( 'nalkkul-before-post-1068-20261024.sql', 'post-1068-before-20261024.xml' ) as $file ) { $path = WP_CONTENT_DIR . '/ai-backups/' . $file; $ok( is_file( $path ) && filesize( $path ) > 1000 && ( fileperms( $path ) & 0777 ) === 0600, 'Private original backup ' . $file ); }
$xml = simplexml_load_file( WP_CONTENT_DIR . '/ai-backups/post-1068-before-20261024.xml', SimpleXMLElement::class, LIBXML_NONET ); $items = $xml->channel->item;
$ok( count( $items ) === 1 && (int) $items[0]->children( 'http://wordpress.org/export/1.2/' )->post_id === 1068, 'One target original in WXR' );
$ok( (string) $items[0]->children( 'http://wordpress.org/export/1.2/' )->status === 'publish', 'Original publish status preserved in WXR' );
$ok( hash( 'sha256', (string) $items[0]->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ) === hash( 'sha256', $p->post_content ), 'Backup body equals untouched original' );
foreach ( array( 693 => '946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5', 16 => 'fd66733c6325b28425a39780dc0a466858b46854d44a265ff645c436e065c975', 654 => 'a8f3a922445a87d028e157008cf4757064c227437e1aed6c39760ce5800f8098' ) as $id => $hash ) { $ok( get_post_status( $id ) === ( $id === 693 ? 'draft' : 'publish' ) && hash( 'sha256', get_post_field( 'post_content', $id ) ) === $hash, 'Original body retained;693 now authorized draft ' . $id ); }
$dashboard = WP_CONTENT_DIR . '/ai-backups/stock-analysis-before-retirement-20261024.txt';
$proc = proc_open( array( 'git', 'show', '82604338a3:wp-content/mu-plugins/stock-analysis.php' ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes, ABSPATH );
$original_code = stream_get_contents( $pipes[1] ); fclose( $pipes[1] ); fclose( $pipes[2] ); $exit = proc_close( $proc );
$ok( $exit === 0 && hash( 'sha256', $original_code ) === hash_file( 'sha256', $dashboard ), 'Pre-withdrawal dashboard implementation preserved; authorized runtime gates covered by stock-retirement.php' );
WP_CLI::success( "$checks original/withdrawal assertions; no financial provider calls or intentional DB writes." );
