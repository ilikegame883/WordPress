<?php
/** wp eval-file tests/utility-generation-content.php; readonly scope contracts, not an account/policy/security certification. */
if(!defined('WP_CLI')||!WP_CLI){http_response_code(404);exit;}
$checks=0;$ok=static function($v,$m)use(&$checks){if(!$v){WP_CLI::error($m);}++$checks;};$root=dirname(__DIR__);
foreach(array(410=>array('QR코드 생성기','qr-generator','qr','nalkkul_qrcode'),411=>array('비밀번호 생성기','password-generator','password','nalkkul_password'))as$id=>$data){
    list($title,$slug,$kind,$tag)=$data;$p=get_post($id);$body=require $root.'/content/pages/'.$id.'-'.$slug.'.php';
    $ok($p&&$p->post_content===$body,'Exact reviewed body'.$id);$ok($p->post_title===$title&&$p->post_name===$slug&&$p->post_status==='publish','Title/slug/publish retained'.$id);
    $ok(get_post_meta($id,'_yoast_wpseo_meta-robots-noindex',true)==='1','Original noindex retained'.$id);$ok(str_contains($body,'['.$tag.']'),'Working original shortcode tag'.$id);
    $ok(!str_contains($body,'<h1>'),'No duplicate H1'.$id);$ok(!preg_match('/영구적으로|80%|수십 년|상업적 사용에 제한이 없습니다/u',$body),'Unsupported guarantees removed'.$id);
    $render=do_shortcode('['.$tag.']');$ok(str_contains($render,'id="nalkkul-'.($id===410?'qrcode':'password').'-tool"'),'Actual renderer'.$id);
    $ok(str_contains($render,'role="status"')&&str_contains($render,'<noscript>'),'Failure/status and JS-off guidance'.$id);
    $s=wp_scripts()->registered['nalkkul-safe-'.$kind]??null;$ok($s&&str_ends_with($s->src,'/mu-plugins/assets/utility-'.$kind.'.js'),'Scoped script'.$id);$ok($s->ver===(string)filemtime(WP_CONTENT_DIR.'/mu-plugins/assets/utility-'.$kind.'.js'),'Current filemtime'.$id);
    $ok(!wp_script_is('nalkkul-'.($id===410?'qrcode':'password').'-gen','enqueued'),'Original unsafe JS not enqueued'.$id);
}
$xml=simplexml_load_file(WP_CONTENT_DIR.'/ai-backups/qr-password-before-20261025.xml',SimpleXMLElement::class,LIBXML_NONET);$old297='';foreach($xml->channel->item as$i){if((int)$i->children('http://wordpress.org/export/1.2/')->post_id===297){$old297=(string)$i->children('http://purl.org/rss/1.0/modules/content/')->encoded;}}
$ok(hash('sha256',$old297)==='976dc4e4f16b9104463dbc99ab35826e999cd252a4753094dc00920ca4c22ac7','Original privacy backup');$transform=require $root.'/content/pages/297-qr-password-disclosure.php';$ok(get_post_field('post_content',297)===$transform($old297),'Only scoped additions to existing privacy body');
$ok(get_post_meta(297,'_yoast_wpseo_metadesc',true)==='날꿀닷컴의 개인정보 수집, 이용, 보관, 제3자 제공, 쿠키와 광고 관련 처리 기준을 안내합니다.','Privacy description retained');
foreach(array('thisgun-utilities.php'=>'0021c61b7ee411e2571f74ea4e0058fa0300456aa8187920ceef527a5725cf4b','assets/qrcode-gen.js'=>'991fb454834fad73d02ee46446ad7228ccc41e08f30d96285482933cb608f478','assets/password-gen.js'=>'3bf308a11f06bb2a56895ec77d783d8bb0fc7904d6b648f30f28edc09ed16f0b','templates/qrcode-gen.php'=>'764375d9b022d3078c0a113f186b9c55891ce46ee41968f8ed63397e3088b971','templates/password-gen.php'=>'d582df7410442297407746a4c3c7307b08f613f11ba1a604251c54972107e556')as$f=>$sha){$ok(hash_file('sha256',WP_CONTENT_DIR.'/plugins/thisgun-utilities/'.$f)===$sha,'Original plugin retained:'.$f);}
foreach(array('qr-input-before-20261025.txt'=>'991fb454834fad73d02ee46446ad7228ccc41e08f30d96285482933cb608f478','password-input-before-20261025.txt'=>'3bf308a11f06bb2a56895ec77d783d8bb0fc7904d6b648f30f28edc09ed16f0b')as$f=>$sha){$path=WP_CONTENT_DIR.'/ai-backups/'.$f;$ok(hash_file('sha256',$path)===$sha&&(fileperms($path)&0777)===0600,'Exact private source backup');}
$callback=$GLOBALS['shortcode_tags']['nalkkul_color_converter'];$ok(is_array($callback)&&get_class($callback[0])==='Thisgun_Utilities','Original color renderer untouched');
$ok(get_post_status(693)==='draft'&&hash('sha256',get_post_field('post_content',693))==='946861c5130513dfb63de708d07e45a1674a1223d725cde6d967df0c92a85ca5','Protected693 retained');
$ok(!str_contains(file_get_contents(WP_CONTENT_DIR.'/mu-plugins/assets/utility-password.js'),'Math.random'),'No insecure random fallback');
WP_CLI::success("$checks utility-generation content/source contracts; no provider requests or intentional DB writes. Not legal/publisher/AdSense certification.");
