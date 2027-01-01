{{-- Frame of every page after login: menu, top bar, tabs of the section, messages and content. Menu and tabs: App\View\AdminLayout --}}
@extends('admin.layouts.base')

@section('page')
<a class="skip-link btn btn-primary m-2" href="#content">Skip to content</a>
<div class="app">
    <div class="app-menu offcanvas-lg offcanvas-start" id="menu" tabindex="-1" aria-label="Main menu">
        <div class="d-flex flex-column h-100 p-3 overflow-auto">
            <div class="d-flex align-items-center mb-4">
                <a class="brand" href="{{ route('admin.dashboard') }}">
                    <img src="{{ asset('images/logo.svg') }}" width="40" height="40" alt="">
                    <span><b class="grad">PLAYSPHERE</b><small>Admin Panel</small></span>
                </a>
                <button class="btn-close ms-auto d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#menu" aria-label="Close menu"></button>
            </div>
            <nav class="nav flex-column flex-nowrap gap-1" aria-label="Pages">
                @foreach ($menu as $item)
                    <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}" @if ($item['active']) aria-current="{{ $tabs ? 'true' : 'page' }}" @endif>
                        <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['text'] }}
                    </a>
                @endforeach
            </nav>
            <div class="app-user mt-auto pt-3">
                <div class="fw-semibold text-break">{{ $me->name }}</div>
                <div class="small text-secondary">{{ $me->role->name->value }}</div>
                <a class="small d-inline-block my-2" href="{{ route('admin.password.edit') }}">Change password</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out</button>
                </form>
            </div>
        </div>
    </div>
    <div class="app-page">
        <header class="app-top">
            <button class="round-button d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu"><i class="bi bi-list" aria-hidden="true"></i></button>
            <div class="app-title">
                @if ($section !== trim($__env->yieldContent('title')))<div class="app-section">{{ $section }}</div>@endif
                <h1>@yield('title')</h1>
            </div>
            <div class="app-actions">
                <a class="btn btn-outline-primary app-home" href="{{ route('home') }}" aria-label="Back to PlaySphere, the main website" title="Back to the main website"><i class="bi bi-house-door" aria-hidden="true"></i><span>Back to PlaySphere</span></a>
                <x-theme-button />
                <a class="round-button position-relative" href="{{ route('admin.notifications.index') }}" aria-label="Notifications, {{ $unread }} unread" title="Notifications">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    @if ($unread)<span class="count-badge" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>
            </div>
        </header>
        @if ($tabs)
            <nav class="app-tabs" aria-label="{{ $section }}">
                @foreach ($tabs as $tab)
                    <a class="{{ $tab['active'] ? 'active' : '' }}" href="{{ $tab['url'] }}" @if ($tab['active']) aria-current="page" @endif>{{ $tab['text'] }}@if ($tab['count']) <span class="tab-count">{{ $tab['count'] }}<span class="visually-hidden"> waiting</span></span>@endif</a>
                @endforeach
            </nav>
        @endif
        <main class="app-content" id="content" tabindex="-1">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible" role="status">{{ session('status') }}<button class="btn-close" type="button" data-bs-dismiss="alert" aria-label="Close message"></button></div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
@include('admin.layouts.confirm')
@endsection
