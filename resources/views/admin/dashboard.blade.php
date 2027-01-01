@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $me = auth()->user();
    $icons = ['draft' => 'pencil', 'pending' => 'hourglass-split', 'returned' => 'arrow-return-left', 'published' => 'check-circle'];
@endphp
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <p class="mb-0">Welcome, <strong>{{ $me->name }}</strong> <span class="badge text-bg-dark">{{ $role->value }}</span> <span class="text-secondary">{{ $role->description() }}</span></p>
    <div class="d-flex flex-wrap gap-2">
        @can('review-articles')
            <a class="btn btn-primary" href="{{ route('admin.reviews.index') }}"><i class="bi bi-clipboard-check me-1" aria-hidden="true"></i>Open review queue</a>
        @elsecan('write-articles')
            <a class="btn btn-primary" href="{{ route('admin.submissions.index') }}"><i class="bi bi-send me-1" aria-hidden="true"></i>My submissions</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.articles.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New article</a>
        @endcan
    </div>
</div>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <x-figure :label="$seesAll ? 'Articles' : 'Your articles'" icon="journal-text" :value="$total" :href="$seesAll ? route('admin.articles.index') : route('admin.submissions.index')" />
    @foreach ($statuses as [$status, $count])
        <x-figure :label="$status->label()" :icon="$icons[$status->value]" :note="$status === App\Enums\ArticleStatus::Pending ? 'awaiting review' : null" :value="$count" :href="$seesAll ? route('admin.articles.index', ['status' => $status->value]) : route('admin.submissions.index', ['status' => $status->value])" />
    @endforeach
    <x-figure label="Categories" icon="tags" :value="$categories->count()" :href="$me->can('manage-categories') ? route('admin.categories.index') : null" />
    @if ($games)
        <x-figure label="Games" icon="controller" :value="$games['total']" :href="route('admin.games.index')" :note="$games['published'].' published'" />
    @endif
    @if ($players)
        <x-figure label="Registered players" icon="people" :value="number_format($players['total'])" :href="route('admin.users.index')" :note="number_format($players['active']).' active'" />
    @endif
    @if ($accounts)
        <x-figure label="Admin accounts" icon="shield-lock" :value="$accounts['total']" :href="route('admin.admins.index')" :note="$accounts['blocked'] ? $accounts['blocked'].' blocked' : 'all active'" />
    @endif
</div>

<div class="row g-3">
    <div class="{{ $playerDays ? 'col-xl-6' : 'col-12' }}"><x-column-chart :title="$seesAll ? 'Submissions per month' : 'Your submissions per month'" :rows="$months" note="Articles sent for review in the last six months" empty="No article has been submitted in the last six months." /></div>
    @if ($playerDays)
        <div class="col-xl-6"><x-column-chart title="Active players per day" :rows="$playerDays" note="Players who earned a reward on each of the last 14 days" empty="No player has earned a reward in the last 14 days." /></div>
    @endif
    @if ($seesAll)
        <div class="col-xl-6"><section class="card card-body h-100"><h2 class="h5">Latest submissions</h2><x-step-list :steps="$submissions" empty="No article has been submitted yet." /></section></div>
        <div class="col-xl-6"><section class="card card-body h-100"><h2 class="h5">Latest reviews</h2><x-step-list :steps="$reviews" empty="No article has been reviewed yet." /></section></div>
    @else
        <div class="col-xl-6">
            <section class="card card-body h-100">
                <h2 class="h5">Returned or waiting for review</h2>
                @if ($open->isEmpty())
                    <p class="text-secondary mb-0">Nothing to correct and nothing waiting.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($open as $article)
                            <li class="py-2 text-break {{ $loop->last ? '' : 'border-bottom' }}">
                                <x-status :status="$article->status" /> <a href="{{ route('admin.articles.show', $article) }}">{{ $article->title }}</a>
                                @if ($article->status === App\Enums\ArticleStatus::Returned)<div class="small mt-1">{{ Str::limit($article->review_note, 160) }}</div>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
        <div class="col-xl-6"><section class="card card-body h-100"><h2 class="h5">Changes to your articles</h2><x-step-list :steps="$changes" empty="You have not submitted an article yet." /></section></div>
    @endif
    <div class="col-xl-7">
        <section class="card card-body h-100">
            <h2 class="h5">{{ $seesAll ? 'Articles by category' : 'Your articles by category' }}</h2>
            @if ($categories->isEmpty())
                <p class="text-secondary mb-0">There are no categories yet.</p>
            @else
                @php($most = max(1, $categories->max('articles_count')))
                <table class="table align-middle mb-0">
                    <thead><tr><th scope="col">Category</th>@foreach ($statusNames as $status)<th class="text-end d-none d-md-table-cell" scope="col">{{ $status->label() }}</th>@endforeach<th class="text-end" scope="col">Total</th></tr></thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="text-break">
                                    <a href="{{ route('admin.articles.index', ['category' => $category->id] + ($seesAll ? [] : ['author' => auth('admin')->id()])) }}">{{ $category->name }}</a>
                                    {{-- length compared with the largest category; the number stands beside it --}}
                                    <div class="category-bar mt-1" style="width: {{ round($category->articles_count / $most * 100, 1) }}%" aria-hidden="true"></div>
                                </td>
                                @foreach ($statusNames as $status)<td class="text-end d-none d-md-table-cell">{{ $category->{$status->value.'_count'} }}</td>@endforeach
                                <td class="text-end fw-semibold">{{ $category->articles_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card card-body h-100">
            <div class="d-flex justify-content-between align-items-baseline gap-2">
                <h2 class="h5">{{ $me->can('view-all-logs') ? 'Recent activity' : 'Your recent activity' }}</h2>
                <a href="{{ route('admin.logs.index') }}">View all</a>
            </div>
            @include('admin.logs.short', ['showAdmin' => $me->can('view-all-logs')])
        </section>
    </div>
    @if ($players)
        <div class="col-xl-7">
            <section class="card card-body h-100">
                <div class="d-flex justify-content-between align-items-baseline gap-2"><h2 class="h5">New players</h2><a href="{{ route('admin.users.index') }}">View all<span class="visually-hidden"> users</span></a></div>
                @if ($newPlayers->isEmpty())
                    <p class="text-secondary mb-0">Nobody has registered yet.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($newPlayers as $player)
                            <li class="d-flex flex-wrap justify-content-between gap-2 py-2 {{ $loop->last ? '' : 'border-bottom' }}"><a class="text-break" href="{{ route('admin.users.show', $player->id) }}">{{ $player->username }}</a><span class="small text-secondary"><x-date :value="$player->created_at" /></span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
        <div class="col-xl-5">
            <section class="card card-body h-100">
                <h2 class="h5">System summary</h2>
                <dl class="summary mb-0">@foreach ($summary as $text => $value)<dt>{{ $text }}</dt><dd>{{ number_format($value) }}</dd>@endforeach</dl>
            </section>
        </div>
    @endif
</div>
@endsection
