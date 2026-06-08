<?php
/**
 * Plugin Name: Thisgun Medicine Info (의약품 정보 검색)
 * Description: 공공데이터포털 의약품 정보 조회 (shortcode: [nalkkul_medicine])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Constants & Rate Limiting
 * ────────────────────────────────────────────── */

define( 'NALKKUL_MEDICINE_API', 'http://apis.data.go.kr/1471000/DrbEasyDrugInfoService/getDrbEasyDrugList' );
define( 'NALKKUL_MEDICINE_RATE_LIMIT', 30 );

function nalkkul_medicine_cache_ttl() {
    return defined( 'NALKKUL_CACHE_MEDICINE' ) ? (int) NALKKUL_CACHE_MEDICINE : 3600;
}

function nalkkul_medicine_check_rate_limit() {
    $ip  = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0' );
    $key = 'nalkkul_medicine_rl_' . md5( $ip );
    $data = get_transient( $key );

    if ( false === $data ) {
        set_transient( $key, array( 'count' => 1, 'start' => time() ), HOUR_IN_SECONDS );
        return true;
    }

    if ( $data['count'] >= NALKKUL_MEDICINE_RATE_LIMIT ) {
        return false;
    }

    $data['count']++;
    set_transient( $key, $data, HOUR_IN_SECONDS );
    return true;
}

/* ──────────────────────────────────────────────
 *  2. AJAX Handler
 * ────────────────────────────────────────────── */

add_action( 'wp_ajax_nalkkul_medicine_search',        'nalkkul_medicine_ajax' );
add_action( 'wp_ajax_nopriv_nalkkul_medicine_search',  'nalkkul_medicine_ajax' );

function nalkkul_medicine_ajax() {
    check_ajax_referer( 'nalkkul_medicine_nonce', 'nonce' );

    if ( ! nalkkul_medicine_check_rate_limit() ) {
        wp_send_json_error( array( 'message' => '조회 한도를 초과했습니다. 잠시 후 다시 시도해 주세요.' ) );
    }

    $keyword = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
    $page    = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;

    if ( empty( $keyword ) ) {
        wp_send_json_error( array( 'message' => '의약품명을 입력해 주세요.' ) );
    }

    if ( mb_strlen( $keyword ) < 1 || mb_strlen( $keyword ) > 50 ) {
        wp_send_json_error( array( 'message' => '검색어는 1~50자로 입력해 주세요.' ) );
    }

    // Check cache
    $cache_key = 'nalkkul_medicine_' . md5( $keyword . '_' . $page );
    $cached    = get_transient( $cache_key );
    if ( false !== $cached ) {
        wp_send_json_success( $cached );
    }

    // API key check
    $api_key = defined( 'NALKKUL_DATA_GO_KR_KEY' ) ? NALKKUL_DATA_GO_KR_KEY : '';
    if ( empty( $api_key ) ) {
        wp_send_json_error( array( 'message' => 'API 키가 설정되지 않았습니다.' ) );
    }

    $url = add_query_arg( array(
        'serviceKey' => $api_key,
        'pageNo'     => $page,
        'numOfRows'  => 8,
        'type'       => 'json',
        'itemName'   => $keyword,
    ), NALKKUL_MEDICINE_API );

    $response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => array( 'User-Agent' => 'Mozilla/5.0' ) ) );

    if ( is_wp_error( $response ) ) {
        wp_send_json_error( array( 'message' => 'API 요청 중 오류가 발생했습니다.' ) );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 403 ) {
        wp_send_json_error( array( 'message' => '서비스 준비 중입니다. 의약품 정보 API 승인 후 이용 가능합니다.', 'code' => 403 ) );
    }

    if ( $code !== 200 ) {
        wp_send_json_error( array( 'message' => 'API 응답 오류 (HTTP ' . $code . ')' ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    // Parse response
    $header = $body['header'] ?? $body['response']['header'] ?? array();
    $b      = $body['body'] ?? $body['response']['body'] ?? $body ?? array();

    $totalCount = intval( $b['totalCount'] ?? 0 );
    $items      = $b['items'] ?? array();

    // Handle various response structures
    if ( empty( $items ) && isset( $b['item'] ) ) {
        $items = $b['item'];
    }
    if ( ! is_array( $items ) ) {
        $items = array();
    }
    if ( ! empty( $items ) && ! isset( $items[0] ) ) {
        $items = array( $items );
    }

    $results = array();
    foreach ( $items as $item ) {
        $results[] = array(
            'itemName'           => $item['itemName'] ?? '',
            'entpName'           => $item['entpName'] ?? '',
            'efcyQesitm'         => $item['efcyQesitm'] ?? '',
            'useMethodQesitm'    => $item['useMethodQesitm'] ?? '',
            'atpnWarnQesitm'     => $item['atpnWarnQesitm'] ?? '',
            'atpnQesitm'         => $item['atpnQesitm'] ?? '',
            'intrcQesitm'        => $item['intrcQesitm'] ?? '',
            'seQesitm'           => $item['seQesitm'] ?? '',
            'depositMethodQesitm'=> $item['depositMethodQesitm'] ?? '',
            'itemImage'          => $item['itemImage'] ?? '',
        );
    }

    $result = array(
        'totalCount' => $totalCount,
        'page'       => $page,
        'totalPages' => ceil( $totalCount / 8 ),
        'items'      => $results,
    );

    // Cache
    $ttl = nalkkul_medicine_cache_ttl();
    if ( $ttl > 0 ) {
        set_transient( $cache_key, $result, $ttl );
    }

    wp_send_json_success( $result );
}

/* ──────────────────────────────────────────────
 *  3. Shortcode: [nalkkul_medicine]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_medicine', 'nalkkul_medicine_shortcode' );

function nalkkul_medicine_shortcode() {
    add_action( 'wp_footer', 'nalkkul_medicine_inline_assets', 99 );

    $nonce = wp_create_nonce( 'nalkkul_medicine_nonce' );

    ob_start();
    ?>
    <div class="tg-med-wrap" id="tg-med-app"
         data-nonce="<?php echo esc_attr( $nonce ); ?>"
         data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">

        <!-- Hero -->
        <div class="tg-med-hero">
            <div class="tg-med-hero-icon">&#128138;</div>
            <h2>의약품 정보 검색</h2>
            <p class="tg-med-subtitle">의약품의 효능, 사용법, 주의사항을 확인하세요</p>
        </div>

        <!-- Search -->
        <div class="tg-med-search">
            <div class="tg-med-search-row">
                <input type="text" class="tg-med-input" id="tg-med-input"
                       placeholder="의약품명 입력 (예: 타이레놀)" autocomplete="off" spellcheck="false">
                <button class="tg-med-btn" id="tg-med-btn">검색</button>
            </div>
            <div class="tg-med-tags">
                <span class="tg-med-tag" data-keyword="타이레놀">타이레놀</span>
                <span class="tg-med-tag" data-keyword="아스피린">아스피린</span>
                <span class="tg-med-tag" data-keyword="게보린">게보린</span>
                <span class="tg-med-tag" data-keyword="판콜">판콜</span>
                <span class="tg-med-tag" data-keyword="이지엔6">이지엔6</span>
                <span class="tg-med-tag" data-keyword="지르텍">지르텍</span>
            </div>
        </div>

        <!-- Results -->
        <div id="tg-med-result"></div>
    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  4. Inline CSS & JS
 * ────────────────────────────────────────────── */

function nalkkul_medicine_inline_assets() {
    ?>
    <style>
    /* ── Medicine Info Styles ── */
    .tg-med-wrap{max-width:860px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
    .tg-med-wrap *{box-sizing:border-box}

    .tg-med-hero{background:linear-gradient(135deg,#1b5e20 0%,#2e7d32 50%,#43a047 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-med-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-med-hero h2{color:#fff;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-med-subtitle{color:rgba(255,255,255,.8);font-size:14px;margin:0}

    .tg-med-search{background:#e8f5e9;padding:24px;border-left:4px solid #2e7d32}
    .tg-med-search-row{display:flex;gap:8px;flex-wrap:wrap}
    .tg-med-input{flex:1;min-width:200px;padding:14px 20px;border:2px solid #43a047;border-radius:8px;font-size:16px;outline:none;background:#fff;color:#333;transition:box-shadow .2s}
    .tg-med-input::placeholder{color:#a5d6a7}
    .tg-med-input:focus{box-shadow:0 0 0 3px rgba(46,125,50,.15)}
    .tg-med-btn{background:#2e7d32;color:#fff;font-weight:800;border:none;padding:14px 32px;border-radius:8px;cursor:pointer;font-size:15px;transition:background .2s,transform .1s;white-space:nowrap}
    .tg-med-btn:hover{background:#1b5e20;transform:translateY(-1px)}
    .tg-med-btn:active{transform:translateY(0)}
    .tg-med-btn:disabled{opacity:.5;cursor:not-allowed;transform:none}

    .tg-med-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
    .tg-med-tag{background:#fff;border:1px solid #81c784;color:#2e7d32;padding:6px 14px;border-radius:20px;font-size:13px;cursor:pointer;transition:all .2s;font-weight:600}
    .tg-med-tag:hover{background:#2e7d32;color:#fff}

    /* Results */
    .tg-med-summary{padding:14px 24px;background:#e8f5e9;color:#1b5e20;font-weight:700;font-size:14px;border-bottom:1px solid #c8e6c9}
    .tg-med-card{background:#fff;padding:24px;border-bottom:1px solid #f0f0f0;border-left:4px solid #43a047}
    .tg-med-card:last-of-type{border-radius:0 0 16px 16px}
    .tg-med-card-header{display:flex;gap:16px;margin-bottom:16px;align-items:flex-start}
    .tg-med-img{width:100px;height:100px;border-radius:10px;object-fit:contain;background:#f5f5f5;border:1px solid #e0e0e0;flex-shrink:0}
    .tg-med-img-placeholder{width:100px;height:100px;border-radius:10px;background:#f5f5f5;border:1px solid #e0e0e0;display:flex;align-items:center;justify-content:center;font-size:36px;color:#c8e6c9;flex-shrink:0}
    .tg-med-title-area{flex:1}
    .tg-med-name{font-size:20px;font-weight:800;color:#1b5e20;margin-bottom:4px}
    .tg-med-company{font-size:14px;color:#888}

    .tg-med-section{margin-bottom:4px}
    .tg-med-section-toggle{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;background:#f5f5f5;border-radius:8px;cursor:pointer;transition:background .15s;user-select:none}
    .tg-med-section-toggle:hover{background:#e8f5e9}
    .tg-med-section-label{font-size:14px;font-weight:700;color:#2e7d32}
    .tg-med-section-arrow{font-size:12px;color:#999;transition:transform .2s}
    .tg-med-section-toggle.open .tg-med-section-arrow{transform:rotate(180deg)}
    .tg-med-section-content{padding:12px 14px;font-size:14px;color:#444;line-height:1.7;display:none;background:#fafafa;border-radius:0 0 8px 8px;margin-top:-4px}
    .tg-med-section-content.open{display:block}
    .tg-med-section-content.tg-med-warning{background:#fff3e0;color:#e65100}
    .tg-med-section-content.tg-med-danger{background:#fce4ec;color:#c62828}

    /* Pagination */
    .tg-med-pagination{display:flex;justify-content:center;gap:8px;padding:20px;background:#fafafa;border-radius:0 0 16px 16px}
    .tg-med-page-btn{background:#fff;border:1px solid #ddd;color:#666;padding:8px 16px;border-radius:6px;cursor:pointer;font-size:14px;transition:all .2s}
    .tg-med-page-btn:hover{border-color:#2e7d32;color:#2e7d32}
    .tg-med-page-btn.active{background:#2e7d32;color:#fff;border-color:#2e7d32}
    .tg-med-page-btn:disabled{opacity:.4;cursor:not-allowed}

    /* Loading & Error */
    .tg-med-loading{text-align:center;padding:40px;color:#2e7d32}
    .tg-med-loading-spinner{display:inline-block;width:28px;height:28px;border:3px solid #c8e6c9;border-top-color:#2e7d32;border-radius:50%;animation:tgMedSpin .8s linear infinite;margin-bottom:12px}
    @keyframes tgMedSpin{to{transform:rotate(360deg)}}
    .tg-med-error{background:#fce4ec;border:1px solid #f8bbd0;border-radius:12px;padding:20px;margin:16px 0;color:#c62828;font-size:14px;line-height:1.6;text-align:center}
    .tg-med-empty{text-align:center;padding:40px;color:#999;font-size:15px;background:#fafafa;border-radius:0 0 16px 16px}

    .tg-med-notice{background:#e8f5e9;border:2px solid #43a047;border-radius:12px;padding:24px;margin:16px 0;text-align:center}
    .tg-med-notice-icon{font-size:36px;margin-bottom:8px}
    .tg-med-notice-title{font-size:18px;font-weight:800;color:#2e7d32;margin-bottom:8px}
    .tg-med-notice-desc{color:#666;font-size:14px;line-height:1.6}

    .tg-med-disclaimer{padding:12px 24px;background:#fff8e1;font-size:12px;color:#f57c00;text-align:center;line-height:1.5}

    /* Dark mode */
    body.dark-mode .tg-med-hero{background:linear-gradient(135deg,#0a2e0f 0%,#1a4a1f 100%)}
    body.dark-mode .tg-med-search{background:#0d2a12;border-left-color:#43a047}
    body.dark-mode .tg-med-input{background:#1a1a2e;color:#e0e0e0;border-color:#43a047}
    body.dark-mode .tg-med-input::placeholder{color:#444}
    body.dark-mode .tg-med-tag{background:#1a1a2e;color:#81c784;border-color:#2e4a30}
    body.dark-mode .tg-med-tag:hover{background:#2e7d32;color:#fff}
    body.dark-mode .tg-med-summary{background:#0d2a12;color:#81c784}
    body.dark-mode .tg-med-card{background:#1e1e2f;border-left-color:#43a047;border-bottom-color:#2d2d40}
    body.dark-mode .tg-med-name{color:#81c784}
    body.dark-mode .tg-med-company{color:#888}
    body.dark-mode .tg-med-img{background:#2d2d40;border-color:#444}
    body.dark-mode .tg-med-img-placeholder{background:#2d2d40;border-color:#444;color:#2e4a30}
    body.dark-mode .tg-med-section-toggle{background:#16162a}
    body.dark-mode .tg-med-section-toggle:hover{background:#1a2e1a}
    body.dark-mode .tg-med-section-label{color:#81c784}
    body.dark-mode .tg-med-section-content{background:#12121f;color:#ccc}
    body.dark-mode .tg-med-section-content.tg-med-warning{background:#2d1b0e;color:#ffb74d}
    body.dark-mode .tg-med-section-content.tg-med-danger{background:#2d1111;color:#ef9a9a}
    body.dark-mode .tg-med-pagination{background:#0d0d1a}
    body.dark-mode .tg-med-page-btn{background:#1e1e2f;border-color:#333;color:#aaa}
    body.dark-mode .tg-med-page-btn.active{background:#2e7d32;color:#fff;border-color:#2e7d32}
    body.dark-mode .tg-med-empty{background:#0d0d1a;color:#666}
    body.dark-mode .tg-med-error{background:#2d1111;border-color:#4a1c1c;color:#ef9a9a}
    body.dark-mode .tg-med-disclaimer{background:#2d2d10;color:#ffb74d}

    @media(max-width:600px){
        .tg-med-hero{padding:28px 20px}
        .tg-med-hero h2{font-size:22px}
        .tg-med-search{padding:16px}
        .tg-med-search-row{flex-direction:column}
        .tg-med-btn{width:100%;text-align:center}
        .tg-med-card{padding:16px}
        .tg-med-card-header{flex-direction:column;align-items:center;text-align:center}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app = document.getElementById('tg-med-app');
        if(!app) return;

        var AJAX  = app.dataset.ajax;
        var NONCE = app.dataset.nonce;

        var input     = document.getElementById('tg-med-input');
        var btn       = document.getElementById('tg-med-btn');
        var resultDiv = document.getElementById('tg-med-result');
        var tags      = app.querySelectorAll('.tg-med-tag');

        function escHtml(s){
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s||''));
            return d.innerHTML;
        }

        function cleanHtml(s){
            if(!s) return '';
            return s.replace(/<[^>]+>/g,'').replace(/\s+/g,' ').trim();
        }

        function showLoading(){
            resultDiv.innerHTML='<div class="tg-med-loading"><div class="tg-med-loading-spinner"></div><div>의약품 정보 검색 중...</div></div>';
        }

        function showError(msg){
            resultDiv.innerHTML='<div class="tg-med-error">'+escHtml(msg)+'</div>';
        }

        function doSearch(page){
            var kw = input.value.trim();
            if(!kw){showError('의약품명을 입력해 주세요.');return;}
            showLoading();
            btn.disabled=true;

            var fd = new FormData();
            fd.append('action','nalkkul_medicine_search');
            fd.append('nonce',NONCE);
            fd.append('keyword',kw);
            fd.append('page',page||1);

            fetch(AJAX,{method:'POST',body:fd})
                .then(function(r){return r.json();})
                .then(function(res){
                    btn.disabled=false;
                    if(!res.success){
                        if(res.data && res.data.code===403){
                            resultDiv.innerHTML='<div class="tg-med-notice">'
                                +'<div class="tg-med-notice-icon">&#128138;</div>'
                                +'<div class="tg-med-notice-title">서비스 준비 중</div>'
                                +'<div class="tg-med-notice-desc">의약품 정보 서비스를 준비하고 있습니다.<br>data.go.kr에서 API 승인 후 이용 가능합니다.</div>'
                                +'</div>';
                            return;
                        }
                        showError(res.data.message||'조회에 실패했습니다.');
                        return;
                    }
                    renderResults(res.data);
                })
                .catch(function(){
                    btn.disabled=false;
                    showError('네트워크 오류가 발생했습니다.');
                });
        }

        function makeSection(label, content, extraClass){
            if(!content) return '';
            var cleaned = cleanHtml(content);
            if(!cleaned) return '';
            var cls = extraClass ? ' '+extraClass : '';
            return '<div class="tg-med-section">'
                +'<div class="tg-med-section-toggle" onclick="this.classList.toggle(\'open\');this.nextElementSibling.classList.toggle(\'open\')">'
                +'<span class="tg-med-section-label">'+escHtml(label)+'</span>'
                +'<span class="tg-med-section-arrow">&#9660;</span>'
                +'</div>'
                +'<div class="tg-med-section-content'+cls+'">'+escHtml(cleaned)+'</div>'
                +'</div>';
        }

        function renderResults(data){
            if(!data.items || data.items.length===0){
                resultDiv.innerHTML='<div class="tg-med-empty">검색 결과가 없습니다. 다른 이름으로 검색해 보세요.</div>';
                return;
            }

            var html='<div class="tg-med-summary">총 '+data.totalCount.toLocaleString()+'건의 의약품 정보 ('+data.page+'/'+data.totalPages+' 페이지)</div>';

            html+='<div class="tg-med-disclaimer">&#9888;&#65039; 의약품 정보는 참고용이며, 정확한 복용법은 의사 또는 약사와 상담하세요.</div>';

            data.items.forEach(function(item){
                var imgHtml = item.itemImage
                    ? '<img class="tg-med-img" src="'+escHtml(item.itemImage)+'" alt="'+escHtml(item.itemName)+'" loading="lazy" onerror="this.outerHTML=\'<div class=tg-med-img-placeholder>&#128138;</div>\'">'
                    : '<div class="tg-med-img-placeholder">&#128138;</div>';

                html+='<div class="tg-med-card">'
                    +'<div class="tg-med-card-header">'
                    +imgHtml
                    +'<div class="tg-med-title-area">'
                    +'<div class="tg-med-name">'+escHtml(item.itemName)+'</div>'
                    +'<div class="tg-med-company">'+escHtml(item.entpName)+'</div>'
                    +'</div>'
                    +'</div>';

                html+=makeSection('효능/효과', item.efcyQesitm, '');
                html+=makeSection('사용법', item.useMethodQesitm, '');
                html+=makeSection('경고/주의사항', item.atpnWarnQesitm, 'tg-med-danger');
                html+=makeSection('주의사항', item.atpnQesitm, 'tg-med-warning');
                html+=makeSection('상호작용', item.intrcQesitm, 'tg-med-warning');
                html+=makeSection('부작용', item.seQesitm, 'tg-med-danger');
                html+=makeSection('보관법', item.depositMethodQesitm, '');

                html+='</div>';
            });

            // Pagination
            if(data.totalPages > 1){
                html+='<div class="tg-med-pagination">';
                if(data.page>1) html+='<button class="tg-med-page-btn" data-page="'+(data.page-1)+'">&laquo; 이전</button>';
                var startP=Math.max(1,data.page-2);
                var endP=Math.min(data.totalPages,data.page+2);
                for(var i=startP;i<=endP;i++){
                    html+='<button class="tg-med-page-btn'+(i===data.page?' active':'')+'" data-page="'+i+'">'+i+'</button>';
                }
                if(data.page<data.totalPages) html+='<button class="tg-med-page-btn" data-page="'+(data.page+1)+'">다음 &raquo;</button>';
                html+='</div>';
            }

            resultDiv.innerHTML=html;

            resultDiv.querySelectorAll('.tg-med-page-btn').forEach(function(b){
                b.addEventListener('click',function(){
                    doSearch(parseInt(this.dataset.page));
                    app.scrollIntoView({behavior:'smooth'});
                });
            });
        }

        btn.addEventListener('click',function(){doSearch(1);});
        input.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch(1);});

        tags.forEach(function(tag){
            tag.addEventListener('click',function(){
                input.value=this.dataset.keyword;
                doSearch(1);
            });
        });
    })();
    </script>
    <?php
}
