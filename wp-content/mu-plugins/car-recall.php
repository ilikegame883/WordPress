<?php
/**
 * Plugin Name: Thisgun Car Recall (리콜 조회)
 * Description: 소비자24 리콜정보 OpenAPI 연동 (shortcode: [nalkkul_carrecall])
 * Author: Nalkkul
 * Version: 2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'NALKKUL_CARRECALL_API', 'https://www.consumer.go.kr/openapi/recall/contents/index.do' );
define( 'NALKKUL_CARRECALL_RATE_LIMIT', 30 );

// 메뉴ID → 메뉴명 매핑
function nalkkul_carrecall_categories() {
    return array(
        '0301' => '자동차',
        '0101' => '공산품',
        '0201' => '식품',
        '0204' => '의약품',
        '0206' => '화장품',
        '0207' => '의료기기',
        '0401' => '생활화학제품',
        '0501' => '해외리콜',
    );
}

function nalkkul_carrecall_cache_ttl() {
    return defined( 'NALKKUL_CACHE_CARRECALL' ) ? (int) NALKKUL_CACHE_CARRECALL : 3600;
}

function nalkkul_carrecall_check_rate_limit() {
    $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key = 'nalkkul_carrecall_rl_' . md5( $ip );
    $data = get_transient( $key );
    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1 ), HOUR_IN_SECONDS );
        return true;
    }
    if ( $data['count'] >= NALKKUL_CARRECALL_RATE_LIMIT ) {
        return false;
    }
    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/* ── AJAX Handler ── */
add_action( 'wp_ajax_nalkkul_carrecall_search', 'nalkkul_carrecall_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_carrecall_search', 'nalkkul_carrecall_ajax' );

function nalkkul_carrecall_ajax() {
    check_ajax_referer( 'nalkkul_carrecall_nonce', 'nonce' );

    if ( ! nalkkul_carrecall_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요.' ) );
    }

    $api_key = defined( 'NALKKUL_CONSUMER_RECALL_KEY' ) ? NALKKUL_CONSUMER_RECALL_KEY : '';
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'message' => '리콜 API 키가 설정되지 않았습니다. wp-config.php에 NALKKUL_CONSUMER_RECALL_KEY를 설정해주세요.' ) );
    }

    $keyword  = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
    $page     = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
    $category = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '0301';

    // Validate category
    $cats = nalkkul_carrecall_categories();
    if ( ! isset( $cats[ $category ] ) ) {
        $category = '0301';
    }

    // Cache
    $cache_key = 'nalkkul_recall_' . md5( $category . '_' . $keyword . '_' . $page );
    $cached = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // Build URL
    $url = NALKKUL_CARRECALL_API . '?serviceKey=' . rawurlencode( $api_key )
        . '&pageNo=' . $page
        . '&cntPerPage=10'
        . '&cntntsId=' . $category;

    if ( ! empty( $keyword ) ) {
        $url .= '&productNm=' . rawurlencode( $keyword );
    }

    $response = wp_remote_get( $url, array(
        'timeout' => 15,
        'headers' => array( 'User-Agent' => 'Mozilla/5.0' ),
    ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => 'API 요청 중 오류가 발생했습니다.' ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = wp_remote_retrieve_body( $response );

    // Parse XML
    libxml_use_internal_errors( true );
    $xml = simplexml_load_string( $body );
    libxml_clear_errors();

    if ( ! $xml ) {
        wp_send_json_error( array( 'message' => 'API 응답을 파싱할 수 없습니다.' ) );
    }

    // Check response code
    $ret_code = (string) ( $xml->channel->return->code ?? $xml->return->code ?? '99' );
    if ( $ret_code === '50' ) {
        wp_send_json_error( array( 'message' => '등록되지 않은 서비스키입니다. 소비자24에서 API 키를 확인해주세요.' ) );
    }
    if ( $ret_code !== '00' ) {
        $ret_msg = (string) ( $xml->channel->return->codeMsg ?? $xml->return->codeMsg ?? '오류' );
        wp_send_json_error( array( 'message' => 'API 오류: ' . $ret_msg ) );
    }

    $total = (int) ( $xml->channel->return->allCnt ?? 0 );
    $items = array();

    $contents = $xml->channel->content ?? array();
    foreach ( $contents as $c ) {
        $items[] = array(
            'recallSn'     => (string) $c->recallSn,
            'productNm'    => trim( (string) $c->productNm ),
            'makr'         => trim( (string) $c->makr ),
            'bsnmNm'       => trim( (string) $c->bsnmNm ),
            'mnfcturPd'    => trim( (string) $c->mnfcturPd ),
            'modlNmInfo'   => trim( (string) $c->modlNmInfo ),
            'shrtcomCn'    => trim( (string) $c->shrtcomCn ),
            'recallSe'     => trim( (string) $c->recallSe ),
            'recallBgnde'  => trim( (string) $c->recallBgnde ),
            'recallEndde'  => trim( (string) $c->recallEndde ),
            'recallPublictBgnde' => trim( (string) $c->recallPublictBgnde ),
            'injryCauseResult'   => trim( (string) $c->injryCauseResult ),
            'cnsmrGhvrTips'      => trim( (string) $c->cnsmrGhvrTips ),
            'recallProcssInfo'   => trim( (string) $c->recallProcssInfo ),
            'recallEntrpsInfo'   => trim( (string) $c->recallEntrpsInfo ),
            'recallImgUrls'      => trim( (string) $c->recallImgUrls ),
        );
    }

    $result = array(
        'totalCount' => $total,
        'page'       => $page,
        'totalPages' => max( 1, ceil( $total / 10 ) ),
        'category'   => $category,
        'categoryNm' => $cats[ $category ] ?? '',
        'items'      => $items,
    );

    $ttl = nalkkul_carrecall_cache_ttl();
    if ( $ttl > 0 ) {
        set_transient( $cache_key, $result, $ttl );
    }

    wp_send_json_success( $result );
}

/* ── Shortcode ── */
add_shortcode( 'nalkkul_carrecall', 'nalkkul_carrecall_shortcode' );

function nalkkul_carrecall_shortcode() {
    add_action( 'wp_footer', 'nalkkul_carrecall_inline_assets', 99 );
    $nonce = wp_create_nonce( 'nalkkul_carrecall_nonce' );
    $cats = nalkkul_carrecall_categories();

    ob_start();
    ?>
    <div class="tg-carrecall-wrap" id="tg-carrecall-app"
         data-nonce="<?php echo esc_attr( $nonce ); ?>"
         data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">

        <div class="tg-carrecall-hero">
            <div class="tg-carrecall-hero-icon">⚠️</div>
            <h2>리콜 정보 조회</h2>
            <p class="tg-carrecall-subtitle">자동차, 식품, 공산품, 의약품 등 리콜 정보를 검색하세요</p>
        </div>

        <div class="tg-carrecall-search">
            <div class="tg-carrecall-cat-row">
                <?php foreach ( $cats as $id => $name ) : ?>
                <label class="tg-carrecall-cat-chip">
                    <input type="radio" name="tg-recall-cat" value="<?php echo esc_attr( $id ); ?>" <?php echo $id === '0301' ? 'checked' : ''; ?>>
                    <span><?php echo esc_html( $name ); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="tg-carrecall-search-row">
                <input type="text" class="tg-carrecall-input" id="tg-carrecall-input"
                       placeholder="제품명 또는 제조사 입력 (예: 현대, 소나타)" autocomplete="off" spellcheck="false">
                <button class="tg-carrecall-btn" id="tg-carrecall-btn">조회</button>
            </div>
            <div class="tg-carrecall-tags">
                <span class="tg-carrecall-tag" data-keyword="현대" data-cat="0301">🚗 현대</span>
                <span class="tg-carrecall-tag" data-keyword="기아" data-cat="0301">🚗 기아</span>
                <span class="tg-carrecall-tag" data-keyword="BMW" data-cat="0301">🚗 BMW</span>
                <span class="tg-carrecall-tag" data-keyword="벤츠" data-cat="0301">🚗 벤츠</span>
                <span class="tg-carrecall-tag" data-keyword="테슬라" data-cat="0301">🚗 테슬라</span>
                <span class="tg-carrecall-tag" data-keyword="" data-cat="0201">🍔 식품 전체</span>
                <span class="tg-carrecall-tag" data-keyword="" data-cat="0206">💄 화장품 전체</span>
            </div>
        </div>

        <div id="tg-carrecall-result"></div>
    </div>
    <?php
    return ob_get_clean();
}

/* ── CSS & JS ── */
function nalkkul_carrecall_inline_assets() {
    ?>
    <style>
    .tg-carrecall-wrap{max-width:860px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
    .tg-carrecall-wrap *{box-sizing:border-box}
    .tg-carrecall-hero{background:linear-gradient(135deg,#b71c1c 0%,#e65100 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-carrecall-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-carrecall-hero h2{color:#fff;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-carrecall-subtitle{color:rgba(255,255,255,.8);font-size:14px;margin:0}
    .tg-carrecall-search{background:#fff3e0;padding:24px;border-left:4px solid #e65100}
    .tg-carrecall-cat-row{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
    .tg-carrecall-cat-chip{cursor:pointer}
    .tg-carrecall-cat-chip input{display:none}
    .tg-carrecall-cat-chip span{display:inline-block;padding:8px 16px;border-radius:20px;font-size:13px;font-weight:700;background:#fff;border:2px solid #ffccbc;color:#e65100;transition:all .2s}
    .tg-carrecall-cat-chip input:checked+span{background:#e65100;color:#fff;border-color:#e65100}
    .tg-carrecall-cat-chip:hover span{border-color:#e65100}
    .tg-carrecall-search-row{display:flex;gap:8px;flex-wrap:wrap}
    .tg-carrecall-input{flex:1;min-width:200px;padding:14px 20px;border:2px solid #ff6d00;border-radius:8px;font-size:16px;outline:none;background:#fff;color:#333;transition:box-shadow .2s}
    .tg-carrecall-input::placeholder{color:#bbb}
    .tg-carrecall-input:focus{box-shadow:0 0 0 3px rgba(230,81,0,.15)}
    .tg-carrecall-btn{background:#e65100;color:#fff;font-weight:800;border:none;padding:14px 32px;border-radius:8px;cursor:pointer;font-size:15px;transition:background .2s;white-space:nowrap}
    .tg-carrecall-btn:hover{background:#bf360c}
    .tg-carrecall-btn:disabled{opacity:.5;cursor:not-allowed}
    .tg-carrecall-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
    .tg-carrecall-tag{background:#fff;border:1px solid #ff8a65;color:#e65100;padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;transition:all .2s;font-weight:600}
    .tg-carrecall-tag:hover{background:#e65100;color:#fff}
    .tg-carrecall-summary{padding:16px 24px;background:#fbe9e7;color:#bf360c;font-weight:700;font-size:15px;border-bottom:1px solid #ffccbc}
    .tg-carrecall-card{background:#fff;border-left:4px solid #e65100;padding:20px 24px;border-bottom:1px solid #f5f5f5;transition:background .15s}
    .tg-carrecall-card:hover{background:#fff8e1}
    .tg-carrecall-card:last-of-type{border-radius:0 0 0 16px}
    .tg-carrecall-card-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px}
    .tg-carrecall-maker{font-weight:800;color:#333;font-size:15px}
    .tg-carrecall-date{background:#fbe9e7;color:#e65100;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700}
    .tg-carrecall-model{font-size:17px;font-weight:700;color:#b71c1c;margin-bottom:10px;line-height:1.4}
    .tg-carrecall-field{margin-bottom:8px}
    .tg-carrecall-label{font-size:11px;color:#999;font-weight:700;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px}
    .tg-carrecall-value{font-size:14px;color:#333;line-height:1.6}
    .tg-carrecall-img{max-width:100%;border-radius:8px;margin-top:8px}
    .tg-carrecall-expand{color:#e65100;font-size:13px;cursor:pointer;font-weight:600;margin-top:8px;display:inline-block}
    .tg-carrecall-expand:hover{text-decoration:underline}
    .tg-carrecall-detail{display:none;margin-top:12px;padding-top:12px;border-top:1px dashed #ffccbc}
    .tg-carrecall-pagination{display:flex;justify-content:center;gap:8px;padding:20px;background:#fafafa;border-radius:0 0 16px 16px}
    .tg-carrecall-page-btn{background:#fff;border:1px solid #ddd;color:#666;padding:8px 16px;border-radius:6px;cursor:pointer;font-size:14px;transition:all .2s}
    .tg-carrecall-page-btn:hover{border-color:#e65100;color:#e65100}
    .tg-carrecall-page-btn.active{background:#e65100;color:#fff;border-color:#e65100}
    .tg-carrecall-loading{text-align:center;padding:40px;color:#e65100}
    .tg-carrecall-loading-spinner{display:inline-block;width:28px;height:28px;border:3px solid #ffccbc;border-top-color:#e65100;border-radius:50%;animation:tgSpin .8s linear infinite;margin-bottom:12px}
    @keyframes tgSpin{to{transform:rotate(360deg)}}
    .tg-carrecall-error{background:#fce4ec;border:1px solid #f8bbd0;border-radius:12px;padding:20px;margin:16px 0;color:#c62828;font-size:14px;text-align:center}
    .tg-carrecall-empty{text-align:center;padding:40px;color:#999;font-size:15px;background:#fafafa;border-radius:0 0 16px 16px}
    body.dark-mode .tg-carrecall-hero{background:linear-gradient(135deg,#7f0000 0%,#bf360c 100%)}
    body.dark-mode .tg-carrecall-search{background:#2d1b0e;border-left-color:#ff6d00}
    body.dark-mode .tg-carrecall-input{background:#1a1a2e;color:#e0e0e0;border-color:#ff6d00}
    body.dark-mode .tg-carrecall-cat-chip span{background:#1a1a2e;color:#ff8a65;border-color:#5d4037}
    body.dark-mode .tg-carrecall-cat-chip input:checked+span{background:#e65100;color:#fff}
    body.dark-mode .tg-carrecall-tag{background:#1a1a2e;color:#ff8a65;border-color:#5d4037}
    body.dark-mode .tg-carrecall-summary{background:#3e2723;color:#ffab91}
    body.dark-mode .tg-carrecall-card{background:#1e1e2f;border-left-color:#ff6d00;border-bottom-color:#2d2d40}
    body.dark-mode .tg-carrecall-card:hover{background:#2a2a3e}
    body.dark-mode .tg-carrecall-maker{color:#e0e0e0}
    body.dark-mode .tg-carrecall-model{color:#ff8a65}
    body.dark-mode .tg-carrecall-value{color:#ccc}
    body.dark-mode .tg-carrecall-pagination{background:#16161f}
    body.dark-mode .tg-carrecall-page-btn{background:#1e1e2f;border-color:#333;color:#aaa}
    body.dark-mode .tg-carrecall-page-btn.active{background:#e65100;color:#fff}
    body.dark-mode .tg-carrecall-empty{background:#16161f;color:#888}
    body.dark-mode .tg-carrecall-error{background:#3e1b1b;border-color:#5d2020;color:#ff8a80}
    @media(max-width:600px){
        .tg-carrecall-hero{padding:28px 20px;border-radius:12px 12px 0 0}
        .tg-carrecall-hero h2{font-size:22px}
        .tg-carrecall-search{padding:16px}
        .tg-carrecall-search-row{flex-direction:column}
        .tg-carrecall-btn{width:100%;text-align:center}
        .tg-carrecall-card{padding:16px}
    }
    </style>
    <script>
    (function(){
        'use strict';
        var app=document.getElementById('tg-carrecall-app');
        if(!app)return;
        var AJAX=app.dataset.ajax,NONCE=app.dataset.nonce;
        var input=document.getElementById('tg-carrecall-input');
        var btn=document.getElementById('tg-carrecall-btn');
        var resultDiv=document.getElementById('tg-carrecall-result');

        function esc(s){var d=document.createElement('div');d.appendChild(document.createTextNode(s||''));return d.innerHTML;}
        function getCategory(){var c=app.querySelector('input[name="tg-recall-cat"]:checked');return c?c.value:'0301';}
        function fmtDate(r){if(!r)return'';r=String(r).replace(/\s+/g,'');if(/^\d{8}$/.test(r))return r.substr(0,4)+'.'+r.substr(4,2)+'.'+r.substr(6,2);return r;}
        function stripHtml(s){var d=document.createElement('div');d.innerHTML=s||'';return d.textContent||'';}

        function doSearch(page){
            var kw=input.value.trim();
            var cat=getCategory();
            btn.disabled=true;
            resultDiv.innerHTML='<div class="tg-carrecall-loading"><div class="tg-carrecall-loading-spinner"></div><div>리콜 정보 조회 중...</div></div>';

            var fd=new FormData();
            fd.append('action','nalkkul_carrecall_search');
            fd.append('nonce',NONCE);
            fd.append('keyword',kw);
            fd.append('category',cat);
            fd.append('page',page||1);

            fetch(AJAX,{method:'POST',body:fd})
            .then(function(r){return r.json();})
            .then(function(res){
                btn.disabled=false;
                if(!res.success){resultDiv.innerHTML='<div class="tg-carrecall-error">'+esc(res.data.message)+'</div>';return;}
                render(res.data);
            })
            .catch(function(){btn.disabled=false;resultDiv.innerHTML='<div class="tg-carrecall-error">네트워크 오류</div>';});
        }

        function render(data){
            if(!data.items||data.items.length===0){resultDiv.innerHTML='<div class="tg-carrecall-empty">검색 결과가 없습니다.</div>';return;}
            var h='<div class="tg-carrecall-summary">'+esc(data.categoryNm)+' 리콜 총 '+data.totalCount.toLocaleString()+'건 ('+data.page+'/'+data.totalPages+')</div>';

            data.items.forEach(function(it,idx){
                h+='<div class="tg-carrecall-card">';
                h+='<div class="tg-carrecall-card-header">';
                h+='<span class="tg-carrecall-maker">'+esc(it.makr||it.bsnmNm)+'</span>';
                h+='<span class="tg-carrecall-date">'+fmtDate(it.recallPublictBgnde)+'</span>';
                h+='</div>';
                h+='<div class="tg-carrecall-model">'+esc(it.productNm)+'</div>';

                if(it.modlNmInfo){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">모델명</div><div class="tg-carrecall-value">'+esc(it.modlNmInfo)+'</div></div>';}
                if(it.mnfcturPd){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">제조기간</div><div class="tg-carrecall-value">'+esc(it.mnfcturPd)+'</div></div>';}

                var defect=stripHtml(it.shrtcomCn||it.injryCauseResult||'');
                if(defect){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">결함 내용</div><div class="tg-carrecall-value">'+esc(defect)+'</div></div>';}

                // 상세보기 토글
                var hasDetail=it.cnsmrGhvrTips||it.recallProcssInfo||it.recallEntrpsInfo||it.recallImgUrls;
                if(hasDetail){
                    h+='<span class="tg-carrecall-expand" data-idx="'+idx+'">▼ 상세 보기</span>';
                    h+='<div class="tg-carrecall-detail" id="tg-recall-detail-'+idx+'">';
                    if(it.cnsmrGhvrTips){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">소비자 행동 요령</div><div class="tg-carrecall-value">'+esc(stripHtml(it.cnsmrGhvrTips))+'</div></div>';}
                    if(it.recallProcssInfo){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">리콜 절차</div><div class="tg-carrecall-value">'+esc(stripHtml(it.recallProcssInfo))+'</div></div>';}
                    if(it.recallEntrpsInfo){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">문의처</div><div class="tg-carrecall-value">'+esc(stripHtml(it.recallEntrpsInfo))+'</div></div>';}
                    if(it.recallBgnde){h+='<div class="tg-carrecall-field"><div class="tg-carrecall-label">리콜 기간</div><div class="tg-carrecall-value">'+fmtDate(it.recallBgnde)+' ~ '+fmtDate(it.recallEndde||'')+'</div></div>';}
                    if(it.recallImgUrls){h+='<img class="tg-carrecall-img" src="'+esc(it.recallImgUrls)+'" alt="리콜 이미지" loading="lazy">';}
                    h+='</div>';
                }
                h+='</div>';
            });

            // Pagination
            if(data.totalPages>1){
                h+='<div class="tg-carrecall-pagination">';
                if(data.page>1) h+='<button class="tg-carrecall-page-btn" data-page="'+(data.page-1)+'">&laquo;</button>';
                var s=Math.max(1,data.page-2),e=Math.min(data.totalPages,data.page+2);
                for(var i=s;i<=e;i++) h+='<button class="tg-carrecall-page-btn'+(i===data.page?' active':'')+'" data-page="'+i+'">'+i+'</button>';
                if(data.page<data.totalPages) h+='<button class="tg-carrecall-page-btn" data-page="'+(data.page+1)+'">&raquo;</button>';
                h+='</div>';
            }

            resultDiv.innerHTML=h;

            // Expand/collapse
            resultDiv.querySelectorAll('.tg-carrecall-expand').forEach(function(el){
                el.addEventListener('click',function(){
                    var d=document.getElementById('tg-recall-detail-'+this.dataset.idx);
                    if(d.style.display==='block'){d.style.display='none';this.textContent='▼ 상세 보기';}
                    else{d.style.display='block';this.textContent='▲ 접기';}
                });
            });

            // Pagination clicks
            resultDiv.querySelectorAll('.tg-carrecall-page-btn').forEach(function(b){
                b.addEventListener('click',function(){doSearch(parseInt(this.dataset.page));app.scrollIntoView({behavior:'smooth'});});
            });
        }

        btn.addEventListener('click',function(){doSearch(1);});
        input.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch(1);});

        app.querySelectorAll('.tg-carrecall-tag').forEach(function(t){
            t.addEventListener('click',function(){
                input.value=this.dataset.keyword;
                var cat=this.dataset.cat;
                if(cat){var r=app.querySelector('input[name="tg-recall-cat"][value="'+cat+'"]');if(r)r.checked=true;}
                doSearch(1);
            });
        });

        // 카테고리 변경 시 빈 검색으로 전체 조회
        app.querySelectorAll('input[name="tg-recall-cat"]').forEach(function(r){
            r.addEventListener('change',function(){doSearch(1);});
        });
    })();
    </script>
    <?php
}
