<?php
/** wp eval-file scripts/refresh-parking-data.php — official anonymous download, no API key. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
require_once dirname(__DIR__).'/wp-content/mu-plugins/includes/parking-data.php';
$result=nalkkul_pk_refresh();
if(is_wp_error($result))WP_CLI::error($result->get_error_message());
WP_CLI::success(wp_json_encode(['source_total'=>$result['source_total'],'indexed'=>$result['indexed_count'],'invalid'=>$result['invalid_count'],'duplicates'=>$result['duplicate_count'],'cities'=>count($result['cities']),'downloaded_kst'=>nalkkul_pk_kst($result['downloaded_at']),'peak_memory_bytes'=>memory_get_peak_usage(true)],JSON_UNESCAPED_UNICODE));
