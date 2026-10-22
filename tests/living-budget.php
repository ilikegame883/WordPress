<?php
/** php tests/living-budget.php [render] — isolated markup/parser fixture. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
define('ABSPATH','/isolated/');
function add_shortcode(...$args) {}
function add_action(...$args) {}
function esc_html($s) { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function wp_json_encode($v,$flags=0) { return json_encode($v,$flags); }
require dirname(__DIR__).'/wp-content/mu-plugins/living-cost.php';
$html=nalkkul_living_cost_shortcode();
if(in_array('render',$argv,true)){echo $html;return;}
$checks=0;
$assert=function($condition,$message)use(&$checks){++$checks;if(!$condition)throw new RuntimeException($message);};
$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xpath=new DOMXPath($doc);
$assert($xpath->query('//input')->length===12,'Two sets of six categories.');
$assert($xpath->query('//input[@value]')->length===0,'No fabricated preset costs.');
$assert($xpath->query('//input[@name]')->length===0,'Native form cannot serialize amounts if JavaScript fails.');
$assert($xpath->query('//button[@type="submit"][@disabled]')->length===1,'Submission stays disabled until the JS handler is attached.');
$assert($xpath->query('//input[@required]')->length===12,'Missing data must not silently become zero.');
$assert($xpath->query('//label[@for]')->length===12,'All inputs labelled.');
$assert($xpath->query('//form[@novalidate]')->length===1,'Consistent explicit validation.');
$assert($xpath->query('//*[@id="nk-budget-result"][@hidden]')->length===1,'No invented initial result.');
foreach(array('var DATA','통계청','CPI','평균값','memberMult','전국 순위','서울 강남/서초')as$phrase){$assert(!str_contains($html,$phrase),'Unverified statistical model removed: '.$phrase);}
$assert(!str_contains($html,'fetch(')&&!str_contains($html,'localStorage'),'No request/storage feature.');
$assert(str_contains($html,'B−A')&&str_contains($html,'12개월'),'Method and annual assumption visible.');
echo "Living budget: $checks assertions passed; no DB/API touched.\n";
