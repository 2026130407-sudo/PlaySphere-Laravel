<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Player;
use App\Services\Users\PlayerFilters;
use App\Services\Users\PlayerOverview;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The registered players. Read-only: nothing here changes an account, XP or points. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = PlayerFilters::fromRequest($request);

        return view('admin.users.index', [
            'players' => $filters->query()->paginate(15)->appends($filters->active()),
            'filters' => $filters->values,
            'active' => $filters->active(),
        ]);
    }

    public function show(Request $request, PlayerOverview $overview, int $player): View
    {
        // only these columns leave the database, never the password
        $player = Player::findOrFail($player, ['id', 'username', 'email', 'is_active', 'last_login_at', 'created_at']);

        return view('admin.users.show', [
            'player' => $player,
            'data' => $overview->for($player, $request->user()),
            'rewards' => $player->rewards()->latest('created_at')->latest('id')->paginate(10, ['*'], 'rewards')->fragment('history'),
            'title' => $overview->title(...),
        ]);
    }
}
