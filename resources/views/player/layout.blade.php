{{-- Shared frame of every player page. The top bar, menu and footer are in public/js/layout.js. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') | PlaySphere</title>
<meta name="description" content="@yield('description')">
<link rel="icon" href="{{ asset('assets/icons/logo.svg') }}">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;800&family=Rajdhani:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ App\Support\Page::file('css/tokens.css') }}">
<link rel="stylesheet" href="{{ App\Support\Page::file('css/style.css') }}">
@yield('styles')
<script src="{{ App\Support\Page::file('js/theme.js') }}"></script>
<script>
window.PSB={{ Js::from(App\Support\Page::base()) }};window.PS_BOOT={{ Js::from($boot) }};window.PS_ADMIN={{ Js::from(route('admin.home')) }};
/* the chosen theme, before the first paint, see js/theme.js */
(function(){var b=window.PS_BOOT,s={};try{s=(b.state?b.state:JSON.parse(localStorage.getItem('ps_state2')||'{}')).set||{}}catch(e){}
PSTheme.apply(PSTheme.take(s.theme,b.user&&b.user.key));if(s.reduce)document.documentElement.dataset.motion='reduce'})();
</script>
</head>
<body>
<script src="{{ App\Support\Page::file('js/layout.js') }}"></script>
<main id="main" tabindex="-1">
@yield('content')
</main>
<script>PSLayout.footer()</script>
@foreach ($scripts as $script)
<script src="{{ App\Support\Page::file("js/$script.js") }}"></script>
@endforeach
@yield('script')
</body>
</html>
