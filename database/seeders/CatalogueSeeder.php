<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Games, challenges, achievements, heroes and badges, exactly as on the original website. Safe to run again: games that are
 * already there are left alone, because administrators change them in Game Management.
 */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        foreach (File::json(database_path('data/catalogue.json')) as $table => $rows) {
            if ($table === 'games') {
                $have = DB::table('games')->pluck('code')->all();
                $rows = array_values(array_filter($rows, fn (array $game) => ! in_array($game['code'], $have, true)));
                DB::table('games')->insert($rows);
            } else {
                DB::table($table)->upsert($rows, array_key_first($rows[0]));
            }
        }
    }
}
