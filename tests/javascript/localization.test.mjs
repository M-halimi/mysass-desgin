import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';

import translations from '../../resources/js/formiq-copy.js';

const homePage = await readFile(new URL('../../resources/views/welcome.blade.php', import.meta.url), 'utf8');
const buttonCatalogPage = await readFile(new URL('../../resources/views/buttons/index.blade.php', import.meta.url), 'utf8');
const interfaceScript = await readFile(new URL('../../resources/js/formiq-ui.js', import.meta.url), 'utf8');
const appShell = await readFile(new URL('../../resources/views/layouts/app/sidebar.blade.php', import.meta.url), 'utf8');
const applicationHead = await readFile(new URL('../../resources/views/partials/head.blade.php', import.meta.url), 'utf8');
const designStudioEditor = await readFile(new URL('../../resources/views/design-systems/edit.blade.php', import.meta.url), 'utf8');
const arabicNotoLicense = await readFile(new URL('../../public/licenses/OFL-1.1-Noto-Arabic.txt', import.meta.url), 'utf8');
const publicThirdPartyNotices = await readFile(new URL('../../public/licenses/THIRD-PARTY-NOTICES.txt', import.meta.url), 'utf8');
const homePageKeys = new Set([...homePage.matchAll(/data-i18n="([A-Za-z0-9]+)"/g)].map((match) => match[1]));
const buttonCatalogKeys = new Set(
    [...buttonCatalogPage.matchAll(/data-(?:i18n|i18n-aria|i18n-title|i18n-content|title-i18n)="([A-Za-z0-9]+)"/g)]
        .map((match) => match[1]),
);
const englishShell = interfaceScript.match(/en:\s*\{([\s\S]*?)\n\s*},\s*ar:/)?.[1];

assert.ok(englishShell, 'Could not read the application shell translation keys');
const shellKeys = new Set([...englishShell.matchAll(/^\s*([A-Za-z][A-Za-z0-9]*):/gm)].map((match) => match[1]));

test('public site copy covers every French and Arabic interface string', () => {
    for (const locale of ['fr', 'ar']) {
        assert.ok(translations[locale], `Missing translations for ${locale}`);

        for (const key of new Set([...homePageKeys, ...buttonCatalogKeys, ...shellKeys])) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
        }

        assert.equal(typeof translations[locale].homeTitle, 'string', `Missing ${locale}.homeTitle`);
    }
});

test('button catalog copy and page metadata cover all supported locales', () => {
    for (const key of buttonCatalogKeys) {
        assert.equal(typeof translations.en[key], 'string', `Missing en.${key}`);
        assert.ok(translations.en[key].length > 0, `Empty en.${key}`);
    }

    assert.match(buttonCatalogPage, /data-title-i18n="buttonCatalogPageTitle"/);
    assert.match(buttonCatalogPage, /data-i18n-content="buttonCatalogMetaDescription"/);
    assert.match(buttonCatalogPage, /data-i18n-title="buttonPreviewTitle"/);
    assert.match(buttonCatalogPage, /data-locale-select/);
    assert.match(buttonCatalogPage, /<option value="en"/);
    assert.match(buttonCatalogPage, /<option value="fr"/);
    assert.match(buttonCatalogPage, /<option value="ar"/);
    assert.match(buttonCatalogPage, /data-i18n-number="\{\{ \$total \}\}"/);
    assert.match(buttonCatalogPage, /<pre[^>]*dir="ltr"/);
    assert.match(interfaceScript, /element\.setAttribute\('content', content\)/);
    assert.match(interfaceScript, /template\.replace\(':title'/);
    assert.match(interfaceScript, /new Intl\.NumberFormat\(nextLocale\)/);
});

test('English defaults to the source copy and Arabic switches the document direction', () => {
    assert.match(homePage, /data-i18n="heroTitle">Great design deserves a system\./);
    assert.match(homePage, /data-locale-menu/);
    assert.equal(translations.ar.heroTitle, 'التصميم المتميز يستحق نظامًا.');
    assert.equal(translations.fr.heroTitle, 'Un grand design mérite un système.');
    assert.match(interfaceScript, /root\.dir = nextLocale === 'ar' \? 'rtl' : 'ltr'/);
});

test('color workbench controls have copy for every supported locale', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of ['studioColorTokenChoice', 'studioColorFormat', 'studioColorValue', 'studioColorOpacity', 'studioChooseColor', 'studioGeneratedShades', 'studioColorInvalid', 'studioApplyShade', 'studioTypeScalePreview', 'studioScaleRatio', 'studioTypeScaleNote', 'studioTypeScaleSample', 'studioTypeScaleBody', 'studioTypeScaleCaption', 'studioMobileBodySize', 'studioMobileHeadingSize', 'studioBodyWeight', 'studioHeadingWeight', 'studioScaleMode', 'studioTypeScaleStepped', 'studioTypeScaleFluid', 'studioResponsiveTypeNote']) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
        }
    }
});

test('Studio undo and redo controls have copy and accessible labels for every supported locale', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'studioUndo', 'studioRedo', 'studioUndoRedoGroup',
            'studioUndoActionLabel', 'studioRedoActionLabel', 'studioUndoRedoScope',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
        }
    }

    assert.match(designStudioEditor, /data-i18n-aria="studioUndoRedoGroup"/);
    assert.match(designStudioEditor, /wire:click="undo"/);
    assert.match(designStudioEditor, /wire:click="redo"/);
    assert.match(designStudioEditor, /data-i18n="studioUndoRedoScope"/);
});

test('the Studio Button Library integration has copy for every supported locale', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'studioButtonLibrary', 'studioButtonLibraryDescription', 'studioExploreButtonLibrary',
            'studioRecommendationsEyebrow', 'studioRecommendationsTitle', 'studioRecommendationsEmpty', 'studioRecommendationsScope',
            'studioRecommendationBodyTitle', 'studioRecommendationBodyDescription', 'studioRecommendationButtonTitle',
            'studioRecommendationButtonDescription', 'studioRecommendationBefore', 'studioRecommendationAfter',
            'studioRecommendationPreview', 'studioRecommendationApply', 'studioRecommendationDismiss',
            'studioRecommendationPreviewOnly', 'studioRecommendationClearPreview',
            'studioPreviewWidth',
            'studioFontNotoSans', 'studioFontNotoArabic', 'studioFontSystemUi', 'studioFontSerif',
            'studioFontMonospace', 'studioFontLegacyNotoSans', 'studioFontLegacyNotoArabic',
            'studioFontCatalogTitle', 'studioFontLicenseNote', 'studioFontNotoLicense', 'studioFontArabicLicense',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
        }
    }

    assert.match(designStudioEditor, /route\('buttons\.index'\)/);
    assert.match(designStudioEditor, /data-i18n="studioButtonLibraryDescription"/);
    assert.match(designStudioEditor, /data-i18n-number=/);
    assert.match(designStudioEditor, /wire:click="previewRecommendation/);
    assert.match(designStudioEditor, /wire:click="applyRecommendation/);
    assert.match(designStudioEditor, /wire:click="dismissRecommendation/);
    assert.match(designStudioEditor, /id="studio-preview-width" type="range" min="320" max="1440"/);
    assert.match(designStudioEditor, /:aria-valuetext="previewWidth \+ ' pixels'"/);
    assert.match(designStudioEditor, /FontCatalog::options\(\$token->value\)/);
    assert.match(designStudioEditor, /href="\{\{ asset\('licenses\/OFL-1\.1-Noto-Arabic\.txt'\) \}\}"/);
});

test('component state previews are localized and independently target button, input, or card', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'studioPreviewComponent', 'studioPreviewButton', 'studioPreviewInput', 'studioPreviewCard',
            'studioStatePreviewLocal', 'studioComponentInteractionState',
            'componentVariant', 'buttonVariantPrimary', 'buttonVariantSecondary', 'buttonVariantQuiet', 'buttonVariantDanger',
            'inputVariantText', 'inputVariantEmail', 'inputVariantSearch', 'inputVariantPassword',
            'cardVariantPlain', 'cardVariantOutlined', 'cardVariantElevated',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
        }
    }

    assert.match(designStudioEditor, /selectStatePreviewComponent\('button'\)/);
    assert.match(designStudioEditor, /selectStatePreviewComponent\('input'\)/);
    assert.match(designStudioEditor, /selectStatePreviewComponent\('card'\)/);
    assert.match(designStudioEditor, /previewStateFor\('button'\)/);
    assert.match(designStudioEditor, /previewStateFor\('input'\)/);
    assert.match(designStudioEditor, /previewStateFor\('card'\)/);
    assert.match(designStudioEditor, /componentValues\.\{\{ \$component->component_key \}\}\.configuration\.variant/);
    assert.match(designStudioEditor, /:type="componentVariantFor\('input'\)"/);
    assert.doesNotMatch(designStudioEditor, /\$wire\.setComponentState/);
});

test('font catalog links to the published Arabic font license', () => {
    assert.match(arabicNotoLicense, /SIL Open Font License, Version 1\.1/);
    assert.match(publicThirdPartyNotices, /OFL-1\.1-Noto-Arabic\.txt/);
    assert.match(designStudioEditor, /data-i18n="studioFontArabicLicense"/);
});

test('component motion controls have localized labels and reduced-motion guidance', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'componentMotionEffect', 'componentMotionDuration', 'componentMotionNone',
            'componentMotionLift', 'componentMotionPress', 'componentMotionReducedHelp',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
            assert.ok(translations[locale][key].length > 0, `Empty ${locale}.${key}`);
        }
    }
    assert.match(designStudioEditor, /motion_configuration\.effect/);
    assert.match(designStudioEditor, /motion_configuration\.duration_token/);
    assert.match(designStudioEditor, /data-i18n="componentMotionReducedHelp"/);
});

test('component contrast information has copy for every supported locale', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'studioComponentAccessibility', 'studioButtonTokenContrast', 'studioComponentContrastPass',
            'studioComponentContrastFail', 'studioComponentContrastScope',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
            assert.ok(translations[locale][key].length > 0, `Empty ${locale}.${key}`);
        }
    }

    assert.match(designStudioEditor, /data-ds-component-contrast="button"/);
    assert.match(designStudioEditor, /componentTextContrast\('button'\)/);
});

test('component export formats and copy actions have copy for every supported locale', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of [
            'studioComponentExportEyebrow', 'studioComponentExportTitle', 'studioExportComponent',
            'studioComponentExportFormat', 'studioExportCss', 'studioExportTailwind', 'studioExportJson',
            'studioComponentExportScope', 'studioCopyComponentCode',
        ]) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
            assert.ok(translations[locale][key].length > 0, `Empty ${locale}.${key}`);
        }
    }

    assert.match(designStudioEditor, /componentExportText\(componentExportKey, componentExportFormat\)/);
    assert.match(designStudioEditor, /data-copy-target="studio-component-export-code"/);
});

test('mobile breakpoint controls have localized labels and bounded range help', () => {
    for (const locale of ['en', 'fr', 'ar']) {
        for (const key of ['studioMobileBreakpoint', 'studioMobileBreakpointHelp']) {
            assert.equal(typeof translations[locale][key], 'string', `Missing ${locale}.${key}`);
            assert.ok(translations[locale][key].length > 0, `Empty ${locale}.${key}`);
        }
    }
    assert.match(designStudioEditor, /id="studio-mobile-breakpoint" type="range" min="480" max="1024"/);
    assert.match(designStudioEditor, /wire:model\.live\.debounce\.600ms="mobileBreakpoint"/);
});

test('signed-in locale and theme changes persist through the authenticated preferences endpoint', () => {
    assert.match(interfaceScript, /fetch\('\/preferences'/);
    assert.match(interfaceScript, /method:\s*'PATCH'/);
    assert.match(interfaceScript, /root\.dataset\.authenticated !== 'true'/);
    assert.match(appShell, /data-preferred-locale=/);
    assert.match(appShell, /data-preferred-theme=/);
    assert.match(applicationHead, /name="csrf-token"/);
});
