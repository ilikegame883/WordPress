<?php
/**
 * Plugin Name: Thisgun Certification Info (자격증 정보)
 * Description: 국가자격증 정보 조회 - 내장 데이터 기반 (shortcode: [nalkkul_cert])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Shortcode: [nalkkul_cert]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_cert', 'nalkkul_cert_shortcode' );

function nalkkul_cert_shortcode() {
    add_action( 'wp_footer', 'nalkkul_cert_inline_assets', 99 );

    ob_start();
    ?>
    <div class="tg-cert-wrap" id="tg-cert-app">

        <!-- Hero -->
        <div class="tg-cert-hero">
            <div class="tg-cert-hero-icon">&#127891;</div>
            <h2>자격증 정보</h2>
            <p class="tg-cert-subtitle">인기 국가자격증의 시험 일정, 합격률, 난이도를 한눈에 확인하세요</p>
        </div>

        <!-- Search & Filter -->
        <div class="tg-cert-controls">
            <div class="tg-cert-search-row">
                <input type="text" class="tg-cert-input" id="tg-cert-input"
                       placeholder="자격증 이름으로 검색 (예: 정보처리기사)" autocomplete="off" spellcheck="false">
            </div>
            <div class="tg-cert-categories" id="tg-cert-categories">
                <button class="tg-cert-cat active" data-cat="all">전체</button>
                <button class="tg-cert-cat" data-cat="IT">IT</button>
                <button class="tg-cert-cat" data-cat="건축/토목">건축/토목</button>
                <button class="tg-cert-cat" data-cat="전기/전자">전기/전자</button>
                <button class="tg-cert-cat" data-cat="경영/사무">경영/사무</button>
                <button class="tg-cert-cat" data-cat="보건/의료">보건/의료</button>
                <button class="tg-cert-cat" data-cat="서비스">서비스</button>
                <button class="tg-cert-cat" data-cat="어학">어학</button>
                <button class="tg-cert-cat" data-cat="기타">기타</button>
            </div>
            <div class="tg-cert-difficulty-filter" id="tg-cert-diff-filter">
                <span class="tg-cert-diff-label">난이도:</span>
                <button class="tg-cert-diff-btn active" data-diff="0">전체</button>
                <button class="tg-cert-diff-btn" data-diff="1">&#9733;</button>
                <button class="tg-cert-diff-btn" data-diff="2">&#9733;&#9733;</button>
                <button class="tg-cert-diff-btn" data-diff="3">&#9733;&#9733;&#9733;</button>
                <button class="tg-cert-diff-btn" data-diff="4">&#9733;&#9733;&#9733;&#9733;</button>
                <button class="tg-cert-diff-btn" data-diff="5">&#9733;&#9733;&#9733;&#9733;&#9733;</button>
            </div>
        </div>

        <!-- Results -->
        <div class="tg-cert-count" id="tg-cert-count"></div>
        <div class="tg-cert-grid" id="tg-cert-grid"></div>

    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  2. Inline CSS & JS (with built-in data)
 * ────────────────────────────────────────────── */

function nalkkul_cert_inline_assets() {
    ?>
    <style>
    /* ── Certification Info Styles ── */
    .tg-cert-wrap{max-width:960px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
    .tg-cert-wrap *{box-sizing:border-box}

    .tg-cert-hero{background:linear-gradient(135deg,#0d47a1 0%,#1565c0 50%,#1976d2 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-cert-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-cert-hero h2{color:#fff;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-cert-subtitle{color:rgba(255,255,255,.8);font-size:14px;margin:0}

    .tg-cert-controls{background:#e3f2fd;padding:20px 24px;border-bottom:1px solid #bbdefb}
    .tg-cert-search-row{margin-bottom:14px}
    .tg-cert-input{width:100%;padding:14px 20px;border:2px solid #1976d2;border-radius:10px;font-size:16px;outline:none;background:#fff;color:#333;transition:box-shadow .2s}
    .tg-cert-input::placeholder{color:#90a4ae}
    .tg-cert-input:focus{box-shadow:0 0 0 3px rgba(25,118,210,.15)}

    .tg-cert-categories{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
    .tg-cert-cat{background:#fff;border:1px solid #90caf9;color:#1565c0;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;white-space:nowrap}
    .tg-cert-cat:hover,.tg-cert-cat.active{background:#1976d2;color:#fff;border-color:#1976d2}

    .tg-cert-difficulty-filter{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
    .tg-cert-diff-label{font-size:13px;font-weight:700;color:#1565c0;margin-right:4px}
    .tg-cert-diff-btn{background:#fff;border:1px solid #90caf9;color:#ff9800;padding:4px 10px;border-radius:14px;font-size:12px;cursor:pointer;transition:all .2s}
    .tg-cert-diff-btn:hover,.tg-cert-diff-btn.active{background:#fff8e1;border-color:#ff9800}

    .tg-cert-count{padding:12px 24px;background:#f5f5f5;font-size:14px;color:#666;font-weight:600}

    /* Card Grid */
    .tg-cert-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;padding:20px 24px;background:#fafafa;border-radius:0 0 16px 16px}

    .tg-cert-card{background:#fff;border-radius:12px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);transition:transform .2s,box-shadow .2s;border-left:4px solid #1976d2;cursor:default}
    .tg-cert-card:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.1)}

    .tg-cert-card-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}
    .tg-cert-name{font-size:17px;font-weight:800;color:#1a1a2e;line-height:1.3;flex:1}
    .tg-cert-cat-badge{background:#e3f2fd;color:#1565c0;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:700;white-space:nowrap;margin-left:8px}

    .tg-cert-stars{color:#ff9800;font-size:14px;margin-bottom:12px;letter-spacing:1px}
    .tg-cert-star-empty{color:#ddd}

    .tg-cert-desc{font-size:13px;color:#666;line-height:1.5;margin-bottom:14px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}

    .tg-cert-info-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    .tg-cert-info-item{background:#f8f9fa;border-radius:8px;padding:8px 10px}
    .tg-cert-info-label{font-size:11px;color:#999;font-weight:600;margin-bottom:2px}
    .tg-cert-info-value{font-size:14px;color:#333;font-weight:700}
    .tg-cert-info-value.tg-cert-pass-high{color:#2e7d32}
    .tg-cert-info-value.tg-cert-pass-mid{color:#f57c00}
    .tg-cert-info-value.tg-cert-pass-low{color:#c62828}

    .tg-cert-next-exam{margin-top:10px;padding:8px 12px;background:#e8f5e9;border-radius:8px;font-size:13px;color:#2e7d32;font-weight:600;text-align:center}
    .tg-cert-study-period{margin-top:6px;text-align:center;font-size:12px;color:#888}

    .tg-cert-empty{text-align:center;padding:40px;color:#999;font-size:15px;grid-column:1/-1}

    /* Dark mode */
    body.dark-mode .tg-cert-hero{background:linear-gradient(135deg,#0a1628 0%,#0d3b6e 100%)}
    body.dark-mode .tg-cert-controls{background:#0d1b2a;border-bottom-color:#1b3a5c}
    body.dark-mode .tg-cert-input{background:#1a1a2e;color:#e0e0e0;border-color:#1976d2}
    body.dark-mode .tg-cert-input::placeholder{color:#555}
    body.dark-mode .tg-cert-cat{background:#1a1a2e;color:#64b5f6;border-color:#1b3a5c}
    body.dark-mode .tg-cert-cat:hover,.tg-cert-cat.active{background:#1565c0;color:#fff}
    body.dark-mode .tg-cert-diff-btn{background:#1a1a2e;border-color:#1b3a5c}
    body.dark-mode .tg-cert-diff-btn:hover,body.dark-mode .tg-cert-diff-btn.active{background:#2d2d10;border-color:#ff9800}
    body.dark-mode .tg-cert-diff-label{color:#64b5f6}
    body.dark-mode .tg-cert-count{background:#12121f;color:#888}
    body.dark-mode .tg-cert-grid{background:#0d0d1a}
    body.dark-mode .tg-cert-card{background:#1e1e2f;border-left-color:#1976d2;box-shadow:0 2px 8px rgba(0,0,0,.2)}
    body.dark-mode .tg-cert-name{color:#e0e0e0}
    body.dark-mode .tg-cert-cat-badge{background:#0d2b4e;color:#64b5f6}
    body.dark-mode .tg-cert-star-empty{color:#444}
    body.dark-mode .tg-cert-desc{color:#999}
    body.dark-mode .tg-cert-info-item{background:#16162a}
    body.dark-mode .tg-cert-info-label{color:#777}
    body.dark-mode .tg-cert-info-value{color:#ccc}
    body.dark-mode .tg-cert-next-exam{background:#0d2b1a;color:#66bb6a}
    body.dark-mode .tg-cert-study-period{color:#777}
    body.dark-mode .tg-cert-empty{color:#666}

    @media(max-width:600px){
        .tg-cert-hero{padding:28px 20px}
        .tg-cert-hero h2{font-size:22px}
        .tg-cert-controls{padding:16px}
        .tg-cert-grid{grid-template-columns:1fr;padding:16px}
        .tg-cert-info-grid{grid-template-columns:1fr 1fr}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app = document.getElementById('tg-cert-app');
        if(!app) return;

        /* ── Built-in certification database ── */
        var certs = [
            {name:"정보처리기사",category:"IT",difficulty:3,examFee:19400,passRate:25,nextExamDate:"2026-05-09",studyPeriod:"3~6개월",description:"소프트웨어 설계, 데이터베이스, 네트워크 등 IT 전반의 지식을 평가하는 국가기술자격증"},
            {name:"정보처리산업기사",category:"IT",difficulty:2,examFee:19400,passRate:35,nextExamDate:"2026-05-09",studyPeriod:"2~4개월",description:"정보처리기사보다 낮은 난이도로 IT 기초 실무 능력을 검증하는 자격증"},
            {name:"정보보안기사",category:"IT",difficulty:5,examFee:23800,passRate:8,nextExamDate:"2026-06-07",studyPeriod:"6~12개월",description:"정보보안 분야 최고 난이도 자격증. 시스템, 네트워크, 법규 등 보안 전문지식 평가"},
            {name:"빅데이터분석기사",category:"IT",difficulty:4,examFee:27000,passRate:18,nextExamDate:"2026-06-21",studyPeriod:"4~8개월",description:"빅데이터 수집, 저장, 처리, 분석 등 데이터 분석 전문 역량 평가"},
            {name:"SQLD",category:"IT",difficulty:2,examFee:28000,passRate:45,nextExamDate:"2026-05-16",studyPeriod:"1~3개월",description:"SQL 개발자 자격증. 데이터 모델링, SQL 활용 등 데이터베이스 기본 역량 검증"},
            {name:"ADsP",category:"IT",difficulty:2,examFee:28000,passRate:50,nextExamDate:"2026-05-16",studyPeriod:"1~2개월",description:"데이터 분석 준전문가. 데이터 이해, 분석 기획, 분석 활용 능력 평가"},
            {name:"컴퓨터활용능력 1급",category:"IT",difficulty:3,examFee:19000,passRate:30,nextExamDate:"2026-04-12",studyPeriod:"2~4개월",description:"엑셀, 액세스 등 OA 활용 능력을 평가하는 국가기술자격증"},
            {name:"컴퓨터활용능력 2급",category:"IT",difficulty:2,examFee:19000,passRate:45,nextExamDate:"2026-04-12",studyPeriod:"1~2개월",description:"엑셀 실무 능력을 검증하는 기본 OA 자격증"},
            {name:"워드프로세서",category:"IT",difficulty:1,examFee:19000,passRate:60,nextExamDate:"2026-04-12",studyPeriod:"2~4주",description:"문서 작성 능력을 검증하는 기초 자격증. 취업 기본 스펙"},
            {name:"리눅스마스터 2급",category:"IT",difficulty:2,examFee:22000,passRate:40,nextExamDate:"2026-06-14",studyPeriod:"2~3개월",description:"리눅스 운영체제 기본 관리 및 활용 능력 검증"},
            {name:"네트워크관리사 2급",category:"IT",difficulty:2,examFee:35000,passRate:42,nextExamDate:"2026-05-24",studyPeriod:"2~3개월",description:"네트워크 설계, 구축, 운용 능력을 검증하는 자격증"},
            {name:"전기기사",category:"전기/전자",difficulty:4,examFee:19400,passRate:15,nextExamDate:"2026-05-09",studyPeriod:"6~12개월",description:"전기 설비의 설계, 시공, 감리 업무를 수행할 수 있는 국가기술자격증"},
            {name:"전기산업기사",category:"전기/전자",difficulty:3,examFee:19400,passRate:25,nextExamDate:"2026-05-09",studyPeriod:"4~6개월",description:"전기 관련 실무 업무 수행을 위한 중급 기술자격증"},
            {name:"전기공사기사",category:"전기/전자",difficulty:4,examFee:19400,passRate:18,nextExamDate:"2026-05-09",studyPeriod:"5~10개월",description:"전기공사의 설계, 시공, 감리를 위한 전문 자격증"},
            {name:"전자기사",category:"전기/전자",difficulty:3,examFee:19400,passRate:28,nextExamDate:"2026-05-09",studyPeriod:"4~8개월",description:"전자회로, 마이크로프로세서, 통신 등 전자 분야 기술 자격증"},
            {name:"소방설비기사(전기)",category:"전기/전자",difficulty:3,examFee:19400,passRate:22,nextExamDate:"2026-05-09",studyPeriod:"4~6개월",description:"소방설비(전기분야)의 설계, 시공, 감리 업무 수행 자격증"},
            {name:"건축기사",category:"건축/토목",difficulty:4,examFee:19400,passRate:15,nextExamDate:"2026-05-09",studyPeriod:"6~12개월",description:"건축물의 설계, 시공, 관리 전반에 대한 전문 지식 평가"},
            {name:"토목기사",category:"건축/토목",difficulty:4,examFee:19400,passRate:16,nextExamDate:"2026-05-09",studyPeriod:"6~12개월",description:"도로, 교량, 터널 등 토목 구조물의 설계와 시공 관리 자격증"},
            {name:"소방설비기사(기계)",category:"건축/토목",difficulty:3,examFee:19400,passRate:20,nextExamDate:"2026-05-09",studyPeriod:"4~6개월",description:"소방설비(기계분야) 설계, 시공 전문 자격증"},
            {name:"건축산업기사",category:"건축/토목",difficulty:3,examFee:19400,passRate:25,nextExamDate:"2026-05-09",studyPeriod:"3~6개월",description:"건축 실무 중급 기술 인력 양성을 위한 자격증"},
            {name:"측량및지형공간정보기사",category:"건축/토목",difficulty:3,examFee:19400,passRate:22,nextExamDate:"2026-05-09",studyPeriod:"4~8개월",description:"측량, GIS, 지형 공간 정보 처리 전문 기술 자격증"},
            {name:"공인중개사",category:"경영/사무",difficulty:4,examFee:20000,passRate:15,nextExamDate:"2026-10-31",studyPeriod:"8~14개월",description:"부동산 중개 전문가. 매년 10월 시험, 합격 시 부동산 중개업 가능"},
            {name:"주택관리사",category:"경영/사무",difficulty:3,examFee:25000,passRate:22,nextExamDate:"2026-11-07",studyPeriod:"6~10개월",description:"공동주택(아파트) 관리 전문 자격. 관리소장 필수 자격증"},
            {name:"사회조사분석사 2급",category:"경영/사무",difficulty:2,examFee:19400,passRate:40,nextExamDate:"2026-05-09",studyPeriod:"2~4개월",description:"사회조사, 통계 분석, 설문 설계 등 조사 분석 역량 검증"},
            {name:"유통관리사 2급",category:"경영/사무",difficulty:2,examFee:19000,passRate:45,nextExamDate:"2026-05-16",studyPeriod:"1~3개월",description:"유통 산업 전반의 관리 능력을 검증하는 자격증"},
            {name:"경비지도사",category:"경영/사무",difficulty:3,examFee:15000,passRate:20,nextExamDate:"2026-11-14",studyPeriod:"4~8개월",description:"경비업법에 따른 경비 지도 전문가 자격증. 경비업 관리 필수"},
            {name:"한국사능력검정시험 심화",category:"어학",difficulty:3,examFee:18000,passRate:52,nextExamDate:"2026-05-17",studyPeriod:"1~3개월",description:"한국사 전반에 대한 이해도 평가. 공무원/공기업 취업 시 가산점"},
            {name:"한국사능력검정시험 기본",category:"어학",difficulty:1,examFee:18000,passRate:72,nextExamDate:"2026-05-17",studyPeriod:"2~4주",description:"한국사 기본 소양 평가. 역사에 관심 있는 일반인도 도전 가능"},
            {name:"TOEIC",category:"어학",difficulty:3,examFee:52000,passRate:0,nextExamDate:"2026-04-13",studyPeriod:"3~6개월",description:"국제 영어 의사소통 능력 시험. 취업 필수 스펙 (목표: 700~900점)"},
            {name:"TOEFL",category:"어학",difficulty:4,examFee:260000,passRate:0,nextExamDate:"매주 시행",studyPeriod:"4~8개월",description:"미국 대학 입학용 영어 능력 시험. 해외 유학 필수 (목표: 80~110점)"},
            {name:"JLPT N2",category:"어학",difficulty:3,examFee:55000,passRate:35,nextExamDate:"2026-07-05",studyPeriod:"6~12개월",description:"일본어 능력 시험 N2. 일본 취업 및 유학에 필요한 중급 수준"},
            {name:"HSK 5급",category:"어학",difficulty:3,examFee:69000,passRate:40,nextExamDate:"2026-05-10",studyPeriod:"6~12개월",description:"중국어 능력 시험 5급. 중국 대학 수업 수강 가능 수준"},
            {name:"사회복지사 1급",category:"보건/의료",difficulty:3,examFee:20000,passRate:32,nextExamDate:"2026-02-07",studyPeriod:"4~8개월",description:"사회복지 전문가 국가자격증. 사회복지시설, 병원, 학교 등 취업 가능"},
            {name:"요양보호사",category:"보건/의료",difficulty:1,examFee:32000,passRate:85,nextExamDate:"매월 시행",studyPeriod:"1~2개월 (교육이수 필수)",description:"노인장기요양보험 실무 자격증. 요양시설 취업 필수, 교육이수 240시간"},
            {name:"위생사",category:"보건/의료",difficulty:2,examFee:20000,passRate:38,nextExamDate:"2026-05-16",studyPeriod:"3~5개월",description:"환경위생, 식품위생 관련 전문 자격증. 보건소, 위생관련 업체 취업 가능"},
            {name:"영양사",category:"보건/의료",difficulty:3,examFee:25000,passRate:35,nextExamDate:"2026-05-23",studyPeriod:"4~8개월 (관련 학과 졸업 필요)",description:"식품영양학 전문 자격증. 병원, 학교, 기업 급식 관리 등"},
            {name:"간호조무사",category:"보건/의료",difficulty:2,examFee:30000,passRate:70,nextExamDate:"매월 시행",studyPeriod:"1~2개월 (교육이수 필수)",description:"간호보조 업무 수행 자격증. 병원, 의원, 요양시설 취업 가능"},
            {name:"임상심리사 2급",category:"보건/의료",difficulty:3,examFee:19400,passRate:28,nextExamDate:"2026-05-09",studyPeriod:"4~6개월",description:"심리 검사, 상담, 치료 보조 등 임상심리 분야 전문 자격증"},
            {name:"조리기능사(한식)",category:"서비스",difficulty:2,examFee:14500,passRate:38,nextExamDate:"수시 시행",studyPeriod:"2~4개월",description:"한국 요리 기본 조리 능력 검증. 식당, 급식 취업 필수 자격증"},
            {name:"조리기능사(양식)",category:"서비스",difficulty:2,examFee:14500,passRate:35,nextExamDate:"수시 시행",studyPeriod:"2~4개월",description:"서양 요리 기본 조리 능력 검증. 레스토랑, 호텔 취업에 유리"},
            {name:"조리기능사(중식)",category:"서비스",difficulty:2,examFee:14500,passRate:32,nextExamDate:"수시 시행",studyPeriod:"2~4개월",description:"중국 요리 기본 조리 능력 검증. 중식당 취업 필수"},
            {name:"조리기능사(일식)",category:"서비스",difficulty:2,examFee:14500,passRate:30,nextExamDate:"수시 시행",studyPeriod:"2~4개월",description:"일본 요리 기본 조리 능력 검증. 초밥집, 일식당 취업에 유리"},
            {name:"제빵기능사",category:"서비스",difficulty:2,examFee:14500,passRate:40,nextExamDate:"수시 시행",studyPeriod:"2~3개월",description:"빵, 과자류 제조 기본 능력 검증. 베이커리 취업 필수 자격증"},
            {name:"바리스타 자격증 2급",category:"서비스",difficulty:1,examFee:50000,passRate:70,nextExamDate:"매월 시행",studyPeriod:"1~2개월",description:"커피 추출, 라떼아트 등 바리스타 기본 역량 검증. 카페 취업에 유리"},
            {name:"미용사(일반)",category:"서비스",difficulty:2,examFee:14500,passRate:42,nextExamDate:"수시 시행",studyPeriod:"3~6개월 (교육이수)",description:"헤어 커트, 펌, 염색 등 기본 미용 기술 자격증"},
            {name:"미용사(피부)",category:"서비스",difficulty:2,examFee:14500,passRate:38,nextExamDate:"수시 시행",studyPeriod:"3~6개월 (교육이수)",description:"피부 관리 전문 기술 자격증. 피부과, 에스테틱 취업 가능"},
            {name:"미용사(네일)",category:"서비스",difficulty:1,examFee:14500,passRate:55,nextExamDate:"수시 시행",studyPeriod:"2~4개월",description:"네일아트, 네일케어 기본 기술 자격증"},
            {name:"운전면허 1종보통",category:"기타",difficulty:2,examFee:7500,passRate:65,nextExamDate:"상시 접수",studyPeriod:"2~4주",description:"승용차, 승합차, 화물차 운전 면허. 가장 기본적인 운전 자격"},
            {name:"운전면허 2종보통",category:"기타",difficulty:1,examFee:7500,passRate:75,nextExamDate:"상시 접수",studyPeriod:"2~3주",description:"승용차 운전 면허. 자동변속기 한정 가능, 가장 쉬운 면허"},
            {name:"지게차운전기능사",category:"기타",difficulty:1,examFee:14500,passRate:60,nextExamDate:"수시 시행",studyPeriod:"1~2주",description:"지게차 운전 자격증. 물류, 공장 취업에 유리한 실무 자격증"},
            {name:"굴삭기운전기능사",category:"기타",difficulty:1,examFee:14500,passRate:55,nextExamDate:"수시 시행",studyPeriod:"1~2주",description:"굴삭기 운전 자격증. 건설현장 취업 필수 자격증"},
            {name:"위험물산업기사",category:"기타",difficulty:3,examFee:19400,passRate:25,nextExamDate:"2026-05-09",studyPeriod:"3~6개월",description:"위험물 저장, 취급, 운반 등 안전관리 전문 자격증"},
            {name:"산업안전기사",category:"기타",difficulty:3,examFee:19400,passRate:20,nextExamDate:"2026-05-09",studyPeriod:"4~8개월",description:"산업현장의 안전관리 업무 수행을 위한 전문 자격증"},
            {name:"한식조리산업기사",category:"서비스",difficulty:3,examFee:19400,passRate:25,nextExamDate:"2026-05-09",studyPeriod:"3~5개월",description:"한식 조리 중급 기술 자격증. 조리기능사보다 높은 수준"}
        ];

        var inputEl   = document.getElementById('tg-cert-input');
        var gridEl    = document.getElementById('tg-cert-grid');
        var countEl   = document.getElementById('tg-cert-count');
        var catBtns   = app.querySelectorAll('.tg-cert-cat');
        var diffBtns  = app.querySelectorAll('.tg-cert-diff-btn');

        var currentCat  = 'all';
        var currentDiff = 0;

        function escHtml(s){
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s||''));
            return d.innerHTML;
        }

        function renderStars(n){
            var h='';
            for(var i=1;i<=5;i++){
                h+='<span class="'+(i<=n?'':'tg-cert-star-empty')+'">&#9733;</span>';
            }
            return h;
        }

        function passRateClass(rate){
            if(rate===0) return '';
            if(rate>=40) return 'tg-cert-pass-high';
            if(rate>=20) return 'tg-cert-pass-mid';
            return 'tg-cert-pass-low';
        }

        function formatFee(fee){
            return fee.toLocaleString()+'원';
        }

        function render(){
            var query = inputEl.value.trim().toLowerCase();
            var filtered = certs.filter(function(c){
                if(currentCat!=='all' && c.category!==currentCat) return false;
                if(currentDiff>0 && c.difficulty!==currentDiff) return false;
                if(query && c.name.toLowerCase().indexOf(query)===-1 && c.category.toLowerCase().indexOf(query)===-1 && c.description.toLowerCase().indexOf(query)===-1) return false;
                return true;
            });

            countEl.textContent='총 '+filtered.length+'개의 자격증';

            if(filtered.length===0){
                gridEl.innerHTML='<div class="tg-cert-empty">검색 결과가 없습니다.</div>';
                return;
            }

            var html='';
            filtered.forEach(function(c){
                html+='<div class="tg-cert-card">'
                    +'<div class="tg-cert-card-top">'
                    +'<div class="tg-cert-name">'+escHtml(c.name)+'</div>'
                    +'<span class="tg-cert-cat-badge">'+escHtml(c.category)+'</span>'
                    +'</div>'
                    +'<div class="tg-cert-stars">'+renderStars(c.difficulty)+' <small style="color:#999;font-size:12px">난이도</small></div>'
                    +'<div class="tg-cert-desc">'+escHtml(c.description)+'</div>'
                    +'<div class="tg-cert-info-grid">'
                    +'<div class="tg-cert-info-item"><div class="tg-cert-info-label">합격률</div><div class="tg-cert-info-value '+passRateClass(c.passRate)+'">'+(c.passRate>0?c.passRate+'%':'점수제')+'</div></div>'
                    +'<div class="tg-cert-info-item"><div class="tg-cert-info-label">수험료</div><div class="tg-cert-info-value">'+formatFee(c.examFee)+'</div></div>'
                    +'</div>'
                    +'<div class="tg-cert-next-exam">&#128197; 다음 시험: '+escHtml(c.nextExamDate)+'</div>'
                    +'<div class="tg-cert-study-period">&#128214; 추천 학습 기간: '+escHtml(c.studyPeriod)+'</div>'
                    +'</div>';
            });

            gridEl.innerHTML=html;
        }

        // Events
        inputEl.addEventListener('input', render);

        catBtns.forEach(function(btn){
            btn.addEventListener('click',function(){
                catBtns.forEach(function(b){b.classList.remove('active');});
                this.classList.add('active');
                currentCat=this.dataset.cat;
                render();
            });
        });

        diffBtns.forEach(function(btn){
            btn.addEventListener('click',function(){
                diffBtns.forEach(function(b){b.classList.remove('active');});
                this.classList.add('active');
                currentDiff=parseInt(this.dataset.diff);
                render();
            });
        });

        // Initial render
        render();
    })();
    </script>
    <?php
}
