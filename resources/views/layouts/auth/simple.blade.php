<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-canvas text-ink">
        <a class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-dialog focus:rounded-control focus:bg-surface focus:px-4 focus:py-2" href="#main-content">Skip to content</a>
        <main id="main-content" class="mx-auto flex min-h-screen w-full max-w-reading flex-col justify-center px-4 py-10 sm:px-8">
            <x-app-logo href="{{ route('home') }}" class="mb-7 self-center" />
            <section class="ui-card p-5 sm:p-8">
                {{ $slot }}
            </section>
            <p class="mt-5 text-center text-caption text-ink-subtle">A design intelligence workspace for thoughtful systems.</p>
        </main>
        @fluxScripts
    </body>
</html>
