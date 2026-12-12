import assert from 'node:assert/strict';
import test from 'node:test';

import { formatColor, generateColorScale, parseColorToHex } from '../../resources/js/formiq-colors.js';

test('color input accepts HEX, RGB, HSL, and OKLCH then stores canonical HEX', () => {
    assert.equal(parseColorToHex('#ff0000', 'hex'), '#ff0000');
    assert.equal(parseColorToHex('rgb(255, 0, 0)', 'rgb'), '#ff0000');
    assert.equal(parseColorToHex('hsl(0 100% 50%)', 'hsl'), '#ff0000');
    assert.equal(parseColorToHex('oklch(62.8% 0.2577 29.23)', 'oklch'), '#ff0000');
});

test('alpha values survive every color format and generated shade', () => {
    assert.equal(parseColorToHex('rgb(255 0 0 / 0.5)', 'rgb'), '#ff000080');
    assert.equal(parseColorToHex('hsl(0 100% 50% / 50%)', 'hsl'), '#ff000080');
    assert.equal(parseColorToHex('oklch(62.8% 0.2577 29.23 / 0.5)', 'oklch'), '#ff000080');
    assert.equal(parseColorToHex('rgba(255, 0, 0, 0.5)', 'rgb'), '#ff000080');
    assert.equal(parseColorToHex(formatColor('#3157c880', 'rgb'), 'rgb'), '#3157c880');
    assert.equal(parseColorToHex(formatColor('#3157c880', 'hsl'), 'hsl'), '#3157c880');
    assert.equal(parseColorToHex(formatColor('#3157c880', 'oklch'), 'oklch'), '#3157c880');
    assert.ok(generateColorScale('#3157c880').every(({ hex }) => hex.endsWith('80')));
});

test('color formatting round-trips a stored HEX token through supported formats', () => {
    const original = '#3157c8';

    for (const format of ['hex', 'rgb', 'hsl', 'oklch']) {
        const formatted = formatColor(original, format);
        assert.ok(formatted.length > 0, `Expected formatted ${format} color`);
        assert.equal(parseColorToHex(formatted, format), original, `${format} round trip`);
    }
});

test('invalid or out-of-range values never become stored token colors', () => {
    assert.equal(parseColorToHex('red', 'hex'), null);
    assert.equal(parseColorToHex('#fff', 'hex'), null);
    assert.equal(parseColorToHex('rgb(256 0 0)', 'rgb'), null);
    assert.equal(parseColorToHex('hsl(0 101% 50%)', 'hsl'), null);
    assert.equal(parseColorToHex('oklch(62.8% 0.8 29.23)', 'oklch'), null);
    assert.equal(parseColorToHex('rgb(0 0 0 / 50%)', 'rgb'), '#00000080');
    assert.equal(parseColorToHex('rgb(0 0 0 / 110%)', 'rgb'), null);
    assert.equal(parseColorToHex('hsl(0 100% 50% / 1.5)', 'hsl'), null);
});

test('shade generation returns the eleven supported steps as safe HEX colors', () => {
    const shades = generateColorScale('#3157c8');

    assert.deepEqual(shades.map(({ step }) => step), ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950']);
    assert.ok(shades.every(({ hex }) => /^#[0-9a-f]{6}$/.test(hex)));
    assert.equal(generateColorScale('invalid').length, 0);
});
