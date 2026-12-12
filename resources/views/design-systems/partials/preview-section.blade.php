@php($sectionTypeLabel = $sectionTypes[$section['type']] ?? ucfirst(str_replace('_', ' ', $section['type'])))
<section class="ds-page-section ds-page-section--{{ $section['type'] }} ds-page-section--{{ $section['variant'] }}" data-section-type="{{ $section['type'] }}" data-preview-section-id="{{ $section['id'] }}" :class="{ 'is-selected': selectedSectionId === @js($section['id']) }">
    @if ($section['type'] === 'navigation')
        <nav class="ds-page-section__navigation" aria-label="{{ $sectionTypeLabel }} preview">
            <div><span class="ds-page-section__eyebrow" data-i18n="studioSectionType{{ str($section['type'])->studly() }}">{{ $sectionTypeLabel }}</span><strong>{{ $section['title'] }}</strong><p>{{ $section['body'] }}</p></div>
            <div class="ds-page-section__nav-specimen" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
        </nav>
    @elseif (in_array($section['type'], ['hero', 'about', 'editorial'], true))
        <div class="ds-page-section__split">
            <div class="ds-page-section__copy">
                <span class="ds-page-section__eyebrow" data-i18n="studioSectionType{{ str($section['type'])->studly() }}">{{ $sectionTypeLabel }}</span>
                <h2>{{ $section['title'] }}</h2>
                <p>{{ $section['body'] }}</p>
                @if ($section['type'] === 'hero')
                    <button class="studio-preview-button" type="button" disabled data-i18n="studioProductHeroAction">Learn more</button>
                @endif
            </div>
            <div class="ds-page-section__art" aria-hidden="true"><span></span><span></span><span></span></div>
        </div>
    @elseif ($section['type'] === 'call_to_action')
        <div class="ds-page-section__callout">
            <div><span class="ds-page-section__eyebrow" data-i18n="studioSectionTypeCallToAction">Call to action</span><h2>{{ $section['title'] }}</h2><p>{{ $section['body'] }}</p></div>
            <button class="studio-preview-button" type="button" disabled data-i18n="studioProductHeroAction">Learn more</button>
        </div>
    @elseif ($section['type'] === 'testimonials')
        <figure class="ds-page-section__quote">
            <span class="ds-page-section__eyebrow" data-i18n="studioSectionTypeTestimonials">Testimonials</span>
            <blockquote>{{ $section['body'] }}</blockquote>
            <figcaption>{{ $section['title'] }}</figcaption>
        </figure>
    @elseif ($section['type'] === 'footer')
        <footer class="ds-page-section__footer">
            <div><span class="ds-page-section__eyebrow" data-i18n="studioSectionTypeFooter">Footer</span><strong>{{ $section['title'] }}</strong><p>{{ $section['body'] }}</p></div>
            <div class="ds-page-section__footer-specimen" aria-hidden="true"><i></i><i></i><i></i></div>
        </footer>
    @elseif (in_array($section['type'], ['contact', 'newsletter'], true))
        <div class="ds-page-section__form-layout">
            <header class="ds-page-section__heading"><span class="ds-page-section__eyebrow" data-i18n="studioSectionType{{ str($section['type'])->studly() }}">{{ $sectionTypeLabel }}</span><h3>{{ $section['title'] }}</h3><p>{{ $section['body'] }}</p></header>
            <div class="ds-page-section__form-specimen" aria-hidden="true"><i></i><i></i><i></i></div>
        </div>
    @else
        <header class="ds-page-section__heading"><span class="ds-page-section__eyebrow" data-i18n="studioSectionType{{ str($section['type'])->studly() }}">{{ $sectionTypeLabel }}</span><h3>{{ $section['title'] }}</h3><p>{{ $section['body'] }}</p></header>
        <div class="ds-page-section__specimen ds-page-section__specimen--{{ $section['type'] }}" aria-hidden="true">
            <div><i></i><i></i><i></i></div><div><i></i><i></i><i></i></div><div><i></i><i></i><i></i></div>
        </div>
    @endif
</section>
