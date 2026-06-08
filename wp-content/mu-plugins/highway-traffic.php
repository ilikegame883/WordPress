<?php
/**
 * Plugin Name: Thisgun Highway Traffic
 * Description: 고속도로 교통정보 및 통행료 계산기
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. 내장 통행료 데이터 (주요 구간)
 * ────────────────────────────────────────────── */
function nalkkul_hw_toll_data() {
    return array(
        // 경부고속도로
        array('highway'=>'경부고속도로','from'=>'서울(한남)','to'=>'수원','distance'=>44,'toll_1'=>2800,'toll_2'=>4700,'toll_3'=>3100,'toll_4'=>5200),
        array('highway'=>'경부고속도로','from'=>'서울(한남)','to'=>'천안','distance'=>107,'toll_1'=>6600,'toll_2'=>10800,'toll_3'=>7200,'toll_4'=>11900),
        array('highway'=>'경부고속도로','from'=>'서울(한남)','to'=>'대전','distance'=>164,'toll_1'=>10400,'toll_2'=>17200,'toll_3'=>11400,'toll_4'=>18900),
        array('highway'=>'경부고속도로','from'=>'서울(한남)','to'=>'대구','distance'=>302,'toll_1'=>18400,'toll_2'=>30600,'toll_3'=>20200,'toll_4'=>33700),
        array('highway'=>'경부고속도로','from'=>'서울(한남)','to'=>'부산','distance'=>417,'toll_1'=>25400,'toll_2'=>42200,'toll_3'=>27900,'toll_4'=>46400),
        array('highway'=>'경부고속도로','from'=>'대전','to'=>'대구','distance'=>138,'toll_1'=>8500,'toll_2'=>14100,'toll_3'=>9400,'toll_4'=>15500),
        array('highway'=>'경부고속도로','from'=>'대전','to'=>'부산','distance'=>253,'toll_1'=>15400,'toll_2'=>25600,'toll_3'=>16900,'toll_4'=>28200),
        array('highway'=>'경부고속도로','from'=>'대구','to'=>'부산','distance'=>115,'toll_1'=>7000,'toll_2'=>11600,'toll_3'=>7700,'toll_4'=>12800),
        // 서해안고속도로
        array('highway'=>'서해안고속도로','from'=>'서울(목감)','to'=>'서산','distance'=>159,'toll_1'=>10700,'toll_2'=>17800,'toll_3'=>11800,'toll_4'=>19600),
        array('highway'=>'서해안고속도로','from'=>'서울(목감)','to'=>'군산','distance'=>232,'toll_1'=>14500,'toll_2'=>24200,'toll_3'=>16000,'toll_4'=>26600),
        array('highway'=>'서해안고속도로','from'=>'서울(목감)','to'=>'목포','distance'=>363,'toll_1'=>22100,'toll_2'=>36800,'toll_3'=>24300,'toll_4'=>40500),
        // 영동고속도로
        array('highway'=>'영동고속도로','from'=>'인천','to'=>'여주','distance'=>107,'toll_1'=>7000,'toll_2'=>11600,'toll_3'=>7700,'toll_4'=>12800),
        array('highway'=>'영동고속도로','from'=>'인천','to'=>'원주','distance'=>162,'toll_1'=>10200,'toll_2'=>17000,'toll_3'=>11200,'toll_4'=>18700),
        array('highway'=>'영동고속도로','from'=>'인천','to'=>'강릉','distance'=>284,'toll_1'=>17500,'toll_2'=>29200,'toll_3'=>19300,'toll_4'=>32100),
        array('highway'=>'영동고속도로','from'=>'서울(신갈)','to'=>'강릉','distance'=>234,'toll_1'=>14600,'toll_2'=>24300,'toll_3'=>16100,'toll_4'=>26700),
        // 호남고속도로
        array('highway'=>'호남고속도로','from'=>'대전(회덕)','to'=>'전주','distance'=>82,'toll_1'=>5200,'toll_2'=>8700,'toll_3'=>5700,'toll_4'=>9600),
        array('highway'=>'호남고속도로','from'=>'대전(회덕)','to'=>'광주','distance'=>176,'toll_1'=>11000,'toll_2'=>18300,'toll_3'=>12100,'toll_4'=>20100),
        array('highway'=>'호남고속도로','from'=>'서울(한남)','to'=>'광주','distance'=>340,'toll_1'=>20800,'toll_2'=>34700,'toll_3'=>22900,'toll_4'=>38200),
        // 중부고속도로
        array('highway'=>'중부고속도로','from'=>'하남','to'=>'충주','distance'=>108,'toll_1'=>6800,'toll_2'=>11300,'toll_3'=>7500,'toll_4'=>12400),
        array('highway'=>'중부고속도로','from'=>'하남','to'=>'대전','distance'=>188,'toll_1'=>11400,'toll_2'=>19000,'toll_3'=>12500,'toll_4'=>20900),
        // 남해고속도로
        array('highway'=>'남해고속도로','from'=>'부산','to'=>'마산','distance'=>62,'toll_1'=>4000,'toll_2'=>6700,'toll_3'=>4400,'toll_4'=>7400),
        array('highway'=>'남해고속도로','from'=>'부산','to'=>'진주','distance'=>128,'toll_1'=>7800,'toll_2'=>13000,'toll_3'=>8600,'toll_4'=>14300),
        array('highway'=>'남해고속도로','from'=>'부산','to'=>'순천','distance'=>203,'toll_1'=>12400,'toll_2'=>20700,'toll_3'=>13600,'toll_4'=>22800),
        // 중앙고속도로
        array('highway'=>'중앙고속도로','from'=>'춘천','to'=>'원주','distance'=>78,'toll_1'=>5400,'toll_2'=>9000,'toll_3'=>5900,'toll_4'=>9900),
        array('highway'=>'중앙고속도로','from'=>'춘천','to'=>'대구','distance'=>260,'toll_1'=>16200,'toll_2'=>27000,'toll_3'=>17800,'toll_4'=>29700),
    );
}

/* ──────────────────────────────────────────────
 *  2. AJAX 핸들러 - 통행료 검색
 * ────────────────────────────────────────────── */
function nalkkul_hw_ajax_search() {
    check_ajax_referer( 'nalkkul_hw_nonce', 'nonce' );

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $rate_key = 'nalkkul_hw_rate_' . md5( $ip );
    $rate = (int) get_transient( $rate_key );
    if ( $rate > 30 ) {
        wp_send_json_error( array( 'message' => '요청이 너무 많습니다. 잠시 후 다시 시도해주세요.' ) );
    }
    set_transient( $rate_key, $rate + 1, 60 );

    $highway = sanitize_text_field( $_POST['highway'] ?? '' );
    $from    = sanitize_text_field( $_POST['from'] ?? '' );
    $to      = sanitize_text_field( $_POST['to'] ?? '' );
    $keyword = sanitize_text_field( $_POST['keyword'] ?? '' );

    $data = nalkkul_hw_toll_data();
    $results = array();

    foreach ( $data as $item ) {
        $match = true;
        if ( ! empty( $highway ) && $item['highway'] !== $highway ) {
            $match = false;
        }
        if ( ! empty( $from ) && mb_strpos( $item['from'], $from ) === false ) {
            $match = false;
        }
        if ( ! empty( $to ) && mb_strpos( $item['to'], $to ) === false ) {
            $match = false;
        }
        if ( ! empty( $keyword ) ) {
            $haystack = $item['highway'] . $item['from'] . $item['to'];
            if ( mb_strpos( $haystack, $keyword ) === false ) {
                $match = false;
            }
        }
        if ( $match ) {
            $results[] = array(
                'highway'  => $item['highway'],
                'from'     => $item['from'],
                'to'       => $item['to'],
                'distance' => $item['distance'],
                'toll_1'   => $item['toll_1'],
                'toll_2'   => $item['toll_2'],
                'toll_3'   => $item['toll_3'],
                'toll_4'   => $item['toll_4'],
                'toll_1_fmt' => number_format( $item['toll_1'] ),
                'toll_2_fmt' => number_format( $item['toll_2'] ),
                'toll_3_fmt' => number_format( $item['toll_3'] ),
                'toll_4_fmt' => number_format( $item['toll_4'] ),
            );
        }
    }

    wp_send_json_success( array(
        'items' => $results,
        'count' => count( $results ),
    ) );
}
add_action( 'wp_ajax_nalkkul_hw_search', 'nalkkul_hw_ajax_search' );
add_action( 'wp_ajax_nopriv_nalkkul_hw_search', 'nalkkul_hw_ajax_search' );

/* ──────────────────────────────────────────────
 *  3. Shortcode: [nalkkul_highway]
 * ────────────────────────────────────────────── */
add_shortcode( 'nalkkul_highway', function() {
    $nonce = wp_create_nonce( 'nalkkul_hw_nonce' );
    $highways = array( '경부고속도로', '서해안고속도로', '영동고속도로', '호남고속도로', '중부고속도로', '남해고속도로', '중앙고속도로' );

    ob_start();
    ?>
    <style>
    .tg-hw{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Noto Sans KR",sans-serif}
    .tg-hw *{box-sizing:border-box}
    .tg-hw-hero{background:linear-gradient(135deg,#1e40af 0%,#3b82f6 100%);border-radius:16px;padding:32px 28px;margin-bottom:24px;color:#fff}
    .tg-hw-hero h2{margin:0 0 4px;font-size:24px;font-weight:800;color:#fff}
    .tg-hw-hero p{margin:0 0 20px;font-size:14px;color:rgba(255,255,255,.7)}
    .tg-hw-controls{display:flex;gap:12px;flex-wrap:wrap}
    .tg-hw-controls select,.tg-hw-controls input,.tg-hw-controls button{padding:10px 16px;border-radius:10px;font-size:14px;border:none;outline:none}
    .tg-hw-controls select,.tg-hw-controls input{background:rgba(255,255,255,.15);color:#fff;flex:1;min-width:130px;cursor:pointer;backdrop-filter:blur(4px)}
    .tg-hw-controls select option{color:#333;background:#fff}
    .tg-hw-controls input::placeholder{color:rgba(255,255,255,.6)}
    .tg-hw-controls button{background:#fff;color:#1e40af;font-weight:700;cursor:pointer;min-width:80px;transition:background .2s,transform .1s}
    .tg-hw-controls button:hover{background:#eff6ff}
    .tg-hw-controls button:active{transform:scale(.97)}
    .tg-hw-controls button:disabled{opacity:.6;cursor:not-allowed}

    /* External links */
    .tg-hw-links{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:24px}
    .tg-hw-link-card{background:#fff;border-radius:12px;padding:16px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;text-align:center;transition:transform .2s}
    .tg-hw-link-card:hover{transform:translateY(-2px)}
    .tg-hw-link-card h4{margin:0 0 6px;font-size:14px;font-weight:700;color:#1e40af}
    .tg-hw-link-card p{font-size:12px;color:#888;margin:0 0 10px}
    .tg-hw-link-card a{display:inline-block;padding:6px 16px;border-radius:8px;background:#1e40af;color:#fff;text-decoration:none;font-size:12px;font-weight:600;transition:background .2s}
    .tg-hw-link-card a:hover{background:#1e3a8a}

    /* Table */
    .tg-hw-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;border-radius:12px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-bottom:20px}
    .tg-hw-table{width:100%;border-collapse:collapse;min-width:700px;background:#fff}
    .tg-hw-table thead th{background:#eff6ff;padding:12px 14px;font-size:12px;font-weight:700;color:#1e40af;text-align:left;border-bottom:2px solid #bfdbfe;white-space:nowrap}
    .tg-hw-table tbody tr{transition:background .15s}
    .tg-hw-table tbody tr:hover{background:#eff6ff}
    .tg-hw-table tbody td{padding:11px 14px;font-size:13px;color:#333;border-bottom:1px solid #f2f2f2;white-space:nowrap}
    .tg-hw-table .hw-name{font-weight:600;color:#1e40af}
    .tg-hw-table .toll-val{font-weight:700;color:#1e40af}

    /* Legend */
    .tg-hw-legend{display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;font-size:12px;color:#666}
    .tg-hw-legend span{display:flex;align-items:center;gap:4px}
    .tg-hw-legend .dot{width:10px;height:10px;border-radius:50%;display:inline-block}

    /* Messages */
    .tg-hw-msg{text-align:center;padding:48px 20px;color:#888;font-size:15px}
    .tg-hw-count{font-size:13px;color:#888;margin-bottom:12px}
    .tg-hw-loading{display:none;text-align:center;padding:40px 20px}
    .tg-hw-loading .spinner{display:inline-block;width:32px;height:32px;border:3px solid #e0e0e0;border-top-color:#3b82f6;border-radius:50%;animation:tgHwSpin .7s linear infinite}
    @keyframes tgHwSpin{to{transform:rotate(360deg)}}
    .tg-hw-loading p{margin:12px 0 0;font-size:13px;color:#888}

    /* Discount info */
    .tg-hw-discount{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #dbeafe;margin-bottom:24px}
    .tg-hw-discount h3{margin:0 0 16px;font-size:16px;font-weight:700;color:#1e40af}
    .tg-hw-discount-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:12px}
    .tg-hw-discount-item{padding:14px;background:#eff6ff;border-radius:8px}
    .tg-hw-discount-item h5{margin:0 0 4px;font-size:13px;font-weight:700;color:#1e40af}
    .tg-hw-discount-item p{margin:0;font-size:12px;color:#555;line-height:1.5}

    /* SEO */
    .tg-hw-seo{background:#fff;border-radius:12px;padding:24px;box-shadow:0 1px 8px rgba(0,0,0,.06);border:1px solid #f0f0f0;margin-top:24px;font-size:14px;line-height:1.8;color:#444}
    .tg-hw-seo h3{font-size:18px;font-weight:700;color:#1e40af;margin:0 0 16px}
    .tg-hw-seo h4{font-size:15px;font-weight:700;color:#333;margin:16px 0 8px}
    .tg-hw-seo ul{margin:8px 0;padding-left:20px}
    .tg-hw-seo li{margin-bottom:4px}

    @media(max-width:600px){
        .tg-hw-hero{padding:24px 18px}
        .tg-hw-hero h2{font-size:20px}
        .tg-hw-controls{flex-direction:column}
        .tg-hw-controls select,.tg-hw-controls input,.tg-hw-controls button{width:100%}
        .tg-hw-links{grid-template-columns:1fr}
    }

    body.dark-mode .tg-hw-hero{background:linear-gradient(135deg,#0c1e5c 0%,#1d4ed8 100%)}
    body.dark-mode .tg-hw-link-card{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hw-link-card h4{color:#93c5fd}
    body.dark-mode .tg-hw-link-card p{color:#71717a}
    body.dark-mode .tg-hw-table-wrap{border-color:#374151}
    body.dark-mode .tg-hw-table{background:#1f2937}
    body.dark-mode .tg-hw-table thead th{background:#0f172a;color:#93c5fd;border-bottom-color:#1e3a5f}
    body.dark-mode .tg-hw-table tbody tr:hover{background:#1e3050}
    body.dark-mode .tg-hw-table tbody td{color:#d1d5db;border-bottom-color:#2d3748}
    body.dark-mode .tg-hw-table .hw-name{color:#93c5fd}
    body.dark-mode .tg-hw-table .toll-val{color:#93c5fd}
    body.dark-mode .tg-hw-discount{background:#1f2937;border-color:#374151}
    body.dark-mode .tg-hw-discount h3{color:#93c5fd}
    body.dark-mode .tg-hw-discount-item{background:#0f172a}
    body.dark-mode .tg-hw-discount-item h5{color:#93c5fd}
    body.dark-mode .tg-hw-discount-item p{color:#a1a1aa}
    body.dark-mode .tg-hw-seo{background:#1f2937;border-color:#374151;color:#d1d5db}
    body.dark-mode .tg-hw-seo h3{color:#93c5fd}
    body.dark-mode .tg-hw-seo h4{color:#e4e4e7}
    body.dark-mode .tg-hw-msg{color:#71717a}
    body.dark-mode .tg-hw-legend{color:#a1a1aa}
    body.dark-mode .tg-hw-loading .spinner{border-color:#374151;border-top-color:#93c5fd}
    </style>

    <div class="tg-hw">
        <div class="tg-hw-hero">
            <h2>고속도로 교통정보</h2>
            <p>전국 주요 고속도로 구간별 통행료 조회 및 교통 정보</p>
            <div class="tg-hw-controls">
                <select id="tg-hw-highway">
                    <option value="">고속도로 선택</option>
                    <?php foreach ( $highways as $hw ) : ?>
                    <option value="<?php echo esc_attr( $hw ); ?>"><?php echo esc_html( $hw ); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="tg-hw-keyword" placeholder="출발지/도착지 검색" maxlength="30">
                <button id="tg-hw-search" type="button">검색</button>
                <button id="tg-hw-all" type="button" style="background:rgba(255,255,255,.2);color:#fff">전체보기</button>
            </div>
        </div>

        <!-- 실시간 정보 외부 링크 -->
        <div class="tg-hw-links">
            <div class="tg-hw-link-card">
                <h4>실시간 교통정보</h4>
                <p>고속도로 실시간 소요시간</p>
                <a href="https://www.its.go.kr" target="_blank" rel="noopener noreferrer">ITS 바로가기</a>
            </div>
            <div class="tg-hw-link-card">
                <h4>도로공사 교통정보</h4>
                <p>고속도로 CCTV, 교통량</p>
                <a href="https://www.ex.co.kr" target="_blank" rel="noopener noreferrer">도로공사 바로가기</a>
            </div>
            <div class="tg-hw-link-card">
                <h4>실시간 도로정보</h4>
                <p>전국 도로 교통 상황</p>
                <a href="https://road.re.kr" target="_blank" rel="noopener noreferrer">road.re.kr 바로가기</a>
            </div>
            <div class="tg-hw-link-card">
                <h4>하이패스 안내</h4>
                <p>하이패스 등록/충전/할인</p>
                <a href="https://www.hipass.co.kr" target="_blank" rel="noopener noreferrer">하이패스 바로가기</a>
            </div>
        </div>

        <!-- 통행료 할인 정보 -->
        <div class="tg-hw-discount">
            <h3>고속도로 통행료 할인 제도</h3>
            <div class="tg-hw-discount-grid">
                <div class="tg-hw-discount-item">
                    <h5>하이패스 할인</h5>
                    <p>출퇴근 시간대(07:00~09:00, 18:00~20:00) 하이패스 이용 시 50% 할인 (일부 구간)</p>
                </div>
                <div class="tg-hw-discount-item">
                    <h5>경차 할인</h5>
                    <p>경차(1,000cc 미만)는 고속도로 통행료 50% 할인 적용</p>
                </div>
                <div class="tg-hw-discount-item">
                    <h5>장애인 할인</h5>
                    <p>장애인 등록 차량 50% 할인 (하이패스 등록 시 자동 적용)</p>
                </div>
                <div class="tg-hw-discount-item">
                    <h5>명절 무료 통행</h5>
                    <p>설/추석 연휴 기간 중 지정일에 고속도로 통행료 면제</p>
                </div>
                <div class="tg-hw-discount-item">
                    <h5>심야 할인</h5>
                    <p>심야 시간대(21:00~06:00) 일부 민자 구간 50% 할인</p>
                </div>
                <div class="tg-hw-discount-item">
                    <h5>다자녀 할인</h5>
                    <p>3자녀 이상 다자녀 가구 하이패스 통행료 50% 할인</p>
                </div>
            </div>
        </div>

        <div class="tg-hw-legend">
            <span><span class="dot" style="background:#1e40af"></span> 1종 (소형차)</span>
            <span><span class="dot" style="background:#dc2626"></span> 2종 (중형차)</span>
            <span><span class="dot" style="background:#059669"></span> 3종 (대형차)</span>
            <span><span class="dot" style="background:#7c3aed"></span> 4종 (특대형차)</span>
        </div>

        <div class="tg-hw-loading" id="tg-hw-loading">
            <div class="spinner"></div>
            <p>통행료 정보를 검색하고 있습니다...</p>
        </div>

        <div id="tg-hw-results"></div>

        <div class="tg-hw-seo">
            <h3>고속도로 통행료 & 교통 가이드</h3>
            <p>고속도로 통행료는 차종과 이동 거리에 따라 결정됩니다. 한국도로공사에서 운영하는 고속도로는 1종(소형차)부터 5종(특수차량)까지 차종별로 요금이 다르며, 민간투자 고속도로는 별도의 요금 체계를 적용합니다. 이 서비스에서는 전국 주요 고속도로의 구간별 통행료를 간편하게 확인할 수 있습니다.</p>

            <h4>하이패스 이용 팁</h4>
            <ul>
                <li><strong>하이패스 단말기</strong>: 차량에 하이패스 단말기를 설치하면 정차 없이 톨게이트를 통과할 수 있습니다. 단말기는 편의점, 온라인, 고속도로 휴게소에서 구매 가능합니다.</li>
                <li><strong>선불 vs 후불</strong>: 선불카드는 충전하여 사용하고, 후불카드(신용카드)는 자동 결제됩니다. 후불이 편리하지만 선불은 결제 기록이 투명하다는 장점이 있습니다.</li>
                <li><strong>할인 자동 적용</strong>: 경차, 장애인, 국가유공자 등은 하이패스에 등록하면 할인이 자동 적용됩니다.</li>
            </ul>

            <h4>명절 고속도로 교통 팁</h4>
            <ul>
                <li>설/추석 전날 오전과 연휴 마지막 날 오후가 가장 혼잡합니다.</li>
                <li>새벽(05시 이전) 또는 심야 출발하면 정체를 피할 수 있습니다.</li>
                <li>서해안/중부/남해고속도로 등 우회 노선을 활용하면 시간을 절약할 수 있습니다.</li>
                <li>한국도로공사 앱이나 ITS 국가교통정보센터에서 실시간 교통 상황을 확인하세요.</li>
                <li>휴게소는 오전 10시~오후 2시가 가장 혼잡하므로 시간대를 조절하세요.</li>
            </ul>

            <h4>고속도로 휴게소 추천</h4>
            <p>한국도로공사 직영 휴게소 중 맛집으로 유명한 곳으로는 안성휴게소(순대국), 화성휴게소(왕갈비탕), 횡성휴게소(한우국밥), 대천휴게소(조개구이), 정안휴게소(알밤고로케) 등이 있습니다. 휴게소 정보와 메뉴는 한국도로공사 홈페이지에서 확인할 수 있습니다.</p>
        </div>
    </div>

    <script>
    (function(){
        var ajaxUrl='<?php echo esc_js( admin_url("admin-ajax.php") ); ?>';
        var nonce='<?php echo esc_js( $nonce ); ?>';
        var selHighway=document.getElementById('tg-hw-highway');
        var inpKeyword=document.getElementById('tg-hw-keyword');
        var btnSearch=document.getElementById('tg-hw-search');
        var btnAll=document.getElementById('tg-hw-all');
        var loading=document.getElementById('tg-hw-loading');
        var resultsDiv=document.getElementById('tg-hw-results');

        btnSearch.addEventListener('click',doSearch);
        inpKeyword.addEventListener('keydown',function(e){if(e.key==='Enter')doSearch();});
        btnAll.addEventListener('click',function(){
            selHighway.value='';inpKeyword.value='';doSearch();
        });

        function doSearch(){
            var highway=selHighway.value;
            var keyword=inpKeyword.value.trim();
            loading.style.display='block';
            resultsDiv.innerHTML='';
            btnSearch.disabled=true;
            var fd=new FormData();
            fd.append('action','nalkkul_hw_search');
            fd.append('nonce',nonce);
            fd.append('highway',highway);
            fd.append('keyword',keyword);
            fetch(ajaxUrl,{method:'POST',body:fd,credentials:'same-origin'})
            .then(function(r){return r.json();})
            .then(function(res){
                loading.style.display='none';
                btnSearch.disabled=false;
                if(!res.success){
                    resultsDiv.innerHTML='<div class="tg-hw-msg">'+(res.data&&res.data.message?res.data.message:'오류가 발생했습니다.')+'</div>';
                    return;
                }
                if(!res.data.items||res.data.items.length===0){
                    resultsDiv.innerHTML='<div class="tg-hw-msg">검색 결과가 없습니다.</div>';
                    return;
                }
                renderResults(res.data.items,res.data.count);
            })
            .catch(function(){
                loading.style.display='none';
                btnSearch.disabled=false;
                resultsDiv.innerHTML='<div class="tg-hw-msg">네트워크 오류가 발생했습니다.</div>';
            });
        }

        function renderResults(items,count){
            var html='<div class="tg-hw-count">총 <strong>'+count+'</strong>개 구간을 찾았습니다.</div>';
            html+='<div class="tg-hw-table-wrap"><table class="tg-hw-table"><thead><tr>';
            html+='<th>고속도로</th><th>출발</th><th>도착</th><th>거리</th><th>1종(소형)</th><th>2종(중형)</th><th>3종(대형)</th><th>4종(특대)</th>';
            html+='</tr></thead><tbody>';
            for(var i=0;i<items.length;i++){
                var it=items[i];
                html+='<tr>';
                html+='<td class="hw-name">'+esc(it.highway)+'</td>';
                html+='<td>'+esc(it.from)+'</td>';
                html+='<td>'+esc(it.to)+'</td>';
                html+='<td>'+it.distance+'km</td>';
                html+='<td class="toll-val">'+it.toll_1_fmt+'원</td>';
                html+='<td style="color:#dc2626;font-weight:600">'+it.toll_2_fmt+'원</td>';
                html+='<td style="color:#059669;font-weight:600">'+it.toll_3_fmt+'원</td>';
                html+='<td style="color:#7c3aed;font-weight:600">'+it.toll_4_fmt+'원</td>';
                html+='</tr>';
            }
            html+='</tbody></table></div>';
            resultsDiv.innerHTML=html;
        }

        function esc(s){if(!s)return'';var d=document.createElement('div');d.appendChild(document.createTextNode(String(s)));return d.innerHTML;}
    })();
    </script>
    <?php
    return ob_get_clean();
});

/* ──────────────────────────────────────────────
 *  4. 페이지 자동 생성 & 메뉴 등록
 * ────────────────────────────────────────────── */
function nalkkul_hw_setup_page() {
    if ( get_option( 'nalkkul_hw_page_created' ) ) {
        return;
    }
    $existing = get_page_by_path( 'highway' );
    if ( $existing ) {
        update_option( 'nalkkul_hw_page_created', true );
        return;
    }
    $page_id = wp_insert_post( array(
        'post_title'   => '고속도로 교통정보',
        'post_name'    => 'highway',
        'post_content' => '[nalkkul_highway]',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ) );
    if ( $page_id && ! is_wp_error( $page_id ) ) {
        update_option( 'nalkkul_hw_page_created', true );
        $locations = get_nav_menu_locations();
        $menu_id = $locations['primary'] ?? 0;
        if ( ! $menu_id ) {
            $menu_obj = wp_get_nav_menu_object( urldecode( '%eb%a9%94%ec%9d%b8-%eb%a9%94%eb%89%b4' ) );
            if ( $menu_obj ) $menu_id = $menu_obj->term_id;
        }
        if ( $menu_id ) {
            $menu_items = wp_get_nav_menu_items( $menu_id );
            $parent_id = 0;
            if ( $menu_items ) {
                foreach ( $menu_items as $item ) {
                    if ( $item->title === '도구' ) { $parent_id = $item->ID; break; }
                }
            }
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title'     => '고속도로 교통정보',
                'menu-item-url'       => home_url( '/highway/' ),
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $parent_id,
                'menu-item-type'      => 'custom',
            ) );
        }
    }
}
add_action( 'init', 'nalkkul_hw_setup_page' );
