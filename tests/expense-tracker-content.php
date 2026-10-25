<?php
/** wp eval-file tests/expense-tracker-content.php; readonly contracts, no intentional DB/provider writes. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=function($v,$m)use(&$checks){if(!$v){WP_CLI::error($m);}++$checks;};
$body=require dirname(__DIR__).'/content/pages/844-expense-tracker.php';$p=get_post(844);
$ok($p&&$p->post_type==='page'&&$p->post_status==='publish','844 retained');
$ok($p->post_title==='가계부/지출 추적기','Original title');
$ok($p->post_name==='%ea%b0%80%ea%b3%84%eb%b6%80-%ec%a7%80%ec%b6%9c-%ec%b6%94%ec%a0%81%ea%b8%b0','Original slug');
$ok($p->post_content===$body,'Exact reviewed body');
$ok(hash('sha256',$body)==='c2aaf3e5196ebf0cac705f6a05c723f8e10ae884c3438e5901ccbd9491c6c426','Body hash');
$ok(get_post_meta(844,'_yoast_wpseo_meta-robots-noindex',true)==='1','Noindex retained, not unpublished');
$ok(str_contains(get_post_meta(844,'_yoast_wpseo_metadesc',true),'JSON 백업·복원'),'Actual description');
$callback=$GLOBALS['shortcode_tags']['nalkkul_expense_tracker']??null;
$ok($callback==='nalkkul_expense_tracker_render','Actual deployed shortcode');
$ok((new ReflectionFunction($callback))->getFileName()===WP_CONTENT_DIR.'/mu-plugins/expense-tracker.php','MU implementation');
$render=do_shortcode($body);$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="UTF-8">'.$render);$x=new DOMXPath($dom);
foreach(array('tgEtStatus','tgEtImportFile','tgEtImportAck','tgEtImportPreview','tgEtRestore','tgEtDate','tgEtAmount','tgEtMemo','tgEtBudgetInput','tgEtFixedAmt')as$id){$ok($x->query('//*[@id="'.$id.'"]')->length===1,'Unique UI id '.$id);}
$ok($x->query('//*[@id="tgEtRestore"][@disabled]')->length===1,'Restore not automatic');
$ok($x->query('//h1')->length===0,'No duplicate H1 in tool/body');
$ok($x->query('//noscript')->length===1,'Honest JS requirement');
foreach(array('tgEtDate','tgEtAmount','tgEtCategory','tgEtMemo')as$id){$ok($x->query('//label[@for="'.$id.'"]')->length===1,'Input label '.$id);}
foreach(array('회원가입 후 데이터가 저장','카테고리별 예산 한도','서버로 전송되지 않으므로, 개인정보 걱정','50/30/20','월 10~15만원을 절약')as$claim){$ok(!str_contains($render,$claim),'Unsupported old claim removed');}
foreach(array('계정 저장·기기 간 동기화·서버 백업은 없습니다','CSV는 거래만 포함','복원은 기존 모든 월 자료를 교체','작은따옴표','암호화되지 않으므로','자동 삭제하지','82,655원','수입이 0원이면','선택한 연도만')as$claim){$ok(str_contains($render,$claim),'Current limit '.$claim);}
$core=wp_scripts()->registered['nalkkul-ledger-core']??null;$ui=wp_scripts()->registered['nalkkul-ledger']??null;
$ok($core&&$ui&&$ui->deps===array('nalkkul-ledger-core'),'Versioned core before UI');
$ok($ui->ver===(string)filemtime(WP_CONTENT_DIR.'/mu-plugins/assets/expense-tracker.js'),'Actual script version');
$source=file_get_contents(WP_CONTENT_DIR.'/mu-plugins/assets/expense-tracker-core.js');$client=file_get_contents(WP_CONTENT_DIR.'/mu-plugins/assets/expense-tracker.js');
$ok(!preg_match('/\b(fetch|XMLHttpRequest|sendBeacon)\s*\(/',$source.$client),'No record transmission code');
$ok(!str_contains($client,'localStorage.clear('),'No all-origin clear');
$ok(!str_contains($client,'JSON.parse(localStorage.getItem'),'No silent empty fallback');
$ok(hash_file('sha256',WP_CONTENT_DIR.'/ai-backups/expense-tracker-before-844-20261025.txt')==='cfdb9031faa6f5cd41c19ccac47ba38256b51f3cf5adbd3ee001c942c247a9c3','Private original code preserved');
$ok(get_post_status(693)==='draft'&&hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected original693 unchanged');
WP_CLI::success("$checks ledger content contracts passed; no real user records/provider query/intentional DB writes. Not privacy-law, publisher or AdSense certification.");
