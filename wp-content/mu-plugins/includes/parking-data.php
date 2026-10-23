<?php
/** Official anonymous standard-data download, not the service-key API or live occupancy. */
if (!defined('ABSPATH')) { http_response_code(404); exit; }
function nalkkul_pk_root() { return WP_CONTENT_DIR.'/nalkkul-data/parking'; }
function nalkkul_pk_text($v,$max=1000) { return is_scalar($v)?mb_substr(sanitize_text_field((string)$v),0,$max):''; }
function nalkkul_pk_integer($v,$max=1000000000) {
    $v=is_int($v)?(string)$v:$v;
    return is_string($v)&&preg_match('/^\d{1,10}$/D',$v)&&(float)$v<=$max?(int)$v:null;
}
function nalkkul_pk_kst($t) { return (new DateTimeImmutable('@'.$t))->setTimezone(new DateTimeZone('Asia/Seoul'))->format('Y-m-d H:i:s'); }
function nalkkul_pk_address_area($address) {
    $parts=preg_split('/\s+/u',trim($address));
    $cities=['서울특별시','부산광역시','대구광역시','인천광역시','광주광역시','대전광역시','울산광역시','세종특별자치시','경기도','강원도','강원특별자치도','충청북도','충청남도','전라북도','전북특별자치도','전라남도','경상북도','경상남도','제주특별자치도','전남광주통합특별시'];
    if (!in_array($parts[0]??'', $cities,true)) return null;
    if ($parts[0]==='세종특별자치시') return [$parts[0],'(시군구 없음)'];
    return isset($parts[1])&&preg_match('/^[가-힣0-9·]+(?:시|군|구)$/u',$parts[1])?[$parts[0],$parts[1]]:null;
}
function nalkkul_pk_normalize($r,$now) {
    if (!is_array($r)) return null;
    $get=fn($k,$max=1000)=>nalkkul_pk_text($r[$k]??'', $max);
    $road=$get('RDNMADR');$land=$get('LNMADR');$area=nalkkul_pk_address_area($road)??nalkkul_pk_address_area($land);
    $id=$get('PRKPLCE_NO',40);$name=$get('PRKPLCE_NM',200);
    if (!$area||!$name||!preg_match('/^[A-Za-z0-9-]{1,40}$/D',$id)) return null;
    $date=$get('REFERENCE_DATE',10);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('Asia/Seoul'));
    if (!$d||$d->format('Y-m-d')!==$date||$date>substr(nalkkul_pk_kst($now),0,10)) $date=null;
    $clock=function($key)use($get){$v=$get($key,10);return preg_match('/^(?:(?:[01]\d|2[0-3]):[0-5]\d|24:00)$/D',$v)?$v:null;};
    return ['id'=>$id,'name'=>$name,'city'=>$area[0],'district'=>$area[1],'address'=>nalkkul_pk_address_area($road)?$road:$land,'land_address'=>$land,
        'category'=>in_array($get('PRKPLCE_SE'),['공영','민영'],true)?$get('PRKPLCE_SE'):null,
        'type'=>$get('PRKPLCE_TYPE')?:null,'charge_type'=>in_array($get('PARKINGCHRGE_INFO'),['무료','유료','혼합'],true)?$get('PARKINGCHRGE_INFO'):null,
        'basic_time'=>nalkkul_pk_integer($r['BASIC_TIME']??null,1440),'basic_fee'=>nalkkul_pk_integer($r['BASIC_CHARGE']??null),
        'add_time'=>nalkkul_pk_integer($r['ADD_UNIT_TIME']??null,1440),'add_fee'=>nalkkul_pk_integer($r['ADD_UNIT_CHARGE']??null),
        'day_ticket'=>nalkkul_pk_integer($r['DAY_CMMTKT']??null),'day_ticket_hours'=>$get('DAY_CMMTKT_ADJ_TIME')?:null,
        'capacity'=>nalkkul_pk_integer($r['PRKCMPRT']??null,1000000),'days'=>$get('OPER_DAY')?:null,
        'weekday'=>[$clock('WEEKDAY_OPER_OPEN_HHMM'),$clock('WEEKDAY_OPER_COLSE_HHMM')],
        'saturday'=>[$clock('SAT_OPER_OPER_OPEN_HHMM'),$clock('SAT_OPER_CLOSE_HHMM')],
        'holiday'=>[$clock('HOLIDAY_OPER_OPEN_HHMM'),$clock('HOLIDAY_CLOSE_OPEN_HHMM')],
        'institution'=>$get('INSTITUTION_NM')?:$get('INSTT_NM'),'phone'=>$get('PHONE_NUMBER',100),
        'note'=>$get('SPCMNT',2000),'reference_date'=>$date];
}
function nalkkul_pk_collect($raw,$now,&$buckets,&$seen,&$invalid,&$duplicates) {
    foreach($raw as $row){$r=nalkkul_pk_normalize($row,$now);if(!$r){$invalid++;continue;}$hash=hash('sha256',wp_json_encode($r));if(isset($seen[$hash])){$duplicates++;continue;}$seen[$hash]=true;$r['record_key']=$hash;$buckets[$r['city']][]=$r;}
}
function nalkkul_pk_finish(&$buckets,$total,$now,$invalid,$duplicates) {
    if(!$buckets) return new WP_Error('pk_format','주차장 식별·주소를 검증하지 못했습니다.');
    ksort($buckets,SORT_STRING);$cities=[];$count=0;
    foreach($buckets as $city=>&$rows){usort($rows,fn($a,$b)=>strcmp($a['name'],$b['name'])?:strcmp($a['record_key'],$b['record_key']));$districts=[];foreach($rows as $row)$districts[$row['district']]=($districts[$row['district']]??0)+1;ksort($districts,SORT_STRING);$cities[$city]=['file'=>hash('sha256',$city).'.json','count'=>count($rows),'districts'=>$districts];$count+=count($rows);}unset($rows);
    return ['manifest'=>['schema'=>2,'downloaded_at'=>$now,'source_total'=>$total,'indexed_count'=>$count,'invalid_count'=>$invalid,'duplicate_count'=>$duplicates,'cities'=>$cities],'buckets'=>$buckets];
}
function nalkkul_pk_build($raw,$total,$now) {
    if (count($raw)!==$total||$total<1||$total>50000) return new WP_Error('pk_count','공식 다운로드의 전체 건수와 수신 건수가 다릅니다.');
    $buckets=[];$seen=[];$invalid=0;$duplicates=0;
    nalkkul_pk_collect($raw,$now,$buckets,$seen,$invalid,$duplicates);
    return nalkkul_pk_finish($buckets,$total,$now,$invalid,$duplicates);
}
function nalkkul_pk_json_get($url,$max=20971520,$timeout=30) {
    $r=wp_remote_get($url,['timeout'=>$timeout,'redirection'=>0,'limit_response_size'=>$max]);
    if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return new WP_Error('pk_download','공식 다운로드에 연결하지 못했습니다.');
    $json=json_decode(wp_remote_retrieve_body($r),true);
    return is_array($json)?$json:new WP_Error('pk_format','공식 다운로드 형식이 바뀌었거나 올바르지 않습니다.');
}
function nalkkul_pk_download() {
    // Public JSON-download button's route/fields; smaller batches bound import memory.
    // No service key/cookies, no authenticated API or CAPTCHA bypass.
    $h=nalkkul_pk_json_get('https://www.data.go.kr/download/columList.json?pk=15012896&ext=JSON',2097152,12);
    if(is_wp_error($h))return $h;
    $total=nalkkul_pk_integer($h['totalCount']??null,50000);$table=$h['tableVO']['svcTableNm']??'';$columns=$h['tableVO']['colNmList']??null;
    if(!$total||$table!=='tn_pubr_prkplce_info_svc'||!is_array($columns)||count($columns)>50||!in_array('PRKPLCE_NO',$columns,true)||!in_array('REFERENCE_DATE',$columns,true))return new WP_Error('pk_contract','공식 다운로드 계약·전체 범위를 확인하지 못했습니다.');
    foreach($columns as $column)if(!is_string($column)||!preg_match('/^[A-Z_]+$/D',$column))return new WP_Error('pk_contract','공식 다운로드 필드가 올바르지 않습니다.');
    $buckets=[];$seen=[];$invalid=0;$duplicates=0;$hashes=[];$batch=5000;
    for($page=1;$page<=ceil($total/$batch);$page++){
        $params=['publicDataPk'=>'15012896','svcTableNm'=>$table,'perPage'=>$batch,'totalCount'=>$total,'page'=>$page];
        $query=http_build_query($params,'','&',PHP_QUERY_RFC3986);foreach($columns as $column)$query.='&colNmList='.rawurlencode($column);
        $rows=nalkkul_pk_json_get('https://www.data.go.kr/download/standard.json?'.$query);
        if(is_wp_error($rows))return $rows;
        if(!array_is_list($rows)||count($rows)!==min($batch,$total-($page-1)*$batch))return new WP_Error('pk_count','공식 다운로드 페이지의 행 수가 일치하지 않습니다.');
        $hashes[]=hash('sha256',wp_json_encode($rows));nalkkul_pk_collect($rows,time(),$buckets,$seen,$invalid,$duplicates);unset($rows);
    }
    $after=nalkkul_pk_json_get('https://www.data.go.kr/download/columList.json?pk=15012896&ext=JSON',2097152,12);
    if(is_wp_error($after)||($after['totalCount']??null)!==$h['totalCount'])return new WP_Error('pk_changed','내려받는 동안 전체 건수가 바뀌었습니다. 이전 자료를 유지합니다.');
    $built=nalkkul_pk_finish($buckets,$total,time(),$invalid,$duplicates);
    if(!is_wp_error($built))$built['manifest']['source_digest']=hash('sha256',implode('|',$hashes));
    return $built;
}
function nalkkul_pk_write_json($path,$value) {
    $json=wp_json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(!is_string($json))return false;
    $handle=fopen($path,'xb');if(!$handle)return false;chmod($path,0600);
    $written=fwrite($handle,$json);fclose($handle);return $written===strlen($json);
}
function nalkkul_pk_manifest() {
    $path=nalkkul_pk_root().'/current.json';
    $m=is_file($path)?json_decode(file_get_contents($path),true):null;
    if(!is_array($m)||($m['schema']??0)!==2||!preg_match('/^v-[a-f0-9]{64}$/D',$m['version']??'')||!is_array($m['cities']??null)||!is_int($m['downloaded_at']??null)||$m['downloaded_at']>time()+60)return new WP_Error('pk_missing','공식 저장자료를 확인하지 못했습니다. 잠시 후 다시 확인하세요.');
    return $m;
}
function nalkkul_pk_publish($built) {
    $root=nalkkul_pk_root();if(!is_dir($root)&&!wp_mkdir_p($root))return new WP_Error('pk_storage','자료 저장 위치를 준비하지 못했습니다.');chmod(dirname($root),0700);chmod($root,0700);
    $old=nalkkul_pk_manifest();$m=$built['manifest'];$version='v-'.hash('sha256',wp_json_encode($m).'|'.wp_generate_uuid4());$dir=$root.'/'.$version;
    if(!mkdir($dir,0700))return new WP_Error('pk_storage','새 자료 위치를 만들지 못했습니다.');
    foreach($built['buckets'] as $city=>$rows)if(!nalkkul_pk_write_json($dir.'/'.$m['cities'][$city]['file'],$rows))return new WP_Error('pk_storage','자료를 완전히 저장하지 못해 이전 버전을 유지합니다.');
    $m['version']=$version;$temp=$root.'/publish-'.wp_generate_uuid4().'.json';
    if(!nalkkul_pk_write_json($temp,$m)||!rename($temp,$root.'/current.json'))return new WP_Error('pk_storage','자료 버전을 교체하지 못했습니다.');
    // Only our own immutable generated JSON directories; preserve current + previous.
    $keep=[$version,is_wp_error($old)?'':$old['version']];
    foreach(glob($root.'/v-*',GLOB_ONLYDIR)?:[] as $candidate){if(in_array(basename($candidate),$keep,true)||is_link($candidate)||!preg_match('/^v-[a-f0-9]{64}$/D',basename($candidate)))continue;$files=glob($candidate.'/*')?:[];$safe=true;foreach($files as $file)if(is_link($file)||!is_file($file)||!preg_match('/^[a-f0-9]{64}\.json$/D',basename($file)))$safe=false;if($safe){foreach($files as $file)unlink($file);rmdir($candidate);}}
    return $m;
}
function nalkkul_pk_refresh() {
    $root=nalkkul_pk_root();if(!is_dir($root)&&!wp_mkdir_p($root))return new WP_Error('pk_storage','자료 위치를 준비하지 못했습니다.');chmod(dirname($root),0700);chmod($root,0700);
    $lock=fopen($root.'/.refresh.lock','c');if(!$lock)return new WP_Error('pk_storage','갱신 잠금을 준비하지 못했습니다.');chmod($root.'/.refresh.lock',0600);
    if(!flock($lock,LOCK_EX|LOCK_NB)){fclose($lock);return new WP_Error('pk_busy','다른 자료 갱신이 진행 중입니다.');}
    try{if(function_exists('wp_raise_memory_limit'))wp_raise_memory_limit('admin');$built=nalkkul_pk_download();$result=is_wp_error($built)?$built:nalkkul_pk_publish($built);update_option('nalkkul_pk_refresh_status',['attempted_at'=>time(),'ok'=>!is_wp_error($result)],false);return $result;}
    finally{flock($lock,LOCK_UN);fclose($lock);}
}
function nalkkul_parking_search($city,$district='',$keyword='',$page='1') {
    $m=nalkkul_pk_manifest();if(is_wp_error($m))return $m;
    if(!is_string($city)||!isset($m['cities'][$city])||!is_string($district)||($district!==''&&!isset($m['cities'][$city]['districts'][$district]))
        ||!is_string($keyword)||mb_strlen($keyword)>50||preg_match('/[\x00-\x1f<>]/u',$keyword)||(!is_int($page)&&!is_string($page))||!preg_match('/^[1-9]\d{0,3}$/D',(string)$page))return new WP_Error('pk_input','지역·시군구와 50자 이내 검색어·페이지를 확인하세요.');
    $age=max(0,time()-$m['downloaded_at']);if($age>30*86400)return new WP_Error('pk_old','공식 자료를 내려받은 지 30일이 지나 검색을 중단했습니다. 갱신 확인 중입니다.');
    $file=$m['cities'][$city]['file'];if(!preg_match('/^[a-f0-9]{64}\.json$/D',$file))return new WP_Error('pk_storage','자료 파일을 확인하지 못했습니다.');
    $path=nalkkul_pk_root().'/'.$m['version'].'/'.$file;$rows=is_file($path)?json_decode(file_get_contents($path),true):null;
    if(!is_array($rows)||count($rows)!==$m['cities'][$city]['count'])return new WP_Error('pk_storage','저장자료의 행 수를 검증하지 못했습니다.');
    $keyword=trim($keyword);$filtered=[];foreach($rows as $r){if(($r['city']??null)!==$city)return new WP_Error('pk_storage','저장자료의 지역이 일치하지 않습니다.');if($district!==''&&$r['district']!==$district)continue;if($keyword!==''&&mb_stripos($r['name'].' '.$r['address'].' '.$r['land_address'],$keyword)===false)continue;$filtered[]=$r;}
    $total=count($filtered);$page=(int)$page;$offset=($page-1)*20;if($page>1&&$offset>=$total)return new WP_Error('pk_input','검색 결과가 바뀌었거나 마지막 페이지를 넘었습니다. 처음부터 조회하세요.');
    $status=get_option('nalkkul_pk_refresh_status',[]);
    return ['schema'=>2,'query'=>['city'=>$city,'district'=>$district,'keyword'=>$keyword,'page'=>$page],'items'=>array_slice($filtered,$offset,20),'total'=>$total,'offset'=>$offset,'has_next'=>$offset+20<$total,
        'downloaded_kst'=>nalkkul_pk_kst($m['downloaded_at']),'downloaded_at'=>$m['downloaded_at'],'old_snapshot'=>$age>8*86400,'refresh_failed'=>is_array($status)&&($status['ok']??true)===false,
        'source_total'=>$m['source_total'],'indexed_count'=>$m['indexed_count'],'invalid_count'=>$m['invalid_count'],'duplicate_count'=>$m['duplicate_count']];
}
