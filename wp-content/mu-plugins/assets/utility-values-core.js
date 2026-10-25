(function (root, factory) {
    'use strict';
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.NalkkulValues = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';
    function number(value) {
        var s = String(value).trim();
        if (!/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?$/i.test(s)) throw new Error('숫자 전체를 확인해 주세요.');
        var n = Number(s); if (!Number.isFinite(n)) throw new Error('유한한 숫자를 입력해 주세요.');
        if (n === 0 && /[1-9]/.test(s.split(/[eE]/)[0])) throw new Error('너무 작은 값은 계산할 수 없습니다.');
        return n;
    }
    function hex(r, g, b) { return '#' + [r, g, b].map(function (x) { return x.toString(16).padStart(2, '0'); }).join('').toUpperCase(); }
    function rgbToHsl(r, g, b) {
        r /= 255; g /= 255; b /= 255;
        var max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min, h = 0, l = (max + min) / 2;
        var s = d === 0 ? 0 : d / (1 - Math.abs(2 * l - 1));
        if (d !== 0) {
            if (max === r) h = ((g - b) / d) % 6;
            else if (max === g) h = (b - r) / d + 2;
            else h = (r - g) / d + 4;
            h = ((h * 60) + 360) % 360;
        }
        return {h: Math.round(h * 100) / 100, s: Math.round(s * 10000) / 100, l: Math.round(l * 10000) / 100};
    }
    function hslToRgb(h, s, l) {
        h = (h % 360) / 60; s /= 100; l /= 100;
        var c = (1 - Math.abs(2 * l - 1)) * s, x = c * (1 - Math.abs(h % 2 - 1)), m = l - c / 2;
        var a = h < 1 ? [c, x, 0] : h < 2 ? [x, c, 0] : h < 3 ? [0, c, x] : h < 4 ? [0, x, c] : h < 5 ? [x, 0, c] : [c, 0, x];
        var channel = function (value) { return Math.max(0, Math.min(255, Math.round(value * 255))); };
        return {r: channel(a[0] + m), g: channel(a[1] + m), b: channel(a[2] + m)};
    }
    function color(value, type) {
        var s = String(value).trim(), m, a;
        if (type === 'hex' && /^#?[\da-f]{6}$/i.test(s)) return '#' + s.replace(/^#/, '').toUpperCase();
        if (type === 'rgb') {
            if (/^rgb\(.*\)$/i.test(s)) s = s.slice(4, -1).trim();
            m = /^(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})$/.exec(s);
            if (m && m.slice(1).every(function (x) { return Number(x) <= 255; })) return hex(Number(m[1]), Number(m[2]), Number(m[3]));
        }
        if (type === 'hsl') {
            if (/^hsl\(.*\)$/i.test(s)) s = s.slice(4, -1).trim();
            m = /^(\d+(?:\.\d+)?)\s*,\s*(\d+(?:\.\d+)?)%?\s*,\s*(\d+(?:\.\d+)?)%?$/.exec(s);
            if (m && Number(m[1]) <= 360 && Number(m[2]) <= 100 && Number(m[3]) <= 100) {
                a = hslToRgb(Number(m[1]), Number(m[2]), Number(m[3])); return hex(a.r, a.g, a.b);
            }
        }
        throw new Error('HEX는 6자리, RGB는 정수0~255, HSL은 H0~360·S/L0~100의 쉼표 형식으로 입력하세요. 알파·CSS4공백 형식은 지원하지 않습니다.');
    }
    function count(text) {
        var chars = Array.from(text).length;
        return {chars: chars, charsNS: Array.from(text.replace(/\s/g, '')).length,
            bytes: typeof TextEncoder === 'function' ? new TextEncoder().encode(text).length : null,
            words: text.trim() ? text.trim().split(/\s+/).length : 0,
            sentences: text.trim() ? (text.match(/[.!?。！？]+/g) || []).length || 1 : 0,
            paragraphs: text.trim() ? text.trim().split(/\n\s*\n/).length : 0,
            ms200: Math.ceil(chars / 200), ms400: Math.ceil(chars / 400)};
    }
    var units = {
        length: {mm:['밀리미터(mm)',.001],cm:['센티미터(cm)',.01],m:['미터(m)',1],km:['킬로미터(km)',1000],inch:['인치(in)',.0254],feet:['피트(ft)',.3048],yard:['야드(yd)',.9144],mile:['국제마일(mi)',1609.344]},
        weight: {mg:['밀리그램(mg)',.001],g:['그램(g)',1],kg:['킬로그램(kg)',1000],ton:['미터톤(t)',1000000],oz:['상용온스(oz)',28.349523125],lb:['상용파운드(lb)',453.59237]},
        temperature: {C:['섭씨(°C)',1],F:['화씨(°F)',1],K:['켈빈(K)',1]},
        area: {sqm:['제곱미터(㎡)',1],pyeong:['평(근사)',3.305785],acre:['국제에이커',4046.8564224],ha:['헥타르(ha)',10000],sqkm:['제곱킬로미터(㎢)',1000000]},
        volume: {ml:['밀리리터(mL)',1],L:['리터(L)',1000],gallon:['미국 액량갤런',3785.411784],cup:['미국 관습컵',236.5882365],tbsp:['미국 큰술',14.78676478125],tsp:['미국 작은술',4.92892159375]},
        speed: {ms:['m/s',1],kmh:['km/h',1/3.6],mph:['mph',.44704],knot:['국제노트',1852/3600]},
        data: {B:['바이트(B)',1],KiB:['키비바이트(KiB)',1024],MiB:['메비바이트(MiB)',1048576],GiB:['기비바이트(GiB)',1073741824],TiB:['테비바이트(TiB)',1099511627776]}
    };
    function convert(value, from, to, category) {
        var n = number(value), u = units[category];
        if (!u || !Object.hasOwn(u, from) || !Object.hasOwn(u, to)) throw new Error('단위 선택을 확인해 주세요.');
        var result;
        if (category === 'temperature') {
            if ((from === 'K' && n < 0) || (from === 'C' && n < -273.15) || (from === 'F' && n < -459.67)) throw new Error('절대영도보다 낮은 온도는 지원하지 않습니다.');
            var c = from === 'C' ? n : from === 'F' ? (n - 32) * 5 / 9 : n - 273.15;
            if (c < -273.15 - 1e-10) throw new Error('절대영도보다 낮은 온도는 지원하지 않습니다.');
            result = to === 'C' ? c : to === 'F' ? c * 9 / 5 + 32 : c + 273.15;
            if (Math.abs(result) < 1e-12) result = 0;
        } else result = n * (u[from][1] / u[to][1]);
        if (!Number.isFinite(result) || (n !== 0 && category !== 'temperature' && result === 0)) throw new Error('수치 범위를 벗어났습니다. 더 작은 규모의 값을 사용해 주세요.');
        return result;
    }
    function format(n) {
        if (n === 0) return '0';
        return Number(n.toPrecision(10)).toString();
    }
    return {number:number,color:color,hex:hex,rgbToHsl:rgbToHsl,hslToRgb:hslToRgb,count:count,units:units,convert:convert,format:format};
});
