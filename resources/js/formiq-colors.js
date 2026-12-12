const HEX = /^#([0-9a-f]{6})([0-9a-f]{2})?$/i;
const RGB = /^rgba?\(\s*(\d{1,3})(?:\s*,\s*|\s+)(\d{1,3})(?:\s*,\s*|\s+)(\d{1,3})(?:\s*(?:\/|,)\s*(\d{1,3}(?:\.\d{1,4})?|\.\d{1,4})(%)?)?\s*\)$/i;
const HSL = /^hsl\(\s*(\d{1,3}(?:\.\d{1,4})?)(?:deg)?(?:\s*,\s*|\s+)(\d{1,3}(?:\.\d{1,4})?)%(?:\s*,\s*|\s+)(\d{1,3}(?:\.\d{1,4})?)%(?:\s*(?:\/|,)\s*(\d{1,3}(?:\.\d{1,4})?|\.\d{1,4})(%)?)?\s*\)$/i;
const OKLCH = /^oklch\(\s*(\d{1,3}(?:\.\d{1,3})?%?)(?:\s+|\s*,\s*)(0(?:\.\d{1,4})?|\.\d{1,4})(?:\s+|\s*,\s*)(\d{1,3}(?:\.\d{1,2})?)(?:deg)?(?:\s*\/\s*(\d{1,3}(?:\.\d{1,4})?|\.\d{1,4})(%)?)?\s*\)$/i;

const clamp = (value, minimum, maximum) => Math.min(maximum, Math.max(minimum, value));

const rgbToHex = ([red, green, blue], alpha = 255) => `#${[red, green, blue]
    .map((channel) => Math.round(clamp(channel, 0, 255)).toString(16).padStart(2, '0'))
    .join('')}${Math.round(clamp(alpha, 0, 255)) === 255 ? '' : Math.round(clamp(alpha, 0, 255)).toString(16).padStart(2, '0')}`;

const hexToRgb = (value) => {
    const match = typeof value === 'string' ? value.match(HEX) : null;
    if (!match) return null;

    return [...match[1].match(/.{2}/g).map((channel) => Number.parseInt(channel, 16)), match[2] ? Number.parseInt(match[2], 16) : 255];
};

const alphaToByte = (value, percent) => {
    if (value === undefined) return 255;
    const alpha = Number(value);
    if (!Number.isFinite(alpha)) return null;
    if (percent === '%') return alpha >= 0 && alpha <= 100 ? Math.round((alpha / 100) * 255) : null;
    return alpha >= 0 && alpha <= 1 ? Math.round(alpha * 255) : null;
};

const hslToRgb = (hue, saturation, lightness) => {
    const h = (hue % 360) / 60;
    const s = saturation / 100;
    const l = lightness / 100;
    const chroma = (1 - Math.abs((2 * l) - 1)) * s;
    const secondary = chroma * (1 - Math.abs((h % 2) - 1));
    const offset = l - (chroma / 2);
    let channels;

    if (h < 1) channels = [chroma, secondary, 0];
    else if (h < 2) channels = [secondary, chroma, 0];
    else if (h < 3) channels = [0, chroma, secondary];
    else if (h < 4) channels = [0, secondary, chroma];
    else if (h < 5) channels = [secondary, 0, chroma];
    else channels = [chroma, 0, secondary];

    return channels.map((channel) => (channel + offset) * 255);
};

const rgbToHsl = ([red, green, blue]) => {
    const channels = [red, green, blue].map((channel) => channel / 255);
    const minimum = Math.min(...channels);
    const maximum = Math.max(...channels);
    const delta = maximum - minimum;
    const lightness = (maximum + minimum) / 2;
    let hue = 0;
    let saturation = 0;

    if (delta !== 0) {
        saturation = delta / (1 - Math.abs((2 * lightness) - 1));
        if (maximum === channels[0]) hue = 60 * (((channels[1] - channels[2]) / delta) % 6);
        else if (maximum === channels[1]) hue = 60 * (((channels[2] - channels[0]) / delta) + 2);
        else hue = 60 * (((channels[0] - channels[1]) / delta) + 4);
    }

    return [((hue + 360) % 360), saturation * 100, lightness * 100];
};

const srgbToLinear = (value) => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
const linearToSrgb = (value) => value <= 0.0031308 ? 12.92 * value : (1.055 * (value ** (1 / 2.4))) - 0.055;

const oklchToLinearRgb = (lightness, chroma, hue) => {
    const radians = hue * Math.PI / 180;
    const a = chroma * Math.cos(radians);
    const b = chroma * Math.sin(radians);
    const lRoot = lightness + (0.3963377774 * a) + (0.2158037573 * b);
    const mRoot = lightness - (0.1055613458 * a) - (0.0638541728 * b);
    const sRoot = lightness - (0.0894841775 * a) - (1.2914855480 * b);
    const l = lRoot ** 3;
    const m = mRoot ** 3;
    const s = sRoot ** 3;

    return [
        (4.0767416621 * l) - (3.3077115913 * m) + (0.2309699292 * s),
        (-1.2684380046 * l) + (2.6097574011 * m) - (0.3413193965 * s),
        (-0.0041960863 * l) - (0.7034186147 * m) + (1.7076147010 * s),
    ];
};

const oklchToRgb = (lightness, chroma, hue) => {
    let linear = oklchToLinearRgb(lightness, chroma, hue);

    if (linear.some((channel) => channel < 0 || channel > 1)) {
        let low = 0;
        let high = chroma;
        for (let iteration = 0; iteration < 18; iteration += 1) {
            const middle = (low + high) / 2;
            const candidate = oklchToLinearRgb(lightness, middle, hue);
            if (candidate.every((channel) => channel >= 0 && channel <= 1)) {
                low = middle;
                linear = candidate;
            } else {
                high = middle;
            }
        }
    }

    return linear.map((channel) => Math.round(clamp(linearToSrgb(clamp(channel, 0, 1)), 0, 1) * 255));
};

const rgbToOklch = ([red, green, blue]) => {
    const [r, g, b] = [red, green, blue].map((channel) => srgbToLinear(channel / 255));
    const lRoot = Math.cbrt((0.4122214708 * r) + (0.5363325363 * g) + (0.0514459929 * b));
    const mRoot = Math.cbrt((0.2119034982 * r) + (0.6806995451 * g) + (0.1073969566 * b));
    const sRoot = Math.cbrt((0.0883024619 * r) + (0.2817188376 * g) + (0.6299787005 * b));
    const lightness = (0.2104542553 * lRoot) + (0.7936177850 * mRoot) - (0.0040720468 * sRoot);
    const a = (1.9779984951 * lRoot) - (2.4285922050 * mRoot) + (0.4505937099 * sRoot);
    const bAxis = (0.0259040371 * lRoot) + (0.7827717662 * mRoot) - (0.8086757660 * sRoot);
    const chroma = Math.hypot(a, bAxis);
    const hue = chroma < 0.00001 ? 0 : (Math.atan2(bAxis, a) * 180 / Math.PI + 360) % 360;

    return [lightness, chroma, hue];
};

export const parseColorToHex = (value, format) => {
    if (typeof value !== 'string') return null;
    const input = value.trim();
    if (format === 'hex') return HEX.test(input) ? input.toLowerCase() : null;

    if (format === 'rgb') {
        const match = input.match(RGB);
        if (!match) return null;
        const channels = match.slice(1, 4).map(Number);
        const alpha = alphaToByte(match[4], match[5]);
        return channels.every((channel) => channel >= 0 && channel <= 255) && alpha !== null ? rgbToHex(channels, alpha) : null;
    }

    if (format === 'hsl') {
        const match = input.match(HSL);
        if (!match) return null;
        const [hue, saturation, lightness] = match.slice(1, 4).map(Number);
        const alpha = alphaToByte(match[4], match[5]);
        return hue <= 360 && saturation <= 100 && lightness <= 100 && alpha !== null
            ? rgbToHex(hslToRgb(hue, saturation, lightness), alpha)
            : null;
    }

    if (format === 'oklch') {
        const match = input.match(OKLCH);
        if (!match) return null;
        const lightness = match[1].endsWith('%') ? Number.parseFloat(match[1]) / 100 : Number.parseFloat(match[1]);
        const chroma = Number(match[2]);
        const hue = Number(match[3]);
        const alpha = alphaToByte(match[4], match[5]);
        if (lightness < 0 || lightness > 1 || chroma < 0 || chroma > 0.5 || hue > 360 || alpha === null) return null;

        return rgbToHex(oklchToRgb(lightness, chroma, hue), alpha);
    }

    return null;
};

export const formatColor = (hex, format) => {
    const rgba = hexToRgb(hex);
    if (!rgba) return '';
    const rgb = rgba.slice(0, 3);
    const alpha = rgba[3] / 255;
    if (format === 'hex') return hex.toLowerCase();
    const alphaSuffix = alpha < 1 ? ` / ${alpha.toFixed(4)}` : '';
    if (format === 'rgb') return `rgb(${rgb.join(' ')}${alphaSuffix})`;

    if (format === 'hsl') {
        const [hue, saturation, lightness] = rgbToHsl(rgb);
        return `hsl(${hue.toFixed(4)} ${saturation.toFixed(4)}% ${lightness.toFixed(4)}%${alphaSuffix})`;
    }

    if (format === 'oklch') {
        const [lightness, chroma, hue] = rgbToOklch(rgb);
        return `oklch(${(lightness * 100).toFixed(2)}% ${chroma.toFixed(4)} ${hue.toFixed(2)}${alphaSuffix})`;
    }

    return '';
};

export const generateColorScale = (hex) => {
    const rgba = hexToRgb(hex);
    if (!rgba) return [];

    const [, baseChroma, hue] = rgbToOklch(rgba.slice(0, 3));
    const shades = [
        ['50', 0.97], ['100', 0.92], ['200', 0.85], ['300', 0.77], ['400', 0.67],
        ['500', 0.56], ['600', 0.46], ['700', 0.36], ['800', 0.27], ['900', 0.18], ['950', 0.11],
    ];

    return shades.map(([step, lightness]) => ({
        step,
        hex: rgbToHex(oklchToRgb(lightness, baseChroma, hue), rgba[3]),
    }));
};
