{{-- Frame of every PDF. The PDF package knows only simple CSS: no flexbox, no grid, no variables --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        @page { margin: 78px 48px 64px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.5; color: #1c1442; }
        .head { position: fixed; top: -52px; left: 0; right: 0; border-bottom: 2px solid #7e22ce; padding-bottom: 6px; }
        .foot { position: fixed; bottom: -40px; left: 0; right: 0; border-top: 1px solid #cfc3e8; padding-top: 6px; color: #4a4075; font-size: 10px; height: 14px; line-height: 1.2; }
        .brand { font-weight: bold; color: #6b21a8; font-size: 12px; }
        h1 { font-size: 19px; line-height: 1.3; margin: 0 0 6px; }
        h2 { font-size: 13px; line-height: 1.3; margin: 16px 0 4px; color: #6b21a8; page-break-after: avoid; }
        p { margin: 0 0 8px; }
        a { color: #6b21a8; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; vertical-align: top; word-wrap: break-word; }
        h1, p, li, .tips { word-wrap: break-word; }
        .muted { color: #4a4075; }
        @yield('style')
    </style>
</head>
<body>
    <div class="head"><span class="brand">PlaySphere Admin</span></div>
    <div class="foot">Generated on {{ $generatedAt->format('j F Y, H:i') }} (Malaysia time)</div>
    @yield('content')
</body>
</html>
