<?php
/**
 * Plugin Name: Nalkkul Explicit QR and Fail-Closed Password Generation
 * Description: Scoped replacements for two existing utility shortcodes; no new provider, key, account or storage migration.
 * Version: 1.0.0
 */
if(!defined('ABSPATH')){exit;}
function nalkkul_generation_render($kind){
    wp_enqueue_style('nalkkul-utilities-common',content_url('/plugins/thisgun-utilities/assets/utilities-common.css'),array(),'1.0.0');
    $css=__DIR__.'/assets/utility-generation.css';
    wp_enqueue_style('nalkkul-safe-generation',content_url('/mu-plugins/assets/utility-generation.css'),array('nalkkul-utilities-common'),(string)filemtime($css));
    $file='utility-'.$kind.'.js';
    wp_enqueue_script('nalkkul-safe-'.$kind,content_url('/mu-plugins/assets/'.$file),array(),(string)filemtime(__DIR__.'/assets/'.$file),true);
    ob_start();include __DIR__.'/templates/utility-'.$kind.'.php';return ob_get_clean();
}
add_action('plugins_loaded',static function(){
    if(!class_exists('Thisgun_Utilities')){return;}
    add_shortcode('nalkkul_qrcode',static function(){return nalkkul_generation_render('qr');});
    add_shortcode('nalkkul_password',static function(){return nalkkul_generation_render('password');});
},99);
add_action('template_redirect',static function(){
    if(is_page(array(410,411))){
        if(!defined('DONOTCACHEPAGE')){define('DONOTCACHEPAGE',true);}
        nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Accel-Expires: 0');
    }
},0);
