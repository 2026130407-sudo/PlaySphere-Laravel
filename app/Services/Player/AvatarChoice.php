<?php

namespace App\Services\Player;

use App\Exceptions\ApiException;
use App\Models\Player;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/** The chosen character with its glow and backdrop. Only known names are stored, never a file name from the browser. */
class AvatarChoice
{
    public function __construct(private Catalogue $catalogue, private Progress $progress) {}

    public function save(Player $player, array $in): array
    {
        $hero = $this->catalogue->hero($in['hero'] ?? null) ?? throw new ApiException('unknown_hero', 'This character does not exist.');
        $aura = $in['aura'] ?? '';
        $realm = $in['realm'] ?? $hero->default_realm;

        if ($aura !== '' && ! self::isAura($aura)) {
            throw new ApiException('invalid', 'This glow does not exist.');
        }

        if (! self::isRealm($realm)) {
            throw new ApiException('invalid', 'This backdrop does not exist.');
        }

        return $this->progress->change($player, function (int $id) use ($hero, $aura, $realm) {
            $was = DB::table('avatar_selections')->where('user_id', $id)->where('is_active', true)->first();
            $this->store($id, $hero->code, $aura, $realm);
            $this->activate($id, $hero->code);
            $new = $was?->hero !== $hero->code;

            if ($new) {
                $this->progress->markDay($id, 'hero');
            }

            if ($new || $was->aura !== $aura || $was->realm !== $realm) {
                $glow = $aura === '' ? '' : ' with the '.config("playsphere.avatar.auras.$aura").' glow';
                $this->progress->log($id, 'avatar', ($new ? 'Chose ' : 'Updated ').$hero->name.$glow);
            }

            return [];
        });
    }

    public function store(int $id, string $hero, string $aura, string $realm): void
    {
        DB::table('avatar_selections')->upsert(
            ['user_id' => $id, 'hero' => $hero, 'aura' => $aura, 'realm' => $realm, 'updated_at' => Clock::stamp()],
            ['user_id', 'hero'], ['aura', 'realm', 'updated_at'],
        );
    }

    public function activate(int $id, string $hero): void
    {
        DB::table('avatar_selections')->where('user_id', $id)->where('is_active', true)->update(['is_active' => null]);
        DB::table('avatar_selections')->where('user_id', $id)->where('hero', $hero)->update(['is_active' => true]);
    }

    public static function isAura(mixed $aura): bool
    {
        return is_string($aura) && isset(config('playsphere.avatar.auras')[$aura]);
    }

    public static function isRealm(mixed $realm): bool
    {
        return is_string($realm) && in_array($realm, config('playsphere.avatar.realms'), true);
    }
}
