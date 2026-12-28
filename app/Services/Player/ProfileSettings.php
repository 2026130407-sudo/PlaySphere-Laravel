<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clean;
use App\Support\Clock;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Profile, settings and own goals, and the two "start again" buttons. Nothing in here can give XP or points. */
class ProfileSettings
{
    public const GENDERS = ['Female', 'Male', 'Non-binary', 'Other'];

    /** Longest target per goal. */
    private const GOALS = ['relax' => 10, 'quests' => 35, 'streak' => 30, 'mood' => 7];

    private const LATEST_MS = 9999999999999;

    public function __construct(private Progress $progress, private PlayerState $state) {}

    /** @param array $in already checked by ProfileRequest */
    public function save(Player $player, array $in): array
    {
        try {
            DB::transaction(function () use ($player, $in) {
                $player->username = $in['username'];
                $player->save();
                DB::table('user_profiles')->where('user_id', $player->id)->update([
                    'bio' => Clean::text($in['bio'] ?? '', 200, true), 'full_name' => Clean::text($in['name'] ?? '', 60),
                    'birth_date' => ($in['dob'] ?? '') ?: null, 'gender' => $in['gender'] ?? '', 'updated_at' => Clock::stamp(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException('taken', 'Please check the marked fields.', 409, ['fields' => ['username' => 'This username is already taken.']]);
        }

        return ['ok' => true, 'username' => $player->username, 'state' => $this->state->for($player)];
    }

    public function savePreferences(Player $player, array $in): void
    {
        DB::transaction(function () use ($player, $in) {
            $old = json_decode(DB::table('user_profiles')->where('user_id', $player->id)->lockForUpdate()->value('preferences'), true) ?: [];
            $this->storePreferences($player->id, array_merge($old, self::clean($in)));
        }, 3);
    }

    public function storePreferences(int $id, array $preferences): void
    {
        $privacy = $preferences['set']['priv'] ?? [];
        $public = ($privacy['mode'] ?? 'public') === 'public';

        DB::table('user_profiles')->where('user_id', $id)->update([
            'preferences' => json_encode((object) $preferences, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'show_leaderboard' => $public && ($privacy['lb'] ?? true),
            'show_community' => $public && ($privacy['comm'] ?? true),
            'updated_at' => Clock::stamp(),
        ]);
    }

    /** Keeps only known settings with valid values. */
    public static function clean(array $in): array
    {
        $out = [];
        $switches = fn (array $from, array $names) => array_filter(array_intersect_key($from, array_flip($names)), 'is_bool');
        $list = fn (string $name) => array_filter(is_array($in[$name] ?? null) ? array_values($in[$name]) : [], 'is_array');

        if (is_array($set = $in['set'] ?? null)) {
            $out['set'] = $switches($set, ['sound', 'avatarVoice', 'realmAudio', 'reduce']);

            foreach (['theme' => ['light', 'dark', 'system'], 'realmQuality' => ['auto', 'low', 'medium', 'high']] as $name => $allowed) {
                if (in_array($set[$name] ?? null, $allowed, true)) {
                    $out['set'][$name] = $set[$name];
                }
            }

            if (is_string($set['remind'] ?? null) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $set['remind'])) {
                $out['set']['remind'] = $set['remind'];
            }

            if (is_array($set['notif'] ?? null)) {
                $out['set']['notif'] = $switches($set['notif'], ['daily', 'ach', 'xp', 'comm', 'well']);
            }

            if (is_array($privacy = $set['priv'] ?? null)) {
                $out['set']['priv'] = $switches($privacy, ['activity', 'stats', 'lb', 'comm']);

                if (in_array($privacy['mode'] ?? null, ['public', 'private'], true)) {
                    $out['set']['priv']['mode'] = $privacy['mode'];
                }
            }
        }

        if (is_array($in['goals'] ?? null)) {
            $out['goals'] = [];

            foreach (self::GOALS as $name => $max) {
                if (is_array($goal = $in['goals'][$name] ?? null)) {
                    $out['goals'][$name] = ['on' => ($goal['on'] ?? true) === true, 't' => Clean::int($goal['t'] ?? null, 1, $max, 3)];
                }
            }
        }

        if (is_array($in['mygoals'] ?? null)) {
            $out['mygoals'] = [];

            foreach (array_slice($list('mygoals'), 0, 100) as $goal) {
                if (! is_int($goal['id'] ?? null) || ($text = Clean::text($goal['txt'] ?? '', 60)) === '') {
                    continue;
                }

                $target = Clean::int($goal['tgt'] ?? null, 1, 99, 1);
                $done = ($goal['done'] ?? false) === true;
                $out['mygoals'][] = [
                    'id' => $goal['id'], 'txt' => $text, 'tgt' => $target, 'cur' => Clean::int($goal['cur'] ?? null, 0, $target, 0), 'done' => $done,
                    'doneAt' => $done ? Clean::int($goal['doneAt'] ?? null, 0, self::LATEST_MS, 0) : 0, 'ts' => Clean::int($goal['ts'] ?? null, 0, self::LATEST_MS, 0),
                ];
            }
        }

        if (is_array($in['goalLog'] ?? null)) {
            $out['goalLog'] = [];

            foreach (array_slice($list('goalLog'), -100) as $entry) {
                if (($text = Clean::text($entry['label'] ?? '', 120)) !== '') {
                    $out['goalLog'][] = ['label' => $text, 'ts' => Clean::int($entry['ts'] ?? null, 0, self::LATEST_MS, 0)];
                }
            }
        }

        if (is_array($in['avAnn'] ?? null)) {
            $known = array_keys(app(Catalogue::class)->achievements());
            $out['avAnn'] = array_values(array_intersect($known, array_filter($in['avAnn'], 'is_string')));
        }

        if (Clock::isDay($in['reminded'] ?? null)) {
            $out['reminded'] = $in['reminded'];
        }

        return $out;
    }

    /** "Clear history" keeps XP, points and badges. "Reset" ($everything) starts from zero. */
    public function clear(Player $player, bool $everything): array
    {
        return $this->progress->change($player, function (int $id) use ($everything) {
            $tables = ['game_completions', 'mood_entries', 'community_posts', 'community_comments', 'community_likes', 'activity_log', 'activity_days'];

            if ($everything) {
                array_push($tables, 'reward_transactions', 'user_achievements', 'game_plays');
                DB::table('user_progress')->where('user_id', $id)->update(['xp' => 0, 'points' => 0, 'ranked_xp' => 0, 'updated_at' => Clock::stamp()]);
            }

            foreach ($tables as $table) {
                DB::table($table)->where('user_id', $id)->delete();
            }

            $forget = $everything ? "'$.goalLog', '$.avAnn', '$.reminded'" : "'$.goalLog'";
            DB::table('user_profiles')->where('user_id', $id)->update(['preferences' => DB::raw("JSON_REMOVE(preferences, $forget)")]);

            return [];
        });
    }
}
