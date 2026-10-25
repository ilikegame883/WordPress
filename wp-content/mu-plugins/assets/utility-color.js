(function () {
    'use strict';
    var CSS_COLORS = {
        'Black': '#000000', 'White': '#FFFFFF', 'Red': '#FF0000', 'Lime': '#00FF00',
        'Blue': '#0000FF', 'Yellow': '#FFFF00', 'Cyan': '#00FFFF', 'Magenta': '#FF00FF',
        'Silver': '#C0C0C0', 'Gray': '#808080', 'Maroon': '#800000', 'Olive': '#808000',
        'Green': '#008000', 'Purple': '#800080', 'Teal': '#008080', 'Navy': '#000080',
        'Orange': '#FFA500', 'Pink': '#FFC0CB', 'Coral': '#FF7F50', 'Salmon': '#FA8072',
        'Tomato': '#FF6347', 'Gold': '#FFD700', 'Khaki': '#F0E68C', 'Violet': '#EE82EE',
        'Indigo': '#4B0082', 'Turquoise': '#40E0D0', 'SkyBlue': '#87CEEB', 'SteelBlue': '#4682B4',
        'SlateGray': '#708090', 'DarkRed': '#8B0000', 'DarkGreen': '#006400', 'DarkBlue': '#00008B',
        'DarkCyan': '#008B8B', 'DarkMagenta': '#8B008B', 'DarkOrange': '#FF8C00',
        'Crimson': '#DC143C', 'RoyalBlue': '#4169E1', 'MediumSeaGreen': '#3CB371',
        'Chocolate': '#D2691E', 'Peru': '#CD853F', 'Tan': '#D2B48C', 'Plum': '#DDA0DD',
        'Orchid': '#DA70D6', 'LightCoral': '#F08080', 'LightGreen': '#90EE90',
        'LightBlue': '#ADD8E6', 'LightGray': '#D3D3D3', 'DarkGray': '#A9A9A9',
        'MistyRose': '#FFE4E1', 'LavenderBlush': '#FFF0F5', 'Lavender': '#E6E6FA',
        'AliceBlue': '#F0F8FF', 'Honeydew': '#F0FFF0', 'Ivory': '#FFFFF0',
        'Snow': '#FFFAFA', 'Beige': '#F5F5DC', 'Wheat': '#F5DEB3', 'Linen': '#FAF0E6',
        'OrangeRed': '#FF4500', 'SpringGreen': '#00FF7F', 'Aquamarine': '#7FFFD4',
        'DeepSkyBlue': '#00BFFF', 'DodgerBlue': '#1E90FF', 'HotPink': '#FF69B4',
        'DeepPink': '#FF1493', 'MediumPurple': '#9370DB', 'BlueViolet': '#8A2BE2',
        'DarkViolet': '#9400D3', 'SlateBlue': '#6A5ACD', 'Chartreuse': '#7FFF00',
        'LawnGreen': '#7CFC00', 'GreenYellow': '#ADFF2F', 'YellowGreen': '#9ACD32',
        'ForestGreen': '#228B22', 'SeaGreen': '#2E8B57', 'DarkOliveGreen': '#556B2F',
        'Sienna': '#A0522D', 'Brown': '#A52A2A', 'DarkGoldenrod': '#B8860B',
        'Goldenrod': '#DAA520', 'SandyBrown': '#F4A460', 'RosyBrown': '#BC8F8F',
        'FireBrick': '#B22222', 'MediumVioletRed': '#C71585', 'PaleVioletRed': '#DB7093'
    };
    document.addEventListener('DOMContentLoaded', function () {
        var tool = document.getElementById('nalkkul-color-tool'); if (!tool) return;
        var core = NalkkulValues, fields = {hex:document.getElementById('tg-cc-hex'),rgb:document.getElementById('tg-cc-rgb'),hsl:document.getElementById('tg-cc-hsl')};
        var picker = document.getElementById('tg-cc-picker'), preview = document.getElementById('tg-cc-preview'), status = document.getElementById('tg-cc-status'), palette = [], storageError = '', valid = true;
        var copyButtons = tool.querySelectorAll('.btn-copy[data-copy]');
        function nearest(r,g,b) {
            var best = '', distance = Infinity;
            Object.entries(CSS_COLORS).forEach(function (entry) { var s = entry[1], d = Math.pow(r-parseInt(s.slice(1,3),16),2)+Math.pow(g-parseInt(s.slice(3,5),16),2)+Math.pow(b-parseInt(s.slice(5,7),16),2); if(d<distance){distance=d;best=entry[0];} });
            return best + (distance ? ' (고정 후보 중 RGB 거리 근사)' : ' (고정 후보 일치)');
        }
        async function copy(text) {
            try { if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error('Clipboard unavailable'); await navigator.clipboard.writeText(text); status.textContent = '복사했습니다.' + storageError; }
            catch (e) { status.textContent = '복사하지 못했습니다. 값을 직접 선택해 복사해 주세요.' + storageError; }
        }
        function renderPalette() {
            var wrap = document.getElementById('tg-cc-palette'); wrap.replaceChildren();
            palette.forEach(function (hex) { var b=document.createElement('button'); b.type='button'; b.className='palette-color'; b.style.background=hex; b.title=hex; b.setAttribute('aria-label',hex+' 불러오기'); b.addEventListener('click',function(){update(hex,true);}); wrap.appendChild(b); });
        }
        try {
            var raw=localStorage.getItem('tg_cc_palette'); palette=raw===null?[]:JSON.parse(raw);
            if (!Array.isArray(palette) || palette.length>20 || !palette.every(function(x){return typeof x==='string' && /^#[0-9a-f]{6}$/i.test(x);})) throw new Error('Invalid palette');
        } catch (e) { palette=[]; storageError=' 이전 색상 기록을 읽지 못해 저장을 중단했습니다. 원본을 덮어쓰거나 삭제하지 않았습니다.'; }
        function save(hex) {
            if (storageError) return;
            var next=[hex].concat(palette.filter(function(x){return x.toUpperCase()!==hex;})).slice(0,20);
            try { localStorage.setItem('tg_cc_palette',JSON.stringify(next)); palette=next; renderPalette(); }
            catch(e) { storageError=' 색상 기록 저장에 실패했습니다. 이전 기록은 삭제하지 않았습니다.'; }
        }
        function swatches(id,hexes) {
            var wrap=document.getElementById('tg-cc-'+id);wrap.replaceChildren();
            hexes.forEach(function(hex){var b=document.createElement('button');b.type='button';b.className='color-swatch';b.style.background=hex;b.title=hex;b.setAttribute('aria-label',hex+' 복사');b.addEventListener('click',function(){copy(hex);});wrap.appendChild(b);});
        }
        function update(hex,remember) {
            valid=true; copyButtons.forEach(function(b){b.disabled=false;});
            var r=parseInt(hex.slice(1,3),16),g=parseInt(hex.slice(3,5),16),b=parseInt(hex.slice(5,7),16),hsl=core.rgbToHsl(r,g,b);
            picker.value=hex.toLowerCase();fields.hex.value=hex;fields.rgb.value='rgb('+r+', '+g+', '+b+')';fields.hsl.value='hsl('+hsl.h+', '+hsl.s+'%, '+hsl.l+'%)';
            Object.values(fields).forEach(function(x){x.setAttribute('aria-invalid','false');});
            preview.style.background=hex;preview.style.color=(.299*r+.587*g+.114*b)/255>.5?'#000':'#fff';preview.textContent=hex;
            document.getElementById('tg-cc-name').textContent=nearest(r,g,b);
            var at=function(h){var rgb=core.hslToRgb(h%360,hsl.s,hsl.l);return core.hex(rgb.r,rgb.g,rgb.b);};
            swatches('complementary',[at(hsl.h+180),hex]);swatches('analogous',[at(hsl.h+330),hex,at(hsl.h+30)]);swatches('triadic',[hex,at(hsl.h+120),at(hsl.h+240)]);
            if(remember)save(hex);status.textContent='변환했습니다. HSL은 소수 둘째 자리, RGB는 정수로 반올림합니다.'+storageError;
        }
        function invalid(type,message) {
            valid=false;Object.entries(fields).forEach(function(entry){entry[1].setAttribute('aria-invalid',entry[0]===type?'true':'false');if(entry[0]!==type)entry[1].value='';});
            copyButtons.forEach(function(b){b.disabled=true;});preview.style.background='transparent';preview.textContent='변환 결과 없음';document.getElementById('tg-cc-name').textContent='';
            ['complementary','analogous','triadic'].forEach(function(id){document.getElementById('tg-cc-'+id).replaceChildren();});status.textContent=message+storageError;
        }
        Object.entries(fields).forEach(function(entry){entry[1].addEventListener('input',function(){try{update(core.color(this.value,entry[0]),true);}catch(e){invalid(entry[0],e.message);}});});
        picker.addEventListener('input',function(){update(core.color(this.value,'hex'),true);});
        copyButtons.forEach(function(button){button.addEventListener('click',function(){if(valid)copy(document.getElementById(this.dataset.copy).value);});});
        update('#00D2FF',false);renderPalette();
    });
})();
