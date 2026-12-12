import { formatColor, generateColorScale, parseColorToHex } from './formiq-colors.js';

const componentStates = ['default', 'hover', 'active', 'focus', 'disabled', 'loading', 'error', 'success'];
const componentVariants = {
    button: ['primary', 'secondary', 'quiet', 'danger'],
    input: ['text', 'email', 'search', 'password'],
    card: ['plain', 'outlined', 'elevated'],
};
const fontFamilies = new Set([
    '"Noto Sans Variable", "Noto Sans Arabic Variable", sans-serif',
    '"Noto Sans Arabic Variable", "Noto Sans Variable", sans-serif',
    'Noto Sans, sans-serif',
    'Noto Sans Arabic, sans-serif',
    'system-ui, sans-serif',
    'serif',
    'monospace',
]);

const cssFontFamily = (value) => ({
    'Noto Sans, sans-serif': '"Noto Sans Variable", "Noto Sans Arabic Variable", sans-serif',
    'Noto Sans Arabic, sans-serif': '"Noto Sans Arabic Variable", "Noto Sans Variable", sans-serif',
}[value] ?? value);

const shadows = new Set([
    'none',
    '0 1px 2px rgba(0, 0, 0, 0.08)',
    '0 8px 24px rgba(25, 36, 30, 0.12)',
    '0 16px 40px rgba(0, 0, 0, 0.24)',
]);

const tokenIsSafe = (type, value) => {
    if (typeof value !== 'string') return false;
    if (type === 'color') return /^#[0-9a-f]{6}(?:[0-9a-f]{2})?$/i.test(value);
    if (type === 'font_family') return fontFamilies.has(value);
    if (type === 'font_weight') return ['300', '400', '500', '600', '700', '800', '900'].includes(value);
    if (type === 'scale_mode') return ['stepped', 'fluid'].includes(value);
    if (type === 'shadow') return shadows.has(value);
    if (type === 'angle') return /^(0|45|90|135|180|225|270|315)deg$/.test(value);
    if (type === 'line_height') return /^\d(?:\.\d{1,2})?$/.test(value) && Number(value) >= 1 && Number(value) <= 2.4;

    if (type === 'font_size' || type === 'length') {
        const match = value.match(/^(\d{1,4}(?:\.\d{1,2})?)(px|rem)$/);
        if (!match) return false;
        const pixels = Number(match[1]) * (match[2] === 'rem' ? 16 : 1);
        return type === 'font_size' ? pixels >= 8 && pixels <= 128 : pixels >= 0 && pixels <= 9999;
    }

    if (type === 'duration') return /^(?:0|[1-9][0-9]{0,3})ms$/.test(value) && Number.parseInt(value, 10) <= 1000;
    if (type === 'easing') return /^cubic-bezier\((?:0|1|0?\.\d{1,3}), (?:0|1|0?\.\d{1,3}), (?:0|1|0?\.\d{1,3}), (?:0|1|0?\.\d{1,3})\)$/.test(value);

    return false;
};

const cssName = (token) => `--ds-${token.replaceAll('_', '-')}`;

const readTokens = (form) => Object.fromEntries(
    [...form.querySelectorAll('[data-ds-token]')].map((input) => [input.dataset.dsToken, input.value]),
);

const hexChannels = (hex) => {
    const match = typeof hex === 'string' ? hex.match(/^#([0-9a-f]{6})([0-9a-f]{2})?$/i) : null;
    if (!match) return null;
    const rgb = match[1].match(/.{2}/g).map((channel) => Number.parseInt(channel, 16));
    const alpha = match[2] ? Number.parseInt(match[2], 16) / 255 : 1;
    return { rgb, alpha };
};

const composite = (foreground, background) => foreground.rgb.map((channel, index) =>
    Math.round((channel * foreground.alpha) + (background[index] * (1 - foreground.alpha))));

const luminance = (channels) => {
    const linear = channels.map((channel) => {
        const normalized = channel / 255;
        return normalized <= 0.04045 ? normalized / 12.92 : ((normalized + 0.055) / 1.055) ** 2.4;
    });
    return (0.2126 * linear[0]) + (0.7152 * linear[1]) + (0.0722 * linear[2]);
};

const contrast = (first, second) => {
    const foreground = hexChannels(first);
    const background = hexChannels(second);
    if (!foreground || !background) return null;
    const resolvedBackground = composite(background, [255, 255, 255]);
    const resolvedForeground = composite(foreground, resolvedBackground);
    const values = [luminance(resolvedForeground), luminance(resolvedBackground)].sort((a, b) => a - b);
    return Math.round(((values[1] + 0.05) / (values[0] + 0.05)) * 100) / 100;
};

const modularScaleRatios = [1.067, 1.125, 1.2, 1.25, 1.333, 1.414, 1.5];

const componentExportDefinitions = {
    button: {
        selector: '.formiq-button',
        transitionProperties: ['transform', 'background-color', 'color'],
        liftSelector: '.formiq-button:hover:not(:disabled)',
        pressSelector: '.formiq-button:active:not(:disabled)',
        defaultMotion: { effect: 'lift', duration_token: 'motion_fast' },
        baseStyles: [
            'display: inline-flex;',
            'align-items: center;',
            'justify-content: center;',
            'min-height: 2.75rem;',
            'padding: 0.625rem 1rem;',
            'border: 0;',
        ],
        fields: [
            { key: 'background_token', property: 'background-color', namespace: 'color' },
            { key: 'foreground_token', property: 'color', namespace: 'color' },
            { key: 'radius_token', property: 'border-radius', namespace: 'radius' },
        ],
        variantStyles: {
            secondary: ['background-color: var(--ds-color-secondary);', 'color: var(--ds-color-on-primary, #fff);'],
            quiet: ['border: 1px solid var(--ds-color-primary);', 'background-color: transparent;', 'color: var(--ds-color-primary);'],
            danger: ['background-color: #B42318;', 'color: #fff;'],
        },
        markup: '<button type="button" class="formiq-button" data-variant="primary">Save</button>',
    },
    input: {
        selector: '.formiq-input',
        transitionProperties: ['transform', 'border-color', 'outline-color'],
        liftSelector: '.formiq-input:focus-visible',
        pressSelector: '.formiq-input:active',
        defaultMotion: { effect: 'none', duration_token: 'motion_fast' },
        baseStyles: [
            'display: block;',
            'width: 100%;',
            'min-height: 2.75rem;',
            'padding: 0.625rem 0.75rem;',
            'border: 1px solid transparent;',
            'background-color: var(--ds-color-surface, transparent);',
            'color: var(--ds-color-foreground, inherit);',
            'font: inherit;',
        ],
        fields: [
            { key: 'border_token', property: 'border-color', namespace: 'color' },
            { key: 'radius_token', property: 'border-radius', namespace: 'radius' },
        ],
        focusField: { key: 'focus_token', namespace: 'color' },
        focusStyles: ['outline-width: 2px;', 'outline-style: solid;', 'outline-offset: 2px;'],
        markup: '<label><span>Input</span><input class="formiq-input" type="text"></label>',
    },
    card: {
        selector: '.formiq-card',
        transitionProperties: ['transform', 'box-shadow', 'border-color'],
        liftSelector: '.formiq-card:hover',
        pressSelector: '.formiq-card:active',
        defaultMotion: { effect: 'lift', duration_token: 'motion_standard' },
        baseStyles: [
            'padding: 1.25rem;',
            'border-width: 1px;',
            'border-style: solid;',
        ],
        fields: [
            { key: 'background_token', property: 'background-color', namespace: 'color' },
            { key: 'border_token', property: 'border-color', namespace: 'color' },
            { key: 'radius_token', property: 'border-radius', namespace: 'radius' },
            { key: 'shadow_token', property: 'box-shadow', namespace: 'shadow' },
        ],
        variantStyles: {
            plain: ['border-color: transparent;', 'box-shadow: none;'],
            outlined: ['border-width: 2px;', 'box-shadow: none;'],
        },
        markup: '<article class="formiq-card" data-variant="plain"><h2>Card title</h2><p>Supporting content.</p></article>',
    },
};

const componentExportToken = (tokenKey, namespace, tokens) => {
    const prefixes = { color: 'color_', radius: 'radius_', shadow: 'shadow_', motion: 'motion_', easing: 'motion_' };
    const expectedTypes = { color: 'color', radius: 'length', shadow: 'shadow', motion: 'duration', easing: 'easing' };
    const type = expectedTypes[namespace];

    if (typeof tokenKey !== 'string'
        || typeof type !== 'string'
        || !tokenKey.startsWith(prefixes[namespace])
        || !/^[a-z][a-z0-9_]{1,63}$/.test(tokenKey)
        || (namespace === 'motion' && !['motion_fast', 'motion_standard'].includes(tokenKey))
        || (namespace === 'easing' && tokenKey !== 'motion_easing')
        || tokenTypeForKey(tokenKey) !== type
        || !tokenIsSafe(type, tokens[tokenKey])) {
        return null;
    }

    return tokenKey;
};

const componentExportVariable = (tokenKey, namespace, format) => {
    if (format === 'css') return `var(${cssName(tokenKey)})`;

    const name = tokenKey.slice(namespace.length + 1).replaceAll('_', '-');

    return `var(--${namespace}-${name})`;
};

const fontSizePixels = (value) => {
    const match = typeof value === 'string' ? value.match(/^(\d{1,4}(?:\.\d{1,2})?)(px|rem)$/) : null;
    if (!match) return null;
    return Number(match[1]) * (match[2] === 'rem' ? 16 : 1);
};

const cssNumber = (value) => Number(value.toFixed(3)).toString();

const fluidFontSizeExpression = (mobileSize, desktopSize, containerUnit) => {
    const mobilePixels = fontSizePixels(mobileSize);
    const desktopPixels = fontSizePixels(desktopSize);
    if (mobilePixels === null || desktopPixels === null) return null;

    const slope = ((desktopPixels - mobilePixels) / (768 - 320)) * 100;
    const intercept = mobilePixels - (slope * 3.2);
    const minimum = Math.min(mobilePixels, desktopPixels);
    const maximum = Math.max(mobilePixels, desktopPixels);

    return `clamp(${cssNumber(minimum)}px, calc(${cssNumber(intercept)}px + ${cssNumber(slope)}${containerUnit}), ${cssNumber(maximum)}px)`;
};

const tokenInputFor = (form, key) => [...form.querySelectorAll('[data-ds-token]')]
    .find((input) => input.dataset.dsToken === key);

const updateTypographyScalePreview = (form) => {
    const bodyInput = tokenInputFor(form, 'type_body_size');
    const headingInput = tokenInputFor(form, 'type_heading_size');
    const base = fontSizePixels(bodyInput?.value);
    const heading = fontSizePixels(headingInput?.value);
    if (!base || !heading) return;

    const ratio = Math.sqrt(heading / base);
    const scaleControl = form.querySelector('[data-ds-type-scale-ratio]');
    if (scaleControl) {
        const availableRatios = modularScaleRatios.filter((candidate) => {
            const candidateHeading = base * (candidate ** 2);
            return candidateHeading >= 8 && candidateHeading <= 128;
        });
        scaleControl.disabled = availableRatios.length === 0;
        scaleControl.querySelectorAll('option').forEach((option) => {
            const candidate = Number(option.value);
            if (Number.isFinite(candidate)) option.disabled = !availableRatios.includes(candidate);
        });
        if (availableRatios.length > 0) {
            const nearest = availableRatios.reduce((best, candidate) =>
                Math.abs(candidate - ratio) < Math.abs(best - ratio) ? candidate : best,
            availableRatios[0]);
            scaleControl.value = String(nearest);
        }
    }

    form.querySelectorAll('[data-ds-type-scale-step]').forEach((sample) => {
        const step = Number(sample.dataset.dsTypeScaleStep);
        const pixels = Math.min(128, Math.max(8, base * (ratio ** step)));
        sample.style.fontSize = `${Math.round(pixels * 100) / 100}px`;
    });
};

const updateContrast = (form) => {
    const tokens = readTokens(form);

    form.querySelectorAll('[data-ds-contrast-card]').forEach((card) => {
        const value = contrast(tokens[card.dataset.firstToken], tokens[card.dataset.secondToken]);
        const output = card.querySelector('[data-ds-contrast-value]');
        const status = card.querySelector('[data-ds-contrast-status]');
        if (!output || !status || value === null) return;

        const passes = value >= 4.5;
        output.textContent = `${value.toFixed(2)} : 1`;
        status.textContent = passes ? 'Pass · WCAG AA text' : 'Below 4.5 : 1';
        status.classList.toggle('ui-badge--success', passes);
        status.classList.toggle('ui-badge--warning', !passes);
    });
};

document.querySelectorAll('[data-ds-editor]').forEach((form) => {
    const preview = form.querySelector('[data-ds-preview]') ?? document.querySelector('[data-ds-preview]');
    const colorWorkbench = form.querySelector('[data-ds-color-workbench]');

    if (colorWorkbench) {
        const tokenChoice = colorWorkbench.querySelector('[data-ds-color-token-choice]');
        const formatChoice = colorWorkbench.querySelector('[data-ds-color-format]');
        const colorValue = colorWorkbench.querySelector('[data-ds-color-value]');
        const colorStatus = colorWorkbench.querySelector('[data-ds-color-status]');
        const shadeButtons = [...colorWorkbench.querySelectorAll('[data-ds-shade-step]')];

        const message = (key, fallback) => {
            const locale = document.documentElement.lang || 'en';
            return globalThis.formiqTranslations?.[locale]?.[key]
                ?? globalThis.formiqTranslations?.en?.[key]
                ?? fallback;
        };

        const tokenFor = (key) => [...form.querySelectorAll('[data-ds-token]')]
            .find((input) => input.dataset.dsToken === key);
        const pickerFor = (key) => [...form.querySelectorAll('[data-ds-color-picker]')]
            .find((input) => input.dataset.dsColorPicker === key);
        const opacityFor = (key) => [...form.querySelectorAll('[data-ds-color-opacity]')]
            .find((input) => input.dataset.dsColorOpacity === key);
        const opacityOutputFor = (key) => [...form.querySelectorAll('[data-ds-opacity-output]')]
            .find((output) => output.dataset.dsOpacityOutput === key);
        const tokenAlpha = (value) => value.length === 9 ? Number.parseInt(value.slice(7), 16) : 255;
        const syncColorControls = (input) => {
            if (!tokenIsSafe('color', input.value)) return;
            const key = input.dataset.dsToken;
            const picker = pickerFor(key);
            const opacity = opacityFor(key);
            const opacityOutput = opacityOutputFor(key);
            if (picker) picker.value = input.value.slice(0, 7);
            if (opacity) opacity.value = String(Math.round((tokenAlpha(input.value) / 255) * 100));
            if (opacityOutput && opacity) opacityOutput.textContent = `${opacity.value}%`;
        };
        const commitColor = (input, value) => {
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const renderColorWorkbench = () => {
            const input = tokenFor(tokenChoice?.value);
            if (!input || !tokenIsSafe('color', input.value) || !colorValue || !formatChoice) return;

            syncColorControls(input);
            const scale = generateColorScale(input.value);
            const swatchContrast = (hex) => {
                const channels = hexChannels(hex);
                const resolved = channels ? composite(channels, [255, 255, 255]) : [255, 255, 255];
                return luminance(resolved) > 0.42 ? '#17211b' : '#ffffff';
            };

            colorValue.value = formatColor(input.value, formatChoice.value);
            colorValue.removeAttribute('aria-invalid');
            if (colorStatus) colorStatus.textContent = '';

            shadeButtons.forEach((button, index) => {
                const shade = scale[index];
                if (!shade) return;
                button.dataset.hex = shade.hex;
                button.style.backgroundColor = shade.hex;
                button.style.color = swatchContrast(shade.hex);
                button.setAttribute('aria-label', message('studioApplyShade', 'Apply shade {step}')
                    .replace('{step}', shade.step));
            });
        };

        const applyColor = (hex) => {
            const input = tokenFor(tokenChoice?.value);
            if (!input || !/^#[0-9a-f]{6}(?:[0-9a-f]{2})?$/i.test(hex)) return;
            commitColor(input, hex.toLowerCase());
            renderColorWorkbench();
        };

        tokenChoice?.addEventListener('change', renderColorWorkbench);
        formatChoice?.addEventListener('change', renderColorWorkbench);
        colorValue?.addEventListener('input', () => {
            const hex = parseColorToHex(colorValue.value, formatChoice?.value);
            if (!hex) {
                colorValue.setAttribute('aria-invalid', 'true');
                if (colorStatus) colorStatus.textContent = message('studioColorInvalid', 'Enter a valid {format} color.')
                    .replace('{format}', formatChoice?.value.toUpperCase() ?? '');
                return;
            }
            applyColor(hex);
        });
        form.querySelectorAll('[data-ds-color-picker]').forEach((picker) => {
            picker.addEventListener('input', () => {
                const input = tokenFor(picker.dataset.dsColorPicker);
                if (!input || !tokenIsSafe('color', input.value)) return;
                const alpha = tokenAlpha(input.value).toString(16).padStart(2, '0');
                const color = `${picker.value.toLowerCase()}${alpha === 'ff' ? '' : alpha}`;
                commitColor(input, color);
            });
        });
        form.querySelectorAll('[data-ds-color-opacity]').forEach((opacity) => {
            opacity.addEventListener('input', () => {
                const input = tokenFor(opacity.dataset.dsColorOpacity);
                const picker = pickerFor(opacity.dataset.dsColorOpacity);
                if (!input || !picker || !tokenIsSafe('color', input.value)) return;
                const alpha = Math.round((Number(opacity.value) / 100) * 255);
                const alphaHex = alpha.toString(16).padStart(2, '0');
                commitColor(input, `${picker.value.toLowerCase()}${alpha === 255 ? '' : alphaHex}`);
            });
        });
        shadeButtons.forEach((button) => button.addEventListener('click', () => applyColor(button.dataset.hex)));
        form.querySelectorAll('[data-ds-token-type="color"]').forEach((input) => {
            input.addEventListener('input', () => {
                syncColorControls(input);
                if (input.dataset.dsToken === tokenChoice?.value) renderColorWorkbench();
            });
        });

        renderColorWorkbench();
    }

    const applyConfiguration = (componentKey) => {
        const selected = Object.fromEntries(
            [...form.querySelectorAll(`[data-ds-component-config="${componentKey}"]`)]
                .map((input) => [input.dataset.configField, input.value]),
        );
        const variable = (tokenKey) => `var(${cssName(tokenKey)})`;

        if (componentKey === 'button') {
            const button = preview?.querySelector('[data-ds-button-preview]');
            if (button) {
                button.style.background = variable(selected.background_token);
                button.style.color = variable(selected.foreground_token);
                button.style.borderRadius = variable(selected.radius_token);
            }
        }

        if (componentKey === 'input') {
            const input = preview?.querySelector('[data-ds-input-preview]');
            if (input) {
                input.style.borderColor = variable(selected.border_token);
                input.style.setProperty('--ds-input-focus', variable(selected.focus_token));
                input.style.borderRadius = variable(selected.radius_token);
            }
        }

        if (componentKey === 'card') {
            const card = preview?.querySelector('[data-ds-card-preview]');
            if (card) {
                card.style.background = variable(selected.background_token);
                card.style.borderColor = variable(selected.border_token);
                card.style.borderRadius = variable(selected.radius_token);
                card.style.boxShadow = variable(selected.shadow_token);
            }
        }
    };

    form.querySelectorAll('[data-ds-token]').forEach((input) => {
        input.addEventListener('input', () => {
            const { dsToken: key, dsTokenType: type } = input.dataset;
            if (!tokenIsSafe(type, input.value)) return;

            const cssValue = type === 'font_family' ? cssFontFamily(input.value) : input.value;
            preview?.style.setProperty(cssName(key), cssValue);
            const output = input.closest('.ds-token-field')?.querySelector('[data-ds-token-value-output]');
            if (output) output.textContent = input.value.toUpperCase();

            if (key === 'type_font_family') {
                const sample = form.querySelector('[data-ds-type-sample]');
                if (sample) sample.style.fontFamily = cssFontFamily(input.value);
            }
            if (key === 'type_heading_font_family') {
                const heading = form.querySelector('[data-ds-type-heading]');
                if (heading) heading.style.fontFamily = cssFontFamily(input.value);
            }
            if (key === 'type_body_font_family') {
                const body = form.querySelector('[data-ds-type-body]');
                if (body) body.style.fontFamily = cssFontFamily(input.value);
            }
            if (key === 'type_heading_size') {
                const heading = form.querySelector('[data-ds-type-heading]');
                if (heading) heading.style.fontSize = input.value;
            }
            if (key === 'type_body_size') {
                const body = form.querySelector('[data-ds-type-body]');
                if (body) body.style.fontSize = input.value;
            }
            if (key === 'type_line_height') {
                const sample = form.querySelector('[data-ds-type-sample]');
                if (sample) sample.style.lineHeight = input.value;
            }
            if (key === 'type_body_size' || key === 'type_heading_size') updateTypographyScalePreview(form);

            updateContrast(form);
        });
        input.addEventListener('change', () => input.dispatchEvent(new Event('input', { bubbles: true })));
    });

    form.querySelector('[data-ds-type-scale-ratio]')?.addEventListener('change', (event) => {
        const bodyInput = tokenInputFor(form, 'type_body_size');
        const headingInput = tokenInputFor(form, 'type_heading_size');
        const bodyMatch = bodyInput?.value.match(/^(\d{1,4}(?:\.\d{1,2})?)(px|rem)$/);
        const ratio = Number(event.currentTarget.value);
        if (!bodyInput || !headingInput || !bodyMatch || !modularScaleRatios.includes(ratio)) return;

        const unit = bodyMatch[2];
        const bodyPixels = fontSizePixels(bodyInput.value);
        const headingPixels = bodyPixels === null ? null : bodyPixels * (ratio ** 2);
        if (headingPixels === null || headingPixels < 8 || headingPixels > 128) return;

        headingInput.value = unit === 'rem'
            ? `${(headingPixels / 16).toFixed(2)}rem`
            : `${Math.round(headingPixels)}px`;
        headingInput.dispatchEvent(new Event('input', { bubbles: true }));
        headingInput.dispatchEvent(new Event('change', { bubbles: true }));
    });

    form.querySelectorAll('[data-ds-component-config]').forEach((input) => {
        input.addEventListener('change', () => applyConfiguration(input.dataset.dsComponentConfig));
    });

    form.querySelectorAll('[data-ds-component-name-input]').forEach((input) => {
        input.addEventListener('input', () => {
            const output = form.querySelector(`[data-ds-component-name="${input.dataset.dsComponentNameInput}"]`);
            if (output) output.textContent = input.value;
        });
    });

    ['button', 'input', 'card'].forEach(applyConfiguration);
    updateContrast(form);
    updateTypographyScalePreview(form);

    if (form.matches('[data-ds-autosave]')) {
        const root = form.closest('.ds-page') ?? document;
        const status = root.querySelector('[data-ds-save-status]');
        const publishForm = root.querySelector('[data-ds-publish-form]');
        const lockFields = [...root.querySelectorAll('[data-ds-lock-version]')];
        let lockVersion = Number(form.dataset.dsLockVersion || 0);
        let revision = 0;
        let savedRevision = 0;
        let saveTimer;
        let saveInFlight = false;
        let saveBlocked = false;
        let activeSave = null;
        let allowPublish = false;

        const message = (key, fallback) => {
            const locale = document.documentElement.lang || 'en';
            return globalThis.formiqTranslations?.[locale]?.[key]
                ?? globalThis.formiqTranslations?.en?.[key]
                ?? fallback;
        };

        const setStatus = (key, fallback) => {
            if (status) status.textContent = message(key, fallback);
        };

        const save = async () => {
            if (saveBlocked || saveInFlight || revision === savedRevision) return;

            saveInFlight = true;
            const savedAtRevision = revision;
            setStatus('studioSavingStatus', 'Saving changes…');

            try {
                const body = new FormData(form);
                body.set('autosave', '1');
                body.set('lock_version', String(lockVersion));
                const response = await globalThis.fetch(form.dataset.dsAutosaveUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': form.dataset.dsCsrf,
                    },
                    body,
                });
                const result = await response.json();

                if (response.status === 409) {
                    saveBlocked = true;
                    setStatus('studioConflictStatus', result.message || 'Reload before saving more changes.');
                    return;
                }

                if (!response.ok) throw new Error('Autosave failed');

                lockVersion = Number(result.lock_version);
                form.dataset.dsLockVersion = String(lockVersion);
                lockFields.forEach((field) => { field.value = String(lockVersion); });
                savedRevision = savedAtRevision;
                if (revision === savedRevision) {
                    setStatus('studioSavedStatus', 'All changes saved');
                }
            } catch {
                setStatus('studioSaveFailedStatus', 'Save failed. Your last change is still on this page.');
            } finally {
                saveInFlight = false;
            }
        };

        const startSave = () => {
            if (activeSave) return activeSave;
            activeSave = save().finally(() => { activeSave = null; });
            return activeSave;
        };

        const scheduleSave = () => {
            revision += 1;
            saveBlocked = false;
            setStatus('studioUnsavedStatus', 'Unsaved changes');
            globalThis.clearTimeout(saveTimer);
            saveTimer = globalThis.setTimeout(startSave, 600);
        };

        form.querySelectorAll('input[name="name"], input[name="description"], input[name^="tokens["], select[name^="tokens["], textarea[name^="tokens["], input[name^="components["], select[name^="components["], textarea[name^="components["]').forEach((input) => {
            input.addEventListener('input', scheduleSave);
            input.addEventListener('change', scheduleSave);
        });

        form.addEventListener('submit', (event) => {
            globalThis.clearTimeout(saveTimer);
            if (saveBlocked) {
                event.preventDefault();
                return;
            }
            if (saveInFlight) {
                event.preventDefault();
                const submitter = event.submitter;
                (async () => {
                    while (activeSave || savedRevision !== revision) {
                        if (activeSave) await activeSave;
                        else await startSave();
                        if (saveBlocked) return;
                    }
                    form.requestSubmit(submitter);
                })();
            }
        });

        publishForm?.addEventListener('submit', (event) => {
            if (allowPublish) return;
            if (!saveInFlight && savedRevision === revision && !saveTimer) return;

            event.preventDefault();
            globalThis.clearTimeout(saveTimer);
            const submitter = event.submitter;
            (async () => {
                while (activeSave || savedRevision !== revision) {
                    if (activeSave) await activeSave;
                    else await startSave();
                    if (saveBlocked) return;
                }
                allowPublish = true;
                publishForm.requestSubmit(submitter);
            })();
        });
    }
});

document.querySelectorAll('[data-confirm-submit]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Delete this design system? Its saved versions will be retained.')) {
            event.preventDefault();
        }
    });
});

const tokenTypeForKey = (key) => {
    const token = key.startsWith('primitive_') ? key.slice('primitive_'.length) : key;
    if (/^(color_|gradient_(from|to)$)/.test(token)) return 'color';
    if (/^type_.*font_family$/.test(token)) return 'font_family';
    if (/^type_.*_weight$/.test(token)) return 'font_weight';
    if (token === 'type_scale_mode') return 'scale_mode';
    if (/^type_.*_size(?:_mobile)?$/.test(token)) return 'font_size';
    if (token === 'type_line_height') return 'line_height';
    if (/^(radius_|space_)/.test(token)) return 'length';
    if (token.startsWith('shadow_')) return 'shadow';
    if (token === 'gradient_angle') return 'angle';
    if (token === 'motion_easing') return 'easing';
    if (token.startsWith('motion_')) return 'duration';

    return null;
};

globalThis.designSystemLab = (initialTokens, initialComponents, initialName, initialDescription, initialViewport, initialState, initialRecommendationPreview = {}, initialTokenReferences = {}, initialMobileBreakpoint = 768) => ({
    tokens: { ...initialTokens },
    tokenReferences: { ...initialTokenReferences },
    components: JSON.parse(JSON.stringify(initialComponents)),
    recommendationPreview: { ...initialRecommendationPreview },
    systemName: initialName,
    systemDescription: initialDescription,
    viewport: initialViewport,
    previewWidth: ({ desktop: 1280, tablet: 768, mobile: 375 })[initialViewport] ?? 1280,
    mobileBreakpoint: Number.isInteger(initialMobileBreakpoint) && initialMobileBreakpoint >= 480 && initialMobileBreakpoint <= 1024
        ? initialMobileBreakpoint
        : 768,
    componentState: componentStates.includes(initialState)
        ? initialState
        : 'default',
    componentStateTarget: 'button',
    componentPreviewStates: {
        button: componentStates.includes(initialState)
            ? initialState
            : 'default',
        input: 'default',
        card: 'default',
    },
    componentExportKey: 'button',
    componentExportFormat: 'css',
    selectedSectionId: '',
    selectedSectionTitle: '',
    inspectorTab: 'design',
    previewMode: false,

    setInspectorTab(tab) {
        if (['design', 'layout', 'interact', 'code'].includes(tab)) this.inspectorTab = tab;
    },

    selectSection(id, title = '') {
        if (typeof id === 'string' && /^[A-Za-z0-9][A-Za-z0-9_-]{1,47}$/.test(id)) {
            this.selectedSectionId = id;
            this.selectedSectionTitle = typeof title === 'string' ? title.slice(0, 100) : '';
        }
    },

    selectComponent(title) {
        this.selectedSectionId = '';
        this.selectedSectionTitle = typeof title === 'string' ? title.slice(0, 100) : '';
        this.inspectorTab = 'design';
    },

    setPreviewPreset(preset) {
        const widths = { desktop: 1280, tablet: 768, mobile: 375 };
        if (!Object.hasOwn(widths, preset)) return;

        this.viewport = preset;
        this.previewWidth = widths[preset];
        if (this.previewWidth <= this.mobileBreakpoint) this.viewport = 'mobile';
        else if (this.viewport === 'mobile') this.viewport = this.previewWidth <= 1024 ? 'tablet' : 'desktop';
    },

    setPreviewWidth(value) {
        const width = Number(value);
        if (!Number.isFinite(width)) return;

        this.previewWidth = Math.min(1440, Math.max(320, Math.round(width)));
        this.viewport = this.previewWidth <= this.mobileBreakpoint
            ? 'mobile'
            : this.previewWidth <= 1024 ? 'tablet' : 'desktop';
    },

    selectStatePreviewComponent(componentKey) {
        if (!['button', 'input', 'card'].includes(componentKey)) return;

        this.componentStateTarget = componentKey;
        this.componentState = this.componentPreviewStates[componentKey];
    },

    setComponentPreviewState(state) {
        if (componentStates.includes(state)) {
            this.componentState = state;
            this.componentPreviewStates[this.componentStateTarget] = state;
        }
    },

    previewStateFor(componentKey) {
        if (!['button', 'input', 'card'].includes(componentKey)) return 'default';

        return this.componentPreviewStates[componentKey] ?? 'default';
    },

    resolvedTokens() {
        const values = { ...this.tokens, ...this.recommendationPreview };
        for (const [semanticKey, primitiveKey] of Object.entries(this.tokenReferences)) {
            if (Object.hasOwn(this.recommendationPreview, semanticKey)) continue;
            if (typeof primitiveKey !== 'string' || !/^[a-z][a-z0-9_]{1,63}$/.test(primitiveKey)) continue;

            const semanticType = tokenTypeForKey(semanticKey);
            const primitiveType = tokenTypeForKey(primitiveKey);
            const primitiveValue = this.tokens[primitiveKey];
            if (semanticType !== null && semanticType === primitiveType && tokenIsSafe(primitiveType, primitiveValue)) {
                values[semanticKey] = primitiveValue;
            }
        }

        return values;
    },

    componentToken(componentKey, field) {
        const component = this.components[componentKey];
        if (!component || typeof component.configuration?.[field] !== 'string') return '';

        const mobileToken = component.mobile_configuration?.[field];
        if (this.previewWidth <= this.mobileBreakpoint
            && typeof mobileToken === 'string'
            && /^[a-z][a-z0-9_]{1,63}$/.test(mobileToken)) {
            return mobileToken;
        }

        return component.configuration[field];
    },

    componentVariantFor(componentKey) {
        const variants = componentVariants[componentKey];
        if (!variants) return '';

        const selected = this.components[componentKey]?.configuration?.variant;

        return variants.includes(selected) ? selected : variants[0];
    },

    componentTextContrast(componentKey) {
        if (componentKey !== 'button') return null;

        const tokens = this.resolvedTokens();
        const foreground = this.componentToken(componentKey, 'foreground_token');
        const background = this.componentToken(componentKey, 'background_token');

        return contrast(tokens[foreground], tokens[background]);
    },

    setComponentExportFormat(format) {
        if (['css', 'tailwind', 'json'].includes(format)) this.componentExportFormat = format;
    },

    componentExportText(componentKey, format) {
        const definition = componentExportDefinitions[componentKey];
        const component = this.components[componentKey];
        const tokens = this.resolvedTokens();
        if (!definition || !component || !['css', 'tailwind', 'json'].includes(format)) return '';
        const variant = this.componentVariantFor(componentKey);
        if (!variant) return '';

        const collectMappings = (source, fields, optional = false) => {
            if (!source || typeof source !== 'object' || Array.isArray(source)) return optional ? [] : null;

            const mappings = [];
            for (const field of fields) {
                const tokenKey = source[field.key];
                if (optional && (tokenKey === undefined || tokenKey === '')) continue;
                const safeTokenKey = componentExportToken(tokenKey, field.namespace, tokens);
                if (!safeTokenKey) return null;
                mappings.push({ key: field.key, tokenKey: safeTokenKey, namespace: field.namespace, property: field.property });
            }

            return optional ? mappings : (mappings.length === fields.length ? mappings : null);
        };

        const desktop = collectMappings(component.configuration, definition.fields);
        const mobile = collectMappings(component.mobile_configuration, definition.fields, true);
        const mobileFocus = definition.focusField
            ? collectMappings(component.mobile_configuration, [definition.focusField], true)
            : [];
        if (!desktop || !mobile || !mobileFocus) return '';

        const baseFocus = definition.focusField
            ? collectMappings(component.configuration, [definition.focusField])
            : [];
        if (!baseFocus) return '';

        const savedMotion = component.motion_configuration ?? definition.defaultMotion;
        if (!savedMotion || typeof savedMotion !== 'object' || Array.isArray(savedMotion)
            || typeof savedMotion.effect !== 'string'
            || !['none', 'lift', 'press'].includes(savedMotion.effect)
            || typeof savedMotion.duration_token !== 'string'
            || !['motion_fast', 'motion_standard'].includes(savedMotion.duration_token)) return '';

        const durationToken = componentExportToken(savedMotion.duration_token, 'motion', tokens);
        const easingToken = componentExportToken('motion_easing', 'easing', tokens);
        if (!durationToken || !easingToken) return '';

        const breakpointValue = typeof this.mobileBreakpoint === 'number'
            ? this.mobileBreakpoint
            : typeof this.mobileBreakpoint === 'string' && /^\d{3,4}$/.test(this.mobileBreakpoint)
                ? Number(this.mobileBreakpoint)
                : Number.NaN;
        const breakpoint = Number.isInteger(breakpointValue)
            && breakpointValue >= 480
            && breakpointValue <= 1024
            ? breakpointValue
            : 768;

        if (format === 'json') {
            const desktopConfiguration = Object.fromEntries([...desktop, ...baseFocus].map(({ key, tokenKey }) => [key, tokenKey]));
            desktopConfiguration.variant = variant;
            const mobileConfiguration = Object.fromEntries([...mobile, ...mobileFocus].map(({ key, tokenKey }) => [key, tokenKey]));
            const tokenKeys = [...new Set([...desktop, ...mobile, ...baseFocus, ...mobileFocus]
                .map(({ tokenKey }) => tokenKey)
                .concat([durationToken, easingToken]))];
            const tokenValues = Object.fromEntries(tokenKeys.map((tokenKey) => [tokenKey, tokens[tokenKey]]));

            return JSON.stringify({
                schema_version: 1,
                component_key: componentKey,
                mobile_breakpoint_px: breakpoint,
                configuration: desktopConfiguration,
                mobile_configuration: mobileConfiguration,
                motion_configuration: { effect: savedMotion.effect, duration_token: durationToken },
                tokens: tokenValues,
            }, null, 2);
        }

        const declarationGroups = (mappings, outputFormat) => {
            const groups = new Map();
            for (const mapping of mappings) {
                const selector = mapping.key === definition.focusField?.key
                    ? `${definition.selector}:focus-visible`
                    : definition.selector;
                const value = componentExportVariable(mapping.tokenKey, mapping.namespace, outputFormat);
                if (!groups.has(selector)) groups.set(selector, []);
                groups.get(selector).push(`  ${mapping.property ?? 'outline-color'}: ${value};`);
            }

            return groups;
        };

        const desktopMappings = [...desktop, ...baseFocus];
        const desktopGroups = declarationGroups(desktopMappings, format);
        const mobileGroups = declarationGroups([...mobile, ...mobileFocus], format);
        const motionDuration = `var(${cssName(durationToken)})`;
        const motionEasing = format === 'css' ? 'var(--ds-motion-easing, ease)' : 'var(--ease-standard, ease)';
        const transition = `transition: ${definition.transitionProperties.map((property) =>
            `${property} ${motionDuration} ${motionEasing}`).join(', ')};`;
        const markup = componentKey === 'input'
            ? definition.markup.replace('type="text"', `type="${variant}"`)
            : definition.markup.replace(/data-variant="[a-z]+"/, `data-variant="${variant}"`);
        const lines = format === 'css'
            ? [`/* ${markup} */`, `${definition.selector} {`, ...definition.baseStyles.map((style) => `  ${style}`), `  ${transition}`]
            : [
                '/* Tailwind CSS v4 component layer; include theme.css and tailwind-theme.css. */',
                '@layer components {',
                `  ${definition.selector} {`,
                ...definition.baseStyles.map((style) => `    ${style}`),
                `    ${transition}`,
            ];

        for (const [selector, declarations] of desktopGroups) {
            if (selector === definition.selector) {
                lines.push(...declarations);
                continue;
            }

            lines.push('}', `${selector} {`, ...(format === 'css' ? declarations : declarations.map((line) => `  ${line.trimStart()}`)));
            if (selector.endsWith(':focus-visible') && definition.focusStyles) {
                lines.push(...definition.focusStyles.map((style) => format === 'css' ? `  ${style}` : `    ${style}`));
            }
        }

        lines.push('}', ...(mobileGroups.size > 0 ? ['', `@media (max-width: ${breakpoint}px) {`] : []));
        for (const [selector, declarations] of mobileGroups) {
            lines.push(`  ${selector} {`, ...declarations.map((line) => `  ${line}`), '  }');
            if (selector.endsWith(':focus-visible') && definition.focusStyles) {
                lines.push(...definition.focusStyles.map((style) => `    ${style}`));
            }
        }
        if (mobileGroups.size > 0) lines.push('}');
        const variantStyles = definition.variantStyles?.[variant] ?? [];
        if (variantStyles.length > 0) {
            const indent = format === 'css' ? '  ' : '    ';
            lines.push('', `${definition.selector}[data-variant="${variant}"] {`, ...variantStyles.map((style) => `${indent}${style}`), '}');
        }
        if (savedMotion.effect === 'lift' || savedMotion.effect === 'press') {
            const selector = savedMotion.effect === 'lift' ? definition.liftSelector : definition.pressSelector;
            const transform = savedMotion.effect === 'lift' ? 'translateY(-1px)' : 'scale(0.98)';
            lines.push('', `${selector} {`, `  transform: ${transform};`, '}');
        }
        lines.push('', '@media (prefers-reduced-motion: reduce) {', `  ${definition.selector}, ${definition.selector}:hover, ${definition.selector}:active, ${definition.selector}:focus-visible {`, '    transition: none !important;', '    transform: none !important;', '  }', '}');
        if (format === 'tailwind') lines.push('}');

        return lines.join('\n');
    },

    get tokenStyles() {
        const previewTokens = this.resolvedTokens();
        const styles = Object.fromEntries(Object.entries(previewTokens)
            .filter(([key, value]) => {
                const type = tokenTypeForKey(key);
                return type !== null && tokenIsSafe(type, value);
            })
            .map(([key, value]) => {
                const reference = this.tokenReferences[key];
                const type = tokenTypeForKey(key);
                const primitiveType = typeof reference === 'string' ? tokenTypeForKey(reference) : null;
                const primitiveValue = typeof reference === 'string' ? this.tokens[reference] : null;
                if (!Object.hasOwn(this.recommendationPreview, key)
                    && typeof reference === 'string'
                    && /^[a-z][a-z0-9_]{1,63}$/.test(reference)
                    && type !== null
                    && type === primitiveType
                    && tokenIsSafe(primitiveType, primitiveValue)) {
                    return [cssName(key), `var(${cssName(reference)})`];
                }

                return [cssName(key), type === 'font_family' ? cssFontFamily(value) : value];
            }));

        if (previewTokens.type_scale_mode === 'fluid') {
            const bodySize = fluidFontSizeExpression(previewTokens.type_body_size_mobile, previewTokens.type_body_size, 'cqw');
            const headingSize = fluidFontSizeExpression(previewTokens.type_heading_size_mobile, previewTokens.type_heading_size, 'cqw');
            if (bodySize !== null) styles['--ds-type-body-size-fluid'] = bodySize;
            if (headingSize !== null) styles['--ds-type-heading-size-fluid'] = headingSize;
        }

        return styles;
    },

    get canvasStyles() {
        return {
            ...this.tokenStyles,
            width: `${this.previewWidth}px`,
            maxWidth: '100%',
        };
    },

    cssVar(key) {
        if (typeof key !== 'string' || !/^[a-z][a-z0-9_]{1,63}$/.test(key)) {
            return 'transparent';
        }
        const value = this.resolvedTokens()[key];
        if (typeof value !== 'string') return 'transparent';
        const type = tokenTypeForKey(key);
        if (type === null || !tokenIsSafe(type, value)) return 'transparent';

        return `var(${cssName(key)}, transparent)`;
    },

    contrastRatio(first, second) {
        const previewTokens = this.resolvedTokens();
        const ratio = contrast(previewTokens[first], previewTokens[second]);

        return ratio === null ? 'Unavailable' : `${ratio.toFixed(2)} : 1`;
    },

    contrastPasses(first, second) {
        const previewTokens = this.resolvedTokens();
        const ratio = contrast(previewTokens[first], previewTokens[second]);

        return ratio !== null && ratio >= 4.5;
    },

    statusText(key) {
        const locale = document.documentElement.lang || 'en';

        return globalThis.formiqTranslations?.[locale]?.[key] ?? key;
    },
});

document.querySelectorAll('[data-studio-workbench]').forEach((workbench) => {
    const toolsToggle = workbench.querySelector('[data-studio-tools-toggle]');
    const toolsLinks = workbench.querySelector('#ds-studio-rail-links');
    const inspector = workbench.querySelector('[data-studio-inspector]');
    const inspectorToggle = workbench.querySelector('[data-studio-inspector-toggle]');
    const inspectorClose = workbench.querySelector('[data-studio-inspector-close]');
    const mobileLayout = window.matchMedia('(max-width: 63.999rem)');

    if (!toolsToggle || !toolsLinks || !inspector || !inspectorToggle || !inspectorClose) return;

    if (mobileLayout.matches && inspector.open) inspector.close();
    if (!mobileLayout.matches && !inspector.open) inspector.show();

    const syncInspectorState = () => {
        workbench.dataset.inspectorCollapsed = String(!inspector.open);
        inspectorToggle.setAttribute('aria-expanded', String(inspector.open));
    };

    syncInspectorState();

    toolsToggle.addEventListener('click', () => {
        const collapsed = toolsToggle.getAttribute('aria-expanded') === 'true';
        toolsLinks.hidden = collapsed;
        toolsToggle.setAttribute('aria-expanded', String(!collapsed));
        workbench.dataset.toolsCollapsed = String(collapsed);
    });

    inspectorToggle.addEventListener('click', () => {
        if (inspector.open) {
            inspector.close();
        } else if (mobileLayout.matches) {
            inspector.showModal();
        } else {
            inspector.show();
        }
        syncInspectorState();
    });

    inspectorClose.addEventListener('click', () => inspector.close());
    inspector.addEventListener('toggle', syncInspectorState);
    inspector.addEventListener('close', () => {
        syncInspectorState();
        const targetId = window.location.hash.slice(1);
        const target = targetId ? document.getElementById(targetId) : null;
        if (target && inspector.contains(target)) {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }
        inspectorToggle.focus();
    });

    mobileLayout.addEventListener('change', (event) => {
        if (event.matches && inspector.open && !inspector.matches(':modal')) {
            inspector.close();
        } else if (!event.matches && inspector.matches(':modal')) {
            inspector.close();
            inspector.show();
        } else if (!event.matches && !inspector.open) {
            inspector.show();
        }
        syncInspectorState();
    });

    workbench.addEventListener('click', (event) => {
        const link = event.target instanceof Element
            ? event.target.closest('.ds-studio-rail-links a[href^="#"], .ds-activity-rail a[href^="#"]')
            : null;
        if (!link || !workbench.contains(link) || !mobileLayout.matches || inspector.open) return;

        const targetId = link.hash.slice(1);
        const target = document.getElementById(targetId);
        if (!target || !inspector.contains(target)) return;

        event.preventDefault();
        inspector.showModal();
        syncInspectorState();

        window.requestAnimationFrame(() => {
            target.scrollIntoView({ block: 'start' });
            window.history.replaceState(null, '', '#' + targetId);
        });
    });
});
