import translations from './formiq-copy.js';

const shadowValues = {
    none: 'none',
    soft: '0 8px 24px rgb(20 29 23 / 0.10)',
    medium: '0 16px 36px rgb(20 29 23 / 0.16)',
    strong: '0 22px 48px rgb(20 29 23 / 0.24)',
};
const fontValues = {
    'noto-sans': 'var(--font-sans)',
    'noto-sans-arabic': 'var(--font-arabic)',
};

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}

function valueAt(object, path) {
    return path.split('.').reduce((value, key) => value?.[key], object);
}

function setValueAt(object, path, value) {
    const keys = path.split('.');
    const finalKey = keys.pop();
    const target = keys.reduce((current, key) => current[key], object);
    target[finalKey] = value;
}

function linearChannel(value) {
    const channel = value / 255;
    return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
}

function luminance(hex) {
    if (!/^#[0-9a-f]{6}$/i.test(hex)) return null;
    const rgb = hex.match(/[0-9a-f]{2}/gi).map((channel) => parseInt(channel, 16));
    return (0.2126 * linearChannel(rgb[0])) + (0.7152 * linearChannel(rgb[1])) + (0.0722 * linearChannel(rgb[2]));
}

function contrastRatio(first, second) {
    const firstLuminance = luminance(first);
    const secondLuminance = luminance(second);
    if (firstLuminance === null || secondLuminance === null) return null;
    const lightest = Math.max(firstLuminance, secondLuminance);
    const darkest = Math.min(firstLuminance, secondLuminance);
    return (lightest + 0.05) / (darkest + 0.05);
}

function initializeStudio(studio) {
    const preview = studio.querySelector('[data-studio-preview]');
    const canvas = studio.querySelector('[data-studio-canvas]');
    const themeButton = studio.querySelector('[data-studio-theme-toggle]');
    const status = studio.querySelector('[data-studio-save-status]');
    const nameInput = studio.querySelector('[data-studio-name]');
    const lockInput = studio.querySelector('[data-studio-version-lock]');
    const controls = [...studio.querySelectorAll('[data-studio-path]')];
    const contrastOutputs = [...studio.querySelectorAll('[data-studio-contrast]')];
    const csrf = studio.dataset.studioCsrf;
    let tokens;
    let savedTokens;
    let savedName = nameInput?.value ?? '';
    let lockVersion = Number(studio.dataset.studioLockVersion ?? 1);
    let saveTimer = null;
    let saving = false;
    let queuedSave = false;
    let conflict = false;

    try {
        tokens = JSON.parse(studio.dataset.studioTokens ?? '{}');
    } catch {
        tokens = {};
    }
    savedTokens = clone(tokens);

    const copy = (key) => {
        const locale = document.documentElement.lang || 'en';
        return translations[locale]?.[key] ?? translations.en[key] ?? key;
    };

    function setStatus(key) {
        if (status) status.textContent = copy(key);
        if (status) status.dataset.state = key;
    }

    function updateOutput(control, value) {
        const output = control.closest('label')?.querySelector('output');
        if (!output) return;

        if (control.type === 'color') {
            output.textContent = String(value).toUpperCase();
        } else if (control.type === 'checkbox') {
            output.textContent = value ? copy('studioEnabled') : copy('studioDisabled');
        } else {
            const path = control.dataset.studioPath;
            const unit = control.dataset.studioUnit ?? (path.endsWith('_px') || path.includes('height_px') || path.startsWith('radius.') ? 'px' : '');
            output.textContent = String(value) + (unit ? ' ' + unit : '');
        }
    }

    function setPreviewVariable(name, value) {
        if (preview && typeof value === 'string') preview.style.setProperty(name, value);
    }

    function updateContrast(key, foreground, background) {
        const result = contrastRatio(foreground, background);
        const output = contrastOutputs.find((item) => item.dataset.studioContrast === key);
        if (!output) return;

        if (result === null) {
            output.textContent = '—';
            output.dataset.result = 'unknown';
            return;
        }

        output.textContent = result.toFixed(2) + ':1';
        output.dataset.result = result >= 4.5 ? 'pass' : 'improve';
        output.setAttribute('aria-label', result.toFixed(2) + ':1, ' + copy(result >= 4.5 ? 'studioContrastPass' : 'studioContrastImprove'));
    }

    function updatePreview() {
        if (!preview || !tokens.colors) return;

        const colors = tokens.colors;
        for (const key of ['primary', 'secondary', 'accent', 'on_primary', 'on_secondary']) {
            setPreviewVariable('--studio-' + key.replaceAll('_', '-'), colors[key]);
        }
        for (const mode of ['light', 'dark']) {
            for (const key of ['background', 'foreground', 'surface', 'border']) {
                setPreviewVariable('--studio-' + mode + '-' + key, colors[mode][key]);
            }
        }
        for (const [step, value] of Object.entries(colors.neutral)) setPreviewVariable('--studio-neutral-' + step, value);
        for (const [name, value] of Object.entries(colors.state)) setPreviewVariable('--studio-state-' + name, value);

        setPreviewVariable('--studio-font-heading', fontValues[tokens.typography.heading]);
        setPreviewVariable('--studio-font-body', fontValues[tokens.typography.body]);
        setPreviewVariable('--studio-base-size', String(tokens.typography.base_size_px) + 'px');
        setPreviewVariable('--studio-type-scale', String(tokens.typography.scale_ratio));
        setPreviewVariable('--studio-space-unit', String(tokens.spacing.unit_px) + 'px');
        tokens.spacing.scale.forEach((value, index) => setPreviewVariable('--studio-space-' + (index + 1), String(value) + 'px'));
        for (const [key, value] of Object.entries(tokens.radius)) setPreviewVariable('--studio-radius-' + key, String(value) + 'px');

        const button = tokens.components.button;
        const buttonColors = {
            primary: [colors.primary, colors.on_primary],
            secondary: [colors.secondary, colors.on_secondary],
            outline: ['transparent', colors.primary],
        }[button.variant];
        setPreviewVariable('--studio-button-background', buttonColors[0]);
        setPreviewVariable('--studio-button-foreground', buttonColors[1]);
        setPreviewVariable('--studio-button-height', String(button.height_px) + 'px');
        setPreviewVariable('--studio-button-radius', String(tokens.radius[button.radius]) + 'px');
        preview.querySelectorAll('[data-studio-preview-button]').forEach((element) => {
            element.dataset.studioButtonVariant = button.variant;
        });

        const input = tokens.components.input;
        setPreviewVariable('--studio-input-height', String(input.height_px) + 'px');
        setPreviewVariable('--studio-input-radius', String(tokens.radius[input.radius]) + 'px');
        setPreviewVariable('--studio-input-focus', colors[input.focus_color]);

        const card = tokens.components.card;
        setPreviewVariable('--studio-card-radius', String(tokens.radius[card.radius]) + 'px');
        setPreviewVariable('--studio-card-shadow', shadowValues[card.shadow]);

        setPreviewVariable('--studio-gradient-angle', String(tokens.gradient.angle) + 'deg');
        setPreviewVariable('--studio-gradient-from', colors[tokens.gradient.from]);
        setPreviewVariable('--studio-gradient-to', colors[tokens.gradient.to]);
        setPreviewVariable('--studio-motion-fast', String(tokens.motion.fast_ms) + 'ms');
        setPreviewVariable('--studio-motion-standard', String(tokens.motion.standard_ms) + 'ms');

        updateContrast('light', colors.light.foreground, colors.light.background);
        updateContrast('dark', colors.dark.foreground, colors.dark.background);
        updateContrast('button', buttonColors[1], buttonColors[0] === 'transparent' ? colors.light.background : buttonColors[0]);
    }

    function syncControls() {
        for (const control of controls) {
            const value = valueAt(tokens, control.dataset.studioPath);
            if (value === undefined) continue;
            if (control.type === 'checkbox') control.checked = Boolean(value);
            else control.value = String(value);
            updateOutput(control, value);
        }
    }

    async function save() {
        if (!studio.dataset.studioUpdateUrl || !csrf || studio.dataset.studioCanEdit !== 'true' || conflict) return;
        if (saving) {
            queuedSave = true;
            return;
        }

        saving = true;
        const requestBody = {
            lock_version: lockVersion,
            tokens: clone(tokens),
            ...(nameInput ? { name: nameInput.value.trim() } : {}),
        };
        setStatus('studioSaving');

        try {
            const response = await fetch(studio.dataset.studioUpdateUrl, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(requestBody),
            });
            const payload = await response.json().catch(() => ({}));

            if (response.status === 409) {
                conflict = true;
                setStatus('studioSaveConflict');
                return;
            }
            if (!response.ok || !Number.isInteger(payload.lock_version)) {
                setStatus('studioSaveFailed');
                return;
            }

            lockVersion = payload.lock_version;
            studio.dataset.studioLockVersion = String(lockVersion);
            if (lockInput) lockInput.value = String(lockVersion);
            savedTokens = clone(tokens);
            savedName = nameInput?.value ?? savedName;
            setStatus('studioSavedStatus');
        } catch {
            setStatus('studioSaveFailed');
        } finally {
            saving = false;
            if (queuedSave) {
                queuedSave = false;
                save();
            }
        }
    }

    function queueSave() {
        if (studio.dataset.studioCanEdit !== 'true') return;
        clearTimeout(saveTimer);
        setStatus('studioSavePending');
        saveTimer = setTimeout(save, 500);
    }

    controls.forEach((control) => {
        const update = () => {
            const path = control.dataset.studioPath;
            let value;
            if (control.type === 'checkbox') value = control.checked;
            else if (control.type === 'range' || control.type === 'number') value = Number(control.value);
            else value = control.value;

            setValueAt(tokens, path, value);
            updateOutput(control, value);
            updatePreview();
            queueSave();
        };

        control.addEventListener('input', update);
        control.addEventListener('change', update);
    });

    nameInput?.addEventListener('input', queueSave);

    studio.querySelectorAll('[data-studio-viewport-choice]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!canvas) return;
            canvas.dataset.studioViewport = button.dataset.studioViewportChoice;
            studio.querySelectorAll('[data-studio-viewport-choice]').forEach((choice) => {
                choice.setAttribute('aria-pressed', String(choice === button));
            });
        });
    });

    themeButton?.addEventListener('click', () => {
        if (!preview) return;
        const dark = preview.dataset.studioTheme !== 'dark';
        preview.dataset.studioTheme = dark ? 'dark' : 'light';
        themeButton.setAttribute('aria-pressed', String(dark));
    });

    studio.querySelector('[data-studio-reset]')?.addEventListener('click', () => {
        clearTimeout(saveTimer);
        tokens = clone(savedTokens);
        if (nameInput) nameInput.value = savedName;
        syncControls();
        updatePreview();
        setStatus('studioSavedStatus');
    });

    syncControls();
    updatePreview();
}

document.querySelectorAll('[data-design-studio]').forEach(initializeStudio);
