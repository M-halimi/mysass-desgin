<!doctype html>
<html lang="en" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @vite('resources/css/uiverse-preview.css')
        <style>
            html,
            body {
                width: 100%;
                min-width: 0;
                min-height: 100%;
                margin: 0;
            }

            body {
                box-sizing: border-box;
                display: grid;
                min-height: 168px;
                place-items: center;
                overflow: hidden;
                padding: 1rem;
            }

            .preview-canvas {
                display: grid;
                width: 100%;
                min-height: 136px;
                place-items: center;
            }

            @media (prefers-reduced-motion: reduce) {
                *,
                *::before,
                *::after {
                    scroll-behavior: auto !important;
                    animation-duration: 0.01ms !important;
                    animation-iteration-count: 1 !important;
                    transition-duration: 0.01ms !important;
                }
            }
        </style>
    </head>
    <body>
        <main class="preview-canvas">{!! $code !!}</main>
    </body>
</html>
