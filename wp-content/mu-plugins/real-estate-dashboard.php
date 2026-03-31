<?php
/**
 * Plugin Name: Thisgun Real Estate Dashboard
 * Description: 부동산 종합 대시보드 (실거래가, 전월세, 공시지가, 전세안전진단, 내집마련 시뮬레이터)
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  Shortcode: [nalkkul_realestate_dashboard]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_realestate_dashboard', function () {

    /* Region codes shared by real-estate.php and rent-price.php */
    $regions = array(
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

    /* Last 6 months */
    $months = array();
    for ( $i = 0; $i < 6; $i++ ) {
        $ts      = strtotime( "-{$i} months" );
        $val     = date( 'Ym', $ts );
        $label   = date( 'Y년 m월', $ts );
        $months[] = array( 'value' => $val, 'label' => $label );
    }

    /* Nonces for existing AJAX endpoints */
    $re_nonce   = wp_create_nonce( 'nalkkul_re_nonce' );
    $rent_nonce = wp_create_nonce( 'nalkkul_rent_nonce' );

    $ajax_url = admin_url( 'admin-ajax.php' );

    ob_start();
    ?>
    <style>
    /* ════════════════════════════════════════════
     *  Core Layout
     * ════════════════════════════════════════════ */
    .tg-red{max-width:1000px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif;color:#1f2937}
    .tg-red *{box-sizing:border-box}
    .tg-red a{color:#2563eb;text-decoration:none}
    .tg-red a:hover{text-decoration:underline}

    /* Hero */
    .tg-red-hero{background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 50%,#3b82f6 100%);border-radius:16px;padding:36px 32px 28px;margin-bottom:24px;color:#fff;position:relative;overflow:hidden}
    .tg-red-hero::after{content:'';position:absolute;top:-50%;right:-20%;width:60%;height:200%;background:radial-gradient(circle,rgba(255,255,255,.06) 0%,transparent 70%);pointer-events:none}
    .tg-red-hero h2{margin:0 0 6px;font-size:26px;font-weight:800;color:#fff;position:relative;z-index:1}
    .tg-red-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.75);position:relative;z-index:1}

    /* Summary cards */
    .tg-red-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;position:relative;z-index:1}
    .tg-red-sum-card{background:rgba(255,255,255,.12);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border-radius:12px;padding:16px 18px;border:1px solid rgba(255,255,255,.15)}
    .tg-red-sum-card h4{margin:0 0 4px;font-size:12px;font-weight:600;color:rgba(255,255,255,.65)}
    .tg-red-sum-card p{margin:0;font-size:13px;color:#fff;line-height:1.5}

    /* Tabs */
    .tg-red-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:24px;background:#f8fafc;border-radius:12px;padding:6px;border:1px solid #e2e8f0}
    .tg-red-tab{padding:10px 18px;border-radius:8px;border:none;background:transparent;color:#64748b;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;white-space:nowrap;flex:1;text-align:center;min-width:0}
    .tg-red-tab:hover{background:#e2e8f0;color:#1e293b}
    .tg-red-tab.active{background:#2563eb;color:#fff;box-shadow:0 2px 8px rgba(37,99,235,.3)}
    .tg-red-tab-icon{margin-right:4px}

    .tg-red-panel{display:none}
    .tg-red-panel.active{display:block}

    /* Search bar (shared for tabs 1-3) */
    .tg-red-search{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;padding:20px;background:#fff;border-radius:12px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0}
    .tg-red-search select,.tg-red-search button{padding:10px 16px;border-radius:10px;font-size:14px;border:1px solid #d1d5db;outline:none}
    .tg-red-search select{flex:1;min-width:140px;background:#fff;color:#1f2937;cursor:pointer}
    .tg-red-search button{background:#2563eb;color:#fff;border:none;font-weight:700;cursor:pointer;min-width:100px;transition:background .2s,transform .1s}
    .tg-red-search button:hover{background:#1d4ed8}
    .tg-red-search button:active{transform:scale(.97)}
    .tg-red-search button:disabled{opacity:.6;cursor:not-allowed}

    /* Result summary cards */
    .tg-red-res-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:20px}
    .tg-red-res-card{background:#fff;border-radius:12px;padding:16px 18px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0}
    .tg-red-res-card dt{font-size:11px;color:#94a3b8;margin-bottom:4px;font-weight:500}
    .tg-red-res-card dd{font-size:20px;font-weight:800;color:#2563eb;margin:0}
    .tg-red-res-card dd.up{color:#dc2626}
    .tg-red-res-card dd.down{color:#16a34a}

    /* Table */
    .tg-red-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:12px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:24px}
    .tg-red-table{width:100%;border-collapse:collapse;min-width:600px;background:#fff}
    .tg-red-table thead th{background:#f8fafc;padding:12px 14px;font-size:12px;font-weight:700;color:#64748b;text-align:left;border-bottom:2px solid #e2e8f0;white-space:nowrap;position:sticky;top:0}
    .tg-red-table tbody tr{transition:background .15s}
    .tg-red-table tbody tr:hover{background:#eff6ff}
    .tg-red-table tbody td{padding:11px 14px;font-size:13px;color:#334155;border-bottom:1px solid #f1f5f9;white-space:nowrap}
    .tg-red-table .amt{font-weight:700;color:#1e3a8a}
    .tg-red-badge{display:inline-block;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600}
    .tg-red-badge.j{background:#dbeafe;color:#1d4ed8}
    .tg-red-badge.w{background:#fef3c7;color:#d97706}

    /* Messages */
    .tg-red-msg{text-align:center;padding:48px 20px;color:#94a3b8;font-size:15px}
    .tg-red-msg.error{color:#dc2626}
    .tg-red-loading{display:none;text-align:center;padding:40px 20px}
    .tg-red-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e2e8f0;border-top-color:#2563eb;border-radius:50%;animation:tgRedSpin .7s linear infinite}
    @keyframes tgRedSpin{to{transform:rotate(360deg)}}
    .tg-red-loading p{margin:12px 0 0;font-size:13px;color:#94a3b8}

    /* Calculator common */
    .tg-red-calc{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-bottom:24px}
    .tg-red-calc h3{margin:0 0 20px;font-size:18px;font-weight:700;color:#1e293b}
    .tg-red-calc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px}
    .tg-red-field{display:flex;flex-direction:column;gap:6px}
    .tg-red-field label{font-size:13px;font-weight:600;color:#64748b}
    .tg-red-field input,.tg-red-field select{padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;color:#1f2937;background:#fff;outline:none;transition:border-color .2s}
    .tg-red-field input:focus,.tg-red-field select:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1)}
    .tg-red-calc-btn{padding:12px 32px;border-radius:10px;border:none;background:#2563eb;color:#fff;font-size:15px;font-weight:700;cursor:pointer;transition:background .2s}
    .tg-red-calc-btn:hover{background:#1d4ed8}
    .tg-red-calc-result{margin-top:20px;padding:20px;background:#f0f9ff;border-radius:12px;border:1px solid #bae6fd;display:none}
    .tg-red-calc-result h4{margin:0 0 16px;font-size:16px;font-weight:700;color:#0c4a6e}
    .tg-red-result-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
    .tg-red-result-item{padding:14px;background:#fff;border-radius:10px;border:1px solid #e0f2fe}
    .tg-red-result-item dt{font-size:11px;color:#94a3b8;margin-bottom:4px}
    .tg-red-result-item dd{font-size:18px;font-weight:800;color:#1e3a8a;margin:0}
    .tg-red-result-item dd.danger{color:#dc2626}
    .tg-red-result-item dd.safe{color:#16a34a}
    .tg-red-result-item dd.warn{color:#f59e0b}

    /* Risk gauge */
    .tg-red-gauge{margin:16px 0;padding:16px;background:#fff;border-radius:10px;border:1px solid #e2e8f0}
    .tg-red-gauge-bar{height:20px;border-radius:10px;background:#e2e8f0;overflow:hidden;position:relative;margin-bottom:8px}
    .tg-red-gauge-fill{height:100%;border-radius:10px;transition:width .6s ease}
    .tg-red-gauge-labels{display:flex;justify-content:space-between;font-size:11px;color:#94a3b8}

    /* Guide cards */
    .tg-red-guides{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;margin-bottom:24px}
    .tg-red-guide{background:#fff;border-radius:12px;padding:20px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0;transition:transform .2s}
    .tg-red-guide:hover{transform:translateY(-2px)}
    .tg-red-guide h4{margin:0 0 8px;font-size:15px;font-weight:700;color:#1e3a8a}
    .tg-red-guide p{font-size:13px;color:#64748b;line-height:1.6;margin:0 0 12px}
    .tg-red-guide-link{display:inline-block;padding:8px 20px;border-radius:8px;background:#2563eb;color:#fff !important;text-decoration:none !important;font-size:13px;font-weight:600;transition:background .2s}
    .tg-red-guide-link:hover{background:#1d4ed8}

    /* SEO bottom */
    .tg-red-seo{background:#fff;border-radius:12px;padding:28px;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #e2e8f0;margin-top:28px;font-size:14px;line-height:1.8;color:#475569}
    .tg-red-seo h3{font-size:20px;font-weight:800;color:#1e293b;margin:0 0 16px}
    .tg-red-seo h4{font-size:15px;font-weight:700;color:#334155;margin:20px 0 8px}
    .tg-red-seo ul{margin:8px 0;padding-left:20px}
    .tg-red-seo li{margin-bottom:4px}
    .tg-red-faq{margin-top:20px}
    .tg-red-faq dt{font-weight:700;color:#1e3a8a;margin-top:12px;font-size:14px}
    .tg-red-faq dd{margin:4px 0 0 0;color:#475569}

    /* Responsive */
    @media(max-width:768px){
        .tg-red-hero{padding:24px 18px 20px}
        .tg-red-hero h2{font-size:20px}
        .tg-red-summary{grid-template-columns:1fr 1fr}
        .tg-red-tabs{gap:4px;padding:4px}
        .tg-red-tab{padding:8px 10px;font-size:12px}
        .tg-red-tab-icon{display:none}
        .tg-red-search{flex-direction:column;padding:16px}
        .tg-red-search select,.tg-red-search button{width:100%}
        .tg-red-calc-grid{grid-template-columns:1fr}
        .tg-red-res-sum{grid-template-columns:repeat(2,1fr)}
        .tg-red-result-grid{grid-template-columns:1fr}
        .tg-red-guides{grid-template-columns:1fr}
    }

    /* ════════════════════════════════════════════
     *  Dark Mode
     * ════════════════════════════════════════════ */
    body.dark-mode .tg-red{color:#e2e8f0}
    body.dark-mode .tg-red-hero{background:linear-gradient(135deg,#0f172a 0%,#1e3a8a 50%,#1d4ed8 100%)}
    body.dark-mode .tg-red-sum-card{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.1)}
    body.dark-mode .tg-red-tabs{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-tab{color:#94a3b8}
    body.dark-mode .tg-red-tab:hover{background:#334155;color:#e2e8f0}
    body.dark-mode .tg-red-tab.active{background:#2563eb;color:#fff}
    body.dark-mode .tg-red-search{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-search select{background:#0f172a;border-color:#334155;color:#e2e8f0}
    body.dark-mode .tg-red-res-card{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-res-card dt{color:#64748b}
    body.dark-mode .tg-red-res-card dd{color:#60a5fa}
    body.dark-mode .tg-red-table-wrap{border-color:#334155}
    body.dark-mode .tg-red-table{background:#0f172a}
    body.dark-mode .tg-red-table thead th{background:#1e293b;color:#94a3b8;border-bottom-color:#334155}
    body.dark-mode .tg-red-table tbody tr:hover{background:#1e293b}
    body.dark-mode .tg-red-table tbody td{color:#cbd5e1;border-bottom-color:#1e293b}
    body.dark-mode .tg-red-table .amt{color:#93c5fd}
    body.dark-mode .tg-red-badge.j{background:#1e3a8a;color:#93c5fd}
    body.dark-mode .tg-red-badge.w{background:#451a03;color:#fbbf24}
    body.dark-mode .tg-red-calc{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-calc h3{color:#e2e8f0}
    body.dark-mode .tg-red-field label{color:#94a3b8}
    body.dark-mode .tg-red-field input,body.dark-mode .tg-red-field select{background:#0f172a;border-color:#334155;color:#e2e8f0}
    body.dark-mode .tg-red-calc-result{background:#0f172a;border-color:#1e3a8a}
    body.dark-mode .tg-red-calc-result h4{color:#93c5fd}
    body.dark-mode .tg-red-result-item{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-result-item dt{color:#64748b}
    body.dark-mode .tg-red-result-item dd{color:#93c5fd}
    body.dark-mode .tg-red-gauge{background:#0f172a;border-color:#334155}
    body.dark-mode .tg-red-gauge-bar{background:#334155}
    body.dark-mode .tg-red-guide{background:#1e293b;border-color:#334155}
    body.dark-mode .tg-red-guide h4{color:#93c5fd}
    body.dark-mode .tg-red-guide p{color:#94a3b8}
    body.dark-mode .tg-red-msg{color:#64748b}
    body.dark-mode .tg-red-seo{background:#1e293b;border-color:#334155;color:#94a3b8}
    body.dark-mode .tg-red-seo h3{color:#e2e8f0}
    body.dark-mode .tg-red-seo h4{color:#cbd5e1}
    body.dark-mode .tg-red-faq dt{color:#60a5fa}
    body.dark-mode .tg-red-faq dd{color:#94a3b8}
    </style>

    <div class="tg-red">

        <!-- ══ Hero ══ -->
        <div class="tg-red-hero">
            <h2>부동산 종합 대시보드</h2>
            <p>아파트 실거래가, 전월세, 공시지가 조회와 전세안전진단, 내집마련 시뮬레이터를 한곳에서</p>
            <div class="tg-red-summary">
                <div class="tg-red-sum-card">
                    <h4>아파트 매매 동향</h4>
                    <p>서울 주요 지역 실거래가를 조회하고 평균가, 최고가, 거래량을 확인하세요.</p>
                </div>
                <div class="tg-red-sum-card">
                    <h4>전세 시장 현황</h4>
                    <p>전세 · 월세 실거래 내역과 평균 보증금, 월세 수준을 비교하세요.</p>
                </div>
                <div class="tg-red-sum-card">
                    <h4>안전한 부동산 투자</h4>
                    <p>전세 안전진단, 취득비용 시뮬레이션으로 리스크를 사전에 점검하세요.</p>
                </div>
            </div>
        </div>

        <!-- ══ Tab Bar ══ -->
        <div class="tg-red-tabs" role="tablist">
            <button class="tg-red-tab active" data-tab="trade" role="tab" aria-selected="true">
                <span class="tg-red-tab-icon">🏠</span>아파트 실거래가
            </button>
            <button class="tg-red-tab" data-tab="rent" role="tab" aria-selected="false">
                <span class="tg-red-tab-icon">🏢</span>전월세 실거래가
            </button>
            <button class="tg-red-tab" data-tab="land" role="tab" aria-selected="false">
                <span class="tg-red-tab-icon">📊</span>공시지가
            </button>
            <button class="tg-red-tab" data-tab="jeonse" role="tab" aria-selected="false">
                <span class="tg-red-tab-icon">🔒</span>전세 안전진단
            </button>
            <button class="tg-red-tab" data-tab="buying" role="tab" aria-selected="false">
                <span class="tg-red-tab-icon">💰</span>내집마련
            </button>
        </div>

        <!-- ════════════════════════════════════════
             Tab 1: 아파트 실거래가
        ════════════════════════════════════════ -->
        <div class="tg-red-panel active" id="tg-red-panel-trade" role="tabpanel">
            <div class="tg-red-search">
                <select id="tg-red-trade-region">
                    <option value="">-- 지역 선택 --</option>
                    <?php foreach ( $regions as $code => $name ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-red-trade-month">
                    <?php foreach ( $months as $m ) : ?>
                        <option value="<?php echo esc_attr( $m['value'] ); ?>"><?php echo esc_html( $m['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="tg-red-trade-btn">조회하기</button>
            </div>
            <div id="tg-red-trade-summary" class="tg-red-res-sum" style="display:none"></div>
            <div class="tg-red-loading" id="tg-red-trade-loading">
                <div class="spinner"></div>
                <p>실거래가 데이터를 불러오는 중...</p>
            </div>
            <div id="tg-red-trade-result">
                <div class="tg-red-msg">지역과 기간을 선택한 후 [조회하기] 버튼을 눌러주세요.</div>
            </div>
        </div>

        <!-- ════════════════════════════════════════
             Tab 2: 전월세 실거래가
        ════════════════════════════════════════ -->
        <div class="tg-red-panel" id="tg-red-panel-rent" role="tabpanel">
            <div class="tg-red-search">
                <select id="tg-red-rent-region">
                    <option value="">-- 지역 선택 --</option>
                    <?php foreach ( $regions as $code => $name ) : ?>
                        <option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tg-red-rent-month">
                    <?php foreach ( $months as $m ) : ?>
                        <option value="<?php echo esc_attr( $m['value'] ); ?>"><?php echo esc_html( $m['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="tg-red-rent-btn">조회하기</button>
            </div>
            <div id="tg-red-rent-summary" class="tg-red-res-sum" style="display:none"></div>
            <div class="tg-red-loading" id="tg-red-rent-loading">
                <div class="spinner"></div>
                <p>전월세 데이터를 불러오는 중...</p>
            </div>
            <div id="tg-red-rent-result">
                <div class="tg-red-msg">지역과 기간을 선택한 후 [조회하기] 버튼을 눌러주세요.</div>
            </div>
        </div>

        <!-- ════════════════════════════════════════
             Tab 3: 공시지가
        ════════════════════════════════════════ -->
        <div class="tg-red-panel" id="tg-red-panel-land" role="tabpanel">

            <div class="tg-red-guides">
                <div class="tg-red-guide">
                    <h4>일사편리 (부동산종합정보)</h4>
                    <p>국토교통부에서 운영하는 부동산 종합정보 포털입니다. 개별공시지가, 개별주택가격, 공동주택가격 등을 한 번에 조회할 수 있습니다.</p>
                    <a href="https://kras.go.kr" target="_blank" rel="noopener noreferrer" class="tg-red-guide-link">일사편리 바로가기</a>
                </div>
                <div class="tg-red-guide">
                    <h4>부동산공시가격 알리미</h4>
                    <p>한국부동산원에서 운영하는 공시가격 조회 서비스입니다. 표준지공시지가, 개별공시지가, 공동주택 공시가격을 확인할 수 있습니다.</p>
                    <a href="https://www.realtyprice.kr" target="_blank" rel="noopener noreferrer" class="tg-red-guide-link">공시가격 알리미 바로가기</a>
                </div>
                <div class="tg-red-guide">
                    <h4>정부24 (민원 신청)</h4>
                    <p>개별공시지가 확인원을 온라인으로 발급받을 수 있습니다. 토지 관련 민원 서류가 필요할 때 이용하세요.</p>
                    <a href="https://www.gov.kr" target="_blank" rel="noopener noreferrer" class="tg-red-guide-link">정부24 바로가기</a>
                </div>
            </div>

            <!-- 토지 예상 시가 계산기 -->
            <div class="tg-red-calc">
                <h3>토지 예상 시가 계산기</h3>
                <div class="tg-red-calc-grid">
                    <div class="tg-red-field">
                        <label for="tg-red-land-area">토지 면적 (m&sup2;)</label>
                        <input type="number" id="tg-red-land-area" placeholder="예: 330" min="1" step="0.01">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-land-price">공시지가 (원/m&sup2;)</label>
                        <input type="number" id="tg-red-land-price" placeholder="예: 500000" min="0" step="1000">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-land-rate">현실화율 (%)</label>
                        <select id="tg-red-land-rate">
                            <option value="65">65% (일반 토지)</option>
                            <option value="70" selected>70% (평균)</option>
                            <option value="75">75% (도심지)</option>
                            <option value="80">80% (주요 상업지)</option>
                            <option value="85">85% (고가 토지)</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="tg-red-calc-btn" id="tg-red-land-calc-btn">계산하기</button>
                <div class="tg-red-calc-result" id="tg-red-land-result">
                    <h4>계산 결과</h4>
                    <div class="tg-red-result-grid">
                        <dl class="tg-red-result-item"><dt>공시지가 총액</dt><dd id="tg-red-lr-total">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>예상 시가 (시장가)</dt><dd id="tg-red-lr-market">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>면적 (평)</dt><dd id="tg-red-lr-pyung">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>평당 예상 시가</dt><dd id="tg-red-lr-perpyung">-</dd></dl>
                    </div>
                </div>
            </div>

            <!-- 현실화율 참고 -->
            <div class="tg-red-calc" style="padding:20px">
                <h3 style="margin-bottom:12px;font-size:15px">2024년 공시지가 현실화율 참고</h3>
                <div class="tg-red-table-wrap" style="box-shadow:none;border:none;margin-bottom:0">
                    <table class="tg-red-table" style="min-width:auto">
                        <thead><tr><th>구분</th><th>현실화율</th><th>설명</th></tr></thead>
                        <tbody>
                            <tr><td>표준지 공시지가</td><td>65.5%</td><td>전국 대표 50만 필지 기준</td></tr>
                            <tr><td>개별 공시지가</td><td>약 65~70%</td><td>시군구에서 산정, 표준지 기반</td></tr>
                            <tr><td>공동주택 공시가격</td><td>약 69%</td><td>아파트, 다세대 등</td></tr>
                            <tr><td>개별주택 공시가격</td><td>약 53.6%</td><td>단독, 다가구 주택</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ════════════════════════════════════════
             Tab 4: 전세 안전진단
        ════════════════════════════════════════ -->
        <div class="tg-red-panel" id="tg-red-panel-jeonse" role="tabpanel">
            <div class="tg-red-calc">
                <h3>전세 안전진단 계산기</h3>
                <p style="font-size:13px;color:#64748b;margin:-12px 0 20px">전세보증금의 안전성을 진단하고 위험도를 점수로 확인하세요.</p>
                <div class="tg-red-calc-grid">
                    <div class="tg-red-field">
                        <label for="tg-red-js-deposit">전세 보증금 (만원)</label>
                        <input type="number" id="tg-red-js-deposit" placeholder="예: 30000" min="0">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-js-market">매매 시세 (만원)</label>
                        <input type="number" id="tg-red-js-market" placeholder="예: 50000" min="0">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-js-mortgage">근저당 설정액 (만원)</label>
                        <input type="number" id="tg-red-js-mortgage" placeholder="예: 10000" min="0">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-js-type">주택 유형</label>
                        <select id="tg-red-js-type">
                            <option value="apt">아파트</option>
                            <option value="villa">빌라 / 다세대</option>
                            <option value="officetel">오피스텔</option>
                            <option value="house">단독 / 다가구</option>
                        </select>
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-js-confirm">확정일자 / 전입신고</label>
                        <select id="tg-red-js-confirm">
                            <option value="both">둘 다 완료</option>
                            <option value="partial">하나만 완료</option>
                            <option value="none">미완료</option>
                        </select>
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-js-insurance">전세보증보험 가입</label>
                        <select id="tg-red-js-insurance">
                            <option value="yes">가입</option>
                            <option value="no" selected>미가입</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="tg-red-calc-btn" id="tg-red-js-calc-btn">안전진단 실행</button>
                <div class="tg-red-calc-result" id="tg-red-js-result">
                    <h4>전세 안전진단 결과</h4>
                    <div class="tg-red-gauge" id="tg-red-js-gauge">
                        <div class="tg-red-gauge-bar"><div class="tg-red-gauge-fill" id="tg-red-js-gauge-fill"></div></div>
                        <div class="tg-red-gauge-labels"><span>안전</span><span>주의</span><span>위험</span><span>매우 위험</span></div>
                    </div>
                    <div class="tg-red-result-grid">
                        <dl class="tg-red-result-item"><dt>위험도 점수</dt><dd id="tg-red-js-score">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>전세가율</dt><dd id="tg-red-js-ratio">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>선순위 채권비율</dt><dd id="tg-red-js-bond">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>보증보험 가입 가능</dt><dd id="tg-red-js-insurable">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>종합 판정</dt><dd id="tg-red-js-verdict">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>권장 사항</dt><dd id="tg-red-js-advice" style="font-size:13px;font-weight:600">-</dd></dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- ════════════════════════════════════════
             Tab 5: 내집마련 시뮬레이터
        ════════════════════════════════════════ -->
        <div class="tg-red-panel" id="tg-red-panel-buying" role="tabpanel">
            <div class="tg-red-calc">
                <h3>내집마련 비용 시뮬레이터</h3>
                <p style="font-size:13px;color:#64748b;margin:-12px 0 20px">매매가, 자기자금, 대출조건을 입력하면 취득세, 중개비, 월상환액, 총비용을 계산합니다.</p>
                <div class="tg-red-calc-grid">
                    <div class="tg-red-field">
                        <label for="tg-red-hb-price">매매가 (만원)</label>
                        <input type="number" id="tg-red-hb-price" placeholder="예: 80000" min="0">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-hb-own">자기자금 (만원)</label>
                        <input type="number" id="tg-red-hb-own" placeholder="예: 30000" min="0">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-hb-rate">대출 금리 (%)</label>
                        <input type="number" id="tg-red-hb-rate" placeholder="예: 3.5" min="0" max="20" step="0.1" value="3.5">
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-hb-years">대출 기간 (년)</label>
                        <select id="tg-red-hb-years">
                            <option value="10">10년</option>
                            <option value="15">15년</option>
                            <option value="20">20년</option>
                            <option value="25">25년</option>
                            <option value="30" selected>30년</option>
                            <option value="40">40년</option>
                        </select>
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-hb-repay">상환 방식</label>
                        <select id="tg-red-hb-repay">
                            <option value="equal">원리금 균등</option>
                            <option value="principal">원금 균등</option>
                        </select>
                    </div>
                    <div class="tg-red-field">
                        <label for="tg-red-hb-homes">보유 주택수</label>
                        <select id="tg-red-hb-homes">
                            <option value="0">무주택</option>
                            <option value="1">1주택 (현재 보유)</option>
                            <option value="2">2주택 이상</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="tg-red-calc-btn" id="tg-red-hb-calc-btn">비용 계산하기</button>
                <div class="tg-red-calc-result" id="tg-red-hb-result">
                    <h4>내집마련 비용 분석</h4>
                    <div class="tg-red-result-grid">
                        <dl class="tg-red-result-item"><dt>대출 필요금액</dt><dd id="tg-red-hb-loan">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>취득세 (예상)</dt><dd id="tg-red-hb-tax">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>중개수수료 (예상)</dt><dd id="tg-red-hb-fee">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>월 상환액 (첫 달)</dt><dd id="tg-red-hb-monthly">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>총 이자 (전체 기간)</dt><dd id="tg-red-hb-interest">-</dd></dl>
                        <dl class="tg-red-result-item"><dt>총 필요자금</dt><dd id="tg-red-hb-total">-</dd></dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ SEO Bottom ══ -->
        <div class="tg-red-seo">
            <h3>부동산 투자 가이드</h3>
            <p>부동산 투자는 대한민국에서 가장 대표적인 자산 형성 수단입니다. 성공적인 부동산 투자를 위해서는 실거래가 흐름 파악, 전세가율 분석, 취득 비용 계산 등 다양한 요소를 종합적으로 고려해야 합니다. 이 대시보드는 주요 부동산 분석 도구를 한곳에 모아 편리하게 활용할 수 있도록 설계되었습니다.</p>

            <h4>실거래가 확인이 중요한 이유</h4>
            <p>국토교통부에서 제공하는 실거래가 데이터는 실제 매매 계약이 체결된 가격을 기반으로 합니다. 호가(매물가)와 달리 실제 거래된 가격이므로, 시세를 가장 정확하게 파악할 수 있는 지표입니다. 동일 단지 내에서도 층수, 향, 전용면적에 따라 가격 차이가 크므로 세밀한 비교가 필요합니다.</p>

            <h4>전세 안전진단의 핵심</h4>
            <ul>
                <li><strong>전세가율 70% 이하</strong>가 일반적으로 안전한 수준으로 간주됩니다.</li>
                <li>근저당 설정액과 전세보증금 합계가 매매 시세를 초과하면 매우 위험합니다.</li>
                <li>빌라, 오피스텔은 아파트보다 시세 확인이 어렵고 변동성이 크므로 더 보수적으로 판단하세요.</li>
                <li>전세보증보험(HUG, SGI) 가입은 전세 사기 예방의 핵심입니다.</li>
            </ul>

            <h4>내집마련 시 고려할 비용</h4>
            <ul>
                <li><strong>취득세</strong>: 매매가와 주택 수에 따라 1~12%까지 달라집니다.</li>
                <li><strong>중개수수료</strong>: 거래금액 구간별 요율이 정해져 있으며, 상한선 내에서 협의 가능합니다.</li>
                <li><strong>대출 이자</strong>: 금리와 상환 방식에 따라 총 이자 부담이 크게 달라집니다.</li>
                <li>등기비용, 인지세, 화재보험료 등 부대비용도 반드시 예산에 포함하세요.</li>
            </ul>

            <dl class="tg-red-faq">
                <dt>Q. 실거래가 데이터는 얼마나 최신인가요?</dt>
                <dd>A. 국토교통부 API를 통해 제공되며, 보통 거래 후 30~60일 이내에 신고된 데이터가 반영됩니다.</dd>
                <dt>Q. 전세가율이 80%를 넘으면 무조건 위험한가요?</dt>
                <dd>A. 전세가율만으로 판단할 수 없으며, 임대인의 재정 상태, 근저당 유무, 주택 유형 등을 종합적으로 고려해야 합니다.</dd>
                <dt>Q. 취득세 계산은 정확한가요?</dt>
                <dd>A. 본 시뮬레이터는 일반적인 세율을 적용한 예상치입니다. 생애최초 감면, 신혼부부 감면 등 개인별 특례가 적용될 수 있으므로 정확한 금액은 세무사 상담을 권장합니다.</dd>
                <dt>Q. 대출 한도는 어떻게 확인하나요?</dt>
                <dd>A. 대출 한도는 DSR(총부채원리금상환비율), LTV(주택담보대출비율) 등 규제에 따라 결정됩니다. 은행별로 한도가 다르므로 여러 은행을 비교하세요.</dd>
            </dl>
        </div>
    </div><!-- /.tg-red -->

    <script>
    (function(){
        var ajaxUrl = '<?php echo esc_js( $ajax_url ); ?>';
        var reNonce = '<?php echo esc_js( $re_nonce ); ?>';
        var rentNonce = '<?php echo esc_js( $rent_nonce ); ?>';

        /* ── Utility ── */
        function fmtWon(n){
            if(n>=100000000){var e=Math.floor(n/100000000),r=n%100000000;if(r>=10000)return e+'억 '+Math.round(r/10000).toLocaleString()+'만원';return e+'억원';}
            if(n>=10000)return Math.round(n/10000).toLocaleString()+'만원';
            if(n>=1)return Math.round(n).toLocaleString()+'원';
            return '0원';
        }
        function fmtMan(n){
            if(n>=10000){var e=Math.floor(n/10000),r=n%10000;if(r>0)return e+'억 '+r.toLocaleString()+'만';return e+'억';}
            return n.toLocaleString()+'만';
        }
        function $(id){return document.getElementById(id);}
        function $q(sel){return document.querySelectorAll(sel);}

        /* ── Tab switching ── */
        var tabs=$q('.tg-red-tab');
        var panels=$q('.tg-red-panel');
        tabs.forEach(function(tab){
            tab.addEventListener('click',function(){
                tabs.forEach(function(t){t.classList.remove('active');t.setAttribute('aria-selected','false');});
                panels.forEach(function(p){p.classList.remove('active');});
                tab.classList.add('active');
                tab.setAttribute('aria-selected','true');
                var target=$('tg-red-panel-'+tab.dataset.tab);
                if(target)target.classList.add('active');
            });
        });

        /* ════════════════════════════════════════
         *  Tab 1: 아파트 실거래가
         * ════════════════════════════════════════ */
        $('tg-red-trade-btn').addEventListener('click',function(){
            var region=$('tg-red-trade-region').value;
            var month=$('tg-red-trade-month').value;
            if(!region){alert('지역을 선택해주세요.');return;}

            var btn=this;
            btn.disabled=true;btn.textContent='조회 중...';
            $('tg-red-trade-loading').style.display='block';
            $('tg-red-trade-result').innerHTML='';
            $('tg-red-trade-summary').style.display='none';

            var fd=new FormData();
            fd.append('action','nalkkul_re_search');
            fd.append('nonce',reNonce);
            fd.append('lawd_cd',region);
            fd.append('deal_ymd',month);

            fetch(ajaxUrl,{method:'POST',body:fd})
            .then(function(r){return r.json();})
            .then(function(res){
                $('tg-red-trade-loading').style.display='none';
                btn.disabled=false;btn.textContent='조회하기';

                if(!res.success){
                    $('tg-red-trade-result').innerHTML='<div class="tg-red-msg error">'+(res.data&&res.data.message?res.data.message:'조회에 실패했습니다.')+'</div>';
                    return;
                }
                var d=res.data;
                if(!d.items||d.items.length===0){
                    $('tg-red-trade-result').innerHTML='<div class="tg-red-msg">'+(d.message||'해당 기간에 거래 내역이 없습니다.')+'</div>';
                    return;
                }
                /* Summary */
                if(d.summary){
                    var s=d.summary;
                    $('tg-red-trade-summary').innerHTML=
                        '<dl class="tg-red-res-card"><dt>총 거래 건수</dt><dd>'+s.total+'건</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>평균 거래가</dt><dd>'+s.avg+'</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>최고 거래가</dt><dd class="up">'+s.max+'</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>최저 거래가</dt><dd class="down">'+s.min+'</dd></dl>';
                    $('tg-red-trade-summary').style.display='grid';
                }
                /* Table */
                var html='<div class="tg-red-table-wrap"><table class="tg-red-table"><thead><tr>';
                html+='<th>아파트명</th><th>전용면적</th><th>층</th><th>거래금액</th><th>거래일</th><th>건축년도</th>';
                html+='</tr></thead><tbody>';
                d.items.forEach(function(it){
                    html+='<tr>';
                    html+='<td style="font-weight:600">'+it.apt_name+'</td>';
                    html+='<td>'+it.area+'m&sup2; ('+it.area_pyung+'평)</td>';
                    html+='<td>'+it.floor+'층</td>';
                    html+='<td class="amt">'+it.amount_fmt+'</td>';
                    html+='<td>'+it.deal_day+'일</td>';
                    html+='<td>'+it.build_year+'년</td>';
                    html+='</tr>';
                });
                html+='</tbody></table></div>';
                $('tg-red-trade-result').innerHTML=html;
            })
            .catch(function(){
                $('tg-red-trade-loading').style.display='none';
                btn.disabled=false;btn.textContent='조회하기';
                $('tg-red-trade-result').innerHTML='<div class="tg-red-msg error">네트워크 오류가 발생했습니다. 잠시 후 다시 시도해주세요.</div>';
            });
        });

        /* ════════════════════════════════════════
         *  Tab 2: 전월세 실거래가
         * ════════════════════════════════════════ */
        $('tg-red-rent-btn').addEventListener('click',function(){
            var region=$('tg-red-rent-region').value;
            var month=$('tg-red-rent-month').value;
            if(!region){alert('지역을 선택해주세요.');return;}

            var btn=this;
            btn.disabled=true;btn.textContent='조회 중...';
            $('tg-red-rent-loading').style.display='block';
            $('tg-red-rent-result').innerHTML='';
            $('tg-red-rent-summary').style.display='none';

            var fd=new FormData();
            fd.append('action','nalkkul_rent_search');
            fd.append('nonce',rentNonce);
            fd.append('lawd_cd',region);
            fd.append('deal_ymd',month);

            fetch(ajaxUrl,{method:'POST',body:fd})
            .then(function(r){return r.json();})
            .then(function(res){
                $('tg-red-rent-loading').style.display='none';
                btn.disabled=false;btn.textContent='조회하기';

                if(!res.success){
                    $('tg-red-rent-result').innerHTML='<div class="tg-red-msg error">'+(res.data&&res.data.message?res.data.message:'조회에 실패했습니다.')+'</div>';
                    return;
                }
                var d=res.data;
                if(!d.items||d.items.length===0){
                    $('tg-red-rent-result').innerHTML='<div class="tg-red-msg">'+(d.message||'해당 기간에 전월세 거래 내역이 없습니다.')+'</div>';
                    return;
                }
                /* Summary */
                if(d.summary){
                    var s=d.summary;
                    $('tg-red-rent-summary').innerHTML=
                        '<dl class="tg-red-res-card"><dt>총 거래 건수</dt><dd>'+s.total+'건</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>전세 거래</dt><dd>'+s.jeonse_cnt+'건</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>월세 거래</dt><dd>'+s.wolse_cnt+'건</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>평균 전세금</dt><dd>'+s.jeonse_avg+'</dd></dl>'+
                        '<dl class="tg-red-res-card"><dt>평균 월세</dt><dd>'+s.wolse_avg+'</dd></dl>';
                    $('tg-red-rent-summary').style.display='grid';
                }
                /* Table */
                var html='<div class="tg-red-table-wrap"><table class="tg-red-table"><thead><tr>';
                html+='<th>아파트명</th><th>전용면적</th><th>유형</th><th>보증금</th><th>월세</th><th>층</th><th>거래일</th>';
                html+='</tr></thead><tbody>';
                d.items.forEach(function(it){
                    var badge=it.rent_type==='전세'?'<span class="tg-red-badge j">전세</span>':'<span class="tg-red-badge w">월세</span>';
                    html+='<tr>';
                    html+='<td style="font-weight:600">'+it.apt_name+'</td>';
                    html+='<td>'+it.area+'m&sup2; ('+it.area_pyung+'평)</td>';
                    html+='<td>'+badge+'</td>';
                    html+='<td class="amt">'+it.deposit_fmt+'</td>';
                    html+='<td>'+(it.monthly_fmt||'-')+'</td>';
                    html+='<td>'+it.floor+'층</td>';
                    html+='<td>'+it.deal_day+'일</td>';
                    html+='</tr>';
                });
                html+='</tbody></table></div>';
                $('tg-red-rent-result').innerHTML=html;
            })
            .catch(function(){
                $('tg-red-rent-loading').style.display='none';
                btn.disabled=false;btn.textContent='조회하기';
                $('tg-red-rent-result').innerHTML='<div class="tg-red-msg error">네트워크 오류가 발생했습니다. 잠시 후 다시 시도해주세요.</div>';
            });
        });

        /* ════════════════════════════════════════
         *  Tab 3: 공시지가 계산기
         * ════════════════════════════════════════ */
        $('tg-red-land-calc-btn').addEventListener('click',function(){
            var area=parseFloat($('tg-red-land-area').value)||0;
            var price=parseFloat($('tg-red-land-price').value)||0;
            var rate=parseFloat($('tg-red-land-rate').value)||70;
            if(area<=0||price<=0){alert('토지 면적과 공시지가를 입력해주세요.');return;}

            var total=area*price;
            var market=total/(rate/100);
            var pyung=area/3.3058;
            var perPyung=market/pyung;

            $('tg-red-lr-total').textContent=fmtWon(total);
            $('tg-red-lr-market').textContent=fmtWon(market);
            $('tg-red-lr-pyung').textContent=pyung.toFixed(1)+'평';
            $('tg-red-lr-perpyung').textContent=fmtWon(perPyung);
            $('tg-red-land-result').style.display='block';
        });

        /* ════════════════════════════════════════
         *  Tab 4: 전세 안전진단
         * ════════════════════════════════════════ */
        $('tg-red-js-calc-btn').addEventListener('click',function(){
            var deposit=parseFloat($('tg-red-js-deposit').value)||0;
            var market=parseFloat($('tg-red-js-market').value)||0;
            var mortgage=parseFloat($('tg-red-js-mortgage').value)||0;
            var houseType=$('tg-red-js-type').value;
            var confirm=$('tg-red-js-confirm').value;
            var insurance=$('tg-red-js-insurance').value;

            if(deposit<=0||market<=0){alert('보증금과 매매 시세를 입력해주세요.');return;}

            /* 전세가율 */
            var ratio=(deposit/market)*100;
            /* 선순위 채권비율 = (근저당 + 보증금) / 매매시세 */
            var bondRatio=((mortgage+deposit)/market)*100;

            /* 위험도 점수 (0~100, 높을수록 위험) */
            var score=0;

            /* 1. 전세가율 기반 (최대 40점) */
            if(ratio>90) score+=40;
            else if(ratio>80) score+=30;
            else if(ratio>70) score+=20;
            else if(ratio>60) score+=10;
            else score+=0;

            /* 2. 선순위 채권비율 (최대 30점) */
            if(bondRatio>100) score+=30;
            else if(bondRatio>90) score+=25;
            else if(bondRatio>80) score+=18;
            else if(bondRatio>70) score+=10;
            else score+=0;

            /* 3. 주택 유형 (최대 15점) */
            if(houseType==='villa') score+=15;
            else if(houseType==='officetel') score+=10;
            else if(houseType==='house') score+=12;
            else score+=0; /* apt */

            /* 4. 확정일자/전입신고 (최대 10점) */
            if(confirm==='none') score+=10;
            else if(confirm==='partial') score+=5;

            /* 5. 보증보험 미가입 (최대 5점) */
            if(insurance==='no') score+=5;

            score=Math.min(score,100);

            /* 보증보험 가입 가능 여부 (간이 판정) */
            /* HUG 기준: 전세가율 100% 이하, 아파트 기준 시가 9억 이하 등 */
            var insurable='판단 불가';
            if(ratio<=100 && houseType==='apt') insurable='가능성 높음';
            else if(ratio<=80) insurable='가능성 있음';
            else insurable='가능성 낮음';

            /* 판정 */
            var verdict, verdictClass, gaugeColor, advice;
            if(score<=25){
                verdict='안전'; verdictClass='safe'; gaugeColor='#16a34a';
                advice='현재 조건은 비교적 안전합니다. 전입신고와 확정일자를 반드시 확인하세요.';
            } else if(score<=50){
                verdict='주의'; verdictClass='warn'; gaugeColor='#f59e0b';
                advice='일부 위험 요소가 있습니다. 전세보증보험 가입을 적극 권장합니다.';
            } else if(score<=75){
                verdict='위험'; verdictClass='danger'; gaugeColor='#f97316';
                advice='위험 수준입니다. 보증금 감액 또는 다른 매물 검토를 권장합니다.';
            } else {
                verdict='매우 위험'; verdictClass='danger'; gaugeColor='#dc2626';
                advice='매우 위험합니다. 이 조건으로 계약하는 것을 강력히 비추천합니다.';
            }

            /* Render */
            $('tg-red-js-score').textContent=score+'점 / 100점';
            $('tg-red-js-score').className=verdictClass;
            $('tg-red-js-ratio').textContent=ratio.toFixed(1)+'%';
            $('tg-red-js-ratio').className=ratio>80?'danger':(ratio>70?'warn':'safe');
            $('tg-red-js-bond').textContent=bondRatio.toFixed(1)+'%';
            $('tg-red-js-bond').className=bondRatio>100?'danger':(bondRatio>80?'warn':'safe');
            $('tg-red-js-insurable').textContent=insurable;
            $('tg-red-js-verdict').textContent=verdict;
            $('tg-red-js-verdict').className=verdictClass;
            $('tg-red-js-advice').textContent=advice;

            /* Gauge */
            var gaugeFill=$('tg-red-js-gauge-fill');
            gaugeFill.style.width=score+'%';
            gaugeFill.style.background=gaugeColor;

            $('tg-red-js-result').style.display='block';
        });

        /* ════════════════════════════════════════
         *  Tab 5: 내집마련 시뮬레이터
         * ════════════════════════════════════════ */
        $('tg-red-hb-calc-btn').addEventListener('click',function(){
            var price=parseFloat($('tg-red-hb-price').value)||0;
            var own=parseFloat($('tg-red-hb-own').value)||0;
            var rate=parseFloat($('tg-red-hb-rate').value)||3.5;
            var years=parseInt($('tg-red-hb-years').value)||30;
            var repayType=$('tg-red-hb-repay').value;
            var homes=parseInt($('tg-red-hb-homes').value)||0;

            if(price<=0){alert('매매가를 입력해주세요.');return;}
            if(own>=price){alert('자기자금이 매매가보다 크거나 같습니다.');return;}

            var loan=price-own; /* 만원 단위 */
            var priceWon=price*10000; /* 원 단위 */
            var loanWon=loan*10000;

            /* ── 취득세 계산 (간이) ── */
            var taxRate;
            if(homes>=2){
                taxRate=price<=60000?0.08:0.12; /* 다주택 중과 */
            } else {
                /* 1주택 이하: 6억 이하 1%, 6~9억 구간별, 9억 초과 3% */
                if(priceWon<=600000000) taxRate=0.01;
                else if(priceWon<=900000000) taxRate=0.02;
                else taxRate=0.03;
            }
            var acquisitionTax=Math.round(price*taxRate); /* 만원 */

            /* ── 중개수수료 (간이, 매매 기준) ── */
            var feeRate;
            if(priceWon<50000000) feeRate=0.006;
            else if(priceWon<200000000) feeRate=0.005;
            else if(priceWon<600000000) feeRate=0.004;
            else if(priceWon<900000000) feeRate=0.005;
            else feeRate=0.009;
            var brokerFee=Math.round(price*feeRate);
            /* 상한 적용 */
            if(priceWon<50000000 && brokerFee>25) brokerFee=25;
            else if(priceWon<200000000 && brokerFee>80) brokerFee=80;

            /* ── 대출 상환 계산 ── */
            var monthlyRate=rate/100/12;
            var totalMonths=years*12;
            var monthlyPayment, totalInterest;

            if(monthlyRate===0){
                monthlyPayment=loanWon/totalMonths;
                totalInterest=0;
            } else if(repayType==='equal'){
                /* 원리금 균등 */
                monthlyPayment=loanWon*(monthlyRate*Math.pow(1+monthlyRate,totalMonths))/(Math.pow(1+monthlyRate,totalMonths)-1);
                totalInterest=monthlyPayment*totalMonths-loanWon;
            } else {
                /* 원금 균등 (첫 달) */
                var principalMonthly=loanWon/totalMonths;
                monthlyPayment=principalMonthly+loanWon*monthlyRate;
                /* 총 이자 계산 */
                totalInterest=0;
                for(var m=0;m<totalMonths;m++){
                    var remaining=loanWon-principalMonthly*m;
                    totalInterest+=remaining*monthlyRate;
                }
            }

            var totalCost=own+acquisitionTax+brokerFee+Math.round(totalInterest/10000);

            /* Render */
            $('tg-red-hb-loan').textContent=fmtMan(loan);
            $('tg-red-hb-tax').textContent=fmtMan(acquisitionTax)+' (세율 '+Math.round(taxRate*100*10)/10+'%)';
            $('tg-red-hb-fee').textContent=fmtMan(brokerFee);
            $('tg-red-hb-monthly').textContent=fmtWon(Math.round(monthlyPayment));
            $('tg-red-hb-interest').textContent=fmtWon(Math.round(totalInterest));
            $('tg-red-hb-total').textContent=fmtMan(totalCost)+' (자기자금+취득세+중개비+총이자)';
            $('tg-red-hb-total').style.fontSize='14px';

            $('tg-red-hb-result').style.display='block';
        });

    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  페이지 자동 생성 & 메뉴 등록
 * ────────────────────────────────────────────── */
function nalkkul_red_setup_page() {
    if ( get_option( 'nalkkul_red_page_created' ) ) {
        return;
    }
    $existing = get_page_by_path( 'real-estate-dashboard' );
    if ( $existing ) {
        update_option( 'nalkkul_red_page_created', true );
        return;
    }
    $page_id = wp_insert_post( array(
        'post_title'   => '부동산 종합 대시보드',
        'post_name'    => 'real-estate-dashboard',
        'post_content' => '[nalkkul_realestate_dashboard]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );
    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_red_page_created', true );
        $locations = get_nav_menu_locations();
        $menu_id   = $locations['primary'] ?? 0;
        if ( ! $menu_id ) {
            $menu_obj = wp_get_nav_menu_object( urldecode( '%eb%a9%94%ec%9d%b8-%eb%a9%94%eb%89%b4' ) );
            if ( $menu_obj ) {
                $menu_id = $menu_obj->term_id;
            }
        }
        if ( $menu_id ) {
            $menu_items = wp_get_nav_menu_items( $menu_id );
            $parent_id  = 0;
            if ( $menu_items ) {
                foreach ( $menu_items as $item ) {
                    if ( $item->title === '도구' ) {
                        $parent_id = $item->ID;
                        break;
                    }
                }
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => '부동산 종합 대시보드',
                'menu-item-url'       => home_url( '/real-estate-dashboard/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_red_setup_page' );
