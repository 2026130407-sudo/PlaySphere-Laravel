<!DOCTYPE html>
<html lang="en" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | PlaySphere Admin</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    {{-- letters, colours and theme are those of the player side --}}
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;800&family=Rajdhani:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ App\Support\Page::file('css/tokens.css') }}">
    <script src="{{ App\Support\Page::file('js/theme.js') }}"></script>
    <script>PSTheme.apply(PSTheme.take(PSTheme.guest()))</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@yield('page')
</body>
</html>
