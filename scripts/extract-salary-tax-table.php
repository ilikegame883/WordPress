<?php
/** Read official XLSX into verified numeric data; stdout only, no network/DB/file writes.
 * php scripts/extract-salary-tax-table.php /tmp/nalkkul-nts-20240301.xlsx /tmp/nalkkul-nts-20260301.xlsx
 */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function nalkkul_read_tax_xlsx($path,$expected){
 if(!is_file($path)||hash_file('sha256',$path)!==$expected)throw new RuntimeException('Unexpected official workbook hash.');
 $zip=new ZipArchive();if($zip->open($path)!==true)throw new RuntimeException('Cannot read workbook.');
 $xml=simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'),SimpleXMLElement::class,LIBXML_NONET);
 $strings=[];foreach($xml->si as$si){$text='';foreach($si->children()as$c){if($c->getName()==='t')$text.=(string)$c;elseif($c->getName()==='r')$text.=(string)$c->t;}$strings[]=$text;}
 $sheet=simplexml_load_string($zip->getFromName('xl/worksheets/sheet2.xml'),SimpleXMLElement::class,LIBXML_NONET);$rows=[];
 foreach($sheet->sheetData->row as$row){$cells=[];foreach($row->c as$c){$v=(string)$c->v;if((string)$c['t']==='s')$v=$strings[(int)$v];$col=preg_replace('/[0-9]/','',(string)$c['r']);$cells[$col]=$v;}$rows[(int)$row['r']]=$cells;}
 $data=[];foreach($rows as$i=>$cells){
  if($i<5||$i>650)continue;
  $values=[];foreach(range('A','M')as$col){$v=$cells[$col]??null;if($v==='-')$v='0';if(!is_string($v)||!ctype_digit($v))throw new RuntimeException("Non-integer cell: $i $col");$values[]=(int)$v;}
  $values[0]*=1000;$values[1]*=1000;
  if($values[1]<=$values[0]||($data&&end($data)[1]!==$values[0]))throw new RuntimeException('Salary intervals not contiguous.');
  $data[]=$values;
 }
 $atTen=[];foreach(range('C','M')as$col){$v=$rows[651][$col]??null;if(!is_string($v)||!ctype_digit($v))throw new RuntimeException('Missing 10M row.');$atTen[]=(int)$v;}
 if(count($data)!==646||$data[0][0]!==770000||end($data)[1]!==10000000)throw new RuntimeException('Unexpected coverage.');
 $zip->close();return ['rows'=>$data,'atTenMillion'=>$atTen];
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
 try{
  if(count($argv)!==3)throw new RuntimeException('Two official workbook paths required.');
  $old=nalkkul_read_tax_xlsx($argv[1],'ccb2607de97e64c4828396dec53fb90acf8dd9ed9cf6770d598aa9b83219ca53');
  $new=nalkkul_read_tax_xlsx($argv[2],'7b5acca8405fc40ddcc8524db65f067eb5eff267b5a8c2d1b2fde2c129490346');
  if($old!==$new)throw new RuntimeException('Tables changed: do not silently use one table for both periods.');
  echo json_encode($new,JSON_THROW_ON_ERROR);
 }catch(Throwable$e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
}
