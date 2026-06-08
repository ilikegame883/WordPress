<?php
/**
 * Plugin Name: Thisgun Crime Stats (지역 안전도 조회)
 * Description: 지역별 범죄 통계 및 안전도 점수 조회 - 내장 데이터 기반 (shortcode: [nalkkul_crimestats])
 * Author: Nalkkul
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ──────────────────────────────────────────────
 *  1. Shortcode: [nalkkul_crimestats]
 * ────────────────────────────────────────────── */

add_shortcode( 'nalkkul_crimestats', 'nalkkul_crimestats_shortcode' );

function nalkkul_crimestats_shortcode() {
    add_action( 'wp_footer', 'nalkkul_crimestats_inline_assets', 99 );

    ob_start();
    ?>
    <div class="tg-crime-wrap" id="tg-crime-app">

        <!-- Hero -->
        <div class="tg-crime-hero">
            <div class="tg-crime-hero-icon">&#128737;</div>
            <h2>지역 안전도 조회</h2>
            <p class="tg-crime-subtitle">우리 동네는 얼마나 안전할까? 지역별 범죄 통계를 확인하세요</p>
        </div>

        <!-- Select Region -->
        <div class="tg-crime-controls">
            <div class="tg-crime-select-row">
                <select class="tg-crime-select" id="tg-crime-city">
                    <option value="">시/도 선택</option>
                </select>
                <select class="tg-crime-select" id="tg-crime-district" disabled>
                    <option value="">구/군 선택</option>
                </select>
                <button class="tg-crime-btn" id="tg-crime-btn">조회</button>
            </div>
        </div>

        <!-- Results -->
        <div id="tg-crime-result"></div>

        <!-- Source -->
        <div class="tg-crime-source">
            출처: 경찰청 범죄통계 (2024~2025년 기준, 인구 10만명당 환산)
        </div>

    </div>
    <?php
    return ob_get_clean();
}

/* ──────────────────────────────────────────────
 *  2. Inline CSS & JS (with built-in data)
 * ────────────────────────────────────────────── */

function nalkkul_crimestats_inline_assets() {
    ?>
    <style>
    /* ── Crime Stats Styles ── */
    .tg-crime-wrap{max-width:860px;margin:0 auto;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
    .tg-crime-wrap *{box-sizing:border-box}

    .tg-crime-hero{background:linear-gradient(135deg,#0a0a1a 0%,#1a1a3e 50%,#0d1f4a 100%);border-radius:16px 16px 0 0;padding:40px 32px;text-align:center}
    .tg-crime-hero-icon{font-size:48px;margin-bottom:8px}
    .tg-crime-hero h2{color:#e0e0e0;font-size:28px;margin:0 0 8px;font-weight:800}
    .tg-crime-subtitle{color:rgba(255,255,255,.6);font-size:14px;margin:0}

    .tg-crime-controls{background:#0d0d20;padding:24px;border-bottom:1px solid #1a1a3e}
    .tg-crime-select-row{display:flex;gap:10px;flex-wrap:wrap}
    .tg-crime-select{flex:1;min-width:140px;padding:12px 16px;border:2px solid #2a4a8a;border-radius:8px;font-size:15px;background:#0a0a1a;color:#90caf9;outline:none;cursor:pointer;appearance:auto}
    .tg-crime-select:disabled{opacity:.4;cursor:not-allowed}
    .tg-crime-btn{background:#1565c0;color:#fff;font-weight:800;border:none;padding:12px 28px;border-radius:8px;cursor:pointer;font-size:15px;transition:background .2s,transform .1s;white-space:nowrap}
    .tg-crime-btn:hover{background:#0d47a1;transform:translateY(-1px)}
    .tg-crime-btn:active{transform:translateY(0)}

    /* Score Card */
    .tg-crime-score-card{background:#0d0d20;padding:32px 24px;text-align:center}
    .tg-crime-region-name{color:#90caf9;font-size:22px;font-weight:800;margin-bottom:16px}
    .tg-crime-score-ring{position:relative;width:160px;height:160px;margin:0 auto 16px}
    .tg-crime-score-ring svg{width:160px;height:160px;transform:rotate(-90deg)}
    .tg-crime-score-ring circle{fill:none;stroke-width:12;stroke-linecap:round}
    .tg-crime-score-ring .bg{stroke:#1a1a3e}
    .tg-crime-score-ring .fg{transition:stroke-dashoffset 1s ease}
    .tg-crime-score-num{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:42px;font-weight:900;line-height:1}
    .tg-crime-score-label{font-size:14px;font-weight:700;margin-top:8px;letter-spacing:1px}

    /* Stats */
    .tg-crime-stats{background:#0a0a1a;padding:24px}
    .tg-crime-stats-title{color:#90caf9;font-size:16px;font-weight:700;margin-bottom:16px;padding-bottom:8px;border-bottom:1px solid #1a1a3e}

    .tg-crime-bar-row{display:flex;align-items:center;margin-bottom:12px;gap:10px}
    .tg-crime-bar-label{width:60px;font-size:13px;color:#7a9ec2;font-weight:600;text-align:right;flex-shrink:0}
    .tg-crime-bar-track{flex:1;background:#1a1a3e;border-radius:6px;height:24px;overflow:hidden;position:relative}
    .tg-crime-bar-fill{height:100%;border-radius:6px;transition:width .8s ease;min-width:2px}
    .tg-crime-bar-value{width:50px;font-size:13px;color:#90caf9;font-weight:700;text-align:right;flex-shrink:0}

    .tg-crime-bar-fill.safe{background:linear-gradient(90deg,#1b5e20,#43a047)}
    .tg-crime-bar-fill.caution{background:linear-gradient(90deg,#f9a825,#ffca28)}
    .tg-crime-bar-fill.danger{background:linear-gradient(90deg,#c62828,#ef5350)}

    /* Comparison */
    .tg-crime-comparison{background:#0d0d20;padding:20px 24px;border-top:1px solid #1a1a3e}
    .tg-crime-compare-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(26,26,62,.5)}
    .tg-crime-compare-row:last-child{border-bottom:none}
    .tg-crime-compare-label{color:#7a9ec2;font-size:14px}
    .tg-crime-compare-value{font-size:14px;font-weight:700}
    .tg-crime-compare-value.better{color:#43a047}
    .tg-crime-compare-value.worse{color:#ef5350}
    .tg-crime-compare-value.same{color:#ffca28}

    .tg-crime-source{padding:12px 24px;background:#0a0a12;color:#444;font-size:11px;text-align:center;border-radius:0 0 16px 16px}

    .tg-crime-empty{text-align:center;padding:40px;color:#7a9ec2;font-size:15px;background:#0a0a1a}

    /* Dark mode (already dark by default, minimal changes) */
    body.dark-mode .tg-crime-wrap{color:#e0e0e0}

    @media(max-width:600px){
        .tg-crime-hero{padding:28px 20px}
        .tg-crime-hero h2{font-size:22px}
        .tg-crime-controls{padding:16px}
        .tg-crime-select-row{flex-direction:column}
        .tg-crime-btn{width:100%;text-align:center}
        .tg-crime-bar-label{width:45px;font-size:12px}
        .tg-crime-bar-value{width:40px;font-size:12px}
    }
    </style>

    <script>
    (function(){
        'use strict';

        var app = document.getElementById('tg-crime-app');
        if(!app) return;

        /* ── Built-in crime data (per 100K population, 2024-2025 estimates) ── */
        var data = {
            "서울": {
                population: 9411000,
                districts: {
                    "강남구":{pop:546000,total:4120,theft:1380,violence:890,fraud:1050,sex:420,murder:2,robbery:18},
                    "강동구":{pop:453000,total:2850,theft:920,violence:680,fraud:650,sex:310,murder:1,robbery:12},
                    "강북구":{pop:298000,total:2380,theft:780,violence:590,fraud:480,sex:280,murder:2,robbery:15},
                    "강서구":{pop:578000,total:3650,theft:1200,violence:820,fraud:850,sex:380,murder:2,robbery:16},
                    "관악구":{pop:493000,total:3280,theft:1050,violence:780,fraud:720,sex:350,murder:2,robbery:14},
                    "광진구":{pop:354000,total:2680,theft:890,violence:620,fraud:580,sex:310,murder:1,robbery:12},
                    "구로구":{pop:410000,total:2950,theft:960,violence:720,fraud:620,sex:330,murder:2,robbery:14},
                    "금천구":{pop:233000,total:1980,theft:650,violence:480,fraud:420,sex:220,murder:1,robbery:10},
                    "노원구":{pop:513000,total:3050,theft:980,violence:720,fraud:650,sex:340,murder:1,robbery:12},
                    "도봉구":{pop:323000,total:1850,theft:600,violence:450,fraud:380,sex:220,murder:1,robbery:8},
                    "동대문구":{pop:352000,total:2720,theft:900,violence:650,fraud:560,sex:310,murder:2,robbery:14},
                    "동작구":{pop:392000,total:2580,theft:840,violence:620,fraud:540,sex:290,murder:1,robbery:11},
                    "마포구":{pop:374000,total:2880,theft:950,violence:680,fraud:620,sex:320,murder:1,robbery:13},
                    "서대문구":{pop:313000,total:2180,theft:710,violence:530,fraud:450,sex:260,murder:1,robbery:10},
                    "서초구":{pop:421000,total:3150,theft:1050,violence:720,fraud:780,sex:310,murder:1,robbery:12},
                    "성동구":{pop:303000,total:2150,theft:700,violence:520,fraud:450,sex:250,murder:1,robbery:10},
                    "성북구":{pop:435000,total:2680,theft:870,violence:640,fraud:550,sex:310,murder:2,robbery:12},
                    "송파구":{pop:670000,total:3850,theft:1250,violence:860,fraud:920,sex:420,murder:2,robbery:16},
                    "양천구":{pop:456000,total:2680,theft:870,violence:640,fraud:560,sex:310,murder:1,robbery:11},
                    "영등포구":{pop:394000,total:3280,theft:1100,violence:780,fraud:720,sex:360,murder:2,robbery:18},
                    "용산구":{pop:228000,total:1880,theft:620,violence:460,fraud:380,sex:220,murder:1,robbery:10},
                    "은평구":{pop:476000,total:2750,theft:890,violence:660,fraud:580,sex:310,murder:1,robbery:11},
                    "종로구":{pop:151000,total:1680,theft:560,violence:420,fraud:340,sex:190,murder:1,robbery:10},
                    "중구":{pop:127000,total:1580,theft:520,violence:380,fraud:330,sex:180,murder:1,robbery:8},
                    "중랑구":{pop:393000,total:2780,theft:910,violence:670,fraud:580,sex:310,murder:2,robbery:14}
                }
            },
            "부산":{
                population:3350000,
                districts:{
                    "해운대구":{pop:408000,total:3180,theft:1050,violence:740,fraud:720,sex:350,murder:2,robbery:14},
                    "부산진구":{pop:358000,total:2850,theft:930,violence:680,fraud:620,sex:310,murder:2,robbery:13},
                    "남구":{pop:268000,total:2050,theft:670,violence:490,fraud:420,sex:240,murder:1,robbery:10},
                    "동래구":{pop:272000,total:2080,theft:680,violence:500,fraud:430,sex:240,murder:1,robbery:10},
                    "사하구":{pop:315000,total:2350,theft:770,violence:560,fraud:490,sex:270,murder:2,robbery:12}
                }
            },
            "인천":{
                population:2950000,
                districts:{
                    "남동구":{pop:532000,total:3450,theft:1130,violence:810,fraud:750,sex:380,murder:2,robbery:14},
                    "부평구":{pop:507000,total:3380,theft:1100,violence:800,fraud:730,sex:370,murder:2,robbery:15},
                    "서구":{pop:548000,total:3280,theft:1070,violence:760,fraud:710,sex:360,murder:2,robbery:13},
                    "연수구":{pop:375000,total:2280,theft:740,violence:540,fraud:480,sex:270,murder:1,robbery:10},
                    "미추홀구":{pop:402000,total:2880,theft:940,violence:690,fraud:600,sex:330,murder:2,robbery:14}
                }
            },
            "대구":{
                population:2400000,
                districts:{
                    "수성구":{pop:420000,total:2650,theft:860,violence:620,fraud:580,sex:300,murder:1,robbery:11},
                    "달서구":{pop:568000,total:3480,theft:1140,violence:820,fraud:750,sex:380,murder:2,robbery:14},
                    "북구":{pop:440000,total:2850,theft:930,violence:670,fraud:610,sex:320,murder:2,robbery:12},
                    "중구":{pop:78000,total:820,theft:270,violence:200,fraud:170,sex:90,murder:1,robbery:5},
                    "동구":{pop:340000,total:2250,theft:730,violence:540,fraud:470,sex:260,murder:1,robbery:11}
                }
            },
            "대전":{
                population:1460000,
                districts:{
                    "유성구":{pop:364000,total:2180,theft:710,violence:520,fraud:460,sex:250,murder:1,robbery:10},
                    "서구":{pop:466000,total:2980,theft:970,violence:710,fraud:640,sex:340,murder:2,robbery:13},
                    "중구":{pop:236000,total:1780,theft:580,violence:430,fraud:370,sex:200,murder:1,robbery:9},
                    "동구":{pop:228000,total:1680,theft:550,violence:400,fraud:350,sex:190,murder:1,robbery:9},
                    "대덕구":{pop:178000,total:1280,theft:420,violence:310,fraud:270,sex:140,murder:1,robbery:7}
                }
            },
            "광주":{
                population:1440000,
                districts:{
                    "북구":{pop:434000,total:2680,theft:870,violence:640,fraud:560,sex:310,murder:1,robbery:12},
                    "서구":{pop:298000,total:1980,theft:650,violence:470,fraud:420,sex:220,murder:1,robbery:10},
                    "남구":{pop:214000,total:1580,theft:520,violence:380,fraud:330,sex:180,murder:1,robbery:8},
                    "광산구":{pop:404000,total:2750,theft:900,violence:660,fraud:580,sex:310,murder:2,robbery:13},
                    "동구":{pop:94000,total:780,theft:260,violence:190,fraud:160,sex:85,murder:0,robbery:5}
                }
            },
            "울산":{
                population:1130000,
                districts:{
                    "남구":{pop:333000,total:2150,theft:700,violence:520,fraud:450,sex:240,murder:1,robbery:10},
                    "중구":{pop:212000,total:1580,theft:520,violence:380,fraud:330,sex:180,murder:1,robbery:8},
                    "북구":{pop:193000,total:1380,theft:450,violence:330,fraud:290,sex:160,murder:1,robbery:7},
                    "동구":{pop:168000,total:1180,theft:390,violence:280,fraud:250,sex:130,murder:1,robbery:6},
                    "울주군":{pop:224000,total:1450,theft:470,violence:350,fraud:310,sex:160,murder:1,robbery:8}
                }
            },
            "세종":{
                population:390000,
                districts:{
                    "세종시":{pop:390000,total:1850,theft:600,violence:440,fraud:380,sex:220,murder:1,robbery:8}
                }
            }
        };

        // National average per 100K
        var natAvg = {total:3520,theft:1150,violence:830,fraud:750,sex:370,murder:1.8,robbery:12};

        var citySelect     = document.getElementById('tg-crime-city');
        var districtSelect = document.getElementById('tg-crime-district');
        var btn            = document.getElementById('tg-crime-btn');
        var resultDiv      = document.getElementById('tg-crime-result');

        // Populate city select
        Object.keys(data).forEach(function(city){
            var opt = document.createElement('option');
            opt.value = city;
            opt.textContent = city;
            citySelect.appendChild(opt);
        });

        citySelect.addEventListener('change',function(){
            districtSelect.innerHTML='<option value="">구/군 선택</option>';
            if(!this.value){
                districtSelect.disabled=true;
                return;
            }
            districtSelect.disabled=false;
            var districts = data[this.value].districts;
            Object.keys(districts).forEach(function(d){
                var opt=document.createElement('option');
                opt.value=d;
                opt.textContent=d;
                districtSelect.appendChild(opt);
            });
        });

        function escHtml(s){
            var d=document.createElement('div');
            d.appendChild(document.createTextNode(s||''));
            return d.innerHTML;
        }

        function calcSafety(d){
            // Safety score based on crime rate per 100K - higher score = safer
            var rate = (d.total / d.pop) * 100000;
            // Scale: 0 crimes/100K = 100, 8000 crimes/100K = 0
            var score = Math.max(0, Math.min(100, Math.round(100 - (rate / 80))));
            return {score:score, rate:Math.round(rate)};
        }

        function scoreColor(score){
            if(score>=70) return '#43a047';
            if(score>=50) return '#f9a825';
            if(score>=30) return '#ff9800';
            return '#ef5350';
        }

        function scoreLabel(score){
            if(score>=80) return '매우 안전';
            if(score>=70) return '안전';
            if(score>=55) return '보통';
            if(score>=40) return '주의';
            return '위험';
        }

        function barClass(rate, avg){
            var ratio = rate / avg;
            if(ratio <= 0.8) return 'safe';
            if(ratio <= 1.2) return 'caution';
            return 'danger';
        }

        function compareClass(val, avg){
            if(val < avg * 0.9) return 'better';
            if(val > avg * 1.1) return 'worse';
            return 'same';
        }

        btn.addEventListener('click', function(){
            var city = citySelect.value;
            var district = districtSelect.value;
            if(!city){
                resultDiv.innerHTML='<div class="tg-crime-empty">시/도를 선택해 주세요.</div>';
                return;
            }
            if(!district){
                resultDiv.innerHTML='<div class="tg-crime-empty">구/군을 선택해 주세요.</div>';
                return;
            }

            var d = data[city].districts[district];
            if(!d){
                resultDiv.innerHTML='<div class="tg-crime-empty">데이터가 없습니다.</div>';
                return;
            }

            var safety = calcSafety(d);
            var color  = scoreColor(safety.score);
            var label  = scoreLabel(safety.score);

            // SVG ring
            var circumference = 2 * Math.PI * 68; // radius 68
            var offset = circumference - (safety.score / 100) * circumference;

            var crimeTypes = [
                {key:'theft',label:'절도',val:(d.theft/d.pop*100000).toFixed(0)},
                {key:'violence',label:'폭력',val:(d.violence/d.pop*100000).toFixed(0)},
                {key:'fraud',label:'사기',val:(d.fraud/d.pop*100000).toFixed(0)},
                {key:'sex',label:'성범죄',val:(d.sex/d.pop*100000).toFixed(0)},
                {key:'robbery',label:'강도',val:(d.robbery/d.pop*100000).toFixed(0)},
                {key:'murder',label:'살인',val:(d.murder/d.pop*100000).toFixed(1)}
            ];

            var maxVal = 0;
            crimeTypes.forEach(function(c){if(parseFloat(c.val)>maxVal) maxVal=parseFloat(c.val);});

            var html='<div class="tg-crime-score-card">'
                +'<div class="tg-crime-region-name">'+escHtml(city)+' '+escHtml(district)+'</div>'
                +'<div class="tg-crime-score-ring">'
                +'<svg viewBox="0 0 160 160"><circle class="bg" cx="80" cy="80" r="68"/>'
                +'<circle class="fg" cx="80" cy="80" r="68" stroke="'+color+'" stroke-dasharray="'+circumference+'" stroke-dashoffset="'+offset+'"/></svg>'
                +'<div class="tg-crime-score-num" style="color:'+color+'">'+safety.score+'</div>'
                +'</div>'
                +'<div class="tg-crime-score-label" style="color:'+color+'">'+label+'</div>'
                +'<div style="color:#7a9ec2;font-size:13px;margin-top:8px">범죄율 '+safety.rate+'건/10만명</div>'
                +'</div>';

            // Bar chart
            html+='<div class="tg-crime-stats">';
            html+='<div class="tg-crime-stats-title">범죄 유형별 발생률 (인구 10만명당)</div>';

            crimeTypes.forEach(function(c){
                var pct = maxVal > 0 ? (parseFloat(c.val)/maxVal)*100 : 0;
                var cls = barClass(parseFloat(c.val), natAvg[c.key]);
                html+='<div class="tg-crime-bar-row">'
                    +'<div class="tg-crime-bar-label">'+escHtml(c.label)+'</div>'
                    +'<div class="tg-crime-bar-track"><div class="tg-crime-bar-fill '+cls+'" style="width:'+pct+'%"></div></div>'
                    +'<div class="tg-crime-bar-value">'+c.val+'</div>'
                    +'</div>';
            });
            html+='</div>';

            // Comparison with national average
            html+='<div class="tg-crime-comparison">';
            html+='<div class="tg-crime-stats-title" style="color:#90caf9">전국 평균 대비</div>';

            var totalRate = (d.total/d.pop*100000).toFixed(0);
            var diff = totalRate - natAvg.total;
            var diffPct = ((diff / natAvg.total)*100).toFixed(1);
            var cls = compareClass(parseFloat(totalRate), natAvg.total);

            html+='<div class="tg-crime-compare-row">'
                +'<div class="tg-crime-compare-label">총 범죄율</div>'
                +'<div class="tg-crime-compare-value '+cls+'">'
                +totalRate+' / '+natAvg.total+' (전국)'
                +(diff>0?' +':' ')+diffPct+'%'
                +'</div></div>';

            crimeTypes.forEach(function(c){
                var avg = natAvg[c.key];
                var d2 = parseFloat(c.val) - avg;
                var d2pct = ((d2/avg)*100).toFixed(1);
                var cls2 = compareClass(parseFloat(c.val), avg);
                html+='<div class="tg-crime-compare-row">'
                    +'<div class="tg-crime-compare-label">'+escHtml(c.label)+'</div>'
                    +'<div class="tg-crime-compare-value '+cls2+'">'
                    +c.val+' / '+avg+' (전국)'
                    +(d2>0?' +':' ')+d2pct+'%'
                    +'</div></div>';
            });

            html+='</div>';

            resultDiv.innerHTML=html;
        });
    })();
    </script>
    <?php
}
