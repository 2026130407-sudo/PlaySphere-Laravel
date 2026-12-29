<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\GameProvider;
use App\Services\ActivityLogger;
use App\Services\Games\GameAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The approved websites for external games. The routes only let administrators with "manage-game-providers" in. */
class GameProviderController extends Controller
{
    public function __construct(private ActivityLogger $activity) {}

    public function index(): View
    {
        return view('admin.games.websites', ['websites' => GameProvider::withCount(['games' => fn ($query) => $query->withTrashed()])->orderBy('domain')->get()]);
    }

    public function create(): View
    {
        return view('admin.games.website', ['website' => new GameProvider(['name' => '', 'domain' => '', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $in = $this->check($request);
        DB::transaction(function () use ($request, $in) {
            $website = (new GameProvider($in))->forceFill(['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $website->save();
            $this->activity->log($request->user(), ActivityAction::GameProviderCreate, $website, 'Approved the website '.$website->domain.' for external games');
        });

        return $this->done('The website was approved.');
    }

    public function edit(GameProvider $website): View
    {
        return view('admin.games.website', ['website' => $website]);
    }

    /** The domain stays: existing games were checked for exactly this one. */
    public function update(Request $request, GameProvider $website): RedirectResponse
    {
        $in = $this->check($request, $website);
        DB::transaction(function () use ($request, $website, $in) {
            $website->fill($in)->forceFill(['updated_by' => $request->user()->id]);

            if ($website->isDirty(['name', 'is_active'])) {
                $website->save();
                $this->activity->log($request->user(), ActivityAction::GameProviderUpdate, $website, 'Changed the website '.$website->domain.' for external games: '.($website->is_active ? 'approved' : 'not approved any more'));
            }
        });

        return $this->done('The website was saved.');
    }

    public function destroy(Request $request, GameProvider $website): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $website) {
            GameProvider::whereKey($website->id)->lockForUpdate()->first();

            if ($website->games()->withTrashed()->exists()) {
                return false;
            }

            $website->delete();
            $this->activity->log($request->user(), ActivityAction::GameProviderDelete, $website, 'Removed the website '.$website->domain.' for external games');

            return true;
        });

        return $deleted ? $this->done('The website was removed.') : redirect()->route('admin.games.websites.index')->with('error', 'Games use this website. You can switch it off instead.');
    }

    private function check(Request $request, ?GameProvider $website = null): array
    {
        if (is_string($request->input('domain'))) {
            // a complete address is accepted too, only its host name is used
            $domain = strtolower(trim($request->input('domain')));
            $request->merge(['domain' => str_starts_with($domain, 'https://') ? (string) parse_url($domain, PHP_URL_HOST) : $domain]);
        }

        $request->merge(['is_active' => $request->boolean('is_active')]);

        return $request->validate(['name' => ['required', 'string', 'min:2', 'max:60'], 'is_active' => ['boolean']] + ($website ? ['domain' => ['prohibited']] : [
            'domain' => ['bail', 'required', 'string', 'max:190', fn ($attribute, $value, $fail) => GameAddress::isPublicDomain($value) || $fail('Write the name of a public website, for example play.example.com.'), Rule::unique(GameProvider::class)],
        ]), ['domain.unique' => 'This website is already in the list.', 'domain.prohibited' => 'The website of an entry cannot be changed. Add another entry.']);
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.games.websites.index')->with('status', $message);
    }
}
