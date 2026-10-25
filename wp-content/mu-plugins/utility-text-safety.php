<?php
/**
 * Plugin Name: Nalkkul Utility Text Safety
 * Description: Treat D-day and GPA names as text, not HTML. Original calculator/storage behavior is otherwise retained.
 * Version: 1.0.0
 */
if(!defined('ABSPATH')){exit;}

add_filter('script_loader_src',function($src,$handle){
    $assets=array('nalkkul-dday-calc'=>'dday','nalkkul-gpa-calc'=>'gpa');
    if(!isset($assets[$handle])){return $src;}
    $file='utility-safe-'.$assets[$handle].'.js';
    return add_query_arg('ver',(string)filemtime(__DIR__.'/assets/'.$file),content_url('/mu-plugins/assets/'.$file));
},100,2);

add_action('template_redirect',function(){
    if(is_page(array(417,418))){
        if(!defined('DONOTCACHEPAGE')){define('DONOTCACHEPAGE',true);}
        nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Accel-Expires: 0');
    }
},0);
