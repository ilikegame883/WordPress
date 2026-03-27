<?php
/**
 * Plugin Name: Thisgun Real Estate
 * Description: 아파트 실거래가 조회 (국토교통부 API)
 * Author: ThisGun
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Region codes (서울 25개 구)
 * ────────────────────────────────────────────── */
function thisgun_re_regions() {
    return array(
        '11110' => '서울 종로구',   '11140' => '서울 중구',     '11170' => '서울 용산구',
        '11200' => '서울 성동구',   '11215' => '서울 광진구',   '11230' => '서울 동대문구',
        '11260' => '서울 중랑구',   '11290' => '서울 성북구',   '11305' => '서울 강북구',
        '11320' => '서울 도봉구',   '11350' => '서울 노원구',   '11380' => '서울 은평구',
        '11410' => '서울 서대문구', '11440' => '서울 마포구',   '11470' => '서울 양천구',
        '11500' => '서울 강서구',   '11530' => '서울 구로구',   '11545' => '서울 금천구',
        '11560' => '서울 영등포구', '11590' => '서울 동작구',   '11620' => '서울 관악구',
        '11650' => '서울 서초구',   '11680' => '서울 강남구',   '11710' => '서울 송파구',
        '11740' => '서울 강동구',
    );
}

/* ──────────────────────────────────────────────
 *  Fetch API data (server-side, cached)
 * ────────────────────────────────────────────── */
function thisgun_re_fetch( $lawd_cd, $deal_ymd ) {
    if ( ! defined( 'THISGUN_DATA_GO_KR_KEY' ) || empty( THISGUN_DATA_GO_KR_KEY ) ) {
        return new WP_Error( 'no_key', 'API 키가 설정되지 않았습니다.' );
    }

    $regions = thisgun_re_regions();
    if ( ! isset( $regions[ $lawd_cd ] ) ) {
        return new WP_Error( 'bad_region', '유효하지 않은 지역코드입니다.' );
    }

    if ( ! preg_match( '/^\d{6}$/', $deal_ymd ) ) {
        return new WP_Error( 'bad_date', '유효하지 않은 거래년월입니다.' );
    }

    $cache_key = 'thisgun_re_' . $lawd_cd . '_' . $deal_ymd;
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        return $cached;
    }

    $url = 'http://openapi.molit.go.kr/OpenAPI_ToolInstall498/service/rest/RTMSOBJSvc/getRTMSDataSvcAptTradeDev'
         . '?serviceKey=' . rawurlencode( THISGUN_DATA_GO_KR_KEY )
         . '&LAWD_CD=' . $lawd_cd
         . '&DEAL_YMD=' . $deal_ymd
         . '&pageNo=1'
         . '&numOfRows=100';

    $response = wp_remote_get( $url, array( 'timeout' => 15 ) );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'api_fail', 'API 연결에 실패했습니다: ' . $response->get_error_message() );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        // API 미승인 또는 서버 오류 시 안내 메시지
        if ( $code === 403 ) {
            return new WP_Error( 'api_fail', '이 API는 data.go.kr에서 "국토교통부 아파트매매 실거래 상세 자료" 활용 신청 및 승인이 필요합니다. 마이페이지에서 승인 상태를 확인해주세요.' );
        }
        return new WP_Error( 'api_fail', 'API 서비스가 일시적으로 사용할 수 없습니다. (HTTP ' . $code . ')' );
    }

    $body = wp_remote_retrieve_body( $response );
    $xml  = @simplexml_load_string( $body );

    if ( ! $xml ) {
        return new WP_Error( 'parse_fail', 'API 응답을 파싱할 수 없습니다.' );
    }

    // Check result code
    $result_code = (string) ( $xml->header->resultCode ?? '' );
    if ( $result_code !== '00' ) {
        $result_msg = (string) ( $xml->header->resultMsg ?? '알 수 없는 오류' );
        return new WP_Error( 'api_error', 'API 오류: ' . $result_msg );
    }

    $items = $xml->body->items->item ?? array();
    $data  = array();

    foreach ( $items as $item ) {
        $amount_raw = trim( (string) ( $item->{'거래금액'} ?? '0' ) );
        $amount_raw = str_replace( ',', '', $amount_raw );
        $amount     = (int) $amount_raw;

        $area = (float) ( $item->{'전용면적'} ?? 0 );

        $data[] = array(
            'apt_name'    => trim( (string) ( $item->{'아파트'} ?? $item->{'aptNm'} ?? '' ) ),
            'area'        => $area,
            'area_pyung'  => round( $area / 3.3058, 1 ),
            'floor'       => trim( (string) ( $item->{'층'} ?? '' ) ),
            'amount'      => $amount,
            'deal_day'    => trim( (string) ( $item->{'일'} ?? '' ) ),
            'build_year'  => trim( (string) ( $item->{'건축년도'} ?? '' ) ),
        );
    }

    if ( ! empty( $data ) ) {
        $ttl = defined('THISGUN_CACHE_REALESTATE') ? THISGUN_CACHE_REALESTATE : 3600; set_transient( $cache_key, $data, $ttl );
    }

    return $data;
}

/* ──────────────────────────────────────────────
 *  Format amount: 만원 → 억 표시
 * ────────────────────────────────────────────── */
function thisgun_re_format_amount( $amount ) {
    if ( $amount >= 10000 ) {
        $eok   = floor( $amount / 10000 );
        $rest  = $amount % 10000;
        if ( $rest > 0 ) {
            return $eok . '억 ' . number_format( $rest ) . '만';
        }
        return $eok . '억';
    }
    return number_format( $amount ) . '만';
}

/* ──────────────────────────────────────────────
 *  AJAX handler
 * ────────────────────────────────────────────── */
function thisgun_re_ajax_search() {
    check_ajax_referer( 'thisgun_re_nonce', 'nonce' );

    $lawd_cd  = sanitize_text_field( $_POST['lawd_cd'] ?? '' );
    $deal_ymd = sanitize_text_field( $_POST['deal_ymd'] ?? '' );

    $data = thisgun_re_fetch( $lawd_cd, $deal_ymd );

    if ( is_wp_error( $data ) ) {
        wp_send_json_error( array( 'message' => $data->get_error_message() ) );
    }

    if ( empty( $data ) ) {
        wp_send_json_success( array(
            'items'   => array(),
            'summary' => null,
            'message' => '해당 기간에 거래 내역이 없습니다.',
        ) );
    }

    // Build summary
    $amounts = array_column( $data, 'amount' );
    $total   = count( $data );
    $avg     = round( array_sum( $amounts ) / $total );
    $max_amt = max( $amounts );
    $min_amt = min( $amounts );

    // Top 3 most traded apartments
    $apt_counts = array();
    foreach ( $data as $row ) {
        $name = $row['apt_name'];
        if ( ! isset( $apt_counts[ $name ] ) ) {
            $apt_counts[ $name ] = 0;
        }
        $apt_counts[ $name ]++;
    }
    arsort( $apt_counts );
    $top3 = array_slice( $apt_counts, 0, 3, true );
    $top3_list = array();
    foreach ( $top3 as $name => $cnt ) {
        $top3_list[] = array( 'name' => $name, 'count' => $cnt );
    }

    // Format items for output
    $formatted = array();
    foreach ( $data as $row ) {
        $formatted[] = array(
            'apt_name'    => $row['apt_name'],
            'area'        => $row['area'],
            'area_pyung'  => $row['area_pyung'],
            'floor'       => $row['floor'],
            'amount'      => $row['amount'],
            'amount_fmt'  => thisgun_re_format_amount( $row['amount'] ),
            'deal_day'    => $row['deal_day'],
            'build_year'  => $row['build_year'],
        );
    }

    wp_send_json_success( array(
        'items'   => $formatted,
        'summary' => array(
            'total'    => $total,
            'avg'      => thisgun_re_format_amount( $avg ),
            'avg_raw'  => $avg,
            'max'      => thisgun_re_format_amount( $max_amt ),
            'max_raw'  => $max_amt,
            'min'      => thisgun_re_format_amount( $min_amt ),
            'min_raw'  => $min_amt,
            'top3'     => $top3_list,
        ),
    ) );
}
add_action( 'wp_ajax_thisgun_re_search', 'thisgun_re_ajax_search' );
add_action( 'wp_ajax_nopriv_thisgun_re_search', 'thisgun_re_ajax_search' );

/* ──────────────────────────────────────────────
 *  Shortcode: [thisgun_realestate]
 * ────────────────────────────────────────────── */
add_shortcode( 'thisgun_realestate', function () {
    $regions = thisgun_re_regions();

    // Generate last 6 months
    $months = array();
    for ( $i = 0; $i < 6; $i++ ) {
        $ts    = strtotime( "-{$i} months" );
        $val   = date( 'Ym', $ts );
        $label = date( 'Y년 m월', $ts );
        $months[] = array( 'value' => $val, 'label' => $label );
    }

    $nonce = wp_create_nonce( 'thisgun_re_nonce' );

    ob_start();
    ?>
    <style>
    /* ── Real Estate Widget ── */
    .tg-re{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-re *{box-sizing:border-box}
    .tg-re-hero{background:linear-gradient(135deg,#1e3a5f 0%,#2d5a87 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-re-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-re-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-re-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-re-controls select,.tg-re-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-re-controls select{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:140px;cursor:pointer;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
    .tg-re-controls select option{color:#333;background:#fff}
    .tg-re-controls button{background:#fff;color:#1e3a5f;font-weight:700;cursor:pointer;min-width:100px;transition:background .2s,transform .1s}
    .tg-re-controls button:hover{background:#e8f0fe}
    .tg-re-controls button:active{transform:scale(.97)}
    .tg-re-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* Summary cards */
    .tg-re-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:20px}
    .tg-re-card{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0}
    .tg-re-card-label{font-size:12px;color:#888;margin-bottom:4px;font-weight:500}
    .tg-re-card-value{font-size:20px;font-weight:800;color:#1e3a5f}
    .tg-re-card-value.high{color:#d32f2f}
    .tg-re-card-value.low{color:#1565c0}
    .tg-re-card-sub{font-size:11px;color:#aaa;margin-top:4px}

    /* Top 3 */
    .tg-re-top3{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-top3 h4{margin:0 0 12px;font-size:14px;font-weight:700;color:#333}
    .tg-re-top3-list{display:flex;flex-direction:column;gap:8px}
    .tg-re-top3-item{display:flex;align-items:center;gap:10px;font-size:13px}
    .tg-re-top3-rank{width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0}
    .tg-re-top3-rank.r1{background:#ffd700}
    .tg-re-top3-rank.r2{background:#c0c0c0}
    .tg-re-top3-rank.r3{background:#cd7f32}
    .tg-re-top3-name{font-weight:600;color:#333}
    .tg-re-top3-cnt{color:#888;margin-left:auto;font-size:12px}

    /* Sort controls */
    .tg-re-sort{display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap}
    .tg-re-sort button{padding:6px 14px;border-radius:8px;border:1px solid #e0e0e0;background:#fff;font-size:12px;color:#555;cursor:pointer;font-weight:500;transition:all .15s}
    .tg-re-sort button.active{background:#1e3a5f;color:#fff;border-color:#1e3a5f}
    .tg-re-sort button:hover:not(.active){background:#f5f5f5}

    /* Table */
    .tg-re-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-re-table{width:100%;border-collapse:collapse;min-width:640px;background:#fff}
    .tg-re-table thead th{background:#f8f9fb;padding:12px 14px;font-size:12px;font-weight:700;color:#555;text-align:left;border-bottom:2px solid #e8e8e8;white-space:nowrap;position:sticky;top:0}
    .tg-re-table tbody tr{transition:background .15s}
    .tg-re-table tbody tr:hover{background:#f0f6ff}
    .tg-re-table tbody td{padding:11px 14px;font-size:13px;color:#333;border-bottom:1px solid #f2f2f2;white-space:nowrap}
    .tg-re-table .amt-high{color:#d32f2f;font-weight:700}
    .tg-re-table .amt-low{color:#1565c0;font-weight:700}
    .tg-re-table .amt-mid{color:#333;font-weight:600}

    /* State messages */
    .tg-re-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-re-msg.error{color:#d32f2f}
    .tg-re-loading{display:none;text-align:center;padding:40px 20px}
    .tg-re-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#1e3a5f;border-radius:50%;animation:tgReSpin .7s linear infinite}
    @keyframes tgReSpin{to{transform:rotate(360deg)}}
    .tg-re-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Responsive */
    @media(max-width:600px){
        .tg-re-hero{padding:24px 18px}
        .tg-re-hero h2{font-size:20px}
        .tg-re-controls{flex-direction:column}
        .tg-re-controls select,.tg-re-controls button{width:100%}
        .tg-re-summary{grid-template-columns:repeat(2,1fr)}
    }

    /* Dark mode */
    body.dark-mode .tg-re-hero{background:linear-gradient(135deg,#0f1f33 0%,#1a3352 100%)}
    body.dark-mode .tg-re-card,body.dark-mode .tg-re-top3{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-re-card-label{color:#71717a}
    body.dark-mode .tg-re-card-value{color:#93c5fd}
    body.dark-mode .tg-re-card-sub{color:#52525b}
    body.dark-mode .tg-re-top3 h4{color:#e4e4e7}
    body.dark-mode .tg-re-top3-name{color:#e4e4e7}
    body.dark-mode .tg-re-top3-cnt{color:#71717a}
    body.dark-mode .tg-re-sort button{background:#1f2937;border-color:#374151;color:#a1a1aa}
    body.dark-mode .tg-re-sort button.active{background:#1e3a5f;color:#fff;border-color:#1e3a5f}
    body.dark-mode .tg-re-sort button:hover:not(.active){background:#374151}
    body.dark-mode .tg-re-table-wrap{border-color:#374151}
    body.dark-mode .tg-re-table{background:#1f2937}
    body.dark-mode .tg-re-table thead th{background:#111827;color:#a1a1aa;border-bottom-color:#374151}
    body.dark-mode .tg-re-table tbody tr:hover{background:#263040}
    body.dark-mode .tg-re-table tbody td{color:#d1d5db;border-bottom-color:#2d3748}
    body.dark-mode .tg-re-table .amt-mid{color:#d1d5db}
    body.dark-mode .tg-re-msg{color:#71717a}
    body.dark-mode .tg-re-loading .spinner{border-color:#374151;border-top-color:#93c5fd}
    body.dark-mode .tg-re-loading p{color:#71717a}
    </style>

    <div class="tg-re">
        <!-- Hero -->
        <div class="tg-re-hero">
            <h2>아파트 실거래가 조회</h2>
            <p>국토교통부 실거래가 공개시스템 데이터</p>
            <div class="tg-re-controls">
                <select id="tg-re-region">
                    <option value="">지역을 선택하세요</option>
                    <?php foreach ( $regions as $code => $name ) : ?>
                    <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-re-month">
                    <?php foreach ( $months as $m ) : ?>
                    <option value="<?php echo esc_attr( $m['value'] ); ?>"><?php echo esc_html( $m['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button id="tg-re-search" type="button">조회</button>
            </div>
        </div>

        <!-- Loading -->
        <div class="tg-re-loading" id="tg-re-loading">
            <div class="spinner"></div>
            <p>실거래가를 조회하고 있습니다...</p>
        </div>

        <!-- Results container -->
        <div id="tg-re-results"></div>
    </div>

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
        var nonce   = '<?php echo esc_js( $nonce ); ?>';

        var btnSearch  = document.getElementById('tg-re-search');
        var selRegion  = document.getElementById('tg-re-region');
        var selMonth   = document.getElementById('tg-re-month');
        var loading    = document.getElementById('tg-re-loading');
        var resultsDiv = document.getElementById('tg-re-results');

        var currentData = [];
        var currentSort = 'amount_desc';
        var summary     = null;

        btnSearch.addEventListener('click', function(){
            var region = selRegion.value;
            var month  = selMonth.value;
            if(!region){
                alert('지역을 선택해주세요.');
                return;
            }
            doSearch(region, month);
        });

        function doSearch(region, month){
            loading.style.display = 'block';
            resultsDiv.innerHTML  = '';
            btnSearch.disabled    = true;

            var fd = new FormData();
            fd.append('action','thisgun_re_search');
            fd.append('nonce', nonce);
            fd.append('lawd_cd', region);
            fd.append('deal_ymd', month);

            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-re-msg error">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-re-msg">'+(res.data.message||'거래 내역이 없습니다.')+'</div>';
                    return;
                }
                currentData = res.data.items;
                summary     = res.data.summary;
                currentSort = 'amount_desc';
                renderAll();
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-re-msg error">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderAll(){
            var html = '';
            // Summary cards
            if(summary){
                html+='<div class="tg-re-summary">';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">총 거래건수</div><div class="tg-re-card-value">'+summary.total+'<span style="font-size:14px;font-weight:400;color:#888"> 건</span></div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">평균 거래가</div><div class="tg-re-card-value">'+summary.avg+'</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">최고가</div><div class="tg-re-card-value high">'+summary.max+'</div></div>';
                html+='<div class="tg-re-card"><div class="tg-re-card-label">최저가</div><div class="tg-re-card-value low">'+summary.min+'</div></div>';
                html+='</div>';

                // Top 3
                if(summary.top3&&summary.top3.length>0){
                    html+='<div class="tg-re-top3"><h4>거래 많은 아파트 TOP 3</h4><div class="tg-re-top3-list">';
                    for(var i=0;i<summary.top3.length;i++){
                        var t=summary.top3[i];
                        html+='<div class="tg-re-top3-item"><span class="tg-re-top3-rank r'+(i+1)+'">'+(i+1)+'</span><span class="tg-re-top3-name">'+escHtml(t.name)+'</span><span class="tg-re-top3-cnt">'+t.count+'건</span></div>';
                    }
                    html+='</div></div>';
                }
            }

            // Sort buttons
            html+='<div class="tg-re-sort">';
            html+=sortBtn('amount_desc','거래금액 높은순');
            html+=sortBtn('amount_asc','거래금액 낮은순');
            html+=sortBtn('area_desc','면적 넓은순');
            html+=sortBtn('deal_desc','거래일 최신순');
            html+='</div>';

            // Sort data
            var sorted = currentData.slice();
            sortData(sorted, currentSort);

            // Determine high/low thresholds
            var amounts = sorted.map(function(r){return r.amount;});
            var maxA = Math.max.apply(null,amounts);
            var minA = Math.min.apply(null,amounts);
            var range = maxA - minA;
            var highThresh = maxA - range*0.2;
            var lowThresh  = minA + range*0.2;

            // Table
            html+='<div class="tg-re-table-wrap"><table class="tg-re-table"><thead><tr>';
            html+='<th>아파트명</th><th>전용면적</th><th>층</th><th>거래금액</th><th>거래일</th><th>건축년도</th>';
            html+='</tr></thead><tbody>';

            var ym = selMonth.value;
            var dealY = ym.substring(0,4);
            var dealM = ym.substring(4,6);

            for(var i=0;i<sorted.length;i++){
                var r=sorted[i];
                var amtClass = 'amt-mid';
                if(r.amount >= highThresh) amtClass='amt-high';
                else if(r.amount <= lowThresh) amtClass='amt-low';

                var dealDate = dealY+'.'+dealM+'.'+padDay(r.deal_day);

                html+='<tr>';
                html+='<td>'+escHtml(r.apt_name)+'</td>';
                html+='<td>'+r.area+'㎡ <span style="color:#888;font-size:11px">('+r.area_pyung+'평)</span></td>';
                html+='<td>'+escHtml(r.floor)+'층</td>';
                html+='<td class="'+amtClass+'">'+escHtml(r.amount_fmt)+'</td>';
                html+='<td>'+dealDate+'</td>';
                html+='<td>'+escHtml(r.build_year)+'</td>';
                html+='</tr>';
            }
            html+='</tbody></table></div>';

            resultsDiv.innerHTML = html;

            // Bind sort buttons
            var sortBtns = resultsDiv.querySelectorAll('.tg-re-sort button');
            for(var i=0;i<sortBtns.length;i++){
                sortBtns[i].addEventListener('click',function(){
                    currentSort = this.getAttribute('data-sort');
                    renderAll();
                });
            }
        }

        function sortBtn(key, label){
            var cls = currentSort===key?' active':'';
            return '<button data-sort="'+key+'" class="'+cls+'">'+label+'</button>';
        }

        function sortData(arr, key){
            arr.sort(function(a,b){
                switch(key){
                    case 'amount_desc': return b.amount - a.amount;
                    case 'amount_asc':  return a.amount - b.amount;
                    case 'area_desc':   return b.area - a.area;
                    case 'deal_desc':   return parseInt(b.deal_day||0) - parseInt(a.deal_day||0);
                    default: return 0;
                }
            });
        }

        function padDay(d){
            d=String(parseInt(d)||0);
            return d.length<2?'0'+d:d;
        }

        function escHtml(s){
            if(!s)return'';
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s));
            return d.innerHTML;
        }
    })();
    </script>
    <?php
    return ob_get_clean();
} );
