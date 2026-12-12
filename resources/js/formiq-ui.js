import additionalTranslations from './formiq-copy.js';

const baseTranslations = {
    en: {
        workspace: 'Workspace',
        intelligence: 'Intelligence',
        design: 'Design',
        engineering: 'Engineering',
        business: 'Business',
        overview: 'Overview',
        projects: 'Projects',
        websiteAuditor: 'Website Auditor',
        designDna: 'Design DNA',
        compliance: 'Compliance',
        visualMonitoring: 'Visual Monitoring',
        designSystemStudio: 'Design System Studio',
        componentLab: 'Component Lab',
        myDesignSystems: 'My Design Systems',
        marketplace: 'Marketplace',
        aiFixStudio: 'AI Fix Studio',
        aiExports: 'AI Exports',
        reports: 'Reports',
        team: 'Team',
        billing: 'Billing',
        settings: 'Settings',
        componentLibrary: 'Component library',
        search: 'Search or jump to…',
        notifications: 'Notifications are not available yet',
        workspacePreview: 'Workspace preview',
        switchTheme: 'Switch color theme',
        switchLanguage: 'Switch interface language',
        overviewPage: 'Workspace overview',
        foundationReady: 'Your FORMIQ foundation is ready',
        foundationDescription: 'The shared interface and navigation are in place. Product modules will appear here when they are available.',
        unavailableTitle: 'Modules not available yet',
        unavailableDescription: 'These areas are shown for navigation context. They do not run scans, create reports, or store product data in this foundation slice.',
        designSystemTitle: 'Design system reference',
        designSystemDescription: 'Review the shared tokens, component states, and layout behavior used across FORMIQ.',
        openLibrary: 'Open component library',
        unavailable: 'Unavailable',
        localReference: 'Local reference',
        commandPalette: 'Command palette',
        noSampleData: 'This view contains no audit totals, project counts, or sample results.',
        noWorkspaceData: 'No workspace data is connected',
        noActiveModules: 'This foundation provides interface structure only. Projects, audits, reports, and billing are not active.',
        commandNavigation: 'Navigate',
        commandOpen: 'Open',
        commandClose: 'Close',
        noCommandMatch: 'No matching commands.',
    },
    ar: {
        workspace: 'مساحة العمل',
        intelligence: 'الذكاء التصميمي',
        design: 'التصميم',
        engineering: 'الهندسة',
        business: 'الأعمال',
        overview: 'نظرة عامة',
        projects: 'المشاريع',
        websiteAuditor: 'مدقق المواقع',
        designDna: 'بصمة التصميم',
        compliance: 'التوافق',
        visualMonitoring: 'المراقبة البصرية',
        designSystemStudio: 'استوديو نظام التصميم',
        componentLab: 'مختبر المكونات',
        myDesignSystems: 'أنظمة التصميم الخاصة بي',
        marketplace: 'السوق',
        aiFixStudio: 'استوديو الإصلاح بالذكاء الاصطناعي',
        aiExports: 'تصديرات الذكاء الاصطناعي',
        reports: 'التقارير',
        team: 'الفريق',
        billing: 'الفوترة',
        settings: 'الإعدادات',
        componentLibrary: 'مكتبة المكونات',
        search: 'ابحث أو انتقل إلى…',
        notifications: 'الإشعارات غير متاحة حاليا',
        workspacePreview: 'معاينة مساحة العمل',
        switchTheme: 'تغيير سمة الألوان',
        switchLanguage: 'تغيير لغة الواجهة',
        overviewPage: 'نظرة عامة على مساحة العمل',
        foundationReady: 'أساس FORMIQ جاهز',
        foundationDescription: 'تم إعداد الواجهة والتنقل المشتركين. ستظهر وحدات المنتج هنا عند توفرها.',
        unavailableTitle: 'الوحدات غير متاحة بعد',
        unavailableDescription: 'هذه الأقسام معروضة للتعريف بالتنقل فقط. لا تنفذ فحوصات أو تنشئ تقارير أو تخزن بيانات المنتج في هذه المرحلة.',
        designSystemTitle: 'مرجع نظام التصميم',
        designSystemDescription: 'استعرض الرموز المشتركة وحالات المكونات وسلوك التخطيط المستخدم في FORMIQ.',
        openLibrary: 'افتح مكتبة المكونات',
        unavailable: 'غير متاح',
        localReference: 'مرجع محلي',
        commandPalette: 'لوحة الأوامر',
        noSampleData: 'لا تعرض هذه الصفحة نتائج تدقيق أو أعداد مشاريع أو بيانات تجريبية.',
        noWorkspaceData: 'لا توجد بيانات لمساحة العمل',
        noActiveModules: 'يوفر هذا الأساس بنية الواجهة فقط. المشاريع والفحوصات والتقارير والفوترة غير مفعّلة.',
        commandNavigation: 'تنقل',
        commandOpen: 'فتح',
        commandClose: 'إغلاق',
        noCommandMatch: 'لا توجد أوامر مطابقة.',
    },
};

const translations = Object.fromEntries(
    Object.entries(additionalTranslations).map(([locale, additions]) => [
        locale,
        { ...baseTranslations.en, ...(baseTranslations[locale] ?? {}), ...additions },
    ]),
);

globalThis.formiqTranslations = translations;

const root = document.documentElement;
const originalText = new WeakMap();
const originalAccessibility = new WeakMap();

document.querySelectorAll('[data-i18n]').forEach((element) => {
    originalText.set(element, element.textContent);
});

document.querySelectorAll('[data-i18n-aria]').forEach((element) => {
    originalAccessibility.set(element, {
        label: element.getAttribute('aria-label'),
        title: element.getAttribute('title'),
    });
});

function persistPreference(preference) {
    if (root.dataset.authenticated !== 'true') {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrfToken) {
        return;
    }

    fetch('/preferences', {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(preference),
    }).catch(() => {
        // Keep the local interaction working if preference persistence is unavailable.
    });
}

function applyLocale(locale, { persist = true } = {}) {
    const nextLocale = Object.hasOwn(translations, locale) ? locale : 'en';
    const strings = translations[nextLocale];

    root.lang = nextLocale;
    root.dir = nextLocale === 'ar' ? 'rtl' : 'ltr';
    root.dataset.locale = nextLocale;

    document.querySelectorAll('[data-i18n]').forEach((element) => {
        const key = element.dataset.i18n;
        const text = strings[key] ?? originalText.get(element);

        if (typeof text === 'string') {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                element.placeholder = text;
            } else {
                element.textContent = text;
            }
        }
    });

    document.querySelectorAll('[data-i18n-aria]').forEach((element) => {
        const key = element.dataset.i18nAria;
        const original = originalAccessibility.get(element) ?? {};
        const label = strings[key] ?? original.label;
        const title = strings[key] ?? original.title;

        if (label) {
            element.setAttribute('aria-label', label);
        }

        if (title) {
            element.setAttribute('title', title);
        }
    });

    document.querySelectorAll('[data-nav-label-key]').forEach((element) => {
        const label = strings[element.dataset.navLabelKey];
        if (label) {
            element.setAttribute('aria-label', label);
            element.setAttribute('title', label);
        }
    });

    document.querySelectorAll('[data-locale-current]').forEach((element) => {
        element.textContent = nextLocale.toUpperCase();
    });

    document.querySelectorAll('[data-locale-select]').forEach((select) => {
        select.value = nextLocale;
    });

    document.querySelectorAll('[data-language-label]').forEach((element) => {
        element.textContent = {
            en: 'English',
            fr: 'Français',
            ar: 'العربية',
        }[nextLocale];
    });

    document.querySelectorAll('[data-locale-choice]').forEach((element) => {
        element.setAttribute('aria-current', element.dataset.localeChoice === nextLocale ? 'true' : 'false');
    });

    document.querySelectorAll('[data-locale-menu]').forEach((menu) => {
        const trigger = menu.querySelector('[aria-haspopup="menu"]');
        if (trigger && strings.languageMenu) {
            trigger.setAttribute('aria-label', strings.languageMenu);
            trigger.setAttribute('title', strings.languageMenu);
        }
    });

    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    if (sidebarToggle) {
        const collapsed = sidebarToggle.getAttribute('aria-pressed') === 'true';
        const label = collapsed ? strings.expandSidebar : strings.collapseSidebar;
        if (label) {
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.setAttribute('title', label);
        }
    }

    const pageTitle = strings[root.dataset.titleI18n];
    if (typeof pageTitle === 'string') {
        document.title = pageTitle;
    }

    document.querySelectorAll('[data-i18n-content]').forEach((element) => {
        const content = strings[element.dataset.i18nContent];
        if (typeof content === 'string') {
            element.setAttribute('content', content);
        }
    });

    document.querySelectorAll('[data-i18n-number]').forEach((element) => {
        const number = Number(element.dataset.i18nNumber);
        if (Number.isFinite(number)) {
            element.textContent = new Intl.NumberFormat(nextLocale).format(number);
        }
    });

    document.querySelectorAll('[data-i18n-title]').forEach((element) => {
        const template = strings[element.dataset.i18nTitle];
        if (typeof template === 'string') {
            element.setAttribute('title', template.replace(':title', element.dataset.i18nTitleValue ?? ''));
        }
    });

    try {
        localStorage.setItem('formiq.locale', nextLocale);
    } catch {
        // Locale still applies for the current page when browser storage is unavailable.
    }

    if (persist) {
        persistPreference({ locale: nextLocale });
    }
}

function applyTheme(theme, { persist = true } = {}) {
    const nextTheme = theme === 'dark' ? 'dark' : 'light';

    root.classList.toggle('dark', nextTheme === 'dark');
    root.dataset.theme = nextTheme;
    try {
        localStorage.setItem('formiq.theme', nextTheme);
    } catch {
        // Theme still applies for the current page when browser storage is unavailable.
    }

    if (persist) {
        persistPreference({ theme: nextTheme });
    }
}

try {
    applyLocale(root.dataset.preferredLocale || localStorage.getItem('formiq.locale') || root.lang, { persist: false });
    applyTheme(root.dataset.preferredTheme || localStorage.getItem('formiq.theme') || (root.classList.contains('dark') ? 'dark' : 'light'), { persist: false });
} catch {
    root.lang = ['ar', 'fr'].includes(root.lang) ? root.lang : 'en';
    root.dir = root.lang === 'ar' ? 'rtl' : 'ltr';
}

document.querySelectorAll('[data-locale-choice]').forEach((button) => {
    button.addEventListener('click', () => applyLocale(button.dataset.localeChoice));
});

document.querySelectorAll('[data-locale-select]').forEach((select) => {
    select.addEventListener('change', () => applyLocale(select.value));
});

document.querySelectorAll('[data-language-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const locales = ['en', 'fr', 'ar'];
        const currentIndex = locales.indexOf(root.lang);

        applyLocale(locales[(currentIndex + 1) % locales.length]);
    });
});

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => applyTheme(root.classList.contains('dark') ? 'light' : 'dark'));
});

const appFrame = document.querySelector('[data-app-frame]');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

if (appFrame && sidebarToggle) {
    try {
        appFrame.classList.toggle('is-sidebar-collapsed', localStorage.getItem('formiq.sidebar') === 'collapsed');
    } catch {
        // The shell remains usable when browser storage is unavailable.
    }
    sidebarToggle.setAttribute('aria-pressed', String(appFrame.classList.contains('is-sidebar-collapsed')));
    {
        const strings = translations[root.lang] ?? translations.en;
        const label = appFrame.classList.contains('is-sidebar-collapsed') ? strings.expandSidebar : strings.collapseSidebar;
        if (label) {
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.setAttribute('title', label);
        }
    }

    sidebarToggle.addEventListener('click', () => {
        const collapsed = appFrame.classList.toggle('is-sidebar-collapsed');
        sidebarToggle.setAttribute('aria-pressed', String(collapsed));

        const strings = translations[root.lang] ?? translations.en;
        const label = collapsed ? strings.expandSidebar : strings.collapseSidebar;
        if (label) {
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.setAttribute('title', label);
        }

        try {
            localStorage.setItem('formiq.sidebar', collapsed ? 'collapsed' : 'expanded');
        } catch {
            // The shell remains usable when browser storage is unavailable.
        }
    });
}

document.querySelectorAll('[data-dialog-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.dialogOpen);

        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('[data-dialog-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.querySelectorAll('dialog[data-backdrop-close]').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
});

const commandDialog = document.getElementById('formiq-command-palette');
const commandInput = commandDialog?.querySelector('[data-command-search]');
const commandEmpty = commandDialog?.querySelector('[data-command-empty]');
const commandItems = [...(commandDialog?.querySelectorAll('[data-command-item]') ?? [])];

function openCommandPalette() {
    if (!(commandDialog instanceof HTMLDialogElement) || commandDialog.open) {
        return;
    }

    commandDialog.showModal();
    window.requestAnimationFrame(() => commandInput?.focus());
}

document.querySelectorAll('[data-command-open]').forEach((button) => {
    button.addEventListener('click', openCommandPalette);
});

document.addEventListener('keydown', (event) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openCommandPalette();
    }
});

commandInput?.addEventListener('input', () => {
    const query = commandInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;

    commandItems.forEach((item) => {
        item.hidden = !item.textContent.toLocaleLowerCase().includes(query);
        visibleCount += item.hidden ? 0 : 1;
    });

    if (commandEmpty) commandEmpty.hidden = visibleCount > 0;
});

commandDialog?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && document.activeElement === commandInput) {
        const firstAvailable = commandItems.find((item) => !item.hidden && !item.matches(':disabled'));

        if (firstAvailable) {
            event.preventDefault();
            firstAvailable.click();
        }

        return;
    }

    if (!['ArrowDown', 'ArrowUp'].includes(event.key)) {
        return;
    }

    const visibleItems = commandItems.filter((item) => !item.hidden && !item.matches(':disabled'));

    if (visibleItems.length === 0) {
        return;
    }

    event.preventDefault();
    const currentIndex = visibleItems.indexOf(document.activeElement);
    const nextIndex = event.key === 'ArrowDown'
        ? (currentIndex + 1) % visibleItems.length
        : (currentIndex <= 0 ? visibleItems.length - 1 : currentIndex - 1);

    visibleItems[nextIndex].focus();
});

commandDialog?.addEventListener('close', () => {
    if (commandInput) {
        commandInput.value = '';
        commandItems.forEach((item) => { item.hidden = false; });
    }
    if (commandEmpty) commandEmpty.hidden = true;
});

document.addEventListener('keydown', (event) => {
    const menu = event.target.closest?.('[role="menu"]');

    if (!menu || !['ArrowDown', 'ArrowUp'].includes(event.key)) {
        return;
    }

    const items = [...menu.querySelectorAll('[role="menuitem"]:not(:disabled):not([aria-disabled="true"])')];

    if (items.length === 0) {
        return;
    }

    event.preventDefault();
    const index = items.indexOf(document.activeElement);
    const next = event.key === 'ArrowDown'
        ? (index + 1) % items.length
        : (index <= 0 ? items.length - 1 : index - 1);

    items[next].focus();
});

document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', async () => {
        const target = document.getElementById(button.dataset.copyTarget);
        const text = target?.textContent ?? '';
        const feedback = document.querySelector(`[data-copy-feedback-for="${button.dataset.copyTarget}"]`);
        const strings = translations[root.lang] ?? translations.en;

        if (!text || !navigator.clipboard?.writeText) {
            button.dataset.copyState = 'unavailable';
            if (feedback) feedback.textContent = strings.copyUnavailable ?? translations.en.copyUnavailable;
            return;
        }

        try {
            await navigator.clipboard.writeText(text.trim());
            button.dataset.copyState = 'copied';
            if (feedback) feedback.textContent = strings.copySuccess ?? translations.en.copySuccess;
            window.setTimeout(() => delete button.dataset.copyState, 1500);
        } catch {
            button.dataset.copyState = 'unavailable';
            if (feedback) feedback.textContent = strings.copyUnavailable ?? translations.en.copyUnavailable;
        }
    });
});

const marketingPage = document.querySelector('.marketing-page');
const reduceMotionPreference = window.matchMedia?.('(prefers-reduced-motion: reduce)');

if (marketingPage && 'IntersectionObserver' in window && !reduceMotionPreference?.matches) {
    const motionTargets = [...marketingPage.querySelectorAll('[data-motion-reveal]')];

    if (motionTargets.length > 0) {
        marketingPage.classList.add('has-motion-reveal');

        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-motion-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -5% 0px', threshold: 0.12 });

        motionTargets.forEach((target) => revealObserver.observe(target));
    }
}
