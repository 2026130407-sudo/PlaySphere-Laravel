@extends('admin.layouts.app')
@section('title', $player->username)

@section('content')
@php
    $number = fn (int $value) => number_format($value);
    $earned = count(array_filter($data['achievements'], fn (array $item) => $item['earned']));
    $kinds = ['game' => 'Game', 'quest' => 'Daily challenge', 'mood' => 'Mood check-in', 'post' => 'Community post', 'vault' => 'Rewards Vault'];
@endphp
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.users.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to users</a>
    <span class="text-secondary"><i class="bi bi-eye me-1" aria-hidden="true"></i>Read-only</span>
</div>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3">
    <x-figure label="Total XP" icon="lightning-charge" :value="$number($data['xp'])" :note="'Leaderboard XP: '.$number($data['rankedXp'])" />
    <x-figure label="Points" icon="gem" :value="$number($data['points'])" note="current balance" />
    <x-figure label="Level" icon="trophy" :value="$data['level']" :note="$number($data['levelPart']).' of '.$number($data['levelStep']).' XP to the next level'" />
    <x-figure label="Games played" icon="controller" :value="$number($data['completed'])" :note="$data['differentGames'].' different, opened '.$number($data['opened']).' times'" />
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <section class="card card-body mb-3">
            <h2 class="h5">Account</h2>
            <div class="d-flex gap-3 align-items-center mb-3">
                @if ($data['avatar']['picture'])<img class="player-avatar" src="{{ $data['avatar']['picture'] }}" width="72" height="96" alt="">@endif
                <div>
                    <div class="fw-semibold text-break">{{ $player->username }}</div>
                    <div>{{ $data['avatar']['name'] }}@if ($data['avatar']['role'])<span class="text-secondary">, {{ $data['avatar']['role'] }}</span>@endif</div>
                    <div class="small text-secondary">{{ $data['avatar']['chosen'] ? 'Current character'.($data['avatar']['glow'] ? ', '.$data['avatar']['glow'].' glow' : '') : 'Standard character, none chosen yet' }}</div>
                </div>
            </div>
            <dl class="mb-0">
                <dt>Email</dt><dd class="text-break">{{ $player->email }}</dd>
                <dt>Role</dt><dd>Player</dd>
                <dt>Account status</dt><dd><x-account-status :account="$player" /></dd>
                <dt>Registered</dt><dd><x-date :value="$player->created_at" /></dd>
                <dt>Last login</dt><dd class="mb-0">@if ($player->last_login_at)<x-date :value="$player->last_login_at" />@else Not recorded yet @endif</dd>
            </dl>
        </section>
        <section class="card card-body mb-3">
            <h2 class="h5">XP and points</h2>
            <dl class="mb-0">
                <dt>XP earned in total</dt><dd>{{ $number($data['earnedXp']) }}</dd>
                <dt>Points earned in total</dt><dd>{{ $number($data['earnedPoints']) }}</dd>
                <dt>Points spent in the Rewards Vault</dt><dd>{{ $number($data['spentPoints']) }} <span class="text-secondary">for {{ $data['badges'] }} {{ Str::plural('badge', $data['badges']) }}</span></dd>
                <dt>Check</dt>
                <dd class="mb-0">@if ($data['balanced'])<i class="bi bi-check-circle text-success me-1" aria-hidden="true"></i>The balance matches the reward history.@else<i class="bi bi-exclamation-triangle text-danger me-1" aria-hidden="true"></i>The balance differs from the reward history.@endif</dd>
            </dl>
        </section>
        @if ($data['moods'])
            <section class="card card-body mb-3">
                <h2 class="h5">Mood check-ins</h2>
                @if (! $data['moods']['total'])
                    <p class="text-secondary mb-0">No check-in yet.</p>
                @else
                    <p class="text-secondary">{{ $data['moods']['total'] }} in total, the latest on <x-date :value="Illuminate\Support\Carbon::parse($data['moods']['latest'])" :time="false" />. Personal information, shown to Super Admins only.</p>
                    <dl class="mb-0">@foreach ($data['moods']['counts'] as $mood => $count)<dt>{{ $mood }}</dt><dd class="{{ $loop->last ? 'mb-0' : '' }}">{{ $count }} {{ Str::plural('time', $count) }}</dd>@endforeach</dl>
                @endif
            </section>
        @endif
    </div>
    <div class="col-xl-8">
        <section class="card card-body mb-3">
            <h2 class="h5">Game activity</h2>
            @if (! $data['games'])
                <p class="text-secondary mb-0">No game finished yet.</p>
            @else
                <table class="table align-middle mb-0 table-stack">
                    <thead><tr><th scope="col">Game</th><th class="text-xl-end" scope="col">Finished</th><th class="text-xl-end" scope="col">Best score</th><th scope="col">Last time</th></tr></thead>
                    <tbody>
                        @foreach ($data['games'] as $game)
                            <tr><td class="text-break fw-semibold">{{ $game['title'] }}</td><td class="text-xl-end number" data-label="Finished">{{ $number($game['total']) }}</td><td class="text-xl-end number" data-label="Best score">{{ $game['best'] ? $number($game['best']) : 'None' }}</td><td data-label="Last time"><x-date :value="$game['latest']" /></td></tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($data['differentGames'] > count($data['games']))<p class="small text-secondary mt-2 mb-0">The latest {{ count($data['games']) }} of {{ $data['differentGames'] }} games.</p>@endif
            @endif
        </section>
        <section class="card card-body mb-3">
            <h2 class="h5">Daily challenges today</h2>
            <ul class="list-unstyled mb-2">
                @foreach ($data['challenges'] as $item)
                    <li class="d-flex gap-2 justify-content-between py-2 border-bottom"><span><strong>{{ $item['title'] }}</strong> <span class="text-secondary">{{ $item['text'] }}</span></span><span class="text-nowrap"><i class="bi bi-{{ $item['claimed'] ? 'check-circle text-success' : 'circle text-secondary' }} me-1" aria-hidden="true"></i>{{ $item['claimed'] ? 'Claimed' : 'Not claimed' }}</span></li>
                @endforeach
            </ul>
            <p class="small text-secondary mb-0">{{ $data['claimed'] }} {{ Str::plural('challenge', $data['claimed']) }} claimed since registration.</p>
        </section>
        <section class="card card-body mb-3">
            <h2 class="h5">Achievements and milestones</h2>
            <p class="text-secondary">{{ $earned }} of {{ count($data['achievements']) }} earned</p>
            <ul class="achievements list-unstyled mb-0">
                @foreach ($data['achievements'] as $item)
                    <li class="{{ $item['earned'] ? 'earned' : '' }}"><i class="bi bi-{{ $item['earned'] ? 'award-fill' : 'lock' }}" aria-hidden="true"></i><span><strong>{{ $item['name'] }}</strong><span class="d-block small">{{ $item['text'] }}</span><span class="d-block small text-secondary">@if (! $item['earned'])Not earned yet @elseif ($item['at'])Earned <x-date :value="$item['at']" :time="false" />@else Earned @endif</span></span></li>
                @endforeach
            </ul>
        </section>
        <section class="card card-body mb-3" id="history">
            <h2 class="h5">Reward history</h2>
            @if ($rewards->isEmpty())
                <p class="text-secondary mb-0">No reward yet.</p>
            @else
                <p class="text-secondary">{{ $number($rewards->total()) }} {{ Str::plural('entry', $rewards->total()) }}, the latest first</p>
                <table class="table align-middle mb-3 table-stack">
                    <thead><tr><th scope="col">Reward</th><th scope="col">Type</th><th class="text-xl-end" scope="col">XP</th><th class="text-xl-end" scope="col">Points</th><th scope="col">Time</th></tr></thead>
                    <tbody>
                        @foreach ($rewards as $reward)
                            <tr>
                                <td class="text-break fw-semibold">{{ $reward->label }}@if ($reward->source === 'import')<span class="d-block small fw-normal text-secondary">Added from guest progress</span>@endif</td>
                                <td data-label="Type">{{ $kinds[$reward->kind] ?? $reward->kind }}</td>
                                <td class="text-xl-end number" data-label="XP">{{ $reward->xp ? '+'.$number($reward->xp) : '0' }}</td>
                                <td class="text-xl-end number" data-label="Points">{{ ($reward->points > 0 ? '+' : '').$number($reward->points) }}</td>
                                <td data-label="Time"><x-date :value="$reward->created_at" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $rewards->links() }}
            @endif
        </section>
    </div>
</div>
@endsection
