<?php

namespace App\Console\Commands;

use App\Services\Player\LegacyAccounts;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use RuntimeException;

#[Signature('players:import {file : Backup file (.sql) of the old player database} {--dry-run : Only check the file, save nothing}')]
#[Description('Copy the player accounts of the website before Laravel from a database backup file')]
class ImportPlayers extends Command
{
    public function handle(LegacyAccounts $accounts): int
    {
        $file = $this->argument('file');

        if (! is_file($file) || ! is_readable($file)) {
            $this->error('This file does not exist or cannot be read.');

            return self::FAILURE;
        }

        try {
            $counts = $accounts->import(file_get_contents($file), ! $this->option('dry-run'));
        } catch (QueryException $problem) {
            // the full message would show the data of a player
            $this->error('The database refused a row, so nothing was imported. Error code: '.$problem->getCode());

            return self::FAILURE;
        } catch (RuntimeException $problem) {
            $this->error($problem->getMessage().' Nothing was imported.');

            return self::FAILURE;
        }

        $this->table(['Table', 'Rows'], collect($counts)->map(fn (int $count, string $table) => [$table, $count])->values()->all());
        $this->line('Not copied on purpose: '.implode(', ', LegacyAccounts::LEFT_OUT).'.');
        $this->info($this->option('dry-run')
            ? 'The file is fine. Nothing was saved, because this was only a check.'
            : 'The player accounts were imported. Players log in with their usual username or email and password.');

        return self::SUCCESS;
    }
}
