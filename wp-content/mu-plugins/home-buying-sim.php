<?php
/**
 * Plugin Name: Nalkkul Home Buying Ledger
 * Description: 확인 세액·세율 가정, 매입 자금 대조, 세 상환표와 조건부 청약 가점.
 * Version: 2.0.0
 */
if(!defined('ABSPATH')){http_response_code(404);exit;}
add_action('template_redirect',function(){if(is_page(780)){if(!defined('DONOTCACHEPAGE'))define('DONOTCACHEPAGE',true);nocache_headers();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0',true);}},0);
add_shortcode('nalkkul_home_buying',function(){
 $dir=__DIR__.'/assets/';$url=plugin_dir_url(__FILE__).'assets/';
 wp_enqueue_script('nalkkul-loan-projection',$url.'loan-calculator.js',[],(string)filemtime($dir.'loan-calculator.js'),true);
 wp_enqueue_script('nalkkul-home-buying',$url.'home-buying-sim.js',['nalkkul-loan-projection'],(string)filemtime($dir.'home-buying-sim.js'),true);
 $input=function($label,$key,$type='text',$decimal=false){echo '<label>'.esc_html($label).'<input data-key="'.esc_attr($key).'" type="'.esc_attr($type).'" value="" autocomplete="off" required '.($type==='date'?'min="1900-01-01" max="'.esc_attr(wp_date('Y-m-d',null,new DateTimeZone('Asia/Seoul'))).'"':'inputmode="'.($decimal?'decimal':'numeric').'" maxlength="17"').'></label>';};
 $select=function($label,$key,$options){echo '<label>'.esc_html($label).'<select data-key="'.esc_attr($key).'">';foreach($options as$v=>$t)echo '<option value="'.esc_attr($v).'">'.esc_html($t).'</option>';echo '</select></label>';};
 ob_start();require __DIR__.'/includes/home-buying-view.php';return ob_get_clean();
});
