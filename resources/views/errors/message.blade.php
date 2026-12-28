{{-- One error page for both sides. It uses no database, session or script, so it also works when one of these is the problem. --}}
@php($admin = request()->is('admin', 'admin/*'))
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $heading }} | PlaySphere</title>
<link rel="icon" href="{{ asset('assets/icons/logo.svg') }}">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<script>try{var s=(JSON.parse(localStorage.getItem('ps_state2')||'{}').set||{}).theme;if({{ $admin ? 'true' : 'false' }}||s==='light')document.documentElement.dataset.theme='light'}catch(e){}</script>
</head>
<body>
<main style="min-height:90vh;display:flex;align-items:center"><div class="wrap" style="text-align:center">
<p class="grad" style="font:800 4rem Orbitron,sans-serif;margin:0">{{ $code }}</p>
<h1>{{ $heading }}</h1>
<p class="muted" style="margin:10px 0 24px">{{ $text }}</p>
<a class="btn" href="{{ $admin ? url('/admin') : url('/') }}">{{ $admin ? 'Back to the dashboard' : 'Back to PlaySphere' }}</a>
</div></main>
</body>
</html>
