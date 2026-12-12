<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->title }}</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #171817; background: #f8f9f7; }
        body { max-width: 960px; margin: 0 auto; padding: 32px 20px; }
        h1, h2, h3 { line-height: 1.25; }
        .document-header { margin-block-end: 20px; }
        .document-header p { margin: 0; color: #555b54; font-size: 0.875rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
        .document-header h1 { margin-block: 8px; overflow-wrap: anywhere; }
        .notice, article, section { border: 1px solid #d4d8d1; border-radius: 10px; background: #fff; padding: 18px; }
        .notice { margin-block: 20px; background: #eff4e4; }
        .grid { display: grid; gap: 14px; }
        .report-summary { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .report-summary > div { border: 1px solid #e3e5e0; border-radius: 8px; padding: 12px; }
        dl { margin: 0; } dt { color: #555b54; font-size: 0.875rem; } dd { margin: 4px 0 0; font-size: 1.25rem; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; text-align: start; overflow-wrap: anywhere; }
        th, td { border-block-end: 1px solid #e3e5e0; padding: 8px; text-align: start; vertical-align: top; }
        .stack { display: grid; gap: 14px; }
        code { overflow-wrap: anywhere; }
        @media (max-width: 640px) { body { padding: 16px 12px; } .report-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media print { body { max-width: none; padding: 0; background: #fff; } .notice, article, section { break-inside: avoid; } }
    </style>
</head>
<body>
    <main>
        <header class="document-header"><p>FORMIQ / {{ __('reports.title') }}</p><h1>{{ $report->title }}</h1></header>
        <div class="notice">@include('reports._scope_notice', ['report' => $report])</div>
        @include('reports._content', ['report' => $report])
    </main>
</body>
</html>
