<?php

namespace App\Models;

/** Remembers that guest progress was added, so it happens only once. */
class GuestImport extends PlayerRecord
{
    protected $table = 'guest_imports';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['summary' => 'array'];
    }
}
