<?php
/** Follow-up discovered in actual browser: remove exactly one block7 recommendation. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { http_response_code( 404 ); exit; }
$backup = WP_CONTENT_DIR . '/ai-backups/nalkkul-before-stock-retirement-20261024.sql';
if ( ! is_file( $backup ) || filesize( $backup ) !== 38401978 || ( fileperms( $backup ) & 0777 ) !== 0600 ) { WP_CLI::error( 'Original DB backup required before option change.' ); }
if ( get_post_status( 693 ) !== 'draft' || get_post_status( 669 ) !== 'draft' ) { WP_CLI::error( 'Service withdrawal required first.' ); }
$widgets = get_option( 'widget_block' );
if ( hash( 'sha256', serialize( $widgets ) ) !== 'c4e88697f32eb6e842c67b383990a63417a77da06ded3d4dbdb9be4663f5036c' ) { WP_CLI::error( 'Original widget settings changed.' ); }
$old = '<li><a href="/stock-analysis/">주식 분석 대시보드</a></li>';
if ( substr_count( $widgets[7]['content'], $old ) !== 1 ) { WP_CLI::error( 'Expected one block7 link.' ); }
$widgets[7]['content'] = str_replace( $old, '', $widgets[7]['content'] );
if ( ! in_array( 'apply', $args ?? array(), true ) ) { WP_CLI::success( 'Dry run: one block7 link only, other widget values preserved.' ); return; }
update_option( 'widget_block', $widgets );
if ( get_option( 'widget_block' ) !== $widgets ) { WP_CLI::error( 'Widget readback mismatch.' ); }
WP_CLI::success( 'One obsolete sidebar block7 recommendation removed; other widget values retained.' );
