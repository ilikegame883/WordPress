<?php
/** wp eval-file tests/highway-retirement-http.php [full-surface]; includes shared retired-link scan in bus test. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
if(get_post_status(768)!=='draft'||get_post_status(823)!=='draft'||!has_action('wp_ajax_nopriv_nalkkul_hw_search','nalkkul_hw_retired_response')){WP_CLI::error('Closed highway runtime required');}
$hw_checks=0;$hw_ok=static function($v,$label)use(&$hw_checks){if(!$v){WP_CLI::error($label);}$hw_checks++;};
foreach(array(array(),array('nonce'=>'old-browser','highway'=>'경부고속도로','keyword'=>'서울'))as$input){
    $r=wp_safe_remote_post(admin_url('admin-ajax.php'),array('timeout'=>20,'redirection'=>0,'body'=>array_merge($input,array('action'=>'nalkkul_hw_search'))));
    $hw_ok(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===410,'Actual old toll search410');$j=json_decode(wp_remote_retrieve_body($r),true);
    $hw_ok(($j['success']??null)===false&&($j['data']['code']??null)==='service_retired','No success/empty masquerade');$keys=array_keys($j['data']??array());sort($keys);$hw_ok($keys===array('code','message'),'No unverified prices or distance payload');$hw_ok(str_contains((string)wp_remote_retrieve_header($r,'cache-control'),'no-store'),'No-store old result');
}
foreach(array('/highway/','/?page_id=768','/highway/embed/','/scripts/retire-highway-768-20261025.php','/tests/highway-retirement.php','/tests/highway-retirement-content.php','/tests/highway-retirement-http.php','/tests/highway-retirement-browser.php')as$path){$r=wp_safe_remote_get(home_url($path),array('timeout'=>20,'redirection'=>0));$hw_ok(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===404,'Actual404:'.$path);}
$r=wp_safe_remote_get(home_url('/wp-json/wp/v2/pages/768'),array('timeout'=>20,'redirection'=>0));$j=json_decode(wp_remote_retrieve_body($r),true);$hw_ok(wp_remote_retrieve_response_code($r)===401,'Draft REST denied401');$hw_ok(($j['code']??null)==='rest_forbidden'&&!isset($j['content'])&&!isset($j['title']),'No draft title/body');
foreach(array('nalkkul-before-highway-768-20261025.sql','highway-768-before-20261025.xml','highway-traffic-before-20261025.txt')as$name){$r=wp_safe_remote_get(home_url('/wp-content/ai-backups/'.$name),array('timeout'=>20,'redirection'=>0));$hw_ok(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===403,'Backup403:'.$name);}
foreach(array('page','post')as$type){$r=wp_safe_remote_get(home_url('/'.$type.'-sitemap.xml'),array('timeout'=>20,'redirection'=>0));$hw_ok(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)===200&&!str_contains(wp_remote_retrieve_body($r),'/highway/'),'No withdrawn highway sitemap URL');}
require __DIR__.'/bus-retirement-http.php';
WP_CLI::success("$hw_checks additional actual highway HTTP checks passed. Shared bus closure/optional full-surface scan reported separately; no approval certification.");
