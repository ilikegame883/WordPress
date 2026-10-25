<?php
/**
 * Plugin Name: Nalkkul Validated Color Text and Unit Utilities
 * Description: Three scoped script/markup corrections; original shortcode callbacks and ignored plugin files retained.
 * Version: 1.0.0
 */
if(!defined('ABSPATH')){exit;}
function nalkkul_values_tools(){return array('nalkkul_color_converter'=>array('nalkkul-color-converter','color'),'nalkkul_char_counter'=>array('nalkkul-char-counter','counter'),'nalkkul_unit_converter'=>array('nalkkul-unit-converter','unit'));}
add_filter('script_loader_src',static function($src,$handle){
    foreach(nalkkul_values_tools()as$tool){if($handle===$tool[0]){$file='utility-'.$tool[1].'.js';return add_query_arg('ver',(string)filemtime(__DIR__.'/assets/'.$file),content_url('/mu-plugins/assets/'.$file));}}
    return $src;
},110,2);
add_filter('do_shortcode_tag',static function($output,$tag){
    $tools=nalkkul_values_tools();if(!isset($tools[$tag])){return $output;}
    list($handle,$kind)=$tools[$tag];
    wp_enqueue_script('nalkkul-values-core',content_url('/mu-plugins/assets/utility-values-core.js'),array(),(string)filemtime(__DIR__.'/assets/utility-values-core.js'),true);
    $registered=wp_scripts()->registered[$handle]??null;if($registered&&!in_array('nalkkul-values-core',$registered->deps,true)){$registered->deps[]='nalkkul-values-core';}
    wp_enqueue_style('nalkkul-values',content_url('/mu-plugins/assets/utility-values.css'),array(),(string)filemtime(__DIR__.'/assets/utility-values.css'));
    if($kind!=='color'){ob_start();include __DIR__.'/templates/utility-'.$kind.'.php';return ob_get_clean();}
    return str_replace('<div class="toast" id="tg-cc-toast">','<p id="tg-cc-status" role="status" aria-live="polite">색상 값을 입력해 주세요.</p><noscript>색상 변환에는 JavaScript가 필요합니다.</noscript><div class="toast" id="tg-cc-toast">',$output);
},10,2);
add_action('template_redirect',static function(){
    if(is_page(array(412,419,420))){if(!defined('DONOTCACHEPAGE')){define('DONOTCACHEPAGE',true);}nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Accel-Expires: 0');}
},0);
