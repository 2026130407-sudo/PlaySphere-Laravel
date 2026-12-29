{{-- Frame of every page after login: menu, page title, messages and content --}}
@extends('admin.layouts.base')

@php
    // [route, active pattern, icon, text, permission]
    $menu = [
        ['admin.dashboard', 'admin.dashboard', 'speedometer2', 'Dashboard', null],
        ['admin.articles.index', 'admin.articles.*', 'journal-text', 'Articles', 'view-articles'],
        ['admin.submissions.index', 'admin.submissions.*', 'send', 'My submissions', 'write-articles'],
        ['admin.reviews.index', 'admin.reviews.*', 'clipboard-check', 'Review queue', 'review-articles'],
        ['admin.categories.index', 'admin.categories.*', 'tags', 'Categories', 'manage-categories'],
        ['admin.games.index', 'admin.games.*', 'controller', 'Game Management', 'view-games'],
        ['admin.reports.index', 'admin.reports.*', 'bar-chart', 'Reports', null],
        ['admin.admins.index', 'admin.admins.*', 'people', 'Administrators', 'manage-admins'],
        ['admin.logs.index', 'admin.logs.*', 'clock-history', 'Activity log', null],
    ];
    $me = auth()->user();
    $unread = $me->notifications()->whereNull('read_at')->count();
@endphp

@section('page')
<a class="skip-link btn btn-primary m-2" href="#content">Skip to content</a>
<div class="app">
    <div class="app-menu offcanvas-lg offcanvas-start" id="menu" tabindex="-1" aria-label="Main menu">
        <div class="d-flex flex-column h-100 p-3 overflow-auto">
            <div class="d-flex align-items-center gap-2 mb-4">
                <img src="{{ asset('images/logo.svg') }}" width="38" height="38" alt="">
                <span class="fs-5 fw-semibold">PlaySphere Admin</span>
                <button class="btn-close btn-close-white ms-auto d-lg-none" type="button" data-bs-dismiss="offcanvas" data-bs-target="#menu" aria-label="Close menu"></button>
            </div>
            <nav class="nav flex-column gap-1" aria-label="Pages">
                @foreach ($menu as [$route, $pattern, $icon, $text, $permission])
                    @if (! $permission || $me->can($permission))
                        <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                            <i class="bi bi-{{ $icon }} me-2" aria-hidden="true"></i>{{ $text }}
                        </a>
                    @endif
                @endforeach
            </nav>
            <div class="mt-auto pt-3 border-top border-light border-opacity-25">
                <div class="fw-semibold text-break">{{ $me->name }}</div>
                <div class="small opacity-75">{{ $me->role->name->value }}</div>
                <a class="small text-white d-inline-block my-2" href="{{ route('admin.password.edit') }}">Change password</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="btn btn-outline-light w-100" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out</button>
                </form>
            </div>
        </div>
    </div>
    <div>
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center gap-3">
            <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu"><i class="bi bi-list" aria-hidden="true"></i></button>
            <h1 class="h4 mb-0">@yield('title')</h1>
            <a class="btn btn-outline-secondary ms-auto position-relative" href="{{ route('admin.notifications.index') }}" aria-label="Notifications, {{ $unread }} unread" title="Notifications">
                <i class="bi bi-bell" aria-hidden="true"></i>
                @if ($unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
            </a>
        </header>
        <main class="p-3 p-lg-4" id="content" tabindex="-1">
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
