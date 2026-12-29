<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Services\Player\SocialLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function community(): View
    {
        return view('player.community', ['articles' => ArticleController::published()]);
    }

    public function profile(Request $request, SocialLogin $social): View
    {
        $player = $request->user();

        return view('player.profile', ['connected' => $player ? $social->connected($player) : [], 'hasPassword' => $player?->password !== null]);
    }

    /** Addresses of the website before Laravel, for example games.html?play=2048. */
    public function old(Request $request, string $page): RedirectResponse
    {
        $slug = $request->query('a');
        $url = match (true) {
            $page === 'index' => route('home'),
            $page === 'article' => is_string($slug) && preg_match('/^[a-z0-9-]{1,120}$/D', $slug) ? route('articles.show', $slug) : route('articles.index'),
            default => route($page),
        };
        $query = $page === 'article' ? [] : array_filter($request->only('play', 'game', 'next'), is_string(...));

        // "next" is the page to open after the login, also with its old name
        if (isset($query['next'])) {
            $query['next'] = preg_replace(['/^index\.html/', '/^([a-z]+)\.html/'], ['home', '$1'], $query['next']);
        }

        return redirect()->to($url.($query ? '?'.http_build_query($query) : ''), 301);
    }
}
