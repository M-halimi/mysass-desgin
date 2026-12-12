<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="color-scheme" content="light dark">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.svg" type="image/svg+xml">

<script>
    try {
        const theme = document.documentElement.dataset.preferredTheme || localStorage.getItem('formiq.theme');
        const locale = document.documentElement.dataset.preferredLocale || localStorage.getItem('formiq.locale');

        if (theme === 'dark') document.documentElement.classList.add('dark');
        if (theme === 'light') document.documentElement.classList.remove('dark');
        if (locale === 'ar' || locale === 'en' || locale === 'fr') {
            document.documentElement.lang = locale;
            document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
        }
    } catch {
        // Use the server-rendered language and default light theme when storage is blocked.
    }
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
