import assert from 'node:assert/strict';
import test from 'node:test';

function makeTokenInput(key, value, type = 'color') {
    const listeners = new Map();
    const output = { textContent: '' };
    const wrapper = { querySelector: (selector) => selector === '[data-ds-token-value-output]' ? output : null };

    return {
        dataset: { dsToken: key, dsTokenType: type },
        value,
        addEventListener(event, callback) { listeners.set(event, callback); },
        closest: (selector) => selector === '.ds-token-field' ? wrapper : null,
        dispatchEvent(event) { listeners.get(event.type)?.({ target: this, currentTarget: this }); },
        trigger(event) { return listeners.get(event)?.({ target: this, currentTarget: this }); },
        output,
    };
}

function makeRatioSelect(ratios) {
    const listeners = new Map();
    const options = ratios.map((value) => ({ value: String(value), disabled: false }));
    return {
        value: '',
        options,
        addEventListener(event, callback) { listeners.set(event, callback); },
        querySelectorAll(selector) { return selector === 'option' ? options : []; },
        trigger(event) { return listeners.get(event)?.({ target: this, currentTarget: this }); },
    };
}

test('active Studio editor applies only validated color tokens to the local preview', async () => {
    const token = makeTokenInput('color_primary', '#2f574b');
    const previewVariables = new Map();
    const preview = {
        style: { setProperty: (name, value) => previewVariables.set(name, value) },
        querySelector: () => null,
    };
    const form = {
        dataset: {},
        querySelector: (selector) => selector === '[data-ds-preview]' ? preview : null,
        querySelectorAll(selector) {
            if (selector === '[data-ds-token]' || selector === '[data-ds-token-type="color"]') return [token];
            return [];
        },
        matches: () => false,
    };

    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll(selector) {
            if (selector === '[data-ds-editor]') return [form];
            return [];
        },
    };

    await import('../../resources/js/formiq-design-systems.js?design-system-editor-test');

    token.value = '#ff3344';
    token.trigger('input');
    assert.equal(previewVariables.get('--ds-color-primary'), '#ff3344');
    assert.equal(token.output.textContent, '#FF3344');

    token.value = 'url(javascript:alert(1))';
    token.trigger('input');
    assert.equal(previewVariables.get('--ds-color-primary'), '#ff3344');
    assert.equal(token.output.textContent, '#FF3344');
});

test('modular scale presets update the saved heading token and preview hierarchy', async () => {
    const body = makeTokenInput('type_body_size', '16px', 'font_size');
    const heading = makeTokenInput('type_heading_size', '32px', 'font_size');
    const ratios = [1.067, 1.125, 1.2, 1.25, 1.333, 1.414, 1.5];
    const ratioSelect = makeRatioSelect(ratios);
    const samples = [3, 2, 1, 0, -1].map((step) => ({ dataset: { dsTypeScaleStep: String(step) }, style: {} }));
    const form = {
        dataset: {},
        querySelector(selector) {
            if (selector === '[data-ds-type-scale-ratio]') return ratioSelect;
            return null;
        },
        querySelectorAll(selector) {
            if (selector === '[data-ds-token]') return [body, heading];
            if (selector === '[data-ds-type-scale-step]') return samples;
            return [];
        },
        matches: () => false,
    };
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelector: () => null,
        querySelectorAll(selector) { return selector === '[data-ds-editor]' ? [form] : []; },
    };

    await import('../../resources/js/formiq-design-systems.js?typography-scale-test');
    assert.equal(ratioSelect.value, '1.414');

    ratioSelect.value = '1.25';
    ratioSelect.trigger('change');

    assert.equal(heading.value, '25px');
    assert.equal(ratioSelect.value, '1.25');
    assert.equal(samples.find(({ dataset }) => dataset.dsTypeScaleStep === '2').style.fontSize, '25px');
    assert.equal(samples.find(({ dataset }) => dataset.dsTypeScaleStep === '3').style.fontSize, '31.25px');
});

test('responsive typography tokens are validated into the mobile preview variables', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?responsive-typography-test');
    const lab = globalThis.designSystemLab({
        type_body_size: '16px',
        type_body_size_mobile: '14px',
        type_heading_size: '32px',
        type_heading_size_mobile: '24px',
        type_body_weight: '500',
        type_heading_weight: '550',
        type_scale_mode: 'fluid',
        type_caption_size: '128.01px',
    }, {}, 'FORMIQ', '', 'mobile', 'default');

    assert.equal(lab.tokenStyles['--ds-type-body-size-mobile'], '14px');
    assert.equal(lab.tokenStyles['--ds-type-heading-size-mobile'], '24px');
    assert.equal(lab.tokenStyles['--ds-type-body-weight'], '500');
    assert.equal(Object.hasOwn(lab.tokenStyles, '--ds-type-heading-weight'), false);
    assert.equal(Object.hasOwn(lab.tokenStyles, '--ds-type-caption-size'), false);
    assert.equal(lab.tokenStyles['--ds-type-body-size-fluid'], 'clamp(14px, calc(12.571px + 0.446cqw), 16px)');
    assert.equal(lab.tokenStyles['--ds-type-heading-size-fluid'], 'clamp(24px, calc(18.286px + 1.786cqw), 32px)');

    lab.tokens.type_scale_mode = 'stepped';
    assert.equal(Object.hasOwn(lab.tokenStyles, '--ds-type-body-size-fluid'), false);
});

test('font preview resolves legacy stacks to the bundled variable family names', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?font-catalog-preview-test');
    const lab = globalThis.designSystemLab({
        type_font_family: 'Noto Sans, sans-serif',
        type_heading_font_family: 'Noto Sans Arabic, sans-serif',
    }, {}, 'FORMIQ', '', 'desktop', 'default');

    assert.equal(lab.tokenStyles['--ds-type-font-family'], '"Noto Sans Variable", "Noto Sans Arabic Variable", sans-serif');
    assert.equal(lab.tokenStyles['--ds-type-heading-font-family'], '"Noto Sans Arabic Variable", "Noto Sans Variable", sans-serif');
    lab.tokens.type_font_family = 'url(https://example.invalid/font)';
    assert.equal(Object.hasOwn(lab.tokenStyles, '--ds-type-font-family'), false);
});

test('component token overrides follow the saved mobile breakpoint at custom preview widths', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?component-mobile-override-test');
    const lab = globalThis.designSystemLab({}, {
        button: {
            configuration: { background_token: 'color_primary' },
            mobile_configuration: { background_token: 'color_secondary' },
        },
    }, 'FORMIQ', '', 'desktop', 'default', {}, {}, 640);

    assert.equal(lab.previewWidth, 1280);
    assert.equal(lab.canvasStyles.width, '1280px');
    assert.equal(lab.componentToken('button', 'background_token'), 'color_primary');
    lab.setPreviewWidth('641');
    assert.equal(lab.viewport, 'tablet');
    assert.equal(lab.componentToken('button', 'background_token'), 'color_primary');
    lab.setPreviewWidth('640');
    assert.equal(lab.componentToken('button', 'background_token'), 'color_secondary');
    assert.equal(lab.canvasStyles.width, '640px');
    lab.setPreviewWidth('1440');
    assert.equal(lab.componentToken('button', 'background_token'), 'color_primary');
    lab.setPreviewWidth('1');
    assert.equal(lab.previewWidth, 320);
    lab.setPreviewWidth('640px');
    assert.equal(lab.previewWidth, 320);
    lab.components.button.mobile_configuration.background_token = 'color_primary);color:red';
    assert.equal(lab.componentToken('button', 'background_token'), 'color_primary');
});

test('button text contrast follows the selected desktop and mobile component tokens', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?component-contrast-test');
    const lab = globalThis.designSystemLab({
        color_foreground: '#FFFFFF',
        color_background: '#000000',
        color_on_primary: '#FFFFFF',
        color_primary: '#777777',
        color_on_secondary: '#FFFFFF',
        color_secondary: '#000000',
    }, {
        button: {
            configuration: { foreground_token: 'color_foreground', background_token: 'color_secondary' },
            mobile_configuration: { foreground_token: 'color_on_secondary', background_token: 'color_primary' },
        },
    }, 'FORMIQ', '', 'desktop', 'default', {}, {}, 640);

    assert.equal(lab.componentTextContrast('button'), 21);
    lab.setPreviewWidth('640');
    assert.equal(lab.componentTextContrast('button'), 4.48);
    assert.equal(lab.componentTextContrast('card'), null);
});

test('component exports provide safe CSS, Tailwind v4, and component token JSON', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?component-export-test');
    const lab = globalThis.designSystemLab({
        color_primary: '#123456',
        color_on_primary: '#FFFFFF',
        color_secondary: '#234567',
        color_on_secondary: '#FFFFFF',
        color_border: '#667788',
        color_surface: '#FFFFFF',
        color_foreground: '#111111',
        radius_control: '12px',
        radius_card: '20px',
        shadow_card: '0 8px 24px rgba(25, 36, 30, 0.12)',
        motion_fast: '120ms',
        motion_standard: '220ms',
        motion_easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
    }, {
        button: {
            configuration: { background_token: 'color_primary', foreground_token: 'color_on_primary', radius_token: 'radius_control', variant: 'secondary' },
            mobile_configuration: { background_token: 'color_secondary' },
            motion_configuration: { effect: 'lift', duration_token: 'motion_fast' },
        },
        input: {
            configuration: { border_token: 'color_border', focus_token: 'color_primary', radius_token: 'radius_control', variant: 'password' },
            mobile_configuration: { focus_token: 'color_secondary' },
            motion_configuration: { effect: 'press', duration_token: 'motion_fast' },
        },
        card: {
            configuration: { background_token: 'color_surface', border_token: 'color_border', radius_token: 'radius_card', shadow_token: 'shadow_card', variant: 'outlined' },
            mobile_configuration: {},
            motion_configuration: { effect: 'none', duration_token: 'motion_standard' },
        },
    }, 'FORMIQ', '', 'desktop', 'default', {}, {}, 640);

    const css = lab.componentExportText('button', 'css');
    const tailwind = lab.componentExportText('button', 'tailwind');
    const json = JSON.parse(lab.componentExportText('button', 'json'));

    assert.match(css, /\.formiq-button \{/);
    assert.match(css, /background-color: var\(--ds-color-primary\);/);
    assert.match(css, /@media \(max-width: 640px\)/);
    assert.match(css, /background-color: var\(--ds-color-secondary\);/);
    assert.match(css, /transition: transform var\(--ds-motion-fast\) var\(--ds-motion-easing, ease\)/);
    assert.match(css, /\.formiq-button:hover:not\(:disabled\)/);
    assert.match(css, /\.formiq-button\[data-variant="secondary"\] \{/);
    assert.match(css, /data-variant="secondary"/);
    assert.match(css, /prefers-reduced-motion: reduce/);
    assert.match(tailwind, /@layer components/);
    assert.match(tailwind, /background-color: var\(--color-primary\);/);
    assert.match(tailwind, /background-color: var\(--color-secondary\);/);
    assert.match(tailwind, /transform: translateY\(-1px\);/);
    assert.match(tailwind, /var\(--ease-standard, ease\)/);
    assert.equal(json.component_key, 'button');
    assert.equal(json.mobile_breakpoint_px, 640);
    assert.equal(json.configuration.background_token, 'color_primary');
    assert.equal(json.configuration.variant, 'secondary');
    assert.equal(json.mobile_configuration.background_token, 'color_secondary');
    assert.equal(json.motion_configuration.effect, 'lift');
    assert.equal(json.tokens.color_primary, '#123456');
    assert.equal(json.tokens.color_on_primary, '#FFFFFF');
    assert.equal(json.tokens.radius_control, '12px');
    assert.equal(json.tokens.color_secondary, '#234567');
    assert.equal(json.tokens.motion_fast, '120ms');
    assert.equal(json.tokens.motion_easing, 'cubic-bezier(0.2, 0.8, 0.2, 1)');

    const inputJson = JSON.parse(lab.componentExportText('input', 'json'));
    assert.equal(inputJson.configuration.focus_token, 'color_primary');
    assert.equal(inputJson.configuration.variant, 'password');
    assert.equal(inputJson.mobile_configuration.focus_token, 'color_secondary');
    assert.match(lab.componentExportText('input', 'css'), /type="password"/);
    assert.match(lab.componentExportText('input', 'css'), /\.formiq-input:focus-visible \{/);
    assert.match(lab.componentExportText('input', 'css'), /\.formiq-input:active \{\n  transform: scale\(0\.98\);/);
    assert.match(lab.componentExportText('card', 'tailwind'), /box-shadow: var\(--shadow-card\);/);
    assert.match(lab.componentExportText('card', 'tailwind'), /\.formiq-card\[data-variant="outlined"\] \{/);
    assert.doesNotMatch(lab.componentExportText('card', 'css'), /transform: translateY\(-1px\)/);

    lab.mobileBreakpoint = '700';
    assert.match(lab.componentExportText('button', 'css'), /@media \(max-width: 700px\)/);

    lab.components.button.configuration.background_token = 'color_primary);color:red';
    assert.equal(lab.componentExportText('button', 'css'), '');
    lab.components.button.configuration.background_token = 'color_primary';
    lab.components.button.motion_configuration.effect = 'url(javascript:alert(1))';
    assert.equal(lab.componentExportText('button', 'css'), '');
    assert.equal(lab.componentExportText('button', 'react'), '');
    assert.equal(lab.componentExportText('unknown', 'json'), '');
});

test('Studio viewport presets map to bounded representative widths', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?preview-width-presets-test');
    const lab = globalThis.designSystemLab({}, {}, 'FORMIQ', '', 'desktop', 'default');

    lab.setPreviewPreset('mobile');
    assert.equal(lab.previewWidth, 375);
    assert.equal(lab.viewport, 'mobile');
    lab.setPreviewPreset('tablet');
    assert.equal(lab.previewWidth, 768);
    lab.setPreviewPreset('unknown');
    assert.equal(lab.previewWidth, 768);
});

test('component interaction state preview targets one registered component at a time', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?component-state-target-test');
    const lab = globalThis.designSystemLab({}, {}, 'FORMIQ', '', 'desktop', 'default');

    lab.selectStatePreviewComponent('input');
    lab.setComponentPreviewState('error');
    assert.equal(lab.previewStateFor('input'), 'error');
    assert.equal(lab.previewStateFor('button'), 'default');
    assert.equal(lab.previewStateFor('card'), 'default');

    lab.selectStatePreviewComponent('card');
    assert.equal(lab.componentState, 'default');
    lab.setComponentPreviewState('success');
    assert.equal(lab.previewStateFor('card'), 'success');
    assert.equal(lab.previewStateFor('input'), 'error');
    lab.setComponentPreviewState('untrusted');
    assert.equal(lab.componentState, 'success');

    lab.selectStatePreviewComponent('unknown');
    assert.equal(lab.componentStateTarget, 'card');
    assert.equal(lab.previewStateFor('unknown'), 'default');
    assert.equal(lab.previewStateFor('input'), 'error');
});

test('a local recommendation preview changes the canvas without changing saved token state', async () => {
    globalThis.document = {
        documentElement: { lang: 'en' },
        querySelectorAll: () => [],
    };

    await import('../../resources/js/formiq-design-systems.js?recommendation-preview-test');
    const lab = globalThis.designSystemLab({
        color_foreground: '#777777',
        color_background: '#888888',
    }, {}, 'FORMIQ', '', 'desktop', 'default', { color_foreground: '#000000' });

    assert.equal(lab.tokens.color_foreground, '#777777');
    assert.equal(lab.tokenStyles['--ds-color-foreground'], '#000000');
    assert.equal(lab.contrastPasses('color_foreground', 'color_background'), true);

    lab.recommendationPreview = {};
    assert.equal(lab.tokenStyles['--ds-color-foreground'], '#777777');
    assert.equal(lab.contrastPasses('color_foreground', 'color_background'), false);
});
