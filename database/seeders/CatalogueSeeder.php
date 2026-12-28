<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Games, challenges, achievements, heroes and badges, exactly as on the original website. Safe to run again. */
class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        foreach (File::json(database_path('data/catalogue.json')) as $table => $rows) {
            DB::table($table)->upsert($rows, array_key_first($rows[0]));
        }
    }
}
