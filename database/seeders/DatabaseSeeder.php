<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Can be run again safely: nothing is added twice. Games, rewards and roles are brought up to date; accounts and articles stay as they are. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, CatalogueSeeder::class, SampleAdminSeeder::class, ArticleSeeder::class]);
    }
}
