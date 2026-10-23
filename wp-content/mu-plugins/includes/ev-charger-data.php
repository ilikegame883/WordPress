<?php
/** EV provider contract v1.25, verified 2026-10-23. No invented fallback records. */
if (!defined('ABSPATH')) { http_response_code(404); exit; }

function nalkkul_ev_sido_codes() {
    // Provider codes, not a claim that old administrative codes still work.
    return ['11'=>'서울특별시','12'=>'전남광주통합특별시','26'=>'부산광역시','27'=>'대구광역시',
        '28'=>'인천광역시','30'=>'대전광역시','31'=>'울산광역시','36'=>'세종특별자치시',
        '41'=>'경기도','43'=>'충청북도','44'=>'충청남도','47'=>'경상북도','48'=>'경상남도',
        '50'=>'제주특별자치도','51'=>'강원특별자치도','52'=>'전북특별자치도'];
}
function nalkkul_ev_districts() { return require __DIR__.'/ev-charger-districts.php'; }
function nalkkul_ev_text($value, $limit = 200) {
    return is_string($value) || is_int($value) || is_float($value) ? mb_substr(sanitize_text_field((string)$value), 0, $limit) : '';
}
function nalkkul_ev_validate_query($region, $district = '', $page = '1') {
    $regions=nalkkul_ev_sido_codes(); $districts=nalkkul_ev_districts();
    if (!is_string($region) || !isset($regions[$region]) || !preg_match('/^\d{2}$/D',$region)) {
        return new WP_Error('ev_input','시/도를 목록에서 선택하세요.');
    }
    if (!is_string($district) || ($district!=='' && !isset($districts[$region][$district]))) {
        return new WP_Error('ev_input','선택한 시/도에 해당하는 시/군/구를 선택하세요.');
    }
    if ((!is_string($page) && !is_int($page)) || !preg_match('/^[1-9]\d{0,3}$/D',(string)$page)) {
        return new WP_Error('ev_input','페이지 번호가 올바르지 않습니다.');
    }
    return ['region'=>$region,'district'=>$district,'page'=>(int)$page,'size'=>100];
}
function nalkkul_ev_timestamp($value, $now) {
    if (!is_string($value) || !preg_match('/^\d{14}$/D',$value)) return null;
    $date=DateTimeImmutable::createFromFormat('!YmdHis',$value,new DateTimeZone('Asia/Seoul'));
    return $date && $date->format('YmdHis')===$value && $date->getTimestamp()<=$now+300 ? $date->getTimestamp() : null;
}
function nalkkul_ev_kst($timestamp) {
    return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone('Asia/Seoul'))->format('Y-m-d H:i:s');
}
function nalkkul_ev_charger_type_label($code) {
    return ['01'=>'DC차데모','02'=>'AC완속','03'=>'DC차데모+AC3상','04'=>'DC콤보',
        '05'=>'DC차데모+DC콤보','06'=>'DC차데모+AC3상+DC콤보','07'=>'AC3상',
        '08'=>'DC콤보(완속)','09'=>'NACS','10'=>'DC콤보+NACS','11'=>'DC콤보2(버스전용)'][$code] ?? '종류 미확인';
}
function nalkkul_ev_decode_page($body, $query, $now) {
    $data=json_decode($body,true);
    if (!is_array($data)) return new WP_Error('ev_format','공급자 응답 형식을 확인하지 못했습니다.');
    // JSON contract is top-level. Accept documented XML-equivalent JSON nesting too.
    $header=$data['response']['header']??$data;
    $payload=$data['response']['body']??$data;
    if (!is_array($header) || !is_array($payload) || ($header['resultCode']??null)!=='00') {
        return new WP_Error('ev_provider','충전소 API가 정상 결과를 반환하지 않았습니다. 잠시 후 다시 조회하세요.');
    }
    $total=$payload['totalCount']??$header['totalCount']??null;
    $page=$payload['pageNo']??$header['pageNo']??null;
    $size=$payload['numOfRows']??$header['numOfRows']??null;
    foreach ([$total,$page,$size] as $number) {
        if ((!is_int($number)&&!is_string($number)) || !preg_match('/^\d{1,9}$/D',(string)$number)) {
            return new WP_Error('ev_format','공급자 응답의 페이지·전체 건수를 확인하지 못했습니다.');
        }
    }
    $total=(int)$total;
    if ((int)$page!==$query['page']) return new WP_Error('ev_format','요청과 응답의 페이지가 일치하지 않습니다.');
    $offset=($query['page']-1)*$query['size'];
    if ($query['page']>1 && $offset>=$total) return new WP_Error('ev_input','자료가 바뀌었거나 마지막 페이지를 넘었습니다. 첫 페이지에서 다시 조회하세요.');
    $raw=$payload['items']['item']??null;
    if ($raw===null && $total===0) $raw=[];
    if (is_array($raw) && isset($raw['statId'])) $raw=[$raw];
    if (!is_array($raw) || !array_is_list($raw) || count($raw)>min($query['size'],max(0,$total-$offset)) || ($total>0 && !$raw) || ($total===0 && $raw)) {
        return new WP_Error('ev_format','공급자 응답의 목록과 전체 건수가 일치하지 않습니다.');
    }
    // Observed2026-10-23: last page reports actual61 instead of requested100.
    // Never accept an unexplained lower page size that could skip rows on paging.
    if ((int)$size!==$query['size'] && !((int)$size===count($raw) && $offset+count($raw)===$total)) {
        return new WP_Error('ev_format','응답의 페이지 크기와 행 범위를 확인하지 못했습니다.');
    }
    $items=[]; $seen=[]; $deleted=0; $invalid=0; $duplicates=0;
    foreach ($raw as $row) {
        if (!is_array($row)) { $invalid++; continue; }
        if (($row['delYn']??'')==='Y') { $deleted++; continue; }
        $id=nalkkul_ev_text($row['statId']??''); $charger=nalkkul_ev_text($row['chgerId']??'');
        $operator=nalkkul_ev_text($row['busiId']??'');
        $name=nalkkul_ev_text($row['statNm']??''); $address=nalkkul_ev_text($row['addr']??'');
        $region=nalkkul_ev_text($row['zcode']??''); $district=nalkkul_ev_text($row['zscode']??'');
        if (!$name || !$address || !preg_match('/^[A-Za-z0-9_-]{1,40}$/D',$id) || !preg_match('/^[A-Za-z0-9_-]{1,20}$/D',$charger)
            || $region!==$query['region'] || ($query['district']!=='' && $district!==$query['district'])) { $invalid++; continue; }
        $key=$operator.'|'.$id.'|'.$charger;
        if (isset($seen[$key])) { $duplicates++; continue; }
        $seen[$key]=true;
        $output=nalkkul_ev_text($row['output']??'');
        $output=preg_match('/^\d{1,5}(?:\.\d{1,3})?$/D',$output) && (float)$output>0 && (float)$output<=10000 ? $output : null;
        $stat=nalkkul_ev_text($row['stat']??'');
        if (!in_array($stat,['0','1','2','3','4','5','6','9'],true)) $stat=null;
        $items[]=['station_key'=>$operator.'|'.$id,'station_id'=>$id,'charger_id'=>$charger,'name'=>$name,'address'=>$address,
            'detail'=>nalkkul_ev_text($row['addrDetail']??$row['location']??''),'operator'=>nalkkul_ev_text($row['busiNm']??''),
            'hours'=>nalkkul_ev_text($row['useTime']??''),'type'=>nalkkul_ev_charger_type_label(nalkkul_ev_text($row['chgerType']??'')),
            'output'=>$output,'speed'=>$output===null?'unknown':((float)$output>=50?'fast':'slow'),
            'status_code'=>$stat,'status_changed_at'=>nalkkul_ev_timestamp($row['statUpdDt']??null,$now),
            'limit'=>in_array($row['limitYn']??null,['Y','N'],true)?$row['limitYn']:null,
            'limit_detail'=>nalkkul_ev_text($row['limitDetail']??''),'deleted_known'=>($row['delYn']??'')==='N',
            'parking_free'=>in_array($row['parkingFree']??null,['Y','N'],true)?$row['parkingFree']:null,
            'note'=>nalkkul_ev_text($row['note']??'',500)];
    }
    if ($raw && !$items && $invalid) return new WP_Error('ev_format','반환된 충전기의 지역·식별정보를 검증하지 못했습니다.');
    return ['schema'=>2,'query'=>$query,'fetched_at'=>$now,'total'=>$total,'raw_count'=>count($raw),'reported_rows'=>(int)$size,'offset'=>$offset,
        'has_next'=>$offset+count($raw)<$total,'deleted_count'=>$deleted,'invalid_count'=>$invalid,'duplicate_count'=>$duplicates,
        'items'=>$items];
}
function nalkkul_ev_request_page($query) {
    if (!defined('NALKKUL_DATA_GO_KR_KEY') || !NALKKUL_DATA_GO_KR_KEY) return new WP_Error('ev_config','충전소 데이터 연결을 확인 중입니다. 임의 데이터는 표시하지 않습니다.');
    $params=['serviceKey'=>NALKKUL_DATA_GO_KR_KEY,'pageNo'=>$query['page'],'numOfRows'=>$query['size'],'dataType'=>'JSON','zcode'=>$query['region']];
    if ($query['district']!=='') $params['zscode']=$query['district'];
    // No status-only endpoint fallback: INFO already supplies status+IDs+change time.
    $response=wp_remote_get('https://apis.data.go.kr/B552584/EvCharger/getChargerInfo?'.http_build_query($params,'','&',PHP_QUERY_RFC3986),
        ['timeout'=>12,'redirection'=>0,'limit_response_size'=>2097152]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response)!==200) {
        return new WP_Error('ev_connection','충전소 API에 연결하지 못했습니다. 잠시 후 다시 조회하거나 공식 지도에서 확인하세요.');
    }
    return nalkkul_ev_decode_page(wp_remote_retrieve_body($response),$query,time());
}
function nalkkul_ev_present($snapshot, $failed = false, $now = null) {
    $now=$now??time(); $age=max(0,$now-$snapshot['fetched_at']);
    $snapshot['stale']=$failed || $age>60;
    $snapshot['api_failed']=$failed;
    $snapshot['age_seconds']=$age;
    $snapshot['received_kst']=nalkkul_ev_kst($snapshot['fetched_at']);
    $snapshot['source']='한국환경공단 전기자동차 충전소 정보';
    foreach ($snapshot['items'] as &$item) {
        $labels=['0'=>'상태 미확인','1'=>'통신이상 보고','2'=>'충전대기 보고','3'=>'충전중 보고','4'=>'운영중지 보고','5'=>'점검중 보고','6'=>'예약중 보고','9'=>'상태 미확인'];
        $item['status_label']=$snapshot['stale'] || !$item['status_changed_at'] || !$item['deleted_known'] ? '현 상태 미확인' : ($labels[$item['status_code']]??'상태 미확인');
        $item['changed_kst']=$item['status_changed_at']?nalkkul_ev_kst($item['status_changed_at']):'미확인';
    }
    unset($item);
    return $snapshot;
}
function nalkkul_ev_snapshot_valid($snapshot, $now) {
    return is_array($snapshot) && ($snapshot['schema']??0)===2 && is_int($snapshot['fetched_at']??null)
        && $snapshot['fetched_at']<=$now && $now-$snapshot['fetched_at']<=86400 && is_array($snapshot['items']??null);
}
function nalkkul_ev_search($region, $district = '', $page = '1') {
    $query=nalkkul_ev_validate_query($region,$district,$page);
    if (is_wp_error($query)) return $query;
    $now=time(); $key='nalkkul_ev_v2_'.md5(wp_json_encode($query));
    $cached=get_transient($key);
    if (nalkkul_ev_snapshot_valid($cached,$now) && ($cached['query']??null)===$query && $now-$cached['fetched_at']<=60) return nalkkul_ev_present($cached);
    $last=get_transient($key.'_last');
    if (!nalkkul_ev_snapshot_valid($last,$now) || ($last['query']??null)!==$query) $last=false;
    if (get_transient($key.'_failed')) return $last?nalkkul_ev_present($last,true):new WP_Error('ev_backoff','데이터 연결을 확인 중입니다. 1분 뒤 다시 조회하세요.');
    $result=nalkkul_ev_request_page($query);
    if (is_wp_error($result)) {
        set_transient($key.'_failed',1,60);
        return $last?nalkkul_ev_present($last,true):$result;
    }
    set_transient($key,$result,60); set_transient($key.'_last',$result,86400); delete_transient($key.'_failed');
    return nalkkul_ev_present($result);
}
