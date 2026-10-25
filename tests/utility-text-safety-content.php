<?php
/** wp eval-file tests/utility-text-safety-content.php — readonly contracts; no provider or intentional DB writes. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){if(!$v){WP_CLI::error($m);}++$checks;};
foreach(array(417=>array('D-day 계산기','dday-calculator','dday','052ee4ee9b1ed19e7cd9afa12497686b7c3832f59846867b67514969fa34e058'),418=>array('학점 계산기','gpa-calculator','gpa','3adce31b45965b90fe9ec3f77b4dee2b8e72390d3b51bbb13071ad3a720d2771'))as$id=>$data){
    list($title,$slug,$asset,$sha)=$data;$p=get_post($id);
    $ok($p&&$p->post_title===$title&&$p->post_name===$slug&&$p->post_status==='publish','Original title/URL/publish'.$id);
    $ok(get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)==='1','Original noindex'.$id);
    $original=WP_CONTENT_DIR.'/plugins/thisgun-tools/assets/'.$asset.'-calc.js';$backup=WP_CONTENT_DIR.'/ai-backups/'.$asset.'-input-before-20261025.txt';
    $ok(hash_file('sha256',$original)===$sha,'Original ignored JS unchanged'.$id);
    $ok(hash_file('sha256',$backup)===$sha&&(fileperms($backup)&0777)===0600,'Private exact original backup'.$id);
    $target=content_url('/mu-plugins/assets/utility-safe-'.$asset.'.js');$actual=apply_filters('script_loader_src',content_url('/plugins/thisgun-tools/assets/'.$asset.'-calc.js'),'nalkkul-'.$asset.'-calc');
    $ok(str_starts_with($actual,$target.'?'),'Correct scoped asset'.$id);
    parse_str(wp_parse_url($actual,PHP_URL_QUERY),$q);$ok(($q['ver']??'')===(string)filemtime(WP_CONTENT_DIR.'/mu-plugins/assets/utility-safe-'.$asset.'.js'),'Filemtime version'.$id);
    $callback=$GLOBALS['shortcode_tags']['nalkkul_'.$asset.'_calc'];$ok(is_array($callback)&&get_class($callback[0])==='Thisgun_Tools','Original renderer retained'.$id);
}
// Unit/counter handles now have their own explicitly tested utility-values overrides.
foreach(array('nalkkul-bmi-calc','nalkkul-unrelated-example','nalkkul-unknown-tool','nalkkul-password-gen','nalkkul-qrcode-gen')as$handle){$url=content_url('/plugins/original-example.js?ver=1');$ok(apply_filters('script_loader_src',$url,$handle)===$url,'Unrelated handle unchanged '.$handle);}
$ok(get_post_status(693)==='draft'&&hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 original');
$ok(hash_file('sha256',WP_CONTENT_DIR.'/plugins/thisgun-tools/thisgun-tools.php')==='244f2a2cecc698841d3b099e56f8361539e22056635f3ac731ff5c568837b5db','Legacy main plugin unchanged');
WP_CLI::success("$checks utility-text contracts; no provider call or intentional DB writes. Scope is text safety, not full tool/AdSense certification.");
